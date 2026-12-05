<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetaverseDjTrack;
use App\Services\Metaverse\MetaverseDjMusicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminMetaverseMusicController extends Controller
{
    public function __construct(
        protected MetaverseDjMusicService $djMusic
    ) {}

    /**
     * Trang quản trị danh sách nhạc DJ & Nhạc nền Đám Cưới 3D (hỗ trợ nhiều bài dài hàng tiếng).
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
            'total_duration_seconds' => $totalActiveSec,
            'total_duration_human' => $this->formatHumanHours($totalActiveSec),
        ];

        return view('admin.pages.metaverse-music.index', compact('tracks', 'stats'));
    }

    /**
     * Tải lên 1 hoặc nhiều file nhạc (MP3 / M4A / OGG / WAV / AAC — tối đa 150MB/file cho set DJ nonstop dài hàng tiếng).
     */
    public function storeUpload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'audio_files' => ['required', 'array', 'min:1', 'max:20'],
            'audio_files.*' => ['required', 'file', 'mimes:mp3,wav,ogg,m4a,aac,webm', 'max:153600'],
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
            'audio_files.*.mimes' => 'Chỉ hỗ trợ định dạng âm thanh MP3, WAV, OGG, M4A, AAC.',
            'audio_files.*.max' => 'Mỗi tệp nhạc không được vượt quá 150MB.',
        ]);

        $maxOrder = (int) MetaverseDjTrack::query()->max('sort_order');
        $durations = $validated['durations'] ?? [];
        $added = 0;

        foreach ($request->file('audio_files', []) as $idx => $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $origName = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanTitle = trim(preg_replace('/[_-]+/', ' ', $origName) ?? $origName);
            if ($cleanTitle === '') {
                $cleanTitle = 'Bản nhạc DJ #'.($maxOrder + 1);
            }

            $ext = strtolower((string) ($file->getClientOriginalExtension() ?: 'mp3'));
            $safeFilename = date('Ymd_His').'_'.Str::random(6).'_'.Str::slug(Str::limit($cleanTitle, 60, '')).'.'.$ext;
            $storedPath = $file->storeAs('metaverse/dj-tracks', $safeFilename, 'public');

            $durSec = isset($durations[$idx]) && (int) $durations[$idx] >= 5
                ? (int) $durations[$idx]
                : 240;

            MetaverseDjTrack::create([
                'title' => Str::limit($cleanTitle, 175, ''),
                'artist' => trim((string) ($validated['artist'] ?? '')) ?: 'DJ Mây Hẹn',
                'category' => $validated['category'],
                'source_type' => MetaverseDjTrack::SOURCE_UPLOAD,
                'audio_path' => $storedPath,
                'duration_seconds' => $durSec,
                'bpm' => (int) ($validated['bpm'] ?? 124),
                'sort_order' => ++$maxOrder,
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);
            $added++;
        }

        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', "Đã tải lên thành công {$added} bản nhạc vào danh sách phát DJ 3D!");
    }

    /**
     * Thêm bài nhạc / Set DJ Nonstop dài hàng tiếng từ Link MP3 trực tiếp hoặc Link YouTube.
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
            'external_url.required' => 'Vui lòng dán đường dẫn MP3 trực tiếp hoặc link YouTube.',
            'external_url.url' => 'Đường dẫn nhạc không đúng định dạng URL hợp lệ.',
        ]);

        $url = trim((string) $validated['external_url']);
        $ytId = MetaverseDjTrack::extractYoutubeId($url);
        $sourceType = $ytId ? MetaverseDjTrack::SOURCE_YOUTUBE : MetaverseDjTrack::SOURCE_URL;
        $durationSec = MetaverseDjTrack::parseDurationInput($validated['duration_input'] ?? null, $ytId ? 1800 : 240);
        $maxOrder = (int) MetaverseDjTrack::query()->max('sort_order');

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
            ->with('success', 'Đã thêm bản nhạc mới vào danh sách phát DJ 3D!');
    }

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
            'bpm' => ['nullable', 'integer', 'min:60', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'external_url' => ['nullable', 'url', 'max:1000'],
        ]);

        $updateData = [
            'title' => trim((string) $validated['title']),
            'artist' => trim((string) ($validated['artist'] ?? '')) ?: 'DJ Mây Hẹn',
            'category' => $validated['category'],
            'duration_seconds' => MetaverseDjTrack::parseDurationInput($validated['duration_input'] ?? null, (int) $track->duration_seconds),
            'bpm' => (int) ($validated['bpm'] ?? $track->bpm),
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : (int) $track->sort_order,
        ];

        if ($track->source_type !== MetaverseDjTrack::SOURCE_UPLOAD && ! empty($validated['external_url'])) {
            $url = trim((string) $validated['external_url']);
            $ytId = MetaverseDjTrack::extractYoutubeId($url);
            $updateData['external_url'] = $url;
            $updateData['youtube_id'] = $ytId;
            $updateData['source_type'] = $ytId ? MetaverseDjTrack::SOURCE_YOUTUBE : MetaverseDjTrack::SOURCE_URL;
        }

        $track->update($updateData);
        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', "Đã cập nhật bài \"{$track->title}\".");
    }

    public function toggle(int $id): RedirectResponse
    {
        $track = MetaverseDjTrack::findOrFail($id);
        $track->update(['is_active' => ! $track->is_active]);
        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', $track->is_active ? "Đã bật phát bài \"{$track->title}\"." : "Đã tạm ẩn bài \"{$track->title}\".");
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

        // Xóa tệp nhạc do Admin tải lên trong storage (không xóa tài nguyên tĩnh dùng chung trong /assets/)
        if ($track->source_type === MetaverseDjTrack::SOURCE_UPLOAD
            && ! empty($track->audio_path)
            && ! str_starts_with($track->audio_path, '/')
            && ! str_starts_with($track->audio_path, 'http')) {
            Storage::disk('public')->delete($track->audio_path);
        }

        $track->delete();
        $this->djMusic->clearPlaylistCache();

        return redirect()->route('admin.metaverse_music.index')
            ->with('success', "Đã xóa bài \"{$title}\" khỏi danh sách nhạc DJ 3D.");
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
