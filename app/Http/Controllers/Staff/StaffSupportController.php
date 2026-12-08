<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\CannedResponse;
use App\Models\Contact;
use App\Models\ContentReport;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Review;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StaffSupportController extends Controller
{
    /**
     * Danh sách Ticket CSKH (lọc trạng thái, mức ưu tiên, tìm mã/tiêu đề).
     */
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'open');
        $priority = (string) $request->input('priority', '');
        $q = trim((string) $request->input('q', ''));
        $mine = $request->boolean('mine');

        $query = SupportTicket::with(['user:id,name,email', 'assignedStaff:id,name'])
            ->latest('updated_at');

        if ($status === 'open') {
            $query->whereIn('status', ['open', 'in_progress']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($priority !== '') {
            $query->where('priority', $priority);
        }

        if ($mine && $request->user()) {
            $query->where('assigned_to', $request->user()->id);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('ticket_code', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q): void {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        $tickets = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => SupportTicket::count(),
            'open' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'waiting_customer' => SupportTicket::where('status', 'waiting_customer')->count(),
            'resolved' => SupportTicket::whereIn('status', ['resolved', 'closed'])->count(),
            'urgent' => SupportTicket::whereIn('status', ['open', 'in_progress'])
                ->where(function ($sub): void {
                    $sub->where('priority', 'urgent')->orWhere('sla_deadline_at', '<', now());
                })->count(),
        ];

        return view('staff.pages.support.index', [
            'tickets' => $tickets,
            'counts' => $counts,
            'status' => $status,
            'priority' => $priority,
            'q' => $q,
            'mine' => $mine,
        ]);
    }

    /**
     * Chi tiết Ticket CSKH kèm phản hồi, ghi chú nội bộ, Macro mẫu & leo thang (Escalate).
     */
    public function show(Request $request, SupportTicket $ticket): View
    {
        $ticket->load(['user:id,name,email,phone,avatar', 'assignedStaff:id,name', 'replies.user:id,name,role']);

        $macros = CannedResponse::active()
            ->orderByDesc('usage_count')
            ->limit(8)
            ->get()
            ->map(fn (CannedResponse $item): array => [
                'title' => $item->title,
                'body' => $item->body,
            ])
            ->all();

        if ($macros === []) {
            $macros = [
                [
                    'title' => 'Chào & tiếp nhận',
                    'body' => 'Chào anh/chị, đội ngũ CSKH Mây Hẹn đã tiếp nhận yêu cầu và đang kiểm tra chi tiết cho thiệp của mình. Em sẽ phản hồi trong ít phút nữa ạ.',
                ],
                [
                    'title' => 'Hướng dẫn kiểm tra VietQR',
                    'body' => 'Anh/chị vui lòng gửi giúp em ảnh biên lai chuyển khoản có mã giao dịch để bên em đối soát nhanh với ngân hàng và kích hoạt gói ngay ạ.',
                ],
                [
                    'title' => 'Đã hỗ trợ xong',
                    'body' => 'Bên em đã hoàn tất điều chỉnh theo yêu cầu của anh/chị rồi ạ. Anh/chị vui lòng tải lại trang thiệp kiểm tra giúp em nhé!',
                ],
            ];
        }

        /** @var User $currentUser */
        $currentUser = $request->user();
        $canAssign = $currentUser->canAccessAdminPanel();
        $assignableStaff = $canAssign
            ? User::whereIn('role', ['admin', 'manager', 'support', 'staff'])->orderBy('name')->get(['id', 'name', 'role'])
            : collect();

        return view('staff.pages.support.show', [
            'ticket' => $ticket,
            'macros' => $macros,
            'canAssign' => $canAssign,
            'assignableStaff' => $assignableStaff,
        ]);
    }

    /**
     * Gửi phản hồi khách hàng hoặc Ghi chú nội bộ (Internal Note).
     */
    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal_note' => ['nullable', 'boolean'],
        ], [
            'body.required' => 'Vui lòng nhập nội dung phản hồi hoặc ghi chú.',
        ]);

        $isInternal = $request->boolean('is_internal_note');

        SupportTicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'body' => trim((string) $validated['body']),
            'is_staff_reply' => true,
            'is_internal_note' => $isInternal,
        ]);

        $updates = [];
        if (! $isInternal) {
            if ($ticket->first_responded_at === null) {
                $updates['first_responded_at'] = now();
            }
            if ($ticket->status === 'open') {
                $updates['status'] = 'in_progress';
            }
            if ($ticket->assigned_to === null) {
                $updates['assigned_to'] = $user->id;
            }
        }

        if ($updates !== []) {
            $ticket->update($updates);
        }

        AuditLogger::log(
            $isInternal ? 'staff_ticket_internal_note' : 'staff_ticket_reply',
            'SupportTicket',
            $ticket->id,
            $isInternal
                ? "Thêm ghi chú nội bộ vào ticket {$ticket->ticket_code}."
                : "Phản hồi khách hàng tại ticket {$ticket->ticket_code}.",
            ['portal' => 'staff', 'is_internal_note' => $isInternal]
        );

        return back()->with('success', $isInternal ? 'Đã lưu ghi chú nội bộ.' : 'Đã gửi phản hồi tới khách hàng.');
    }

    /**
     * Cập nhật trạng thái xử lý Ticket (KHÔNG xóa ticket).
     */
    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,waiting_customer,resolved'],
        ]);

        $newStatus = (string) $validated['status'];
        $ticket->status = $newStatus;
        if ($newStatus === 'resolved' && $ticket->resolved_at === null) {
            $ticket->resolved_at = now();
        }
        $ticket->save();

        AuditLogger::log(
            'staff_ticket_status_updated',
            'SupportTicket',
            $ticket->id,
            "Chuyển trạng thái ticket {$ticket->ticket_code} sang {$newStatus}.",
            ['portal' => 'staff', 'status' => $newStatus]
        );

        return back()->with('success', 'Đã cập nhật trạng thái ticket.');
    }

    /**
     * Leo thang Ticket lên Quản lý / Kỹ thuật cấp cao (L2 Escalation).
     */
    public function escalate(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Vui lòng ghi rõ lý do cần chuyển cấp quản lý.',
        ]);

        $ticket->update([
            'escalated_at' => now(),
            'escalation_level' => 'L2',
            'escalation_reason' => trim((string) $validated['reason']),
            'priority' => 'urgent',
        ]);

        AuditLogger::log(
            'staff_ticket_escalated',
            'SupportTicket',
            $ticket->id,
            "Leo thang ticket {$ticket->ticket_code} lên cấp Quản lý.",
            ['portal' => 'staff', 'reason' => trim((string) $validated['reason'])]
        );

        return back()->with('success', 'Đã chuyển ticket lên cấp Quản lý xử lý ưu tiên.');
    }

    /**
     * Phân công nhân viên xử lý Ticket (chỉ Manager/Admin).
     */
    public function assign(Request $request, SupportTicket $ticket): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->canAccessAdminPanel()) {
            abort(403, 'Chỉ Quản lý hoặc Quản trị viên mới có quyền phân công nhân sự phụ trách ticket.');
        }

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $ticket->update([
            'assigned_to' => $validated['assigned_to'] ?: null,
        ]);

        AuditLogger::log(
            'staff_ticket_assigned',
            'SupportTicket',
            $ticket->id,
            "Phân công phụ trách ticket {$ticket->ticket_code}.",
            ['portal' => 'staff', 'assigned_to' => $validated['assigned_to'] ?? null]
        );

        return back()->with('success', 'Đã cập nhật người phụ trách ticket.');
    }

    /**
     * Danh sách Liên hệ & Yêu cầu Báo giá (Leads).
     */
    public function contacts(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $q = trim((string) $request->input('q', ''));

        $query = Contact::with('assignedStaff:id,name')->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('message', 'like', "%{$q}%");
            });
        }

        $contacts = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => Contact::count(),
            'new' => Contact::where('status', 'new')->count(),
            'contacted' => Contact::whereIn('status', ['contacted', 'consulting', 'quoted'])->count(),
            'converted' => Contact::where('status', 'converted')->count(),
        ];

        return view('staff.pages.support.contacts', [
            'contacts' => $contacts,
            'counts' => $counts,
            'status' => $status,
            'q' => $q,
        ]);
    }

    /**
     * Cập nhật trạng thái chăm sóc và ghi chú cho Liên hệ / Báo giá (KHÔNG xóa).
     */
    public function updateContact(Request $request, Contact $contact): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['required', 'in:new,contacted,consulting,quoted,converted,closed'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = (string) $validated['status'];
        $updates = [
            'status' => $newStatus,
            'admin_notes' => isset($validated['admin_notes']) ? trim((string) $validated['admin_notes']) : $contact->admin_notes,
            'assigned_to' => $contact->assigned_to ?: $user->id,
        ];

        if ($newStatus !== 'new' && $contact->contacted_at === null) {
            $updates['contacted_at'] = now();
        }
        if ($newStatus === 'converted' && $contact->converted_at === null) {
            $updates['converted_at'] = now();
        }

        $contact->update($updates);

        AuditLogger::log(
            'staff_contact_updated',
            'Contact',
            $contact->id,
            "Cập nhật liên hệ #{$contact->id} ({$contact->name}) -> {$newStatus}.",
            ['portal' => 'staff', 'status' => $newStatus]
        );

        return back()->with('success', "Đã cập nhật tiến độ liên hệ cho \"{$contact->name}\".");
    }

    /**
     * Tra Cứu Nhanh An Toàn (Chỉ Đọc): Mã đơn MH*, Slug thiệp, Email/SĐT khách.
     * Tuyệt đối KHÔNG cho xuất CSV, không hiển thị danh sách toàn bộ User, không khóa/xóa tài khoản.
     */
    public function lookup(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $orders = collect();
        $invitations = collect();
        $customers = collect();

        if (mb_strlen($q, 'UTF-8') >= 2) {
            $orders = Order::with(['user:id,name,email', 'plan:id,name'])
                ->where(function ($sub) use ($q): void {
                    $sub->where('order_code', 'like', "%{$q}%")
                        ->orWhereHas('user', function ($u) use ($q): void {
                            $u->where('email', 'like', "%{$q}%")
                                ->orWhere('phone', 'like', "%{$q}%")
                                ->orWhere('name', 'like', "%{$q}%");
                        });
                })
                ->latest()
                ->limit(10)
                ->get();

            $invitations = Invitation::with(['wedding:id,groom_name,bride_name,wedding_date', 'user:id,name,email'])
                ->where(function ($sub) use ($q): void {
                    $sub->where('slug', 'like', "%{$q}%")
                        ->orWhereHas('wedding', function ($w) use ($q): void {
                            $w->where('groom_name', 'like', "%{$q}%")
                                ->orWhere('bride_name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('user', function ($u) use ($q): void {
                            $u->where('email', 'like', "%{$q}%")
                                ->orWhere('phone', 'like', "%{$q}%");
                        });
                })
                ->latest()
                ->limit(10)
                ->get();

            $customers = User::where('role', 'customer')
                ->where(function ($sub) use ($q): void {
                    $sub->where('email', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%");
                })
                ->withCount(['weddings', 'orders'])
                ->latest()
                ->limit(8)
                ->get(['id', 'name', 'email', 'phone', 'is_locked', 'created_at']);
        }

        return view('staff.pages.support.lookup', [
            'q' => $q,
            'orders' => $orders,
            'invitations' => $invitations,
            'customers' => $customers,
        ]);
    }

    /**
     * Trung tâm Kiểm duyệt Đánh giá khách hàng & Báo cáo vi phạm (KHÔNG xóa vĩnh viễn).
     */
    public function moderation(Request $request): View
    {
        $tab = (string) $request->input('tab', 'reviews');
        if (! in_array($tab, ['reviews', 'reports'], true)) {
            $tab = 'reviews';
        }

        $reviews = Review::with('user:id,name,email')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15, ['*'], 'reviews_page')
            ->withQueryString();

        $reports = ContentReport::with(['wedding:id,groom_name,bride_name', 'resolver:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15, ['*'], 'reports_page')
            ->withQueryString();

        $counts = [
            'pending_reviews' => Review::where('status', 'pending')->count(),
            'pending_reports' => ContentReport::where('status', ContentReport::STATUS_PENDING)->count(),
        ];

        return view('staff.pages.support.moderation', [
            'tab' => $tab,
            'reviews' => $reviews,
            'reports' => $reports,
            'counts' => $counts,
        ]);
    }

    /**
     * Duyệt hoặc Từ chối Đánh giá (KHÔNG xóa).
     */
    public function updateReviewStatus(Request $request, Review $review): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,pending'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $review->update([
            'status' => $validated['status'],
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'admin_notes' => isset($validated['admin_notes']) ? trim((string) $validated['admin_notes']) : $review->admin_notes,
        ]);

        AuditLogger::log(
            'staff_review_moderated',
            'Review',
            $review->id,
            "Kiểm duyệt đánh giá #{$review->id} -> {$validated['status']}.",
            ['portal' => 'staff', 'status' => $validated['status']]
        );

        return back()->with('success', 'Đã cập nhật trạng thái đánh giá.');
    }

    /**
     * Xử lý Báo cáo vi phạm (Ẩn nội dung hoặc Bỏ qua báo cáo — KHÔNG xóa cứng).
     */
    public function resolveReport(Request $request, ContentReport $report): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['required', 'in:hidden,dismissed'],
            'resolution_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = (string) $validated['status'];

        // Nếu chọn Ẩn nội dung vi phạm và đối tượng hỗ trợ cờ is_approved -> tự động ẩn an toàn
        if ($newStatus === ContentReport::STATUS_HIDDEN && $report->reportable !== null) {
            $target = $report->reportable;
            if (array_key_exists('is_approved', $target->getAttributes())) {
                $target->forceFill(['is_approved' => false])->save();
            }
        }

        $report->update([
            'status' => $newStatus,
            'action_taken' => $newStatus === ContentReport::STATUS_HIDDEN ? 'hide_content' : 'dismiss_report',
            'resolved_by' => $user->id,
            'resolved_at' => now(),
            'resolution_notes' => isset($validated['resolution_notes']) ? trim((string) $validated['resolution_notes']) : null,
        ]);

        AuditLogger::log(
            'staff_report_resolved',
            'ContentReport',
            $report->id,
            "Xử lý báo cáo vi phạm #{$report->id} ({$newStatus}).",
            ['portal' => 'staff', 'status' => $newStatus]
        );

        return back()->with('success', 'Đã ghi nhận kết quả xử lý báo cáo vi phạm.');
    }
}
