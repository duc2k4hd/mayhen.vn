<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use App\Services\AuditLogger;
use App\Services\InvitationLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'slug' => 'test-lifecycle-template',
        'name' => 'Test Lifecycle Template',
        'category' => 'classic',
        'thumbnail_url' => '/assets/sample.jpg',
        'is_active' => true,
        'current_version' => '1.0.0',
        'release_status' => 'stable',
        'rollout_percentage' => 100,
    ]);

    $this->plan = Plan::create([
        'slug' => 'plus',
        'name' => 'Hạnh Phúc (Plus)',
        'price' => 149000,
        'duration_days' => 180,
        'max_invitations' => 1,
        'is_active' => true,
    ]);
});

test('it calculates healthy lifecycle state for active invitation with more than 14 days', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Minh Nhật',
        'bride_name' => 'Khánh Vy',
        'wedding_date' => now()->addMonths(2),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'minh-nhat-khanh-vy-healthy',
        'title' => 'Thiệp cưới Minh Nhật & Khánh Vy',
        'is_published' => true,
        'expires_at' => now()->addDays(45),
    ]);

    $service = app(InvitationLifecycleService::class);
    $status = $service->getLifecycleStatus($invitation);

    expect($status['status'])->toBe(InvitationLifecycleService::STATUS_HEALTHY);
    expect($status['days_remaining'])->toBe(45);
    expect($status['is_accessible'])->toBeTrue();
    expect($status['badge_class'])->toBe('mayhen_badge--success');
});

test('it calculates expiring soon state when days remaining are between 4 and 14 days', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Đức Trí',
        'bride_name' => 'Ngọc Mai',
        'wedding_date' => now()->addMonths(1),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'duc-tri-ngoc-mai-soon',
        'title' => 'Thiệp cưới Đức Trí & Ngọc Mai',
        'is_published' => true,
        'expires_at' => now()->addDays(10),
    ]);

    $service = app(InvitationLifecycleService::class);
    $status = $service->getLifecycleStatus($invitation);

    expect($status['status'])->toBe(InvitationLifecycleService::STATUS_EXPIRING_SOON);
    expect($status['badge_class'])->toBe('mayhen_badge--warning');
});

test('it calculates critical state when 3 days or fewer remaining', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Quốc Bảo',
        'bride_name' => 'Thanh Thảo',
        'wedding_date' => now()->addDays(10),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'quoc-bao-thanh-thao-critical',
        'title' => 'Thiệp cưới Quốc Bảo & Thanh Thảo',
        'is_published' => true,
        'expires_at' => now()->addDays(2),
    ]);

    $service = app(InvitationLifecycleService::class);
    $status = $service->getLifecycleStatus($invitation);

    expect($status['status'])->toBe(InvitationLifecycleService::STATUS_CRITICAL);
    expect($status['badge_class'])->toBe('mayhen_badge--danger');
});

test('it calculates grace period state when expired within 7 days', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Thành Nam',
        'bride_name' => 'Hương Giang',
        'wedding_date' => now()->subDays(5),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'thanh-nam-huong-giang-grace',
        'title' => 'Thiệp cưới Thành Nam & Hương Giang',
        'is_published' => true,
        'expires_at' => now()->subDays(3),
    ]);

    $service = app(InvitationLifecycleService::class);
    $status = $service->getLifecycleStatus($invitation);

    expect($status['status'])->toBe(InvitationLifecycleService::STATUS_GRACE_PERIOD);
    expect($status['is_accessible'])->toBeTrue(); // Vẫn hiển thị cho khách xem trong 7 ngày ân hạn
    expect($status['grace_days_remaining'])->toBe(4);
});

test('it calculates expired state when past 7 days grace period', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Hải Đăng',
        'bride_name' => 'Yến Nhi',
        'wedding_date' => now()->subMonths(1),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'hai-dang-yen-nhi-expired',
        'title' => 'Thiệp cưới Hải Đăng & Yến Nhi',
        'is_published' => true,
        'expires_at' => now()->subDays(12),
    ]);

    $service = app(InvitationLifecycleService::class);
    $status = $service->getLifecycleStatus($invitation);

    expect($status['status'])->toBe(InvitationLifecycleService::STATUS_EXPIRED);
    expect($status['is_accessible'])->toBeFalse();
});

test('it runs artisan check-expiry command successfully and logs audit log', function () {
    $this->artisan('invitation:check-expiry --dry-run')
        ->assertSuccessful();

    $this->artisan('invitation:check-expiry')
        ->assertSuccessful();

    $logs = AuditLogger::getRecentLogs(10, 'INVITATION_EXPIRY_SCAN');
    expect($logs)->not->toBeEmpty();
});

test('it allows owner to fetch lifecycle info and renewal plans via api', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Anh Dũng',
        'bride_name' => 'Kim Ngân',
        'wedding_date' => now()->addMonth(),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'anh-dung-kim-ngan',
        'title' => 'Thiệp cưới Anh Dũng & Kim Ngân',
        'is_published' => true,
        'expires_at' => now()->addDays(5),
    ]);

    $response = $this->actingAs($user)->getJson(route('account.invitations.lifecycle', $invitation->id));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'invitation_id' => $invitation->id,
            'slug' => 'anh-dung-kim-ngan',
        ])
        ->assertJsonStructure([
            'success',
            'invitation_id',
            'lifecycle' => [
                'status',
                'status_label',
                'days_remaining',
                'expires_at_formatted',
                'renewal_options',
            ],
        ]);
});

test('it allows owner to initiate renewal and returns checkout url with invitation link', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Bảo Long',
        'bride_name' => 'Thùy Chi',
        'wedding_date' => now()->addMonth(),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'bao-long-thuy-chi',
        'title' => 'Thiệp cưới Bảo Long & Thùy Chi',
        'is_published' => true,
        'expires_at' => now()->addDays(3),
    ]);

    $response = $this->actingAs($user)->postJson(route('account.invitations.renew', $invitation->id), [
        'plan_id' => $this->plan->id,
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'plan_name' => $this->plan->name,
        ]);

    $data = $response->json();
    expect($data['checkout_url'])->toContain('/thanh-toan/plus');
    expect($data['checkout_url'])->toContain("invitation_id={$invitation->id}");
});

test('it prevents non-owner from accessing renewal api', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    $wedding = Wedding::create([
        'user_id' => $owner->id,
        'groom_name' => 'Gia Hưng',
        'bride_name' => 'Mỹ Duyên',
        'wedding_date' => now()->addMonth(),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'gia-hung-my-duyen',
        'title' => 'Thiệp cưới Gia Hưng & Mỹ Duyên',
        'is_published' => true,
        'expires_at' => now()->addDays(10),
    ]);

    $this->actingAs($stranger)->getJson(route('account.invitations.lifecycle', $invitation->id))
        ->assertForbidden();

    $this->actingAs($stranger)->postJson(route('account.invitations.renew', $invitation->id), [
        'plan_id' => $this->plan->id,
    ])->assertForbidden();
});

test('it extends invitation duration accurately and logs audit log', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Tuấn Anh',
        'bride_name' => 'Hà My',
        'wedding_date' => now()->addMonth(),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'tuan-anh-ha-my',
        'title' => 'Thiệp cưới Tuấn Anh & Hà My',
        'is_published' => true,
        'expires_at' => now()->addDays(10),
    ]);

    $service = app(InvitationLifecycleService::class);
    $service->extendDuration($invitation, 180, 'Thanh toán gia hạn gói Plus');

    $invitation->refresh();
    // 10 ngày còn lại + 180 ngày mới = 190 ngày
    $diffDays = (int) now()->diffInDays($invitation->expires_at, false);
    expect($diffDays)->toBeGreaterThanOrEqual(189);

    $logs = AuditLogger::getRecentLogs(10, 'INVITATION_RENEWED');
    expect($logs)->not->toBeEmpty();
});
