<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wedding;
use App\Services\AdminRbacService;
use App\Services\AuditLogger;
use App\Services\Staff\StaffDashboardService;
use App\Services\Staff\StaffNavigationService;
use App\Services\UserAvatarService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffDashboardController extends Controller
{
    public function __construct(
        protected StaffDashboardService $dashboardService,
        protected StaffNavigationService $navigationService,
        protected AdminRbacService $rbac
    ) {}

    /**
     * Bảng điều khiển "Việc Hôm Nay" cá nhân hóa 100% theo quyền chức vụ.
     */
    public function dashboard(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->dashboardService->buildDashboardData($user);
        $roleMeta = $this->navigationService->getRoleMeta($user);

        return view('staff.pages.dashboard', [
            'user' => $user,
            'roleMeta' => $roleMeta,
            'kpis' => $data['kpis'],
            'priorityTasks' => $data['priority_tasks'],
            'quickActions' => $data['quick_actions'],
            'recentLogs' => $data['recent_logs'],
        ]);
    }

    /**
     * Hồ sơ nhân viên, ma trận quyền đang được cấp (chỉ đọc) và lịch sử thao tác cá nhân.
     */
    public function profile(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $roleMeta = $this->navigationService->getRoleMeta($user);
        $grantedKeys = $this->rbac->getPermissionsForUser($user);

        $grantedPermissions = [];
        foreach (AdminRbacService::PERMISSION_GROUPS as $group) {
            foreach ($group['permissions'] as $permKey => $permLabel) {
                if (in_array($permKey, $grantedKeys, true)) {
                    $grantedPermissions[] = [
                        'key' => $permKey,
                        'label' => $permLabel,
                        'group' => $group['label'],
                    ];
                }
            }
        }

        return view('staff.pages.profile', [
            'user' => $user,
            'roleMeta' => $roleMeta,
            'grantedPermissions' => $grantedPermissions,
            'recentLogs' => $this->dashboardService->getPersonalRecentLogs($user, 25),
        ]);
    }

    /**
     * Nhân viên tự đổi mật khẩu định kỳ (yêu cầu xác thực mật khẩu hiện tại).
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới chưa khớp.',
            'password.different' => 'Mật khẩu mới không được trùng mật khẩu hiện tại.',
        ]);

        if (! Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return back()->withErrors([
                'current_password' => 'Mật khẩu hiện tại chưa chính xác.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $validated['password']),
        ])->save();

        AuditLogger::log(
            'staff_password_changed',
            'User',
            $user->id,
            "Nhân viên {$user->name} tự đổi mật khẩu tại Cổng Nhân Viên.",
            ['portal' => 'staff', 'role' => $user->role]
        );

        return back()->with('success', 'Đã cập nhật mật khẩu mới thành công.');
    }

    /**
     * Cập nhật ảnh đại diện cá nhân (chuyển WebP cục bộ 256x256, xóa EXIF).
     */
    public function updateAvatar(Request $request, UserAvatarService $avatarService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
        ], [
            'avatar.required' => 'Vui lòng chọn ảnh đại diện cần tải lên.',
            'avatar.image' => 'Tệp tải lên phải là định dạng hình ảnh hợp lệ.',
            'avatar.max' => 'Dung lượng ảnh tối đa là 3MB.',
        ]);

        $file = $request->file('avatar');
        $stored = $file ? $avatarService->storeUploadedAvatar($user, $file) : null;

        if ($stored === null) {
            return back()->with('error', 'Không thể xử lý ảnh đại diện. Vui lòng thử lại với ảnh JPG/PNG/WebP.');
        }

        AuditLogger::log(
            'staff_avatar_updated',
            'User',
            $user->id,
            "Nhân viên {$user->name} cập nhật ảnh đại diện tại Cổng Nhân Viên.",
            ['portal' => 'staff']
        );

        return back()->with('success', 'Đã cập nhật ảnh đại diện thành công.');
    }

    /**
     * Sổ tay Quy trình Vận hành (SOP) lọc ưu tiên theo nhóm quyền thực tế của nhân viên.
     */
    public function sop(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $guides = [];

        if ($this->rbac->hasPermission($user, 'guests.view')) {
            $guides[] = [
                'badge' => 'Lễ Tân & Sự Kiện',
                'tone' => 'success',
                'title' => 'Quy trình Điểm Danh QR & Đón Khách Phát Sinh (Walk-in)',
                'steps' => [
                    'Mở Trạm Điểm Danh QR, chọn đúng đám cưới diễn ra trong ngày trước khi mở cửa sảnh.',
                    'Tìm nhanh khách theo tên, số điện thoại hoặc tên bàn rồi chạm 1 lần nút "Điểm danh" kèm số người thực tế.',
                    'Trường hợp khách đi cùng chưa có trong danh sách, mở mục "Thêm khách phát sinh" và xếp ngay vào bàn dự phòng.',
                    'Khi cần đổi bàn, vào mục Sơ Đồ Bàn và chọn bàn đích có ghế trống; tuyệt đối không tự ý xóa khách.',
                ],
            ];
        }

        if ($this->rbac->hasPermission($user, 'support.view')) {
            $guides[] = [
                'badge' => 'Chăm Sóc Khách Hàng',
                'tone' => 'primary',
                'title' => 'Quy trình Phản Hồi Ticket CSKH, SLA & Leo Thang (Escalation)',
                'steps' => [
                    'Ưu tiên xử lý các Ticket gắn nhãn "Khẩn cấp" hoặc sắp vượt hạn SLA trong 30 phút đầu.',
                    'Sử dụng Tra Cứu Nhanh (theo mã đơn MH*, slug thiệp, SĐT) để xác minh trạng thái thiệp trước khi trả lời.',
                    'Dùng mẫu Macro phản hồi sẵn và ghi chú nội bộ màu vàng khi cần bàn giao ca trực.',
                    'Các yêu cầu hoàn tiền, đổi gói đặc biệt hoặc sự cố kỹ thuật sâu: bấm "Chuyển cấp quản lý (Escalate)" kèm lý do rõ ràng.',
                ],
            ];
        }

        if ($this->rbac->hasPermission($user, 'rsvp.moderate')) {
            $guides[] = [
                'badge' => 'Kiểm Duyệt Nội Dung',
                'tone' => 'warning',
                'title' => 'Nguyên tắc Duyệt Lời Chúc, Ảnh Khách LED & Đánh Giá',
                'steps' => [
                    'Kiểm duyệt nội dung spam, quảng cáo, ngôn từ không phù hợp trước khi cho hiển thị lên thiệp và màn hình LED.',
                    'Sử dụng nút "Tạm ẩn / Hiển thị" để kiểm soát an toàn; hệ thống không cho xóa vĩnh viễn để bảo toàn bằng chứng đối soát.',
                    'Với báo cáo vi phạm (Content Reports), luôn ghi ngắn gọn lý do xử lý trước khi đánh dấu Đã xử lý.',
                ],
            ];
        }

        if ($this->rbac->hasPermission($user, 'finance.view')) {
            $guides[] = [
                'badge' => 'Tài Chính 4-Eyes',
                'tone' => 'primary',
                'title' => 'Quy trình Đối Soát Đơn VietQR & Kiểm Duyệt Hai Lớp (4-Eyes)',
                'steps' => [
                    'Khi khách báo đã chuyển khoản nhưng đơn vẫn Chờ thanh toán, bấm "Kiểm tra GD API" để đối chiếu trực tiếp với SePay/TinoPay.',
                    'Nếu giao dịch cần duyệt tay (khách ghi sai nội dung CK) hoặc hoàn tiền, lập "Đề Xuất Đối Soát" kèm mã giao dịch ngân hàng.',
                    'Mọi đề xuất đối soát từ Cổng Nhân Viên luôn ở trạng thái "Chờ duyệt" để Super Admin phê duyệt cuối trong /admin.',
                    'Tuyệt đối không chia sẻ sao kê, thông tin khách hàng hay mã đơn ra bên ngoài kênh làm việc nội bộ.',
                ],
            ];
        }

        if ($this->rbac->hasAnyPermission($user, ['templates.view', 'content.view', 'shop.view'])) {
            $guides[] = [
                'badge' => 'Nội Dung & Shop',
                'tone' => 'success',
                'title' => 'Quy trình Biên Tập Blog, Tin Tức & Sản Phẩm Shop Cưới',
                'steps' => [
                    'Bài viết Blog/Tin tức và Sản phẩm Shop Cưới tạo mới từ tài khoản Biên tập sẽ tự lưu ở trạng thái "Bản nháp / Chờ duyệt".',
                    'Kiểm tra kỹ giá bán, giá niêm yết, link tiếp thị liên kết (Affiliate URL) và ảnh sản phẩm trước khi báo Quản lý duyệt xuất bản.',
                    'Khi sản phẩm hết hàng hoặc đổi link, dùng ô "Cập nhật nhanh" trực tiếp trên danh sách thay vì tạo trùng sản phẩm.',
                ],
            ];
        }

        // Luôn có mục An Toàn Bảo Mật chung cho 100% nhân viên
        $guides[] = [
            'badge' => 'An Toàn & Bảo Mật',
            'tone' => 'danger',
            'title' => 'Quy Tắc Bảo Mật Dữ Liệu Khách Hàng (Luật 91/2025/QH15)',
            'steps' => [
                'Không dùng chung tài khoản nhân viên, không chụp ảnh màn hình dữ liệu số điện thoại/email khách gửi ra nhóm ngoài.',
                'Mọi thao tác trên /staff đều được ghi vết Audit Log kèm thời gian, người thực hiện và địa chỉ IP.',
                'Đăng xuất an toàn ngay sau khi kết thúc ca trực trên máy tính dùng chung hoặc máy tính bảng tại sảnh tiệc.',
            ],
        ];

        return view('staff.pages.sop', [
            'guides' => $guides,
            'roleMeta' => $this->navigationService->getRoleMeta($user),
        ]);
    }

    /**
     * Radar Sự Kiện 14 ngày tới dành cho Quản lý vận hành (weddings.edit).
     */
    public function radar(Request $request): View
    {
        $today = today();
        $until = today()->addDays(14);

        $weddings = Wedding::with(['user:id,name,email', 'invitations:id,wedding_id,slug,status,is_published'])
            ->withCount(['guests', 'wishes'])
            ->whereBetween('wedding_date', [$today, $until])
            ->orderBy('wedding_date')
            ->get();

        $items = $weddings->map(function (Wedding $wedding) use ($today): array {
            $invitation = $wedding->invitations->first();
            $isPublished = $invitation !== null && ((bool) $invitation->is_published || $invitation->status === 'published');
            $daysLeft = (int) $today->diffInDays($wedding->wedding_date, false);
            $issues = [];

            if ($invitation === null) {
                $issues[] = 'Chưa tạo thiệp';
            } elseif (! $isPublished) {
                $issues[] = 'Thiệp chưa xuất bản';
            }

            if ((int) $wedding->guests_count === 0) {
                $issues[] = 'Chưa nhập khách mời';
            }

            if (empty($wedding->venue_name)) {
                $issues[] = 'Thiếu tên địa điểm';
            }

            return [
                'wedding' => $wedding,
                'invitation' => $invitation,
                'is_published' => $isPublished,
                'days_left' => $daysLeft,
                'issues' => $issues,
                'is_ready' => $issues === [],
            ];
        });

        $stats = [
            'today' => $items->where('days_left', 0)->count(),
            'next_7' => $items->filter(fn (array $i): bool => $i['days_left'] >= 0 && $i['days_left'] <= 7)->count(),
            'total_14' => $items->count(),
            'needs_attention' => $items->where('is_ready', false)->count(),
        ];

        return view('staff.pages.radar', [
            'items' => $items,
            'stats' => $stats,
        ]);
    }
}
