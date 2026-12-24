<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\InvitationTemplateSeeder;
use Database\Seeders\MayHenInitialSeeder;
use Illuminate\Support\Facades\Hash;

test('unauthenticated visitor accessing /admin is redirected to /admin/login', function () {
    $response = $this->get('/admin');
    $response->assertRedirect(route('admin.login'));
});

test('unauthenticated visitor accessing /admin/dashboard is redirected to /admin/login', function () {
    $response = $this->get('/admin/dashboard');
    $response->assertRedirect(route('admin.login'));
});

test('non-admin user accessing /admin or /admin/dashboard is denied and redirected to /admin/login', function () {
    $customer = User::factory()->create([
        'email' => 'customer@example.com',
        'role' => 'customer',
    ]);

    $response = $this->actingAs($customer)->get('/admin');
    $response->assertRedirect(route('admin.login'));

    $dashboardResponse = $this->actingAs($customer)->get('/admin/dashboard');
    $dashboardResponse->assertRedirect(route('admin.login'));
});

test('admin login page renders successfully with wedding invitation inspired design', function () {
    $response = $this->get('/admin/login');
    $response->assertStatus(200);
    $response->assertSee('mayhen_admin_login_page', false);
    $response->assertSee('MÂY HẸN', false);
    $response->assertSee('WEDDING ATELIER', false);
    $response->assertSee('Nơi những lời hẹn', false);
    $response->assertSee('Đăng nhập', false);
});

test('authenticated admin visiting /admin or /admin/login is redirected to /admin/dashboard', function () {
    $admin = User::factory()->create([
        'email' => 'admin_test@mayhen.vn',
        'role' => 'admin',
    ]);

    $rootResponse = $this->actingAs($admin)->get('/admin');
    $rootResponse->assertRedirect(route('admin.dashboard'));

    $loginResponse = $this->actingAs($admin)->get('/admin/login');
    $loginResponse->assertRedirect(route('admin.dashboard'));
});

test('admin can login successfully and is redirected to /admin/dashboard', function () {
    $admin = User::factory()->create([
        'email' => 'admin@mayhen.vn',
        'password' => Hash::make('SecretAdminPassword123'),
        'role' => 'admin',
    ]);

    $response = $this->post(route('admin.login.submit'), [
        'email' => 'admin@mayhen.vn',
        'password' => 'SecretAdminPassword123',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
});

test('admin login via json ajax returns success and redirect url', function () {
    User::factory()->create([
        'email' => 'admin@mayhen.vn',
        'password' => Hash::make('SecretAdminPassword123'),
        'role' => 'admin',
    ]);

    $response = $this->postJson(route('admin.login.submit'), [
        'email' => 'admin@mayhen.vn',
        'password' => 'SecretAdminPassword123',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'success',
            'redirect' => route('admin.dashboard'),
        ]);
});

test('customer attempting admin login is rejected with error message', function () {
    User::factory()->create([
        'email' => 'regular@example.com',
        'password' => Hash::make('SecretPassword123'),
        'role' => 'customer',
    ]);

    $response = $this->post(route('admin.login.submit'), [
        'email' => 'regular@example.com',
        'password' => 'SecretPassword123',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('admin can access dashboard and view kpi metrics', function () {
    $this->seed([
        MayHenInitialSeeder::class,
        InvitationTemplateSeeder::class,
        AdminUserSeeder::class,
    ]);

    $admin = User::where('email', 'admin@mayhen.vn')->first();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));
    $response->assertStatus(200);
    $response->assertSee('Tổng Quan Vận Hành', false);
    $response->assertSee('Doanh Thu Đã Thu', false);
    $response->assertSee('Đơn Hàng Thành Công', false);
    $response->assertSee('Thiệp Xuất Bản / Tổng Thiệp', false);
    $response->assertSee('Khách Mời & RSVP', false);
});

test('admin can logout successfully and is redirected to /admin/login', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.logout'));
    $response->assertRedirect(route('admin.login'));
    $this->assertGuest();
});
