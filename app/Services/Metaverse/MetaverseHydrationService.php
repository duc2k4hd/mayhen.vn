<?php

namespace App\Services\Metaverse;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\MetaverseEvent;
use App\Models\MetaverseSeat;
use App\Models\MetaverseTableMapping;
use App\Models\MetaverseTimelineItem;
use App\Models\MetaverseVenue;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingTable;
use App\Services\PlanAccessService;
use App\Services\WeddingSlideshowService;
use Carbon\Carbon;
use Database\Seeders\MetaverseVenueSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MetaverseHydrationService
{
    public function __construct(
        protected PlanAccessService $planAccess,
        protected MetaverseLifecycleService $lifecycle,
        protected MetaverseAccessCodeService $accessCodes,
        protected MetaverseAuditService $audit,
        protected WeddingSlideshowService $slideshowService
    ) {}

    /**
     * Tạo đám cưới online 3D từ thiệp cưới hiện có (chỉ gói PRO, chống tạo trùng, tự động hút 100% dữ liệu).
     *
     * @return array{event: MetaverseEvent, created: bool, issued_codes: array<int, array<string, mixed>>}
     */
    public function createOrReturnForInvitation(
        User $user,
        Invitation $invitation,
        ?string $venueSlug = null,
        ?string $idempotencyKey = null
    ): array {
        $invitation->loadMissing(['wedding.tables', 'wedding.guests', 'wedding.wishes', 'wedding.keepsake', 'template']);

        if (! $this->ownsInvitation($user, $invitation)) {
            abort(403, 'Bạn không có quyền tạo đám cưới online cho thiệp cưới này.');
        }

        if (! $this->planAccess->hasPlanAtLeast($user, 'pro', $invitation)) {
            abort(403, 'Chỉ tài khoản sở hữu gói PRO hợp lệ mới được phép tạo Đám cưới 3D Online.');
        }

        if ($invitation->isExpired() || $invitation->isPurged()) {
            throw ValidationException::withMessages([
                'invitation' => 'Thiệp cưới đã hết hạn nên không thể khởi tạo đám cưới online.',
            ]);
        }

        // Chống tạo trùng khi bấm nút nhiều lần hoặc trùng idempotency key
        $existing = MetaverseEvent::where('invitation_id', $invitation->id)->first();
        if ($existing) {
            $this->lifecycle->syncEventState($existing);

            return ['event' => $existing, 'created' => false, 'issued_codes' => []];
        }

        if ($idempotencyKey) {
            $byKey = MetaverseEvent::where('idempotency_key', $idempotencyKey)->first();
            if ($byKey) {
                return ['event' => $byKey, 'created' => false, 'issued_codes' => []];
            }
        }

        $venue = $this->resolveVenue($venueSlug);
        $wedding = $invitation->wedding;
        if (! $wedding) {
            throw ValidationException::withMessages([
                'wedding' => 'Không tìm thấy hồ sơ đám cưới gắn với thiệp này.',
            ]);
        }

        return DB::transaction(function () use ($user, $invitation, $wedding, $venue, $idempotencyKey): array {
            // Khóa kiểm tra lại bên trong transaction để chống race condition double-click
            $lockedExisting = MetaverseEvent::where('invitation_id', $invitation->id)
                ->lockForUpdate()
                ->first();
            if ($lockedExisting) {
                return ['event' => $lockedExisting, 'created' => false, 'issued_codes' => []];
            }

            $snapshot = $this->buildSnapshotFromInvitation($invitation, $wedding);
            $weddingDate = $wedding->wedding_date
                ? Carbon::parse($wedding->wedding_date, (string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh'))
                : now((string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh'))->addDays(7);

            $window = $this->lifecycle->computeEventWindow($weddingDate);
            $nowServer = now();
            $initialStatus = $this->lifecycle->evaluateStatusForTime(
                $window['opens_at'],
                $window['ending_starts_at'],
                $window['closes_at'],
                $nowServer
            );

            $eventSlug = $this->generateUniqueSlug($invitation->slug);

            $event = MetaverseEvent::create([
                'uuid' => (string) Str::uuid(),
                'invitation_id' => $invitation->id,
                'wedding_id' => $wedding->id,
                'owner_user_id' => $user->id,
                'venue_id' => $venue->id,
                'slug' => $eventSlug,
                'status' => $initialStatus,
                'timezone' => $window['timezone'],
                'wedding_date' => $weddingDate->format('Y-m-d'),
                'opens_at' => $window['opens_at'],
                'ending_starts_at' => $window['ending_starts_at'],
                'closes_at' => $window['closes_at'],
                'activated_at' => in_array($initialStatus, [MetaverseEvent::STATUS_ACTIVE, MetaverseEvent::STATUS_ENDING], true) ? $nowServer : null,
                'hydrated_snapshot_json' => $snapshot,
                'custom_overrides_json' => [],
                'customized_fields_json' => [],
                'settings_json' => [
                    'allow_public_access' => true,
                    'enable_paid_mc' => false,
                    'paid_mc_price_vnd' => 199000,
                    'paid_mc_duration_sec' => 180,
                    'voice_radius_m' => 10,
                    'seat_grace_sec' => (int) config('metaverse.seat_grace_seconds', 120),
                    'default_view_mode' => 'fpv',
                    'show_weather_fx' => true,
                    'enable_fireworks' => true,
                ],
                'idempotency_key' => $idempotencyKey,
                'last_synced_from_invitation_at' => $nowServer,
            ]);

            $this->hydrateTablesAndSeats($event, $venue, $wedding);
            $this->hydrateDefaultTimeline($event, $venue, $weddingDate);
            $this->lifecycle->syncTimelineItems($event, $nowServer);
            $issuedCodes = $this->accessCodes->seedDefaultCodes($event, $user->id);

            $this->audit->record(
                $event,
                'event.created',
                "Khởi tạo Đám cưới 3D Online từ thiệp #{$invitation->id} ({$invitation->slug}), trạng thái ban đầu: {$initialStatus}.",
                'host',
                $user->id,
                'MetaverseEvent',
                (string) $event->id,
                [
                    'venue_slug' => $venue->slug,
                    'opens_at' => $event->opens_at->toIso8601String(),
                    'closes_at' => $event->closes_at->toIso8601String(),
                    'initial_status' => $initialStatus,
                ]
            );

            return [
                'event' => $event->fresh(['venue', 'tableMappings.seats', 'timelineItems', 'accessCodes']),
                'created' => true,
                'issued_codes' => $issuedCodes,
            ];
        });
    }

    /**
     * Cập nhật thông tin tùy chỉnh riêng cho đám cưới online mà KHÔNG làm đổi thiệp gốc,
     * đồng thời đánh dấu vào customized_fields_json để tránh bị ghi đè khi đồng bộ lại.
     *
     * @param  array<string, mixed>  $profilePatch
     * @param  array<string, mixed>  $settingsPatch
     */
    public function updateIndependentOverrides(
        MetaverseEvent $event,
        array $profilePatch,
        array $settingsPatch,
        User $actor
    ): MetaverseEvent {
        $overrides = is_array($event->custom_overrides_json) ? $event->custom_overrides_json : [];
        $customized = is_array($event->customized_fields_json) ? $event->customized_fields_json : [];
        $settings = is_array($event->settings_json) ? $event->settings_json : [];

        $sourceSnapshot = is_array($event->hydrated_snapshot_json) ? $event->hydrated_snapshot_json : [];

        foreach ($profilePatch as $field => $value) {
            $alreadyCustomized = in_array($field, $customized, true);
            $sourceVal = $sourceSnapshot[$field] ?? null;

            // Chỉ đánh dấu là tùy chỉnh riêng nếu người dùng THỰC SỰ nhập khác với dữ liệu gốc từ thiệp
            if (! $alreadyCustomized && (string) $value === (string) ($sourceVal ?? '')) {
                continue;
            }

            $overrides[$field] = $value;
            if (! $alreadyCustomized) {
                $customized[] = $field;
            }
        }

        foreach ($settingsPatch as $key => $value) {
            $settings[$key] = $value;
        }

        $event->forceFill([
            'custom_overrides_json' => $overrides,
            'customized_fields_json' => array_values($customized),
            'settings_json' => $settings,
        ])->save();

        if (! empty($profilePatch['wedding_date']) && is_string($profilePatch['wedding_date'])) {
            $parsedDate = Carbon::createFromFormat('Y-m-d', $profilePatch['wedding_date'], $event->timezone ?: config('metaverse.timezone', 'Asia/Ho_Chi_Minh'));
            if ($parsedDate) {
                $this->applyWeddingDateWindow($event, $parsedDate);
            }
        }

        $this->audit->record(
            $event,
            'event.customized',
            'Cập nhật tùy chỉnh riêng cho không gian Đám cưới 3D Online.',
            'host',
            $actor->id,
            'MetaverseEvent',
            (string) $event->id,
            ['customized_fields' => array_keys($profilePatch), 'settings_keys' => array_keys($settingsPatch)]
        );

        return $event->fresh();
    }

    /**
     * Đồng bộ lại dữ liệu từ thiệp gốc:
     * - mode = 'safe_merge': giữ nguyên mọi trường trong customized_fields_json.
     * - mode = 'force_overwrite': ghi đè toàn bộ bằng dữ liệu mới nhất của thiệp gốc.
     *
     * @return array{updated_fields: array<int, string>, skipped_customized_fields: array<int, string>, tables_synced: int}
     */
    public function resyncFromInvitation(
        MetaverseEvent $event,
        string $mode = 'safe_merge',
        ?User $actor = null
    ): array {
        $invitation = $event->invitation()->with(['wedding.tables', 'wedding.guests', 'wedding.wishes', 'wedding.keepsake'])->firstOrFail();
        $wedding = $invitation->wedding;
        $freshSnapshot = $this->buildSnapshotFromInvitation($invitation, $wedding);
        $customized = is_array($event->customized_fields_json) ? $event->customized_fields_json : [];

        $updatedFields = [];
        $skippedFields = [];

        if ($mode === 'force_overwrite') {
            $event->custom_overrides_json = [];
            $event->customized_fields_json = [];
            $updatedFields = array_keys($freshSnapshot);
        } else {
            foreach (array_keys($freshSnapshot) as $key) {
                if (in_array($key, $customized, true)) {
                    $skippedFields[] = $key;
                } else {
                    $updatedFields[] = $key;
                }
            }
        }

        $event->hydrated_snapshot_json = $freshSnapshot;
        $event->last_synced_from_invitation_at = now();
        $event->save();

        $shouldSyncWindow = $mode === 'force_overwrite' || ! in_array('wedding_date', $customized, true);
        if ($shouldSyncWindow && ! empty($freshSnapshot['wedding_date'])) {
            $parsedDate = Carbon::parse((string) $freshSnapshot['wedding_date'], $event->timezone ?: config('metaverse.timezone', 'Asia/Ho_Chi_Minh'));
            $this->applyWeddingDateWindow($event, $parsedDate);
        }

        $tablesSynced = $this->syncExistingTablesAndGuests($event, $wedding);

        $this->audit->record(
            $event,
            'event.resynced',
            "Đồng bộ lại dữ liệu từ thiệp gốc theo chế độ {$mode}.",
            $actor ? 'host' : 'system',
            $actor?->id,
            'MetaverseEvent',
            (string) $event->id,
            [
                'mode' => $mode,
                'updated_count' => count($updatedFields),
                'skipped_customized' => $skippedFields,
                'tables_synced' => $tablesSynced,
            ]
        );

        return [
            'updated_fields' => $updatedFields,
            'skipped_customized_fields' => $skippedFields,
            'tables_synced' => $tablesSynced,
        ];
    }

    /**
     * Tự động đối soát & làm mới toàn bộ dữ liệu từ thiệp gốc (tên, ngày, địa điểm, gia đình, ảnh cưới,
     * nhạc nền, QR...) vào hydrated_snapshot_json mà KHÔNG ghi đè các trường chủ thiệp đã cố ý tùy chỉnh riêng.
     */
    public function syncSnapshotFromSourceInvitationIfNeeded(MetaverseEvent $event, bool $force = false): bool
    {
        if (in_array($event->status, [MetaverseEvent::STATUS_CANCELLED, MetaverseEvent::STATUS_ARCHIVED], true)) {
            return false;
        }

        $invitation = $event->relationLoaded('invitation') && $event->invitation
            ? $event->invitation
            : $event->invitation()->with(['wedding.tables', 'wedding.guests', 'wedding.wishes', 'wedding.keepsake', 'template'])->first();

        $wedding = $event->relationLoaded('wedding') && $event->wedding
            ? $event->wedding
            : $invitation?->wedding;

        if (! $invitation || ! $wedding) {
            return $this->syncDateFromSourceWeddingIfNeeded($event, $force);
        }

        $wedding->loadMissing(['tables', 'guests', 'wishes', 'keepsake']);
        $invitation->loadMissing(['template']);

        $freshSnapshot = $this->buildSnapshotFromInvitation($invitation, $wedding);
        $currentSnapshot = is_array($event->hydrated_snapshot_json) ? $event->hydrated_snapshot_json : [];

        // Dọn các override dư thừa do bản cũ vô tình lưu trùng giá trị snapshot cũ (hoặc fallback rỗng "Trung Tâm Tiệc Cưới")
        $overrides = is_array($event->custom_overrides_json) ? $event->custom_overrides_json : [];
        $customized = is_array($event->customized_fields_json) ? $event->customized_fields_json : [];
        $overridesCleaned = false;

        foreach ($customized as $idx => $field) {
            if (! array_key_exists($field, $overrides)) {
                unset($customized[$idx]);
                $overridesCleaned = true;

                continue;
            }
            $ovVal = (string) $overrides[$field];
            $prevSnapVal = (string) ($currentSnapshot[$field] ?? '');
            $isGenericDefaultVenue = $field === 'venue_name'
                && in_array(trim($ovVal), ['Trung Tâm Tiệc Cưới', 'Cung Điện Rạp Đỏ Hoàng Gia', ''], true)
                && ! empty($freshSnapshot['venue_name'])
                && $freshSnapshot['venue_name'] !== $ovVal;

            if (($prevSnapVal !== '' && $ovVal === $prevSnapVal && $field !== 'wedding_video_url') || $isGenericDefaultVenue) {
                unset($overrides[$field], $customized[$idx]);
                $overridesCleaned = true;
            }
        }

        $changed = $force || $overridesCleaned || ($currentSnapshot !== $freshSnapshot);
        if ($changed) {
            $event->forceFill([
                'hydrated_snapshot_json' => $freshSnapshot,
                'custom_overrides_json' => $overrides,
                'customized_fields_json' => array_values($customized),
                'last_synced_from_invitation_at' => now(),
            ])->save();
        }

        $dateChanged = $this->syncDateFromSourceWeddingIfNeeded($event, $force);

        return $changed || $dateChanged;
    }

    /**
     * Tự động đối soát ngày tổ chức từ thiệp gốc nếu chủ thiệp chưa tùy chỉnh riêng ngày cưới cho 3D.
     */
    public function syncDateFromSourceWeddingIfNeeded(MetaverseEvent $event, bool $forceOnDateChange = false): bool
    {
        if (in_array($event->status, [MetaverseEvent::STATUS_CANCELLED, MetaverseEvent::STATUS_ARCHIVED], true)) {
            return false;
        }

        $customized = is_array($event->customized_fields_json) ? $event->customized_fields_json : [];
        if (in_array('wedding_date', $customized, true)) {
            return false;
        }

        $wedding = $event->relationLoaded('wedding') ? $event->wedding : $event->wedding()->first();
        if (! $wedding || ! $wedding->wedding_date) {
            return false;
        }

        $tz = $event->timezone ?: (string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh');
        $sourceDateStr = $wedding->wedding_date->format('Y-m-d');
        $snapshot = is_array($event->hydrated_snapshot_json) ? $event->hydrated_snapshot_json : [];
        $snapshotDateStr = (string) ($snapshot['wedding_date'] ?? '');

        $expectedOpenTime = (string) config('metaverse.open_time', '05:00');
        $currentOpenTime = $event->opens_at?->copy()->setTimezone($tz)->format('H:i');
        $isLegacyOffsetRow = $event->status !== MetaverseEvent::STATUS_EXPIRED
            && $expectedOpenTime === '05:00'
            && $currentOpenTime === '22:00';
        $needsSync = $forceOnDateChange
            || $snapshotDateStr !== $sourceDateStr
            || $isLegacyOffsetRow;

        if (! $needsSync) {
            return false;
        }

        $parsedDate = Carbon::createFromFormat('Y-m-d', $sourceDateStr, $tz);
        if (! $parsedDate) {
            return false;
        }

        $windowChanged = $this->applyWeddingDateWindow($event, $parsedDate);

        if ($snapshotDateStr !== $sourceDateStr) {
            $snapshot['wedding_date'] = $sourceDateStr;
            $event->forceFill([
                'hydrated_snapshot_json' => $snapshot,
                'last_synced_from_invitation_at' => now(),
            ])->save();
            $windowChanged = true;
        }

        return $windowChanged;
    }

    /**
     * Tính lại chính xác khung hoạt động 72 giờ (05:00 D-1 -> 05:00 D+2), dịch toàn bộ mục lịch trình
     * tương ứng và cập nhật trạng thái hiện tại theo đồng hồ server.
     */
    public function applyWeddingDateWindow(MetaverseEvent $event, Carbon $weddingDate): bool
    {
        $tz = $event->timezone ?: (string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh');
        $appTz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $window = $this->lifecycle->computeEventWindow($weddingDate, $tz);

        $newOpens = $window['opens_at']->copy()->setTimezone($appTz);
        $newEnding = $window['ending_starts_at']->copy()->setTimezone($appTz);
        $newCloses = $window['closes_at']->copy()->setTimezone($appTz);

        $oldOpens = $event->opens_at?->copy()->setTimezone($appTz);
        $changed = ! $oldOpens
            || ! $oldOpens->equalTo($newOpens)
            || ! $event->ending_starts_at?->copy()->setTimezone($appTz)->equalTo($newEnding)
            || ! $event->closes_at?->copy()->setTimezone($appTz)->equalTo($newCloses);

        if (! $changed) {
            return false;
        }

        $deltaSec = $oldOpens ? $oldOpens->diffInSeconds($newOpens, false) : 0;

        $event->forceFill([
            'opens_at' => $newOpens,
            'ending_starts_at' => $newEnding,
            'closes_at' => $newCloses,
        ])->save();

        if ($deltaSec !== 0) {
            $items = $event->timelineItems()->get();
            foreach ($items as $item) {
                $item->forceFill([
                    'starts_at' => $item->starts_at?->copy()->addSeconds($deltaSec),
                    'ends_at' => $item->ends_at?->copy()->addSeconds($deltaSec),
                    'execution_state' => MetaverseTimelineItem::STATE_PENDING,
                ])->save();
            }
        }

        $this->lifecycle->syncEventState($event);

        return true;
    }

    /**
     * Hút toàn bộ dữ liệu hiện có từ Wedding + Invitation + Keepsake + Wishes + Music + Photos.
     *
     * @return array<string, mixed>
     */
    public function buildSnapshotFromInvitation(Invitation $invitation, Wedding $wedding): array
    {
        $extra = is_array($wedding->extra_data) ? $wedding->extra_data : [];
        $customConfig = is_array($invitation->custom_config) ? $invitation->custom_config : [];
        $slideshowPhotos = $this->slideshowService->extractInvitationPhotos($invitation);

        $photoPool = [];
        $pushPhoto = static function (?string $url) use (&$photoPool): void {
            $clean = trim((string) $url);
            if ($clean === '') {
                return;
            }
            if (! str_starts_with($clean, '/') && ! str_starts_with($clean, 'http://') && ! str_starts_with($clean, 'https://')) {
                return;
            }
            if (! in_array($clean, $photoPool, true)) {
                $photoPool[] = $clean;
            }
        };

        $isTemplateThumb = static fn (string $u): bool => str_ends_with(strtolower(strtok($u, '?') ?: $u), '/thumbnail.webp');

        // Ưu tiên ảnh cưới thật của cặp đôi: ảnh bìa người dùng upload -> hero_photo -> album_photo_1..10 -> gallery -> chân dung
        $rawCover = trim((string) ($wedding->cover_photo_url ?? ''));
        $rawHero = trim((string) ($extra['hero_photo'] ?? ($extra['hero_photo_url'] ?? '')));
        if ($rawCover !== '' && ! $isTemplateThumb($rawCover)) {
            $pushPhoto($rawCover);
        }
        if ($rawHero !== '' && ! $isTemplateThumb($rawHero)) {
            $pushPhoto($rawHero);
        }

        for ($i = 1; $i <= 12; $i++) {
            $slotKey = "album_photo_{$i}";
            if (is_string($extra[$slotKey] ?? null)) {
                $pushPhoto($extra[$slotKey]);
            }
        }

        if (is_array($extra['gallery'] ?? null)) {
            foreach ($extra['gallery'] as $gItem) {
                $pushPhoto(is_array($gItem) ? ($gItem['url'] ?? $gItem['src'] ?? null) : (is_string($gItem) ? $gItem : null));
            }
        }

        foreach (['save_date_photo', 'groom_portrait', 'bride_portrait', 'couple_photo', 'story_photo'] as $pKey) {
            if (is_string($extra[$pKey] ?? null) && ! $isTemplateThumb($extra[$pKey])) {
                $pushPhoto($extra[$pKey]);
            }
        }

        foreach ($slideshowPhotos as $item) {
            $u = is_array($item) ? ($item['url'] ?? null) : (is_string($item) ? $item : null);
            if (is_string($u) && ! $isTemplateThumb($u)) {
                $pushPhoto($u);
            }
        }

        // Chỉ giữ thumbnail.webp nếu thiệp chưa có bất kỳ ảnh thật nào khác
        if (empty($photoPool) && $rawCover !== '') {
            $pushPhoto($rawCover);
        }

        $effectiveCover = $photoPool[0] ?? ($rawCover !== '' ? $rawCover : '/assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp');

        $musicConfig = is_array($customConfig['music'] ?? null) ? $customConfig['music'] : [];
        $musicUrl = trim((string) ($musicConfig['url'] ?? $wedding->music_url ?? ''));
        if ($musicUrl === '') {
            $musicUrl = '/assets/virtual-venues/royal-crimson-marquee/v1/media/wedding-bgm.mp3';
        }

        $vipGuestCount = $wedding->guests->filter(
            fn (Guest $g): bool => $this->accessCodes->isGuestMarkedVip($g)
        )->count();

        $groomName = trim((string) $wedding->groom_name) ?: 'Chú Rể';
        $brideName = trim((string) $wedding->bride_name) ?: 'Cô Dâu';
        $ceremonyType = trim((string) ($extra['ceremony_title'] ?? ($extra['ceremony_type'] ?? 'Lễ Thành Hôn'))) ?: 'Lễ Thành Hôn';

        $extraVenueName = trim((string) ($extra['venue_name'] ?? ''))
            ?: trim((string) ($extra['party_venue'] ?? ''))
            ?: trim((string) ($extra['ceremony_venue'] ?? ''));
        $colVenueName = trim((string) ($wedding->venue_name ?? ''));
        $venueName = ($extraVenueName !== '' && $extraVenueName !== 'Trung Tâm Tiệc Cưới')
            ? $extraVenueName
            : ($colVenueName !== '' ? $colVenueName : ($extraVenueName !== '' ? $extraVenueName : 'Cung Điện Rạp Đỏ Hoàng Gia'));

        $extraVenueAddress = trim((string) ($extra['venue_address'] ?? ''))
            ?: trim((string) ($extra['event_party_address'] ?? ''))
            ?: trim((string) ($extra['ceremony_address'] ?? ''));
        $venueAddress = $extraVenueAddress !== ''
            ? $extraVenueAddress
            : trim((string) ($wedding->venue_address ?? ''));

        $cleanParents = static function (?string $raw, ?string $father, ?string $mother): string {
            $f = trim((string) $father);
            $m = trim((string) $mother);
            if ($f !== '' || $m !== '') {
                return trim($f.($f !== '' && $m !== '' ? ' & ' : '').$m);
            }
            $s = trim((string) $raw);
            $s = preg_replace('/\bÔNG:\s*(Ông\b)/iu', '$1', $s) ?? $s;
            $s = preg_replace('/\bBÀ:\s*(Bà\b)/iu', '$1', $s) ?? $s;

            return trim($s);
        };

        $groomParents = $cleanParents($wedding->groom_parents, $extra['groom_father'] ?? null, $extra['groom_mother'] ?? null);
        $brideParents = $cleanParents($wedding->bride_parents, $extra['bride_father'] ?? null, $extra['bride_mother'] ?? null);

        $lunarDate = trim((string) ($extra['wedding_lunar_date'] ?? ($extra['lunar_date'] ?? '')));
        $lunarDate = trim($lunarDate, "() \t\n\r\0\x0B");

        $filterRealQr = static function (?string $url): string {
            $clean = trim((string) $url);
            if ($clean === '') {
                return '';
            }
            $path = strtolower(strtok($clean, '?') ?: $clean);
            if (str_contains($path, '/mau-thiep/') && str_contains($path, '/qr-')) {
                return '';
            }

            return $clean;
        };

        return [
            'event_title' => trim((string) ($invitation->title ?: "{$ceremonyType} {$groomName} & {$brideName}")),
            'ceremony_type' => $ceremonyType,
            'groom_name' => $groomName,
            'bride_name' => $brideName,
            'monogram' => $this->buildCoupleMonogram($groomName, $brideName),
            'cover_photo_url' => (string) $effectiveCover,
            'groom_photo_url' => (string) ($extra['groom_portrait'] ?? ($extra['groom_photo_url'] ?? '')),
            'bride_photo_url' => (string) ($extra['bride_portrait'] ?? ($extra['bride_photo_url'] ?? '')),
            'gallery_photos' => array_slice($photoPool, 0, 12),
            'wedding_video_url' => (string) ($wedding->keepsake?->video_url ?? ''),
            'wedding_date' => $wedding->wedding_date ? Carbon::parse($wedding->wedding_date)->format('Y-m-d') : null,
            'wedding_lunar_date' => $lunarDate,
            'party_time' => (string) ($extra['party_time'] ?? ($extra['reception_time'] ?? ($extra['event_party_time'] ?? ($extra['wedding_time'] ?? '18:00')))),
            'ceremony_time' => (string) ($extra['ceremony_time'] ?? ($extra['ceremony_groom_time'] ?? '09:00')),
            'venue_name' => $venueName,
            'venue_address' => $venueAddress,
            'groom_parents' => $groomParents,
            'bride_parents' => $brideParents,
            'story' => (string) ($wedding->story ?: ($extra['story_content'] ?? '')),
            'love_quote' => (string) ($extra['love_quote'] ?? ($extra['slogan'] ?? '')),
            'thank_you_message' => (string) ($extra['thank_you_message'] ?? ($extra['thank_you_quote'] ?? '')),
            'music_url' => $musicUrl,
            'music_title' => (string) ($musicConfig['title'] ?? 'Nhạc lễ đường Mây Hẹn'),
            'bank_name' => (string) ($wedding->bank_name ?: ($extra['groom_bank_name'] ?? ($extra['bride_bank_name'] ?? ''))),
            'bank_account_number' => (string) ($wedding->bank_account_number ?: ($extra['groom_bank_account'] ?? ($extra['bride_bank_account'] ?? ''))),
            'bank_account_name' => (string) ($wedding->bank_account_name ?: ($extra['groom_bank_holder'] ?? ($extra['groom_account_name'] ?? ($extra['bride_bank_holder'] ?? '')))),
            'groom_qr_url' => $filterRealQr($extra['qr_groom_image'] ?? ($extra['groom_qr'] ?? '')),
            'bride_qr_url' => $filterRealQr($extra['qr_bride_image'] ?? ($extra['bride_qr'] ?? '')),
            'invitation_url' => route('invitation.show', $invitation->slug),
            'stats_snapshot' => [
                'guests_count' => $wedding->guests->count(),
                'vip_guests_count' => $vipGuestCount,
                'tables_count' => $wedding->tables->count(),
                'wishes_count' => $wedding->wishes->where('is_approved', true)->count(),
            ],
        ];
    }

    /**
     * Tạo chữ lồng Monogram theo thông lệ tiệc cưới Việt Nam (chữ cái đầu tên gọi Chú Rể + Cô Dâu, VD: Minh Tuấn & Thu Hà -> TH).
     */
    public function buildCoupleMonogram(string $groomName, string $brideName): string
    {
        $pickInitial = static function (string $name, string $fallback): string {
            $clean = trim(preg_replace('/\s+/', ' ', $name) ?? '');
            if ($clean === '') {
                return $fallback;
            }
            $parts = explode(' ', $clean);
            $lastWord = end($parts) ?: $clean;
            $ascii = Str::ascii($lastWord);
            $ch = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $ascii) ?: $ascii, 0, 1));

            return $ch !== '' ? $ch : $fallback;
        };

        return $pickInitial($groomName, 'M').$pickInitial($brideName, 'H');
    }

    protected function hydrateTablesAndSeats(MetaverseEvent $event, MetaverseVenue $venue, Wedding $wedding): void
    {
        $slots = $venue->getTableSlots();
        $weddingTables = $wedding->tables()->orderBy('display_order')->orderBy('id')->get()->values();

        foreach ($slots as $idx => $slot) {
            /** @var WeddingTable|null $linked */
            $linked = $weddingTables->get($idx);
            $tableType = $this->inferTableType($linked, (string) ($slot['default_type'] ?? 'standard'));
            $accessRule = match ($tableType) {
                MetaverseTableMapping::TYPE_VIP => 'vip_only',
                MetaverseTableMapping::TYPE_FAMILY => 'family_only',
                default => 'open',
            };

            $mapping = MetaverseTableMapping::create([
                'metaverse_event_id' => $event->id,
                'wedding_table_id' => $linked?->id,
                'venue_slot_key' => (string) $slot['venue_slot_key'],
                'display_name' => $linked ? (string) $linked->name : (string) $slot['default_name'],
                'table_type' => $tableType,
                'capacity' => $linked ? max(1, min(12, (int) $linked->capacity)) : (int) ($slot['capacity'] ?? 10),
                'pos_x' => (float) ($slot['pos_x'] ?? 0),
                'pos_y' => (float) ($slot['pos_y'] ?? 0),
                'pos_z' => (float) ($slot['pos_z'] ?? 0),
                'rotation_y' => (float) ($slot['rotation_y'] ?? 0),
                'zone_id' => (string) ($slot['zone_id'] ?? 'banquet_hall'),
                'access_rule' => $accessRule,
                'is_official' => true,
            ]);

            $assignedGuests = $linked
                ? Guest::where('wedding_id', $wedding->id)->where('table_id', $linked->id)->orderBy('id')->get()->values()
                : collect();

            $chairs = is_array($slot['chairs'] ?? null) ? $slot['chairs'] : [];
            $seatCursor = 0;
            $guestAssignments = [];
            foreach ($assignedGuests as $g) {
                $slotsNeeded = max(1, min(4, (int) ($g->expected_attendees ?: 1)));
                for ($k = 1; $k <= $slotsNeeded && $seatCursor < count($chairs); $k++) {
                    $guestAssignments[$seatCursor] = ['guest_id' => $g->id, 'slot' => $k];
                    $seatCursor++;
                }
            }

            foreach ($chairs as $cIdx => $chair) {
                $assign = $guestAssignments[$cIdx] ?? null;
                MetaverseSeat::create([
                    'metaverse_event_id' => $event->id,
                    'table_mapping_id' => $mapping->id,
                    'seat_index' => (int) ($chair['seat_index'] ?? ($cIdx + 1)),
                    'world_x' => (float) ($chair['world_x'] ?? $mapping->pos_x),
                    'world_y' => (float) ($chair['world_y'] ?? 0),
                    'world_z' => (float) ($chair['world_z'] ?? $mapping->pos_z),
                    'facing_yaw' => (float) ($chair['facing_yaw'] ?? 0),
                    'assigned_guest_id' => $assign['guest_id'] ?? null,
                    'assigned_guest_slot' => $assign['slot'] ?? 1,
                    'is_vip_seat' => $tableType === MetaverseTableMapping::TYPE_VIP,
                ]);
            }
        }
    }

    protected function syncExistingTablesAndGuests(MetaverseEvent $event, Wedding $wedding): int
    {
        $mappings = $event->tableMappings()->with('seats')->get();
        $weddingTables = $wedding->tables()->orderBy('display_order')->orderBy('id')->get()->keyBy('id');
        $linkedIds = $mappings->pluck('wedding_table_id')->filter()->all();
        $unlinkedTables = $weddingTables->reject(fn (WeddingTable $t): bool => in_array($t->id, $linkedIds, true))->values();

        $synced = 0;
        foreach ($mappings as $mapping) {
            $linked = $mapping->wedding_table_id ? $weddingTables->get($mapping->wedding_table_id) : null;
            if (! $linked && $unlinkedTables->isNotEmpty()) {
                $linked = $unlinkedTables->shift();
                $mapping->wedding_table_id = $linked->id;
            }
            if (! $linked) {
                continue;
            }

            $mapping->display_name = (string) $linked->name;
            $mapping->table_type = $this->inferTableType($linked, $mapping->table_type);
            $mapping->capacity = max(1, min(12, (int) $linked->capacity));
            $mapping->save();

            // Cập nhật lại ghế chỉ định theo danh sách khách mới nhất của bàn
            $assignedGuests = Guest::where('wedding_id', $wedding->id)
                ->where('table_id', $linked->id)
                ->orderBy('id')
                ->get();

            $seats = $mapping->seats->sortBy('seat_index')->values();
            $seatCursor = 0;
            $assignments = [];
            foreach ($assignedGuests as $g) {
                $slotsNeeded = max(1, min(4, (int) ($g->expected_attendees ?: 1)));
                for ($k = 1; $k <= $slotsNeeded && $seatCursor < $seats->count(); $k++) {
                    $assignments[$seatCursor] = ['guest_id' => $g->id, 'slot' => $k];
                    $seatCursor++;
                }
            }

            foreach ($seats as $sIdx => $seat) {
                $assign = $assignments[$sIdx] ?? null;
                $seat->forceFill([
                    'assigned_guest_id' => $assign['guest_id'] ?? null,
                    'assigned_guest_slot' => $assign['slot'] ?? 1,
                    'is_vip_seat' => $mapping->table_type === MetaverseTableMapping::TYPE_VIP,
                ])->save();
            }

            $synced++;
        }

        return $synced;
    }

    protected function hydrateDefaultTimeline(MetaverseEvent $event, MetaverseVenue $venue, Carbon $weddingDate): void
    {
        $tz = $event->timezone ?: (string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh');
        $appTz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $templates = is_array($venue->default_schedule_json) ? $venue->default_schedule_json : [];

        foreach ($templates as $idx => $tpl) {
            $dayOffset = (int) ($tpl['day_offset'] ?? 0);
            [$sh, $sm] = array_pad(explode(':', (string) ($tpl['start'] ?? '08:00')), 2, '00');
            [$eh, $em] = array_pad(explode(':', (string) ($tpl['end'] ?? '09:00')), 2, '00');

            $startsLocal = $weddingDate->copy()->setTimezone($tz)->addDays($dayOffset)->setTime((int) $sh, (int) $sm, 0);
            if ((int) $eh >= 24) {
                $endsLocal = $weddingDate->copy()->setTimezone($tz)->addDays($dayOffset + 1)->setTime(0, 0, 0);
            } else {
                $endsLocal = $weddingDate->copy()->setTimezone($tz)->addDays($dayOffset)->setTime((int) $eh, (int) $em, 0);
            }
            if ($endsLocal->lte($startsLocal)) {
                $endsLocal = $startsLocal->copy()->addMinutes(30);
            }

            MetaverseTimelineItem::create([
                'metaverse_event_id' => $event->id,
                'title' => (string) ($tpl['title'] ?? 'Hoạt động lễ cưới'),
                'activity_type' => (string) ($tpl['type'] ?? 'entertainment'),
                'day_offset' => $dayOffset,
                'starts_at' => $startsLocal->copy()->setTimezone($appTz),
                'ends_at' => $endsLocal->copy()->setTimezone($appTz),
                'priority' => (int) ($tpl['priority'] ?? 50),
                'npc_script_json' => ['mode' => (string) ($tpl['type'] ?? 'idle')],
                'lighting_preset' => (string) ($tpl['lighting'] ?? 'noon'),
                'audio_cue_json' => ['bgm_gain' => 0.7],
                'transition_sec' => 8,
                'affected_zones_json' => $tpl['zones'] ?? ['banquet_hall'],
                'interrupt_policy' => 'yield_to_livestream',
                'display_order' => $idx + 1,
                'execution_state' => MetaverseTimelineItem::STATE_PENDING,
            ]);
        }
    }

    protected function resolveVenue(?string $venueSlug = null): MetaverseVenue
    {
        $targetSlug = $venueSlug ?: (string) config('metaverse.default_venue_slug', 'royal-crimson-marquee-v1');
        $venue = MetaverseVenue::where('slug', $targetSlug)->where('is_active', true)->first();

        if (! $venue) {
            app(MetaverseVenueSeeder::class)->run();
            $venue = MetaverseVenue::where('slug', $targetSlug)->first()
                ?? MetaverseVenue::where('is_active', true)->firstOrFail();
        }

        return $venue;
    }

    protected function generateUniqueSlug(string $baseSlug): string
    {
        $clean = Str::slug($baseSlug) ?: 'dam-cuoi-3d';
        $candidate = $clean;
        $counter = 2;

        while (MetaverseEvent::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $clean.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    protected function inferTableType(?WeddingTable $table, string $fallback): string
    {
        if (! $table) {
            return $fallback;
        }

        $text = mb_strtolower(trim($table->name.' '.($table->zone ?? '').' '.($table->notes ?? '')), 'UTF-8');
        if (str_contains($text, 'vip')) {
            return MetaverseTableMapping::TYPE_VIP;
        }
        if (str_contains($text, 'nhà trai') || str_contains($text, 'nha trai') || str_contains($text, 'chú rể')) {
            return MetaverseTableMapping::TYPE_GROOM;
        }
        if (str_contains($text, 'nhà gái') || str_contains($text, 'nha gai') || str_contains($text, 'cô dâu')) {
            return MetaverseTableMapping::TYPE_BRIDE;
        }
        if (str_contains($text, 'gia đình') || str_contains($text, 'họ hàng')) {
            return MetaverseTableMapping::TYPE_FAMILY;
        }

        return $fallback;
    }

    protected function ownsInvitation(User $user, Invitation $invitation): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) ($invitation->owner_user_id ?? 0) === (int) $user->id) {
            return true;
        }

        return $invitation->wedding && (int) $invitation->wedding->user_id === (int) $user->id;
    }
}
