<?php

namespace App\Services\Staff;

use App\Models\BlogPost;
use App\Models\Contact;
use App\Models\ContentReport;
use App\Models\Guest;
use App\Models\GuestPhoto;
use App\Models\InvitationTemplate;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderReconciliation;
use App\Models\PartnerCommission;
use App\Models\Review;
use App\Models\ShopProduct;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;
use App\Services\AdminRbacService;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\File;

class StaffDashboardService
{
    public function __construct(
        protected AdminRbacService $rbac
    ) {}

    /**
     * Xây dựng KPI & Danh sách Việc Cần Làm Ngay cá nhân hóa 100% theo đúng quyền của nhân viên.
     * Tuyệt đối KHÔNG truy vấn hay trả về dữ liệu doanh thu/khách hàng ngoài phạm vi chức vụ.
     *
     * @return array{kpis: list<array<string, mixed>>, priority_tasks: list<array<string, mixed>>, quick_actions: list<array<string, mixed>>, recent_logs: list<array<string, mixed>>}
     */
    public function buildDashboardData(User $user): array
    {
        $kpis = [];
        $priorityTasks = [];
        $quickActions = [];

        // 1. Lễ Tân & Sự Kiện
        if ($this->rbac->hasPermission($user, 'guests.view')) {
            $todayWeddings = Wedding::whereDate('wedding_date', today())->count();
            $upcomingWeddings = Wedding::whereBetween('wedding_date', [today(), today()->addDays(7)])->count();
            $todayCheckins = Guest::whereDate('checked_in_at', today())->count();

            $kpis[] = [
                'label' => 'Đám Cưới Hôm Nay',
                'value' => number_format($todayWeddings),
                'sub' => "{$upcomingWeddings} tiệc trong 7 ngày tới",
                'tone' => $todayWeddings > 0 ? 'primary' : 'neutral',
                'route' => route('staff.checkin.index'),
            ];
            $kpis[] = [
                'label' => 'Khách Đã Điểm Danh',
                'value' => number_format($todayCheckins),
                'sub' => 'Ghi nhận hôm nay',
                'tone' => 'success',
                'route' => route('staff.checkin.index'),
            ];

            $quickActions[] = ['label' => 'Mở Trạm Quét QR', 'route' => route('staff.checkin.index'), 'primary' => true];
            $quickActions[] = ['label' => 'Điều Phối Bàn Tiệc', 'route' => route('staff.seating.index'), 'primary' => false];

            if ($todayWeddings > 0) {
                $priorityTasks[] = [
                    'level' => 'P0',
                    'title' => "Có {$todayWeddings} đám cưới diễn ra hôm nay",
                    'desc' => 'Mở Trạm Điểm Danh QR để đón khách và hỗ trợ khách phát sinh Walk-in.',
                    'cta' => 'Mở Trạm Check-in',
                    'route' => route('staff.checkin.index'),
                ];
            }
        }

        // 2. Chăm Sóc Khách Hàng (CSKH)
        if ($this->rbac->hasPermission($user, 'support.view')) {
            $openTickets = SupportTicket::whereIn('status', ['open', 'in_progress'])->count();
            $urgentTickets = SupportTicket::whereIn('status', ['open', 'in_progress'])
                ->where(function ($q): void {
                    $q->where('priority', 'urgent')->orWhere('sla_deadline_at', '<', now());
                })->count();
            $newContacts = Contact::where('status', 'new')->count();

            $kpis[] = [
                'label' => 'Ticket Đang Mở',
                'value' => number_format($openTickets),
                'sub' => $urgentTickets > 0 ? "{$urgentTickets} ca ưu tiên / quá SLA" : 'Đúng tiến độ SLA',
                'tone' => $urgentTickets > 0 ? 'danger' : ($openTickets > 0 ? 'warning' : 'success'),
                'route' => route('staff.support.index'),
            ];
            $kpis[] = [
                'label' => 'Liên Hệ / Báo Giá Mới',
                'value' => number_format($newContacts),
                'sub' => 'Chờ gọi / nhắn tư vấn',
                'tone' => $newContacts > 0 ? 'warning' : 'neutral',
                'route' => route('staff.contacts.index'),
            ];

            $quickActions[] = ['label' => 'Xử Lý Ticket CSKH', 'route' => route('staff.support.index'), 'primary' => true];
            $quickActions[] = ['label' => 'Tra Cứu Khách / Thiệp', 'route' => route('staff.lookup.index'), 'primary' => false];

            if ($openTickets > 0) {
                $priorityTasks[] = [
                    'level' => $urgentTickets > 0 ? 'P0' : 'P1',
                    'title' => "{$openTickets} yêu cầu hỗ trợ khách hàng đang chờ xử lý",
                    'desc' => $urgentTickets > 0
                        ? "Có {$urgentTickets} ticket khẩn cấp hoặc sắp/đã vượt hạn SLA cần phản hồi ngay."
                        : 'Dùng mẫu Macro phản hồi nhanh để trả lời khách chuẩn chỉnh.',
                    'cta' => 'Mở Hộp Thư Ticket',
                    'route' => route('staff.support.index', ['status' => 'open']),
                ];
            }
            if ($newContacts > 0) {
                $priorityTasks[] = [
                    'level' => 'P1',
                    'title' => "{$newContacts} yêu cầu liên hệ & báo giá mới",
                    'desc' => 'Liên hệ sớm để tăng tỷ lệ chốt đơn dịch vụ cưới.',
                    'cta' => 'Xem Danh Sách Leads',
                    'route' => route('staff.contacts.index', ['status' => 'new']),
                ];
            }
        }

        // 3. Kiểm Duyệt Lời Chúc, Ảnh & Đánh Giá
        if ($this->rbac->hasPermission($user, 'rsvp.moderate')) {
            $pendingWishes = WeddingWish::where('is_approved', false)->count();
            $pendingPhotos = GuestPhoto::where('is_approved', false)->count();
            $pendingModeration = ContentReport::where('status', 'pending')->count()
                + Review::where('status', 'pending')->count();

            $kpis[] = [
                'label' => 'Lời Chúc / Ảnh Chờ Duyệt',
                'value' => number_format($pendingWishes + $pendingPhotos),
                'sub' => "{$pendingWishes} lời chúc · {$pendingPhotos} ảnh LED",
                'tone' => ($pendingWishes + $pendingPhotos) > 0 ? 'warning' : 'neutral',
                'route' => route('staff.wishes.index'),
            ];

            if ($pendingWishes > 0) {
                $priorityTasks[] = [
                    'level' => 'P1',
                    'title' => "{$pendingWishes} lời chúc mừng đang tạm ẩn / chờ duyệt",
                    'desc' => 'Duyệt nhanh để hiển thị lên thiệp cưới và sổ lưu bút của cặp đôi.',
                    'cta' => 'Duyệt Lời Chúc',
                    'route' => route('staff.wishes.index', ['status' => 'pending']),
                ];
            }
            if ($pendingModeration > 0) {
                $priorityTasks[] = [
                    'level' => 'P1',
                    'title' => "{$pendingModeration} đánh giá / báo cáo vi phạm chờ xử lý",
                    'desc' => 'Rà soát nội dung khách gửi và đánh dấu trạng thái kiểm duyệt.',
                    'cta' => 'Mở Kiểm Duyệt',
                    'route' => route('staff.moderation.index'),
                ];
            }
        }

        // 4. Tài Chính & Đối Soát
        if ($this->rbac->hasPermission($user, 'finance.view')) {
            $pendingOrders = Order::where('status', 'pending')->count();
            $paidToday = Order::where('status', 'paid')->whereDate('paid_at', today())->count();
            $pendingReconciliations = OrderReconciliation::where('status', 'pending')->count();
            $draftInvoices = Invoice::where('status', Invoice::STATUS_PENDING)->count();
            $pendingCommissions = PartnerCommission::where('status', 'pending')->count();

            $kpis[] = [
                'label' => 'Đơn Chờ Thanh Toán',
                'value' => number_format($pendingOrders),
                'sub' => "{$paidToday} đơn chốt hôm nay",
                'tone' => $pendingOrders > 0 ? 'warning' : 'success',
                'route' => route('staff.orders.index', ['status' => 'pending']),
            ];
            $kpis[] = [
                'label' => 'Đề Xuất Đối Soát',
                'value' => number_format($pendingReconciliations),
                'sub' => "{$draftInvoices} hóa đơn nháp · {$pendingCommissions} hoa hồng chờ",
                'tone' => $pendingReconciliations > 0 ? 'primary' : 'neutral',
                'route' => route('staff.reconciliations.index'),
            ];

            $quickActions[] = ['label' => 'Kiểm Tra Đơn VietQR', 'route' => route('staff.orders.index', ['status' => 'pending']), 'primary' => true];
            $quickActions[] = ['label' => 'Lập Phiếu Đối Soát', 'route' => route('staff.reconciliations.index'), 'primary' => false];

            if ($pendingOrders > 0) {
                $priorityTasks[] = [
                    'level' => 'P0',
                    'title' => "{$pendingOrders} đơn hàng đang chờ xác nhận chuyển khoản",
                    'desc' => 'Kiểm tra giao dịch trực tiếp qua API SePay/TinoPay hoặc lập phiếu đề xuất đối soát 4-Eyes.',
                    'cta' => 'Mở Đơn Hàng',
                    'route' => route('staff.orders.index', ['status' => 'pending']),
                ];
            }
        }

        // 5. Mẫu Thiệp, Nội Dung & Shop
        if ($this->rbac->hasPermission($user, 'templates.view')) {
            $activeTemplates = InvitationTemplate::where('is_active', true)->count();
            $draftTemplates = InvitationTemplate::where('is_active', false)->count();

            $kpis[] = [
                'label' => 'Kho Mẫu Thiệp',
                'value' => number_format($activeTemplates),
                'sub' => "{$draftTemplates} mẫu nháp / tạm ẩn",
                'tone' => 'primary',
                'route' => route('staff.templates.index'),
            ];
            $quickActions[] = ['label' => 'Quản Lý Mẫu Thiệp', 'route' => route('staff.templates.index'), 'primary' => true];
        }

        if ($this->rbac->hasPermission($user, 'content.view')) {
            $draftBlogs = BlogPost::where('status', 'draft')->count();
            $publishedBlogs = BlogPost::where('status', 'published')->count();

            $kpis[] = [
                'label' => 'Bài Viết Blog',
                'value' => number_format($publishedBlogs),
                'sub' => "{$draftBlogs} bản nháp chờ hoàn thiện",
                'tone' => 'neutral',
                'route' => route('staff.blog.index'),
            ];
            $quickActions[] = ['label' => 'Soạn Bài Blog Mới', 'route' => route('staff.blog.index'), 'primary' => true];
        }

        if ($this->rbac->hasPermission($user, 'shop.view')) {
            $activeProducts = ShopProduct::where('is_active', true)->count();
            $pendingProducts = ShopProduct::where('is_active', false)->count();

            $kpis[] = [
                'label' => 'Sản Phẩm Shop Cưới',
                'value' => number_format($activeProducts),
                'sub' => "{$pendingProducts} SP đang ẩn / chờ duyệt",
                'tone' => 'primary',
                'route' => route('staff.shop.index'),
            ];
            $quickActions[] = ['label' => 'Cập Nhật Shop Cưới', 'route' => route('staff.shop.index'), 'primary' => false];
        }

        // Giới hạn tối đa 4 thẻ KPI gọn đẹp (ưu tiên các chỉ số đầu theo chức vụ)
        $kpis = array_slice($kpis, 0, 4);
        $quickActions = array_slice($quickActions, 0, 6);

        return [
            'kpis' => $kpis,
            'priority_tasks' => $priorityTasks,
            'quick_actions' => $quickActions,
            'recent_logs' => $this->getPersonalRecentLogs($user, 8),
        ];
    }

    /**
     * Chỉ đọc lịch sử thao tác của CHÍNH nhân viên đang đăng nhập từ admin_audit.jsonl.
     *
     * @return list<array<string, mixed>>
     */
    public function getPersonalRecentLogs(User $user, int $limit = 20): array
    {
        $path = AuditLogger::path();
        if (! File::exists($path)) {
            return [];
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines) || $lines === []) {
            return [];
        }

        $results = [];
        for ($i = count($lines) - 1; $i >= 0 && count($results) < $limit; $i--) {
            $decoded = json_decode($lines[$i], true);
            if (! is_array($decoded)) {
                continue;
            }
            if ((int) ($decoded['admin_id'] ?? 0) !== (int) $user->id) {
                continue;
            }
            $results[] = $decoded;
        }

        return $results;
    }
}
