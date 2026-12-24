<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use App\Services\PlanAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn tính năng Plus / Pro theo bản đồ trong config/plan_features.php.
 * Quyền tính theo chủ thiệp (kể cả khi người truy cập là khách mời hoặc lễ tân).
 * Không tìm được thiệp (trang demo) hoặc người lạ vào trang tài khoản thì nhường controller xử lý như cũ.
 */
class EnforcePlanFeature
{
    public function __construct(private readonly PlanAccessService $planAccess) {}

    public function handle(Request $request, Closure $next): Response
    {
        $rule = $this->ruleFor($request);
        $invitation = $rule ? $this->invitationFor($request) : null;
        if ($invitation === null) {
            return $next($request);
        }

        $user = $request->user();
        $owner = $invitation->wedding?->user;
        $isOwnerSide = $user && ($user->isAdmin()
            || (int) $invitation->wedding?->user_id === (int) $user->id
            || ($user->partner && (int) $invitation->wedding?->partner_id === (int) $user->partner->id));

        // Trang tài khoản của người khác: controller trả 404 như trước, không lộ thiệp có tồn tại.
        if ($request->is('tai-khoan/*') && ! $isOwnerSide) {
            return $next($request);
        }

        $override = $invitation->custom_config['entitlement_overrides'][$rule['override'] ?? ''] ?? null;
        if ($override === true || $user?->isAdmin() || $this->planAccess->hasPlanAtLeast($owner, $rule['tier'], $invitation)) {
            return $next($request);
        }

        $planName = $rule['tier'] === 'pro' ? 'Pro' : 'Plus';
        $message = "{$rule['label']} thuộc gói {$planName}. Vui lòng nâng cấp để sử dụng.";

        if ($request->expectsJson() || $request->is('api/*', 'tai-khoan/api/*')) {
            return response()->json(['success' => false, 'message' => $message, 'upgrade_url' => route('pricing')], 403);
        }

        if ($isOwnerSide) {
            return redirect()->route('pricing')->with('plan_lock', $message);
        }

        abort(403, "{$rule['label']} chưa được kích hoạt cho thiệp này.");
    }

    /**
     * @return array{tier: string, label: string, override?: string}|null
     */
    private function ruleFor(Request $request): ?array
    {
        if (! config('plan_features.enforce')) {
            return null;
        }

        $action = (string) $request->route()?->getActionName();
        if (! preg_match('/^App\\\\Http\\\\Controllers\\\\Client\\\\(\w+)Controller@(\w+)$/', $action, $match)) {
            return null;
        }

        $rule = config("plan_features.features.{$match[1]}");
        if (! $rule
            || (isset($rule['only']) && ! in_array($match[2], $rule['only'], true))
            || in_array($match[2], $rule['except'] ?? [], true)) {
            return null;
        }

        return $rule;
    }

    private function invitationFor(Request $request): ?Invitation
    {
        $id = $request->route('invitationId') ?? $request->route('id');
        $slug = $request->route('slug');
        $query = Invitation::query()->with(['wedding.user']);

        if (is_scalar($id) && ctype_digit((string) $id)) {
            return $query->find((int) $id);
        }

        return is_string($slug) && $slug !== '' ? $query->where('slug', $slug)->first() : null;
    }
}
