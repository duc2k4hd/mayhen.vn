<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommunityAutoPublishSchedule;
use App\Models\CommunityAutoPublishSource;
use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityPost;
use App\Models\CommunityPostReport;
use App\Services\Admin\AdminSidebarBadgeService;
use App\Services\AuditLogger;
use App\Services\Community\AutoPublish\AutoPublishSettingsService;
use App\Services\Community\AutoPublish\CommunityAutoPublishService;
use App\Services\Community\CommunityMediaService;
use App\Services\Community\CommunityPaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminCommunityController extends Controller
{
    public function __construct(
        protected CommunityPaymentService $payments,
        protected CommunityMediaService $media,
        protected AutoPublishSettingsService $autoPublishSettings,
        protected CommunityAutoPublishService $autoPublisher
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
            'autoPublishEnabled' => (bool) ($this->autoPublishSettings->getSettings()['enabled'] ?? false),
            'categories' => config('community.categories', []),
            'filters' => [
                'status' => $status,
                'payment' => $payment,
                'category' => $category,
                'q' => $q,
            ],
        ]);
    }

    public function autoPublishIndex(): View
    {
        $settings = $this->autoPublishSettings->getSettings();
        $today = now()->toDateString();

        $todaySchedules = CommunityAutoPublishSchedule::query()
            ->with(['publishedPost:id,slug,title', 'publishedReel:id,slug,title'])
            ->whereDate('schedule_date', $today)
            ->orderBy('scheduled_at')
            ->get();

        $recentSchedules = CommunityAutoPublishSchedule::query()
            ->with(['publishedPost:id,slug,title', 'publishedReel:id,slug,title'])
            ->orderByDesc('scheduled_at')
            ->limit(25)
            ->get();

        $stats = [
            'today_total' => $todaySchedules->count(),
            'today_published' => $todaySchedules->where('status', CommunityAutoPublishSchedule::STATUS_PUBLISHED)->count(),
            'today_pending' => $todaySchedules->where('status', CommunityAutoPublishSchedule::STATUS_PENDING)->count(),
            'all_published' => CommunityAutoPublishSchedule::query()->where('status', CommunityAutoPublishSchedule::STATUS_PUBLISHED)->count(),
            'sources_indexed' => CommunityAutoPublishSource::query()->count(),
        ];

        return view('admin.pages.community.auto-publish', [
            'settings' => $settings,
            'todaySchedules' => $todaySchedules,
            'recentSchedules' => $recentSchedules,
            'stats' => $stats,
        ]);
    }

    public function autoPublishUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'community_enabled' => ['nullable', 'boolean'],
            'reels_enabled' => ['nullable', 'boolean'],
            'community_posts_per_day' => ['required', 'integer', 'min:0', 'max:10'],
            'reels_per_day' => ['required', 'integer', 'min:0', 'max:10'],
            'window_start_hour' => ['required', 'integer', 'min:5', 'max:21'],
            'window_end_hour' => ['required', 'integer', 'min:7', 'max:23'],
            'min_gap_minutes' => ['required', 'integer', 'min:30', 'max:360'],
            'source_mode' => ['required', 'string', 'in:hybrid,facebook_and_web,ai_editorial_only'],
            'facebook_page_ids' => ['nullable', 'string', 'max:2000'],
            'facebook_access_token' => ['nullable', 'string', 'max:1000'],
            'clear_facebook_token' => ['nullable', 'boolean'],
            'search_keywords' => ['nullable', 'string', 'max:3000'],
            'reels_keywords' => ['nullable', 'string', 'max:3000'],
        ]);

        $this->autoPublishSettings->updateSettings([
            'enabled' => $request->boolean('enabled'),
            'community_enabled' => $request->boolean('community_enabled'),
            'reels_enabled' => $request->boolean('reels_enabled'),
            'community_posts_per_day' => $validated['community_posts_per_day'],
            'reels_per_day' => $validated['reels_per_day'],
            'window_start_hour' => $validated['window_start_hour'],
            'window_end_hour' => $validated['window_end_hour'],
            'min_gap_minutes' => $validated['min_gap_minutes'],
            'source_mode' => $validated['source_mode'],
            'facebook_page_ids' => $validated['facebook_page_ids'] ?? '',
            'facebook_access_token' => $validated['facebook_access_token'] ?? '',
            'clear_facebook_token' => $request->boolean('clear_facebook_token'),
            'search_keywords' => $validated['search_keywords'] ?? '',
            'reels_keywords' => $validated['reels_keywords'] ?? '',
        ], $request->user()?->id);

        if ($request->boolean('enabled')) {
            $this->autoPublisher->planDailySlots(now(), false);
        }

        return back()->with('success', 'Đã lưu cài đặt AI Đăng Tự Động cho Cộng đồng & Reels.');
    }

    public function autoPublishReplan(): RedirectResponse
    {
        $planned = $this->autoPublisher->planDailySlots(now(), true);

        return back()->with(
            'success',
            "Đã tạo lại khung giờ ngẫu nhiên cho hôm nay: {$planned['community_planned']} bài Cộng đồng & {$planned['reels_planned']} Reels."
        );
    }

    public function autoPublishRunNow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'string', 'in:community,reels'],
        ]);

        $res = $this->autoPublisher->runNowForChannel($validated['channel']);

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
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
