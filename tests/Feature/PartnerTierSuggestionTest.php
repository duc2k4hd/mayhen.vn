<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Partner;
use App\Models\Plan;
use App\Models\User;
use App\Services\PartnerReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tier is suggested from recent paid referral revenue and never applied automatically', function (): void {
    config()->set('partner.tier_suggestion', ['window_days' => 90, 'gold' => 1_000_000, 'platinum' => 3_000_000]);
    $partner = Partner::create(['user_id' => User::factory()->create()->id, 'business_name' => 'Studio A', 'slug' => 'studio-a', 'partner_code' => 'MH-A', 'phone' => '0900000001', 'email' => 'a@studio.vn', 'tier' => 'silver', 'commission_rate' => 20, 'status' => 'active']);
    $plan = Plan::firstOrCreate(['slug' => 'pro'], ['name' => 'Pro', 'price' => 299000, 'duration_days' => 90, 'max_invitations' => 1, 'is_active' => true]);
    $order = fn (int $amount, string $status, int $daysAgo) => Order::forceCreate(['order_code' => 'MH'.uniqid(), 'user_id' => User::factory()->create()->id, 'plan_id' => $plan->id, 'amount' => $amount, 'status' => $status, 'payment_method' => 'vietqr', 'paid_at' => now()->subDays($daysAgo), 'referral_partner_id' => $partner->id]);
    $order(1_200_000, 'paid', 10);
    $order(5_000_000, 'paid', 200);   // quá cũ
    $order(5_000_000, 'refunded', 5); // đã hoàn tiền

    expect(app(PartnerReferralService::class)->suggestTier($partner))->toMatchArray(['tier' => 'gold', 'revenue' => 1_200_000]);

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('admin.studio_partners.show', $partner->id))
        ->assertOk()
        ->assertSee('Gợi ý hạng: <strong>Gold</strong>', false);
    expect($partner->fresh()->tier)->toBe('silver');
});
