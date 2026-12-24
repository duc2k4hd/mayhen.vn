<?php

use App\Mail\CustomerResetPasswordMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

test('trang quen mat khau hien thi dung giao dien va cac phan tu bao mat', function () {
    $response = $this->get(route('password.request'));

    $response->assertStatus(200);
    $response->assertSee('mayhen_forgot_password_page', false);
    $response->assertSee('Quên mật khẩu?', false);
    $response->assertSee('Gửi liên kết khôi phục', false);
    $response->assertSee('no-reply@mayhen.vn', false);
});

test('chong user enumeration: tra ve thong bao trung tinh du email co ton tai hay khong', function () {
    Mail::fake();

    // 1. Email hoàn toàn không tồn tại trong hệ thống
    $response = $this->postJson(route('password.email'), [
        'email' => 'email-hoan-toan-khong-ton-tai-12345@gmail.com',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'message' => 'Nếu địa chỉ email này tồn tại trong hệ thống, hướng dẫn đặt lại mật khẩu đã được gửi đến hộp thư của bạn.',
    ]);
    Mail::assertNothingSent();

    // 2. Email có thật trong hệ thống
    $user = User::factory()->create([
        'email' => 'codau.mayhen.test@gmail.com',
        'password' => Hash::make('OldPassword@123'),
    ]);

    $responseReal = $this->postJson(route('password.email'), [
        'email' => 'codau.mayhen.test@gmail.com',
    ]);

    $responseReal->assertStatus(200);
    $responseReal->assertJson([
        'success' => true,
        'message' => 'Nếu địa chỉ email này tồn tại trong hệ thống, hướng dẫn đặt lại mật khẩu đã được gửi đến hộp thư của bạn.',
    ]);

    // Kiểm tra email được gửi từ no-reply@mayhen.vn với thời hạn 48 giờ
    Mail::assertQueued(CustomerResetPasswordMail::class, function ($mail) use ($user) {
        $hasCorrectRecipient = $mail->hasTo($user->email);
        $hasCorrectSender = $mail->hasFrom('no-reply@mayhen.vn');
        $has48HoursExpire = $mail->expireHours === 48;
        $hasResetUrl = str_contains($mail->resetUrl, '/dat-lai-mat-khau/');

        return $hasCorrectRecipient && $hasCorrectSender && $has48HoursExpire && $hasResetUrl;
    });
});

test('lien ket doi mat khau chi su dung duoc dung 1 lan va mat tac dung ngay sau khi doi thanh cong', function () {
    $user = User::factory()->create([
        'email' => 'chure.mayhen.test@gmail.com',
        'password' => Hash::make('MatKhauCu@123'),
    ]);

    // Tạo token đặt lại mật khẩu
    $token = Password::broker()->createToken($user);

    // Xác nhận token tồn tại trong DB
    expect(Password::broker()->tokenExists($user, $token))->toBeTrue();

    // 1. Mở trang đặt lại mật khẩu với token hợp lệ
    $response = $this->get(route('password.reset', [
        'token' => $token,
        'email' => $user->email,
    ]));
    $response->assertStatus(200);
    $response->assertSee('Thiết lập mật khẩu', false);

    // 2. Gửi yêu cầu đổi mật khẩu mới
    $updateResponse = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'MatKhauMoi@999',
        'password_confirmation' => 'MatKhauMoi@999',
    ]);

    $updateResponse->assertRedirect(route('login'));
    $updateResponse->assertSessionHas('success');

    // 3. Kiểm tra mật khẩu trong cơ sở dữ liệu đã được cập nhật
    $user->refresh();
    expect(Hash::check('MatKhauMoi@999', $user->password))->toBeTrue();

    // 4. KIỂM TRA BẢO MẬT: Token bị xóa vĩnh viễn, không thể dùng lại lần thứ 2!
    expect(Password::broker()->tokenExists($user, $token))->toBeFalse();

    // Truy cập lại link cũ lần 2 -> Bị từ chối ngay lập tức
    $reuseResponse = $this->get(route('password.reset', [
        'token' => $token,
        'email' => $user->email,
    ]));
    $reuseResponse->assertRedirect(route('password.request'));
    $reuseResponse->assertSessionHasErrors(['email']);
});

test('lien ket doi mat khau co thoi han 48 tieng va het han sau 48 tieng', function () {
    Carbon::setTestNow(now());

    $user = User::factory()->create([
        'email' => 'capdoi.time.test@gmail.com',
        'password' => Hash::make('PassOld123!'),
    ]);

    $token = Password::broker()->createToken($user);

    // Sau 47 giờ (vẫn còn hạn 48 giờ)
    Carbon::setTestNow(now()->addHours(47));
    expect(Password::broker()->tokenExists($user, $token))->toBeTrue();

    // Sau 49 giờ (đã quá hạn 48 giờ)
    Carbon::setTestNow(now()->addHours(2)); // Tổng cộng +49 giờ
    expect(Password::broker()->tokenExists($user, $token))->toBeFalse();

    $expiredResponse = $this->get(route('password.reset', [
        'token' => $token,
        'email' => $user->email,
    ]));
    $expiredResponse->assertRedirect(route('password.request'));

    Carbon::setTestNow(); // Reset thời gian thực
});
