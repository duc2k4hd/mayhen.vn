<?php

use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingGift;
use App\Models\WeddingWish;
use App\Services\AuditLogger;
use App\Services\WeddingArchiveExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'slug' => 'test-archive-template',
        'name' => 'Test Archive Template',
        'category' => 'classic',
        'thumbnail_url' => '/assets/sample.jpg',
        'is_active' => true,
    ]);

    $this->user = User::factory()->create();
    $this->wedding = Wedding::create([
        'user_id' => $this->user->id,
        'groom_name' => 'Quốc Huy',
        'bride_name' => 'Thảo My',
        'wedding_date' => now()->addMonth(),
        'love_story' => 'Hành trình 5 năm yêu thương đơm hoa kết trái.',
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'quoc-huy-thao-my-archive',
        'title' => 'Thiệp cưới Quốc Huy & Thảo My',
        'is_published' => true,
        'content_payload' => [
            'hero' => ['title' => 'Lễ Thành Hôn'],
        ],
    ]);

    // Tạo lời chúc
    WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Bác Hai Sài Gòn',
        'message' => 'Chúc hai cháu trăm năm hạnh phúc, con đàn cháu đống!',
        'reply' => 'Dạ chúng cháu cảm ơn Bác Hai nhiều ạ!',
        'is_approved' => true,
    ]);

    // Tạo khách mời RSVP
    $guest = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Nguyễn Văn An',
        'phone' => '0901234567',
        'group_name' => 'Bạn Chú Rể',
        'expected_attendees' => 2,
    ]);

    GuestResponse::create([
        'wedding_id' => $this->wedding->id,
        'guest_id' => $guest->id,
        'guest_name' => 'Nguyễn Văn An',
        'phone' => '0901234567',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
    ]);

    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'guest_id' => $guest->id,
        'sender_name' => 'Nguyễn Văn An',
        'amount' => 500000,
        'payment_method' => 'vietqr',
    ]);
});

test('it creates valid zip archive with all expected files and utf8 bom csv', function () {
    $service = app(WeddingArchiveExportService::class);
    $result = $service->createArchive($this->invitation);

    expect(File::exists($result['zip_path']))->toBeTrue();
    expect($result['filename'])->toContain('Ky-Niem-Cuoi-quoc-huy-va-thao-my');
    expect($result['files_count'])->toBeGreaterThanOrEqual(5);
    expect($result['size_bytes'])->toBeGreaterThan(0);

    $zip = new ZipArchive;
    expect($zip->open($result['zip_path']))->toBeTrue();

    // Kiểm tra danh sách file trong ZIP
    $readme = $zip->getFromName('README.txt');
    expect($readme)->toContain('MÂY HẸN ATELIER');
    expect($readme)->toContain('Quốc Huy & Thảo My');

    $wishesCsv = $zip->getFromName('so-luu-but-loi-chuc.csv');
    expect(str_starts_with($wishesCsv, "\xEF\xBB\xBF"))->toBeTrue();
    expect($wishesCsv)->toContain('Bác Hai Sài Gòn');
    expect($wishesCsv)->toContain('Chúc hai cháu trăm năm hạnh phúc');
    expect($wishesCsv)->toContain('Dạ chúng cháu cảm ơn Bác Hai nhiều ạ!');

    $guestsCsv = $zip->getFromName('danh-sach-khach-moi-rsvp.csv');
    expect(str_starts_with($guestsCsv, "\xEF\xBB\xBF"))->toBeTrue();
    expect($guestsCsv)->toContain('Nguyễn Văn An');
    expect($guestsCsv)->toContain('Tham dự');
    expect($guestsCsv)->toContain('500.000 đ');

    $weddingJson = $zip->getFromName('thong-tin-ngay-cuoi.json');
    $decoded = json_decode($weddingJson, true);
    expect($decoded['wedding']['groom_name'])->toBe('Quốc Huy');
    expect($decoded['wedding']['bride_name'])->toBe('Thảo My');
    expect($decoded['stats']['total_wishes'])->toBe(1);
    expect($decoded['stats']['attending_guests'])->toBe(1);

    $offlineHtml = $zip->getFromName('so-luu-niem-offline.html');
    expect($offlineHtml)->toContain('Sổ Kỷ Niệm Hôn Lễ Trọn Đời');
    expect($offlineHtml)->toContain('Quốc Huy &amp; Thảo My');
    expect($offlineHtml)->toContain('Bác Hai Sài Gòn');

    $zip->close();
    @unlink($result['zip_path']);
});

test('it allows owner to download wedding archive zip via account route', function () {
    $response = $this->actingAs($this->user)
        ->get(route('account.invitations.download_archive', $this->invitation->id));

    $response->assertSuccessful();
    $response->assertHeader('Content-Type', 'application/zip');
    expect($response->headers->get('Content-Disposition'))->toContain('attachment;');
    expect($response->headers->get('Content-Disposition'))->toContain('.zip');
});

test('it allows guest owner with session token to download archive via public route', function () {
    $response = $this->withSession(['owned_invitation_slugs' => [$this->invitation->slug]])
        ->get(route('invitation.download_archive', $this->invitation->slug));

    $response->assertSuccessful();
    $response->assertHeader('Content-Type', 'application/zip');
});

test('it blocks stranger without ownership from downloading archive with http 403', function () {
    $stranger = User::factory()->create();

    // 1. Stranger đăng nhập thử tải qua account route
    $this->actingAs($stranger)
        ->get(route('account.invitations.download_archive', $this->invitation->id))
        ->assertForbidden();

    // 2. Khách vãng lai không có session thử tải qua public route
    $this->get(route('invitation.download_archive', $this->invitation->slug))
        ->assertForbidden();
});

test('it logs audit log when wedding archive is exported by owner', function () {
    $this->actingAs($this->user)
        ->get(route('account.invitations.download_archive', $this->invitation->id))
        ->assertSuccessful();

    $logs = AuditLogger::getRecentLogs(10, 'WEDDING_ARCHIVE_EXPORTED');
    expect($logs)->not->toBeEmpty();
    expect((int) $logs[0]['target_id'])->toBe($this->invitation->id);
});
