<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hệ thống Tương tác Xã hội Theo Khoảng Cách (Phase 5):
 * - Tách biệt hoàn toàn quyền đồng ý giữa `voice` và `text`.
 * - Đồng thuận 100% thành viên nhóm N người (im lặng / hết 20s = TỪ CHỐI; tự kiểm tra lại nếu nhóm thay đổi giữa chừng).
 * - Vùng đệm Hysteresis (> 11.5m liên tục quá 3 giây mới ngắt; quay lại <= 9.5m hủy cảnh báo).
 * - Chống nghe lén tuyệt đối tại tầng Server Signaling & Scoped LiveKit Room Token.
 * - Quyền riêng tư: Chặn (Block), Không làm phiền (DND), Báo cáo (Report), Chống spam.
 */
class MetaverseSocialService
{
    public const CHANNEL_VOICE = 'voice';

    public const CHANNEL_TEXT = 'text';

    public const INVITE_MAX_DIST_M = 6.5;

    public const APPROVE_MAX_DIST_M = 8.5;

    public const HYSTERESIS_RECOVER_M = 9.5;

    public const HYSTERESIS_WARN_M = 10.0;

    public const HYSTERESIS_DISCONNECT_M = 11.5;

    public const HYSTERESIS_GRACE_MS = 3000;

    public const CONSENT_TTL_SEC = 20;

    public function __construct(
        protected MetaverseCacheResolver $cache,
        protected MetaverseSpatialService $spatial,
        protected MetaverseAuditService $audit
    ) {}

    /**
     * Gửi yêu cầu trò chuyện (1-1 hoặc xin gia nhập nhóm đang tồn tại).
     *
     * @return array<string, mixed>
     */
    public function requestConversation(
        MetaverseEvent $event,
        MetaverseParticipant $requester,
        string $targetUuid,
        string $channel
    ): array {
        if (! in_array($channel, [self::CHANNEL_VOICE, self::CHANNEL_TEXT], true)) {
            return ['ok' => false, 'code' => 'INVALID_CHANNEL', 'message' => 'Kênh trò chuyện không hợp lệ.'];
        }

        if ($channel === self::CHANNEL_VOICE && $requester->is_muted_by_host) {
            return ['ok' => false, 'code' => 'MUTED_BY_HOST', 'message' => 'Chủ thiệp đang tạm khóa microphone của bạn.'];
        }

        if ($requester->participant_uuid === $targetUuid) {
            return ['ok' => false, 'code' => 'SELF_INVITE', 'message' => 'Không thể tự gửi yêu cầu cho chính mình.'];
        }

        // Chống spam lời mời liên tục (tối đa 5 lời mời / phút)
        $rlKey = "mv:rl:invite:{$event->id}:{$requester->participant_uuid}";
        $store = $this->cache->store();
        $rlCount = (int) $store->get($rlKey, 0);
        if ($rlCount >= 5) {
            return ['ok' => false, 'code' => 'RATE_LIMITED', 'message' => 'Bạn đang gửi quá nhiều lời mời. Vui lòng chờ 1 phút.'];
        }

        $instanceId = $requester->last_instance_id ?: 'main-0';
        $dist = $this->spatial->measureDistanceMeters($event, $requester->participant_uuid, $targetUuid, $instanceId);
        if ($dist === null || $dist > self::INVITE_MAX_DIST_M) {
            return [
                'ok' => false,
                'code' => 'OUT_OF_RANGE',
                'distance_m' => $dist,
                'message' => 'Bạn cần đứng lại gần (trong phạm vi '.self::INVITE_MAX_DIST_M.'m) để gửi yêu cầu trò chuyện.',
            ];
        }

        if ($this->isBlockedEitherWay($event->id, $requester->participant_uuid, $targetUuid)) {
            return ['ok' => false, 'code' => 'BLOCKED', 'message' => 'Không thể gửi yêu cầu tới người dùng này.'];
        }

        if ($this->isDoNotDisturb($event->id, $targetUuid)) {
            return ['ok' => false, 'code' => 'TARGET_DND', 'message' => 'Người này đang bật chế độ Không làm phiền.'];
        }

        $lock = $this->cache->lock("mv:social_lock:{$event->id}", 5);
        if (! $lock->get()) {
            return ['ok' => false, 'code' => 'BUSY', 'message' => 'Hệ thống đang xử lý đồng thuận, vui lòng thử lại ngay.'];
        }

        try {
            $state = $this->loadSocialState($event->id);
            $this->expireStaleRequests($state);

            // Kiểm tra xem target đã thuộc 1 nhóm của ĐÚNG kênh này (voice hay text) chưa
            $targetGroupId = $this->findGroupForParticipant($state, $channel, $targetUuid);
            $requesterGroupId = $this->findGroupForParticipant($state, $channel, $requester->participant_uuid);

            if ($targetGroupId !== null && $targetGroupId === $requesterGroupId) {
                return [
                    'ok' => true,
                    'code' => 'ALREADY_IN_GROUP',
                    'message' => 'Hai bạn đã ở trong cùng nhóm trò chuyện này.',
                    'group' => $state['groups'][$targetGroupId],
                ];
            }

            $approvers = [];
            $memberVersion = 1;
            if ($targetGroupId !== null) {
                $group = $state['groups'][$targetGroupId];
                foreach ($group['members'] as $mUuid) {
                    if ($this->isBlockedEitherWay($event->id, $requester->participant_uuid, $mUuid)) {
                        return ['ok' => false, 'code' => 'BLOCKED_BY_GROUP_MEMBER', 'message' => 'Không thể gửi yêu cầu gia nhập nhóm này.'];
                    }
                    $approvers[$mUuid] = 'pending';
                }
                $memberVersion = (int) ($group['member_version'] ?? 1);
            } else {
                $approvers[$targetUuid] = 'pending';
            }

            $nowMs = (int) round(microtime(true) * 1000);
            $reqId = 'req_'.Str::lower(Str::random(12));
            $req = [
                'id' => $reqId,
                'channel' => $channel,
                'requester_uuid' => $requester->participant_uuid,
                'requester_name' => $requester->display_name,
                'target_uuid' => $targetUuid,
                'target_group_id' => $targetGroupId,
                'member_version' => $memberVersion,
                'votes' => $approvers,
                'status' => 'pending',
                'created_at_ms' => $nowMs,
                'expires_at_ms' => $nowMs + (self::CONSENT_TTL_SEC * 1000),
            ];

            $state['requests'][$reqId] = $req;
            $this->saveSocialState($event->id, $state);
            $store->put($rlKey, $rlCount + 1, 60);

            return [
                'ok' => true,
                'code' => 'CONSENT_PENDING',
                'message' => count($approvers) > 1
                    ? 'Đã gửi yêu cầu gia nhập nhóm. Cần tất cả '.count($approvers).' thành viên hiện tại đồng ý.'
                    : 'Đã gửi yêu cầu trò chuyện. Đang chờ đối phương đồng ý.',
                'request' => $req,
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Phê duyệt hoặc Từ chối yêu cầu trò chuyện (bắt buộc 100% thành viên hiện tại đồng ý!).
     *
     * @return array<string, mixed>
     */
    public function decideConsent(
        MetaverseEvent $event,
        MetaverseParticipant $voter,
        string $requestId,
        string $decision
    ): array {
        if (! in_array($decision, ['approve', 'reject'], true)) {
            return ['ok' => false, 'code' => 'INVALID_DECISION', 'message' => 'Lựa chọn không hợp lệ.'];
        }

        $lock = $this->cache->lock("mv:social_lock:{$event->id}", 5);
        if (! $lock->get()) {
            return ['ok' => false, 'code' => 'BUSY', 'message' => 'Đang xử lý đồng thuận, vui lòng thử lại.'];
        }

        try {
            $state = $this->loadSocialState($event->id);
            $this->expireStaleRequests($state);

            if (! isset($state['requests'][$requestId])) {
                return ['ok' => false, 'code' => 'REQUEST_NOT_FOUND', 'message' => 'Yêu cầu trò chuyện không tồn tại hoặc đã hết hạn.'];
            }

            $req = &$state['requests'][$requestId];
            if ($req['status'] !== 'pending') {
                return ['ok' => false, 'code' => 'REQUEST_CLOSED', 'message' => 'Yêu cầu này đã được xử lý trước đó.', 'request' => $req];
            }

            // Nếu danh sách thành viên nhóm đã thay đổi trong lúc chờ duyệt -> đồng bộ lại danh sách cử tri hiện tại!
            if (! empty($req['target_group_id'])) {
                $gid = (string) $req['target_group_id'];
                if (! isset($state['groups'][$gid])) {
                    $req['status'] = 'expired_denied';
                    $this->saveSocialState($event->id, $state);

                    return ['ok' => false, 'code' => 'GROUP_DISBANDED', 'message' => 'Nhóm trò chuyện đã giải tán.', 'request' => $req];
                }

                $group = $state['groups'][$gid];
                if ((int) $group['member_version'] !== (int) $req['member_version']) {
                    $newVotes = [];
                    foreach ($group['members'] as $mUuid) {
                        $newVotes[$mUuid] = $req['votes'][$mUuid] ?? 'pending';
                    }
                    $req['votes'] = $newVotes;
                    $req['member_version'] = (int) $group['member_version'];
                }
            }

            if (! array_key_exists($voter->participant_uuid, $req['votes'])) {
                return ['ok' => false, 'code' => 'NOT_AN_APPROVER', 'message' => 'Bạn không có quyền biểu quyết yêu cầu này.'];
            }

            if ($decision === 'reject') {
                $req['votes'][$voter->participant_uuid] = 'rejected';
                $req['status'] = 'rejected';
                $this->saveSocialState($event->id, $state);

                return [
                    'ok' => true,
                    'code' => 'CONSENT_REJECTED',
                    'message' => 'Đã từ chối yêu cầu trò chuyện.',
                    'request' => $req,
                ];
            }

            // Ghi nhận phiếu ĐỒNG Ý của thành viên hiện tại
            $req['votes'][$voter->participant_uuid] = 'approved';

            // Kiểm tra xem 100% thành viên hiện tại đã đồng ý chưa (KHÔNG coi im lặng là đồng ý!)
            $allApproved = true;
            foreach ($req['votes'] as $voteVal) {
                if ($voteVal !== 'approved') {
                    $allApproved = false;
                    break;
                }
            }

            if (! $allApproved) {
                $this->saveSocialState($event->id, $state);
                $remaining = count(array_filter($req['votes'], static fn (string $v): bool => $v !== 'approved'));

                return [
                    'ok' => true,
                    'code' => 'CONSENT_PARTIAL',
                    'message' => "Bạn đã đồng ý. Còn chờ {$remaining} thành viên khác trong nhóm xác nhận.",
                    'request' => $req,
                ];
            }

            // Đủ 100% đồng thuận -> kiểm tra lại khoảng cách thực tế trước khi thiết lập phiên
            $instanceId = $voter->last_instance_id ?: 'main-0';
            $dist = $this->spatial->measureDistanceMeters($event, $req['requester_uuid'], $voter->participant_uuid, $instanceId);
            if ($dist === null || $dist > self::APPROVE_MAX_DIST_M) {
                $req['status'] = 'expired_denied';
                $this->saveSocialState($event->id, $state);

                return [
                    'ok' => false,
                    'code' => 'REQUESTER_MOVED_AWAY',
                    'message' => 'Người gửi yêu cầu đã rời khỏi phạm vi gần.',
                    'request' => $req,
                ];
            }

            // Rời nhóm cũ cùng kênh của requester (nếu có) trước khi vào nhóm mới
            $this->removeMemberFromChannelLocked($state, $req['channel'], $req['requester_uuid']);

            $gid = $req['target_group_id'];
            if (! empty($gid) && isset($state['groups'][$gid])) {
                $group = &$state['groups'][$gid];
                if (! in_array($req['requester_uuid'], $group['members'], true)) {
                    $group['members'][] = $req['requester_uuid'];
                    $group['member_version'] = ((int) $group['member_version']) + 1;
                }
            } else {
                $gid = 'grp_'.$req['channel'].'_'.Str::lower(Str::random(10));
                $state['groups'][$gid] = [
                    'id' => $gid,
                    'channel' => $req['channel'],
                    'members' => array_values(array_unique([$req['target_uuid'], $req['requester_uuid']])),
                    'member_version' => 1,
                    'out_of_range_since' => [],
                    'messages' => [],
                    'created_at_ms' => (int) round(microtime(true) * 1000),
                ];
                $req['target_group_id'] = $gid;
            }

            $req['status'] = 'approved';
            $this->saveSocialState($event->id, $state);

            $groupSnapshot = $state['groups'][$gid];

            return [
                'ok' => true,
                'code' => 'CONSENT_APPROVED',
                'message' => 'Tất cả thành viên đã đồng ý! Phiên trò chuyện đã sẵn sàng.',
                'request' => $req,
                'group' => $this->formatGroupForClient($event, $groupSnapshot, $voter->participant_uuid),
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Rời nhóm voice hoặc text bất kỳ lúc nào (tự tăng member_version).
     */
    public function leaveGroup(MetaverseEvent $event, MetaverseParticipant $participant, string $channel): bool
    {
        $lock = $this->cache->lock("mv:social_lock:{$event->id}", 5);
        if (! $lock->get()) {
            return false;
        }

        try {
            $state = $this->loadSocialState($event->id);
            $removed = $this->removeMemberFromChannelLocked($state, $channel, $participant->participant_uuid);
            if ($removed) {
                $this->saveSocialState($event->id, $state);
            }

            return $removed;
        } finally {
            $lock->release();
        }
    }

    /**
     * Kiểm tra vùng đệm Hysteresis khoảng cách trên server (> 11.5m liên tục >= 3s -> tự ngắt khỏi nhóm).
     *
     * @return array{voice_group: ?array<string, mixed>, text_group: ?array<string, mixed>, incoming_requests: array<int, array<string, mixed>>, outgoing_requests: array<int, array<string, mixed>>, warnings: array<int, string>}
     */
    public function syncParticipantSocialState(
        MetaverseEvent $event,
        MetaverseParticipant $participant,
        ?int $nowMsOverride = null
    ): array {
        $nowMs = $nowMsOverride ?? (int) round(microtime(true) * 1000);
        $instanceId = $participant->last_instance_id ?: 'main-0';
        $state = $this->loadSocialState($event->id);
        $dirty = $this->expireStaleRequests($state, $nowMs);
        $warnings = [];

        foreach ([self::CHANNEL_VOICE, self::CHANNEL_TEXT] as $ch) {
            $gid = $this->findGroupForParticipant($state, $ch, $participant->participant_uuid);
            if ($gid === null) {
                continue;
            }

            $group = &$state['groups'][$gid];
            $minDist = $this->minDistanceToOtherGroupMembers($event, $participant->participant_uuid, $group['members'], $instanceId);

            if ($minDist === null || $minDist > self::HYSTERESIS_DISCONNECT_M) {
                $since = (int) ($group['out_of_range_since'][$participant->participant_uuid] ?? 0);
                if ($since === 0) {
                    $group['out_of_range_since'][$participant->participant_uuid] = $nowMs;
                    $warnings[] = $ch === self::CHANNEL_VOICE
                        ? 'Bạn đang rời xa phạm vi trò chuyện giọng nói — quay lại trong 3 giây để giữ kết nối.'
                        : 'Bạn đang rời xa phạm vi nhóm chat gần.';
                    $dirty = true;
                } elseif (($nowMs - $since) >= self::HYSTERESIS_GRACE_MS) {
                    $this->removeMemberFromChannelLocked($state, $ch, $participant->participant_uuid);
                    $warnings[] = $ch === self::CHANNEL_VOICE
                        ? 'Đã ngắt kết nối Voice Chat do ra ngoài phạm vi cho phép.'
                        : 'Đã rời phiên chat gần do ra ngoài phạm vi cho phép.';
                    $dirty = true;
                }
            } elseif ($minDist <= self::HYSTERESIS_RECOVER_M) {
                if (isset($group['out_of_range_since'][$participant->participant_uuid])) {
                    unset($group['out_of_range_since'][$participant->participant_uuid]);
                    $dirty = true;
                }
            } elseif ($minDist > self::HYSTERESIS_WARN_M) {
                $warnings[] = 'Sắp ra ngoài phạm vi trò chuyện ('.round($minDist, 1).'m).';
            }
        }

        if ($dirty) {
            $this->saveSocialState($event->id, $state);
        }

        $voiceGid = $this->findGroupForParticipant($state, self::CHANNEL_VOICE, $participant->participant_uuid);
        $textGid = $this->findGroupForParticipant($state, self::CHANNEL_TEXT, $participant->participant_uuid);

        $incoming = [];
        $outgoing = [];
        foreach ($state['requests'] as $req) {
            if ($req['status'] !== 'pending') {
                continue;
            }
            if (($req['votes'][$participant->participant_uuid] ?? null) === 'pending') {
                $incoming[] = $req;
            }
            if ($req['requester_uuid'] === $participant->participant_uuid) {
                $outgoing[] = $req;
            }
        }

        return [
            'voice_group' => $voiceGid !== null ? $this->formatGroupForClient($event, $state['groups'][$voiceGid], $participant->participant_uuid) : null,
            'text_group' => $textGid !== null ? $this->formatGroupForClient($event, $state['groups'][$textGid], $participant->participant_uuid) : null,
            'incoming_requests' => $incoming,
            'outgoing_requests' => $outgoing,
            'dnd_invites' => $this->isDoNotDisturb($event->id, $participant->participant_uuid),
            'warnings' => $warnings,
        ];
    }

    /**
     * Gửi tin nhắn văn bản trong phiên Proximity Text Chat — BẮT BUỘC kiểm tra quyền & khoảng cách tại backend!
     *
     * @return array<string, mixed>
     */
    public function sendProximityMessage(
        MetaverseEvent $event,
        MetaverseParticipant $sender,
        string $groupId,
        string $rawText
    ): array {
        $text = trim(strip_tags($rawText));
        if ($text === '' || mb_strlen($text, 'UTF-8') > 500) {
            return ['ok' => false, 'code' => 'INVALID_MESSAGE', 'message' => 'Tin nhắn không hợp lệ (1–500 ký tự).'];
        }

        // Chống spam tin nhắn (tối đa 3 tin / giây)
        $rlKey = "mv:rl:chat:{$event->id}:{$sender->participant_uuid}";
        $store = $this->cache->store();
        $rl = (int) $store->get($rlKey, 0);
        if ($rl >= 3) {
            return ['ok' => false, 'code' => 'RATE_LIMITED', 'message' => 'Bạn nhắn quá nhanh, vui lòng chậm lại.'];
        }
        $store->put($rlKey, $rl + 1, 1);

        $state = $this->loadSocialState($event->id);
        if (! isset($state['groups'][$groupId])) {
            return ['ok' => false, 'code' => 'GROUP_NOT_FOUND', 'message' => 'Phiên chat không tồn tại.'];
        }

        $group = &$state['groups'][$groupId];
        if ($group['channel'] !== self::CHANNEL_TEXT) {
            return ['ok' => false, 'code' => 'WRONG_CHANNEL', 'message' => 'Quyền đồng ý Voice không cấp quyền gửi tin nhắn văn bản.'];
        }

        if (! in_array($sender->participant_uuid, $group['members'], true)) {
            return ['ok' => false, 'code' => 'NOT_A_MEMBER', 'message' => 'Bạn chưa được đồng ý tham gia phiên chat này.'];
        }

        // Kiểm tra điều kiện khoảng cách thực tế tại backend!
        $instanceId = $sender->last_instance_id ?: 'main-0';
        $minDist = $this->minDistanceToOtherGroupMembers($event, $sender->participant_uuid, $group['members'], $instanceId);
        if ($minDist === null || $minDist > self::HYSTERESIS_DISCONNECT_M) {
            return [
                'ok' => false,
                'code' => 'OUT_OF_RANGE',
                'distance_m' => $minDist,
                'message' => 'Bạn đã đứng quá xa nhóm chat nên không thể gửi tin nhắn mới.',
            ];
        }

        $msg = [
            'id' => 'msg_'.Str::lower(Str::random(10)),
            'sender_uuid' => $sender->participant_uuid,
            'sender_name' => $sender->display_name,
            'text' => $text,
            'sent_at_ms' => (int) round(microtime(true) * 1000),
        ];

        $group['messages'][] = $msg;
        if (count($group['messages']) > 60) {
            $group['messages'] = array_slice($group['messages'], -60);
        }

        $this->saveSocialState($event->id, $state);

        return ['ok' => true, 'message' => $msg];
    }

    /**
     * Chuyển tiếp tín hiệu WebRTC Voice (offer / answer / ice / hangup) — CHẶN NGHE LÉN 100% Ở SERVER!
     * Chỉ cho phép chuyển tiếp khi CẢ 2 người thuộc CÙNG 1 nhóm VOICE đã được 100% thành viên đồng ý.
     *
     * @param  array<string, mixed>  $signalPayload
     * @return array<string, mixed>
     */
    public function relayVoiceSignal(
        MetaverseEvent $event,
        MetaverseParticipant $sender,
        string $recipientUuid,
        string $signalType,
        array $signalPayload
    ): array {
        if ($sender->is_muted_by_host) {
            return ['ok' => false, 'code' => 'MUTED_BY_HOST', 'message' => 'Microphone của bạn đang bị chủ thiệp khóa.'];
        }

        $state = $this->loadSocialState($event->id);
        $senderGid = $this->findGroupForParticipant($state, self::CHANNEL_VOICE, $sender->participant_uuid);
        $recipientGid = $this->findGroupForParticipant($state, self::CHANNEL_VOICE, $recipientUuid);

        if ($senderGid === null || $senderGid !== $recipientGid) {
            return [
                'ok' => false,
                'code' => 'VOICE_EAVESDROP_BLOCKED',
                'message' => 'Không có quyền thiết lập âm thanh với người ngoài nhóm Voice đã đồng thuận.',
            ];
        }

        $inboxKey = $this->voiceInboxKey($event->id, $recipientUuid);
        $store = $this->cache->store();
        $inbox = $store->get($inboxKey, []);
        if (! is_array($inbox)) {
            $inbox = [];
        }

        $inbox[] = [
            'id' => 'sig_'.Str::lower(Str::random(10)),
            'group_id' => $senderGid,
            'from_uuid' => $sender->participant_uuid,
            'type' => $signalType,
            'payload' => $signalPayload,
            'ts_ms' => (int) round(microtime(true) * 1000),
        ];

        $store->put($inboxKey, array_slice($inbox, -40), 30);

        return ['ok' => true, 'group_id' => $senderGid];
    }

    /**
     * Lấy và dọn sạch hộp thư tín hiệu WebRTC của riêng participant (chỉ trả tín hiệu thuộc nhóm Voice hiện tại).
     *
     * @return array<int, array<string, mixed>>
     */
    public function drainVoiceSignals(MetaverseEvent $event, MetaverseParticipant $participant): array
    {
        $state = $this->loadSocialState($event->id);
        $activeVoiceGid = $this->findGroupForParticipant($state, self::CHANNEL_VOICE, $participant->participant_uuid);
        $inboxKey = $this->voiceInboxKey($event->id, $participant->participant_uuid);
        $store = $this->cache->store();
        $inbox = $store->get($inboxKey, []);
        $store->forget($inboxKey);

        if ($activeVoiceGid === null || ! is_array($inbox)) {
            return [];
        }

        return array_values(array_filter(
            $inbox,
            static fn ($item): bool => is_array($item) && ($item['group_id'] ?? '') === $activeVoiceGid
        ));
    }

    public function setDoNotDisturb(MetaverseEvent $event, MetaverseParticipant $participant, bool $enabled): void
    {
        $key = "mv:dnd:{$event->id}:{$participant->participant_uuid}";
        if ($enabled) {
            $this->cache->store()->put($key, 1, 74 * 3600);
        } else {
            $this->cache->store()->forget($key);
        }
    }

    public function isDoNotDisturb(int $eventId, string $participantUuid): bool
    {
        return (bool) $this->cache->store()->get("mv:dnd:{$eventId}:{$participantUuid}", false);
    }

    public function blockParticipant(MetaverseEvent $event, MetaverseParticipant $blocker, string $targetUuid): void
    {
        if ($blocker->participant_uuid === $targetUuid) {
            return;
        }

        DB::table('metaverse_social_blocks')->updateOrInsert(
            [
                'metaverse_event_id' => $event->id,
                'blocker_uuid' => $blocker->participant_uuid,
                'blocked_uuid' => $targetUuid,
            ],
            ['created_at' => now()]
        );

        // Ngắt ngay mọi nhóm voice/text chung với người vừa bị chặn
        $lock = $this->cache->lock("mv:social_lock:{$event->id}", 5);
        if ($lock->get()) {
            try {
                $state = $this->loadSocialState($event->id);
                foreach ([self::CHANNEL_VOICE, self::CHANNEL_TEXT] as $ch) {
                    $g1 = $this->findGroupForParticipant($state, $ch, $blocker->participant_uuid);
                    $g2 = $this->findGroupForParticipant($state, $ch, $targetUuid);
                    if ($g1 !== null && $g1 === $g2) {
                        $this->removeMemberFromChannelLocked($state, $ch, $blocker->participant_uuid);
                    }
                }
                $this->saveSocialState($event->id, $state);
            } finally {
                $lock->release();
            }
        }
    }

    public function reportParticipant(
        MetaverseEvent $event,
        MetaverseParticipant $reporter,
        string $targetUuid,
        string $category,
        ?string $detail = null
    ): int {
        $id = DB::table('metaverse_abuse_reports')->insertGetId([
            'metaverse_event_id' => $event->id,
            'reporter_uuid' => $reporter->participant_uuid,
            'target_uuid' => $targetUuid,
            'category' => $category,
            'detail' => $detail ? trim(strip_tags($detail)) : null,
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->audit->record(
            $event,
            'social.abuse_reported',
            "Khách {$reporter->display_name} báo cáo hành vi ({$category}) đối với {$targetUuid}.",
            'participant',
            $reporter->id,
            'MetaverseParticipant',
            $targetUuid,
            ['report_id' => $id, 'category' => $category]
        );

        return (int) $id;
    }

    public function isBlockedEitherWay(int $eventId, string $uuidA, string $uuidB): bool
    {
        return DB::table('metaverse_social_blocks')
            ->where('metaverse_event_id', $eventId)
            ->where(function ($q) use ($uuidA, $uuidB) {
                $q->where(function ($sub) use ($uuidA, $uuidB) {
                    $sub->where('blocker_uuid', $uuidA)->where('blocked_uuid', $uuidB);
                })->orWhere(function ($sub) use ($uuidA, $uuidB) {
                    $sub->where('blocker_uuid', $uuidB)->where('blocked_uuid', $uuidA);
                });
            })
            ->exists();
    }

    /**
     * Cấp cấu hình truyền tải Voice (ưu tiên LiveKit Scoped Room Token nếu đã cấu hình SFU trong .env,
     * nếu chưa có SFU sẽ dùng WebRTC Peer Signaling được xác thực nhóm tại máy chủ Hosting).
     *
     * @param  array<string, mixed>  $group
     * @return array<string, mixed>
     */
    protected function formatGroupForClient(MetaverseEvent $event, array $group, string $participantUuid): array
    {
        $base = [
            'id' => $group['id'],
            'channel' => $group['channel'],
            'members' => $group['members'],
            'member_version' => (int) ($group['member_version'] ?? 1),
            'messages' => $group['channel'] === self::CHANNEL_TEXT ? ($group['messages'] ?? []) : [],
        ];

        if ($group['channel'] === self::CHANNEL_VOICE) {
            $lkUrl = config('metaverse.realtime.livekit_url');
            $lkKey = config('metaverse.realtime.livekit_api_key');
            $lkSecret = config('metaverse.realtime.livekit_api_secret');

            if (is_string($lkUrl) && $lkUrl !== '' && is_string($lkKey) && $lkKey !== '' && is_string($lkSecret) && $lkSecret !== '') {
                $base['transport'] = [
                    'mode' => 'livekit_sfu',
                    'url' => $lkUrl,
                    'room' => "mv-voice-{$event->id}-{$group['id']}",
                    'token' => $this->mintLiveKitScopedToken($lkKey, $lkSecret, "mv-voice-{$event->id}-{$group['id']}", $participantUuid),
                ];
            } else {
                $base['transport'] = [
                    'mode' => 'hosting_webrtc_signaling',
                    'room' => $group['id'],
                ];
            }
        }

        return $base;
    }

    protected function mintLiveKitScopedToken(string $apiKey, string $apiSecret, string $roomName, string $identity): string
    {
        $now = time();
        $header = $this->b64url((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->b64url((string) json_encode([
            'iss' => $apiKey,
            'sub' => $identity,
            'nbf' => $now - 5,
            'exp' => $now + 900,
            'video' => [
                'roomJoin' => true,
                'room' => $roomName,
                'canPublish' => true,
                'canSubscribe' => true,
                'canPublishData' => false,
            ],
        ]));
        $sig = $this->b64url(hash_hmac('sha256', $header.'.'.$payload, $apiSecret, true));

        return $header.'.'.$payload.'.'.$sig;
    }

    protected function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function findGroupForParticipant(array $state, string $channel, string $uuid): ?string
    {
        foreach (($state['groups'] ?? []) as $gid => $group) {
            if (($group['channel'] ?? '') === $channel && in_array($uuid, $group['members'] ?? [], true)) {
                return (string) $gid;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function removeMemberFromChannelLocked(array &$state, string $channel, string $uuid): bool
    {
        $gid = $this->findGroupForParticipant($state, $channel, $uuid);
        if ($gid === null) {
            return false;
        }

        $members = array_values(array_filter(
            $state['groups'][$gid]['members'],
            static fn (string $m): bool => $m !== $uuid
        ));

        if (count($members) < 2) {
            unset($state['groups'][$gid]);
        } else {
            $state['groups'][$gid]['members'] = $members;
            $state['groups'][$gid]['member_version'] = ((int) ($state['groups'][$gid]['member_version'] ?? 1)) + 1;
            unset($state['groups'][$gid]['out_of_range_since'][$uuid]);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function expireStaleRequests(array &$state, ?int $nowMs = null): bool
    {
        if (! isset($state['requests']) || ! is_array($state['requests'])) {
            $state['requests'] = [];

            return false;
        }

        $now = $nowMs ?? (int) round(microtime(true) * 1000);
        $changed = false;

        foreach (array_keys($state['requests']) as $rid) {
            $req = $state['requests'][$rid];
            if (($req['status'] ?? '') === 'pending' && $now >= (int) ($req['expires_at_ms'] ?? 0)) {
                $state['requests'][$rid]['status'] = 'expired_denied';
                $changed = true;
            } elseif (($req['status'] ?? '') !== 'pending' && ($now - (int) ($req['created_at_ms'] ?? 0)) > 120000) {
                unset($state['requests'][$rid]);
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * @param  array<int, string>  $members
     */
    protected function minDistanceToOtherGroupMembers(
        MetaverseEvent $event,
        string $selfUuid,
        array $members,
        string $instanceId
    ): ?float {
        $min = null;
        foreach ($members as $mUuid) {
            if ($mUuid === $selfUuid) {
                continue;
            }
            $d = $this->spatial->measureDistanceMeters($event, $selfUuid, $mUuid, $instanceId);
            if ($d !== null && ($min === null || $d < $min)) {
                $min = $d;
            }
        }

        return $min;
    }

    /**
     * @return array{groups: array<string, array<string, mixed>>, requests: array<string, array<string, mixed>>}
     */
    protected function loadSocialState(int $eventId): array
    {
        $raw = $this->cache->store()->get($this->socialStateKey($eventId));
        if (is_array($raw) && isset($raw['groups'], $raw['requests'])) {
            return $raw;
        }

        return ['groups' => [], 'requests' => []];
    }

    /**
     * @param  array{groups: array<string, array<string, mixed>>, requests: array<string, array<string, mixed>>}  $state
     */
    protected function saveSocialState(int $eventId, array $state): void
    {
        $this->cache->store()->put($this->socialStateKey($eventId), $state, 7200);
    }

    protected function socialStateKey(int $eventId): string
    {
        return "mv:evt:{$eventId}:social_state";
    }

    protected function voiceInboxKey(int $eventId, string $uuid): string
    {
        return "mv:evt:{$eventId}:voice_inbox:{$uuid}";
    }
}
