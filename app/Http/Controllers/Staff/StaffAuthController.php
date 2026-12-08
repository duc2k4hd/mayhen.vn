<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffAuthController extends Controller
{
    public function index(): RedirectResponse
    {
        if (Auth::check() && Auth::user()->canAccessStaffPortal()) {
            return redirect()->route('staff.dashboard');
        }

        return redirect()->route('staff.login');
    }

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->canAccessStaffPortal()) {
            return redirect()->route('staff.dashboard');
        }

        return view('staff.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập email nhân sự.',
            'email.email' => 'Địa chỉ email chưa đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $throttleKey = 'staff_login|'.Str::transliterate(Str::lower($validated['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Bạn thử đăng nhập quá nhiều lần. Vui lòng thử lại sau {$seconds} giây."])
                ->withInput($request->only('email'));
        }

        if (Auth::attempt(['email' => $validated['email'], 'password' => $validated['password']], $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user || ! $user->canAccessStaffPortal()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Tài khoản này không thuộc danh sách nhân sự vận hành (/staff).'])
                    ->withInput($request->only('email'));
            }

            if ($user->isLocked()) {
                $reason = $user->lock_reason ?: 'Tài khoản đã bị tạm khóa bởi Quản trị viên.';
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => "Tài khoản nhân viên đã bị khóa. Lý do: {$reason}"])
                    ->withInput($request->only('email'));
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            AuditLogger::log(
                'staff_login',
                'User',
                $user->id,
                "Nhân viên {$user->email} ({$user->name}) đăng nhập Cổng Nhân Viên với chức vụ {$user->role_label}",
                ['portal' => 'staff', 'role' => $user->role, 'ip' => $request->ip()]
            );

            return redirect()->intended(route('staff.dashboard'));
        }

        RateLimiter::hit($throttleKey, 300);

        return back()
            ->withErrors(['email' => 'Email hoặc mật khẩu nhân sự không chính xác.'])
            ->withInput($request->only('email'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            AuditLogger::log(
                'staff_logout',
                'User',
                $user->id,
                "Nhân viên {$user->email} ({$user->name}) đăng xuất khỏi Cổng Nhân Viên",
                ['portal' => 'staff', 'role' => $user->role, 'ip' => $request->ip()]
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login')->with('success', 'Bạn đã đăng xuất an toàn khỏi Cổng Nhân Viên.');
    }
}
