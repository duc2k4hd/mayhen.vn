<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseGiftOrder;
use App\Models\MetaverseLivestream;
use App\Models\MetaverseMcBooking;
use App\Models\MetaverseParticipant;
use App\Models\User;
use App\Services\Payments\SepayGatewayService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hệ thống Thương mại & Dịch vụ Trả Phí Bên Trong Đám Cưới 3D (Phase 6 — SePay VietQR & Zero Frontend Trust):
 * 1. Quà tặng hiệu ứng 3D (Pháo hoa hoàng gia, Đèn trời lời chúc vàng, Tháp Champagne, Vinh danh màn hình LED 16:9).
 * 2. Hàng đợi MC trực tiếp trả phí: xếp hàng tất định theo (paid_at ASC, id ASC),
 *    60s No-Show Grace Window, 45s Disconnect Freeze, nút Ngắt Mic khẩn cấp của Chủ thiệp (< 200ms).
 * 3. Đối soát Webhook SePay nguyên tử (DB::transaction + lockForUpdate + chống replay provider_transaction_id + khớp chính xác VND).
 */
class MetaverseCommerceService
{
    public function __construct(
        protected SepayGatewayService $sepayGateway,
        protected MetaverseLivestreamService $livestream,
        protected MetaverseCacheResolver $cache,
        protected MetaverseAuditService $audit
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getGiftCatalog(): array
    {
        $catalog = config('metaverse.gift_catalog', []);

        return is_array($catalog) ? $catalog : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findGiftCatalogItem(string $giftType): ?array
    {
        foreach ($this->getGiftCatalog() as $item) {
            if (($item['type'] ?? '') === $giftType) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Tạo đơn Quà tặng / Hiệu ứng 3D trong đám cưới kèm mã VietQR chuẩn SePay.
     *
     * @return array<string, mixed>
     */
    public function checkoutGiftOrder(
        MetaverseEvent $event,
        MetaverseParticipant $participant,
        string $giftType,
        ?string $wishMessage = null,
        ?string $idempotencyKey = null
    ): array {
        if (! $event->isGuestEnterable()) {
            return ['ok' => false, 'code' => 'EVENT_NOT_ACTIVE', 'message' => 'Sự kiện chưa mở cửa hoặc đã kết thúc.'];
        }

        if ($participant->isBanned()) {
            return ['ok' => false, 'code' => 'PARTICIPANT_BANNED', 'message' => 'Tài khoản của bạn đang bị khóa.'];
        }

        $item = $this->findGiftCatalogItem($giftType);
        if (! $item) {
            return ['ok' => false, 'code' => 'INVALID_GIFT_TYPE', 'message' => 'Gói hiệu ứng 3D không hợp lệ.'];
        }

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = MetaverseGiftOrder::where('idempotency_key', $idempotencyKey)
                ->where('metaverse_event_id', $event->id)
                ->first();
            if ($existing) {
                return [
                    'ok' => true,
                    'order' => $existing,
                    'qr' => $this->buildQrPayload($existing->order_code, (int) $existing->amount_vnd),
                    'catalog_item' => $item,
                ];
            }
        }

        $cleanWish = $wishMessage !== null ? trim(strip_tags($wishMessage)) : null;
        if ($cleanWish === '') {
            $cleanWish = null;
        }

        $order = MetaverseGiftOrder::create([
            'metaverse_event_id' => $event->id,
            'participant_id' => $participant->id,
            'order_code' => $this->generateUniqueOrderCode('MVGF', MetaverseGiftOrder::class),
            'idempotency_key' => $idempotencyKey ?: null,
            'gift_type' => $giftType,
            'sender_name' => $participant->display_name,
            'wish_message' => $cleanWish ? mb_substr($cleanWish, 0, 260, 'UTF-8') : null,
            'amount_vnd' => (int) $item['price_vnd'],
            'payment_status' => MetaverseGiftOrder::PAY_PENDING,
            'expires_at' => now()->addMinutes(15),
        ]);

        return [
            'ok' => true,
            'order' => $order,
            'qr' => $this->buildQrPayload($order->order_code, (int) $order->amount_vnd),
            'catalog_item' => $item,
        ];
    }

    /**
     * Đăng ký hàng đợi làm MC trực tiếp (Zero Frontend Trust — bắt buộc kiểm tra mic & đồng ý quy tắc).
     *
     * @return array<string, mixed>
     */
    public function checkoutMcBooking(
        MetaverseEvent $event,
        MetaverseParticipant $participant,
        bool $micVerified,
        bool $rulesAccepted,
        ?string $idempotencyKey = null
    ): array {
        if (! $event->isGuestEnterable()) {
            return ['ok' => false, 'code' => 'EVENT_NOT_ACTIVE', 'message' => 'Sự kiện chưa mở cửa hoặc đã kết thúc.'];
        }

        $settings = is_array($event->settings_json) ? $event->settings_json : [];
        if (empty($settings['enable_paid_mc'])) {
            return ['ok' => false, 'code' => 'PAID_MC_DISABLED', 'message' => 'Chủ thiệp chưa bật dịch vụ đăng ký MC trực tiếp.'];
        }

        if ($participant->isBanned() || $participant->is_muted_by_host) {
            return ['ok' => false, 'code' => 'MC_RESTRICTED', 'message' => 'Tài khoản của bạn hiện không thể đăng ký làm MC.'];
        }

        if (! $micVerified) {
            return ['ok' => false, 'code' => 'MIC_REQUIRED', 'message' => 'Vui lòng hoàn tất kiểm tra Microphone trước khi đăng ký làm MC.'];
        }

        if (! $rulesAccepted) {
            return ['ok' => false, 'code' => 'RULES_REQUIRED', 'message' => 'Bạn cần đồng ý quy tắc phát ngôn lịch sự trước khi đăng ký.'];
        }

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = MetaverseMcBooking::where('idempotency_key', $idempotencyKey)
                ->where('metaverse_event_id', $event->id)
                ->first();
            if ($existing) {
                return [
                    'ok' => true,
                    'booking' => $existing,
                    'qr' => $this->buildQrPayload($existing->order_code, (int) $existing->amount_vnd),
                ];
            }
        }

        $priceVnd = max(10000, (int) ($settings['paid_mc_price_vnd'] ?? config('metaverse.mc_defaults.price_vnd', 199000)));
        $durationSec = max(30, (int) ($settings['paid_mc_duration_sec'] ?? config('metaverse.mc_defaults.duration_seconds', 180)));
        $ttlMin = max(5, (int) config('metaverse.mc_defaults.checkout_ttl_minutes', 10));

        $booking = MetaverseMcBooking::create([
            'metaverse_event_id' => $event->id,
            'participant_id' => $participant->id,
            'order_code' => $this->generateUniqueOrderCode('MVMC', MetaverseMcBooking::class),
            'idempotency_key' => $idempotencyKey ?: null,
            'display_name' => $participant->display_name,
            'duration_seconds' => $durationSec,
            'remaining_seconds' => $durationSec,
            'amount_vnd' => $priceVnd,
            'payment_status' => MetaverseMcBooking::PAY_PENDING,
            'queue_status' => MetaverseMcBooking::QUEUE_WAITING_PAYMENT,
            'expires_at' => now()->addMinutes($ttlMin),
        ]);

        return [
            'ok' => true,
            'booking' => $booking,
            'qr' => $this->buildQrPayload($booking->order_code, $priceVnd),
        ];
    }

    /**
     * Xử lý đối soát thanh toán nguyên tử từ Webhook SePay cho cả MVMC* (Paid MC) và MVGF* (Quà hiệu ứng 3D).
     *
     * @return array{ok: bool, http_status: int, log_level: string, message: string, type?: string, order_code?: string}
     */
    public function settleFromWebhook(string $orderCode, int $amountVnd, ?string $providerTransId = null): array
    {
        $code = strtoupper(trim($orderCode));
        $txId = $providerTransId !== null && trim($providerTransId) !== '' ? trim($providerTransId) : null;

        if (str_starts_with($code, 'MVMC')) {
            return $this->settleMcBookingLocked($code, $amountVnd, $txId);
        }

        if (str_starts_with($code, 'MVGF')) {
            return $this->settleGiftOrderLocked($code, $amountVnd, $txId);
        }

        return [
            'ok' => false,
            'http_status' => 404,
            'log_level' => 'warning',
            'message' => 'Mã đơn hàng Metaverse không hợp lệ.',
        ];
    }

    /**
     * Điều phối hàng đợi MC tất định 100% theo (paid_at ASC, id ASC) + 60s No-Show Grace Window + đồng bộ Cache.
     *
     * @return array<string, mixed>
     */
    public function advanceMcQueue(MetaverseEvent $event, ?Carbon $nowOverride = null): array
    {
        $now = $nowOverride ?? now();
        $liveState = $this->livestream->getLiveState($event);
        $isLivestreamLive = ($liveState['status'] ?? '') === MetaverseLivestream::STATUS_LIVE;

        $graceSec = (int) config('metaverse.mc_defaults.no_show_grace_seconds', 60);
        $freezeSec = (int) config('metaverse.mc_defaults.disconnect_freeze_seconds', 45);
        $maxRequeues = (int) config('metaverse.mc_defaults.max_requeues', 1);

        DB::transaction(function () use ($event, $now, $isLivestreamLive, $graceSec, $freezeSec, $maxRequeues): void {
            // 1. Kết thúc lượt LIVE đã hết thời lượng
            $liveBooking = MetaverseMcBooking::where('metaverse_event_id', $event->id)
                ->where('queue_status', MetaverseMcBooking::QUEUE_LIVE)
                ->lockForUpdate()
                ->first();

            if ($liveBooking && $liveBooking->started_at) {
                $elapsed = $liveBooking->started_at->diffInSeconds($now, false);
                if ($elapsed >= (int) $liveBooking->remaining_seconds) {
                    $liveBooking->update([
                        'queue_status' => MetaverseMcBooking::QUEUE_COMPLETED,
                        'remaining_seconds' => 0,
                        'ended_at' => $now,
                    ]);
                    $liveBooking = null;
                }
            }

            // 2. Xử lý lượt tạm đóng băng do mất kết nối quá 45s
            $pausedBooking = MetaverseMcBooking::where('metaverse_event_id', $event->id)
                ->where('queue_status', MetaverseMcBooking::QUEUE_PAUSED_DISCONNECT)
                ->lockForUpdate()
                ->first();

            if ($pausedBooking && $pausedBooking->disconnected_at) {
                if ($pausedBooking->disconnected_at->diffInSeconds($now, false) >= $freezeSec) {
                    $pausedBooking->update([
                        'queue_status' => MetaverseMcBooking::QUEUE_COMPLETED,
                        'ended_at' => $now,
                    ]);
                    $pausedBooking = null;
                }
            }

            // 3. Xử lý lượt CALLING vượt 60s No-Show Grace Window
            $callingBooking = MetaverseMcBooking::where('metaverse_event_id', $event->id)
                ->where('queue_status', MetaverseMcBooking::QUEUE_CALLING)
                ->lockForUpdate()
                ->first();

            if ($callingBooking && $callingBooking->called_at) {
                if ($callingBooking->called_at->diffInSeconds($now, false) >= $graceSec) {
                    if ((int) $callingBooking->no_show_requeued_count < $maxRequeues) {
                        $callingBooking->update([
                            'queue_status' => MetaverseMcBooking::QUEUE_QUEUED,
                            'called_at' => null,
                            'paid_at' => $now, // Đưa xuống cuối hàng đợi 1 lần
                            'no_show_requeued_count' => ((int) $callingBooking->no_show_requeued_count) + 1,
                        ]);
                    } else {
                        $callingBooking->update([
                            'queue_status' => MetaverseMcBooking::QUEUE_NO_SHOW,
                            'ended_at' => $now,
                        ]);
                    }
                    $callingBooking = null;
                }
            }

            // 4. Nếu sân khấu đang trống và không Livestream -> gọi người tiếp theo đúng thứ tự (paid_at ASC, id ASC)
            if (! $isLivestreamLive && ! $liveBooking && ! $pausedBooking && ! $callingBooking) {
                $next = MetaverseMcBooking::where('metaverse_event_id', $event->id)
                    ->where('payment_status', MetaverseMcBooking::PAY_PAID)
                    ->where('queue_status', MetaverseMcBooking::QUEUE_QUEUED)
                    ->orderBy('paid_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($next) {
                    $next->update([
                        'queue_status' => MetaverseMcBooking::QUEUE_CALLING,
                        'called_at' => $now,
                    ]);
                }
            }
        });

        return $this->refreshMcQueueCache($event, $now);
    }

    /**
     * Khách xác nhận lên sân khấu khi đang được CALLING (hoặc khôi phục sau khi rớt mạng trong 45s).
     *
     * @return array<string, mixed>
     */
    public function startMcTurn(MetaverseEvent $event, MetaverseParticipant $participant, int $bookingId): array
    {
        $liveState = $this->livestream->getLiveState($event);
        if (($liveState['status'] ?? '') === MetaverseLivestream::STATUS_LIVE) {
            return ['ok' => false, 'code' => 'LIVESTREAM_ACTIVE', 'message' => 'Chủ thiệp đang phát Livestream trực tiếp, lượt MC của bạn sẽ được giữ nguyên sau khi Livestream kết thúc.'];
        }

        $booking = MetaverseMcBooking::where('metaverse_event_id', $event->id)
            ->where('participant_id', $participant->id)
            ->find($bookingId);

        if (! $booking) {
            return ['ok' => false, 'code' => 'BOOKING_NOT_FOUND', 'message' => 'Không tìm thấy lượt đăng ký MC của bạn.'];
        }

        if (! in_array($booking->queue_status, [MetaverseMcBooking::QUEUE_CALLING, MetaverseMcBooking::QUEUE_PAUSED_DISCONNECT], true)) {
            return ['ok' => false, 'code' => 'NOT_YOUR_TURN', 'message' => 'Chưa đến lượt phát biểu của bạn hoặc lượt đã kết thúc.'];
        }

        $booking->update([
            'queue_status' => MetaverseMcBooking::QUEUE_LIVE,
            'started_at' => now(),
            'disconnected_at' => null,
        ]);

        $this->audit->record(
            $event,
            'mc.started',
            "Khách {$participant->display_name} bắt đầu phát biểu MC trực tiếp ({$booking->remaining_seconds}s).",
            'participant',
            $participant->id,
            'MetaverseMcBooking',
            (string) $booking->id
        );

        $snapshot = $this->refreshMcQueueCache($event);

        return [
            'ok' => true,
            'message' => 'Bạn đã lên sân khấu MC! Nhạc nền đã tự động giảm để toàn thể khách mời lắng nghe.',
            'booking' => $booking->fresh(),
            'mc_queue' => $snapshot,
        ];
    }

    /**
     * Nút Ngắt Mic Khẩn Cấp của Chủ thiệp (< 200ms) — dừng ngay lượt MC và ghi Audit Log.
     *
     * @return array<string, mixed>
     */
    public function terminateMcByHost(MetaverseEvent $event, User $host, int $bookingId, ?string $reason = null): array
    {
        $booking = MetaverseMcBooking::where('metaverse_event_id', $event->id)->findOrFail($bookingId);

        $booking->update([
            'queue_status' => MetaverseMcBooking::QUEUE_TERMINATED_BY_HOST,
            'ended_at' => now(),
            'meta_json' => array_merge($booking->meta_json ?? [], [
                'terminated_reason' => $reason ?: 'Chủ thiệp ngắt quyền phát biểu sân khấu.',
                'terminated_by_user_id' => $host->id,
            ]),
        ]);

        $this->audit->record(
            $event,
            'mc.terminated_by_host',
            "Chủ thiệp ngắt mic khẩn cấp đối với MC {$booking->display_name} (Mã {$booking->order_code}).",
            'host',
            $host->id,
            'MetaverseMcBooking',
            (string) $booking->id,
            ['reason' => $reason]
        );

        $snapshot = $this->advanceMcQueue($event);

        return [
            'ok' => true,
            'message' => "Đã ngắt mic sân khấu đối với {$booking->display_name}.",
            'mc_queue' => $snapshot,
        ];
    }

    /**
     * Đọc nhanh hàng đợi MC từ Cache (Zero SQL trong /sync).
     *
     * @return array<string, mixed>
     */
    public function getMcQueueSnapshot(MetaverseEvent $event): array
    {
        $cached = $this->cache->store()->get($this->mcQueueKey($event->id));
        if (is_array($cached)) {
            return $cached;
        }

        return [
            'active_mc' => null,
            'calling_mc' => null,
            'queued_count' => 0,
            'queue' => [],
            'updated_at_ms' => 0,
        ];
    }

    /**
     * Đọc các hiệu ứng Quà 3D đã thanh toán trong 30 giây gần nhất (Zero SQL trong /sync).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveFxEvents(MetaverseEvent $event): array
    {
        $raw = $this->cache->store()->get($this->fxQueueKey($event->id), []);
        if (! is_array($raw)) {
            return [];
        }

        $nowMs = (int) round(microtime(true) * 1000);

        return array_values(array_filter(
            $raw,
            static fn ($fx): bool => is_array($fx) && (int) ($fx['expires_at_ms'] ?? 0) > $nowMs
        ));
    }

    /**
     * Lưu hiệu ứng 3D mới vào bộ đệm phát toàn sảnh.
     *
     * @param  array<string, mixed>  $fx
     */
    public function pushFxEvent(MetaverseEvent $event, array $fx): void
    {
        $list = $this->getActiveFxEvents($event);
        $list[] = $fx;
        $this->cache->store()->put($this->fxQueueKey($event->id), array_slice($list, -20), 120);
    }

    /**
     * @return array{ok: bool, http_status: int, log_level: string, message: string, type: string, order_code: string}
     */
    protected function settleMcBookingLocked(string $orderCode, int $amountVnd, ?string $providerTransId): array
    {
        $result = DB::transaction(function () use ($orderCode, $amountVnd, $providerTransId): array {
            $booking = MetaverseMcBooking::with('event')
                ->where('order_code', $orderCode)
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                return ['ok' => false, 'http_status' => 404, 'log_level' => 'warning', 'message' => 'Không tìm thấy đơn đăng ký MC.', 'type' => 'mc', 'order_code' => $orderCode];
            }

            if ($booking->payment_status === MetaverseMcBooking::PAY_PAID) {
                return ['ok' => true, 'http_status' => 200, 'log_level' => 'info', 'message' => 'Đơn đăng ký MC đã được thanh toán trước đó.', 'type' => 'mc', 'order_code' => $orderCode];
            }

            if ($providerTransId !== null && MetaverseMcBooking::where('provider_transaction_id', $providerTransId)->exists()) {
                return ['ok' => false, 'http_status' => 409, 'log_level' => 'warning', 'message' => 'Mã giao dịch ngân hàng đã được sử dụng.', 'type' => 'mc', 'order_code' => $orderCode];
            }

            if ($amountVnd !== (int) $booking->amount_vnd) {
                return ['ok' => false, 'http_status' => 400, 'log_level' => 'warning', 'message' => 'Số tiền chuyển khoản không khớp đơn MC.', 'type' => 'mc', 'order_code' => $orderCode];
            }

            $booking->update([
                'payment_status' => MetaverseMcBooking::PAY_PAID,
                'queue_status' => MetaverseMcBooking::QUEUE_QUEUED,
                'provider_transaction_id' => $providerTransId,
                'paid_at' => now(),
            ]);

            return [
                'ok' => true,
                'http_status' => 200,
                'log_level' => 'success',
                'message' => "Đã xác nhận thanh toán lượt MC {$orderCode}.",
                'type' => 'mc',
                'order_code' => $orderCode,
                'event' => $booking->event,
                'booking' => $booking,
            ];
        });

        if (! empty($result['event']) && ! empty($result['booking'])) {
            $event = $result['event'];
            $booking = $result['booking'];
            $this->audit->record(
                $event,
                'mc.paid',
                "Xác nhận thanh toán SePay cho lượt MC {$booking->display_name} ({$orderCode} — ".number_format($amountVnd).'đ).',
                'system',
                null,
                'MetaverseMcBooking',
                (string) $booking->id,
                ['provider_transaction_id' => $providerTransId, 'amount_vnd' => $amountVnd]
            );
            $this->advanceMcQueue($event);
            unset($result['event'], $result['booking']);
        }

        return $result;
    }

    /**
     * @return array{ok: bool, http_status: int, log_level: string, message: string, type: string, order_code: string}
     */
    protected function settleGiftOrderLocked(string $orderCode, int $amountVnd, ?string $providerTransId): array
    {
        $result = DB::transaction(function () use ($orderCode, $amountVnd, $providerTransId): array {
            $order = MetaverseGiftOrder::with('event')
                ->where('order_code', $orderCode)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return ['ok' => false, 'http_status' => 404, 'log_level' => 'warning', 'message' => 'Không tìm thấy đơn quà hiệu ứng 3D.', 'type' => 'gift', 'order_code' => $orderCode];
            }

            if ($order->payment_status === MetaverseGiftOrder::PAY_PAID) {
                return ['ok' => true, 'http_status' => 200, 'log_level' => 'info', 'message' => 'Đơn quà hiệu ứng 3D đã được thanh toán trước đó.', 'type' => 'gift', 'order_code' => $orderCode];
            }

            if ($providerTransId !== null && MetaverseGiftOrder::where('provider_transaction_id', $providerTransId)->exists()) {
                return ['ok' => false, 'http_status' => 409, 'log_level' => 'warning', 'message' => 'Mã giao dịch ngân hàng đã được sử dụng.', 'type' => 'gift', 'order_code' => $orderCode];
            }

            if ($amountVnd !== (int) $order->amount_vnd) {
                return ['ok' => false, 'http_status' => 400, 'log_level' => 'warning', 'message' => 'Số tiền chuyển khoản không khớp đơn quà 3D.', 'type' => 'gift', 'order_code' => $orderCode];
            }

            $order->update([
                'payment_status' => MetaverseGiftOrder::PAY_PAID,
                'provider_transaction_id' => $providerTransId,
                'paid_at' => now(),
                'triggered_at' => now(),
            ]);

            return [
                'ok' => true,
                'http_status' => 200,
                'log_level' => 'success',
                'message' => "Đã kích hoạt quà hiệu ứng 3D {$orderCode}.",
                'type' => 'gift',
                'order_code' => $orderCode,
                'event' => $order->event,
                'order' => $order,
            ];
        });

        if (! empty($result['event']) && ! empty($result['order'])) {
            $event = $result['event'];
            $order = $result['order'];
            $catalogItem = $this->findGiftCatalogItem($order->gift_type);
            $durSec = (int) ($catalogItem['duration_seconds'] ?? 25);
            $nowMs = (int) round(microtime(true) * 1000);

            $this->pushFxEvent($event, [
                'id' => 'fx_'.$order->id.'_'.$order->order_code,
                'gift_type' => $order->gift_type,
                'label' => $catalogItem['label'] ?? $order->gift_type,
                'icon' => $catalogItem['icon'] ?? '✨',
                'sender_name' => $order->sender_name,
                'wish_message' => $order->wish_message,
                'duration_seconds' => $durSec,
                'created_at_ms' => $nowMs,
                'expires_at_ms' => $nowMs + ($durSec * 1000),
            ]);

            $this->audit->record(
                $event,
                'gift.paid',
                "Khách {$order->sender_name} tặng hiệu ứng {$order->gift_type} ({$orderCode} — ".number_format($amountVnd).'đ).',
                'system',
                null,
                'MetaverseGiftOrder',
                (string) $order->id,
                ['gift_type' => $order->gift_type, 'amount_vnd' => $amountVnd]
            );

            unset($result['event'], $result['order']);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    protected function refreshMcQueueCache(MetaverseEvent $event, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $rows = MetaverseMcBooking::with('participant:id,participant_uuid,display_name')
            ->where('metaverse_event_id', $event->id)
            ->whereIn('queue_status', [
                MetaverseMcBooking::QUEUE_LIVE,
                MetaverseMcBooking::QUEUE_CALLING,
                MetaverseMcBooking::QUEUE_QUEUED,
                MetaverseMcBooking::QUEUE_PAUSED_DISCONNECT,
            ])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $activeMc = null;
        $callingMc = null;
        $queueList = [];

        foreach ($rows as $row) {
            $item = [
                'id' => $row->id,
                'order_code' => $row->order_code,
                'participant_uuid' => $row->participant?->participant_uuid,
                'display_name' => $row->display_name,
                'queue_status' => $row->queue_status,
                'duration_seconds' => (int) $row->duration_seconds,
                'remaining_seconds' => (int) $row->remaining_seconds,
                'called_at_ms' => $row->called_at ? $row->called_at->getTimestampMs() : null,
                'ends_at_ms' => ($row->queue_status === MetaverseMcBooking::QUEUE_LIVE && $row->started_at)
                    ? $row->started_at->copy()->addSeconds((int) $row->remaining_seconds)->getTimestampMs()
                    : null,
            ];

            if ($row->queue_status === MetaverseMcBooking::QUEUE_LIVE) {
                $activeMc = $item;
            } elseif ($row->queue_status === MetaverseMcBooking::QUEUE_CALLING) {
                $callingMc = $item;
            } else {
                $queueList[] = $item;
            }
        }

        $snapshot = [
            'active_mc' => $activeMc,
            'calling_mc' => $callingMc,
            'queued_count' => count($queueList),
            'queue' => $queueList,
            'updated_at_ms' => $now->getTimestampMs(),
        ];

        $this->cache->store()->put($this->mcQueueKey($event->id), $snapshot, 3600);

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildQrPayload(string $orderCode, int $amountVnd): array
    {
        $cfg = $this->sepayGateway->getConfig();
        $bankCode = $cfg['bank_code'] ?: 'ICB';
        $bankAccount = $cfg['bank_account'] ?: 'MAYHEN';
        $accountName = $cfg['bank_account_name'] ?: 'MAY HEN ATELIER';
        $template = $cfg['qr_template'] ?: 'compact2';

        return [
            'vietqr_url' => 'https://img.vietqr.io/image/'
                .rawurlencode($bankCode).'-'
                .rawurlencode($bankAccount).'-'
                .rawurlencode($template).'.png?'
                .http_build_query([
                    'amount' => $amountVnd,
                    'addInfo' => $orderCode,
                    'accountName' => $accountName,
                ]),
            'sepay_qr_url' => 'https://qr.sepay.vn/img?'.http_build_query([
                'acc' => $bankAccount,
                'bank' => $bankCode,
                'amount' => $amountVnd,
                'des' => $orderCode,
                'template' => 'compact',
            ]),
            'bank_info' => [
                'bank_code' => $bankCode,
                'bank_name' => $cfg['bank_name'] ?: 'Ngân hàng Mây Hẹn',
                'account_number' => $bankAccount,
                'account_name' => $accountName,
                'content' => $orderCode,
                'amount_vnd' => $amountVnd,
            ],
        ];
    }

    protected function generateUniqueOrderCode(string $prefix, string $modelClass): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = $prefix.strtoupper(Str::random(8));
            if (! $modelClass::where('order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.strtoupper(bin2hex(random_bytes(4)));
    }

    protected function mcQueueKey(int $eventId): string
    {
        return "mv:evt:{$eventId}:mc_queue";
    }

    protected function fxQueueKey(int $eventId): string
    {
        return "mv:evt:{$eventId}:fx_queue";
    }
}
