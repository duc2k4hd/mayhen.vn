<?php

declare(strict_types=1);

use App\Models\ToolInsightSnapshot;
use App\Models\ToolRetentionArchive;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\UserCookieConsent;
use App\Models\WeddingProject;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

test('cookie policy page and consent banner render with policy links and record consent in DB', function () {
    $this->get('/chinh-sach-cookie')
        ->assertOk()
        ->assertSee('Chính Sách Cookie, Thu Thập Dữ Liệu & Lưu Trữ 6 Tháng')
        ->assertSee('/chinh-sach-bao-mat', false)
        ->assertSee('/dieu-khoan-dich-vu', false);

    // Banner hiển thị trên trang công khai
    $this->get('/xem-ngay-cuoi')
        ->assertOk()
        ->assertSee('mayhenCookieBanner', false)
        ->assertSee('/chinh-sach-cookie', false);

    // Middleware ghi nhận hành vi truy cập công cụ
    expect(UserActivityLog::where('tool_key', 'wedding_date')->count())->toBeGreaterThanOrEqual(1);

    // Lưu chấp thuận Cookie
    $res = $this->postJson('/api/cookie-consent', [
        'analytics' => true,
        'personalization' => true,
        'marketing' => false,
        'source_url' => 'http://localhost:8000/xem-ngay-cuoi',
    ])->assertOk()->assertJsonPath('ok', true);

    $res->assertCookie('mayhen_cookie_consent');
    expect(UserCookieConsent::count())->toBe(1);
    expect(UserCookieConsent::first()->consent_analytics)->toBeTrue();
    expect(UserCookieConsent::first()->consent_marketing)->toBeFalse();
});

test('6-month retention cron command archives analytics metadata and prunes only expired tool records', function () {
    $user = User::factory()->create(['current_plan_slug' => 'plus']);

    $expired = WeddingProject::create([
        'user_id' => $user->id,
        'slug' => 'dam-cuoi-cu-7-thang',
        'title' => 'Đám cưới cũ 7 tháng',
        'groom_name' => 'A',
        'bride_name' => 'B',
        'budget_total_vnd' => 150_000_000,
        'guest_target' => 150,
    ]);
    DB::table('wedding_projects')->where('id', $expired->id)->update([
        'created_at' => now()->subMonths(7),
        'updated_at' => now()->subMonths(7),
    ]);

    $fresh = WeddingProject::create([
        'user_id' => $user->id,
        'slug' => 'dam-cuoi-moi-hom-nay',
        'title' => 'Đám cưới mới hôm nay',
        'groom_name' => 'C',
        'bride_name' => 'D',
        'budget_total_vnd' => 200_000_000,
        'guest_target' => 200,
    ]);

    // Dry-run không xóa dữ liệu thật
    Artisan::call('mayhen:prune-expired-tools', ['--months' => 6, '--dry-run' => true]);
    expect(WeddingProject::count())->toBe(2);
    expect(ToolRetentionArchive::count())->toBe(0);

    // Chạy thật: lưu phân tích & xóa đúng bản ghi quá hạn 6 tháng
    Artisan::call('mayhen:prune-expired-tools', ['--months' => 6]);
    expect(WeddingProject::where('id', $expired->id)->exists())->toBeFalse();
    expect(WeddingProject::where('id', $fresh->id)->exists())->toBeTrue();
    expect(ToolRetentionArchive::where('source_record_id', $expired->id)->where('tool_key', 'wedding_journey')->exists())->toBeTrue();
});

test('admin tools governance hub renders all 4 tabs and exports CSV for admin users', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get('/admin/tools-hub?tab=records')->assertOk()->assertSee('Trung Tâm Quản Trị Hệ Sinh Thái 9 Công Cụ');
    $this->actingAs($admin)->get('/admin/tools-hub?tab=activities')->assertOk();
    $this->actingAs($admin)->get('/admin/tools-hub?tab=consents')->assertOk();
    $this->actingAs($admin)->get('/admin/tools-hub?tab=retention')->assertOk();

    $this->actingAs($admin)->get('/admin/tools-hub/export/archives')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

test('all 9 dedicated admin tool module URLs render cleanly with detail view, CSV export, and archive-delete', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $modules = [
        'family-tree',
        'iching',
        'tuvi',
        'numerology',
        'tarot',
        'calendar',
        'bazi',
        'marriage-compatibility',
        'wedding-journey',
    ];

    foreach ($modules as $slug) {
        $this->actingAs($admin)->get("/admin/{$slug}")->assertOk();
    }

    $this->actingAs($admin)->get('/admin/family-tree/export-csv')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $project = WeddingProject::create([
        'user_id' => $admin->id,
        'slug' => 'admin-inspect-demo',
        'title' => 'Dự án kiểm tra Admin Detail',
        'groom_name' => 'Nam',
        'bride_name' => 'Linh',
        'budget_total_vnd' => 160_000_000,
        'guest_target' => 160,
    ]);

    $this->actingAs($admin)->get("/admin/wedding-journey/{$project->id}")
        ->assertOk()
        ->assertSee('Dự án kiểm tra Admin Detail');

    $this->actingAs($admin)->delete("/admin/wedding-journey/{$project->id}")
        ->assertRedirect('/admin/wedding-journey');

    expect(WeddingProject::where('id', $project->id)->exists())->toBeFalse();
    expect(ToolRetentionArchive::where('source_record_id', $project->id)->where('tool_key', 'wedding_journey')->exists())->toBeTrue();
});

test('AI-ready insight collector stores clean per-tool inputs and analysis while stripping junk and sensitive fields', function () {
    $this->postJson('/xem-ngay-cuoi/tim-ngay', [
        'year' => 2026,
        'month' => 12,
        'activity' => 'le_thanh_hon',
        'weekends_only' => true,
        'groom_year' => 1996,
        'bride_year' => 1998,
        '_token' => 'secret_csrf_should_be_stripped',
        'password' => 'should_never_be_saved',
        'empty_junk' => '',
        'image_base64' => 'data:image/png;base64,iVBORw0KGgo=',
    ])->assertOk();

    $snap = ToolInsightSnapshot::where('tool_key', 'wedding_date')->latest('id')->first();
    expect($snap)->not->toBeNull();
    expect($snap->region_or_topic)->toBe('le_thanh_hon');
    expect($snap->user_inputs_json)->toHaveKey('groom_year', 1996);
    expect($snap->user_inputs_json)->not->toHaveKey('_token');
    expect($snap->user_inputs_json)->not->toHaveKey('password');
    expect($snap->user_inputs_json)->not->toHaveKey('empty_junk');
    expect($snap->user_inputs_json)->not->toHaveKey('image_base64');
    expect($snap->analysis_summary_json)->toHaveKey('summary');

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get('/admin/tools-hub?tab=insights&insight_tool=wedding_date')->assertOk();
    $this->actingAs($admin)->get('/admin/tools-hub/export-ai-jsonl/wedding_date')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/x-ndjson; charset=UTF-8')
        ->assertSee('"tool_key":"wedding_date"', false);
});

test('admin can set and remove 1200x600 social banner per tool and client head emits og:image 1200x600', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->post('/admin/wedding-journey/social-banner', [
        'banner_url' => '/storage/images/client/banners/tools/custom-wedding-1200x600.webp',
    ])->assertRedirect();

    $this->get('/xem-ngay-cuoi')
        ->assertOk()
        ->assertSee('custom-wedding-1200x600.webp', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="600">', false);

    // Gỡ banner
    $this->actingAs($admin)->post('/admin/wedding-journey/social-banner', [
        'remove_banner' => true,
    ])->assertRedirect();

    $this->get('/xem-ngay-cuoi')
        ->assertOk()
        ->assertDontSee('custom-wedding-1200x600.webp', false);

    // Cài đặt banner 1200x600 riêng cho các trang SEO khác qua /admin/seo
    $this->actingAs($admin)->get('/admin/seo')
        ->assertOk()
        ->assertSee('Quản Lý Banner Mạng Xã Hội Riêng Chuẩn 1200×600', false);

    $this->actingAs($admin)->post('/admin/seo/social-banner/pricing', [
        'banner_url' => '/storage/images/client/banners/seo/pricing-1200x600.webp',
    ])->assertRedirect();

    $this->actingAs($admin)->post('/admin/seo/social-banner/caoly', [
        'banner_url' => '/storage/images/client/banners/seo/caoly-1200x600.webp',
    ])->assertRedirect();

    $this->get('/bang-gia')
        ->assertOk()
        ->assertSee('pricing-1200x600.webp', false)
        ->assertSee('<meta property="og:image:width" content="1200">', false)
        ->assertSee('<meta property="og:image:height" content="600">', false);

    $this->get('/cao-ly-dau-hinh')
        ->assertOk()
        ->assertSee('caoly-1200x600.webp', false)
        ->assertDontSee('pricing-1200x600.webp', false);
});
