@extends('admin.layouts.master')

@section('title', 'Quản Lý Nhạc Mẫu Thiệp & Xuất Nhập ZIP')
@section('page_title', 'Quản Lý Nhạc Mẫu Thiệp & Xuất Nhập ZIP')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/template-music.css') }}">
@endpush

@section('content')
<div class="mayhen_admin_tmusic_wrap"
     data-tmusic-root
     data-active-tab="{{ $activeTab }}"
     data-zip-init-url="{{ route('admin.template_music.zip_session.init') }}"
     data-zip-chunk-url="{{ route('admin.template_music.zip_session.chunk') }}"
     data-zip-process-url="{{ route('admin.template_music.zip_session.process') }}"
     data-zip-cancel-url="{{ route('admin.template_music.zip_session.cancel') }}"
     data-csrf-token="{{ csrf_token() }}">
    @if (session('success'))
        <div class="mayhen_admin_tmusic_alert mayhen_admin_tmusic_alert--ok" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="mayhen_admin_tmusic_alert mayhen_admin_tmusic_alert--err" role="alert">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    {{-- 1. KPI Summary Grid --}}
    <div class="mayhen_admin_tmusic_kpi_grid">
        <div class="mayhen_admin_tmusic_kpi">
            <span class="mayhen_admin_tmusic_kpi_label">🎵 Bài Hát Trong Kho</span>
            <strong class="mayhen_admin_tmusic_kpi_val mayhen_admin_tmusic_kpi_val--accent">{{ $stats['track_count'] }}</strong>
            <small class="mayhen_admin_tmusic_kpi_sub">Đồng bộ trực tiếp Studio &amp; Mẫu thiệp</small>
        </div>
        <div class="mayhen_admin_tmusic_kpi">
            <span class="mayhen_admin_tmusic_kpi_label">🎤 Ca Sĩ / Bộ Sưu Tập</span>
            <strong class="mayhen_admin_tmusic_kpi_val">{{ $stats['artist_count'] }}</strong>
            <small class="mayhen_admin_tmusic_kpi_sub">Thư mục phân loại trong kho nhạc</small>
        </div>
        <div class="mayhen_admin_tmusic_kpi">
            <span class="mayhen_admin_tmusic_kpi_label">💾 Tổng Dung Lượng</span>
            <strong class="mayhen_admin_tmusic_kpi_val">{{ $stats['total_size_human'] }}</strong>
            <small class="mayhen_admin_tmusic_kpi_sub">Hỗ trợ MP3, M4A, WAV, OGG</small>
        </div>
        <div class="mayhen_admin_tmusic_kpi">
            <span class="mayhen_admin_tmusic_kpi_label">💌 Mẫu Thiệp Dùng Nhạc Kho</span>
            <strong class="mayhen_admin_tmusic_kpi_val mayhen_admin_tmusic_kpi_val--emerald">{{ $stats['templates_using_library'] }} / {{ $stats['template_count'] }}</strong>
            <small class="mayhen_admin_tmusic_kpi_sub">Mẫu đang gắn nhạc từ thư viện</small>
        </div>
    </div>

    {{-- 2. Thanh Nghe Thử Nhạc Trực Tiếp --}}
    <div class="mayhen_admin_tmusic_player" data-tmusic-player hidden>
        <div class="mayhen_admin_tmusic_player_meta">
            <strong data-tmusic-player-title>Đang nghe thử</strong>
            <small data-tmusic-player-sub></small>
        </div>
        <audio controls data-tmusic-player-audio></audio>
        <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-player-close>Đóng</button>
    </div>

    {{-- 3. Header Tabs & Quick Global Actions --}}
    <div class="mayhen_admin_tmusic_toolbar">
        <div class="mayhen_admin_tmusic_tabs" role="tablist">
            <button type="button" class="mayhen_admin_tmusic_tab {{ $activeTab === 'library' ? 'is-active' : '' }}" data-tmusic-tab="library" role="tab">
                🎵 Kho Nhạc Thư Viện ({{ $stats['track_count'] }})
            </button>
            <button type="button" class="mayhen_admin_tmusic_tab {{ $activeTab === 'templates' ? 'is-active' : '' }}" data-tmusic-tab="templates" role="tab">
                💌 Nhạc Của Mẫu Thiệp ({{ $stats['template_count'] }})
            </button>
            <button type="button" class="mayhen_admin_tmusic_tab {{ $activeTab === 'zip' ? 'is-active' : '' }}" data-tmusic-tab="zip" role="tab">
                📦 Xuất / Nhập ZIP
            </button>
        </div>

        <div class="mayhen_admin_tmusic_toolbar_actions">
            <a href="{{ route('admin.template_music.export_zip', ['scope' => 'all']) }}" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--gold">
                📤 Xuất ZIP Kho Nhạc
            </a>
            <a href="{{ route('admin.template_music.export_template_zip') }}" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--outline">
                💌 Xuất ZIP Nhạc Mẫu
            </a>
            <form method="POST" action="{{ route('admin.template_music.refresh_index') }}" class="mayhen_admin_tmusic_inline_form" data-ignore-unsaved>
                @csrf
                <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--outline">
                    🔄 Quét Lại Chỉ Mục
                </button>
            </form>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: KHO NHẠC THƯ VIỆN (UPLOAD, QUẢN LÝ CA SĨ, SỬA, XÓA, XUẤT CHỌN) --}}
    {{-- ===================================================================== --}}
    <section class="mayhen_admin_tmusic_pane {{ $activeTab === 'library' ? 'is-active' : '' }}" data-tmusic-pane="library">
        {{-- Card tải lên tệp nhạc lẻ / nhiều tệp --}}
        <div class="mayhen_admin_tmusic_card">
            <div class="mayhen_admin_tmusic_card_head">
                <div>
                    <h2 class="mayhen_admin_tmusic_card_title">⬆️ Tải Lên Bài Hát Mới Vào Kho Nhạc Mẫu Thiệp</h2>
                    <p class="mayhen_admin_tmusic_card_desc">
                        Tải lên 1–30 tệp âm thanh (<code>.mp3</code>, <code>.m4a</code>, <code>.wav</code>, <code>.ogg</code> — tối đa 30MB/tệp). Toàn bộ bài hát sẽ xuất hiện tức thì trong Popup chọn nhạc của <strong>Admin Mẫu Thiệp</strong> và <strong>Studio Tạo Thiệp</strong>. Nếu có nhiều bài hát, hãy chuyển sang tab <strong>Xuất / Nhập ZIP</strong>.
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.template_music.upload') }}" enctype="multipart/form-data" class="mayhen_admin_tmusic_form">
                @csrf
                <div class="mayhen_admin_tmusic_grid_3">
                    <label class="mayhen_admin_tmusic_field">
                        <span>Chọn tệp nhạc (chọn nhiều file cùng lúc) *</span>
                        <input type="file" name="audio_files[]" multiple accept=".mp3,.m4a,.wav,.ogg,audio/*" required class="mayhen_admin_tmusic_input" data-tmusic-upload-files>
                    </label>
                    <label class="mayhen_admin_tmusic_field">
                        <span>Chọn Ca sĩ / Thư mục có sẵn</span>
                        <select name="artist_select" class="mayhen_admin_tmusic_select">
                            <option value="">-- Không chọn / Nhập mới bên cạnh --</option>
                            @foreach ($artists as $ar)
                                <option value="{{ $ar['name'] }}">{{ $ar['name'] }} ({{ $ar['track_count'] }} bài)</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="mayhen_admin_tmusic_field">
                        <span>Hoặc tạo Ca sĩ / Bộ sưu tập mới</span>
                        <input type="text" name="artist_custom" maxlength="120" placeholder="VD: Kai Đinh, Vũ., Đức Phúc..." class="mayhen_admin_tmusic_input">
                    </label>
                </div>

                <div class="mayhen_admin_tmusic_file_preview" data-tmusic-upload-preview hidden></div>

                <div class="mayhen_admin_tmusic_grid_3 mayhen_admin_tmusic_align_end">
                    <label class="mayhen_admin_tmusic_field">
                        <span>Vị trí lưu trữ</span>
                        <select name="storage_scope" class="mayhen_admin_tmusic_select">
                            <option value="singer" selected>Theo thư mục Ca sĩ (singer/{Tên ca sĩ}/)</option>
                            <option value="root">Thư mục gốc chung (musics/)</option>
                        </select>
                    </label>
                    <label class="mayhen_admin_tmusic_field">
                        <span>Khi trùng tên tệp</span>
                        <select name="conflict_mode" class="mayhen_admin_tmusic_select">
                            <option value="overwrite" selected>Ghi đè tệp cũ</option>
                            <option value="skip">Bỏ qua tệp đã có</option>
                            <option value="rename">Tự đổi tên (2), (3)...</option>
                        </select>
                    </label>
                    <div>
                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary mayhen_admin_tmusic_btn--block">
                            ⬆️ Tải Lên Kho Nhạc
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Thanh thư mục Ca sĩ / Bộ sưu tập --}}
        @if (count($artists) > 0)
            <div class="mayhen_admin_tmusic_card">
                <div class="mayhen_admin_tmusic_card_head">
                    <h2 class="mayhen_admin_tmusic_card_title">🎤 Thư Mục Ca Sĩ / Bộ Sưu Tập ({{ count($artists) }})</h2>
                    <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-open-rename-artist>
                        ✎ Đổi Tên Thư Mục Ca Sĩ
                    </button>
                </div>
                <div class="mayhen_admin_tmusic_artist_chips" data-tmusic-artist-chips>
                    <button type="button" class="mayhen_admin_tmusic_chip is-active" data-tmusic-filter-artist="">
                        Tất cả ({{ $stats['track_count'] }})
                    </button>
                    @foreach ($artists as $ar)
                        <button type="button" class="mayhen_admin_tmusic_chip" data-tmusic-filter-artist="{{ $ar['name'] }}">
                            <span>{{ $ar['name'] }}</span>
                            <em>{{ $ar['track_count'] }}</em>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Danh sách bài hát + tìm kiếm + thao tác hàng loạt --}}
        <div class="mayhen_admin_tmusic_card">
            <div class="mayhen_admin_tmusic_list_head">
                <h2 class="mayhen_admin_tmusic_card_title">📋 Danh Sách Bài Hát Trong Kho (<span data-tmusic-visible-count>{{ count($tracks) }}</span>)</h2>
                <div class="mayhen_admin_tmusic_search_wrap">
                    <input type="search" class="mayhen_admin_tmusic_input" placeholder="Tìm nhanh theo tên bài hát, ca sĩ..." data-tmusic-search>
                </div>
            </div>

            {{-- Thanh thao tác hàng loạt khi tick chọn bài hát --}}
            <div class="mayhen_admin_tmusic_bulk_bar" data-tmusic-bulk-bar hidden>
                <span class="mayhen_admin_tmusic_bulk_count">Đã chọn <strong data-tmusic-selected-count>0</strong> bài hát</span>
                <div class="mayhen_admin_tmusic_bulk_actions">
                    <form method="POST" action="{{ route('admin.template_music.export_zip') }}" class="mayhen_admin_tmusic_inline_form" data-tmusic-bulk-export-form data-ignore-unsaved>
                        @csrf
                        <input type="hidden" name="scope" value="selected">
                        <input type="hidden" name="include_template_map" value="1">
                        <div data-tmusic-bulk-export-inputs></div>
                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--gold">
                            📦 Xuất ZIP Các Bài Đã Chọn
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.template_music.bulk_destroy') }}" class="mayhen_admin_tmusic_inline_form" data-tmusic-bulk-delete-form data-ignore-unsaved>
                        @csrf
                        <div data-tmusic-bulk-delete-inputs></div>
                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--danger">
                            🗑️ Xóa Các Bài Đã Chọn
                        </button>
                    </form>
                </div>
            </div>

            <div class="mayhen_admin_tmusic_table_wrap">
                <table class="mayhen_admin_tmusic_table">
                    <thead>
                        <tr>
                            <th class="mayhen_admin_tmusic_col_check">
                                <input type="checkbox" aria-label="Chọn tất cả bài hát" data-tmusic-check-all>
                            </th>
                            <th>Bài Hát &amp; Ca Sĩ</th>
                            <th>Phân Loại Lưu</th>
                            <th>Dung Lượng</th>
                            <th>Mẫu Thiệp Đang Dùng</th>
                            <th class="mayhen_admin_tmusic_col_actions">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody data-tmusic-track-tbody>
                        @forelse ($tracks as $track)
                            @php
                                $streamUrl = route('admin.template_music.stream', $track['id']);
                                $portableUrl = $track['relative_url'] ?? $track['url'];
                                $sizeHuman = number_format(((int) ($track['size_bytes'] ?? 0)) / 1048576, 2) . ' MB';
                                $usedNames = collect($track['used_by_templates'] ?? [])->pluck('name')->all();
                            @endphp
                            <tr
                                data-tmusic-track-row
                                data-track-id="{{ $track['id'] }}"
                                data-artist="{{ $track['storage_scope'] === 'singer' ? $track['artist'] : '' }}"
                                data-search="{{ $track['search_str'] ?? '' }}"
                            >
                                <td class="mayhen_admin_tmusic_col_check">
                                    <input type="checkbox" class="mayhen_admin_tmusic_checkbox" value="{{ $track['id'] }}" data-tmusic-track-check>
                                </td>
                                <td>
                                    <div class="mayhen_admin_tmusic_title">{{ $track['title'] }}</div>
                                    <div class="mayhen_admin_tmusic_sub">
                                        <span>{{ $track['artist'] }}</span>
                                        <span>&bull;</span>
                                        <code>{{ strtoupper($track['extension'] ?? 'MP3') }}</code>
                                    </div>
                                </td>
                                <td>
                                    @if (($track['storage_scope'] ?? 'singer') === 'singer')
                                        <span class="mayhen_admin_tmusic_badge mayhen_admin_tmusic_badge--folder">📁 singer/{{ $track['artist'] }}</span>
                                    @else
                                        <span class="mayhen_admin_tmusic_badge mayhen_admin_tmusic_badge--root">💿 Thư mục gốc</span>
                                    @endif
                                </td>
                                <td><span class="mayhen_admin_tmusic_mono">{{ $sizeHuman }}</span></td>
                                <td>
                                    @if (($track['used_count'] ?? 0) > 0)
                                        <span class="mayhen_admin_tmusic_badge mayhen_admin_tmusic_badge--used" title="{{ implode(', ', $usedNames) }}">
                                            💌 {{ $track['used_count'] }} mẫu đang dùng
                                        </span>
                                    @else
                                        <span class="mayhen_admin_tmusic_muted">Chưa gắn cố định</span>
                                    @endif
                                </td>
                                <td class="mayhen_admin_tmusic_col_actions">
                                    <div class="mayhen_admin_tmusic_actions">
                                        <button type="button"
                                            class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost"
                                            data-tmusic-preview-url="{{ $streamUrl }}"
                                            data-tmusic-preview-title="{{ $track['title'] }}"
                                            data-tmusic-preview-sub="{{ $track['artist'] }}">
                                            ▶ Nghe
                                        </button>
                                        <button type="button"
                                            class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost"
                                            data-tmusic-open-assign-track
                                            data-track-url="{{ $portableUrl }}"
                                            data-track-label="{{ $track['title'] }} — {{ $track['artist'] }}">
                                            💌 Gắn Mẫu
                                        </button>
                                        <button type="button"
                                            class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost"
                                            data-tmusic-open-edit
                                            data-update-url="{{ route('admin.template_music.tracks.update', $track['id']) }}"
                                            data-title="{{ $track['title'] }}"
                                            data-artist="{{ $track['storage_scope'] === 'singer' ? $track['artist'] : '' }}"
                                            data-scope="{{ $track['storage_scope'] ?? 'singer' }}">
                                            ✎ Sửa
                                        </button>
                                        <form method="POST" action="{{ route('admin.template_music.tracks.destroy', $track['id']) }}" class="mayhen_admin_tmusic_inline_form" data-tmusic-confirm="Xóa bài hát '{{ $track['title'] }}' khỏi Kho Nhạc Mẫu Thiệp?" data-ignore-unsaved>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--danger">Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="mayhen_admin_tmusic_empty">
                                    Kho nhạc mẫu thiệp hiện chưa có bài hát nào. Hãy tải file nhạc ở trên hoặc nhập hàng loạt từ gói ZIP.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- TAB 2: QUẢN LÝ NHẠC MẶC ĐỊNH CỦA CÁC MẪU THIỆP CƯỚI                  --}}
    {{-- ===================================================================== --}}
    <section class="mayhen_admin_tmusic_pane {{ $activeTab === 'templates' ? 'is-active' : '' }}" data-tmusic-pane="templates">
        <div class="mayhen_admin_tmusic_card">
            <h2 class="mayhen_admin_tmusic_card_title">💌 Gắn Nhạc Nhanh Cho 1 Hoặc Nhiều Mẫu Thiệp Cưới</h2>
            <p class="mayhen_admin_tmusic_card_desc">
                Tick chọn các mẫu thiệp bên dưới, sau đó chọn bản nhạc từ <strong>Kho Nhạc Thư Viện</strong>, <strong>Bộ Tuyển Chọn Quiet Luxury</strong>, hoặc khôi phục lại <strong>Nhạc Gốc Theo Mẫu</strong> chỉ với 1 lần nhấn.
            </p>

            <form method="POST" action="{{ route('admin.template_music.assign_templates') }}" class="mayhen_admin_tmusic_form" data-tmusic-bulk-assign-form data-ignore-unsaved>
                @csrf
                <input type="hidden" name="return_tab" value="templates">
                <div class="mayhen_admin_tmusic_grid_3 mayhen_admin_tmusic_align_end">
                    <label class="mayhen_admin_tmusic_field">
                        <span>Chế độ áp dụng</span>
                        <select name="assign_mode" class="mayhen_admin_tmusic_select" data-tmusic-assign-mode>
                            <option value="url" selected>Gắn bài hát chọn bên cạnh</option>
                            <option value="reset_builtin">↺ Đặt lại Nhạc Gốc theo thư mục từng mẫu</option>
                        </select>
                    </label>
                    <label class="mayhen_admin_tmusic_field" data-tmusic-assign-url-field>
                        <span>Chọn bản nhạc áp dụng</span>
                        <select name="music_url" class="mayhen_admin_tmusic_select">
                            <option value="">-- Chọn bài hát trong kho hoặc tuyển chọn --</option>
                            @if (count($tracks) > 0)
                                <optgroup label="🎵 Kho Nhạc Thư Viện ({{ count($tracks) }} bài)">
                                    @foreach ($tracks as $track)
                                        <option value="{{ $track['relative_url'] ?? $track['url'] }}">
                                            {{ $track['artist'] }} — {{ $track['title'] }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            <optgroup label="✨ Bộ Tuyển Chọn Quiet Luxury (8 bài)">
                                @foreach ($curatedTracks as $ct)
                                    @php
                                        $ctPath = parse_url($ct['preview_url'], PHP_URL_PATH) ?: $ct['preview_url'];
                                    @endphp
                                    <option value="{{ $ctPath }}">{{ $ct['title'] }} ({{ $ct['artist'] }})</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </label>
                    <div>
                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary mayhen_admin_tmusic_btn--block">
                            ✨ Áp Dụng Cho <span data-tmusic-tpl-selected-count>0</span> Mẫu Đã Chọn
                        </button>
                    </div>
                </div>

                <div class="mayhen_admin_tmusic_list_head mayhen_admin_tmusic_mt_sm">
                    <div class="mayhen_admin_tmusic_search_wrap">
                        <input type="search" class="mayhen_admin_tmusic_input" placeholder="Lọc nhanh tên mẫu thiệp, slug, tên bài nhạc..." data-tmusic-tpl-search>
                    </div>
                    <div class="mayhen_admin_tmusic_tpl_quick_checks">
                        <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-tpl-select-all>Chọn tất cả</button>
                        <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-tpl-clear-all>Bỏ chọn</button>
                    </div>
                </div>

                <div class="mayhen_admin_tmusic_table_wrap">
                    <table class="mayhen_admin_tmusic_table">
                        <thead>
                            <tr>
                                <th class="mayhen_admin_tmusic_col_check">
                                    <input type="checkbox" aria-label="Chọn tất cả mẫu thiệp" data-tmusic-tpl-check-all>
                                </th>
                                <th>Mẫu Thiệp Cưới</th>
                                <th>Nguồn Nhạc Hiện Tại</th>
                                <th>Bài Nhạc Đang Gắn</th>
                                <th class="mayhen_admin_tmusic_col_actions">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($templates as $tpl)
                                @php
                                    $srcBadge = match ($tpl['source_kind']) {
                                        'library' => ['cls' => 'mayhen_admin_tmusic_badge--used', 'label' => '🎵 Nhạc Thư Viện'],
                                        'curated' => ['cls' => 'mayhen_admin_tmusic_badge--gold', 'label' => '✨ Curated'],
                                        'builtin' => ['cls' => 'mayhen_admin_tmusic_badge--folder', 'label' => '💿 Nhạc Gốc Mẫu'],
                                        'custom' => ['cls' => 'mayhen_admin_tmusic_badge--root', 'label' => '🔗 Tệp / URL Riêng'],
                                        default => ['cls' => 'mayhen_admin_tmusic_badge--off', 'label' => 'Chưa Gắn'],
                                    };
                                    $tplPreviewUrl = $tpl['matched_track_id']
                                        ? route('admin.template_music.stream', $tpl['matched_track_id'])
                                        : $tpl['music_url'];
                                @endphp
                                <tr data-tmusic-tpl-row data-tpl-search="{{ strtolower($tpl['name'] . ' ' . $tpl['slug'] . ' ' . $tpl['matched_title'] . ' ' . $tpl['matched_artist']) }}">
                                    <td class="mayhen_admin_tmusic_col_check">
                                        <input type="checkbox" name="template_ids[]" value="{{ $tpl['id'] }}" class="mayhen_admin_tmusic_checkbox" data-tmusic-tpl-check>
                                    </td>
                                    <td>
                                        <div class="mayhen_admin_tmusic_title">{{ $tpl['name'] }}</div>
                                        <div class="mayhen_admin_tmusic_sub">
                                            <code>{{ $tpl['slug'] }}</code>
                                            @if (! $tpl['is_active'])
                                                <span class="mayhen_admin_tmusic_badge mayhen_admin_tmusic_badge--off">Đang ẩn</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="mayhen_admin_tmusic_badge {{ $srcBadge['cls'] }}">{{ $srcBadge['label'] }}</span>
                                    </td>
                                    <td>
                                        <div class="mayhen_admin_tmusic_title">{{ $tpl['matched_title'] }}</div>
                                        @if ($tpl['matched_artist'] !== '')
                                            <div class="mayhen_admin_tmusic_sub">{{ $tpl['matched_artist'] }}</div>
                                        @endif
                                    </td>
                                    <td class="mayhen_admin_tmusic_col_actions">
                                        <div class="mayhen_admin_tmusic_actions">
                                            @if ($tplPreviewUrl !== '')
                                                <button type="button"
                                                    class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost"
                                                    data-tmusic-preview-url="{{ $tplPreviewUrl }}"
                                                    data-tmusic-preview-title="{{ $tpl['matched_title'] }}"
                                                    data-tmusic-preview-sub="Mẫu: {{ $tpl['name'] }}">
                                                    ▶ Nghe
                                                </button>
                                            @endif
                                            <button type="button"
                                                class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost"
                                                data-tmusic-open-single-tpl-assign
                                                data-tpl-id="{{ $tpl['id'] }}"
                                                data-tpl-name="{{ $tpl['name'] }}"
                                                data-current-url="{{ $tpl['raw_music_url'] }}">
                                                🎵 Đổi Nhạc
                                            </button>
                                            <a href="{{ route('admin.templates.edit', $tpl['id']) }}" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost">
                                                ↗ Sửa Mẫu
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="mayhen_admin_tmusic_empty">Chưa có mẫu thiệp cưới nào trong hệ thống.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- TAB 3: XUẤT & NHẬP ZIP TÁCH RIÊNG: KHO THƯ VIỆN ↔ NHẠC CỦA MẪU THIỆP --}}
    {{-- ===================================================================== --}}
    <section class="mayhen_admin_tmusic_pane {{ $activeTab === 'zip' ? 'is-active' : '' }}" data-tmusic-pane="zip">
        <div class="mayhen_admin_tmusic_zip_notice">
            ⚡ <strong>Tự động cắt mảnh 3 MB/lượt + giải nén theo lô</strong> — tải lên mượt mà tệp ZIP lớn (100 MB – 1 GB) ngay cả khi chạy qua Cloudflare Free &amp; cPanel mà không bị treo trang hay hết thời gian chờ.
        </div>

        {{-- =============================================================== --}}
        {{-- KHỐI 1: XUẤT & NHẬP RIÊNG KHO NHẠC THƯ VIỆN                      --}}
        {{-- =============================================================== --}}
        <div class="mayhen_admin_tmusic_zip_group">
            <div class="mayhen_admin_tmusic_zip_group_head">
                <span class="mayhen_admin_tmusic_zip_badge mayhen_admin_tmusic_zip_badge--library">PHẦN 1 • KHO NHẠC THƯ VIỆN</span>
                <h2 class="mayhen_admin_tmusic_zip_group_title">🎵 Xuất &amp; Nhập Riêng Kho Nhạc Thư Viện ({{ $stats['track_count'] }} bài • {{ $stats['total_size_human'] }})</h2>
                <p class="mayhen_admin_tmusic_zip_group_desc">Chỉ thao tác với danh sách bài hát trong Kho Thư Viện (<code>singer/{Ca sĩ}/...</code> và <code>musics/</code>), hoàn toàn tách biệt với nhạc gốc từng mẫu thiệp.</p>
            </div>

            <div class="mayhen_admin_tmusic_grid_2">
                {{-- Card 1A: Xuất ZIP Kho Thư Viện --}}
                <div class="mayhen_admin_tmusic_card">
                    <h3 class="mayhen_admin_tmusic_card_title">📤 Xuất ZIP Kho Nhạc Thư Viện</h3>
                    <p class="mayhen_admin_tmusic_card_desc">
                        Đóng gói riêng các bài hát trong Kho Thư Viện (dùng chế độ <code>STORE</code> không nén lại MP3 nên xuất siêu nhanh, nhẹ CPU). Không trộn tệp nhạc gốc hay cấu hình của mẫu thiệp.
                    </p>

                    <form method="POST" action="{{ route('admin.template_music.export_zip') }}" class="mayhen_admin_tmusic_form" data-ignore-unsaved>
                        @csrf
                        <label class="mayhen_admin_tmusic_field">
                            <span>Phạm vi xuất Kho Thư Viện</span>
                            <select name="scope" class="mayhen_admin_tmusic_select" data-tmusic-export-scope>
                                <option value="all" selected>Toàn bộ Kho Nhạc Thư Viện ({{ $stats['track_count'] }} bài • {{ $stats['total_size_human'] }})</option>
                                @if (count($artists) > 0)
                                    <option value="artist">Chỉ xuất theo 1 Ca sĩ / Bộ sưu tập</option>
                                @endif
                            </select>
                        </label>

                        @if (count($artists) > 0)
                            <label class="mayhen_admin_tmusic_field" data-tmusic-export-artist-wrap hidden>
                                <span>Chọn Ca sĩ / Bộ sưu tập cần xuất</span>
                                <select name="artist" class="mayhen_admin_tmusic_select">
                                    @foreach ($artists as $ar)
                                        <option value="{{ $ar['name'] }}">{{ $ar['name'] }} ({{ $ar['track_count'] }} bài)</option>
                                    @endforeach
                                </select>
                            </label>
                        @endif

                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--gold mayhen_admin_tmusic_btn--lg">
                            📦 Xuất ZIP Kho Thư Viện
                        </button>
                    </form>
                </div>

                {{-- Card 1B: Nhập ZIP Kho Thư Viện (Chunked 3MB) --}}
                <div class="mayhen_admin_tmusic_card">
                    <h3 class="mayhen_admin_tmusic_card_title">📥 Nhập ZIP Vào Kho Nhạc Thư Viện</h3>
                    <p class="mayhen_admin_tmusic_card_desc">
                        Chỉ nạp bài hát vào Kho Thư Viện (tối đa 1 GB / 500 bài, tự động chia nhỏ 3 MB/mảnh). Hỗ trợ cả gói <code>mayhen-template-music-full-*.zip</code> cũ, gói xuất kho mới, thư mục theo Ca sĩ hoặc file phẳng.
                    </p>

                    <form method="POST"
                          action="{{ route('admin.template_music.import_zip') }}"
                          enctype="multipart/form-data"
                          class="mayhen_admin_tmusic_form"
                          data-tmusic-chunked-import="library"
                          data-ignore-unsaved>
                        @csrf
                        <label class="mayhen_admin_tmusic_field">
                            <span>Chọn tệp ZIP Kho Nhạc (.zip) *</span>
                            <input type="file" name="music_zip" accept=".zip,application/zip" required class="mayhen_admin_tmusic_input" data-tmusic-zip-file>
                        </label>
                        <div class="mayhen_admin_tmusic_file_preview" data-tmusic-zip-preview hidden></div>

                        <div class="mayhen_admin_tmusic_grid_2">
                            <label class="mayhen_admin_tmusic_field">
                                <span>Khi trùng bài đã có</span>
                                <select name="conflict_mode" class="mayhen_admin_tmusic_select">
                                    <option value="skip" selected>Bỏ qua bài đã tồn tại (An toàn)</option>
                                    <option value="overwrite">Ghi đè bài trùng</option>
                                </select>
                            </label>
                            <label class="mayhen_admin_tmusic_field">
                                <span>Ca sĩ mặc định (file lẻ nằm phẳng)</span>
                                <input type="text" name="default_artist" maxlength="120" placeholder="Để trống = tự tách từ thư mục / tên file" class="mayhen_admin_tmusic_input">
                            </label>
                        </div>

                        <div class="mayhen_admin_tmusic_hint_box">
                            <strong>Cấu trúc tự động nhận diện (chỉ nạp vào Kho Thư Viện):</strong>
                            <ul>
                                <li>Gói xuất Mây Hẹn: <code>singer/Kai Đinh/Váy Cưới.mp3</code> hoặc <code>root/Tên bài.mp3</code></li>
                                <li>Thư mục Ca sĩ tự nén: <code>Đức Phúc/Hơn Cả Yêu.mp3</code></li>
                                <li>File phẳng đặt tên: <code>Vũ. - Bước Qua Nhau.mp3</code> hoặc nhập Ca sĩ mặc định ở trên.</li>
                            </ul>
                        </div>

                        <div class="mayhen_admin_tmusic_progress_box" data-tmusic-progress-box hidden>
                            <div class="mayhen_admin_tmusic_progress_head">
                                <strong data-tmusic-progress-title>Đang chuẩn bị tải lên...</strong>
                                <span data-tmusic-progress-pct>0%</span>
                            </div>
                            <div class="mayhen_admin_tmusic_progress_bar">
                                <div class="mayhen_admin_tmusic_progress_fill" data-tmusic-progress-fill></div>
                            </div>
                            <div class="mayhen_admin_tmusic_progress_foot">
                                <span data-tmusic-progress-detail>Đang khởi tạo phiên...</span>
                                <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--danger" data-tmusic-progress-cancel>✕ Hủy</button>
                            </div>
                        </div>
                        <div class="mayhen_admin_tmusic_alert mayhen_admin_tmusic_alert--err" data-tmusic-progress-error hidden role="alert"></div>

                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary mayhen_admin_tmusic_btn--lg" data-tmusic-import-submit>
                            📥 Tải Lên &amp; Nhập Vào Kho Thư Viện
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- =============================================================== --}}
        {{-- KHỐI 2: XUẤT & NHẬP RIÊNG NHẠC CỦA MẪU THIỆP                     --}}
        {{-- =============================================================== --}}
        <div class="mayhen_admin_tmusic_zip_group">
            <div class="mayhen_admin_tmusic_zip_group_head">
                <span class="mayhen_admin_tmusic_zip_badge mayhen_admin_tmusic_zip_badge--template">PHẦN 2 • NHẠC CỦA MẪU THIỆP</span>
                <h2 class="mayhen_admin_tmusic_zip_group_title">💌 Xuất &amp; Nhập Riêng Nhạc Của Mẫu Thiệp ({{ $stats['builtin_audio_count'] ?? 0 }} tệp nhạc gốc • {{ $stats['builtin_audio_size_human'] ?? '0 B' }})</h2>
                <p class="mayhen_admin_tmusic_zip_group_desc">Chỉ thao tác với tệp nhạc gốc nằm trong thư mục từng mẫu (<code>templates/{slug}/...</code>) và bản đồ gán nhạc mặc định của {{ $stats['template_count'] }} mẫu thiệp. Tuyệt đối không trộn bài vào Kho Thư Viện.</p>
            </div>

            <div class="mayhen_admin_tmusic_grid_2">
                {{-- Card 2A: Xuất ZIP Nhạc Của Mẫu Thiệp --}}
                <div class="mayhen_admin_tmusic_card">
                    <h3 class="mayhen_admin_tmusic_card_title">📤 Xuất ZIP Nhạc Của Mẫu Thiệp</h3>
                    <p class="mayhen_admin_tmusic_card_desc">
                        Đóng gói riêng nhạc gốc theo từng slug mẫu thiệp và danh sách mẫu nào đang dùng bài hát nào (<code>manifest.json</code>) để sao lưu hoặc đồng bộ cấu hình mẫu sang máy chủ mới.
                    </p>

                    <form method="POST" action="{{ route('admin.template_music.export_template_zip') }}" class="mayhen_admin_tmusic_form" data-ignore-unsaved>
                        @csrf
                        <label class="mayhen_admin_tmusic_check">
                            <input type="checkbox" name="include_builtin_files" value="1" checked>
                            <span>Kèm toàn bộ tệp nhạc gốc trong thư mục từng mẫu (<code>{{ $stats['builtin_audio_count'] ?? 0 }}</code> tệp • <code>{{ $stats['builtin_audio_size_human'] ?? '0 B' }}</code>).</span>
                        </label>

                        <label class="mayhen_admin_tmusic_check">
                            <input type="checkbox" name="include_template_map" value="1" checked>
                            <span>Kèm bản đồ nhạc đang gắn cho các mẫu thiệp (<code>{{ $stats['templates_with_map_count'] ?? 0 }}</code> mẫu đang gán cấu hình trong DB).</span>
                        </label>

                        <div class="mayhen_admin_tmusic_hint_box">
                            Gói tải về có tên <code>mayhen-nhac-cua-mau-thiep-*.zip</code>, chỉ chứa thư mục <code>templates/{slug}/...</code> và <code>manifest.json</code>, nhẹ và không lẫn nhạc Kho Thư Viện.
                        </div>

                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--gold mayhen_admin_tmusic_btn--lg">
                            💌 Xuất ZIP Nhạc Của Mẫu Thiệp
                        </button>
                    </form>
                </div>

                {{-- Card 2B: Nhập ZIP Nhạc Của Mẫu Thiệp (Chunked 3MB) --}}
                <div class="mayhen_admin_tmusic_card">
                    <h3 class="mayhen_admin_tmusic_card_title">📥 Nhập ZIP Nhạc Của Mẫu Thiệp</h3>
                    <p class="mayhen_admin_tmusic_card_desc">
                        Khôi phục riêng tệp nhạc gốc vào đúng thư mục <code>assets/</code> của từng mẫu thiệp và/hoặc đồng bộ lại bản đồ nhạc mẫu theo <code>manifest.json</code> (tự động chia mảnh 3 MB chống treo trang).
                    </p>

                    <form method="POST"
                          action="{{ route('admin.template_music.import_template_zip') }}"
                          enctype="multipart/form-data"
                          class="mayhen_admin_tmusic_form"
                          data-tmusic-chunked-import="template_music"
                          data-ignore-unsaved>
                        @csrf
                        <label class="mayhen_admin_tmusic_field">
                            <span>Chọn tệp ZIP Nhạc Của Mẫu (.zip) *</span>
                            <input type="file" name="template_music_zip" accept=".zip,application/zip" required class="mayhen_admin_tmusic_input" data-tmusic-zip-file>
                        </label>
                        <div class="mayhen_admin_tmusic_file_preview" data-tmusic-zip-preview hidden></div>

                        <label class="mayhen_admin_tmusic_field">
                            <span>Khi tệp nhạc gốc của mẫu đã tồn tại</span>
                            <select name="conflict_mode" class="mayhen_admin_tmusic_select">
                                <option value="overwrite" selected>Ghi đè tệp nhạc gốc cũ của mẫu</option>
                                <option value="skip">Bỏ qua mẫu đã có tệp nhạc gốc</option>
                            </select>
                        </label>

                        <label class="mayhen_admin_tmusic_check">
                            <input type="checkbox" name="restore_builtin_files" value="1" checked>
                            <span>Khôi phục tệp nhạc gốc (<code>templates/{slug}/...</code> hoặc <code>{slug}/wedding-song.mp3</code>) vào đúng thư mục mẫu thiệp có trên hệ thống.</span>
                        </label>

                        <label class="mayhen_admin_tmusic_check">
                            <input type="checkbox" name="apply_template_map" value="1" checked>
                            <span>Áp dụng lại bản đồ nhạc mặc định cho các mẫu thiệp theo <code>manifest.json</code>.</span>
                        </label>

                        <div class="mayhen_admin_tmusic_progress_box" data-tmusic-progress-box hidden>
                            <div class="mayhen_admin_tmusic_progress_head">
                                <strong data-tmusic-progress-title>Đang chuẩn bị tải lên...</strong>
                                <span data-tmusic-progress-pct>0%</span>
                            </div>
                            <div class="mayhen_admin_tmusic_progress_bar">
                                <div class="mayhen_admin_tmusic_progress_fill" data-tmusic-progress-fill></div>
                            </div>
                            <div class="mayhen_admin_tmusic_progress_foot">
                                <span data-tmusic-progress-detail>Đang khởi tạo phiên...</span>
                                <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--danger" data-tmusic-progress-cancel>✕ Hủy</button>
                            </div>
                        </div>
                        <div class="mayhen_admin_tmusic_alert mayhen_admin_tmusic_alert--err" data-tmusic-progress-error hidden role="alert"></div>

                        <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary mayhen_admin_tmusic_btn--lg" data-tmusic-import-submit>
                            💌 Tải Lên &amp; Khôi Phục Nhạc Mẫu Thiệp
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- MODAL 1: Sửa Tên Bài Hát / Chuyển Thư Mục Ca Sĩ --}}
<div class="mayhen_admin_tmusic_modal" data-tmusic-edit-modal hidden>
    <div class="mayhen_admin_tmusic_modal_card">
        <div class="mayhen_admin_tmusic_modal_head">
            <h3 class="mayhen_admin_tmusic_card_title">✎ Sửa Tên Bài Hát / Đổi Ca Sĩ</h3>
            <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-modal-close>✕</button>
        </div>
        <p class="mayhen_admin_tmusic_card_desc">
            Khi đổi tên hoặc di chuyển bài hát sang Ca sĩ khác, hệ thống sẽ <strong>tự động cập nhật lại đường dẫn nhạc</strong> trên toàn bộ Mẫu thiệp đang sử dụng bài này.
        </p>
        <form method="POST" action="" class="mayhen_admin_tmusic_form" data-tmusic-edit-form data-ignore-unsaved>
            @csrf
            @method('PUT')
            <label class="mayhen_admin_tmusic_field">
                <span>Tên bài hát *</span>
                <input type="text" name="title" required maxlength="120" class="mayhen_admin_tmusic_input">
            </label>
            <label class="mayhen_admin_tmusic_field">
                <span>Vị trí lưu</span>
                <select name="storage_scope" class="mayhen_admin_tmusic_select" data-tmusic-edit-scope>
                    <option value="singer">Thư mục Ca sĩ (singer/{Ca sĩ}/)</option>
                    <option value="root">Thư mục gốc chung (musics/)</option>
                </select>
            </label>
            <label class="mayhen_admin_tmusic_field" data-tmusic-edit-artist-wrap>
                <span>Tên Ca sĩ / Bộ sưu tập</span>
                <input type="text" name="artist" maxlength="120" list="mayhen_tmusic_artists_datalist" placeholder="VD: Kai Đinh" class="mayhen_admin_tmusic_input">
            </label>
            <datalist id="mayhen_tmusic_artists_datalist">
                @foreach ($artists as $ar)
                    <option value="{{ $ar['name'] }}"></option>
                @endforeach
            </datalist>
            <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary">💾 Lưu Thay Đổi &amp; Đồng Bộ Mẫu Thiệp</button>
        </form>
    </div>
</div>

{{-- MODAL 2: Đổi Tên Thư Mục Ca Sĩ --}}
<div class="mayhen_admin_tmusic_modal" data-tmusic-artist-modal hidden>
    <div class="mayhen_admin_tmusic_modal_card">
        <div class="mayhen_admin_tmusic_modal_head">
            <h3 class="mayhen_admin_tmusic_card_title">🎤 Đổi Tên Thư Mục Ca Sĩ / Bộ Sưu Tập</h3>
            <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-modal-close>✕</button>
        </div>
        <p class="mayhen_admin_tmusic_card_desc">
            Toàn bộ bài hát của ca sĩ này sẽ được chuyển sang tên thư mục mới và đồng bộ lại URL nhạc trên các Mẫu thiệp liên quan.
        </p>
        <form method="POST" action="{{ route('admin.template_music.artists.rename') }}" class="mayhen_admin_tmusic_form" data-ignore-unsaved>
            @csrf
            <label class="mayhen_admin_tmusic_field">
                <span>Chọn Ca sĩ hiện tại *</span>
                <select name="old_artist" required class="mayhen_admin_tmusic_select">
                    @foreach ($artists as $ar)
                        <option value="{{ $ar['name'] }}">{{ $ar['name'] }} ({{ $ar['track_count'] }} bài)</option>
                    @endforeach
                </select>
            </label>
            <label class="mayhen_admin_tmusic_field">
                <span>Tên Ca sĩ / Bộ sưu tập mới *</span>
                <input type="text" name="new_artist" required maxlength="120" placeholder="Nhập tên mới..." class="mayhen_admin_tmusic_input">
            </label>
            <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary">💾 Đổi Tên &amp; Đồng Bộ</button>
        </form>
    </div>
</div>

{{-- MODAL 3: Gắn 1 Bài Hát Cho Các Mẫu Thiệp --}}
<div class="mayhen_admin_tmusic_modal" data-tmusic-assign-track-modal hidden>
    <div class="mayhen_admin_tmusic_modal_card mayhen_admin_tmusic_modal_card--lg">
        <div class="mayhen_admin_tmusic_modal_head">
            <h3 class="mayhen_admin_tmusic_card_title">💌 Gắn Bài Hát Vào Mẫu Thiệp</h3>
            <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-modal-close>✕</button>
        </div>
        <p class="mayhen_admin_tmusic_card_desc">
            Bài hát đang chọn: <strong data-tmusic-assign-track-label></strong>
        </p>
        <form method="POST" action="{{ route('admin.template_music.assign_templates') }}" class="mayhen_admin_tmusic_form" data-ignore-unsaved>
            @csrf
            <input type="hidden" name="assign_mode" value="url">
            <input type="hidden" name="return_tab" value="library">
            <input type="hidden" name="music_url" value="" data-tmusic-assign-track-url>

            <div class="mayhen_admin_tmusic_tpl_checklist">
                @foreach ($templates as $tpl)
                    <label class="mayhen_admin_tmusic_tpl_check_item">
                        <input type="checkbox" name="template_ids[]" value="{{ $tpl['id'] }}">
                        <span>
                            <strong>{{ $tpl['name'] }}</strong>
                            <small>{{ $tpl['matched_title'] }}</small>
                        </span>
                    </label>
                @endforeach
            </div>

            <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary">✨ Gắn Nhạc Cho Các Mẫu Đã Chọn</button>
        </form>
    </div>
</div>

{{-- MODAL 4: Đổi Nhạc Nhanh Cho 1 Mẫu Thiệp Cụ Thể --}}
<div class="mayhen_admin_tmusic_modal" data-tmusic-single-tpl-modal hidden>
    <div class="mayhen_admin_tmusic_modal_card">
        <div class="mayhen_admin_tmusic_modal_head">
            <h3 class="mayhen_admin_tmusic_card_title">🎵 Đổi Nhạc Mặc Định Cho Mẫu Thiệp</h3>
            <button type="button" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--ghost" data-tmusic-modal-close>✕</button>
        </div>
        <p class="mayhen_admin_tmusic_card_desc">
            Mẫu thiệp: <strong data-tmusic-single-tpl-name></strong>
        </p>
        <form method="POST" action="{{ route('admin.template_music.assign_templates') }}" class="mayhen_admin_tmusic_form" data-ignore-unsaved>
            @csrf
            <input type="hidden" name="return_tab" value="templates">
            <input type="hidden" name="template_ids[]" value="" data-tmusic-single-tpl-id>

            <label class="mayhen_admin_tmusic_field">
                <span>Chế độ</span>
                <select name="assign_mode" class="mayhen_admin_tmusic_select" data-tmusic-single-mode>
                    <option value="url" selected>Chọn bài nhạc mới</option>
                    <option value="reset_builtin">↺ Khôi phục nhạc gốc của mẫu thiệp</option>
                </select>
            </label>

            <label class="mayhen_admin_tmusic_field" data-tmusic-single-url-wrap>
                <span>Chọn bài hát</span>
                <select name="music_url" class="mayhen_admin_tmusic_select" data-tmusic-single-url-select>
                    <option value="">-- Chọn bản nhạc --</option>
                    @if (count($tracks) > 0)
                        <optgroup label="🎵 Kho Nhạc Thư Viện">
                            @foreach ($tracks as $track)
                                <option value="{{ $track['relative_url'] ?? $track['url'] }}">
                                    {{ $track['artist'] }} — {{ $track['title'] }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    <optgroup label="✨ Tuyển Chọn Quiet Luxury">
                        @foreach ($curatedTracks as $ct)
                            @php
                                $ctPath = parse_url($ct['preview_url'], PHP_URL_PATH) ?: $ct['preview_url'];
                            @endphp
                            <option value="{{ $ctPath }}">{{ $ct['title'] }} ({{ $ct['artist'] }})</option>
                        @endforeach
                    </optgroup>
                </select>
            </label>

            <button type="submit" class="mayhen_admin_tmusic_btn mayhen_admin_tmusic_btn--primary">💾 Lưu Nhạc Cho Mẫu Thiệp</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset_v('assets/admin/js/pages/template-music.js') }}" defer></script>
@endpush
