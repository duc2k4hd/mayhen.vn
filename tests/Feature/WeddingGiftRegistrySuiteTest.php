<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Services\WeddingGiftRegistryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createWeddingWithInvitationForGift(User $user): Invitation
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'test-template-gift'],
        [
            'name' => 'Mẫu Thử Hộp Mừng Cưới',
            'description' => 'Mô tả mẫu',
            'thumbnail_url' => '/images/sample.jpg',
            'layout_type' => 'single_page',
            'is_active' => true,
        ]
    );

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'title' => 'Lễ Cưới Hoàng Gia Mây Hẹn',
        'groom_name' => 'Quốc Bảo',
        'bride_name' => 'Minh Thư',
        'wedding_date' => Carbon::now()->addDays(20)->toDateString(),
        'venue_name' => 'The Reverie Saigon',
        'venue_address' => '22-36 Nguyễn Huệ, Quận 1, TP.HCM',
        'bank_name' => 'Vietcombank',
        'bank_account_number' => '1012345678',
        'bank_account_name' => 'NGUYEN QUOC BAO',
        'extra_data' => [],
    ]);

    return Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'quoc-bao-minh-thu-gift-'.uniqid(),
        'title' => 'Thiệp Cưới Quốc Bảo & Minh Thư',
        'is_published' => true,
        'custom_config' => [],
    ]);
}

it('chặn truy cập cấu hình hộp mừng cưới nếu chưa đăng nhập hoặc không phải chủ sở hữu', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForGift($owner);

    // 1. Khách vãng lai -> Redirect sang login
    $response = $this->get(route('account.gift_registry.index', $invitation->id));
    $response->assertRedirect(route('login'));

    // 2. User khác -> Bị 403 Forbidden
    $otherUser = User::factory()->create();
    $responseOther = $this->actingAs($otherUser)->get(route('account.gift_registry.index', $invitation->id));
    $responseOther->assertStatus(403);
});

it('cho phép chủ sở hữu truy cập trang cấu hình hộp mừng cưới và render đầy đủ thông tin', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForGift($owner);

    $response = $this->actingAs($owner)->get(route('account.gift_registry.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Hộp Mừng Cưới, VietQR &amp; Quà Tân Hôn', false);
    $response->assertSee('Quốc Bảo &amp; Minh Thư', false);
    $response->assertSee('Vietcombank');
});

it('cho phép chủ sở hữu cập nhật cấu hình hộp mừng cưới, sinh VietQR chuẩn và đồng bộ 2 chiều', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForGift($owner);

    $payload = [
        'enabled' => '1',
        'box_style' => 'wax_envelope',
        'kicker' => 'Mừng Cưới',
        'title' => 'Hộp Mừng Cưới & Chúc Phúc',
        'etiquette_note' => 'Sự hiện diện của quý vị là món quà vô giá nhất đối với chúng tôi.',
        'groom_enabled' => '1',
        'groom_role_label' => 'Mừng Cưới Chú Rể',
        'groom_bank_name' => 'VietinBank',
        'groom_bank_bin' => '970415',
        'groom_account_number' => '10987654321',
        'groom_account_holder' => 'NGUYEN QUOC BAO',
        'groom_transfer_note' => 'Chuc mung Bao Thu',
        'bride_enabled' => '1',
        'bride_role_label' => 'Mừng Cưới Cô Dâu',
        'bride_bank_name' => 'MBBank',
        'bride_bank_bin' => '970422',
        'bride_account_number' => '999988887777',
        'bride_account_holder' => 'TRAN THI MINH THU',
        'bride_transfer_note' => 'Mung hanh phuc Thu Bao',
        'wishlist_enabled' => '1',
        'wishlist_title' => 'Món Quà Tân Hôn Mong Ước',
        'wishlist_subtitle' => 'Gợi ý quà mừng hiện vật',
        'wishlist_items' => [
            [
                'id' => 1,
                'name' => 'Máy pha cà phê DeLonghi',
                'category' => 'Gia dụng',
                'estimated_price' => '5,000,000 VND',
                'product_link' => 'https://example.com/delonghi',
                'status' => 'available',
            ],
            [
                'id' => 2,
                'name' => 'Bộ chăn ga lụa Tencel',
                'category' => 'Phòng ngủ',
                'estimated_price' => '3,500,000 VND',
                'product_link' => '',
                'status' => 'available',
            ],
        ],
    ];

    $response = $this->actingAs($owner)->post(route('account.gift_registry.update', $invitation->id), $payload);

    $response->assertRedirect(route('account.gift_registry.index', $invitation->id));
    $response->assertSessionHas('success');

    $invitation->refresh();
    $wedding = $invitation->wedding->fresh();

    // Kiểm tra custom_config
    $giftConfig = $invitation->custom_config['gift_registry'];
    expect($giftConfig['enabled'])->toBeTrue();
    expect($giftConfig['box_style'])->toBe('wax_envelope');
    expect($giftConfig['groom']['bank_name'])->toBe('VietinBank');
    expect($giftConfig['groom']['account_number'])->toBe('10987654321');
    expect($giftConfig['groom']['qr_url'])->toContain('img.vietqr.io/image/970415-10987654321-compact2.png');
    expect($giftConfig['bride']['bank_name'])->toBe('MBBank');
    expect($giftConfig['bride']['account_number'])->toBe('999988887777');
    expect(count($giftConfig['wishlist']['items']))->toBe(2);

    // Đồng bộ vào weddings table
    expect($wedding->bank_name)->toBe('VietinBank');
    expect($wedding->bank_account_number)->toBe('10987654321');
    expect($wedding->bank_account_name)->toBe('NGUYEN QUOC BAO');
    expect($wedding->extra_data['gift_registry']['groom']['bank_name'])->toBe('VietinBank');
});

it('cho phép tải ảnh mã QR tùy chỉnh thông qua AJAX', function () {
    Storage::fake('public');

    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForGift($owner);

    $file = UploadedFile::fake()->image('custom_qr_groom.png', 600, 600);

    $response = $this->actingAs($owner)->postJson(route('account.gift_registry.upload_qr', $invitation->id), [
        'qr_file' => $file,
        'side' => 'groom',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'side' => 'groom',
    ]);

    $photoUrl = $response->json('url');
    expect($photoUrl)->not->toBeEmpty();

    $invitation->refresh();
    expect($invitation->custom_config['gift_registry']['groom']['custom_qr_url'])->toBe($photoUrl);
});

it('cho phép khách mời đăng ký nhận gửi quà tân hôn trong danh sách mong ước', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForGift($owner);

    $service = app(WeddingGiftRegistryService::class);
    $service->updateGiftRegistryConfig($invitation, [
        'enabled' => true,
        'wishlist_enabled' => true,
        'wishlist_items' => [
            [
                'id' => 123,
                'name' => 'Bộ chén đĩa gốm Bát Tràng men hoả biến',
                'category' => 'Gia dụng',
                'estimated_price' => '2,500,000 VND',
                'status' => 'available',
            ],
        ],
    ]);

    // Khách mời gửi đăng ký nhận quà
    $guestResponse = $this->postJson(route('invitation.gift.reserve', $invitation->id), [
        'item_id' => 123,
        'guest_name' => 'Bác Hai & Gia Đình',
        'guest_phone' => '0909123456',
    ]);

    $guestResponse->assertStatus(200);
    $guestResponse->assertJson([
        'success' => true,
    ]);

    $invitation->refresh();
    $config = $invitation->custom_config['gift_registry'];
    $item = $config['wishlist']['items'][0];

    expect($item['status'])->toBe('reserved');
    expect($item['reserved_by'])->toBe('Bác Hai & Gia Đình');
    expect($item['reserved_phone'])->toBe('0909123456');

    // Khách khác cố đăng ký lại món quà đã được nhận -> bị từ chối
    $secondAttempt = $this->postJson(route('invitation.gift.reserve', $invitation->id), [
        'item_id' => 123,
        'guest_name' => 'Bạn thân cấp 3',
    ]);

    $secondAttempt->assertStatus(422);
    $secondAttempt->assertJson([
        'success' => false,
    ]);
});

it('kiểm tra blade component hộp mừng cưới render chuẩn BEM và data-sync-target', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForGift($owner);

    $service = app(WeddingGiftRegistryService::class);
    $service->updateGiftRegistryConfig($invitation, [
        'enabled' => true,
        'box_style' => 'ribbon_box',
        'kicker' => 'Gửi Gắm Lời Chúc',
        'title' => 'Hộp Mừng Cưới Yêu Thương',
        'etiquette_note' => 'Tình yêu đong đầy, sự hiện diện của quý khách là niềm hân hạnh lớn nhất.',
        'groom_enabled' => true,
        'groom_bank_name' => 'Vietcombank',
        'groom_bank_bin' => '970436',
        'groom_account_number' => '001100223344',
        'groom_account_holder' => 'NGUYEN QUOC BAO',
        'groom_transfer_note' => 'Mung cuoi Bao Thu',
        'bride_enabled' => true,
        'bride_bank_name' => 'Techcombank',
        'bride_bank_bin' => '970407',
        'bride_account_number' => '190333444555',
        'bride_account_holder' => 'TRAN THI MINH THU',
        'bride_transfer_note' => 'Mung cuoi Thu Bao',
        'wishlist_enabled' => true,
        'wishlist_items' => [
            [
                'id' => 1,
                'name' => 'Robot hút bụi thông minh',
                'category' => 'Gia dụng',
                'estimated_price' => '8,000,000 VND',
                'status' => 'available',
            ],
        ],
    ]);

    $invitation->refresh();
    $config = $invitation->custom_config['gift_registry'];

    $rendered = (string) view('client.components.wedding-gift-registry', [
        'invitation' => $invitation,
        'giftConfig' => $config,
        'isEmbed' => false,
    ]);

    expect($rendered)->toContain('mayhen_invitation_gift');
    expect($rendered)->toContain('groom_bank_name');
    expect($rendered)->toContain('001100223344');
    expect($rendered)->toContain('190333444555');
    expect($rendered)->toContain('data-copy="001100223344"');
    expect($rendered)->toContain('Robot hút bụi thông minh');
});

it('component hộp mừng cưới tự động ẩn khi tính năng bị vô hiệu hoá', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForGift($owner);

    $service = app(WeddingGiftRegistryService::class);
    $service->updateGiftRegistryConfig($invitation, [
        'enabled' => false,
    ]);

    $invitation->refresh();
    $config = $invitation->custom_config['gift_registry'];

    $rendered = (string) view('client.components.wedding-gift-registry', [
        'invitation' => $invitation,
        'giftConfig' => $config,
        'isEmbed' => false,
    ]);

    expect(trim($rendered))->toBeEmpty();
});
