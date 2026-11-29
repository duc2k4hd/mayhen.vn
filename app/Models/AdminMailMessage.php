<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminMailMessage extends Model
{
    protected $fillable = [
        'mailbox_id',
        'folder',
        'direction',
        'imap_uid',
        'message_id',
        'in_reply_to',
        'from_name',
        'from_email',
        'to_emails',
        'cc_emails',
        'bcc_emails',
        'subject',
        'snippet',
        'body_text',
        'body_html',
        'attachments_json',
        'is_read',
        'is_starred',
        'sent_by_user_id',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'to_emails' => 'array',
            'cc_emails' => 'array',
            'bcc_emails' => 'array',
            'attachments_json' => 'array',
            'is_read' => 'boolean',
            'is_starred' => 'boolean',
            'imap_uid' => 'integer',
            'received_at' => 'datetime',
        ];
    }

    public function mailbox(): BelongsTo
    {
        return $this->belongsTo(AdminMailbox::class, 'mailbox_id');
    }

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    public function getSafeBodyHtmlAttribute(): string
    {
        if (! empty($this->body_html)) {
            return self::sanitizeHtml((string) $this->body_html);
        }

        $text = trim((string) $this->body_text);
        if ($text === '') {
            return '<p style="color:#64748B;">(Thư không có nội dung văn bản)</p>';
        }

        return '<div style="white-space:pre-wrap;line-height:1.65;">'.e($text).'</div>';
    }

    /**
     * Lọc XSS an toàn cho nội dung HTML email nhận từ bên ngoài.
     */
    public static function sanitizeHtml(string $html): string
    {
        $clean = preg_replace('#<(script|iframe|object|embed|applet|meta|link|base|form)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $clean = preg_replace('#<(script|iframe|object|embed|applet|meta|link|base|input|button)[^>]*/?>#is', '', $clean) ?? $clean;
        $clean = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $clean) ?? $clean;

        return $clean;
    }
}
