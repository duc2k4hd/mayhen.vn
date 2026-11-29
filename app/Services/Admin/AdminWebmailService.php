<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AdminMailbox;
use App\Models\AdminMailMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as SymfonyEmail;

/**
 * Điều phối đồng bộ IMAP, gửi thư đa hộp thư SMTP và quản trị hộp thư Webmail Admin.
 */
class AdminWebmailService
{
    public const MAX_ATTACHMENT_BYTES = 10485760; // 10MB

    public const MAX_MESSAGES_PER_MAILBOX = 50;

    public function __construct(
        protected AdminImapClient $imapClient
    ) {}

    /**
     * Kiểm tra kết nối IMAP thực tế cho 1 hộp thư.
     *
     * @return array{ok: bool, message: string, latency_ms: int, inbox_total?: int}
     */
    public function testImapConnection(AdminMailbox $mailbox): array
    {
        $password = $mailbox->getDecryptedPassword();
        if (empty($mailbox->imap_host) || empty($mailbox->username) || empty($password)) {
            return [
                'ok' => false,
                'message' => 'Hộp thư chưa đủ cấu hình IMAP (Host, Tài khoản hoặc Mật khẩu).',
                'latency_ms' => 0,
            ];
        }

        $started = microtime(true);
        try {
            $this->imapClient->connect(
                (string) $mailbox->imap_host,
                (int) ($mailbox->imap_port ?: 993),
                (string) ($mailbox->imap_encryption ?: 'ssl'),
                12
            );
            $this->imapClient->login((string) $mailbox->username, $password);
            $total = $this->imapClient->selectMailbox('INBOX');
            $this->imapClient->disconnect();

            $latency = (int) round((microtime(true) - $started) * 1000);

            return [
                'ok' => true,
                'message' => "Kết nối IMAP thành công ({$total} thư trong INBOX, {$latency} ms).",
                'latency_ms' => $latency,
                'inbox_total' => $total,
            ];
        } catch (\Throwable $e) {
            $this->imapClient->disconnect();

            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            ];
        }
    }

    /**
     * Kéo thư mới từ IMAP về CSDL cho 1 hộp thư (tối đa 50 thư mới nhất, tự động xóa thư cũ hơn).
     *
     * @return array{ok: bool, fetched: int, pruned: int, message: string}
     */
    public function syncMailbox(AdminMailbox $mailbox, int $limit = self::MAX_MESSAGES_PER_MAILBOX): array
    {
        $limit = max(1, min(self::MAX_MESSAGES_PER_MAILBOX, $limit));
        $password = $mailbox->getDecryptedPassword();
        if (empty($mailbox->imap_host) || empty($mailbox->username) || empty($password)) {
            $msg = 'Chưa nhập mật khẩu / cấu hình IMAP cho '.$mailbox->email;
            $mailbox->update([
                'last_sync_status' => 'needs_config',
                'last_sync_error' => $msg,
            ]);

            return ['ok' => false, 'fetched' => 0, 'pruned' => 0, 'message' => $msg];
        }

        try {
            $this->imapClient->connect(
                (string) $mailbox->imap_host,
                (int) ($mailbox->imap_port ?: 993),
                (string) ($mailbox->imap_encryption ?: 'ssl'),
                18
            );
            $this->imapClient->login((string) $mailbox->username, $password);
            $this->imapClient->selectMailbox('INBOX');

            $uids = $this->imapClient->searchNewUids((int) $mailbox->last_uid, $limit);
            $fetched = 0;
            $maxUid = (int) $mailbox->last_uid;

            foreach ($uids as $uid) {
                $rawData = $this->imapClient->fetchRawMessage($uid);
                if ($rawData === null) {
                    continue;
                }

                $parsed = AdminImapClient::parseRawEmail($rawData['raw'], $rawData['internal_date']);
                $savedAttachments = $this->storeIncomingAttachments($mailbox->id, $uid, $parsed['attachments']);

                AdminMailMessage::updateOrCreate(
                    [
                        'mailbox_id' => $mailbox->id,
                        'folder' => 'inbox',
                        'imap_uid' => $uid,
                    ],
                    [
                        'direction' => 'inbound',
                        'message_id' => $parsed['message_id'],
                        'in_reply_to' => $parsed['in_reply_to'],
                        'from_name' => $parsed['from_name'],
                        'from_email' => $parsed['from_email'],
                        'to_emails' => $parsed['to_emails'],
                        'cc_emails' => $parsed['cc_emails'],
                        'subject' => $parsed['subject'],
                        'snippet' => $parsed['snippet'],
                        'body_text' => $parsed['body_text'],
                        'body_html' => $parsed['body_html'] !== '' ? $parsed['body_html'] : null,
                        'attachments_json' => $savedAttachments,
                        'is_read' => $rawData['is_seen'],
                        'received_at' => $parsed['received_at'],
                    ]
                );

                $fetched++;
                if ($uid > $maxUid) {
                    $maxUid = $uid;
                }
            }

            $this->imapClient->disconnect();

            $pruned = $this->pruneOldMessages($mailbox, self::MAX_MESSAGES_PER_MAILBOX);

            $mailbox->update([
                'last_uid' => $maxUid,
                'last_synced_at' => now(),
                'last_sync_status' => 'ok',
                'last_sync_error' => null,
            ]);

            AdminSidebarBadgeService::clearCache();

            $pruneNote = $pruned > 0 ? " (đã dọn {$pruned} thư cũ, giữ tối đa ".self::MAX_MESSAGES_PER_MAILBOX.' thư mới nhất)' : '';

            return [
                'ok' => true,
                'fetched' => $fetched,
                'pruned' => $pruned,
                'message' => $fetched > 0
                    ? "Đã kéo {$fetched} thư mới cho {$mailbox->email}{$pruneNote}."
                    : "Hộp thư {$mailbox->email} đã cập nhật mới nhất (0 thư mới){$pruneNote}.",
            ];
        } catch (\Throwable $e) {
            $this->imapClient->disconnect();

            $mailbox->update([
                'last_synced_at' => now(),
                'last_sync_status' => 'error',
                'last_sync_error' => mb_substr($e->getMessage(), 0, 500, 'UTF-8'),
            ]);

            return [
                'ok' => false,
                'fetched' => 0,
                'pruned' => 0,
                'message' => "Lỗi đồng bộ {$mailbox->email}: ".$e->getMessage(),
            ];
        }
    }

    /**
     * Giữ tối đa $keep thư mới nhất cho mỗi hộp thư và xóa vĩnh viễn các thư cũ hơn (kèm file đính kèm) cho nhẹ DB.
     */
    public function pruneOldMessages(AdminMailbox $mailbox, int $keep = self::MAX_MESSAGES_PER_MAILBOX): int
    {
        $keep = max(1, $keep);

        $keepIds = AdminMailMessage::where('mailbox_id', $mailbox->id)
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->limit($keep)
            ->pluck('id')
            ->all();

        if (empty($keepIds)) {
            return 0;
        }

        $oldMessages = AdminMailMessage::where('mailbox_id', $mailbox->id)
            ->whereNotIn('id', $keepIds)
            ->get(['id', 'attachments_json']);

        if ($oldMessages->isEmpty()) {
            return 0;
        }

        foreach ($oldMessages as $old) {
            foreach ((array) ($old->attachments_json ?? []) as $att) {
                if (! empty($att['storage_path']) && Storage::disk('local')->exists($att['storage_path'])) {
                    Storage::disk('local')->delete($att['storage_path']);
                }
            }
        }

        return (int) AdminMailMessage::whereIn('id', $oldMessages->pluck('id')->all())->delete();
    }

    /**
     * Đồng bộ toàn bộ hộp thư đang bật và đã cấu hình mật khẩu.
     *
     * @return array<string, array{ok: bool, fetched: int, pruned: int, message: string}>
     */
    public function syncAllActiveMailboxes(int $limit = self::MAX_MESSAGES_PER_MAILBOX): array
    {
        $mailboxes = AdminMailbox::ensureDefaultMailboxes();
        $results = [];

        foreach ($mailboxes as $mailbox) {
            if (! $mailbox->is_active || ! $mailbox->hasPasswordConfigured()) {
                continue;
            }
            $results[$mailbox->email] = $this->syncMailbox($mailbox, $limit);
        }

        return $results;
    }

    /**
     * Gửi email từ đúng hộp thư được chọn và lưu bản sao vào thư mục Đã gửi (sent).
     *
     * @param  array{
     *     to: list<string>,
     *     cc?: list<string>,
     *     bcc?: list<string>,
     *     subject: string,
     *     body: string,
     *     in_reply_to?: ?string,
     *     attachments?: list<UploadedFile>
     * }  $payload
     */
    public function sendMail(AdminMailbox $mailbox, array $payload, ?User $sender = null): AdminMailMessage
    {
        $toList = $payload['to'];
        $ccList = $payload['cc'] ?? [];
        $bccList = $payload['bcc'] ?? [];
        $subject = trim($payload['subject']);
        $bodyText = trim($payload['body']);
        $inReplyTo = ! empty($payload['in_reply_to']) ? trim((string) $payload['in_reply_to']) : null;
        $uploadedFiles = $payload['attachments'] ?? [];

        $bodyHtml = '<div style="font-family:Inter,Arial,sans-serif;font-size:14px;line-height:1.65;color:#1E293B;">'
            .nl2br(e($bodyText))
            .'</div>';
        if (! empty($mailbox->signature_html)) {
            $bodyHtml .= '<div style="margin-top:20px;padding-top:12px;border-top:1px solid #E2E8F0;font-size:13px;color:#475569;">'
                .AdminMailMessage::sanitizeHtml((string) $mailbox->signature_html)
                .'</div>';
        }

        $storedAttachments = [];
        foreach ($uploadedFiles as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }
            if ($file->getSize() > self::MAX_ATTACHMENT_BYTES) {
                throw new RuntimeException('Tệp đính kèm vượt quá giới hạn 10MB: '.$file->getClientOriginalName());
            }
            $safeName = Str::limit(preg_replace('/[^a-zA-Z0-9._\-]/', '_', $file->getClientOriginalName()) ?: 'attachment', 120, '');
            $path = $file->storeAs(
                'admin-webmail/sent/'.$mailbox->id.'/'.date('Y-m'),
                Str::random(10).'_'.$safeName,
                'local'
            );
            $storedAttachments[] = [
                'filename' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
                'size' => (int) $file->getSize(),
                'storage_path' => $path,
            ];
        }

        $generatedMessageId = '<'.Str::uuid().'@'.(parse_url((string) config('app.url', 'https://mayhen.vn'), PHP_URL_HOST) ?: 'mayhen.vn').'>';

        $this->dispatchViaMailboxSmtp(
            mailbox: $mailbox,
            toList: $toList,
            ccList: $ccList,
            bccList: $bccList,
            subject: $subject,
            bodyHtml: $bodyHtml,
            bodyText: $bodyText,
            messageId: $generatedMessageId,
            inReplyTo: $inReplyTo,
            storedAttachments: $storedAttachments
        );

        $message = AdminMailMessage::create([
            'mailbox_id' => $mailbox->id,
            'folder' => 'sent',
            'direction' => 'outbound',
            'imap_uid' => null,
            'message_id' => trim($generatedMessageId, '<>'),
            'in_reply_to' => $inReplyTo ? trim($inReplyTo, '<>') : null,
            'from_name' => $mailbox->display_name ?: $mailbox->label,
            'from_email' => $mailbox->email,
            'to_emails' => $toList,
            'cc_emails' => $ccList,
            'bcc_emails' => $bccList,
            'subject' => $subject,
            'snippet' => mb_substr(preg_replace('/\s+/u', ' ', $bodyText) ?? '', 0, 260, 'UTF-8'),
            'body_text' => $bodyText,
            'body_html' => $bodyHtml,
            'attachments_json' => $storedAttachments,
            'is_read' => true,
            'sent_by_user_id' => $sender?->id,
            'received_at' => now(),
        ]);

        $this->pruneOldMessages($mailbox, self::MAX_MESSAGES_PER_MAILBOX);
        AdminSidebarBadgeService::clearCache();

        return $message;
    }

    /**
     * @param  list<string>  $toList
     * @param  list<string>  $ccList
     * @param  list<string>  $bccList
     * @param  list<array{filename: string, mime: string, size: int, storage_path: string}>  $storedAttachments
     */
    protected function dispatchViaMailboxSmtp(
        AdminMailbox $mailbox,
        array $toList,
        array $ccList,
        array $bccList,
        string $subject,
        string $bodyHtml,
        string $bodyText,
        string $messageId,
        ?string $inReplyTo,
        array $storedAttachments
    ): void {
        // Trong unit test hoặc khi cấu hình mailer là array/log thì đi qua Laravel Mail để test dễ dàng
        if (app()->runningUnitTests() || in_array((string) config('mail.default'), ['array', 'log'], true)) {
            Mail::html($bodyHtml, function ($mail) use ($mailbox, $toList, $ccList, $bccList, $subject, $inReplyTo, $storedAttachments) {
                $mail->from($mailbox->email, $mailbox->display_name ?: $mailbox->label)
                    ->to($toList)
                    ->subject($subject);
                if (! empty($ccList)) {
                    $mail->cc($ccList);
                }
                if (! empty($bccList)) {
                    $mail->bcc($bccList);
                }
                if ($inReplyTo !== null) {
                    $mail->getHeaders()->addTextHeader('In-Reply-To', '<'.trim($inReplyTo, '<>').'>');
                }
                foreach ($storedAttachments as $att) {
                    $fullPath = Storage::disk('local')->path($att['storage_path']);
                    if (is_file($fullPath)) {
                        $mail->attach($fullPath, ['as' => $att['filename'], 'mime' => $att['mime']]);
                    }
                }
            });

            return;
        }

        $password = $mailbox->getDecryptedPassword();
        if (empty($mailbox->smtp_host) || empty($mailbox->username) || empty($password)) {
            throw new RuntimeException("Hộp thư {$mailbox->email} chưa đủ cấu hình SMTP (Host, Tài khoản hoặc Mật khẩu).");
        }

        $scheme = strtolower((string) $mailbox->smtp_encryption) === 'ssl' ? 'smtps' : 'smtp';
        $dsn = sprintf(
            '%s://%s:%s@%s:%d',
            $scheme,
            rawurlencode((string) $mailbox->username),
            rawurlencode($password),
            $mailbox->smtp_host,
            (int) ($mailbox->smtp_port ?: 587)
        );

        $transport = Transport::fromDsn($dsn);
        $mailer = new SymfonyMailer($transport);

        $email = (new SymfonyEmail)
            ->from(new Address($mailbox->email, $mailbox->display_name ?: $mailbox->label))
            ->to(...$toList)
            ->subject($subject)
            ->text($bodyText)
            ->html($bodyHtml);

        if (! empty($ccList)) {
            $email->cc(...$ccList);
        }
        if (! empty($bccList)) {
            $email->bcc(...$bccList);
        }

        $email->getHeaders()->addIdHeader('Message-ID', trim($messageId, '<>'));
        if ($inReplyTo !== null) {
            $cleanRef = trim($inReplyTo, '<>');
            $email->getHeaders()->addIdHeader('In-Reply-To', $cleanRef);
            $email->getHeaders()->addIdHeader('References', $cleanRef);
        }

        foreach ($storedAttachments as $att) {
            $fullPath = Storage::disk('local')->path($att['storage_path']);
            if (is_file($fullPath)) {
                $email->attachFromPath($fullPath, $att['filename'], $att['mime']);
            }
        }

        $mailer->send($email);
    }

    /**
     * @param  list<array{filename: string, mime: string, content: string}>  $attachments
     * @return list<array{filename: string, mime: string, size: int, storage_path: string}>
     */
    protected function storeIncomingAttachments(int $mailboxId, int $uid, array $attachments): array
    {
        $saved = [];
        foreach ($attachments as $index => $att) {
            $bytes = $att['content'];
            if (strlen($bytes) > self::MAX_ATTACHMENT_BYTES) {
                continue;
            }
            $safeName = Str::limit(preg_replace('/[^a-zA-Z0-9._\-]/', '_', $att['filename']) ?: "file_{$index}", 120, '');
            $path = "admin-webmail/inbox/{$mailboxId}/{$uid}/{$index}_{$safeName}";
            Storage::disk('local')->put($path, $bytes);

            $saved[] = [
                'filename' => $att['filename'],
                'mime' => $att['mime'],
                'size' => strlen($bytes),
                'storage_path' => $path,
            ];
        }

        return $saved;
    }

    /**
     * Tách chuỗi danh sách email ngăn cách bởi dấu phẩy / chấm phẩy.
     *
     * @return list<string>
     */
    public static function parseRecipientString(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[,;\s]+/', trim($raw)) ?: [];
        $valid = [];

        foreach ($parts as $item) {
            $email = strtolower(trim($item));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $valid[] = $email;
            }
        }

        return array_values(array_unique($valid));
    }
}
