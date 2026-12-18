<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Models\PalmistryCanonicalData;
use App\Models\PalmistryFeature;
use App\Models\PalmistryImage;
use App\Models\PalmistryRequest;

class PalmistryCanonicalDataService
{
    public const FEATURE_ORDER = [
        'LIFE_LINE' => 1,
        'HEAD_LINE' => 2,
        'HEART_LINE' => 3,
        'FATE_LINE' => 4,
        'SUN_LINE' => 5,
        'MERCURY_LINE' => 6,
        'RELATIONSHIP_LINE' => 7,
        'SECONDARY_CREASE' => 8,
        'UNKNOWN_CREASE' => 9,
    ];

    public const FEATURE_LABELS_VI = [
        'LIFE_LINE' => 'Đường Sinh Đạo',
        'HEAD_LINE' => 'Đường Trí Đạo',
        'HEART_LINE' => 'Đường Tâm Đạo',
        'FATE_LINE' => 'Đường Vận Mệnh',
        'SUN_LINE' => 'Đường Thái Dương',
        'MERCURY_LINE' => 'Đường Thủy Tinh',
        'RELATIONSHIP_LINE' => 'Đường Hôn Nhân',
        'SECONDARY_CREASE' => 'Nếp Gấp Phụ',
        'UNKNOWN_CREASE' => 'Nếp Gấp Chưa Xác Định',
    ];

    public const FEATURE_PALETTE = [
        'LIFE_LINE' => ['color' => '#1E4D3B', 'symbol' => 'S', 'section_key' => 'LIFE_LINE'],
        'HEAD_LINE' => ['color' => '#2E5A78', 'symbol' => 'T', 'section_key' => 'HEAD_LINE'],
        'HEART_LINE' => ['color' => '#85182A', 'symbol' => 'C', 'section_key' => 'HEART_LINE'],
        'FATE_LINE' => ['color' => '#B68934', 'symbol' => 'V', 'section_key' => 'FATE_LINE'],
        'SUN_LINE' => ['color' => '#C97B36', 'symbol' => 'D', 'section_key' => 'SUN_LINE'],
        'MERCURY_LINE' => ['color' => '#5C666F', 'symbol' => 'M', 'section_key' => 'MERCURY_LINE'],
        'RELATIONSHIP_LINE' => ['color' => '#9E4759', 'symbol' => 'H', 'section_key' => 'RELATIONSHIP_LINE'],
        'SECONDARY_CREASE' => ['color' => '#78716C', 'symbol' => 'P', 'section_key' => 'SECONDARY_LINES'],
        'UNKNOWN_CREASE' => ['color' => '#A8A29E', 'symbol' => '?', 'section_key' => 'LIMITATIONS'],
    ];

    public function __construct(
        protected PalmistryImageQualityService $qualityService
    ) {}

    /**
     * Build and permanently lock Canonical Palm Data by cross-verifying AI 1's observations
     * against CV image gradient evidence and deterministic sorting.
     *
     * @param  array<string, mixed>  $validatedVision
     * @param  array<string, mixed>  $cvMetrics
     * @return array{canonical: PalmistryCanonicalData, features: array<int, array<string, mixed>>, overlay: array<string, mixed>, mesh_config: array<string, mixed>}
     */
    public function buildAndLock(
        PalmistryRequest $request,
        PalmistryImage $image,
        array $validatedVision,
        array $cvMetrics
    ): array {
        $configSnap = is_array($request->config_snapshot_json) ? $request->config_snapshot_json : [];
        $rawUserProfile = is_array($configSnap['user_profile'] ?? null) ? $configSnap['user_profile'] : null;
        $hand = is_array($validatedVision['hand'] ?? null) ? $validatedVision['hand'] : ['handedness' => 'UNKNOWN', 'palm_bbox' => null];
        $handedness = strtoupper((string) ($hand['handedness'] ?? 'UNKNOWN'));
        if (! in_array($handedness, ['LEFT', 'RIGHT'], true)) {
            $handedness = 'UNKNOWN';
        }

        $palmBbox = is_array($hand['palm_bbox'] ?? null) && count($hand['palm_bbox']) === 4
            ? array_map(static fn ($v): float => round((float) $v, 4), $hand['palm_bbox'])
            : [0.18, 0.20, 0.64, 0.64];

        $rawFeatures = is_array($validatedVision['features'] ?? null) ? $validatedVision['features'] : [];

        // Deterministic anatomical cross-check: on an upright palm facing the camera (Heart Line above Life Line),
        // the Life Line (wrapping the thumb/thenar) sits on the LEFT side of palm_bbox for a LEFT hand,
        // and on the RIGHT side of palm_bbox for a RIGHT hand. This prevents LLM left/right confusion.
        $geoHandedness = $this->inferUprightHandednessFromFeatures($rawFeatures, $palmBbox);
        if ($geoHandedness !== null) {
            $handedness = $geoHandedness;
        }

        // Recompute user_profile authoritatively from verified visual handedness detection
        // so the reading ALWAYS matches the actual palm in the photograph (never mismatched user selection).
        $userProfile = $rawUserProfile !== null
            ? PalmistryRuleEngineService::buildUserProfile(
                (string) ($rawUserProfile['gender'] ?? 'male'),
                (string) ($rawUserProfile['dominant_hand'] ?? 'right'),
                $handedness === 'UNKNOWN' ? null : strtolower($handedness)
            )
            : null;

        // Deterministic stable sort by feature_type order then visibility priority
        usort($rawFeatures, static function (array $a, array $b): int {
            $ordA = self::FEATURE_ORDER[$a['feature_type'] ?? 'UNKNOWN_CREASE'] ?? 99;
            $ordB = self::FEATURE_ORDER[$b['feature_type'] ?? 'UNKNOWN_CREASE'] ?? 99;
            if ($ordA !== $ordB) {
                return $ordA <=> $ordB;
            }

            return strcmp((string) ($a['visibility'] ?? ''), (string) ($b['visibility'] ?? ''));
        });

        $normalizedFeatures = [];
        $overlayLines = [];
        $limitations = ['SINGLE_PHOTO', 'NO_PHYSICAL_SCALE', '2D_DEPTH_ESTIMATE_ONLY'];

        if ($handedness === 'UNKNOWN') {
            $limitations[] = 'HANDEDNESS_UNKNOWN';
        }

        $idx = 1;
        foreach ($rawFeatures as $feat) {
            $featureId = 'F'.str_pad((string) $idx, 3, '0', STR_PAD_LEFT);
            $idx++;

            $type = (string) ($feat['feature_type'] ?? 'UNKNOWN_CREASE');
            $visibility = (string) ($feat['visibility'] ?? 'UNCLEAR');
            $points = [];
            foreach ((array) ($feat['points'] ?? []) as $pt) {
                if (is_array($pt) && isset($pt['x'], $pt['y'])) {
                    $points[] = [
                        'x' => round(max(0.0, min(1.0, (float) $pt['x'])), 4),
                        'y' => round(max(0.0, min(1.0, (float) $pt['y'])), 4),
                    ];
                }
            }

            $cvSupport = $points !== []
                ? $this->qualityService->verifyPolylineSupport($image, $points)
                : ['supported' => false, 'avg_gradient' => 0.0, 'in_bounds_ratio' => 0.0];

            $verificationStatus = 'INSUFFICIENT_EVIDENCE';
            if (in_array($visibility, ['CLEAR', 'PARTIAL'], true)) {
                if ($points === [] || $cvSupport['supported']) {
                    $verificationStatus = 'ACCEPTED';
                } else {
                    $visibility = 'UNCLEAR';
                    $verificationStatus = 'INSUFFICIENT_EVIDENCE';
                }
            }

            if ($verificationStatus === 'ACCEPTED' && count($points) >= 2) {
                $points = $this->qualityService->snapPolylineToCrease($image, $points, $palmBbox);
            }

            $attributes = [
                'relative_length' => (string) ($feat['relative_length'] ?? 'UNKNOWN'),
                'curvature' => (string) ($feat['curvature'] ?? 'UNKNOWN'),
                'continuity' => (string) ($feat['continuity'] ?? 'UNKNOWN'),
                'branching' => (string) ($feat['branching'] ?? 'UNKNOWN'),
            ];

            $geometry = [
                'geometry_id' => $points !== [] ? 'G'.substr($featureId, 1) : null,
                'points' => $verificationStatus === 'ACCEPTED' ? $points : [],
                'cv_support' => $cvSupport,
            ];

            $normalizedFeatures[] = [
                'feature_id' => $featureId,
                'feature_type' => $type,
                'label_vi' => self::FEATURE_LABELS_VI[$type] ?? 'Nếp gấp quan sát',
                'visibility' => $visibility,
                'attributes' => $verificationStatus === 'ACCEPTED' ? $attributes : [],
                'geometry_id' => $geometry['geometry_id'],
                'geometry' => $geometry,
                'verification_status' => $verificationStatus,
            ];

            $palette = self::FEATURE_PALETTE[$type] ?? self::FEATURE_PALETTE['UNKNOWN_CREASE'];
            $overlayLines[] = [
                'feature_id' => $featureId,
                'feature_type' => $type,
                'label' => self::FEATURE_LABELS_VI[$type] ?? 'Đường chỉ',
                'short_note' => $this->buildShortNote($type, $visibility, $attributes),
                'color' => $palette['color'],
                'symbol' => $palette['symbol'],
                'section_key' => $palette['section_key'],
                'visibility' => $visibility,
                'verification_status' => $verificationStatus,
                'dashed' => $visibility !== 'CLEAR',
                'points' => $verificationStatus === 'ACCEPTED' ? $points : [],
            ];
        }

        // Canonical palm geometry metrics for 3D parametric sculpture
        $palmWidth = max(0.25, min(0.95, (float) ($palmBbox[2] ?? 0.6)));
        $palmHeight = max(0.25, min(0.95, (float) ($palmBbox[3] ?? 0.65)));
        $palmAspect = round($palmWidth / max(0.01, $palmHeight), 3);

        $canonicalPayload = [
            'schema_version' => '1.0',
            'canonical_data_id' => 'CPD_'.$request->uuid,
            'image_id' => 'IMG_'.$image->id,
            'method_version' => (string) ($configSnap['method_version'] ?? 'PALM_METHOD_V1'),
            'vision_prompt_version' => (string) ($configSnap['vision']['system_prompt_version'] ?? 'PALM_VISION_SYSTEM_V1@v1'),
            'geometry_version' => (string) ($configSnap['geometry_version'] ?? 'PALM_GEOMETRY_V1'),
            'handedness' => $handedness,
            'user_profile' => $userProfile,
            'palm_bbox' => $palmBbox,
            'palm_aspect_ratio' => $palmAspect,
            'cv_metrics' => $cvMetrics,
            'features' => array_map(static fn (array $f): array => [
                'feature_id' => $f['feature_id'],
                'feature_type' => $f['feature_type'],
                'visibility' => $f['visibility'],
                'attributes' => $f['attributes'],
                'geometry_id' => $f['geometry_id'],
                'verification_status' => $f['verification_status'],
            ], $normalizedFeatures),
            'limitations' => array_values(array_unique($limitations)),
        ];

        $canonicalJson = json_encode($canonicalPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $dataHash = hash('sha256', $canonicalJson);

        $canonical = PalmistryCanonicalData::query()->create([
            'request_id' => $request->id,
            'version' => 1,
            'data_json' => $canonicalPayload,
            'data_hash' => $dataHash,
            'locked_at' => now(),
        ]);

        foreach ($normalizedFeatures as $f) {
            PalmistryFeature::query()->create([
                'canonical_data_id' => $canonical->id,
                'feature_key' => $f['feature_id'],
                'feature_type' => $f['feature_type'],
                'visibility' => $f['visibility'],
                'attributes_json' => $f['attributes'],
                'geometry_json' => $f['geometry'],
                'verification_status' => $f['verification_status'],
            ]);
        }

        $overlayPayload = [
            'coordinate_system' => 'normalized_top_left_0_1',
            'image_width' => $image->width,
            'image_height' => $image->height,
            'handedness' => $handedness,
            'user_profile' => $userProfile,
            'palm_bbox' => $palmBbox,
            'lines' => $overlayLines,
        ];

        // Parametric 3D hand sculpture configuration derived strictly from measured normalized geometry
        $projected3dLines = [];
        foreach ($overlayLines as $line) {
            if ($line['verification_status'] !== 'ACCEPTED' || count($line['points']) < 2) {
                continue;
            }
            $uvPoints = [];
            foreach ($line['points'] as $pt) {
                $u = ($pt['x'] - $palmBbox[0]) / max(0.05, $palmBbox[2]);
                $v = ($pt['y'] - $palmBbox[1]) / max(0.05, $palmBbox[3]);
                $uvPoints[] = [
                    'u' => round(max(0.02, min(0.98, $u)), 4),
                    'v' => round(max(0.02, min(0.98, $v)), 4),
                ];
            }
            $projected3dLines[] = [
                'feature_id' => $line['feature_id'],
                'feature_type' => $line['feature_type'],
                'label' => $line['label'],
                'color' => $line['color'],
                'section_key' => $line['section_key'],
                'uv_points' => $uvPoints,
            ];
        }

        $meshConfig = [
            'renderer' => 'mayhen_parametric_hand_3d_v1',
            'disclaimer_vi' => 'Mô hình 3D mô phỏng từ một ảnh, không phải bản quét 3D chính xác.',
            'handedness' => $handedness,
            'is_mappable' => count($projected3dLines) > 0,
            'palm_width_scale' => round(max(0.82, min(1.22, $palmAspect * 1.08)), 3),
            'palm_height_scale' => 1.0,
            'default_material' => 'ivory',
            'projected_lines' => $projected3dLines,
        ];

        return [
            'canonical' => $canonical,
            'features' => $normalizedFeatures,
            'overlay' => $overlayPayload,
            'mesh_config' => $meshConfig,
        ];
    }

    /**
     * Deterministically infer LEFT/RIGHT handedness for upright palm photos facing the camera.
     * On an upright palm (Heart Line above Life Line):
     * - Life Line wraps the thumb on the LEFT side of palm_bbox => LEFT hand.
     * - Life Line wraps the thumb on the RIGHT side of palm_bbox => RIGHT hand.
     *
     * @param  array<int, array<string, mixed>>  $rawFeatures
     * @param  array<int, float>  $palmBbox
     */
    public function inferUprightHandednessFromFeatures(array $rawFeatures, array $palmBbox): ?string
    {
        $lifePoints = [];
        $heartPoints = [];

        foreach ($rawFeatures as $feat) {
            if (! is_array($feat) || ! in_array((string) ($feat['visibility'] ?? ''), ['CLEAR', 'PARTIAL'], true)) {
                continue;
            }
            $pts = array_values(array_filter(
                (array) ($feat['points'] ?? []),
                static fn ($p): bool => is_array($p) && isset($p['x'], $p['y'])
            ));
            if (count($pts) < 2) {
                continue;
            }

            $type = (string) ($feat['feature_type'] ?? '');
            if ($type === 'LIFE_LINE' && $lifePoints === []) {
                $lifePoints = $pts;
            } elseif ($type === 'HEART_LINE' && $heartPoints === []) {
                $heartPoints = $pts;
            }
        }

        if ($lifePoints === [] || $heartPoints === []) {
            return null;
        }

        $lifeAvgX = array_sum(array_map(static fn (array $p): float => (float) $p['x'], $lifePoints)) / count($lifePoints);
        $lifeAvgY = array_sum(array_map(static fn (array $p): float => (float) $p['y'], $lifePoints)) / count($lifePoints);
        $heartAvgY = array_sum(array_map(static fn (array $p): float => (float) $p['y'], $heartPoints)) / count($heartPoints);

        // Only apply when palm is upright (Heart Line is clearly above Life Line)
        if ($heartAvgY >= ($lifeAvgY - 0.04)) {
            return null;
        }

        $palmCenterX = ((float) ($palmBbox[0] ?? 0.18)) + (((float) ($palmBbox[2] ?? 0.64)) / 2.0);
        if ($lifeAvgX < ($palmCenterX - 0.035)) {
            return 'LEFT';
        }
        if ($lifeAvgX > ($palmCenterX + 0.035)) {
            return 'RIGHT';
        }

        return null;
    }

    /**
     * @param  array<string, string>  $attrs
     */
    protected function buildShortNote(string $type, string $visibility, array $attrs): string
    {
        $label = self::FEATURE_LABELS_VI[$type] ?? 'Đường chỉ';
        if (! in_array($visibility, ['CLEAR', 'PARTIAL'], true)) {
            return $label.' — chưa đủ độ rõ trên ảnh.';
        }

        $parts = [];
        $parts[] = match ($attrs['curvature'] ?? 'UNKNOWN') {
            'CURVED' => 'độ cong rõ',
            'STRAIGHT' => 'chạy khá thẳng',
            'MIXED' => 'uốn chuyển nhẹ',
            default => 'quan sát được phần chính',
        };
        if (($attrs['relative_length'] ?? 'UNKNOWN') === 'LONG') {
            $parts[] = 'kéo dài rõ nét';
        } elseif (($attrs['relative_length'] ?? 'UNKNOWN') === 'SHORT') {
            $parts[] = 'đoạn quan sát ngắn';
        }

        return $label.' — '.implode(', ', $parts).'.';
    }
}
