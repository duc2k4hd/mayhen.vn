<?php

declare(strict_types=1);

use App\Jobs\PurgeExpiredInvitationJob;
use App\Mail\InvitationExpiryReminderMail;
use App\Mail\SystemErrorAlertMail;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\SystemBackup;
use App\Models\User;
use App\Models\Wedding;
use App\Services\ErrorAlertService;
use App\Services\SitemapGeneratorService;
use App\Services\TuVi\TuViAiInterpreterService;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

function opsInvitation(?User $owner = null, array $extra = []): Invitation
{
    $owner ??= User::factory()->create(['role' => 'customer']);
    $template = InvitationTemplate::firstOrCreate(['slug' => 'mau-van-hanh'], ['name' => 'Mẫu', 'thumbnail_url' => '/x.webp', 'category' => 'luxury', 'is_active' => true]);
    $wedding = Wedding::create(['user_id' => $owner->id, 'groom_name' => 'Nam', 'bride_name' => 'Vy', 'wedding_date' => now()->addMonth()]);

    return Invitation::forceCreate($extra + ['wedding_id' => $wedding->id, 'template_id' => $template->id, 'slug' => 'van-hanh-'.$wedding->id, 'is_published' => true, 'expires_at' => now()->addMonths(3)]);
}

function currentCode(User $user): string
{
    return app(TwoFactorService::class)->codeAt($user->fresh()->two_factor_secret, intdiv(now()->getTimestamp(), 30));
}

// ── Chữ ký khách mời ───────────────────────────────────────────────────────

test('a guest can sign the invitation and the couple can switch signing off', function (): void {
    Storage::fake('public');
    $invitation = opsInvitation();
    $payload = ['guest_name' => 'Chú Ba', 'signature_data' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf1kAAAAASUVORK5CYII='];

    $this->postJson(route('invitation.signature.save', $invitation->id), $payload)->assertOk()->assertJson(['success' => true]);
    $this->assertDatabaseHas('wedding_wishes', ['wedding_id' => $invitation->wedding_id, 'name' => 'Chú Ba']);

    $this->actingAs($invitation->wedding->user)->post(route('account.interactive_ending.update', $invitation->id), [
        'signature_enabled' => '0', 'ending_style' => 'intimate_editorial', 'ending_title' => 'Cảm ơn', 'thank_you_message' => 'Cảm ơn',
        'signature_title' => 'Ký tên', 'signature_bg_style' => 'stardust', 'wishes_title' => 'Lời chúc',
    ])->assertSessionHasNoErrors();
    // Bỏ tick checkbox thì trình duyệt không gửi gì, nên form phải có giá trị 0 đi kèm.
    foreach (['enabled', 'signature_enabled', 'wishes_enabled', 'allow_private_wishes'] as $switch) {
        $this->get(route('account.interactive_ending.index', $invitation->id))->assertSee('type="hidden" name="'.$switch.'" value="0"', false);
    }
    auth()->logout();
    $this->postJson(route('invitation.signature.save', $invitation->id), $payload)->assertForbidden();
});

test('a public invitation never prints secrets from its configuration', function (): void {
    $invitation = opsInvitation(extra: ['custom_config' => [
        'password' => null,
        'checkin_pin' => 'PIN-BI-MAT-93817',
        'presentation_token' => 'TOKEN-BI-MAT-55120',
        'sections_hidden' => ['dresscode'],
    ]]);
    $plan = Plan::firstOrCreate(['slug' => 'pro'], ['name' => 'Gói Pro', 'price' => 299000, 'duration_days' => 730, 'max_invitations' => 10, 'features' => [], 'is_active' => true]);
    Order::create(['order_code' => 'MH'.uniqid(), 'user_id' => $invitation->wedding->user_id, 'plan_id' => $plan->id, 'amount' => $plan->price, 'status' => 'paid', 'payment_method' => 'vietqr', 'paid_at' => now()]);
    $invitation->update(['template_id' => InvitationTemplate::firstOrCreate(['slug' => 'giua-muon-ngan-vi-sao'], ['name' => 'Giữa Muôn Ngàn Vì Sao', 'thumbnail_url' => '/x.webp', 'category' => 'luxury', 'is_active' => true])->id]);

    $this->get(route('invitation.show', $invitation->slug))->assertOk()
        ->assertSee('data-mayhen-invitation-config', false)
        ->assertSee('dresscode', false)
        ->assertDontSee('PIN-BI-MAT-93817')
        ->assertDontSee('TOKEN-BI-MAT-55120');
});

test('no class calls a method or property that does not exist', function (): void {
    $missing = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path())) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $class = 'App\\'.str_replace(['/', '\\'], '\\', substr($file->getPathname(), strlen(app_path()) + 1, -4));
        if (! class_exists($class)) {
            continue;
        }
        $reflection = new ReflectionClass($class);
        if ($reflection->hasMethod('__get') || $reflection->hasMethod('__call')) {
            continue;
        }
        preg_match_all('/\$this->(\w+)(\s*\()?/', (string) file_get_contents($file->getPathname()), $uses, PREG_SET_ORDER);
        foreach ($uses as $use) {
            if (! $reflection->hasProperty($use[1]) && ! (isset($use[2]) && $reflection->hasMethod($use[1]))) {
                $missing[] = "{$class}->{$use[1]}";
            }
        }
    }

    expect(array_values(array_unique($missing)))->toBe([]);
});

test('tu vi without a birth hour builds its brief instead of failing silently', function (): void {
    $brief = (new ReflectionMethod(TuViAiInterpreterService::class, 'buildAnonymousPartialBrief'))
        ->invoke(app(TuViAiInterpreterService::class), ['gender_yin_yang' => 'male', 'birth' => ['nap_am' => ['name' => 'Hải Trung Kim', 'element' => 'Kim']]], 'tinh_duyen');

    expect($brief)->toContain('Nam mệnh')->toContain('Hải Trung Kim')->toContain('Thiếu giờ sinh');
});

// ── Hết hạn: nhắc trước, giữ dữ liệu trong thời gian ân hạn ────────────────

test('data is kept for the whole grace period and only then queued for deletion', function (): void {
    Queue::fake();
    $inGrace = opsInvitation(extra: ['expires_at' => now()->subDays(6)]);
    $overdue = opsInvitation(extra: ['expires_at' => now()->subDays(8)]);
    $deleted = opsInvitation(extra: ['deleted_by_user_at' => now()]);

    $this->artisan('mayhen:purge-expired-invitations')->assertSuccessful();

    Queue::assertPushed(PurgeExpiredInvitationJob::class, 2);
    expect($inGrace->fresh()->purge_queued_at)->toBeNull()
        ->and($overdue->fresh()->purge_queued_at)->not->toBeNull()
        ->and($deleted->fresh()->purge_queued_at)->not->toBeNull();
});

test('owners get one reminder per milestone and a new cycle after renewing', function (): void {
    Mail::fake();
    $soon = opsInvitation(extra: ['expires_at' => now()->addDays(10)]);
    opsInvitation(extra: ['expires_at' => now()->addDays(40)]);
    opsInvitation(User::factory()->create(['email' => 'guest@mayhen.vn']), ['expires_at' => now()->addDays(2)]);
    opsInvitation(extra: ['expires_at' => now()->addDays(2), 'deleted_by_user_at' => now()]);
    $run = fn () => $this->artisan('mayhen:send-expiry-reminders')->assertSuccessful();
    $stages = fn (): array => Mail::queued(InvitationExpiryReminderMail::class)->map(fn ($m) => $m->stage)->all();

    $run();
    $run();
    expect($stages())->toBe(['14_days']);

    $this->travel(8)->days();
    $run();
    $this->travel(3)->days();
    $run();
    $run();
    expect($stages())->toBe(['14_days', '3_days', 'expired']);
    expect((new InvitationExpiryReminderMail($soon->fresh(['wedding']), 'expired'))->render())
        ->toContain($soon->expires_at->copy()->addDays(7)->format('d/m/Y'));

    $soon->update(['expires_at' => now()->addDays(12)]);
    $run();
    expect($stages())->toHaveCount(4);
});

// ── Cảnh báo lỗi ───────────────────────────────────────────────────────────

test('the same error alerts once an hour and never leaks query values', function (): void {
    Mail::fake();
    config()->set('app.error_alerts', true);
    $error = new RuntimeException('SQLSTATE[HY000] boom (Connection: mysql, SQL: select * from users where email = bi-mat@example.com)');

    ErrorAlertService::notify($error);
    ErrorAlertService::notify($error);
    Mail::assertQueued(SystemErrorAlertMail::class, 1);
    Mail::assertQueued(SystemErrorAlertMail::class, fn ($mail) => ! str_contains($mail->render(), 'bi-mat@example.com') && str_contains($mail->render(), 'boom'));

    foreach (range(1, 30) as $i) {
        ErrorAlertService::notify(eval("return new RuntimeException('loi {$i}');"));
    }
    expect(Mail::queued(SystemErrorAlertMail::class)->count())->toBeLessThanOrEqual(10);
});

// ── Sao lưu và sitemap ─────────────────────────────────────────────────────

test('daily backup verifies the new file and keeps only the newest ones', function (): void {
    foreach (range(1, 4) as $i) {
        $this->artisan('mayhen:backup-database', ['--keep' => 2])->assertSuccessful();
    }
    $kept = SystemBackup::all();

    expect($kept)->toHaveCount(2);
    foreach ($kept as $backup) {
        expect(is_file(storage_path('app/'.$backup->file_path)))->toBeTrue();
        unlink(storage_path('app/'.$backup->file_path));
    }
});

test('running tests never writes the real sitemap', function (): void {
    expect(SitemapGeneratorService::outputPath('sitemap.xml'))->not->toStartWith(public_path());
});

// ── Xác thực 2 lớp ─────────────────────────────────────────────────────────

test('totp matches the RFC 6238 reference values', function (): void {
    $service = app(TwoFactorService::class);
    $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    expect($service->codeAt($secret, intdiv(59, 30)))->toBe('287082')
        ->and($service->codeAt($secret, intdiv(1111111109, 30)))->toBe('081804')
        ->and($service->codeAt($secret, intdiv(20000000000, 30)))->toBe('353130');
});

test('two factor protects admin whichever way the admin logged in', function (): void {
    $admin = User::factory()->create(['role' => 'admin', 'password' => 'mat-khau-manh']);
    $service = app(TwoFactorService::class);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->get(route('two_factor.setup'))->assertOk()->assertSee('two-factor-qr');
    $secret = session('two_factor_pending');
    $code = $service->codeAt($secret, intdiv(now()->getTimestamp(), 30));

    $this->post(route('two_factor.enable'), ['password' => 'sai', 'code' => $code])->assertSessionHasErrors('password');
    $this->post(route('two_factor.enable'), ['password' => 'mat-khau-manh', 'code' => $code])->assertSessionHas('two_factor_codes');
    $recovery = session('two_factor_codes');
    expect($recovery)->toHaveCount(8)->and($admin->fresh()->getRawOriginal('two_factor_secret'))->not->toContain($secret);
    $this->get(route('admin.dashboard'))->assertOk();

    // Phiên mới (vd: đăng nhập từ trang khách): bị chặn cho tới khi nhập mã.
    $this->flushSession();
    $this->actingAs($admin->fresh())->get(route('admin.orders.index'))->assertRedirect(route('two_factor.challenge'));
    $this->getJson(route('admin.orders.index'))->assertForbidden();
    $this->get(route('two_factor.setup'))->assertRedirect(route('two_factor.challenge'));
    $this->post(route('two_factor.verify'), ['code' => $code])->assertSessionHasErrors('code');

    $this->travel(2)->minutes();
    $this->post(route('two_factor.verify'), ['code' => currentCode($admin)])->assertRedirect(route('admin.orders.index'));
    $this->get(route('admin.orders.index'))->assertOk();

    // Mã khôi phục dùng được đúng một lần.
    $this->flushSession();
    $this->actingAs($admin->fresh())->post(route('two_factor.verify'), ['code' => strtolower($recovery[0])])->assertSessionHasNoErrors();
    $this->flushSession();
    $this->actingAs($admin->fresh())->post(route('two_factor.verify'), ['code' => $recovery[0]])->assertSessionHasErrors('code');
});

test('two factor guessing is limited per account and customers never see it', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    app(TwoFactorService::class)->enable($admin, app(TwoFactorService::class)->generateSecret());
    $this->actingAs($admin->fresh());
    foreach (range(1, 5) as $i) {
        $this->post(route('two_factor.verify'), ['code' => 'AAAAA-AAAAA']);
    }
    $this->post(route('two_factor.verify'), ['code' => currentCode($admin)])->assertSessionHasErrors('code');

    $this->artisan('mayhen:reset-2fa', ['email' => $admin->email])->assertSuccessful();
    $this->actingAs($admin->fresh())->get(route('admin.dashboard'))->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'customer']))->get(route('two_factor.setup'))->assertNotFound();
});

test('two factor can be made mandatory', function (): void {
    config()->set('app.two_factor_required', true);

    $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))->assertRedirect(route('two_factor.setup'));
});
