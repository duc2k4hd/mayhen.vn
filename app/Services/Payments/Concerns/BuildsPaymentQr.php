<?php

namespace App\Services\Payments\Concerns;

use App\Models\Order;

/** Mã QR chuyển khoản. Tách từ TinoPayGatewayService. */
trait BuildsPaymentQr
{
    /**
     * Chuẩn hóa kiểu khung QR hợp lệ của TinoPay (`compact`, `standee`, `qronly`).
     */
    public function normalizeTinoPayQrTemplate(?string $template): string
    {
        $clean = strtolower(trim((string) $template));

        return match ($clean) {
            'standee', 'print' => 'standee',
            'qronly', 'qr_only' => 'qronly',
            default => 'compact',
        };
    }

    /**
     * Tạo liên kết mã QR thanh toán VietQR (chính & dự phòng) cho cổng đang kích hoạt (SePay hoặc TinoPay).
     * - SePay: VietQR (`img.vietqr.io`) chính + `qr.sepay.vn` dự phòng (giữ nguyên 100% luồng SePay cũ).
     * - TinoPay: Endpoint chính thức `https://api.tino.vn/vietqr/img` (bank, acc ưu tiên VA, template compact|standee|qronly, amount, des, holder, shop) + `img.vietqr.io` dự phòng.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     gateway: string,
     *     gateway_label: string,
     *     vietqr_url: string,
     *     tinopay_qr_url: string,
     *     qr_fallback_url: string,
     *     sepay_qr_url: string,
     *     bank_info: array{
     *         bank_code: string,
     *         bank_name: string,
     *         account_number: string,
     *         root_account_number: string,
     *         virtual_account: string,
     *         is_virtual_account: bool,
     *         account_name: string,
     *         shop_name: string,
     *         content: string
     *     }
     * }
     */
    public function buildQrPayloadForCode(string $orderCode, int $amount, ?array $config = null, ?string $gateway = null): array
    {
        $cfg = $config ?? $this->getConfig($gateway);
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $gateway ?? $this->getActiveGateway()));
        $cleanCode = strtoupper(trim($orderCode));
        $qrAccount = $this->resolveQrAccountNumber($cfg);
        $hasVa = $gw === self::GATEWAY_TINOPAY && $this->normalizeString($cfg['virtual_account'] ?? '') !== '';
        $shopName = $gw === self::GATEWAY_TINOPAY
            ? ($this->normalizeString($cfg['shop_name'] ?? '') ?: self::DEFAULT_TINOPAY_SHOP_NAME)
            : '';

        if ($gw === self::GATEWAY_TINOPAY) {
            $tinoTemplate = $this->normalizeTinoPayQrTemplate((string) ($cfg['qr_template'] ?? 'compact'));
            $holderName = $this->normalizeString($cfg['bank_account_name'] ?? '');
            $tinoParams = [
                'bank' => (string) $cfg['bank_code'],
                'acc' => $qrAccount,
                'template' => $tinoTemplate,
            ];
            if ($amount > 0) {
                $tinoParams['amount'] = $amount;
            }
            if ($cleanCode !== '') {
                $tinoParams['des'] = mb_substr($cleanCode, 0, 50);
            }
            if ($holderName !== '') {
                $tinoParams['holder'] = $holderName;
            }
            if ($shopName !== '') {
                $tinoParams['shop'] = $shopName;
            }

            $tinopayUpstreamQrUrl = self::DEFAULT_TINOPAY_QR_IMAGE_URL.'?'.http_build_query($tinoParams, '', '&', PHP_QUERY_RFC3986);
            $primaryQrUrl = route('checkout.tinopay_qr', $tinoParams);

            $vietQrFallbackTpl = match ($tinoTemplate) {
                'standee' => 'print',
                'qronly' => 'qr_only',
                default => 'compact2',
            };
            $fallbackQrUrl = 'https://img.vietqr.io/image/'
                .rawurlencode((string) $cfg['bank_code']).'-'
                .rawurlencode($qrAccount).'-'
                .rawurlencode($vietQrFallbackTpl).'.png?'
                .http_build_query([
                    'amount' => $amount,
                    'addInfo' => $cleanCode,
                    'accountName' => $cfg['bank_account_name'],
                ]);
        } else {
            $template = preg_match('/\A[A-Za-z0-9_-]{1,30}\z/', (string) $cfg['qr_template']) === 1
                ? (string) $cfg['qr_template']
                : 'compact2';
            $primaryQrUrl = 'https://img.vietqr.io/image/'
                .rawurlencode((string) $cfg['bank_code']).'-'
                .rawurlencode($qrAccount).'-'
                .rawurlencode($template).'.png?'
                .http_build_query([
                    'amount' => $amount,
                    'addInfo' => $cleanCode,
                    'accountName' => $cfg['bank_account_name'],
                ]);
            $tinopayUpstreamQrUrl = $primaryQrUrl;
            $fallbackQrUrl = 'https://qr.sepay.vn/img?'.http_build_query([
                'acc' => $qrAccount,
                'bank' => $cfg['bank_code'],
                'amount' => $amount,
                'des' => $cleanCode,
                'template' => 'compact',
            ]);
        }

        return [
            'gateway' => $gw,
            'gateway_label' => $this->getGatewayLabel($gw),
            'vietqr_url' => $primaryQrUrl,
            'tinopay_qr_url' => $tinopayUpstreamQrUrl,
            'qr_fallback_url' => $fallbackQrUrl,
            'sepay_qr_url' => $fallbackQrUrl,
            'bank_info' => [
                'bank_code' => (string) $cfg['bank_code'],
                'bank_name' => (string) $cfg['bank_name'],
                'account_number' => $qrAccount,
                'root_account_number' => (string) $cfg['bank_account'],
                'virtual_account' => $hasVa ? (string) $cfg['virtual_account'] : '',
                'is_virtual_account' => $hasVa,
                'account_name' => (string) $cfg['bank_account_name'],
                'shop_name' => $shopName,
                'content' => $cleanCode,
            ],
        ];
    }

    /**
     * Tạo liên kết mã QR thanh toán VietQR cho đơn hàng Order.
     *
     * @param  array<string, mixed>|null  $config
     * @return array<string, mixed>
     */
    public function buildQrPayload(Order $order, ?array $config = null, ?string $gateway = null): array
    {
        return $this->buildQrPayloadForCode($order->order_code, (int) $order->amount, $config, $gateway);
    }
}
