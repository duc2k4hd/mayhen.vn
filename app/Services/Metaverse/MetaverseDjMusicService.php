<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseDjTrack;
use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MetaverseDjMusicService
{
    protected const PLAYLIST_CACHE_KEY = 'mv:global:dj_tracks:active_v2';

    public function __construct(
        protected MetaverseCacheResolver $cache
    ) {}

    public function clearPlaylistCache(): void
    {
        Cache::forget(self::PLAYLIST_CACHE_KEY);
        Cache::forget('mv:global:dj_tracks:active_v1');
        Cache::forget('mv:global:dj_tracks:ver_v2');
    }

    public function getPlaylistVersion(): string
    {
        $playlist = $this->getActivePlaylist();

        return substr(md5((string) json_encode(array_map(
            static fn (array $t): string => ($t['id'] ?? 0).':'.($t['category'] ?? '').':'.($t['title'] ?? '').':'.($t['duration_seconds'] ?? 0).':'.($t['format'] ?? '').':'.($t['updated_at_ms'] ?? 0),
            $playlist
        ))), 0, 12);
    }

    /**
     * Tắt toàn bộ bài nhạc đang bật khác trong cùng 1 phân loại để đảm bảo
     * quy tắc: "chỉ được phép 1 nhạc của 1 loại được bật".
     */
    public function deactivateOtherTracksInCategory(string $category, ?int $keepTrackId = null): int
    {
        if (! Schema::hasTable('metaverse_dj_tracks')) {
            return 0;
        }

        $query = MetaverseDjTrack::query()
            ->where('category', $category)
            ->where('is_active', true);

        if ($keepTrackId !== null) {
            $query->where('id', '!=', $keepTrackId);
        }

        $affectedIds = $query->pluck('id')->all();
        if ($affectedIds === []) {
            return 0;
        }

        $updated = MetaverseDjTrack::query()
            ->whereIn('id', $affectedIds)
            ->update(['is_active' => false]);

        foreach ($affectedIds as $oldId) {
            Cache::forget("mv:global:dj_track_row:{$oldId}");
        }
        $this->clearPlaylistCache();

        return $updated;
    }

    /**
     * Chuẩn hóa dữ liệu cũ trong DB: mỗi phân loại chỉ giữ lại duy nhất bài được bật sau cùng
     * (updated_at DESC, id DESC), tự động tắt mọi bài cũ hơn cùng phân loại.
     */
    public function enforceSingleActivePerCategory(): int
    {
        if (! Schema::hasTable('metaverse_dj_tracks')) {
            return 0;
        }

        $activeTracks = MetaverseDjTrack::query()
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $seenCategories = [];
        $disableIds = [];

        foreach ($activeTracks as $track) {
            $cat = (string) $track->category;
            if (isset($seenCategories[$cat])) {
                $disableIds[] = (int) $track->id;
            } else {
                $seenCategories[$cat] = (int) $track->id;
            }
        }

        if ($disableIds === []) {
            return 0;
        }

        $updated = MetaverseDjTrack::query()
            ->whereIn('id', $disableIds)
            ->update(['is_active' => false]);

        foreach ($disableIds as $oldId) {
            Cache::forget("mv:global:dj_track_row:{$oldId}");
        }
        $this->clearPlaylistCache();

        return $updated;
    }

    /**
     * Tra cứu bài nhạc DJ đang bật qua bộ đệm Cache (0 SQL khi phát luồng HTTP 206 Byte-Range).
     */
    public function findCachedActiveTrack(int $trackId): ?MetaverseDjTrack
    {
        $playlist = $this->getActivePlaylist();
        $inPlaylist = false;
        foreach ($playlist as $row) {
            if ((int) ($row['id'] ?? 0) === $trackId) {
                $inPlaylist = true;
                break;
            }
        }
        if (! $inPlaylist) {
            return null;
        }

        $key = "mv:global:dj_track_row:{$trackId}";
        $cached = Cache::get($key);
        if (is_array($cached) && ! empty($cached['id'])) {
            $m = new MetaverseDjTrack;
            $m->setRawAttributes($cached, true);
            $m->exists = true;

            return $m;
        }

        $found = MetaverseDjTrack::query()->where('id', $trackId)->where('is_active', true)->first();
        if (! $found) {
            return null;
        }

        Cache::put($key, $found->getAttributes(), 120);

        return $found;
    }

    public function resetEventDeckState(int $eventId): void
    {
        $this->cache->store()->forget($this->deckStateKey($eventId));
    }

    /**
     * Xóa sạch file nhạc lưu trong storage/app/private (và dọn luôn disk public cũ nếu còn tồn tại).
     * Không bao giờ xóa tài nguyên tĩnh dùng chung trong /assets/.
     */
    public function deleteStoredAudioFile(MetaverseDjTrack $track): void
    {
        if (! $track->isPrivateStoragePath()) {
            return;
        }

        $rel = ltrim(str_replace('\\', '/', (string) $track->audio_path), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return;
        }

        if (Storage::disk(MetaverseDjTrack::PRIVATE_DISK)->exists($rel)) {
            Storage::disk(MetaverseDjTrack::PRIVATE_DISK)->delete($rel);
        }
        if (Storage::disk('public')->exists($rel)) {
            Storage::disk('public')->delete($rel);
        }
    }

    /**
     * Đảm bảo luôn có danh sách nhạc mặc định sẵn sàng nếu Admin chưa thêm bài nào.
     */
    public function ensureStarterTracksIfEmpty(): void
    {
        if (! Schema::hasTable('metaverse_dj_tracks')) {
            return;
        }
        if (MetaverseDjTrack::query()->exists()) {
            return;
        }

        $defaults = [
            ['file' => 'golden-hour.mp3', 'title' => 'Golden Hour — Royal Night Club Mix', 'artist' => 'JVKE / Mayhen Lounge', 'category' => MetaverseDjTrack::CATEGORY_BOTH, 'duration' => 210, 'bpm' => 118],
            ['file' => 'until-i-found-you.mp3', 'title' => 'Until I Found You — Sunset Gala Groove', 'artist' => 'Stephen Sanchez / Mayhen Remix', 'category' => MetaverseDjTrack::CATEGORY_BOTH, 'duration' => 180, 'bpm' => 120],
            ['file' => 'beautiful-in-white.mp3', 'title' => 'Beautiful In White — Royal Ballroom Edition', 'artist' => 'Shane Filan', 'category' => MetaverseDjTrack::CATEGORY_WEDDING_BGM, 'duration' => 232, 'bpm' => 98],
            ['file' => 'a-thousand-years.mp3', 'title' => 'A Thousand Years — Acoustic Champagne', 'artist' => 'Christina Perri', 'category' => MetaverseDjTrack::CATEGORY_WEDDING_BGM, 'duration' => 285, 'bpm' => 96],
            ['file' => 'marry-me.mp3', 'title' => 'Marry Me — Starlight Dance Floor', 'artist' => 'Train', 'category' => MetaverseDjTrack::CATEGORY_BOTH, 'duration' => 206, 'bpm' => 114],
            ['file' => 'cant-help-falling-in-love.mp3', 'title' => 'Can\'t Help Falling In Love — Slow Glow', 'artist' => 'Elvis / Wedding Strings', 'category' => MetaverseDjTrack::CATEGORY_WEDDING_BGM, 'duration' => 182, 'bpm' => 92],
            ['file' => 'canon-in-d.mp3', 'title' => 'Canon In D — Ceremony Grand Entrance', 'artist' => 'Pachelbel Orchestra', 'category' => MetaverseDjTrack::CATEGORY_WEDDING_BGM, 'duration' => 240, 'bpm' => 90],
            ['file' => 'river-flows-in-you.mp3', 'title' => 'River Flows In You — Midnight Piano', 'artist' => 'Yiruma', 'category' => MetaverseDjTrack::CATEGORY_WEDDING_BGM, 'duration' => 190, 'bpm' => 94],
        ];

        $order = 1;
        $lastIdxPerCategory = [];
        foreach ($defaults as $idx => $item) {
            $rel = '/assets/client/audio/'.$item['file'];
            if (! file_exists(public_path(ltrim($rel, '/')))) {
                continue;
            }
            $lastIdxPerCategory[$item['category']] = $idx;
        }

        foreach ($defaults as $idx => $item) {
            $rel = '/assets/client/audio/'.$item['file'];
            if (! file_exists(public_path(ltrim($rel, '/')))) {
                continue;
            }
            // Quy tắc 1 bài/loại được bật: chỉ kích hoạt bài cuối cùng cho mỗi phân loại
            $isActiveDefault = ($lastIdxPerCategory[$item['category']] ?? -1) === $idx;
            MetaverseDjTrack::create([
                'title' => $item['title'],
                'artist' => $item['artist'],
                'category' => $item['category'],
                'source_type' => MetaverseDjTrack::SOURCE_UPLOAD,
                'audio_path' => $rel,
                'duration_seconds' => $item['duration'],
                'bpm' => $item['bpm'],
                'sort_order' => $order++,
                'is_active' => $isActiveDefault,
            ]);
        }

        $this->clearPlaylistCache();
    }

    /**
     * Trả về danh sách bài nhạc đang kích hoạt theo đúng quy tắc:
     * - Chỉ tối đa 1 bài đang bật cho mỗi phân loại (category).
     * - Nếu có nhiều bài đang bật (giữa các phân loại khác nhau hoặc dữ liệu cũ), luôn ưu tiên bài được bật sau cùng (updated_at DESC, id DESC) lên đầu!
     * (0 SQL trên Cache Hit!)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActivePlaylist(): array
    {
        $existing = Cache::get(self::PLAYLIST_CACHE_KEY);
        if (is_array($existing)) {
            return $existing;
        }

        if (! Schema::hasTable('metaverse_dj_tracks')) {
            return [];
        }

        $this->ensureStarterTracksIfEmpty();

        /** @var array<int, array<string, mixed>> $cached */
        $cached = Cache::remember(self::PLAYLIST_CACHE_KEY, 600, static function (): array {
            $rows = MetaverseDjTrack::query()
                ->where('is_active', true)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get();

            $pickedByCategory = [];
            foreach ($rows as $track) {
                $cat = (string) $track->category;
                if (isset($pickedByCategory[$cat])) {
                    continue;
                }
                $payload = $track->toDeckPayload();
                if (empty($payload['has_stream']) && empty($payload['url']) && empty($payload['youtube_id'])) {
                    continue;
                }
                $pickedByCategory[$cat] = $payload;
            }

            // Đã sắp theo updated_at DESC, id DESC -> phần tử đầu tiên luôn là bài bật sau cùng!
            return array_values($pickedByCategory);
        });

        return $cached;
    }

    /**
     * Danh sách bài nhạc hợp lệ cho khung giờ Đêm Nhạc DJ (category = dj_party hoặc both).
     * Đã sắp sẵn theo bài bật sau cùng đứng đầu (0 SQL trên Cache Hit).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDjPlaylist(): array
    {
        return array_values(array_filter(
            $this->getActivePlaylist(),
            static fn (array $t): bool => in_array($t['category'] ?? '', [
                MetaverseDjTrack::CATEGORY_DJ_PARTY,
                MetaverseDjTrack::CATEGORY_BOTH,
            ], true)
        ));
    }

    /**
     * Bài nhạc nền Lễ Cưới duy nhất được phát ngoài giờ DJ (category = wedding_bgm hoặc both).
     * Nếu có nhiều bài hợp lệ đang bật (vd: 1 wedding_bgm và 1 both), chỉ chọn bài được bật SAU CÙNG!
     *
     * @return array<string, mixed>|null
     */
    public function getActiveWeddingBgmTrack(): ?array
    {
        foreach ($this->getActivePlaylist() as $track) {
            if (in_array($track['category'] ?? '', [
                MetaverseDjTrack::CATEGORY_WEDDING_BGM,
                MetaverseDjTrack::CATEGORY_BOTH,
            ], true)) {
                return $track;
            }
        }

        return null;
    }

    /**
     * Tính trạng thái phát nhạc DJ chia sẻ toàn phòng tại thời điểm hiện tại (đồng bộ 100% giữa mọi tài khoản,
     * tự động chuyển nối tiếp sang bài kế tiếp khi hết bài qua hàng giờ playlist!).
     *
     * @return array<string, mixed>
     */
    public function getDeckSnapshot(
        MetaverseEvent $event,
        bool $includePlaylist = true,
        ?MetaverseParticipant $participant = null,
        bool $defaultCanControl = false,
        bool $djModeActive = true
    ): array {
        $playlist = $this->getDjPlaylist();
        $weddingBgmTrack = $this->getActiveWeddingBgmTrack();
        $playlistVer = $this->getPlaylistVersion();
        $totalDuration = array_sum(array_map(static fn (array $t): int => max(15, (int) $t['duration_seconds']), $playlist));
        $nowMs = (int) round(microtime(true) * 1000);
        $canControl = $participant ? $participant->canControlDjDeck() : $defaultCanControl;

        if ($playlist === []) {
            return [
                'has_tracks' => false,
                'dj_mode_active' => $djModeActive,
                'is_playing' => false,
                'can_control' => $canControl,
                'last_action' => 'init',
                'revision' => 0,
                'playlist_ver' => $playlistVer,
                'track_id' => null,
                'track_index' => 0,
                'current_track' => null,
                'wedding_bgm_track' => $weddingBgmTrack,
                'position_sec' => 0.0,
                'server_now_ms' => $nowMs,
                'total_tracks' => 0,
                'total_duration_seconds' => 0,
                'total_duration_formatted' => '00:00',
                'updated_by_name' => null,
                'playlist' => $includePlaylist ? [] : null,
            ];
        }

        // Quy tắc "nếu có nhiều nhạc thì chỉ phát nhạc bật cuối":
        // $playlist đã sắp theo updated_at DESC, id DESC nên $playlist[0] luôn là bài DJ được bật sau cùng!
        $latestDjTrack = $playlist[0];
        $latestActivatedMs = (int) ($latestDjTrack['updated_at_ms'] ?? 0);

        $store = $this->cache->store();
        $key = $this->deckStateKey($event->id);
        $raw = $store->get($key);

        // Kiểm tra xem bài đang neo có còn nằm trong danh sách DJ đang bật không
        $anchorIdx = null;
        if (is_array($raw) && ! empty($raw['track_id'])) {
            foreach ($playlist as $i => $t) {
                if ((int) $t['id'] === (int) $raw['track_id']) {
                    $anchorIdx = $i;
                    break;
                }
            }
        }

        // Nếu chưa khởi tạo, hoặc bài cũ đã bị tắt/xóa, hoặc Admin vừa bật bài mới hơn sau thao tác cuối -> tự chuyển sang bài bật cuối!
        $rawUpdatedMs = is_array($raw) ? (int) ($raw['updated_at_ms'] ?? 0) : 0;
        $shouldSwitchToLatest = $anchorIdx === null
            || ($latestActivatedMs > 0 && $latestActivatedMs > $rawUpdatedMs && (int) ($raw['track_id'] ?? 0) !== (int) $latestDjTrack['id']);

        if ($shouldSwitchToLatest) {
            $prevRev = is_array($raw) ? (int) ($raw['revision'] ?? 0) : 0;
            $raw = [
                'track_id' => $latestDjTrack['id'],
                'is_playing' => true,
                'anchor_position_sec' => 0.0,
                'anchor_server_ms' => $nowMs,
                'last_action' => 'init',
                'updated_by_name' => 'Hệ thống DJ Mây Hẹn',
                'updated_by_uuid' => null,
                'updated_at_ms' => max($nowMs, $latestActivatedMs),
                'revision' => $prevRev + 1,
            ];
            $store->put($key, $raw, 86400);
            $anchorIdx = 0;
        }

        $isPlaying = $djModeActive && (bool) ($raw['is_playing'] ?? true);
        $anchorPos = max(0.0, (float) ($raw['anchor_position_sec'] ?? 0.0));
        $anchorMs = (int) ($raw['anchor_server_ms'] ?? $nowMs);
        $elapsed = $isPlaying ? max(0.0, ($nowMs - $anchorMs) / 1000.0) : 0.0;

        // Phát lặp bài hiện tại (nếu chỉ có 1 bài) hoặc nối tiếp trong danh sách đang bật
        $currentTrack = $playlist[$anchorIdx];
        $trackDur = max(15.0, (float) ($currentTrack['duration_seconds'] ?? 210));
        $currentPos = fmod($anchorPos + $elapsed, $trackDur);

        return [
            'has_tracks' => true,
            'dj_mode_active' => $djModeActive,
            'is_playing' => $isPlaying,
            'can_control' => $canControl,
            'last_action' => (string) ($raw['last_action'] ?? 'init'),
            'revision' => (int) ($raw['revision'] ?? 1),
            'playlist_ver' => $playlistVer,
            'track_id' => $currentTrack['id'],
            'track_index' => $anchorIdx,
            'current_track' => $currentTrack,
            'wedding_bgm_track' => $weddingBgmTrack,
            'position_sec' => round($currentPos, 2),
            'server_now_ms' => $nowMs,
            'total_tracks' => count($playlist),
            'total_duration_seconds' => $totalDuration,
            'total_duration_formatted' => MetaverseDjTrack::formatSeconds($totalDuration),
            'updated_by_name' => $raw['updated_by_name'] ?? null,
            'updated_at_ms' => (int) ($raw['updated_at_ms'] ?? $nowMs),
            'playlist' => $includePlaylist ? $playlist : null,
        ];
    }

    /**
     * Chỉ khách có mã VIP (is_vip / role vip) hoặc Chủ tiệc (host / cohost) mới có quyền đổi bài, tua nhạc hoặc tạm dừng/phát tiếp
     * và chỉ được phép điều khiển khi đang trong khung giờ Đêm Nhạc DJ!
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function applyGuestAction(
        MetaverseEvent $event,
        MetaverseParticipant $participant,
        string $action,
        array $payload = [],
        bool $djModeActive = true
    ): array {
        if (! $djModeActive) {
            return [
                'ok' => false,
                'code' => 'DJ_HOURS_ENDED',
                'message' => 'Đã hết khung giờ Đêm Nhạc DJ — bàn nhạc DJ đã tự động tắt và ẩn.',
            ];
        }

        if (! $participant->canControlDjDeck()) {
            return [
                'ok' => false,
                'code' => 'VIP_REQUIRED',
                'message' => 'Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi nhạc, tạm dừng và tua nhạc DJ.',
            ];
        }

        $playlist = $this->getDjPlaylist();
        if ($playlist === []) {
            return [
                'ok' => false,
                'code' => 'EMPTY_PLAYLIST',
                'message' => 'Danh sách nhạc DJ chưa có bài hát nào đang bật. Admin có thể bật nhạc trong mục Quản Lý Nhạc DJ.',
            ];
        }

        $store = $this->cache->store();
        $rlKey = "mv:rl:djdeck:{$event->id}:{$participant->participant_uuid}";
        $nowMs = (int) round(microtime(true) * 1000);
        $lastActionMs = (int) ($store->get($rlKey) ?? 0);
        if (($nowMs - $lastActionMs) < 350) {
            return [
                'ok' => false,
                'code' => 'RATE_LIMITED',
                'message' => 'Bạn thao tác bàn nhạc quá nhanh, vui lòng chờ giây lát.',
            ];
        }
        $store->put($rlKey, $nowMs, 5);

        $current = $this->getDeckSnapshot($event, false, $participant, false, $djModeActive);
        $count = count($playlist);
        $curIdx = max(0, min($count - 1, (int) ($current['track_index'] ?? 0)));
        $curPos = max(0.0, (float) ($current['position_sec'] ?? 0.0));
        $isPlaying = (bool) ($current['is_playing'] ?? true);
        $nextRev = ((int) ($current['revision'] ?? 0)) + 1;

        $targetIdx = $curIdx;
        $targetPos = $curPos;
        $targetPlaying = $isPlaying;
        $actionSummary = '';

        switch ($action) {
            case 'select':
                $reqId = (int) ($payload['track_id'] ?? 0);
                $foundIdx = null;
                foreach ($playlist as $i => $t) {
                    if ((int) $t['id'] === $reqId) {
                        $foundIdx = $i;
                        break;
                    }
                }
                if ($foundIdx === null) {
                    return [
                        'ok' => false,
                        'code' => 'TRACK_NOT_FOUND',
                        'message' => 'Bài hát đã chọn không còn trong danh sách phát.',
                    ];
                }
                $targetIdx = $foundIdx;
                $targetPos = isset($payload['position_sec']) ? max(0.0, (float) $payload['position_sec']) : 0.0;
                $targetPlaying = true;
                $actionSummary = "đã chọn bài \"{$playlist[$targetIdx]['title']}\"";
                break;

            case 'next':
                $targetIdx = ($curIdx + 1) % $count;
                $targetPos = 0.0;
                $targetPlaying = true;
                $actionSummary = "đã chuyển sang bài \"{$playlist[$targetIdx]['title']}\"";
                break;

            case 'prev':
                $targetIdx = ($curIdx - 1 + $count) % $count;
                $targetPos = 0.0;
                $targetPlaying = true;
                $actionSummary = "đã quay lại bài \"{$playlist[$targetIdx]['title']}\"";
                break;

            case 'seek':
                $dur = max(15, (int) ($playlist[$curIdx]['duration_seconds'] ?? 210));
                $targetPos = max(0.0, min($dur - 1.0, (float) ($payload['position_sec'] ?? 0.0)));
                $actionSummary = 'đã tua nhạc tới '.MetaverseDjTrack::formatSeconds((int) round($targetPos));
                break;

            case 'toggle_play':
                $targetPlaying = isset($payload['is_playing']) ? (bool) $payload['is_playing'] : ! $isPlaying;
                // Nếu tạm dừng, giữ đúng mốc thời gian đang nghe thực tế để lúc phát tiếp chạy mượt không bị nhảy về đầu
                if (! $targetPlaying && isset($payload['position_sec'])) {
                    $reportedPos = max(0.0, (float) $payload['position_sec']);
                    $dur = max(15, (int) ($playlist[$curIdx]['duration_seconds'] ?? 210));
                    if ($reportedPos < ($dur - 0.5) && abs($reportedPos - $curPos) <= 8.0) {
                        $targetPos = $reportedPos;
                    }
                }
                $actionSummary = $targetPlaying ? 'đã tiếp tục phát nhạc DJ' : 'đã tạm dừng nhạc DJ';
                break;

            default:
                return [
                    'ok' => false,
                    'code' => 'INVALID_ACTION',
                    'message' => 'Thao tác bàn nhạc không hợp lệ.',
                ];
        }

        $targetTrack = $playlist[$targetIdx];
        $maxPos = max(0.0, (float) max(15, (int) $targetTrack['duration_seconds']) - 0.5);
        $targetPos = min($targetPos, $maxPos);

        $newState = [
            'track_id' => $targetTrack['id'],
            'is_playing' => $targetPlaying,
            'anchor_position_sec' => round($targetPos, 2),
            'anchor_server_ms' => $nowMs,
            'last_action' => $action,
            'updated_by_name' => $participant->display_name,
            'updated_by_uuid' => $participant->participant_uuid,
            'updated_at_ms' => $nowMs,
            'revision' => $nextRev,
        ];
        $store->put($this->deckStateKey($event->id), $newState, 86400);

        return [
            'ok' => true,
            'message' => "🎧 {$participant->display_name} {$actionSummary}!",
            'dj_deck' => $this->getDeckSnapshot($event, true, $participant, false, $djModeActive),
        ];
    }

    /**
     * Phát luồng âm thanh chuẩn RFC 7233 HTTP 206 Partial Content (Byte-Range) trực tiếp từ storage/app/private
     * giúp HTML5 <audio> tua tức thì mọi giây trên file .m4a / .mp4 / .mp3 dài hàng giờ mà không bao giờ bị giật hay lặp lại đoạn đầu!
     */
    public function streamTrackResponse(MetaverseDjTrack $track, Request $request): StreamedResponse|Response
    {
        $absPath = $track->resolveAbsoluteFilePath();
        if ($absPath === null || ! is_file($absPath) || ! is_readable($absPath)) {
            abort(404, 'Không tìm thấy tệp âm thanh trong kho lưu trữ bảo mật.');
        }

        $fileSize = (int) filesize($absPath);
        if ($fileSize <= 0) {
            abort(404, 'Tệp âm thanh trống hoặc bị lỗi.');
        }

        $mime = $track->resolveMimeType();
        $mtime = (int) (filemtime($absPath) ?: time());
        $etag = '"'.sha1($absPath.'|'.$fileSize.'|'.$mtime).'"';

        $status = 200;
        $start = 0;
        $end = $fileSize - 1;

        $rangeHeader = trim((string) $request->header('Range', ''));
        if ($rangeHeader !== '' && preg_match('/^bytes=(\d*)-(\d*)/i', $rangeHeader, $m) === 1) {
            $rawStart = $m[1];
            $rawEnd = $m[2];

            if ($rawStart === '' && $rawEnd !== '') {
                $suffix = (int) $rawEnd;
                $start = max(0, $fileSize - $suffix);
                $end = $fileSize - 1;
            } else {
                $start = $rawStart !== '' ? (int) $rawStart : 0;
                $end = $rawEnd !== '' ? (int) $rawEnd : ($fileSize - 1);
            }

            if ($end >= $fileSize) {
                $end = $fileSize - 1;
            }

            if ($start < 0 || $start > $end || $start >= $fileSize) {
                return response('', 416, [
                    'Content-Range' => "bytes */{$fileSize}",
                    'Accept-Ranges' => 'bytes',
                ]);
            }

            $status = 206;
        }

        $length = $end - $start + 1;
        $headers = [
            'Content-Type' => $mime,
            'Content-Length' => (string) $length,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=3600',
            'ETag' => $etag,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($status === 206) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$fileSize}";
        }

        if ($request->isMethod('HEAD')) {
            return response('', $status, $headers);
        }

        $isTesting = app()->runningUnitTests();

        return response()->stream(static function () use ($absPath, $start, $length, $isTesting): void {
            $handle = fopen($absPath, 'rb');
            if ($handle === false) {
                return;
            }

            try {
                if ($start > 0) {
                    fseek($handle, $start);
                }

                $remaining = $length;
                $chunkSize = 65536;

                while ($remaining > 0 && ! feof($handle)) {
                    if (! $isTesting && connection_aborted()) {
                        break;
                    }

                    $readLen = (int) min($chunkSize, $remaining);
                    $buffer = fread($handle, $readLen);
                    if ($buffer === false || $buffer === '') {
                        break;
                    }

                    echo $buffer;
                    $remaining -= strlen($buffer);

                    if (! $isTesting) {
                        flush();
                    }
                }
            } finally {
                fclose($handle);
            }
        }, $status, $headers);
    }

    /**
     * Tự động cuộn vị trí phát qua các bài kế tiếp trong danh sách nhiều giờ và lặp vô tận.
     *
     * @param  array<int, array<string, mixed>>  $playlist
     * @return array{0: int, 1: float}
     */
    protected function advancePlaylistPosition(array $playlist, int $startIdx, float $rawPosSec): array
    {
        $count = count($playlist);
        if ($count === 0) {
            return [0, 0.0];
        }

        $totalDur = 0.0;
        foreach ($playlist as $t) {
            $totalDur += max(15.0, (float) ($t['duration_seconds'] ?? 210));
        }

        $remaining = max(0.0, fmod($rawPosSec, max(15.0, $totalDur)));
        $idx = $startIdx % $count;

        for ($step = 0; $step < $count + 1; $step++) {
            $dur = max(15.0, (float) ($playlist[$idx]['duration_seconds'] ?? 210));
            if ($remaining < $dur) {
                return [$idx, $remaining];
            }
            $remaining -= $dur;
            $idx = ($idx + 1) % $count;
        }

        return [$idx, 0.0];
    }

    protected function deckStateKey(int $eventId): string
    {
        return "mv:evt:{$eventId}:dj_deck_v1";
    }
}
