<?php

use App\Http\Controllers\Client\InvitationEditorController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\TemplateController;
use App\Models\InvitationTemplate;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\MayHenInitialSeeder;

beforeEach(function () {
    PageController::clearMemoization();
    TemplateController::clearMemoization();
    InvitationEditorController::clearMemoization();
});

test('pricing page displays all 4 plans in order: Free 0đ, Premium 0đ, Plus 99k, Pro 199k', function () {
    $this->seed(MayHenInitialSeeder::class);

    $response = $this->get(route('pricing'));
    $response->assertOk();
    $response->assertSeeInOrder([
        'Trải Nghiệm (Free)',
        'Thành Viên (Premium)',
        'Hạnh Phúc (Plus)',
        'Trọn Vẹn (Wedding Pro)',
    ]);
    $response->assertSee('0đ');
    $response->assertSee('99.000đ');
    $response->assertSee('199.000đ');

    expect(Plan::where('slug', 'free')->value('price'))->toBe(0)
        ->and(Plan::where('slug', 'premium')->value('price'))->toBe(0)
        ->and(Plan::where('slug', 'plus')->value('price'))->toBe(99000)
        ->and(Plan::where('slug', 'pro')->value('price'))->toBe(199000);
});

test('guest can create invitation with free template without logging in, but must log in for premium, plus and pro templates', function () {
    $freeTpl = InvitationTemplate::create([
        'slug' => 'mau-free-test',
        'name' => 'Mẫu Free Test',
        'category' => 'minimal',
        'thumbnail_url' => '/assets/client/images/template-placeholder.webp',
        'demo_url' => '/xem-thu/mau-free-test',
        'default_config' => ['tier' => 'free'],
        'is_active' => true,
    ]);

    $premiumTpl = InvitationTemplate::create([
        'slug' => 'mau-premium-test',
        'name' => 'Mẫu Premium Test',
        'category' => 'modern',
        'thumbnail_url' => '/assets/client/images/template-placeholder.webp',
        'demo_url' => '/xem-thu/mau-premium-test',
        'default_config' => ['tier' => 'premium'],
        'is_active' => true,
    ]);

    $plusTpl = InvitationTemplate::create([
        'slug' => 'mau-plus-test',
        'name' => 'Mẫu Plus Test',
        'category' => 'floral',
        'thumbnail_url' => '/assets/client/images/template-placeholder.webp',
        'demo_url' => '/xem-thu/mau-plus-test',
        'default_config' => ['tier' => 'plus'],
        'is_active' => true,
    ]);

    $proTpl = InvitationTemplate::create([
        'slug' => 'mau-pro-test',
        'name' => 'Mẫu Pro Test',
        'category' => 'luxury',
        'thumbnail_url' => '/assets/client/images/template-placeholder.webp',
        'demo_url' => '/xem-thu/mau-pro-test',
        'default_config' => ['tier' => 'pro'],
        'is_active' => true,
    ]);

    // 1. Khách vãng lai mở và tạo thiệp với mẫu Free thành công
    $this->get(route('invitation.create', ['template' => $freeTpl->slug]))->assertOk();
    $this->postJson(route('invitation.store'), [
        'template_id' => $freeTpl->id,
        'groom_name' => 'Nguyễn Minh Anh',
        'bride_name' => 'Trần Thảo Vy',
        'wedding_date' => now()->addMonth()->toDateString(),
    ])->assertOk()->assertJsonPath('success', true);

    // 2. Khách vãng lai mở hoặc tạo mẫu Premium / Plus / Pro bị chặn & chuyển hướng đăng nhập
    foreach ([$premiumTpl, $plusTpl, $proTpl] as $restrictedTpl) {
        $this->get(route('invitation.create', ['template' => $restrictedTpl->slug]))
            ->assertRedirect(route('login', ['redirect' => route('invitation.create', ['template' => $restrictedTpl->slug])]));

        $this->postJson(route('invitation.store'), [
            'template_id' => $restrictedTpl->id,
            'groom_name' => 'Nguyễn Minh Anh',
            'bride_name' => 'Trần Thảo Vy',
        ])->assertStatus(403);
    }

    // 3. Người dùng đã đăng nhập có thể mở Studio & lưu nháp cho cả Premium, Plus và Pro
    $user = User::factory()->create();
    foreach ([$premiumTpl, $plusTpl, $proTpl] as $memberTpl) {
        $this->actingAs($user)
            ->get(route('invitation.create', ['template' => $memberTpl->slug]))
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('invitation.store'), [
                'template_id' => $memberTpl->id,
                'groom_name' => 'Nguyễn Minh Anh',
                'bride_name' => 'Trần Thảo Vy',
                'wedding_date' => now()->addMonth()->toDateString(),
            ])->assertOk()->assertJsonPath('success', true);
    }
});

test('template catalog filters premium tier accurately and admin accepts premium tier', function () {
    $freeTpl = InvitationTemplate::create([
        'slug' => 'catalog-free-tpl',
        'name' => 'Mẫu Catalog Free',
        'category' => 'minimal',
        'thumbnail_url' => '/assets/client/images/template-placeholder.webp',
        'demo_url' => '/xem-thu/catalog-free-tpl',
        'default_config' => ['tier' => 'free'],
        'is_active' => true,
    ]);

    $premiumTpl = InvitationTemplate::create([
        'slug' => 'catalog-premium-tpl',
        'name' => 'Mẫu Catalog Premium',
        'category' => 'modern',
        'thumbnail_url' => '/assets/client/images/template-placeholder.webp',
        'demo_url' => '/xem-thu/catalog-premium-tpl',
        'default_config' => ['tier' => 'premium'],
        'is_active' => true,
    ]);

    $res = $this->get(route('templates.index', ['tier' => 'premium']));
    $res->assertOk();
    $res->assertSee('Mẫu Catalog Premium');
    $res->assertDontSee('Mẫu Catalog Free');

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.templates.store'), [
        'name' => 'Mẫu Mới Gói Premium',
        'slug' => 'mau-moi-goi-premium',
        'category' => 'modern',
        'tier' => 'premium',
        'is_active' => '1',
    ])->assertRedirect();

    $created = InvitationTemplate::where('slug', 'mau-moi-goi-premium')->firstOrFail();
    expect($created->tier)->toBe('premium')
        ->and($created->tier_label)->toBe('Gói Premium');
});
