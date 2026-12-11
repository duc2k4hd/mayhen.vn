<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\LoveCouple;
use App\Models\PlatformSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoveCoupleInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LoveCouple $couple,
        public string $inviterName,
        public string $acceptUrl
    ) {}

    public function envelope(): Envelope
    {
        $brandName = PlatformSetting::getBrandName();

        return new Envelope(
            from: new Address(PlatformSetting::getNoreplyEmail(), $brandName),
            subject: "{$this->inviterName} mời bạn cùng Đếm Ngày Yêu trên {$brandName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.love-couple-invite',
            with: [
                'couple' => $this->couple,
                'inviterName' => $this->inviterName,
                'acceptUrl' => $this->acceptUrl,
                'brandName' => PlatformSetting::getBrandName(),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
