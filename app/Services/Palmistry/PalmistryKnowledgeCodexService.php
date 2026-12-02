<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use RuntimeException;

/**
 * Zero-Token Deterministic Codex Retrieval Engine.
 *
 * Instead of dumping a huge 15,000-token palmistry book into AI 2 on every request,
 * this service runs in pure PHP (~2ms, 0 LLM tokens) against the locked Canonical Palm Data
 * and selects ONLY the exact traditional folk + classical + modern practical codex entries
 * that match the user's real palm geometry, line morphology, and gender/dominant-hand profile.
 */
class PalmistryKnowledgeCodexService
{
    /** @var array<string, mixed>|null */
    protected static ?array $cachedCodex = null;

    /**
     * Load and cache the structured Traditional & Modern Palmistry Codex JSON.
     *
     * @return array<string, mixed>
     */
    public function loadCodex(): array
    {
        if (self::$cachedCodex !== null) {
            return self::$cachedCodex;
        }

        $path = dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'knowledge'.DIRECTORY_SEPARATOR.'palmistry'.DIRECTORY_SEPARATOR.'codex-v1.json';
        if (! is_file($path)) {
            throw new RuntimeException('Palmistry codex file is missing: '.$path);
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Palmistry codex JSON is invalid.');
        }

        self::$cachedCodex = $decoded;

        return $decoded;
    }

    /**
     * Deterministically retrieve a compact, token-optimized bundle of matched traditional + modern codex rules
     * for a specific locked Canonical Palm Data snapshot + optional overlay polylines.
     *
     * @param  array<string, mixed>  $canonicalData
     * @param  array<string, mixed>|null  $overlayPayload
     * @return array<string, mixed>
     */
    public function selectForCanonical(array $canonicalData, ?array $overlayPayload = null): array
    {
        $codex = $this->loadCodex();
        $features = is_array($canonicalData['features'] ?? null) ? $canonicalData['features'] : [];
        $acceptedByType = [];

        foreach ($features as $feature) {
            if (! is_array($feature) || ($feature['verification_status'] ?? '') !== 'ACCEPTED') {
                continue;
            }
            $type = (string) ($feature['feature_type'] ?? '');
            if ($type !== '' && ! isset($acceptedByType[$type])) {
                $acceptedByType[$type] = $feature;
            }
        }

        // 1. Hand shape from measured palm_aspect_ratio
        $aspect = (float) ($canonicalData['palm_aspect_ratio'] ?? 0.82);
        $shapeKey = match (true) {
            $aspect >= 0.88 => 'SQUARE_EARTH_METAL',
            $aspect < 0.76 => 'ELONGATED_WOOD_WATER',
            default => 'BALANCED_FIRE',
        };
        $handShape = is_array($codex['hand_shapes'][$shapeKey] ?? null)
            ? $codex['hand_shapes'][$shapeKey]
            : [];

        // 2. Per-line selective matching (only patterns actually present on this hand)
        $linePatterns = is_array($codex['line_patterns'] ?? null) ? $codex['line_patterns'] : [];
        $matchedLines = [];

        // LIFE_LINE
        if (isset($acceptedByType['LIFE_LINE'])) {
            $attrs = is_array($acceptedByType['LIFE_LINE']['attributes'] ?? null) ? $acceptedByType['LIFE_LINE']['attributes'] : [];
            $matchedLines['LIFE_LINE'] = $this->matchLifeLine($linePatterns['LIFE_LINE'] ?? [], $attrs);
        }

        // HEAD_LINE
        if (isset($acceptedByType['HEAD_LINE'])) {
            $attrs = is_array($acceptedByType['HEAD_LINE']['attributes'] ?? null) ? $acceptedByType['HEAD_LINE']['attributes'] : [];
            $matchedLines['HEAD_LINE'] = $this->matchHeadLine($linePatterns['HEAD_LINE'] ?? [], $attrs);
        }

        // HEART_LINE
        if (isset($acceptedByType['HEART_LINE'])) {
            $attrs = is_array($acceptedByType['HEART_LINE']['attributes'] ?? null) ? $acceptedByType['HEART_LINE']['attributes'] : [];
            $matchedLines['HEART_LINE'] = $this->matchHeartLine($linePatterns['HEART_LINE'] ?? [], $attrs);
        }

        // FATE_LINE (present OR absent — both carry important traditional meaning!)
        if (isset($acceptedByType['FATE_LINE'])) {
            $attrs = is_array($acceptedByType['FATE_LINE']['attributes'] ?? null) ? $acceptedByType['FATE_LINE']['attributes'] : [];
            $fateKey = (($attrs['continuity'] ?? '') === 'POSSIBLY_INTERRUPTED' || ($attrs['branching'] ?? '') === 'VISIBLE')
                ? 'INTERRUPTED_OR_BRANCHED'
                : 'CLEAR_CONTINUOUS';
            if (isset($linePatterns['FATE_LINE'][$fateKey])) {
                $matchedLines['FATE_LINE'] = [$linePatterns['FATE_LINE'][$fateKey]];
            }
        } elseif (isset($linePatterns['FATE_LINE']['ABSENT'])) {
            $matchedLines['FATE_LINE'] = [$linePatterns['FATE_LINE']['ABSENT']];
        }

        // Optional visible secondary major lines (only included if actually detected!)
        foreach (['SUN_LINE', 'MERCURY_LINE', 'RELATIONSHIP_LINE'] as $optType) {
            if (isset($acceptedByType[$optType]) && isset($linePatterns[$optType]['VISIBLE'])) {
                $matchedLines[$optType] = [$linePatterns[$optType]['VISIBLE']];
            }
        }

        // 3. Geometric & Cross-Line Combinations (0-token PHP geometry analysis!)
        $matchedCombinations = [];
        $allCombos = is_array($codex['combinations'] ?? null) ? $codex['combinations'] : [];

        // 3a. Head-Life start proximity (if overlay points exist for both)
        $headLifeRel = $this->detectHeadLifeStartRelation($overlayPayload);
        if ($headLifeRel === 'JOINED' && isset($allCombos['HEAD_LIFE_JOINED'])) {
            $matchedCombinations['HEAD_LIFE_JOINED'] = $allCombos['HEAD_LIFE_JOINED'];
        } elseif ($headLifeRel === 'SEPARATED' && isset($allCombos['HEAD_LIFE_SEPARATED'])) {
            $matchedCombinations['HEAD_LIFE_SEPARATED'] = $allCombos['HEAD_LIFE_SEPARATED'];
        }

        // 3b. Traditional Letter M combination (Life + Head + Heart + Fate all accepted)
        if (
            isset($acceptedByType['LIFE_LINE'], $acceptedByType['HEAD_LINE'], $acceptedByType['HEART_LINE'], $acceptedByType['FATE_LINE'])
            && isset($allCombos['LETTER_M_PATTERN'])
        ) {
            $matchedCombinations['LETTER_M_PATTERN'] = $allCombos['LETTER_M_PATTERN'];
        }

        // 3c. Money Triangle / Tài Khố (Head + Fate + Mercury all accepted)
        if (
            isset($acceptedByType['HEAD_LINE'], $acceptedByType['FATE_LINE'], $acceptedByType['MERCURY_LINE'])
            && isset($allCombos['MONEY_TRIANGLE_PATTERN'])
        ) {
            $matchedCombinations['MONEY_TRIANGLE_PATTERN'] = $allCombos['MONEY_TRIANGLE_PATTERN'];
        }

        // 3d. Mind vs Heart balance (Head + Heart curvature)
        if (isset($acceptedByType['HEAD_LINE'], $acceptedByType['HEART_LINE'])) {
            $headCurve = (string) ($acceptedByType['HEAD_LINE']['attributes']['curvature'] ?? 'UNKNOWN');
            $heartCurve = (string) ($acceptedByType['HEART_LINE']['attributes']['curvature'] ?? 'UNKNOWN');

            if ($headCurve === 'STRAIGHT' && $heartCurve === 'CURVED' && isset($allCombos['MIND_HEART_STRAIGHT_CURVED'])) {
                $matchedCombinations['MIND_HEART_STRAIGHT_CURVED'] = $allCombos['MIND_HEART_STRAIGHT_CURVED'];
            } elseif (in_array($headCurve, ['CURVED', 'MIXED'], true) && $heartCurve === 'CURVED' && isset($allCombos['MIND_HEART_CURVED_CURVED'])) {
                $matchedCombinations['MIND_HEART_CURVED_CURVED'] = $allCombos['MIND_HEART_CURVED_CURVED'];
            } elseif ($headCurve === 'STRAIGHT' && $heartCurve === 'STRAIGHT' && isset($allCombos['MIND_HEART_STRAIGHT_STRAIGHT'])) {
                $matchedCombinations['MIND_HEART_STRAIGHT_STRAIGHT'] = $allCombos['MIND_HEART_STRAIGHT_STRAIGHT'];
            }
        }

        // 4. Synthesize compact life-pillars digest so AI 2 hits every practical question with minimal prompt tokens
        $tensions = [];
        $advices = [];
        if (! empty($handShape['current_tension'])) {
            $tensions[] = (string) $handShape['current_tension'];
        }
        if (! empty($handShape['practical_advice'])) {
            $advices[] = (string) $handShape['practical_advice'];
        }

        foreach ($matchedLines as $entries) {
            foreach ($entries as $entry) {
                if (! empty($entry['current_tension'])) {
                    $tensions[] = (string) $entry['current_tension'];
                }
                if (! empty($entry['practical_advice'])) {
                    $advices[] = (string) $entry['practical_advice'];
                }
            }
        }

        return [
            'codex_version' => (string) ($codex['codex_version'] ?? '1.0'),
            'hand_shape' => $handShape,
            'matched_lines' => $matchedLines,
            'matched_combinations' => $matchedCombinations,
            'mounts_note' => (string) ($codex['mounts_summary'] ?? ''),
            'key_tensions_detected' => array_slice(array_values(array_unique($tensions)), 0, 5),
            'key_practical_advices' => array_slice(array_values(array_unique($advices)), 0, 5),
        ];
    }

    /**
     * Format the selected codex into a compact, ultra-token-efficient plain-text block for AI 2.
     * Typically stays under ~900–1,200 tokens instead of sending a 15,000+ token reference book.
     *
     * @param  array<string, mixed>  $selectedCodex
     */
    public function formatCompactPromptBlock(array $selectedCodex): string
    {
        $lines = [];
        $lines[] = 'SELECTED_TRADITIONAL_AND_MODERN_CODEX (MATCHED 100% TO THIS HAND — USE AS AUTHORITATIVE GROUNDING):';

        $shape = is_array($selectedCodex['hand_shape'] ?? null) ? $selectedCodex['hand_shape'] : [];
        if ($shape !== []) {
            $lines[] = '- HINH DANG BAN TAY: '.($shape['label'] ?? '');
            $lines[] = '  + Co thu/Dan gian: '.($shape['traditional'] ?? '');
            $lines[] = '  + Cong viec/Tai chinh: '.($shape['career_finance'] ?? '');
            $lines[] = '  + Tinh yeu/Hon nhan: '.($shape['love_marriage'] ?? '');
        }

        $matchedLines = is_array($selectedCodex['matched_lines'] ?? null) ? $selectedCodex['matched_lines'] : [];
        foreach ($matchedLines as $type => $entries) {
            $label = PalmistryCanonicalDataService::FEATURE_LABELS_VI[$type] ?? $type;
            $lines[] = '- '.$label.':';
            foreach ((array) $entries as $idx => $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                if (! empty($entry['traditional'])) {
                    $lines[] = '  + Xua: '.$entry['traditional'];
                }
                if (! empty($entry['career_finance'])) {
                    $lines[] = '  + Viec/Tien: '.$entry['career_finance'];
                }
                if (! empty($entry['love_marriage']) && $idx === 0) {
                    $lines[] = '  + Tinh/Gia dao: '.$entry['love_marriage'];
                }
                if (! empty($entry['current_tension']) && $idx === 0) {
                    $lines[] = '  + Nut that: '.$entry['current_tension'];
                }
                if (! empty($entry['practical_advice']) && $idx === 0) {
                    $lines[] = '  + Loi khuyen: '.$entry['practical_advice'];
                }
            }
        }

        $combos = is_array($selectedCodex['matched_combinations'] ?? null) ? $selectedCodex['matched_combinations'] : [];
        if ($combos !== []) {
            $lines[] = '- TO HOP & GIAO CAT PHAT HIEN TU HINH HOC:';
            foreach ($combos as $combo) {
                if (! is_array($combo)) {
                    continue;
                }
                $lines[] = '  + '.($combo['label'] ?? '').': '.($combo['traditional'] ?? '').' | Hien dai: '.($combo['modern_meaning'] ?? '').' | Loi khuyen: '.($combo['advice'] ?? '');
            }
        }

        if (! empty($selectedCodex['mounts_note'])) {
            $lines[] = '- GO BAN TAY (BAT QUAI): '.$selectedCodex['mounts_note'];
        }

        return implode("\n", $lines);
    }

    /**
     * Build a compact Canonical Palm Data array for AI 2 by stripping verbose raw geometry/CV telemetry
     * (saves ~400-700 tokens per request while keeping 100% of verified semantic evidence).
     *
     * @param  array<string, mixed>  $canonicalData
     * @return array<string, mixed>
     */
    public function compactCanonicalForWriter(array $canonicalData): array
    {
        $compactFeatures = [];
        foreach ((array) ($canonicalData['features'] ?? []) as $feat) {
            if (! is_array($feat)) {
                continue;
            }
            $compactFeatures[] = [
                'feature_id' => $feat['feature_id'] ?? '',
                'feature_type' => $feat['feature_type'] ?? '',
                'visibility' => $feat['visibility'] ?? 'UNCLEAR',
                'verification_status' => $feat['verification_status'] ?? 'INSUFFICIENT_EVIDENCE',
                'attributes' => $feat['attributes'] ?? [],
            ];
        }

        return [
            'handedness' => $canonicalData['handedness'] ?? 'UNKNOWN',
            'palm_aspect_ratio' => $canonicalData['palm_aspect_ratio'] ?? null,
            'user_profile' => $canonicalData['user_profile'] ?? null,
            'features' => $compactFeatures,
            'limitations' => $canonicalData['limitations'] ?? [],
        ];
    }

    /**
     * @param  array<string, array<string, string>>  $patterns
     * @param  array<string, mixed>  $attrs
     * @return array<int, array<string, string>>
     */
    protected function matchLifeLine(array $patterns, array $attrs): array
    {
        $out = [];
        $len = (string) ($attrs['relative_length'] ?? 'UNKNOWN');
        $curve = (string) ($attrs['curvature'] ?? 'UNKNOWN');
        $cont = (string) ($attrs['continuity'] ?? 'UNKNOWN');
        $branch = (string) ($attrs['branching'] ?? 'UNKNOWN');

        if ($len === 'LONG' && $curve === 'CURVED' && isset($patterns['LONG_CURVED'])) {
            $out[] = $patterns['LONG_CURVED'];
        } elseif (($len === 'SHORT' || $curve === 'STRAIGHT') && isset($patterns['SHORT_OR_STRAIGHT'])) {
            $out[] = $patterns['SHORT_OR_STRAIGHT'];
        } elseif (isset($patterns['DEFAULT'])) {
            $out[] = $patterns['DEFAULT'];
        }

        if ($cont === 'POSSIBLY_INTERRUPTED' && isset($patterns['INTERRUPTED'])) {
            $out[] = $patterns['INTERRUPTED'];
        } elseif ($branch === 'VISIBLE' && isset($patterns['BRANCHED'])) {
            $out[] = $patterns['BRANCHED'];
        }

        return array_slice($out, 0, 2);
    }

    /**
     * @param  array<string, array<string, string>>  $patterns
     * @param  array<string, mixed>  $attrs
     * @return array<int, array<string, string>>
     */
    protected function matchHeadLine(array $patterns, array $attrs): array
    {
        $out = [];
        $len = (string) ($attrs['relative_length'] ?? 'UNKNOWN');
        $curve = (string) ($attrs['curvature'] ?? 'UNKNOWN');
        $cont = (string) ($attrs['continuity'] ?? 'UNKNOWN');
        $branch = (string) ($attrs['branching'] ?? 'UNKNOWN');

        if ($curve === 'STRAIGHT' && isset($patterns['STRAIGHT'])) {
            $out[] = $patterns['STRAIGHT'];
        } elseif (in_array($curve, ['CURVED', 'MIXED'], true) && isset($patterns['CURVED_OR_MIXED'])) {
            $out[] = $patterns['CURVED_OR_MIXED'];
        }

        if ($cont === 'POSSIBLY_INTERRUPTED' && isset($patterns['INTERRUPTED'])) {
            $out[] = $patterns['INTERRUPTED'];
        } elseif ($branch === 'VISIBLE' && isset($patterns['BRANCHED'])) {
            $out[] = $patterns['BRANCHED'];
        } elseif ($len === 'LONG' && isset($patterns['LONG'])) {
            $out[] = $patterns['LONG'];
        } elseif ($len === 'SHORT' && isset($patterns['SHORT'])) {
            $out[] = $patterns['SHORT'];
        }

        return array_slice($out, 0, 2);
    }

    /**
     * @param  array<string, array<string, string>>  $patterns
     * @param  array<string, mixed>  $attrs
     * @return array<int, array<string, string>>
     */
    protected function matchHeartLine(array $patterns, array $attrs): array
    {
        $out = [];
        $curve = (string) ($attrs['curvature'] ?? 'UNKNOWN');
        $cont = (string) ($attrs['continuity'] ?? 'UNKNOWN');
        $branch = (string) ($attrs['branching'] ?? 'UNKNOWN');

        if ($curve === 'STRAIGHT' && isset($patterns['STRAIGHT'])) {
            $out[] = $patterns['STRAIGHT'];
        } elseif (isset($patterns['CURVED'])) {
            $out[] = $patterns['CURVED'];
        }

        if ($cont === 'POSSIBLY_INTERRUPTED' && isset($patterns['INTERRUPTED'])) {
            $out[] = $patterns['INTERRUPTED'];
        } elseif ($branch === 'VISIBLE' && isset($patterns['BRANCHED'])) {
            $out[] = $patterns['BRANCHED'];
        }

        return array_slice($out, 0, 2);
    }

    /**
     * Geometrically detect whether HEAD_LINE and LIFE_LINE start close together (joined) or separated.
     *
     * @param  array<string, mixed>|null  $overlayPayload
     */
    protected function detectHeadLifeStartRelation(?array $overlayPayload): ?string
    {
        if (! is_array($overlayPayload) || ! is_array($overlayPayload['lines'] ?? null)) {
            return null;
        }

        $lifePts = null;
        $headPts = null;
        foreach ($overlayPayload['lines'] as $line) {
            if (! is_array($line) || ($line['verification_status'] ?? '') !== 'ACCEPTED') {
                continue;
            }
            $pts = is_array($line['points'] ?? null) ? $line['points'] : [];
            if (count($pts) < 2) {
                continue;
            }
            if (($line['feature_type'] ?? '') === 'LIFE_LINE' && $lifePts === null) {
                $lifePts = $pts;
            } elseif (($line['feature_type'] ?? '') === 'HEAD_LINE' && $headPts === null) {
                $headPts = $pts;
            }
        }

        if ($lifePts === null || $headPts === null) {
            return null;
        }

        // Compare closest endpoint pair between Life and Head lines (robust regardless of trace direction)
        $lifeEnds = [$lifePts[0], $lifePts[count($lifePts) - 1]];
        $headEnds = [$headPts[0], $headPts[count($headPts) - 1]];

        $minDist = 999.0;
        foreach ($lifeEnds as $lp) {
            foreach ($headEnds as $hp) {
                $dx = ((float) ($lp['x'] ?? 0)) - ((float) ($hp['x'] ?? 0));
                $dy = ((float) ($lp['y'] ?? 0)) - ((float) ($hp['y'] ?? 0));
                $dist = sqrt($dx * $dx + $dy * $dy);
                if ($dist < $minDist) {
                    $minDist = $dist;
                }
            }
        }

        if ($minDist <= 0.045) {
            return 'JOINED';
        }
        if ($minDist >= 0.075 && $minDist <= 0.30) {
            return 'SEPARATED';
        }

        return null;
    }
}
