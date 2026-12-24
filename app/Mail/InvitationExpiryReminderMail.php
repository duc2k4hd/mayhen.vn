<?php

namespace App\Mail;

use App\Models\Invitation;
use App\Models\PlatformSetting;
use App\Services\InvitationLifecycleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationExpiryReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public Invitation $invitation, public string $stage) {}

    public function envelope(): Envelope
    {
        $brandName = PlatformSetting::getBrandName();
        $date = $this->invitation->expires_at->format('d/m/Y');

        return new Envelope(
            from: new Address(PlatformSetting::getNoreplyEmail(), $brandName),
            subject: $this->stage === 'expired'
                ? "[{$brandName}] Thiệp cưới đã hết hạn — còn thời gian để giữ lại ảnh"
                : "[{$brandName}] Thiệp cưới của bạn hết hạn ngày {$date}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation-expiry-reminder', with: [
            'invitation' => $this->invitation,
            'wedding' => $this->invitation->wedding,
            'isExpired' => $this->stage === 'expired',
            'deleteOn' => $this->invitation->expires_at->copy()->addDays(InvitationLifecycleService::GRACE_PERIOD_DAYS),
        ]);
    }
}
