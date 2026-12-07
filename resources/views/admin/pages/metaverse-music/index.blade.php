@extends('admin.layouts.master')

@section('title', 'Quản Lý Danh Sách Nhạc DJ & Sảnh Cưới 3D')
@section('page_title', 'Nhạc DJ & Danh Sách Phát Sảnh Cưới 3D')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/metaverse-music.css') }}">
@endpush

@section('content')
<div class="mayhen_admin_mvmusic_wrap">
    @if (session('success'))
        <div class="mayhen_admin_mvmusic_alert mayhen_admin_mvmusic_alert--ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="mayhen_admin_mvmusic_alert mayhen_admin_mvmusic_alert--err">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Thống kê tổng quan Playlist -->
    <div class="mayhen_admin_mvmusic_stats">
        <div class="mayhen_admin_mvmusic_stat">
            <div class="mayhen_admin_mvmusic_stat_label">🎵 Tổng Thời Lượng Phát Liên Tục</div>
            <div class="mayhen_admin_mvmusic_stat_val mayhen_admin_mvmusic_stat_val--accent">{{ $stats['total_duration_human'] }}</div>
        </div>
        <div class="mayhen_admin_mvmusic_stat">
            <div class="mayhen_admin_mvmusic_stat_label">🟢 Bài Đang Bật Trong List</div>
            <div class="mayhen_admin_mvmusic_stat_val mayhen_admin_mvmusic_stat_val--emerald">{{ $stats['active_count'] }} / {{ $stats['total_count'] }}</div>
        </div>
        <div class="mayhen_admin_mvmusic_stat">
            <div class="mayhen_admin_mvmusic_stat_label">🎧 Nhạc Đêm DJ / Quán Bar</div>
            <div class="mayhen_admin_mvmusic_stat_val">{{ $stats['dj_count'] }} bài</div>
        </div>
        <div class="mayhen_admin_mvmusic_stat">
            <div class="mayhen_admin_mvmusic_stat_label">👑 Quyền Đổi Bài &amp; Tua Trong 3D</div>
            <div class="mayhen_admin_mvmusic_stat_val">Chỉ Mã VIP &amp; Chủ Tiệc</div>
        </div>
    </div>

    <!-- 2 Biểu mẫu thêm nhạc nhanh: Tải nhiều file MP3/M4A/MP4 vào Private Storage hoặc Dán Link MP3 / YouTube -->
    <div class="mayhen_admin_mvmusic_forms">
        <div class="mayhen_admin_mvmusic_card">
            <h2 class="mayhen_admin_mvmusic_card_title">📤 Tải Lên File Nhạc Private (MP3 / M4A / MP4 / WAV / OGG)</h2>
            <p class="mayhen_admin_mvmusic_card_desc">
                Tải 1 hoặc nhiều bài hát / Set DJ Nonstop dài (tối đa 300MB/file). Toàn bộ tệp được cất gọn trong kho <code>storage/app/private/metaverse/dj-tracks/</code> (không lộ link public ra ngoài) và phát chuẩn HTTP 206 để tua mượt tức thì.
            </p>
            <form method="POST" action="{{ route('admin.metaverse_music.upload') }}" enctype="multipart/form-data" class="mayhen_admin_mvmusic_form">
                @csrf
                <label class="mayhen_admin_mvmusic_field">
                    <span>Chọn tệp âm thanh/video (.mp3, .m4a, .mp4, .wav, .ogg, .aac — chọn nhiều bài 1 lúc) *</span>
                    <input type="file" name="audio_files[]" multiple accept=".mp3,.m4a,.mp4,.wav,.ogg,.aac,.webm,audio/*,video/mp4" required class="mayhen_admin_mvmusic_input" data-mvmusic-files>
                </label>
                <div class="mayhen_admin_mvmusic_file_preview" data-mvmusic-file-preview hidden></div>
                <div data-mvmusic-durations></div>

                <div class="mayhen_admin_mvmusic_row">
                    <label class="mayhen_admin_mvmusic_field">
                        <span>DJ / Ca sĩ mặc định</span>
                        <input type="text" name="artist" placeholder="VD: DJ Mây Hẹn / Vinahouse Remix" class="mayhen_admin_mvmusic_input">
                    </label>
                    <label class="mayhen_admin_mvmusic_field">
                        <span>Phân loại phát</span>
                        <select name="category" class="mayhen_admin_mvmusic_select">
                            <option value="dj_party">🎧 Đêm Nhạc DJ / Quán Bar</option>
                            <option value="both">✨ Cả Đêm DJ &amp; Sảnh Cưới</option>
                            <option value="wedding_bgm">🎻 Nhạc Nền Lễ Cưới</option>
                        </select>
                    </label>
                </div>

                <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--primary">
                    ⬆️ Tải Lên Danh Sách Phát DJ
                </button>
            </form>
        </div>

        <div class="mayhen_admin_mvmusic_card">
            <h2 class="mayhen_admin_mvmusic_card_title">🔗 Thêm Từ Link MP3 Trực Tiếp Hoặc Link YouTube (Set Dài 1–3 Tiếng)</h2>
            <p class="mayhen_admin_mvmusic_card_desc">
                Dán link file <code>.mp3</code> hoặc link YouTube Set nhạc DJ Nonstop 1–3 tiếng (không tốn dung lượng ổ cứng). Nhập thời lượng kiểu <code>45:00</code> hoặc <code>1:30:00</code> để thanh tua hoạt động chính xác.
            </p>
            <form method="POST" action="{{ route('admin.metaverse_music.url') }}" class="mayhen_admin_mvmusic_form">
                @csrf
                <label class="mayhen_admin_mvmusic_field">
                    <span>Tên bài hát / Tên Set nhạc DJ *</span>
                    <input type="text" name="title" required placeholder="VD: Nonstop Vinahouse Wedding Party 2026 (60 Phút)" class="mayhen_admin_mvmusic_input">
                </label>

                <label class="mayhen_admin_mvmusic_field">
                    <span>Đường dẫn Link MP3 hoặc Link YouTube *</span>
                    <input type="url" name="external_url" required placeholder="https://youtu.be/... hoặc https://domain.com/set-dj.mp3" class="mayhen_admin_mvmusic_input">
                </label>

                <div class="mayhen_admin_mvmusic_row">
                    <label class="mayhen_admin_mvmusic_field">
                        <span>DJ / Ca sĩ</span>
                        <input type="text" name="artist" placeholder="VD: DJ Hoàng Anh" class="mayhen_admin_mvmusic_input">
                    </label>
                    <label class="mayhen_admin_mvmusic_field">
                        <span>Thời lượng (mm:ss hoặc h:mm:ss)</span>
                        <input type="text" name="duration_input" value="30:00" placeholder="VD: 04:20 hoặc 1:15:00" class="mayhen_admin_mvmusic_input">
                    </label>
                </div>

                <div class="mayhen_admin_mvmusic_row">
                    <label class="mayhen_admin_mvmusic_field">
                        <span>Phân loại phát</span>
                        <select name="category" class="mayhen_admin_mvmusic_select">
                            <option value="dj_party">🎧 Đêm Nhạc DJ / Quán Bar</option>
                            <option value="both">✨ Cả Đêm DJ &amp; Sảnh Cưới</option>
                            <option value="wedding_bgm">🎻 Nhạc Nền Lễ Cưới</option>
                        </select>
                    </label>
                    <label class="mayhen_admin_mvmusic_field">
                        <span>Nhịp BPM</span>
                        <input type="number" name="bpm" value="126" min="60" max="200" class="mayhen_admin_mvmusic_input">
                    </label>
                </div>

                <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--gold">
                    ➕ Thêm Vào List Nhạc DJ
                </button>
            </form>
        </div>
    </div>

    <!-- Xuất & Nhập Hàng Loạt Danh Sách Nhạc DJ Bằng Tệp ZIP -->
    <div class="mayhen_admin_mvmusic_card">
        <div class="mayhen_admin_mvmusic_zip_head">
            <div>
                <h2 class="mayhen_admin_mvmusic_card_title">📦 Xuất &amp; Nhập Nhạc DJ Đóng Gói ZIP</h2>
                <p class="mayhen_admin_mvmusic_card_desc mayhen_admin_mvmusic_zip_desc">
                    Xuất toàn bộ danh sách nhạc (file âm thanh Private Storage + metadata <code>manifest.json</code> gồm cả link YouTube/URL) ra 1 tệp <code>.zip</code>, hoặc nhập lại hàng loạt từ tệp <code>.zip</code> để đồng bộ giữa máy tính và máy chủ.
                </p>
            </div>
            <a href="{{ route('admin.metaverse_music.export_zip') }}" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--gold">
                📤 Xuất Toàn Bộ Nhạc DJ (.ZIP)
            </a>
        </div>

        <form method="POST" action="{{ route('admin.metaverse_music.import_zip') }}" enctype="multipart/form-data" class="mayhen_admin_mvmusic_zip_form">
            @csrf
            <label class="mayhen_admin_mvmusic_field">
                <span>Chọn tệp ZIP nhạc DJ (.zip — tối đa 500MB) *</span>
                <input type="file" name="music_zip" accept=".zip,application/zip" required class="mayhen_admin_mvmusic_input">
            </label>
            <label class="mayhen_admin_mvmusic_field">
                <span>Khi trùng tên bài</span>
                <select name="conflict_mode" class="mayhen_admin_mvmusic_select">
                    <option value="skip" selected>Bỏ qua bài trùng</option>
                    <option value="overwrite">Ghi đè bài trùng</option>
                </select>
            </label>
            <label class="mayhen_admin_mvmusic_field">
                <span>Phân loại mặc định (cho ZIP tự nén)</span>
                <select name="category" class="mayhen_admin_mvmusic_select">
                    <option value="dj_party">🎧 Đêm Nhạc DJ / Quán Bar</option>
                    <option value="both">✨ Cả Đêm DJ &amp; Sảnh Cưới</option>
                    <option value="wedding_bgm">🎻 Nhạc Nền Lễ Cưới</option>
                </select>
            </label>
            <label class="mayhen_admin_mvmusic_field">
                <span>DJ / Ca sĩ mặc định</span>
                <input type="text" name="artist" placeholder="DJ Mây Hẹn" class="mayhen_admin_mvmusic_input">
            </label>
            <div class="mayhen_admin_mvmusic_zip_submit">
                <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--primary">
                    📥 Nhập Từ ZIP
                </button>
            </div>
        </form>
    </div>

    <!-- Thanh nghe thử trực tiếp trong Admin -->
    <div class="mayhen_admin_mvmusic_player_bar" data-mvmusic-player-bar hidden>
        <strong data-mvmusic-player-title>🎧 Đang nghe thử</strong>
        <audio controls data-mvmusic-player-audio></audio>
        <button type="button" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost" data-mvmusic-player-close>Đóng</button>
    </div>

    <!-- Bảng danh sách Playlist -->
    <div class="mayhen_admin_mvmusic_card">
        <h2 class="mayhen_admin_mvmusic_card_title">📋 Danh Sách Nhạc Đang Cài Đặt ({{ $tracks->count() }} bài • {{ $stats['total_duration_human'] }})</h2>
        <p class="mayhen_admin_mvmusic_card_desc">
            <strong>Quy tắc 1 bài đang bật / mỗi phân loại:</strong> Mỗi phân loại (<em>Đêm Nhạc DJ</em>, <em>Nhạc Nền Lễ Cưới</em>, <em>Cả Hai</em>) chỉ được phép bật tối đa <strong>1 bài</strong> cùng lúc — khi bật hoặc tải bài mới cùng loại, hệ thống tự động tắt bài cũ và <strong>chỉ phát bài được bật sau cùng</strong>. Khi hết khung giờ Đêm Nhạc DJ, hệ thống tự động tắt và ẩn hoàn toàn Bàn Nhạc DJ trong phòng cưới 3D. Trong giờ DJ, <strong>chỉ khách có Mã VIP hoặc Chủ tiệc</strong> mới có quyền đổi bài, tạm dừng và tua nhạc.
        </p>

        <div class="mayhen_admin_mvmusic_table_wrap">
            <table class="mayhen_admin_mvmusic_table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tên Bài Hát / Set DJ</th>
                        <th>Nguồn</th>
                        <th>Phân Loại</th>
                        <th>Thời Lượng</th>
                        <th>Trạng Thái</th>
                        <th style="text-align: right;">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tracks as $idx => $track)
                        @php
                            $catClass = match ($track->category) {
                                'wedding_bgm' => 'mayhen_admin_mvmusic_badge--bgm',
                                'both' => 'mayhen_admin_mvmusic_badge--both',
                                default => 'mayhen_admin_mvmusic_badge--dj',
                            };
                            $canLocalStream = $track->canStreamLocally();
                            $previewUrl = $canLocalStream
                                ? route('admin.metaverse_music.stream', $track->id)
                                : $track->resolvePlayableUrl();
                        @endphp
                        <tr>
                            <td><strong>{{ $idx + 1 }}</strong></td>
                            <td>
                                <div class="mayhen_admin_mvmusic_track_title">{{ $track->title }}</div>
                                <div class="mayhen_admin_mvmusic_track_sub">{{ $track->artist ?: 'DJ Mây Hẹn' }} • {{ $track->bpm }} BPM</div>
                            </td>
                            <td>
                                @if ($track->source_type === 'youtube')
                                    <span class="mayhen_admin_mvmusic_badge mayhen_admin_mvmusic_badge--yt">▶ YouTube</span>
                                @elseif ($track->source_type === 'url')
                                    <span class="mayhen_admin_mvmusic_badge mayhen_admin_mvmusic_badge--both">🔗 Link {{ $track->format_badge }}</span>
                                @elseif ($track->isPrivateStoragePath())
                                    <span class="mayhen_admin_mvmusic_badge mayhen_admin_mvmusic_badge--dj">🔒 Private {{ $track->format_badge }}</span>
                                @else
                                    <span class="mayhen_admin_mvmusic_badge mayhen_admin_mvmusic_badge--bgm">💿 Hệ Thống {{ $track->format_badge }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="mayhen_admin_mvmusic_badge {{ $catClass }}">{{ $track->category_label }}</span>
                            </td>
                            <td><strong>{{ $track->duration_formatted }}</strong></td>
                            <td>
                                @if ($track->is_active)
                                    <span class="mayhen_admin_mvmusic_badge mayhen_admin_mvmusic_badge--both">● Đang phát</span>
                                @else
                                    <span class="mayhen_admin_mvmusic_badge mayhen_admin_mvmusic_badge--off">Tạm ẩn</span>
                                @endif
                            </td>
                            <td>
                                <div class="mayhen_admin_mvmusic_actions">
                                    @if ($track->source_type !== 'youtube' && $previewUrl)
                                        <button type="button"
                                            class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost"
                                            data-mvmusic-preview-url="{{ $previewUrl }}"
                                            data-mvmusic-preview-title="{{ $track->title }}">
                                            ▶ Nghe
                                        </button>
                                    @elseif ($track->source_type === 'youtube' && $previewUrl)
                                        <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost">
                                            ↗ YT
                                        </a>
                                    @endif

                                    <form method="POST" action="{{ route('admin.metaverse_music.reorder', $track->id) }}" class="mayhen_admin_mvmusic_inline_form">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost" title="Đưa lên">↑</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.metaverse_music.reorder', $track->id) }}" class="mayhen_admin_mvmusic_inline_form">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost" title="Đưa xuống">↓</button>
                                    </form>

                                    <button type="button"
                                        class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost"
                                        data-mvmusic-edit-btn
                                        data-update-url="{{ route('admin.metaverse_music.update', $track->id) }}"
                                        data-title="{{ $track->title }}"
                                        data-artist="{{ $track->artist }}"
                                        data-category="{{ $track->category }}"
                                        data-duration="{{ $track->duration_formatted }}"
                                        data-bpm="{{ $track->bpm }}"
                                        data-sort-order="{{ $track->sort_order }}"
                                        data-source-type="{{ $track->source_type }}"
                                        data-external-url="{{ $track->external_url }}">
                                        ✎ Sửa
                                    </button>

                                    <form method="POST" action="{{ route('admin.metaverse_music.toggle', $track->id) }}" class="mayhen_admin_mvmusic_inline_form">
                                        @csrf
                                        <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost">
                                            {{ $track->is_active ? 'Ẩn' : 'Bật' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.metaverse_music.destroy', $track->id) }}" class="mayhen_admin_mvmusic_inline_form" onsubmit="return confirm('Xóa bài nhạc này khỏi danh sách DJ 3D?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--danger">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: #6b7280;">
                                Chưa có bài nhạc nào. Hãy tải file MP3 hoặc dán link nhạc DJ ở phía trên.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal chỉnh sửa nhanh bài nhạc -->
<div class="mayhen_admin_mvmusic_modal" data-mvmusic-edit-modal hidden>
    <div class="mayhen_admin_mvmusic_modal_card">
        <div class="mayhen_admin_mvmusic_modal_head">
            <h3 class="mayhen_admin_mvmusic_card_title">✎ Chỉnh Sửa Bản Nhạc DJ</h3>
            <button type="button" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--ghost" data-mvmusic-edit-close>✕</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" class="mayhen_admin_mvmusic_form" data-mvmusic-edit-form>
            @csrf
            @method('PUT')
            <input type="hidden" name="replacement_duration" value="" data-mvmusic-replace-dur>
            <label class="mayhen_admin_mvmusic_field">
                <span>Tên bài hát / Set DJ *</span>
                <input type="text" name="title" required class="mayhen_admin_mvmusic_input">
            </label>
            <div class="mayhen_admin_mvmusic_row">
                <label class="mayhen_admin_mvmusic_field">
                    <span>DJ / Ca sĩ</span>
                    <input type="text" name="artist" class="mayhen_admin_mvmusic_input">
                </label>
                <label class="mayhen_admin_mvmusic_field">
                    <span>Thời lượng (mm:ss hoặc h:mm:ss)</span>
                    <input type="text" name="duration_input" class="mayhen_admin_mvmusic_input">
                </label>
            </div>
            <div class="mayhen_admin_mvmusic_row">
                <label class="mayhen_admin_mvmusic_field">
                    <span>Phân loại</span>
                    <select name="category" class="mayhen_admin_mvmusic_select">
                        <option value="dj_party">🎧 Đêm Nhạc DJ / Quán Bar</option>
                        <option value="both">✨ Cả Đêm DJ &amp; Sảnh Cưới</option>
                        <option value="wedding_bgm">🎻 Nhạc Nền Lễ Cưới</option>
                    </select>
                </label>
                <label class="mayhen_admin_mvmusic_field">
                    <span>BPM / Thứ tự</span>
                    <div class="mayhen_admin_mvmusic_row">
                        <input type="number" name="bpm" min="60" max="200" class="mayhen_admin_mvmusic_input">
                        <input type="number" name="sort_order" min="0" max="9999" class="mayhen_admin_mvmusic_input">
                    </div>
                </label>
            </div>
            <label class="mayhen_admin_mvmusic_field" data-mvmusic-edit-url-wrap>
                <span>Đường dẫn Link MP3 / YouTube</span>
                <input type="url" name="external_url" class="mayhen_admin_mvmusic_input">
            </label>
            <label class="mayhen_admin_mvmusic_field">
                <span>Thay thế bằng file nhạc mới (.mp3 / .m4a / .mp4 — tùy chọn, lưu vào kho Private Storage)</span>
                <input type="file" name="replacement_file" accept=".mp3,.m4a,.mp4,.wav,.ogg,.aac,.webm,audio/*,video/mp4" class="mayhen_admin_mvmusic_input" data-mvmusic-replace-file>
            </label>
            <div class="mayhen_admin_mvmusic_file_preview" data-mvmusic-replace-preview hidden></div>
            <button type="submit" class="mayhen_admin_mvmusic_btn mayhen_admin_mvmusic_btn--primary">💾 Lưu Thay Đổi</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset_v('assets/admin/js/pages/metaverse-music.js') }}" defer></script>
@endpush
