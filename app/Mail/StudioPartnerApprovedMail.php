<?php

namespace App\Mail;

use App\Models\Partner;
use App\Models\PlatformSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudioPartnerApprovedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public Partner $partner) {}

    public function envelope(): Envelope
    {
        $brandName = PlatformSetting::getBrandName();

        return new Envelope(
            from: new Address(PlatformSetting::getNoreplyEmail(), $brandName),
            subject: "[{$brandName}] Hồ sơ đối tác {$this->partner->business_name} đã được duyệt",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.studio-partner-approved', with: ['partner' => $this->partner]);
    }
}
