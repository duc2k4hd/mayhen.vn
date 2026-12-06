<?php

declare(strict_types=1);

namespace App\Services\Reels;

use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityReel;
use App\Models\User;
use App\Services\PlanAccessService;

/**
 * Quản lý hạn mức đăng Video (< 1 phút) và Ảnh cưới trên /reels:
 * - Tài khoản Plus: 10 video / tháng.
 * - Tài khoản Pro: 30 video / tháng.
 * - Đối tác (Gói Đối tác 299k/tháng hoặc Partner đang hoạt động): đăng nhiều video (áp dụng trần kỹ thuật ngầm phía server, KHÔNG công khai con số trần ra giao diện hay API).
 * - Tài khoản tiêu chuẩn: đăng được Reel Ảnh cưới; cần nâng cấp Plus / Pro / Đối tác để đăng Video cưới.
 */
class ReelQuotaService
{
    public function __construct(
        protected PlanAccessService $planAccess
    ) {}

    /**
     * Xác định hạng quyền Reels của người dùng.
     *
     * @return 'guest'|'admin'|'partner'|'pro'|'plus'|'free'
     */
    public function resolveTier(?User $user): string
    {
        if (! $user instanceof User || $user->isLocked()) {
            return 'guest';
        }

        if ($user->isAdmin()) {
            return 'admin';
        }

        $hasActiveSub = CommunityPartnerSubscription::query()
            ->where('user_id', $user->id)
            ->currentlyActive()
            ->exists();
        $hasActivePartner = $user->partner !== null && $user->partner->isActive();

        if ($hasActiveSub || $hasActivePartner) {
            return 'partner';
        }

        $this->planAccess->syncExpiredUserPlanIfNeeded($user);
        $slug = $this->planAccess->normalizeTier($user->current_plan_slug ?? 'premium');
        if (in_array($slug, ['pro', 'plus'], true) && ($user->plan_expires_at === null || $user->plan_expires_at->isFuture())) {
            return $slug;
        }

        return 'free';
    }

    /**
     * Đếm số Reel theo loại (video / photo) đã đăng trong tháng hiện tại (kể cả đã xóa mềm để chống lách xóa-đăng lại).
     */
    public function countMonthlyUploads(User $user, string $mediaType): int
    {
        return CommunityReel::withTrashed()
            ->where('user_id', $user->id)
            ->where('media_type', $mediaType)
            ->where('created_at', '>=', now()->startOfMonth())
            ->where('status', '!=', CommunityReel::STATUS_REJECTED)
            ->count();
    }

    /**
     * Kiểm tra quyền đăng Video cưới (< 1 phút).
     *
     * @return array{allowed: bool, message: ?string, tier: string}
     */
    public function canUploadVideo(User $user): array
    {
        $tier = $this->resolveTier($user);
        if ($tier === 'guest') {
            return ['allowed' => false, 'message' => 'Tài khoản không có quyền tải video lúc này.', 'tier' => $tier];
        }

        if ($tier === 'admin') {
            return ['allowed' => true, 'message' => null, 'tier' => $tier];
        }

        $used = $this->countMonthlyUploads($user, CommunityReel::TYPE_VIDEO);

        if ($tier === 'partner') {
            // Trần bảo vệ kỹ thuật ngầm cho Đối tác — tuyệt đối KHÔNG tiết lộ con số ra ngoài!
            $stealthCap = max(1, (int) config('reels.video_monthly_quotas.partner_stealth_cap', 100));
            if ($used >= $stealthCap) {
                return [
                    'allowed' => false,
                    'message' => 'Bạn đã tải lên rất nhiều video trong chu kỳ tháng này. Vui lòng thử lại vào tháng sau hoặc liên hệ bộ phận hỗ trợ để được mở rộng thêm.',
                    'tier' => $tier,
                ];
            }

            return ['allowed' => true, 'message' => null, 'tier' => $tier];
        }

        if ($tier === 'pro') {
            $limit = (int) config('reels.video_monthly_quotas.pro', 30);
            if ($used >= $limit) {
                return [
                    'allowed' => false,
                    'message' => "Tài khoản Pro đã dùng hết {$limit}/{$limit} video trong tháng này. Bạn vẫn có thể khoe ảnh cưới hoặc nâng cấp Gói Đối tác để đăng thêm nhiều video.",
                    'tier' => $tier,
                ];
            }

            return ['allowed' => true, 'message' => null, 'tier' => $tier];
        }

        if ($tier === 'plus') {
            $limit = (int) config('reels.video_monthly_quotas.plus', 10);
            if ($used >= $limit) {
                return [
                    'allowed' => false,
                    'message' => "Tài khoản Plus đã dùng hết {$limit}/{$limit} video trong tháng này. Nâng cấp lên Pro (30 video/tháng) hoặc Gói Đối tác để tiếp tục đăng video.",
                    'tier' => $tier,
                ];
            }

            return ['allowed' => true, 'message' => null, 'tier' => $tier];
        }

        return [
            'allowed' => false,
            'message' => 'Đăng video cưới yêu cầu tài khoản Plus (10 video/tháng), Pro (30 video/tháng) hoặc Gói Đối tác. Bạn vẫn có thể chia sẻ ảnh cưới ngay bây giờ!',
            'tier' => $tier,
        ];
    }

    /**
     * Kiểm tra quyền đăng Reel Ảnh cưới.
     *
     * @return array{allowed: bool, message: ?string, tier: string}
     */
    public function canUploadPhoto(User $user): array
    {
        $tier = $this->resolveTier($user);
        if ($tier === 'guest') {
            return ['allowed' => false, 'message' => 'Tài khoản không có quyền đăng ảnh lúc này.', 'tier' => $tier];
        }

        if ($tier === 'admin') {
            return ['allowed' => true, 'message' => null, 'tier' => $tier];
        }

        $used = $this->countMonthlyUploads($user, CommunityReel::TYPE_PHOTO);
        $capKey = $tier === 'partner' ? 'partner_stealth_cap' : $tier;
        $limit = (int) config("reels.photo_monthly_quotas.{$capKey}", 10);

        if ($used >= $limit) {
            $msg = $tier === 'partner'
                ? 'Bạn đã chia sẻ rất nhiều album ảnh trong tháng này. Vui lòng thử lại vào chu kỳ mới.'
                : "Bạn đã đạt hạn mức {$limit} bộ ảnh trong tháng này. Vui lòng chờ sang tháng sau hoặc nâng cấp tài khoản.";

            return ['allowed' => false, 'message' => $msg, 'tier' => $tier];
        }

        return ['allowed' => true, 'message' => null, 'tier' => $tier];
    }

    /**
     * Allowlist DTO an toàn gửi ra Blade/JS — TUYỆT ĐỐI KHÔNG BAO GIỜ chứa con số trần ngầm của Đối tác!
     *
     * @return array{
     *     is_logged_in: bool,
     *     tier: string,
     *     can_upload_video: bool,
     *     can_upload_photo: bool,
     *     video_limit_display: ?int,
     *     video_used: int,
     *     video_remaining_display: ?int,
     *     video_quota_label: string,
     *     max_video_seconds: int
     * }
     */
    public function publicSummaryForUser(?User $user): array
    {
        $maxSec = (int) config('reels.max_video_duration_seconds', 60);
        $tier = $this->resolveTier($user);

        if (! $user instanceof User || $tier === 'guest') {
            return [
                'is_logged_in' => false,
                'tier' => 'guest',
                'can_upload_video' => false,
                'can_upload_photo' => false,
                'video_limit_display' => null,
                'video_used' => 0,
                'video_remaining_display' => null,
                'video_quota_label' => 'Đăng nhập để chia sẻ khoảnh khắc cưới của bạn',
                'max_video_seconds' => $maxSec,
            ];
        }

        $videoUsed = $this->countMonthlyUploads($user, CommunityReel::TYPE_VIDEO);
        $photoCheck = $this->canUploadPhoto($user);

        if ($tier === 'admin' || $tier === 'partner') {
            // Không hiển thị số trần 100 cho Đối tác!
            return [
                'is_logged_in' => true,
                'tier' => $tier,
                'can_upload_video' => true,
                'can_upload_photo' => $photoCheck['allowed'],
                'video_limit_display' => null,
                'video_used' => $videoUsed,
                'video_remaining_display' => null,
                'video_quota_label' => 'Đặc quyền Đối tác — Thoải mái đăng video cưới dưới 1 phút & ảnh cưới',
                'max_video_seconds' => $maxSec,
            ];
        }

        if ($tier === 'pro') {
            $limit = (int) config('reels.video_monthly_quotas.pro', 30);
            $rem = max(0, $limit - $videoUsed);

            return [
                'is_logged_in' => true,
                'tier' => 'pro',
                'can_upload_video' => $rem > 0,
                'can_upload_photo' => $photoCheck['allowed'],
                'video_limit_display' => $limit,
                'video_used' => $videoUsed,
                'video_remaining_display' => $rem,
                'video_quota_label' => "Tài khoản Pro — Còn {$rem}/{$limit} video cưới tháng này (dưới 1 phút)",
                'max_video_seconds' => $maxSec,
            ];
        }

        if ($tier === 'plus') {
            $limit = (int) config('reels.video_monthly_quotas.plus', 10);
            $rem = max(0, $limit - $videoUsed);

            return [
                'is_logged_in' => true,
                'tier' => 'plus',
                'can_upload_video' => $rem > 0,
                'can_upload_photo' => $photoCheck['allowed'],
                'video_limit_display' => $limit,
                'video_used' => $videoUsed,
                'video_remaining_display' => $rem,
                'video_quota_label' => "Tài khoản Plus — Còn {$rem}/{$limit} video cưới tháng này (dưới 1 phút)",
                'max_video_seconds' => $maxSec,
            ];
        }

        return [
            'is_logged_in' => true,
            'tier' => 'free',
            'can_upload_video' => false,
            'can_upload_photo' => $photoCheck['allowed'],
            'video_limit_display' => 0,
            'video_used' => $videoUsed,
            'video_remaining_display' => 0,
            'video_quota_label' => 'Bạn có thể khoe ảnh cưới miễn phí • Nâng cấp Plus / Pro / Đối tác để đăng video dưới 1 phút',
            'max_video_seconds' => $maxSec,
        ];
    }
}
