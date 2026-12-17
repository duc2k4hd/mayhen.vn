<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and attach modern security headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // 0. Ẩn phiên bản PHP để tăng bảo mật máy chủ
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        // 1. Chống MIME-Type Sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // 2. Chống Clickjacking nhưng cho phép iframe nội bộ của chính mayhen.vn (Preview / Studio Canvas)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // 3. Bảo vệ XSS trình duyệt kế thừa
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // 4. Referrer-Policy chuẩn khuyến nghị của Google (bảo toàn policy chặt hơn như no-referrer ở các trang chứa token)
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        // 5. Cấp quyền camera (máy quét QR); mở quyền định vị geolocation=(self) riêng cho Cộng Đồng & Reels
        $permissionsPolicy = $request->is('community', 'community/*', 'reels', 'reels/*')
            ? 'camera=(self), microphone=(), geolocation=(self)'
            : 'camera=(self), microphone=(), geolocation=()';
        $response->headers->set('Permissions-Policy', $permissionsPolicy);

        // 6. Kích hoạt Strict-Transport-Security (HSTS) trên môi trường HTTPS
        if ($request->isSecure() || config('app.env') === 'production') {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
