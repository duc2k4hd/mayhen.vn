<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đặt sau admin.auth / staff.auth nên có tác dụng dù người dùng đăng nhập từ cửa nào (trang admin, trang khách, Google, ghi nhớ).
 */
class RequireTwoFactor
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($this->twoFactor->enabled($user)) {
            if ((int) $request->session()->get(TwoFactorService::SESSION_KEY) === (int) $user->id) {
                return $next($request);
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'Cần nhập mã xác thực 2 lớp.'], 403)
                : redirect()->guest(route('two_factor.challenge'));
        }

        if (config('app.two_factor_required')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Tài khoản phải bật xác thực 2 lớp.'], 403)
                : redirect()->route('two_factor.setup')->with('error', 'Tài khoản quản trị phải bật xác thực 2 lớp trước khi tiếp tục.');
        }

        return $next($request);
    }
}
