<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeveloperApiKey;
use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeveloperApiController extends Controller
{
    private const MAX_PER_PAGE = 50;

    private const MAX_PAGE = 100;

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
        [$page, $perPage] = $this->resolvePagination($request, 15);

        $query = InvitationTemplate::query()
            ->where('is_active', true);

        if ($request->filled('category')) {
            $query->where('category', substr(trim((string) $request->query('category')), 0, 60));
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->filled('q')) {
            $like = '%'.$this->escapeLike(substr(trim((string) $request->query('q')), 0, 80)).'%';
            $query->where(static function ($q) use ($like): void {
                $q->where('name', 'like', $like)->orWhere('slug', 'like', $like);
            });
        }

        $templates = $query
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'ok' => true,
            'data' => $templates->getCollection()->map(fn (InvitationTemplate $tpl): array => $this->formatTemplate($tpl))->values(),
            'meta' => $this->formatPaginationMeta($templates),
        ]);
    }

    /**
     * GET /api/v1/templates/{slug} — Chi tiết một mẫu thiệp đang hoạt động (Scope: templates:read).
     */
    public function showTemplate(string $slug): JsonResponse
    {
        $template = InvitationTemplate::query()
            ->where('slug', substr(trim($slug), 0, 120))
            ->where('is_active', true)
            ->first();

        if (! $template) {
            return response()->json([
                'ok' => false,
                'error' => 'TEMPLATE_NOT_FOUND',
                'message' => 'Không tìm thấy mẫu thiệp đang hoạt động theo slug đã cung cấp.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => $this->formatTemplate($template),
        ]);
    }

    /**
     * GET /api/v1/invitations — Danh sách thiệp cưới đã xuất bản (Scope: invitations:read).
     */
    public function invitations(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->resolvePagination($request, 15);

        $query = Invitation::query()
            ->with([
                'wedding:id,groom_name,bride_name,wedding_date',
                'template:id,slug,name',
            ])
            ->where('is_published', true);

        if ($request->filled('q')) {
            $like = '%'.$this->escapeLike(substr(trim((string) $request->query('q')), 0, 80)).'%';
            $query->where(static function ($q) use ($like): void {
                $q->where('slug', 'like', $like)
                    ->orWhereHas('wedding', static function ($wq) use ($like): void {
                        $wq->where('groom_name', 'like', $like)
                            ->orWhere('bride_name', 'like', $like);
                    });
            });
        }

        $invitations = $query->latest('id')->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'ok' => true,
            'data' => $invitations->getCollection()->map(static fn (Invitation $inv): array => [
                'id' => $inv->id,
                'wedding_id' => $inv->wedding_id,
                'slug' => $inv->slug,
                'template_slug' => $inv->template?->slug,
                'template_name' => $inv->template?->name,
                'groom_name' => $inv->wedding?->groom_name,
                'bride_name' => $inv->wedding?->bride_name,
                'wedding_date' => $inv->wedding?->wedding_date?->toDateString(),
                'public_url' => route('invitation.show', $inv->slug),
                'created_at' => $inv->created_at?->toIso8601String(),
            ])->values(),
            'meta' => $this->formatPaginationMeta($invitations),
        ]);
    }

    /**
     * GET /api/v1/invitations/{slug} — Chi tiết một thiệp đã xuất bản kèm số liệu tổng quan (Scope: invitations:read).
     */
    public function showInvitation(string $slug): JsonResponse
    {
        $invitation = Invitation::query()
            ->with([
                'wedding:id,groom_name,bride_name,wedding_date',
                'template:id,slug,name',
            ])
            ->where('slug', substr(trim($slug), 0, 120))
            ->where('is_published', true)
            ->first();

        if (! $invitation) {
            return response()->json([
                'ok' => false,
                'error' => 'INVITATION_NOT_FOUND',
                'message' => 'Không tìm thấy thiệp cưới đã xuất bản theo slug đã cung cấp.',
            ], 404);
        }

        $weddingId = (int) $invitation->wedding_id;
        $totalGuests = Guest::query()->where('wedding_id', $weddingId)->count();
        $checkedInGuests = Guest::query()->where('wedding_id', $weddingId)->whereNotNull('checked_in_at')->count();
        $rsvpTotal = GuestResponse::query()->where('wedding_id', $weddingId)->count();
        $rsvpAttending = GuestResponse::query()->where('wedding_id', $weddingId)->where('attending_status', 'attending')->count();
        $rsvpDeclined = GuestResponse::query()->where('wedding_id', $weddingId)->where('attending_status', 'declined')->count();

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $invitation->id,
                'wedding_id' => $weddingId,
                'slug' => $invitation->slug,
                'template_slug' => $invitation->template?->slug,
                'template_name' => $invitation->template?->name,
                'groom_name' => $invitation->wedding?->groom_name,
                'bride_name' => $invitation->wedding?->bride_name,
                'wedding_date' => $invitation->wedding?->wedding_date?->toDateString(),
                'public_url' => route('invitation.show', $invitation->slug),
                'created_at' => $invitation->created_at?->toIso8601String(),
                'stats' => [
                    'total_guests' => $totalGuests,
                    'checked_in_guests' => $checkedInGuests,
                    'rsvp_total' => $rsvpTotal,
                    'rsvp_attending' => $rsvpAttending,
                    'rsvp_declined' => $rsvpDeclined,
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/orders — Danh sách đơn hàng gần nhất (Scope: orders:read, ẩn toàn bộ PII người mua).
     */
    public function orders(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,paid,cancelled,refunded,failed'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        [$page, $perPage] = $this->resolvePagination($request, 15);
        $query = Order::query()->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (! empty($validated['from'])) {
            $query->whereDate('created_at', '>=', $validated['from']);
        }
        if (! empty($validated['to'])) {
            $query->whereDate('created_at', '<=', $validated['to']);
        }

        $orders = $query->paginate($perPage, ['*'], 'page', $page);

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
            'meta' => $this->formatPaginationMeta($orders),
        ]);
    }

    /**
     * GET /api/v1/guests?wedding_id=... — Danh sách khách mời theo tiệc cưới (Scope: guests:read).
     * Tuyệt đối KHÔNG trả về phone hoặc guest_token để bảo vệ dữ liệu cá nhân (Luật 91/2025/QH15).
     */
    public function guests(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'wedding_id' => ['required', 'integer', 'min:1'],
            'group' => ['nullable', 'string', 'max:80'],
            'checked_in' => ['nullable', 'in:0,1'],
        ]);

        [$page, $perPage] = $this->resolvePagination($request, 20);
        $query = Guest::query()->where('wedding_id', (int) $validated['wedding_id']);

        if (! empty($validated['group'])) {
            $query->where('group_name', $validated['group']);
        }
        if (isset($validated['checked_in'])) {
            if ($validated['checked_in'] === '1') {
                $query->whereNotNull('checked_in_at');
            } else {
                $query->whereNull('checked_in_at');
            }
        }

        $guests = $query->latest('id')->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'ok' => true,
            'data' => $guests->getCollection()->map(static fn (Guest $guest): array => [
                'id' => $guest->id,
                'wedding_id' => $guest->wedding_id,
                'name' => $guest->name,
                'salutation' => $guest->salutation,
                'group_name' => $guest->group_name,
                'table_name' => $guest->table_name,
                'expected_attendees' => (int) ($guest->expected_attendees ?? 1),
                'checked_in' => $guest->checked_in_at !== null,
                'checked_in_at' => $guest->checked_in_at?->toIso8601String(),
                'checked_in_attendees' => (int) ($guest->checked_in_attendees ?? 0),
                'is_sent' => (bool) $guest->is_sent,
                'open_count' => (int) ($guest->open_count ?? 0),
            ])->values(),
            'meta' => $this->formatPaginationMeta($guests),
        ]);
    }

    /**
     * GET /api/v1/rsvps?wedding_id=... — Danh sách phản hồi RSVP theo tiệc cưới (Scope: rsvps:read).
     * Tuyệt đối KHÔNG trả về phone hoặc ip_address; chỉ trả lời chúc khi is_wishes_public = true.
     */
    public function rsvps(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'wedding_id' => ['required', 'integer', 'min:1'],
            'attending_status' => ['nullable', 'in:attending,declined,maybe'],
        ]);

        [$page, $perPage] = $this->resolvePagination($request, 20);
        $query = GuestResponse::query()->where('wedding_id', (int) $validated['wedding_id']);

        if (! empty($validated['attending_status'])) {
            $query->where('attending_status', $validated['attending_status']);
        }

        $rsvps = $query->latest('id')->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'ok' => true,
            'data' => $rsvps->getCollection()->map(static fn (GuestResponse $rsvp): array => [
                'id' => $rsvp->id,
                'wedding_id' => $rsvp->wedding_id,
                'guest_id' => $rsvp->guest_id,
                'event_id' => $rsvp->event_id,
                'guest_name' => $rsvp->guest_name,
                'attending_status' => $rsvp->attending_status,
                'adults_count' => (int) ($rsvp->adults_count ?? 1),
                'children_count' => (int) ($rsvp->children_count ?? 0),
                'menu_preference' => $rsvp->menu_preference,
                'dietary_requirements' => $rsvp->dietary_requirements,
                'shuttle_bus_needed' => (bool) ($rsvp->shuttle_bus_needed ?? false),
                'wishes' => $rsvp->is_wishes_public ? $rsvp->wishes : null,
                'created_at' => $rsvp->created_at?->toIso8601String(),
            ])->values(),
            'meta' => $this->formatPaginationMeta($rsvps),
        ]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function resolvePagination(Request $request, int $defaultPerPage): array
    {
        $page = min(self::MAX_PAGE, max(1, (int) $request->query('page', 1)));
        $perPage = min(self::MAX_PER_PAGE, max(1, (int) $request->query('per_page', $defaultPerPage)));

        return [$page, $perPage];
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, per_page: int, total: int, last_page: int, max_page_limit: int}
     */
    protected function formatPaginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => min(self::MAX_PAGE, $paginator->lastPage()),
            'max_page_limit' => self::MAX_PAGE,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatTemplate(InvitationTemplate $tpl): array
    {
        return [
            'id' => $tpl->id,
            'slug' => $tpl->slug,
            'name' => $tpl->name,
            'category' => $tpl->category,
            'thumbnail_url' => $tpl->thumbnail_url,
            'demo_url' => $tpl->demo_url,
            'preview_url' => route('templates.show', $tpl->slug),
            'is_featured' => (bool) $tpl->is_featured,
            'version' => $tpl->current_version,
        ];
    }

    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
