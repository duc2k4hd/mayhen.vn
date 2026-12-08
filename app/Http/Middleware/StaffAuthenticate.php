<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StaffAuthenticate
{
    /**
     * Xác thực phiên nhân viên cho Cổng Vận Hành /staff (tách biệt hoàn toàn khỏi khách hàng & đối tác).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Vui lòng đăng nhập tài khoản nhân viên.'], 401);
            }

            return redirect()->guest(route('staff.login'));
        }

        $user = Auth::user();
        if (! $user || ! method_exists($user, 'canAccessStaffPortal') || ! $user->canAccessStaffPortal()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tài khoản không có quyền truy cập Cổng Nhân Viên.'], 403);
            }

            return redirect()->route('account.dashboard')
                ->with('error', 'Khu vực này chỉ dành riêng cho nhân sự vận hành nội bộ.');
        }

        if (method_exists($user, 'isLocked') && $user->isLocked()) {
            $reason = $user->lock_reason ?: 'Tài khoản đã bị tạm khóa bởi Quản trị viên.';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => $reason], 403);
            }

            return redirect()->route('staff.login')
                ->withErrors(['email' => "Tài khoản nhân viên của bạn đang bị khóa. Lý do: {$reason}"]);
        }

        return $next($request);
    }
}
