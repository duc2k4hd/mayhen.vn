<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class AdminMailbox extends Model
{
    protected $fillable = [
        'slug',
        'label',
        'email',
        'display_name',
        'is_no_reply',
        'imap_host',
        'imap_port',
        'imap_encryption',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'username',
        'password_encrypted',
        'signature_html',
        'is_active',
        'last_uid',
        'last_synced_at',
        'last_sync_status',
        'last_sync_error',
    ];

    protected $hidden = [
        'password_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_no_reply' => 'boolean',
            'is_active' => 'boolean',
            'imap_port' => 'integer',
            'smtp_port' => 'integer',
            'last_uid' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AdminMailMessage::class, 'mailbox_id');
    }

    public function setPlainPassword(?string $plainPassword): void
    {
        if ($plainPassword === null || $plainPassword === '') {
            return;
        }

        $this->password_encrypted = Crypt::encryptString($plainPassword);
    }

    public function getDecryptedPassword(): ?string
    {
        if (! empty($this->password_encrypted)) {
            try {
                return Crypt::decryptString($this->password_encrypted);
            } catch (\Throwable) {
                return null;
            }
        }

        // Tự động kế thừa mật khẩu SMTP chung trong Safe Config nếu trùng tài khoản đăng nhập
        $mailSettings = PlatformSetting::getGroupMap(PlatformSetting::GROUP_MAIL);
        $sharedUser = strtolower(trim((string) ($mailSettings['mail_username'] ?? '')));
        $sharedPass = (string) ($mailSettings['mail_password'] ?? '');
        $ownUser = strtolower(trim((string) ($this->username ?: $this->email)));

        if ($sharedPass !== '' && $sharedUser !== '' && $sharedUser === $ownUser) {
            return $sharedPass;
        }

        return null;
    }

    public function hasPasswordConfigured(): bool
    {
        return (string) $this->getDecryptedPassword() !== '';
    }

    /**
     * Suy luận IMAP host mặc định từ SMTP host đã cấu hình (VD: smtp.tino.vn -> imap.tino.vn).
     */
    public static function deriveImapHostFromSmtp(?string $smtpHost): string
    {
        $host = trim((string) $smtpHost);
        if ($host === '') {
            return 'imap.tino.vn';
        }

        if (str_starts_with(strtolower($host), 'smtp.')) {
            return 'imap.'.substr($host, 5);
        }

        return $host;
    }

    /**
     * Bảo đảm 3 hộp thư chuẩn của Mây Hẹn luôn tồn tại và đồng bộ với PlatformSetting.
     *
     * @return Collection<int, AdminMailbox>
     */
    public static function ensureDefaultMailboxes(): Collection
    {
        if (! Schema::hasTable('admin_mailboxes')) {
            return new Collection;
        }

        $mailSettings = PlatformSetting::getGroupMap(PlatformSetting::GROUP_MAIL);
        $smtpHost = trim((string) ($mailSettings['mail_host'] ?? 'smtp.tino.vn')) ?: 'smtp.tino.vn';
        $smtpPort = (int) ($mailSettings['mail_port'] ?? 587) ?: 587;
        $smtpEnc = (string) ($mailSettings['mail_encryption'] ?? 'tls') ?: 'tls';
        $imapHost = self::deriveImapHostFromSmtp($smtpHost);
        $brandName = (string) ($mailSettings['mail_from_name'] ?? PlatformSetting::getBrandName());

        $defaults = [
            [
                'slug' => 'admin',
                'label' => 'Quản Trị Hệ Thống',
                'email' => PlatformSetting::getAdminEmail(),
                'display_name' => $brandName.' — Admin',
                'is_no_reply' => false,
                'signature_html' => '<p>Trân trọng,<br><strong>Ban Quản Trị '.$brandName.'</strong><br>https://mayhen.vn</p>',
            ],
            [
                'slug' => 'support',
                'label' => 'Hỗ Trợ & CSKH',
                'email' => PlatformSetting::getSupportEmail(),
                'display_name' => $brandName.' — CSKH',
                'is_no_reply' => false,
                'signature_html' => '<p>Trân trọng,<br><strong>Đội ngũ CSKH '.$brandName.'</strong><br>Hỗ trợ khách hàng: '.PlatformSetting::getSupportEmail().'</p>',
            ],
            [
                'slug' => 'no-reply',
                'label' => 'Thông Báo Tự Động',
                'email' => PlatformSetting::getNoReplyEmail(),
                'display_name' => $brandName,
                'is_no_reply' => true,
                'signature_html' => '<p>Email tự động từ <strong>'.$brandName.'</strong>.</p>',
            ],
        ];

        foreach ($defaults as $item) {
            $existing = self::where('slug', $item['slug'])->first();
            if ($existing) {
                $dirty = false;
                if (empty($existing->smtp_host) || ($existing->smtp_host === 'smtp.gmail.com' && $smtpHost !== 'smtp.gmail.com')) {
                    $existing->smtp_host = $smtpHost;
                    $dirty = true;
                }
                if (empty($existing->imap_host) || ($existing->imap_host === 'imap.gmail.com' && $imapHost !== 'imap.gmail.com')) {
                    $existing->imap_host = $imapHost;
                    $dirty = true;
                }
                if ($dirty) {
                    $existing->save();
                }

                continue;
            }

            self::create([
                'slug' => $item['slug'],
                'label' => $item['label'],
                'email' => $item['email'],
                'display_name' => $item['display_name'],
                'is_no_reply' => $item['is_no_reply'],
                'imap_host' => $imapHost,
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'smtp_host' => $smtpHost,
                'smtp_port' => $smtpPort,
                'smtp_encryption' => $smtpEnc,
                'username' => $item['email'],
                'signature_html' => $item['signature_html'],
                'is_active' => true,
            ]);
        }

        return self::orderByRaw("CASE slug WHEN 'admin' THEN 1 WHEN 'support' THEN 2 WHEN 'no-reply' THEN 3 ELSE 4 END")
            ->orderBy('id')
            ->get();
    }
}
