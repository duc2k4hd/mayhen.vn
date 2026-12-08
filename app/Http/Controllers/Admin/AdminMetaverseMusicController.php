<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetaverseDjTrack;
use App\Services\AuditLogger;
use App\Services\Metaverse\MetaverseDjMusicService;
use App\Services\Metaverse\MetaverseMusicArchiveService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminMetaverseMusicController extends Controller
{
    public function __construct(
        protected MetaverseDjMusicService $djMusic,
        protected MetaverseMusicArchiveService $musicArchive
    ) {}

    /**
     * Trang quản trị danh sách nhạc DJ & Nhạc nền Đám Cưới 3D (lưu trữ an toàn trong storage/app/private/metaverse/dj-tracks).
     */
    public function index(): View
    {
        $this->djMusic->ensureStarterTracksIfEmpty();

        $tracks = MetaverseDjTrack::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $activeTracks = $tracks->where('is_active', true);
        $totalActiveSec = (int) $activeTracks->sum('duration_seconds');

        $stats = [
            'total_count' => $tracks->count(),
            'active_count' => $activeTracks->count(),
            'dj_count' => $activeTracks->whereIn('category', [MetaverseDjTrack::CATEGORY_DJ_PARTY, MetaverseDjTrack::CATEGORY_BOTH])->count(),
            'private_count' => $tracks->filter(static fn (MetaverseDjTrack $t): bool => $t->isPrivateStoragePath())->count(),
            'total_duration_seconds' => $totalActiveSec,
            'total_duration_human' => $this->formatHumanHours($totalActiveSec),
        ];

        return view('admin.pages.metaverse-music.index', compact('tracks', 'stats'));
    }

    /**
     * Tải lên 1 hoặc nhiều file nhạc (MP3 / M4A / MP4 / WAV / OGG / AAC — tối đa 300MB/file),
     * lưu trữ tập trung trong storage/app/private/metaverse/dj-tracks (KHÔNG public ra ngoài).
     */
    public function storeUpload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'audio_files' => ['required', 'array', 'min:1', 'max:20'],
            'audio_files.*' => array_merge(['required'], $this->audioFileValidationRules()),
            'artist' => ['nullable', 'string', 'max:160'],
            'category' => ['required', Rule::in([
                MetaverseDjTrack::CATEGORY_DJ_PARTY,
                MetaverseDjTrack::CATEGORY_WEDDING_BGM,
                MetaverseDjTrack::CATEGORY_BOTH,
            ])],
            'bpm' => ['nullable', 'integer', 'min:60', 'max:200'],
            'durations' => ['nullable', 'array'],
            'durations.*' => ['nullable', 'integer', 'min:5', 'max:86400'],
        ], [
            'audio_files.required' => 'Vui lòng chọn ít nhất 1 tệp âm thanh để tải lên.',
            'audio_files.*.max' => 'Mỗi tệp nhạc không được vượt quá 300MB.',
        ]);

        $maxOrder = (int) MetaverseDjTrack::query()->max('sort_order');
        $durations = $validated['durations'] ?? [];
        $validFiles = [];
        foreach ($request->file('audio_files', []) as $idx => $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $validFiles[] = ['idx' => $idx, 'file' => $file];
            }
        }

        if ($validFiles !== []) {
            // Quy tắc: chỉ được phép 1 nhạc của 1 loại được bật — tắt toàn bộ bài cũ cùng phân loại trước khi bật bài cuối cùng
            $this->djMusic->deactivateOtherTracksInCategory((string) $validated['category']);
        }

        $added = 0;
        $lastValidIndex = count($validFiles) - 1;

        foreach ($validFiles as $pos => $entry) {
            $idx = $entry['idx'];
            /** @var UploadedFile $file */
            $file = $entry['file'];

            $origName = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanTitle = trim(preg_replace('/[_-]+/', ' ', $origName) ?? $origName);
            if ($cleanTitle === '') {
                $cleanTitle = 'Bản nhạc DJ #'.($maxOrder + 1);
            }

            $storedPath = $this->storePrivateAudioFile($file, $cleanTitle);

            $durSec = isset($durations[$idx]) && (int) $durations[$idx] >= 5
                ? (int) $durations[$idx]
                : 240;

            // Nếu tải lên nhiều bài cùng lúc -> chỉ bật duy nhất bài cuối cùng (nếu có nhiều nhạc thì chỉ phát nhạc bật cuối!)
            $shouldActivate = $pos === $lastValidIndex;

            MetaverseDjTrack::create([
                'title' => Str::limit($cleanTitle, 175, ''),
                'artist' => trim((string) ($validated['artist'] ?? '')) ?: 'DJ Mây Hẹn',
                'category' => $validated['category'],
                'source_type' => MetaverseDjTrack::SOURCE_UPLOAD,
                'audio_path' => $storedPath,
                'duration_seconds' => $durSec,
                'bpm' => (int) ($validated['bpm'] ?? 124),
                'sort_order' => ++$maxOrder,
                'is_active' => $shouldActivate,
                'created_by' => auth()->id(),
            ]);
            $added++;
        }

        $this->djMusic->clearPlaylistCache();

        $msg = $added > 1
            ? "Đã tải lên an toàn {$added} bản nhạc vào kho Private Storage (chỉ bật bài cuối cùng theo quy tắc tối đa 1 bài đang bật cho mỗi loại)."
            : "Đã tải lên an toàn {$added} bản nhạc vào kho Private Storage và đặt làm bài đang bật duy nhất của phân loại này!";

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', $msg);
    }

    /**
     * Thêm bài nhạc / Set DJ Nonstop dài hàng tiếng từ Link trực tiếp hoặc Link YouTube.
     */
    public function storeUrl(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'artist' => ['nullable', 'string', 'max:160'],
            'external_url' => ['required', 'url', 'max:1000'],
            'category' => ['required', Rule::in([
                MetaverseDjTrack::CATEGORY_DJ_PARTY,
                MetaverseDjTrack::CATEGORY_WEDDING_BGM,
                MetaverseDjTrack::CATEGORY_BOTH,
            ])],
            'duration_input' => ['nullable', 'string', 'max:20'],
            'bpm' => ['nullable', 'integer', 'min:60', 'max:200'],
        ], [
            'title.required' => 'Vui lòng nhập tên bài hát hoặc tên Set nhạc DJ.',
            'external_url.required' => 'Vui lòng dán đường dẫn nhạc trực tiếp hoặc link YouTube.',
            'external_url.url' => 'Đường dẫn nhạc không đúng định dạng URL hợp lệ.',
        ]);

        $url = trim((string) $validated['external_url']);
        $ytId = MetaverseDjTrack::extractYoutubeId($url);
        $sourceType = $ytId ? MetaverseDjTrack::SOURCE_YOUTUBE : MetaverseDjTrack::SOURCE_URL;
        $durationSec = MetaverseDjTrack::parseDurationInput($validated['duration_input'] ?? null, $ytId ? 1800 : 240);
        $maxOrder = (int) MetaverseDjTrack::query()->max('sort_order');

        // Quy tắc 1 bài/loại: tắt các bài đang bật cũ cùng phân loại trước khi bật bài mới
        $this->djMusic->deactivateOtherTracksInCategory((string) $validated['category']);

        MetaverseDjTrack::create([
            'title' => trim((string) $validated['title']),
            'artist' => trim((string) ($validated['artist'] ?? '')) ?: 'DJ Mây Hẹn',
            'category' => $validated['category'],
            'source_type' => $sourceType,
            'external_url' => $url,
            'youtube_id' => $ytId,
            'duration_seconds' => $durationSec,
            'bpm' => (int) ($validated['bpm'] ?? 124),
            'sort_order' => $maxOrder + 1,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', 'Đã thêm và kích hoạt bản nhạc mới (tự động tắt các bài cũ cùng phân loại).');
    }

    /**
     * Cập nhật thông tin bài nhạc và hỗ trợ thay thế trực tiếp file nhạc mới (.mp3 / .m4a / .mp4) vào kho Private Storage
     * đồng thời tự động xóa sạch file cũ để không gây rác bộ nhớ.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $track = MetaverseDjTrack::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'artist' => ['nullable', 'string', 'max:160'],
            'category' => ['required', Rule::in([
                MetaverseDjTrack::CATEGORY_DJ_PARTY,
                MetaverseDjTrack::CATEGORY_WEDDING_BGM,
                MetaverseDjTrack::CATEGORY_BOTH,
            ])],
            'duration_input' => ['nullable', 'string', 'max:20'],
            'replacement_duration' => ['nullable', 'integer', 'min:5', 'max:86400'],
            'bpm' => ['nullable', 'integer', 'min:60', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'external_url' => ['nullable', 'url', 'max:1000'],
            'replacement_file' => array_merge(['nullable'], $this->audioFileValidationRules()),
        ], [
            'replacement_file.max' => 'Tệp nhạc thay thế không được vượt quá 300MB.',
        ]);

        $fallbackDur = isset($validated['replacement_duration']) && (int) $validated['replacement_duration'] >= 5
            ? (int) $validated['replacement_duration']
            : (int) $track->duration_seconds;

        $updateData = [
            'title' => trim((string) $validated['title']),
            'artist' => trim((string) ($validated['artist'] ?? '')) ?: 'DJ Mây Hẹn',
            'category' => $validated['category'],
            'duration_seconds' => MetaverseDjTrack::parseDurationInput($validated['duration_input'] ?? null, $fallbackDur),
            'bpm' => (int) ($validated['bpm'] ?? $track->bpm),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : (int) $track->sort_order,
        ];

        $replacement = $request->file('replacement_file');
        if ($replacement instanceof UploadedFile && $replacement->isValid()) {
            $newStoredPath = $this->storePrivateAudioFile($replacement, $updateData['title']);
            // Dọn sạch file cũ trong storage/app/private trước khi gán file mới để tránh rác
            $this->djMusic->deleteStoredAudioFile($track);
            $updateData['source_type'] = MetaverseDjTrack::SOURCE_UPLOAD;
            $updateData['audio_path'] = $newStoredPath;
            $updateData['external_url'] = null;
            $updateData['youtube_id'] = null;
            if (isset($validated['replacement_duration']) && (int) $validated['replacement_duration'] >= 5) {
                $updateData['duration_seconds'] = (int) $validated['replacement_duration'];
            }
        } elseif ($track->source_type !== MetaverseDjTrack::SOURCE_UPLOAD && ! empty($validated['external_url'])) {
            $url = trim((string) $validated['external_url']);
            $ytId = MetaverseDjTrack::extractYoutubeId($url);
            $updateData['external_url'] = $url;
            $updateData['youtube_id'] = $ytId;
            $updateData['source_type'] = $ytId ? MetaverseDjTrack::SOURCE_YOUTUBE : MetaverseDjTrack::SOURCE_URL;
        }

        $track->update($updateData);
        if ($track->is_active) {
            // Nếu bài đang bật và vừa đổi sang phân loại khác -> tắt các bài khác trong phân loại đích
            $this->djMusic->deactivateOtherTracksInCategory((string) $track->category, $track->id);
        }
        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', "Đã cập nhật bài \"{$track->title}\".");
    }

    /**
     * Nghe thử nhạc bảo mật trong trang Quản Trị (chuẩn HTTP 206 Byte-Range, chỉ Admin đã đăng nhập được phép đọc).
     */
    public function stream(Request $request, int $id): StreamedResponse|Response
    {
        $track = MetaverseDjTrack::findOrFail($id);

        if ($request->hasSession()) {
            $request->session()->save();
        }

        return $this->djMusic->streamTrackResponse($track, $request);
    }

    public function toggle(int $id): RedirectResponse
    {
        $track = MetaverseDjTrack::findOrFail($id);
        $nextActive = ! $track->is_active;

        if ($nextActive) {
            // Quy tắc: chỉ được phép 1 nhạc của 1 loại được bật; bài bật cuối cùng sẽ là bài phát chính!
            $this->djMusic->deactivateOtherTracksInCategory((string) $track->category, $track->id);
            $track->is_active = true;
            $track->updated_at = now();
            $track->save();
            $this->djMusic->clearPlaylistCache();

            return redirect()->route('admin.metaverse_music.index')
                ->with('success', "Đã bật phát bài \"{$track->title}\" (tự động tắt các bài khác cùng phân loại — mỗi loại chỉ bật 1 bài).");
        }

        $track->update(['is_active' => false]);
        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', "Đã tạm ẩn bài \"{$track->title}\".");
    }

    public function reorder(Request $request, int $id): RedirectResponse
    {
        $direction = $request->input('direction', 'up') === 'down' ? 'down' : 'up';
        $ordered = MetaverseDjTrack::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $idx = $ordered->search(static fn (MetaverseDjTrack $t): bool => $t->id === $id);

        if ($idx !== false) {
            $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
            if ($swapIdx >= 0 && $swapIdx < $ordered->count()) {
                $cur = $ordered[$idx];
                $other = $ordered[$swapIdx];
                // Normalize sequential sort orders cleanly then swap
                foreach ($ordered as $i => $row) {
                    $row->sort_order = $i + 1;
                    $row->saveQuietly();
                }
                $tmp = $cur->sort_order;
                $cur->update(['sort_order' => $other->sort_order]);
                $other->update(['sort_order' => $tmp]);
                $this->djMusic->clearPlaylistCache();
            }
        }

        return redirect()->route('admin.metaverse_music.index');
    }

    public function destroy(int $id): RedirectResponse
    {
        $track = MetaverseDjTrack::findOrFail($id);
        $title = $track->title;

        // Xóa sạch tệp nhạc trong storage/app/private (không chạm tài nguyên tĩnh dùng chung trong /assets/)
        $this->djMusic->deleteStoredAudioFile($track);

        $track->delete();
        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', "Đã xóa bài \"{$title}\" và dọn sạch tệp khỏi kho Private Storage.");
    }

    /**
     * Xuất toàn bộ danh sách nhạc DJ & Sảnh 3D (metadata manifest.json + file nhạc Private Storage) dưới dạng tệp ZIP.
     */
    public function exportZip(): BinaryFileResponse|RedirectResponse
    {
        try {
            $archive = $this->musicArchive->createExportZip();
        } catch (\Throwable $e) {
            return redirect()->route('admin.metaverse_music.index')
                ->withErrors(['export_zip' => $e->getMessage()]);
        }

        AuditLogger::log(
            'metaverse_music_export_zip',
            'MetaverseDjTrack',
            'export_zip',
            "Xuất gói ZIP nhạc DJ & Sảnh 3D ({$archive['track_count']} bản nhạc, {$archive['file_count']} tệp âm thanh)",
            $archive
        );

        return response()
            ->download($archive['path'], $archive['filename'], ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /**
     * Nhập hàng loạt nhạc DJ & Sảnh 3D từ tệp ZIP (hỗ trợ gói ZIP xuất từ Mây Hẹn hoặc tệp ZIP chứa trực tiếp nhạc).
     */
    public function importZip(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'music_zip' => ['required', 'file', 'mimes:zip', 'max:512000'],
            'conflict_mode' => ['required', Rule::in(['skip', 'overwrite'])],
            'category' => ['required', Rule::in([
                MetaverseDjTrack::CATEGORY_DJ_PARTY,
                MetaverseDjTrack::CATEGORY_WEDDING_BGM,
                MetaverseDjTrack::CATEGORY_BOTH,
            ])],
            'artist' => ['nullable', 'string', 'max:160'],
        ], [
            'music_zip.required' => 'Vui lòng chọn tệp nén .zip chứa nhạc DJ để nhập.',
            'music_zip.mimes' => 'Tệp nhập phải đúng định dạng .zip.',
            'music_zip.max' => 'Tệp ZIP không vượt quá 500MB mỗi lượt nhập.',
        ]);

        /** @var UploadedFile $zipFile */
        $zipFile = $request->file('music_zip');

        try {
            $result = $this->musicArchive->importFromZip(
                $zipFile,
                (string) $validated['conflict_mode'],
                (string) $validated['category'],
                $validated['artist'] ?? null,
                auth()->id()
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.metaverse_music.index')
                ->withErrors(['import_zip' => $e->getMessage()]);
        }

        AuditLogger::log(
            'metaverse_music_import_zip',
            'MetaverseDjTrack',
            'import_zip',
            "Nhập gói ZIP nhạc DJ & Sảnh 3D: thêm mới {$result['imported']}, ghi đè {$result['overwritten']}, bỏ qua {$result['skipped_existing']}, không hợp lệ {$result['skipped_invalid']}",
            $result
        );

        $parts = ["Đã nhập xong gói ZIP nhạc Sảnh 3D: thêm mới {$result['imported']} bài"];
        if ($result['overwritten'] > 0) {
            $parts[] = "ghi đè {$result['overwritten']} bài";
        }
        if ($result['skipped_existing'] > 0) {
            $parts[] = "bỏ qua {$result['skipped_existing']} bài trùng";
        }
        if ($result['skipped_invalid'] > 0) {
            $parts[] = "loại bỏ {$result['skipped_invalid']} tệp không hợp lệ";
        }

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', implode(', ', $parts).'.');
    }

    /**
     * Quy tắc kiểm duyệt tệp âm thanh/video DJ (.mp3, .m4a, .mp4, .wav, .ogg, .aac, .webm),
     * tương thích hoàn hảo với M4A/MP4 từ mọi trình biên tập và chặn tuyệt đối tệp mã độc giả mạo đuôi.
     *
     * @return array<int, mixed>
     */
    protected function audioFileValidationRules(): array
    {
        return [
            'file',
            'max:307200',
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (! $value instanceof UploadedFile) {
                    $fail('Tệp tải lên không hợp lệ.');

                    return;
                }

                $ext = strtolower((string) $value->getClientOriginalExtension());
                if (! in_array($ext, MetaverseDjTrack::ALLOWED_EXTENSIONS, true)) {
                    $fail('Chỉ hỗ trợ định dạng MP3, M4A, MP4, WAV, OGG, AAC, WEBM.');

                    return;
                }

                $detectedMime = strtolower((string) ($value->getMimeType() ?: ''));
                $clientMime = strtolower((string) ($value->getClientMimeType() ?: ''));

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
                if (in_array($detectedMime, $blockedMimes, true) || in_array($clientMime, $blockedMimes, true)) {
                    $fail('Tệp tải lên không đúng định dạng âm thanh/video an toàn.');

                    return;
                }

                $allowedPrefixes = [
                    'audio/',
                    'video/mp4',
                    'video/webm',
                    'video/quicktime',
                    'application/mp4',
                    'application/ogg',
                    'application/octet-stream',
                ];

                $matchesAllowed = static function (string $mime) use ($allowedPrefixes): bool {
                    foreach ($allowedPrefixes as $prefix) {
                        if (str_starts_with($mime, $prefix)) {
                            return true;
                        }
                    }

                    return false;
                };

                if ($matchesAllowed($detectedMime)) {
                    return;
                }

                if (in_array($detectedMime, ['', 'inode/x-empty', 'application/x-empty'], true) && $matchesAllowed($clientMime)) {
                    return;
                }

                $fail('Nội dung tệp không khớp định dạng âm thanh/video hợp lệ (.mp3, .m4a, .mp4, .wav, .ogg, .aac).');
            },
        ];
    }

    /**
     * Lưu tệp nhạc tập trung vào 1 thư mục duy nhất: storage/app/private/metaverse/dj-tracks/
     */
    protected function storePrivateAudioFile(UploadedFile $file, string $title): string
    {
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: 'mp3'));
        if (! in_array($ext, MetaverseDjTrack::ALLOWED_EXTENSIONS, true)) {
            $ext = 'mp3';
        }
        $slug = Str::slug(Str::limit($title, 60, ''));
        $safeFilename = date('Ymd_His').'_'.Str::random(6).'_'.($slug !== '' ? $slug : 'dj-track').'.'.$ext;

        return (string) $file->storeAs(
            MetaverseDjTrack::PRIVATE_DIR,
            $safeFilename,
            MetaverseDjTrack::PRIVATE_DISK
        );
    }

    protected function formatHumanHours(int $totalSeconds): string
    {
        $h = intdiv($totalSeconds, 3600);
        $m = intdiv($totalSeconds % 3600, 60);
        $s = $totalSeconds % 60;
        if ($h > 0) {
            return "{$h} giờ {$m} phút";
        }
        if ($m > 0) {
            return "{$m} phút {$s} giây";
        }

        return "{$s} giây";
    }
}
