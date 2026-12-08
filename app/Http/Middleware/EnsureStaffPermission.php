<?php

namespace App\Http\Middleware;

use App\Services\AdminRbacService;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffPermission
{
    public function __construct(
        protected AdminRbacService $rbac
    ) {}

    /**
     * Kiểm tra quyền theo ma trận RBAC cho từng phân hệ trên /staff.
     * Hỗ trợ truyền 1 quyền hoặc nhiều quyền theo logic OR: staff.permission:support.view|rsvp.moderate
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permissions = ''): Response
    {
        $user = Auth::user();
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->guest(route('staff.login'));
        }

        $required = array_values(array_filter(
            array_map('trim', preg_split('/[|,]/', $permissions) ?: [])
        ));

        if ($required !== [] && ! $this->rbac->hasAnyPermission($user, $required)) {
            AuditLogger::log(
                'staff_permission_denied',
                'StaffPortal',
                $user->id,
                "Nhân viên {$user->email} ({$user->role_label}) bị chặn truy cập trái chức vụ: {$request->path()}",
                [
                    'portal' => 'staff',
                    'role' => $user->role,
                    'required_permissions' => $required,
                    'method' => $request->method(),
                    'path' => $request->path(),
                ]
            );

            $message = 'Chức vụ hiện tại của bạn chưa được cấp quyền cho tính năng này. Vui lòng liên hệ Quản trị viên nếu cần mở quyền.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
