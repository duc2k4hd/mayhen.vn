<?php

declare(strict_types=1);

use App\Models\BaziChart;
use App\Models\FamilyTree;
use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\NumerologyProfile;
use App\Models\NumerologyReading;
use App\Models\Order;
use App\Models\PaperInvitationScan;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\TuViChart;
use App\Models\TuViProfile;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingGift;
use App\Models\WeddingWish;
use App\Services\Admin\ToolsGovernanceService;
use App\Services\AuditLogger;
use App\Services\LogTailReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;

test('admin reschedule index, search, store, and csv export work without nonexistent weddings.title column', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Hoàng Minh',
        'bride_name' => 'Ngọc Anh',
        'wedding_date' => now()->addMonths(2)->toDateString(),
        'venue_name' => 'Diamond Palace',
    ]);

    Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Khách A',
        'guest_token' => Str::random(24),
    ]);

    $this->actingAs($admin)
        ->get('/admin/reschedule')
        ->assertOk()
        ->assertSee('Hoàng Minh &amp; Ngọc Anh', false);

    $this->actingAs($admin)
        ->post('/admin/reschedule', [
            'wedding_id' => $wedding->id,
            'new_date' => now()->addMonths(3)->toDateString(),
            'new_venue' => 'Lotte Center',
            'reason' => 'Điều chỉnh theo lịch gia đình',
            'rsvp_action' => 'keep_existing',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->get('/admin/reschedule?q=Hoàng')
        ->assertOk()
        ->assertSee('Hoàng Minh &amp; Ngọc Anh', false);

    $this->actingAs($admin)
        ->get('/admin/reschedule/export-csv?q=Hoàng')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

test('admin keepsakes search, detail page, and wrap-up archive export use real guest_responses and wedding_gifts columns', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Tuấn Kiệt',
        'bride_name' => 'Thanh Mai',
        'wedding_date' => now()->subDays(10)->toDateString(),
        'venue_name' => 'Sảnh Hoàng Gia',
    ]);

    $guest = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Nguyễn Văn Hùng',
        'phone' => '0901234567',
        'group_name' => 'Bạn chú rể',
        'expected_attendees' => 2,
    ]);

    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $guest->id,
        'guest_name' => $guest->name,
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
    ]);

    WeddingWish::create([
        'wedding_id' => $wedding->id,
        'name' => 'Cô Ba',
        'message' => 'Chúc trăm năm hạnh phúc',
        'is_approved' => true,
    ]);

    WeddingGift::create([
        'wedding_id' => $wedding->id,
        'sender_name' => 'Chú Tư',
        'sender_group' => 'Họ Nội',
        'amount' => 2000000,
        'payment_method' => 'bank_transfer',
        'notes' => 'Mừng tân hôn',
        'is_acknowledged' => true,
    ]);

    $this->actingAs($admin)
        ->get('/admin/keepsakes?q=Kiệt')
        ->assertOk()
        ->assertSee('Tuấn Kiệt &amp; Thanh Mai', false);

    $this->actingAs($admin)
        ->get("/admin/keepsakes/{$wedding->id}")
        ->assertOk()
        ->assertSee('1 / 1');

    $this->actingAs($admin)
        ->get("/admin/keepsakes/{$wedding->id}/export-archive")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
        ->assertSee('Mừng tân hôn');
});

test('admin paper scans index with records, search, and detail view render cleanly without missing view or wedding.title column', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Đức Thịnh',
        'bride_name' => 'Bảo Trâm',
        'wedding_date' => now()->addMonth()->toDateString(),
    ]);

    $scan = PaperInvitationScan::create([
        'user_id' => $user->id,
        'wedding_id' => $wedding->id,
        'image_path' => 'paper_scans/demo-scan.jpg',
        'raw_extracted_text' => 'Trân trọng kính mời tới dự lễ thành hôn',
        'parsed_data' => [
            'groom_name' => 'Đức Thịnh',
            'bride_name' => 'Bảo Trâm',
        ],
        'confidence_score' => 0.92,
        'status' => 'parsed',
    ]);

    $this->actingAs($admin)
        ->get('/admin/paper-scans')
        ->assertOk();

    $this->actingAs($admin)
        ->get('/admin/paper-scans?q=Thịnh')
        ->assertOk();

    $this->actingAs($admin)
        ->get("/admin/paper-scans/{$scan->id}")
        ->assertOk()
        ->assertSee("Lượt Quét Thiệp Giấy #{$scan->id}");
});

test('admin failed job details html view renders cleanly', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => 'App\\Jobs\\SendWeddingMail']),
        'exception' => 'RuntimeException: SMTP connection failed in /app/Services/Mailer.php:42',
        'failed_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get("/admin/system/jobs/{$uuid}/details")
        ->assertOk()
        ->assertSee($uuid)
        ->assertSee('SendWeddingMail');
});

test('admin family-tree and tool modules use real title/share columns, low query count, and bounded JSON selection', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['name' => 'Gia Chủ Thử Nghiệm']);

    $tree = FamilyTree::create([
        'user_id' => $user->id,
        'slug' => 'gia-pha-tran-van-'.Str::random(5),
        'title' => 'Gia Phả Họ Trần Test',
        'family_surname' => 'Trần',
        'members_json' => [['id' => 1, 'name' => 'Thủy Tổ', 'generation' => 1]],
        'visibility' => 'public',
        'is_published' => true,
    ]);

    $tuviProfile = TuViProfile::create([
        'user_id' => $user->id,
        'slug' => 'tv-'.Str::random(6),
        'nickname' => 'Hồ Sơ Tử Vi Nam',
        'gender_yin_yang' => 'duong_nam',
        'calendar_type' => 'solar',
        'birth_year' => 1995,
        'birth_month' => 5,
        'birth_day' => 10,
        'birth_hour' => 9,
        'birth_minute' => 0,
        'school_code' => 'nam_phai',
    ]);

    TuViChart::create([
        'profile_id' => $tuviProfile->id,
        'user_id' => $user->id,
        'slug' => 'la-so-'.Str::random(6),
        'input_hash' => sha1('tuvi-test-'.Str::random(6)),
        'viewed_year' => 2026,
        'focus_topic' => 'tong_quan',
        'chart_payload_json' => ['big' => str_repeat('x', 2000)],
        'patterns_json' => [],
        'interpretation_json' => [],
        'privacy_mode' => 'private',
    ]);

    $numProfile = NumerologyProfile::create([
        'user_id' => $user->id,
        'slug' => 'num-'.Str::random(6),
        'display_name' => 'Nguyễn Minh Thư',
        'full_birth_name' => 'NGUYEN MINH THU',
        'birth_date' => '1997-08-19',
    ]);

    NumerologyReading::create([
        'profile_id' => $numProfile->id,
        'user_id' => $user->id,
        'slug' => 'tsh-'.Str::random(6),
        'input_hash' => sha1('num-test-'.Str::random(6)),
        'viewed_year' => 2026,
        'focus_topic' => 'tong_quan',
        'calculation_payload_json' => ['life_path' => 7],
        'interpretation_json' => [],
        'privacy_mode' => 'private',
    ]);

    BaziChart::create([
        'user_id' => $user->id,
        'slug' => 'bazi-'.Str::random(6),
        'profile_name' => 'Bát Tự Hoàng Long',
        'gender' => 'male',
        'method_id' => 'standard',
        'engine_version' => 'bazi_v1.0',
        'rule_version' => '1.0.0',
        'calendar_version' => '1.0.0',
        'calculation_hash' => sha1('bazi-test-'.Str::random(6)),
        'day_master_label' => 'Giáp Mộc',
        'four_pillars_summary' => 'Giáp Tý / Bính Dần',
        'input_json' => ['year' => 1994],
        'chart_json' => ['pillars' => []],
    ]);

    ToolsGovernanceService::clearSchemaMemo();
    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($admin)
        ->get('/admin/family-tree')
        ->assertOk()
        ->assertSee('Gia Phả Họ Trần Test')
        ->assertSee('Đang mở');

    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    // Không quét các bảng công cụ khác khi vào riêng /admin/family-tree.
    // (Huy hiệu thanh bên đếm mỗi bảng một lần; bản thật có cache, khi test thì không.)
    foreach (['iching_readings', 'tuvi_charts', 'numerology_readings', 'tarot_readings', 'bazi_charts'] as $table) {
        expect($queries->filter(fn (string $sql) => str_contains($sql, 'from "'.$table.'"'))->count())->toBeLessThanOrEqual(1);
    }

    $this->actingAs($admin)
        ->get('/admin/family-tree?q=Ho Trần')
        ->assertOk();

    $this->actingAs($admin)
        ->post("/admin/family-tree/{$tree->id}/revoke-share")
        ->assertRedirect();

    expect($tree->fresh()->visibility)->toBe('password');
    expect($tree->fresh()->is_published)->toBeFalse();

    $this->actingAs($admin)->get('/admin/tuvi?q=Tử Vi Nam')->assertOk()->assertSee('Hồ Sơ Tử Vi Nam');
    $this->actingAs($admin)->get('/admin/numerology?q=Minh Thư')->assertOk()->assertSee('Nguyễn Minh Thư');
    $this->actingAs($admin)->get('/admin/bazi?q=Hoàng Long')->assertOk()->assertSee('Bát Tự Hoàng Long');
});

test('log tail reader returns newest matching entries from large jsonl without loading entire file', function () {
    $tempFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mayhen_tail_test_'.uniqid().'.jsonl';

    $fp = fopen($tempFile, 'wb');
    expect($fp)->not->toBeFalse();

    $filler = str_repeat('A', 2048);
    for ($i = 1; $i <= 3500; $i++) {
        fwrite($fp, json_encode([
            'id' => $i,
            'action' => $i % 2 === 0 ? 'EVEN_EVENT' : 'ODD_EVENT',
            'description' => "Log row #{$i} {$filler}",
        ], JSON_UNESCAPED_UNICODE)."\n");
    }
    fclose($fp);

    clearstatcache(true, $tempFile);
    expect(filesize($tempFile))->toBeGreaterThan(6 * 1024 * 1024);

    $recent = LogTailReader::readJsonLines(
        $tempFile,
        5,
        static fn (array $row): bool => ($row['action'] ?? '') === 'EVEN_EVENT'
    );

    @unlink($tempFile);

    expect($recent)->toHaveCount(5);
    expect($recent[0]['id'])->toBe(3500);
    expect($recent[4]['id'])->toBe(3492);

    // Đảm bảo AuditLogger::getRecentLogs hoạt động trơn tru trên đường dẫn storage
    expect(AuditLogger::getRecentLogs(5))->toBeArray();
});

test('admin views tolerate null user and plan relations without throwing error exception', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $order = new Order([
        'order_code' => 'MHTEST999',
        'amount' => 299000,
        'status' => 'pending',
    ]);
    $order->id = 999;
    $order->setRelation('user', null);
    $order->setRelation('plan', null);

    $planStub = Plan::make(['name' => 'Pro', 'price' => 299000]);
    expect($planStub->name)->toBe('Pro');

    $ticket = new SupportTicket([
        'ticket_code' => 'TK-999',
        'subject' => 'Yêu cầu kiểm tra',
        'category' => 'technical',
        'priority' => 'normal',
        'status' => 'open',
        'body' => 'Nội dung test',
    ]);
    $ticket->id = 999;
    $ticket->created_at = now();
    $ticket->setRelation('user', null);
    $ticket->setRelation('replies', collect());
    $ticket->setRelation('assignedStaff', null);

    $supportHtml = view('admin.pages.support.show', [
        'errors' => new ViewErrorBag,
        'ticket' => $ticket,
        'staffList' => collect(),
        'cannedResponses' => collect(),
    ])->render();

    expect($supportHtml)->toContain('Khách ẩn danh');

    $dashboardHtml = view('admin.pages.dashboard', [
        'errors' => new ViewErrorBag,
        'morningBrief' => [
            'greeting' => 'Chào buổi chiều, Admin!',
            'role' => 'admin',
            'role_title' => 'Tổng Chỉ Huy Vận Hành (Super Admin)',
            'date_str' => 'Thứ Sáu, 27/11/2026',
            'revenue_24h' => 0,
            'orders_24h' => 0,
            'today_weddings_count' => 0,
            'today_weddings' => collect(),
            'open_tickets_count' => 0,
            'pending_orders_count' => 1,
            'pending_wishes_count' => 0,
            'radar_high_risk_count' => 0,
        ],
        'totalRevenue' => 0,
        'paidOrdersCount' => 0,
        'totalInvitations' => 0,
        'publishedInvitations' => 0,
        'totalUsers' => 1,
        'totalGuests' => 0,
        'revenueLast7Days' => [],
        'maxDailyRevenue' => 1,
        'totalRsvps' => 0,
        'attendingRsvps' => 0,
        'attendanceRate' => 0,
        'recentOrders' => collect([$order]),
        'templates' => collect(),
        'recentAuditLogs' => [],
        'pendingOrdersCount' => 1,
        'pendingWishesCount' => 0,
        'lockedInvitationsCount' => 0,
        'radarKpis' => ['total_upcoming' => 0, 'high_risk_count' => 0, 'medium_risk_count' => 0, 'ready_count' => 0, 'avg_score' => 100],
        'highRiskWeddings' => collect(),
    ])->render();

    expect($dashboardHtml)->toContain('Khách vãng lai');
    expect($dashboardHtml)->toContain('Gói Dịch Vụ');
});
