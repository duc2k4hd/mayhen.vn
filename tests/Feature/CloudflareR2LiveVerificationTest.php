<?php

declare(strict_types=1);

use App\Http\Controllers\Client\InvitationEditorController;
use App\Services\CloudflareR2StorageService;
use App\Services\InvitationPersistenceService;
use Dotenv\Dotenv;
use Illuminate\Http\UploadedFile;

test('upload ảnh khi tạo thiệp bắt buộc ưu tiên lưu lên Cloudflare R2', function () {
    config([
        'filesystems.disks.r2.key' => 'test_key',
        'filesystems.disks.r2.secret' => 'test_secret',
        'filesystems.disks.r2.bucket' => 'mayhen',
        'filesystems.disks.r2.url' => 'https://media.mayhen.vn',
        'filesystems.disks.r2.account_id' => 'test_account',
        'filesystems.disks.r2.endpoint' => 'https://test_account.r2.cloudflarestorage.com',
    ]);

    app()->bind(CloudflareR2StorageService::class, fn () => new class extends CloudflareR2StorageService
    {
        public function putObject(string $path, string $content, string $mimeType = 'application/octet-stream'): bool
        {
            return true;
        }
    });
    app()->forgetInstance(InvitationPersistenceService::class);
    app()->forgetInstance(InvitationEditorController::class);

    $fakeImage = UploadedFile::fake()->image('Ảnh Cưới Đà Lạt 01.jpg', 400, 400);

    $resOk = $this->postJson(route('invitation.uploadAsset'), [
        'file' => $fakeImage,
    ]);

    $resOk->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('disk', 'r2');

    expect((string) $resOk->json('file_url'))->toStartWith('https://media.mayhen.vn/weddings/photos/');
    expect((string) $resOk->json('file_name'))->toContain('anh-cuoi-da-lat-01');
});

test('khi Cloudflare R2 lỗi thì upload ảnh tạo thiệp mới fallback về storage hệ thống', function () {
    config([
        'filesystems.disks.r2.key' => 'test_key',
        'filesystems.disks.r2.secret' => 'test_secret',
        'filesystems.disks.r2.bucket' => 'mayhen',
        'filesystems.disks.r2.url' => 'https://media.mayhen.vn',
        'filesystems.disks.r2.account_id' => 'test_account',
        'filesystems.disks.r2.endpoint' => 'https://test_account.r2.cloudflarestorage.com',
    ]);

    app()->bind(CloudflareR2StorageService::class, fn () => new class extends CloudflareR2StorageService
    {
        public function putObject(string $path, string $content, string $mimeType = 'application/octet-stream'): bool
        {
            return false;
        }
    });
    app()->forgetInstance(InvitationPersistenceService::class);
    app()->forgetInstance(InvitationEditorController::class);

    $fakeImageFallback = UploadedFile::fake()->image('fallback.jpg', 300, 300);

    $resFallback = $this->postJson(route('invitation.uploadAsset'), [
        'file' => $fakeImageFallback,
    ]);

    $resFallback->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('disk', 'public');

    expect((string) $resFallback->json('relative_path'))->toStartWith('/storage/weddings/photos/');
});

test('kiểm tra thực tế (LIVE) upload ảnh lên Cloudflare R2 và xem được ảnh qua https://media.mayhen.vn', function () {
    // Nạp trực tiếp cấu hình R2 từ .env (vì phpunit.xml cố tình để trống khóa R2 cho các suite test thông thường)
    $envPath = base_path('.env');
    if (is_file($envPath)) {
        $envVars = Dotenv::parse((string) file_get_contents($envPath));
        $accountId = trim((string) ($envVars['CLOUDFLARE_ACCOUNT_ID'] ?? ''));
        config([
            'filesystems.disks.r2.key' => $envVars['CLOUDFLARE_R2_ACCESS_KEY_ID'] ?? '',
            'filesystems.disks.r2.secret' => $envVars['CLOUDFLARE_R2_SECRET_ACCESS_KEY'] ?? '',
            'filesystems.disks.r2.bucket' => $envVars['CLOUDFLARE_R2_BUCKET_NAME'] ?? 'mayhen',
            'filesystems.disks.r2.url' => $envVars['CLOUDFLARE_R2_PUBLIC_URL'] ?? 'https://media.mayhen.vn',
            'filesystems.disks.r2.account_id' => $accountId,
            'filesystems.disks.r2.endpoint' => $accountId !== '' ? "https://{$accountId}.r2.cloudflarestorage.com" : null,
        ]);
    }

    $r2 = new CloudflareR2StorageService;

    if (! $r2->isConfigured()) {
        $this->markTestSkipped('Kiểm tra LIVE: chỉ chạy khi .env có khóa Cloudflare R2 thật.');
    }

    // Ảnh PNG 1x1 pixel hợp lệ
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $testFilename = 'live-test-'.now()->format('YmdHis').'-'.uniqid().'.png';

    $uploadResult = $r2->upload($pngBytes, 'diagnostics', $testFilename);

    expect($uploadResult['success'])->toBeTrue();
    expect($uploadResult['disk'])->toBe('r2', 'Upload không lên được Cloudflare R2 (đang bị fallback về local). Hãy kiểm tra CLOUDFLARE_R2_BUCKET_NAME và storage/logs/laravel.log.');
    expect($uploadResult['url'])->toStartWith('https://media.mayhen.vn/diagnostics/');

    // Xác minh ảnh thực sự xem được công khai từ Cloudflare CDN (HTTP 200 & đúng dữ liệu ảnh)
    $ch = curl_init($uploadResult['url']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $downloadedBody = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

    // Dọn dẹp tệp thử nghiệm trên R2 sau khi đọc xong
    $deleted = $r2->delete($uploadResult['url']);

    expect($httpCode)->toBe(200, "Không xem được ảnh qua URL công khai {$uploadResult['url']} (HTTP {$httpCode}).");
    expect($contentType)->toContain('image/png');
    expect($downloadedBody)->toBe($pngBytes);
    expect($deleted)->toBeTrue();
});
