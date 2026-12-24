<?php

namespace Tests;

use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Mẫu trả phí chỉ công khai được khi chủ thiệp có gói tương ứng. */
    public static function grantProPlan(int $userId): void
    {
        $plan = Plan::firstOrCreate(['slug' => 'pro'], ['name' => 'Gói Pro', 'price' => 299000, 'duration_days' => 730, 'max_invitations' => 10, 'features' => [], 'is_active' => true]);
        Order::create(['order_code' => 'MH'.uniqid(), 'user_id' => $userId, 'plan_id' => $plan->id, 'amount' => $plan->price, 'status' => 'paid', 'payment_method' => 'vietqr', 'paid_at' => now()]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        PlatformSetting::clearRuntimeCache();
        config(['app.name' => PlatformSetting::getBrandName()]);

        // Mẫu không ghi hạng được hệ thống coi là Plus, nên thiệp dùng nó không được công khai.
        // Test nào không nói rõ hạng mẫu thì hiểu là mẫu Free.
        InvitationTemplate::creating(function (InvitationTemplate $template): void {
            $config = $template->default_config ?? [];
            if (! isset($config['tier'])) {
                $template->default_config = ['tier' => 'free'] + $config;
            }
        });
    }
}
