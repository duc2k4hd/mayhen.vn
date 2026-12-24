<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $this->staffUser($request);

        return $this->twoFactor->enabled($user) ? view('admin.auth.two-factor-challenge') : redirect()->to($this->home($user));
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->staffUser($request);
        abort_unless($this->twoFactor->enabled($user), 404);
        $input = $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Vui lòng nhập mã xác thực.'])['code'];

        $this->guardAttempts($user);
        if (! $this->twoFactor->verifyLogin($user, $input)) {
            AuditLogger::log('two_factor_failed', 'User', $user->id, "Nhập sai mã 2 lớp: {$user->email}", ['ip' => $request->ip()]);

            throw ValidationException::withMessages(['code' => 'Mã không đúng hoặc đã được dùng. Hãy chờ mã mới rồi thử lại.']);
        }
        $this->markVerified($request, $user);

        return redirect()->intended($this->home($user));
    }

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $this->staffUser($request);
        $enabled = $this->twoFactor->enabled($user);
        if ($enabled && (int) $request->session()->get(TwoFactorService::SESSION_KEY) !== (int) $user->id) {
            return redirect()->route('two_factor.challenge');
        }

        $secret = null;
        if (! $enabled) {
            $secret = $request->session()->get('two_factor_pending') ?? $this->twoFactor->generateSecret();
            $request->session()->put('two_factor_pending', $secret);
        }

        return view('admin.auth.two-factor-setup', [
            'enabled' => $enabled,
            'secret' => $secret,
            'uri' => $secret ? $this->twoFactor->uri($user, $secret) : null,
            'recoveryCodes' => $request->session()->get('two_factor_codes'),
            'codesLeft' => count($user->two_factor_recovery_codes ?? []),
            'homeUrl' => $this->home($user),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $this->staffUser($request);
        $secret = (string) $request->session()->get('two_factor_pending');
        abort_if($this->twoFactor->enabled($user) || $secret === '', 409, 'Phiên thiết lập đã hết hạn, vui lòng mở lại trang.');
        $data = $this->validateWithPassword($request, $user);

        if (! $this->twoFactor->verifyCode($user, $secret, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Mã không đúng. Kiểm tra giờ trên điện thoại rồi thử mã mới.']);
        }

        $codes = $this->twoFactor->enable($user, $secret);
        $request->session()->forget('two_factor_pending');
        $this->markVerified($request, $user);
        AuditLogger::log('two_factor_enabled', 'User', $user->id, "Bật xác thực 2 lớp: {$user->email}");

        return redirect()->route('two_factor.setup')->with('two_factor_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $this->staffUser($request);
        abort_unless($this->twoFactor->enabled($user), 404);
        $data = $this->validateWithPassword($request, $user);

        if (! $this->twoFactor->verifyLogin($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Mã không đúng hoặc đã được dùng.']);
        }

        $this->twoFactor->disable($user);
        $request->session()->forget(TwoFactorService::SESSION_KEY);
        AuditLogger::log('two_factor_disabled', 'User', $user->id, "Tắt xác thực 2 lớp: {$user->email}");

        return redirect()->route('two_factor.setup')->with('success', 'Đã tắt xác thực 2 lớp.');
    }

    /**
     * @return array{code: string, password: string}
     */
    private function validateWithPassword(Request $request, User $user): array
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:20'],
        ], ['password.required' => 'Vui lòng nhập mật khẩu hiện tại.', 'code.required' => 'Vui lòng nhập mã xác thực.']);

        $this->guardAttempts($user);
        if (! Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages(['password' => 'Mật khẩu không đúng.']);
        }

        return $data;
    }

    /** Tối đa 5 lần thử mỗi 5 phút cho mỗi tài khoản, bất kể đổi IP. */
    private function guardAttempts(User $user): void
    {
        $key = "two-factor:{$user->id}";
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Thử sai quá nhiều lần. Vui lòng đợi '.RateLimiter::availableIn($key).' giây.']);
        }
        RateLimiter::hit($key, 300);
    }

    private function markVerified(Request $request, User $user): void
    {
        RateLimiter::clear("two-factor:{$user->id}");
        $request->session()->regenerate();
        $request->session()->put(TwoFactorService::SESSION_KEY, $user->id);
    }

    private function staffUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && ($user->canAccessAdminPanel() || $user->canAccessStaffPortal()) && ! $user->isLocked(), 404);

        return $user;
    }

    private function home(User $user): string
    {
        return route($user->canAccessAdminPanel() ? 'admin.dashboard' : 'staff.dashboard');
    }
}
