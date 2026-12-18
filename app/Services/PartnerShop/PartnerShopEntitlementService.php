<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Models\PartnerShop;
use App\Models\PartnerShopAuditLog;
use App\Models\PartnerShopCategory;
use App\Models\PartnerShopEntitlementMarker;
use App\Models\PartnerShopPeriod;
use App\Models\PartnerShopProduct;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Dịch vụ trung tâm duy nhất (Single Source of Truth) xác định:
 * - Quy tắc tính thời hạn 7 ngày đầu (168 giờ) & kỳ 1 tháng dương lịch theo Asia/Ho_Chi_Minh (lưu UTC).
 * - Quyền bán hàng, quyền công khai gian hàng / danh mục / sản phẩm.
 * - Đăng ký gian hàng an toàn chống trùng lặp & cấp 7 ngày đầu tối đa 1 lần theo tài khoản.
 */
class PartnerShopEntitlementService
{
    public function nowUtc(?Carbon $now = null): Carbon
    {
        $appTz = (string) config('app.timezone', PartnerShop::TIMEZONE);

        return ($now ? $now->copy() : Carbon::now())->setTimezone($appTz);
    }

    /**
     * Thời hạn 7 ngày đầu kết thúc sau đúng 168 giờ.
     */
    public function calculateTrialEndsAt(Carbon $registeredAt): Carbon
    {
        $appTz = (string) config('app.timezone', PartnerShop::TIMEZONE);

        return $registeredAt->copy()->utc()->addHours(PartnerShop::TRIAL_HOURS)->setTimezone($appTz);
    }

    /**
     * Kỳ trả phí 1 tháng dương lịch theo Asia/Ho_Chi_Minh (không tràn sang tháng thứ 3, giữ nguyên giờ).
     * VD: 31/01/2027 16:00 -> 28/02/2027 16:00; 31/01/2028 16:00 -> 29/02/2028 16:00; 31/12/2027 16:00 -> 31/01/2028 16:00.
     */
    public function calculatePaidPeriodEndsAt(Carbon $paidAt): Carbon
    {
        $appTz = (string) config('app.timezone', PartnerShop::TIMEZONE);

        return $paidAt->copy()
            ->setTimezone(PartnerShop::TIMEZONE)
            ->addMonthsNoOverflow(1)
            ->setTimezone($appTz);
    }

    /**
     * Định dạng ngày giờ hiển thị chuẩn `dd/MM/yyyy HH:mm` theo múi giờ Việt Nam.
     */
    public function formatVnDateTime(?Carbon $dt): string
    {
        if (! $dt) {
            return 'Chưa có';
        }

        return $dt->copy()->setTimezone(PartnerShop::TIMEZONE)->format('d/m/Y H:i');
    }

    /**
     * Quy tắc chung Mục 4: kiểm tra gian hàng có còn quyền bán tại thời điểm $now hay không.
     * Khoảng hiệu lực [starts_at, ends_at): bao gồm đầu, loại trừ đúng giây kết thúc.
     */
    public function hasSellingEntitlement(PartnerShop $shop, ?Carbon $now = null): bool
    {
        $at = $this->nowUtc($now);

        if ($shop->current_period_starts_at !== null && $shop->current_period_ends_at !== null) {
            return $shop->current_period_starts_at->utc()->lessThanOrEqualTo($at)
                && $at->lessThan($shop->current_period_ends_at->utc());
        }

        if ($shop->trial_granted_at !== null && $shop->trial_ends_at !== null) {
            return $shop->trial_granted_at->utc()->lessThanOrEqualTo($at)
                && $at->lessThan($shop->trial_ends_at->utc());
        }

        return false;
    }

    /**
     * Gian hàng đã từng có kỳ trả phí hợp lệ hay chưa.
     */
    public function hasEverPaid(PartnerShop $shop): bool
    {
        return $shop->current_period_starts_at !== null && $shop->current_period_ends_at !== null;
    }

    /**
     * Thời điểm hết hạn hiệu lực hiện hành (ưu tiên kỳ trả phí, nếu chưa trả phí lấy hạn 7 ngày đầu).
     */
    public function currentExpiresAt(PartnerShop $shop): ?Carbon
    {
        if ($this->hasEverPaid($shop)) {
            return $shop->current_period_ends_at?->copy()->utc();
        }

        return $shop->trial_ends_at?->copy()->utc();
    }

    /**
     * Quy tắc chung Mục 4: gian hàng có được công khai hay không.
     */
    public function isShopPublic(PartnerShop $shop, ?Carbon $now = null): bool
    {
        if ($shop->trashed() || $shop->is_locked || ! $shop->is_visible) {
            return false;
        }

        return $this->hasSellingEntitlement($shop, $now);
    }

    /**
     * Quy tắc chung Mục 4: danh mục thuộc gian hàng có được công khai hay không.
     */
    public function isCategoryPublic(PartnerShopCategory $category, ?Carbon $now = null): bool
    {
        if (! $category->is_active) {
            return false;
        }

        $shop = $category->relationLoaded('shop') ? $category->shop : $category->shop()->withTrashed()->first();
        if (! $shop || (int) $category->partner_shop_id !== (int) $shop->id) {
            return false;
        }

        return $this->isShopPublic($shop, $now);
    }

    /**
     * Quy tắc chung Mục 4: sản phẩm thuộc gian hàng có được công khai hay không.
     */
    public function isProductPublic(PartnerShopProduct $product, ?Carbon $now = null): bool
    {
        if ($product->status !== PartnerShopProduct::STATUS_ACTIVE) {
            return false;
        }

        $shop = $product->relationLoaded('shop') ? $product->shop : $product->shop()->withTrashed()->first();
        if (! $shop || (int) $product->partner_shop_id !== (int) $shop->id) {
            return false;
        }

        return $this->isShopPublic($shop, $now);
    }

    /**
     * Kiểm tra tài khoản đã từng được cấp quyền 7 ngày đầu tiên chưa (bền vững kể cả khi xóa gian hàng).
     */
    public function hasEverUsedTrial(User $user): bool
    {
        return PartnerShopEntitlementMarker::query()
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * Alias chuẩn hóa có thêm `remaining_seconds` và `remaining_human` dùng cho Partner Center & Admin Governance.
     *
     * @return array{code: string, label: string, is_public: bool, has_entitlement: bool, expires_at: ?Carbon, expires_at_vn: string, reason: ?string, remaining_seconds: int, remaining_human: string}
     */
    public function resolveStatus(PartnerShop $shop, ?Carbon $now = null): array
    {
        $at = $this->nowUtc($now);
        $base = $this->describeStatus($shop, $at);
        $expiresAt = $base['expires_at'];
        $remainingSeconds = $expiresAt ? max(0, (int) $at->diffInSeconds($expiresAt, false)) : 0;

        if ($remainingSeconds <= 0) {
            $remainingHuman = 'Đã hết hạn';
        } elseif ($remainingSeconds >= 86400) {
            $days = (int) floor($remainingSeconds / 86400);
            $hours = (int) floor(($remainingSeconds % 86400) / 3600);
            $remainingHuman = "Còn {$days} ngày {$hours} giờ";
        } else {
            $hours = (int) floor($remainingSeconds / 3600);
            $mins = (int) floor(($remainingSeconds % 3600) / 60);
            $remainingHuman = "Còn {$hours} giờ {$mins} phút";
        }

        return array_merge($base, [
            'remaining_seconds' => $remainingSeconds,
            'remaining_human' => $remainingHuman,
        ]);
    }

    /**
     * Trả về trạng thái tổng hợp hiển thị cho chủ shop & quản trị viên.
     *
     * @return array{code: string, label: string, is_public: bool, has_entitlement: bool, expires_at: ?Carbon, expires_at_vn: string, reason: ?string}
     */
    public function describeStatus(PartnerShop $shop, ?Carbon $now = null): array
    {
        $at = $this->nowUtc($now);
        $hasEntitlement = $this->hasSellingEntitlement($shop, $at);
        $expiresAt = $this->currentExpiresAt($shop);
        $expiresVn = $this->formatVnDateTime($expiresAt);

        if ($shop->trashed()) {
            return [
                'code' => 'deleted',
                'label' => 'Đã xóa',
                'is_public' => false,
                'has_entitlement' => false,
                'expires_at' => $expiresAt,
                'expires_at_vn' => $expiresVn,
                'reason' => 'Gian hàng đã bị xóa.',
            ];
        }

        if ($shop->is_locked) {
            return [
                'code' => 'locked',
                'label' => 'Bị khóa bởi quản trị viên',
                'is_public' => false,
                'has_entitlement' => $hasEntitlement,
                'expires_at' => $expiresAt,
                'expires_at_vn' => $expiresVn,
                'reason' => $shop->locked_reason ?: 'Gian hàng đang bị quản trị viên tạm khóa.',
            ];
        }

        if (! $hasEntitlement) {
            $reason = $this->hasEverPaid($shop)
                ? "Kỳ bán hàng đã hết hạn lúc {$expiresVn}. Thanh toán 299.000 đ/tháng để mở lại ngay."
                : ($expiresAt
                    ? "Thời hạn 7 ngày đầu đã hết lúc {$expiresVn}. Thanh toán 299.000 đ/tháng để tiếp tục bán hàng."
                    : 'Tài khoản đã sử dụng quyền 7 ngày đầu trước đó. Vui lòng thanh toán 299.000 đ/tháng để kích hoạt gian hàng.');

            return [
                'code' => 'expired',
                'label' => 'Hết hạn quyền bán',
                'is_public' => false,
                'has_entitlement' => false,
                'expires_at' => $expiresAt,
                'expires_at_vn' => $expiresVn,
                'reason' => $reason,
            ];
        }

        if (! $shop->is_visible) {
            return [
                'code' => 'hidden',
                'label' => 'Đang tạm ẩn bởi chủ shop',
                'is_public' => false,
                'has_entitlement' => true,
                'expires_at' => $expiresAt,
                'expires_at_vn' => $expiresVn,
                'reason' => 'Bạn đang bật chế độ tạm ẩn gian hàng.',
            ];
        }

        $isTrial = ! $this->hasEverPaid($shop);

        return [
            'code' => $isTrial ? 'trial' : 'active',
            'label' => $isTrial ? 'Đang dùng 7 ngày đầu' : 'Đang hoạt động',
            'is_public' => true,
            'has_entitlement' => true,
            'expires_at' => $expiresAt,
            'expires_at_vn' => $expiresVn,
            'reason' => null,
        ];
    }

    /**
     * Chuẩn hóa và kiểm tra slug gian hàng trên máy chủ (tiếng Việt có dấu, ký tự hợp lệ, từ dành riêng, trùng).
     */
    public function normalizeAndValidateSlug(string $rawInput, ?int $ignoreShopId = null): string
    {
        $slug = Str::slug(trim($rawInput), '-', 'vi');

        if ($slug === '' || strlen($slug) < 3 || strlen($slug) > 80) {
            throw ValidationException::withMessages([
                'slug' => 'Đường dẫn gian hàng phải từ 3 đến 80 ký tự hợp lệ (chữ thường không dấu, số và dấu gạch ngang).',
            ]);
        }

        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw ValidationException::withMessages([
                'slug' => 'Đường dẫn gian hàng chứa ký tự không hợp lệ.',
            ]);
        }

        if (in_array($slug, PartnerShop::RESERVED_SLUGS, true)) {
            throw ValidationException::withMessages([
                'slug' => "Đường dẫn '{$slug}' thuộc tên dành riêng của hệ thống. Vui lòng chọn tên khác.",
            ]);
        }

        $existsQuery = PartnerShop::withTrashed()->where('slug', $slug);
        if ($ignoreShopId !== null) {
            $existsQuery->where('id', '!=', $ignoreShopId);
        }

        if ($existsQuery->exists()) {
            throw ValidationException::withMessages([
                'slug' => "Đường dẫn '{$slug}' đã có gian hàng sử dụng. Vui lòng chọn đường dẫn khác.",
            ]);
        }

        return $slug;
    }

    /**
     * Đăng ký gian hàng cho tài khoản (an toàn race condition bằng DB transaction + UNIQUE active_owner_guard & slug).
     * Một tài khoản chỉ được hưởng 7 ngày đầu ĐÚNG 1 LẦN duy nhất dù xóa rồi tạo lại.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerShop(User $user, array $data, ?Carbon $now = null): PartnerShop
    {
        $slug = $this->normalizeAndValidateSlug((string) ($data['slug'] ?? $data['name'] ?? ''));
        $registeredAt = $this->nowUtc($now);
        $ownerGuard = 'user:'.$user->id;

        try {
            $shop = DB::transaction(function () use ($user, $data, $slug, $registeredAt, $ownerGuard): PartnerShop {
                $existingActive = PartnerShop::query()
                    ->where('user_id', $user->id)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if ($existingActive) {
                    throw ValidationException::withMessages([
                        'name' => 'Tài khoản của bạn đã có gian hàng đang hoạt động.',
                    ]);
                }

                $marker = PartnerShopEntitlementMarker::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                $eligibleForTrial = ($marker === null);
                $trialGrantedAt = $eligibleForTrial ? $registeredAt : null;
                $trialEndsAt = $eligibleForTrial ? $this->calculateTrialEndsAt($registeredAt) : null;

                $shop = PartnerShop::create([
                    'user_id' => $user->id,
                    'name' => trim((string) $data['name']),
                    'slug' => $slug,
                    'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                    'logo_url' => $data['logo_url'] ?? null,
                    'public_phone' => isset($data['public_phone']) ? trim((string) $data['public_phone']) : null,
                    'public_email' => isset($data['public_email']) ? trim((string) $data['public_email']) : null,
                    'public_address' => isset($data['public_address']) ? trim((string) $data['public_address']) : null,
                    'shipping_contact_name' => isset($data['shipping_contact_name']) ? trim((string) $data['shipping_contact_name']) : $user->name,
                    'shipping_phone' => isset($data['shipping_phone']) ? trim((string) $data['shipping_phone']) : ($data['public_phone'] ?? null),
                    'shipping_address' => isset($data['shipping_address']) ? trim((string) $data['shipping_address']) : ($data['public_address'] ?? null),
                    'is_visible' => true,
                    'is_locked' => false,
                    'first_registered_at' => $marker ? $marker->first_registered_at : $registeredAt,
                    'trial_granted_at' => $trialGrantedAt,
                    'trial_ends_at' => $trialEndsAt,
                    'active_owner_guard' => $ownerGuard,
                ]);

                if ($eligibleForTrial && $trialEndsAt !== null) {
                    PartnerShopEntitlementMarker::create([
                        'user_id' => $user->id,
                        'first_shop_id' => $shop->id,
                        'first_registered_at' => $registeredAt,
                        'trial_granted_at' => $registeredAt,
                        'trial_ends_at' => $trialEndsAt,
                    ]);

                    PartnerShopPeriod::create([
                        'partner_shop_id' => $shop->id,
                        'source' => PartnerShopPeriod::SOURCE_TRIAL,
                        'starts_at' => $registeredAt,
                        'ends_at' => $trialEndsAt,
                        'meta_json' => ['trial_hours' => PartnerShop::TRIAL_HOURS],
                    ]);
                }

                PartnerShopAuditLog::create([
                    'partner_shop_id' => $shop->id,
                    'actor_user_id' => $user->id,
                    'action' => 'shop_registered',
                    'reason' => $eligibleForTrial ? 'Đăng ký gian hàng đầu tiên (cấp 7 ngày đầu)' : 'Tạo lại gian hàng (không cấp lại 7 ngày đầu)',
                    'before_json' => null,
                    'after_json' => [
                        'slug' => $shop->slug,
                        'trial_granted' => $eligibleForTrial,
                        'trial_ends_at' => $trialEndsAt?->toIso8601String(),
                    ],
                    'created_at' => $registeredAt,
                ]);

                return $shop;
            });
        } catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || (string) $e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'slug' => 'Gian hàng hoặc đường dẫn này vừa được đăng ký đồng thời. Vui lòng tải lại trang và thử lại.',
                ]);
            }

            throw $e;
        }

        $this->clearShopCache($shop);

        return $shop;
    }

    /**
     * Xóa mềm gian hàng và giải phóng active_owner_guard (KHÔNG xóa PartnerShopEntitlementMarker nên không cấp lại 7 ngày).
     */
    public function softDeleteShop(PartnerShop $shop, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($shop, $actor, $reason): void {
            $before = [
                'slug' => $shop->slug,
                'deleted_at' => null,
            ];
            $shop->update(['active_owner_guard' => null]);
            $shop->delete();

            PartnerShopAuditLog::create([
                'partner_shop_id' => $shop->id,
                'actor_user_id' => $actor->id,
                'action' => 'shop_deleted',
                'reason' => $reason ?: 'Chủ gian hàng xóa gian hàng',
                'before_json' => $before,
                'after_json' => ['deleted_at' => now()->utc()->toIso8601String()],
                'created_at' => now()->utc(),
            ]);
        });

        $this->clearShopCache($shop);
    }

    /**
     * Quản trị viên khóa gian hàng (ưu tiên cao hơn thời hạn).
     */
    public function lockShop(PartnerShop $shop, User $admin, string $reason): PartnerShop
    {
        $now = $this->nowUtc();
        $before = [
            'is_locked' => (bool) $shop->is_locked,
            'locked_reason' => $shop->locked_reason,
            'current_period_ends_at' => $shop->current_period_ends_at?->toIso8601String(),
        ];

        $shop->update([
            'is_locked' => true,
            'locked_reason' => trim($reason),
            'locked_at' => $now,
            'locked_by' => $admin->id,
        ]);

        $after = [
            'is_locked' => true,
            'locked_reason' => $shop->locked_reason,
            'current_period_ends_at' => $shop->current_period_ends_at?->toIso8601String(),
        ];

        PartnerShopAuditLog::create([
            'partner_shop_id' => $shop->id,
            'actor_user_id' => $admin->id,
            'action' => 'admin_locked_shop',
            'reason' => trim($reason),
            'before_json' => $before,
            'after_json' => $after,
            'created_at' => $now,
        ]);

        AuditLogger::log('PARTNER_SHOP_LOCKED', 'partner_shop', $shop->id, "Khóa gian hàng {$shop->name}: {$reason}", ['before' => $before, 'after' => $after]);
        $this->clearShopCache($shop);

        return $shop->fresh();
    }

    /**
     * Quản trị viên mở khóa gian hàng (sau khi mở khóa vẫn tuân theo thời hạn thực tế).
     */
    public function unlockShop(PartnerShop $shop, User $admin, string $reason): PartnerShop
    {
        $now = $this->nowUtc();
        $before = [
            'is_locked' => (bool) $shop->is_locked,
            'locked_reason' => $shop->locked_reason,
            'current_period_ends_at' => $shop->current_period_ends_at?->toIso8601String(),
        ];

        $shop->update([
            'is_locked' => false,
            'locked_reason' => null,
            'locked_at' => null,
            'locked_by' => null,
        ]);

        $after = [
            'is_locked' => false,
            'locked_reason' => null,
            'current_period_ends_at' => $shop->current_period_ends_at?->toIso8601String(),
            'is_public_now' => $this->isShopPublic($shop, $now),
        ];

        PartnerShopAuditLog::create([
            'partner_shop_id' => $shop->id,
            'actor_user_id' => $admin->id,
            'action' => 'admin_unlocked_shop',
            'reason' => trim($reason),
            'before_json' => $before,
            'after_json' => $after,
            'created_at' => $now,
        ]);

        AuditLogger::log('PARTNER_SHOP_UNLOCKED', 'partner_shop', $shop->id, "Mở khóa gian hàng {$shop->name}: {$reason}", ['before' => $before, 'after' => $after]);
        $this->clearShopCache($shop);

        return $shop->fresh();
    }

    /**
     * Làm mới cache gian hàng & sản phẩm liên quan ngay sau khi thay đổi trạng thái / gia hạn.
     */
    public function clearShopCache(PartnerShop $shop): void
    {
        Cache::forget("partner_shop_public_{$shop->slug}");
        Cache::forget("partner_shop_public_id_{$shop->id}");
        Cache::forget('partner_shop_shared_offers_version');
    }
}
