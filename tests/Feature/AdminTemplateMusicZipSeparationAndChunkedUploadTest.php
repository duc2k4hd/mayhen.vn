<?php

use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\WeddingMusicService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

function makeDummyMp3Bytes(string $tag = 'MAYHEN'): string
{
    return "ID3\x03\x00\x00\x00\x00\x00\x20".str_pad($tag, 2048, "\xFF\xFB\x90\x00");
}

test('admin template-music zip tab renders separated Library and Template Music sections', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.template_music.index', ['tab' => 'zip']))
        ->assertOk()
        ->assertSee('PHẦN 1 • KHO NHẠC THƯ VIỆN')
        ->assertSee('PHẦN 2 • NHẠC CỦA MẪU THIỆP')
        ->assertSee('data-tmusic-chunked-import="library"', false)
        ->assertSee('data-tmusic-chunked-import="template_music"', false)
        ->assertSee(route('admin.template_music.export_template_zip'), false);
});

test('library ZIP export and template music ZIP export are strictly separated', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    /** @var WeddingMusicService $musicService */
    $musicService = app(WeddingMusicService::class);

    $testArtist = '__TestArtist_'.Str::random(6);
    $testArtistDir = $musicService->getMusicBasePath().DIRECTORY_SEPARATOR.$testArtist;
    $testSlug = 'test-tpl-music-'.Str::lower(Str::random(6));
    $testTplAssetsDir = resource_path("views/client/invitations/{$testSlug}/assets");

    $template = null;

    try {
        File::ensureDirectoryExists($testArtistDir);
        File::put($testArtistDir.DIRECTORY_SEPARATOR.'Khuc Hat Test.mp3', makeDummyMp3Bytes('LIB1'));
        $musicService->buildIndex();

        File::ensureDirectoryExists($testTplAssetsDir);
        File::put($testTplAssetsDir.DIRECTORY_SEPARATOR.'wedding-song.mp3', makeDummyMp3Bytes('TPL1'));

        $template = InvitationTemplate::create([
            'slug' => $testSlug,
            'name' => 'Mẫu Test Nhạc Riêng',
            'category' => 'classic',
            'thumbnail_url' => '/assets/client/images/demo.webp',
            'is_active' => true,
            'default_config' => [
                'music_url' => '/storage/client/musics/singer/'.rawurlencode($testArtist).'/'.rawurlencode('Khuc Hat Test.mp3'),
            ],
        ]);
        // 1. Xuất ZIP Kho Thư Viện (theo ca sĩ test) -> KHÔNG chứa templates/* và KHÔNG nhồi template_music_map
        $libRes = $this->actingAs($admin)->post(route('admin.template_music.export_zip'), [
            'scope' => 'artist',
            'artist' => $testArtist,
        ]);
        $libRes->assertOk();
        $libZipPath = $libRes->baseResponse->getFile()->getPathname();

        $zip1 = new ZipArchive;
        expect($zip1->open($libZipPath))->toBeTrue();
        $libEntries = [];
        for ($i = 0; $i < $zip1->numFiles; $i++) {
            $libEntries[] = $zip1->getNameIndex($i);
        }
        $libManifest = json_decode((string) $zip1->getFromName('manifest.json'), true);
        $zip1->close();
        @unlink($libZipPath);

        expect($libManifest['archive_kind'] ?? null)->toBe('library')
            ->and($libManifest['template_music_map'] ?? [])->toBeEmpty()
            ->and($libManifest['template_default_audios'] ?? [])->toBeEmpty()
            ->and(collect($libEntries)->contains(fn (string $e) => str_contains($e, "singer/{$testArtist}/Khuc Hat Test.mp3")))->toBeTrue()
            ->and(collect($libEntries)->contains(fn (string $e) => str_starts_with($e, 'templates/')))->toBeFalse();

        // 2. Xuất RIÊNG ZIP Nhạc Của Mẫu Thiệp -> CHỈ chứa templates/{slug}/* + template_music_map, 0 lẫn Kho Thư Viện
        $tplRes = $this->actingAs($admin)->post(route('admin.template_music.export_template_zip'), [
            'include_builtin_files' => '1',
            'include_template_map' => '1',
            'template_slugs' => [$testSlug],
        ]);
        $tplRes->assertOk();
        $tplZipPath = $tplRes->baseResponse->getFile()->getPathname();

        $zip2 = new ZipArchive;
        expect($zip2->open($tplZipPath))->toBeTrue();
        $tplEntries = [];
        for ($i = 0; $i < $zip2->numFiles; $i++) {
            $tplEntries[] = $zip2->getNameIndex($i);
        }
        $tplManifest = json_decode((string) $zip2->getFromName('manifest.json'), true);
        $zip2->close();
        @unlink($tplZipPath);

        expect($tplManifest['archive_kind'] ?? null)->toBe('template_music')
            ->and($tplManifest['template_music_map'][$testSlug] ?? null)->toContain($testArtist)
            ->and(collect($tplEntries)->contains("templates/{$testSlug}/wedding-song.mp3"))->toBeTrue()
            ->and(collect($tplEntries)->contains(fn (string $e) => str_starts_with($e, 'singer/')))->toBeFalse();
    } finally {
        File::deleteDirectory($testArtistDir);
        File::deleteDirectory(resource_path("views/client/invitations/{$testSlug}"));
        $template->delete();
        $musicService->buildIndex();
    }
});

test('chunked ZIP upload imports library tracks across batches without touching templates and enforces session ownership', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);
    /** @var WeddingMusicService $musicService */
    $musicService = app(WeddingMusicService::class);

    $testArtist = '__ChunkArtist_'.Str::random(6);
    $testArtistDir = $musicService->getMusicBasePath().DIRECTORY_SEPARATOR.$testArtist;
    $tmpZipPath = storage_path('app/private/tmp-music-zips/test_chunk_lib_'.Str::random(8).'.zip');
    File::ensureDirectoryExists(dirname($tmpZipPath));
    File::ensureDirectoryExists(dirname($tmpZipPath));

    // Tạo gói ZIP gồm 15 bài hát (> PROCESS_BATCH_SIZE = 12 để test chạy nhiều lô) + 1 mục templates/* phải bị bỏ qua + 1 file PHP độc hại
    $zip = new ZipArchive;
    expect($zip->open($tmpZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    for ($n = 1; $n <= 15; $n++) {
        $entryName = "singer/{$testArtist}/Bai Hat {$n}.mp3";
        $zip->addFromString($entryName, makeDummyMp3Bytes("SONG_{$n}"));
        $zip->setCompressionName($entryName, ZipArchive::CM_STORE);
    }
    $zip->addFromString('templates/some-template/wedding-song.mp3', makeDummyMp3Bytes('TPL_SHOULD_IGNORE'));
    $zip->addFromString("singer/{$testArtist}/shell.mp3", '<?php echo "hack"; ?>');
    $zip->close();

    try {
        $rawBytes = (string) File::get($tmpZipPath);
        $chunkSize = 10000; // Chia thành nhiều mảnh nhỏ để test ghép mảnh streaming
        $chunks = str_split($rawBytes, $chunkSize);
        $totalChunks = count($chunks);
        expect($totalChunks)->toBeGreaterThan(2);

        // Bước 1: Init phiên
        $initRes = $this->actingAs($admin)->postJson(route('admin.template_music.zip_session.init'), [
            'mode' => 'library',
            'filename' => 'mayhen-template-music-full-legacy.zip',
            'total_size' => strlen($rawBytes),
            'total_chunks' => $totalChunks,
            'conflict_mode' => 'overwrite',
        ])->assertOk()->assertJsonPath('ok', true);

        $uploadId = (string) $initRes->json('upload_id');
        expect($uploadId)->not->toBeEmpty();

        // Admin khác không được phép chèn mảnh vào phiên của người khác
        $this->actingAs($otherAdmin)->post(route('admin.template_music.zip_session.chunk'), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'chunk' => UploadedFile::fake()->createWithContent('part_0.bin', $chunks[0]),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Bước 2: Gửi lần lượt toàn bộ mảnh
        foreach ($chunks as $idx => $partBytes) {
            $this->actingAs($admin)->post(route('admin.template_music.zip_session.chunk'), [
                'upload_id' => $uploadId,
                'chunk_index' => $idx,
                'chunk' => UploadedFile::fake()->createWithContent("part_{$idx}.bin", $partBytes),
            ], ['Accept' => 'application/json'])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('chunk_index', $idx);
        }

        // Bước 3: Giải nén theo lô (12 tệp/lượt -> cần đúng 2 lượt cho 16 mục hợp lệ/không hợp lệ)
        $offset = 0;
        $batchCalls = 0;
        $finalPayload = null;
        do {
            $batchRes = $this->actingAs($admin)->postJson(route('admin.template_music.zip_session.process'), [
                'upload_id' => $uploadId,
                'offset' => $offset,
            ])->assertOk()->assertJsonPath('ok', true);

            $batchCalls++;
            if ($batchRes->json('done') === true) {
                $finalPayload = $batchRes->json();
                break;
            }
            $offset = (int) $batchRes->json('next_offset');
        } while ($batchCalls < 10);

        expect($batchCalls)->toBe(2)
            ->and($finalPayload)->not->toBeNull()
            ->and($finalPayload['stats']['imported'] ?? 0)->toBe(15)
            ->and($finalPayload['stats']['skipped_invalid'] ?? 0)->toBe(1);

        // Thư mục phiên tạm phải được dọn sạch hoàn toàn sau khi xong
        expect(File::isDirectory(storage_path("app/private/tmp-music-zips/sessions/{$uploadId}")))->toBeFalse();

        // Đủ 15 bài hát trong kho và tuyệt đối không ghi shell.mp3
        expect(File::exists($testArtistDir.DIRECTORY_SEPARATOR.'Bai Hat 1.mp3'))->toBeTrue()
            ->and(File::exists($testArtistDir.DIRECTORY_SEPARATOR.'Bai Hat 15.mp3'))->toBeTrue()
            ->and(File::exists($testArtistDir.DIRECTORY_SEPARATOR.'shell.mp3'))->toBeFalse();
    } finally {
        @unlink($tmpZipPath);
        File::deleteDirectory($testArtistDir);
        $musicService->buildIndex();
    }
});

test('chunked ZIP upload for template_music restores built-in audio and applies template_music_map without polluting library', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    /** @var WeddingMusicService $musicService */
    $musicService = app(WeddingMusicService::class);

    $testSlug = 'test-restore-tpl-'.Str::lower(Str::random(6));
    $tplDir = resource_path("views/client/invitations/{$testSlug}");
    $expectedAudioPath = $tplDir.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'audio'.DIRECTORY_SEPARATOR.'wedding-melody.mp3';
    $fakeLibArtist = '__ShouldNotImport_'.Str::random(6);
    $fakeLibDir = $musicService->getMusicBasePath().DIRECTORY_SEPARATOR.$fakeLibArtist;

    $template = InvitationTemplate::create([
        'slug' => $testSlug,
        'name' => 'Mẫu Test Khôi Phục Nhạc',
        'category' => 'classic',
        'thumbnail_url' => '/assets/client/images/demo.webp',
        'is_active' => true,
        'default_config' => ['music_url' => ''],
    ]);

    $tmpZipPath = storage_path('app/private/tmp-music-zips/test_chunk_tpl_'.Str::random(8).'.zip');
    File::ensureDirectoryExists(dirname($tmpZipPath));
    File::ensureDirectoryExists(dirname($tmpZipPath));

    $zip = new ZipArchive;
    expect($zip->open($tmpZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString("templates/{$testSlug}/audio/wedding-melody.mp3", makeDummyMp3Bytes('RESTORED_TPL'));
    $zip->addFromString('templates/non-existent-slug-xyz/wedding-song.mp3', makeDummyMp3Bytes('INVALID_SLUG'));
    $zip->addFromString("singer/{$fakeLibArtist}/Ignore Me.mp3", makeDummyMp3Bytes('LIB_IGNORE'));
    $zip->addFromString('manifest.json', (string) json_encode([
        'archive_kind' => 'template_music',
        'template_music_map' => [
            $testSlug => "/mau-thiep/{$testSlug}/assets/audio/wedding-melody.mp3",
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $zip->close();

    try {
        $rawBytes = (string) File::get($tmpZipPath);
        $chunks = str_split($rawBytes, 4096);

        $initRes = $this->actingAs($admin)->postJson(route('admin.template_music.zip_session.init'), [
            'mode' => 'template_music',
            'filename' => 'mayhen-nhac-cua-mau-thiep-test.zip',
            'total_size' => strlen($rawBytes),
            'total_chunks' => count($chunks),
            'conflict_mode' => 'overwrite',
            'restore_builtin_files' => true,
            'apply_template_map' => true,
        ])->assertOk()->assertJsonPath('ok', true);

        $uploadId = (string) $initRes->json('upload_id');

        foreach ($chunks as $idx => $partBytes) {
            $this->actingAs($admin)->post(route('admin.template_music.zip_session.chunk'), [
                'upload_id' => $uploadId,
                'chunk_index' => $idx,
                'chunk' => UploadedFile::fake()->createWithContent("part_{$idx}.bin", $partBytes),
            ], ['Accept' => 'application/json'])->assertOk();
        }

        $res = $this->actingAs($admin)->postJson(route('admin.template_music.zip_session.process'), [
            'upload_id' => $uploadId,
            'offset' => 0,
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('done', true);

        expect($res->json('stats.builtin_imported'))->toBe(1)
            ->and($res->json('stats.templates_updated'))->toBe(1)
            ->and($res->json('stats.skipped_invalid'))->toBe(1)
            ->and(File::exists($expectedAudioPath))->toBeTrue()
            ->and(File::isDirectory($fakeLibDir))->toBeFalse();

        $template->refresh();
        expect($template->default_config['music_url'] ?? null)->toBe("/mau-thiep/{$testSlug}/assets/audio/wedding-melody.mp3");
    } finally {
        @unlink($tmpZipPath);
        File::deleteDirectory($tplDir);
        File::deleteDirectory($fakeLibDir);
        $template->delete();
    }
});

test('cancelZipSession removes temporary uploaded chunk directory immediately', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $initRes = $this->actingAs($admin)->postJson(route('admin.template_music.zip_session.init'), [
        'mode' => 'library',
        'filename' => 'cancel-me.zip',
        'total_size' => 1024,
        'total_chunks' => 1,
        'conflict_mode' => 'skip',
    ])->assertOk();

    $uploadId = (string) $initRes->json('upload_id');
    $sessionDir = storage_path("app/private/tmp-music-zips/sessions/{$uploadId}");
    expect(File::isDirectory($sessionDir))->toBeTrue();

    $this->actingAs($admin)->postJson(route('admin.template_music.zip_session.cancel'), [
        'upload_id' => $uploadId,
    ])->assertOk()->assertJsonPath('ok', true);

    expect(File::isDirectory($sessionDir))->toBeFalse();
});
