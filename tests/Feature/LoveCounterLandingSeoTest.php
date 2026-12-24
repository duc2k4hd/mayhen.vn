<?php

use App\Models\LoveCouple;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('trang landing /dem-ngay-yeu tra 200 OK, du SEO/GEO/AEO SSR va JSON-LD @graph hop le', function () {
    $response = $this->get(route('love_counter.index'));

    $response->assertOk();
    $html = (string) $response->getContent();

    // 1. Metadata & Indexability
    expect($html)
        ->toContain('<title>Đếm Ngày Yêu Online, Kết Nối Yêu Thương Miễn Phí |')
        ->toContain('rel="canonical" href="'.route('love_counter.index').'"')
        ->toContain('content="index, follow')
        ->not->toContain('<meta name="keywords"');

    // 2. Đúng 1 thẻ H1 duy nhất & có Direct Answer + các mục SEO/GEO cốt lõi trong HTML SSR
    expect(preg_match_all('/<h1\b[^>]*>/i', $html))->toBe(1);
    expect($html)
        ->toContain('Đếm Ngày Yêu Online')
        ->toContain('Cách tính số ngày yêu nhau chính xác')
        ->toContain('Các cột mốc kỷ niệm ngày yêu')
        ->toContain('Cách sử dụng công cụ đếm ngày yêu')
        ->toContain('Không chỉ là công cụ đếm ngày yêu')
        ->toContain('Nên sử dụng web đếm ngày yêu hay ứng dụng di động?')
        ->toContain('Quyền riêng tư khi sử dụng công cụ đếm ngày yêu')
        ->toContain('Câu hỏi thường gặp về đếm ngày yêu')
        ->toContain('Khám phá các công cụ hữu ích khác');

    // 3. Không có tuyên bố tuyệt đối sai lệch về bảo mật
    expect($html)
        ->not->toContain('riêng tư tuyệt đối')
        ->not->toContain('không bao giờ bị lộ')
        ->not->toContain('Bảo mật 100%');

    // 4. Kiểm tra JSON-LD @graph hợp lệ & đủ thực thể chuẩn
    preg_match_all('/<script[^>]*type="application\/ld\+json"[^>]*>(.*?)<\/script>/is', $html, $matches);
    expect($matches[1])->not->toBeEmpty();

    $foundTypes = [];
    foreach ($matches[1] as $rawJson) {
        $decoded = json_decode(trim($rawJson), true);
        expect($decoded)->toBeArray();
        if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
            foreach ($decoded['@graph'] as $node) {
                if (isset($node['@type'])) {
                    $foundTypes[] = $node['@type'];
                }
            }
        }
    }

    expect($foundTypes)
        ->toContain('Organization')
        ->toContain('WebSite')
        ->toContain('WebPage')
        ->toContain('WebApplication')
        ->toContain('BreadcrumbList')
        ->toContain('FAQPage');
});

test('trang quan ly rieng tu /dem-ngay-yeu/nhat-ky bat buoc dang nhap', function () {
    $this->get(route('love_counter.workspace'))
        ->assertRedirect(route('login'));
});

test('trang /dem-ngay-yeu co du 10 anh giao dien thuc te va PWA manifest + service worker hop le', function () {
    $html = (string) $this->get(route('love_counter.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('desktop-01-tong-quan.webp')
        ->toContain('desktop-05-thong-ke.webp')
        ->toContain('mobile-01-tong-quan.webp')
        ->toContain('mobile-05-thong-ke.webp')
        ->toContain('logo-app.webp')
        ->toContain(route('love_counter.manifest'));

    $manifestResp = $this->get(route('love_counter.manifest'))->assertOk();
    expect((string) $manifestResp->headers->get('Content-Type'))->toContain('application/manifest+json');
    $manifest = json_decode((string) $manifestResp->getContent(), true);
    expect($manifest)
        ->toBeArray()
        ->and($manifest['scope'] ?? null)->toBe('/dem-ngay-yeu')
        ->and($manifest['display'] ?? null)->toBe('standalone')
        ->and(count($manifest['icons'] ?? []))->toBe(3)
        ->and(count($manifest['screenshots'] ?? []))->toBe(4);

    $swResp = $this->get(route('love_counter.sw'))->assertOk();
    expect((string) $swResp->headers->get('Content-Type'))->toContain('javascript')
        ->and($swResp->headers->get('Service-Worker-Allowed'))->toBe('/dem-ngay-yeu');
});

test('tai khoan da co cap doi truy cap /dem-ngay-yeu an o nhap moi va hien thi goc ky niem rieng', function () {
    $user = User::factory()->create();
    $partner = User::factory()->create();

    LoveCouple::create([
        'partner_one_user_id' => $user->id,
        'partner_one_email' => $user->email,
        'partner_one_name' => 'Duy Anh',
        'partner_one_nickname' => 'Anh',
        'partner_two_user_id' => $partner->id,
        'partner_two_email' => $partner->email,
        'partner_two_name' => 'Khánh Linh',
        'partner_two_nickname' => 'Em',
        'invite_status' => LoveCouple::STATUS_PAIRED,
        'start_date' => '2023-02-14',
        'settings_json' => ['setup_completed' => true],
    ]);

    $html = (string) $this->actingAs($user)->get(route('love_counter.index'))->assertOk()->getContent();

    expect($html)
        ->not->toContain('id="mayhenLoveCalcDate"')
        ->toContain('mayhen_love_couple_showcase')
        ->toContain('data-couple-start-date="2023-02-14"')
        ->toContain('Duy Anh')
        ->toContain('Khánh Linh');
});
