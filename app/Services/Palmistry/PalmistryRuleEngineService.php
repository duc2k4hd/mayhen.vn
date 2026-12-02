<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Models\PalmistryCanonicalData;
use App\Models\PalmistryRule;

class PalmistryRuleEngineService
{
    /**
     * Backend-defined Vietnamese titles for all 17 canonical report sections.
     * AI 2 is never allowed to invent arbitrary HTML headings or section names.
     *
     * @var array<string, string>
     */
    public const SECTION_TITLES_VI = [
        'OVERVIEW' => 'Tổng Quan Bàn Tay',
        'LIFE_LINE' => 'Đường Sinh Đạo',
        'HEAD_LINE' => 'Đường Trí Đạo',
        'HEART_LINE' => 'Đường Tâm Đạo',
        'FATE_LINE' => 'Đường Vận Mệnh',
        'SUN_LINE' => 'Đường Thái Dương',
        'MERCURY_LINE' => 'Đường Thủy Tinh',
        'RELATIONSHIP_LINE' => 'Đường Hôn Nhân & Gắn Kết',
        'SECONDARY_LINES' => 'Các Đường Phụ Quan Sát Được',
        'PALM_SHAPE' => 'Hình Dáng & Tỷ Lệ Bàn Tay',
        'PALM_MOUNTS' => 'Các Vùng Gò Bàn Tay',
        'SPECIAL_MARKS' => 'Dấu Hiệu Đặc Biệt',
        'FEATURE_COMBINATIONS' => 'Sự Kết Hợp Giữa Các Đường',
        'SELF_REFLECTION' => 'Chủ Đề Khám Phá Bản Thân',
        'RELATIONSHIP_REFLECTION' => 'Tình Yêu & Giao Tiếp',
        'LIMITATIONS' => 'Những Phần Chưa Đủ Dữ Liệu',
        'CONCLUSION' => 'Tổng Kết Dấu Ấn Bàn Tay',
    ];

    /**
     * Deterministically evaluate ACTIVE rules against locked Canonical Palm Data.
     *
     * @return array{
     *   activated_rule_ids: array<int, string>,
     *   approved_records: array<int, array<string, mixed>>,
     *   allowed_section_keys: array<int, string>,
     *   fixed_facts: array<int, string>,
     *   sources_index: array<string, array<string, mixed>>,
     *   feature_rule_map: array<string, array<int, string>>
     * }
     */
    public function evaluate(PalmistryCanonicalData $canonical): array
    {
        $data = is_array($canonical->data_json) ? $canonical->data_json : [];
        $features = is_array($data['features'] ?? null) ? $data['features'] : [];
        $handedness = (string) ($data['handedness'] ?? 'UNKNOWN');

        $activeRules = PalmistryRule::query()
            ->with('source')
            ->where('status', 'ACTIVE')
            ->orderBy('rule_key')
            ->get();

        $activatedRuleIds = [];
        $approvedRecords = [];
        $sourcesIndex = [];
        $featureRuleMap = [];
        $fixedFacts = [];

        $handednessVi = match ($handedness) {
            'RIGHT' => 'Ảnh chụp là bàn tay phải.',
            'LEFT' => 'Ảnh chụp là bàn tay trái.',
            default => 'Góc chụp chưa đủ căn cứ để phân biệt tay trái hay tay phải.',
        };
        $fixedFacts[] = $handednessVi;

        $supportedSections = ['OVERVIEW', 'PALM_SHAPE', 'PALM_MOUNTS', 'SELF_REFLECTION', 'RELATIONSHIP_REFLECTION', 'LIMITATIONS', 'CONCLUSION'];

        foreach ($features as $feature) {
            $fid = (string) ($feature['feature_id'] ?? '');
            $type = (string) ($feature['feature_type'] ?? '');
            $visibility = (string) ($feature['visibility'] ?? 'UNCLEAR');
            $status = (string) ($feature['verification_status'] ?? 'INSUFFICIENT_EVIDENCE');
            $attrs = is_array($feature['attributes'] ?? null) ? $feature['attributes'] : [];
            $labelVi = PalmistryCanonicalDataService::FEATURE_LABELS_VI[$type] ?? 'Đường chỉ';

            if ($status !== 'ACCEPTED') {
                $fixedFacts[] = "{$labelVi}: chưa nhìn thấy rõ trong góc chụp này.";

                continue;
            }

            $visVi = $visibility === 'CLEAR' ? 'hiện rõ nét' : 'hiện rõ một phần';
            $lenVi = match ((string) ($attrs['relative_length'] ?? '')) {
                'LONG' => ', chạy khá dài',
                'MEDIUM' => ', độ dài vừa phải',
                'SHORT' => ', chạy gọn ngắn',
                default => '',
            };
            $curveVi = match ((string) ($attrs['curvature'] ?? '')) {
                'CURVED' => ', đường nét uốn cong mềm',
                'STRAIGHT' => ', đường nét chạy thẳng',
                'MIXED' => ', đường nét kết hợp thẳng và cong nhẹ',
                default => '',
            };
            $fixedFacts[] = "{$labelVi}: {$visVi}{$lenVi}{$curveVi}.";

            $sectionForType = PalmistryCanonicalDataService::FEATURE_PALETTE[$type]['section_key'] ?? null;
            if ($sectionForType && ! in_array($sectionForType, $supportedSections, true)) {
                $supportedSections[] = $sectionForType;
            }

            foreach ($activeRules as $rule) {
                if ($rule->feature_type !== $type) {
                    continue;
                }
                if (! $this->matchesCondition($rule->condition_json ?? [], $visibility, $attrs)) {
                    continue;
                }

                $rk = $rule->rule_key;
                $activatedRuleIds[] = $rk;
                $featureRuleMap[$fid] = array_values(array_unique(array_merge($featureRuleMap[$fid] ?? [], [$rk])));

                $sourceObj = $rule->source;
                if ($sourceObj) {
                    $sourcesIndex[$sourceObj->source_key] = [
                        'source_key' => $sourceObj->source_key,
                        'title' => $sourceObj->title,
                        'author' => $sourceObj->author,
                        'edition' => $sourceObj->edition,
                        'reference' => $sourceObj->reference,
                        'method_family' => $sourceObj->method_family,
                        'license' => $sourceObj->license,
                        'limitations' => $sourceObj->limitations,
                    ];
                }

                $approvedRecords[] = [
                    'rule_id' => $rk,
                    'feature_id' => $fid,
                    'feature_type' => $type,
                    'feature_label_vi' => $labelVi,
                    'section_key' => $sectionForType ?? 'OVERVIEW',
                    'source_key' => $sourceObj?->source_key ?? 'SRC_INTERNAL',
                    'source_title' => $sourceObj?->title ?? 'Nguồn tổng hợp Mây Hẹn',
                    'source_author' => $sourceObj?->author ?? 'Mây Hẹn Editorial',
                    'traditional_interpretation' => $rule->traditional_interpretation,
                    'modern_reflection' => $rule->modern_reflection,
                    'contraindications' => $rule->contraindications,
                    'limitations' => $rule->limitations,
                ];
            }
        }

        // Keep canonical section ordering
        $orderedAllowed = [];
        foreach (array_keys(self::SECTION_TITLES_VI) as $key) {
            if (in_array($key, $supportedSections, true)) {
                $orderedAllowed[] = $key;
            }
        }

        $activatedRuleIds = array_values(array_unique($activatedRuleIds));
        sort($activatedRuleIds);

        return [
            'activated_rule_ids' => $activatedRuleIds,
            'approved_records' => $approvedRecords,
            'allowed_section_keys' => $orderedAllowed,
            'fixed_facts' => $fixedFacts,
            'sources_index' => $sourcesIndex,
            'feature_rule_map' => $featureRuleMap,
        ];
    }

    /**
     * @param  array<string, mixed>  $conditions
     * @param  array<string, mixed>  $attrs
     */
    protected function matchesCondition(array $conditions, string $visibility, array $attrs): bool
    {
        foreach ($conditions as $key => $allowed) {
            $allowedList = is_array($allowed) ? $allowed : [$allowed];
            $actual = $key === 'visibility' ? $visibility : ($attrs[$key] ?? null);
            if ($actual === null || ! in_array($actual, $allowedList, true)) {
                return false;
            }
        }

        return true;
    }
}
