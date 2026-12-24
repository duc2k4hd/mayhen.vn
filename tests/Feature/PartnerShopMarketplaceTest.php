<?php

declare(strict_types=1);

use App\Mail\PartnerShopLifecycleMail;
use App\Models\PartnerShop;
use App\Models\PartnerShopCategory;
use App\Models\PartnerShopOrder;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopPeriod;
use App\Models\PartnerShopProduct;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\User;
use App\Services\PartnerShop\PartnerShopBillingService;
use App\Services\PartnerShop\PartnerShopCartOrderService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use App\Services\PartnerShop\PartnerShopNotificationService;
use App\Services\SitemapGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function makeUser(string $role = 'customer'): User
{
    return User::factory()->create(['role' => $role]);
}

function seedShopFixture(
    User $owner,
    string $name,
    string $slug,
    Carbon $registeredAtVn,
    ?ShopProduct $sharedProduct = null
): array {
    $entitlement = app(PartnerShopEntitlementService::class);
    $shop = $entitlement->registerShop($owner, [
        'name' => $name,
        'slug' => $slug,
        'public_phone' => '0901234567',
        'shipping_contact_name' => $owner->name,
        'shipping_phone' => '0901234567',
        'shipping_address' => '123 Nguyễn Huệ, Q1, TP.HCM',
    ], $registeredAtVn->copy()->utc());

    $category = PartnerShopCategory::create([
        'partner_shop_id' => $shop->id,
        'name' => 'Phụ kiện cưới '.$name,
        'slug' => 'phu-kien-'.$slug,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $activeProduct = PartnerShopProduct::create([
        'partner_shop_id' => $shop->id,
        'category_id' => $category->id,
        'shared_product_id' => $sharedProduct?->id,
        'name' => 'Hoa Cầm Tay '.$name,
        'slug' => 'hoa-cam-tay-'.$slug,
        'sku' => 'SKU-'.strtoupper($slug),
        'price_vnd' => 450000,
        'stock_quantity' => 10,
        'status' => PartnerShopProduct::STATUS_ACTIVE,
    ]);

    $draftProduct = PartnerShopProduct::create([
        'partner_shop_id' => $shop->id,
        'category_id' => $category->id,
        'name' => 'Sản Phẩm Nháp '.$name,
        'slug' => 'sp-nhap-'.$slug,
        'price_vnd' => 200000,
        'stock_quantity' => 5,
        'status' => PartnerShopProduct::STATUS_DRAFT,
    ]);

    $hiddenProduct = PartnerShopProduct::create([
        'partner_shop_id' => $shop->id,
        'category_id' => $category->id,
        'name' => 'Sản Phẩm Ẩn '.$name,
        'slug' => 'sp-an-'.$slug,
        'price_vnd' => 250000,
        'stock_quantity' => 5,
        'status' => PartnerShopProduct::STATUS_HIDDEN,
    ]);

    return compact('shop', 'category', 'activeProduct', 'draftProduct', 'hiddenProduct');
}

test('T01: không tạo trùng khi gửi đăng ký lặp, đổi tên/slug hoặc xóa rồi tạo lại không cấp lại 7 ngày đầu', function () {
    $entitlement = app(PartnerShopEntitlementService::class);
    $seller = makeUser();
    $startVn = Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE);

    $shop1 = $entitlement->registerShop($seller, [
        'name' => 'Hoa Cưới Ánh Dương',
        'slug' => 'hoa-cuoi-anh-duong',
        'shipping_contact_name' => 'Ánh Dương',
        'shipping_phone' => '0909111222',
        'shipping_address' => 'Hà Nội',
    ], $startVn->copy()->utc());

    expect($entitlement->formatVnDateTime($shop1->trial_ends_at))->toBe('08/03/2027 09:00');

    // Gửi đăng ký lần 2 trên cùng tài khoản -> bị chặn
    expect(fn () => $entitlement->registerShop($seller, [
        'name' => 'Shop Thứ 2',
        'slug' => 'shop-thu-2',
        'shipping_contact_name' => 'Ánh Dương',
        'shipping_phone' => '0909111222',
        'shipping_address' => 'Hà Nội',
    ], $startVn->copy()->addDay()->utc()))->toThrow(ValidationException::class);

    // Đổi tên / đổi slug không cấp lại 7 ngày
    $this->actingAs($seller)->post(route('seller.profile.update'), [
        'name' => 'Hoa Cưới Ánh Dương Mới',
        'slug' => 'hoa-cuoi-anh-duong-moi',
        'shipping_contact_name' => 'Ánh Dương',
        'shipping_phone' => '0909111222',
        'shipping_address' => 'Hà Nội',
        'is_visible' => '1',
    ])->assertRedirect(route('seller.profile'));

    expect($entitlement->formatVnDateTime($shop1->fresh()->trial_ends_at))->toBe('08/03/2027 09:00');

    // Xóa mềm gian hàng cũ rồi tạo gian hàng mới -> KHÔNG cấp lại 7 ngày đầu
    $entitlement->softDeleteShop($shop1->fresh(), $seller, 'Test xóa tạo lại');
    $shop2 = $entitlement->registerShop($seller, [
        'name' => 'Shop Tạo Lại',
        'slug' => 'shop-tao-lai',
        'shipping_contact_name' => 'Ánh Dương',
        'shipping_phone' => '0909111222',
        'shipping_address' => 'Hà Nội',
    ], $startVn->copy()->addDays(2)->utc());

    expect($shop2->trial_granted_at)->toBeNull()
        ->and($shop2->trial_ends_at)->toBeNull()
        ->and($entitlement->hasSellingEntitlement($shop2, $startVn->copy()->addDays(2)->utc()))->toBeFalse();
});

test('T02: ngay trước hạn 08:59:59 bán được, đúng hạn 09:00:00 trả HTTP 404 thật và chặn đơn mới không cần cron', function () {
    $seller = makeUser();
    $registeredVn = Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE);
    ['shop' => $shop, 'activeProduct' => $product] = seedShopFixture($seller, 'Shop Mùa Xuân', 'shop-mua-xuan', $registeredVn);

    // 08:59:59 ngày 08/03/2027 -> vẫn công khai & đặt mua được
    Carbon::setTestNow(Carbon::create(2027, 3, 8, 8, 59, 59, PartnerShop::TIMEZONE));
    $this->get(route('partner_shops.show', $shop->slug))->assertOk();
    $this->get(route('partner_shops.product', [$shop->slug, $product->slug]))->assertOk();

    // Đúng giây hết hạn 09:00:00 ngày 08/03/2027 -> trả 404 thật (không redirect) và chặn thêm giỏ/đặt đơn
    Carbon::setTestNow(Carbon::create(2027, 3, 8, 9, 0, 0, PartnerShop::TIMEZONE));
    $this->get(route('partner_shops.show', $shop->slug))->assertStatus(404);
    $this->get(route('partner_shops.product', [$shop->slug, $product->slug]))->assertStatus(404);
    $this->getJson(route('partner_shops.api.product_by_id', $product->id))->assertStatus(404);

    $this->post(route('partner_shops.cart.add'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertSessionHasErrors('product_id');

    Carbon::setTestNow();
});

test('T03: khớp 100% toàn bộ 7 kịch bản thời hạn mục 3 (trong 7 ngày, gia hạn sớm, gia hạn muộn, cuối tháng, năm nhuận, qua năm)', function () {
    $entitlement = app(PartnerShopEntitlementService::class);
    $billing = app(PartnerShopBillingService::class);

    // 1. Thanh toán trong 7 ngày: đăng ký 01/03, trả tiền 14:30 04/03/2027 -> hạn 14:30 04/04/2027
    $u1 = makeUser();
    $s1 = $entitlement->registerShop($u1, ['name' => 'Shop 1', 'slug' => 'shop-t03-1', 'shipping_contact_name' => 'A', 'shipping_phone' => '090', 'shipping_address' => 'HN'], Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE)->utc());
    $p1 = $billing->createRenewalPayment($s1, $u1, false, Carbon::create(2027, 3, 4, 14, 0, 0, PartnerShop::TIMEZONE)->utc());
    $billing->settlePayment($p1->request_code, 299000, 'TX-T03-1', Carbon::create(2027, 3, 4, 14, 30, 0, PartnerShop::TIMEZONE)->utc());
    expect($entitlement->formatVnDateTime($s1->fresh()->current_period_ends_at))->toBe('04/04/2027 14:30');

    // 2. Hết hạn 08/03, gia hạn muộn 10:15 15/03/2027 -> hạn 10:15 15/04/2027
    $u2 = makeUser();
    $s2 = $entitlement->registerShop($u2, ['name' => 'Shop 2', 'slug' => 'shop-t03-2', 'shipping_contact_name' => 'A', 'shipping_phone' => '090', 'shipping_address' => 'HN'], Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE)->utc());
    $p2 = $billing->createRenewalPayment($s2, $u2, false, Carbon::create(2027, 3, 15, 10, 0, 0, PartnerShop::TIMEZONE)->utc());
    $billing->settlePayment($p2->request_code, 299000, 'TX-T03-2', Carbon::create(2027, 3, 15, 10, 15, 0, PartnerShop::TIMEZONE)->utc());
    expect($entitlement->formatVnDateTime($s2->fresh()->current_period_ends_at))->toBe('15/04/2027 10:15');

    // 3. Gia hạn sớm khi còn hạn 20/06/2027 lúc 11:00 15/06/2027 -> yêu cầu xác nhận & hạn mới 11:00 15/07/2027
    $s2->update([
        'current_period_starts_at' => Carbon::create(2027, 5, 20, 11, 0, 0, PartnerShop::TIMEZONE)->utc(),
        'current_period_ends_at' => Carbon::create(2027, 6, 20, 11, 0, 0, PartnerShop::TIMEZONE)->utc(),
    ]);
    expect(fn () => $billing->createRenewalPayment($s2->fresh(), $u2, false, Carbon::create(2027, 6, 15, 11, 0, 0, PartnerShop::TIMEZONE)->utc()))
        ->toThrow(ValidationException::class);

    $pEarly = $billing->createRenewalPayment($s2->fresh(), $u2, true, Carbon::create(2027, 6, 15, 11, 0, 0, PartnerShop::TIMEZONE)->utc());
    $billing->settlePayment($pEarly->request_code, 299000, 'TX-T03-EARLY', Carbon::create(2027, 6, 15, 11, 0, 0, PartnerShop::TIMEZONE)->utc());
    expect($entitlement->formatVnDateTime($s2->fresh()->current_period_ends_at))->toBe('15/07/2027 11:00');

    // 4. Cuối tháng thường, năm nhuận & qua năm
    expect($entitlement->formatVnDateTime($entitlement->calculatePaidPeriodEndsAt(Carbon::create(2027, 1, 31, 16, 0, 0, PartnerShop::TIMEZONE)->utc())))->toBe('28/02/2027 16:00')
        ->and($entitlement->formatVnDateTime($entitlement->calculatePaidPeriodEndsAt(Carbon::create(2028, 1, 31, 16, 0, 0, PartnerShop::TIMEZONE)->utc())))->toBe('29/02/2028 16:00')
        ->and($entitlement->formatVnDateTime($entitlement->calculatePaidPeriodEndsAt(Carbon::create(2027, 12, 31, 16, 0, 0, PartnerShop::TIMEZONE)->utc())))->toBe('31/01/2028 16:00');
});

test('T04 & T05: giao dịch chờ/thất bại/sai tiền không mở shop; giao dịch trùng chỉ tạo 1 kỳ; kỳ cũ đến muộn không lùi hạn mới', function () {
    $entitlement = app(PartnerShopEntitlementService::class);
    $billing = app(PartnerShopBillingService::class);
    $seller = makeUser();

    $shop = $entitlement->registerShop($seller, ['name' => 'Shop T04', 'slug' => 'shop-t04', 'shipping_contact_name' => 'A', 'shipping_phone' => '090', 'shipping_address' => 'HN'], Carbon::create(2027, 1, 1, 9, 0, 0, PartnerShop::TIMEZONE)->utc());

    // Giao dịch sai số tiền (199.000đ thay vì 299.000đ) -> amount_mismatch, không mở shop
    $payBad = $billing->createRenewalPayment($shop, $seller, false, Carbon::create(2027, 2, 1, 9, 0, 0, PartnerShop::TIMEZONE)->utc());
    $resBad = $billing->settlePayment($payBad->request_code, 199000, 'TX-WRONG-AMT', Carbon::create(2027, 2, 1, 9, 5, 0, PartnerShop::TIMEZONE)->utc());
    expect($resBad['ok'])->toBeFalse()
        ->and($payBad->fresh()->status)->toBe(PartnerShopPayment::STATUS_AMOUNT_MISMATCH)
        ->and($shop->fresh()->current_period_ends_at)->toBeNull();

    // Giao dịch bị hủy -> không thay đổi hạn
    $payCancel = $billing->createRenewalPayment($shop, $seller, false, Carbon::create(2027, 2, 2, 9, 0, 0, PartnerShop::TIMEZONE)->utc());
    $billing->markPaymentStatus($payCancel, PartnerShopPayment::STATUS_CANCELLED);
    $resCancel = $billing->settlePayment($payCancel->request_code, 299000, 'TX-CANCELLED');
    expect($resCancel['ok'])->toBeFalse()
        ->and($shop->fresh()->current_period_ends_at)->toBeNull();

    // T05: Gửi cùng 1 giao dịch thành công 2 lần -> chỉ tạo ĐÚNG 1 kỳ
    $payNew = $billing->createRenewalPayment($shop, $seller, false, Carbon::create(2027, 3, 10, 10, 0, 0, PartnerShop::TIMEZONE)->utc());
    $billing->settlePayment($payNew->request_code, 299000, 'TX-DUP-1', Carbon::create(2027, 3, 10, 10, 0, 0, PartnerShop::TIMEZONE)->utc());
    $billing->settlePayment($payNew->request_code, 299000, 'TX-DUP-1', Carbon::create(2027, 3, 10, 10, 0, 0, PartnerShop::TIMEZONE)->utc());
    expect(PartnerShopPeriod::where('payment_id', $payNew->id)->count())->toBe(1)
        ->and($entitlement->formatVnDateTime($shop->fresh()->current_period_ends_at))->toBe('10/04/2027 10:00');

    // T05: Thông báo kỳ cũ (01/03 -> 01/04) đến muộn sau kỳ mới (10/03 -> 10/04) -> KHÔNG lùi hạn hiện tại
    $payOldLate = PartnerShopPayment::create([
        'request_code' => 'PS270301OLDLATE',
        'partner_shop_id' => $shop->id,
        'user_id' => $seller->id,
        'amount_vnd' => 299000,
        'currency' => 'VND',
        'status' => PartnerShopPayment::STATUS_PENDING,
    ]);
    $billing->settlePayment($payOldLate->request_code, 299000, 'TX-OLD-LATE', Carbon::create(2027, 3, 1, 8, 0, 0, PartnerShop::TIMEZONE)->utc());
    expect($entitlement->formatVnDateTime($shop->fresh()->current_period_ends_at))->toBe('10/04/2027 10:00');
});

test('T06: khóa gian hàng ưu tiên cao hơn thời hạn; thanh toán không tự gỡ khóa; mở khóa kiểm tra lại hạn thực tế', function () {
    $entitlement = app(PartnerShopEntitlementService::class);
    $billing = app(PartnerShopBillingService::class);
    $admin = makeUser('admin');
    $seller = makeUser();

    $regVn = Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE);
    ['shop' => $shop] = seedShopFixture($seller, 'Shop T06', 'shop-t06', $regVn);

    Carbon::setTestNow(Carbon::create(2027, 3, 3, 10, 0, 0, PartnerShop::TIMEZONE));
    $entitlement->lockShop($shop, $admin, 'Vi phạm kiểm duyệt sản phẩm');
    $this->get(route('partner_shops.show', $shop->slug))->assertStatus(404);

    // Ghi nhận thanh toán khi đang bị khóa -> vẫn cập nhật kỳ trả phí nhưng KHÔNG tự gỡ khóa
    $pay = $billing->createRenewalPayment($shop->fresh(), $seller, false, now()->utc());
    $billing->settlePayment($pay->request_code, 299000, 'TX-LOCKED-1', now()->utc());
    $shop->refresh();
    expect($shop->is_locked)->toBeTrue()
        ->and($entitlement->formatVnDateTime($shop->current_period_ends_at))->toBe('03/04/2027 10:00');
    $this->get(route('partner_shops.show', $shop->slug))->assertStatus(404);

    // Mở khóa khi CÒN hạn -> công khai lại ngay
    $entitlement->unlockShop($shop, $admin, 'Đã khắc phục vi phạm');
    $this->get(route('partner_shops.show', $shop->slug))->assertOk();

    // Khóa lại, chờ hết hạn rồi mở khóa -> vẫn 404 vì đã hết hạn!
    $entitlement->lockShop($shop->fresh(), $admin, 'Khóa lần 2');
    Carbon::setTestNow(Carbon::create(2027, 4, 3, 10, 0, 0, PartnerShop::TIMEZONE));
    $entitlement->unlockShop($shop->fresh(), $admin, 'Mở khóa sau khi hết hạn');
    $this->get(route('partner_shops.show', $shop->slug))->assertStatus(404);

    Carbon::setTestNow();
});

test('T07, T08 & T09: làm nóng cache rồi hết hạn trả 404 mọi URL/API; gia hạn mở lại giữ nguyên nháp/ẩn; SEO noindex,follow & không vào sitemap', function () {
    $billing = app(PartnerShopBillingService::class);
    $sellerA = makeUser();
    $sellerB = makeUser();
    $regVn = Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE);

    $fixA = seedShopFixture($sellerA, 'Shop Alpha', 'shop-alpha', $regVn);
    $fixB = seedShopFixture($sellerB, 'Shop Beta', 'shop-beta', $regVn);

    // Làm nóng cache lúc còn hạn + kiểm tra T09 SEO
    Carbon::setTestNow(Carbon::create(2027, 3, 2, 10, 0, 0, PartnerShop::TIMEZONE));
    $resActive = $this->get(route('partner_shops.show', $fixA['shop']->slug));
    $resActive->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, follow')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    // Đảm bảo chỉ có đúng 1 thẻ meta robots trong HTML
    expect(substr_count($resActive->getContent(), '<meta name="robots"'))->toBe(1);

    // Sitemap tổng & sitemap shop không chứa URL gian hàng đối tác
    $sitemapService = app(SitemapGeneratorService::class);
    $shopSitemapUrls = collect($sitemapService->buildShopXml())->pluck('loc')->implode("\n");
    $pagesSitemapUrls = collect($sitemapService->buildPagesXml())->pluck('loc')->implode("\n");
    expect($shopSitemapUrls)->not->toContain('/shops/shop-alpha')
        ->and($shopSitemapUrls)->not->toContain('/shops/shop-beta')
        ->and($pagesSitemapUrls)->not->toContain('/shops/shop-alpha');

    // Cho A hết hạn (gia hạn cho B để B vẫn sống)
    $payB = $billing->createRenewalPayment($fixB['shop'], $sellerB, false, now()->utc());
    $billing->settlePayment($payB->request_code, 299000, 'TX-B-ALIVE', now()->utc());

    Carbon::setTestNow(Carbon::create(2027, 3, 8, 9, 0, 0, PartnerShop::TIMEZONE));

    // T07: Mọi URL, bộ lọc, phân trang, ID & API của A đều trả 404 thật (kể cả khi cache đã làm nóng)
    $this->get(route('partner_shops.show', $fixA['shop']->slug))->assertStatus(404);
    $this->get(route('partner_shops.categories', $fixA['shop']->slug))->assertStatus(404);
    $this->get(route('partner_shops.category', [$fixA['shop']->slug, $fixA['category']->slug]))->assertStatus(404);
    $this->get(route('partner_shops.product', [$fixA['shop']->slug, $fixA['activeProduct']->slug]))->assertStatus(404);
    $this->get(route('partner_shops.search', $fixA['shop']->slug).'?q=Hoa&page=1')->assertStatus(404);
    $this->getJson(route('partner_shops.api.products', $fixA['shop']->slug))->assertStatus(404);
    $this->getJson(route('partner_shops.api.product_by_id', $fixA['activeProduct']->id))->assertStatus(404);

    // B vẫn hoạt động bình thường
    $this->get(route('partner_shops.show', $fixB['shop']->slug))->assertOk();

    // T08: Gia hạn A sau khi đã 404 -> hoạt động lại ngay, sản phẩm nháp & ẩn giữ nguyên trạng thái
    $payA = $billing->createRenewalPayment($fixA['shop']->fresh(), $sellerA, false, now()->utc());
    $billing->settlePayment($payA->request_code, 299000, 'TX-A-RENEW', now()->utc());

    $this->get(route('partner_shops.show', $fixA['shop']->slug))->assertOk()->assertSee('Hoa Cầm Tay Shop Alpha');
    $this->get(route('partner_shops.product', [$fixA['shop']->slug, $fixA['activeProduct']->slug]))->assertOk();
    expect($fixA['draftProduct']->fresh()->status)->toBe(PartnerShopProduct::STATUS_DRAFT)
        ->and($fixA['hiddenProduct']->fresh()->status)->toBe(PartnerShopProduct::STATUS_HIDDEN);

    Carbon::setTestNow();
});

test('T10: cách ly quyền tuyệt đối giữa đối tác A và đối tác B (chặn thay ID đọc/sửa/xóa/hàng loạt)', function () {
    $sellerA = makeUser();
    $sellerB = makeUser();
    $regVn = Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE);

    $fixA = seedShopFixture($sellerA, 'Shop A', 'shop-iso-a', $regVn);
    $fixB = seedShopFixture($sellerB, 'Shop B', 'shop-iso-b', $regVn);

    // A cố gắng đọc, sửa, xóa sản phẩm & danh mục của B -> bị chặn 404/403, dữ liệu B nguyên vẹn
    $this->actingAs($sellerA)->get(route('seller.products.edit', $fixB['activeProduct']->id))->assertStatus(404);
    $this->actingAs($sellerA)->delete(route('seller.products.destroy', $fixB['activeProduct']->id))->assertStatus(404);
    $this->actingAs($sellerA)->delete(route('seller.categories.destroy', $fixB['category']->id))->assertStatus(404);

    // A gửi bulk action truyền ID sản phẩm của B -> không tác động tới B
    $this->actingAs($sellerA)->post(route('seller.products.bulk'), [
        'ids' => [$fixB['activeProduct']->id],
        'action' => 'delete',
    ])->assertRedirect(route('seller.products'));

    expect(PartnerShopProduct::find($fixB['activeProduct']->id))->not->toBeNull();

    // A cố gọi route admin xác nhận tiền hoặc khóa shop -> bị chặn
    $this->actingAs($sellerA)->post(route('admin.partner_shops.lock', $fixB['shop']->id), ['reason' => 'Hack'])->assertStatus(302);
    expect($fixB['shop']->fresh()->is_locked)->toBeFalse();
});

test('T11 & T12: giỏ hàng có hàng A và B, A hết hạn trước lúc đặt không trừ kho A nhưng vẫn đặt được B; đơn cũ của A vẫn xử lý được; sản phẩm chung tự loại phần của A', function () {
    $billing = app(PartnerShopBillingService::class);
    $cartService = app(PartnerShopCartOrderService::class);
    $sellerA = makeUser();
    $sellerB = makeUser();
    $buyer = makeUser();

    $mainCat = ShopCategory::create([
        'name' => 'Phụ kiện cưới chung',
        'slug' => 'phu-kien-cuoi-chung',
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $sharedProduct = ShopProduct::create([
        'category_id' => $mainCat->id,
        'public_code' => 'SH'.strtoupper(substr(uniqid(), -6)),
        'name' => 'Vương Miện Cô Dâu Hoàng Gia',
        'slug' => 'vuong-mien-co-dau-hoang-gia',
        'price_vnd' => 500000,
        'affiliate_url' => 'https://example.com/aff',
        'thumbnail_url' => '/assets/images/placeholder.webp',
        'is_active' => true,
        'in_stock' => true,
    ]);

    $regVn = Carbon::create(2027, 3, 1, 9, 0, 0, PartnerShop::TIMEZONE);
    $fixA = seedShopFixture($sellerA, 'Shop T11 A', 'shop-t11-a', $regVn, $sharedProduct);
    $fixB = seedShopFixture($sellerB, 'Shop T11 B', 'shop-t11-b', $regVn, $sharedProduct);

    Carbon::setTestNow(Carbon::create(2027, 3, 2, 10, 0, 0, PartnerShop::TIMEZONE));

    // Gia hạn B để B còn sống qua ngày 08/03
    $payB = $billing->createRenewalPayment($fixB['shop'], $sellerB, false, now()->utc());
    $billing->settlePayment($payB->request_code, 299000, 'TX-T11-B', now()->utc());

    // Tạo 1 đơn cũ hợp lệ của A trước khi A hết hạn
    $oldOrderA = $cartService->placeOrderForShop($fixA['shop']->id, [
        'buyer_name' => 'Khách Cũ',
        'buyer_phone' => '0901112222',
        'shipping_address' => 'TP.HCM',
    ], $buyer, [
        ['product_id' => $fixA['activeProduct']->id, 'variant_label' => null, 'quantity' => 1],
    ]);
    expect($fixA['activeProduct']->fresh()->stock_quantity)->toBe(9);

    // T12 lúc cả A và B đều còn hạn: trang sản phẩm chung hiện cả A và B
    $this->get(route('shop.show', $sharedProduct->slug))
        ->assertOk()
        ->assertSee('Shop T11 A')
        ->assertSee('Shop T11 B');

    // Thêm cả hàng A và B vào giỏ lúc còn hạn
    $this->actingAs($buyer)->post(route('partner_shops.cart.add'), ['product_id' => $fixA['activeProduct']->id, 'quantity' => 2]);
    $this->actingAs($buyer)->post(route('partner_shops.cart.add'), ['product_id' => $fixB['activeProduct']->id, 'quantity' => 1]);

    // Cho A hết hạn trước lúc khách bấm chốt đơn
    Carbon::setTestNow(Carbon::create(2027, 3, 8, 9, 5, 0, PartnerShop::TIMEZONE));

    // Giỏ hàng đánh dấu dòng A là "Hiện không thể đặt mua"
    $this->actingAs($buyer)->get(route('partner_shops.cart.index'))
        ->assertOk()
        ->assertSee('Hiện không thể đặt mua');

    // Cố đặt đơn cho A -> bị từ chối, tồn kho A vẫn giữ nguyên 9
    $this->actingAs($buyer)->post(route('partner_shops.cart.checkout'), [
        'shop_id' => $fixA['shop']->id,
        'buyer_name' => 'Khách Mua',
        'buyer_phone' => '0909998888',
        'shipping_address' => 'Đà Nẵng',
    ])->assertSessionHasErrors('shop_id');
    expect($fixA['activeProduct']->fresh()->stock_quantity)->toBe(9);

    // Khách vẫn đặt mua hàng B bình thường & tồn kho B giảm còn 9
    $this->actingAs($buyer)->post(route('partner_shops.cart.checkout'), [
        'shop_id' => $fixB['shop']->id,
        'buyer_name' => 'Khách Mua',
        'buyer_phone' => '0909998888',
        'shipping_address' => 'Đà Nẵng',
    ])->assertRedirect();
    expect($fixB['activeProduct']->fresh()->stock_quantity)->toBe(9);

    // Đơn cũ của A vẫn xử lý được trong kênh người bán
    $this->actingAs($sellerA)->post(route('seller.orders.status', $oldOrderA->id), [
        'status' => PartnerShopOrder::STATUS_SHIPPING,
        'seller_note' => 'Đã bàn giao đơn vị vận chuyển',
    ])->assertRedirect(route('seller.orders'));
    expect($oldOrderA->fresh()->status)->toBe(PartnerShopOrder::STATUS_SHIPPING);

    // T12 sau khi A hết hạn: sản phẩm chung chỉ còn B và sản phẩm gốc, loại bỏ hoàn toàn phần của A
    $this->get(route('shop.show', $sharedProduct->slug))
        ->assertOk()
        ->assertSee('Vương Miện Cô Dâu Hoàng Gia')
        ->assertSee('Shop T11 B')
        ->assertDontSee('Shop T11 A');

    Carbon::setTestNow();
});

test('Mục 5: email vòng đời (thanh toán thành công, sắp hết hạn, đã hết hạn) mỗi sự kiện gửi đúng 1 lần cho mỗi kỳ', function () {
    Mail::fake();

    $billing = app(PartnerShopBillingService::class);
    $notifier = app(PartnerShopNotificationService::class);
    $seller = makeUser();

    $regVn = Carbon::create(2027, 4, 1, 10, 0, 0, PartnerShop::TIMEZONE);
    $fix = seedShopFixture($seller, 'Shop Email Test', 'shop-email-test', $regVn);

    // 1. Còn > 48h (ngày 03/04) -> chưa gửi nhắc sắp hết hạn
    $statsEarly = $notifier->dispatchLifecycleReminders(Carbon::create(2027, 4, 3, 10, 0, 0, PartnerShop::TIMEZONE));
    expect($statsEarly['expiring_soon_sent'])->toBe(0)
        ->and($statsEarly['expired_sent'])->toBe(0);
    Mail::assertNothingSent();

    // 2. Còn <= 48h (ngày 07/04 10:00, hạn 08/04 10:00) -> gửi đúng 1 email nhắc sắp hết hạn
    $soonAt = Carbon::create(2027, 4, 7, 10, 0, 0, PartnerShop::TIMEZONE);
    $statsSoon1 = $notifier->dispatchLifecycleReminders($soonAt);
    $statsSoon2 = $notifier->dispatchLifecycleReminders($soonAt->copy()->addHours(2));
    expect($statsSoon1['expiring_soon_sent'])->toBe(1)
        ->and($statsSoon2['expiring_soon_sent'])->toBe(0);

    // 3. Sau khi hết hạn (ngày 08/04 10:05) -> gửi đúng 1 email thông báo hết hạn
    $expiredAt = Carbon::create(2027, 4, 8, 10, 5, 0, PartnerShop::TIMEZONE);
    $statsExp1 = $notifier->dispatchLifecycleReminders($expiredAt);
    $statsExp2 = $notifier->dispatchLifecycleReminders($expiredAt->copy()->addHours(3));
    expect($statsExp1['expired_sent'])->toBe(1)
        ->and($statsExp2['expired_sent'])->toBe(0);

    // 4. Thanh toán gia hạn thành công -> gửi đúng 1 email xác nhận thanh toán, gọi lặp settlePayment không gửi trùng
    Carbon::setTestNow(Carbon::create(2027, 4, 9, 9, 0, 0, PartnerShop::TIMEZONE));
    $pay = $billing->createRenewalPayment($fix['shop'], $seller, false, now()->utc());
    $res1 = $billing->settlePayment($pay->request_code, 299000, 'TX-MAIL-01', now()->utc());
    $res2 = $billing->settlePayment($pay->request_code, 299000, 'TX-MAIL-01', now()->utc());
    expect($res1['ok'])->toBeTrue()
        ->and($res2['ok'])->toBeTrue();

    Mail::assertSent(PartnerShopLifecycleMail::class, 3);
    Mail::assertSent(PartnerShopLifecycleMail::class, fn (PartnerShopLifecycleMail $m) => $m->payload['event'] === PartnerShopNotificationService::EVENT_EXPIRING_SOON);
    Mail::assertSent(PartnerShopLifecycleMail::class, fn (PartnerShopLifecycleMail $m) => $m->payload['event'] === PartnerShopNotificationService::EVENT_EXPIRED);
    Mail::assertSent(PartnerShopLifecycleMail::class, fn (PartnerShopLifecycleMail $m) => $m->payload['event'] === PartnerShopNotificationService::EVENT_PAYMENT_SUCCESS);

    Carbon::setTestNow();
});
