<?php

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createDoctorTestSetup(User $user, array $weddingOverrides = []): array
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'test-template-doctor'],
        [
            'name' => 'Mẫu Thử Bác Sĩ Chất Lượng',
            'description' => 'Mô tả mẫu',
            'thumbnail_url' => '/images/sample.jpg',
            'layout_type' => 'single_page',
            'is_active' => true,
        ]
    );

    $weddingData = array_merge([
        'user_id' => $user->id,
        'groom_name' => 'Quốc Dũng',
        'bride_name' => 'Thảo My',
        'wedding_date' => Carbon::today()->addDays(30)->toDateString(),
        'venue_name' => 'Trung Tâm Hội Nghị Asiana Plaza',
        'venue_address' => '45-47 Phan Đăng Lưu, Bình Thạnh, TP.HCM',
        'groom_parents' => 'Ông Nguyễn Văn A & Bà Lê Thị B',
        'bride_parents' => 'Ông Trần Văn C & Bà Phạm Thị D',
        'story' => 'Chúng tôi gặp nhau vào một chiều mùa thu Hà Nội...',
        'cover_photo_url' => 'https://mayhen.vn/assets/demo/cover.webp',
        'music_url' => 'https://mayhen.vn/assets/demo/acoustic.mp3',
        'bank_name' => 'MB Bank',
        'bank_account_number' => '0987654321',
        'bank_account_name' => 'NGUYEN QUOC DUNG',
        'extra_data' => [
            'rsvp_deadline' => Carbon::today()->addDays(20)->toDateString(),
            'google_maps_url' => 'https://maps.google.com/?q=Asiana+Plaza',
            'dresscode' => ['#FFFFFF', '#F5EBE1', '#9E7A52'],
            'gallery' => [
                'https://mayhen.vn/img1.webp',
                'https://mayhen.vn/img2.webp',
                'https://mayhen.vn/img3.webp',
                'https://mayhen.vn/img4.webp',
            ],
        ],
    ], $weddingOverrides);

    $wedding = Wedding::create($weddingData);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'dung-my-wedding-'.uniqid(),
        'title' => 'Thiệp Cưới Quốc Dũng & Thảo My',
        'is_published' => true,
        'custom_config' => [],
    ]);

    return [$wedding, $invitation];
}

test('unauthenticated users cannot access quality doctor studio', function () {
    $response = $this->get(route('account.quality_doctor.index', 1));
    $response->assertRedirect(route('login'));
});

test('unauthorized users cannot access other users quality doctor', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    [$wedding, $invitation] = createDoctorTestSetup($userA);

    $response = $this->actingAs($userB)->get(route('account.quality_doctor.index', $invitation->id));
    $response->assertStatus(403);
});

test('owner can access quality doctor studio dashboard with complete scoring', function () {
    $user = User::factory()->create();
    [$wedding, $invitation] = createDoctorTestSetup($user);

    // Tạo 2 khách mời có danh xưng
    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Hoàng Nam',
        'salutation' => 'Anh',
        'guest_token' => 'TOKEN_NAM_123',
    ]);
    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bích Ngọc',
        'salutation' => 'Chị',
        'guest_token' => 'TOKEN_NGOC_456',
    ]);

    $response = $this->actingAs($user)->get(route('account.quality_doctor.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Bác Sĩ Chất Lượng Thiệp');
    $response->assertSee('Quốc Dũng');
    $response->assertSee('Thảo My');
    $response->assertSee('Xuất Sắc (Thượng Hạng)');
    $response->assertSee('Asiana Plaza');
});

test('quality doctor detects missing required data and applies penalty', function () {
    $user = User::factory()->create();

    // Đám cưới thiếu tên cặp đôi và địa chỉ
    [$wedding, $invitation] = createDoctorTestSetup($user, [
        'groom_name' => '',
        'bride_name' => '',
        'venue_name' => '',
        'venue_address' => '',
        'extra_data' => [],
    ]);

    $response = $this->actingAs($user)->get(route('account.quality_doctor.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Thiếu tên Chú Rể hoặc Cô Dâu');
    $response->assertSee('Thiếu tên trung tâm tiệc cưới hoặc địa chỉ chi tiết');
});

test('quality doctor detects rsvp date conflict when deadline is after wedding date', function () {
    $user = User::factory()->create();

    $weddingDate = Carbon::today()->addDays(10);
    $conflictRsvpDate = Carbon::today()->addDays(15); // Hạn RSVP sau ngày cưới

    [$wedding, $invitation] = createDoctorTestSetup($user, [
        'wedding_date' => $weddingDate->toDateString(),
        'extra_data' => [
            'rsvp_deadline' => $conflictRsvpDate->toDateString(),
        ],
    ]);

    $response = $this->actingAs($user)->get(route('account.quality_doctor.index', $invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Xung đột ngày: Hạn RSVP sau ngày cưới');
});

test('quality doctor rescan endpoint returns json with updated kpis', function () {
    $user = User::factory()->create();
    [$wedding, $invitation] = createDoctorTestSetup($user);

    $response = $this->actingAs($user)->getJson(route('account.quality_doctor.rescan', $invitation->id));

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'message' => 'Đã quét lại chất lượng thiệp thành công.',
    ]);
    $response->assertJsonStructure([
        'success',
        'kpis' => [
            'health_score',
            'grade',
            'critical_count',
            'warning_count',
            'suggestion_count',
            'passed_count',
            'total_checks',
        ],
        'checks',
        'rehearsal_url',
    ]);
});

test('simulate endpoint creates rehearsal guest and returns vip rehearsal url', function () {
    $user = User::factory()->create([
        'phone' => '0912345678',
    ]);
    [$wedding, $invitation] = createDoctorTestSetup($user);

    $response = $this->actingAs($user)->postJson(route('account.quality_doctor.simulate', $invitation->id));

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
    ]);
    $response->assertJsonStructure([
        'success',
        'guest' => [
            'id',
            'name',
            'guest_token',
        ],
        'rehearsal_url',
    ]);

    // Kiểm tra bản ghi khách mời VIP test được tạo trong cơ sở dữ liệu
    $this->assertDatabaseHas('guests', [
        'wedding_id' => $wedding->id,
        'name' => 'Khách Diễn Tập (VIP Test)',
        'group_name' => 'Khách Diễn Tập Thử Nghiệm',
    ]);
});
