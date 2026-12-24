<?php

use App\Http\Controllers\Client\GoogleAuthController;
use App\Models\FamilyTree;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Partner;
use App\Models\User;
use App\Models\Wedding;
use App\Services\CloudflareR2StorageService;
use App\Services\GuestTableFinderService;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\NineRouterProviderAdapter;
use App\Services\OutboundWebhookService;
use App\Services\SupportImpersonationService;
use App\Services\VenueWelcomeKioskService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('P0-1: chặn impersonate tài khoản admin hoặc staff', function () {
    $adminActor = User::factory()->create(['role' => 'admin']);
    $staffTarget = User::factory()->create(['role' => 'support']);

    $service = app(SupportImpersonationService::class);

    expect(fn () => $service->startImpersonation($adminActor, $staffTarget, 'Kiểm tra bảo mật'))
        ->toThrow(Exception::class);
});

test('P0-2: upload file độc hại .php qua CloudflareR2StorageService bị ép đổi sang phần mở rộng an toàn và tồn tại .htaccess', function () {
    Storage::fake('public');
    config(['filesystems.r2_enabled' => false]);

    $service = app(CloudflareR2StorageService::class);
    $fakeImageWithPhpName = UploadedFile::fake()->image('shell.png', 100, 100);
    $uploaded = $service->upload($fakeImageWithPhpName, 'test_uploads', 'evil_shell.php');
    $path = is_array($uploaded) ? (string) ($uploaded['path'] ?? $uploaded['url'] ?? '') : (string) $uploaded;

    expect($path)->not->toEndWith('.php');
    expect($path)->toContain('.png');
    expect(file_exists(public_path('storage/.htaccess')))->toBeTrue();
});

test('P0-3: OutboundWebhookService chặn triệt để URL nội bộ SSRF và cho phép HTTPS công cộng', function () {
    expect(OutboundWebhookService::isSafePublicWebhookUrl('http://127.0.0.1/admin'))->toBeFalse();
    expect(OutboundWebhookService::isSafePublicWebhookUrl('http://169.254.169.254/latest/meta-data/'))->toBeFalse();
    expect(OutboundWebhookService::isSafePublicWebhookUrl('http://10.0.0.1:8080/internal'))->toBeFalse();
    expect(OutboundWebhookService::isSafePublicWebhookUrl('http://localhost:8000/test'))->toBeFalse();
    expect(OutboundWebhookService::isSafePublicWebhookUrl('file:///etc/passwd'))->toBeFalse();
    expect(OutboundWebhookService::isSafePublicWebhookUrl('https://user:pass@example.com/hook'))->toBeFalse();
    expect(OutboundWebhookService::isSafePublicWebhookUrl('https://example.com/webhook-receiver'))->toBeTrue();
});

test('P0-4: NineRouterProviderAdapter khóa cứng khi cạn ngân sách token ngày và Calendar AI yêu cầu đăng nhập', function () {
    Http::fake();
    config([
        'services.ninerouter.enabled' => true,
        'services.ninerouter.base_url' => 'https://ninerouter.test/v1',
        'services.ninerouter.model' => 'test-model',
    ]);

    $governance = Mockery::mock(AiGovernanceService::class);
    $governance->shouldReceive('getToolRequestTimeout')->andReturn(60);
    $governance->shouldReceive('getPolicy')->andReturn([
        'ninerouter_base_url' => 'https://ninerouter.test/v1',
        'ninerouter_api_key' => 'test-key',
        'draft_model' => 'test-model',
    ]);
    $governance->shouldReceive('hasRemainingDailyTokenBudget')->once()->andReturn(false);

    $adapter = new NineRouterProviderAdapter($governance);
    $result = $adapter->completeChat([['role' => 'user', 'content' => 'Xin chào']]);

    expect($result['ok'])->toBeFalse();
    expect($result['status'])->toBe('daily_token_budget_exhausted');
    Http::assertNothingSent();

    // Calendar AI bắt buộc đăng nhập
    $this->postJson(route('calendar.api.ask_ai'), [
        'date' => '2026-05-01',
        'question' => 'Ngày này có tốt không?',
    ])->assertStatus(401);
});

test('P0-5: TinoPay webhook không bị chặn lỗi CSRF 419', function () {
    $res = $this->postJson('/api/payments/tinopay/webhook', [
        'description' => 'MH999999',
        'amount' => 100000,
    ]);

    expect($res->status())->not->toBe(419);
});

test('P1-3: API phân quyền gia phả không rò rỉ SĐT người dùng và ẩn tài khoản quản trị', function () {
    $owner = User::factory()->create(['role' => 'client', 'current_plan_slug' => 'pro']);
    $member = User::factory()->create([
        'role' => 'client',
        'email' => 'member.pii@mayhen.test',
        'phone' => '0988777666',
    ]);
    $admin = User::factory()->create([
        'role' => 'admin',
        'email' => 'admin.secret@mayhen.test',
        'phone' => '0900000001',
    ]);

    $tree = FamilyTree::create([
        'user_id' => $owner->id,
        'slug' => 'gia-pha-audit-pii',
        'title' => 'Gia Phả Audit PII',
        'template_style' => 'hoang-kim-tu-duong',
        'layout_mode' => 'vertical',
        'visibility' => 'private',
        'is_published' => true,
        'members_json' => [['id' => 'm1', 'name' => 'Cụ Tổ', 'generation' => 1]],
    ]);

    // Không trả về phone trong checkCollaboratorEmail
    $checkRes = $this->actingAs($owner)
        ->postJson(route('family_tree.collaborators.check_email', $tree->slug), [
            'email' => $member->email,
        ])
        ->assertOk()
        ->assertJsonPath('exists', true)
        ->assertJsonMissing(['phone' => '0988777666']);

    expect($checkRes->json('user'))->not->toHaveKey('phone');

    // Ẩn tài khoản admin
    $this->actingAs($owner)
        ->postJson(route('family_tree.collaborators.check_email', $tree->slug), [
            'email' => $admin->email,
        ])
        ->assertOk()
        ->assertJsonPath('exists', false)
        ->assertJsonPath('can_add', false);

    // Khi thêm mà chủ cây không nhập SĐT -> không tự copy SĐT từ hồ sơ user
    $this->actingAs($owner)
        ->postJson(route('family_tree.collaborators.store', $tree->slug), [
            'email' => $member->email,
            'permission' => 'view',
        ])
        ->assertOk()
        ->assertJsonPath('collaborator.phone', '');

    // Khi chủ cây nhập chính email của mình -> nhận diện is_owner và bỏ qua nhẹ nhàng không báo lỗi 422
    $this->actingAs($owner)
        ->postJson(route('family_tree.collaborators.check_email', $tree->slug), [
            'email' => $owner->email,
        ])
        ->assertOk()
        ->assertJsonPath('is_owner', true)
        ->assertJsonPath('can_add', false);

    $this->actingAs($owner)
        ->postJson(route('family_tree.collaborators.store', $tree->slug), [
            'email' => $owner->email,
            'permission' => 'edit',
        ])
        ->assertOk()
        ->assertJsonPath('skipped_owner', true);

    expect($tree->collaborators()->where('user_id', $owner->id)->exists())->toBeFalse();
});

test('P1-5: TableFinder chặn wildcard %% và Kiosk mặc định tắt & không lộ PIN', function () {
    $owner = User::factory()->create(['role' => 'client']);
    $template = InvitationTemplate::first() ?? InvitationTemplate::create([
        'name' => 'Test Template',
        'slug' => 'test-template-sec',
        'category' => 'modern',
        'thumbnail_url' => '/assets/templates/celestial.jpg',
        'is_active' => true,
    ]);
    $wedding = Wedding::create([
        'user_id' => $owner->id,
        'groom_name' => 'Minh',
        'bride_name' => 'Lan',
        'wedding_date' => now()->addDays(15),
    ]);
    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'owner_user_id' => $owner->id,
        'template_id' => $template->id,
        'slug' => 'thiep-audit-kiosk-table',
        'title' => 'Thiệp Audit',
        'is_published' => true,
        'custom_config' => [
            'table_finder' => ['is_enabled' => true, 'allow_search_by_phone' => true],
        ],
    ]);

    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Nguyễn Văn Khách',
        'phone' => '0912345678',
        'table_name' => 'Bàn 01',
    ]);

    // Wildcard %% bị chặn, không trả về toàn bộ khách
    $tableFinder = app(GuestTableFinderService::class);
    $wildcardResult = $tableFinder->searchSeatingByKeyword($invitation, '%%');
    expect($wildcardResult['found'])->toBeFalse();
    expect($wildcardResult['results'])->toBeEmpty();

    // Kiosk mặc định tắt & không lộ access_pin trong initData
    $kioskService = app(VenueWelcomeKioskService::class);
    expect($kioskService->getConfig($invitation)['enabled'])->toBeFalse();
    $initData = $kioskService->getKioskInitData($invitation);
    expect($initData['config'])->not->toHaveKey('access_pin');
});

test('P1-8: Partner không thể cấp lại mã bàn giao sau khi cặp đôi đã tiếp nhận thiệp', function () {
    $partnerUser = User::factory()->create(['role' => 'partner']);
    $clientUser = User::factory()->create(['role' => 'client']);
    $partner = Partner::create([
        'user_id' => $partnerUser->id,
        'business_name' => 'Studio Audit',
        'slug' => 'studio-audit',
        'partner_code' => 'STDAUDIT',
        'phone' => '0912345678',
        'email' => $partnerUser->email,
        'status' => 'active',
    ]);

    $wedding = Wedding::create([
        'user_id' => $clientUser->id,
        'partner_id' => $partner->id,
        'groom_name' => 'An',
        'bride_name' => 'Bình',
        'wedding_date' => now()->addDays(20),
        'extra_data' => ['handover_claimed_at' => now()->toIso8601String()],
    ]);

    $this->actingAs($partnerUser)
        ->post(route('partner.weddings.regenerate', $wedding->id))
        ->assertSessionHas('error');

    expect($wedding->fresh()->handover_code)->toBeNull();
});

test('P2: GoogleAuthController::resolveSafeRedirect chặn Open Redirect qua backslash và domain lạ', function () {
    $controller = app(GoogleAuthController::class);
    $method = new ReflectionMethod($controller, 'resolveSafeRedirect');
    $method->setAccessible(true);

    $default = '/tai-khoan';
    expect($method->invoke($controller, 'https://evil.com/phish', $default))->toBe($default);
    expect($method->invoke($controller, '//evil.com/phish', $default))->toBe($default);
    expect($method->invoke($controller, '/\\evil.com/phish', $default))->toBe($default);
    expect($method->invoke($controller, 'javascript:alert(1)', $default))->toBe($default);
    expect($method->invoke($controller, '/tai-khoan/thiep?tab=1', $default))->toBe('/tai-khoan/thiep?tab=1');
});
