<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\FeatureAccess;
use App\Services\PremiumValuePreviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PremiumPreviewController extends Controller
{
    /**
     * Màn hình Sandbox Trải Nghiệm Thử Tính Năng Cao Cấp Trước Thanh Toán (TASK-VAL-27).
     */
    public function preview(Request $request, string $feature, PremiumValuePreviewService $service): View
    {
        abort_unless($service->isSupported($feature), 404);

        $meta = $service->getFeatureMeta($feature);
        $sandboxData = $service->getSandboxData($feature);
        $key = match ($feature) {
            'live-wall' => 'live_wall',
            'memory-vault' => 'memory_vault',
            'welcome-kiosk' => 'kiosk',
            'signature-mosaic' => 'signature_mosaic',
            default => $feature,
        };
        // Admin có thể mở tính năng cho gói miễn phí; khi đó vẫn mời nâng cấp Plus (gói trả phí thấp nhất).
        $tier = app(FeatureAccess::class)->minTier($key) === 'pro' ? 'pro' : 'plus';
        $requiredPlan = Plan::where('slug', $tier)->where('is_active', true)->first();

        return view('client.pages.premium-preview', [
            'feature' => $feature,
            'meta' => $meta,
            'sandboxData' => $sandboxData,
            'requiredTier' => $tier,
            'requiredTierLabel' => $tier === 'plus' ? 'Plus' : 'Pro',
            'requiredPlan' => $requiredPlan,
        ]);
    }
}
