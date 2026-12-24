<?php

use App\Models\EventInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function sampleEventPayload(array $overrides = []): array
{
    return array_merge([
        'template_slug' => 'day-thang-hoang-gia-nhi',
        'title' => 'Tiệc Thôi Nôi Bé Bơ',
        'event_badge' => 'TIỆC MỪNG THÔI NÔI TRÒN 1 TUỔI',
        'host_name' => 'Gia đình Minh Tuấn & Thu Hà',
        'sub_host_name' => 'Bé Minh Khôi • Bé Bơ',
        'invitation_message' => 'Trân trọng kính mời gia đình tới chung vui cùng bé.',
        'event_date' => '2026-12-25',
        'party_time' => '18:00',
        'venue_name' => 'Nhà hàng Sen Tây Hồ',
        'venue_address' => '614 Lạc Long Quân, Tây Hồ, Hà Nội',
        'color_palette' => 'ruby',
        'envelope_color' => 'crimson-red',
        'envelope_liner' => 'gold-foil',
        'card_border' => 'gold-double',
        'artwork_motif' => 'baby-cradle',
        'backdrop' => 'silk-cream',
        'font_style' => 'serif',
        'show_datetime_venue' => true,
        'enable_rsvp' => true,
        'enable_gift_qr' => false,
    ], $overrides);
}

test('khach chua dang nhap tao thu duoc, khong xuat link duoc, dang nhap xong quay lai du du lieu', function () {
    $this->get(route('event_invitations.studio', 'day-thang-hoang-gia-nhi'))
        ->assertOk()
        ->assertSee('DÙNG THỬ (Chưa xuất link)');

    // 1. Lưu nháp khi chưa đăng nhập -> lưu DB & trả login_url quay lại đúng bản nháp
    $saveRes = $this->postJson(route('event_invitations.save_draft'), sampleEventPayload([
        'host_name' => 'Gia đình Khách Chưa Đăng Nhập',
        'invitation_message' => 'Lời mời riêng biệt không được mất sau khi đăng nhập.',
    ]));

    $saveRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('requires_login', true);

    $draftId = (int) $saveRes->json('draft_id');
    expect($draftId)->toBeGreaterThan(0);
    expect($saveRes->json('login_url'))->toContain('redirect=');

    $draft = EventInvitation::findOrFail($draftId);
    expect($draft->user_id)->toBeNull()
        ->and($draft->status)->toBe('draft');

    // 2. Bấm Xuất bản khi chưa đăng nhập -> 401 UNAUTHENTICATED, không publish được link
    $pubRes = $this->postJson(route('event_invitations.publish'), sampleEventPayload([
        'draft_id' => $draftId,
        'host_name' => 'Gia đình Khách Chưa Đăng Nhập',
        'invitation_message' => 'Lời mời riêng biệt không được mất sau khi đăng nhập.',
    ]));

    $pubRes->assertStatus(401)
        ->assertJsonPath('code', 'UNAUTHENTICATED')
        ->assertJsonPath('draft_id', $draftId);

    $draft->refresh();
    expect($draft->isPublished())->toBeFalse();

    $draftReturnUrl = (string) $pubRes->json('draft_url');
    expect($draftReturnUrl)->toContain("draft={$draftId}")
        ->and($draftReturnUrl)->toContain('intent=publish');

    // 3. Khách đăng nhập bằng email với redirect về bản nháp -> tự gán chủ sở hữu & back về đủ dữ liệu
    $user = User::factory()->create([
        'email' => 'khach-su-kien@example.com',
        'password' => Hash::make('MatKhau123@'),
        'current_plan_slug' => 'premium',
    ]);

    $loginRes = $this->post(route('login'), [
        'email' => 'khach-su-kien@example.com',
        'password' => 'MatKhau123@',
        'redirect' => $draftReturnUrl,
    ]);

    $loginRes->assertRedirect($draftReturnUrl);

    $draft->refresh();
    expect((int) $draft->user_id)->toBe($user->id);

    // Mở lại Studio theo URL redirect -> thấy 100% dữ liệu đã nhập
    $this->get($draftReturnUrl)
        ->assertOk()
        ->assertSee('Gia đình Khách Chưa Đăng Nhập')
        ->assertSee('Lời mời riêng biệt không được mất sau khi đăng nhập.');
});

test('tai khoan free guest@mayhen.vn khong duoc xuat ban link thiep su kien', function () {
    $freeUser = User::factory()->create([
        'email' => 'guest@mayhen.vn',
        'current_plan_slug' => 'free',
    ]);

    $res = $this->actingAs($freeUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload());

    $res->assertStatus(403)
        ->assertJsonPath('code', 'FREE_PLAN_RESTRICTED');

    expect(EventInvitation::where('user_id', $freeUser->id)->published()->count())->toBe(0);
});

test('tai khoan premium duoc xuat ban dung 1 thiep, sua lai thiep da xuat ban khong ton quota, thiep thu 2 bi chan', function () {
    $premiumUser = User::factory()->create([
        'current_plan_slug' => 'premium',
    ]);

    // Xuất bản thiệp #1 -> thành công
    $first = $this->actingAs($premiumUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => 'Thiệp Premium 1']));

    $first->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('is_update_existing', false)
        ->assertJsonPath('quota.used_total', 1)
        ->assertJsonPath('quota.max_total', 1);

    $firstId = (int) $first->json('draft_id');

    // Cập nhật lại chính thiệp #1 -> vẫn OK, không tính thêm lượt
    $updateFirst = $this->actingAs($premiumUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload([
            'draft_id' => $firstId,
            'host_name' => 'Thiệp Premium 1 Đã Chỉnh Sửa',
        ]));

    $updateFirst->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('is_update_existing', true)
        ->assertJsonPath('quota.used_total', 1);

    // Xuất bản thiệp #2 mới -> bị chặn 403, gợi ý nâng cấp Plus
    $second = $this->actingAs($premiumUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => 'Thiệp Premium 2']));

    $second->assertStatus(403)
        ->assertJsonPath('code', 'EVENT_QUOTA_TOTAL_EXCEEDED')
        ->assertJsonPath('upgrade_plan', 'plus');

    expect(EventInvitation::where('user_id', $premiumUser->id)->published()->count())->toBe(1);
});

test('tai khoan plus duoc xuat ban toi da 10 thiep, thiep 11 bi chan, het han tu ha ve premium', function () {
    $plusUser = User::factory()->create([
        'current_plan_slug' => 'plus',
        'plan_started_at' => now()->subDays(5),
        'plan_expires_at' => now()->addMonths(5),
    ]);

    // Tạo sẵn 9 thiệp đã xuất bản
    for ($i = 1; $i <= 9; $i++) {
        EventInvitation::create([
            'user_id' => $plusUser->id,
            'template_slug' => 'day-thang-hoang-gia-nhi',
            'category_slug' => 'day-thang-thoi-noi',
            'slug' => "plus-event-{$i}",
            'title' => "Thiệp Plus {$i}",
            'host_name' => "Chủ tiệc {$i}",
            'status' => 'published',
            'published_at' => now()->subDays(2),
        ]);
    }

    // Thiệp #10 -> thành công
    $tenth = $this->actingAs($plusUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => 'Thiệp Plus 10']));

    $tenth->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('quota.used_total', 10)
        ->assertJsonPath('quota.max_total', 10);

    // Thiệp #11 -> bị chặn 403, gợi ý nâng cấp Pro
    $eleventh = $this->actingAs($plusUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => 'Thiệp Plus 11']));

    $eleventh->assertStatus(403)
        ->assertJsonPath('code', 'EVENT_QUOTA_TOTAL_EXCEEDED')
        ->assertJsonPath('upgrade_plan', 'pro');

    // Gói Plus hết hạn -> tự động hạ về Premium (giới hạn 1 thiệp)
    $expiredPlusUser = User::factory()->create([
        'current_plan_slug' => 'plus',
        'plan_started_at' => now()->subMonths(7),
        'plan_expires_at' => now()->subDay(),
    ]);

    EventInvitation::create([
        'user_id' => $expiredPlusUser->id,
        'template_slug' => 'day-thang-hoang-gia-nhi',
        'category_slug' => 'day-thang-thoi-noi',
        'slug' => 'expired-plus-first',
        'title' => 'Thiệp cũ 1',
        'host_name' => 'Chủ tiệc cũ',
        'status' => 'published',
        'published_at' => now()->subDays(10),
    ]);

    $this->actingAs($expiredPlusUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => 'Thiệp sau khi hết hạn Plus']))
        ->assertStatus(403)
        ->assertJsonPath('code', 'EVENT_QUOTA_TOTAL_EXCEEDED')
        ->assertJsonPath('quota.plan_slug', 'premium')
        ->assertJsonPath('quota.max_total', 1);
});

test('tai khoan pro khong gioi han tong den khi het han nhung toi da 5 thiep moi ngay', function () {
    $proUser = User::factory()->create([
        'current_plan_slug' => 'pro',
        'plan_started_at' => now()->subDays(10),
        'plan_expires_at' => now()->addMonths(11),
    ]);

    // Tạo sẵn 12 thiệp đã xuất bản từ các ngày trước (vượt mốc 10 của Plus) -> KHÔNG cản hôm nay
    for ($i = 1; $i <= 12; $i++) {
        EventInvitation::create([
            'user_id' => $proUser->id,
            'template_slug' => 'day-thang-hoang-gia-nhi',
            'category_slug' => 'day-thang-thoi-noi',
            'slug' => "pro-old-{$i}",
            'title' => "Thiệp Pro cũ {$i}",
            'host_name' => "Chủ tiệc {$i}",
            'status' => 'published',
            'published_at' => now()->subDays(2),
        ]);
    }

    // Xuất bản 5 thiệp mới trong hôm nay -> đều thành công
    $lastPublishedId = null;
    for ($i = 1; $i <= 5; $i++) {
        $res = $this->actingAs($proUser)
            ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => "Thiệp Pro hôm nay {$i}"]));

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('quota.is_unlimited_total', true)
            ->assertJsonPath('quota.used_today', $i)
            ->assertJsonPath('quota.max_per_day', 5);

        $lastPublishedId = (int) $res->json('draft_id');
    }

    expect(EventInvitation::where('user_id', $proUser->id)->published()->count())->toBe(17);

    // Thiệp thứ 6 trong cùng ngày -> bị chặn 403 EVENT_QUOTA_DAILY_EXCEEDED
    $sixthToday = $this->actingAs($proUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => 'Thiệp Pro thứ 6 hôm nay']));

    $sixthToday->assertStatus(403)
        ->assertJsonPath('code', 'EVENT_QUOTA_DAILY_EXCEEDED')
        ->assertJsonPath('upgrade_plan', null);

    // Chỉnh sửa lại chính thiệp đã xuất bản trong ngày -> vẫn cho phép (không tính thêm lượt ngày)
    $this->actingAs($proUser)
        ->postJson(route('event_invitations.publish'), sampleEventPayload([
            'draft_id' => $lastPublishedId,
            'host_name' => 'Thiệp Pro hôm nay 5 Đã Sửa',
        ]))
        ->assertOk()
        ->assertJsonPath('is_update_existing', true);

    // Khi Pro hết hạn -> tự động hạ về Premium và bị chặn vì đã vượt 1 thiệp
    $proUser->forceFill(['plan_expires_at' => now()->subMinute()])->save();

    $this->actingAs($proUser->fresh())
        ->postJson(route('event_invitations.publish'), sampleEventPayload(['host_name' => 'Thiệp sau khi hết hạn Pro']))
        ->assertStatus(403)
        ->assertJsonPath('code', 'EVENT_QUOTA_TOTAL_EXCEEDED')
        ->assertJsonPath('quota.plan_slug', 'premium');
});
