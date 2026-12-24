<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;
use App\Services\WeddingInteractiveEndingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createWeddingWithInvitationForEnding(User $user): Invitation
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'test-template-ending'],
        [
            'name' => 'Mẫu Thử Sổ Ký Tên',
            'description' => 'Mô tả mẫu',
            'thumbnail_url' => '/images/sample.jpg',
            'layout_type' => 'single_page',
            'is_active' => true,
        ]
    );

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'title' => 'Lễ Thành Hôn Hoàng Gia Mây Hẹn',
        'groom_name' => 'Trọng Hiếu',
        'bride_name' => 'Thảo My',
        'wedding_date' => Carbon::now()->addDays(15)->toDateString(),
        'venue_name' => 'Sheraton Saigon Ballroom',
        'venue_address' => '88 Đồng Khởi, Quận 1, TP.HCM',
        'extra_data' => [],
    ]);

    return Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'trong-hieu-thao-my-ending-'.uniqid(),
        'title' => 'Thiệp Cưới Trọng Hiếu & Thảo My',
        'is_published' => true,
        'custom_config' => [],
    ]);
}

it('chặn truy cập cấu hình sổ ký tên và lời cảm ơn nếu chưa đăng nhập hoặc không phải chủ sở hữu', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForEnding($owner);

    // 1. Khách vãng lai -> Redirect sang login
    $response = $this->get(route('account.interactive_ending.index', $invitation->id));
    $response->assertRedirect(route('login'));

    // 2. User khác -> Bị 403 Forbidden
    $otherUser = User::factory()->create();
    $responseOther = $this->actingAs($otherUser)->get(route('account.interactive_ending.index', $invitation->id));
    $responseOther->assertStatus(403);
});

it('cho phép chủ sở hữu truy cập trang cấu hình sổ ký tên và hiển thị đầy đủ thông tin', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForEnding($owner);

    // Tạo sẵn 2 lời chúc
    WeddingWish::create([
        'wedding_id' => $invitation->wedding_id,
        'name' => 'Bạn thân đại học',
        'message' => 'Chúc hai bạn mãi mãi hạnh phúc bên nhau!',
        'is_approved' => true,
        'is_pinned' => true,
    ]);

    $response = $this->actingAs($owner)->get(route('account.interactive_ending.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Sổ Ký Tên, Lưu Bút &amp; Lời Cảm Ơn', false);
    $response->assertSee('Trọng Hiếu &amp; Thảo My', false);
    $response->assertSee('Chúc hai bạn mãi mãi hạnh phúc bên nhau!');
});

it('cho phép chủ sở hữu cập nhật cấu hình Section 10 và đồng bộ hai chiều', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForEnding($owner);

    $payload = [
        'enabled' => '1',
        'ending_style' => 'royal_seal',
        'ending_kicker' => 'Tri Ân & Biết Ơn',
        'ending_title' => 'Cảm Ơn Quan Khách & Bạn Bè',
        'thank_you_message' => 'Sự hiện diện của quý vị làm nên ngày cưới hoàn hảo cho chúng tôi.',
        'couple_signature_text' => 'Trọng Hiếu & Thảo My',
        'ending_photo_url' => '/storage/images/ending-photo.webp',

        'signature_enabled' => '1',
        'signature_title' => 'Bảng Ký Tên Nghệ Thuật Cung Điện',
        'signature_subtitle' => 'Ký tên kỷ niệm chúc phúc',
        'signature_bg_style' => 'wax_seal',

        'wishes_enabled' => '1',
        'wishes_title' => 'Sổ Lưu Bút Hoàng Gia',
        'wishes_subtitle' => 'Những dòng tâm sự yêu thương',
        'require_approval' => '1',
        'allow_private_wishes' => '1',
    ];

    $response = $this->actingAs($owner)->post(route('account.interactive_ending.update', $invitation->id), $payload);

    $response->assertRedirect(route('account.interactive_ending.index', $invitation->id));
    $response->assertSessionHas('success');

    $invitation->refresh();
    $wedding = $invitation->wedding->fresh();

    $config = $invitation->custom_config['interactive_ending'];
    expect($config['enabled'])->toBeTrue();
    expect($config['ending_style'])->toBe('royal_seal');
    expect($config['ending_title'])->toBe('Cảm Ơn Quan Khách & Bạn Bè');
    expect($config['signature_bg_style'])->toBe('wax_seal');
    expect($config['require_approval'])->toBeTrue();

    // Đồng bộ vào weddings->extra_data
    expect($wedding->extra_data['interactive_ending']['ending_style'])->toBe('royal_seal');
    expect($wedding->extra_data['interactive_ending']['signature_title'])->toBe('Bảng Ký Tên Nghệ Thuật Cung Điện');
});

it('cho phép chủ sở hữu kiểm duyệt lời chúc: ghim, duyệt, ẩn, phản hồi và xóa', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForEnding($owner);

    $wish = WeddingWish::create([
        'wedding_id' => $invitation->wedding_id,
        'name' => 'Anh Ba Xóm Cũ',
        'message' => 'Chúc mừng hạnh phúc hai em!',
        'is_approved' => false,
        'is_pinned' => false,
    ]);

    // 1. Phê duyệt (Approve)
    $resApprove = $this->actingAs($owner)->postJson(route('account.interactive_ending.moderate_wish', [
        'id' => $invitation->id,
        'wishId' => $wish->id,
    ]), ['action' => 'approve']);
    $resApprove->assertStatus(200);
    expect($wish->fresh()->is_approved)->toBeTrue();

    // 2. Ghim (Pin)
    $resPin = $this->actingAs($owner)->postJson(route('account.interactive_ending.moderate_wish', [
        'id' => $invitation->id,
        'wishId' => $wish->id,
    ]), ['action' => 'pin']);
    $resPin->assertStatus(200);
    expect($wish->fresh()->is_pinned)->toBeTrue();

    // 3. Phản hồi lời chúc (Reply)
    $resReply = $this->actingAs($owner)->postJson(route('account.interactive_ending.moderate_wish', [
        'id' => $invitation->id,
        'wishId' => $wish->id,
    ]), [
        'action' => 'reply',
        'reply_text' => 'Cảm ơn anh Ba nhiều lắm ạ!',
    ]);
    $resReply->assertStatus(200);
    expect($wish->fresh()->reply)->toBe('Cảm ơn anh Ba nhiều lắm ạ!');

    // 4. Ẩn lời chúc (Hide)
    $resHide = $this->actingAs($owner)->postJson(route('account.interactive_ending.moderate_wish', [
        'id' => $invitation->id,
        'wishId' => $wish->id,
    ]), ['action' => 'hide']);
    $resHide->assertStatus(200);
    expect($wish->fresh()->is_approved)->toBeFalse();

    // 5. Xóa lời chúc (Delete)
    $resDel = $this->actingAs($owner)->postJson(route('account.interactive_ending.moderate_wish', [
        'id' => $invitation->id,
        'wishId' => $wish->id,
    ]), ['action' => 'delete']);
    $resDel->assertStatus(200);
    expect(WeddingWish::find($wish->id))->toBeNull();
});

it('cho phép xuất danh sách lời chúc kỷ niệm ra file CSV chuẩn UTF-8', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForEnding($owner);

    WeddingWish::create([
        'wedding_id' => $invitation->wedding_id,
        'name' => 'Bác Năm',
        'message' => 'Trăm năm tình viên mãn, đầu bạc nghĩa phu thê.',
        'is_approved' => true,
        'is_pinned' => true,
    ]);

    $response = $this->actingAs($owner)->get(route('account.interactive_ending.export_wishes', $invitation->id));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->getContent())->toContain('Bác Năm');
    expect($response->getContent())->toContain('Trăm năm tình viên mãn');
});

it('cho phép khách mời lưu chữ ký điện tử từ Canvas gửi qua API', function () {
    Storage::fake('public');

    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForEnding($owner);

    $wish = WeddingWish::create([
        'wedding_id' => $invitation->wedding_id,
        'name' => 'Chú Chín',
        'message' => 'Chúc mừng đám cưới!',
        'is_approved' => true,
    ]);

    // Chuỗi base64 mẫu hình ảnh png 1x1
    $dummyPngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $response = $this->postJson(route('invitation.signature.save', $invitation->id), [
        'guest_name' => 'Chú Chín',
        'signature_data' => $dummyPngBase64,
        'wish_id' => $wish->id,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
    ]);

    $sigUrl = $response->json('signature_url');
    expect($sigUrl)->not->toBeEmpty();

    $wish->refresh();
    // Client công khai không được chọn wish_id để ghi đè chữ ký người khác: chữ ký thành một lượt mới.
    expect($wish->signature_url)->toBeNull()
        ->and(WeddingWish::where('signature_url', $sigUrl)->where('id', '!=', $wish->id)->count())->toBe(1);
});

it('kiểm tra blade component section 10 render chuẩn BEM data-sync-target và ẩn khi disabled', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForEnding($owner);

    $service = app(WeddingInteractiveEndingService::class);
    $service->updateInteractiveEndingConfig($invitation, [
        'enabled' => true,
        'ending_style' => 'intimate_editorial',
        'ending_title' => 'Cảm Ơn Bạn Vì Đã Đến Chung Vui',
        'thank_you_message' => 'Sự hiện diện của bạn là niềm vinh hạnh to lớn cho gia đình chúng tôi.',
        'couple_signature_text' => 'Trọng Hiếu & Thảo My',
        'signature_enabled' => true,
        'signature_title' => 'Sổ Ký Tên Tình Yêu',
        'signature_bg_style' => 'stardust',
        'wishes_enabled' => true,
        'wishes_title' => 'Sổ Lưu Bút Kỷ Niệm',
    ]);

    $invitation->refresh();
    $config = $invitation->custom_config['interactive_ending'];

    $rendered = (string) view('client.components.wedding-interactive-ending', [
        'invitation' => $invitation,
        'config' => $config,
        'isEmbed' => false,
    ]);

    expect($rendered)->toContain('mayhen_invitation_interactive_ending');
    expect($rendered)->toContain('mayhen_invitation_signature');
    expect($rendered)->toContain('data-sync-target="thank_you_message"');
    expect($rendered)->toContain('data-sync-target="groom_name"');
    expect($rendered)->toContain('data-sync-target="bride_name"');
    expect($rendered)->toContain('Sổ Ký Tên Tình Yêu');
    expect($rendered)->toContain('Sổ Lưu Bút Kỷ Niệm');

    // Khi vô hiệu hoá
    $service->updateInteractiveEndingConfig($invitation, ['enabled' => false]);
    $invitation->refresh();
    $configDisabled = $invitation->custom_config['interactive_ending'];

    $renderedDisabled = (string) view('client.components.wedding-interactive-ending', [
        'invitation' => $invitation,
        'config' => $configDisabled,
        'isEmbed' => false,
    ]);

    expect(trim($renderedDisabled))->toBeEmpty();
});
