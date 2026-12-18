<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Enums\PalmistryErrorCode;
use App\Models\PalmistryImage;
use App\Models\PalmistryQualityCheck;
use App\Models\PalmistryRequest;
use Illuminate\Support\Facades\Storage;

class PalmistryImageQualityService
{
    public const DETECTOR_VERSION = 'CV_GD_PALM_V1';

    public function __construct(
        protected PalmistrySettingsService $settings
    ) {}

    /**
     * Evaluate sanitized image sharpness (Variance of Laplacian + Tenengrad on central palm ROI),
     * exposure/lighting (luminance, clipping, RMS contrast without skin-tone bias),
     * and extract real directional ridge/crease density evidence for cross-validation.
     *
     * @return array{
     *   ok: bool,
     *   error_code?: PalmistryErrorCode,
     *   quality_check: PalmistryQualityCheck,
     *   metrics: array<string, mixed>
     * }
     */
    public function evaluate(PalmistryRequest $request, PalmistryImage $image): array
    {
        $disk = Storage::disk($image->storage_disk);
        $path = $image->sanitized_path ?: $image->storage_path;

        if (! is_string($path) || ! $disk->exists($path)) {
            $qc = PalmistryQualityCheck::query()->create([
                'request_id' => $request->id,
                'detector_version' => self::DETECTOR_VERSION,
                'result' => 'REJECT',
                'reason_codes' => ['STORAGE_MISSING'],
            ]);

            return ['ok' => false, 'error_code' => PalmistryErrorCode::StorageFailed, 'quality_check' => $qc, 'metrics' => []];
        }

        $bytes = $disk->get($path);
        $gd = is_string($bytes) ? @imagecreatefromstring($bytes) : false;

        if (! $gd) {
            $qc = PalmistryQualityCheck::query()->create([
                'request_id' => $request->id,
                'detector_version' => self::DETECTOR_VERSION,
                'result' => 'REJECT',
                'reason_codes' => ['DECODE_FAILED'],
            ]);

            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'quality_check' => $qc, 'metrics' => []];
        }

        // Normalize to 240px width for scale-invariant Laplacian & Tenengrad measurement
        $origW = imagesx($gd);
        $origH = imagesy($gd);
        $normW = 240;
        $normH = max(120, (int) round(($origH / max(1, $origW)) * $normW));
        $work = imagecreatetruecolor($normW, $normH);
        imagecopyresampled($work, $gd, 0, 0, 0, 0, $normW, $normH, $origW, $origH);
        imagedestroy($gd);

        $luma = [];
        for ($y = 0; $y < $normH; $y++) {
            $row = [];
            for ($x = 0; $x < $normW; $x++) {
                $rgb = imagecolorat($work, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $row[] = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
            }
            $luma[] = $row;
        }
        imagedestroy($work);

        // Central Palm ROI: x in [20%..80%], y in [22%..82%]
        $roiX1 = (int) floor($normW * 0.20);
        $roiX2 = (int) ceil($normW * 0.80);
        $roiY1 = (int) floor($normH * 0.22);
        $roiY2 = (int) ceil($normH * 0.82);

        $lapValues = [];
        $tenengradSum = 0.0;
        $roiLumaSum = 0.0;
        $roiLumaSqSum = 0.0;
        $darkClipCount = 0;
        $brightClipCount = 0;
        $creaseStrongCount = 0;
        $roiCount = 0;

        for ($y = max(1, $roiY1); $y < min($normH - 1, $roiY2); $y++) {
            for ($x = max(1, $roiX1); $x < min($normW - 1, $roiX2); $x++) {
                $c = $luma[$y][$x];
                $roiLumaSum += $c;
                $roiLumaSqSum += ($c * $c);
                $roiCount++;

                if ($c < 22.0) {
                    $darkClipCount++;
                } elseif ($c > 246.0) {
                    $brightClipCount++;
                }

                // Discrete 4-neighbor Laplacian
                $lap = (4.0 * $c) - $luma[$y - 1][$x] - $luma[$y + 1][$x] - $luma[$y][$x - 1] - $luma[$y][$x + 1];
                $lapValues[] = $lap;

                // Sobel Tenengrad gradient magnitude
                $gx = -$luma[$y - 1][$x - 1] + $luma[$y - 1][$x + 1]
                    - (2.0 * $luma[$y][$x - 1]) + (2.0 * $luma[$y][$x + 1])
                    - $luma[$y + 1][$x - 1] + $luma[$y + 1][$x + 1];
                $gy = -$luma[$y - 1][$x - 1] - (2.0 * $luma[$y - 1][$x]) - $luma[$y - 1][$x + 1]
                    + $luma[$y + 1][$x - 1] + (2.0 * $luma[$y + 1][$x]) + $luma[$y + 1][$x + 1];
                $gradMag = sqrt(($gx * $gx) + ($gy * $gy));
                $tenengradSum += ($gradMag * $gradMag);

                if ($gradMag > 36.0) {
                    $creaseStrongCount++;
                }
            }
        }

        $roiCount = max(1, $roiCount);
        $meanLuma = $roiLumaSum / $roiCount;
        $rmsContrast = sqrt(max(0.0, ($roiLumaSqSum / $roiCount) - ($meanLuma * $meanLuma)));

        $lapMean = array_sum($lapValues) / max(1, count($lapValues));
        $lapVarSum = 0.0;
        foreach ($lapValues as $v) {
            $diff = $v - $lapMean;
            $lapVarSum += ($diff * $diff);
        }
        $lapVariance = $lapVarSum / max(1, count($lapValues));
        $tenengradMean = $tenengradSum / $roiCount;

        $darkRatio = $darkClipCount / $roiCount;
        $brightRatio = $brightClipCount / $roiCount;
        $creaseEnergyRatio = $creaseStrongCount / $roiCount;

        $blurMin = $this->settings->float('blur_laplacian_min', 18.0);
        $lumaMin = $this->settings->float('exposure_luma_min', 42.0);
        $lumaMax = $this->settings->float('exposure_luma_max', 228.0);

        $reasonCodes = [];
        $errorCode = null;

        if ($meanLuma < $lumaMin || $darkRatio > 0.55) {
            $reasonCodes[] = 'LOW_LIGHT';
            $errorCode = PalmistryErrorCode::ImageLowLight;
        } elseif ($meanLuma > $lumaMax || $brightRatio > 0.55) {
            $reasonCodes[] = 'OVEREXPOSURE';
            $errorCode = PalmistryErrorCode::ImageOverexposed;
        } elseif ($lapVariance < $blurMin && $tenengradMean < 260.0) {
            $reasonCodes[] = 'BLUR';
            $errorCode = PalmistryErrorCode::ImageBlur;
        } elseif ($rmsContrast < 10.0) {
            $reasonCodes[] = 'BLUR';
            $errorCode = PalmistryErrorCode::ImageBlur;
        }

        $blurMetrics = [
            'roi_laplacian_variance' => round($lapVariance, 2),
            'roi_tenengrad_mean' => round($tenengradMean, 2),
            'threshold_laplacian_min' => $blurMin,
        ];

        $exposureMetrics = [
            'roi_mean_luma' => round($meanLuma, 2),
            'roi_rms_contrast' => round($rmsContrast, 2),
            'dark_clip_ratio' => round($darkRatio, 4),
            'bright_clip_ratio' => round($brightRatio, 4),
        ];

        $palmRoiMetrics = [
            'normalized_width' => $normW,
            'normalized_height' => $normH,
            'aspect_ratio' => round($origW / max(1, $origH), 3),
            'crease_edge_density' => round($creaseEnergyRatio, 4),
            'roi_box' => [0.20, 0.22, 0.60, 0.60],
        ];

        $passed = $reasonCodes === [];

        $qc = PalmistryQualityCheck::query()->create([
            'request_id' => $request->id,
            'detector_version' => self::DETECTOR_VERSION,
            'blur_metrics' => $blurMetrics,
            'exposure_metrics' => $exposureMetrics,
            'palm_roi_metrics' => $palmRoiMetrics,
            'result' => $passed ? 'PASS' : 'REJECT',
            'reason_codes' => $reasonCodes,
        ]);

        return [
            'ok' => $passed,
            'error_code' => $errorCode,
            'quality_check' => $qc,
            'metrics' => [
                'blur' => $blurMetrics,
                'exposure' => $exposureMetrics,
                'palm_roi' => $palmRoiMetrics,
            ],
        ];
    }

    /**
     * Cross-verify candidate polyline points proposed by AI 1 against real local luminance gradient evidence
     * on the sanitized image so completely hallucinated flat-background lines are flagged or downgraded.
     *
     * @param  array<int, array{x: float, y: float}>  $points
     * @return array{supported: bool, avg_gradient: float, in_bounds_ratio: float}
     */
    public function verifyPolylineSupport(PalmistryImage $image, array $points): array
    {
        if (count($points) < 2) {
            return ['supported' => false, 'avg_gradient' => 0.0, 'in_bounds_ratio' => 0.0];
        }

        $disk = Storage::disk($image->storage_disk);
        $path = $image->sanitized_path ?: $image->storage_path;
        if (! is_string($path) || ! $disk->exists($path)) {
            return ['supported' => true, 'avg_gradient' => 0.0, 'in_bounds_ratio' => 1.0];
        }

        $bytes = $disk->get($path);
        $gd = is_string($bytes) ? @imagecreatefromstring($bytes) : false;
        if (! $gd) {
            return ['supported' => true, 'avg_gradient' => 0.0, 'in_bounds_ratio' => 1.0];
        }

        $w = imagesx($gd);
        $h = imagesy($gd);
        $validPoints = 0;
        $gradientSum = 0.0;

        foreach ($points as $pt) {
            $x = (float) ($pt['x'] ?? -1);
            $y = (float) ($pt['y'] ?? -1);
            if ($x < 0.0 || $x > 1.0 || $y < 0.0 || $y > 1.0) {
                continue;
            }
            $validPoints++;
            $px = max(2, min($w - 3, (int) round($x * ($w - 1))));
            $py = max(2, min($h - 3, (int) round($y * ($h - 1))));

            $gx = abs($this->lumaAt($gd, $px + 2, $py) - $this->lumaAt($gd, $px - 2, $py));
            $gy = abs($this->lumaAt($gd, $px, $py + 2) - $this->lumaAt($gd, $px, $py - 2));
            $gradientSum += sqrt(($gx * $gx) + ($gy * $gy));
        }
        imagedestroy($gd);

        $inBoundsRatio = $validPoints / count($points);
        $avgGrad = $validPoints > 0 ? ($gradientSum / $validPoints) : 0.0;

        return [
            'supported' => $inBoundsRatio >= 0.9 && $avgGrad >= 3.0,
            'avg_gradient' => round($avgGrad, 2),
            'in_bounds_ratio' => round($inBoundsRatio, 3),
        ];
    }

    /**
     * Refine AI 1 candidate polyline points by resampling and gently snapping each point along its
     * perpendicular normal (±2.4% of image dimension) onto the true darkest local palmar crease valley
     * on the sanitized image, followed by 2-pass Gaussian smoothing.
     *
     * @param  array<int, array{x: float, y: float}>  $points
     * @return array<int, array{x: float, y: float}>
     */
    /**
     * Snap polyline strictly inside the palm skin interior (trimming off-hand drift & refusing to snap onto
     * hand silhouette edges or dark background shadows), then align onto real skin crease valleys.
     *
     * @param  array<int, array{x: float, y: float}>  $points
     * @param  array<int, float>|null  $palmBbox  [x, y, w, h] normalized 0..1
     * @return array<int, array{x: float, y: float}>
     */
    public function snapPolylineToCrease(PalmistryImage $image, array $points, ?array $palmBbox = null): array
    {
        if (count($points) < 2) {
            return $points;
        }

        $disk = Storage::disk($image->storage_disk);
        $path = $image->sanitized_path ?: $image->storage_path;
        if (! is_string($path) || ! $disk->exists($path)) {
            return $points;
        }

        $bytes = $disk->get($path);
        $rawGd = is_string($bytes) ? @imagecreatefromstring($bytes) : false;
        if (! $rawGd) {
            return $points;
        }

        // Work on a 420px-wide buffer for fast, clean skin-masked valley snapping
        $origW = imagesx($rawGd);
        $origH = imagesy($rawGd);
        $workW = min(420, max(160, $origW));
        $workH = max(160, (int) round($origH * ($workW / max(1, $origW))));

        $gd = imagecreatetruecolor($workW, $workH);
        imagecopyresampled($gd, $rawGd, 0, 0, 0, 0, $workW, $workH, $origW, $origH);
        imagedestroy($rawGd);

        // 1. Sample adaptive palm skin reference color around the center of palm_bbox
        $bbox = (is_array($palmBbox) && count($palmBbox) === 4) ? $palmBbox : [0.22, 0.28, 0.56, 0.56];
        $palmCenterX = max(0.15, min(0.85, (float) $bbox[0] + ((float) $bbox[2] * 0.5)));
        $palmCenterY = max(0.20, min(0.85, (float) $bbox[1] + ((float) $bbox[3] * 0.55)));
        $skinRef = $this->samplePalmSkinReference($gd, $workW, $workH, $palmCenterX, $palmCenterY);

        // 2. Resample uniformly and trim/pull any off-hand points strictly inside palm skin interior
        $dense = $this->resamplePolyline($points, 18);
        $skinChecked = [];
        $edgeMarginPx = max(6, (int) round($workW * 0.018));

        foreach ($dense as $pt) {
            $px = (int) round($pt['x'] * ($workW - 1));
            $py = (int) round($pt['y'] * ($workH - 1));
            $inside = $this->isInteriorPalmSkin($gd, $px, $py, $workW, $workH, $skinRef, $edgeMarginPx);
            $skinChecked[] = ['pt' => $pt, 'inside' => $inside];
        }

        // Keep longest contiguous run of interior-skin points (trims endpoints that shot into background/chair/floor)
        $bestStart = -1;
        $bestLen = 0;
        $curStart = -1;
        $curLen = 0;
        foreach ($skinChecked as $idx => $entry) {
            if ($entry['inside']) {
                if ($curStart === -1) {
                    $curStart = $idx;
                }
                $curLen++;
                if ($curLen > $bestLen) {
                    $bestLen = $curLen;
                    $bestStart = $curStart;
                }
            } else {
                $curStart = -1;
                $curLen = 0;
            }
        }

        $trimmed = [];
        if ($bestLen >= 3 && $bestStart >= 0) {
            for ($i = $bestStart; $i < $bestStart + $bestLen; $i++) {
                $trimmed[] = $skinChecked[$i]['pt'];
            }
        } else {
            // Pull off-skin points gently inward toward palm center so lines never float in background
            foreach ($dense as $pt) {
                $trimmed[] = $this->pullPointIntoPalmSkin($gd, $pt, $palmCenterX, $palmCenterY, $workW, $workH, $skinRef, $edgeMarginPx);
            }
        }

        $resampled = $this->resamplePolyline($trimmed, 14);
        $n = count($resampled);
        $searchRadiusPx = max(5, (int) round($workW * 0.022));
        $snapped = [];

        for ($i = 0; $i < $n; $i++) {
            $prev = $resampled[max(0, $i - 1)];
            $next = $resampled[min($n - 1, $i + 1)];
            $tx = ($next['x'] - $prev['x']) * $workW;
            $ty = ($next['y'] - $prev['y']) * $workH;
            $tLen = sqrt(($tx * $tx) + ($ty * $ty));

            if ($tLen < 1e-4) {
                $snapped[] = $resampled[$i];

                continue;
            }

            // Unit normal perpendicular to crease tangent
            $nx = -$ty / $tLen;
            $ny = $tx / $tLen;

            $cx = $resampled[$i]['x'] * ($workW - 1);
            $cy = $resampled[$i]['y'] * ($workH - 1);

            $bestOffset = 0.0;
            $bestScore = -1e9;

            // Endpoints get tighter search radius so line length stays faithful
            $maxR = ($i === 0 || $i === $n - 1) ? max(3, (int) round($searchRadiusPx * 0.5)) : $searchRadiusPx;

            for ($d = -$maxR; $d <= $maxR; $d++) {
                $sx = (int) round($cx + ($nx * $d));
                $sy = (int) round($cy + ($ny * $d));
                if ($sx < 6 || $sx >= $workW - 6 || $sy < 6 || $sy >= $workH - 6) {
                    continue;
                }

                // Strictly refuse to snap onto background or hand-outline silhouette edges!
                if (! $this->isInteriorPalmSkin($gd, $sx, $sy, $workW, $workH, $skinRef, $edgeMarginPx)) {
                    continue;
                }

                $side1x = max(0, min($workW - 1, (int) round($sx + ($nx * 4))));
                $side1y = max(0, min($workH - 1, (int) round($sy + ($ny * 4))));
                $side2x = max(0, min($workW - 1, (int) round($sx - ($nx * 4))));
                $side2y = max(0, min($workH - 1, (int) round($sy - ($ny * 4))));

                if (
                    ! $this->isPalmSkinPixel($gd, $side1x, $side1y, $skinRef)
                    || ! $this->isPalmSkinPixel($gd, $side2x, $side2y, $skinRef)
                ) {
                    continue;
                }

                $luma = $this->lumaAt($gd, $sx, $sy);
                $surround = 0.5 * ($this->lumaAt($gd, $side1x, $side1y) + $this->lumaAt($gd, $side2x, $side2y));

                $valleyDepth = $surround - $luma;
                $proxWeight = exp(-($d * $d) / max(1.0, 2.0 * ($maxR * 0.5) * ($maxR * 0.5)));
                $score = ($valleyDepth * $proxWeight) - (abs($d) * 0.22);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestOffset = (float) $d;
                }
            }

            // Only snap when a genuine skin-crease valley exists (valleyDepth > 2.4)
            $appliedOffset = $bestScore > 2.4 ? $bestOffset : 0.0;
            $fx = ($cx + ($nx * $appliedOffset)) / max(1, $workW - 1);
            $fy = ($cy + ($ny * $appliedOffset)) / max(1, $workH - 1);

            $snapped[] = [
                'x' => round(max(0.01, min(0.99, $fx)), 4),
                'y' => round(max(0.01, min(0.99, $fy)), 4),
            ];
        }

        imagedestroy($gd);

        // Two-pass Gaussian curve smoothing preserving endpoints
        for ($pass = 0; $pass < 2; $pass++) {
            $smoothed = [$snapped[0]];
            for ($i = 1; $i < $n - 1; $i++) {
                $smoothed[] = [
                    'x' => round((0.25 * $snapped[$i - 1]['x']) + (0.5 * $snapped[$i]['x']) + (0.25 * $snapped[$i + 1]['x']), 4),
                    'y' => round((0.25 * $snapped[$i - 1]['y']) + (0.5 * $snapped[$i]['y']) + (0.25 * $snapped[$i + 1]['y']), 4),
                ];
            }
            $smoothed[] = $snapped[$n - 1];
            $snapped = $smoothed;
        }

        return $snapped;
    }

    /**
     * Sample average YCbCr skin reference at the center of palm_bbox.
     *
     * @return array{y: float, cb: float, cr: float}
     */
    protected function samplePalmSkinReference(\GdImage $gd, int $w, int $h, float $cxNorm, float $cyNorm): array
    {
        $cx = (int) round($cxNorm * ($w - 1));
        $cy = (int) round($cyNorm * ($h - 1));
        $sumY = 0.0;
        $sumCb = 0.0;
        $sumCr = 0.0;
        $cnt = 0;

        for ($dy = -16; $dy <= 16; $dy += 4) {
            for ($dx = -16; $dx <= 16; $dx += 4) {
                $x = max(0, min($w - 1, $cx + $dx));
                $y = max(0, min($h - 1, $cy + $dy));
                [$ly, $cb, $cr] = $this->ycbcrAt($gd, $x, $y);
                $sumY += $ly;
                $sumCb += $cb;
                $sumCr += $cr;
                $cnt++;
            }
        }

        if ($cnt === 0) {
            return ['y' => 150.0, 'cb' => 112.0, 'cr' => 148.0];
        }

        return [
            'y' => $sumY / $cnt,
            'cb' => $sumCb / $cnt,
            'cr' => $sumCr / $cnt,
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    protected function ycbcrAt(\GdImage $gd, int $x, int $y): array
    {
        $rgb = imagecolorat($gd, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        $ly = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
        $cb = 128.0 - (0.168736 * $r) - (0.331264 * $g) + (0.5 * $b);
        $cr = 128.0 + (0.5 * $r) - (0.418688 * $g) - (0.081312 * $b);

        return [$ly, $cb, $cr];
    }

    /**
     * @param  array{y: float, cb: float, cr: float}  $ref
     */
    protected function isPalmSkinPixel(\GdImage $gd, int $x, int $y, array $ref): bool
    {
        [$ly, $cb, $cr] = $this->ycbcrAt($gd, $x, $y);

        // Must have reasonable brightness (excludes dark shadows / black chairs / dark hair)
        if ($ly < 52.0 || abs($ly - $ref['y']) > 72.0) {
            return false;
        }

        // Adaptive match to sampled palm center chroma (handles any warm/cool lighting accurately)
        $chromaDist = sqrt((($cb - $ref['cb']) ** 2) + (($cr - $ref['cr']) ** 2));

        return $chromaDist <= 18.5;
    }

    /**
     * Checks that pixel AND its surrounding margin ring are palm skin (strictly inside hand silhouette).
     *
     * @param  array{y: float, cb: float, cr: float}  $ref
     */
    protected function isInteriorPalmSkin(\GdImage $gd, int $x, int $y, int $w, int $h, array $ref, int $marginPx): bool
    {
        if ($x < $marginPx || $x >= $w - $marginPx || $y < $marginPx || $y >= $h - $marginPx) {
            return false;
        }

        if (! $this->isPalmSkinPixel($gd, $x, $y, $ref)) {
            return false;
        }

        return $this->isPalmSkinPixel($gd, $x - $marginPx, $y, $ref)
            && $this->isPalmSkinPixel($gd, $x + $marginPx, $y, $ref)
            && $this->isPalmSkinPixel($gd, $x, $y - $marginPx, $ref)
            && $this->isPalmSkinPixel($gd, $x, $y + $marginPx, $ref);
    }

    /**
     * Pulls an off-skin point inward along the ray toward the palm center until it enters palm skin interior.
     *
     * @param  array{x: float, y: float}  $pt
     * @param  array{y: float, cb: float, cr: float}  $ref
     * @return array{x: float, y: float}
     */
    protected function pullPointIntoPalmSkin(\GdImage $gd, array $pt, float $cxNorm, float $cyNorm, int $w, int $h, array $ref, int $marginPx): array
    {
        for ($step = 0; $step <= 10; $step++) {
            $t = $step * 0.08;
            $nx = $pt['x'] + (($cxNorm - $pt['x']) * $t);
            $ny = $pt['y'] + (($cyNorm - $pt['y']) * $t);
            $px = (int) round($nx * ($w - 1));
            $py = (int) round($ny * ($h - 1));
            if ($this->isInteriorPalmSkin($gd, $px, $py, $w, $h, $ref, $marginPx)) {
                return ['x' => round($nx, 4), 'y' => round($ny, 4)];
            }
        }

        return $pt;
    }

    /**
     * @param  array<int, array{x: float, y: float}>  $points
     * @return array<int, array{x: float, y: float}>
     */
    protected function resamplePolyline(array $points, int $targetCount): array
    {
        $segLens = [];
        $totalLen = 0.0;
        $count = count($points);

        for ($i = 0; $i < $count - 1; $i++) {
            $dx = $points[$i + 1]['x'] - $points[$i]['x'];
            $dy = $points[$i + 1]['y'] - $points[$i]['y'];
            $len = sqrt(($dx * $dx) + ($dy * $dy));
            $segLens[] = $len;
            $totalLen += $len;
        }

        if ($totalLen < 1e-5) {
            return $points;
        }

        $out = [];
        for ($k = 0; $k < $targetCount; $k++) {
            $targetDist = ($k / max(1, $targetCount - 1)) * $totalLen;
            $acc = 0.0;
            $placed = false;

            for ($i = 0; $i < $count - 1; $i++) {
                $seg = $segLens[$i];
                if ($acc + $seg >= $targetDist || $i === $count - 2) {
                    $t = $seg > 1e-6 ? max(0.0, min(1.0, ($targetDist - $acc) / $seg)) : 0.0;
                    $out[] = [
                        'x' => round($points[$i]['x'] + ($t * ($points[$i + 1]['x'] - $points[$i]['x'])), 4),
                        'y' => round($points[$i]['y'] + ($t * ($points[$i + 1]['y'] - $points[$i]['y'])), 4),
                    ];
                    $placed = true;
                    break;
                }
                $acc += $seg;
            }

            if (! $placed) {
                $out[] = $points[$count - 1];
            }
        }

        return $out;
    }

    protected function lumaAt(\GdImage $gd, int $x, int $y): float
    {
        $rgb = imagecolorat($gd, $x, $y);

        return (0.299 * (($rgb >> 16) & 0xFF))
            + (0.587 * (($rgb >> 8) & 0xFF))
            + (0.114 * ($rgb & 0xFF));
    }
}
