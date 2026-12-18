<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeveloperApiKey;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\RsvpResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeveloperApiController extends Controller
{
    /**
     * GET /api/v1/ping — Kiểm tra kết nối và thông tin khóa API hiện tại.
     */
    public function ping(Request $request): JsonResponse
    {
        /** @var DeveloperApiKey $apiKey */
        $apiKey = $request->attributes->get('developer_api_key');

        return response()->json([
            'ok' => true,
            'service' => 'MayHen Partner API v1',
            'timestamp' => now()->toIso8601String(),
            'key' => [
                'name' => $apiKey->name,
                'environment' => $apiKey->environment,
                'prefix' => $apiKey->key_prefix,
                'scopes' => $apiKey->scopes ?? [],
                'rate_limit_per_minute' => $apiKey->rate_limit_per_minute,
            ],
        ]);
    }

    /**
     * GET /api/v1/templates — Danh sách mẫu thiệp đang hoạt động (Scope: templates:read).
     */
    public function templates(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $templates = InvitationTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $templates->getCollection()->map(static fn (InvitationTemplate $tpl): array => [
                'id' => $tpl->id,
                'slug' => $tpl->slug,
                'name' => $tpl->name,
                'category' => $tpl->category ?? null,
                'is_premium' => (bool) ($tpl->is_premium ?? false),
                'preview_url' => route('templates.show', $tpl->slug),
            ])->values(),
            'meta' => [
                'current_page' => $templates->currentPage(),
                'per_page' => $templates->perPage(),
                'total' => $templates->total(),
                'last_page' => $templates->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/invitations — Danh sách thiệp cưới đã xuất bản (Scope: invitations:read).
     */
    public function invitations(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $invitations = Invitation::query()
            ->with('wedding:id,groom_name,bride_name,wedding_date')
            ->where('is_published', true)
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $invitations->getCollection()->map(static fn (Invitation $inv): array => [
                'id' => $inv->id,
                'wedding_id' => $inv->wedding_id,
                'slug' => $inv->slug,
                'groom_name' => $inv->wedding?->groom_name,
                'bride_name' => $inv->wedding?->bride_name,
                'wedding_date' => $inv->wedding?->wedding_date?->toDateString(),
                'public_url' => route('invitation.show', $inv->slug),
                'created_at' => $inv->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $invitations->currentPage(),
                'per_page' => $invitations->perPage(),
                'total' => $invitations->total(),
                'last_page' => $invitations->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/orders — Danh sách đơn hàng gần nhất (Scope: orders:read).
     */
    public function orders(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $query = Order::query()->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $orders = $query->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $orders->getCollection()->map(static fn (Order $order): array => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'status' => $order->status,
                'amount' => (int) $order->amount,
                'payment_method' => $order->payment_method,
                'paid_at' => $order->paid_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/guests?wedding_id=... — Danh sách khách mời theo tiệc cưới (Scope: guests:read).
     */
    public function guests(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'wedding_id' => ['required', 'integer', 'min:1'],
        ]);

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));
        $guests = Guest::query()
            ->where('wedding_id', (int) $validated['wedding_id'])
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $guests->getCollection()->map(static fn (Guest $guest): array => [
                'id' => $guest->id,
                'wedding_id' => $guest->wedding_id,
                'name' => $guest->name,
                'side' => $guest->side ?? null,
                'group_name' => $guest->group_name ?? null,
                'rsvp_status' => $guest->rsvp_status ?? null,
                'attendees_count' => (int) ($guest->attendees_count ?? 1),
            ])->values(),
            'meta' => [
                'current_page' => $guests->currentPage(),
                'per_page' => $guests->perPage(),
                'total' => $guests->total(),
                'last_page' => $guests->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/rsvps?wedding_id=... — Danh sách phản hồi RSVP theo tiệc cưới (Scope: rsvps:read).
     */
    public function rsvps(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'wedding_id' => ['required', 'integer', 'min:1'],
        ]);

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));
        $rsvps = RsvpResponse::query()
            ->where('wedding_id', (int) $validated['wedding_id'])
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $rsvps->getCollection()->map(static fn (RsvpResponse $rsvp): array => [
                'id' => $rsvp->id,
                'wedding_id' => $rsvp->wedding_id,
                'guest_name' => $rsvp->guest_name ?? $rsvp->name ?? null,
                'attendance' => $rsvp->attendance ?? $rsvp->status ?? null,
                'attendees_count' => (int) ($rsvp->attendees_count ?? $rsvp->guest_count ?? 1),
                'created_at' => $rsvp->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $rsvps->currentPage(),
                'per_page' => $rsvps->perPage(),
                'total' => $rsvps->total(),
                'last_page' => $rsvps->lastPage(),
            ],
        ]);
    }
}
