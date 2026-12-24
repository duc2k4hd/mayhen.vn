<?php

declare(strict_types=1);

use App\Mail\LoveCounterNotificationMail;
use App\Mail\LoveCoupleInviteMail;
use App\Models\LoveCouple;
use App\Models\LoveEmailDispatch;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('trang SEO /dem-ngay-yeu thuần nội dung SEO chuẩn Google, không nhồi khung quản lý hay phủ màn hình', function (): void {
    $response = $this->get('/dem-ngay-yeu');

    $response->assertOk()
        ->assertSee('<title>Đếm Ngày Yêu Online, Kết Nối Yêu Thương Miễn Phí', false)
        ->assertSee('Đếm Ngày Yêu Online', false)
        ->assertSee('Cách tính số ngày yêu nhau chính xác', false)
        ->assertSee('Các cột mốc kỷ niệm ngày yêu', false)
        ->assertSee('Câu hỏi thường gặp về đếm ngày yêu', false)
        ->assertSee('application/ld+json', false)
        ->assertSee('BreadcrumbList', false)
        ->assertSee('FAQPage', false)
        ->assertSee('love-counter-landing.css', false)
        ->assertSee('love-counter-landing.js', false)
        ->assertDontSee('mayhenLoveLightbox', false)
        ->assertDontSee('Chúng Mình', false)
        ->assertDontSee('ứng dụng web', false);

    $html = (string) $response->getContent();
    expect(preg_match_all('/<h1\b/i', $html))->toBe(1);
    expect($html)->toContain('mayhen_client_header');
    expect($html)->toContain('mayhen_client_footer');
});

test('trang quản lý /dem-ngay-yeu/nhat-ky và api yêu cầu đăng nhập và gắn noindex', function (): void {
    $this->get('/dem-ngay-yeu/nhat-ky')->assertRedirect('/dang-nhap');

    $this->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', ['email' => 'her@example.com'])
        ->assertUnauthorized();

    $this->postJson('/dem-ngay-yeu/api/ky-niem', ['title' => 'Test'])
        ->assertUnauthorized();

    $user = User::factory()->create(['name' => 'Bảo Minh', 'email' => 'baominh@example.com', 'role' => 'user']);
    $workspaceRes = $this->actingAs($user)->get('/dem-ngay-yeu/nhat-ky');
    $workspaceRes->assertOk()
        ->assertSee('noindex, nofollow', false)
        ->assertSee('love-counter.css', false)
        ->assertSee('love-counter.js', false)
        ->assertSee('mayhenLoveSetupForm', false)
        ->assertSee('mayhenLoveModalGuide', false)
        ->assertDontSee('Chúng Mình', false)
        ->assertDontSee('avatar-her.webp', false)
        ->assertDontSee('couple-icecream.webp', false);

    // Người dùng mới chưa thiết lập: trạng thái sạch 100%, không tự tạo bản ghi DB giả
    $this->actingAs($user)->getJson('/dem-ngay-yeu/api/state')
        ->assertOk()
        ->assertJsonPath('state.needs_setup', true)
        ->assertJsonPath('state.couple', null)
        ->assertJsonCount(0, 'state.memories')
        ->assertJsonCount(0, 'state.events')
        ->assertJsonCount(0, 'state.wishes')
        ->assertJsonCount(0, 'state.moods');

    expect(LoveCouple::query()->where('partner_one_user_id', $user->id)->exists())->toBeFalse();
});

test('khởi tạo cặp đôi thật không sinh dữ liệu giả, không chèn ảnh người lạ và dọn bản ghi mẫu cũ', function (): void {
    Mail::fake();

    $user = User::factory()->create(['name' => 'Hoàng Trọng Hải', 'email' => 'hai@example.com', 'role' => 'user']);
    $partner = User::factory()->create(['name' => 'Minh Thư', 'email' => 'minhthu@example.com', 'role' => 'user']);

    // Giả lập bản ghi cũ từng bị tạo tự động kèm ảnh người lạ
    $legacy = LoveCouple::create([
        'partner_one_user_id' => $user->id,
        'partner_one_email' => 'hai@example.com',
        'partner_one_name' => 'Hoàng Trọng Hải',
        'partner_two_name' => 'Người thương',
        'partner_two_avatar' => '/assets/client/images/love-counter/avatar-her.webp',
        'today_moment_photo_url' => '/assets/client/images/love-counter/couple-icecream.webp',
        'love_note_content' => 'Hôm nay đi làm nhớ giữ ấm nhé!',
        'invite_status' => LoveCouple::STATUS_SOLO,
        'start_date' => now()->subDays(365)->format('Y-m-d'),
    ]);

    // Bản ghi mẫu cũ phải tự động đưa về màn khởi tạo sạch
    $this->actingAs($user)->getJson('/dem-ngay-yeu/api/state')
        ->assertOk()
        ->assertJsonPath('state.needs_setup', true)
        ->assertJsonPath('state.couple', null);

    // Người dùng nhập thông tin thật + mời email người thương ngay tại màn khởi tạo
    $startDate = now()->subDays(120)->format('Y-m-d');
    $setupRes = $this->actingAs($user)->postJson('/dem-ngay-yeu/api/khoi-tao', [
        'partner_one_name' => 'Hoàng Trọng Hải',
        'partner_two_name' => 'Minh Thư',
        'start_date' => $startDate,
        'partner_email' => $partner->email,
    ]);

    $setupRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('state.needs_setup', false)
        ->assertJsonPath('state.couple.partner_one.name', 'Hoàng Trọng Hải')
        ->assertJsonPath('state.couple.partner_two.name', 'Minh Thư')
        ->assertJsonPath('state.couple.days_together', 120)
        ->assertJsonPath('state.couple.invite_status', LoveCouple::STATUS_PENDING)
        ->assertJsonPath('state.couple.partner_two.avatar', null)
        ->assertJsonPath('state.couple.polaroid_one_url', null)
        ->assertJsonPath('state.couple.today_moment_photo_url', null)
        ->assertJsonPath('state.couple.love_note_content', '')
        ->assertJsonPath('state.stats.trips_count', 0)
        ->assertJsonPath('state.stats.photos_count', 0)
        ->assertJsonPath('state.stats.dates_count', 0)
        ->assertJsonCount(0, 'state.memories')
        ->assertJsonCount(0, 'state.events')
        ->assertJsonCount(0, 'state.wishes')
        ->assertJsonCount(0, 'state.moods');

    // Bản ghi mẫu cũ đã bị xóa sạch
    expect(LoveCouple::query()->whereKey($legacy->id)->exists())->toBeFalse();

    // Người được mời thấy ngay thẻ lời mời khi vào màn khởi tạo
    $this->actingAs($partner)->getJson('/dem-ngay-yeu/api/state')
        ->assertOk()
        ->assertJsonPath('state.needs_setup', true)
        ->assertJsonPath('state.incoming_invite.inviter_name', 'Hoàng Trọng Hải');
});

test('luồng mời người yêu qua email và quy tắc cứng 1 cặp đôi chỉ đúng 2 email duy nhất', function (): void {
    Mail::fake();

    $userA = User::factory()->create(['name' => 'Duy Anh', 'email' => 'duyanh@example.com', 'role' => 'user']);
    $userB = User::factory()->create(['name' => 'Khánh Linh', 'email' => 'khanhlinh@example.com', 'role' => 'user']);
    $userC = User::factory()->create(['name' => 'Người Thứ Ba', 'email' => 'third@example.com', 'role' => 'user']);
    $userD = User::factory()->create(['name' => 'Người Thứ Tư', 'email' => 'fourth@example.com', 'role' => 'user']);
    $admin = User::factory()->create(['name' => 'Admin', 'email' => 'admin@mayhen.vn', 'role' => 'admin']);

    // User A tự mời chính mình -> bị chặn 422
    $this->actingAs($userA)
        ->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', ['email' => 'duyanh@example.com'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    // User A mời tài khoản admin nội bộ -> bị chặn 422
    $this->actingAs($userA)
        ->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', ['email' => $admin->email])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    // User A mời User B hợp lệ -> gửi mail & tạo token
    $inviteRes = $this->actingAs($userA)
        ->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', [
            'email' => 'KhanhLinh@example.com',
            'partner_name' => 'Khánh Linh',
        ]);

    $inviteRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('state.couple.invite_status', LoveCouple::STATUS_PENDING);

    Mail::assertSent(LoveCoupleInviteMail::class, static function (LoveCoupleInviteMail $mail): bool {
        return $mail->hasTo('khanhlinh@example.com');
    });

    $couple = LoveCouple::query()->where('partner_one_user_id', $userA->id)->firstOrFail();
    $token = $couple->invite_token;
    expect($token)->not->toBeNull();

    // User C cố mời User B trong khi User B đang có lời mời chờ -> bị chặn 422
    $this->actingAs($userC)
        ->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', ['email' => 'khanhlinh@example.com'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    // User C cố bấm link chấp nhận của User B -> bị từ chối vì sai email
    $this->actingAs($userC)
        ->postJson('/dem-ngay-yeu/api/chap-nhan-loi-moi', ['token' => $token])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['token']);

    // User B trước đó từng mở trang quản lý tạo bản ghi cá nhân -> chấp nhận lời mời vẫn thành công & dọn bản cũ
    $this->actingAs($userB)->get('/dem-ngay-yeu/nhat-ky')->assertOk();

    $acceptRes = $this->actingAs($userB)
        ->get("/dem-ngay-yeu/chap-nhan/{$token}");

    $acceptRes->assertRedirect('/dem-ngay-yeu/nhat-ky');

    $couple->refresh();
    expect($couple->invite_status)->toBe(LoveCouple::STATUS_PAIRED)
        ->and((int) $couple->partner_two_user_id)->toBe((int) $userB->id)
        ->and($couple->invite_token)->toBeNull();

    // Sau khi đã ghép đôi 2/2: User A không thể mời thêm email thứ 3
    $this->actingAs($userA)
        ->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', ['email' => $userC->email])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    // User D không thể mời User A hoặc User B vì cả 2 đều đã ghép đôi
    $this->actingAs($userD)
        ->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', ['email' => $userB->email])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    // Cả A và B dùng chung dữ liệu kỷ niệm, điều ước, lời nhắn; User C hoàn toàn tách biệt (404 khi cố sửa/xóa kỷ niệm của A&B)
    $memRes = $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/ky-niem', [
        'title' => 'Chuyến đi Hội An mùa thu',
        'memory_date' => '2025-10-10',
        'category' => 'trip',
        'content' => 'Đèn lồng vàng ấm áp dọc bờ sông Hoài.',
        'hashtags' => '#DuLịch #HộiAn',
    ]);
    $memRes->assertOk();
    $memoryId = $couple->memories()->where('title', 'Chuyến đi Hội An mùa thu')->value('id');
    expect($memoryId)->not->toBeNull();

    // Partner B thấy đúng kỷ niệm này và có thể thả tim + bình luận
    $this->actingAs($userB)
        ->postJson("/dem-ngay-yeu/api/ky-niem/{$memoryId}/thich")
        ->assertOk();

    $this->actingAs($userB)
        ->postJson("/dem-ngay-yeu/api/ky-niem/{$memoryId}/binh-luan", ['text' => 'Nhớ mãi tối hôm đó!'])
        ->assertOk();

    // User C cố xóa kỷ niệm của cặp A & B -> bị cô lập 404
    $this->actingAs($userC)
        ->deleteJson("/dem-ngay-yeu/api/ky-niem/{$memoryId}")
        ->assertNotFound();

    // Hủy ghép đôi -> giải phóng cả 2 email, cho phép User D mời User B thành công
    $this->actingAs($userB)
        ->postJson('/dem-ngay-yeu/api/huy-ghep-doi')
        ->assertOk();

    $this->actingAs($userD)
        ->postJson('/dem-ngay-yeu/api/moi-nguoi-yeu', ['email' => $userB->email])
        ->assertOk()
        ->assertJsonPath('state.couple.invite_status', LoveCouple::STATUS_PENDING);
});

test('đầy đủ tương tác sự kiện, sổ ước nguyện, tâm trạng, lời nhắn, cài đặt và tải ảnh thật', function (): void {
    Storage::fake('public');

    $user = User::factory()->create(['name' => 'Minh Quân', 'email' => 'minhquan@example.com', 'role' => 'user']);

    // Khởi tạo cặp đôi thật
    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/khoi-tao', [
        'partner_one_name' => 'Minh Quân',
        'partner_two_name' => 'Thảo Nhi',
        'start_date' => '2024-02-14',
    ])->assertOk()
        ->assertJsonPath('state.needs_setup', false);

    // Cập nhật hồ sơ, ngày yêu, ẩn gợi ý & bảng màu nhấn
    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/cai-dat', [
        'partner_one_name' => 'Minh Quân',
        'partner_two_name' => 'Thảo Nhi',
        'start_date' => '2024-02-14',
        'accent_theme' => 'dusty_rose',
        'floating_hearts_enabled' => false,
        'onboarding_dismissed' => true,
    ])->assertOk()
        ->assertJsonPath('state.couple.accent_theme', 'dusty_rose')
        ->assertJsonPath('state.couple.floating_hearts_enabled', false)
        ->assertJsonPath('state.onboarding_dismissed', true);

    // Gửi lời nhắn & trạng thái
    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/trang-thai', [
        'status' => 'Muốn đi ăn cùng bạn',
    ])->assertOk()
        ->assertJsonPath('state.couple.partner_one.status', 'Muốn đi ăn cùng bạn');

    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/loi-nhan', [
        'message' => 'Hôm nay trời mát, nhớ ăn tối đầy đủ nhé!',
        'author' => 'Thương nhiều - Quân',
    ])->assertOk()
        ->assertJsonPath('state.couple.love_note_content', 'Hôm nay trời mát, nhớ ăn tối đầy đủ nhé!');

    // Thêm sự kiện đếm ngược
    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/su-kien', [
        'title' => 'Chuyến đi Phú Yên',
        'event_date' => now()->addDays(25)->format('Y-m-d'),
        'theme_tone' => 'sage',
        'is_recurring' => false,
    ])->assertOk();

    // Thêm & tích hoàn thành điều ước
    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/uoc-nguyen', [
        'title' => 'Cùng trồng một chậu cây nhỏ',
        'plan_note' => 'Cuối tuần này',
    ])->assertOk();

    $couple = LoveCouple::query()->where('partner_one_user_id', $user->id)->firstOrFail();
    $wish = $couple->wishes()->where('title', 'Cùng trồng một chậu cây nhỏ')->firstOrFail();

    $this->actingAs($user)->postJson("/dem-ngay-yeu/api/uoc-nguyen/{$wish->id}", [
        'is_completed' => true,
    ])->assertOk();

    expect($wish->fresh()->is_completed)->toBeTrue();

    // Ghi nhận tâm trạng
    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/tam-trang', [
        'score' => 5,
        'mood_label' => 'Rất hạnh phúc',
        'note' => 'Ngày thật dịu dàng',
    ])->assertOk();

    // Upload ảnh hợp lệ & từ chối file không phải ảnh
    $fakePhoto = UploadedFile::fake()->image('couple.jpg', 400, 400);
    $this->actingAs($user)->post('/dem-ngay-yeu/api/tai-anh', [
        'photo' => $fakePhoto,
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true);

    $badFile = UploadedFile::fake()->create('script.php', 10, 'application/x-php');
    $this->actingAs($user)->post('/dem-ngay-yeu/api/tai-anh', [
        'photo' => $badFile,
    ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    // Chức năng xóa sạch / làm mới toàn bộ dữ liệu đã được gỡ bỏ để bảo vệ kỷ niệm cặp đôi
    $this->actingAs($user)->postJson('/dem-ngay-yeu/api/khoi-phuc-mau')
        ->assertNotFound();
});

test('email no-reply@mayhen.vn gửi đúng lúc sự kiện 00h, cột mốc, sinh nhật, lời nhắn, điều ước và hỏi thăm chống spam', function (): void {
    Mail::fake();

    $userA = User::factory()->create(['name' => 'Duy Anh', 'email' => 'duyanh@example.com', 'role' => 'user']);
    $userB = User::factory()->create(['name' => 'Khánh Linh', 'email' => 'khanhlinh@example.com', 'role' => 'user']);

    $today = CarbonImmutable::today();
    $startDate100 = $today->subDays(100)->format('Y-m-d');

    // Khởi tạo cặp đôi tròn 100 ngày yêu + mời email người thương
    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/khoi-tao', [
        'partner_one_name' => 'Duy Anh',
        'partner_two_name' => 'Khánh Linh',
        'start_date' => $startDate100,
        'partner_email' => $userB->email,
    ])->assertOk();

    $couple = LoveCouple::query()->where('partner_one_user_id', $userA->id)->firstOrFail();
    $token = $couple->invite_token;

    // B đồng ý kết nối -> gửi ngay email báo tin kết nối thành công tới A từ no-reply@mayhen.vn
    $this->actingAs($userB)->get("/dem-ngay-yeu/chap-nhan/{$token}")->assertRedirect('/dem-ngay-yeu/nhat-ky');

    Mail::assertSent(LoveCounterNotificationMail::class, static function (LoveCounterNotificationMail $mail): bool {
        return $mail->hasTo('duyanh@example.com')
            && $mail->hasFrom('no-reply@mayhen.vn')
            && str_contains($mail->envelope()->subject, 'đồng ý kết nối');
    });

    // A gửi lời nhắn cho B -> gửi 1 email cho B; gửi liên tiếp lần 2 trong vài giây -> bị chặn cooldown chống spam
    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/loi-nhan', [
        'message' => 'Hôm nay trời lạnh nhớ mang áo khoác nhé!',
        'author' => 'Thương nhiều - Duy Anh',
    ])->assertOk();

    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/loi-nhan', [
        'message' => 'Nhắn thêm một câu nữa nè!',
        'author' => 'Thương nhiều - Duy Anh',
    ])->assertOk();

    $noteMailCount = LoveEmailDispatch::query()
        ->where('love_couple_id', $couple->id)
        ->where('category', LoveEmailDispatch::CATEGORY_LOVE_NOTE)
        ->count();
    expect($noteMailCount)->toBe(1);

    // A thêm và đánh dấu hoàn thành 1 điều ước -> gửi email chúc mừng cho B
    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/uoc-nguyen', [
        'title' => 'Cùng ngắm hoàng hôn biển',
    ])->assertOk();
    $wish = $couple->wishes()->firstOrFail();
    $this->actingAs($userA)->postJson("/dem-ngay-yeu/api/uoc-nguyen/{$wish->id}", [
        'is_completed' => true,
    ])->assertOk();

    Mail::assertSent(LoveCounterNotificationMail::class, static function (LoveCounterNotificationMail $mail): bool {
        return $mail->hasTo('khanhlinh@example.com')
            && str_contains($mail->envelope()->subject, 'hoàn thành một điều ước');
    });

    // Cài thêm sinh nhật B trùng hôm nay + 1 sự kiện đếm ngược diễn ra đúng hôm nay
    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/cai-dat', [
        'partner_two_birthday' => $today->subYears(24)->format('Y-m-d'),
    ])->assertOk();

    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/su-kien', [
        'title' => 'Chuyến đi Đà Lạt của hai đứa',
        'event_date' => $today->format('Y-m-d'),
        'theme_tone' => 'sage',
        'is_recurring' => false,
    ])->assertOk();

    // Chạy cron 00:00 (midnight) lần 1 -> gửi đủ Sự kiện (2 email), Cột mốc 100 ngày (2 email), Sinh nhật B (2 email) = 6 email
    $this->artisan('mayhen:send-love-counter-emails', [
        '--slot' => 'midnight',
        '--date' => $today->format('Y-m-d'),
    ])->assertExitCode(0);

    $midnightCountFirst = LoveEmailDispatch::query()
        ->where('love_couple_id', $couple->id)
        ->whereIn('category', [
            LoveEmailDispatch::CATEGORY_EVENT_DAY,
            LoveEmailDispatch::CATEGORY_MILESTONE_DAY,
            LoveEmailDispatch::CATEGORY_BIRTHDAY_DAY,
        ])->count();
    expect($midnightCountFirst)->toBe(6);

    // Chạy lại cron 00:00 lần 2 cùng ngày -> chống gửi trùng tuyệt đối, vẫn đúng 6 bản ghi
    $this->artisan('mayhen:send-love-counter-emails', [
        '--slot' => 'midnight',
        '--date' => $today->format('Y-m-d'),
    ])->assertExitCode(0);

    $midnightCountSecond = LoveEmailDispatch::query()
        ->where('love_couple_id', $couple->id)
        ->whereIn('category', [
            LoveEmailDispatch::CATEGORY_EVENT_DAY,
            LoveEmailDispatch::CATEGORY_MILESTONE_DAY,
            LoveEmailDispatch::CATEGORY_BIRTHDAY_DAY,
        ])->count();
    expect($midnightCountSecond)->toBe(6);

    // Kiểm tra thư hỏi thăm 09:30: cặp đôi đã tạo > 22 ngày trước và hôm nay (ngày khác không có sự kiện) sẽ nhận 1 thư hỏi thăm/người
    $futureNormalDay = $today->addDays(25);
    $couple->created_at = $today->subDays(30);
    $couple->save();

    $this->artisan('mayhen:send-love-counter-emails', [
        '--slot' => 'checkin',
        '--date' => $futureNormalDay->format('Y-m-d'),
        '--force-checkin' => true,
    ])->assertExitCode(0);

    $checkinCount = LoveEmailDispatch::query()
        ->where('love_couple_id', $couple->id)
        ->where('category', LoveEmailDispatch::CATEGORY_WARM_CHECKIN)
        ->count();
    expect($checkinCount)->toBe(2);

    // Tắt nhận thông báo email trong Cài đặt -> lưu thành công
    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/cai-dat', [
        'email_notifications' => [
            'enabled' => false,
            'direct_messages' => false,
            'events_and_milestones' => true,
            'warm_checkins' => false,
        ],
    ])->assertOk()
        ->assertJsonPath('state.couple.email_notifications.enabled', false)
        ->assertJsonPath('state.couple.email_notifications.warm_checkins', false);
});

test('khi huy ket noi toan bo ky niem su kien uoc nguyen tam trang van duoc giu nguyen va khoi phuc day du khi ket noi lai', function (): void {
    Mail::fake();

    $userA = User::factory()->create(['name' => 'Duy Anh', 'email' => 'anh.reunion@example.com', 'role' => 'user']);
    $userB = User::factory()->create(['name' => 'Khánh Linh', 'email' => 'linh.reunion@example.com', 'role' => 'user']);

    // 1. A khởi tạo & mời B, B đồng ý
    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/khoi-tao', [
        'partner_one_name' => 'Duy Anh',
        'partner_two_name' => 'Khánh Linh',
        'start_date' => '2023-02-14',
        'partner_email' => $userB->email,
    ])->assertOk();

    $token1 = LoveCouple::where('partner_one_user_id', $userA->id)->value('invite_token');
    $this->actingAs($userB)->postJson('/dem-ngay-yeu/api/chap-nhan-loi-moi', ['token' => $token1])->assertOk();

    // 2. Hai người tạo kỷ niệm, sự kiện, ước nguyện, tâm trạng & đổi bộ màu
    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/ky-niem', [
        'title' => 'Đà Lạt săn mây đáng nhớ',
        'memory_date' => '2025-11-24',
        'category' => 'trip',
        'content' => 'Sáng sớm trời lạnh 14 độ nhưng thật ấm áp.',
    ])->assertOk();

    $this->actingAs($userB)->postJson('/dem-ngay-yeu/api/su-kien', [
        'title' => 'Kỷ niệm 4 năm yêu nhau',
        'event_date' => now()->addDays(40)->format('Y-m-d'),
        'is_recurring' => true,
        'theme_tone' => 'blush',
    ])->assertOk();

    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/uoc-nguyen', [
        'title' => 'Cùng nhau đón hoàng hôn Phú Quốc',
        'target_label' => 'Mùa hè tới',
    ])->assertOk();

    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/tam-trang', [
        'score' => 5,
        'mood_label' => 'Rất hạnh phúc',
    ])->assertOk();

    $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/cai-dat', [
        'accent_theme' => LoveCouple::THEME_BURGUNDY,
    ])->assertOk();

    // 3. B giận nhau bấm hủy kết nối -> toàn bộ dữ liệu vẫn còn nguyên trong DB của cặp đôi
    $this->actingAs($userB)->postJson('/dem-ngay-yeu/api/huy-ghep-doi')->assertOk();

    $stateAfterUnpair = $this->actingAs($userA)->getJson('/dem-ngay-yeu/api/state')->assertOk();
    $stateAfterUnpair
        ->assertJsonPath('state.couple.invite_status', LoveCouple::STATUS_SOLO)
        ->assertJsonCount(1, 'state.memories')
        ->assertJsonCount(1, 'state.events')
        ->assertJsonCount(1, 'state.wishes');

    // 4. Sau đó B chủ động làm lành, tạo mới và mời ngược lại A -> A đồng ý
    $this->actingAs($userB)->postJson('/dem-ngay-yeu/api/khoi-tao', [
        'partner_one_name' => 'Khánh Linh',
        'partner_two_name' => 'Duy Anh',
        'start_date' => now()->format('Y-m-d'),
        'partner_email' => $userA->email,
    ])->assertOk();

    $token2 = LoveCouple::where('partner_one_user_id', $userB->id)->value('invite_token');
    $reunionResp = $this->actingAs($userA)->postJson('/dem-ngay-yeu/api/chap-nhan-loi-moi', ['token' => $token2])
        ->assertOk();

    // 5. Xác nhận 100% kỷ niệm, sự kiện, ước nguyện, ngày yêu 2023-02-14 & bộ màu burgundy đều còn nguyên vẹn!
    $reunionResp
        ->assertJsonPath('state.couple.invite_status', LoveCouple::STATUS_PAIRED)
        ->assertJsonPath('state.couple.start_date', '2023-02-14')
        ->assertJsonPath('state.couple.accent_theme', LoveCouple::THEME_BURGUNDY)
        ->assertJsonCount(1, 'state.memories')
        ->assertJsonPath('state.memories.0.title', 'Đà Lạt săn mây đáng nhớ')
        ->assertJsonCount(1, 'state.events')
        ->assertJsonCount(1, 'state.wishes');
});
