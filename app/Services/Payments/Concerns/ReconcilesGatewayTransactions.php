<?php

namespace App\Services\Payments\Concerns;

use App\Models\Order;
use App\Models\PaymentWebhookLog;
use App\Models\User;
use App\Services\OrderSettlementService;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/** Truy vấn lịch sử giao dịch và đối soát đơn. Tách từ TinoPayGatewayService. */
trait ReconcilesGatewayTransactions
{
    /**
     * Kiểm tra kết nối trực tiếp tới API của cổng được chọn (SePay hoặc TinoPay).
     * Nếu kết nối thành công -> tự động gỡ cờ bảo trì mạch ngắt của cổng đó và làm mới cache khỏe 90s.
     *
     * @return array{ok: bool, gateway: string, latency_ms: float, transaction_count: int, api_version: string, message: string}
     */
    public function testApiConnection(?string $gateway = null): array
    {
        $start = microtime(true);
        $cfg = $this->getConfig($gateway);
        $gw = $cfg['gateway'];
        $gwLabel = $cfg['gateway_label'];
        $versionLabel = $gw === self::GATEWAY_TINOPAY
            ? 'TinoPay'
            : ($this->isApiV2($cfg['api_base_url']) ? 'SePay v2' : 'SePay v1');

        if ($cfg['api_token'] === '') {
            $envName = $gw === self::GATEWAY_TINOPAY ? 'TINOPAY_API_TOKEN' : 'SEPAY_API_TOKEN';

            return [
                'ok' => false,
                'gateway' => $gw,
                'latency_ms' => 0.0,
                'transaction_count' => 0,
                'api_version' => $versionLabel,
                'message' => "Chưa cấu hình {$gwLabel} API Token ({$envName}).",
            ];
        }

        if (! $this->hasQueryRoute($cfg)) {
            $this->clearQuotaCircuitBreaker(gateway: $gw);

            return [
                'ok' => true,
                'gateway' => $gw,
                'latency_ms' => 0.0,
                'transaction_count' => 0,
                'api_version' => 'TinoPay Webhook',
                'message' => 'TinoPay đang chạy theo chế độ Webhook (ALLPAY-TOKEN / Authorization: Apikey) & VietQR — sẵn sàng nhận thanh toán. Nếu muốn bật thêm API đối soát chủ động, vui lòng điền URL đầy đủ dạng https://api.tino.vn/service/{ID_DICH_VU}/tinopay/transactions hoặc biến TINOPAY_SERVICE_ID trong .env.',
            ];
        }

        $query = $this->buildHealthProbeQuery($cfg);
        $result = $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 10, allowRetry: false, tripOnAnyError: false);
        $latency = round((microtime(true) - $start) * 1000, 2);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'gateway' => $gw,
                'latency_ms' => $latency,
                'transaction_count' => 0,
                'api_version' => $versionLabel,
                'message' => (string) $result['error'],
            ];
        }

        $this->clearQuotaCircuitBreaker(gateway: $gw);
        Cache::put(self::CACHE_KEY_HEALTH_OK_PREFIX.$gw, true, self::PREFLIGHT_OK_TTL_SECONDS);
        $count = count($result['transactions']);

        return [
            'ok' => true,
            'gateway' => $gw,
            'latency_ms' => $latency,
            'transaction_count' => $count,
            'api_version' => $versionLabel,
            'message' => "Kết nối {$versionLabel} API thành công ({$latency} ms) — truy vấn được {$count} giao dịch gần nhất.",
        ];
    }

    /**
     * Gọi API cổng thanh toán lấy danh sách giao dịch gần đây cho 1 đơn hàng cụ thể.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchRecentTransactions(Order $order, ?array $config = null, ?string $gateway = null): array
    {
        $cfg = $config ?? $this->getConfig($gateway);
        $gwLabel = $cfg['gateway_label'];

        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'http_status' => 503,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng.",
                'transactions' => [],
                'has_more' => false,
            ];
        }

        $minDate = ($order->created_at ? $order->created_at->copy()->subDay() : now()->subDays(7))->format('Y-m-d');
        $query = $this->buildTransactionsQuery($cfg, strtoupper($order->order_code), $minDate, limit: 50);

        return $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true, tripOnAnyError: false);
    }

    /**
     * Gọi API cổng thanh toán lấy giao dịch gần đây theo mã đơn bất kỳ (CMPT* / CMSB*).
     *
     * @param  array<string, mixed>|null  $config
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchRecentTransactionsByCode(string $orderCode, CarbonInterface $since, ?array $config = null, ?string $gateway = null): array
    {
        $cfg = $config ?? $this->getConfig($gateway);
        $gwLabel = $cfg['gateway_label'];

        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'http_status' => 503,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng.",
                'transactions' => [],
                'has_more' => false,
            ];
        }

        $minDate = $since->format('Y-m-d');
        $query = $this->buildTransactionsQuery($cfg, strtoupper(trim($orderCode)), $minDate, limit: 50);

        return $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true, tripOnAnyError: false);
    }

    /**
     * Chuẩn hóa bản ghi giao dịch thô từ SePay / TinoPay API.
     *
     * @param  array<string, mixed>  $rawTx
     * @return array<string, mixed>
     */
    public function normalizeRawTransaction(array $rawTx): array
    {
        return $this->normalizeApiTransaction($rawTx);
    }

    /**
     * Đối soát hàng loạt các đơn hàng đang chờ (pending) trong Cron Production cho cổng đang hoạt động.
     *
     * @param  iterable<int, Order>  $orders
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     ok: bool,
     *     api_requests: int,
     *     scanned_transactions: int,
     *     settled_count: int,
     *     mismatch_count: int,
     *     rate_limited: bool,
     *     quota_exceeded: bool,
     *     error: ?string,
     *     settled_order_codes: array<int, string>
     * }
     */
    public function reconcilePendingOrdersBatch(iterable $orders, ?array $config = null, int $maxPages = 2, ?string $gateway = null): array
    {
        $orderList = $orders instanceof Collection ? $orders->values() : collect($orders)->values();
        if ($orderList->isEmpty()) {
            return [
                'ok' => true,
                'api_requests' => 0,
                'scanned_transactions' => 0,
                'settled_count' => 0,
                'mismatch_count' => 0,
                'rate_limited' => false,
                'quota_exceeded' => false,
                'error' => null,
                'settled_order_codes' => [],
            ];
        }

        $cfg = $config ?? $this->getConfig($gateway);
        $gwLabel = $cfg['gateway_label'];
        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'api_requests' => 0,
                'scanned_transactions' => 0,
                'settled_count' => 0,
                'mismatch_count' => 0,
                'rate_limited' => false,
                'quota_exceeded' => false,
                'error' => "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng.",
                'settled_order_codes' => [],
            ];
        }

        $oldestCreatedAt = $orderList
            ->map(fn (Order $o) => $o->created_at)
            ->filter()
            ->sort()
            ->first();
        $minDate = ($oldestCreatedAt ? $oldestCreatedAt->copy()->subDay() : now()->subDays(2))->format('Y-m-d');

        $isV2 = $this->isApiV2($cfg['api_base_url']);
        $maxPages = max(1, min(3, $maxPages));
        $allRawTransactions = [];
        $apiRequests = 0;

        for ($page = 1; $page <= $maxPages; $page++) {
            if ($page > 1 && ! app()->runningUnitTests()) {
                usleep(360000);
            }

            $query = $this->buildTransactionsQuery($cfg, null, $minDate, limit: 100, page: $page);
            $fetched = $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true, tripOnAnyError: false);
            $apiRequests++;

            if (! $fetched['ok']) {
                return [
                    'ok' => false,
                    'api_requests' => $apiRequests,
                    'scanned_transactions' => count($allRawTransactions),
                    'settled_count' => 0,
                    'mismatch_count' => 0,
                    'rate_limited' => $fetched['http_status'] === 429 && ! $fetched['quota_exceeded'],
                    'quota_exceeded' => $fetched['quota_exceeded'],
                    'error' => $fetched['error'],
                    'settled_order_codes' => [],
                ];
            }

            foreach ($fetched['transactions'] as $tx) {
                $allRawTransactions[] = $tx;
            }

            if (! $isV2 || ! $fetched['has_more']) {
                break;
            }
        }

        $indexedByCode = $this->indexValidIncomingTransactions($allRawTransactions, $cfg);

        $settledCount = 0;
        $mismatchCount = 0;
        $settledOrderCodes = [];

        foreach ($orderList as $order) {
            $order->refresh();
            if ($order->status !== 'pending') {
                continue;
            }

            $targetCode = strtoupper($order->order_code);
            $candidates = $indexedByCode[$targetCode] ?? [];
            if ($candidates === []) {
                continue;
            }

            [$exactMatch, $amountMismatchCandidate] = $this->selectOrderTransactionMatch($order, $candidates);

            if ($exactMatch !== null) {
                $providerTransId = $exactMatch['provider_transaction_id'];
                $settlement = app(OrderSettlementService::class)->settleFromSepayApi(
                    $order->id,
                    (int) $exactMatch['amount_in'],
                    $providerTransId,
                    $exactMatch + ['gateway_label' => $gwLabel],
                    null,
                    'cron_reconcile'
                );

                $this->recordAuditLog(
                    status: $settlement['log_level'],
                    dbStatus: $settlement['db_log_status'],
                    message: $settlement['log_message'],
                    orderCode: $order->order_code,
                    amount: (int) $exactMatch['amount_in'],
                    transactionId: $providerTransId,
                    ip: '127.0.0.1',
                    content: $exactMatch['content'],
                    rawPayload: $exactMatch['raw'],
                    gateway: "{$gwLabel}-Cron"
                );

                $this->stampOrderCheck($order, $settlement['message']);

                if ($settlement['ok'] && $settlement['is_paid']) {
                    $settledCount++;
                    $settledOrderCodes[] = $order->order_code;
                    $this->invalidateMonthlyUsageCache();
                }

                continue;
            }

            if ($amountMismatchCandidate !== null) {
                $mismatchCount++;
                $received = (int) $amountMismatchCandidate['amount_in'];
                $diffLabel = $received < $order->amount ? 'thiếu' : 'thừa';
                $receivedFmt = number_format($received, 0, ',', '.');
                $expectedFmt = number_format($order->amount, 0, ',', '.');
                $ref = $amountMismatchCandidate['provider_transaction_id'] ?? 'N/A';

                $msg = "Cron đối soát phát hiện giao dịch {$gwLabel} [{$ref}] chứa mã đơn #{$order->order_code} nhưng số tiền chuyển {$diffLabel} (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ). Không tự động kích hoạt.";

                $this->stampOrderCheck($order, $msg);
                $this->recordAuditLog(
                    status: 'error',
                    dbStatus: 'mismatch',
                    message: $msg,
                    orderCode: $order->order_code,
                    amount: $received,
                    transactionId: $amountMismatchCandidate['provider_transaction_id'],
                    ip: '127.0.0.1',
                    content: $amountMismatchCandidate['content'],
                    rawPayload: $amountMismatchCandidate['raw'],
                    gateway: "{$gwLabel}-Cron"
                );
            }
        }

        return [
            'ok' => true,
            'api_requests' => $apiRequests,
            'scanned_transactions' => count($allRawTransactions),
            'settled_count' => $settledCount,
            'mismatch_count' => $mismatchCount,
            'rate_limited' => false,
            'quota_exceeded' => false,
            'error' => null,
            'settled_order_codes' => $settledOrderCodes,
        ];
    }

    /**
     * Đối soát chủ động một đơn hàng trực tiếp với API cổng đang chọn (SePay hoặc TinoPay).
     *
     * @return array{
     *     ok: bool,
     *     matched: bool,
     *     is_paid: bool,
     *     status: string,
     *     flash_type: string,
     *     message: string,
     *     http_status: int,
     *     transaction: ?array<string, mixed>
     * }
     */
    public function reconcileOrderWithGateway(Order $order, ?User $actor = null, string $trigger = 'admin', ?string $gateway = null): array
    {
        $order->refresh();
        $order->loadMissing(['plan', 'user', 'invitation']);

        if ($order->isPaid()) {
            return [
                'ok' => true,
                'matched' => true,
                'is_paid' => true,
                'status' => 'already_paid',
                'flash_type' => 'info',
                'message' => "Đơn hàng #{$order->order_code} đã được thanh toán và kích hoạt trước đó.",
                'http_status' => 200,
                'transaction' => null,
            ];
        }

        if ($order->isRefunded()) {
            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'blocked_refunded',
                'flash_type' => 'error',
                'message' => "Đơn hàng #{$order->order_code} đã hoàn tiền, không thể đối soát kích hoạt lại.",
                'http_status' => 409,
                'transaction' => null,
            ];
        }

        if (! $order->canBeVerifiedWithSepay()) {
            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'invalid_status',
                'flash_type' => 'error',
                'message' => "Đơn hàng #{$order->order_code} đang ở trạng thái [{$order->status}], không thể kiểm tra kích hoạt.",
                'http_status' => 409,
                'transaction' => null,
            ];
        }

        $resolvedGateway = $gateway
            ?? (in_array($order->payment_method, self::SUPPORTED_GATEWAYS, true) ? $order->payment_method : $this->getActiveGateway());
        $cfg = $this->getConfig($resolvedGateway);
        $gwLabel = $cfg['gateway_label'];

        if (! $this->canQueryApi($cfg)) {
            $envName = $cfg['gateway'] === self::GATEWAY_TINOPAY ? 'TINOPAY_API_TOKEN' : 'SEPAY_API_TOKEN';
            $msg = "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng. Vui lòng thiết lập tại Cài đặt Ngân hàng hoặc {$envName} trong .env.";
            $this->stampOrderCheck($order, $msg);

            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'not_configured',
                'flash_type' => 'error',
                'message' => $msg,
                'http_status' => 503,
                'transaction' => null,
            ];
        }

        $fetched = $this->fetchRecentTransactions($order, $cfg);
        if (! $fetched['ok']) {
            $isQuota = $fetched['quota_exceeded'];
            $msg = $isQuota
                ? "Thanh toán tạm thời bảo trì do cổng {$gwLabel} hết hạn mức giao dịch. Vui lòng liên hệ hỗ trợ để đối soát thủ công."
                : (string) $fetched['error'];
            $this->stampOrderCheck($order, $msg);

            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => $isQuota ? 'payment_maintenance' : ($fetched['http_status'] === 429 ? 'rate_limited' : 'api_error'),
                'flash_type' => ($isQuota || $fetched['http_status'] === 429) ? 'warning' : 'error',
                'message' => $msg,
                'http_status' => $isQuota ? 503 : ($fetched['http_status'] === 429 ? 429 : 502),
                'transaction' => null,
            ];
        }

        $targetOrderCode = strtoupper($order->order_code);
        $transactions = $fetched['transactions'];
        $indexed = $this->indexValidIncomingTransactions($transactions, $cfg);
        [$exactMatch, $amountMismatchCandidate] = $this->selectOrderTransactionMatch(
            $order,
            $indexed[$targetOrderCode] ?? []
        );

        if ($exactMatch !== null) {
            $providerTransId = $exactMatch['provider_transaction_id'];
            $settlement = app(OrderSettlementService::class)->settleFromSepayApi(
                $order->id,
                $exactMatch['amount_in'],
                $providerTransId,
                $exactMatch + ['gateway_label' => $gwLabel],
                $actor,
                $trigger
            );

            $this->recordAuditLog(
                status: $settlement['log_level'],
                dbStatus: $settlement['db_log_status'],
                message: $settlement['log_message'],
                orderCode: $order->order_code,
                amount: $exactMatch['amount_in'],
                transactionId: $providerTransId,
                ip: request()->ip(),
                content: $exactMatch['content'],
                rawPayload: $exactMatch['raw'],
                gateway: "{$gwLabel}-API"
            );

            $this->stampOrderCheck($order, $settlement['message']);
            if ($settlement['ok'] && $settlement['is_paid']) {
                $this->invalidateMonthlyUsageCache();
            }

            return [
                'ok' => $settlement['ok'],
                'matched' => $settlement['ok'],
                'is_paid' => $settlement['is_paid'],
                'status' => $settlement['status'],
                'flash_type' => $settlement['flash_type'],
                'message' => $settlement['message'],
                'http_status' => $settlement['http_status'],
                'transaction' => $exactMatch,
            ];
        }

        if ($amountMismatchCandidate !== null) {
            $received = (int) $amountMismatchCandidate['amount_in'];
            $diffLabel = $received < $order->amount ? 'thiếu' : 'thừa';
            $receivedFmt = number_format($received, 0, ',', '.');
            $expectedFmt = number_format($order->amount, 0, ',', '.');
            $ref = $amountMismatchCandidate['provider_transaction_id'] ?? 'N/A';

            $msg = "Tìm thấy giao dịch {$gwLabel} [{$ref}] chứa mã đơn #{$order->order_code} nhưng số tiền chuyển {$diffLabel} (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ). Hệ thống không tự động kích hoạt để bảo vệ đối soát tài chính.";

            $this->stampOrderCheck($order, $msg);
            $this->recordAuditLog(
                status: 'error',
                dbStatus: 'mismatch',
                message: $msg,
                orderCode: $order->order_code,
                amount: $received,
                transactionId: $amountMismatchCandidate['provider_transaction_id'],
                ip: request()->ip(),
                content: $amountMismatchCandidate['content'],
                rawPayload: $amountMismatchCandidate['raw'],
                gateway: "{$gwLabel}-API"
            );

            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'amount_mismatch',
                'flash_type' => 'error',
                'message' => $msg,
                'http_status' => 400,
                'transaction' => $amountMismatchCandidate,
            ];
        }

        $expectedFmt = number_format($order->amount, 0, ',', '.');
        $scannedCount = count($transactions);
        $msg = "Đã đối soát trực tiếp với {$gwLabel} ({$scannedCount} giao dịch gần nhất) nhưng chưa tìm thấy giao dịch tiền vào khớp mã đơn #{$order->order_code} và số tiền {$expectedFmt}đ.";
        $this->stampOrderCheck($order, $msg);

        return [
            'ok' => false,
            'matched' => false,
            'is_paid' => false,
            'status' => 'not_found',
            'flash_type' => 'warning',
            'message' => $msg,
            'http_status' => 200,
            'transaction' => null,
        ];
    }

    /**
     * Alias đối soát TinoPay / cổng hiện hành.
     *
     * @return array<string, mixed>
     */
    public function reconcileOrderWithTinoPay(Order $order, ?User $actor = null, string $trigger = 'admin'): array
    {
        return $this->reconcileOrderWithGateway($order, $actor, $trigger);
    }

    /**
     * Alias tương thích ngược cho tên phương thức cũ.
     *
     * @return array<string, mixed>
     */
    public function reconcileOrderWithSepay(Order $order, ?User $actor = null, string $trigger = 'admin'): array
    {
        return $this->reconcileOrderWithGateway($order, $actor, $trigger);
    }

    /**
     * Ghi đồng bộ nhật ký Webhook / Đối soát vào cả DB (payment_webhook_logs) lẫn file JSONL.
     *
     * @param  array<string, mixed>|null  $rawPayload
     */
    public function recordAuditLog(
        string $status,
        string $dbStatus,
        string $message,
        ?string $orderCode = null,
        ?int $amount = null,
        ?string $transactionId = null,
        ?string $ip = null,
        ?string $content = null,
        ?array $rawPayload = null,
        string $gateway = 'TinoPay'
    ): void {
        try {
            $logPath = storage_path('logs/payment_webhooks.jsonl');
            $dir = dirname($logPath);
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $entry = json_encode([
                'timestamp' => now()->toIso8601String(),
                'ip' => $ip ?? request()->ip(),
                'status' => $status,
                'message' => $message,
                'order_code' => $orderCode,
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'content' => $content ?? '',
                'gateway' => $gateway,
            ], JSON_UNESCAPED_UNICODE);

            File::append($logPath, $entry."\n");
        } catch (\Throwable) {
            // Không làm gián đoạn phản hồi webhook nếu lỗi ghi file log
        }

        try {
            PaymentWebhookLog::create([
                'gateway' => strtolower($gateway),
                'transaction_id' => $transactionId ? mb_substr($transactionId, 0, 100) : null,
                'order_code' => $orderCode ? mb_substr(strtoupper($orderCode), 0, 50) : null,
                'amount' => max(0, (int) ($amount ?? 0)),
                'status' => $dbStatus,
                'error_reason' => in_array($dbStatus, ['success', 'duplicate'], true) ? null : mb_substr($message, 0, 255),
                'raw_payload' => $rawPayload ?? [
                    'message' => $message,
                    'content' => $content ?? '',
                ],
                'ip_address' => $ip ?? request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Không làm gián đoạn phản hồi webhook nếu lỗi ghi log DB
        }
    }

    /**
     * Xây dựng query thăm dò siêu nhẹ cho Pre-QR Preflight / Test Connection.
     *
     * @param  array<string, mixed>  $cfg
     * @return array<string, mixed>
     */
    protected function buildHealthProbeQuery(array $cfg): array
    {
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $this->getActiveGateway()));
        if ($this->isTinoPayEndpoint((string) $cfg['api_base_url'], $gw)) {
            return ['limit' => 1, 'per_page' => 1];
        }

        if ($this->isApiV2((string) $cfg['api_base_url'])) {
            return ['per_page' => 1];
        }

        $query = ['limit' => 1];
        if ($cfg['bank_account'] !== '') {
            $query['account_number'] = $cfg['bank_account'];
        }

        return $query;
    }

    /**
     * Xây dựng query parameters phù hợp cho TinoPay GET /api/transactions và SePay v2/v1.
     *
     * @param  array<string, mixed>  $cfg
     * @return array<string, mixed>
     */
    protected function buildTransactionsQuery(
        array $cfg,
        ?string $orderCode,
        string $minDate,
        int $limit = 50,
        int $page = 1
    ): array {
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $this->getActiveGateway()));

        if ($this->isTinoPayEndpoint((string) $cfg['api_base_url'], $gw)) {
            $query = [
                'transfer_type' => 'in',
                'from_date' => $minDate,
                'limit' => $limit,
                'per_page' => $limit,
                'page' => $page,
            ];

            if ($orderCode !== null && $orderCode !== '') {
                $query['search'] = $orderCode;
            }

            if ($this->normalizeString($cfg['virtual_account'] ?? '') !== '') {
                $query['virtual_account'] = $cfg['virtual_account'];
            }

            return $query;
        }

        if ($this->isApiV2((string) $cfg['api_base_url'])) {
            $query = [
                'transfer_type' => 'in',
                'transaction_date_from' => $minDate,
                'per_page' => $limit,
            ];
            if ($page > 1) {
                $query['page'] = $page;
            }
            if ($orderCode !== null && $orderCode !== '') {
                $query['q'] = $orderCode;
            }

            return $query;
        }

        return [
            'account_number' => $this->resolveQrAccountNumber($cfg),
            'transaction_date_min' => $minDate,
            'limit' => max(100, $limit),
        ];
    }

    /**
     * Thực thi HTTP GET tới API danh sách giao dịch của SePay hoặc TinoPay.
     * Tự động kích hoạt mạch bảo vệ "Thanh toán tạm thời bảo trì" khi phát hiện hết hạn mức hoặc lỗi nghiêm trọng.
     *
     * @param  array<string, mixed>  $cfg
     * @param  array<string, mixed>  $query
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    protected function executeTransactionsRequest(
        array $cfg,
        array $query,
        int $timeoutSeconds = 12,
        bool $allowRetry = true,
        bool $tripOnAnyError = false
    ): array {
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $this->getActiveGateway()));
        $gwLabel = $this->getGatewayLabel($gw);
        $endpoint = $this->resolveTransactionsEndpoint((string) $cfg['api_base_url'], $gw);

        try {
            $client = Http::withToken((string) $cfg['api_token'])
                ->acceptJson()
                ->connectTimeout(min(4, $timeoutSeconds))
                ->timeout($timeoutSeconds)
                ->withOptions(['force_ip_resolve' => 'v4']);

            if ($allowRetry) {
                $client = $client->retry(
                    1,
                    250,
                    fn (\Throwable $exception): bool => $exception instanceof ConnectionException,
                    throw: false
                );
            }

            /** @var Response $response */
            $response = $client->get($endpoint, $query);
            $status = $response->status();
            $json = $response->json();
            $jsonArray = is_array($json) ? $json : null;
            $rawBody = $response->body();

            // 1. Hết hạn mức / vượt quota / hết gói (402 hoặc thông điệp quota) -> luôn bật mạch bảo trì 6 giờ
            $quotaReason = $this->detectQuotaExhaustionReason($status, $jsonArray, $rawBody, $gwLabel);
            if ($quotaReason !== null) {
                $this->tripGatewayCircuitBreaker($gw, $quotaReason, 'quota', self::CIRCUIT_QUOTA_TTL_SECONDS);

                return [
                    'ok' => false,
                    'http_status' => 503,
                    'retry_after' => null,
                    'quota_exceeded' => true,
                    'error' => $quotaReason,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            // 2. Giới hạn tốc độ giây (429 thuần không phải hết hạn mức)
            if ($status === 429) {
                $retryAfterRaw = $response->header('Retry-After') ?: $response->header('x-sepay-userapi-retry-after');
                $retryAfter = is_numeric($retryAfterRaw) ? max(1, (int) $retryAfterRaw) : 5;
                $msg = "{$gwLabel} API tạm giới hạn tốc độ truy vấn (HTTP 429). Vui lòng thử lại sau {$retryAfter} giây.";

                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', min(120, max(60, $retryAfter)));
                }

                return [
                    'ok' => false,
                    'http_status' => 429,
                    'retry_after' => $retryAfter,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            // 3. Lỗi xác thực 401 -> token sai/hết hạn
            if ($status === 401) {
                $msg = "{$gwLabel} API Token không hợp lệ hoặc đã hết hạn (HTTP 401). Vui lòng cập nhật lại tại Cài đặt Ngân hàng.";
                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'auth', self::CIRCUIT_QUOTA_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => 401,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            // 4. Mọi lỗi HTTP khác (403, 404, 422, 500, 502, 503, 504...)
            if (! $response->successful()) {
                $detail = is_array($jsonArray)
                    ? ($jsonArray['message'] ?? $jsonArray['error_code'] ?? $jsonArray['error'] ?? null)
                    : null;
                $suffix = is_string($detail) && trim($detail) !== '' ? ' — '.trim($detail) : '';
                $msg = "{$gwLabel} API phản hồi lỗi HTTP {$status}{$suffix}.";

                if ($tripOnAnyError || $status >= 500 || $status === 403) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', self::CIRCUIT_TRANSIENT_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => $status,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if (! is_array($jsonArray)) {
                $msg = "Dữ liệu phản hồi từ {$gwLabel} API không đúng định dạng JSON.";
                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', self::CIRCUIT_TRANSIENT_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => 502,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if (isset($jsonArray['error']) && $jsonArray['error'] !== null && $jsonArray['error'] !== '' && $jsonArray['error'] !== false) {
                $errStr = is_string($jsonArray['error']) ? $jsonArray['error'] : (string) json_encode($jsonArray['error']);
                $errQuotaReason = $this->detectQuotaExhaustionReason(403, $jsonArray, $errStr, $gwLabel);
                if ($errQuotaReason !== null) {
                    $this->tripGatewayCircuitBreaker($gw, $errQuotaReason, 'quota', self::CIRCUIT_QUOTA_TTL_SECONDS);

                    return [
                        'ok' => false,
                        'http_status' => 503,
                        'retry_after' => null,
                        'quota_exceeded' => true,
                        'error' => $errQuotaReason,
                        'transactions' => [],
                        'has_more' => false,
                    ];
                }

                $msg = "{$gwLabel} API báo lỗi: {$errStr}";
                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', self::CIRCUIT_TRANSIENT_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => 502,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            $hasMore = (bool) (
                data_get($jsonArray, 'meta.pagination.has_more')
                ?? data_get($jsonArray, 'pagination.has_more')
                ?? (data_get($jsonArray, 'current_page') && data_get($jsonArray, 'last_page') && (int) data_get($jsonArray, 'current_page') < (int) data_get($jsonArray, 'last_page'))
            );

            return [
                'ok' => true,
                'http_status' => $status,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => null,
                'transactions' => $this->extractTransactionsArray($jsonArray),
                'has_more' => $hasMore,
            ];
        } catch (\Throwable $e) {
            // Lỗi mạng (timeout/DNS) giữa server và API tra cứu KHÔNG đồng nghĩa cổng ngừng nhận tiền:
            // không bật mạch bảo trì, chỉ trả lỗi để hiển thị ở Admin.
            $msg = "Không thể kết nối {$gwLabel} API: ".$e->getMessage();

            return [
                'ok' => false,
                'http_status' => 504,
                'retry_after' => null,
                'quota_exceeded' => false,
                'connection_error' => true,
                'error' => $msg,
                'transactions' => [],
                'has_more' => false,
            ];
        }
    }

    /**
     * Lọc giao dịch tiền vào thỏa 3 điều kiện đầu (tiền vào thật, đúng STK/VA, khớp mã đơn MH...) và lập chỉ mục theo mã đơn.
     *
     * @param  array<int, mixed>  $rawTransactions
     * @param  array<string, mixed>  $cfg
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function indexValidIncomingTransactions(array $rawTransactions, array $cfg): array
    {
        $indexed = [];

        foreach ($rawTransactions as $rawTx) {
            if (! is_array($rawTx)) {
                continue;
            }

            $tx = $this->normalizeApiTransaction($rawTx);

            if ($tx['is_outgoing'] || $tx['amount_in'] === null || $tx['amount_in'] <= 0 || $tx['amount_out'] > 0) {
                continue;
            }

            if (! $this->matchesConfiguredAccount($cfg, $tx['account_number'], $tx['virtual_account'], $tx['sub_account'])) {
                continue;
            }

            $detectedCode = $this->extractOrderCode($tx['code'], $tx['content']);
            if ($detectedCode === null) {
                continue;
            }

            $indexed[$detectedCode][] = $tx;
        }

        return $indexed;
    }

    /**
     * Chọn giao dịch khớp chính xác số tiền của đơn hàng (hoặc ghi nhận giao dịch lệch tiền).
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array{0: ?array<string, mixed>, 1: ?array<string, mixed>}
     */
    protected function selectOrderTransactionMatch(Order $order, array $candidates): array
    {
        $mismatch = null;

        foreach ($candidates as $tx) {
            if ((int) $tx['amount_in'] === $order->amount) {
                return [$tx, null];
            }

            $mismatch = $tx;
        }

        return [null, $mismatch];
    }

    protected function stampOrderCheck(Order $order, string $message): void
    {
        try {
            $order->forceFill([
                'last_sepay_check_at' => now(),
                'last_sepay_check_message' => mb_substr($message, 0, 255),
            ])->save();
        } catch (\Throwable) {
            // Best-effort metadata update
        }
    }

    /**
     * Trích xuất danh sách giao dịch từ response SePay (v1/v2) hoặc TinoPay API.
     *
     * @param  array<string, mixed>  $json
     * @return array<int, array<string, mixed>>
     */
    protected function extractTransactionsArray(array $json): array
    {
        if (isset($json['data']['transactions']) && is_array($json['data']['transactions'])) {
            return $json['data']['transactions'];
        }

        if (isset($json['data']['items']) && is_array($json['data']['items'])) {
            return $json['data']['items'];
        }

        if (isset($json['data']['data']) && is_array($json['data']['data'])) {
            return $json['data']['data'];
        }

        if (isset($json['transactions']) && is_array($json['transactions'])) {
            return $json['transactions'];
        }

        if (isset($json['items']) && is_array($json['items'])) {
            return $json['items'];
        }

        if (isset($json['data']) && is_array($json['data']) && array_is_list($json['data'])) {
            return $json['data'];
        }

        if (array_is_list($json)) {
            return $json;
        }

        return [];
    }

    /**
     * Chuẩn hóa một bản ghi giao dịch từ SePay (v1/v2) hoặc TinoPay API.
     *
     * @param  array<string, mixed>  $raw
     * @return array{
     *     provider_transaction_id: ?string,
     *     reference_number: ?string,
     *     account_number: string,
     *     virtual_account: string,
     *     sub_account: string,
     *     bank_brand_name: string,
     *     transaction_date: ?string,
     *     is_outgoing: bool,
     *     amount_in: ?int,
     *     amount_out: float,
     *     code: ?string,
     *     content: string,
     *     raw: array<string, mixed>
     * }
     */
    protected function normalizeApiTransaction(array $raw): array
    {
        $txId = $this->normalizeString($raw['transaction_id'] ?? $raw['transactionId'] ?? $raw['id'] ?? null);
        $reference = $this->normalizeString($raw['reference_number'] ?? $raw['referenceCode'] ?? $raw['reference_code'] ?? null);
        $providerTransId = $txId !== '' ? $txId : ($reference !== '' ? $reference : null);

        $transferType = strtolower($this->normalizeString($raw['transfer_type'] ?? $raw['transferType'] ?? $raw['type'] ?? null));
        $isOutgoing = in_array($transferType, ['out', 'debit', 'withdraw'], true);

        $genericAmount = $raw['transferAmount'] ?? $raw['transfer_amount'] ?? $raw['amount'] ?? null;
        $rawAmountIn = $raw['amount_in'] ?? (! $isOutgoing ? $genericAmount : null);
        $rawAmountOut = $raw['amount_out'] ?? ($isOutgoing ? ($genericAmount ?? 0) : 0);

        $virtualAccount = $this->normalizeString(
            $raw['virtualAccount'] ?? $raw['virtual_account'] ?? $raw['va'] ?? $raw['va_number'] ?? null
        );
        $subAccount = $this->normalizeString($raw['sub_account'] ?? $raw['subAccount'] ?? $virtualAccount);

        return [
            'provider_transaction_id' => $providerTransId,
            'reference_number' => $reference !== '' ? $reference : null,
            'account_number' => $this->normalizeString($raw['account_number'] ?? $raw['accountNumber'] ?? null),
            'virtual_account' => $virtualAccount,
            'sub_account' => $subAccount,
            'bank_brand_name' => $this->normalizeString($raw['bank_brand_name'] ?? $raw['gateway'] ?? $raw['bank_code'] ?? null),
            'transaction_date' => $this->normalizeString($raw['transaction_date'] ?? $raw['transactionDate'] ?? $raw['created_at'] ?? null) ?: null,
            'is_outgoing' => $isOutgoing,
            'amount_in' => $this->parseApiAmountVnd($rawAmountIn),
            'amount_out' => is_numeric($rawAmountOut) ? (float) $rawAmountOut : 0.0,
            'code' => $this->normalizeString($raw['code'] ?? $raw['payment_code'] ?? null) ?: null,
            'content' => $this->normalizeString($raw['transaction_content'] ?? $raw['content'] ?? $raw['description'] ?? null),
            'raw' => $raw,
        ];
    }
}
