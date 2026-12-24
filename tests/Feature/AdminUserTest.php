<?php

use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Admin Mây Hẹn',
        'email' => 'admin_test@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Nguyễn Thu Thủy',
        'email' => 'thuthuy@example.com',
        'phone' => '0912345678',
        'role' => 'customer',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->customer->id,
        'groom_name' => 'Đức Anh',
        'bride_name' => 'Thu Thủy',
        'wedding_date' => now()->addMonths(2),
    ]);

    $this->plan = Plan::create([
        'slug' => 'plus',
        'name' => 'Gói Hạnh Phúc (Plus)',
        'price' => 149000,
        'duration_days' => 365,
        'max_invitations' => 1,
        'features' => ['Nhạc nền', 'Bản đồ'],
        'is_active' => true,
    ]);

    $this->order = Order::create([
        'order_code' => 'MHUSERORDER01',
        'user_id' => $this->customer->id,
        'plan_id' => $this->plan->id,
        'amount' => 149000,
        'status' => 'paid',
        'payment_method' => 'vietqr',
        'paid_at' => now(),
    ]);
});

test('guest cannot access admin users list or show', function () {
    $this->get(route('admin.users.index'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.users.show', $this->customer->id))->assertRedirect(route('admin.login'));
});

test('regular customer cannot access admin users', function () {
    $this->actingAs($this->customer)->get(route('admin.users.index'))->assertRedirect(route('admin.login'));
    $this->actingAs($this->customer)->get(route('admin.users.show', $this->customer->id))->assertRedirect(route('admin.login'));
});

test('admin can view users list with data and filter tabs', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

    $response->assertStatus(200);
    $response->assertSee('Nguyễn Thu Thủy');
    $response->assertSee('thuthuy@example.com');
    $response->assertSee('Tất Cả Người Dùng');
    $response->assertSee('149.000đ');

    // Filter test by role
    $customerFilter = $this->actingAs($this->admin)->get(route('admin.users.index', [
        'role' => 'customer',
        'q' => 'Nguyễn Thu Thủy',
    ]));

    $customerFilter->assertStatus(200);
    $customerFilter->assertSee('Nguyễn Thu Thủy');
});

test('admin can view user details with weddings and orders', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->customer->id));

    $response->assertStatus(200);
    $response->assertSee('Nguyễn Thu Thủy');
    $response->assertSee('Đức Anh');
    $response->assertSee('Thu Thủy');
    $response->assertSee('MHUSERORDER01');
    $response->assertSee('Phân Quyền Vai Trò (RBAC)');
});

test('admin can change user role', function () {
    expect($this->customer->role)->toBe('customer');

    $response = $this->actingAs($this->admin)->post(route('admin.users.change_role', $this->customer->id), [
        'role' => 'partner',
    ]);

    $response->assertSessionHas('success');
    expect($this->customer->fresh()->role)->toBe('partner');
});

test('admin cannot demote their own account', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.users.change_role', $this->admin->id), [
        'role' => 'customer',
    ]);

    $response->assertSessionHas('error');
    expect($this->admin->fresh()->role)->toBe('admin');
});

test('admin can reset user password', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.users.reset_password', $this->customer->id), [
        'password' => 'newsecretpassword123',
        'password_confirmation' => 'newsecretpassword123',
    ]);

    $response->assertSessionHas('success');
    expect(Hash::check('newsecretpassword123', $this->customer->fresh()->password))->toBeTrue();
});

test('admin can filter users by specific roles: manager, staff, partner, admin', function () {
    $manager = User::factory()->create(['name' => 'Trần Quản Lý', 'role' => 'manager']);
    $staff = User::factory()->create(['name' => 'Lê Nhân Viên', 'role' => 'staff']);
    $partner = User::factory()->create(['name' => 'Phạm Studio', 'role' => 'partner']);

    // Filter manager
    $resManager = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'manager']));
    $resManager->assertStatus(200);
    $resManager->assertSee('Trần Quản Lý');
    $resManager->assertDontSee('Lê Nhân Viên');

    // Filter staff
    $resStaff = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'staff']));
    $resStaff->assertStatus(200);
    $resStaff->assertSee('Lê Nhân Viên');
    $resStaff->assertDontSee('Trần Quản Lý');

    // Filter partner
    $resPartner = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'partner']));
    $resPartner->assertStatus(200);
    $resPartner->assertSee('Phạm Studio');
    $resPartner->assertDontSee('Trần Quản Lý');
});

test('admin can export users list as utf-8 bom csv', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.users.export', [
        'role' => 'customer',
        'q' => 'Nguyễn Thu Thủy',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('content-disposition'))->toContain('danh-sach-nguoi-dung-mayhen-');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain('Nguyễn Thu Thủy');
    expect($content)->toContain('thuthuy@example.com');
    expect($content)->toContain('Người Dùng');
});

test('customer cannot export admin users csv', function () {
    $this->actingAs($this->customer)
        ->get(route('admin.users.export'))
        ->assertRedirect(route('admin.login'));
});
