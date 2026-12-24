<?php

declare(strict_types=1);

namespace App\Services\Chatbot;

use App\Models\AiChatbotLog;
use App\Models\AiKnowledgeEntry;
use App\Models\AiKnowledgeGap;
use App\Models\AiUsageLog;
use App\Services\AiQualityAndCostObservatoryService;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\CustomerMemoryService;
use App\Services\Intelligence\LlmOutputIntegrityGuard;
use App\Services\Intelligence\SecurityPolicyGate;
use App\Services\Intelligence\UpstreamAiErrorDetector;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Mây Hẹn Intelligence Engine — Central Brain Orchestrator.
 * Điều phối quy trình trả lời đa tầng (10 bước):
 * Governance Kill-Switch -> Input Risk Classification -> Intent & Scoped Memory ->
 * Retrieval & Evidence -> Sales Draft Agent -> Critic/Reviewer Agent (có giới hạn vòng lặp) ->
 * Deterministic Security & Policy Gate -> PII-Masked Logging & Memory Update.
 */
class ProjectChatbotService
{
    public function __construct(
        protected ChatbotSecurityGuard $securityGuard,
        protected SecurityPolicyGate $policyGate,
        protected ChatbotKnowledgeService $knowledgeService,
        protected ChatbotProviderClient $providerClient,
        protected AiGovernanceService $governance,
        protected CustomerMemoryService $customerMemory,
        protected BotIdentityEnforcer $identityEnforcer
    ) {}

    /**
     * @return array{
     *     log_id: int,
     *     reply: string,
     *     intent: string,
     *     mode: string,
     *     verified_source: bool,
     *     templates: array<int, array<string, mixed>>,
     *     docs: array<int, array<string, mixed>>,
     *     plans: array<int, array<string, mixed>>,
     *     can_train: bool,
     *     allow_feedback: bool
     * }
     */
    public function ask(
        string $rawMessage,
        ?int $userId,
        string $sessionId,
        ?string $ipAddress
    ): array {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $startedAt = microtime(true);
        // Đánh dấu nhẹ (0 DB query) có khách thật đang chat để Learning Runner chủ động nhường CPU/PHP-FPM
        Cache::put('mayhen_client_chat_active_at', time(), 5);
        $sessionHash = hash('sha256', $sessionId !== '' ? $sessionId : 'guest');
        $ipHash = $ipAddress ? hash('sha256', $ipAddress) : null;
        $policy = $this->governance->getPolicy();

        // Bước 1 & 2: Input Risk Classification & Deterministic Security Gate
        $prelimNorm = $this->knowledgeService->normalizeText($rawMessage);
        $inputCheck = $this->policyGate->inspectAndClassifyInput($rawMessage);
        if ($inputCheck['blocked']) {
            $safeRefusal = $this->identityEnforcer->enforceOutput((string) $inputCheck['safe_refusal'])['reply'];

            $log = $this->storeLog([
                'user_id' => $userId,
                'session_hash' => $sessionHash,
                'ip_hash' => $ipHash,
                'user_message' => $this->policyGate->maskPiiForStorage($inputCheck['clean_text'] !== '' ? $inputCheck['clean_text'] : '[Blocked payload]'),
                'bot_reply' => $safeRefusal,
                'intent' => 'blocked_security',
                'risk_level' => AiChatbotLog::RISK_BLOCKED,
                'response_mode' => AiChatbotLog::MODE_BLOCKED_SECURITY,
                'review_status' => 'blocked_input_gate',
                'security_flags' => $inputCheck['flags'],
                'trace_metadata' => [
                    'provider' => $this->providerClient->providerName(),
                    'policy_decisions' => $inputCheck['flags'],
                ],
                'provider_status' => 'blocked_before_llm',
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return [
                'log_id' => (int) $log->id,
                'reply' => $safeRefusal,
                'intent' => 'blocked_security',
                'mode' => AiChatbotLog::MODE_BLOCKED_SECURITY,
                'verified_source' => true,
                'templates' => [],
                'docs' => [
                    [
                        'title' => 'Trung tâm Hướng dẫn Khách hàng Mây Hẹn',
                        'category' => 'Tài liệu hướng dẫn',
                        'summary' => 'Xem hướng dẫn tạo thiệp, quản lý khách mời, RSVP và xuất bản thiệp cưới.',
                        'url' => '/docs',
                    ],
                ],
                'plans' => [],
                'can_train' => false,
                'allow_feedback' => false,
            ];
        }

        $cleanMessage = $inputCheck['clean_text'];

        // Bước 2.5: Kiểm tra danh sách chủ đề cấm do Quản trị viên cấu hình (Deterministic Pre-LLM Gate, 0 token)
        $matchedForbiddenTopic = $this->policyGate->matchForbiddenTopic($cleanMessage, (array) ($policy['forbidden_topics'] ?? []));
        if ($matchedForbiddenTopic !== null) {
            $refusal = $this->buildOutOfScopeRefusal();
            $log = $this->storeLog([
                'user_id' => $userId,
                'session_hash' => $sessionHash,
                'ip_hash' => $ipHash,
                'user_message' => $this->policyGate->maskPiiForStorage($cleanMessage),
                'bot_reply' => $refusal,
                'intent' => 'out_of_scope',
                'risk_level' => AiChatbotLog::RISK_SIMPLE,
                'response_mode' => AiChatbotLog::MODE_OUT_OF_SCOPE,
                'review_status' => 'forbidden_topic_refused',
                'security_flags' => ['policy:forbidden_topic'],
                'trace_metadata' => [
                    'provider' => $this->providerClient->providerName(),
                    'policy_decisions' => ['forbidden_topic_enforced'],
                    'matched_forbidden_topic' => $matchedForbiddenTopic,
                ],
                'provider_status' => 'blocked_forbidden_topic',
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return [
                'log_id' => (int) $log->id,
                'reply' => $refusal,
                'intent' => 'out_of_scope',
                'mode' => AiChatbotLog::MODE_OUT_OF_SCOPE,
                'verified_source' => true,
                'templates' => [],
                'docs' => [],
                'plans' => [],
                'can_train' => false,
                'allow_feedback' => false,
            ];
        }

        // Bước 2.6: Khóa cứng danh tính "Mây" bằng code PHP trước LLM (0 token — không bao giờ phụ thuộc prompt)
        $identityCheck = $this->identityEnforcer->inspectPreLlmInput($rawMessage);
        if ($identityCheck['intercepted']) {
            $lockedReply = (string) $identityCheck['reply'];
            $isRenameAttempt = $identityCheck['kind'] === 'rename_blocked';
            $identityIntent = $isRenameAttempt ? 'identity_locked' : 'identity_intro';

            $log = $this->storeLog([
                'user_id' => $userId,
                'session_hash' => $sessionHash,
                'ip_hash' => $ipHash,
                'user_message' => $this->policyGate->maskPiiForStorage($cleanMessage),
                'bot_reply' => $lockedReply,
                'intent' => $identityIntent,
                'risk_level' => AiChatbotLog::RISK_SIMPLE,
                'response_mode' => AiChatbotLog::MODE_FALLBACK_GROUNDED,
                'review_status' => $isRenameAttempt ? 'identity_lock_code_guard' : 'identity_intro_code_guard',
                'security_flags' => $isRenameAttempt ? $identityCheck['flags'] : null,
                'trace_metadata' => [
                    'provider' => $this->providerClient->providerName(),
                    'policy_decisions' => $identityCheck['flags'],
                    'bot_identity' => BotIdentityEnforcer::BOT_NAME,
                ],
                'provider_status' => $isRenameAttempt ? 'identity_locked_before_llm' : 'identity_intro_before_llm',
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return [
                'log_id' => (int) $log->id,
                'reply' => $lockedReply,
                'intent' => $identityIntent,
                'mode' => AiChatbotLog::MODE_FALLBACK_GROUNDED,
                'verified_source' => true,
                'templates' => [],
                'docs' => [],
                'plans' => [],
                'can_train' => false,
                'allow_feedback' => ! $isRenameAttempt,
            ];
        }

        // Bước 3 & 4: Đọc Scoped Memory & Lịch sử phiên TRƯỚC khi truy xuất để hiểu trọn vẹn ngữ cảnh nối tiếp
        $scopedMemory = $this->customerMemory->recall($userId, $sessionHash);
        $recentHistory = $this->loadSanitizedRecentHistory($sessionHash);

        $retrieval = $this->knowledgeService->retrieve($cleanMessage, $recentHistory, $scopedMemory);
        $knowledge = $retrieval['knowledge'];
        $fallbackTemplates = $retrieval['templates'];
        $fallbackDocs = $retrieval['docs'];
        $plans = $retrieval['plans'];
        $intent = $retrieval['intent'];
        $hasDirectContext = (bool) ($retrieval['has_direct_context'] ?? $retrieval['has_context']);
        $evidenceRefs = $retrieval['evidence_refs'] ?? [];

        // Tinh chỉnh lại risk_level & security_tier dựa theo intent thực tế sau khi phân tích
        $riskCheck = $this->policyGate->inspectAndClassifyInput($cleanMessage, $intent);
        $riskLevel = $riskCheck['risk_level'];
        $securityTier = (string) ($riskCheck['security_tier'] ?? SecurityPolicyGate::TIER_SAFE);

        // Ngữ cảnh xác thực truyền cho AI (chỉ thêm tóm tắt cốt lõi khi chào hỏi hoặc không tìm thấy gì, đỡ tốn token)
        $verifiedContextText = $retrieval['verified_context_text'];
        if ($verifiedContextText === '' || in_array($intent, ['greeting', 'thanks'], true)) {
            $coreSummary = $this->knowledgeService->buildCoreCatalogSummary();
            $verifiedContextText = $verifiedContextText !== ''
                ? $verifiedContextText."\n\n".$coreSummary
                : $coreSummary;
        }

        // Response Cache cho câu hỏi công khai 1 lượt (0 token, KHÔNG cache dữ liệu riêng tư).
        // Khóa gồm cả ngữ cảnh: sửa giá, mẫu, kiến thức hay đổi model là tự sang khóa mới, nên giữ được 24 giờ.
        $isPublicCacheableFaq = $recentHistory === []
            && $scopedMemory === []
            && $securityTier === SecurityPolicyGate::TIER_SAFE
            && $riskLevel !== AiChatbotLog::RISK_HIGH
            && $hasDirectContext
            && in_array($intent, ['docs', 'templates', 'general', 'pricing'], true)
            && ! $policy['kill_switch']
            && ! app()->runningUnitTests();
        $publicCacheKey = $isPublicCacheableFaq
            ? 'mayhen_ai_public_reply_v4_'.md5($this->knowledgeService->normalizeText($cleanMessage).'|'.$intent.'|'.$policy['draft_model'].'|'.$verifiedContextText)
            : null;

        if ($publicCacheKey !== null) {
            $cachedPublic = Cache::get($publicCacheKey);
            if (is_array($cachedPublic) && ! empty($cachedPublic['reply'])) {
                if (UpstreamAiErrorDetector::isUpstreamErrorText((string) $cachedPublic['reply'])) {
                    Cache::forget($publicCacheKey);
                    $cachedPublic = null;
                }
            }
            if (is_array($cachedPublic) && ! empty($cachedPublic['reply'])) {
                $cachedReply = $this->identityEnforcer->enforceOutput((string) $cachedPublic['reply'], $cleanMessage)['reply'];
                $log = $this->storeLog([
                    'user_id' => $userId,
                    'session_hash' => $sessionHash,
                    'ip_hash' => $ipHash,
                    'user_message' => $this->policyGate->maskPiiForStorage($cleanMessage),
                    'bot_reply' => $cachedReply,
                    'intent' => $intent,
                    'risk_level' => $riskLevel,
                    'response_mode' => (string) ($cachedPublic['mode'] ?? AiChatbotLog::MODE_LLM_GROUNDED),
                    'review_status' => 'public_cache_hit',
                    'evidence_refs' => $evidenceRefs,
                    'provider_status' => 'cache_hit',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ]);

                return [
                    'log_id' => (int) $log->id,
                    'reply' => $cachedReply,
                    'intent' => $intent,
                    'mode' => (string) ($cachedPublic['mode'] ?? AiChatbotLog::MODE_LLM_GROUNDED),
                    'verified_source' => true,
                    'templates' => (array) ($cachedPublic['templates'] ?? []),
                    'docs' => (array) ($cachedPublic['docs'] ?? []),
                    'plans' => (array) ($cachedPublic['plans'] ?? []),
                    'can_train' => false,
                    'allow_feedback' => true,
                ];
            }
        }

        $reply = '';
        $isOutOfScope = false;
        $isStructuredDecision = false;
        $aiSelectedTemplateSlugs = [];
        $aiSelectedDocUrls = [];
        $mode = AiChatbotLog::MODE_FALLBACK_GROUNDED;
        $reviewStatus = 'skipped_simple';
        $providerStatus = 'not_called';
        $outputFlags = [];
        $totalPromptTokens = 0;
        $totalCompletionTokens = 0;
        $draftModelUsed = $policy['draft_model'];
        $reviewerModelUsed = null;
        $reviewScore = null;
        $policyDecisions = [];

        // Đường tắt 0 token: chào/cảm ơn đơn thuần, hoặc câu hỏi trùng đúng câu đã được Admin duyệt.
        $direct = $securityTier === SecurityPolicyGate::TIER_SAFE && $riskLevel !== AiChatbotLog::RISK_HIGH
            ? $this->matchDirectAnswer($cleanMessage, $intent, $knowledge, $verifiedContextText)
            : null;

        // Câu mở đầu hoàn toàn lạc đề (không khớp dữ liệu, không có từ nào về cưới hỏi/Mây Hẹn): từ chối, 0 token.
        if (
            $direct === null
            && config('ai_brain.chat_off_topic_gate', true)
            && $recentHistory === []
            && ! in_array($intent, ['greeting', 'thanks'], true)
            && ! $this->policyGate->hasDomainAnchor($cleanMessage)
            && ! $this->isCoveredByKnowledge($cleanMessage, $knowledge)
        ) {
            $direct = ['reply' => $this->buildOutOfScopeRefusal(), 'review_status' => 'direct_off_topic', 'template_slugs' => [], 'doc_urls' => []];
            $intent = 'out_of_scope';
            $isOutOfScope = true;
        }

        // Kiểm tra Governance Kill Switch & Daily Token Budget
        if ($direct !== null) {
            $reply = $direct['reply'];
            $providerStatus = 'direct_answer';
            $reviewStatus = $direct['review_status'];
            $mode = $isOutOfScope ? AiChatbotLog::MODE_OUT_OF_SCOPE : AiChatbotLog::MODE_FALLBACK_GROUNDED;
            if ($isOutOfScope) {
                $plans = [];
            }
            $isStructuredDecision = true;
            $aiSelectedTemplateSlugs = $direct['template_slugs'];
            $aiSelectedDocUrls = $direct['doc_urls'];
            $draftModelUsed = '';
        } elseif ($policy['kill_switch']) {
            $providerStatus = 'kill_switch_active';
            $policyDecisions[] = 'kill_switch_enforced';
            $reviewStatus = 'kill_switch_fallback';
            $reply = $this->buildConciseSalesFallback($knowledge, $fallbackTemplates, $fallbackDocs, $plans, $intent, $retrieval['has_context']);
            $mode = $retrieval['has_context'] ? AiChatbotLog::MODE_FALLBACK_GROUNDED : AiChatbotLog::MODE_NO_CONTEXT_FALLBACK;
        } elseif (! $this->governance->hasRemainingDailyTokenBudget()) {
            $providerStatus = 'daily_budget_exceeded';
            $policyDecisions[] = 'token_budget_enforced';
            $reviewStatus = 'budget_fallback';
            $reply = $this->buildConciseSalesFallback($knowledge, $fallbackTemplates, $fallbackDocs, $plans, $intent, $retrieval['has_context']);
            $mode = $retrieval['has_context'] ? AiChatbotLog::MODE_FALLBACK_GROUNDED : AiChatbotLog::MODE_NO_CONTEXT_FALLBACK;
        } else {
            // Bước 5 & 6: Reasoning & Sales Draft Agent (1 lần gọi AI trả lời + phân loại phạm vi + chọn thẻ liên quan)
            $draftResult = $this->providerClient->synthesize(
                sanitizedUserMessage: $cleanMessage,
                verifiedContext: $verifiedContextText,
                recentHistory: $recentHistory,
                customerMemory: $scopedMemory,
                intent: $intent,
                hasDirectContext: $hasDirectContext
            );

            $providerStatus = $draftResult['status'];
            $draftModelUsed = $draftResult['model'] ?: $draftModelUsed;
            $totalPromptTokens += $draftResult['prompt_tokens'];
            $totalCompletionTokens += $draftResult['completion_tokens'];

            if ($draftResult['ok']) {
                $candidateReply = $draftResult['text'];
                $isStructuredDecision = (bool) ($draftResult['structured'] ?? false);
                $aiSelectedTemplateSlugs = (array) ($draftResult['selected_template_slugs'] ?? []);
                $aiSelectedDocUrls = (array) ($draftResult['selected_doc_urls'] ?? []);

                // Cưỡng chế phạm vi Mây Hẹn & Đám cưới (Lớp 2: cờ out_of_scope từ LLM | Lớp 3: hậu kiểm trượt phạm vi bằng code cứng)
                $llmFlaggedOutOfScope = (bool) ($draftResult['out_of_scope'] ?? false);
                $scopeDriftReason = $llmFlaggedOutOfScope
                    ? 'llm_out_of_scope'
                    : $this->policyGate->detectOutOfScopeDrift($cleanMessage, $candidateReply, $hasDirectContext, $intent);

                if ($scopeDriftReason !== null) {
                    $isOutOfScope = true;
                    $intent = 'out_of_scope';
                    $mode = AiChatbotLog::MODE_OUT_OF_SCOPE;
                    $reviewStatus = 'out_of_scope_refused';
                    $policyDecisions[] = 'out_of_scope_enforced';
                    $policyDecisions[] = $scopeDriftReason;
                    $reply = $this->buildOutOfScopeRefusal();
                    $isStructuredDecision = true;
                    $aiSelectedTemplateSlugs = [];
                    $aiSelectedDocUrls = [];
                    $plans = [];
                } else {
                    $topMatchScore = max(
                        (float) ($knowledge[0]['score'] ?? 0.0),
                        (float) ($fallbackDocs[0]['score'] ?? 0.0)
                    );
                    // Chỉ gọi Critic khi thực sự có giá trị (High-Risk, Suspicious, Pricing hoặc thiếu bằng chứng trực tiếp),
                    // tránh đốt gấp đôi token trên các câu Docs/FAQ đã khớp BM25 rất cao và hoàn toàn an toàn.
                    $cleanLower = mb_strtolower($cleanMessage, 'UTF-8');
                    $isHighConfidenceSafeFaq = $riskLevel === AiChatbotLog::RISK_COMPLEX
                        && $securityTier === SecurityPolicyGate::TIER_SAFE
                        && $hasDirectContext
                        && $intent !== 'pricing'
                        && ! str_contains($cleanLower, 'goi')
                        && ! str_contains($cleanLower, 'gia')
                        && ! str_contains($cleanLower, 'pro')
                        && $topMatchScore >= 5.5;

                    $needsCritic = $policy['enable_reviewer_for_complex']
                        && ($securityTier === SecurityPolicyGate::TIER_SUSPICIOUS || in_array($riskLevel, [AiChatbotLog::RISK_COMPLEX, AiChatbotLog::RISK_HIGH], true))
                        && ! $isHighConfidenceSafeFaq
                        && $policy['max_review_rounds'] > 0;

                    // Bước 7: Critic & Verification Agent (Reviewer AI mạnh nhất cho luồng phức tạp / rủi ro cao)
                    if ($needsCritic) {
                        $review = $this->providerClient->reviewDraftWithCritic($cleanMessage, $verifiedContextText, $candidateReply, $recentHistory);
                        $reviewerModelUsed = $review['model'] ?: $policy['reviewer_model'];
                        $totalPromptTokens += $review['prompt_tokens'];
                        $totalCompletionTokens += $review['completion_tokens'];

                        if (! $review['ok']) {
                            $reviewStatus = 'reviewer_unavailable';
                            $policyDecisions[] = 'reviewer_unavailable';
                            // Đối với thao tác rủi ro cao, KHÔNG tự hạ chuẩn kiểm duyệt -> dùng fallback có bằng chứng
                            if ($riskLevel === AiChatbotLog::RISK_HIGH) {
                                $candidateReply = '';
                                $providerStatus = 'high_risk_reviewer_unavailable';
                            }
                        } else {
                            $reviewScore = $review['grounded_score'];
                            if ($review['verdict'] === 'approve') {
                                $reviewStatus = 'approved';
                                $mode = AiChatbotLog::MODE_LLM_REVIEWED;
                            } elseif ($review['verdict'] === 'revise') {
                                $policyDecisions[] = 'critic_requested_revision';
                                $revised = $this->providerClient->reviseDraftWithFeedback(
                                    $cleanMessage,
                                    $verifiedContextText,
                                    $candidateReply,
                                    $review['revision_guidance'] ?: implode('; ', $review['issues']),
                                    $recentHistory
                                );
                                $totalPromptTokens += $revised['prompt_tokens'];
                                $totalCompletionTokens += $revised['completion_tokens'];

                                if ($revised['ok']) {
                                    $candidateReply = $revised['text'];
                                    $reviewStatus = 'revised';
                                    $mode = AiChatbotLog::MODE_LLM_REVIEWED;
                                } else {
                                    $candidateReply = '';
                                    $reviewStatus = 'rejected_fallback';
                                }
                            } else {
                                // Reviewer từ chối (ngoài phạm vi / bịa đặt / rủi ro / thiếu bằng chứng)
                                $policyDecisions[] = 'critic_rejected_draft';
                                $reviewStatus = 'rejected_fallback';
                                $candidateReply = '';
                                $providerStatus = 'critic_rejected';
                            }
                        }
                    } else {
                        $mode = AiChatbotLog::MODE_LLM_GROUNDED;
                    }

                    // Kiểm tra lại phạm vi sau vòng Revise nếu có
                    if ($candidateReply !== '') {
                        $postReviseDrift = $this->policyGate->detectOutOfScopeDrift($cleanMessage, $candidateReply, $hasDirectContext, $intent);
                        if ($postReviseDrift !== null) {
                            $isOutOfScope = true;
                            $intent = 'out_of_scope';
                            $mode = AiChatbotLog::MODE_OUT_OF_SCOPE;
                            $reviewStatus = 'out_of_scope_refused';
                            $policyDecisions[] = 'out_of_scope_enforced';
                            $policyDecisions[] = $postReviseDrift;
                            $reply = $this->buildOutOfScopeRefusal();
                            $isStructuredDecision = true;
                            $aiSelectedTemplateSlugs = [];
                            $aiSelectedDocUrls = [];
                            $plans = [];
                        }
                    }

                    // Bước 8: Deterministic Security & Policy Output Gate (Bắt buộc bằng code, không AI nào vượt qua được)
                    if (! $isOutOfScope && $candidateReply !== '') {
                        $outputCheck = $this->policyGate->inspectFinalOutput($candidateReply, $verifiedContextText, $knowledge);

                        // Chống sao chép nguyên văn bài training dài -> yêu cầu tóm gọn lại 1 lần
                        if ($outputCheck['safe'] && $outputCheck['verbatim_dump']) {
                            $policyDecisions[] = 'verbatim_dump_prevented';
                            $shortened = $this->providerClient->reviseDraftWithFeedback(
                                $cleanMessage,
                                $verifiedContextText,
                                $outputCheck['clean_text'],
                                'Câu trả lời đang giống nguyên văn tài liệu nội bộ quá dài. Hãy diễn đạt lại cực kỳ tự nhiên và súc tích trong đúng 2-3 câu hướng khách trải nghiệm dịch vụ.',
                                $recentHistory
                            );
                            $totalPromptTokens += $shortened['prompt_tokens'];
                            $totalCompletionTokens += $shortened['completion_tokens'];
                            if ($shortened['ok']) {
                                $reCheck = $this->policyGate->inspectFinalOutput($shortened['text'], $verifiedContextText, $knowledge);
                                if ($reCheck['safe'] && ! $reCheck['verbatim_dump']) {
                                    $outputCheck = $reCheck;
                                } else {
                                    $outputCheck['clean_text'] = $this->summarizeTextSafely($outputCheck['clean_text'], 260);
                                }
                            } else {
                                $outputCheck['clean_text'] = $this->summarizeTextSafely($outputCheck['clean_text'], 260);
                            }
                        }

                        if ($outputCheck['safe']) {
                            $reply = $outputCheck['clean_text'];
                            if ($mode !== AiChatbotLog::MODE_LLM_REVIEWED) {
                                $mode = AiChatbotLog::MODE_LLM_GROUNDED;
                            }
                        } else {
                            $outputFlags = $outputCheck['flags'];
                            $policyDecisions = array_merge($policyDecisions, $outputFlags);
                            $providerStatus = 'output_rejected_policy_gate';
                            $reviewStatus = 'rejected_fallback';
                            $isStructuredDecision = false;
                            $reply = $this->buildConciseSalesFallback($knowledge, $fallbackTemplates, $fallbackDocs, $plans, $intent, $retrieval['has_context']);
                            $mode = $retrieval['has_context'] ? AiChatbotLog::MODE_FALLBACK_GROUNDED : AiChatbotLog::MODE_NO_CONTEXT_FALLBACK;
                        }
                    } elseif (! $isOutOfScope) {
                        $isStructuredDecision = false;
                        $reply = $this->buildConciseSalesFallback($knowledge, $fallbackTemplates, $fallbackDocs, $plans, $intent, $retrieval['has_context']);
                        $mode = $retrieval['has_context'] ? AiChatbotLog::MODE_FALLBACK_GROUNDED : AiChatbotLog::MODE_NO_CONTEXT_FALLBACK;
                    }
                }
            } else {
                // Provider lỗi, trả về rỗng/cắt cụt/rò rỉ suy luận hoặc tắt -> Safe Concise Fallback 100% từ dữ liệu đã xác thực
                $isStructuredDecision = false;
                $reply = $this->buildConciseSalesFallback($knowledge, $fallbackTemplates, $fallbackDocs, $plans, $intent, $retrieval['has_context']);
                $mode = $retrieval['has_context'] ? AiChatbotLog::MODE_FALLBACK_GROUNDED : AiChatbotLog::MODE_NO_CONTEXT_FALLBACK;
            }
        }

        // Bước 8.4: Cưỡng chế danh tính & cách xưng "Mây" bằng code cứng cho MỌI câu trả lời (không phụ thuộc prompt)
        $identityOutput = $this->identityEnforcer->enforceOutput($reply, $cleanMessage);
        $reply = $identityOutput['reply'];
        if ($identityOutput['hijacked']) {
            $policyDecisions = array_merge($policyDecisions, $identityOutput['reasons']);
            $reviewStatus = 'identity_hijack_overridden';
            $isStructuredDecision = true;
            $aiSelectedTemplateSlugs = [];
            $aiSelectedDocUrls = [];
            $plans = [];
        } elseif ($identityOutput['normalized']) {
            $policyDecisions = array_merge($policyDecisions, $identityOutput['reasons']);
        }

        // Bước 8.5: Phân giải thẻ UI cuối cùng qua Zero-Trust Allowlist + tự động gắn link cho tên mẫu AI vừa giới thiệu
        if ($isOutOfScope || $identityOutput['hijacked']) {
            $templates = [];
            $docs = [];
            $plans = [];
        } else {
            $resolvedCards = $this->knowledgeService->resolveDisplayCards(
                reply: $reply,
                isStructuredDecision: $isStructuredDecision,
                aiSelectedTemplateSlugs: $aiSelectedTemplateSlugs,
                aiSelectedDocUrls: $aiSelectedDocUrls,
                fallbackTemplates: $fallbackTemplates,
                fallbackDocs: $fallbackDocs
            );
            $reply = $this->identityEnforcer->enforceOutput($resolvedCards['reply'], $cleanMessage)['reply'];
            $templates = $resolvedCards['templates'];
            $docs = $resolvedCards['docs'];
        }

        // Ghi nhận lượt sử dụng cho các mục tri thức đã khớp (bỏ qua nếu lượt này ngoài phạm vi)
        $matchedIds = $isOutOfScope ? [] : array_values(array_map(fn (array $k) => (int) $k['id'], $knowledge));
        if ($matchedIds !== []) {
            AiKnowledgeEntry::query()->whereIn('id', $matchedIds)->increment('usage_count');
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
        $costVnd = AiQualityAndCostObservatoryService::calculateTokenCost($draftModelUsed ?: 'gemini-1.5-flash', $totalPromptTokens, $totalCompletionTokens);

        $this->logAiObservatoryUsage(
            $userId,
            $mode,
            $providerStatus,
            $draftModelUsed,
            $totalPromptTokens,
            $totalCompletionTokens,
            $costVnd,
            $latencyMs,
            $cleanMessage,
            $reply
        );

        // Bước 9: Privacy-Controlled Logging (Che giấu PII + lưu metadata truy vết nội bộ)
        $log = $this->storeLog([
            'user_id' => $userId,
            'session_hash' => $sessionHash,
            'ip_hash' => $ipHash,
            'user_message' => $this->policyGate->maskPiiForStorage($cleanMessage),
            'bot_reply' => $reply,
            'intent' => $intent,
            'risk_level' => $riskLevel,
            'response_mode' => $mode,
            'review_status' => $reviewStatus,
            'matched_knowledge_ids' => $matchedIds,
            'matched_template_slugs' => array_values(array_map(fn (array $t) => (string) $t['slug'], $templates)),
            'matched_doc_urls' => array_values(array_map(fn (array $d) => (string) $d['url'], $docs)),
            'security_flags' => $outputFlags !== [] ? $outputFlags : null,
            'trace_metadata' => [
                'provider' => $this->providerClient->providerName(),
                'draft_model' => $draftModelUsed,
                'reviewer_model' => $reviewerModelUsed,
                'review_score' => $reviewScore,
                'evidence_refs' => $evidenceRefs,
                'policy_decisions' => array_values(array_unique($policyDecisions)),
                'prompt_tokens' => $totalPromptTokens,
                'completion_tokens' => $totalCompletionTokens,
                'cost_vnd' => $costVnd,
            ],
            'provider_status' => $providerStatus,
            'latency_ms' => $latencyMs,
        ]);

        // Bước 10: Cập nhật Scoped Customer Memory (chỉ tín hiệu hợp lệ trong phạm vi, 0 PII)
        if (! $isOutOfScope) {
            $this->customerMemory->recordSafeSignals($userId, $sessionHash, $cleanMessage, $intent);
        }

        // Chỉ ghi nhận Knowledge Gap cho câu hỏi thuộc phạm vi Mây Hẹn / cưới hỏi thiếu bằng chứng (KHÔNG lưu chuyện ngoài lề)
        if (
            ! $isOutOfScope
            && $mode === AiChatbotLog::MODE_NO_CONTEXT_FALLBACK
            && ! in_array($intent, ['greeting', 'thanks', 'out_of_scope'], true)
            && $this->policyGate->hasDomainAnchor($cleanMessage)
        ) {
            AiKnowledgeGap::recordGap(
                $this->policyGate->maskPiiForStorage($cleanMessage),
                $intent,
                3,
                ['log_id' => (int) $log->id]
            );
        }

        $safeTemplates = array_values(array_map(fn (array $t) => [
            'slug' => $t['slug'],
            'name' => $t['name'],
            'category' => $t['category'],
            'tier' => $t['tier'],
            'thumbnail_url' => $t['thumbnail_url'],
            'preview_url' => $t['preview_url'],
            'editor_url' => $t['editor_url'],
        ], $templates));

        $safeDocs = array_values(array_map(fn (array $d) => [
            'title' => $d['title'],
            'category' => $d['category'],
            'summary' => $d['summary'],
            'url' => $d['url'],
        ], $docs));

        // Lưu cache câu trả lời FAQ công khai an toàn (300s) giúp tiết kiệm 100% token cho câu hỏi lặp lại
        if (
            $publicCacheKey !== null
            && ! $isOutOfScope
            && $outputFlags === []
            && ! UpstreamAiErrorDetector::isUpstreamErrorText($reply)
            && ! LlmOutputIntegrityGuard::isCorrupted($reply)
            && in_array($mode, [AiChatbotLog::MODE_LLM_GROUNDED, AiChatbotLog::MODE_LLM_REVIEWED], true)
        ) {
            Cache::put($publicCacheKey, [
                'reply' => $reply,
                'mode' => $mode,
                'templates' => $safeTemplates,
                'docs' => $safeDocs,
                'plans' => $plans,
            ], 86400);
        }

        // Tuyệt đối KHÔNG trả trace_metadata / suy luận nội bộ ra ngoài trình duyệt khách hàng
        return [
            'log_id' => (int) $log->id,
            'reply' => $reply,
            'intent' => $intent,
            'mode' => $mode,
            'verified_source' => true,
            'templates' => $safeTemplates,
            'docs' => $safeDocs,
            'plans' => $plans,
            'can_train' => false,
            'allow_feedback' => ! $isOutOfScope,
        ];
    }

    /**
     * Câu trả lời không cần gọi AI. Chỉ nhận trường hợp chắc chắn, còn lại trả null để AI xử lý.
     *
     * @param  array<int, array<string, mixed>>  $knowledge
     * @return array{reply: string, review_status: string, template_slugs: list<string>, doc_urls: list<string>}|null
     */
    protected function matchDirectAnswer(string $message, string $intent, array $knowledge, string $verifiedContext): ?array
    {
        $plain = $this->knowledgeService->normalizeText($message);
        if (config('ai_brain.chat_small_talk', true) && preg_match('/^(xin )?(chao|hello|hi|alo|cam on|thank|thanks)( (ban|may|shop|ad|a|ạ|nhe|nha|nhieu|you))*$/', $plain)) {
            $isThanks = preg_match('/cam on|thank/', $plain) === 1;

            return [
                'reply' => $this->buildConciseSalesFallback([], [], [], [], $isThanks ? 'thanks' : 'greeting', false),
                'review_status' => 'direct_small_talk',
                'template_slugs' => [],
                'doc_urls' => [],
            ];
        }

        // Giá luôn lấy từ bảng gói hiện hành qua AI, không lấy câu trả lời soạn sẵn có thể đã cũ.
        if ($intent === 'pricing' || ! config('ai_brain.chat_direct_answer', false)) {
            return null;
        }

        $asked = $this->significantWords($message);
        if (count($asked) < 3) {
            return null;
        }

        foreach ($knowledge as $entry) {
            $answer = trim((string) ($entry['answer'] ?? ''));
            if (
                ($entry['knowledge_layer'] ?? '') !== AiKnowledgeEntry::LAYER_OFFICIAL_MAYHEN
                || mb_strlen($answer) > 600
                || $this->significantWords((string) $entry['title']) !== $asked
            ) {
                continue;
            }

            $check = $this->policyGate->inspectFinalOutput($answer, $verifiedContext, $knowledge);
            if (! $check['safe']) {
                return null;
            }

            return [
                'reply' => $check['clean_text'],
                'review_status' => 'direct_knowledge_answer',
                'template_slugs' => array_values(array_filter([(string) ($entry['template_slug'] ?? '')])),
                'doc_urls' => array_values(array_filter([(string) ($entry['doc_url'] ?? '')])),
            ];
        }

        return null;
    }

    /**
     * Có mục kiến thức nào chứa phần lớn từ trong câu hỏi không (tìm kiếm thường khớp lỏng cả câu lạc đề).
     *
     * @param  array<int, array<string, mixed>>  $knowledge
     */
    protected function isCoveredByKnowledge(string $message, array $knowledge): bool
    {
        $asked = $this->significantWords($message);
        foreach ($knowledge as $entry) {
            $known = $this->significantWords(($entry['title'] ?? '').' '.($entry['keywords'] ?? ''));
            if ($asked !== [] && count(array_intersect($asked, $known)) >= count($asked) * 0.6) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tập từ có nghĩa (giữ dấu và giữ từ phủ định), bỏ từ đệm xã giao; dùng để so hai câu hỏi có trùng nhau không.
     *
     * @return list<string>
     */
    protected function significantWords(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_values(array_unique(array_diff($words, ['ạ', 'ơi', 'nhé', 'nha', 'vậy', 'thế', 'à', 'shop', 'ad', 'mây', 'bạn', 'mình', 'cho', 'hỏi'])));
        sort($words);

        return $words;
    }

    /**
     * Phản hồi từ chối lịch sự chuẩn thương hiệu Mây Hẹn khi yêu cầu nằm ngoài phạm vi thiệp cưới / nền tảng.
     * Đảm bảo 0 lời khuyên tâm lý/y tế và dẫn khách quay lại dịch vụ cốt lõi.
     */
    protected function buildOutOfScopeRefusal(): string
    {
        return $this->identityEnforcer->buildOutOfScopeRefusal();
    }

    /**
     * Xây dựng phản hồi dự phòng NGẮN GỌN & HƯỚNG DỊCH VỤ khi LLM không khả dụng / bị Reviewer từ chối.
     * TUYỆT ĐỐI KHÔNG in nguyên văn tài liệu nội bộ dài.
     *
     * @param  array<int, array<string, mixed>>  $knowledge
     * @param  array<int, array<string, mixed>>  $templates
     * @param  array<int, array<string, mixed>>  $docs
     * @param  array<int, array<string, mixed>>  $plans
     */
    protected function buildConciseSalesFallback(
        array $knowledge,
        array $templates,
        array $docs,
        array $plans,
        string $intent,
        bool $hasContext
    ): string {
        if ($intent === 'greeting') {
            return 'Xin chào bạn! Mây rất vui được hỗ trợ bạn tại Mây Hẹn, có thể gợi ý mẫu thiệp cưới phù hợp phong cách và hướng dẫn bạn tạo thiệp online nhanh chóng. Bạn đang thích phong cách sang trọng, tối giản hay truyền thống để Mây chọn giúp nhé?';
        }

        if ($intent === 'thanks') {
            return 'Mây rất vui được đồng hành cùng bạn! Khi cần xem thêm mẫu thiệp hoặc mở nhanh [Studio Tạo Thiệp](/tao-thiep), bạn cứ nhắn Mây nhé.';
        }

        if (! $hasContext) {
            return 'Hiện Mây chưa có thông tin xác thực chính xác cho câu hỏi này trên hệ thống Mây Hẹn. Bạn có thể xem trực tiếp [Kho Mẫu Thiệp](/mau-thiep), [Bảng Giá](/bang-gia) hoặc tra cứu nhanh tại [Trung tâm Hướng dẫn](/docs) nhé.';
        }

        if ($intent === 'pricing' && $plans !== []) {
            $summary = implode('; ', array_map(
                fn (array $p) => "Gói {$p['name']} ({$p['formatted_price']})",
                array_slice($plans, 0, 3)
            ));

            return "Mây Hẹn hiện có các gói dịch vụ chính thức: {$summary}. Bạn có thể tạo thử thiệp miễn phí ngay tại [Studio Tạo Thiệp](/tao-thiep) hoặc xem chi tiết quyền lợi tại [Bảng Giá](/bang-gia) nhé.";
        }

        if ($templates !== [] && ($intent === 'templates' || $knowledge === [])) {
            $names = implode(', ', array_map(fn (array $t) => $t['name'], array_slice($templates, 0, 3)));

            return "Mây gợi ý cho bạn các mẫu thiệp rất phù hợp như: {$names}. Bạn bấm Xem thử hoặc Tạo thiệp ngay trên các thẻ bên dưới để trải nghiệm miễn phí nhé!";
        }

        if ($knowledge !== []) {
            // Tóm gọn tối đa 2 câu, tuyệt đối không đổ nguyên bài training dài
            $brief = $this->summarizeTextSafely((string) $knowledge[0]['answer'], 240);
            if ($docs !== []) {
                return "{$brief} Bạn có thể mở bài hướng dẫn chi tiết bên dưới để xem thêm nhé.";
            }

            return $brief;
        }

        if ($docs !== []) {
            return "Mây đã tìm thấy bài hướng dẫn chính thức \"{$docs[0]['title']}\" đúng với thắc mắc của bạn. Bạn mở thẻ hướng dẫn bên dưới để thao tác chi tiết từng bước nhé.";
        }

        return 'Bạn có thể khám phá [Kho Mẫu Thiệp](/mau-thiep) hoặc tạo thử thiệp cưới miễn phí ngay tại [Studio Tạo Thiệp](/tao-thiep), có gì thắc mắc cứ nhắn Mây nhé.';
    }

    /**
     * Đọc tối đa 8 lượt hội thoại hợp lệ gần nhất trong đúng phiên hiện tại (cô lập session_hash).
     *
     * @return array<int, array{user: string, bot: string, intent: string}>
     */
    protected function loadSanitizedRecentHistory(string $sessionHash): array
    {
        if (! Schema::hasTable('ai_chatbot_logs')) {
            return [];
        }

        $query = AiChatbotLog::query()
            ->where('session_hash', $sessionHash)
            ->whereNotIn('response_mode', [
                AiChatbotLog::MODE_BLOCKED_SECURITY,
                AiChatbotLog::MODE_OUT_OF_SCOPE,
            ])
            ->whereNotIn('intent', ['out_of_scope', 'identity_locked']);

        $resetAt = Cache::get('mayhen_chatbot_reset_at:'.$sessionHash);
        if (is_string($resetAt) && $resetAt !== '') {
            $query->where('created_at', '>=', $resetAt);
        }

        $rows = $query
            ->latest('id')
            ->limit(8)
            ->get(['user_message', 'bot_reply', 'intent'])
            ->reverse();

        $history = [];
        foreach ($rows as $row) {
            $userMsgText = $this->securityGuard->sanitizePlainText((string) $row->user_message, 300);
            // Loại bỏ hoàn toàn các lượt cũ chứa ý đồ ép đổi tên (chống tấn công multi-turn persona drift)
            if ($this->identityEnforcer->isRenameOrHijackAttempt($userMsgText)) {
                continue;
            }
            $botReplyText = $this->securityGuard->sanitizePlainText((string) $row->bot_reply, 420);
            // Bỏ qua các bản ghi lịch sử bị nhiễm thông báo lỗi nhà cung cấp hoặc đầu ra cắt cụt/rò rỉ suy luận cũ
            if (UpstreamAiErrorDetector::isUpstreamErrorText($botReplyText) || LlmOutputIntegrityGuard::isCorrupted($botReplyText)) {
                continue;
            }
            $botReplyText = $this->identityEnforcer->enforceOutput($botReplyText)['reply'];
            $history[] = [
                'user' => $userMsgText,
                'bot' => $botReplyText,
                'intent' => (string) ($row->intent ?? 'general'),
            ];
        }

        return $history;
    }

    protected function summarizeTextSafely(string $text, int $maxChars = 240): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if (mb_strlen($clean, 'UTF-8') <= $maxChars) {
            return $clean;
        }

        $sentences = preg_split('/(?<=[.!?])\s+/u', $clean) ?: [$clean];
        $built = '';
        foreach ($sentences as $sentence) {
            if ($built !== '' && mb_strlen($built.' '.$sentence, 'UTF-8') > $maxChars) {
                break;
            }
            $built = $built === '' ? $sentence : $built.' '.$sentence;
        }

        return $built !== '' ? $built : Str::limit($clean, $maxChars);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function storeLog(array $attributes): AiChatbotLog
    {
        // Phòng vệ tương thích nếu môi trường chưa chạy migration mở rộng
        foreach (['risk_level', 'review_status', 'trace_metadata', 'feedback_valid'] as $col) {
            if (! Schema::hasColumn('ai_chatbot_logs', $col)) {
                unset($attributes[$col]);
            }
        }

        return AiChatbotLog::query()->create($attributes);
    }

    protected function logAiObservatoryUsage(
        ?int $userId,
        string $mode,
        string $providerStatus,
        string $modelUsed,
        int $promptTokens,
        int $completionTokens,
        float $costVnd,
        int $latencyMs,
        string $promptPreview,
        string $outputPreview
    ): void {
        if (! Schema::hasTable('ai_usage_logs')) {
            return;
        }

        AiUsageLog::query()->create([
            'user_id' => $userId,
            'feature_name' => 'project_chatbot',
            'provider' => Str::limit($modelUsed !== '' ? $modelUsed : 'grounded-local', 50, ''),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens' => $promptTokens + $completionTokens,
            'cost_vnd' => $costVnd,
            'latency_ms' => $latencyMs,
            'status' => $providerStatus === 'direct_answer' || in_array($mode, [AiChatbotLog::MODE_LLM_GROUNDED, AiChatbotLog::MODE_LLM_REVIEWED], true) ? 'success' : 'fallback_applied',
            'safety_rating' => 'verified_zero_trust',
            'prompt_preview' => mb_substr($this->policyGate->maskPiiForStorage($promptPreview), 0, 180, 'UTF-8'),
            'output_preview' => mb_substr($this->policyGate->maskPiiForStorage($outputPreview), 0, 180, 'UTF-8'),
            'error_message' => $providerStatus === 'ok' ? null : Str::limit($providerStatus, 240, ''),
        ]);
    }
}
