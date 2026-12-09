<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\TemplateMusicManagerService;
use App\Services\WeddingMusicService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminTemplateMusicController extends Controller
{
    public function __construct(
        protected TemplateMusicManagerService $musicManager,
        protected WeddingMusicService $musicService
    ) {}

    /**
     * Trang trung tâm quản lý Kho Nhạc Mẫu Thiệp, gắn nhạc hàng loạt cho các mẫu thiệp & Xuất/Nhập ZIP.
     */
    public function index(Request $request): View
    {
        $overview = $this->musicManager->getAdminOverview();
        $activeTab = $request->query('tab', 'library');
        if (! in_array($activeTab, ['library', 'templates', 'zip'], true)) {
            $activeTab = 'library';
        }

        return view('admin.pages.template-music.index', [
            'tracks' => $overview['tracks'],
            'artists' => $overview['artists'],
            'curatedTracks' => $overview['curated_tracks'],
            'templates' => $overview['templates'],
            'stats' => $overview['stats'],
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * Nghe thử bản nhạc trực tiếp trong Admin (HTTP 206 Byte-Range).
     */
    public function stream(Request $request, string $id): StreamedResponse|Response
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        return $this->musicManager->streamTrackResponse($id, $request);
    }

    /**
     * Tải lên 1 hoặc nhiều tệp nhạc vào Kho Nhạc Mẫu Thiệp.
     */
    public function upload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'audio_files' => ['required', 'array', 'min:1', 'max:30'],
            'audio_files.*' => array_merge(['required'], $this->audioUploadValidationRules()),
            'artist_select' => ['nullable', 'string', 'max:120'],
            'artist_custom' => ['nullable', 'string', 'max:120'],
            'storage_scope' => ['required', Rule::in(['singer', 'root'])],
            'conflict_mode' => ['nullable', Rule::in(['overwrite', 'skip', 'rename'])],
        ], [
            'audio_files.required' => 'Vui lòng chọn ít nhất 1 tệp nhạc (.mp3, .m4a, .wav, .ogg).',
            'audio_files.max' => 'Mỗi lượt tải lên tối đa 30 tệp nhạc (nếu nhiều hơn hãy nén ZIP để nhập hàng loạt).',
            'audio_files.*.max' => 'Mỗi tệp nhạc mẫu thiệp tối đa 30MB.',
        ]);

        $artist = trim((string) ($validated['artist_custom'] ?? ''));
        if ($artist === '') {
            $artist = trim((string) ($validated['artist_select'] ?? ''));
        }

        $result = $this->musicManager->uploadTracks(
            $request->file('audio_files', []),
            $artist,
            (string) $validated['storage_scope'],
            (string) ($validated['conflict_mode'] ?? 'overwrite')
        );

        AuditLogger::log(
            'template_music_upload',
            'TemplateMusic',
            $artist !== '' ? $artist : 'root',
            "Tải lên {$result['uploaded']} bản nhạc vào kho nhạc mẫu thiệp (ghi đè: {$result['overwritten']}, bỏ qua: {$result['skipped']})",
            [
                'artist' => $artist,
                'scope' => $validated['storage_scope'],
                'uploaded' => $result['uploaded'],
                'overwritten' => $result['overwritten'],
                'skipped' => $result['skipped'],
            ]
        );

        $msg = "Đã tải lên {$result['uploaded']} bài hát vào Kho Nhạc Mẫu Thiệp";
        if ($result['overwritten'] > 0) {
            $msg .= " (ghi đè {$result['overwritten']} bài)";
        }
        if ($result['skipped'] > 0) {
            $msg .= " (bỏ qua {$result['skipped']} bài trùng)";
        }

        return redirect()->route('admin.template_music.index')
            ->with('success', $msg.'.');
    }

    /**
     * Đổi tên bài hát và/hoặc di chuyển sang thư mục Ca sĩ khác (tự đồng bộ lại URL của Mẫu thiệp liên quan).
     */
    public function updateTrack(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'artist' => ['nullable', 'string', 'max:120'],
            'storage_scope' => ['required', Rule::in(['singer', 'root'])],
        ], [
            'title.required' => 'Vui lòng nhập tên bài hát.',
        ]);

        try {
            $result = $this->musicManager->updateTrack(
                $id,
                (string) $validated['title'],
                $validated['artist'] ?? null,
                (string) $validated['storage_scope']
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.template_music.index')
                ->withErrors(['track' => $e->getMessage()]);
        }

        $track = $result['track'];
        $synced = $result['templates_synced'];

        AuditLogger::log(
            'template_music_update',
            'TemplateMusic',
            (string) ($track['id'] ?? $id),
            "Cập nhật bản nhạc \"{$track['title']}\" ({$track['artist']}), đồng bộ {$synced} mẫu thiệp",
            ['track_id' => $track['id'], 'relative_path' => $track['relative_path'] ?? '', 'templates_synced' => $synced]
        );

        $msg = "Đã cập nhật bản nhạc \"{$track['title']}\" thành công";
        if ($synced > 0) {
            $msg .= " và tự động đồng bộ lại đường dẫn nhạc cho {$synced} mẫu thiệp đang sử dụng";
        }

        return redirect()->route('admin.template_music.index')
            ->with('success', $msg.'.');
    }

    /**
     * Đổi tên thư mục Ca sĩ / Bộ sưu tập và cập nhật tự động toàn bộ mẫu thiệp đang dùng.
     */
    public function renameArtist(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'old_artist' => ['required', 'string', 'max:120'],
            'new_artist' => ['required', 'string', 'max:120'],
        ], [
            'old_artist.required' => 'Vui lòng chọn ca sĩ cần đổi tên.',
            'new_artist.required' => 'Vui lòng nhập tên ca sĩ / bộ sưu tập mới.',
        ]);

        try {
            $result = $this->musicManager->renameArtist(
                (string) $validated['old_artist'],
                (string) $validated['new_artist']
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.template_music.index')
                ->withErrors(['artist' => $e->getMessage()]);
        }

        AuditLogger::log(
            'template_music_rename_artist',
            'TemplateMusic',
            $result['new_artist'],
            "Đổi tên thư mục ca sĩ \"{$validated['old_artist']}\" -> \"{$result['new_artist']}\" ({$result['moved_tracks']} bài, đồng bộ {$result['templates_synced']} mẫu thiệp)",
            $result
        );

        return redirect()->route('admin.template_music.index')
            ->with('success', "Đã đổi tên ca sĩ sang \"{$result['new_artist']}\" ({$result['moved_tracks']} bài hát, đồng bộ {$result['templates_synced']} mẫu thiệp).");
    }

    /**
     * Xóa 1 bản nhạc khỏi Kho Nhạc Mẫu Thiệp.
     */
    public function destroyTrack(string $id): RedirectResponse
    {
        $result = $this->musicManager->deleteTracks([$id]);

        if ($result['deleted'] === 0) {
            return redirect()->route('admin.template_music.index')
                ->withErrors(['track' => 'Không tìm thấy bài hát cần xóa hoặc tệp đã bị gỡ trước đó.']);
        }

        AuditLogger::log(
            'template_music_delete',
            'TemplateMusic',
            $id,
            'Xóa bản nhạc khỏi kho nhạc mẫu thiệp: '.implode(', ', $result['deleted_titles']),
            $result
        );

        $msg = 'Đã xóa bài hát khỏi kho nhạc mẫu thiệp.';
        if ($result['affected_templates'] !== []) {
            $msg .= ' Lưu ý: có '.count($result['affected_templates']).' mẫu thiệp từng trỏ tới bài này ('.implode(', ', array_slice($result['affected_templates'], 0, 5)).') — hãy gán bài khác trong tab "Nhạc Của Mẫu Thiệp".';
        }

        return redirect()->route('admin.template_music.index')
            ->with('success', $msg);
    }

    /**
     * Xóa nhiều bản nhạc đã chọn cùng lúc.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'track_ids' => ['required', 'array', 'min:1'],
            'track_ids.*' => ['required', 'string', 'max:64'],
        ], [
            'track_ids.required' => 'Vui lòng tick chọn ít nhất 1 bài hát cần xóa.',
        ]);

        $result = $this->musicManager->deleteTracks($validated['track_ids']);

        AuditLogger::log(
            'template_music_bulk_delete',
            'TemplateMusic',
            'bulk_delete',
            "Xóa hàng loạt {$result['deleted']} bài hát khỏi kho nhạc mẫu thiệp",
            ['deleted' => $result['deleted'], 'affected_templates' => $result['affected_templates']]
        );

        $msg = "Đã xóa {$result['deleted']} bài hát khỏi kho nhạc mẫu thiệp.";
        if ($result['affected_templates'] !== []) {
            $msg .= ' Lưu ý: '.count($result['affected_templates']).' mẫu thiệp từng dùng nhạc vừa xóa cần chọn lại bài mới.';
        }

        return redirect()->route('admin.template_music.index')
            ->with('success', $msg);
    }

    /**
     * Gắn nhanh bản nhạc nền cho 1 hoặc nhiều Mẫu Thiệp Cưới.
     */
    public function assignTemplates(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'template_ids' => ['required', 'array', 'min:1'],
            'template_ids.*' => ['required', 'integer', 'exists:invitation_templates,id'],
            'assign_mode' => ['required', Rule::in(['url', 'reset_builtin'])],
            'music_url' => ['nullable', 'string', 'max:1000'],
            'return_tab' => ['nullable', Rule::in(['library', 'templates', 'zip'])],
        ], [
            'template_ids.required' => 'Vui lòng chọn ít nhất 1 mẫu thiệp cưới để gắn nhạc.',
        ]);

        try {
            $result = $this->musicManager->assignMusicToTemplates(
                $validated['template_ids'],
                (string) $validated['assign_mode'],
                $validated['music_url'] ?? null
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.template_music.index', ['tab' => $validated['return_tab'] ?? 'templates'])
                ->withErrors(['assign' => $e->getMessage()]);
        }

        AuditLogger::log(
            'template_music_assign',
            'InvitationTemplate',
            implode(',', array_map('strval', $validated['template_ids'])),
            "Gắn nhạc mẫu thiệp hàng loạt cho {$result['updated']} mẫu ({$result['applied_label']})",
            $result
        );

        return redirect()->route('admin.template_music.index', ['tab' => $validated['return_tab'] ?? 'templates'])
            ->with('success', "Đã cập nhật nhạc nền cho {$result['updated']} mẫu thiệp cưới thành công!");
    }

    /**
     * Xuất RIÊNG Kho Nhạc Thư Viện đóng gói tệp ZIP (toàn bộ, theo ca sĩ hoặc các bài đã chọn — không trộn nhạc gốc mẫu).
     */
    public function exportZip(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['nullable', Rule::in(['all', 'artist', 'selected'])],
            'artist' => ['nullable', 'string', 'max:120'],
            'track_ids' => ['nullable', 'array'],
            'track_ids.*' => ['string', 'max:64'],
            'include_template_map' => ['nullable', 'boolean'],
            'include_template_defaults' => ['nullable', 'boolean'],
        ]);

        $scope = (string) ($validated['scope'] ?? 'all');
        $artist = $validated['artist'] ?? null;
        $selectedIds = $validated['track_ids'] ?? [];
        // Tách riêng hoàn toàn Kho Thư Viện với Nhạc Mẫu Thiệp (chỉ kèm nếu caller cũ truyền tường minh = 1)
        $includeTemplateMap = $request->boolean('include_template_map', false);
        $includeTemplateDefaults = $request->boolean('include_template_defaults', false);

        try {
            $archive = $this->musicManager->createExportZip(
                $scope,
                $artist,
                $selectedIds,
                $includeTemplateMap,
                $includeTemplateDefaults
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.template_music.index', ['tab' => 'zip'])
                ->withErrors(['export_zip' => $e->getMessage()]);
        }

        AuditLogger::log(
            'template_music_export_zip',
            'TemplateMusic',
            'export_library_'.$scope,
            "Xuất gói ZIP Kho Nhạc Thư Viện ({$archive['track_count']} bài, phạm vi: {$scope})",
            [
                'archive_kind' => 'library',
                'scope' => $scope,
                'artist' => $artist,
                'track_count' => $archive['track_count'],
                'filename' => $archive['filename'],
            ]
        );

        return response()
            ->download($archive['path'], $archive['filename'], ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /**
     * Xuất RIÊNG gói ZIP Nhạc Của Mẫu Thiệp (tệp nhạc gốc từng mẫu `templates/{slug}/...` + bản đồ gán nhạc `manifest.json`).
     */
    public function exportTemplateMusicZip(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'include_builtin_files' => ['nullable', 'boolean'],
            'include_template_map' => ['nullable', 'boolean'],
            'template_slugs' => ['nullable', 'array'],
            'template_slugs.*' => ['string', 'max:120'],
        ]);

        $includeBuiltin = $request->has('include_builtin_files')
            ? $request->boolean('include_builtin_files')
            : true;
        $includeMap = $request->has('include_template_map')
            ? $request->boolean('include_template_map')
            : true;
        $slugs = $validated['template_slugs'] ?? [];

        try {
            $archive = $this->musicManager->createTemplateMusicExportZip(
                $includeBuiltin,
                $includeMap,
                $slugs
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.template_music.index', ['tab' => 'zip'])
                ->withErrors(['export_template_zip' => $e->getMessage()]);
        }

        AuditLogger::log(
            'template_music_export_template_zip',
            'InvitationTemplate',
            'export_template_music',
            "Xuất gói ZIP Nhạc Của Mẫu Thiệp ({$archive['builtin_count']} tệp nhạc gốc, {$archive['map_count']} cấu hình mẫu)",
            [
                'archive_kind' => 'template_music',
                'builtin_count' => $archive['builtin_count'],
                'map_count' => $archive['map_count'],
                'filename' => $archive['filename'],
            ]
        );

        return response()
            ->download($archive['path'], $archive['filename'], ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /**
     * Nhập RIÊNG Kho Nhạc Thư Viện từ tệp ZIP (dự phòng khi không dùng JS cắt mảnh hoặc tệp nhỏ).
     */
    public function importZip(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'music_zip' => ['required', 'file', 'mimes:zip', 'max:512000'],
            'conflict_mode' => ['required', Rule::in(['skip', 'overwrite'])],
            'default_artist' => ['nullable', 'string', 'max:120'],
            'apply_template_map' => ['nullable', 'boolean'],
        ], [
            'music_zip.required' => 'Vui lòng chọn tệp nén .zip chứa nhạc để nhập.',
            'music_zip.mimes' => 'Tệp nhập phải đúng định dạng .zip.',
            'music_zip.max' => 'Tệp ZIP nhạc không vượt quá 500MB mỗi lượt nhập.',
        ]);

        /** @var UploadedFile $zipFile */
        $zipFile = $request->file('music_zip');

        try {
            $result = $this->musicManager->importFromZip(
                $zipFile,
                (string) $validated['conflict_mode'],
                $validated['default_artist'] ?? null,
                $request->boolean('apply_template_map', false)
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.template_music.index', ['tab' => 'zip'])
                ->withErrors(['import_zip' => $e->getMessage()]);
        }

        AuditLogger::log(
            'template_music_import_zip',
            'TemplateMusic',
            'import_library_zip',
            "Nhập gói ZIP Kho Nhạc Thư Viện: thêm mới {$result['imported']}, ghi đè {$result['overwritten']}, bỏ qua trùng {$result['skipped_existing']}, không hợp lệ {$result['skipped_invalid']}",
            $result
        );

        return redirect()->route('admin.template_music.index', ['tab' => 'library'])
            ->with('success', $this->formatLibraryImportSummary($result));
    }

    /**
     * Nhập RIÊNG Nhạc Của Mẫu Thiệp từ tệp ZIP (dự phòng khi không dùng JS cắt mảnh hoặc tệp nhỏ).
     */
    public function importTemplateMusicZip(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'template_music_zip' => ['required', 'file', 'mimes:zip', 'max:512000'],
            'conflict_mode' => ['required', Rule::in(['skip', 'overwrite'])],
            'restore_builtin_files' => ['nullable', 'boolean'],
            'apply_template_map' => ['nullable', 'boolean'],
        ], [
            'template_music_zip.required' => 'Vui lòng chọn tệp nén .zip nhạc mẫu thiệp để nhập.',
            'template_music_zip.mimes' => 'Tệp nhập phải đúng định dạng .zip.',
            'template_music_zip.max' => 'Tệp ZIP không vượt quá 500MB mỗi lượt nhập.',
        ]);

        /** @var UploadedFile $zipFile */
        $zipFile = $request->file('template_music_zip');
        $restoreBuiltin = $request->has('restore_builtin_files')
            ? $request->boolean('restore_builtin_files')
            : true;
        $applyMap = $request->has('apply_template_map')
            ? $request->boolean('apply_template_map')
            : true;

        try {
            $result = $this->musicManager->importTemplateMusicFromZip(
                $zipFile,
                (string) $validated['conflict_mode'],
                $restoreBuiltin,
                $applyMap
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.template_music.index', ['tab' => 'zip'])
                ->withErrors(['import_template_zip' => $e->getMessage()]);
        }

        AuditLogger::log(
            'template_music_import_template_zip',
            'InvitationTemplate',
            'import_template_music_zip',
            "Nhập gói ZIP Nhạc Của Mẫu Thiệp: thêm mới {$result['builtin_imported']}, ghi đè {$result['builtin_overwritten']}, cập nhật cấu hình {$result['templates_updated']} mẫu",
            $result
        );

        return redirect()->route('admin.template_music.index', ['tab' => 'templates'])
            ->with('success', $this->formatTemplateImportSummary($result));
    }

    /**
     * API Chunked Upload — Bước 1: Khởi tạo phiên tải ZIP cắt mảnh 3MB (vượt giới hạn 100MB Cloudflare & cPanel).
     */
    public function initZipSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => ['required', Rule::in(['library', 'template_music'])],
            'filename' => ['required', 'string', 'max:255'],
            'total_size' => ['required', 'integer', 'min:1', 'max:1073741824'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:500'],
            'conflict_mode' => ['required', Rule::in(['skip', 'overwrite'])],
            'default_artist' => ['nullable', 'string', 'max:120'],
            'restore_builtin_files' => ['nullable', 'boolean'],
            'apply_template_map' => ['nullable', 'boolean'],
        ]);

        if (! str_ends_with(strtolower(trim((string) $validated['filename'])), '.zip')) {
            return response()->json([
                'ok' => false,
                'message' => 'Tệp nhập bắt buộc phải có đuôi .zip.',
            ], 422);
        }

        try {
            $session = $this->musicManager->initChunkedZipSession(
                (int) $request->user()->id,
                (string) $validated['mode'],
                (string) $validated['filename'],
                (int) $validated['total_size'],
                (int) $validated['total_chunks'],
                [
                    'conflict_mode' => $validated['conflict_mode'],
                    'default_artist' => $validated['default_artist'] ?? '',
                    'restore_builtin_files' => $request->boolean('restore_builtin_files', true),
                    'apply_template_map' => $request->boolean('apply_template_map', $validated['mode'] === 'template_music'),
                ]
            );
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'upload_id' => $session['upload_id'],
            'chunk_size' => $session['chunk_size'],
        ]);
    }

    /**
     * API Chunked Upload — Bước 2: Nhận từng mảnh nhị phân 3MB.
     */
    public function uploadZipChunk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-z0-9]{16,64}$/'],
            'chunk_index' => ['required', 'integer', 'min:0', 'max:500'],
            'chunk' => ['required', 'file', 'max:8192'],
        ]);

        /** @var UploadedFile $chunkFile */
        $chunkFile = $request->file('chunk');

        try {
            $stored = $this->musicManager->storeZipSessionChunk(
                (string) $validated['upload_id'],
                (int) $request->user()->id,
                (int) $validated['chunk_index'],
                $chunkFile
            );
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'chunk_index' => $stored['chunk_index'],
            'received_bytes' => $stored['received_bytes'],
        ]);
    }

    /**
     * API Chunked Upload — Bước 3: Ghép mảnh & giải nén theo lô 12 tệp/lượt (0 timeout).
     */
    public function processZipBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-z0-9]{16,64}$/'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $res = $this->musicManager->processZipSessionBatch(
                (string) $validated['upload_id'],
                (int) $request->user()->id,
                (int) ($validated['offset'] ?? 0)
            );
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        if (! empty($res['done'])) {
            $stats = (array) ($res['stats'] ?? []);
            $isTemplateMode = ($res['mode'] ?? 'library') === 'template_music';
            $summary = $isTemplateMode
                ? $this->formatTemplateImportSummary($stats)
                : $this->formatLibraryImportSummary($stats);

            AuditLogger::log(
                $isTemplateMode ? 'template_music_import_template_zip' : 'template_music_import_zip',
                $isTemplateMode ? 'InvitationTemplate' : 'TemplateMusic',
                $isTemplateMode ? 'import_template_music_chunked' : 'import_library_chunked',
                $summary,
                $stats
            );

            $request->session()->flash('success', $summary);

            return response()->json([
                'ok' => true,
                'done' => true,
                'processed' => (int) ($res['processed'] ?? 0),
                'total_entries' => (int) ($res['total_entries'] ?? 0),
                'summary' => $summary,
                'stats' => $stats,
                'redirect_url' => route('admin.template_music.index', [
                    'tab' => $isTemplateMode ? 'templates' : 'library',
                ]),
            ]);
        }

        return response()->json([
            'ok' => true,
            'done' => false,
            'next_offset' => (int) ($res['next_offset'] ?? 0),
            'processed' => (int) ($res['processed'] ?? 0),
            'total_entries' => (int) ($res['total_entries'] ?? 0),
            'stats' => $res['stats'] ?? [],
        ]);
    }

    /**
     * API Chunked Upload — Hủy phiên tải lên & dọn tệp tạm ngay lập tức.
     */
    public function cancelZipSession(Request $request): JsonResponse
    {
        $uploadId = trim((string) $request->input('upload_id', ''));
        if ($uploadId !== '') {
            $this->musicManager->cancelZipSession($uploadId, (int) $request->user()->id);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    protected function formatLibraryImportSummary(array $result): string
    {
        $parts = [
            'Đã nhập xong Kho Nhạc Thư Viện: thêm mới '.(int) ($result['imported'] ?? 0).' bài',
        ];
        if ((int) ($result['overwritten'] ?? 0) > 0) {
            $parts[] = 'ghi đè '.(int) $result['overwritten'].' bài';
        }
        if ((int) ($result['skipped_existing'] ?? 0) > 0) {
            $parts[] = 'bỏ qua '.(int) $result['skipped_existing'].' bài đã tồn tại';
        }
        if ((int) ($result['skipped_invalid'] ?? 0) > 0) {
            $parts[] = 'loại bỏ '.(int) $result['skipped_invalid'].' tệp không hợp lệ';
        }
        if ((int) ($result['templates_updated'] ?? 0) > 0) {
            $parts[] = 'khôi phục nhạc cho '.(int) $result['templates_updated'].' mẫu thiệp';
        }

        return implode(', ', $parts).'.';
    }

    /**
     * @param  array<string, mixed>  $result
     */
    protected function formatTemplateImportSummary(array $result): string
    {
        $parts = [
            'Đã nhập xong Nhạc Của Mẫu Thiệp: thêm mới '.(int) ($result['builtin_imported'] ?? 0).' tệp nhạc gốc',
        ];
        if ((int) ($result['builtin_overwritten'] ?? 0) > 0) {
            $parts[] = 'ghi đè '.(int) $result['builtin_overwritten'].' tệp nhạc gốc';
        }
        if ((int) ($result['skipped_existing'] ?? 0) > 0) {
            $parts[] = 'bỏ qua '.(int) $result['skipped_existing'].' tệp đã có';
        }
        if ((int) ($result['templates_updated'] ?? 0) > 0) {
            $parts[] = 'áp dụng bản đồ nhạc cho '.(int) $result['templates_updated'].' mẫu thiệp';
        }
        if ((int) ($result['skipped_invalid'] ?? 0) > 0) {
            $parts[] = 'bỏ qua '.(int) $result['skipped_invalid'].' tệp không khớp mẫu';
        }

        return implode(', ', $parts).'.';
    }

    /**
     * Quét lại toàn bộ thư mục kho nhạc và làm mới file chỉ mục JSON (`client_musics_index.json`).
     */
    public function refreshIndex(): RedirectResponse
    {
        $catalog = $this->musicService->buildIndex();

        return redirect()->route('admin.template_music.index')
            ->with('success', 'Đã quét và đồng bộ lại chỉ mục Kho Nhạc Mẫu Thiệp ('.count($catalog).' bài hát).');
    }

    /**
     * @return array<int, mixed>
     */
    protected function audioUploadValidationRules(): array
    {
        return [
            'file',
            'max:30720',
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (! $value instanceof UploadedFile) {
                    $fail('Tệp tải lên không hợp lệ.');

                    return;
                }

                $ext = strtolower((string) $value->getClientOriginalExtension());
                if (! in_array($ext, WeddingMusicService::ALLOWED_LIBRARY_EXTENSIONS, true)) {
                    $fail('Chỉ hỗ trợ tệp âm thanh MP3, M4A, WAV hoặc OGG.');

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
                    $fail('Tệp tải lên không đúng định dạng âm thanh an toàn.');
                }
            },
        ];
    }
}
