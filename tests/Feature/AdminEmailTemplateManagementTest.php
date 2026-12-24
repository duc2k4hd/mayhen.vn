<?php

use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\EmailTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Quản Trị Mẫu Email',
        'email' => 'admin-email@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Khách Hàng',
        'email' => 'customer-email@gmail.com',
        'role' => 'customer',
    ]);
});

test('it prevents unauthorized users from accessing email templates management', function () {
    $this->get(route('admin.email-templates.index'))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->customer)
        ->get(route('admin.email-templates.index'))
        ->assertRedirect(route('admin.login'));
});

test('it auto seeds default templates when admin visits index', function () {
    expect(EmailTemplate::count())->toBe(0);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.email-templates.index'));

    $response->assertSuccessful();
    $response->assertSee('Mẫu Email & Tin Nhắn Tự Động');
    $response->assertSee('order_confirmed');
    $response->assertSee('invitation_expiring_soon');
    $response->assertSee('invitation_expired_grace');

    expect(EmailTemplate::count())->toBe(6);
});

test('it filters templates by channel and search keyword', function () {
    app(EmailTemplateService::class)->seedDefaultTemplates();

    $response = $this->actingAs($this->admin)
        ->get(route('admin.email-templates.index', ['channel' => 'email', 'search' => 'order_confirmed']));

    $response->assertSuccessful();
    $response->assertSee('order_confirmed');
});

test('it allows admin to view template edit page', function () {
    app(EmailTemplateService::class)->seedDefaultTemplates();
    $template = EmailTemplate::where('code', EmailTemplate::CODE_ORDER_CONFIRMED)->firstOrFail();

    $response = $this->actingAs($this->admin)
        ->get(route('admin.email-templates.edit', $template));

    $response->assertSuccessful();
    $response->assertSee($template->name);
    $response->assertSee('order_code');
    $response->assertSee('customer_name');
});

test('it allows admin to update email template content', function () {
    app(EmailTemplateService::class)->seedDefaultTemplates();
    $template = EmailTemplate::where('code', EmailTemplate::CODE_ORDER_CONFIRMED)->firstOrFail();

    $response = $this->actingAs($this->admin)
        ->put(route('admin.email-templates.update', $template), [
            'name' => 'Xác Nhận Đơn Hàng VIP Atelier',
            'subject' => 'Đơn hàng #{{ order_code }} đã sẵn sàng phục vụ',
            'body_html' => '<p>Xin chào {{ customer_name }}, đơn hàng của bạn đã sẵn sàng.</p>',
            'body_text' => 'Xin chào {{ customer_name }}, đơn hàng đã xong.',
            'is_active' => '1',
        ]);

    $response->assertRedirect(route('admin.email-templates.edit', $template));
    $response->assertSessionHas('success');

    $template->refresh();
    expect($template->name)->toBe('Xác Nhận Đơn Hàng VIP Atelier');
    expect($template->subject)->toBe('Đơn hàng #{{ order_code }} đã sẵn sàng phục vụ');
});

test('it validates required fields when updating template', function () {
    app(EmailTemplateService::class)->seedDefaultTemplates();
    $template = EmailTemplate::firstOrFail();

    $response = $this->actingAs($this->admin)
        ->put(route('admin.email-templates.update', $template), [
            'name' => '',
            'subject' => '',
            'body_html' => '',
        ]);

    $response->assertSessionHasErrors(['name', 'subject', 'body_html']);
});

test('it renders email live preview with sample variables', function () {
    app(EmailTemplateService::class)->seedDefaultTemplates();
    $template = EmailTemplate::where('code', EmailTemplate::CODE_ORDER_CONFIRMED)->firstOrFail();

    $response = $this->actingAs($this->admin)
        ->get(route('admin.email-templates.preview', $template));

    $response->assertSuccessful();
    $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
    // Kiểm tra các token mẫu đã được thay thế
    $response->assertSee('Lê Nguyễn Hoàng Nam');
    $response->assertDontSee('{{ customer_name }}');
});

test('it sends test email and records last tested metadata', function () {
    Mail::fake();

    app(EmailTemplateService::class)->seedDefaultTemplates();
    $template = EmailTemplate::where('code', EmailTemplate::CODE_ORDER_CONFIRMED)->firstOrFail();

    $response = $this->actingAs($this->admin)
        ->postJson(route('admin.email-templates.test', $template), [
            'test_email' => 'qa-lead@mayhen.vn',
        ]);

    $response->assertSuccessful();
    $response->assertJson([
        'success' => true,
    ]);

    $template->refresh();
    expect($template->last_tested_email)->toBe('qa-lead@mayhen.vn');
    expect($template->last_tested_at)->not->toBeNull();
});

test('it allows admin to reset template to default content', function () {
    app(EmailTemplateService::class)->seedDefaultTemplates();
    $template = EmailTemplate::where('code', EmailTemplate::CODE_ORDER_CONFIRMED)->firstOrFail();

    // Thay đổi nội dung
    $template->update([
        'name' => 'Tên Tạm Thời Bị Sửa',
        'subject' => 'Tiêu đề tạm thời',
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.email-templates.reset', $template));

    $response->assertRedirect(route('admin.email-templates.edit', $template));

    $template->refresh();
    expect($template->name)->toBe('Xác Nhận Đơn Hàng & Kích Hoạt Lưu Trữ Thiệp Cưới');
    expect($template->subject)->toContain('order_code');
});

test('it allows admin to toggle active status', function () {
    app(EmailTemplateService::class)->seedDefaultTemplates();
    $template = EmailTemplate::firstOrFail();
    expect($template->is_active)->toBeTrue();

    $response = $this->actingAs($this->admin)
        ->postJson(route('admin.email-templates.toggle', $template));

    $response->assertSuccessful();
    $response->assertJson([
        'success' => true,
        'is_active' => false,
    ]);

    $template->refresh();
    expect($template->is_active)->toBeFalse();
});

test('it renders token replacements correctly in email service', function () {
    $service = app(EmailTemplateService::class);
    $rendered = $service->render(EmailTemplate::CODE_WELCOME_COUPLE, [
        'couple_names' => 'Minh Triết & Khánh Linh',
        'explore_templates_url' => 'https://mayhen.vn/mau-thiep',
        'studio_url' => 'https://mayhen.vn/studio',
    ]);

    expect($rendered['subject'])->toContain('Minh Triết & Khánh Linh');
    expect($rendered['body_html'])->toContain('Minh Triết & Khánh Linh');
    expect($rendered['body_html'])->toContain('https://mayhen.vn/studio');
    expect($rendered['body_html'])->not->toContain('{{ couple_names }}');
});
