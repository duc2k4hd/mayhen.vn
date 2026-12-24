<?php

use App\Models\Guest;
use App\Models\GuestDelivery;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingTable;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createDuplicateTestSetup(User $user): array
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'test-template-dup'],
        [
            'name' => 'Mẫu Thử Lọc Trùng Khách',
            'description' => 'Mô tả mẫu',
            'thumbnail_url' => '/images/sample.jpg',
            'layout_type' => 'single_page',
            'is_active' => true,
        ]
    );

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Đức Thịnh',
        'bride_name' => 'Bích Thủy',
        'wedding_date' => Carbon::today()->addDays(25)->toDateString(),
        'venue_name' => 'Capella Gallery Hall',
        'venue_address' => '24 Đường 3/2, Quận 10, TP.HCM',
        'extra_data' => [],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'thinh-thuy-dup-'.uniqid(),
        'title' => 'Thiệp Cưới Đức Thịnh & Bích Thủy',
        'is_published' => true,
        'custom_config' => [],
    ]);

    $table = WeddingTable::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bàn Số 05 - Đồng Nghiệp Cty',
        'capacity' => 10,
    ]);

    // Tạo 2 khách trùng chính xác số điện thoại
    $guestA = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Anh Nam',
        'salutation' => 'Anh',
        'phone' => '0912345678',
        'group_name' => 'Đồng Nghiệp',
        'guest_token' => 'TOKEN_A_'.uniqid(),
        'expected_attendees' => 1,
        'table_id' => $table->id,
        'table_name' => $table->name,
    ]);

    $guestB = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Nguyễn Hoàng Nam',
        'salutation' => 'Bạn',
        'phone' => '0912345678',
        'group_name' => 'Bạn Đại Học',
        'guest_token' => 'TOKEN_B_'.uniqid(),
        'expected_attendees' => 2,
    ]);

    // Tạo thêm 1 khách độc bản
    $guestUnique = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Trần Văn Long',
        'salutation' => 'Chú',
        'phone' => '0988776655',
        'group_name' => 'Họ Hàng',
        'guest_token' => 'TOKEN_LONG_'.uniqid(),
        'expected_attendees' => 2,
    ]);

    return [$wedding, $invitation, $table, $guestA, $guestB, $guestUnique];
}

test('unauthenticated users cannot access duplicate guests studio', function () {
    $response = $this->get(route('account.duplicate_guests.index', 1));
    $response->assertRedirect(route('login'));
});

test('unauthorized users cannot access other users duplicate guests studio', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    [$wedding, $invitation] = createDuplicateTestSetup($userA);

    $response = $this->actingAs($userB)->get(route('account.duplicate_guests.index', $invitation->id));
    $response->assertStatus(403);
});

test('owner can access duplicate guests studio dashboard', function () {
    $user = User::factory()->create();
    [$wedding, $invitation, $table, $guestA, $guestB] = createDuplicateTestSetup($user);

    $response = $this->actingAs($user)->get(route('account.duplicate_guests.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Lọc Trùng Khách Mời');
    $response->assertSee('Trùng 100% Số Điện Thoại');
    $response->assertSee('Anh Nam');
    $response->assertSee('Nguyễn Hoàng Nam');
});

test('scan detects duplicate by exact phone number with critical severity', function () {
    $user = User::factory()->create();
    [$wedding, $invitation] = createDuplicateTestSetup($user);

    $response = $this->actingAs($user)->getJson(route('account.duplicate_guests.scan', $invitation->id));

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
    ]);

    $pairs = $response->json('pairs');
    expect($pairs)->toHaveCount(1)
        ->and($pairs[0]['match_type'])->toBe('phone_match')
        ->and($pairs[0]['severity'])->toBe('critical')
        ->and($pairs[0]['confidence'])->toBe(100);
});

test('scan detects duplicate by fuzzy name matching', function () {
    $user = User::factory()->create();

    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'test-template-fuzzy'],
        [
            'name' => 'Mẫu Fuzzy Test',
            'thumbnail_url' => '/sample.jpg',
            'layout_type' => 'single_page',
            'is_active' => true,
        ]
    );

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Quốc Dũng',
        'bride_name' => 'Bảo Trâm',
        'wedding_date' => Carbon::today()->addDays(30)->toDateString(),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'fuzzy-dup-'.uniqid(),
        'title' => 'Thiệp Cưới Fuzzy',
        'is_published' => true,
    ]);

    // Tạo 2 khách không có SĐT nhưng tên tương đồng cao
    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Lê Thanh Thảo',
        'salutation' => 'Chị',
        'group_name' => 'Đồng Nghiệp',
        'guest_token' => 'TOKEN_THAO_1',
    ]);
    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Thanh Thảo',
        'salutation' => 'Bạn',
        'group_name' => 'Đồng Nghiệp',
        'guest_token' => 'TOKEN_THAO_2',
    ]);

    $response = $this->actingAs($user)->getJson(route('account.duplicate_guests.scan', $invitation->id));

    $response->assertStatus(200);
    $pairs = $response->json('pairs');

    expect($pairs)->toHaveCount(1)
        ->and($pairs[0]['match_type'])->toBeIn(['exact_name', 'fuzzy_name'])
        ->and($pairs[0]['severity'])->toBe('warning');
});

test('owner can merge two duplicate guests into one cleanly', function () {
    $user = User::factory()->create();
    [$wedding, $invitation, $table, $guestA, $guestB] = createDuplicateTestSetup($user);

    // Tạo một lịch sử phát thiệp cho khách B
    GuestDelivery::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $guestB->id,
        'channel' => 'zalo',
        'status' => 'copied',
    ]);

    $response = $this->actingAs($user)->postJson(route('account.duplicate_guests.merge', $invitation->id), [
        'primary_guest_id' => $guestA->id,
        'secondary_guest_id' => $guestB->id,
        'name' => 'Nguyễn Hoàng Nam (Đầy Đủ)',
        'phone' => '0912345678',
        'group_name' => 'Bạn Thân & Đồng Nghiệp',
        'combine_attendees' => true,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'message' => 'Đã gộp 2 bản ghi khách mời thành công!',
    ]);

    // Khách A được cập nhật đầy đủ và cộng dồn suất tham dự (1 + 2 = 3)
    $guestA->refresh();
    expect($guestA->name)->toBe('Nguyễn Hoàng Nam (Đầy Đủ)')
        ->and($guestA->expected_attendees)->toBe(3)
        ->and($guestA->group_name)->toBe('Bạn Thân & Đồng Nghiệp')
        ->and($guestA->table_name)->toBe($table->name);

    // Khách B đã bị xóa an toàn
    $this->assertDatabaseMissing('guests', [
        'id' => $guestB->id,
    ]);

    // Bản ghi delivery của khách B đã được chuyển sang khách A
    $this->assertDatabaseHas('guest_deliveries', [
        'guest_id' => $guestA->id,
    ]);
});

test('owner can export duplicate report as csv with utf8 bom', function () {
    $user = User::factory()->create();
    [$wedding, $invitation] = createDuplicateTestSetup($user);

    $response = $this->actingAs($user)->get(route('account.duplicate_guests.export_csv', $invitation->id));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $content = $response->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF") // Kiểm tra UTF-8 BOM
        ->and($content)->toContain('Mã Cặp')
        ->and($content)->toContain('Anh Nam')
        ->and($content)->toContain('Nguyễn Hoàng Nam');
});
