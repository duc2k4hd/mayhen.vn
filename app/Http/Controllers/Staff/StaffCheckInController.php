<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\GuestPhoto;
use App\Models\Wedding;
use App\Models\WeddingWish;
use App\Services\AdminCheckInCockpitService;
use App\Services\AdminSeatingPlanService;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StaffCheckInController extends Controller
{
    public function __construct(
        protected AdminCheckInCockpitService $cockpitService,
        protected AdminSeatingPlanService $seatingPlanService
    ) {}

    /**
     * Trạm Điểm Danh QR & Đón Khách Ngày Cưới (Mobile-First 1-tap).
     */
    public function index(Request $request): View
    {
        $weddingId = $request->input('wedding_id');
        $today = Carbon::today();

        $activeWedding = null;
        if (! empty($weddingId)) {
            $activeWedding = Wedding::find((int) $weddingId);
        }

        if (! $activeWedding) {
            $activeWedding = Wedding::whereDate('wedding_date', $today)->first();
        }

        if (! $activeWedding) {
            $activeWedding = Wedding::whereDate('wedding_date', '>=', $today)
                ->orderBy('wedding_date')
                ->first();
        }

        if (! $activeWedding) {
            $activeWedding = Wedding::latest('wedding_date')->first();
        }

        $allWeddings = Wedding::select('id', 'groom_name', 'bride_name', 'wedding_date')
            ->orderByDesc('wedding_date')
            ->limit(40)
            ->get();

        $filters = [
            'status' => (string) $request->input('status', 'all'),
            'table_id' => $request->input('table_id'),
            'q' => (string) $request->input('q', ''),
        ];

        $cockpit = $activeWedding
            ? $this->cockpitService->getCockpitData($activeWedding, $filters)
            : null;

        return view('staff.pages.checkin.index', [
            'activeWedding' => $activeWedding,
            'allWeddings' => $allWeddings,
            'cockpit' => $cockpit,
            'filters' => $filters,
        ]);
    }

    /**
     * Điểm danh 1 chạm cho quan khách.
     */
    public function checkIn(Request $request, int $guestId): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'attendees' => ['nullable', 'integer', 'min:1', 'max:30'],
            'note' => ['nullable', 'string', 'max:255'],
            'table_id' => ['nullable', 'integer', 'exists:wedding_tables,id'],
        ]);

        $attendees = (int) ($validated['attendees'] ?? 1);
        $note = isset($validated['note']) ? (string) $validated['note'] : null;
        $tableId = isset($validated['table_id']) ? (int) $validated['table_id'] : null;
        $operator = $request->user()?->name ?? 'Nhân viên';

        $result = $this->cockpitService->checkInGuest($guestId, $attendees, $note, $tableId, $operator);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Hủy trạng thái điểm danh (đưa về chưa đến — không xóa khách).
     */
    public function cancel(Request $request, int $guestId): JsonResponse|RedirectResponse
    {
        $operator = $request->user()?->name ?? 'Nhân viên';
        $result = $this->cockpitService->cancelCheckIn($guestId, $operator);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Đón tiếp khách phát sinh (Walk-in) tại sảnh tiệc.
     */
    public function walkIn(Request $request, int $weddingId): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'salutation' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'group_name' => ['nullable', 'string', 'max:100'],
            'table_id' => ['nullable', 'integer', 'exists:wedding_tables,id'],
            'attendees' => ['required', 'integer', 'min:1', 'max:20'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên khách phát sinh.',
            'attendees.required' => 'Vui lòng nhập số lượng người đi cùng.',
        ]);

        $operator = $request->user()?->name ?? 'Nhân viên';
        $guest = $this->cockpitService->createWalkInGuest($weddingId, $validated, $operator);

        $msg = "Đã đón tiếp khách phát sinh \"{$guest->name}\" ({$guest->checked_in_attendees} người).";

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'guest' => $guest,
                'message' => $msg,
            ], 201);
        }

        return back()->with('success', $msg);
    }

    /**
     * Sơ đồ bàn tiệc & Điều phối chỗ ngồi (chỉ đổi bàn/xếp chỗ, không xóa bàn).
     */
    public function seating(Request $request): View
    {
        $weddingId = $request->query('wedding_id');
        $weddings = Wedding::select('id', 'groom_name', 'bride_name', 'wedding_date')
            ->orderByDesc('wedding_date')
            ->limit(40)
            ->get();

        $selectedWedding = $weddingId
            ? Wedding::find((int) $weddingId)
            : ($weddings->firstWhere('wedding_date', Carbon::today()) ?? $weddings->first());

        $data = $selectedWedding
            ? $this->seatingPlanService->getSeatingPlanData($selectedWedding)
            : [
                'wedding' => null,
                'tables' => collect(),
                'tables_by_zone' => [],
                'unassigned_guests' => collect(),
                'health' => null,
            ];

        return view('staff.pages.checkin.seating', array_merge($data, [
            'weddings' => $weddings,
            'selectedWedding' => $selectedWedding,
        ]));
    }

    /**
     * Chuyển nhanh khách vào bàn tiệc cụ thể.
     */
    public function assignTable(Request $request, int $guestId): RedirectResponse
    {
        $validated = $request->validate([
            'table_id' => ['required', 'integer', 'exists:wedding_tables,id'],
        ], [
            'table_id.required' => 'Vui lòng chọn bàn tiệc cần xếp.',
        ]);

        $operator = $request->user()?->name ?? 'Nhân viên';
        $result = $this->cockpitService->updateGuestTable($guestId, (int) $validated['table_id'], $operator);

        return back()->with('success', $result['message']);
    }

    /**
     * Duyệt Lời Chúc Mừng của khách (1-tap Duyệt / Tạm ẩn, KHÔNG xóa vĩnh viễn).
     */
    public function wishes(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $q = trim((string) $request->input('q', ''));
        $weddingId = $request->input('wedding_id');

        $query = WeddingWish::with('wedding:id,groom_name,bride_name,wedding_date')->latest();

        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        if (! empty($weddingId)) {
            $query->where('wedding_id', (int) $weddingId);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('message', 'like', "%{$q}%");
            });
        }

        $wishes = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => WeddingWish::count(),
            'pending' => WeddingWish::where('is_approved', false)->count(),
            'approved' => WeddingWish::where('is_approved', true)->count(),
        ];

        $weddings = Wedding::select('id', 'groom_name', 'bride_name')->orderByDesc('wedding_date')->limit(30)->get();

        return view('staff.pages.checkin.wishes', [
            'wishes' => $wishes,
            'counts' => $counts,
            'status' => $status,
            'q' => $q,
            'weddingId' => $weddingId,
            'weddings' => $weddings,
        ]);
    }

    /**
     * Bật / Tắt hiển thị Lời chúc mừng.
     */
    public function toggleWish(Request $request, int $id): RedirectResponse
    {
        $wish = WeddingWish::findOrFail($id);
        $wish->is_approved = ! (bool) $wish->is_approved;
        $wish->save();

        $actionLabel = $wish->is_approved ? 'hiển thị' : 'tạm ẩn';

        AuditLogger::log(
            'staff_toggle_wish',
            'WeddingWish',
            $wish->id,
            "Nhân viên chuyển trạng thái lời chúc #{$wish->id} ({$wish->name}) sang {$actionLabel}.",
            ['portal' => 'staff', 'is_approved' => $wish->is_approved]
        );

        return back()->with('success', "Đã chuyển lời chúc của \"{$wish->name}\" sang trạng thái {$actionLabel}.");
    }

    /**
     * Duyệt Ảnh Khách Tải Lên / Màn Hình LED (1-tap Duyệt / Tạm ẩn, KHÔNG xóa vĩnh viễn).
     */
    public function guestPhotos(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $weddingId = $request->input('wedding_id');

        $query = GuestPhoto::with('wedding:id,groom_name,bride_name,wedding_date')->latest();

        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        if (! empty($weddingId)) {
            $query->where('wedding_id', (int) $weddingId);
        }

        $photos = $query->paginate(24)->withQueryString();
        $counts = [
            'all' => GuestPhoto::count(),
            'pending' => GuestPhoto::where('is_approved', false)->count(),
            'approved' => GuestPhoto::where('is_approved', true)->count(),
        ];

        $weddings = Wedding::select('id', 'groom_name', 'bride_name')->orderByDesc('wedding_date')->limit(30)->get();

        return view('staff.pages.checkin.guest-photos', [
            'photos' => $photos,
            'counts' => $counts,
            'status' => $status,
            'weddingId' => $weddingId,
            'weddings' => $weddings,
        ]);
    }

    /**
     * Bật / Tắt hiển thị ảnh khách lên màn hình LED / thư viện ảnh.
     */
    public function toggleGuestPhoto(Request $request, int $id): RedirectResponse
    {
        $photo = GuestPhoto::findOrFail($id);
        $photo->is_approved = ! (bool) $photo->is_approved;
        $photo->save();

        $actionLabel = $photo->is_approved ? 'duyệt hiển thị' : 'tạm ẩn';

        AuditLogger::log(
            'staff_toggle_guest_photo',
            'GuestPhoto',
            $photo->id,
            "Nhân viên chuyển trạng thái ảnh khách #{$photo->id} sang {$actionLabel}.",
            ['portal' => 'staff', 'is_approved' => $photo->is_approved]
        );

        return back()->with('success', "Đã {$actionLabel} ảnh khách #{$photo->id}.");
    }
}
