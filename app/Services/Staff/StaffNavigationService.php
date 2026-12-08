<?php

namespace App\Services\Staff;

use App\Models\BlogPost;
use App\Models\Contact;
use App\Models\ContentReport;
use App\Models\GuestPhoto;
use App\Models\Order;
use App\Models\OrderReconciliation;
use App\Models\Review;
use App\Models\ShopProduct;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\WeddingWish;
use App\Services\AdminRbacService;

class StaffNavigationService
{
    public function __construct(
        protected AdminRbacService $rbac
    ) {}

    /**
     * Trả về thông tin nhận diện màu sắc & nhãn của vai trò nhân viên.
     *
     * @return array{key: string, label: string, short_label: string, badge_color: string, bg_color: string, description: string}
     */
    public function getRoleMeta(User $user): array
    {
        $roleKey = (string) ($user->role ?? 'staff');
        $def = AdminRbacService::ROLES[$roleKey] ?? AdminRbacService::ROLES['staff'];

        $shortMap = [
            'admin' => 'Super Admin',
            'manager' => 'Quản Lý',
            'designer' => 'Designer',
            'content' => 'Nội Dung & Shop',
            'finance' => 'Kế Toán',
            'support' => 'CSKH',
            'staff' => 'Lễ Tân',
        ];

        return [
            'key' => $roleKey,
            'label' => $def['label'],
            'short_label' => $shortMap[$roleKey] ?? $user->role_label,
            'badge_color' => $def['badge_color'],
            'bg_color' => $def['bg_color'],
            'description' => $def['description'],
        ];
    }

    /**
     * Đếm nhanh số việc chờ xử lý CHỈ cho các phân hệ nhân viên được phép truy cập (0 rò rỉ dữ liệu ngoài quyền).
     *
     * @return array<string, int>
     */
    public function getPendingCounts(User $user): array
    {
        $counts = [];

        if ($this->rbac->hasPermission($user, 'support.view')) {
            $counts['tickets_open'] = SupportTicket::whereIn('status', ['open', 'in_progress'])->count();
            $counts['contacts_new'] = Contact::where('status', 'new')->count();
        }

        if ($this->rbac->hasPermission($user, 'rsvp.moderate')) {
            $counts['wishes_pending'] = WeddingWish::where('is_approved', false)->count();
            $counts['photos_pending'] = GuestPhoto::where('is_approved', false)->count();
            $counts['moderation_pending'] = ContentReport::where('status', 'pending')->count()
                + Review::where('status', 'pending')->count();
        }

        if ($this->rbac->hasPermission($user, 'finance.view')) {
            $counts['orders_pending'] = Order::where('status', 'pending')->count();
            $counts['reconciliations_pending'] = OrderReconciliation::where('status', 'pending')->count();
        }

        if ($this->rbac->hasPermission($user, 'content.view')) {
            $counts['blog_drafts'] = BlogPost::where('status', 'draft')->count();
        }

        if ($this->rbac->hasPermission($user, 'shop.view')) {
            $counts['shop_pending'] = ShopProduct::where('is_active', false)->count();
        }

        return $counts;
    }

    /**
     * Xây dựng cây menu Sidebar gọn sạch theo đúng quyền RBAC thực tế của nhân viên.
     *
     * @param  array<string, int>  $counts
     * @return list<array{section: string, items: list<array<string, mixed>>}>
     */
    public function getSidebarSections(User $user, array $counts = []): array
    {
        $sections = [
            [
                'section' => 'Không Gian Của Tôi',
                'items' => [
                    [
                        'label' => 'Việc Hôm Nay',
                        'route' => 'staff.dashboard',
                        'active' => 'staff.dashboard',
                        'icon' => 'dashboard',
                        'keywords' => 'viec hom nay dashboard tong quan kpi ca lam',
                    ],
                ],
            ],
        ];

        // 1. Sự Kiện & Lễ Tân
        $eventItems = [];
        if ($this->rbac->hasPermission($user, 'guests.view')) {
            $eventItems[] = [
                'label' => 'Trạm Điểm Danh QR',
                'route' => 'staff.checkin.index',
                'active' => 'staff.checkin.*',
                'icon' => 'qr',
                'keywords' => 'diem danh check-in qr don khach walk-in le tan',
            ];
            $eventItems[] = [
                'label' => 'Sơ Đồ Bàn Tiệc',
                'route' => 'staff.seating.index',
                'active' => 'staff.seating.*',
                'icon' => 'seating',
                'keywords' => 'ban tiec cho ngoi seating xep ban cuu nguy',
            ];
        }
        if ($this->rbac->hasPermission($user, 'rsvp.moderate')) {
            $eventItems[] = [
                'label' => 'Duyệt Lời Chúc',
                'route' => 'staff.wishes.index',
                'active' => 'staff.wishes.*',
                'icon' => 'wish',
                'badge' => $counts['wishes_pending'] ?? 0,
                'badge_urgent' => ($counts['wishes_pending'] ?? 0) > 0,
                'keywords' => 'loi chuc so luu but guestbook duyet an',
            ];
            $eventItems[] = [
                'label' => 'Ảnh Tường LED',
                'route' => 'staff.guest_photos.index',
                'active' => 'staff.guest_photos.*',
                'icon' => 'photo',
                'badge' => $counts['photos_pending'] ?? 0,
                'badge_urgent' => ($counts['photos_pending'] ?? 0) > 0,
                'keywords' => 'anh khach gui tuong anh led slideshow',
            ];
        }
        if ($eventItems !== []) {
            $sections[] = ['section' => 'Sự Kiện & Lễ Tân', 'items' => $eventItems];
        }

        // 2. Chăm Sóc Khách Hàng (CSKH)
        $supportItems = [];
        if ($this->rbac->hasPermission($user, 'support.view')) {
            $supportItems[] = [
                'label' => 'Hộp Thư Ticket',
                'route' => 'staff.support.index',
                'active' => 'staff.support.*',
                'icon' => 'ticket',
                'badge' => $counts['tickets_open'] ?? 0,
                'badge_urgent' => ($counts['tickets_open'] ?? 0) > 0,
                'keywords' => 'ticket ho tro cskh tra loi khach sla',
            ];
            $supportItems[] = [
                'label' => 'Liên Hệ & Báo Giá',
                'route' => 'staff.contacts.index',
                'active' => 'staff.contacts.*',
                'icon' => 'contact',
                'badge' => $counts['contacts_new'] ?? 0,
                'badge_urgent' => ($counts['contacts_new'] ?? 0) > 0,
                'keywords' => 'lien he bao gia leads tu van khach moi',
            ];
        }
        if ($this->rbac->hasAnyPermission($user, ['support.view', 'weddings.view'])) {
            $supportItems[] = [
                'label' => 'Tra Cứu Nhanh',
                'route' => 'staff.lookup.index',
                'active' => 'staff.lookup.*',
                'icon' => 'search',
                'keywords' => 'tra cuu khach hang thiep cuoi ma don read-only',
            ];
        }
        if ($this->rbac->hasAnyPermission($user, ['support.view', 'rsvp.moderate'])) {
            $supportItems[] = [
                'label' => 'Kiểm Duyệt & Đánh Giá',
                'route' => 'staff.moderation.index',
                'active' => 'staff.moderation.*',
                'icon' => 'shield',
                'badge' => $counts['moderation_pending'] ?? 0,
                'badge_urgent' => ($counts['moderation_pending'] ?? 0) > 0,
                'keywords' => 'kiem duyet bao cao vi pham danh gia review',
            ];
        }
        if ($supportItems !== []) {
            $sections[] = ['section' => 'Chăm Sóc Khách Hàng', 'items' => $supportItems];
        }

        // 3. Tài Chính & Đối Soát
        $financeItems = [];
        if ($this->rbac->hasPermission($user, 'finance.view')) {
            $financeItems[] = [
                'label' => 'Đơn Hàng & VietQR',
                'route' => 'staff.orders.index',
                'active' => 'staff.orders.*',
                'icon' => 'order',
                'badge' => $counts['orders_pending'] ?? 0,
                'badge_urgent' => ($counts['orders_pending'] ?? 0) > 0,
                'keywords' => 'don hang thanh toan sepay tinopay vietqr kiem tra',
            ];
            $financeItems[] = [
                'label' => 'Đối Soát & Hoàn Tiền',
                'route' => 'staff.reconciliations.index',
                'active' => 'staff.reconciliations.*',
                'icon' => 'reconcile',
                'badge' => $counts['reconciliations_pending'] ?? 0,
                'badge_urgent' => ($counts['reconciliations_pending'] ?? 0) > 0,
                'keywords' => 'doi soat hoan tien de xuat 4-eyes ke toan',
            ];
            $financeItems[] = [
                'label' => 'Hóa Đơn Điện Tử',
                'route' => 'staff.invoices.index',
                'active' => 'staff.invoices.*',
                'icon' => 'invoice',
                'keywords' => 'hoa don phieu thu vat chung tu',
            ];
            $financeItems[] = [
                'label' => 'Hoa Hồng Đối Tác',
                'route' => 'staff.commissions.index',
                'active' => 'staff.commissions.*',
                'icon' => 'commission',
                'keywords' => 'hoa hong doi tac studio quyet toan',
            ];
        }
        if ($financeItems !== []) {
            $sections[] = ['section' => 'Tài Chính & Đối Soát', 'items' => $financeItems];
        }

        // 4. Mẫu Thiệp, Nội Dung & Shop
        $creativeItems = [];
        if ($this->rbac->hasPermission($user, 'templates.view')) {
            $creativeItems[] = [
                'label' => 'Kho Mẫu Thiệp',
                'route' => 'staff.templates.index',
                'active' => 'staff.templates.*',
                'icon' => 'template',
                'keywords' => 'mau thiep cuoi templates thiet ke designer',
            ];
        }
        if ($this->rbac->hasPermission($user, 'content.view')) {
            $creativeItems[] = [
                'label' => 'Bài Viết Blog',
                'route' => 'staff.blog.index',
                'active' => 'staff.blog.*',
                'icon' => 'blog',
                'badge' => $counts['blog_drafts'] ?? 0,
                'badge_urgent' => false,
                'keywords' => 'blog bai viet cam nang seo nhap',
            ];
            $creativeItems[] = [
                'label' => 'Tin Tức & Bản Tin',
                'route' => 'staff.news.index',
                'active' => 'staff.news.*',
                'icon' => 'news',
                'keywords' => 'tin tuc ban tin news thong bao',
            ];
        }
        if ($this->rbac->hasPermission($user, 'shop.view')) {
            $creativeItems[] = [
                'label' => 'Shop Phụ Kiện Cưới',
                'route' => 'staff.shop.index',
                'active' => 'staff.shop.*',
                'icon' => 'shop',
                'badge' => $counts['shop_pending'] ?? 0,
                'badge_urgent' => false,
                'keywords' => 'shop phu kien cuoi san pham shopee affiliate',
            ];
        }
        if ($creativeItems !== []) {
            $sections[] = ['section' => 'Mẫu Thiệp, Nội Dung & Shop', 'items' => $creativeItems];
        }

        // 5. Điều Phối Quản Lý
        if ($this->rbac->hasPermission($user, 'weddings.edit')) {
            $sections[] = [
                'section' => 'Điều Phối Vận Hành',
                'items' => [
                    [
                        'label' => 'Radar Ngày Cưới (14d)',
                        'route' => 'staff.radar.index',
                        'active' => 'staff.radar.*',
                        'icon' => 'radar',
                        'keywords' => 'radar san sang ngay cuoi rui ro quan ly',
                    ],
                ],
            ];
        }

        // 6. Tài Khoản & Tài Liệu Nội Bộ
        $sections[] = [
            'section' => 'Tài Khoản & Quy Trình',
            'items' => [
                [
                    'label' => 'Sổ Tay Quy Trình (SOP)',
                    'route' => 'staff.sop',
                    'active' => 'staff.sop',
                    'icon' => 'book',
                    'keywords' => 'sop quy trinh huong dan van hanh tai lieu',
                ],
                [
                    'label' => 'Hồ Sơ & Quyền Của Tôi',
                    'route' => 'staff.profile',
                    'active' => 'staff.profile*',
                    'icon' => 'user',
                    'keywords' => 'ho so mat khau quyen lich su thao tac',
                ],
            ],
        ];

        return $sections;
    }

    /**
     * Thanh điều hướng đáy 5 chạm ĐỘNG THEO CHỨC VỤ trên Mobile (nút giữa là tác vụ chính mỗi ngày).
     *
     * @param  array<string, int>  $counts
     * @return list<array<string, mixed>>
     */
    public function getMobileBottomNav(User $user, array $counts = []): array
    {
        $home = [
            'label' => 'Hôm nay',
            'route' => 'staff.dashboard',
            'active' => 'staff.dashboard',
            'icon' => 'dashboard',
            'primary' => false,
            'badge' => 0,
        ];

        $menuBtn = [
            'label' => 'Menu',
            'route' => null,
            'active' => '',
            'icon' => 'menu',
            'primary' => false,
            'is_menu_trigger' => true,
            'badge' => 0,
        ];

        $role = (string) ($user->role ?? 'staff');

        if ($role === 'staff') {
            $slots = [
                $home,
                ['label' => 'Bàn tiệc', 'route' => 'staff.seating.index', 'active' => 'staff.seating.*', 'icon' => 'seating', 'perm' => 'guests.view', 'badge' => 0],
                ['label' => 'Check-in', 'route' => 'staff.checkin.index', 'active' => 'staff.checkin.*', 'icon' => 'qr', 'perm' => 'guests.view', 'primary' => true, 'badge' => 0],
                ['label' => 'Lời chúc', 'route' => 'staff.wishes.index', 'active' => 'staff.wishes.*', 'icon' => 'wish', 'perm' => 'rsvp.moderate', 'badge' => $counts['wishes_pending'] ?? 0],
                $menuBtn,
            ];
        } elseif ($role === 'support') {
            $slots = [
                $home,
                ['label' => 'Leads', 'route' => 'staff.contacts.index', 'active' => 'staff.contacts.*', 'icon' => 'contact', 'perm' => 'support.view', 'badge' => $counts['contacts_new'] ?? 0],
                ['label' => 'Ticket', 'route' => 'staff.support.index', 'active' => 'staff.support.*', 'icon' => 'ticket', 'perm' => 'support.view', 'primary' => true, 'badge' => $counts['tickets_open'] ?? 0],
                ['label' => 'Tra cứu', 'route' => 'staff.lookup.index', 'active' => 'staff.lookup.*', 'icon' => 'search', 'perm' => 'support.view', 'badge' => 0],
                $menuBtn,
            ];
        } elseif ($role === 'finance') {
            $slots = [
                $home,
                ['label' => 'Hóa đơn', 'route' => 'staff.invoices.index', 'active' => 'staff.invoices.*', 'icon' => 'invoice', 'perm' => 'finance.view', 'badge' => 0],
                ['label' => 'Đơn hàng', 'route' => 'staff.orders.index', 'active' => 'staff.orders.*', 'icon' => 'order', 'perm' => 'finance.view', 'primary' => true, 'badge' => $counts['orders_pending'] ?? 0],
                ['label' => 'Đối soát', 'route' => 'staff.reconciliations.index', 'active' => 'staff.reconciliations.*', 'icon' => 'reconcile', 'perm' => 'finance.view', 'badge' => $counts['reconciliations_pending'] ?? 0],
                $menuBtn,
            ];
        } elseif ($role === 'content') {
            $slots = [
                $home,
                ['label' => 'Blog', 'route' => 'staff.blog.index', 'active' => 'staff.blog.*', 'icon' => 'blog', 'perm' => 'content.view', 'badge' => $counts['blog_drafts'] ?? 0],
                ['label' => 'Shop', 'route' => 'staff.shop.index', 'active' => 'staff.shop.*', 'icon' => 'shop', 'perm' => 'shop.view', 'primary' => true, 'badge' => $counts['shop_pending'] ?? 0],
                ['label' => 'Tin tức', 'route' => 'staff.news.index', 'active' => 'staff.news.*', 'icon' => 'news', 'perm' => 'content.view', 'badge' => 0],
                $menuBtn,
            ];
        } elseif ($role === 'designer') {
            $slots = [
                $home,
                ['label' => 'Blog', 'route' => 'staff.blog.index', 'active' => 'staff.blog.*', 'icon' => 'blog', 'perm' => 'content.view', 'badge' => 0],
                ['label' => 'Mẫu thiệp', 'route' => 'staff.templates.index', 'active' => 'staff.templates.*', 'icon' => 'template', 'perm' => 'templates.view', 'primary' => true, 'badge' => 0],
                ['label' => 'SOP', 'route' => 'staff.sop', 'active' => 'staff.sop', 'icon' => 'book', 'badge' => 0],
                $menuBtn,
            ];
        } else {
            // manager & admin
            $slots = [
                $home,
                ['label' => 'Ticket', 'route' => 'staff.support.index', 'active' => 'staff.support.*', 'icon' => 'ticket', 'perm' => 'support.view', 'badge' => $counts['tickets_open'] ?? 0],
                ['label' => 'Nhanh', 'route' => null, 'active' => '', 'icon' => 'bolt', 'primary' => true, 'is_quick_trigger' => true, 'badge' => 0],
                ['label' => 'Đơn hàng', 'route' => 'staff.orders.index', 'active' => 'staff.orders.*', 'icon' => 'order', 'perm' => 'finance.view', 'badge' => $counts['orders_pending'] ?? 0],
                $menuBtn,
            ];
        }

        // Lọc an toàn theo quyền thực tế (nếu Admin thu hồi 1 quyền, fallback sang SOP/Hồ sơ)
        return array_values(array_map(function (array $slot) use ($user): array {
            if (! empty($slot['perm']) && ! $this->rbac->hasPermission($user, (string) $slot['perm'])) {
                return [
                    'label' => 'Hồ sơ',
                    'route' => 'staff.profile',
                    'active' => 'staff.profile*',
                    'icon' => 'user',
                    'primary' => (bool) ($slot['primary'] ?? false),
                    'badge' => 0,
                ];
            }

            return $slot;
        }, $slots));
    }

    /**
     * Danh sách phẳng mọi trang được phép để phục vụ Command Palette (Ctrl+K / Mobile Search).
     *
     * @param  list<array{section: string, items: list<array<string, mixed>>}>  $sections
     * @return list<array<string, mixed>>
     */
    public function flattenSearchItems(array $sections): array
    {
        $items = [];
        foreach ($sections as $section) {
            foreach ($section['items'] as $item) {
                $items[] = [
                    'section' => $section['section'],
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'keywords' => $item['keywords'] ?? $item['label'],
                ];
            }
        }

        return $items;
    }
}
