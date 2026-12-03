<?php

use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\DetectCustomDomain;
use App\Http\Middleware\EnsureAdminOrManager;
use App\Http\Middleware\EnsureAiChatbotNotBanned;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureUserIsPartner;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SeoRedirectMiddleware;
use App\Http\Middleware\SupportImpersonationMiddleware;
use App\Http\Middleware\TrackToolUserActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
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
        ]);

        $middleware->alias([
            'admin.auth' => AdminAuthenticate::class,
            'admin.manager' => EnsureAdminOrManager::class,
            'admin.super' => EnsureSuperAdmin::class,
            'partner' => EnsureUserIsPartner::class,
            'ai_chat.not_banned' => EnsureAiChatbotNotBanned::class,
        ]);

        $middleware->preventRequestForgery(except: [
            'api/payments/sepay/webhook',
            'api/webhook/payment',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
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
    })->create();
