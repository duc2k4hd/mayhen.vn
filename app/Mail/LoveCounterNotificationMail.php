<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\PlatformSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoveCounterNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{
     *     subject: string,
     *     eyebrow: string,
     *     headline: string,
     *     greeting: string,
     *     body_lines: list<string>,
     *     highlight_label?: ?string,
     *     highlight_value?: ?string,
     *     highlight_note?: ?string,
     *     cta_label?: string,
     *     cta_url?: string,
     *     footer_note?: string
     * }  $payload
     */
    public function __construct(
        public array $payload
    ) {}

    public function envelope(): Envelope
    {
        $brandName = PlatformSetting::getBrandName();
        $fromAddress = PlatformSetting::getNoreplyEmail();

        return new Envelope(
            from: new Address($fromAddress, $brandName),
            subject: (string) ($this->payload['subject'] ?? "Tin nhắn yêu thương từ {$brandName}"),
        );
    }

    public function content(): Content
    {
        $brandName = PlatformSetting::getBrandName();

        return new Content(
            view: 'emails.love-counter-notification',
            with: [
                'brandName' => $brandName,
                'eyebrow' => (string) ($this->payload['eyebrow'] ?? 'ĐẾM NGÀY YÊU'),
                'headline' => (string) ($this->payload['headline'] ?? ''),
                'greeting' => (string) ($this->payload['greeting'] ?? 'Gửi hai bạn,'),
                'bodyLines' => is_array($this->payload['body_lines'] ?? null) ? $this->payload['body_lines'] : [],
                'highlightLabel' => $this->payload['highlight_label'] ?? null,
                'highlightValue' => $this->payload['highlight_value'] ?? null,
                'highlightNote' => $this->payload['highlight_note'] ?? null,
                'ctaLabel' => (string) ($this->payload['cta_label'] ?? 'Mở trang Đếm Ngày Yêu'),
                'ctaUrl' => (string) ($this->payload['cta_url'] ?? route('love_counter.workspace')),
                'footerNote' => (string) ($this->payload['footer_note'] ?? 'Bạn có thể bật hoặc tắt thông báo email bất cứ lúc nào trong mục Cài đặt của trang Đếm Ngày Yêu.'),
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
