<?php

declare(strict_types=1);

use App\Models\PartnerShopCategory;
use App\Models\PartnerShopOrder;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopPeriod;
use App\Models\PartnerShopProduct;
use App\Models\PartnerShopStaff;
use App\Models\User;
use App\Services\PartnerShop\PartnerShopBillingService;
use App\Services\PartnerShop\PartnerShopCsvService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pcUser(string $role = 'customer'): User
{
    return User::factory()->create(['role' => $role]);
}

function pcCreateShop(User $owner, string $name, string $slug): array
{
    $shop = app(PartnerShopEntitlementService::class)->registerShop($owner, [
        'name' => $name,
        'slug' => $slug,
        'public_phone' => '0901234567',
    ]);

    $cat = PartnerShopCategory::create([
        'partner_shop_id' => $shop->id,
        'name' => "Danh mục {$name}",
        'slug' => "dm-{$slug}",
        'is_active' => true,
    ]);

    $product = PartnerShopProduct::create([
        'partner_shop_id' => $shop->id,
        'category_id' => $cat->id,
        'name' => "Sản phẩm {$name}",
        'slug' => "sp-{$slug}",
        'sku' => strtoupper(substr($slug, 0, 5)).'-01',
        'price_vnd' => 300000,
        'stock_quantity' => 15,
        'status' => PartnerShopProduct::STATUS_ACTIVE,
    ]);

    $order = PartnerShopOrder::create([
        'order_code' => 'ORD-'.strtoupper(substr(uniqid(), -6)),
        'partner_shop_id' => $shop->id,
        'shop_name_snapshot' => $shop->name,
        'buyer_name' => 'Khách Hàng A',
        'buyer_phone' => '0909000111',
        'shipping_address' => 'TP.HCM',
        'subtotal_vnd' => 300000,
        'shipping_fee_vnd' => 0,
        'total_vnd' => 300000,
        'status' => PartnerShopOrder::STATUS_PENDING,
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
    ]);

    return compact('shop', 'cat', 'product', 'order');
}

test('Mục 18.1 & 18.2: Customer thường không vào được Partner Center / Admin; Partner bị chặn vào /admin/partners', function () {
    $customer = pcUser('customer');
    $partnerA = pcUser('customer');
    pcCreateShop($partnerA, 'Shop A', 'shop-sec-a');

    // Customer GET /partner -> chuyển sang đăng ký; GET /partner/register -> 200; POST /partner/products -> 403; JSON -> 403
    $this->actingAs($customer)->get(route('partner_center.dashboard'))->assertRedirect(route('partner_center.register'));
    $this->actingAs($customer)->get(route('partner_center.register'))->assertOk();
    $this->actingAs($customer)->post(route('partner_center.products.store'), ['name' => 'Hack'])->assertForbidden();
    $this->actingAs($customer)->getJson(route('partner_center.dashboard'))->assertForbidden();

    // Customer & Partner A cố truy cập /admin/partners -> bị chặn (redirect login admin)
    $this->actingAs($customer)->get(route('admin.partners.index'))->assertStatus(302);
    $this->actingAs($partnerA)->get(route('admin.partners.index'))->assertStatus(302);
    $this->actingAs($partnerA)->post(route('admin.partners.lock', 1), ['reason' => 'Hack'])->assertStatus(302);
});

test('Mục 18.3, 18.4, 18.5: Chống IDOR/BOLA giữa Partner A & B, chống Mass Assignment, chống Bulk/Import chéo shop và Formula Injection', function () {
    $partnerA = pcUser('customer');
    $partnerB = pcUser('customer');
    $fixA = pcCreateShop($partnerA, 'Shop A', 'shop-idor-a');
    $fixB = pcCreateShop($partnerB, 'Shop B', 'shop-idor-b');

    // Partner A cố truy cập/sửa/xóa sản phẩm, đơn hàng, danh mục của Partner B -> 404
    $this->actingAs($partnerA)->get(route('partner_center.products.edit', $fixB['product']->id))->assertNotFound();
    $this->actingAs($partnerA)->delete(route('partner_center.products.destroy', $fixB['product']->id))->assertNotFound();
    $this->actingAs($partnerA)->get(route('partner_center.orders.show', $fixB['order']->id))->assertNotFound();
    $this->actingAs($partnerA)->post(route('partner_center.orders.update', $fixB['order']->id), ['status' => 'confirmed'])->assertNotFound();
    $this->actingAs($partnerA)->delete(route('partner_center.categories.destroy', $fixB['cat']->id))->assertNotFound();

    // Bulk action của A có lẫn ID sản phẩm của B -> 404 & sản phẩm B nguyên vẹn
    $this->actingAs($partnerA)->post(route('partner_center.products.bulk'), [
        'action' => 'delete',
        'product_ids' => [$fixA['product']->id, $fixB['product']->id],
    ])->assertNotFound();
    expect(PartnerShopProduct::find($fixB['product']->id))->not->toBeNull();

    // Chống Mass Assignment: Partner A gửi role=admin, is_locked=false, current_period_ends_at=2099 -> bị bỏ qua hoàn toàn
    $this->actingAs($partnerA)->post(route('partner_center.settings.update'), [
        'name' => 'Partner A Hợp Lệ',
        'role' => 'admin',
        'is_locked' => false,
    ])->assertRedirect(route('partner_center.settings'));
    expect($partnerA->fresh()->role)->toBe('customer');

    $origEndsAt = $fixA['shop']->trial_ends_at?->toIso8601String();
    $this->actingAs($partnerA)->post(route('partner_center.shop.update'), [
        'name' => 'Shop A Updated',
        'slug' => 'slug-moi-khong-duoc-doi',
        'user_id' => $partnerB->id,
        'is_locked' => false,
        'current_period_ends_at' => '2099-12-31 23:59:59',
    ])->assertRedirect(route('partner_center.shop'));
    $freshShopA = $fixA['shop']->fresh();
    expect($freshShopA->user_id)->toBe($partnerA->id)
        ->and($freshShopA->slug)->toBe('shop-idor-a')
        ->and($freshShopA->current_period_ends_at)->toBeNull()
        ->and($freshShopA->trial_ends_at?->toIso8601String())->toBe($origEndsAt);

    // Chống Formula Injection trong CSV export
    $csv = app(PartnerShopCsvService::class);
    expect($csv->safeCell('=CMD("calc")'))->toBe("'=CMD(\"calc\")")
        ->and($csv->safeCell('+1+1'))->toBe("'+1+1")
        ->and($csv->safeCell('@SUM(A1)'))->toBe("'@SUM(A1)")
        ->and($csv->safeCell('Hoa cưới'))->toBe('Hoa cưới');
});

test('Mục 18.6 & 18.7: Nhân viên Partner chỉ thực hiện đúng quyền được cấp và mất quyền tức thì khi bị thu hồi', function () {
    $owner = pcUser('customer');
    $staffUser = pcUser('customer');
    $fix = pcCreateShop($owner, 'Shop Staff', 'shop-staff-test');

    // Chủ gian hàng mời nhân viên với vai trò order_manager
    $this->actingAs($owner)->post(route('partner_center.staff.invite'), [
        'email' => $staffUser->email,
        'role_key' => 'order_manager',
    ])->assertRedirect(route('partner_center.staff'));

    $staffRecord = PartnerShopStaff::where('user_id', $staffUser->id)->firstOrFail();

    // Nhân viên vào được /partner và /partner/orders (200)
    $this->actingAs($staffUser)->get(route('partner_center.dashboard'))->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->actingAs($staffUser)->get(route('partner_center.orders'))->assertOk();

    // Nhân viên KHÔNG được vào /partner/staff (owner_only), /partner/products/create, /partner/billing -> 403
    $this->actingAs($staffUser)->get(route('partner_center.staff'))->assertForbidden();
    $this->actingAs($staffUser)->get(route('partner_center.products.create'))->assertForbidden();
    $this->actingAs($staffUser)->get(route('partner_center.billing'))->assertForbidden();

    // Chủ gian hàng thu hồi quyền -> phiên hiện có của nhân viên lập tức mất quyền
    $this->actingAs($owner)->post(route('partner_center.staff.revoke', $staffRecord->id))
        ->assertRedirect(route('partner_center.staff'));

    $this->actingAs($staffUser)->getJson(route('partner_center.orders'))->assertForbidden();
    $this->actingAs($staffUser)->post(route('partner_center.orders.update', $fix['order']->id), ['status' => 'confirmed'])
        ->assertForbidden();
});

test('Mục 18.8: Phân quyền Admin giới hạn (content/manager) vs Super Admin, điều chỉnh kỳ không tạo thanh toán giả, chống danh mục vòng lặp', function () {
    $owner = pcUser('customer');
    $fix = pcCreateShop($owner, 'Shop Gov', 'shop-gov-test');

    $contentStaff = pcUser('content');
    $managerAdmin = pcUser('manager');
    $superAdmin = pcUser('admin');

    // Content staff không thuộc quyền vào /admin/partners -> bị chặn (302/403)
    expect(in_array($this->actingAs($contentStaff)->get(route('admin.partners.index'))->status(), [302, 403], true))->toBeTrue();

    // Manager có partners.view & partners.lock nhưng KHÔNG có partners.billing / partners.settings -> 403
    $this->actingAs($managerAdmin)->get(route('admin.partners.index'))->assertOk();
    $this->actingAs($managerAdmin)->get(route('admin.partners.settings'))->assertForbidden();
    $this->actingAs($managerAdmin)->post(route('admin.partners.adjust_period', $fix['shop']->id), [
        'ends_at' => now()->addDays(30)->format('Y-m-d H:i:s'),
        'reason' => 'Thử vượt quyền billing',
    ])->assertForbidden();

    // Super Admin truy cập đầy đủ Dashboard thống kê, hồ sơ, điều chỉnh kỳ manual_admin (không tạo payment giả)
    $this->actingAs($superAdmin)->get(route('admin.partners.analytics'))->assertOk();
    $this->actingAs($superAdmin)->post(route('admin.partners.adjust_period', $fix['shop']->id), [
        'ends_at' => now()->addDays(45)->format('Y-m-d H:i:s'),
        'reason' => 'Hỗ trợ đặc biệt đối tác chiến lược',
    ])->assertRedirect();

    expect(PartnerShopPeriod::where('partner_shop_id', $fix['shop']->id)->where('source', PartnerShopPeriod::SOURCE_MANUAL_ADMIN)->exists())->toBeTrue()
        ->and(PartnerShopPayment::where('partner_shop_id', $fix['shop']->id)->count())->toBe(0);

    // Chống danh mục vòng lặp (cat1 -> cat2 -> cat1)
    $cat2 = PartnerShopCategory::create([
        'partner_shop_id' => $fix['shop']->id,
        'parent_id' => $fix['cat']->id,
        'name' => 'Danh mục con',
        'slug' => 'dm-con',
        'is_active' => true,
    ]);
    $this->actingAs($owner)->put(route('partner_center.categories.update', $fix['cat']->id), [
        'name' => $fix['cat']->name,
        'parent_id' => $cat2->id,
        'is_active' => 1,
    ])->assertSessionHasErrors('parent_id');
});

test('Chuyển mẫu giao diện: miễn phí 1 lần đầu, từ lần 2 tạo thanh toán 50.000đ và tự động chuyển mẫu khi thanh toán thành công', function () {
    $owner = pcUser('customer');
    $fix = pcCreateShop($owner, 'Shop Theme', 'shop-theme-fee');
    $shop = $fix['shop'];
    $origTrialEnds = $shop->trial_ends_at?->toIso8601String();

    // Lần 1: chuyển từ mặc định (shopee-orange) sang beauty-pink -> MIỄN PHÍ, đổi ngay lập tức
    $this->actingAs($owner)->post(route('partner_center.shop.settings.update'), [
        'theme_key' => 'beauty-pink',
        'is_visible' => 1,
    ])->assertRedirect(route('partner_center.shop.settings'));

    expect($shop->fresh()->theme_key)->toBe('beauty-pink')
        ->and($shop->fresh()->theme_switch_count)->toBe(1);

    // Lần 2: chuyển sang cellphones-red -> KHÔNG đổi ngay, tạo yêu cầu thanh toán 50.000đ
    $this->actingAs($owner)->post(route('partner_center.shop.settings.update'), [
        'theme_key' => 'cellphones-red',
        'is_visible' => 1,
    ])->assertRedirect(route('partner_center.shop.settings'));

    expect($shop->fresh()->theme_key)->toBe('beauty-pink');

    $payment = PartnerShopPayment::query()
        ->where('partner_shop_id', $shop->id)
        ->where('payment_type', PartnerShopPayment::TYPE_THEME_SWITCH)
        ->firstOrFail();

    expect($payment->amount_vnd)->toBe(50000)
        ->and($payment->target_theme_key)->toBe('cellphones-red')
        ->and($payment->status)->toBe(PartnerShopPayment::STATUS_PENDING);

    // Thanh toán thành công 50.000đ -> tự động chuyển sang cellphones-red, KHÔNG tạo kỳ thuê và KHÔNG đổi ngày hết hạn
    $billing = app(PartnerShopBillingService::class);
    $res = $billing->settlePayment($payment->request_code, 50000, 'TX-THEME-50K', now()->utc());

    expect($res['ok'])->toBeTrue()
        ->and($shop->fresh()->theme_key)->toBe('cellphones-red')
        ->and($shop->fresh()->theme_switch_count)->toBe(2)
        ->and($shop->fresh()->trial_ends_at?->toIso8601String())->toBe($origTrialEnds)
        ->and(PartnerShopPeriod::where('payment_id', $payment->id)->exists())->toBeFalse();
});
