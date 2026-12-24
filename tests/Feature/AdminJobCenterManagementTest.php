<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->superAdmin = User::factory()->create([
        'name' => 'Super Administrator',
        'email' => 'superadmin@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Khách Hàng',
        'email' => 'customer-job@gmail.com',
        'role' => 'customer',
    ]);
});

test('it prevents unauthorized users from accessing job center', function () {
    $this->get(route('admin.jobs.index'))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->customer)
        ->get(route('admin.jobs.index'))
        ->assertRedirect(route('admin.login'));
});

test('it allows super admin to view job center index with kpis', function () {
    $response = $this->actingAs($this->superAdmin)
        ->get(route('admin.jobs.index'));

    $response->assertSuccessful();
    $response->assertSee('Job Center');
    $response->assertSee('Tác Vụ Lỗi');
    $response->assertSee('Hàng Đợi');
    $response->assertSee('Active Batches');
});

test('it displays job batches list with progress calculation', function () {
    $batchId = (string) Str::uuid();

    DB::table('job_batches')->insert([
        'id' => $batchId,
        'name' => 'Nhập Danh Sách Khách Mời Tiệc Cưới',
        'total_jobs' => 100,
        'pending_jobs' => 25,
        'failed_jobs' => 2,
        'failed_job_ids' => json_encode(['job-1', 'job-2']),
        'options' => serialize([]),
        'cancelled_at' => null,
        'created_at' => now()->timestamp,
        'finished_at' => null,
    ]);

    $response = $this->actingAs($this->superAdmin)
        ->get(route('admin.jobs.index', ['tab' => 'batches']));

    $response->assertSuccessful();
    $response->assertSee('Nhập Danh Sách Khách Mời Tiệc Cưới');
    $response->assertSee('75%'); // (100 - 25) / 100
    $response->assertSee('Đang Xử Lý');
});

test('it displays failed jobs list and categorizes job types', function () {
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'emails',
        'payload' => json_encode([
            'displayName' => 'App\Jobs\SendWeddingInvitationEmailJob',
            'job' => 'App\Jobs\SendWeddingInvitationEmailJob',
            'attempts' => 3,
        ]),
        'exception' => "Connection timeout at line 42 with password='secret_db_password_123' and bearer abc123def",
        'failed_at' => now(),
    ]);

    $response = $this->actingAs($this->superAdmin)
        ->get(route('admin.jobs.index', ['tab' => 'failed']));

    $response->assertSuccessful();
    $response->assertSee('SendWeddingInvitationEmailJob');
    $response->assertSee('Thư Điện Tử (Email)');
    $response->assertSee('emails');
    $response->assertSee('Nhạy Cảm (Idempotency)');
});

test('it sanitizes secrets and credentials from exception details', function () {
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode([
            'displayName' => 'App\Jobs\ProcessPaymentWebhookJob',
        ]),
        'exception' => "Error connecting with sepay_token='super_secret_token_xyz' and password=\"my_hidden_pass\"",
        'failed_at' => now(),
    ]);

    $response = $this->actingAs($this->superAdmin)
        ->getJson(route('admin.jobs.details', $uuid));

    $response->assertSuccessful();
    $response->assertJson([
        'success' => true,
    ]);

    $content = $response->getContent();
    expect($content)->not->toContain('super_secret_token_xyz');
    expect($content)->not->toContain('my_hidden_pass');
    expect($content)->toContain('sepay_token=********');
    expect($content)->toContain('password=********');
});

test('it allows admin to retry a failed job', function () {
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode([
            'displayName' => 'App\Jobs\GenerateWeddingQrCodeJob',
        ]),
        'exception' => 'Some fatal error',
        'failed_at' => now(),
    ]);

    $response = $this->actingAs($this->superAdmin)
        ->post(route('admin.jobs.retry', $uuid));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('it allows admin to delete a failed job', function () {
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => 'App\Jobs\SomeJob']),
        'exception' => 'Some error',
        'failed_at' => now(),
    ]);

    $response = $this->actingAs($this->superAdmin)
        ->delete(route('admin.jobs.destroy', $uuid));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('failed_jobs', ['uuid' => $uuid]);
});

test('it allows admin to cancel an active job batch', function () {
    $batchId = (string) Str::uuid();

    DB::table('job_batches')->insert([
        'id' => $batchId,
        'name' => 'Lô Xuất Kỷ Niệm Cưới .ZIP',
        'total_jobs' => 10,
        'pending_jobs' => 5,
        'failed_jobs' => 0,
        'failed_job_ids' => json_encode([]),
        'options' => serialize([]),
        'cancelled_at' => null,
        'created_at' => now()->timestamp,
        'finished_at' => null,
    ]);

    $response = $this->actingAs($this->superAdmin)
        ->post(route('admin.jobs.batches.cancel', $batchId));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $batch = DB::table('job_batches')->where('id', $batchId)->first();
    expect($batch->cancelled_at)->not->toBeNull();
});

test('it allows admin to purge all failed jobs', function () {
    DB::table('failed_jobs')->insert([
        [
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'Job 1']),
            'exception' => 'Error 1',
            'failed_at' => now(),
        ],
        [
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'Job 2']),
            'exception' => 'Error 2',
            'failed_at' => now(),
        ],
    ]);

    expect(DB::table('failed_jobs')->count())->toBe(2);

    $response = $this->actingAs($this->superAdmin)
        ->post(route('admin.jobs.purge'));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(DB::table('failed_jobs')->count())->toBe(0);
});

test('it allows admin to export failed jobs error report to csv', function () {
    $uuid = (string) Str::uuid();

    DB::table('failed_jobs')->insert([
        'uuid' => $uuid,
        'connection' => 'database',
        'queue' => 'emails',
        'payload' => json_encode([
            'displayName' => 'App\Jobs\SendWeddingInvitationEmailJob',
        ]),
        'exception' => 'Gặp lỗi SMTP server không phản hồi',
        'failed_at' => now(),
    ]);

    $response = $this->actingAs($this->superAdmin)
        ->get(route('admin.jobs.export_errors'));

    $response->assertSuccessful();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $content = $response->streamedContent();

    expect($content)->toContain($uuid);
    expect($content)->toContain('SendWeddingInvitationEmailJob');
    expect($content)->toContain('Thư Điện Tử (Email)');
});
