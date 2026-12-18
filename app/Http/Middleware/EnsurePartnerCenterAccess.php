<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\PartnerShop\PartnerCenterAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware bảo vệ toàn bộ khu vực Partner Center (`/partner/*`).
 * Tuân thủ 8 bước kiểm tra bảo mật & cô lập dữ liệu (Mục 12) và chống cache dữ liệu riêng tư (Mục 17).
 */
class EnsurePartnerCenterAccess
{
    public function __construct(
        protected PartnerCenterAccessService $access
    ) {}

    public function handle(Request $request, Closure $next, string $permission = 'dashboard.view'): Response
    {
        // Bước 1: Xác thực người dùng
        $user = $request->user();
        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Bạn cần đăng nhập để tiếp tục.'], 401);
            }

            return redirect()->guest(route('login'));
        }

        // Bước 2: Kiểm tra trạng thái tài khoản
        if ($user->isLocked()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Tài khoản của bạn đang bị tạm khóa.'], 403);
            }
            abort(403, 'Tài khoản của bạn đang bị tạm khóa. Vui lòng liên hệ quản trị viên.');
        }

        // Bước 3 & 5: Xác định gian hàng và vai trò trực tiếp từ DB (không tin input người dùng)
        $context = $this->access->resolveContext($user);
        if ($context === null) {
            if ($request->expectsJson() || $request->is('api/*') || ! $request->isMethod('GET')) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Bạn chưa có quyền truy cập Partner Center.'], 403)
                    : abort(403, 'Bạn chưa đăng ký gian hàng đối tác hoặc quyền nhân viên đã bị thu hồi.');
            }

            return redirect()->route('partner_center.register')
                ->with('info', 'Hãy đăng ký mở gian hàng đối tác để sử dụng Partner Center (miễn phí 7 ngày đầu tiên).');
        }

        // Bước 4: Kiểm tra quyền thao tác cụ thể (default-deny)
        if (! $this->access->hasPermission($context, $permission)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Bạn không có quyền thực hiện thao tác này.'], 403);
            }
            abort(403, 'Bạn không được cấp quyền thực hiện chức năng này trong gian hàng.');
        }

        $request->attributes->set('partner_context', $context);

        /** @var Response $response */
        $response = $next($request);

        // Mục 17: Chống index & chống cache dữ liệu riêng tư
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
