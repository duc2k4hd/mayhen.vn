<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Models\PartnerShop;
use App\Models\PartnerShopAuditLog;
use App\Models\PartnerShopStaff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Trung tâm xác thực quyền truy cập & kiểm toán Partner Center.
 * Áp dụng nguyên tắc từ chối mặc định (default-deny) và cô lập dữ liệu tuyệt đối theo gian hàng.
 */
class PartnerCenterAccessService
{
    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'current_password', 'remember_token',
        'token', 'access_token', 'refresh_token', 'api_key', 'secret', 'webhook_secret',
        'card_number', 'cvv',
    ];

    /**
     * Xác định gian hàng và tập quyền hiện hành từ chính tài khoản đăng nhập (KHÔNG đọc từ input người dùng).
     * Kiểm tra trạng thái nhân viên trực tiếp từ DB mỗi request để thu hồi quyền có hiệu lực tức thì.
     *
     * @return array{shop: PartnerShop, actor_role: string, is_owner: bool, staff: ?PartnerShopStaff, permissions: list<string>}|null
     */
    public function resolveContext(User $user): ?array
    {
        // 1. Ưu tiên gian hàng mà tài khoản này là Chủ sở hữu
        $ownedShop = PartnerShop::query()
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->first();

        if ($ownedShop) {
            return [
                'shop' => $ownedShop,
                'actor_role' => 'owner',
                'is_owner' => true,
                'staff' => null,
                'permissions' => array_merge(array_keys(PartnerShopStaff::ALL_PERMISSIONS), ['staff.manage']),
            ];
        }

        // 2. Nếu không sở hữu, kiểm tra quyền Nhân viên gian hàng đang active
        $staffRecord = PartnerShopStaff::query()
            ->with('shop')
            ->where('user_id', $user->id)
            ->where('status', PartnerShopStaff::STATUS_ACTIVE)
            ->whereNull('revoked_at')
            ->whereHas('shop', static fn ($q) => $q->whereNull('deleted_at'))
            ->latest('id')
            ->first();

        if ($staffRecord && $staffRecord->shop && $staffRecord->isActive()) {
            $staffRecord->forceFill(['last_active_at' => now()])->saveQuietly();

            return [
                'shop' => $staffRecord->shop,
                'actor_role' => 'staff:'.$staffRecord->role_key,
                'is_owner' => false,
                'staff' => $staffRecord,
                'permissions' => $staffRecord->effectivePermissions(),
            ];
        }

        return null;
    }

    /**
     * @param  array{shop: PartnerShop, actor_role: string, is_owner: bool, staff: ?PartnerShopStaff, permissions: list<string>}  $context
     */
    public function hasPermission(array $context, string $permission): bool
    {
        if ($permission === '' || $permission === 'any') {
            return true;
        }

        if ($permission === 'owner_only') {
            return $context['is_owner'] === true;
        }

        if (in_array($permission, $context['permissions'], true)) {
            return true;
        }

        if (str_ends_with($permission, '.view')) {
            $manageEquivalent = substr($permission, 0, -5).'.manage';
            if (in_array($manageEquivalent, $context['permissions'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ghi Audit Log chuẩn Mục 15 (tự động lọc bỏ trường nhạy cảm).
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function recordAudit(
        PartnerShop $shop,
        ?User $actor,
        string $actorRole,
        string $action,
        ?string $resourceType = null,
        ?int $resourceId = null,
        ?string $reason = null,
        ?array $before = null,
        ?array $after = null,
        string $result = 'success',
        ?Request $request = null
    ): PartnerShopAuditLog {
        $req = $request ?? request();
        $requestId = $req?->headers->get('X-Request-Id');
        if (! is_string($requestId) || trim($requestId) === '') {
            $requestId = (string) Str::uuid();
        }

        return PartnerShopAuditLog::create([
            'partner_shop_id' => $shop->id,
            'actor_user_id' => $actor?->id,
            'actor_role' => mb_substr($actorRole, 0, 40),
            'action' => mb_substr($action, 0, 80),
            'resource_type' => $resourceType ? mb_substr($resourceType, 0, 60) : null,
            'resource_id' => $resourceId,
            'reason' => $reason ? mb_substr($reason, 0, 500) : null,
            'before_json' => $before !== null ? $this->sanitizePayload($before) : null,
            'after_json' => $after !== null ? $this->sanitizePayload($after) : null,
            'result' => mb_substr($result, 0, 20),
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? mb_substr((string) $req->userAgent(), 0, 255) : null,
            'request_id' => mb_substr($requestId, 0, 64),
            'created_at' => now(),
        ]);
    }

    /**
     * Loại bỏ toàn bộ khóa nhạy cảm trước khi lưu nhật ký kiểm toán.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizePayload(array $data): array
    {
        $clean = [];
        foreach ($data as $k => $v) {
            $keyLower = strtolower((string) $k);
            if (in_array($keyLower, self::SENSITIVE_KEYS, true) || str_contains($keyLower, 'password') || str_contains($keyLower, 'secret') || str_contains($keyLower, 'token')) {
                continue;
            }
            $clean[$k] = is_array($v) ? $this->sanitizePayload($v) : $v;
        }

        return $clean;
    }
}
