<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PalmistryAbuseFlag;
use App\Models\PalmistryAiLog;
use App\Models\PalmistryAuditLog;
use App\Models\PalmistryModelConfig;
use App\Models\PalmistryPromptVersion;
use App\Models\PalmistryQualityCheck;
use App\Models\PalmistryReport;
use App\Models\PalmistryRequest;
use App\Models\PalmistryRule;
use App\Models\PalmistrySource;
use App\Services\Palmistry\PalmistryAiGatewayService;
use App\Services\Palmistry\PalmistrySettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class AdminPalmistryController extends Controller
{
    public function __construct(
        protected PalmistrySettingsService $settings,
        protected PalmistryAiGatewayService $aiGateway
    ) {}

    public function index(Request $request): View
    {
        $activeTab = (string) $request->query('tab', 'overview');

        $totalRequests = PalmistryRequest::query()->count();
        $completedCount = PalmistryRequest::query()->where('status', 'COMPLETED')->count();
        $rejectedCount = PalmistryRequest::query()->where('status', 'REJECTED')->count();
        $failedCount = PalmistryRequest::query()->where('status', 'FAILED')->count();
        $reusedCount = PalmistryRequest::query()->whereNotNull('reused_from_request_id')->count();

        $qcBlur = PalmistryQualityCheck::query()->where('result', 'REJECT')->whereJsonContains('reason_codes', 'BLUR')->count();
        $qcLowLight = PalmistryQualityCheck::query()->where('result', 'REJECT')->whereJsonContains('reason_codes', 'LOW_LIGHT')->count();

        $aiStats = PalmistryAiLog::query()
            ->selectRaw('stage, status, COUNT(*) as total, COALESCE(AVG(latency_ms), 0) as avg_ms, COALESCE(SUM(input_tokens + output_tokens), 0) as total_tokens, COALESCE(SUM(estimated_cost), 0) as total_cost')
            ->groupBy('stage', 'status')
            ->get();

        $metrics = [
            'total_requests' => $totalRequests,
            'completed' => $completedCount,
            'rejected' => $rejectedCount,
            'failed' => $failedCount,
            'reused' => $reusedCount,
            'completion_rate' => $totalRequests > 0 ? round(($completedCount / $totalRequests) * 100, 1) : 0.0,
            'reuse_rate' => $completedCount > 0 ? round(($reusedCount / $completedCount) * 100, 1) : 0.0,
            'blur_rejects' => $qcBlur,
            'low_light_rejects' => $qcLowLight,
            'open_abuse_flags' => PalmistryAbuseFlag::query()->where('review_status', 'OPEN')->count(),
            'total_reports' => PalmistryReport::query()->count(),
            'total_tokens' => (int) $aiStats->sum('total_tokens'),
            'total_cost_usd' => round((float) $aiStats->sum('total_cost'), 4),
            'ai_vision_errors' => (int) $aiStats->where('stage', 'VISION')->where('status', 'FAILED')->sum('total'),
            'ai_interp_errors' => (int) $aiStats->where('stage', 'INTERPRETATION')->where('status', 'FAILED')->sum('total'),
            'avg_latency_ms' => (int) round((float) $aiStats->avg('avg_ms')),
        ];

        $recentRequests = PalmistryRequest::query()
            ->with([
                'user',
                'image',
                'latestReport',
                'aiLogs' => fn ($q) => $q->latest('id'),
                'visionResults' => fn ($q) => $q->latest('id'),
            ])
            ->latest('id')
            ->limit(40)
            ->get();

        $abuseFlags = PalmistryAbuseFlag::query()
            ->with(['user', 'request.image', 'reviewer'])
            ->latest('id')
            ->limit(40)
            ->get();

        $visionConfig = $this->settings->activeModelConfig('vision');
        $interpConfig = $this->settings->activeModelConfig('interpretation');
        $promptVersions = PalmistryPromptVersion::query()->orderBy('prompt_key')->orderByDesc('version')->get();
        $sources = PalmistrySource::query()->orderBy('source_key')->get();
        $rules = PalmistryRule::query()->with('source')->orderBy('feature_type')->orderBy('rule_key')->get();
        $aiLogs = PalmistryAiLog::query()->latest('id')->limit(50)->get();
        $auditLogs = PalmistryAuditLog::query()->with('actor')->latest('id')->limit(50)->get();

        return view('admin.pages.palmistry.index', [
            'activeTab' => $activeTab,
            'metrics' => $metrics,
            'allSettings' => $this->settings->all(),
            'recentRequests' => $recentRequests,
            'abuseFlags' => $abuseFlags,
            'visionConfig' => $visionConfig,
            'interpConfig' => $interpConfig,
            'promptVersions' => $promptVersions,
            'sources' => $sources,
            'rules' => $rules,
            'aiLogs' => $aiLogs,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'free_access_enabled' => ['nullable', 'boolean'],
            'premium_period_limit' => ['required', 'integer', 'min:0', 'max:50'],
            'plus_daily_limit' => ['required', 'integer', 'min:0', 'max:100'],
            'plus_cooldown_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'pro_daily_limit' => ['required', 'integer', 'min:0', 'max:200'],
            'pro_cooldown_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'max_attempts_per_hour' => ['required', 'integer', 'min:3', 'max:200'],
            'daily_cost_limit_usd' => ['required', 'numeric', 'min:1', 'max:10000'],
            'retention_quarantine_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'retention_rejected_days' => ['required', 'integer', 'min:1', 'max:60'],
            'retention_accepted_days' => ['required', 'integer', 'min:7', 'max:730'],
            'blur_laplacian_min' => ['required', 'numeric', 'min:1', 'max:200'],
            'global_kill_switch' => ['nullable', 'boolean'],
            'execution_mode' => ['required', 'in:sync,queue'],
        ]);

        $actorId = $request->user()?->id;
        $types = [
            'free_access_enabled' => 'boolean',
            'global_kill_switch' => 'boolean',
            'blur_laplacian_min' => 'float',
            'daily_cost_limit_usd' => 'float',
            'execution_mode' => 'string',
        ];

        foreach ($validated as $key => $val) {
            $type = $types[$key] ?? 'integer';
            $this->settings->set($key, $val, $type, $actorId);
        }

        // Handle unchecked checkboxes
        $this->settings->set('free_access_enabled', $request->boolean('free_access_enabled'), 'boolean', $actorId);
        $this->settings->set('global_kill_switch', $request->boolean('global_kill_switch'), 'boolean', $actorId);

        return redirect()->route('admin.palmistry.index', ['tab' => 'settings'])
            ->with('success', 'Đã lưu cấu hình gói, hạn mức và bảo mật Xem Chỉ Tay.');
    }

    public function updateModelConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:vision,interpretation'],
            'model_alias' => ['required', 'string', 'max:140'],
            'timeout' => ['required', 'integer', 'min:15', 'max:500'],
            'max_tokens' => ['required', 'integer', 'min:400', 'max:20000'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:1'],
            'seed' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'retry_count' => ['required', 'integer', 'min:0', 'max:1'],
            'structured_output_mode' => ['required', 'in:json_object,prompt_only'],
        ]);

        $role = $validated['role'];
        $latestVer = (int) PalmistryModelConfig::query()->where('role', $role)->max('version');

        PalmistryModelConfig::query()
            ->where('role', $role)
            ->where('status', 'ACTIVE')
            ->update(['status' => 'ARCHIVED']);

        $newCfg = PalmistryModelConfig::query()->create([
            'role' => $role,
            'provider' => 'ninerouter',
            'model_alias' => trim($validated['model_alias']),
            'config_json' => [
                'connect_timeout' => 15,
                'timeout' => (int) $validated['timeout'],
                'max_tokens' => (int) $validated['max_tokens'],
                'temperature' => (float) $validated['temperature'],
                'seed' => $validated['seed'] !== null ? (int) $validated['seed'] : null,
                'retry_count' => (int) $validated['retry_count'],
                'retry_delay_ms' => 1200,
                'structured_output_mode' => $validated['structured_output_mode'],
                'schema_version' => '1.0',
            ],
            'version' => $latestVer + 1,
            'status' => 'ACTIVE',
            'updated_by' => $request->user()?->id,
        ]);

        PalmistryAuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => 'model_config.version_activated',
            'target_type' => 'palmistry_model_config',
            'target_id' => (string) $newCfg->id,
            'changed_fields' => ['role' => $role, 'model_alias' => $newCfg->model_alias, 'version' => $newCfg->version],
            'occurred_at' => now(),
        ]);

        return redirect()->route('admin.palmistry.index', ['tab' => 'ai'])
            ->with('success', "Đã tạo và kích hoạt phiên bản cấu hình v{$newCfg->version} cho vai trò {$role}.");
    }

    public function testConnection(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->aiGateway->testProviderConnection(),
        ]);
    }

    public function validateSchemas(): JsonResponse
    {
        $visionPath = resource_path('schemas/palmistry/palm-vision-v1.schema.json');
        $interpPath = resource_path('schemas/palmistry/palm-interpretation-v1.schema.json');

        $visionJson = file_exists($visionPath) ? json_decode((string) file_get_contents($visionPath), true) : null;
        $interpJson = file_exists($interpPath) ? json_decode((string) file_get_contents($interpPath), true) : null;

        return response()->json([
            'success' => is_array($visionJson) && is_array($interpJson),
            'data' => [
                'vision_schema_valid' => is_array($visionJson) && isset($visionJson['properties']['features']),
                'interpretation_schema_valid' => is_array($interpJson) && isset($interpJson['properties']['sections']),
            ],
        ]);
    }

    public function createPromptVersion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'prompt_key' => ['required', 'in:PALM_VISION_SYSTEM_V1,PALM_VISION_USER_V1,PALM_INTERPRETATION_SYSTEM_V1,PALM_INTERPRETATION_USER_V1'],
            'content' => ['required', 'string', 'min:40', 'max:20000'],
        ]);

        $nextVersion = ((int) PalmistryPromptVersion::query()->where('prompt_key', $validated['prompt_key'])->max('version')) + 1;

        $prompt = PalmistryPromptVersion::query()->create([
            'prompt_key' => $validated['prompt_key'],
            'content' => $validated['content'],
            'schema_version' => '1.0',
            'version' => $nextVersion,
            'status' => 'DRAFT',
            'created_by' => $request->user()?->id,
        ]);

        PalmistryAuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => 'prompt.draft_created',
            'target_type' => 'palmistry_prompt_version',
            'target_id' => (string) $prompt->id,
            'changed_fields' => ['prompt_key' => $prompt->prompt_key, 'version' => $prompt->version],
            'occurred_at' => now(),
        ]);

        return redirect()->route('admin.palmistry.index', ['tab' => 'prompts'])
            ->with('success', "Đã tạo bản nháp Prompt {$prompt->prompt_key} v{$prompt->version} (trạng thái DRAFT).");
    }

    public function activatePromptVersion(Request $request, PalmistryPromptVersion $prompt): RedirectResponse
    {
        PalmistryPromptVersion::query()
            ->where('prompt_key', $prompt->prompt_key)
            ->where('status', 'ACTIVE')
            ->update(['status' => 'ARCHIVED']);

        $prompt->update([
            'status' => 'ACTIVE',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        PalmistryAuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => 'prompt.activated',
            'target_type' => 'palmistry_prompt_version',
            'target_id' => (string) $prompt->id,
            'changed_fields' => ['prompt_key' => $prompt->prompt_key, 'version' => $prompt->version],
            'occurred_at' => now(),
        ]);

        return redirect()->route('admin.palmistry.index', ['tab' => 'prompts'])
            ->with('success', "Đã kích hoạt {$prompt->prompt_key} v{$prompt->version}.");
    }

    public function reviewAbuseFlag(Request $request, PalmistryAbuseFlag $flag): RedirectResponse
    {
        $validated = $request->validate([
            'review_status' => ['required', 'in:REVIEWED,DISMISSED,ACTIONED'],
        ]);

        $flag->update([
            'review_status' => $validated['review_status'],
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
        ]);

        PalmistryAuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => 'abuse_flag.reviewed',
            'target_type' => 'palmistry_abuse_flag',
            'target_id' => (string) $flag->id,
            'changed_fields' => ['review_status' => $validated['review_status']],
            'occurred_at' => now(),
        ]);

        return redirect()->route('admin.palmistry.index', ['tab' => 'abuse'])
            ->with('success', 'Đã cập nhật trạng thái kiểm duyệt cảnh báo.');
    }

    public function runPrune(Request $request): RedirectResponse
    {
        Artisan::call('mayhen:prune-palmistry-data');
        $output = trim(Artisan::output());

        PalmistryAuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => 'retention.prune_executed',
            'target_type' => 'palmistry_system',
            'target_id' => 'prune',
            'changed_fields' => ['output' => $output],
            'occurred_at' => now(),
        ]);

        return redirect()->route('admin.palmistry.index', ['tab' => 'settings'])
            ->with('success', $output !== '' ? $output : 'Đã chạy dọn dẹp dữ liệu quá hạn.');
    }
}
