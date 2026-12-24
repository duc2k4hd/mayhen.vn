<?php

namespace App\Services\Payments\Concerns;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\File;

/** Đọc cấu hình cổng từ env, file và cài đặt nền tảng. Tách từ TinoPayGatewayService. */
trait ReadsGatewayConfig
{
    /**
     * @return array<string, mixed>
     */
    protected function readEnvConfigForGateway(string $gateway, string $defaultBaseUrl): array
    {
        return [
            'bank_code' => $this->normalizeString(config("services.{$gateway}.bank_code")),
            'bank_name' => $this->normalizeString(config("services.{$gateway}.bank_name")),
            'bank_account' => $this->normalizeString(config("services.{$gateway}.bank_account")),
            'virtual_account' => $gateway === self::GATEWAY_TINOPAY
                ? $this->normalizeString(config('services.tinopay.virtual_account'))
                : '',
            'bank_account_name' => $this->normalizeString(config("services.{$gateway}.bank_account_name")),
            'shop_name' => $gateway === self::GATEWAY_TINOPAY
                ? $this->normalizeString(config('services.tinopay.shop_name'))
                : '',
            'qr_template' => $this->normalizeString(config("services.{$gateway}.qr_template"))
                ?: ($gateway === self::GATEWAY_TINOPAY ? 'compact' : 'compact2'),
            'webhook_secret' => $this->normalizeString(config("services.{$gateway}.webhook_secret")),
            'api_token' => $this->normalizeString(config("services.{$gateway}.api_token")),
            'api_base_url' => rtrim($this->normalizeString(config("services.{$gateway}.api_base_url")) ?: $defaultBaseUrl, '/'),
            'monthly_quota' => max(0, (int) config("services.{$gateway}.monthly_quota", 0)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function readRawBankingJson(): array
    {
        $path = storage_path('app/settings/banking.json');
        if (! File::exists($path)) {
            return [];
        }

        try {
            $decoded = json_decode((string) File::get($path), true);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Đọc phần cấu hình riêng của từng cổng trong banking.json (hỗ trợ cả định dạng dual-gateway mới và phẳng legacy).
     *
     * @return array<string, string>
     */
    protected function readFileConfigForGateway(string $gateway): array
    {
        $decoded = $this->readRawBankingJson();
        if ($decoded === []) {
            return [];
        }

        $section = is_array($decoded[$gateway] ?? null) ? $decoded[$gateway] : null;
        if ($section === null) {
            // Tương thích ngược file phẳng cũ: chỉ áp dụng cho cổng phù hợp với active_gateway cũ
            $legacyGw = strtolower(trim((string) ($decoded['active_gateway'] ?? self::GATEWAY_SEPAY)));
            if ($legacyGw !== $gateway) {
                return [];
            }
            $section = $decoded;
        }

        $out = [
            'bank_code' => $this->normalizeString($section['bank_code'] ?? null),
            'bank_name' => $this->normalizeString($section['bank_name'] ?? null),
            'bank_account' => $this->normalizeString($section['bank_account'] ?? null),
            'virtual_account' => $this->normalizeString($section['virtual_account'] ?? null),
            'bank_account_name' => $this->normalizeString($section['bank_account_name'] ?? null),
            'shop_name' => $this->normalizeString($section['shop_name'] ?? null),
            'qr_template' => $this->normalizeString($section['qr_template'] ?? null),
            'webhook_secret' => $this->normalizeString($section['webhook_secret'] ?? null),
            'api_token' => $this->normalizeString($section['api_token'] ?? null),
            'api_base_url' => $this->normalizeString($section['api_base_url'] ?? null),
        ];

        if (array_key_exists('monthly_quota', $section)) {
            $out['monthly_quota'] = (string) max(0, (int) $section['monthly_quota']);
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    protected function readPlatformPaymentSettings(string $gateway): array
    {
        try {
            $rows = PlatformSetting::query()
                ->where('group', PlatformSetting::GROUP_PAYMENT)
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $val = $row->is_secret ? $row->decrypted_value : $row->value;
                $map[$row->key] = $this->normalizeString($val);
            }

            if ($gateway === self::GATEWAY_TINOPAY) {
                return [
                    'bank_code' => $map['tinopay_bank_code'] ?? $map['bank_code'] ?? '',
                    'bank_name' => $map['tinopay_bank_name'] ?? $map['bank_name'] ?? '',
                    'bank_account' => $map['tinopay_bank_account'] ?? $map['bank_account'] ?? '',
                    'virtual_account' => $map['virtual_account'] ?? '',
                    'bank_account_name' => $map['tinopay_bank_account_name'] ?? $map['bank_account_name'] ?? '',
                    'shop_name' => $map['tinopay_shop_name'] ?? '',
                    'webhook_secret' => $map['tinopay_webhook_secret'] ?? $map['webhook_signing_secret'] ?? '',
                    'api_token' => $map['tinopay_api_token'] ?? '',
                    'monthly_quota' => $map['tinopay_monthly_quota'] ?? '',
                    'maintenance_mode' => $map['payment_maintenance_mode'] ?? '',
                    'maintenance_message' => $map['payment_maintenance_message'] ?? '',
                ];
            }

            return [
                'bank_code' => $map['bank_code'] ?? '',
                'bank_name' => $map['bank_name'] ?? '',
                'bank_account' => $map['bank_account'] ?? '',
                'virtual_account' => '',
                'bank_account_name' => $map['bank_account_name'] ?? '',
                'webhook_secret' => $map['webhook_signing_secret'] ?? '',
                'api_token' => $map['sepay_api_token'] ?? '',
                'monthly_quota' => $map['sepay_monthly_quota'] ?? '',
                'maintenance_mode' => $map['payment_maintenance_mode'] ?? '',
                'maintenance_message' => $map['payment_maintenance_message'] ?? '',
            ];
        } catch (\Throwable) {
            return [];
        }
    }

    protected function normalizeString(mixed $value): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        return trim((string) $value);
    }

    protected function isPlaceholder(string $value): bool
    {
        return in_array($value, self::PLACEHOLDER_VALUES, true);
    }
}
