<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminMailbox;
use App\Models\AdminMailMessage;
use App\Services\Admin\AdminSidebarBadgeService;
use App\Services\Admin\AdminWebmailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminWebmailController extends Controller
{
    public function __construct(
        protected AdminWebmailService $webmailService
    ) {}

    /**
     * Đồng bộ thư đến IMAP (1 hộp thư hoặc tất cả hộp thư đang bật).
     */
    public function sync(Request $request): JsonResponse|RedirectResponse
    {
        $mailboxId = $request->integer('mailbox_id');
        $limit = max(1, min(AdminWebmailService::MAX_MESSAGES_PER_MAILBOX, $request->integer('limit', AdminWebmailService::MAX_MESSAGES_PER_MAILBOX)));

        if ($mailboxId > 0) {
            $mailbox = AdminMailbox::findOrFail($mailboxId);
            $result = $this->webmailService->syncMailbox($mailbox, $limit);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => $result['ok'],
                    'fetched' => $result['fetched'],
                    'message' => $result['message'],
                ], $result['ok'] ? 200 : 422);
            }

            return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
        }

        $results = $this->webmailService->syncAllActiveMailboxes($limit);
        if (empty($results)) {
            $msg = 'Chưa có hộp thư nào được nhập mật khẩu IMAP. Hãy bấm "Cấu hình 3 hộp thư" để nhập mật khẩu cho admin@, support@, no-reply@mayhen.vn.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'fetched' => 0, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $totalFetched = 0;
        $errors = [];
        foreach ($results as $email => $res) {
            $totalFetched += (int) $res['fetched'];
            if (! $res['ok']) {
                $errors[] = "{$email}: {$res['message']}";
            }
        }

        $summary = empty($errors)
            ? 'Đã đồng bộ xong '.count($results)." hộp thư ({$totalFetched} thư mới)."
            : "Đã kéo {$totalFetched} thư mới, nhưng có lỗi: ".implode(' | ', $errors);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => empty($errors),
                'fetched' => $totalFetched,
                'message' => $summary,
                'details' => $results,
            ]);
        }

        return back()->with(empty($errors) ? 'success' : 'error', $summary);
    }

    /**
     * Xem chi tiết 1 email (tự động đánh dấu đã đọc) phục vụ đọc ngay ở cột phải.
     */
    public function showMessage(int $id): JsonResponse
    {
        $message = AdminMailMessage::with('mailbox')->findOrFail($id);

        if (! $message->is_read) {
            $message->update(['is_read' => true]);
            AdminSidebarBadgeService::clearCache();
        }

        $attachments = [];
        foreach ((array) ($message->attachments_json ?? []) as $idx => $att) {
            $attachments[] = [
                'index' => $idx,
                'filename' => (string) ($att['filename'] ?? "file_{$idx}"),
                'mime' => (string) ($att['mime'] ?? 'application/octet-stream'),
                'size' => (int) ($att['size'] ?? 0),
                'download_url' => route('admin.intelligence.mail.attachment', ['id' => $message->id, 'index' => $idx]),
            ];
        }

        return response()->json([
            'ok' => true,
            'message' => [
                'id' => $message->id,
                'mailbox_id' => $message->mailbox_id,
                'mailbox_email' => $message->mailbox?->email ?? '',
                'mailbox_label' => $message->mailbox?->label ?? '',
                'folder' => $message->folder,
                'direction' => $message->direction,
                'message_id' => $message->message_id,
                'from_name' => $message->from_name,
                'from_email' => $message->from_email,
                'to_emails' => $message->to_emails ?? [],
                'cc_emails' => $message->cc_emails ?? [],
                'subject' => $message->subject,
                'body_html' => $message->safe_body_html,
                'body_text' => (string) ($message->body_text ?? ''),
                'is_read' => (bool) $message->is_read,
                'is_starred' => (bool) $message->is_starred,
                'received_at_label' => $message->received_at?->timezone('Asia/Ho_Chi_Minh')->format('H:i · d/m/Y') ?? '',
                'attachments' => $attachments,
            ],
        ]);
    }

    /**
     * Soạn thư mới / Trả lời / Chuyển tiếp từ 1 trong 3 hộp thư Admin.
     */
    public function send(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'mailbox_id' => ['required', 'integer', 'exists:admin_mailboxes,id'],
            'to' => ['required', 'string', 'max:1000'],
            'cc' => ['nullable', 'string', 'max:1000'],
            'bcc' => ['nullable', 'string', 'max:1000'],
            'subject' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:100000'],
            'in_reply_to' => ['nullable', 'string', 'max:191'],
            'attachments.*' => ['nullable', 'file', 'max:10240'],
        ]);

        $toList = AdminWebmailService::parseRecipientString($validated['to']);
        if (empty($toList)) {
            $msg = 'Vui lòng nhập ít nhất 1 địa chỉ email người nhận hợp lệ.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['to' => $msg])->withInput();
        }

        $mailbox = AdminMailbox::findOrFail((int) $validated['mailbox_id']);

        try {
            $sent = $this->webmailService->sendMail($mailbox, [
                'to' => $toList,
                'cc' => AdminWebmailService::parseRecipientString($validated['cc'] ?? null),
                'bcc' => AdminWebmailService::parseRecipientString($validated['bcc'] ?? null),
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'in_reply_to' => $validated['in_reply_to'] ?? null,
                'attachments' => $request->file('attachments', []),
            ], $request->user());

            $msg = "Đã gửi thư từ {$mailbox->email} tới ".implode(', ', $toList).'.';

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => $msg,
                    'sent_id' => $sent->id,
                ]);
            }

            return redirect()
                ->route('admin.intelligence.inbox', ['tab' => 'mail', 'folder' => 'sent', 'mailbox' => $mailbox->slug])
                ->with('success', $msg);
        } catch (\Throwable $e) {
            $err = 'Không thể gửi email: '.$e->getMessage();

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $err], 422)
                : back()->with('error', $err)->withInput();
        }
    }

    public function toggleRead(int $id): JsonResponse
    {
        $message = AdminMailMessage::findOrFail($id);
        $message->update(['is_read' => ! $message->is_read]);
        AdminSidebarBadgeService::clearCache();

        return response()->json([
            'ok' => true,
            'is_read' => (bool) $message->is_read,
        ]);
    }

    public function toggleStar(int $id): JsonResponse
    {
        $message = AdminMailMessage::findOrFail($id);
        $message->update(['is_starred' => ! $message->is_starred]);

        return response()->json([
            'ok' => true,
            'is_starred' => (bool) $message->is_starred,
        ]);
    }

    public function destroyMessage(int $id): JsonResponse
    {
        $message = AdminMailMessage::findOrFail($id);

        if ($message->folder === 'trash') {
            foreach ((array) ($message->attachments_json ?? []) as $att) {
                if (! empty($att['storage_path']) && Storage::disk('local')->exists($att['storage_path'])) {
                    Storage::disk('local')->delete($att['storage_path']);
                }
            }
            $message->delete();
            AdminSidebarBadgeService::clearCache();

            return response()->json(['ok' => true, 'deleted' => true, 'message' => 'Đã xóa vĩnh viễn thư.']);
        }

        $message->update(['folder' => 'trash', 'is_read' => true]);
        AdminSidebarBadgeService::clearCache();

        return response()->json(['ok' => true, 'deleted' => false, 'message' => 'Đã chuyển thư vào Thùng rác.']);
    }

    public function downloadAttachment(int $id, int $index): BinaryFileResponse
    {
        $message = AdminMailMessage::findOrFail($id);
        $attachments = (array) ($message->attachments_json ?? []);
        $att = $attachments[$index] ?? null;

        if (! is_array($att) || empty($att['storage_path']) || ! Storage::disk('local')->exists($att['storage_path'])) {
            abort(404);
        }

        return response()->download(
            Storage::disk('local')->path($att['storage_path']),
            (string) ($att['filename'] ?? 'attachment')
        );
    }

    /**
     * Cập nhật cấu hình IMAP/SMTP & mật khẩu cho 1 hộp thư.
     */
    public function updateMailbox(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $mailbox = AdminMailbox::findOrFail($id);

        $validated = $request->validate([
            'display_name' => ['nullable', 'string', 'max:120'],
            'imap_host' => ['required', 'string', 'max:191'],
            'imap_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'imap_encryption' => ['required', 'in:ssl,tls,none'],
            'smtp_host' => ['required', 'string', 'max:191'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['required', 'in:ssl,tls,none'],
            'username' => ['required', 'string', 'max:191'],
            'password' => ['nullable', 'string', 'max:255'],
            'signature_html' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $mailbox->fill([
            'display_name' => $validated['display_name'] ?? $mailbox->display_name,
            'imap_host' => trim($validated['imap_host']),
            'imap_port' => (int) $validated['imap_port'],
            'imap_encryption' => $validated['imap_encryption'],
            'smtp_host' => trim($validated['smtp_host']),
            'smtp_port' => (int) $validated['smtp_port'],
            'smtp_encryption' => $validated['smtp_encryption'],
            'username' => trim($validated['username']),
            'signature_html' => $validated['signature_html'] ?? $mailbox->signature_html,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $mailbox->is_active,
        ]);

        if (! empty($validated['password'])) {
            $mailbox->setPlainPassword($validated['password']);
        }

        $mailbox->save();

        $msg = "Đã lưu cấu hình hộp thư {$mailbox->email}.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $msg,
                'has_password' => $mailbox->hasPasswordConfigured(),
            ]);
        }

        return back()->with('success', $msg);
    }

    public function testMailbox(int $id): JsonResponse
    {
        $mailbox = AdminMailbox::findOrFail($id);
        $result = $this->webmailService->testImapConnection($mailbox);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
