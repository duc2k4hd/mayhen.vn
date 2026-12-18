<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopStaff extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_DISABLED = 'disabled';

    public const STATUS_REVOKED = 'revoked';

    /**
     * Ma trận quyền hợp lệ trong phạm vi gian hàng (Partner Staff).
     * Tuyệt đối KHÔNG bao gồm quyền Admin / Super Admin / hệ thống.
     *
     * @var array<string, array{label: string, permissions: list<string>}>
     */
    public const ROLE_PRESETS = [
        'product_manager' => [
            'label' => 'Quản lý sản phẩm',
            'permissions' => ['dashboard.view', 'products.manage', 'categories.manage', 'media.manage', 'promotions.manage'],
        ],
        'order_manager' => [
            'label' => 'Quản lý đơn hàng',
            'permissions' => ['dashboard.view', 'orders.manage', 'customers.manage'],
        ],
        'inventory_manager' => [
            'label' => 'Quản lý tồn kho',
            'permissions' => ['dashboard.view', 'inventory.manage', 'products.view'],
        ],
        'customer_care' => [
            'label' => 'Chăm sóc khách hàng',
            'permissions' => ['dashboard.view', 'orders.view', 'customers.manage', 'reviews.manage', 'support.manage'],
        ],
        'analyst' => [
            'label' => 'Xem thống kê',
            'permissions' => ['dashboard.view', 'analytics.view', 'orders.view', 'products.view'],
        ],
    ];

    /**
     * Whitelist tất cả quyền Partner Center được phép gán cho nhân viên.
     *
     * @var array<string, string>
     */
    public const ALL_PERMISSIONS = [
        'dashboard.view' => 'Xem tổng quan gian hàng',
        'shop.manage' => 'Chỉnh sửa thông tin & cài đặt gian hàng',
        'products.view' => 'Xem danh sách sản phẩm',
        'products.manage' => 'Thêm, sửa, xóa, import/export sản phẩm',
        'categories.manage' => 'Quản lý danh mục gian hàng',
        'inventory.manage' => 'Quản lý tồn kho & điều chỉnh kho',
        'orders.view' => 'Xem danh sách & chi tiết đơn hàng',
        'orders.manage' => 'Xác nhận, giao hàng, xử lý đơn & xuất Excel đơn',
        'customers.manage' => 'Xem khách hàng đã giao dịch & ghi chú CSKH',
        'reviews.manage' => 'Xem, phản hồi & báo cáo đánh giá',
        'promotions.manage' => 'Tạo & quản lý khuyến mãi gian hàng',
        'media.manage' => 'Quản lý hình ảnh sản phẩm/gian hàng',
        'analytics.view' => 'Xem thống kê doanh thu & hoạt động',
        'billing.view' => 'Xem gói dịch vụ & lịch sử thanh toán',
        'billing.manage' => 'Tạo yêu cầu thanh toán gia hạn gian hàng',
        'notifications.view' => 'Xem thông báo gian hàng',
        'activity.view' => 'Xem nhật ký hoạt động gian hàng',
        'support.manage' => 'Gửi & theo dõi yêu cầu hỗ trợ',
    ];

    protected $table = 'partner_shop_staff';

    protected $fillable = [
        'partner_shop_id',
        'user_id',
        'role_key',
        'permissions_json',
        'status',
        'invited_by',
        'revoked_at',
        'last_active_at',
    ];

    protected function casts(): array
    {
        return [
            'permissions_json' => 'array',
            'revoked_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->revoked_at === null;
    }

    /**
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        if (! $this->isActive()) {
            return [];
        }

        $custom = is_array($this->permissions_json) && $this->permissions_json !== []
            ? $this->permissions_json
            : (self::ROLE_PRESETS[$this->role_key]['permissions'] ?? ['dashboard.view']);

        return array_values(array_intersect($custom, array_keys(self::ALL_PERMISSIONS)));
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->effectivePermissions(), true);
    }
}
