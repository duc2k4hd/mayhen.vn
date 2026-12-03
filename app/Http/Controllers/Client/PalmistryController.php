<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Enums\PalmistryErrorCode;
use App\Enums\PalmistryRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePalmistryAnalysisRequest;
use App\Jobs\ProcessPalmistryAnalysisJob;
use App\Models\PalmistryAiLog;
use App\Models\PalmistryRequest;
use App\Models\PalmistrySource;
use App\Models\PalmistryVisionResult;
use App\Services\Palmistry\PalmistryAccessService;
use App\Services\Palmistry\PalmistryPipelineService;
use App\Services\Palmistry\PalmistryQuotaService;
use App\Services\Palmistry\PalmistryRejectionPenaltyService;
use App\Services\Palmistry\PalmistryRuleEngineService;
use App\Services\Palmistry\PalmistrySeoContentService;
use App\Services\Palmistry\PalmistrySettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PalmistryController extends Controller
{
    public function __construct(
        protected PalmistryAccessService $access,
        protected PalmistryQuotaService $quota,
        protected PalmistryPipelineService $pipeline,
        protected PalmistrySettingsService $settings,
        protected PalmistrySeoContentService $seoContent,
        protected PalmistryRejectionPenaltyService $penalty
    ) {}

    public function index(Request $request): View
    {
        $sources = PalmistrySource::query()
            ->where('review_status', 'APPROVED')
            ->orderBy('source_key')
            ->get();

        $demoPayload = $this->seoContent->getDemoReportPayload();
        $topics = $this->seoContent->getTopicPages();

        return view('client.pages.palmistry.index', [
            'pageMeta' => [
                'title' => 'Xem Chỉ Tay Online & Bói Chỉ Tay Qua Ảnh Bằng AI Miễn Phí',
                'meta_description' => 'Khám phá các đường chỉ tay với Mây Hẹn. Xem kiến thức và bản demo 2D, 3D miễn phí; phân tích ảnh bàn tay cá nhân và luận giải AI dành cho các gói phù hợp.',
                'canonical' => route('palmistry.index'),
            ],
            'sources' => $sources,
            'demoPayload' => $demoPayload,
            'topics' => $topics,
        ]);
    }

    public function topic(string $slug): View
    {
        $topics = $this->seoContent->getTopicPages();
        if (! isset($topics[$slug])) {
            abort(404);
        }

        $sources = PalmistrySource::query()
            ->where('review_status', 'APPROVED')
            ->orderBy('source_key')
            ->get();

        return view('client.pages.palmistry.topic', [
            'topic' => $topics[$slug],
            'allTopics' => $topics,
            'sources' => $sources,
        ]);
    }

    /**
     * Dedicated luxury full-page Palmistry Dossier (/xem-chi-tay/ket-qua/{uuid} — auth + 403 owner isolation + noindex).
     */
    public function showResult(Request $request, string $uuid): Response
    {
        $palmRequest = PalmistryRequest::query()
            ->with(['latestReport', 'canonicalData', 'image'])
            ->where('uuid', $uuid)
            ->first();

        if (! $palmRequest || ! $request->user() || Gate::forUser($request->user())->denies('view', $palmRequest)) {
            abort(403, 'Bạn không có quyền truy cập hồ sơ chỉ tay này.');
        }

        $report = $palmRequest->latestReport;
        if (! $report || $report->validation_status !== 'APPROVED') {
            abort(404, 'Báo cáo chỉ tay chưa sẵn sàng hoặc đã bị xóa.');
        }

        $entitlement = $this->access->getEntitlement($request->user());
        $userProfile = is_array($palmRequest->canonicalData?->data_json['user_profile'] ?? null)
            ? $palmRequest->canonicalData->data_json['user_profile']
            : (is_array($palmRequest->config_snapshot_json['user_profile'] ?? null)
                ? $palmRequest->config_snapshot_json['user_profile']
                : null);

        $payload = [
            'is_demo' => false,
            'uuid' => $palmRequest->uuid,
            'version' => $report->version,
            'report_hash' => $report->report_hash,
            'created_at' => $report->completed_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y · H:i'),
            'handedness' => (string) ($palmRequest->canonicalData?->data_json['handedness'] ?? 'UNKNOWN'),
            'user_profile' => $userProfile,
            'image_url' => route('api.palmistry.image', ['uuid' => $palmRequest->uuid, 'variant' => 'main']),
            'thumbnail_url' => route('api.palmistry.image', ['uuid' => $palmRequest->uuid, 'variant' => 'thumb']),
            'overlay' => $report->overlay_json,
            'mesh_config' => $report->mesh_config_json,
            'display' => $report->display_json,
            'can_export' => $entitlement['can_export'],
        ];

        return response()
            ->view('client.pages.palmistry.result', [
                'palmRequest' => $palmRequest,
                'reportPayload' => $payload,
            ])
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function entitlement(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->isLocked()) {
            $this->forceLogoutLockedSession($request);

            return $this->errorResponse(PalmistryErrorCode::AccountSuspended, [
                'account_banned' => true,
                'redirect_url' => route('login'),
            ]);
        }

        $data = $this->access->getEntitlement($user);

        return response()->json([
            'success' => true,
            'data' => $data,
        ])->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function store(StorePalmistryAnalysisRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->errorResponse(PalmistryErrorCode::PlanRequired);
        }

        if ($user->isLocked()) {
            $this->forceLogoutLockedSession($request);

            return $this->errorResponse(PalmistryErrorCode::AccountSuspended, [
                'account_banned' => true,
                'redirect_url' => route('login'),
            ]);
        }

        // Explicitly reject multi-file upload attempts on the same field
        $rawFile = $request->file('image');
        if (is_array($rawFile) || ! $rawFile) {
            return $this->errorResponse(PalmistryErrorCode::InvalidFile);
        }

        $userProfile = PalmistryRuleEngineService::buildUserProfile(
            (string) $request->validated('gender'),
            (string) $request->validated('dominant_hand'),
            null
        );

        // Exact same-user + same-profile deduplication BEFORE quota/cooldown reservation:
        // Re-uploading an already-completed image with the same profile returns its immutable snapshot with 0 AI calls & 0 quota deducted.
        if (! $this->settings->bool('global_kill_switch', false)) {
            $reusable = $this->pipeline->findCompletedDuplicateByRawUpload(
                $user->id,
                $rawFile,
                (string) $userProfile['profile_signature']
            );
            if ($reusable !== null) {
                return response()->json([
                    'success' => true,
                    'data' => $this->formatStatusPayload($reusable, reused: true),
                ])->header('Cache-Control', 'private, no-store');
            }
        }

        $idempotencyKey = $request->header('X-Idempotency-Key') ?: $request->input('idempotency_key');
        $reservation = $this->quota->reserveAndCreateRequest(
            $user,
            is_string($idempotencyKey) ? $idempotencyKey : null,
            $request->ip(),
            $userProfile
        );

        if (! $reservation['ok'] || ! isset($reservation['request'])) {
            $err = $reservation['error_code'] ?? PalmistryErrorCode::ServiceUnavailable;
            if ($err === PalmistryErrorCode::AccountSuspended || ! empty($reservation['account_banned'])) {
                $this->forceLogoutLockedSession($request);

                return $this->errorResponse(PalmistryErrorCode::AccountSuspended, [
                    'account_banned' => true,
                    'redirect_url' => route('login'),
                ]);
            }

            return $this->errorResponse($err, [
                'entitlement' => $reservation['entitlement'] ?? $this->access->getEntitlement($user),
            ]);
        }

        /** @var PalmistryRequest $palmRequest */
        $palmRequest = $reservation['request'];

        // Idempotent replay: return existing request status without re-uploading or re-calling AI
        if (! empty($reservation['existing'])) {
            return response()->json([
                'success' => true,
                'data' => $this->formatStatusPayload($palmRequest, reused: $palmRequest->reused_from_request_id !== null),
            ])->header('Cache-Control', 'private, no-store');
        }

        $ingest = $this->pipeline->ingestUploadAndCheckDedup($palmRequest, $rawFile);
        if (! $ingest['ok']) {
            $err = $ingest['error_code'] ?? PalmistryErrorCode::InvalidFile;
            $penaltyState = $this->penalty->enforceAfterRejection($user, $palmRequest->id);
            if ($penaltyState['permanently_banned']) {
                $this->forceLogoutLockedSession($request);

                return $this->errorResponse(PalmistryErrorCode::AccountSuspended, [
                    'request_id' => $palmRequest->uuid,
                    'account_banned' => true,
                    'redirect_url' => route('login'),
                ]);
            }

            return $this->errorResponse($err, [
                'request_id' => $palmRequest->uuid,
                'entitlement' => $this->access->getEntitlement($user->fresh() ?? $user),
            ]);
        }

        if (! empty($ingest['reused'])) {
            /** @var PalmistryRequest $existingCompleted */
            $existingCompleted = $ingest['request'];

            return response()->json([
                'success' => true,
                'data' => $this->formatStatusPayload($existingCompleted, reused: true),
            ])->header('Cache-Control', 'private, no-store');
        }

        $executionMode = $this->settings->string('execution_mode', 'sync');
        if ($executionMode === 'queue') {
            ProcessPalmistryAnalysisJob::dispatch($palmRequest->id)->afterCommit();

            return response()->json([
                'success' => true,
                'data' => $this->formatStatusPayload($palmRequest->fresh() ?? $palmRequest),
            ], 202)->header('Cache-Control', 'private, no-store');
        }

        // On PHP-FPM / LiteSpeed (cPanel), flush 202 Accepted immediately and run the AI pipeline after response
        // so Cloudflare/LiteSpeed 60-100s HTTP proxy timeouts never kill long-running Vision + Interpretation calls.
        if (! app()->runningUnitTests() && (function_exists('litespeed_finish_request') || function_exists('fastcgi_finish_request'))) {
            ProcessPalmistryAnalysisJob::dispatchAfterResponse($palmRequest->id);

            return response()->json([
                'success' => true,
                'data' => $this->formatStatusPayload($palmRequest->fresh() ?? $palmRequest),
            ], 202)->header('Cache-Control', 'private, no-store');
        }

        $visionTimeout = (int) ($this->settings->activeModelConfig('vision')?->config_json['timeout'] ?? 75);
        $interpTimeout = (int) ($this->settings->activeModelConfig('interpretation')?->config_json['timeout'] ?? 75);
        @set_time_limit(max(300, min(1100, $visionTimeout + $interpTimeout + 120)));
        $processed = $this->pipeline->process($palmRequest);

        if (in_array($processed->status, [PalmistryRequestStatus::Rejected->value, PalmistryRequestStatus::Failed->value], true)) {
            $err = PalmistryErrorCode::tryFrom((string) $processed->error_code) ?? PalmistryErrorCode::ServiceUnavailable;

            if ($processed->status === PalmistryRequestStatus::Rejected->value) {
                $penaltyState = $this->penalty->enforceAfterRejection($user, $processed->id);
                if ($penaltyState['permanently_banned']) {
                    $this->forceLogoutLockedSession($request);

                    return $this->errorResponse(PalmistryErrorCode::AccountSuspended, [
                        'request_id' => $processed->uuid,
                        'status' => $processed->status,
                        'account_banned' => true,
                        'redirect_url' => route('login'),
                    ]);
                }
            }

            return $this->errorResponse($err, [
                'request_id' => $processed->uuid,
                'status' => $processed->status,
                'entitlement' => $this->access->getEntitlement($user->fresh() ?? $user),
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatStatusPayload($processed),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function status(Request $request, string $uuid): JsonResponse
    {
        $palmRequest = PalmistryRequest::query()->where('uuid', $uuid)->first();
        if (! $palmRequest || ! $request->user() || Gate::forUser($request->user())->denies('view', $palmRequest)) {
            return $this->errorResponse(PalmistryErrorCode::UnauthorizedAccess);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatStatusPayload($palmRequest),
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function report(Request $request, string $uuid): JsonResponse
    {
        $palmRequest = PalmistryRequest::query()
            ->with(['latestReport', 'canonicalData', 'image'])
            ->where('uuid', $uuid)
            ->first();

        if (! $palmRequest || ! $request->user() || Gate::forUser($request->user())->denies('view', $palmRequest)) {
            return $this->errorResponse(PalmistryErrorCode::UnauthorizedAccess);
        }

        $report = $palmRequest->latestReport;
        if (! $report || $report->validation_status !== 'APPROVED') {
            return $this->errorResponse(PalmistryErrorCode::ReportValidationFailed);
        }

        $entitlement = $this->access->getEntitlement($request->user());
        $userProfile = is_array($palmRequest->canonicalData?->data_json['user_profile'] ?? null)
            ? $palmRequest->canonicalData->data_json['user_profile']
            : (is_array($palmRequest->config_snapshot_json['user_profile'] ?? null)
                ? $palmRequest->config_snapshot_json['user_profile']
                : null);

        return response()->json([
            'success' => true,
            'data' => [
                'is_demo' => false,
                'uuid' => $palmRequest->uuid,
                'version' => $report->version,
                'report_hash' => $report->report_hash,
                'created_at' => $report->completed_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
                'handedness' => (string) ($palmRequest->canonicalData?->data_json['handedness'] ?? 'UNKNOWN'),
                'user_profile' => $userProfile,
                'image_url' => route('api.palmistry.image', ['uuid' => $palmRequest->uuid, 'variant' => 'main']),
                'thumbnail_url' => route('api.palmistry.image', ['uuid' => $palmRequest->uuid, 'variant' => 'thumb']),
                'overlay' => $report->overlay_json,
                'mesh_config' => $report->mesh_config_json,
                'display' => $report->display_json,
                'can_export' => $entitlement['can_export'],
            ],
        ])->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function retry(Request $request, string $uuid): JsonResponse
    {
        $palmRequest = PalmistryRequest::query()->with(['canonicalData', 'image'])->where('uuid', $uuid)->first();
        if (! $palmRequest || ! $request->user() || Gate::forUser($request->user())->denies('retry', $palmRequest)) {
            return $this->errorResponse(PalmistryErrorCode::UnauthorizedAccess);
        }

        if ($palmRequest->status !== PalmistryRequestStatus::Failed->value || ! $palmRequest->image) {
            return $this->errorResponse(PalmistryErrorCode::ImageUnsuitable);
        }

        // Re-reserve without double charging only if quota is still available
        $entitlement = $this->access->getEntitlement($request->user());
        if ($entitlement['limit'] <= 0) {
            return $this->errorResponse(PalmistryErrorCode::PlanRequired);
        }
        if ($entitlement['remaining'] <= 0) {
            return $this->errorResponse(PalmistryErrorCode::QuotaExceeded);
        }

        $palmRequest->update([
            'status' => $palmRequest->canonicalData
                ? PalmistryRequestStatus::CanonicalDataLocked->value
                : PalmistryRequestStatus::ImageSanitized->value,
            'error_code' => null,
            'message_key' => 'PALMISTRY_WRITING_REPORT',
        ]);

        if ($palmRequest->quotaReservation) {
            $palmRequest->quotaReservation->update([
                'reservation_status' => 'RESERVED',
                'released_at' => null,
                'reserved_at' => now(),
            ]);
        }

        $this->quota->logAttempt($request->user()->id, $palmRequest->id, 'RETRY', 'PASS', null, $palmRequest->ip_hash);

        @set_time_limit(180);
        $processed = $this->pipeline->process($palmRequest);

        if (in_array($processed->status, [PalmistryRequestStatus::Rejected->value, PalmistryRequestStatus::Failed->value], true)) {
            $err = PalmistryErrorCode::tryFrom((string) $processed->error_code) ?? PalmistryErrorCode::ServiceUnavailable;

            return $this->errorResponse($err, ['request_id' => $processed->uuid]);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatStatusPayload($processed),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = PalmistryRequest::query()
            ->with(['latestReport', 'canonicalData', 'image'])
            ->where('user_id', $user->id)
            ->whereNull('reused_from_request_id')
            ->whereIn('status', [
                PalmistryRequestStatus::Completed->value,
                ...PalmistryRequestStatus::activeStatuses(),
            ])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(static function (PalmistryRequest $req): array {
                $report = $req->latestReport;
                $handedness = (string) ($req->canonicalData?->data_json['handedness'] ?? 'UNKNOWN');

                return [
                    'uuid' => $req->uuid,
                    'status' => $req->status,
                    'error_code' => $req->error_code,
                    'error_message' => $req->error_code ? (PalmistryErrorCode::tryFrom($req->error_code)?->message() ?? null) : null,
                    'handedness' => $handedness,
                    'version' => $report?->version ?? 0,
                    'has_report' => $report !== null && $report->validation_status === 'APPROVED',
                    'result_page_url' => ($report !== null && $report->validation_status === 'APPROVED')
                        ? route('palmistry.result', ['uuid' => $req->uuid])
                        : null,
                    'summary' => $report?->report_json['summary'] ?? null,
                    'thumbnail_url' => $req->image?->thumbnail_path
                        ? route('api.palmistry.image', ['uuid' => $req->uuid, 'variant' => 'thumb'])
                        : null,
                    'created_at' => $req->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => $rows,
            'entitlement' => $this->access->getEntitlement($user),
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        // Users are not permitted to delete created analyses; records & assets are preserved for Admin analytics and quality improvement.
        return $this->errorResponse(PalmistryErrorCode::UnauthorizedAccess, [
            'message' => 'Hồ sơ phân tích được lưu trữ cố định trong tài khoản của bạn và không hỗ trợ tự xóa.',
        ]);
    }

    public function privateImage(Request $request, string $uuid, string $variant): StreamedResponse|JsonResponse
    {
        $palmRequest = PalmistryRequest::query()->with('image')->where('uuid', $uuid)->first();
        if (! $palmRequest || ! $request->user() || Gate::forUser($request->user())->denies('view', $palmRequest)) {
            return $this->errorResponse(PalmistryErrorCode::UnauthorizedAccess);
        }

        $image = $palmRequest->image;
        if (! $image) {
            abort(404);
        }

        $path = $variant === 'thumb'
            ? ($image->thumbnail_path ?: $image->storage_path)
            : ($image->storage_path ?: $image->sanitized_path);

        $disk = Storage::disk($image->storage_disk);
        if (! is_string($path) || $path === '' || ! $disk->exists($path)) {
            abort(404);
        }

        $mime = str_ends_with($path, '.webp') ? 'image/webp' : 'image/jpeg';

        return $disk->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatStatusPayload(PalmistryRequest $req, bool $reused = false): array
    {
        $statusEnum = PalmistryRequestStatus::tryFrom($req->status) ?? PalmistryRequestStatus::Created;
        $errEnum = $req->error_code ? PalmistryErrorCode::tryFrom($req->error_code) : null;
        $message = $errEnum ? $errEnum->message() : $statusEnum->userFriendlyMessage();

        if ($req->status === PalmistryRequestStatus::Failed->value && $errEnum !== null) {
            $message = $this->resolveDetailedFailureMessage($req, $errEnum, $message);
        }

        return [
            'request_id' => $req->uuid,
            'status' => $req->status,
            'stage' => $req->current_stage,
            'message_key' => $req->message_key,
            'message' => $message,
            'reused_snapshot' => $reused,
            'error_code' => $req->error_code,
            'report_url' => $req->status === PalmistryRequestStatus::Completed->value
                ? route('api.palmistry.report', ['uuid' => $req->uuid])
                : null,
            'result_page_url' => $req->status === PalmistryRequestStatus::Completed->value
                ? route('palmistry.result', ['uuid' => $req->uuid])
                : null,
        ];
    }

    protected function resolveDetailedFailureMessage(PalmistryRequest $req, PalmistryErrorCode $errEnum, string $fallback): string
    {
        if (! in_array($errEnum, [
            PalmistryErrorCode::VisionFailed,
            PalmistryErrorCode::InterpretationFailed,
            PalmistryErrorCode::ReportValidationFailed,
        ], true)) {
            return $fallback;
        }

        $aiLog = PalmistryAiLog::query()
            ->where('request_id', $req->id)
            ->where('status', 'FAILED')
            ->latest('id')
            ->first(['error_code', 'model_alias']);

        $detailCode = $aiLog?->error_code ? trim((string) $aiLog->error_code) : '';

        if ($detailCode === '' && $errEnum === PalmistryErrorCode::VisionFailed) {
            $visionRes = PalmistryVisionResult::query()
                ->where('request_id', $req->id)
                ->latest('id')
                ->first(['validation_status', 'validation_errors']);
            if ($visionRes && $visionRes->validation_status === 'INVALID_SCHEMA') {
                $firstErr = is_array($visionRes->validation_errors) && isset($visionRes->validation_errors[0])
                    ? (string) $visionRes->validation_errors[0]
                    : 'INVALID_SCHEMA';
                $detailCode = 'INVALID_SCHEMA:'.$firstErr;
            }
        }

        if ($detailCode === '') {
            return $fallback;
        }

        return match (true) {
            $detailCode === 'PROVIDER_AUTH_ERROR' => 'Kết nối AI bị từ chối xác thực (HTTP 401/403 từ tài khoản 9Router upstream). Vui lòng thử lại hoặc kiểm tra tài khoản trên 9Router.',
            $detailCode === 'PROVIDER_RATE_LIMIT' => 'Máy chủ AI đang quá tải tạm thời (HTTP 429). Vui lòng thử lại sau 15–30 giây.',
            $detailCode === 'PROVIDER_TIMEOUT' => 'AI xử lý quá thời gian cho phép (Timeout). Vui lòng thử lại hoặc tăng Timeout trong Admin.',
            $detailCode === 'PROVIDER_CONNECTION_ERROR' => 'Không thể kết nối tới máy chủ AI 9Router. Vui lòng thử lại sau.',
            $detailCode === 'CIRCUIT_OPEN' => 'Mạch bảo vệ AI đang tạm ngắt 60 giây do nhiều lỗi liên tiếp từ nhà cung cấp. Vui lòng chờ 1 phút rồi thử lại.',
            $detailCode === 'TRUNCATED_RESPONSE' => 'Phản hồi từ AI bị cắt ngắn do vượt giới hạn Max Tokens. Vui lòng thử lại hoặc tăng Max Tokens.',
            $detailCode === 'MODEL_NOT_FOUND' => 'Không tìm thấy model AI đã cấu hình trên 9Router (MODEL_NOT_FOUND).',
            $detailCode === 'PROVIDER_DISABLED' => 'Dịch vụ AI 9Router chưa được kích hoạt hoặc thiếu Base URL.',
            str_starts_with($detailCode, 'INVALID_SCHEMA:') => 'AI trả về sai cấu trúc dữ liệu ảnh ('.$detailCode.'). Vui lòng bấm phân tích lại.',
            default => $fallback.' (Mã chi tiết: '.$detailCode.')',
        };
    }

    protected function forceLogoutLockedSession(Request $request): void
    {
        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function errorResponse(PalmistryErrorCode $code, array $extra = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => array_merge([
                'code' => $code->value,
                'message' => $code->message(),
            ], $extra),
        ], $code->httpStatus())->header('Cache-Control', 'private, no-store');
    }
}
