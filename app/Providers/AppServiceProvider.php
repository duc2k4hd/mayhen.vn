<?php

namespace App\Providers;

use App\Models\CommunityPost;
use App\Models\CommunityPostComment;
use App\Models\PalmistryRequest;
use App\Models\PlatformSetting;
use App\Policies\CommunityCommentPolicy;
use App\Policies\CommunityPostPolicy;
use App\Policies\PalmistryPolicy;
use App\Services\Admin\AdminSidebarBadgeService;
use App\Services\FeatureFlagService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use App\Services\Intelligence\NineRouterProviderAdapter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists(app_path('helpers.php'))) {
            require_once app_path('helpers.php');
        }

        $this->app->bind(LlmProviderInterface::class, NineRouterProviderAdapter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Gate::policy(PalmistryRequest::class, PalmistryPolicy::class);
        Gate::policy(CommunityPost::class, CommunityPostPolicy::class);
        Gate::policy(CommunityPostComment::class, CommunityCommentPolicy::class);
        Paginator::defaultView('client.components.pagination');
        Paginator::defaultSimpleView('client.components.pagination');

        // Đồng bộ tên thương hiệu từ Cài đặt Admin vào config('app.name') (0 DB query khi cache ấm)
        PlatformSetting::captureInitialAppName((string) config('app.name', 'Mây Hẹn'));
        if (! $this->app->runningInConsole() || $this->app->runningUnitTests()) {
            config(['app.name' => PlatformSetting::getBrandName()]);
        }

        // Chỉ nạp cấu hình SMTP từ Admin khi thực sự cần gửi thư (tránh tốn truy vấn cache thừa trên mọi GET công khai)
        if (
            $this->app->runningInConsole()
            || ! request()->isMethod('GET')
            || request()->is('admin*', 'quen-mat-khau*', 'dang-ky*', 'xac-thuc*')
        ) {
            PlatformSetting::applyMailRuntimeConfiguration();
        }

        // Rate limiter thông minh 2 tầng cho khách mời (lời chúc, RSVP):
        // Tầng 1 theo Session ID (1000 khách chung WiFi tiệc cưới không chặn chéo), Tầng 2 trần IP chống bot xóa cookie.
        RateLimiter::for('guest_interactions', function (Request $request) {
            $sessionKey = $request->session()->getId() ?: $request->ip();

            return [
                Limit::perMinute(60)->by('gi_sess:'.$sessionKey),
                Limit::perMinute(240)->by('gi_ip:'.$request->ip()),
            ];
        });

        // Rate limiter 2 tầng cho đăng nhập / đăng ký (chống Brute-force theo Email đã chuẩn hóa + trần IP)
        RateLimiter::for('auth_attempts', function (Request $request) {
            $normalizedEmail = mb_strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(15)->by('auth_email:'.$normalizedEmail.'|'.$request->ip()),
                Limit::perMinute(40)->by('auth_ip:'.$request->ip()),
            ];
        });

        // Rate limiter 2 tầng cho thao tác phòng thu / biên tập thiệp cưới
        RateLimiter::for('editor_actions', function (Request $request) {
            $actorKey = (string) ($request->user()?->id ?: $request->session()->getId() ?: $request->ip());

            return [
                Limit::perMinute(120)->by('ed_actor:'.$actorKey),
                Limit::perMinute(300)->by('ed_ip:'.$request->ip()),
            ];
        });

        // Rate limiter bảo vệ tải tệp ảnh lên hệ thống (Chống DoS lưu trữ)
        RateLimiter::for('upload_actions', function (Request $request) {
            $key = (string) ($request->user()?->id ?: $request->ip());

            return [
                Limit::perMinute(30)->by('up_actor:'.$key),
                Limit::perMinute(60)->by('up_ip:'.$request->ip()),
            ];
        });

        // Rate limiter 2 tầng cho tìm kiếm tài liệu hướng dẫn (Chống spam API search)
        RateLimiter::for('docs_search', function (Request $request) {
            $actorKey = (string) ($request->user()?->id ?: $request->session()->getId() ?: $request->ip());

            return [
                Limit::perMinute(60)->by('docs_actor:'.$actorKey),
                Limit::perMinute(150)->by('docs_ip:'.$request->ip()),
            ];
        });

        // Rate limiter 2 tầng cho Trợ Lý Chatbot AI Mây Hẹn (Chống spam & cạn kiệt quota khi bot xóa cookie)
        RateLimiter::for('chatbot_messages', function (Request $request) {
            $actorKey = (string) ($request->user()?->id ?: $request->session()->getId() ?: $request->ip());

            return [
                Limit::perMinute(25)->by('chat_actor:'.$actorKey),
                Limit::perMinute(60)->by('chat_ip:'.$request->ip()),
            ];
        });

        // Rate limiter 2 tầng cho đề xuất huấn luyện AI từ khách hàng (Chống spam hàng đợi duyệt)
        RateLimiter::for('chatbot_training', function (Request $request) {
            $actorKey = (string) ($request->user()?->id ?: $request->session()->getId() ?: $request->ip());

            return [
                Limit::perMinute(6)->by('train_actor:'.$actorKey),
                Limit::perMinute(15)->by('train_ip:'.$request->ip()),
            ];
        });

        // Rate limiter chống DDoS / HTTP Flood cho các trang công khai & sitemap (không ảnh hưởng khách thật)
        RateLimiter::for('public_browse', function (Request $request) {
            $key = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(120)->by($key);
        });

        // Rate limiter bảo vệ DB cho các route có bộ lọc tìm kiếm (?q=...)
        RateLimiter::for('public_search', function (Request $request) {
            $key = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(45)->by($key);
        });

        // Rate limiter 2 tầng cho phiên khách Metaverse (chống giả mạo token ngẫu nhiên để né rate limit)
        RateLimiter::for('metaverse_sync', function (Request $request) {
            $token = trim((string) ($request->bearerToken() ?: $request->header('X-Metaverse-Token', '') ?: $request->input('token', '')));
            $validShape = strlen($token) >= 24 && substr_count($token, '.') >= 1;
            $key = $validShape ? 'mv_tok:'.hash('xxh64', $token) : 'mv_ip:'.$request->ip();

            return [
                Limit::perMinute(180)->by($key),
                // Cả nhà hàng hoặc một trạm di động thường chung một IP nên trần này phải đủ cho vài trăm khách.
                Limit::perMinute((int) config('metaverse.sync_per_ip_per_minute', 12000))->by('mv_sync_ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('metaverse_action', function (Request $request) {
            $token = trim((string) ($request->bearerToken() ?: $request->header('X-Metaverse-Token', '') ?: $request->input('token', '')));
            $validShape = strlen($token) >= 24 && substr_count($token, '.') >= 1;
            $key = $validShape ? 'mv_act:'.hash('xxh64', $token) : 'mv_ip:'.$request->ip();

            return [
                Limit::perMinute(90)->by($key),
                Limit::perMinute(400)->by('mv_act_ip:'.$request->ip()),
            ];
        });

        // Rate limiters cho Cộng Đồng Đối Tác Cưới Hỏi (/community) — kiểm soát chặt chống spam & lạm dụng
        RateLimiter::for('community_interact', function (Request $request) {
            $key = 'cm_int:'.($request->user()?->id ?: $request->ip());

            return Limit::perMinute(45)->by($key);
        });

        RateLimiter::for('community_comment', function (Request $request) {
            $key = 'cm_cmt:'.($request->user()?->id ?: $request->ip());

            return Limit::perMinute(15)->by($key);
        });

        RateLimiter::for('community_post_create', function (Request $request) {
            $key = 'cm_post:'.($request->user()?->id ?: $request->ip());

            return Limit::perMinute(6)->by($key);
        });

        RateLimiter::for('community_payment_verify', function (Request $request) {
            $key = 'cm_pay:'.($request->user()?->id ?: $request->ip());

            return Limit::perMinute(10)->by($key);
        });

        // Blade Directives cho Cờ Tính Năng (Feature Flags)
        Blade::if('feature', function (string $key) {
            return app(FeatureFlagService::class)->isEnabled($key);
        });

        // Blade Directives cho Asset Cache-Busting với filemtime (?v=timestamp)
        Blade::directive('asset_v', function ($expression) {
            return "<?php echo asset_v($expression); ?>";
        });
        Blade::directive('assetV', function ($expression) {
            return "<?php echo asset_v($expression); ?>";
        });

        // View Composer cho Admin Shell Master Layout (Badge số lượng dữ liệu toàn bộ menu, cache 15s & bọc an toàn)
        View::composer('admin.layouts.master', function ($view) {
            if (Auth::check() && method_exists(Auth::user(), 'canAccessAdminPanel') && Auth::user()->canAccessAdminPanel()) {
                try {
                    $menuCounts = app(AdminSidebarBadgeService::class)->getCounts();
                } catch (\Throwable) {
                    $menuCounts = [];
                }

                $view->with('adminMenuCounts', $menuCounts);
                $view->with('pendingOrdersBadge', $menuCounts['pending_orders'] ?? 0);
                $view->with('pendingWishesBadge', $menuCounts['pending_wishes'] ?? 0);
                $view->with('openTicketsBadge', $menuCounts['open_tickets'] ?? 0);
                $view->with('failedJobsBadge', $menuCounts['failed_jobs'] ?? 0);
                $view->with('pendingAiTrainingBadge', $menuCounts['pending_ai_training'] ?? 0);
            }
        });
    }
}
