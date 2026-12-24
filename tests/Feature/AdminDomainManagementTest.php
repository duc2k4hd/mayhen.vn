<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingDomain;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSuperAdminDomainUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createCustomerDomainUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

function createSampleWeddingDomain(array $attributes = []): WeddingDomain
{
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Minh Đức',
        'bride_name' => 'Lan Chi',
        'wedding_date' => now()->addDays(60),
    ]);

    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'sample-theme-domain'],
        [
            'name' => 'Celestial Gold',
            'category' => 'classic',
            'thumbnail_url' => '/images/sample-thumb.jpg',
            'is_active' => true,
        ]
    );

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'minh-duc-lan-chi-'.uniqid(),
        'status' => 'published',
    ]);

    return WeddingDomain::create(array_merge([
        'wedding_id' => $wedding->id,
        'invitation_id' => $invitation->id,
        'subdomain' => 'sub-'.uniqid(),
        'custom_domain' => 'minhduc-lanchi.wedding',
        'cname_target' => 'cname.mayhen.vn',
        'status' => 'pending',
        'ssl_status' => 'pending',
    ], $attributes));
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.settings.domains.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập quản trị tên miền', function () {
    $customer = createCustomerDomainUser();

    $response = $this->actingAs($customer)->get(route('admin.settings.domains.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình quản trị tên miền và thấy các thẻ kpi', function () {
    $admin = createSuperAdminDomainUser();
    createSampleWeddingDomain();

    $response = $this->actingAs($admin)->get(route('admin.settings.domains.index'));

    $response->assertOk();
    $response->assertSee('Quản Trị Tên Miền Riêng & Định Tuyến Liên Kết Thiệp Cưới', false);
    $response->assertSee('Tên Miền Riêng (Custom)');
    $response->assertSee('Subdomain Mây Hẹn');
    $response->assertSee('Đang Hoạt Động (SSL Active)');
    $response->assertSee('Chờ Xác Minh DNS');
});

test('super admin có thể lọc tên miền theo trạng thái active', function () {
    $admin = createSuperAdminDomainUser();

    $active = createSampleWeddingDomain([
        'custom_domain' => 'active-domain.wedding',
        'status' => 'active',
        'ssl_status' => 'active',
    ]);

    $pending = createSampleWeddingDomain([
        'custom_domain' => 'pending-domain.wedding',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.settings.domains.index', ['status' => 'active']));

    $response->assertOk();
    $response->assertSee('active-domain.wedding');
    $response->assertDontSee('pending-domain.wedding');
});

test('super admin có thể tìm kiếm tên miền theo từ khóa hostname', function () {
    $admin = createSuperAdminDomainUser();

    createSampleWeddingDomain([
        'custom_domain' => 'timkiem-domain.wedding',
    ]);

    createSampleWeddingDomain([
        'custom_domain' => 'khongkhop-domain.wedding',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.settings.domains.index', ['search' => 'timkiem']));

    $response->assertOk();
    $response->assertSee('timkiem-domain.wedding');
    $response->assertDontSee('khongkhop-domain.wedding');
});

test('super admin xác minh dns cho tên miền hợp lệ chuyển trạng thái sang active', function () {
    $admin = createSuperAdminDomainUser();

    $domain = createSampleWeddingDomain([
        'custom_domain' => 'hop-le.wedding', // Không chứa 'invalid' hay 'fail'
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)
        ->post(route('admin.settings.domains.verify', $domain));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('wedding_domains', [
        'id' => $domain->id,
        'status' => 'active',
        'ssl_status' => 'active',
    ]);
});

test('super admin cưỡng chế kích hoạt tên miền thành công', function () {
    $admin = createSuperAdminDomainUser();

    $domain = createSampleWeddingDomain([
        'custom_domain' => 'manual-activate.wedding',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)
        ->post(route('admin.settings.domains.activate', $domain));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('wedding_domains', [
        'id' => $domain->id,
        'status' => 'active',
        'ssl_status' => 'active',
    ]);
});

test('super admin cưỡng chế ngắt kết nối tên miền thành công', function () {
    $admin = createSuperAdminDomainUser();

    $domain = createSampleWeddingDomain([
        'custom_domain' => 'deactivate-me.wedding',
        'status' => 'active',
    ]);

    $response = $this->actingAs($admin)
        ->post(route('admin.settings.domains.deactivate', $domain));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('wedding_domains', [
        'id' => $domain->id,
        'status' => 'failed',
    ]);
});

test('super admin xóa tên miền thành công khỏi hệ thống', function () {
    $admin = createSuperAdminDomainUser();

    $domain = createSampleWeddingDomain([
        'custom_domain' => 'delete-domain.wedding',
    ]);

    $response = $this->actingAs($admin)
        ->delete(route('admin.settings.domains.destroy', $domain));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('wedding_domains', [
        'id' => $domain->id,
    ]);
});

test('công cụ chẩn đoán dns lookup phân tích đúng bản ghi cname và trả về kết quả', function () {
    $admin = createSuperAdminDomainUser();

    $payload = [
        'hostname' => 'minhduc-lanchi.wedding',
    ];

    $response = $this->actingAs($admin)
        ->postJson(route('admin.settings.domains.lookup'), $payload);

    $response->assertOk();
    $response->assertJson([
        'status' => 'matched',
        'hostname' => 'minhduc-lanchi.wedding',
    ]);
    $this->assertArrayHasKey('latency_ms', $response->json());
    $this->assertArrayHasKey('cname', $response->json());
});
