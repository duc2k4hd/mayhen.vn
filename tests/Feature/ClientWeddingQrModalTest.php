<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Thiệp Hoàng Gia',
        'slug' => 'mau-thiep-hoang-gia-qr',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
    ]);

    $this->user = User::factory()->create([
        'name' => 'Trần Quang Khải',
        'email' => 'khai@example.com',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->user->id,
        'groom_name' => 'Quang Khải',
        'bride_name' => 'Minh Thư',
        'wedding_date' => '2026-12-25',
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'khai-thu-wedding-qr',
        'is_published' => true,
        'expires_at' => now()->addDays(90),
    ]);
});

test('account dashboard renders qr code button and modal with couple data attributes', function () {
    $response = $this->actingAs($this->user)->get(route('account.invitations'));

    $response->assertOk();
    $response->assertSee('Tạo mã QR &amp; thẻ in thiệp cưới', false);
    $response->assertSee('data-invitation-url="'.url('/thiep/'.$this->invitation->slug).'"', false);
    $response->assertSee('Quang Khải');
    $response->assertSee('Minh Thư');
    $response->assertSee('25/12/2026');
    $response->assertSee('data-invitation-slug="'.$this->invitation->slug.'"', false);

    // Modal và các phần tử điều khiển phải xuất hiện trong DOM
    $response->assertSee('id="mayhen-qr-modal"', false);
    $response->assertSee('id="mayhen-qr-preview-canvas"', false);
    $response->assertSee('id="mayhen-qr-download-card-btn"', false);
    $response->assertSee('id="mayhen-qr-download-raw-btn"', false);
    $response->assertSee('Tải Thẻ QR In Thiệp (.PNG)');
    $response->assertSee('Tải Riêng Mã QR Vuông');
});

test('account invitations list renders qr code trigger button for each invitation', function () {
    $response = $this->actingAs($this->user)->get(route('account.invitations'));

    $response->assertOk();
    $response->assertSee('mayhen_account_qr_trigger', false);
    $response->assertSee('data-invitation-slug="'.$this->invitation->slug.'"', false);
    $response->assertSee('Mã QR');
    $response->assertSee('id="mayhen-qr-modal"', false);
});

test('qr javascript modules exist and are loaded properly in the account layout', function () {
    $response = $this->actingAs($this->user)->get(route('account.invitations'));

    $response->assertOk();
    $response->assertSee('assets/client/js/pages/account-qr.js');

    // Kiểm tra tệp qrcode.js và account-qr.js tồn tại vật lý
    expect(file_exists(public_path('assets/client/js/common/qrcode.js')))->toBeTrue();
    expect(file_exists(public_path('assets/client/js/pages/account-qr.js')))->toBeTrue();
});
