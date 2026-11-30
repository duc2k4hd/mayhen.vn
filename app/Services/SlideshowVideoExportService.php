<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use App\Models\WeddingSlideshow;
use Illuminate\Support\Str;

/**
 * Cấp quyền xuất video Slide Trình Chiếu theo gói dịch vụ. Việc dựng video chạy hoàn toàn ở trình duyệt khách
 * (PixiJS + WebCodecs + Mediabunny), hosting chỉ xác thực quyền và trả cấu hình: không render, không lưu video.
 */
class SlideshowVideoExportService
{
    /** @var array<string, array{width: int, height: int, label: string, bitrate: int, min_tier: string}> */
    public const QUALITIES = [
        '1080p' => ['width' => 1920, 'height' => 1080, 'label' => 'Full HD 1920×1080', 'bitrate' => 4_000_000, 'min_tier' => 'plus'],
        '4k' => ['width' => 3840, 'height' => 2160, 'label' => '4K 3840×2160', 'bitrate' => 10_000_000, 'min_tier' => 'pro'],
    ];

    public function __construct(protected PlanAccessService $planAccess) {}

    /**
     * Plus: Full HD 30 FPS (4 Mbps). Pro VIP và Admin: thêm 4K 30 FPS (10 Mbps).
     *
     * @return list<string>
     */
    public function allowedQualities(User $user, Invitation $invitation): array
    {
        $rank = $user->isAdmin()
            ? PlanAccessService::TIER_RANK['pro']
            : (PlanAccessService::TIER_RANK[$this->planAccess->getEffectivePlanSlug($user, $invitation)] ?? 0);

        return array_keys(array_filter(
            self::QUALITIES,
            fn (array $q): bool => $rank >= PlanAccessService::TIER_RANK[$q['min_tier']],
        ));
    }

    public function tier(User $user, Invitation $invitation): string
    {
        return $user->isAdmin() ? 'pro' : $this->planAccess->getEffectivePlanSlug($user, $invitation);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildOptions(User $user, Invitation $invitation, ?WeddingSlideshow $slideshow): array
    {
        $allowed = $this->allowedQualities($user, $invitation);
        $expired = $invitation->isExpired() || $invitation->isPurged();
        $canExport = $allowed !== [] && ! $expired && $slideshow !== null;

        $music = (string) ($slideshow?->music_url ?? '');

        return [
            'tier' => $this->tier($user, $invitation),
            'can_export' => $canExport,
            'reason' => match (true) {
                $allowed === [] => 'plan_required',
                $expired => 'invitation_expired',
                $slideshow === null => 'no_slideshow',
                default => null,
            },
            'fps' => 30,
            'qualities' => collect(self::QUALITIES)->map(fn (array $q, string $key): array => [
                'value' => $key,
                'label' => $q['label'],
                'width' => $q['width'],
                'height' => $q['height'],
                'bitrate' => $q['bitrate'],
                'allowed' => in_array($key, $allowed, true),
                'min_tier' => $q['min_tier'],
            ])->values()->all(),
            'default_quality' => $allowed[0] ?? '1080p',
            // Địa chỉ trang trình chiếu ở Render Mode: chỉ trả về khi được phép xuất
            'render_url' => $canExport ? route('invitation.slideshow.play', $invitation->slug).'?render=1' : null,
            'audio' => $canExport && $music !== '' ? ['url' => $music, 'volume' => (int) $slideshow->music_volume] : null,
            'file_name' => ($slideshow ? Str::slug((string) ($slideshow->title ?: 'slide-trinh-chieu')) : 'slide-trinh-chieu') ?: 'slide-trinh-chieu',
            'upgrade_url' => match (true) {
                $allowed === [] => route('checkout.show', 'plus'),
                ! in_array('4k', $allowed, true) => route('checkout.show', 'pro'),
                default => null,
            },
        ];
    }
}
