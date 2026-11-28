<?php

namespace App\Http\Middleware;

use App\Models\Partner;
use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsPartner
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->guest(route('login'))->with('error', 'Vui lòng đăng nhập để truy cập Cổng Đối Tác Studio.');
        }

        $user = auth()->user();

        // Quản trị viên hệ thống có thể truy cập cổng đối tác khi đã có ít nhất 1 hồ sơ đối tác
        if ($user->isAdmin()) {
            if (! $user->partner && ! Partner::exists()) {
                return redirect()
                    ->route('partner.register')
                    ->with('info', 'Chưa có hồ sơ Đối tác Studio nào trong hệ thống. Hãy hoàn tất biểu mẫu bên dưới để khởi tạo hồ sơ Đối tác đầu tiên và mở khóa toàn bộ Cổng Đối Tác.');
            }

            return $next($request);
        }

        $partner = $user->partner;

        if (! $partner) {
            return redirect()->route('partner.register')->with('warning', 'Vui lòng hoàn tất đăng ký thông tin Studio / Đối tác trước khi truy cập.');
        }

        if ($partner->isSuspended()) {
            abort(403, 'Tài khoản đối tác Studio của bạn đang tạm thời bị khóa. Vui lòng liên hệ ban quản trị '.PlatformSetting::getBrandName().' (hotline: 0966 688 888) để được hỗ trợ.');
        }

        return $next($request);
    }
}
