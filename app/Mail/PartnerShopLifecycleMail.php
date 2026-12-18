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

class PartnerShopLifecycleMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{
     *     event: string,
     *     subject: string,
     *     headline: string,
     *     shop_name: string,
     *     greeting: string,
     *     body_lines: list<string>,
     *     summary_items?: list<array{label: string, value: string}>,
     *     cta_label?: string,
     *     cta_url?: string,
     *     secondary_cta_label?: ?string,
     *     secondary_cta_url?: ?string,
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
            subject: (string) ($this->payload['subject'] ?? "Thông báo gian hàng từ {$brandName}"),
        );
    }

    public function content(): Content
    {
        $brandName = PlatformSetting::getBrandName();

        return new Content(
            view: 'emails.partner-shop-lifecycle',
            with: [
                'brandName' => $brandName,
                'event' => (string) ($this->payload['event'] ?? 'info'),
                'headline' => (string) ($this->payload['headline'] ?? ''),
                'shopName' => (string) ($this->payload['shop_name'] ?? ''),
                'greeting' => (string) ($this->payload['greeting'] ?? 'Xin chào đối tác,'),
                'bodyLines' => is_array($this->payload['body_lines'] ?? null) ? $this->payload['body_lines'] : [],
                'summaryItems' => is_array($this->payload['summary_items'] ?? null) ? $this->payload['summary_items'] : [],
                'ctaLabel' => (string) ($this->payload['cta_label'] ?? 'Quản lý gian hàng'),
                'ctaUrl' => (string) ($this->payload['cta_url'] ?? route('seller.billing')),
                'secondaryCtaLabel' => $this->payload['secondary_cta_label'] ?? null,
                'secondaryCtaUrl' => $this->payload['secondary_cta_url'] ?? null,
                'footerNote' => (string) ($this->payload['footer_note'] ?? "Email này được gửi tự động từ hệ thống Gian hàng Đối tác {$brandName}."),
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
