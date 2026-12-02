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

    protected function lumaAt(\GdImage $gd, int $x, int $y): float
    {
        $rgb = imagecolorat($gd, $x, $y);

        return (0.299 * (($rgb >> 16) & 0xFF))
            + (0.587 * (($rgb >> 8) & 0xFF))
            + (0.114 * ($rgb & 0xFF));
    }
}
