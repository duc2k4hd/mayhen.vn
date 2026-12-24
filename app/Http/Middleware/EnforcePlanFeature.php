<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use App\Services\FeatureAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn tính năng theo gói. Danh mục ở config/plan_features.php, gói tối thiểu do FeatureAccess quyết định.
 * Quyền tính theo chủ thiệp (kể cả khi người truy cập là khách mời hoặc lễ tân).
 * Không tìm được thiệp (trang demo) hoặc người lạ vào trang tài khoản thì nhường controller xử lý như cũ.
 */
class EnforcePlanFeature
{
    public function __construct(private readonly FeatureAccess $features) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->featureFor($request);
        $invitation = $key ? $this->invitationFor($request) : null;
        if ($invitation === null) {
            return $next($request);
        }

        $user = $request->user();
        $owner = $invitation->wedding?->user;
        $isOwnerSide = $user && ($user->isAdmin()
            || (int) $invitation->wedding?->user_id === (int) $user->id
            || $invitation->wedding?->allowsStudio($user));

        // Trang tài khoản của người khác: controller trả 404 như trước, không lộ thiệp có tồn tại.
        if ($request->is('tai-khoan/*') && ! $isOwnerSide) {
            return $next($request);
        }

        if ($user?->isAdmin() || $this->features->allows($owner, $key, $invitation)) {
            return $next($request);
        }

        $label = config("plan_features.features.{$key}.label");
        $planName = ucfirst($this->features->minTier($key));
        $message = "{$label} thuộc gói {$planName}. Vui lòng nâng cấp để sử dụng.";

        // Studio đã có đủ gói nhưng thiệp của khách chưa được đưa vào gói: chỉ đúng chỗ thay vì mời mua lại.
        if ($isOwnerSide && ! $request->expectsJson() && ! $request->is('api/*', 'tai-khoan/api/*')
            && $invitation->wedding?->isUnclaimedStudioClient() && $this->features->allows($owner, $key)) {
            return redirect()->route('account.invitations')
                ->with('error', "{$label} cần gói {$planName} trên thiệp của khách. Mở Công cụ → Gia hạn ở thiệp này để đưa vào gói bạn đang dùng (1 lượt).");
        }

        if ($request->expectsJson() || $request->is('api/*', 'tai-khoan/api/*')) {
            return response()->json(['success' => false, 'message' => $message, 'upgrade_url' => route('pricing')], 403);
        }

        if ($isOwnerSide) {
            return redirect()->route('pricing')->with('plan_lock', $message);
        }

        abort(403, "{$label} chưa được kích hoạt cho thiệp này.");
    }

    private function featureFor(Request $request): ?string
    {
        if (! config('plan_features.enforce')) {
            return null;
        }

        $action = (string) $request->route()?->getActionName();
        if (! preg_match('/^App\\\\Http\\\\Controllers\\\\Client\\\\(\w+)Controller@(\w+)$/', $action, $match)) {
            return null;
        }

        return $this->features->featureForAction($match[1], $match[2]);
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
