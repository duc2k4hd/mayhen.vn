<?php

use App\Models\Guest;
use App\Models\GuestDelivery;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createWeddingWithInvitationForReminder(User $user): Invitation
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'test-template-reminder'],
        [
            'name' => 'Mẫu Thử Nhắc Hẹn',
            'description' => 'Mô tả mẫu',
            'thumbnail_url' => '/images/sample.jpg',
            'layout_type' => 'single_page',
            'is_active' => true,
        ]
    );

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'title' => 'Lễ Cưới Trọng Đại Mây Hẹn',
        'groom_name' => 'Tuấn Kiệt',
        'bride_name' => 'Bảo Trâm',
        'wedding_date' => Carbon::now()->addDays(12)->toDateString(),
        'venue_name' => 'Gem Center Grand Ballroom',
        'venue_address' => '8 Nguyễn Bỉnh Khiêm, Quận 1, TP.HCM',
        'extra_data' => [],
    ]);

    return Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'tuan-kiet-bao-tram-reminder-'.uniqid(),
        'title' => 'Thiệp Cưới Tuấn Kiệt & Bảo Trâm',
        'is_published' => true,
        'custom_config' => [],
    ]);
}

it('chặn truy cập trợ lý nhắc hẹn nếu chưa đăng nhập hoặc không phải chủ sở hữu', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForReminder($owner);

    // 1. Khách vãng lai -> Redirect sang login
    $response = $this->get(route('account.reminder.index', $invitation->id));
    $response->assertRedirect(route('login'));

    // 2. User khác -> Bị 403 Forbidden
    $otherUser = User::factory()->create();
    $responseOther = $this->actingAs($otherUser)->get(route('account.reminder.index', $invitation->id));
    $responseOther->assertStatus(403);
});

it('cho phép chủ sở hữu truy cập màn hình trợ lý nhắc hẹn và hiển thị đầy đủ thống kê và preset', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForReminder($owner);
    $wedding = $invitation->wedding;

    // Tạo 3 khách với các trạng thái khác nhau
    // Khách 1: Chưa gửi thiệp
    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Nguyễn Văn An',
        'salutation' => 'Anh',
        'group_name' => 'Đồng Nghiệp',
        'phone' => '0912345678',
        'is_sent' => false,
    ]);

    // Khách 2: Đã gửi thiệp nhưng chưa phản hồi RSVP
    $guest2 = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bác Trần Văn Bình',
        'salutation' => 'Bác',
        'group_name' => 'Họ Hàng Nhà Trai',
        'phone' => '0987654321',
        'is_sent' => true,
        'guest_token' => 'token_binh_123',
    ]);

    // Khách 3: Đã RSVP đi nhưng chưa xếp bàn
    $guest3 = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Lê Thị Cẩm',
        'salutation' => 'Chị',
        'group_name' => 'Bạn Bè',
        'phone' => '0909999888',
        'is_sent' => true,
        'table_name' => null,
        'table_id' => null,
    ]);
    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $guest3->id,
        'guest_name' => 'Lê Thị Cẩm',
        'attending_status' => 'attending',
        'adults_count' => 2,
    ]);

    $response = $this->actingAs($owner)->get(route('account.reminder.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Trợ Lý Nhắc Hẹn RSVP Tế Nhị', false);
    $response->assertSee('Tuấn Kiệt &amp; Bảo Trâm', false);
    $response->assertSee('Nguyễn Văn An');
    $response->assertSee('Bác Trần Văn Bình');
    $response->assertSee('Lê Thị Cẩm');
    $response->assertSee('Khung giờ vàng gửi tin nhắn tế nhị');
});

it('cho phép lọc danh sách nhắc hẹn theo nhóm khách và trạng thái', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForReminder($owner);
    $wedding = $invitation->wedding;

    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Khách Nhóm A',
        'salutation' => 'Bạn',
        'group_name' => 'Nhóm Bạn Thân',
        'is_sent' => true,
    ]);

    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Khách Nhóm B',
        'salutation' => 'Anh',
        'group_name' => 'Nhóm Cơ Quan',
        'is_sent' => true,
    ]);

    // Lọc theo Nhóm Bạn Thân
    $resGroup = $this->actingAs($owner)->get(route('account.reminder.index', [
        'id' => $invitation->id,
        'group' => 'Nhóm Bạn Thân',
    ]));

    $resGroup->assertStatus(200);
    $resGroup->assertSee('Khách Nhóm A');
    $resGroup->assertDontSee('Khách Nhóm B');
});

it('cho phép xem trước tin nhắn nhắc hẹn cá nhân hóa cho từng khách qua AJAX', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForReminder($owner);
    $wedding = $invitation->wedding;

    $guest = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Hoàng Phúc',
        'salutation' => 'Bạn',
        'group_name' => 'Bạn Cấp 3',
        'phone' => '0933445566',
        'guest_token' => 'token_phuc_xyz',
    ]);

    $response = $this->actingAs($owner)->getJson(route('account.reminder.preview', [
        'id' => $invitation->id,
        'guestId' => $guest->id,
        'preset' => 'intimate',
    ]));

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'guest_id' => $guest->id,
        'guest_name' => 'Hoàng Phúc',
    ]);

    $msg = $response->json('message');
    expect($msg)->toContain('Hoàng Phúc');
    expect($msg)->toContain('Tuấn Kiệt & Bảo Trâm');
    expect($msg)->toContain('token_phuc_xyz');
    expect($response->json('zalo_link'))->toBe('https://zalo.me/0933445566');
});

it('cho phép ghi nhận nhắc hẹn cho 1 khách mời và lưu vết lịch sử giao dịch', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForReminder($owner);
    $wedding = $invitation->wedding;

    $guest = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Đỗ Minh Trí',
        'salutation' => 'Em',
        'phone' => '0911223344',
        'reminder_count' => 0,
        'reminded_at' => null,
    ]);

    $response = $this->actingAs($owner)->postJson(route('account.reminder.record', [
        'id' => $invitation->id,
        'guestId' => $guest->id,
    ]), [
        'channel' => 'zalo',
        'message' => 'Nội dung nhắc hẹn tùy chỉnh',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'reminder_count' => 1,
    ]);

    $guest->refresh();
    expect($guest->reminder_count)->toBe(1);
    expect($guest->reminded_at)->not->toBeNull();

    // Kiểm tra bản ghi trong guest_deliveries
    $delivery = GuestDelivery::where('guest_id', $guest->id)->first();
    expect($delivery)->not->toBeNull();
    expect($delivery->channel)->toBe('reminder_zalo');
    expect($delivery->message_body)->toBe('Nội dung nhắc hẹn tùy chỉnh');
});

it('cho phép ghi nhận nhắc hẹn hàng loạt cho danh sách khách mời', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForReminder($owner);
    $wedding = $invitation->wedding;

    $g1 = Guest::create(['wedding_id' => $wedding->id, 'name' => 'Khách 1', 'reminder_count' => 0]);
    $g2 = Guest::create(['wedding_id' => $wedding->id, 'name' => 'Khách 2', 'reminder_count' => 0]);
    $g3 = Guest::create(['wedding_id' => $wedding->id, 'name' => 'Khách 3', 'reminder_count' => 1]);

    $response = $this->actingAs($owner)->postJson(route('account.reminder.batch_record', $invitation->id), [
        'guest_ids' => [$g1->id, $g2->id, $g3->id],
        'channel' => 'sms',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'updated_count' => 3,
    ]);

    expect($g1->fresh()->reminder_count)->toBe(1);
    expect($g2->fresh()->reminder_count)->toBe(1);
    expect($g3->fresh()->reminder_count)->toBe(2);
});

it('cho phép xuất danh sách nhắc hẹn RSVP ra file CSV chuẩn UTF-8 BOM', function () {
    $owner = User::factory()->create();
    $invitation = createWeddingWithInvitationForReminder($owner);
    $wedding = $invitation->wedding;

    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Chú Chín Cần Thơ',
        'salutation' => 'Chú',
        'group_name' => 'Bà Con Miền Tây',
        'phone' => '0944556677',
        'is_sent' => true,
    ]);

    $response = $this->actingAs($owner)->get(route('account.reminder.export_csv', $invitation->id));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->getContent())->toContain('Chú Chín Cần Thơ');
    expect($response->getContent())->toContain('Bà Con Miền Tây');
    expect($response->getContent())->toContain('0944556677');
});
