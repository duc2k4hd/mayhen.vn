<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trình sửa thiệp ghi thiệp vào phiên của studio. Khi thiệp đã bàn giao cho cặp đôi,
 * phiên cũ đó không được tiếp tục cho studio quyền chủ thiệp.
 */
class ForgetHandedOverInvitations
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $slugs = $user && $request->hasSession() ? (array) $request->session()->get('owned_invitation_slugs', []) : [];

        if ($slugs !== [] && $user->partner) {
            $handedOver = Invitation::whereIn('slug', $slugs)
                ->whereHas('wedding', fn ($q) => $q->where('partner_id', $user->partner->id)->where('user_id', '!=', $user->id))
                ->pluck('slug')
                ->all();

            if ($handedOver !== []) {
                $request->session()->put('owned_invitation_slugs', array_values(array_diff($slugs, $handedOver)));
            }
        }

        return $next($request);
    }
}
