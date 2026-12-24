<?php

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingTable;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTableFinderTestSetup(User $user): array
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'test-template-table-finder'],
        [
            'name' => 'Mẫu Thử Tra Cứu Bàn Tiệc',
            'description' => 'Mô tả mẫu',
            'thumbnail_url' => '/images/sample.jpg',
            'layout_type' => 'single_page',
            'is_active' => true,
        ]
    );

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Hoàng Khang',
        'bride_name' => 'Thu Thảo',
        'wedding_date' => Carbon::today()->addDays(20)->toDateString(),
        'venue_name' => 'Trung Tâm Hội Nghị White Palace',
        'venue_address' => '194 Hoàng Văn Thụ, Phú Nhuận, TP.HCM',
        'extra_data' => [],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'khang-thao-seating-'.uniqid(),
        'title' => 'Thiệp Cưới Hoàng Khang & Thu Thảo',
        'is_published' => true,
        'custom_config' => [],
    ]);

    // Tạo 2 bàn tiệc
    $table1 = WeddingTable::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bàn Số 01 - Bạn Cấp 3',
        'zone' => 'Cánh Phải Sân Khấu',
        'capacity' => 10,
        'display_order' => 1,
    ]);

    $table2 = WeddingTable::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bàn Số 02 - Đồng Nghiệp',
        'zone' => 'Khu Vực Trung Tâm',
        'capacity' => 10,
        'display_order' => 2,
    ]);

    // Gán 2 khách vào bàn 1
    $guest1 = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Nguyễn Minh Tuấn',
        'salutation' => 'Anh',
        'phone' => '0912345678',
        'guest_token' => 'TOKEN_TUAN_VIP',
        'table_id' => $table1->id,
        'table_name' => $table1->name,
    ]);

    $guest2 = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Trần Thị Mai',
        'salutation' => 'Chị',
        'phone' => '0987654321',
        'guest_token' => 'TOKEN_MAI_VIP',
        'table_id' => $table1->id,
        'table_name' => $table1->name,
    ]);

    return [$wedding, $invitation, $table1, $table2, $guest1, $guest2];
}

test('unauthenticated users cannot access table finder studio', function () {
    $response = $this->get(route('account.table_finder.index', 1));
    $response->assertRedirect(route('login'));
});

test('unauthorized users cannot access other users table finder studio', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    [$wedding, $invitation] = createTableFinderTestSetup($userA);

    $response = $this->actingAs($userB)->get(route('account.table_finder.index', $invitation->id));
    $response->assertStatus(403);
});

test('owner can access table finder studio dashboard with complete overview', function () {
    $user = User::factory()->create();
    [$wedding, $invitation, $table1] = createTableFinderTestSetup($user);

    $response = $this->actingAs($user)->get(route('account.table_finder.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Tra Cứu Bàn Tiệc');
    $response->assertSee('Bàn Số 01 - Bạn Cấp 3');
    $response->assertSee('Cánh Phải Sân Khấu');
    $response->assertSee('Nguyễn Minh Tuấn');
});

test('owner can update table finder configuration in studio', function () {
    $user = User::factory()->create();
    [$wedding, $invitation] = createTableFinderTestSetup($user);

    $response = $this->actingAs($user)->post(route('account.table_finder.update', $invitation->id), [
        'is_enabled' => '1',
        'title' => 'Sơ Đồ Chỗ Ngồi & An Tọa Hôn Lễ',
        'subtitle' => 'Kính mời quý khách tra cứu số bàn để an tọa thuận tiện',
        'show_table_name' => '1',
        'show_table_zone' => '1',
        'show_table_mates' => '1',
        'allow_search_by_phone' => '1',
        'welcome_message' => 'Hân hoan chào đón Quý Khách đến chung vui!',
        'empty_result_message' => 'Xin vui lòng liên hệ lễ tân sảnh cưới.',
    ]);

    $response->assertRedirect(route('account.table_finder.index', $invitation->id));
    $response->assertSessionHas('success');

    $invitation->refresh();
    $config = $invitation->custom_config['table_finder'] ?? [];

    expect($config['title'])->toBe('Sơ Đồ Chỗ Ngồi & An Tọa Hôn Lễ')
        ->and($config['show_table_name'])->toBeTrue()
        ->and($config['welcome_message'])->toBe('Hân hoan chào đón Quý Khách đến chung vui!');
});

test('public search finds guest seating by name keyword', function () {
    $user = User::factory()->create();
    [$wedding, $invitation] = createTableFinderTestSetup($user);

    $response = $this->postJson(route('invitation.table_finder.search', $invitation->slug), [
        'keyword' => 'Minh Tuấn',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'found' => true,
    ]);

    $results = $response->json('results');
    expect($results)->toHaveCount(1)
        ->and($results[0]['guest_name'])->toBe('Nguyễn Minh Tuấn')
        ->and($results[0]['table_name'])->toBe('Bàn Số 01 - Bạn Cấp 3')
        ->and($results[0]['zone'])->toBe('Cánh Phải Sân Khấu')
        ->and($results[0]['table_mates'])->toHaveCount(1)
        ->and($results[0]['table_mates'][0]['name'])->toBe('Trần Thị Mai');
});

test('public search finds guest seating by phone number keyword', function () {
    $user = User::factory()->create();
    [$wedding, $invitation] = createTableFinderTestSetup($user);

    // Tìm kiếm bằng 4 số cuối điện thoại của Trần Thị Mai: 4321
    $response = $this->postJson(route('invitation.table_finder.search', $invitation->slug), [
        'keyword' => '4321',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'found' => true,
    ]);

    $results = $response->json('results');
    expect($results)->toHaveCount(1)
        ->and($results[0]['guest_name'])->toBe('Trần Thị Mai')
        ->and($results[0]['table_name'])->toBe('Bàn Số 01 - Bạn Cấp 3');
});

test('public search supports personal guest token direct lookup', function () {
    $user = User::factory()->create();
    [$wedding, $invitation, $table1, $table2, $guest1] = createTableFinderTestSetup($user);

    $response = $this->postJson(route('invitation.table_finder.search', $invitation->slug), [
        'guest_token' => $guest1->guest_token,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'found' => true,
        'message' => 'Đã xác định vị trí bàn tiệc cá nhân hóa của Quý Khách!',
    ]);

    $results = $response->json('results');
    expect($results[0]['guest_name'])->toBe('Nguyễn Minh Tuấn')
        ->and($results[0]['table_name'])->toBe('Bàn Số 01 - Bạn Cấp 3');
});
