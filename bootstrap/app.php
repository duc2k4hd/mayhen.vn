<?php

use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\AuthenticateDeveloperApiKey;
use App\Http\Middleware\DetectCustomDomain;
use App\Http\Middleware\EnforcePlanFeature;
use App\Http\Middleware\EnforceStorageQuota;
use App\Http\Middleware\EnsureAdminOrManager;
use App\Http\Middleware\EnsureAiChatbotNotBanned;
use App\Http\Middleware\EnsurePartnerCenterAccess;
use App\Http\Middleware\EnsureStaffPermission;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureUserIsPartner;
use App\Http\Middleware\ForgetHandedOverInvitations;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SeoRedirectMiddleware;
use App\Http\Middleware\SerializeQuotaRequests;
use App\Http\Middleware\StaffAuthenticate;
use App\Http\Middleware\SupportImpersonationMiddleware;
use App\Http\Middleware\TrackToolUserActivity;
use App\Http\Middleware\VerifyTurnstile;
use App\Services\ErrorAlertService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SeoRedirectMiddleware::class);

        $middleware->web(append: [
            SecurityHeaders::class,
            DetectCustomDomain::class,
            SupportImpersonationMiddleware::class,
            TrackToolUserActivity::class,
            ForgetHandedOverInvitations::class,
            EnforcePlanFeature::class,
            SerializeQuotaRequests::class,
            EnforceStorageQuota::class,
        ]);

        $middleware->alias([
            'admin.auth' => AdminAuthenticate::class,
            'admin.manager' => EnsureAdminOrManager::class,
            'admin.super' => EnsureSuperAdmin::class,
            'staff.auth' => StaffAuthenticate::class,
            'two.factor' => RequireTwoFactor::class,
            'staff.permission' => EnsureStaffPermission::class,
            'partner' => EnsureUserIsPartner::class,
            'partner.center' => EnsurePartnerCenterAccess::class,
            'ai_chat.not_banned' => EnsureAiChatbotNotBanned::class,
            'turnstile' => VerifyTurnstile::class,
            'dev.api' => AuthenticateDeveloperApiKey::class,
        ]);

        $middleware->preventRequestForgery(except: [
            'api/payments/tinopay/webhook',
            'api/payments/sepay/webhook',
            'api/webhook/payment',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(fn (Throwable $e) => ErrorAlertService::notify($e));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Bắt toàn bộ ngoại lệ 404 (NotFoundHttpException, abort(404), route not found, findOrFail)
        // và chuyển hướng hiển thị ra view thật errors.404 với HTTP status 404 cho mọi request web
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            return response()->view('errors.404', [
                'exception' => $e,
            ], 404);
        });

        // Bắt toàn bộ ngoại lệ 405 (MethodNotAllowedHttpException)
        // và hiển thị ra view thật errors.405 với HTTP status 405 cho mọi request web
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            return response()->view('errors.405', [
                'exception' => $e,
            ], 405);
        });

        // Bắt lỗi gửi quá nhiều lần (429 Throttle) trên web form (đăng nhập, đăng ký, quên mật khẩu...)
        // để trả về thông báo tiếng Việt thân thiện thay vì trang lỗi mặc định tiếng Anh
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn thao tác hơi nhanh. Vui lòng chờ một lát rồi thử lại nhé.',
                ], 429);
            }

            $headers = $e->getHeaders();
            $retryAfter = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : 0;
            $msg = $retryAfter > 0
                ? "Bạn thao tác hơi nhanh. Vui lòng chờ khoảng {$retryAfter} giây rồi thử lại nhé."
                : 'Bạn thao tác hơi nhanh. Vui lòng chờ một lát rồi thử lại nhé.';

            return back()->withInput($request->except('password', 'password_confirmation', '_token'))->withErrors([
                'email' => $msg,
            ]);
        });

        // Bắt lỗi hết hạn phiên CSRF (419) trên web form để điều hướng về lại form kèm thông báo thân thiện
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.',
                ], 419);
            }

            return back()->withInput($request->except('password', 'password_confirmation', '_token'))->withErrors([
                'email' => 'Phiên làm việc đã hết hạn để đảm bảo an toàn. Vui lòng kiểm tra lại thông tin và thử lại nhé.',
            ]);
        });
    })->create();
