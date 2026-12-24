<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use App\Services\Community\CommunityPaymentService;
use App\Services\OrderRefundService;
use App\Services\OrderSettlementService;
use App\Services\PartnerManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutMiddleware(ThrottleRequests::class);
    foreach (['plus' => 99000, 'pro' => 199000] as $slug => $price) {
        Plan::updateOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'price' => $price, 'duration_days' => 180, 'max_invitations' => 10, 'is_active' => true]);
    }
    $this->template = InvitationTemplate::create(['name' => 'Mẫu', 'slug' => 'mau-doi-tac', 'thumbnail_url' => '/x.webp', 'category' => 'luxury', 'is_active' => true]);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function studio(string $status = 'active', array $config = []): Partner
{
    $user = User::factory()->create(['role' => 'partner']);

    return Partner::create([
        'user_id' => $user->id, 'business_name' => 'Studio '.$user->id, 'slug' => 'studio-'.$user->id,
        'partner_code' => 'MH-PARTNER-T'.$user->id, 'phone' => '0911'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
        'email' => "studio{$user->id}@example.com", 'commission_rate' => 20, 'wallet_balance' => 0, 'status' => $status, 'custom_config' => $config,
    ]);
}

function newWedding($test, Partner $partner)
{
    return $test->actingAs($partner->user)->post(route('partner.weddings.store'), [
        'template_id' => $test->template->id, 'groom_name' => 'Nam', 'bride_name' => 'Vy', 'wedding_date' => now()->addDays(60)->format('Y-m-d'),
    ]);
}

/** Studio tạo thiệp rồi bàn giao cho một khách mới. */
function handOver($test, Partner $partner): array
{
    newWedding($test, $partner);
    $wedding = Wedding::where('partner_id', $partner->id)->latest('id')->firstOrFail();
    $couple = User::factory()->create(['role' => 'customer']);
    $test->actingAs($couple)->post(route('account.claim_partner_invitation'), ['handover_code' => $wedding->handover_code]);

    return [$wedding->fresh(), $couple, $wedding->invitations()->first()];
}

function buyWithCode($test, User $buyer, string $code, string $plan = 'pro')
{
    return $test->actingAs($buyer)->postJson(route('checkout.process'), [
        'plan_id' => Plan::where('slug', $plan)->value('id'), 'customer_phone' => '0987654321', 'payment_method' => 'vietqr', 'partner_code' => $code,
    ]);
}

function settleOrder(User $buyer): Order
{
    $order = Order::where('user_id', $buyer->id)->latest('id')->firstOrFail();
    app(OrderSettlementService::class)->settleFromWebhook($order->order_code, $order->amount, 'GD-'.$order->id);

    return $order->fresh();
}

// ── 1. Duyệt và thời hạn ───────────────────────────────────────────────────

test('a new partner cannot create client invitations until an admin approves', function (): void {
    $user = User::factory()->create(['role' => 'customer']);
    $this->actingAs($user)->post(route('partner.register.store'), ['business_name' => 'Studio Mới', 'phone' => '0988776655', 'email' => 'moi@example.com']);
    $partner = Partner::where('user_id', $user->id)->firstOrFail();

    $this->actingAs($user->fresh())->get(route('partner.dashboard'))->assertOk()->assertSee('Hồ sơ đang chờ duyệt');
    $this->get(route('partner.weddings.create'))->assertRedirect(route('partner.dashboard'));
    newWedding($this, $partner)->assertRedirect(route('partner.dashboard'));
    expect(Wedding::where('partner_id', $partner->id)->count())->toBe(0);

    $this->actingAs($user->fresh())->post(route('admin.studio_partners.approve', $partner->id));
    expect($partner->fresh()->status)->toBe('pending');

    $this->actingAs($this->admin)->get(route('admin.studio_partners.show', $partner->id))->assertOk()->assertSee('Phê Duyệt Hồ Sơ');
    $this->actingAs($this->admin)->post(route('admin.studio_partners.approve', $partner->id))->assertSessionHas('success');
    newWedding($this, $partner->fresh());
    expect(Wedding::where('partner_id', $partner->id)->count())->toBe(1);
});

test('a community-only partner needs approval and shows an approve button', function (): void {
    $partner = studio(config: ['studio_access' => false]);

    expect($partner->isActive())->toBeTrue();
    newWedding($this, $partner);
    expect(Wedding::where('partner_id', $partner->id)->count())->toBe(0);

    $this->actingAs($this->admin)->get(route('admin.studio_partners.index'))->assertOk()->assertSee(route('admin.studio_partners.approve', $partner->id));
    app(PartnerManagementService::class)->approvePartner($partner, $this->admin->id);
    expect($partner->fresh()->hasStudioAccess())->toBeTrue();
});

test('client invitations are unlimited in number but last six months, also after handover', function (): void {
    $partner = studio();
    foreach (range(1, 5) as $i) {
        newWedding($this, $partner);
    }
    expect(Invitation::count())->toBe(5)
        ->and(Invitation::whereNull('expires_at')->count())->toBe(0);

    [, $couple, $invitation] = handOver($this, $partner);
    expect($invitation->expires_at->toDateString())->toBe(now()->addMonths(6)->toDateString())
        ->and($invitation->fresh()->owner_user_id)->toBe($couple->id);
});

// ── 2. Hoa hồng ────────────────────────────────────────────────────────────

test('a paid order with a partner code creates one pending commission on the money received', function (): void {
    $partner = studio();
    $buyer = User::factory()->create(['role' => 'customer']);

    buyWithCode($this, $buyer, strtolower($partner->partner_code))->assertOk();
    expect(PartnerCommission::count())->toBe(0);
    $order = settleOrder($buyer);
    app(OrderSettlementService::class)->activateEntitlementForApprovedOrder($order);

    $commission = PartnerCommission::sole();
    expect((float) $commission->amount)->toBe(39800.0)->and($commission->status)->toBe('pending')->and($commission->order_id)->toBe($order->id);
    $this->actingAs($this->admin)->get(route('admin.partners.commissions'))->assertOk()->assertSee($order->order_code);
    $this->actingAs($partner->user)->get(route('partner.dashboard'))->assertOk()->assertSee('39.800');
});

test('own, wrong, pending and suspended codes are refused', function (): void {
    $partner = studio();
    $friend = User::factory()->create(['role' => 'customer', 'phone' => $partner->phone]);
    $buyer = User::factory()->create(['role' => 'customer']);

    buyWithCode($this, $partner->user, $partner->partner_code)->assertStatus(422);
    buyWithCode($this, $friend, $partner->partner_code)->assertStatus(422);
    buyWithCode($this, $buyer, 'MH-PARTNER-SAI')->assertStatus(422);
    buyWithCode($this, $buyer, studio('pending')->partner_code)->assertStatus(422);
    buyWithCode($this, $buyer, studio('suspended')->partner_code)->assertStatus(422);
    expect(Order::count())->toBe(0);
});

test('the showcase link prefills the code at checkout', function (): void {
    $partner = studio();
    $buyer = User::factory()->create(['role' => 'customer']);
    $this->actingAs($buyer)->get(route('studio.showcase', $partner->slug))->assertOk();

    $this->get(route('checkout.show', 'pro'))->assertOk()->assertSee('value="'.$partner->partner_code.'"', false);
});

test('refunds cancel an unpaid commission and it can no longer be settled', function (): void {
    $partner = studio();
    $buyer = User::factory()->create(['role' => 'customer']);
    buyWithCode($this, $buyer, $partner->partner_code);
    $order = settleOrder($buyer);

    app(OrderRefundService::class)->directRefund($order->id, 'đổi ý', null, null, $this->admin);
    $commission = PartnerCommission::sole();

    expect($commission->status)->toBe('cancelled')->and((float) $partner->fresh()->wallet_balance)->toBe(0.0);
    $this->actingAs($this->admin)->post("/admin/partners/commissions/{$commission->id}/settle", ['bank_reference_code' => 'FT12345'])->assertSessionHas('error');
    expect($commission->fresh()->status)->toBe('cancelled');
});

test('a commission already paid out is deducted from the next one after a refund', function (): void {
    $partner = studio();
    $service = app(PartnerManagementService::class);
    $first = User::factory()->create(['role' => 'customer']);
    buyWithCode($this, $first, $partner->partner_code, 'plus');
    $order = settleOrder($first);
    $service->settleCommission(PartnerCommission::sole(), 'FT11111', 'chi', $this->admin->id);
    app(OrderRefundService::class)->directRefund($order->id, 'đổi ý', null, null, $this->admin);
    expect((float) $partner->fresh()->wallet_balance)->toBe(-19800.0);

    $second = User::factory()->create(['role' => 'customer']);
    buyWithCode($this, $second, $partner->partner_code);
    settleOrder($second);
    $commission = PartnerCommission::where('status', 'pending')->sole();
    expect($commission->netPayable())->toBe(['offset' => 19800.0, 'payable' => 20000.0]);

    $service->settleCommission($commission, 'FT22222', 'chi', $this->admin->id);
    expect((float) $partner->fresh()->wallet_balance)->toBe(0.0);
});

test('staff can open the commission ledger once commissions exist', function (): void {
    PartnerCommission::create(['partner_id' => studio()->id, 'amount' => 1000, 'type' => 'commission', 'status' => 'pending']);

    $this->actingAs($this->admin)->get(route('staff.commissions.index'))->assertOk();
});

// ── 3. Quyền studio sau bàn giao ───────────────────────────────────────────

test('the studio loses every management page after handover unless the couple allows it', function (): void {
    $partner = studio();
    [$wedding, $couple, $invitation] = handOver($this, $partner);
    $paths = ['so-do-ban-tiec', 'ten-mien', 'man-hinh-chieu', 'hop-thoi-gian', 'trung-tam-quyen-rieng-tu'];
    $statuses = fn (User $user): array => array_map(fn (string $p) => $this->actingAs($user->fresh())->get("/tai-khoan/thiep/{$invitation->id}/{$p}")->status(), $paths);

    expect($statuses($partner->user))->toBe(array_fill(0, 5, 404))
        ->and($statuses($couple))->toBe(array_fill(0, 5, 200));

    $this->actingAs($partner->user)->post(route('account.studio_access.toggle', $invitation->id))->assertNotFound();
    $this->actingAs($couple)->get(route('account.invitations'))->assertOk()->assertSee('Cho phép studio');
    $this->actingAs($couple)->post(route('account.studio_access.toggle', $invitation->id))->assertSessionHas('success');
    expect($wedding->fresh()->allowsStudio($partner->user->fresh()))->toBeTrue()
        ->and($statuses($partner->user))->toBe(array_fill(0, 5, 200));

    $this->actingAs($couple)->post(route('account.studio_access.toggle', $invitation->id));
    expect($statuses($partner->user))->toBe(array_fill(0, 5, 404));
});

test('an old studio session does not keep owner rights after handover', function (): void {
    $partner = studio();
    [, , $invitation] = handOver($this, $partner);
    newWedding($this, $partner);
    $own = Invitation::latest('id')->first();

    $this->actingAs($partner->user->fresh())->withSession(['owned_invitation_slugs' => [$invitation->slug, $own->slug]])
        ->get("/tai-khoan/thiep/{$invitation->id}/so-do-ban-tiec")->assertNotFound();
    expect(session('owned_invitation_slugs'))->toBe([$own->slug]);
});

test('buying a community plan neither unlocks a suspended studio nor grants studio rights', function (): void {
    $service = app(CommunityPaymentService::class);
    $activate = new ReflectionMethod($service, 'activatePartnerSubscription');
    $buy = fn (User $user) => $activate->invoke($service, $service->createOrResumePartnerSubscription($user), 'GD-'.$user->id, 'test');

    $suspended = studio('suspended');
    $pending = studio('pending');
    $newcomer = User::factory()->create(['role' => 'customer', 'phone' => '0900000001']);
    foreach ([$suspended->user, $pending->user, $newcomer] as $user) {
        $buy($user);
    }

    expect($suspended->fresh()->status)->toBe('suspended')
        ->and($pending->fresh()->isActive())->toBeTrue()
        ->and($pending->fresh()->hasStudioAccess())->toBeFalse()
        ->and($newcomer->fresh()->partner->hasStudioAccess())->toBeFalse();
});

test('an admin can change the commission rate and suspend a studio', function (): void {
    $partner = studio();
    $this->actingAs($this->admin)->put(route('admin.studio_partners.update_rate', $partner->id), ['commission_rate' => 25, 'tier' => 'gold'])->assertSessionHas('success');
    $this->actingAs($this->admin)->post(route('admin.studio_partners.suspend', $partner->id), ['reason' => 'Vi phạm chính sách'])->assertSessionHas('success');

    expect((float) $partner->fresh()->commission_rate)->toBe(25.0)->and($partner->fresh()->isSuspended())->toBeTrue();
});

test('no controller decides studio access by comparing partner ids itself', function (): void {
    foreach (glob(app_path('Http/Controllers/Client/*.php')) as $file) {
        expect(preg_match('/partner_id === \(int\)/', file_get_contents($file)))->toBe(0, basename($file));
    }
});
