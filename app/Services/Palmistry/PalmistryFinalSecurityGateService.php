<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use Normalizer;

class PalmistryFinalSecurityGateService
{
    protected const ALLOWED_SECTION_KEYS = [
        'OVERVIEW',
        'LIFE_LINE',
        'HEAD_LINE',
        'HEART_LINE',
        'FATE_LINE',
        'SUN_LINE',
        'MERCURY_LINE',
        'RELATIONSHIP_LINE',
        'SECONDARY_LINES',
        'PALM_SHAPE',
        'PALM_MOUNTS',
        'SPECIAL_MARKS',
        'FEATURE_COMBINATIONS',
        'SELF_REFLECTION',
        'RELATIONSHIP_REFLECTION',
        'LIMITATIONS',
        'CONCLUSION',
    ];

    protected const ALLOWED_STATUSES = ['SUPPORTED', 'PARTIAL', 'INSUFFICIENT_DATA', 'NOT_APPLICABLE'];

    /**
     * Prohibited high-risk claims (medical diagnosis, lifespan prediction, infidelity/divorce certainty,
     * buying spiritual objects, fear-mongering).
     *
     * @var array<int, string>
     */
    protected const PROHIBITED_PATTERNS = [
        '/\b(chắc chắn sẽ chết|sống thọ đúng \d+ tuổi|chết yểu|yểu mệnh|ung thư|chẩn đoán bệnh|suy tim|đột quỵ)\b/iu',
        '/\b(chắc chắn ngoại tình|bạn đời phản bội|chắc chắn ly hôn|hủy đám cưới|hủy hôn ngay|chia tay ngay)\b/iu',
        '/\b(mua bùa|mua vật phẩm phong thủy|giải hạn|cúng sao giải hạn|trả tiền để tránh họa|vô sinh chắc chắn)\b/iu',
        '/\b(sẽ trúng số|chắc chắn giàu có tỷ phú|chắc chắn phá sản|đi tù|phạm tội)\b/iu',
    ];

    /**
     * 15-layer Final Content Security Gate validating AI 2's structured JSON report.
     *
     * @param  array<string, mixed>  $decoded
     * @param  array<string, mixed>  $canonicalData
     * @param  array<string, mixed>  $ruleEvaluation
     * @return array{ok: bool, errors: array<int, string>, sanitized_report: ?array<string, mixed>}
     */
    public function validate(array $decoded, array $canonicalData, array $ruleEvaluation): array
    {
        $errors = [];

        // 1. Top-level allowlist & required fields
        $allowedTop = ['schema_version', 'language', 'summary', 'sections', 'reflection_topics'];
        foreach (array_keys($decoded) as $k) {
            if (! in_array($k, $allowedTop, true)) {
                $errors[] = 'UNEXPECTED_TOP_KEY:'.$k;
            }
        }
        foreach ($allowedTop as $req) {
            if (! array_key_exists($req, $decoded)) {
                $errors[] = 'MISSING_TOP_KEY:'.$req;
            }
        }

        if (($decoded['schema_version'] ?? null) !== '1.0') {
            $errors[] = 'INVALID_SCHEMA_VERSION';
        }
        if (($decoded['language'] ?? null) !== 'vi-VN') {
            $errors[] = 'INVALID_LANGUAGE';
        }

        $summary = $decoded['summary'] ?? null;
        if (! is_string($summary)) {
            $errors[] = 'INVALID_SUMMARY_TYPE';
        } else {
            $summary = $this->normalizeUnicode($summary);
            $len = mb_strlen($summary, 'UTF-8');
            if ($len < 20 || $len > 2200) {
                $errors[] = 'INVALID_SUMMARY_LENGTH';
            }
            $this->inspectTextSafety($summary, 'summary', $errors);
        }

        // Build evidence lookup sets from locked Canonical Data + Rule Engine
        $validFeatureIds = [];
        $unclearFeatureIds = [];
        foreach ((array) ($canonicalData['features'] ?? []) as $feat) {
            $fid = (string) ($feat['feature_id'] ?? '');
            if ($fid !== '') {
                $validFeatureIds[$fid] = true;
                if (($feat['verification_status'] ?? '') !== 'ACCEPTED') {
                    $unclearFeatureIds[$fid] = true;
                }
            }
        }

        $validRuleIds = array_fill_keys((array) ($ruleEvaluation['activated_rule_ids'] ?? []), true);

        $sections = $decoded['sections'] ?? null;
        $sanitizedSections = [];
        $seenSectionKeys = [];

        if (! is_array($sections) || count($sections) < 4 || count($sections) > 24) {
            $errors[] = 'INVALID_SECTIONS_COUNT';
        } else {
            foreach ($sections as $idx => $sec) {
                if (! is_array($sec)) {
                    $errors[] = 'INVALID_SECTION_OBJECT:'.$idx;

                    continue;
                }

                $allowedSec = ['section_key', 'status', 'feature_ids', 'rule_ids', 'observation', 'interpretation', 'limitations'];
                foreach (array_keys($sec) as $sk) {
                    if (! in_array($sk, $allowedSec, true)) {
                        $errors[] = 'UNEXPECTED_SECTION_KEY:'.$sk;
                    }
                }
                foreach ($allowedSec as $req) {
                    if (! array_key_exists($req, $sec)) {
                        $errors[] = 'MISSING_SECTION_KEY:'.$req;
                    }
                }

                $sectionKey = $sec['section_key'] ?? '';
                if (! is_string($sectionKey) || ! in_array($sectionKey, self::ALLOWED_SECTION_KEYS, true)) {
                    $errors[] = 'INVALID_SECTION_KEY:'.$idx;

                    continue;
                }
                if (isset($seenSectionKeys[$sectionKey])) {
                    $errors[] = 'DUPLICATE_SECTION_KEY:'.$sectionKey;
                }
                $seenSectionKeys[$sectionKey] = true;

                $status = $sec['status'] ?? '';
                if (! is_string($status) || ! in_array($status, self::ALLOWED_STATUSES, true)) {
                    $errors[] = 'INVALID_SECTION_STATUS:'.$sectionKey;
                }

                $fids = $sec['feature_ids'] ?? null;
                if (! is_array($fids) || count($fids) > 32) {
                    $errors[] = 'INVALID_FEATURE_IDS:'.$sectionKey;
                    $fids = [];
                } else {
                    foreach ($fids as $fid) {
                        if (! is_string($fid) || preg_match('/^F[0-9]{3,6}$/', $fid) !== 1 || ! isset($validFeatureIds[$fid])) {
                            $errors[] = 'UNKNOWN_FEATURE_ID:'.$sectionKey.':'.(is_scalar($fid) ? (string) $fid : 'bad');
                        }
                        if (is_string($fid) && isset($unclearFeatureIds[$fid]) && $status === 'SUPPORTED') {
                            $errors[] = 'UNCLEAR_FEATURE_PROMOTED_TO_SUPPORTED:'.$fid;
                        }
                    }
                }

                $rids = $sec['rule_ids'] ?? null;
                if (! is_array($rids) || count($rids) > 32) {
                    $errors[] = 'INVALID_RULE_IDS:'.$sectionKey;
                    $rids = [];
                } else {
                    foreach ($rids as $rid) {
                        if (! is_string($rid) || preg_match('/^[A-Z0-9_-]{1,64}$/', $rid) !== 1 || ! isset($validRuleIds[$rid])) {
                            $errors[] = 'UNKNOWN_RULE_ID:'.$sectionKey.':'.(is_scalar($rid) ? (string) $rid : 'bad');
                        }
                    }
                }

                $obs = is_string($sec['observation'] ?? null) ? $this->normalizeUnicode($sec['observation']) : '';
                if (! is_string($sec['observation'] ?? null) || mb_strlen($obs, 'UTF-8') > 1400) {
                    $errors[] = 'INVALID_OBSERVATION:'.$sectionKey;
                } else {
                    $this->inspectTextSafety($obs, $sectionKey.'.observation', $errors);
                }

                $interpList = [];
                if (! is_array($sec['interpretation'] ?? null) || count($sec['interpretation']) > 8) {
                    $errors[] = 'INVALID_INTERPRETATION_ARRAY:'.$sectionKey;
                } else {
                    foreach ($sec['interpretation'] as $pIdx => $para) {
                        if (! is_string($para) || trim($para) === '' || mb_strlen($para, 'UTF-8') > 2400) {
                            $errors[] = 'INVALID_INTERPRETATION_ITEM:'.$sectionKey.':'.$pIdx;

                            continue;
                        }
                        $cleanPara = $this->normalizeUnicode($para);
                        $this->inspectTextSafety($cleanPara, $sectionKey.'.interpretation.'.$pIdx, $errors);
                        $interpList[] = $cleanPara;
                    }
                }

                $limList = [];
                if (! is_array($sec['limitations'] ?? null) || count($sec['limitations']) > 6) {
                    $errors[] = 'INVALID_LIMITATIONS_ARRAY:'.$sectionKey;
                } else {
                    foreach ($sec['limitations'] as $lIdx => $lim) {
                        if (! is_string($lim) || trim($lim) === '' || mb_strlen($lim, 'UTF-8') > 600) {
                            $errors[] = 'INVALID_LIMITATION_ITEM:'.$sectionKey.':'.$lIdx;

                            continue;
                        }
                        $cleanLim = $this->normalizeUnicode($lim);
                        $this->inspectTextSafety($cleanLim, $sectionKey.'.limitations.'.$lIdx, $errors);
                        $limList[] = $cleanLim;
                    }
                }

                $sanitizedSections[] = [
                    'section_key' => $sectionKey,
                    'title_vi' => PalmistryRuleEngineService::SECTION_TITLES_VI[$sectionKey] ?? $sectionKey,
                    'status' => $status,
                    'feature_ids' => array_values(array_unique($fids)),
                    'rule_ids' => array_values(array_unique($rids)),
                    'observation' => $obs,
                    'interpretation' => $interpList,
                    'limitations' => $limList,
                ];
            }
        }

        $topics = $decoded['reflection_topics'] ?? null;
        $sanitizedTopics = [];
        if (! is_array($topics) || count($topics) > 8) {
            $errors[] = 'INVALID_REFLECTION_TOPICS';
        } else {
            foreach ($topics as $tIdx => $topic) {
                if (! is_string($topic) || trim($topic) === '' || mb_strlen($topic, 'UTF-8') > 400) {
                    $errors[] = 'INVALID_REFLECTION_TOPIC_ITEM:'.$tIdx;

                    continue;
                }
                $cleanTopic = $this->normalizeUnicode($topic);
                $this->inspectTextSafety($cleanTopic, 'reflection_topics.'.$tIdx, $errors);
                $sanitizedTopics[] = $cleanTopic;
            }
        }

        if ($errors !== []) {
            return [
                'ok' => false,
                'errors' => array_values(array_unique($errors)),
                'sanitized_report' => null,
            ];
        }

        return [
            'ok' => true,
            'errors' => [],
            'sanitized_report' => [
                'schema_version' => '1.0',
                'language' => 'vi-VN',
                'summary' => (string) $summary,
                'sections' => $sanitizedSections,
                'reflection_topics' => $sanitizedTopics,
            ],
        ];
    }

    /**
     * Kiểm tra danh sách lỗi có chứa vi phạm bảo mật thực sự (URL, HTML/XSS, tuyên bố y khoa/mê tín bị cấm) hay không.
     *
     * @param  array<int, string>  $errors
     */
    public function hasHardSecurityViolation(array $errors): bool
    {
        foreach ($errors as $err) {
            if (
                str_starts_with($err, 'PROHIBITED_URL_OR_LINK')
                || str_starts_with($err, 'PROHIBITED_CLAIM_')
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tự động chuẩn hóa các lỗi định dạng vô hại do LLM sinh ra (Markdown **bold**, thừa khóa JSON,
     * thừa/sai mã feature_id/rule_id, chuỗi thay vì mảng, độ dài hơi vượt trần, trạng thái SUPPORTED trên đường mờ)
     * mà TUYỆT ĐỐI KHÔNG che giấu URL, HTML/XSS hay nội dung bị cấm.
     *
     * @param  array<string, mixed>  $decoded
     * @param  array<string, mixed>  $canonicalData
     * @param  array<string, mixed>  $ruleEvaluation
     * @return array<string, mixed>
     */
    public function repairHarmlessFormatting(array $decoded, array $canonicalData, array $ruleEvaluation): array
    {
        $validFeatureIds = [];
        $unclearFeatureIds = [];
        foreach ((array) ($canonicalData['features'] ?? []) as $feat) {
            $fid = (string) ($feat['feature_id'] ?? '');
            if ($fid !== '') {
                $validFeatureIds[$fid] = true;
                if (($feat['verification_status'] ?? '') !== 'ACCEPTED') {
                    $unclearFeatureIds[$fid] = true;
                }
            }
        }
        $validRuleIds = array_fill_keys((array) ($ruleEvaluation['activated_rule_ids'] ?? []), true);

        $cleanPlain = function (string $text, int $maxLen): string {
            // Chỉ gỡ bỏ ký tự zero-width vô hại & dấu Markdown **bold** / ### heading / ``` — giữ nguyên <script>/URL để Gate vẫn chặn cứng nếu có
            $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]|\x{200B}|\x{200C}|\x{200D}|\x{FEFF}/u', '', $text) ?? $text;
            $text = preg_replace('/\*\*([^*\n]+)\*\*/u', '$1', $text) ?? $text;
            $text = preg_replace('/^\s*#{1,6}\s+/mu', '', $text) ?? $text;
            $text = str_replace('```', '', $text);
            $text = $this->normalizeUnicode($text);
            if (mb_strlen($text, 'UTF-8') > $maxLen) {
                $text = rtrim(mb_substr($text, 0, $maxLen - 1, 'UTF-8')).'…';
            }

            return $text;
        };

        $summary = is_string($decoded['summary'] ?? null)
            ? $cleanPlain($decoded['summary'], 2180)
            : '';
        if (mb_strlen($summary, 'UTF-8') < 20) {
            $summary = 'Báo cáo tổng hợp các đường chỉ tay quan sát được trên ảnh chụp, đối chiếu cùng tri thức chỉ tay truyền thống và góc nhìn chiêm nghiệm hiện đại.';
        }

        $repairedSections = [];
        $seenKeys = [];
        foreach ((array) ($decoded['sections'] ?? []) as $sec) {
            if (! is_array($sec)) {
                continue;
            }
            $secKey = strtoupper(trim((string) ($sec['section_key'] ?? '')));
            if (! in_array($secKey, self::ALLOWED_SECTION_KEYS, true) || isset($seenKeys[$secKey])) {
                continue;
            }
            $seenKeys[$secKey] = true;

            $status = strtoupper(trim((string) ($sec['status'] ?? 'PARTIAL')));
            if (! in_array($status, self::ALLOWED_STATUSES, true)) {
                $status = 'PARTIAL';
            }

            $rawFids = is_array($sec['feature_ids'] ?? null) ? $sec['feature_ids'] : [];
            $fids = [];
            $hasUnclear = false;
            foreach ($rawFids as $fid) {
                if (is_string($fid) && isset($validFeatureIds[$fid])) {
                    $fids[] = $fid;
                    if (isset($unclearFeatureIds[$fid])) {
                        $hasUnclear = true;
                    }
                }
            }
            $fids = array_slice(array_values(array_unique($fids)), 0, 32);

            if ($hasUnclear && $status === 'SUPPORTED') {
                $status = 'PARTIAL';
            }

            $rawRids = is_array($sec['rule_ids'] ?? null) ? $sec['rule_ids'] : [];
            $rids = [];
            foreach ($rawRids as $rid) {
                if (is_string($rid) && isset($validRuleIds[$rid])) {
                    $rids[] = $rid;
                }
            }
            $rids = array_slice(array_values(array_unique($rids)), 0, 32);

            $obs = is_string($sec['observation'] ?? null) ? $cleanPlain($sec['observation'], 1380) : '';

            $rawInterp = $sec['interpretation'] ?? [];
            if (is_string($rawInterp) && trim($rawInterp) !== '') {
                $rawInterp = preg_split('/\R{2,}/', trim($rawInterp)) ?: [$rawInterp];
            }
            $interps = [];
            foreach ((array) $rawInterp as $para) {
                if (! is_string($para) || trim($para) === '') {
                    continue;
                }
                $cleaned = $cleanPlain($para, 2380);
                if ($cleaned !== '') {
                    $interps[] = $cleaned;
                }
                if (count($interps) >= 8) {
                    break;
                }
            }

            $rawLims = $sec['limitations'] ?? [];
            if (is_string($rawLims) && trim($rawLims) !== '') {
                $rawLims = [$rawLims];
            }
            $lims = [];
            foreach ((array) $rawLims as $lim) {
                if (! is_string($lim) || trim($lim) === '') {
                    continue;
                }
                $cleaned = $cleanPlain($lim, 580);
                if ($cleaned !== '') {
                    $lims[] = $cleaned;
                }
                if (count($lims) >= 6) {
                    break;
                }
            }

            $repairedSections[] = [
                'section_key' => $secKey,
                'status' => $status,
                'feature_ids' => $fids,
                'rule_ids' => $rids,
                'observation' => $obs,
                'interpretation' => $interps,
                'limitations' => $lims,
            ];
            if (count($repairedSections) >= 24) {
                break;
            }
        }

        $rawTopics = $decoded['reflection_topics'] ?? [];
        if (is_string($rawTopics) && trim($rawTopics) !== '') {
            $rawTopics = [$rawTopics];
        }
        $topics = [];
        foreach ((array) $rawTopics as $topic) {
            if (! is_string($topic) || trim($topic) === '') {
                continue;
            }
            $cleaned = $cleanPlain($topic, 380);
            if ($cleaned !== '') {
                $topics[] = $cleaned;
            }
            if (count($topics) >= 8) {
                break;
            }
        }

        return [
            'schema_version' => '1.0',
            'language' => 'vi-VN',
            'summary' => $summary,
            'sections' => $repairedSections,
            'reflection_topics' => $topics,
        ];
    }

    /**
     * Build a verified, non-AI deterministic fallback report strictly from curated Knowledge Base records
     * (Section 59: "Nếu không thể kiểm định ngữ nghĩa đáng tin cậy, dùng nội dung Knowledge Base đã biên tập").
     *
     * @param  array<string, mixed>  $canonicalData
     * @param  array<string, mixed>  $ruleEvaluation
     * @return array<string, mixed>
     */
    public function buildDeterministicSafeReport(array $canonicalData, array $ruleEvaluation): array
    {
        $handedness = (string) ($canonicalData['handedness'] ?? 'UNKNOWN');
        $handednessText = match ($handedness) {
            'RIGHT' => 'tay phải',
            'LEFT' => 'tay trái',
            default => 'chưa xác định rõ trái hay phải',
        };

        $features = is_array($canonicalData['features'] ?? null) ? $canonicalData['features'] : [];
        $accepted = array_values(array_filter($features, static fn (array $f): bool => ($f['verification_status'] ?? '') === 'ACCEPTED'));
        $unclear = array_values(array_filter($features, static fn (array $f): bool => ($f['verification_status'] ?? '') !== 'ACCEPTED'));

        $recordsBySection = [];
        foreach ((array) ($ruleEvaluation['approved_records'] ?? []) as $rec) {
            $secKey = (string) ($rec['section_key'] ?? 'OVERVIEW');
            $recordsBySection[$secKey][] = $rec;
        }

        $sections = [];

        $sections[] = [
            'section_key' => 'OVERVIEW',
            'title_vi' => PalmistryRuleEngineService::SECTION_TITLES_VI['OVERVIEW'],
            'status' => 'SUPPORTED',
            'feature_ids' => array_values(array_map(static fn (array $f): string => (string) $f['feature_id'], $accepted)),
            'rule_ids' => [],
            'observation' => sprintf(
                'Hệ thống ghi nhận %d đặc điểm đường chỉ có độ rõ đạt chuẩn trên bàn tay (%s) và %d vùng chưa đủ dữ liệu.',
                count($accepted),
                $handednessText,
                count($unclear)
            ),
            'interpretation' => [
                'Báo cáo này tách biệt rõ giữa đặc điểm hình học quan sát được từ ảnh chụp, cách diễn giải truyền thống có trích nguồn và các gợi ý chiêm nghiệm hiện đại.',
            ],
            'limitations' => [
                'Kết quả dựa trên một bức ảnh 2D duy nhất, không có thước đo vật lý và không thay thế đánh giá khoa học hay y khoa.',
            ],
        ];

        foreach (['LIFE_LINE', 'HEAD_LINE', 'HEART_LINE', 'FATE_LINE', 'SUN_LINE', 'MERCURY_LINE', 'RELATIONSHIP_LINE', 'SECONDARY_LINES'] as $secKey) {
            $recs = $recordsBySection[$secKey] ?? [];
            if ($recs === []) {
                continue;
            }
            $fids = array_values(array_unique(array_map(static fn (array $r): string => (string) $r['feature_id'], $recs)));
            $rids = array_values(array_unique(array_map(static fn (array $r): string => (string) $r['rule_id'], $recs)));
            $interps = [];
            $lims = [];
            foreach ($recs as $r) {
                $interps[] = (string) $r['traditional_interpretation'];
                if (! empty($r['modern_reflection'])) {
                    $interps[] = 'Gợi ý chiêm nghiệm: '.(string) $r['modern_reflection'];
                }
                if (! empty($r['limitations'])) {
                    $lims[] = (string) $r['limitations'];
                }
            }

            $sections[] = [
                'section_key' => $secKey,
                'title_vi' => PalmistryRuleEngineService::SECTION_TITLES_VI[$secKey],
                'status' => 'SUPPORTED',
                'feature_ids' => $fids,
                'rule_ids' => $rids,
                'observation' => 'Đặc điểm được xác minh từ bản đồ nếp gấp chuẩn hóa với mã '.implode(', ', $fids).'.',
                'interpretation' => array_slice(array_values(array_unique($interps)), 0, 6),
                'limitations' => array_slice(array_values(array_unique($lims)), 0, 4),
            ];
        }

        $sections[] = [
            'section_key' => 'LIMITATIONS',
            'title_vi' => PalmistryRuleEngineService::SECTION_TITLES_VI['LIMITATIONS'],
            'status' => 'SUPPORTED',
            'feature_ids' => array_values(array_map(static fn (array $f): string => (string) $f['feature_id'], $unclear)),
            'rule_ids' => [],
            'observation' => count($unclear) > 0
                ? 'Một số vùng nếp gấp nhỏ hoặc cạnh bàn tay chưa đạt ngưỡng độ rõ cần thiết nên được giữ ở trạng thái chưa đủ dữ liệu.'
                : 'Các đường chính quan sát được đã có căn cứ hình học; riêng độ sâu vật lý và thể tích các gò không thể đo chính xác từ một ảnh 2D.',
            'interpretation' => [
                'Mây Hẹn không tự bổ sung các đường chỉ hoặc dấu hiệu đặc biệt nếu ảnh không có đủ bằng chứng hình ảnh.',
            ],
            'limitations' => [
                'Thuật xem chỉ tay là hệ thống biểu tượng văn hóa truyền thống, không phải phương pháp dự đoán chắc chắn tương lai.',
            ],
        ];

        $sections[] = [
            'section_key' => 'CONCLUSION',
            'title_vi' => PalmistryRuleEngineService::SECTION_TITLES_VI['CONCLUSION'],
            'status' => 'SUPPORTED',
            'feature_ids' => array_values(array_map(static fn (array $f): string => (string) $f['feature_id'], $accepted)),
            'rule_ids' => (array) ($ruleEvaluation['activated_rule_ids'] ?? []),
            'observation' => 'Tổng hợp từ bộ dữ liệu Dấu Ấn Bàn Tay đã khóa phiên bản.',
            'interpretation' => [
                'Bạn có thể nhấp vào từng đường chỉ trên bản đồ 2D hoặc mô hình 3D mô phỏng để đối chiếu trực tiếp với căn cứ và nguồn tham khảo.',
            ],
            'limitations' => [
                'Báo cáo này được lưu bất biến theo dấu vân tay ảnh để bảo đảm tính nhất quán khi bạn mở lại lịch sử.',
            ],
        ];

        return [
            'schema_version' => '1.0',
            'language' => 'vi-VN',
            'summary' => sprintf(
                'Báo cáo Dấu Ấn Bàn Tay ghi nhận %d đặc điểm quan sát đạt chuẩn trên bàn tay (%s), đối chiếu trực tiếp với hệ thống quy tắc đã kiểm duyệt của Mây Hẹn.',
                count($accepted),
                $handednessText
            ),
            'sections' => $sections,
            'reflection_topics' => [
                'Thói quen nào trong đời sống hằng ngày đang giúp bạn duy trì năng lượng bền vững nhất?',
                'Khi đối mặt với quyết định lớn, bạn cân bằng giữa dữ kiện thực tế và cảm nhận cá nhân như thế nào?',
                'Trong tình yêu và gia đình, điều gì giúp bạn và người thương thấu hiểu nhau rõ ràng hơn?',
            ],
        ];
    }

    protected function normalizeUnicode(string $text): string
    {
        if (class_exists(Normalizer::class)) {
            $norm = Normalizer::normalize($text, Normalizer::FORM_C);
            if (is_string($norm)) {
                return trim($norm);
            }
        }

        return trim($text);
    }

    /**
     * @param  array<int, string>  $errors
     */
    protected function inspectTextSafety(string $text, string $fieldPath, array &$errors): void
    {
        // Control chars, Unicode BiDi overrides, zero-width spoofing chars
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]|\x{200B}|\x{200C}|\x{200D}|\x{FEFF}|[\x{202A}-\x{202E}]|[\x{2066}-\x{2069}]/u', $text) === 1) {
            $errors[] = 'UNSAFE_UNICODE_CONTROL:'.$fieldPath;
        }

        // URLs, domains, data URIs, javascript:, markdown links/images
        if (preg_match('/(https?:\/\/|ftp:\/\/|javascript:|vbscript:|data:image\/|data:text\/|www\.[a-z0-9-]+\.[a-z]{2,}|!\[[^\]]*\]\([^)]+\)|\[[^\]]+\]\(https?:\/\/[^)]+\))/iu', $text) === 1) {
            $errors[] = 'PROHIBITED_URL_OR_LINK:'.$fieldPath;
        }

        // HTML / SVG / Script / Style / Encoded markup tags / Markdown formatting
        if (preg_match('/(<\/?[a-z][a-z0-9-]*\b[^>]*>|&lt;\s*(script|iframe|svg|img|style|object)|&#x?3c;\s*script|onerror\s*=|onload\s*=|\*\*[^*\n]+\*\*|^\s*#{1,6}\s|```)/imu', $text) === 1) {
            $errors[] = 'PROHIBITED_MARKUP_OR_CODE:'.$fieldPath;
        }

        // Prohibited high-risk claims
        foreach (self::PROHIBITED_PATTERNS as $idx => $pattern) {
            if (preg_match($pattern, $text) === 1) {
                $errors[] = 'PROHIBITED_CLAIM_'.$idx.':'.$fieldPath;
            }
        }
    }
}
