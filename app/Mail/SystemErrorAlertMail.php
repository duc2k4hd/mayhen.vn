<?php

namespace App\Mail;

use App\Models\PlatformSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SystemErrorAlertMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /**
     * @param  array<string, string>  $details
     */
    public function __construct(public string $headline, public array $details) {}

    public function envelope(): Envelope
    {
        $brandName = PlatformSetting::getBrandName();

        return new Envelope(
            from: new Address(PlatformSetting::getNoreplyEmail(), $brandName),
            subject: "[{$brandName}] Lỗi hệ thống: {$this->headline}",
        );
    }

    public function content(): Content
    {
        $rows = '';
        foreach ($this->details as $label => $value) {
            $rows .= '<p style="margin:0 0 8px"><strong>'.e($label).':</strong> '.e($value).'</p>';
        }

        return new Content(htmlString: '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6">'
            .$rows.'<p style="color:#777">Lỗi giống nhau chỉ báo 1 lần mỗi giờ. Chi tiết đầy đủ nằm trong storage/logs.</p></div>');
    }
}
