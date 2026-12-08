<?php

namespace App\Services;

use App\Models\InvitationTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class TemplateMusicManagerService
{
    public const MAX_ZIP_ENTRIES = 500;

    public const MAX_ZIP_FILE_BYTES = 52428800; // 50MB per audio file

    public const MAX_ZIP_TOTAL_BYTES = 1073741824; // 1GB total extracted bytes

    public function __construct(
        protected WeddingMusicService $musicService
    ) {}

    /**
     * Tổng hợp toàn bộ dữ liệu quản trị Kho Nhạc Mẫu Thiệp (Thư viện + Thống kê + Ánh xạ 31+ Mẫu Thiệp).
     *
     * @return array<string, mixed>
     */
    public function getAdminOverview(bool $forceRefresh = false): array
    {
        $tracks = $this->musicService->getCatalog($forceRefresh);
        $curatedTracks = WeddingMusicService::getCuratedTracks();
        $templates = InvitationTemplate::query()
            ->select(['id', 'name', 'slug', 'category', 'thumbnail_url', 'is_active', 'is_featured', 'default_config'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        // Lập chỉ mục URL chuẩn hóa -> danh sách mẫu thiệp đang sử dụng
        $usageByNormalizedUrl = [];
        $templateRows = [];
        $templatesUsingLibrary = 0;

        $libraryByNormUrl = [];
        foreach ($tracks as $track) {
            $norm = $this->normalizeUrlPath((string) ($track['relative_url'] ?? $track['url'] ?? ''));
            if ($norm !== '') {
                $libraryByNormUrl[$norm] = $track;
            }
        }

        $curatedByNormUrl = [];
        foreach ($curatedTracks as $curated) {
            $norm = $this->normalizeUrlPath((string) ($curated['preview_url'] ?? ''));
            if ($norm !== '') {
                $curatedByNormUrl[$norm] = $curated;
            }
        }

        foreach ($templates as $tpl) {
            $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
            $builtIn = $this->detectTemplateBuiltInAudio($tpl->slug);
            $rawMusicUrl = trim((string) ($cfg['music_url'] ?? ''));
            $effectiveUrl = $rawMusicUrl !== '' ? $rawMusicUrl : ($builtIn['url'] ?? '');
            $normEffective = $this->normalizeUrlPath($effectiveUrl);

            $sourceKind = 'none';
            $matchedTitle = 'Chưa gắn nhạc';
            $matchedArtist = '';
            $matchedTrackId = null;

            if ($normEffective !== '' && isset($libraryByNormUrl[$normEffective])) {
                $lib = $libraryByNormUrl[$normEffective];
                $sourceKind = 'library';
                $matchedTitle = (string) $lib['title'];
                $matchedArtist = (string) $lib['artist'];
                $matchedTrackId = (string) $lib['id'];
                $templatesUsingLibrary++;
                $usageByNormalizedUrl[$normEffective][] = [
                    'id' => $tpl->id,
                    'name' => $tpl->name,
                    'slug' => $tpl->slug,
                ];
            } elseif ($normEffective !== '' && isset($curatedByNormUrl[$normEffective])) {
                $cur = $curatedByNormUrl[$normEffective];
                $sourceKind = 'curated';
                $matchedTitle = (string) $cur['title'];
                $matchedArtist = (string) $cur['artist'];
            } elseif ($builtIn !== null && ($rawMusicUrl === '' || $normEffective === $this->normalizeUrlPath($builtIn['url']))) {
                $sourceKind = 'builtin';
                $matchedTitle = "Nhạc gốc ({$builtIn['filename']})";
                $matchedArtist = 'Trong thư mục mẫu';
            } elseif ($rawMusicUrl !== '') {
                $sourceKind = 'custom';
                $matchedTitle = basename(rawurldecode((string) parse_url($rawMusicUrl, PHP_URL_PATH))) ?: $rawMusicUrl;
                $matchedArtist = 'Tệp riêng / URL tùy chỉnh';
            }

            $templateRows[] = [
                'id' => $tpl->id,
                'name' => $tpl->name,
                'slug' => $tpl->slug,
                'category' => $tpl->category,
                'is_active' => (bool) $tpl->is_active,
                'music_url' => $effectiveUrl,
                'raw_music_url' => $rawMusicUrl,
                'source_kind' => $sourceKind,
                'matched_title' => $matchedTitle,
                'matched_artist' => $matchedArtist,
                'matched_track_id' => $matchedTrackId,
                'builtin_audio' => $builtIn,
            ];
        }

        // Gắn số lượng mẫu thiệp đang dùng & tổng hợp thư mục Ca sĩ
        $artistsMap = [];
        $totalSizeBytes = 0;

        foreach ($tracks as &$track) {
            $norm = $this->normalizeUrlPath((string) ($track['relative_url'] ?? $track['url'] ?? ''));
            $usedBy = $usageByNormalizedUrl[$norm] ?? [];
            $track['used_by_templates'] = $usedBy;
            $track['used_count'] = count($usedBy);
            $size = (int) ($track['size_bytes'] ?? 0);
            $totalSizeBytes += $size;

            if (($track['storage_scope'] ?? 'singer') === 'singer') {
                $artist = (string) $track['artist'];
                if (! isset($artistsMap[$artist])) {
                    $artistsMap[$artist] = [
                        'name' => $artist,
                        'track_count' => 0,
                        'size_bytes' => 0,
                    ];
                }
                $artistsMap[$artist]['track_count']++;
                $artistsMap[$artist]['size_bytes'] += $size;
            }
        }
        unset($track);

        // Bao gồm cả thư mục ca sĩ rỗng nếu có trên đĩa
        $singerBase = $this->musicService->getMusicBasePath();
        if (File::isDirectory($singerBase)) {
            foreach (File::directories($singerBase) as $dir) {
                $artist = basename($dir);
                if (! isset($artistsMap[$artist])) {
                    $artistsMap[$artist] = [
                        'name' => $artist,
                        'track_count' => 0,
                        'size_bytes' => 0,
                    ];
                }
            }
        }

        ksort($artistsMap, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'tracks' => $tracks,
            'artists' => array_values($artistsMap),
            'curated_tracks' => $curatedTracks,
            'templates' => $templateRows,
            'stats' => [
                'track_count' => count($tracks),
                'artist_count' => count($artistsMap),
                'total_size_bytes' => $totalSizeBytes,
                'total_size_human' => $this->formatBytes($totalSizeBytes),
                'template_count' => count($templateRows),
                'templates_using_library' => $templatesUsingLibrary,
            ],
        ];
    }

    /**
     * Tải lên 1 hoặc nhiều tệp nhạc vào kho nhạc mẫu thiệp (`singer/{Ca sĩ}/` hoặc thư mục gốc `musics/`).
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{uploaded: int, overwritten: int, skipped: int, tracks: array<int, array<string, mixed>>}
     */
    public function uploadTracks(
        array $files,
        ?string $artist = null,
        string $scope = 'singer',
        string $conflictMode = 'overwrite'
    ): array {
        $rootPath = $this->musicService->getMusicRootPath();
        $singerBase = $this->musicService->getMusicBasePath();
        File::ensureDirectoryExists($singerBase);

        $sanitizedArtist = $this->sanitizeSegment((string) $artist);
        $useSingerFolder = $scope === 'singer' && $sanitizedArtist !== '';

        $targetDir = $useSingerFolder
            ? $singerBase.DIRECTORY_SEPARATOR.$sanitizedArtist
            : $rootPath;

        File::ensureDirectoryExists($targetDir);

        $uploaded = 0;
        $overwritten = 0;
        $skipped = 0;
        $addedIds = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (! in_array($ext, WeddingMusicService::ALLOWED_LIBRARY_EXTENSIONS, true)) {
                continue;
            }

            if (! $this->isSafeUploadedAudioFile($file)) {
                continue;
            }

            $rawTitle = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeTitle = $this->sanitizeSegment($rawTitle);
            if ($safeTitle === '') {
                $safeTitle = 'Bai Hat '.date('Ymd_His');
            }

            $fileName = "{$safeTitle}.{$ext}";
            $destPath = $targetDir.DIRECTORY_SEPARATOR.$fileName;

            if (File::exists($destPath)) {
                if ($conflictMode === 'skip') {
                    $skipped++;

                    continue;
                }
                if ($conflictMode === 'rename') {
                    $counter = 2;
                    while (File::exists($targetDir.DIRECTORY_SEPARATOR."{$safeTitle} ({$counter}).{$ext}")) {
                        $counter++;
                    }
                    $fileName = "{$safeTitle} ({$counter}).{$ext}";
                    $destPath = $targetDir.DIRECTORY_SEPARATOR.$fileName;
                } else {
                    $overwritten++;
                }
            }

            $file->move($targetDir, $fileName);
            $uploaded++;
            $addedIds[] = $useSingerFolder ? md5($sanitizedArtist.'/'.$fileName) : md5('root/'.$fileName);
        }

        $catalog = $this->musicService->buildIndex();
        $addedTracks = array_values(array_filter(
            $catalog,
            static fn (array $item): bool => in_array($item['id'], $addedIds, true)
        ));

        return [
            'uploaded' => $uploaded,
            'overwritten' => $overwritten,
            'skipped' => $skipped,
            'tracks' => $addedTracks,
        ];
    }

    /**
     * Đổi tên bài hát và/hoặc di chuyển sang thư mục Ca sĩ khác, đồng thời tự động cập nhật URL trên các Mẫu thiệp đang dùng!
     *
     * @return array{track: array<string, mixed>, templates_synced: int}
     */
    public function updateTrack(string $trackId, string $newTitle, ?string $newArtist = null, string $targetScope = 'singer'): array
    {
        $track = $this->findTrackById($trackId);
        if ($track === null) {
            throw new \RuntimeException('Không tìm thấy bài hát cần cập nhật trong kho nhạc.');
        }

        $oldFullPath = $this->resolveTrackFullPath($track);
        if (! File::exists($oldFullPath)) {
            throw new \RuntimeException('Tệp âm thanh gốc không còn tồn tại trên đĩa.');
        }

        $ext = strtolower((string) ($track['extension'] ?? pathinfo((string) $track['filename'], PATHINFO_EXTENSION)));
        $safeTitle = $this->sanitizeSegment($newTitle);
        if ($safeTitle === '') {
            throw new \InvalidArgumentException('Tên bài hát không hợp lệ sau khi chuẩn hóa.');
        }

        $safeArtist = $this->sanitizeSegment((string) $newArtist);
        $useSingerFolder = $targetScope === 'singer' && $safeArtist !== '';

        $targetDir = $useSingerFolder
            ? $this->musicService->getMusicBasePath().DIRECTORY_SEPARATOR.$safeArtist
            : $this->musicService->getMusicRootPath();

        File::ensureDirectoryExists($targetDir);

        $newFilename = "{$safeTitle}.{$ext}";
        $newFullPath = $targetDir.DIRECTORY_SEPARATOR.$newFilename;

        if (strcasecmp($oldFullPath, $newFullPath) !== 0 && File::exists($newFullPath)) {
            throw new \RuntimeException("Đã tồn tại tệp \"{$newFilename}\" trong thư mục đích.");
        }

        $oldRelativeUrl = (string) ($track['relative_url'] ?? $track['url'] ?? '');
        $oldParentDir = dirname($oldFullPath);

        if ($oldFullPath !== $newFullPath) {
            File::move($oldFullPath, $newFullPath);
            $this->cleanupEmptyArtistDir($oldParentDir);
        }

        $newRelativeUrl = $useSingerFolder
            ? '/storage/client/musics/singer/'.rawurlencode($safeArtist).'/'.rawurlencode($newFilename)
            : '/storage/client/musics/'.rawurlencode($newFilename);

        $templatesSynced = $this->syncTemplateMusicUrls([$oldRelativeUrl => $newRelativeUrl]);

        $newId = $useSingerFolder ? md5($safeArtist.'/'.$newFilename) : md5('root/'.$newFilename);
        $catalog = $this->musicService->buildIndex();
        $updated = collect($catalog)->firstWhere('id', $newId) ?? $track;

        return [
            'track' => $updated,
            'templates_synced' => $templatesSynced,
        ];
    }

    /**
     * Đổi tên thư mục Ca sĩ / Bộ sưu tập và tự động đồng bộ lại toàn bộ URL mẫu thiệp liên quan.
     *
     * @return array{moved_tracks: int, templates_synced: int, new_artist: string}
     */
    public function renameArtist(string $oldArtist, string $newArtist): array
    {
        $safeOld = $this->sanitizeSegment($oldArtist);
        $safeNew = $this->sanitizeSegment($newArtist);

        if ($safeOld === '' || $safeNew === '') {
            throw new \InvalidArgumentException('Tên ca sĩ / bộ sưu tập không hợp lệ.');
        }

        if ($safeOld === $safeNew) {
            return ['moved_tracks' => 0, 'templates_synced' => 0, 'new_artist' => $safeNew];
        }

        $singerBase = $this->musicService->getMusicBasePath();
        $oldDir = $singerBase.DIRECTORY_SEPARATOR.$safeOld;
        $newDir = $singerBase.DIRECTORY_SEPARATOR.$safeNew;

        if (! File::isDirectory($oldDir)) {
            throw new \RuntimeException("Không tìm thấy thư mục ca sĩ \"{$safeOld}\".");
        }

        File::ensureDirectoryExists($newDir);

        $urlMap = [];
        $movedCount = 0;

        foreach (File::files($oldDir) as $file) {
            $filename = $file->getFilename();
            $targetPath = $newDir.DIRECTORY_SEPARATOR.$filename;

            if (File::exists($targetPath)) {
                $stem = pathinfo($filename, PATHINFO_FILENAME);
                $ext = $file->getExtension();
                $counter = 2;
                while (File::exists($newDir.DIRECTORY_SEPARATOR."{$stem} ({$counter}).{$ext}")) {
                    $counter++;
                }
                $newFilename = "{$stem} ({$counter}).{$ext}";
                $targetPath = $newDir.DIRECTORY_SEPARATOR.$newFilename;
            } else {
                $newFilename = $filename;
            }

            File::move($file->getPathname(), $targetPath);
            $oldUrl = '/storage/client/musics/singer/'.rawurlencode($safeOld).'/'.rawurlencode($filename);
            $newUrl = '/storage/client/musics/singer/'.rawurlencode($safeNew).'/'.rawurlencode($newFilename);
            $urlMap[$oldUrl] = $newUrl;
            $movedCount++;
        }

        $this->cleanupEmptyArtistDir($oldDir);
        $templatesSynced = $this->syncTemplateMusicUrls($urlMap);
        $this->musicService->buildIndex();

        return [
            'moved_tracks' => $movedCount,
            'templates_synced' => $templatesSynced,
            'new_artist' => $safeNew,
        ];
    }

    /**
     * Xóa 1 hoặc nhiều bài hát khỏi kho nhạc mẫu thiệp và tự dọn thư mục ca sĩ rỗng.
     *
     * @param  array<int, string>  $trackIds
     * @return array{deleted: int, affected_templates: array<int, string>, deleted_titles: array<int, string>}
     */
    public function deleteTracks(array $trackIds): array
    {
        $catalog = $this->musicService->getCatalog(true);
        $idSet = array_flip(array_values(array_filter(array_map('strval', $trackIds))));

        $deleted = 0;
        $deletedNormUrls = [];
        $deletedTitles = [];

        foreach ($catalog as $track) {
            if (! isset($idSet[$track['id']])) {
                continue;
            }

            $fullPath = $this->resolveTrackFullPath($track);
            if (File::exists($fullPath)) {
                $parentDir = dirname($fullPath);
                File::delete($fullPath);
                $this->cleanupEmptyArtistDir($parentDir);
                $deleted++;
                $deletedTitles[] = "{$track['artist']} — {$track['title']}";
                $norm = $this->normalizeUrlPath((string) ($track['relative_url'] ?? $track['url'] ?? ''));
                if ($norm !== '') {
                    $deletedNormUrls[$norm] = true;
                }
            }
        }

        $affectedTemplates = [];
        if ($deletedNormUrls !== []) {
            foreach (InvitationTemplate::query()->select(['id', 'name', 'slug', 'default_config'])->get() as $tpl) {
                $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
                $norm = $this->normalizeUrlPath((string) ($cfg['music_url'] ?? ''));
                if ($norm !== '' && isset($deletedNormUrls[$norm])) {
                    $affectedTemplates[] = $tpl->name;
                }
            }
        }

        $this->musicService->buildIndex();

        return [
            'deleted' => $deleted,
            'affected_templates' => $affectedTemplates,
            'deleted_titles' => $deletedTitles,
        ];
    }

    /**
     * Gắn nhanh nhạc nền (từ kho nhạc, curated, hoặc đặt lại nhạc gốc mẫu) cho 1 hoặc nhiều Mẫu thiệp cưới.
     *
     * @param  array<int, int>  $templateIds
     * @return array{updated: int, template_names: array<int, string>, applied_label: string}
     */
    public function assignMusicToTemplates(
        array $templateIds,
        string $mode,
        ?string $musicUrl = null
    ): array {
        $templates = InvitationTemplate::query()
            ->whereIn('id', array_values(array_unique(array_map('intval', $templateIds))))
            ->get();

        if ($templates->isEmpty()) {
            throw new \InvalidArgumentException('Vui lòng chọn ít nhất 1 mẫu thiệp cưới để áp dụng nhạc.');
        }

        $cleanUrl = trim((string) $musicUrl);
        if ($mode !== 'reset_builtin' && $cleanUrl === '') {
            throw new \InvalidArgumentException('Vui lòng chọn một bản nhạc hợp lệ để gắn cho mẫu thiệp.');
        }

        // Lưu đường dẫn tương đối (/storage/... hoặc /assets/...) nếu là URL nội bộ để đồng bộ mượt giữa localhost và production
        $normalizedStoredUrl = $this->toPortableMusicUrl($cleanUrl);

        $updatedNames = [];
        foreach ($templates as $tpl) {
            $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
            if ($mode === 'reset_builtin') {
                $builtIn = $this->detectTemplateBuiltInAudio($tpl->slug);
                if ($builtIn !== null) {
                    $cfg['music_url'] = $builtIn['url'];
                } else {
                    unset($cfg['music_url']);
                }
            } else {
                $cfg['music_url'] = $normalizedStoredUrl;
            }

            $tpl->default_config = $cfg;
            $tpl->save();
            InvitationTemplate::clearTemplateCaches($tpl);
            $updatedNames[] = $tpl->name;
        }

        return [
            'updated' => count($updatedNames),
            'template_names' => $updatedNames,
            'applied_label' => $mode === 'reset_builtin' ? 'Nhạc gốc mặc định theo từng mẫu' : $normalizedStoredUrl,
        ];
    }

    /**
     * Xuất kho nhạc mẫu thiệp thành gói tệp `.zip` hoàn chỉnh (cấu trúc singer/{Ca sĩ}/{Bài hát}.mp3 + manifest.json).
     *
     * @param  array<int, string>  $selectedIds
     * @return array{path: string, filename: string, track_count: int, total_bytes: int}
     */
    public function createExportZip(
        string $scope = 'all',
        ?string $artist = null,
        array $selectedIds = [],
        bool $includeTemplateMap = true,
        bool $includeTemplateDefaults = false
    ): array {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Máy chủ chưa bật tiện ích PHP ZipArchive.');
        }

        $catalog = $this->musicService->getCatalog(true);
        $filtered = $catalog;

        if ($scope === 'artist' && trim((string) $artist) !== '') {
            $targetArtist = trim((string) $artist);
            $filtered = array_values(array_filter(
                $catalog,
                static fn (array $t): bool => ($t['storage_scope'] ?? '') === 'singer' && strcasecmp((string) $t['artist'], $targetArtist) === 0
            ));
        } elseif ($scope === 'selected') {
            $idSet = array_flip(array_values(array_filter(array_map('strval', $selectedIds))));
            $filtered = array_values(array_filter(
                $catalog,
                static fn (array $t): bool => isset($idSet[$t['id']])
            ));
        }

        if ($filtered === [] && ! $includeTemplateDefaults) {
            throw new \RuntimeException('Không có bài hát nào phù hợp để đóng gói xuất ZIP.');
        }

        $tmpDir = storage_path('app/private/tmp-music-zips');
        File::ensureDirectoryExists($tmpDir);

        $slugSuffix = match ($scope) {
            'artist' => '-'.Str::slug((string) $artist),
            'selected' => '-selected-'.count($filtered),
            default => '-full',
        };
        $downloadName = 'mayhen-template-music'.$slugSuffix.'-'.date('Ymd-His').'.zip';
        $zipPath = $tmpDir.DIRECTORY_SEPARATOR.'export_'.Str::random(10).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Không thể khởi tạo tệp nén ZIP tạm thời.');
        }

        $manifestTracks = [];
        $totalBytes = 0;

        foreach ($filtered as $track) {
            $fullPath = $this->resolveTrackFullPath($track);
            if (! File::exists($fullPath) || ! is_readable($fullPath)) {
                continue;
            }

            $zipEntry = ($track['storage_scope'] ?? 'singer') === 'singer'
                ? 'singer/'.$track['artist'].'/'.$track['filename']
                : 'root/'.$track['filename'];

            $zip->addFile($fullPath, $zipEntry);
            // Không nén lại MP3/M4A (đã nén sẵn) -> tốc độ đóng gói nhanh gấp 10 lần và nhẹ CPU!
            $zip->setCompressionName($zipEntry, ZipArchive::CM_STORE);

            $bytes = (int) File::size($fullPath);
            $totalBytes += $bytes;

            $manifestTracks[] = [
                'id' => $track['id'],
                'title' => $track['title'],
                'artist' => $track['artist'],
                'filename' => $track['filename'],
                'storage_scope' => $track['storage_scope'] ?? 'singer',
                'zip_path' => $zipEntry,
                'relative_url' => $track['relative_url'] ?? $track['url'],
                'size_bytes' => $bytes,
            ];
        }

        $templateMusicMap = [];
        if ($includeTemplateMap) {
            foreach (InvitationTemplate::query()->select(['slug', 'name', 'default_config'])->orderBy('slug')->get() as $tpl) {
                $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
                $musicUrl = trim((string) ($cfg['music_url'] ?? ''));
                if ($musicUrl !== '') {
                    $templateMusicMap[$tpl->slug] = $this->toPortableMusicUrl($musicUrl);
                }
            }
        }

        $defaultTemplateAudios = [];
        if ($includeTemplateDefaults) {
            foreach (InvitationTemplate::query()->select(['slug', 'name'])->orderBy('slug')->get() as $tpl) {
                $builtIn = $this->detectTemplateBuiltInAudio($tpl->slug);
                if ($builtIn !== null && File::exists($builtIn['full_path'])) {
                    $entryName = "templates/{$tpl->slug}/{$builtIn['filename']}";
                    $zip->addFile($builtIn['full_path'], $entryName);
                    $zip->setCompressionName($entryName, ZipArchive::CM_STORE);
                    $totalBytes += (int) File::size($builtIn['full_path']);
                    $defaultTemplateAudios[$tpl->slug] = $entryName;
                }
            }
        }

        $manifest = [
            'type' => 'mayhen_template_music_archive',
            'version' => '1.0',
            'exported_at' => now()->toIso8601String(),
            'scope' => $scope,
            'track_count' => count($manifestTracks),
            'tracks' => $manifestTracks,
            'template_music_map' => $templateMusicMap,
            'template_default_audios' => $defaultTemplateAudios,
        ];

        $zip->addFromString('manifest.json', (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();

        return [
            'path' => $zipPath,
            'filename' => $downloadName,
            'track_count' => count($manifestTracks),
            'total_bytes' => $totalBytes,
        ];
    }

    /**
     * Nhập kho nhạc mẫu thiệp từ tệp `.zip` (hỗ trợ cả ZIP xuất từ Mây Hẹn lẫn ZIP tự nén theo thư mục Ca sĩ hoặc file phẳng).
     * Tích hợp chống Zip Slip, chống Zip Bomb và kiểm tra nội dung âm thanh an toàn.
     *
     * @return array{
     *     imported: int,
     *     overwritten: int,
     *     skipped_existing: int,
     *     skipped_invalid: int,
     *     templates_updated: int,
     *     artists_touched: array<int, string>
     * }
     */
    public function importFromZip(
        UploadedFile $zipFile,
        string $conflictMode = 'skip',
        ?string $defaultArtist = null,
        bool $applyTemplateMap = false
    ): array {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Máy chủ chưa bật tiện ích PHP ZipArchive.');
        }

        $zipPath = $zipFile->getRealPath();
        if (! is_string($zipPath) || ! File::exists($zipPath)) {
            throw new \RuntimeException('Không thể đọc tệp ZIP tải lên.');
        }

        $zip = new ZipArchive;
        $openResult = $zip->open($zipPath);
        if ($openResult !== true) {
            throw new \InvalidArgumentException('Tệp tải lên không phải là tệp nén ZIP hợp lệ hoặc đã bị hỏng.');
        }

        $rootPath = $this->musicService->getMusicRootPath();
        $singerBase = $this->musicService->getMusicBasePath();
        File::ensureDirectoryExists($singerBase);
        $realRoot = realpath($rootPath) ?: $rootPath;

        $sanitizedDefaultArtist = $this->sanitizeSegment((string) $defaultArtist);
        $manifest = null;
        $entries = [];

        try {
            // 1. Quét trước toàn bộ mục trong ZIP để kiểm tra manifest & cấu trúc thư mục bọc ngoài
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $rawName = $zip->getNameIndex($i, ZipArchive::FL_ENC_RAW);
                $entryName = $this->normalizeZipEntryPath(is_string($rawName) ? $rawName : (string) ($stat['name'] ?? ''));

                if ($entryName === '' || str_ends_with($entryName, '/')) {
                    continue;
                }

                if ($this->isJunkZipEntry($entryName)) {
                    continue;
                }

                if (strtolower($entryName) === 'manifest.json') {
                    $rawManifest = $zip->getFromIndex($i);
                    if (is_string($rawManifest) && strlen($rawManifest) <= 5 * 1024 * 1024) {
                        $decoded = json_decode($rawManifest, true);
                        if (is_array($decoded)) {
                            $manifest = $decoded;
                        }
                    }

                    continue;
                }

                $entries[] = [
                    'index' => $i,
                    'path' => $entryName,
                    'size' => (int) ($stat['size'] ?? 0),
                ];
            }

            // Phát hiện trường hợp người dùng nén nguyên 1 thư mục cha bọc ngoài (VD: `nhac-cuoi/singer/Kai Đinh/Váy Cưới.mp3`)
            $stripWrapperPrefix = $this->detectWrapperPrefix($entries);

            $imported = 0;
            $overwritten = 0;
            $skippedExisting = 0;
            $skippedInvalid = 0;
            $processedAudio = 0;
            $totalExtractedBytes = 0;
            $artistsTouched = [];

            foreach ($entries as $entry) {
                $relative = $entry['path'];
                if ($stripWrapperPrefix !== '' && str_starts_with($relative, $stripWrapperPrefix)) {
                    $relative = substr($relative, strlen($stripWrapperPrefix));
                }

                // Chống Zip Slip / Path Traversal
                if ($this->hasUnsafePathTraversal($relative)) {
                    $skippedInvalid++;

                    continue;
                }

                // Bỏ qua các bản sao nhạc gốc riêng của từng template khi chỉ nhập vào Kho Nhạc Chung
                if (str_starts_with(strtolower($relative), 'templates/')) {
                    continue;
                }

                $ext = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
                if (! in_array($ext, WeddingMusicService::ALLOWED_LIBRARY_EXTENSIONS, true)) {
                    $skippedInvalid++;

                    continue;
                }

                if ($processedAudio >= self::MAX_ZIP_ENTRIES) {
                    throw new \RuntimeException('Tệp ZIP vượt quá giới hạn tối đa '.self::MAX_ZIP_ENTRIES.' bài hát cho mỗi lần nhập.');
                }

                $uncompressedSize = (int) $entry['size'];
                if ($uncompressedSize <= 0 || $uncompressedSize > self::MAX_ZIP_FILE_BYTES) {
                    $skippedInvalid++;

                    continue;
                }

                $totalExtractedBytes += $uncompressedSize;
                if ($totalExtractedBytes > self::MAX_ZIP_TOTAL_BYTES) {
                    throw new \RuntimeException('Tổng dung lượng giải nén của tệp ZIP vượt quá giới hạn an toàn 1GB.');
                }

                $resolvedTarget = $this->resolveImportDestination($relative, $sanitizedDefaultArtist);
                if ($resolvedTarget === null) {
                    $skippedInvalid++;

                    continue;
                }

                $destDir = $resolvedTarget['scope'] === 'singer'
                    ? $singerBase.DIRECTORY_SEPARATOR.$resolvedTarget['artist']
                    : $rootPath;
                $destPath = $destDir.DIRECTORY_SEPARATOR.$resolvedTarget['filename'];

                // Đọc luồng an toàn và kiểm tra nội dung không phải mã độc (PHP/HTML/JS/SVG/EXE)
                $stream = $zip->getStream($zip->getNameIndex($entry['index']));
                if (! is_resource($stream)) {
                    $skippedInvalid++;

                    continue;
                }

                $bytes = stream_get_contents($stream, self::MAX_ZIP_FILE_BYTES + 1);
                fclose($stream);

                if (! is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_ZIP_FILE_BYTES) {
                    $skippedInvalid++;

                    continue;
                }

                if (! $this->isSafeAudioBytes($bytes)) {
                    $skippedInvalid++;

                    continue;
                }

                File::ensureDirectoryExists($destDir);
                $realDestDir = realpath($destDir);
                if ($realDestDir === false || ! str_starts_with($realDestDir, $realRoot)) {
                    $skippedInvalid++;

                    continue;
                }

                $existed = File::exists($destPath);
                if ($existed && $conflictMode === 'skip') {
                    $skippedExisting++;

                    continue;
                }

                File::put($destPath, $bytes);
                $processedAudio++;

                if ($existed) {
                    $overwritten++;
                } else {
                    $imported++;
                }

                if ($resolvedTarget['scope'] === 'singer' && $resolvedTarget['artist'] !== '') {
                    $artistsTouched[$resolvedTarget['artist']] = true;
                }
            }
        } finally {
            $zip->close();
        }

        // Xây dựng lại chỉ mục siêu tốc
        $this->musicService->buildIndex();

        // Tùy chọn khôi phục ánh xạ nhạc mẫu thiệp từ manifest.json (nếu ZIP xuất từ Mây Hẹn)
        $templatesUpdated = 0;
        if ($applyTemplateMap && is_array($manifest) && isset($manifest['template_music_map']) && is_array($manifest['template_music_map'])) {
            foreach ($manifest['template_music_map'] as $slug => $portableUrl) {
                if (! is_string($slug) || ! is_string($portableUrl) || trim($portableUrl) === '') {
                    continue;
                }

                $tpl = InvitationTemplate::where('slug', $slug)->first();
                if (! $tpl) {
                    continue;
                }

                $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
                $cfg['music_url'] = $this->toPortableMusicUrl($portableUrl);
                $tpl->default_config = $cfg;
                $tpl->save();
                InvitationTemplate::clearTemplateCaches($tpl);
                $templatesUpdated++;
            }
        }

        return [
            'imported' => $imported,
            'overwritten' => $overwritten,
            'skipped_existing' => $skippedExisting,
            'skipped_invalid' => $skippedInvalid,
            'templates_updated' => $templatesUpdated,
            'artists_touched' => array_keys($artistsTouched),
        ];
    }

    /**
     * Phát trực tuyến tệp nhạc trong Admin (hỗ trợ HTTP 206 Byte-Range, luôn hoạt động kể cả khi chưa tạo symlink storage).
     */
    public function streamTrackResponse(string $trackId, Request $request): StreamedResponse|Response
    {
        $track = $this->findTrackById($trackId);
        if ($track === null) {
            abort(404, 'Không tìm thấy bản nhạc.');
        }

        $fullPath = $this->resolveTrackFullPath($track);
        $realRoot = realpath($this->musicService->getMusicRootPath());
        $realFile = realpath($fullPath);

        if ($realRoot === false || $realFile === false || ! str_starts_with($realFile, $realRoot) || ! is_readable($realFile)) {
            abort(404, 'Tệp âm thanh không tồn tại.');
        }

        $fileSize = (int) filesize($realFile);
        $ext = strtolower(pathinfo($realFile, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'm4a' => 'audio/mp4',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            default => 'audio/mpeg',
        };

        $start = 0;
        $end = max(0, $fileSize - 1);
        $status = 200;
        $headers = [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=3600',
        ];

        $rangeHeader = (string) $request->header('Range', '');
        if ($fileSize > 0 && preg_match('/bytes=(\d*)-(\d*)/', $rangeHeader, $matches)) {
            $rangeStart = $matches[1] !== '' ? (int) $matches[1] : 0;
            $rangeEnd = $matches[2] !== '' ? (int) $matches[2] : ($fileSize - 1);

            if ($rangeStart <= $rangeEnd && $rangeEnd < $fileSize) {
                $start = $rangeStart;
                $end = $rangeEnd;
                $status = 206;
                $headers['Content-Range'] = "bytes {$start}-{$end}/{$fileSize}";
            }
        }

        $length = $fileSize > 0 ? ($end - $start + 1) : 0;
        $headers['Content-Length'] = (string) $length;

        return response()->stream(static function () use ($realFile, $start, $length): void {
            if ($length <= 0) {
                return;
            }
            $handle = fopen($realFile, 'rb');
            if ($handle === false) {
                return;
            }
            fseek($handle, $start);
            $remaining = $length;
            while ($remaining > 0 && ! feof($handle)) {
                $chunk = fread($handle, min(65536, $remaining));
                if ($chunk === false) {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
            }
            fclose($handle);
        }, $status, $headers);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findTrackById(string $trackId): ?array
    {
        foreach ($this->musicService->getCatalog() as $track) {
            if (($track['id'] ?? '') === $trackId) {
                return $track;
            }
        }

        return null;
    }

    /**
     * Phát hiện tệp nhạc gốc mặc định nằm trong thư mục `assets/` của mẫu thiệp (nếu có).
     *
     * @return array{filename: string, url: string, full_path: string}|null
     */
    public function detectTemplateBuiltInAudio(string $slug): ?array
    {
        $candidates = ['wedding-song.mp3', 'music.mp3', 'audio.mp3'];
        foreach ($candidates as $file) {
            $full = resource_path("views/client/invitations/{$slug}/assets/{$file}");
            if (File::exists($full)) {
                return [
                    'filename' => $file,
                    'url' => "/mau-thiep/{$slug}/assets/{$file}",
                    'full_path' => $full,
                ];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $track
     */
    protected function resolveTrackFullPath(array $track): string
    {
        $rel = ltrim(str_replace('\\', '/', (string) ($track['relative_path'] ?? '')), '/');
        if ($rel === '') {
            $rel = ($track['storage_scope'] ?? 'singer') === 'singer'
                ? 'singer/'.$track['artist'].'/'.$track['filename']
                : (string) $track['filename'];
        }

        return $this->musicService->getMusicRootPath().DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
    }

    /**
     * @param  array<string, string>  $oldToNewUrlMap
     */
    protected function syncTemplateMusicUrls(array $oldToNewUrlMap): int
    {
        if ($oldToNewUrlMap === []) {
            return 0;
        }

        $normalizedMap = [];
        foreach ($oldToNewUrlMap as $oldUrl => $newUrl) {
            $normOld = $this->normalizeUrlPath($oldUrl);
            if ($normOld !== '') {
                $normalizedMap[$normOld] = $this->toPortableMusicUrl($newUrl);
            }
        }

        $synced = 0;
        foreach (InvitationTemplate::query()->get() as $tpl) {
            $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
            $current = trim((string) ($cfg['music_url'] ?? ''));
            $normCurrent = $this->normalizeUrlPath($current);

            if ($normCurrent !== '' && isset($normalizedMap[$normCurrent])) {
                $cfg['music_url'] = $normalizedMap[$normCurrent];
                $tpl->default_config = $cfg;
                $tpl->save();
                InvitationTemplate::clearTemplateCaches($tpl);
                $synced++;
            }
        }

        return $synced;
    }

    protected function cleanupEmptyArtistDir(string $dirPath): void
    {
        $realSingerBase = realpath($this->musicService->getMusicBasePath());
        $realDir = realpath($dirPath);

        if ($realSingerBase === false || $realDir === false || $realDir === $realSingerBase) {
            return;
        }

        if (! str_starts_with($realDir, $realSingerBase.DIRECTORY_SEPARATOR)) {
            return;
        }

        if (File::files($realDir) === [] && File::directories($realDir) === []) {
            File::deleteDirectory($realDir);
        }
    }

    /**
     * @param  array<int, array{index: int, path: string, size: int}>  $entries
     */
    protected function detectWrapperPrefix(array $entries): string
    {
        if ($entries === []) {
            return '';
        }

        $firstSegments = [];
        $hasNestedSingerOrRoot = false;
        foreach ($entries as $entry) {
            $parts = explode('/', $entry['path']);
            if (count($parts) < 2) {
                return '';
            }
            $firstSegments[$parts[0]] = true;
            if (in_array(strtolower($parts[1]), ['singer', 'root'], true)) {
                $hasNestedSingerOrRoot = true;
            }
        }

        if (count($firstSegments) === 1 && $hasNestedSingerOrRoot) {
            $top = (string) array_key_first($firstSegments);
            if (! in_array(strtolower($top), ['singer', 'root'], true)) {
                return $top.'/';
            }
        }

        return '';
    }

    /**
     * Phân giải đích lưu trong kho nhạc cho 1 tệp âm thanh bên trong ZIP.
     *
     * @return array{scope: string, artist: string, filename: string}|null
     */
    protected function resolveImportDestination(string $relativePath, string $defaultArtist): ?array
    {
        $parts = array_values(array_filter(explode('/', $relativePath), static fn (string $p): bool => $p !== ''));
        if ($parts === []) {
            return null;
        }

        $rawFile = (string) array_pop($parts);
        $ext = strtolower(pathinfo($rawFile, PATHINFO_EXTENSION));
        $stem = $this->sanitizeSegment(pathinfo($rawFile, PATHINFO_FILENAME));
        if ($stem === '' || ! in_array($ext, WeddingMusicService::ALLOWED_LIBRARY_EXTENSIONS, true)) {
            return null;
        }

        // 1. Cấu trúc chuẩn `singer/{Ca sĩ}/{Bài hát}.mp3`
        if (count($parts) >= 2 && strtolower($parts[0]) === 'singer') {
            $artist = $this->sanitizeSegment($parts[1]);
            if ($artist !== '') {
                return ['scope' => 'singer', 'artist' => $artist, 'filename' => "{$stem}.{$ext}"];
            }
        }

        // 2. Cấu trúc `root/{Bài hát}.mp3` (từ ZIP xuất của Mây Hẹn)
        if (count($parts) === 1 && strtolower($parts[0]) === 'root') {
            if ($defaultArtist !== '') {
                return ['scope' => 'singer', 'artist' => $defaultArtist, 'filename' => "{$stem}.{$ext}"];
            }

            return ['scope' => 'root', 'artist' => '', 'filename' => "{$stem}.{$ext}"];
        }

        // 3. Thư mục con bất kỳ `{Ca sĩ}/{Bài hát}.mp3` (lấy thư mục cha gần nhất làm tên Ca sĩ)
        if ($parts !== []) {
            $artist = $this->sanitizeSegment((string) end($parts));
            if ($artist !== '' && ! in_array(strtolower($artist), ['singer', 'root', 'musics', 'music'], true)) {
                return ['scope' => 'singer', 'artist' => $artist, 'filename' => "{$stem}.{$ext}"];
            }
        }

        // 4. Tệp phẳng trong ZIP: ưu tiên Ca sĩ mặc định nếu Admin nhập, nếu không thì tự tách "Ca sĩ - Tên bài"
        if ($defaultArtist !== '') {
            return ['scope' => 'singer', 'artist' => $defaultArtist, 'filename' => "{$stem}.{$ext}"];
        }

        if (str_contains($stem, ' - ')) {
            [$guessedArtist, $guessedTitle] = explode(' - ', $stem, 2);
            $cleanArtist = $this->sanitizeSegment($guessedArtist);
            $cleanTitle = $this->sanitizeSegment($guessedTitle);
            if ($cleanArtist !== '' && $cleanTitle !== '') {
                return ['scope' => 'singer', 'artist' => $cleanArtist, 'filename' => "{$cleanTitle}.{$ext}"];
            }
        }

        return ['scope' => 'root', 'artist' => '', 'filename' => "{$stem}.{$ext}"];
    }

    protected function normalizeZipEntryPath(string $rawPath): string
    {
        if (! mb_check_encoding($rawPath, 'UTF-8')) {
            $converted = @mb_convert_encoding($rawPath, 'UTF-8', 'CP437, Windows-1258, ISO-8859-1');
            if (is_string($converted) && $converted !== '') {
                $rawPath = $converted;
            }
        }

        $path = str_replace('\\', '/', $rawPath);

        return ltrim($path, '/');
    }

    protected function isJunkZipEntry(string $path): bool
    {
        $lower = strtolower($path);
        $base = strtolower(basename($path));

        return str_starts_with($lower, '__macosx/')
            || str_contains($lower, '/__macosx/')
            || $base === '.ds_store'
            || $base === 'thumbs.db'
            || str_starts_with($base, '._');
    }

    protected function hasUnsafePathTraversal(string $path): bool
    {
        if (str_contains($path, "\0") || preg_match('/^[a-zA-Z]:/', $path)) {
            return true;
        }

        foreach (explode('/', $path) as $seg) {
            if ($seg === '..') {
                return true;
            }
        }

        return false;
    }

    public function sanitizeSegment(string $value): string
    {
        $cleaned = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', ' ', $value) ?? '';
        $cleaned = str_replace('..', '', $cleaned);
        $cleaned = preg_replace('/\s+/u', ' ', $cleaned) ?? '';
        $cleaned = trim($cleaned, " .\t\n\r\0\x0B");

        return Str::limit($cleaned, 120, '');
    }

    protected function isSafeUploadedAudioFile(UploadedFile $file): bool
    {
        $blockedMimes = [
            'text/html',
            'text/x-php',
            'application/x-php',
            'application/x-httpd-php',
            'application/javascript',
            'text/javascript',
            'image/svg+xml',
            'application/x-executable',
            'application/x-dosexec',
            'application/x-sh',
        ];

        $detected = strtolower((string) ($file->getMimeType() ?: ''));
        $client = strtolower((string) ($file->getClientMimeType() ?: ''));

        if (in_array($detected, $blockedMimes, true) || in_array($client, $blockedMimes, true)) {
            return false;
        }

        $real = $file->getRealPath();
        if (is_string($real) && is_readable($real)) {
            $head = (string) file_get_contents($real, false, null, 0, 512);
            if (! $this->isSafeAudioBytes($head)) {
                return false;
            }
        }

        return true;
    }

    protected function isSafeAudioBytes(string $bytes): bool
    {
        $prefix = ltrim(substr($bytes, 0, 256));
        $lower = strtolower($prefix);

        foreach (['<?php', '<?=', '<!doctype', '<html', '<script', '<svg', '#!/bin/', 'mz'] as $badSig) {
            if ($badSig === 'mz') {
                if (str_starts_with($bytes, "MZ\x90\x00")) {
                    return false;
                }

                continue;
            }

            if (str_starts_with($lower, $badSig)) {
                return false;
            }
        }

        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = strtolower((string) @finfo_buffer($finfo, substr($bytes, 0, 4096)));
                finfo_close($finfo);
                $blocked = [
                    'text/html',
                    'text/x-php',
                    'application/x-php',
                    'application/x-httpd-php',
                    'application/javascript',
                    'text/javascript',
                    'image/svg+xml',
                    'application/x-executable',
                    'application/x-dosexec',
                    'application/x-shellscript',
                ];
                if (in_array($mime, $blocked, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    public function normalizeUrlPath(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        $path = parse_url($trimmed, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return '';
        }

        return ltrim(rawurldecode($path), '/');
    }

    public function toPortableMusicUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        $path = parse_url($trimmed, PHP_URL_PATH);
        if (is_string($path) && (
            str_starts_with($path, '/storage/')
            || str_starts_with($path, '/assets/')
            || str_starts_with($path, '/mau-thiep/')
        )) {
            return $path;
        }

        return $trimmed;
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
