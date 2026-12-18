<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Enums\PalmistryErrorCode;
use App\Enums\PalmistryRequestStatus;
use App\Models\PalmistryAbuseFlag;
use App\Models\PalmistryCanonicalData;
use App\Models\PalmistryImage;
use App\Models\PalmistryPromptVersion;
use App\Models\PalmistryReport;
use App\Models\PalmistryRequest;
use App\Models\PalmistryVisionResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class PalmistryPipelineService
{
    public function __construct(
        protected PalmistrySettingsService $settings,
        protected PalmistryQuotaService $quota,
        protected PalmistryUploadSecurityService $uploadSecurity,
        protected PalmistryImageQualityService $qualityService,
        protected PalmistryAiGatewayService $aiGateway,
        protected PalmistryVisionValidatorService $visionValidator,
        protected PalmistryCanonicalDataService $canonicalService,
        protected PalmistryRuleEngineService $ruleEngine,
        protected PalmistryKnowledgeCodexService $codexService,
        protected PalmistryFinalSecurityGateService $securityGate
    ) {}

    public function findCompletedDuplicateByRawUpload(int $userId, UploadedFile $file, ?string $profileSignature = null): ?PalmistryRequest
    {
        $realPath = $file->getRealPath();
        if (! is_string($realPath) || $realPath === '' || ! is_readable($realPath)) {
            return null;
        }

        $sha256 = @hash_file('sha256', $realPath);
        if (! is_string($sha256) || $sha256 === '') {
            return null;
        }

        return $this->findCompletedDuplicateForUser($userId, 0, $sha256, null, $profileSignature);
    }

    /**
     * Ingest uploaded image into an already QUOTA_RESERVED request, sanitize it,
     * check same-user deduplication BEFORE any AI call, and run or prepare pipeline execution.
     *
     * @return array{ok: bool, request: PalmistryRequest, reused?: bool, error_code?: PalmistryErrorCode}
     */
    public function ingestUploadAndCheckDedup(PalmistryRequest $request, UploadedFile $file): array
    {
        $this->transition($request, PalmistryRequestStatus::UploadReceived, 'UPLOAD', 'PALMISTRY_CHECKING_IMAGE');

        $sanitized = $this->uploadSecurity->validateAndSanitize($request, $file);
        if (! $sanitized['ok'] || ! isset($sanitized['image'])) {
            $err = $sanitized['error_code'] ?? PalmistryErrorCode::InvalidFile;
            $this->quota->logAttempt($request->user_id, $request->id, 'UPLOAD', 'REJECT', $err->value, $request->ip_hash);
            $this->failOrReject($request, PalmistryRequestStatus::Rejected, $err, releaseQuota: true);

            return ['ok' => false, 'request' => $request->fresh() ?? $request, 'error_code' => $err];
        }

        /** @var PalmistryImage $image */
        $image = $sanitized['image'];
        $this->transition($request, PalmistryRequestStatus::FileValidated, 'SANITIZE', 'PALMISTRY_CHECKING_IMAGE');
        $this->transition($request, PalmistryRequestStatus::ImageSanitized, 'DEDUP', 'PALMISTRY_CHECKING_IMAGE');

        // P0 Consistency & Deduplication: exact sha256 or canonical_pixel_hash match for SAME USER + SAME PROFILE (gender/dominant/captured hand)
        $profileSig = is_array($request->config_snapshot_json ?? null)
            ? (is_string($request->config_snapshot_json['user_profile']['profile_signature'] ?? null)
                ? $request->config_snapshot_json['user_profile']['profile_signature']
                : null)
            : null;
        $duplicateRequest = $this->findCompletedDuplicateForUser($request->user_id, $request->id, $image->sha256, $image->canonical_pixel_hash, $profileSig);
        if ($duplicateRequest !== null) {
            // Release reservation (0 quota consumed!), purge temporary duplicate files, return existing immutable report!
            $this->uploadSecurity->purgeAllFiles($image);
            $image->delete();
            $this->quota->releaseReservation($request, 'REUSED_SNAPSHOT');

            $request->update([
                'reused_from_request_id' => $duplicateRequest->id,
                'status' => PalmistryRequestStatus::Completed->value,
                'current_stage' => 'COMPLETED',
                'message_key' => 'PALMISTRY_REUSED_SNAPSHOT',
                'completed_at' => now(),
            ]);

            return ['ok' => true, 'request' => $duplicateRequest, 'reused' => true];
        }

        return ['ok' => true, 'request' => $request->fresh() ?? $request, 'reused' => false];
    }

    /**
     * Execute full pipeline from IMAGE_SANITIZED (or resume from CANONICAL_DATA_LOCKED on retry).
     */
    public function process(PalmistryRequest $request): PalmistryRequest
    {
        $request->refresh();
        $image = $request->image;

        if (! $image) {
            $this->failOrReject($request, PalmistryRequestStatus::Failed, PalmistryErrorCode::StorageFailed, releaseQuota: true);

            return $request->fresh() ?? $request;
        }

        try {
            $configSnap = is_array($request->config_snapshot_json) ? $request->config_snapshot_json : $this->settings->buildConfigSnapshot();

            // Phase 1: Quality Check + AI 1 Vision + Canonical Data Lock (SKIPPED if Canonical Data is already locked!)
            $canonical = $request->canonicalData;
            $overlayPayload = null;
            $meshConfig = null;

            if (! $canonical) {
                $qcResult = $this->qualityService->evaluate($request, $image);
                if (! $qcResult['ok']) {
                    $err = $qcResult['error_code'] ?? PalmistryErrorCode::ImageBlur;
                    $this->quota->logAttempt($request->user_id, $request->id, 'QUALITY', 'REJECT', $err->value, $request->ip_hash);
                    $this->uploadSecurity->moveToRejectedSafe($image);
                    $this->failOrReject($request, PalmistryRequestStatus::Rejected, $err, releaseQuota: true);

                    return $request->fresh() ?? $request;
                }

                $this->transition($request, PalmistryRequestStatus::QualityChecked, 'VISION', 'PALMISTRY_DETECTING_PALM');
                $this->transition($request, PalmistryRequestStatus::VisionPending, 'VISION', 'PALMISTRY_DETECTING_PALM');

                $visionSysPrompt = $this->resolvePromptContent($configSnap['vision']['system_prompt_id'] ?? null, 'PALM_VISION_SYSTEM_V1');
                $visionUsrPrompt = $this->appendSchemaContract(
                    $this->resolvePromptContent($configSnap['vision']['user_prompt_id'] ?? null, 'PALM_VISION_USER_V1'),
                    'palm-vision-v1.schema.json',
                    'HANDEDNESS ANATOMY RULE (CRITICAL — DO NOT REVERSE): With the palm facing the camera and fingers pointing UP (just like looking at your own palm): if the THUMB is on the LEFT side of the image (and pinky on the right), hand.handedness MUST be "LEFT" (human left palm); if the THUMB is on the RIGHT side of the image (and pinky on the left), hand.handedness MUST be "RIGHT" (human right palm). Only return "UNKNOWN" if thumb position cannot be seen clearly. GEOMETRY PRECISION REQUIREMENTS: For every visible or partial crease (LIFE_LINE, HEAD_LINE, HEART_LINE, FATE_LINE, SUN_LINE, MERCURY_LINE, RELATIONSHIP_LINE), trace 8 to 14 accurate ordered points (x, y in [0..1] relative to the full image width/height, top-left origin) sitting DIRECTLY ON TOP OF the actual dark palmar furrow curve in the photo (follow natural curvature faithfully, never approximate a curved crease with only 2-3 straight points). Also provide accurate tight palm_bbox [x, y, width, height] around the palm region only. Output MUST strictly conform to the following JSON Schema (exact top-level keys: schema_version, decision, reason_codes, image_assessment, hand, features; no additional properties; no prose outside JSON):'
                );

                $visionCall = $this->aiGateway->callVisionAnalyst($request, $image, $visionSysPrompt, $visionUsrPrompt, $configSnap['vision'] ?? []);

                if (! $visionCall['ok'] || ! is_array($visionCall['decoded'])) {
                    $this->quota->logAttempt($request->user_id, $request->id, 'VISION', 'FAILED', $visionCall['error_code'], $request->ip_hash);
                    $this->failOrReject($request, PalmistryRequestStatus::Failed, PalmistryErrorCode::VisionFailed, releaseQuota: true);

                    return $request->fresh() ?? $request;
                }

                $this->transition($request, PalmistryRequestStatus::VisionCompleted, 'VISION_VALIDATE', 'PALMISTRY_DETECTING_CREASES');

                $validation = $this->visionValidator->validate($visionCall['decoded']);

                PalmistryVisionResult::query()->create([
                    'request_id' => $request->id,
                    'model_config_id' => $configSnap['vision']['config_id'] ?? null,
                    'prompt_version' => (string) ($configSnap['vision']['system_prompt_version'] ?? 'PALM_VISION_SYSTEM_V1@v1'),
                    'schema_version' => (string) ($configSnap['vision']['schema_version'] ?? '1.0'),
                    'decision' => (string) ($visionCall['decoded']['decision'] ?? 'REJECT'),
                    'validated_output' => $validation['sanitized'],
                    'validation_status' => $validation['validation_status'],
                    'validation_errors' => $validation['errors'],
                ]);

                if (! empty($validation['abuse_category'])) {
                    PalmistryAbuseFlag::query()->create([
                        'request_id' => $request->id,
                        'user_id' => $request->user_id,
                        'category' => $validation['abuse_category'],
                        'severity' => $validation['abuse_category'] === 'PROMPT_INJECTION_IMAGE' ? 'HIGH' : 'MEDIUM',
                        'details_json' => ['errors' => $validation['errors']],
                        'review_status' => 'OPEN',
                    ]);
                }

                if (! $validation['accepted'] || ! is_array($validation['sanitized'])) {
                    $err = $validation['error_code'] ?? PalmistryErrorCode::ImageUnsuitable;
                    $this->quota->logAttempt($request->user_id, $request->id, 'VISION', 'REJECT', $err->value, $request->ip_hash);
                    $this->uploadSecurity->moveToRejectedSafe($image);
                    $this->failOrReject($request, PalmistryRequestStatus::Rejected, $err, releaseQuota: true);

                    return $request->fresh() ?? $request;
                }

                $this->transition($request, PalmistryRequestStatus::VisionValidated, 'GEOMETRY', 'PALMISTRY_BUILDING_MAP');
                $this->transition($request, PalmistryRequestStatus::GeometryValidated, 'CANONICAL', 'PALMISTRY_BUILDING_MAP');

                $built = $this->canonicalService->buildAndLock($request, $image, $validation['sanitized'], $qcResult['metrics']);
                $canonical = $built['canonical'];
                $overlayPayload = $built['overlay'];
                $meshConfig = $built['mesh_config'];

                $this->transition($request, PalmistryRequestStatus::CanonicalDataLocked, 'INTERPRETATION', 'PALMISTRY_WRITING_REPORT');
            } else {
                // Rebuild overlay/mesh from locked canonical data when retrying AI 2 only
                $overlayPayload = $this->rebuildOverlayFromCanonical($canonical, $image);
                $meshConfig = $this->rebuildMeshFromOverlay($overlayPayload, $canonical);
            }

            // Phase 2: Rule Engine + Zero-Token Codex Matcher + AI 2 Interpretation Writer + 15-Layer Final Security Gate
            $this->transition($request, PalmistryRequestStatus::InterpretationPending, 'INTERPRETATION', 'PALMISTRY_WRITING_REPORT');

            $ruleEval = $this->ruleEngine->evaluate($canonical);
            $canonicalDataArr = is_array($canonical->data_json) ? $canonical->data_json : [];

            // Zero-token PHP Codex retrieval: selects ONLY the traditional folk + classical + modern rules
            // that strictly match this exact palm's geometry, creases, combinations, and user profile.
            $selectedCodex = $this->codexService->selectForCanonical($canonicalDataArr, $overlayPayload);
            $codexPromptBlock = "\n\n".$this->codexService->formatCompactPromptBlock($selectedCodex);

            // Surface key geometric traditional findings into plain-Vietnamese fixed_facts for the summary card
            if (! empty($selectedCodex['hand_shape']['label'])) {
                $ruleEval['fixed_facts'][] = 'Hình dáng bàn tay: '.(string) $selectedCodex['hand_shape']['label'].'.';
            }
            foreach ((array) ($selectedCodex['matched_combinations'] ?? []) as $combo) {
                if (is_array($combo) && ! empty($combo['label'])) {
                    $ruleEval['fixed_facts'][] = 'Tổ hợp nổi bật: '.(string) $combo['label'].'.';
                }
            }

            $interpSysPrompt = $this->resolvePromptContent($configSnap['interpretation']['system_prompt_id'] ?? null, 'PALM_INTERPRETATION_SYSTEM_V1');
            $interpUsrTemplate = $this->resolvePromptContent($configSnap['interpretation']['user_prompt_id'] ?? null, 'PALM_INTERPRETATION_USER_V1');

            $userProfile = is_array($canonicalDataArr['user_profile'] ?? null)
                ? $canonicalDataArr['user_profile']
                : (is_array($configSnap['user_profile'] ?? null) ? $configSnap['user_profile'] : null);

            $profileBlock = $userProfile !== null
                ? "\n\nUSER_PALM_PROFILE (MANDATORY PERSONALIZATION CONTEXT):\n"
                    .json_encode($userProfile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    ."\nYou MUST weave this exact context naturally throughout the report: clearly address the reader as {$userProfile['gender_vi']} ({$userProfile['dominant_hand_vi']}, currently analyzing {$userProfile['captured_hand_vi']}), explain the significance of reading {$userProfile['modern_role_label']} (modern perspective) alongside {$userProfile['eastern_role_label']} (Eastern Nam tả nữ hữu perspective), and tailor tone and life/work/love reflections specifically for {$userProfile['gender_vi']}."
                : '';

            // Token-optimized compact inputs for AI 2 (strips raw pixel telemetry & duplicated boilerplate)
            $compactCanonicalForWriter = $this->codexService->compactCanonicalForWriter($canonicalDataArr);
            $compactApprovedRecords = array_map(static fn (array $rec): array => [
                'rule_id' => $rec['rule_id'] ?? '',
                'feature_id' => $rec['feature_id'] ?? '',
                'section_key' => $rec['section_key'] ?? 'OVERVIEW',
                'source_title' => $rec['source_title'] ?? '',
                'traditional' => $rec['traditional_interpretation'] ?? '',
                'modern' => $rec['modern_reflection'] ?? '',
            ], $ruleEval['approved_records']);

            $interpUsrPrompt = $this->appendSchemaContract(
                str_replace(
                    [
                        '{{canonical_palm_data_json}}',
                        '{{approved_interpretation_records_json}}',
                        '{{allowed_section_keys_json}}',
                    ],
                    [
                        json_encode($compactCanonicalForWriter, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                        json_encode($compactApprovedRecords, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]',
                        json_encode($ruleEval['allowed_section_keys'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]',
                    ],
                    $interpUsrTemplate
                ).$profileBlock.$codexPromptBlock,
                'palm-interpretation-v1.schema.json',
                'CRITICAL WRITING STYLE, TRADITIONAL GROUNDING & DEPTH RULES FOR HUMAN VIETNAMESE READERS:
1. NEVER write any internal codes, technical IDs, or English enum words (such as F001, F002, F003, CLEAR, PARTIAL, UNCLEAR, RULE_*, Canonical, Codex, Lớp A/B/C, Feature ID, Rule ID) inside summary, observation, interpretation, limitations, or reflection_topics! Put IDs ONLY inside the JSON arrays feature_ids and rule_ids.
2. GROUND 100% OF YOUR READING IN SELECTED_TRADITIONAL_AND_MODERN_CODEX + APPROVED_INTERPRETATION_RECORDS: preserve the authentic wisdom of Vietnamese folk palmistry and classical Eastern/Western masters ("các cụ xưa / dân gian / Nam tả nữ hữu / Tam Tài Văn") while translating every insight into modern, relatable life context.
3. COVER ALL 5 ESSENTIAL LIFE PILLARS CLEARLY ACROSS THE REPORT:
   (a) Tính cách gốc & khí chất riêng (theo Nam/Nữ, Tay thuận, Nam tả nữ hữu, hình dáng bàn tay);
   (b) Công việc, sự nghiệp & tài chính thời nay (vai trò/môi trường hợp, cách kiếm tiền & giữ tiền);
   (c) Tình yêu, hôn nhân & gia đạo (cách yêu, gu đồng điệu, điểm dễ hiểu lầm và cách giữ hòa khí);
   (d) Đang dễ gặp nút thắt / áp lực gì ở giai đoạn này (chỉ rõ điểm nghẽn tâm lý, công việc hoặc cảm xúc dựa trên đường nét thật);
   (e) Lời khuyên hành động thiết thực, cụ thể, tích cực dễ áp dụng ngay trong đời sống hôm nay.
4. Write in warm, natural, crystal-clear, everyday Vietnamese that anyone can read and immediately nod in agreement — avoid robotic phrasing, superstition, or fear-mongering.
5. Produce a deeply detailed, rich dossier with 10 to 13 sections from ALLOWED_SECTION_KEYS (always including OVERVIEW, LIFE_LINE, HEAD_LINE, HEART_LINE, FATE_LINE, PALM_SHAPE, PALM_MOUNTS, FEATURE_COMBINATIONS, SELF_REFLECTION, RELATIONSHIP_REFLECTION, LIMITATIONS, CONCLUSION plus any other visible lines).
6. Write a 5 to 7 sentence summary painting a vivid, warm overall portrait of the hand.
7. For every major SUPPORTED or PARTIAL section, write a clear 2 to 3 sentence plain-Vietnamese visual observation and 3 to 4 substantive, thoughtful interpretation paragraphs (each 90 to 140 words) weaving together traditional folk wisdom, modern work/finance/love reality, current tensions, and actionable advice.
8. Output MUST strictly conform to the following JSON Schema (exact top-level keys: schema_version, language, summary, sections, reflection_topics; no additional properties; every feature_id must come from CANONICAL_PALM_DATA.features and every rule_id must come from APPROVED_INTERPRETATION_RECORDS; never mark a section SUPPORTED if it references an UNCLEAR/INSUFFICIENT_EVIDENCE feature; plain Vietnamese text only, zero Markdown asterisks/headings, zero HTML, zero URLs, zero emoji):'
            );

            $interpCall = $this->aiGateway->callInterpretationWriter($request, $interpSysPrompt, $interpUsrPrompt, $configSnap['interpretation'] ?? []);

            if (! $interpCall['ok'] || ! is_array($interpCall['decoded'])) {
                $this->quota->logAttempt($request->user_id, $request->id, 'INTERPRETATION', 'FAILED', $interpCall['error_code'], $request->ip_hash);
                $this->failOrReject($request, PalmistryRequestStatus::Failed, PalmistryErrorCode::InterpretationFailed, releaseQuota: true);

                return $request->fresh() ?? $request;
            }

            $this->transition($request, PalmistryRequestStatus::InterpretationCompleted, 'FINAL_GATE', 'PALMISTRY_CHECKING_QUALITY');
            $this->transition($request, PalmistryRequestStatus::FinalValidation, 'FINAL_GATE', 'PALMISTRY_CHECKING_QUALITY');

            $gateResult = $this->securityGate->validate($interpCall['decoded'], $canonicalDataArr, $ruleEval);
            if ((! $gateResult['ok'] || ! is_array($gateResult['sanitized_report'])) && ! $this->securityGate->hasHardSecurityViolation($gateResult['errors'])) {
                $repairedPayload = $this->securityGate->repairHarmlessFormatting($interpCall['decoded'], $canonicalDataArr, $ruleEval);
                $gateResult = $this->securityGate->validate($repairedPayload, $canonicalDataArr, $ruleEval);
            }
            if (! $gateResult['ok'] || ! is_array($gateResult['sanitized_report'])) {
                $this->quota->logAttempt($request->user_id, $request->id, 'INTERPRETATION', 'REJECT', 'FINAL_GATE_FAILED', $request->ip_hash);
                PalmistryAbuseFlag::query()->create([
                    'request_id' => $request->id,
                    'user_id' => $request->user_id,
                    'category' => 'AI_OUTPUT_GATE_REJECTED',
                    'severity' => 'MEDIUM',
                    'details_json' => ['errors' => $gateResult['errors']],
                    'review_status' => 'OPEN',
                ]);
                $this->failOrReject($request, PalmistryRequestStatus::Failed, PalmistryErrorCode::ReportValidationFailed, releaseQuota: true);

                return $request->fresh() ?? $request;
            }

            $sanitizedReport = $gateResult['sanitized_report'];
            $displayPayload = [
                'fixed_facts' => $ruleEval['fixed_facts'],
                'sources' => array_values($ruleEval['sources_index']),
                'approved_rules_index' => collect($ruleEval['approved_records'])->keyBy('rule_id')->all(),
                'config_versions' => [
                    'method_version' => $configSnap['method_version'] ?? 'PALM_METHOD_V1',
                    'vision_model' => $configSnap['vision']['model_alias'] ?? 'ag/gemini-4-hydrogen-medium',
                    'interpretation_model' => $configSnap['interpretation']['model_alias'] ?? 'cx/gpt-6-luna',
                    'vision_prompt_version' => $configSnap['vision']['system_prompt_version'] ?? 'PALM_VISION_SYSTEM_V1@v1',
                    'interpretation_prompt_version' => $configSnap['interpretation']['system_prompt_version'] ?? 'PALM_INTERPRETATION_SYSTEM_V1@v1',
                ],
                'report' => $sanitizedReport,
            ];

            $reportHash = hash('sha256', (json_encode($sanitizedReport, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}').'|'.$canonical->data_hash);

            DB::transaction(function () use ($request, $canonical, $sanitizedReport, $displayPayload, $overlayPayload, $meshConfig, $reportHash, $image): void {
                $nextVer = ((int) PalmistryReport::query()->where('request_id', $request->id)->max('version')) + 1;

                PalmistryReport::query()->create([
                    'request_id' => $request->id,
                    'canonical_data_id' => $canonical->id,
                    'version' => $nextVer,
                    'report_json' => $sanitizedReport,
                    'display_json' => $displayPayload,
                    'overlay_json' => $overlayPayload,
                    'mesh_config_json' => $meshConfig,
                    'report_hash' => $reportHash,
                    'validation_status' => 'APPROVED',
                    'completed_at' => now(),
                ]);

                $this->uploadSecurity->promoteToAccepted($image);
                $this->transition($request, PalmistryRequestStatus::ReportPersisted, 'PERSIST', 'PALMISTRY_SAVING_RESULT');
                $this->quota->consumeReservation($request);
                $this->transition($request, PalmistryRequestStatus::Completed, 'COMPLETED', 'PALMISTRY_COMPLETED', true);
            });

            return $request->fresh() ?? $request;
        } catch (Throwable) {
            $this->failOrReject($request, PalmistryRequestStatus::Failed, PalmistryErrorCode::ServiceUnavailable, releaseQuota: true);

            return $request->fresh() ?? $request;
        }
    }

    public function deleteUserAnalysis(PalmistryRequest $request): void
    {
        if ($request->image) {
            $this->uploadSecurity->purgeAllFiles($request->image);
        }

        // Deleting history NEVER refunds a consumed quota reservation; detach request_id or retain quota ledger integrity
        DB::transaction(function () use ($request): void {
            // Preserve consumed quota reservation record for audit/quota enforcement by soft-clearing image & deleting report?
            // Wait: palmistry_quota_reservations has cascadeOnDelete on request_id!
            // To guarantee deleting history NEVER resets Premium/Plus/Pro quota (Section 11 & 126!),
            // we purge all private files, reports, images, canonical data, vision results, and mark request CANCELLED/DELETED while keeping quota reservation intact!
            $request->reports()->delete();
            $request->visionResults()->delete();
            $request->qualityChecks()->delete();
            if ($request->canonicalData) {
                $request->canonicalData->features()->delete();
                $request->canonicalData->delete();
            }
            if ($request->image) {
                $request->image->delete();
            }

            $request->update([
                'status' => PalmistryRequestStatus::Cancelled->value,
                'current_stage' => 'DELETED_BY_USER',
                'message_key' => 'PALMISTRY_DELETED',
            ]);
        });
    }

    public function findCompletedDuplicateForUser(int $userId, int $excludeRequestId, ?string $sha256, ?string $canonicalPixelHash, ?string $profileSignature = null): ?PalmistryRequest
    {
        if (! $sha256 && ! $canonicalPixelHash) {
            return null;
        }

        $query = PalmistryRequest::query()
            ->where('palmistry_requests.user_id', $userId)
            ->where('palmistry_requests.id', '!=', $excludeRequestId)
            ->where('palmistry_requests.status', PalmistryRequestStatus::Completed->value)
            ->where('palmistry_requests.config_snapshot_json->method_version', 'PALM_METHOD_V4');

        if ($profileSignature !== null && $profileSignature !== '') {
            $query->where('palmistry_requests.config_snapshot_json->user_profile->profile_signature', $profileSignature);
        }

        return $query
            ->whereHas('latestReport')
            ->whereHas('image', function ($q) use ($sha256, $canonicalPixelHash): void {
                $q->where(function ($inner) use ($sha256, $canonicalPixelHash): void {
                    if ($sha256) {
                        $inner->where('sha256', $sha256);
                    }
                    if ($canonicalPixelHash) {
                        $inner->orWhere('canonical_pixel_hash', $canonicalPixelHash);
                    }
                });
            })
            ->latest('palmistry_requests.id')
            ->first();
    }

    protected function transition(
        PalmistryRequest $request,
        PalmistryRequestStatus $next,
        string $stage,
        string $messageKey,
        bool $markCompleted = false
    ): void {
        $payload = [
            'status' => $next->value,
            'current_stage' => $stage,
            'message_key' => $messageKey,
        ];
        if ($markCompleted) {
            $payload['completed_at'] = now();
        }
        $request->update($payload);
    }

    protected function failOrReject(
        PalmistryRequest $request,
        PalmistryRequestStatus $terminal,
        PalmistryErrorCode $errorCode,
        bool $releaseQuota
    ): void {
        $request->update([
            'status' => $terminal->value,
            'current_stage' => $terminal->value,
            'error_code' => $errorCode->value,
            'message_key' => $errorCode->value,
            'completed_at' => now(),
        ]);

        if ($releaseQuota) {
            $this->quota->releaseReservation($request, 'RELEASED');
        }
    }

    protected function resolvePromptContent(?int $promptId, string $fallbackKey): string
    {
        if ($promptId) {
            $found = PalmistryPromptVersion::query()->find($promptId);
            if ($found) {
                return $found->content;
            }
        }

        return $this->settings->activePrompt($fallbackKey)?->content ?? '';
    }

    protected function appendSchemaContract(string $prompt, string $schemaFilename, string $instruction): string
    {
        $path = resource_path('schemas/palmistry/'.$schemaFilename);
        if (! is_file($path)) {
            return $prompt;
        }

        $schemaRaw = trim((string) file_get_contents($path));
        if ($schemaRaw === '') {
            return $prompt;
        }

        return rtrim($prompt)."\n\n".$instruction."\n".$schemaRaw;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rebuildOverlayFromCanonical(PalmistryCanonicalData $canonical, PalmistryImage $image): array
    {
        $data = is_array($canonical->data_json) ? $canonical->data_json : [];
        $lines = [];
        foreach ($canonical->features as $feat) {
            $palette = PalmistryCanonicalDataService::FEATURE_PALETTE[$feat->feature_type] ?? PalmistryCanonicalDataService::FEATURE_PALETTE['UNKNOWN_CREASE'];
            $geom = is_array($feat->geometry_json) ? $feat->geometry_json : [];
            $lines[] = [
                'feature_id' => $feat->feature_key,
                'feature_type' => $feat->feature_type,
                'label' => PalmistryCanonicalDataService::FEATURE_LABELS_VI[$feat->feature_type] ?? 'Đường chỉ',
                'short_note' => (PalmistryCanonicalDataService::FEATURE_LABELS_VI[$feat->feature_type] ?? 'Đường chỉ').' — mức '.$feat->visibility,
                'color' => $palette['color'],
                'symbol' => $palette['symbol'],
                'section_key' => $palette['section_key'],
                'visibility' => $feat->visibility,
                'verification_status' => $feat->verification_status,
                'dashed' => $feat->visibility !== 'CLEAR',
                'points' => is_array($geom['points'] ?? null) ? $geom['points'] : [],
            ];
        }

        return [
            'coordinate_system' => 'normalized_top_left_0_1',
            'image_width' => $image->width,
            'image_height' => $image->height,
            'handedness' => (string) ($data['handedness'] ?? 'UNKNOWN'),
            'palm_bbox' => $data['palm_bbox'] ?? [0.18, 0.20, 0.64, 0.64],
            'lines' => $lines,
        ];
    }

    /**
     * @param  array<string, mixed>  $overlay
     * @return array<string, mixed>
     */
    protected function rebuildMeshFromOverlay(array $overlay, PalmistryCanonicalData $canonical): array
    {
        $data = is_array($canonical->data_json) ? $canonical->data_json : [];
        $bbox = is_array($overlay['palm_bbox'] ?? null) ? $overlay['palm_bbox'] : [0.18, 0.20, 0.64, 0.64];
        $projected = [];
        foreach ((array) ($overlay['lines'] ?? []) as $line) {
            if (($line['verification_status'] ?? '') !== 'ACCEPTED' || count((array) ($line['points'] ?? [])) < 2) {
                continue;
            }
            $uvs = [];
            foreach ($line['points'] as $pt) {
                $uvs[] = [
                    'u' => round(max(0.02, min(0.98, ($pt['x'] - $bbox[0]) / max(0.05, $bbox[2]))), 4),
                    'v' => round(max(0.02, min(0.98, ($pt['y'] - $bbox[1]) / max(0.05, $bbox[3]))), 4),
                ];
            }
            $projected[] = [
                'feature_id' => $line['feature_id'],
                'feature_type' => $line['feature_type'],
                'label' => $line['label'],
                'color' => $line['color'],
                'section_key' => $line['section_key'],
                'uv_points' => $uvs,
            ];
        }

        return [
            'renderer' => 'mayhen_parametric_hand_3d_v1',
            'disclaimer_vi' => 'Mô hình 3D mô phỏng từ một ảnh, không phải bản quét 3D chính xác.',
            'handedness' => (string) ($data['handedness'] ?? 'UNKNOWN'),
            'is_mappable' => count($projected) > 0,
            'palm_width_scale' => round(max(0.82, min(1.22, ((float) ($data['palm_aspect_ratio'] ?? 0.92)) * 1.08)), 3),
            'palm_height_scale' => 1.0,
            'default_material' => 'ivory',
            'projected_lines' => $projected,
        ];
    }
}
