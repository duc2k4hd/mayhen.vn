<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Client\SitemapController;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\AuditLogger;
use App\Services\CsvSanitizerService;
use App\Services\MediaLibraryService;
use App\Services\Payments\TinoPayGatewayService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    /**
     * Path to local banking configuration file.
     */
    protected string $bankingConfigPath;

    public function __construct()
    {
        $this->bankingConfigPath = storage_path('app/settings/banking.json');
    }

    /**
     * Display service plans management.
     */
    public function plans(): View
    {
        $plans = Plan::query()
            ->withCount('orders')
            ->withSum(['orders as paid_revenue' => function ($q) {
                $q->where('status', 'paid');
            }], 'amount')
            ->orderBy('price')
            ->get();

        return view('admin.pages.settings.plans.index', [
            'plans' => $plans,
        ]);
    }

    /**
     * Show the form for editing the specified plan.
     */
    public function editPlan(int $id): View
    {
        $plan = Plan::findOrFail($id);

        $availableFeatures = [
            'Nhạc nền đám cưới độc quyền',
            'Sổ lưu bút & Lời chúc mừng',
            'Xác nhận tham dự RSVP thời gian thực',
            'Bản đồ chỉ đường Google Maps & Apple Maps',
            'Album ảnh cưới chất lượng cao (10 ảnh)',
            'Mã VietQR mừng cưới thông minh',
            'Đếm ngược ngày cưới & Lịch sự kiện',
            'Không giới hạn lượt truy cập thiệp',
            'Tùy biến phong cách & Phông chữ tự do',
        ];

        return view('admin.pages.settings.plans.edit', [
            'plan' => $plan,
            'availableFeatures' => $availableFeatures,
        ]);
    }

    /**
     * Update the specified plan in storage.
     */
    public function updatePlan(Request $request, int $id): RedirectResponse
    {
        $plan = Plan::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'max_invitations' => ['required', 'integer', 'min:1'],
            'features' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $plan->update([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'duration_days' => $validated['duration_days'],
            'max_invitations' => $validated['max_invitations'],
            'features' => $validated['features'] ?? [],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogger::log(
            'update_plan',
            'Plan',
            $plan->id,
            "Cập nhật thông tin gói cước \"{$plan->name}\" (Giá: ".number_format($plan->price, 0, ',', '.').'đ)',
            ['plan_id' => $plan->id, 'price' => $plan->price, 'duration_days' => $plan->duration_days]
        );

        return redirect()->route('admin.settings.plans')
            ->with('success', "Đã cập nhật thông tin gói dịch vụ \"{$plan->name}\" thành công.");
    }

    /**
     * Toggle active status of a service plan.
     */
    public function togglePlanActive(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $plan = Plan::findOrFail($id);
        $plan->update(['is_active' => ! $plan->is_active]);

        $message = $plan->is_active
            ? "Gói dịch vụ \"{$plan->name}\" đã được kích hoạt mở bán."
            : "Gói dịch vụ \"{$plan->name}\" đã được tạm dừng mở bán.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $plan->is_active,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Display dual bank transfer, VietQR, SePay & TinoPay gateway settings.
     */
    public function banking(TinoPayGatewayService $tinoPayGateway): View
    {
        $dualSettings = $tinoPayGateway->getDualGatewaySettings();
        $activeGateway = $dualSettings['active_gateway'];
        $supportedBanks = config('banks.supported', []);

        return view('admin.pages.settings.banking', [
            'dualSettings' => $dualSettings,
            'bankingConfig' => $dualSettings[$activeGateway],
            'supportedBanks' => $supportedBanks,
            'paymentAvailability' => $tinoPayGateway->getPaymentAvailability(gateway: $activeGateway, runPreflight: false),
            'sepayAvailability' => $tinoPayGateway->getPaymentAvailability(gateway: TinoPayGatewayService::GATEWAY_SEPAY, runPreflight: false),
            'tinopayAvailability' => $tinoPayGateway->getPaymentAvailability(gateway: TinoPayGatewayService::GATEWAY_TINOPAY, runPreflight: false),
        ]);
    }

    /**
     * Update dual SePay & TinoPay settings, active gateway switch, and maintenance/quota guard.
     * Hỗ trợ cả payload song song mới (`active_gateway`, `sepay[...]`, `tinopay[...]`) lẫn payload phẳng cũ để tương thích ngược.
     */
    public function updateBanking(Request $request, TinoPayGatewayService $tinoPayGateway): RedirectResponse
    {
        $existingDual = $tinoPayGateway->getDualGatewaySettings();
        $isLegacyFlatPayload = ! $request->has('active_gateway')
            && ! $request->has('sepay')
            && ! $request->has('tinopay')
            && $request->hasAny(['bank_code', 'bank_account', 'bank_account_name']);

        if ($isLegacyFlatPayload) {
            $flatValidated = $request->validate([
                'bank_code' => ['required', 'string', 'max:50'],
                'bank_name' => ['required', 'string', 'max:150'],
                'bank_account' => ['required', 'string', 'max:50'],
                'virtual_account' => ['nullable', 'string', 'max:50'],
                'bank_account_name' => ['required', 'string', 'max:150'],
                'webhook_secret' => ['nullable', 'string', 'max:255'],
                'api_token' => ['nullable', 'string', 'max:255'],
                'api_base_url' => ['nullable', 'url', 'max:255'],
                'qr_template' => ['nullable', 'string', 'max:50'],
                'monthly_quota' => ['nullable', 'integer', 'min:0', 'max:1000000'],
                'preflight_check' => ['nullable', 'boolean'],
                'maintenance_mode' => ['nullable', 'boolean'],
                'maintenance_message' => ['nullable', 'string', 'max:400'],
            ]);

            $activeGateway = $existingDual['active_gateway'];
            $validated = [
                'active_gateway' => $activeGateway,
                'preflight_check' => $request->has('preflight_check')
                    ? $request->boolean('preflight_check')
                    : (bool) ($existingDual['preflight_check'] ?? true),
                'maintenance_mode' => $request->has('maintenance_mode')
                    ? $request->boolean('maintenance_mode')
                    : (bool) ($existingDual['maintenance_mode'] ?? false),
                'maintenance_message' => $flatValidated['maintenance_message'] ?? ($existingDual['maintenance_message'] ?? ''),
                $activeGateway => $flatValidated,
            ];
            $preflightEnabled = (bool) $validated['preflight_check'];
            $maintenanceEnabled = (bool) $validated['maintenance_mode'];
        } else {
            $validated = $request->validate([
                'active_gateway' => ['required', 'in:sepay,tinopay'],
                'preflight_check' => ['nullable', 'boolean'],
                'maintenance_mode' => ['nullable', 'boolean'],
                'maintenance_message' => ['nullable', 'string', 'max:400'],

                'sepay.bank_code' => ['nullable', 'string', 'max:50'],
                'sepay.bank_name' => ['nullable', 'string', 'max:150'],
                'sepay.bank_account' => ['nullable', 'string', 'max:50'],
                'sepay.bank_account_name' => ['nullable', 'string', 'max:150'],
                'sepay.webhook_secret' => ['nullable', 'string', 'max:255'],
                'sepay.api_token' => ['nullable', 'string', 'max:255'],
                'sepay.api_base_url' => ['nullable', 'url', 'max:255'],
                'sepay.qr_template' => ['nullable', 'string', 'max:50'],
                'sepay.monthly_quota' => ['nullable', 'integer', 'min:0', 'max:1000000'],

                'tinopay.bank_code' => ['nullable', 'string', 'max:50'],
                'tinopay.bank_name' => ['nullable', 'string', 'max:150'],
                'tinopay.bank_account' => ['nullable', 'string', 'max:50'],
                'tinopay.virtual_account' => ['nullable', 'string', 'max:50'],
                'tinopay.bank_account_name' => ['nullable', 'string', 'max:150'],
                'tinopay.shop_name' => ['nullable', 'string', 'max:180'],
                'tinopay.webhook_secret' => ['nullable', 'string', 'max:255'],
                'tinopay.api_token' => ['nullable', 'string', 'max:255'],
                'tinopay.api_base_url' => ['nullable', 'url', 'max:255'],
                'tinopay.qr_template' => ['nullable', 'string', 'max:50'],
                'tinopay.monthly_quota' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            ]);

            $activeGateway = $validated['active_gateway'];
            $preflightEnabled = $request->boolean('preflight_check');
            $maintenanceEnabled = $request->boolean('maintenance_mode');
        }

        $sepayIn = (array) ($validated['sepay'] ?? []);
        $tinoIn = (array) ($validated['tinopay'] ?? []);
        $exSepay = $existingDual['sepay'];
        $exTino = $existingDual['tinopay'];

        $existingRaw = File::exists($this->bankingConfigPath)
            ? (json_decode((string) File::get($this->bankingConfigPath), true) ?: [])
            : [];
        $rawSepay = is_array($existingRaw['sepay'] ?? null) ? $existingRaw['sepay'] : [];
        $rawTino = is_array($existingRaw['tinopay'] ?? null) ? $existingRaw['tinopay'] : [];

        $sepayConfig = [
            'bank_code' => trim((string) ($sepayIn['bank_code'] ?? $exSepay['bank_code'] ?? 'MB')),
            'bank_name' => trim((string) ($sepayIn['bank_name'] ?? $exSepay['bank_name'] ?? 'MB Bank')),
            'bank_account' => trim((string) ($sepayIn['bank_account'] ?? $exSepay['bank_account'] ?? '')),
            'bank_account_name' => trim((string) ($sepayIn['bank_account_name'] ?? $exSepay['bank_account_name'] ?? '')),
            'webhook_secret' => trim((string) ($sepayIn['webhook_secret'] ?? '')) !== ''
                ? trim((string) $sepayIn['webhook_secret'])
                : trim((string) ($rawSepay['webhook_secret'] ?? '')),
            'api_token' => trim((string) ($sepayIn['api_token'] ?? '')) !== ''
                ? trim((string) $sepayIn['api_token'])
                : trim((string) ($rawSepay['api_token'] ?? '')),
            'api_base_url' => rtrim(trim((string) ($sepayIn['api_base_url'] ?? $exSepay['api_base_url'] ?? '')) ?: TinoPayGatewayService::DEFAULT_SEPAY_API_BASE_URL, '/'),
            'qr_template' => trim((string) ($sepayIn['qr_template'] ?? $exSepay['qr_template'] ?? '')) ?: 'compact2',
            'monthly_quota' => max(0, (int) ($sepayIn['monthly_quota'] ?? $exSepay['monthly_quota'] ?? 0)),
        ];

        $tinopayConfig = [
            'bank_code' => trim((string) ($tinoIn['bank_code'] ?? $exTino['bank_code'] ?? 'BIDV')),
            'bank_name' => trim((string) ($tinoIn['bank_name'] ?? $exTino['bank_name'] ?? 'BIDV')),
            'bank_account' => trim((string) ($tinoIn['bank_account'] ?? $exTino['bank_account'] ?? '')),
            'virtual_account' => trim((string) ($tinoIn['virtual_account'] ?? $exTino['virtual_account'] ?? '')),
            'bank_account_name' => trim((string) ($tinoIn['bank_account_name'] ?? $exTino['bank_account_name'] ?? '')),
            'shop_name' => trim((string) ($tinoIn['shop_name'] ?? $exTino['shop_name'] ?? TinoPayGatewayService::DEFAULT_TINOPAY_SHOP_NAME)),
            'webhook_secret' => trim((string) ($tinoIn['webhook_secret'] ?? '')) !== ''
                ? trim((string) $tinoIn['webhook_secret'])
                : trim((string) ($rawTino['webhook_secret'] ?? '')),
            'api_token' => trim((string) ($tinoIn['api_token'] ?? '')) !== ''
                ? trim((string) $tinoIn['api_token'])
                : trim((string) ($rawTino['api_token'] ?? '')),
            'api_base_url' => rtrim(trim((string) ($tinoIn['api_base_url'] ?? $exTino['api_base_url'] ?? '')) ?: TinoPayGatewayService::DEFAULT_TINOPAY_API_BASE_URL, '/'),
            'qr_template' => $tinoPayGateway->normalizeTinoPayQrTemplate((string) ($tinoIn['qr_template'] ?? $exTino['qr_template'] ?? 'compact')),
            'monthly_quota' => max(0, (int) ($tinoIn['monthly_quota'] ?? $exTino['monthly_quota'] ?? 0)),
        ];

        $activeProfile = $activeGateway === TinoPayGatewayService::GATEWAY_TINOPAY ? $tinopayConfig : $sepayConfig;

        $payload = [
            'active_gateway' => $activeGateway,
            'preflight_check' => $preflightEnabled,
            'maintenance_mode' => $maintenanceEnabled,
            'maintenance_message' => trim((string) ($validated['maintenance_message'] ?? '')),
            'bank_code' => $activeProfile['bank_code'],
            'bank_name' => $activeProfile['bank_name'],
            'bank_account' => $activeProfile['bank_account'],
            'virtual_account' => (string) ($activeProfile['virtual_account'] ?? ''),
            'bank_account_name' => $activeProfile['bank_account_name'],
            'qr_template' => $activeProfile['qr_template'],
            'sepay' => $sepayConfig,
            'tinopay' => $tinopayConfig,
        ];

        $dir = dirname($this->bankingConfigPath);
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        File::put(
            $this->bankingConfigPath,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        $tinoPayGateway->clearQuotaCircuitBreaker($request->user());
        $gwLabel = $tinoPayGateway->getGatewayLabel($activeGateway);

        AuditLogger::log(
            'update_banking',
            'Banking',
            'gateway',
            "Cập nhật cấu hình thanh toán đa cổng (đang chọn: {$gwLabel}, preflight: ".($payload['preflight_check'] ? 'BẬT' : 'TẮT').', bảo trì thủ công: '.($payload['maintenance_mode'] ? 'BẬT' : 'TẮT').')',
            [
                'active_gateway' => $activeGateway,
                'preflight_check' => $payload['preflight_check'],
                'maintenance_mode' => $payload['maintenance_mode'],
                'sepay_quota' => $payload['sepay']['monthly_quota'],
                'tinopay_quota' => $payload['tinopay']['monthly_quota'],
                'tinopay_va' => $payload['tinopay']['virtual_account'],
            ]
        );

        return back()->with('success', "Đã lưu cấu hình 2 cổng SePay & TinoPay. Cổng đang hoạt động: {$gwLabel}.");
    }

    /**
     * Kiểm tra kết nối trực tiếp tới TinoPay API (GET /api/transactions với Bearer Token).
     */
    public function testTinoPayApi(TinoPayGatewayService $tinoPayGateway): RedirectResponse
    {
        $result = $tinoPayGateway->testApiConnection(TinoPayGatewayService::GATEWAY_TINOPAY);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Kiểm tra kết nối trực tiếp tới SePay User API (v2/v1).
     */
    public function testSepayApi(TinoPayGatewayService $tinoPayGateway): RedirectResponse
    {
        $result = $tinoPayGateway->testApiConnection(TinoPayGatewayService::GATEWAY_SEPAY);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Gỡ cờ tự động bảo trì thanh toán (cho 1 cổng hoặc cả 2 cổng).
     */
    public function resetPaymentMaintenance(Request $request, TinoPayGatewayService $tinoPayGateway): RedirectResponse
    {
        $targetGateway = $request->input('gateway');
        $resolved = is_string($targetGateway) && in_array($targetGateway, TinoPayGatewayService::SUPPORTED_GATEWAYS, true)
            ? $targetGateway
            : null;

        $tinoPayGateway->clearQuotaCircuitBreaker($request->user(), $resolved);

        return back()->with('success', 'Đã gỡ trạng thái Thanh toán tạm thời bảo trì và làm mới bộ đếm sức khỏe cổng thanh toán.');
    }

    /**
     * Inspect public asset storage usage and metrics.
     */
    public function storageInspector(): View
    {
        $allFiles = MediaLibraryService::scanPublicFiles();

        $totalBytes = 0;
        $categoryStats = [
            'weddings' => ['count' => 0, 'bytes' => 0],
            'client' => ['count' => 0, 'bytes' => 0],
            'admin' => ['count' => 0, 'bytes' => 0],
            'other' => ['count' => 0, 'bytes' => 0],
        ];

        $recentFiles = [];

        foreach ($allFiles as $entry) {
            $file = $entry['path'];
            $size = $entry['size'];
            $totalBytes += $size;

            if (str_starts_with($file, 'weddings/')) {
                $categoryStats['weddings']['count']++;
                $categoryStats['weddings']['bytes'] += $size;
            } elseif (str_starts_with($file, 'client/')) {
                $categoryStats['client']['count']++;
                $categoryStats['client']['bytes'] += $size;
            } elseif (str_starts_with($file, 'admin/')) {
                $categoryStats['admin']['count']++;
                $categoryStats['admin']['bytes'] += $size;
            } else {
                $categoryStats['other']['count']++;
                $categoryStats['other']['bytes'] += $size;
            }

            // Keep track of recent files
            if (count($recentFiles) < 20) {
                $recentFiles[] = [
                    'path' => $file,
                    'size' => $size,
                    'url' => asset('storage/'.$file),
                    'last_modified' => $entry['last_modified'],
                ];
            }
        }

        // Sort recent files by modified time desc
        usort($recentFiles, function ($a, $b) {
            return $b['last_modified'] <=> $a['last_modified'];
        });

        return view('admin.pages.settings.storage', [
            'totalFiles' => count($allFiles),
            'totalBytes' => $totalBytes,
            'categoryStats' => $categoryStats,
            'recentFiles' => $recentFiles,
        ]);
    }

    /**
     * Get active banking configuration delegated to TinoPayGatewayService.
     *
     * @return array<string, mixed>
     */
    protected function getBankingConfig(): array
    {
        return app(TinoPayGatewayService::class)->getConfig();
    }

    /**
     * Display centralized administrative audit logs.
     */
    public function auditLogs(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $action = $request->input('action');

        $logs = AuditLogger::getRecentLogs(100, $action ?: null, $search ?: null);

        $availableActions = [
            'approve_order' => 'Duyệt Đơn Hàng',
            'sepay_api_reconcile_order' => 'Đối Soát Tự Động SePay API',
            'plan_expired_downgrade' => 'Tự Động Gỡ Gói Hết Hạn (Cron)',
            'cancel_order' => 'Hủy Đơn Hàng',
            'lock_invitation' => 'Khóa Thiệp Cưới',
            'unlock_invitation' => 'Mở Khóa Thiệp Cưới',
            'toggle_publish' => 'Bật/Ẩn Thiệp',
            'extend_invitation' => 'Gia Hạn Thiệp',
            'migrate_template' => 'Đổi Mẫu Thiệp',
            'change_user_role' => 'Phân Quyền User',
            'reset_user_password' => 'Đặt Lại Mật Khẩu',
            'scan_templates' => 'Quét Mẫu Mới',
            'update_template' => 'Cập Nhật Mẫu Thiệp',
            'toggle_template_active' => 'Bật/Tắt Mẫu Thiệp',
            'toggle_template_featured' => 'Ghim Mẫu Nổi Bật',
            'toggle_wish_approval' => 'Duyệt/Ẩn Lời Chúc',
            'delete_wish' => 'Xóa Lời Chúc',
            'update_plan' => 'Cập Nhật Gói Cước',
            'update_banking' => 'Cập Nhật Ngân Hàng',
        ];

        return view('admin.pages.settings.audit_logs', [
            'logs' => $logs,
            'currentSearch' => $search,
            'currentAction' => $action,
            'availableActions' => $availableActions,
        ]);
    }

    /**
     * Export administrative audit logs as UTF-8 BOM CSV.
     */
    public function exportAuditLogs(Request $request): StreamedResponse
    {
        $search = trim((string) $request->input('q', ''));
        $action = $request->input('action');

        $logs = AuditLogger::getRecentLogs(2000, $action ?: null, $search ?: null);
        $filename = 'nhat-ky-quan-tri-mayhen-'.now()->format('Ymd-His').'.csv';

        $availableActions = [
            'approve_order' => 'Duyệt Đơn Hàng',
            'sepay_api_reconcile_order' => 'Đối Soát Tự Động SePay API',
            'plan_expired_downgrade' => 'Tự Động Gỡ Gói Hết Hạn (Cron)',
            'cancel_order' => 'Hủy Đơn Hàng',
            'lock_invitation' => 'Khóa Thiệp Cưới',
            'unlock_invitation' => 'Mở Khóa Thiệp Cưới',
            'toggle_publish' => 'Bật/Ẩn Thiệp',
            'extend_invitation' => 'Gia Hạn Thiệp',
            'migrate_template' => 'Đổi Mẫu Thiệp',
            'change_user_role' => 'Phân Quyền User',
            'reset_user_password' => 'Đặt Lại Mật Khẩu',
            'scan_templates' => 'Quét Mẫu Mới',
            'update_template' => 'Cập Nhật Mẫu Thiệp',
            'toggle_template_active' => 'Bật/Tắt Mẫu Thiệp',
            'toggle_template_featured' => 'Ghim Mẫu Nổi Bật',
            'toggle_wish_approval' => 'Duyệt/Ẩn Lời Chúc',
            'delete_wish' => 'Xóa Lời Chúc',
            'update_plan' => 'Cập Nhật Gói Cước',
            'update_banking' => 'Cập Nhật Ngân Hàng',
        ];

        return response()->streamDownload(function () use ($logs, $availableActions) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'STT',
                'Thời Gian',
                'Quản Trị Viên',
                'Email',
                'Hành Động',
                'Đối Tượng Tác Động',
                'Mã Đối Tượng',
                'Nội Dung Chi Tiết',
                'Địa Chỉ IP',
            ]);

            $index = 1;
            foreach ($logs as $log) {
                $actionLabel = $availableActions[$log['action'] ?? ''] ?? ($log['action'] ?? 'Thao tác');
                $time = isset($log['timestamp']) ? Carbon::parse($log['timestamp'])->format('d/m/Y H:i:s') : 'N/A';

                fputcsv($handle, CsvSanitizerService::row([
                    $index++,
                    $time,
                    $log['admin_name'] ?? 'System',
                    $log['admin_email'] ?? 'N/A',
                    $actionLabel,
                    $log['target_type'] ?? 'Hệ thống',
                    $log['target_id'] ?? '',
                    $log['description'] ?? '',
                    $log['ip'] ?? '',
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Màn hình thanh tra SEO, Sitemap XML & Trạng thái index (Wave 06 - ADM-A17).
     */
    public function seoInspector(): View
    {
        $hasSitemapCache = Cache::has('mayhen_sitemap_index_xml') || Cache::has('mayhen_sitemap_xml');
        $sitemapUrl = url('/sitemap.xml');
        $subSitemaps = [
            'pages' => url('/sitemap-pages.xml'),
            'blog' => url('/sitemap-blog.xml'),
            'docs' => url('/sitemap-docs.xml'),
            'tarot' => url('/sitemap-tarot.xml'),
        ];
        $robotsUrl = url('/robots.txt');

        return view('admin.pages.settings.seo', compact('hasSitemapCache', 'sitemapUrl', 'subSitemaps', 'robotsUrl'));
    }

    /**
     * Xóa cache Sitemap XML để crawler nhận diện ngay các thay đổi mới nhất.
     */
    public function clearSitemapCache(): RedirectResponse
    {
        SitemapController::clearCache();

        AuditLogger::log(
            'seo_sitemap_cache_cleared',
            'System',
            0,
            'Xóa bộ nhớ đệm (Cache) XML Sitemap toàn hệ thống'
        );

        return back()->with('success', 'Đã xóa bộ nhớ đệm Sitemap XML thành công. File sitemap.xml sẽ được tự động tạo mới vào lượt truy cập tiếp theo.');
    }
}
