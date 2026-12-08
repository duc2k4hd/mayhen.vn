<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseDjTrack;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class MetaverseMusicArchiveService
{
    public const MAX_ZIP_ENTRIES = 100;

    public const MAX_ZIP_FILE_BYTES = 314572800; // 300MB per DJ track

    public const MAX_ZIP_TOTAL_BYTES = 2147483648; // 2GB total

    public function __construct(
        protected MetaverseDjMusicService $djMusic
    ) {}

    /**
     * Đóng gói toàn bộ danh sách nhạc DJ & Sảnh 3D (metadata manifest.json + file âm thanh Private Storage) ra tệp ZIP.
     *
     * @return array{path: string, filename: string, track_count: int, file_count: int}
     */
    public function createExportZip(): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Máy chủ chưa bật tiện ích PHP ZipArchive.');
        }

        $tracks = MetaverseDjTrack::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($tracks->isEmpty()) {
            throw new \RuntimeException('Danh sách nhạc DJ & Sảnh 3D đang trống, chưa có bản nhạc nào để xuất ZIP.');
        }

        $tmpDir = storage_path('app/private/tmp-music-zips');
        File::ensureDirectoryExists($tmpDir);

        $downloadName = 'mayhen-metaverse-music-'.date('Ymd-His').'.zip';
        $zipPath = $tmpDir.DIRECTORY_SEPARATOR.'mv_export_'.Str::random(10).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Không thể khởi tạo tệp nén ZIP nhạc Sảnh 3D.');
        }

        $manifestTracks = [];
        $fileCount = 0;

        foreach ($tracks as $idx => $track) {
            $zipAudioPath = null;

            if ($track->source_type === MetaverseDjTrack::SOURCE_UPLOAD && $track->audio_path) {
                $localFull = $this->resolveExistingTrackPath($track);
                if ($localFull !== null && File::exists($localFull) && is_readable($localFull)) {
                    $ext = strtolower(pathinfo($localFull, PATHINFO_EXTENSION) ?: 'mp3');
                    $slug = Str::slug(Str::limit($track->title, 60, '')) ?: 'track-'.($idx + 1);
                    $zipAudioPath = sprintf('tracks/%03d_%s.%s', $idx + 1, $slug, $ext);
                    $zip->addFile($localFull, $zipAudioPath);
                    $zip->setCompressionName($zipAudioPath, ZipArchive::CM_STORE);
                    $fileCount++;
                }
            }

            $manifestTracks[] = [
                'title' => $track->title,
                'artist' => $track->artist,
                'category' => $track->category,
                'source_type' => $track->source_type,
                'external_url' => $track->external_url,
                'youtube_id' => $track->youtube_id,
                'duration_seconds' => (int) $track->duration_seconds,
                'bpm' => (int) $track->bpm,
                'sort_order' => (int) $track->sort_order,
                'is_active' => (bool) $track->is_active,
                'file_in_zip' => $zipAudioPath,
            ];
        }

        $manifest = [
            'type' => 'mayhen_metaverse_music_archive',
            'version' => '1.0',
            'exported_at' => now()->toIso8601String(),
            'track_count' => count($manifestTracks),
            'tracks' => $manifestTracks,
        ];

        $zip->addFromString('manifest.json', (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();

        return [
            'path' => $zipPath,
            'filename' => $downloadName,
            'track_count' => count($manifestTracks),
            'file_count' => $fileCount,
        ];
    }

    /**
     * Nhập nhạc DJ & Sảnh 3D từ tệp ZIP (hỗ trợ cả gói ZIP xuất từ Mây Hẹn kèm manifest.json lẫn ZIP tự nén nhiều file nhạc).
     *
     * @return array{imported: int, overwritten: int, skipped_existing: int, skipped_invalid: int}
     */
    public function importFromZip(
        UploadedFile $zipFile,
        string $conflictMode = 'skip',
        string $defaultCategory = MetaverseDjTrack::CATEGORY_DJ_PARTY,
        ?string $defaultArtist = null,
        ?int $adminUserId = null
    ): array {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Máy chủ chưa bật tiện ích PHP ZipArchive.');
        }

        $zipPath = $zipFile->getRealPath();
        if (! is_string($zipPath) || ! File::exists($zipPath)) {
            throw new \RuntimeException('Không thể đọc tệp ZIP tải lên.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new \InvalidArgumentException('Tệp tải lên không phải là tệp nén ZIP hợp lệ hoặc đã bị hỏng.');
        }

        $imported = 0;
        $overwritten = 0;
        $skippedExisting = 0;
        $skippedInvalid = 0;
        $totalExtractedBytes = 0;
        $maxOrder = (int) MetaverseDjTrack::query()->max('sort_order');
        $fallbackArtist = trim((string) $defaultArtist) ?: 'DJ Mây Hẹn';

        try {
            // Đọc manifest.json nếu là gói xuất chuẩn của Mây Hẹn
            $manifest = null;
            $entryIndexByPath = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $rawName = $zip->getNameIndex($i, ZipArchive::FL_ENC_RAW);
                $norm = $this->normalizeZipPath(is_string($rawName) ? $rawName : (string) $zip->getNameIndex($i));
                if ($norm === '' || str_ends_with($norm, '/') || $this->isJunkEntry($norm)) {
                    continue;
                }
                if (strtolower($norm) === 'manifest.json') {
                    $rawJson = $zip->getFromIndex($i);
                    if (is_string($rawJson) && strlen($rawJson) <= 5 * 1024 * 1024) {
                        $decoded = json_decode($rawJson, true);
                        if (is_array($decoded) && ($decoded['type'] ?? '') === 'mayhen_metaverse_music_archive') {
                            $manifest = $decoded;
                        }
                    }

                    continue;
                }
                $entryIndexByPath[$norm] = $i;
            }

            if ($manifest !== null && isset($manifest['tracks']) && is_array($manifest['tracks'])) {
                foreach ($manifest['tracks'] as $item) {
                    if (! is_array($item)) {
                        $skippedInvalid++;

                        continue;
                    }

                    $title = Str::limit(trim((string) ($item['title'] ?? '')), 175, '');
                    $category = (string) ($item['category'] ?? $defaultCategory);
                    if (! in_array($category, [
                        MetaverseDjTrack::CATEGORY_DJ_PARTY,
                        MetaverseDjTrack::CATEGORY_WEDDING_BGM,
                        MetaverseDjTrack::CATEGORY_BOTH,
                    ], true)) {
                        $category = $defaultCategory;
                    }

                    if ($title === '') {
                        $skippedInvalid++;

                        continue;
                    }

                    $existing = MetaverseDjTrack::query()
                        ->where('title', $title)
                        ->where('category', $category)
                        ->first();

                    if ($existing && $conflictMode === 'skip') {
                        $skippedExisting++;

                        continue;
                    }

                    $sourceType = (string) ($item['source_type'] ?? MetaverseDjTrack::SOURCE_UPLOAD);
                    $storedPath = null;
                    $externalUrl = null;
                    $youtubeId = null;

                    if ($sourceType === MetaverseDjTrack::SOURCE_UPLOAD) {
                        $fileInZip = $this->normalizeZipPath((string) ($item['file_in_zip'] ?? ''));
                        if ($fileInZip === '' || ! isset($entryIndexByPath[$fileInZip])) {
                            $skippedInvalid++;

                            continue;
                        }
                        $extracted = $this->extractSafeAudioFromZip($zip, $entryIndexByPath[$fileInZip], $title, $totalExtractedBytes);
                        if ($extracted === null) {
                            $skippedInvalid++;

                            continue;
                        }
                        $storedPath = $extracted;
                    } else {
                        $externalUrl = trim((string) ($item['external_url'] ?? ''));
                        if ($externalUrl === '' || ! filter_var($externalUrl, FILTER_VALIDATE_URL)) {
                            $skippedInvalid++;

                            continue;
                        }
                        $youtubeId = MetaverseDjTrack::extractYoutubeId($externalUrl);
                        $sourceType = $youtubeId ? MetaverseDjTrack::SOURCE_YOUTUBE : MetaverseDjTrack::SOURCE_URL;
                    }

                    $payload = [
                        'title' => $title,
                        'artist' => trim((string) ($item['artist'] ?? '')) ?: $fallbackArtist,
                        'category' => $category,
                        'source_type' => $sourceType,
                        'audio_path' => $storedPath,
                        'external_url' => $externalUrl,
                        'youtube_id' => $youtubeId,
                        'duration_seconds' => max(5, min(86400, (int) ($item['duration_seconds'] ?? 240))),
                        'bpm' => max(60, min(200, (int) ($item['bpm'] ?? 124))),
                        'sort_order' => isset($item['sort_order']) ? max(0, (int) $item['sort_order']) : ++$maxOrder,
                        'is_active' => (bool) ($item['is_active'] ?? false),
                    ];

                    if ($existing) {
                        if ($storedPath !== null) {
                            $this->djMusic->deleteStoredAudioFile($existing);
                        }
                        $existing->update($payload);
                        if ($existing->is_active) {
                            $this->djMusic->deactivateOtherTracksInCategory($category, $existing->id);
                        }
                        $overwritten++;
                    } else {
                        $payload['created_by'] = $adminUserId;
                        $created = MetaverseDjTrack::create($payload);
                        if ($created->is_active) {
                            $this->djMusic->deactivateOtherTracksInCategory($category, $created->id);
                        }
                        $imported++;
                    }
                }
            } else {
                // Chế độ nhập trực tiếp ZIP chứa các file âm thanh
                $count = 0;
                foreach ($entryIndexByPath as $normPath => $idx) {
                    if ($this->hasTraversal($normPath)) {
                        $skippedInvalid++;

                        continue;
                    }

                    $ext = strtolower(pathinfo($normPath, PATHINFO_EXTENSION));
                    if (! in_array($ext, MetaverseDjTrack::ALLOWED_EXTENSIONS, true)) {
                        $skippedInvalid++;

                        continue;
                    }

                    if ($count >= self::MAX_ZIP_ENTRIES) {
                        throw new \RuntimeException('Tệp ZIP vượt quá giới hạn tối đa '.self::MAX_ZIP_ENTRIES.' bản nhạc DJ mỗi lần nhập.');
                    }

                    $rawBase = pathinfo($normPath, PATHINFO_FILENAME);
                    $cleanTitle = Str::limit(trim(preg_replace('/[_-]+/', ' ', $rawBase) ?? $rawBase), 175, '');
                    if ($cleanTitle === '') {
                        $cleanTitle = 'Bản nhạc DJ #'.($maxOrder + 1);
                    }

                    $existing = MetaverseDjTrack::query()
                        ->where('title', $cleanTitle)
                        ->where('category', $defaultCategory)
                        ->first();

                    if ($existing && $conflictMode === 'skip') {
                        $skippedExisting++;

                        continue;
                    }

                    $storedPath = $this->extractSafeAudioFromZip($zip, $idx, $cleanTitle, $totalExtractedBytes);
                    if ($storedPath === null) {
                        $skippedInvalid++;

                        continue;
                    }

                    $count++;
                    if ($existing) {
                        $this->djMusic->deleteStoredAudioFile($existing);
                        $existing->update([
                            'artist' => $fallbackArtist,
                            'source_type' => MetaverseDjTrack::SOURCE_UPLOAD,
                            'audio_path' => $storedPath,
                            'external_url' => null,
                            'youtube_id' => null,
                        ]);
                        $overwritten++;
                    } else {
                        MetaverseDjTrack::create([
                            'title' => $cleanTitle,
                            'artist' => $fallbackArtist,
                            'category' => $defaultCategory,
                            'source_type' => MetaverseDjTrack::SOURCE_UPLOAD,
                            'audio_path' => $storedPath,
                            'duration_seconds' => 240,
                            'bpm' => 124,
                            'sort_order' => ++$maxOrder,
                            'is_active' => false,
                            'created_by' => $adminUserId,
                        ]);
                        $imported++;
                    }
                }
            }
        } finally {
            $zip->close();
        }

        $this->djMusic->clearPlaylistCache();

        return [
            'imported' => $imported,
            'overwritten' => $overwritten,
            'skipped_existing' => $skippedExisting,
            'skipped_invalid' => $skippedInvalid,
        ];
    }

    protected function extractSafeAudioFromZip(ZipArchive $zip, int $index, string $title, int &$totalExtractedBytes): ?string
    {
        $stat = $zip->statIndex($index);
        if (! is_array($stat)) {
            return null;
        }

        $name = (string) ($stat['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (! in_array($ext, MetaverseDjTrack::ALLOWED_EXTENSIONS, true)) {
            return null;
        }

        $size = (int) ($stat['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_ZIP_FILE_BYTES) {
            return null;
        }

        $totalExtractedBytes += $size;
        if ($totalExtractedBytes > self::MAX_ZIP_TOTAL_BYTES) {
            throw new \RuntimeException('Tổng dung lượng giải nén ZIP vượt quá giới hạn 2GB.');
        }

        $stream = $zip->getStream($name);
        if (! is_resource($stream)) {
            return null;
        }

        $bytes = stream_get_contents($stream, self::MAX_ZIP_FILE_BYTES + 1);
        fclose($stream);

        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_ZIP_FILE_BYTES) {
            return null;
        }

        $lowerHead = strtolower(ltrim(substr($bytes, 0, 256)));
        foreach (['<?php', '<?=', '<!doctype', '<html', '<script', '<svg', '#!/bin/'] as $sig) {
            if (str_starts_with($lowerHead, $sig)) {
                return null;
            }
        }
        if (str_starts_with($bytes, "MZ\x90\x00")) {
            return null;
        }

        $slug = Str::slug(Str::limit($title, 60, '')) ?: 'dj-track';
        $safeFilename = date('Ymd_His').'_'.Str::random(6).'_'.$slug.'.'.$ext;
        $relPath = MetaverseDjTrack::PRIVATE_DIR.'/'.$safeFilename;

        Storage::disk(MetaverseDjTrack::PRIVATE_DISK)->put($relPath, $bytes);

        return $relPath;
    }

    protected function resolveExistingTrackPath(MetaverseDjTrack $track): ?string
    {
        $path = (string) ($track->audio_path ?? '');
        if ($path === '') {
            return null;
        }

        if ($track->isPrivateStoragePath()) {
            $disk = Storage::disk(MetaverseDjTrack::PRIVATE_DISK);
            if ($disk->exists($path)) {
                return $disk->path($path);
            }
        }

        $publicPath = public_path(ltrim($path, '/'));
        if (File::exists($publicPath)) {
            return $publicPath;
        }

        return null;
    }

    protected function normalizeZipPath(string $rawPath): string
    {
        if (! mb_check_encoding($rawPath, 'UTF-8')) {
            $converted = @mb_convert_encoding($rawPath, 'UTF-8', 'CP437, Windows-1258, ISO-8859-1');
            if (is_string($converted) && $converted !== '') {
                $rawPath = $converted;
            }
        }

        return ltrim(str_replace('\\', '/', $rawPath), '/');
    }

    protected function isJunkEntry(string $path): bool
    {
        $lower = strtolower($path);
        $base = strtolower(basename($path));

        return str_starts_with($lower, '__macosx/')
            || str_contains($lower, '/__macosx/')
            || $base === '.ds_store'
            || $base === 'thumbs.db'
            || str_starts_with($base, '._');
    }

    protected function hasTraversal(string $path): bool
    {
        if (str_contains($path, "\0") || preg_match('/^[a-zA-Z]:/', $path)) {
            return true;
        }

        return in_array('..', explode('/', $path), true);
    }
}
