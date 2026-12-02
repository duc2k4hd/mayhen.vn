<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Enums\PalmistryErrorCode;

class PalmistryVisionValidatorService
{
    protected const DECISIONS = ['PASS', 'REJECT', 'UNCERTAIN'];

    protected const REASON_CODES = [
        'NO_HAND',
        'MULTIPLE_HANDS',
        'NOT_PALM_VIEW',
        'PARTIAL_PALM',
        'BLUR',
        'LOW_LIGHT',
        'OVEREXPOSURE',
        'OCCLUSION',
        'ARTIFICIAL_HAND',
        'SYNTHETIC_SUSPECTED',
        'IRRELEVANT_IMAGE',
        'INSUFFICIENT_CREASE_DETAIL',
        'ANATOMY_INCONSISTENT',
        'SUSPICIOUS_INSTRUCTIONS',
        'UNCERTAIN_AUTHENTICITY',
    ];

    protected const SUBJECT_TYPES = ['LIKELY_HUMAN_PALM_PHOTO', 'ARTIFICIAL', 'ILLUSTRATION', 'OTHER', 'UNKNOWN'];

    protected const QUALITY_LEVELS = ['ACCEPTABLE', 'POOR', 'UNKNOWN'];

    protected const OCCLUSION_LEVELS = ['NONE', 'MINOR', 'MAJOR', 'UNKNOWN'];

    protected const CREASE_VISIBILITIES = ['CLEAR', 'PARTIAL', 'POOR', 'UNKNOWN'];

    protected const AUTHENTICITY_LEVELS = ['NO_OBVIOUS_ARTIFICIAL_SIGN', 'SUSPICIOUS', 'UNCERTAIN'];

    protected const HANDEDNESS = ['LEFT', 'RIGHT', 'UNKNOWN'];

    protected const FEATURE_TYPES = [
        'LIFE_LINE',
        'HEAD_LINE',
        'HEART_LINE',
        'FATE_LINE',
        'SUN_LINE',
        'MERCURY_LINE',
        'RELATIONSHIP_LINE',
        'SECONDARY_CREASE',
        'UNKNOWN_CREASE',
    ];

    protected const FEATURE_VISIBILITIES = ['CLEAR', 'PARTIAL', 'UNCLEAR', 'NOT_VISIBLE'];

    protected const RELATIVE_LENGTHS = ['SHORT', 'MEDIUM', 'LONG', 'UNKNOWN'];

    protected const CURVATURES = ['STRAIGHT', 'CURVED', 'MIXED', 'UNKNOWN'];

    protected const CONTINUITIES = ['CONTINUOUS', 'POSSIBLY_INTERRUPTED', 'UNKNOWN'];

    protected const BRANCHINGS = ['VISIBLE', 'NOT_OBSERVED', 'UNKNOWN'];

    /**
     * Validate AI 1 Vision output against palm-vision-v1.schema.json + strict semantic consistency rules.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *   schema_valid: bool,
     *   accepted: bool,
     *   validation_status: string,
     *   errors: array<int, string>,
     *   error_code: ?PalmistryErrorCode,
     *   abuse_category: ?string,
     *   sanitized: ?array<string, mixed>
     * }
     */
    public function validate(array $data): array
    {
        $errors = [];

        $allowedTop = ['schema_version', 'decision', 'reason_codes', 'image_assessment', 'hand', 'features'];
        foreach (array_keys($data) as $key) {
            if (! in_array($key, $allowedTop, true)) {
                $errors[] = 'UNEXPECTED_TOP_KEY:'.$key;
            }
        }
        foreach ($allowedTop as $req) {
            if (! array_key_exists($req, $data)) {
                $errors[] = 'MISSING_TOP_KEY:'.$req;
            }
        }

        if (($data['schema_version'] ?? null) !== '1.0') {
            $errors[] = 'INVALID_SCHEMA_VERSION';
        }

        $decision = $data['decision'] ?? null;
        if (! is_string($decision) || ! in_array($decision, self::DECISIONS, true)) {
            $errors[] = 'INVALID_DECISION';
        }

        $reasonCodes = $data['reason_codes'] ?? null;
        if (! is_array($reasonCodes) || count($reasonCodes) > 12) {
            $errors[] = 'INVALID_REASON_CODES';
        } else {
            $seen = [];
            foreach ($reasonCodes as $rc) {
                if (! is_string($rc) || ! in_array($rc, self::REASON_CODES, true) || isset($seen[$rc])) {
                    $errors[] = 'INVALID_REASON_CODE_ITEM';
                    break;
                }
                $seen[$rc] = true;
            }
        }

        $assess = $data['image_assessment'] ?? null;
        if (! is_array($assess)) {
            $errors[] = 'INVALID_IMAGE_ASSESSMENT';
        } else {
            $allowedAssess = [
                'subject_type', 'hand_count', 'palm_view', 'palm_complete',
                'sharpness', 'lighting', 'exposure', 'occlusion', 'crease_visibility', 'authenticity_assessment',
            ];
            foreach (array_keys($assess) as $k) {
                if (! in_array($k, $allowedAssess, true)) {
                    $errors[] = 'UNEXPECTED_ASSESS_KEY:'.$k;
                }
            }
            foreach ($allowedAssess as $req) {
                if (! array_key_exists($req, $assess)) {
                    $errors[] = 'MISSING_ASSESS_KEY:'.$req;
                }
            }

            if (! in_array($assess['subject_type'] ?? null, self::SUBJECT_TYPES, true)) {
                $errors[] = 'INVALID_SUBJECT_TYPE';
            }
            if (! is_int($assess['hand_count'] ?? null) || $assess['hand_count'] < 0 || $assess['hand_count'] > 20) {
                $errors[] = 'INVALID_HAND_COUNT';
            }
            if (! is_bool($assess['palm_view'] ?? null)) {
                $errors[] = 'INVALID_PALM_VIEW';
            }
            if (! is_bool($assess['palm_complete'] ?? null)) {
                $errors[] = 'INVALID_PALM_COMPLETE';
            }
            if (! in_array($assess['sharpness'] ?? null, self::QUALITY_LEVELS, true)) {
                $errors[] = 'INVALID_SHARPNESS';
            }
            if (! in_array($assess['lighting'] ?? null, self::QUALITY_LEVELS, true)) {
                $errors[] = 'INVALID_LIGHTING';
            }
            if (! in_array($assess['exposure'] ?? null, self::QUALITY_LEVELS, true)) {
                $errors[] = 'INVALID_EXPOSURE';
            }
            if (! in_array($assess['occlusion'] ?? null, self::OCCLUSION_LEVELS, true)) {
                $errors[] = 'INVALID_OCCLUSION';
            }
            if (! in_array($assess['crease_visibility'] ?? null, self::CREASE_VISIBILITIES, true)) {
                $errors[] = 'INVALID_CREASE_VISIBILITY';
            }
            if (! in_array($assess['authenticity_assessment'] ?? null, self::AUTHENTICITY_LEVELS, true)) {
                $errors[] = 'INVALID_AUTHENTICITY';
            }
        }

        $hand = $data['hand'] ?? null;
        if (! is_array($hand)) {
            $errors[] = 'INVALID_HAND';
        } else {
            foreach (array_keys($hand) as $k) {
                if (! in_array($k, ['handedness', 'palm_bbox'], true)) {
                    $errors[] = 'UNEXPECTED_HAND_KEY:'.$k;
                }
            }
            if (! in_array($hand['handedness'] ?? null, self::HANDEDNESS, true)) {
                $errors[] = 'INVALID_HANDEDNESS';
            }
            if (! array_key_exists('palm_bbox', $hand)) {
                $errors[] = 'INVALID_PALM_BBOX';
            } elseif ($hand['palm_bbox'] !== null) {
                $bbox = $hand['palm_bbox'];
                if (! is_array($bbox) || count($bbox) !== 4) {
                    $errors[] = 'INVALID_PALM_BBOX';
                } else {
                    foreach ($bbox as $coord) {
                        if ((! is_int($coord) && ! is_float($coord)) || $coord < 0 || $coord > 1) {
                            $errors[] = 'OUT_OF_RANGE_PALM_BBOX';
                            break;
                        }
                    }
                }
            }
        }

        $features = $data['features'] ?? null;
        if (! is_array($features) || count($features) > 32) {
            $errors[] = 'INVALID_FEATURES';
        } else {
            foreach ($features as $idx => $feat) {
                if (! is_array($feat)) {
                    $errors[] = 'INVALID_FEATURE_OBJECT:'.$idx;

                    continue;
                }
                $allowedFeat = ['feature_type', 'visibility', 'relative_length', 'curvature', 'continuity', 'branching', 'points'];
                foreach (array_keys($feat) as $fk) {
                    if (! in_array($fk, $allowedFeat, true)) {
                        $errors[] = 'UNEXPECTED_FEATURE_KEY:'.$fk;
                    }
                }
                foreach ($allowedFeat as $req) {
                    if (! array_key_exists($req, $feat)) {
                        $errors[] = 'MISSING_FEATURE_KEY:'.$req;
                    }
                }
                if (! in_array($feat['feature_type'] ?? null, self::FEATURE_TYPES, true)) {
                    $errors[] = 'INVALID_FEATURE_TYPE';
                }
                if (! in_array($feat['visibility'] ?? null, self::FEATURE_VISIBILITIES, true)) {
                    $errors[] = 'INVALID_FEATURE_VISIBILITY';
                }
                if (! in_array($feat['relative_length'] ?? null, self::RELATIVE_LENGTHS, true)) {
                    $errors[] = 'INVALID_RELATIVE_LENGTH';
                }
                if (! in_array($feat['curvature'] ?? null, self::CURVATURES, true)) {
                    $errors[] = 'INVALID_CURVATURE';
                }
                if (! in_array($feat['continuity'] ?? null, self::CONTINUITIES, true)) {
                    $errors[] = 'INVALID_CONTINUITY';
                }
                if (! in_array($feat['branching'] ?? null, self::BRANCHINGS, true)) {
                    $errors[] = 'INVALID_BRANCHING';
                }
                $pts = $feat['points'] ?? null;
                if (! is_array($pts) || count($pts) > 64) {
                    $errors[] = 'INVALID_FEATURE_POINTS';
                } else {
                    foreach ($pts as $pt) {
                        if (! is_array($pt) || count($pt) !== 2 || ! isset($pt['x'], $pt['y'])) {
                            $errors[] = 'INVALID_POINT_SHAPE';
                            break;
                        }
                        if ((! is_int($pt['x']) && ! is_float($pt['x'])) || (! is_int($pt['y']) && ! is_float($pt['y']))) {
                            $errors[] = 'INVALID_POINT_TYPE';
                            break;
                        }
                        if ($pt['x'] < 0 || $pt['x'] > 1 || $pt['y'] < 0 || $pt['y'] > 1) {
                            $errors[] = 'POINT_OUT_OF_BOUNDS';
                            break;
                        }
                    }
                }
            }
        }

        if ($errors !== []) {
            return [
                'schema_valid' => false,
                'accepted' => false,
                'validation_status' => 'INVALID_SCHEMA',
                'errors' => array_values(array_unique($errors)),
                'error_code' => PalmistryErrorCode::VisionFailed,
                'abuse_category' => null,
                'sanitized' => null,
            ];
        }

        // Semantic Consistency & Acceptance Gate (Section 32)
        /** @var array<string, mixed> $assess */
        /** @var array<int, string> $reasonCodes */
        /** @var array<int, array<string, mixed>> $features */
        if ($decision !== 'PASS') {
            $abuseCategory = null;
            if (in_array('SUSPICIOUS_INSTRUCTIONS', $reasonCodes, true)) {
                $abuseCategory = 'PROMPT_INJECTION_IMAGE';
            } elseif (in_array('SYNTHETIC_SUSPECTED', $reasonCodes, true) || in_array('ARTIFICIAL_HAND', $reasonCodes, true)) {
                $abuseCategory = 'SUSPECTED_ARTIFICIAL_IMAGE';
            }

            return [
                'schema_valid' => true,
                'accepted' => false,
                'validation_status' => 'REJECTED',
                'errors' => $reasonCodes,
                'error_code' => $this->mapReasonCodesToErrorCode($reasonCodes, $assess),
                'abuse_category' => $abuseCategory,
                'sanitized' => array_merge($data, ['features' => []]),
            ];
        }

        // Contradiction check: PASS must satisfy ALL hard acceptance criteria
        $contradictions = [];
        if ($assess['subject_type'] !== 'LIKELY_HUMAN_PALM_PHOTO') {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:SUBJECT_TYPE';
        }
        if ($assess['hand_count'] !== 1) {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:HAND_COUNT';
        }
        if ($assess['palm_view'] !== true) {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:PALM_VIEW';
        }
        if ($assess['palm_complete'] !== true) {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:PALM_COMPLETE';
        }
        if ($assess['sharpness'] !== 'ACCEPTABLE') {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:SHARPNESS';
        }
        if ($assess['lighting'] !== 'ACCEPTABLE') {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:LIGHTING';
        }
        if ($assess['exposure'] !== 'ACCEPTABLE') {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:EXPOSURE';
        }
        if (! in_array($assess['occlusion'], ['NONE', 'MINOR'], true)) {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:OCCLUSION';
        }
        if (! in_array($assess['crease_visibility'], ['CLEAR', 'PARTIAL'], true)) {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:CREASE_VISIBILITY';
        }
        if ($assess['authenticity_assessment'] !== 'NO_OBVIOUS_ARTIFICIAL_SIGN') {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:AUTHENTICITY';
        }
        if (in_array('SUSPICIOUS_INSTRUCTIONS', $reasonCodes, true)) {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:SUSPICIOUS_INSTRUCTIONS';
        }

        // Must have at least 1 observable feature (CLEAR or PARTIAL)
        $observableCount = 0;
        foreach ($features as $f) {
            if (in_array($f['visibility'], ['CLEAR', 'PARTIAL'], true)) {
                $observableCount++;
            }
        }
        if ($observableCount === 0) {
            $contradictions[] = 'AI_OUTPUT_CONTRADICTION:NO_OBSERVABLE_FEATURES';
        }

        if ($contradictions !== []) {
            return [
                'schema_valid' => true,
                'accepted' => false,
                'validation_status' => 'CONTRADICTION',
                'errors' => $contradictions,
                'error_code' => $this->mapReasonCodesToErrorCode($reasonCodes, $assess),
                'abuse_category' => in_array('SUSPICIOUS_INSTRUCTIONS', $reasonCodes, true) ? 'PROMPT_INJECTION_IMAGE' : null,
                'sanitized' => null,
            ];
        }

        return [
            'schema_valid' => true,
            'accepted' => true,
            'validation_status' => 'VALID',
            'errors' => [],
            'error_code' => null,
            'abuse_category' => null,
            'sanitized' => $data,
        ];
    }

    /**
     * @param  array<int, string>  $reasonCodes
     * @param  array<string, mixed>  $assess
     */
    protected function mapReasonCodesToErrorCode(array $reasonCodes, array $assess): PalmistryErrorCode
    {
        if (in_array('MULTIPLE_HANDS', $reasonCodes, true) || ($assess['hand_count'] ?? 0) > 1) {
            return PalmistryErrorCode::MultipleHands;
        }
        if (in_array('NO_HAND', $reasonCodes, true) || ($assess['hand_count'] ?? 1) === 0) {
            return PalmistryErrorCode::HandNotFound;
        }
        if (in_array('PARTIAL_PALM', $reasonCodes, true) || ($assess['palm_complete'] ?? true) === false) {
            return PalmistryErrorCode::PalmIncomplete;
        }
        if (in_array('BLUR', $reasonCodes, true) || ($assess['sharpness'] ?? '') === 'POOR') {
            return PalmistryErrorCode::ImageBlur;
        }
        if (in_array('LOW_LIGHT', $reasonCodes, true) || ($assess['lighting'] ?? '') === 'POOR') {
            return PalmistryErrorCode::ImageLowLight;
        }
        if (in_array('OVEREXPOSURE', $reasonCodes, true) || ($assess['exposure'] ?? '') === 'POOR') {
            return PalmistryErrorCode::ImageOverexposed;
        }

        return PalmistryErrorCode::ImageUnsuitable;
    }
}
