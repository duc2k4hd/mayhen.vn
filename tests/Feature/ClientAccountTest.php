<?php

use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Thử Nghiệm Quiet Luxury',
        'slug' => 'mau-thu-nghiem-account',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
        'default_config' => ['tier' => 'free'],
    ]);
});

test('guest cannot access account pages and is redirected to login', function () {
    $routes = [
        route('account.dashboard'),
        route('account.invitations'),
        route('account.orders'),
        route('account.profile'),
    ];

    foreach ($routes as $url) {
        $response = $this->get($url);
        $response->assertRedirect(route('login'));
    }
});

test('authenticated user can view account dashboard with kpis and active wedding', function () {
    $user = User::factory()->create([
        'name' => 'Nguyễn Văn Cường',
        'email' => 'cuong@example.com',
        'role' => 'customer',
    ]);

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Văn Cường',
        'bride_name' => 'Thu Thảo',
        'wedding_date' => now()->addDays(30)->toDateString(),
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'cuong-thao-wedding-account',
        'title' => 'Thiệp cưới Cường & Thảo',
        'is_published' => true,
    ]);

    $guest = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Nguyễn Văn Khách',
        'expected_attendees' => 2,
        'guest_token' => 'guest-token-acc-1',
    ]);

    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $guest->id,
        'guest_name' => 'Nguyễn Văn Khách',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
    ]);

    WeddingWish::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bạn thân Thời Đại Học',
        'message' => 'Chúc hai bạn trăm năm hạnh phúc!',
        'is_approved' => true,
    ]);

    $response = $this->actingAs($user)->get(route('account.dashboard'));

    $response->assertOk();
    $response->assertSee('Nguyễn Văn Cường');
    $response->assertSee('Văn Cường');
    $response->assertSee('Thu Thảo');
    $response->assertSee('Mẫu Thử Nghiệm Quiet Luxury');
    $response->assertSee('Chúc hai bạn trăm năm hạnh phúc!');
    $response->assertSee('Bạn thân Thời Đại Học');
});

test('user can view invitations list with their own cards only', function () {
    $userA = User::factory()->create(['name' => 'Người Dùng A']);
    $userB = User::factory()->create(['name' => 'Người Dùng B']);

    $weddingA = Wedding::create([
        'user_id' => $userA->id,
        'groom_name' => 'Chú Rể A',
        'bride_name' => 'Cô Dâu A',
        'wedding_date' => now()->addDays(20)->toDateString(),
    ]);

    $invitationA = Invitation::create([
        'wedding_id' => $weddingA->id,
        'template_id' => $this->template->id,
        'slug' => 'thiep-cuoi-user-a',
        'title' => 'Thiệp của A',
        'is_published' => true,
    ]);

    $weddingB = Wedding::create([
        'user_id' => $userB->id,
        'groom_name' => 'Chú Rể B',
        'bride_name' => 'Cô Dâu B',
        'wedding_date' => now()->addDays(25)->toDateString(),
    ]);

    $invitationB = Invitation::create([
        'wedding_id' => $weddingB->id,
        'template_id' => $this->template->id,
        'slug' => 'thiep-cuoi-user-b',
        'title' => 'Thiệp của B',
        'is_published' => true,
    ]);

    $response = $this->actingAs($userA)->get(route('account.invitations'));

    $response->assertOk();
    $response->assertSee('Chú Rể A');
    $response->assertSee('Cô Dâu A');
    $response->assertDontSee('Chú Rể B');
    $response->assertDontSee('Cô Dâu B');
});

test('user can toggle publish status of their own invitation', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Tuấn',
        'bride_name' => 'Lan',
        'wedding_date' => now()->addDays(15)->toDateString(),
    ]);
    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'tuan-lan-toggle-test',
        'is_published' => true,
    ]);

    // Tắt xuất bản
    $response = $this->actingAs($user)->post(route('account.invitations.toggle_publish', $invitation->id));
    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect($invitation->fresh()->is_published)->toBeFalse();

    // Bật xuất bản trở lại
    $response2 = $this->actingAs($user)->post(route('account.invitations.toggle_publish', $invitation->id));
    $response2->assertRedirect();
    $response2->assertSessionHas('success');

    expect($invitation->fresh()->is_published)->toBeTrue();
});

test('user cannot toggle publish status of another user invitation', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $weddingB = Wedding::create([
        'user_id' => $userB->id,
        'groom_name' => 'B',
        'bride_name' => 'B',
        'wedding_date' => now()->addDays(10)->toDateString(),
    ]);
    $invitationB = Invitation::create([
        'wedding_id' => $weddingB->id,
        'template_id' => $this->template->id,
        'slug' => 'thiep-cua-b-protected',
        'is_published' => true,
    ]);

    $response = $this->actingAs($userA)->post(route('account.invitations.toggle_publish', $invitationB->id));
    $response->assertForbidden();

    expect($invitationB->fresh()->is_published)->toBeTrue();
});

test('user can view order history and pending payment actions', function () {
    $user = User::factory()->create();
    $plan = Plan::create([
        'name' => 'Gói Plus Lãng Mạn',
        'slug' => 'plus-account-test',
        'price' => 299000,
        'is_active' => true,
    ]);

    $order = Order::create([
        'order_code' => 'MHACC12345',
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'amount' => 299000,
        'status' => 'paid',
        'payment_method' => 'vietqr',
        'paid_at' => now(),
    ]);

    $response = $this->actingAs($user)->get(route('account.orders'));

    $response->assertOk();
    $response->assertSee('MHACC12345');
    $response->assertSee('Gói Plus Lãng Mạn');
    $response->assertSee('299,000 đ');
    $response->assertSee('Đã Thanh Toán');
});

test('user can update their profile information', function () {
    $user = User::factory()->create([
        'name' => 'Tên Ban Đầu',
        'email' => 'bandau@example.com',
        'phone' => '0901234567',
    ]);

    $response = $this->actingAs($user)->post(route('account.profile.update'), [
        'name' => 'Tên Mới Đã Sửa',
        'email' => 'tenmoi@example.com',
        'phone' => '0987654321',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $user->refresh();
    expect($user->name)->toBe('Tên Mới Đã Sửa');
    expect($user->email)->toBe('tenmoi@example.com');
    expect($user->phone)->toBe('0987654321');
});

test('user can safely update password and rejects invalid current password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('old-password-123'),
    ]);

    // Thử đổi với mật khẩu hiện tại sai
    $failResponse = $this->actingAs($user)->post(route('account.password.update'), [
        'current_password' => 'wrong-password',
        'password' => 'new-secure-password-456',
        'password_confirmation' => 'new-secure-password-456',
    ]);

    $failResponse->assertSessionHasErrors('current_password');

    // Đổi đúng mật khẩu
    $successResponse = $this->actingAs($user)->post(route('account.password.update'), [
        'current_password' => 'old-password-123',
        'password' => 'new-secure-password-456',
        'password_confirmation' => 'new-secure-password-456',
    ]);

    $successResponse->assertRedirect();
    $successResponse->assertSessionHas('success');

    $user->refresh();
    expect(Hash::check('new-secure-password-456', $user->password))->toBeTrue();
});
