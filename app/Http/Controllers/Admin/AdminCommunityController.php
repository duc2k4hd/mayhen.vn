<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityPost;
use App\Models\CommunityPostReport;
use App\Services\Admin\AdminSidebarBadgeService;
use App\Services\AuditLogger;
use App\Services\Community\CommunityMediaService;
use App\Services\Community\CommunityPaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminCommunityController extends Controller
{
    public function __construct(
        protected CommunityPaymentService $payments,
        protected CommunityMediaService $media
    ) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $payment = trim((string) $request->query('payment', ''));
        $category = trim((string) $request->query('category', ''));
        $q = trim((string) $request->query('q', ''));

        $postsQuery = CommunityPost::query()
            ->with(['partner:id,business_name,slug,tier,status', 'user:id,name,email'])
            ->withCount(['reports as pending_reports_count' => static fn ($r) => $r->where('status', CommunityPostReport::STATUS_PENDING)]);

        if ($status !== '') {
            $postsQuery->where('status', $status);
        }
        if ($payment !== '') {
            $postsQuery->where('payment_status', $payment);
        }
        if ($category !== '') {
            $postsQuery->where('category', $category);
        }
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $postsQuery->where(function ($sub) use ($like): void {
                $sub->where('title', 'like', $like)
                    ->orWhere('payment_order_code', 'like', $like)
                    ->orWhere('province_name', 'like', $like);
            });
        }

        $posts = $postsQuery->orderByDesc('created_at')->paginate(20)->withQueryString();

        $pendingReports = CommunityPostReport::query()
            ->with(['post:id,uuid,slug,title,status', 'reporter:id,name,email'])
            ->where('status', CommunityPostReport::STATUS_PENDING)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        $postRevenue = (int) CommunityPost::query()->where('payment_status', CommunityPost::PAY_PAID)->sum('fee_amount');
        $subRevenue = (int) CommunityPartnerSubscription::query()->where('payment_status', CommunityPartnerSubscription::PAY_PAID)->sum('amount_vnd');

        $kpis = [
            'published' => CommunityPost::query()->where('status', CommunityPost::STATUS_PUBLISHED)->count(),
            'pending_payment' => CommunityPost::query()->where('status', CommunityPost::STATUS_PENDING_PAYMENT)->count(),
            'paid_revenue' => $postRevenue + $subRevenue,
            'active_partner_subs' => CommunityPartnerSubscription::query()->currentlyActive()->count(),
            'pending_reports' => CommunityPostReport::query()->where('status', CommunityPostReport::STATUS_PENDING)->count(),
            'high_risk' => CommunityPost::query()->where('risk_score', '>=', 50)->count(),
        ];

        return view('admin.pages.community.index', [
            'posts' => $posts,
            'pendingReports' => $pendingReports,
            'kpis' => $kpis,
            'categories' => config('community.categories', []),
            'filters' => [
                'status' => $status,
                'payment' => $payment,
                'category' => $category,
                'q' => $q,
            ],
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $post = CommunityPost::query()->findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:published,hidden,rejected,expired'],
            'moderation_note' => ['nullable', 'string', 'max:180'],
        ]);

        if ($validated['status'] === CommunityPost::STATUS_PUBLISHED && ! $post->isPaid()) {
            $feeFmt = number_format((int) $post->fee_amount, 0, ',', '.').'đ';

            return back()->with('error', "Bài đăng chưa thanh toán {$feeFmt}. Hãy xác nhận thanh toán trước khi xuất bản.");
        }

        $post->forceFill([
            'status' => $validated['status'],
            'moderation_note' => $validated['moderation_note'] ?? $post->moderation_note,
            'moderated_by' => $request->user()?->id,
            'moderated_at' => now(),
            'published_at' => $validated['status'] === CommunityPost::STATUS_PUBLISHED && $post->published_at === null ? now() : $post->published_at,
        ])->save();

        AuditLogger::log(
            action: 'admin.community.status_updated',
            targetType: 'CommunityPost',
            targetId: $post->id,
            description: "Admin chuyển trạng thái tin đối tác #{$post->payment_order_code} sang [{$validated['status']}]",
            details: ['status' => $validated['status'], 'note' => $validated['moderation_note'] ?? null]
        );
        AdminSidebarBadgeService::clearCache();

        return back()->with('success', "Đã cập nhật trạng thái tin #{$post->payment_order_code}.");
    }

    public function toggleFeatured(Request $request, int $id): RedirectResponse
    {
        $post = CommunityPost::query()->findOrFail($id);
        $newState = ! $post->is_featured;
        $post->forceFill([
            'is_featured' => $newState,
            'featured_until' => $newState ? now()->addDays(7) : null,
        ])->save();

        AuditLogger::log(
            action: 'admin.community.featured_toggled',
            targetType: 'CommunityPost',
            targetId: $post->id,
            description: ($newState ? 'Bật' : 'Tắt')." nổi bật tin đối tác #{$post->payment_order_code}"
        );

        return back()->with('success', ($newState ? 'Đã ghim nổi bật' : 'Đã tắt nổi bật')." tin #{$post->payment_order_code}.");
    }

    public function approvePayment(Request $request, int $id): RedirectResponse
    {
        $post = CommunityPost::query()->findOrFail($id);
        $admin = $request->user();
        abort_if($admin === null, 401);

        $feeFmt = number_format((int) $post->fee_amount, 0, ',', '.').'đ';
        $note = trim((string) $request->input('note', "Admin xác nhận chuyển khoản thủ công {$feeFmt}"));
        $this->payments->adminApprovePayment($post, $admin, $note);
        AdminSidebarBadgeService::clearCache();

        return back()->with('success', "Đã xác nhận thanh toán {$feeFmt} và xuất bản tin #{$post->payment_order_code}.");
    }

    public function handleReport(Request $request, int $reportId): RedirectResponse
    {
        $report = CommunityPostReport::query()->with('post')->findOrFail($reportId);
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:resolve_hide,resolve_only,dismiss'],
            'resolution_note' => ['nullable', 'string', 'max:240'],
        ]);

        if ($validated['action'] === 'resolve_hide' && $report->post !== null) {
            $report->post->forceFill([
                'status' => CommunityPost::STATUS_HIDDEN,
                'moderation_note' => $validated['resolution_note'] ?: 'Ẩn theo báo cáo vi phạm cộng đồng.',
                'moderated_by' => $request->user()?->id,
                'moderated_at' => now(),
            ])->save();
        }

        $report->forceFill([
            'status' => $validated['action'] === 'dismiss' ? CommunityPostReport::STATUS_DISMISSED : CommunityPostReport::STATUS_RESOLVED,
            'handled_by' => $request->user()?->id,
            'handled_at' => now(),
            'resolution_note' => $validated['resolution_note'] ?? null,
        ])->save();

        AuditLogger::log(
            action: 'admin.community.report_handled',
            targetType: 'CommunityPostReport',
            targetId: $report->id,
            description: "Xử lý báo cáo #{$report->id} ({$validated['action']})"
        );
        AdminSidebarBadgeService::clearCache();

        return back()->with('success', "Đã xử lý báo cáo #{$report->id}.");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $post = CommunityPost::query()->findOrFail($id);
        $mediaUrls = is_array($post->media_json) ? $post->media_json : [];
        $code = $post->payment_order_code;
        $post->delete();
        $this->media->deleteMediaUrls($mediaUrls);

        AuditLogger::log(
            action: 'admin.community.post_deleted',
            targetType: 'CommunityPost',
            targetId: $id,
            description: "Admin xóa tin đối tác #{$code}"
        );
        AdminSidebarBadgeService::clearCache();

        return back()->with('success', "Đã xóa tin #{$code}.");
    }
}
