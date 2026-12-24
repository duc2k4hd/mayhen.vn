<?php

declare(strict_types=1);

/**
 * Kiểm tra các phần NỐI với nhau theo vòng đời thật, đi qua đúng route khách / admin dùng.
 */

use App\Jobs\PurgeExpiredInvitationJob;
use App\Mail\StudioPartnerApprovedMail;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use App\Services\CloudflareR2StorageService;
use App\Services\EntitlementStateMachineService;
use App\Services\FeatureAccess;
use App\Services\OrderRefundService;
use App\Services\OrderSettlementService;
use App\Services\PlanAccessService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('plan_features.enforce', true);
    $this->withoutMiddleware(ThrottleRequests::class);
    Mail::fake();
    foreach (['free' => 0, 'premium' => 0, 'plus' => 99000, 'pro' => 199000] as $slug => $price) {
        Plan::updateOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'price' => $price, 'duration_days' => 180, 'max_invitations' => 10, 'is_active' => true]);
    }
    $this->template = InvitationTemplate::create(['name' => 'Mẫu', 'slug' => 'mau-vong-doi', 'thumbnail_url' => '/x.webp', 'category' => 'luxury', 'is_active' => true, 'tier' => 'free']);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function customer(): User
{
    return User::factory()->create(['role' => 'customer', 'current_plan_slug' => 'premium']);
}

function makeInvitation($test, User $user, array $extra = []): Invitation
{
    $wedding = Wedding::create(['user_id' => $user->id, 'groom_name' => 'A', 'bride_name' => 'B', 'wedding_date' => now()->addMonths(2)]);

    return Invitation::forceCreate($extra + [
        'wedding_id' => $wedding->id, 'template_id' => $test->template->id, 'slug' => 'vong-doi-'.$wedding->id, 'owner_user_id' => $user->id,
        'plan_slug' => 'premium', 'is_published' => true, 'expires_at' => now()->addMonths(3),
    ]);
}

function checkout($test, User $user, string $plan, array $extra = []): Order
{
    $test->actingAs($user->fresh())->postJson(route('checkout.process'), $extra + [
        'plan_id' => Plan::where('slug', $plan)->value('id'), 'customer_phone' => '0987654321', 'payment_method' => 'vietqr',
    ])->assertOk();
    $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    app(OrderSettlementService::class)->settleFromWebhook($order->order_code, $order->amount, 'GD-'.$order->id);

    return $order->fresh();
}

function renew($test, User $user, Invitation $invitation, string $plan)
{
    return $test->actingAs($user->fresh())->postJson(route('account.invitations.renew', $invitation->id), ['plan_id' => Plan::where('slug', $plan)->value('id')]);
}

function quotaOf(User $user): array
{
    return app(PlanAccessService::class)->getCreationQuotaSummary($user->fresh());
}

test('full journey: free account, plus, upgrade, expiry, back to free with old invitations still alive', function (): void {
    $user = customer();
    $access = app(FeatureAccess::class);
    $old = makeInvitation($this, $user);
    $domain = fn (Invitation $i) => $this->actingAs($user->fresh())->get("/tai-khoan/thiep/{$i->id}/ten-mien")->status();
    $seating = fn (Invitation $i) => $this->actingAs($user->fresh())->get("/tai-khoan/thiep/{$i->id}/so-do-ban-tiec")->status();

    expect([$seating($old), $domain($old)])->toBe([302, 302]);

    $plus = checkout($this, $user, 'plus');
    expect([$seating($old), $domain($old)])->toBe([200, 302])->and(quotaOf($user)['limit'])->toBe(10);

    // Thiệp cũ vào gói Plus: đủ 6 tháng, tốn 1 lượt; bấm lần hai không cộng thêm.
    renew($this, $user, $old, 'plus')->assertOk()->assertJson(['success' => true]);
    expect($old->fresh()->expires_at->toDateString())->toBe(now()->addMonths(6)->toDateString())->and(quotaOf($user)['used'])->toBe(1);
    renew($this, $user, $old, 'plus')->assertStatus(422);
    expect(quotaOf($user)['used'])->toBe(1);

    $this->travel(2)->months();
    $upgrade = checkout($this, $user, 'pro', ['purchase_type' => 'upgrade']);
    expect($upgrade->amount)->toBe(100000)->and($domain($old))->toBe(200)
        ->and($old->fresh()->expires_at->toDateString())->toBe($plus->starts_at->copy()->addMonths(12)->toDateString())
        ->and(quotaOf($user))->toMatchArray(['limit' => 30, 'used' => 1])
        ->and(EntitlementStateMachineService::canAccessFeature($old->fresh(), 'remove_branding'))->toBeTrue();
    $this->actingAs($user->fresh())->get(route('checkout.first_success', $upgrade->order_code))->assertOk()
        ->assertSee($upgrade->expires_at->format('d/m/Y'));

    // Thiệp tạo tháng thứ 11 sống lâu hơn gói; tài khoản hết gói thì thiệp vẫn giữ quyền Pro.
    $this->travel(9)->months();
    $late = makeInvitation($this, $user);
    renew($this, $user, $late, 'pro')->assertOk();
    $this->travel(2)->months();
    $this->artisan('mayhen:sync-plan-expirations');
    expect($user->fresh()->current_plan_slug)->toBe('premium')
        ->and($access->allows($user->fresh(), 'custom_domain', $late->fresh()))->toBeTrue()
        ->and($access->allows($user->fresh(), 'custom_domain', $old->fresh()))->toBeFalse()
        ->and($access->allows($user->fresh(), 'custom_domain'))->toBeFalse();
});

test('renewal popup offers the current plan for one slot instead of selling it again', function (): void {
    $user = customer();
    $invitation = makeInvitation($this, $user);
    $options = fn (): array => $this->actingAs($user->fresh())->getJson(route('account.invitations.lifecycle', $invitation->id))->json('lifecycle.renewal_options');

    expect(array_column($options(), 'formatted_price', 'slug'))->toBe(['plus' => '99.000đ', 'pro' => '199.000đ']);
    checkout($this, $user, 'plus');
    expect(array_column($options(), 'formatted_price', 'slug'))->toBe(['plus' => '0đ · dùng 1 lượt', 'pro' => '199.000đ']);
    renew($this, $user, $invitation, 'pro')->assertOk()->assertJsonFragment(['checkout_url' => route('checkout.show', ['planSlug' => 'pro', 'invitation_id' => $invitation->id])]);
});

test('renewing by one slot respects ownership, quota and gifted plans', function (): void {
    $user = customer();
    checkout($this, $user, 'plus');
    foreach (range(1, 10) as $i) {
        renew($this, $user, makeInvitation($this, $user), 'plus')->assertOk();
    }
    renew($this, $user, makeInvitation($this, $user), 'plus')->assertStatus(422);

    renew($this, $user, makeInvitation($this, customer()), 'plus')->assertForbidden();

    $gifted = customer();
    $gifted->forceFill(['current_plan_slug' => 'plus', 'plan_expires_at' => now()->addMonths(3)])->save();
    renew($this, $gifted, makeInvitation($this, $gifted), 'plus')->assertStatus(422);
});

test('renewing an invitation by choosing the upgrade also puts that invitation into pro', function (): void {
    $user = customer();
    checkout($this, $user, 'plus');
    $old = makeInvitation($this, $user);
    checkout($this, $user, 'pro', ['purchase_type' => 'upgrade', 'invitation_id' => $old->id]);

    expect($old->fresh()->plan_slug)->toBe('pro')
        ->and($old->fresh()->expires_at->toDateString())->toBe(now()->addMonths(12)->toDateString())
        ->and(quotaOf($user)['used'])->toBe(1);
});

test('upgrading then refunding leaves a renewed old invitation exactly where plus had put it', function (): void {
    $user = customer();
    $old = makeInvitation($this, $user, ['expires_at' => now()->addDays(10)]);
    $old->forceFill(['created_at' => now()->subMonths(5)])->saveQuietly();
    $plus = checkout($this, $user, 'plus', ['invitation_id' => $old->id]);
    $before = $old->fresh()->expires_at->toDateString();

    $upgrade = checkout($this, $user, 'pro', ['purchase_type' => 'upgrade']);
    expect($old->fresh()->expires_at->toDateString())->toBe(Carbon::parse($before)->addMonths(6)->toDateString())
        ->and($old->fresh()->expires_at->greaterThan(now()->addMonths(11)))->toBeTrue();

    app(OrderRefundService::class)->directRefund($upgrade->id, 'đổi ý', null, null, $this->admin);
    expect($old->fresh()->expires_at->toDateString())->toBe($before)->and($old->fresh()->plan_cycle_order_id)->toBe($plus->id);
});

test('a held upgrade is visible to the customer and admin, survives reconciliation edits, and can be refunded', function (): void {
    $user = customer();
    $plus = checkout($this, $user, 'plus');
    $this->actingAs($user->fresh())->postJson(route('checkout.process'), ['plan_id' => Plan::where('slug', 'pro')->value('id'), 'customer_phone' => '0987654321', 'payment_method' => 'vietqr', 'purchase_type' => 'upgrade'])->assertOk();
    $upgrade = Order::where('user_id', $user->id)->latest('id')->first();
    app(OrderRefundService::class)->directRefund($plus->id, 'đổi ý', null, null, $this->admin);
    app(OrderSettlementService::class)->settleFromWebhook($upgrade->order_code, $upgrade->amount, 'GD-GIU');
    $upgrade->refresh();

    expect($upgrade->isUpgradeHeld())->toBeTrue()->and(app(PlanAccessService::class)->getAccountActivePlanSlug($user->fresh()))->toBe('premium');
    $upgrade->update(['reconciliation_status' => 'pending']);
    expect($upgrade->fresh()->isUpgradeHeld())->toBeTrue();

    $this->actingAs($user->fresh())->get(route('checkout.first_success', $upgrade->order_code))->assertOk()
        ->assertSee('Chưa Thể Nâng Cấp')->assertDontSee('Kích Hoạt Gói Dịch Vụ Thành Công!');
    $this->actingAs($this->admin)->get(route('admin.orders.index', ['status' => 'upgrade_held']))->assertOk()->assertSee($upgrade->order_code)->assertDontSee($plus->order_code);

    app(OrderRefundService::class)->directRefund($upgrade->id, 'hoàn đơn giữ', null, null, $this->admin);
    expect($upgrade->fresh()->status)->toBe('refunded');
});

test('studio journey: register, approve, create, hand over, couple buys with code, studio gets paid once', function (): void {
    $owner = customer();
    $this->actingAs($owner)->post(route('partner.register.store'), ['business_name' => 'Studio Nối', 'phone' => '0911222333', 'email' => 'noi@example.com']);
    $partner = Partner::where('user_id', $owner->id)->firstOrFail();
    $this->actingAs($this->admin)->post(route('admin.studio_partners.approve', $partner->id));
    Mail::assertQueued(StudioPartnerApprovedMail::class, 1);
    expect((new StudioPartnerApprovedMail($partner->fresh()))->render())->toContain($partner->partner_code);

    $this->actingAs($owner->fresh())->post(route('partner.weddings.store'), ['template_id' => $this->template->id, 'groom_name' => 'Nam', 'bride_name' => 'Vy', 'wedding_date' => now()->addMonths(2)->format('Y-m-d')]);
    $wedding = Wedding::where('partner_id', $partner->id)->firstOrFail();
    $invitation = $wedding->invitations()->firstOrFail();
    $couple = customer();
    $this->actingAs($couple)->post(route('account.claim_partner_invitation'), ['handover_code' => $wedding->handover_code]);

    // Mã studio điền sẵn khi cặp đôi gia hạn đúng thiệp studio làm.
    $this->actingAs($couple->fresh())->get(route('checkout.show', ['planSlug' => 'plus', 'invitation_id' => $invitation->id]))->assertOk()->assertSee('value="'.$partner->partner_code.'"', false);
    $plus = checkout($this, $couple, 'plus', ['partner_code' => $partner->partner_code]);
    renew($this, $couple, $invitation, 'plus')->assertOk();
    $upgrade = checkout($this, $couple, 'pro', ['purchase_type' => 'upgrade', 'partner_code' => $partner->partner_code]);

    // Tổng hoa hồng = 20% của đúng 199.000đ đã trả, không tính trùng phần Plus.
    expect((float) PartnerCommission::sum('amount'))->toBe(39800.0);

    $refunds = app(OrderRefundService::class);
    $refunds->directRefund($upgrade->id, 'đổi ý', null, null, $this->admin);
    $refunds->directRefund($plus->id, 'đổi ý', null, null, $this->admin);
    expect(PartnerCommission::where('status', 'cancelled')->count())->toBe(2)
        ->and($invitation->fresh()->expires_at->toDateString())->toBe($invitation->created_at->copy()->addMonths(6)->toDateString())
        ->and($wedding->fresh()->user_id)->toBe($couple->id);
});

test('a studio pro plan covers only client invitations put into it, one slot each, even after handover', function (): void {
    $owner = customer();
    $partner = Partner::create(['user_id' => $owner->id, 'business_name' => 'S', 'slug' => 's-pro', 'partner_code' => 'MH-PARTNER-SPRO', 'phone' => '0911000111', 'email' => 's@example.com', 'status' => 'active']);
    checkout($this, $owner, 'pro');
    $create = function () use ($owner, $partner): Invitation {
        $this->actingAs($owner->fresh())->post(route('partner.weddings.store'), ['template_id' => $this->template->id, 'groom_name' => 'Nam', 'bride_name' => 'Vy', 'wedding_date' => now()->addMonths(2)->format('Y-m-d')]);

        return Wedding::where('partner_id', $partner->id)->latest('id')->first()->invitations()->first();
    };
    $client = $create();
    $page = "/tai-khoan/thiep/{$client->id}/ten-mien";

    // Studio có Pro, thiệp riêng dùng được ngay, thiệp khách thì phải đưa vào gói.
    $own = makeInvitation($this, $owner);
    $this->actingAs($owner->fresh())->get("/tai-khoan/thiep/{$own->id}/ten-mien")->assertOk();
    $this->actingAs($owner->fresh())->get($page)->assertRedirect(route('account.invitations'))->assertSessionHas('error');
    renew($this, $owner, $client, 'pro')->assertOk();
    $this->actingAs($owner->fresh())->get($page)->assertOk();
    expect(quotaOf($owner)['used'])->toBe(1);

    // Bàn giao: cặp đôi giữ quyền Pro của thiệp, studio không được trả lại lượt.
    $couple = customer();
    $this->actingAs($couple)->post(route('account.claim_partner_invitation'), ['handover_code' => $client->wedding->handover_code]);
    $this->actingAs($couple->fresh())->get($page)->assertOk();
    expect(quotaOf($owner)['used'])->toBe(1)->and(quotaOf($couple)['plan_slug'])->toBe('premium');

    // Cặp đôi tự mua gói thì gói của họ phủ thiệp nhận từ studio như thiệp thường.
    $second = $create();
    $buyer = customer();
    $this->actingAs($buyer)->post(route('account.claim_partner_invitation'), ['handover_code' => $second->wedding->handover_code]);
    checkout($this, $buyer, 'plus');
    $this->actingAs($buyer->fresh())->get("/tai-khoan/thiep/{$second->id}/so-do-ban-tiec")->assertOk();
});

test('innodb command is a harmless preview by default', function (): void {
    $this->artisan('mayhen:convert-innodb')->assertSuccessful();
});

test('copies never inherit entitlements the admin granted to one invitation', function (): void {
    $user = customer();
    checkout($this, $user, 'plus');
    $source = makeInvitation($this, $user);
    EntitlementStateMachineService::setOverride($source, 'custom_domain', true, 'tặng', $this->admin->id);

    $this->actingAs($user->fresh())->post(route('account.invitations.duplicate', $source->id));
    $this->actingAs($user->fresh())->postJson(route('account.ceremony.fork', $source->id), ['mode' => 'groom_side', 'separate_project' => true]);

    $copies = Invitation::where('id', '>', $source->id)->get();
    expect($copies)->toHaveCount(2);
    foreach ($copies as $copy) {
        expect(app(FeatureAccess::class)->allows($user->fresh(), 'custom_domain', $copy))->toBeFalse()
            ->and($copy->custom_config)->not->toHaveKey('entitlement_overrides');
    }
});

test('purging an expired invitation keeps photos still used by a separated ceremony', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('weddings/photos/chung.jpg', 'x');
    $user = customer();
    $url = '/storage/weddings/photos/chung.jpg';
    $expired = makeInvitation($this, $user, ['expires_at' => now()->subDays(30)]);
    $alive = makeInvitation($this, $user);
    foreach ([$expired, $alive] as $i) {
        $i->wedding->update(['cover_photo_url' => $url]);
    }

    (new PurgeExpiredInvitationJob($expired->id, 'expired'))->handle(app(CloudflareR2StorageService::class));
    expect($expired->fresh()?->purged_at ?? Invitation::withTrashed()->find($expired->id)->purged_at)->not->toBeNull();
    Storage::disk('public')->assertExists('weddings/photos/chung.jpg');

    $alive->forceFill(['expires_at' => now()->subDays(30)])->save();
    (new PurgeExpiredInvitationJob($alive->id, 'expired'))->handle(app(CloudflareR2StorageService::class));
    Storage::disk('public')->assertMissing('weddings/photos/chung.jpg');
});
