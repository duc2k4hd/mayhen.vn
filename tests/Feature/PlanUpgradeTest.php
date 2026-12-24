<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use App\Services\OrderRefundService;
use App\Services\OrderSettlementService;
use App\Services\PlanAccessService;
use App\Services\PlanUpgradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutMiddleware(ThrottleRequests::class);
    foreach (['plus' => 99000, 'pro' => 199000] as $slug => $price) {
        Plan::updateOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'price' => $price, 'duration_days' => 180, 'max_invitations' => 10, 'is_active' => true]);
    }
});

function upgradePlan(string $slug): Plan
{
    return Plan::where('slug', $slug)->firstOrFail();
}

/** Khách mua Plus cách đây $daysAgo ngày, trả đúng $paid đồng. */
function plusBuyer(int $daysAgo = 0, int $paid = 99000): array
{
    $user = User::factory()->create(['role' => 'customer', 'current_plan_slug' => 'premium']);
    $start = now()->subDays($daysAgo);
    $order = Order::create([
        'user_id' => $user->id, 'plan_id' => upgradePlan('plus')->id, 'amount' => $paid, 'status' => 'paid',
        'paid_at' => $start, 'starts_at' => $start, 'expires_at' => $start->copy()->addMonths(6), 'period_months' => 6,
    ]);
    $user->forceFill(['current_plan_slug' => 'plus', 'plan_started_at' => $start, 'plan_expires_at' => $order->expires_at, 'active_plan_order_id' => $order->id])->save();

    return [$user->fresh(), $order];
}

function plusInvitation(User $user, Order $order, int $daysAgo = 0): Invitation
{
    $template = InvitationTemplate::firstOrCreate(['slug' => 'mau-nang-cap'], ['name' => 'Mẫu', 'thumbnail_url' => '/x.webp', 'category' => 'luxury', 'is_active' => true]);
    $wedding = Wedding::create(['user_id' => $user->id, 'groom_name' => 'A', 'bride_name' => 'B', 'wedding_date' => now()->addMonth()]);
    $invitation = Invitation::forceCreate([
        'wedding_id' => $wedding->id, 'template_id' => $template->id, 'slug' => 'nang-cap-'.$wedding->id,
        'owner_user_id' => $user->id, 'plan_slug' => 'plus', 'plan_cycle_order_id' => $order->id,
        'expires_at' => now()->subDays($daysAgo)->addMonths(6),
    ]);
    $invitation->forceFill(['created_at' => now()->subDays($daysAgo)])->saveQuietly();

    return $invitation->fresh();
}

function payload(array $extra = []): array
{
    return $extra + ['plan_id' => upgradePlan('pro')->id, 'customer_phone' => '0901234567', 'payment_method' => 'vietqr', 'purchase_type' => 'upgrade'];
}

function createUpgradeOrder($test, User $user): Order
{
    $test->actingAs($user)->postJson(route('checkout.process'), payload())->assertOk();

    return Order::where('user_id', $user->id)->whereNotNull('upgrade_from_order_id')->latest('id')->firstOrFail();
}

function pay(Order $order): void
{
    app(OrderSettlementService::class)->settleFromWebhook($order->order_code, $order->amount, 'GD-'.$order->id);
}

test('paying the difference gives exactly what buying pro on day one would have given', function (int $daysAgo): void {
    [$user, $plus] = plusBuyer($daysAgo);
    $invitation = plusInvitation($user, $plus, $daysAgo);

    $order = createUpgradeOrder($this, $user);
    expect($order->amount)->toBe(100000)->and($order->upgrade_from_order_id)->toBe($plus->id);
    pay($order);

    $user->refresh();
    $invitation->refresh();
    $expectedEnd = $plus->starts_at->copy()->addMonths(12);
    expect($user->current_plan_slug)->toBe('pro')
        ->and($user->plan_expires_at->toDateString())->toBe($expectedEnd->toDateString())
        ->and($plus->amount + $order->amount)->toBe(199000)
        ->and($invitation->plan_slug)->toBe('pro')
        ->and($invitation->plan_cycle_order_id)->toBe($order->id)
        ->and($invitation->expires_at->toDateString())->toBe($invitation->created_at->copy()->addMonths(12)->toDateString());

    $quota = app(PlanAccessService::class)->getCreationQuotaSummary($user);
    expect($quota['limit'])->toBe(30)->and($quota['used'])->toBe(1)->and($quota['remaining'])->toBe(29);
})->with(['ngay hôm mua' => 0, 'sau 5 tháng' => 150]);

test('deleted plus invitations still count after upgrading', function (): void {
    [$user, $plus] = plusBuyer();
    plusInvitation($user, $plus)->delete();
    plusInvitation($user, $plus);
    pay(createUpgradeOrder($this, $user));

    expect(app(PlanAccessService::class)->getCreationQuotaSummary($user->fresh())['used'])->toBe(2);
});

test('only the money really paid is credited', function (): void {
    [$user] = plusBuyer(paid: 40000);

    expect(app(PlanUpgradeService::class)->quote($user)['amount'])->toBe(159000);
});

test('no credit without a paid running plus order', function (): void {
    [$free] = plusBuyer(paid: 0);
    [$expired] = plusBuyer(200);
    $gifted = User::factory()->create(['role' => 'customer', 'current_plan_slug' => 'plus', 'plan_expires_at' => now()->addMonths(3)]);
    $service = app(PlanUpgradeService::class);

    foreach ([$free, $expired->fresh(), $gifted] as $user) {
        expect($service->quote($user))->toBeNull();
    }
    $this->actingAs($gifted)->postJson(route('checkout.process'), payload())->assertStatus(422);
});

test('upgrade orders reject coupons and other plans', function (): void {
    [$user] = plusBuyer();

    $this->actingAs($user)->postJson(route('checkout.process'), payload(['coupon_code' => 'GIAM50']))->assertStatus(422);
    $this->actingAs($user)->postJson(route('checkout.process'), payload(['plan_id' => upgradePlan('plus')->id]))->assertStatus(422);
    expect(Order::whereNotNull('upgrade_from_order_id')->count())->toBe(0);
});

test('buying a new pro instead costs full price and starts today', function (): void {
    [$user] = plusBuyer(150);
    $this->actingAs($user)->postJson(route('checkout.process'), payload(['purchase_type' => 'new']))->assertOk();
    $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    expect($order->amount)->toBe(199000)->and($order->upgrade_from_order_id)->toBeNull();
    pay($order);

    expect($user->fresh()->plan_expires_at->toDateString())->toBe(now()->addMonths(12)->toDateString());
});

test('one plus order can only be credited once', function (): void {
    [$user, $plus] = plusBuyer();
    pay(createUpgradeOrder($this, $user));
    $second = Order::create(['user_id' => $user->id, 'plan_id' => upgradePlan('pro')->id, 'amount' => 100000, 'status' => 'pending', 'upgrade_from_order_id' => $plus->id]);
    pay($second);

    expect($second->fresh()->reconciliation_status)->toBe(Order::RECONCILIATION_UPGRADE_HOLD)
        ->and($second->fresh()->expires_at->isFuture())->toBeFalse()
        ->and(app(PlanAccessService::class)->getActivePaidOrders($user, 'pro'))->toHaveCount(1);
});

test('a cancelled upgrade paid after buying a new pro does not shorten or double it', function (): void {
    [$user] = plusBuyer(150);
    $stale = createUpgradeOrder($this, $user);
    $stale->update(['status' => 'cancelled']);
    $this->actingAs($user)->postJson(route('checkout.process'), payload(['purchase_type' => 'new']))->assertOk();
    pay(Order::where('user_id', $user->id)->latest('id')->firstOrFail());
    pay($stale->fresh());

    expect($stale->fresh()->reconciliation_status)->toBe(Order::RECONCILIATION_UPGRADE_HOLD)
        ->and($user->fresh()->plan_expires_at->toDateString())->toBe(now()->addMonths(12)->toDateString())
        ->and(app(PlanAccessService::class)->getCreationQuotaSummary($user->fresh())['limit'])->toBe(30);
});

test('refunding plus before the money arrives leaves the upgrade without any entitlement', function (): void {
    [$user, $plus] = plusBuyer();
    $invitation = plusInvitation($user, $plus);
    $order = createUpgradeOrder($this, $user);
    $plus->update(['status' => 'refunded', 'refunded_at' => now()]);
    $user->forceFill(['current_plan_slug' => 'premium', 'plan_expires_at' => null])->save();

    pay($order);

    expect($order->fresh()->status)->toBe('paid')
        ->and($order->fresh()->reconciliation_status)->toBe(Order::RECONCILIATION_UPGRADE_HOLD)
        ->and(app(PlanAccessService::class)->getAccountActivePlanSlug($user->fresh()))->toBe('premium')
        ->and($invitation->fresh()->plan_slug)->toBe('plus');
});

test('the plus order cannot be refunded while the upgrade stands', function (): void {
    [$user, $plus] = plusBuyer();
    pay(createUpgradeOrder($this, $user));
    $admin = User::factory()->create(['role' => 'admin']);
    $refunds = app(OrderRefundService::class);

    expect(fn () => $refunds->createRefundRequest($plus->fresh(), [], $admin))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $refunds->directRefund($plus->id, 'thử', null, null, $admin))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $plus->fresh()->update(['status' => 'refunded']))->toThrow(InvalidArgumentException::class);
});

test('refunding the upgrade returns the customer to plus, then plus can be refunded', function (): void {
    [$user, $plus] = plusBuyer();
    $invitation = plusInvitation($user, $plus);
    $order = createUpgradeOrder($this, $user);
    pay($order);
    $admin = User::factory()->create(['role' => 'admin']);
    $refunds = app(OrderRefundService::class);

    $refunds->directRefund($order->id, 'đổi ý', null, null, $admin);
    $user->refresh();
    $invitation->refresh();

    expect(app(PlanAccessService::class)->getAccountActivePlanSlug($user))->toBe('plus')
        ->and($user->plan_expires_at->toDateString())->toBe($plus->expires_at->toDateString())
        ->and($invitation->plan_slug)->toBe('plus')
        ->and($invitation->plan_cycle_order_id)->toBe($plus->id)
        ->and($invitation->expires_at->lessThan(now()->addMonths(7)))->toBeTrue();

    $refunds->directRefund($plus->id, 'đổi ý', null, null, $admin);
    expect(app(PlanAccessService::class)->getAccountActivePlanSlug($user->fresh()))->toBe('premium');
});

test('checkout page offers both choices to a plus customer only', function (): void {
    [$user] = plusBuyer();

    $this->actingAs($user)->get(route('checkout.show', 'pro'))->assertOk()
        ->assertSee('Nâng cấp bù chênh lệch — 100.000đ')->assertSee('Mua gói Pro mới — 199.000đ');

    $premium = User::factory()->create(['role' => 'customer', 'current_plan_slug' => 'premium']);
    $this->actingAs($premium)->get(route('checkout.show', 'pro'))->assertOk()->assertDontSee('Nâng cấp bù chênh lệch');
});
