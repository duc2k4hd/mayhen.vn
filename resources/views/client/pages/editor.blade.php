@extends('client.layouts.master')

@section('title', 'Đang chọn mẫu: "' . ($selectedTemplate ? $selectedTemplate->name : 'Thiệp Mời') . '"')
@section('meta_description', 'Tự tạo thiệp cưới online phong cách Quiet Luxury dễ dàng với chế độ xem thử realtime chính xác theo từng mẫu thiệp.')
@section('robots', 'noindex, nofollow')

@section('hide_chrome', 'true')
@section('body_class', 'mayhen_editor_body_fullscreen')
@section('main_class', 'mayhen_editor_main_fullscreen')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/editor-v2.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/editor-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/editor-tour.css') }}">
@endpush

@php
    $sections = $schema['sections'] ?? [];
    if (empty($sections)) {
        $sections = [
            [
                'id' => 'basic',
                'title' => 'Thông Tin Hôn Lễ',
                'description' => 'Nhập thông tin cơ bản của cô dâu và chú rể',
                'fields' => [
                    ['key' => 'wedding.groom_name', 'label' => 'Họ tên Chú Rể', 'type' => 'text', 'required' => true, 'default' => 'Tràng Đức'],
                    ['key' => 'wedding.bride_name', 'label' => 'Họ tên Cô Dâu', 'type' => 'text', 'required' => true, 'default' => 'Ngọc Phượng'],
                    ['key' => 'wedding.wedding_date', 'label' => 'Ngày cử hành hôn lễ', 'type' => 'date', 'required' => true, 'default' => '2027-03-07'],
                ],
            ],
        ];
    }

    $formatInputName = function (string $key): string {
        $parts = explode('.', $key);
        $first = array_shift($parts);

        return empty($parts) ? $first : $first . '[' . implode('][', $parts) . ']';
    };

    $formatOldKey = function (string $key): string {
        return str_replace(['[', ']'], ['.', ''], $key);
    };
@endphp

@section('content')
    <div class="mayhen_editor_wrapper mayhen_editor_v2_container">
        <!-- 1. Studio Topbar V2 -->
        <header class="mayhen_editor_topbar">
            <div class="mayhen_editor_topbar_left">
                <a href="{{ route('templates.index') }}" class="mayhen_editor_topbar_back_btn" title="Trở về danh sách mẫu thiệp">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m15 18-6-6 6-6"/></svg>
                </a>
                <div class="mayhen_editor_topbar_title">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--mayhen-color-primary);">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span>Studio Tạo Thiệp</span>
                </div>

                <!-- Template Active Chip & Quick Switcher -->
                <button type="button" class="mayhen_editor_template_chip" data-mayhen-action="open-template-modal" title="Bấm để đổi sang mẫu thiệp khác">
                    <img src="{{ $selectedTemplate->thumbnail_url }}" alt="{{ $selectedTemplate->name }}" class="mayhen_editor_template_chip_thumb">
                    <span class="mayhen_editor_template_chip_name">{{ $selectedTemplate->name }}</span>
                    <span style="font-size: 0.6875rem; color: var(--mayhen-color-primary); font-weight: 700;">Đổi mẫu</span>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                </button>

                <!-- Autosave Live Pill -->
                <div class="mayhen_editor_save_pill" id="mayhen_save_pill" data-status="idle" title="Trạng thái lưu trữ nháp">
                    <span class="mayhen_editor_save_dot"></span>
                    <span class="mayhen_editor_save_text">Đã sẵn sàng</span>
                </div>
            </div>

                <!-- Segmented Switcher cho Mobile: Nhập Liệu ⇄ Xem Thiệp -->
            <div class="mayhen_editor_mode_switcher" data-mayhen-tour="mobile-switcher" role="tablist" aria-label="Chuyển chế độ màn hình">
                <button type="button" class="mayhen_editor_mode_btn active" data-editor-mode="form" role="tab" aria-selected="true">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    <span>Nhập Liệu</span>
                </button>
                <button type="button" class="mayhen_editor_mode_btn" data-editor-mode="preview" role="tab" aria-selected="false">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>Xem Thiệp</span>
                </button>
            </div>

            <div class="mayhen_editor_topbar_actions">
                <!-- Undo / Redo -->
                <div class="mayhen_editor_history_group">
                    <button type="button" class="mayhen_editor_btn_history" id="mayhen_btn_undo" title="Hoàn tác (Ctrl+Z)" disabled>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/></svg>
                    </button>
                    <button type="button" class="mayhen_editor_btn_history" id="mayhen_btn_redo" title="Làm lại (Ctrl+Y)" disabled>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3l3 2.7"/></svg>
                    </button>
                </div>

                <!-- Device Preview Switcher -->
                <div class="mayhen_editor_device_group">
                    <button type="button" class="mayhen_editor_btn_device active" id="mayhen_btn_device_mobile" title="Xem trên màn hình điện thoại">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    </button>
                    <button type="button" class="mayhen_editor_btn_device" id="mayhen_btn_device_desktop" title="Xem trên màn hình máy tính">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    </button>
                </div>

                <!-- Zoom Canvas Controls (Studio V3) -->
                <div class="mayhen_editor_v3_zoom_group" role="group" aria-label="Thu phóng khung xem trước">
                    <button type="button" class="mayhen_editor_v3_zoom_btn" data-v3-zoom-btn="75">75%</button>
                    <button type="button" class="mayhen_editor_v3_zoom_btn is-active" data-v3-zoom-btn="100">100%</button>
                    <button type="button" class="mayhen_editor_v3_zoom_btn" data-v3-zoom-btn="115">115%</button>
                </div>

                <!-- Guest Experience Toggle (Studio V3) -->
                <button type="button" class="mayhen_editor_v3_guest_btn" id="mayhen_v3_guest_mode_btn" title="Tắt khung chọn để trải nghiệm thiệp đúng như khách mời">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>Xem như khách</span>
                </button>

                <!-- Kiểm Tra Thông Tin Chưa Thêm / Chưa Sửa -->
                <button type="button" class="mayhen_editor_doctor_btn" id="mayhen_btn_quality_doctor" title="Xem danh sách các thông tin trên thiệp chưa được thêm hoặc chưa chỉnh sửa">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <span style="font-size: 11px; font-weight: 700; color: #1F1D1A;" id="mayhen_doctor_score_label">Kiểm tra</span>
                </button>

                <!-- Hướng Dẫn Tương Tác Từng Bước (Interactive Product Tour — /tao-thiep) -->
                <button type="button"
                        class="mayhen_editor_tour_trigger_btn"
                        id="mayhen_editor_tour_trigger_btn"
                        data-mayhen-tour="tour-trigger"
                        title="Xem hướng dẫn sử dụng Studio"
                        aria-label="Xem hướng dẫn sử dụng Studio">
                    <span class="mayhen_editor_tour_trigger_icon" aria-hidden="true">?</span>
                    <span class="mayhen_editor_tour_trigger_label">Hướng dẫn</span>
                </button>

                <!-- Submit / Publish Button -->
                <button type="button" class="mayhen_editor_btn_submit" data-mayhen-action="trigger-submit" data-mayhen-tour="topbar-publish">
                    <span>Xuất Bản Thiệp</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </div>
        </header>

        <!-- 2. Main Split Studio Grid V2 -->
        <div class="mayhen_editor_v2_body">
            <!-- Zone 1: Left Tool Rail (Thanh Công Cụ Dọc Trực Quan) -->
            <aside class="mayhen_editor_left_rail">
                <button type="button" class="mayhen_editor_rail_item active" data-rail-tab="content" title="Nhập thông tin đám cưới">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    <span>Nội Dung</span>
                </button>
                <button type="button" class="mayhen_editor_rail_item" data-rail-tab="sections" title="Kéo thả sắp xếp thứ tự các phần">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                    <span>Bố Cục</span>
                </button>
                <button type="button" class="mayhen_editor_rail_item" data-rail-tab="theme" title="Chọn bảng màu Quiet Luxury & tem sáp">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                    <span>Màu Sắc</span>
                </button>
                <button type="button" class="mayhen_editor_rail_item" data-rail-tab="decor" title="Thêm chữ trang trí, dấu sáp, sticker SVG & khung ảnh">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span>Trang Trí</span>
                </button>
                <button type="button" class="mayhen_editor_rail_item" data-rail-tab="music" title="Kho nhạc cưới lãng mạn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                    <span>Âm Nhạc</span>
                </button>
                <button type="button" class="mayhen_editor_rail_item" id="mayhen_rail_btn_ai_copywriter" title="Trợ Lý AI Biên Tập Nội Dung Cưới (Mục 2.9 DOCX)">
                    <span style="font-size: 18px; line-height: 1;">✨</span>
                    <span>Trợ Lý AI</span>
                </button>
                <button type="button" class="mayhen_editor_rail_item" data-mayhen-action="open-template-modal" title="Đổi sang mẫu thiệp khác">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                    <span>Đổi Mẫu</span>
                </button>
            </aside>

            <!-- Zone 2: Contextual Drawer Subpanel (520px) -->
            <div class="mayhen_editor_drawer_panel" id="mayhen_drawer_panel">
                <!-- Subpanel 1: Form Nhập Liệu Nội Dung -->
                <div class="mayhen_editor_subpanel" data-panel-name="content" style="display: flex;">
                    <!-- Stepper Navigation Pills -->
                    <nav class="mayhen_editor_stepper_nav" aria-label="Các bước nhập liệu">
                    @foreach ($sections as $index => $section)
                        @php
                            $shortTitle = $section['short_title'] ?? match ($section['id'] ?? '') {
                                'hero' => 'Trang Bìa',
                                'story' => 'Lời Ngỏ',
                                'parents' => 'Gia Đình',
                                'couple' => 'Đôi Uyên Ương',
                                'countdown_calendar' => 'Đếm Ngược',
                                'events' => 'Sự Kiện',
                                'groom_family', 'groom_events' => 'Nhà Trai',
                                'bride_family', 'bride_events' => 'Nhà Gái',
                                'timeline', 'story_and_timeline' => 'Lịch Trình',
                                'dresscode' => 'Trang Phục',
                                'album', 'gallery', 'gallery_and_photos' => 'Ảnh Cưới',
                                'gift', 'banking', 'gift_and_music' => 'Mừng Cưới',
                                'ending' => 'Lời Chúc',
                                default => \Illuminate\Support\Str::limit($section['title'], 18)
                            };
                        @endphp
                        <button type="button" 
                                class="mayhen_editor_stepper_tab {{ $index === 0 ? 'mayhen_editor_stepper_tab_active' : '' }}" 
                                data-mayhen-step="{{ $index + 1 }}"
                                data-section-id="{{ $section['id'] }}"
                                title="{{ $section['title'] }}">
                            <span class="mayhen_editor_stepper_tab_num">{{ $index + 1 }}</span>
                            <span>{{ $shortTitle }}</span>
                        </button>
                    @endforeach
                </nav>

                <section class="mayhen_editor_recovery" id="mayhen_editor_recovery" aria-labelledby="mayhen_editor_recovery_title" hidden>
                    <h2 id="mayhen_editor_recovery_title">Có bản nháp chưa khớp với thiệp hiện tại</h2>
                    <p id="mayhen_editor_recovery_description">Bản trên máy có thể chứa thay đổi chưa lưu. Hãy tải bản nháp xuống nếu cần; khi tiếp tục, một bản dự phòng sẽ được giữ trong trình duyệt này.</p>
                    <div class="mayhen_editor_recovery_actions">
                        <button type="button" class="mayhen_editor_recovery_button" id="mayhen_editor_recovery_download">Tải bản nháp xuống</button>
                        <button type="button" class="mayhen_editor_recovery_button" id="mayhen_editor_recovery_continue">Dùng bản trên máy chủ</button>
                    </div>
                    <p class="mayhen_editor_recovery_message" id="mayhen_editor_recovery_message" role="status" aria-live="polite"></p>
                </section>

                <form id="mayhen_editor_form" action="{{ route('invitation.store') }}" method="POST" data-revision-conflict="{{ $errors->has('revision_id') ? 'true' : 'false' }}">
                    @csrf
                    <input type="hidden" name="template_id" id="template_id" value="{{ $selectedTemplate->id }}">
                    @if (isset($editingInvitation) && $editingInvitation)
                        <input type="hidden" name="invitation_id" id="invitation_id" value="{{ $editingInvitation->id }}">
                        <input type="hidden" name="revision_id" id="invitation_revision_id" value="{{ $editingInvitation->revision_id }}">
                    @endif
                    @error('revision_id')
                        <p class="mayhen_editor_revision_error" role="alert">{{ $message }}</p>
                    @enderror
                    @php
                        $initialMergedConfig = [];
                        if (isset($editingInvitation) && $editingInvitation) {
                            $pubCfg = is_array($editingInvitation->custom_config) ? $editingInvitation->custom_config : (json_decode((string) $editingInvitation->custom_config, true) ?: []);
                            $drfCfg = is_array($editingInvitation->draft_config) ? $editingInvitation->draft_config : (json_decode((string) $editingInvitation->draft_config, true) ?: []);
                            $initialMergedConfig = array_merge($pubCfg, $drfCfg);
                            if (!empty($drfCfg['visual_editor']) && is_array($drfCfg['visual_editor'])) {
                                $initialMergedConfig['visual_editor'] = \App\Services\VisualEditorSanitizerService::sanitizeAndMerge(
                                    is_array($pubCfg['visual_editor'] ?? null) ? $pubCfg['visual_editor'] : [],
                                    $drfCfg['visual_editor']
                                );
                            }
                        }
                    @endphp
                    <input type="hidden" name="invitation[custom_config]" id="invitation_custom_config" value="{{ json_encode($initialMergedConfig, JSON_UNESCAPED_UNICODE) }}">
                    @php
                        $currentMusicUrl = old('wedding.music_url', $editingInvitation->wedding->music_url ?? ($selectedTemplate->default_config['music_url'] ?? ''));
                        if (empty($currentMusicUrl)) {
                            $audioCandidates = ['wedding-song.mp3', 'music.mp3', 'audio/wedding-melody.mp3', 'audio.mp3'];
                            foreach ($audioCandidates as $audioRelPath) {
                                if (file_exists(resource_path("views/client/invitations/{$selectedTemplate->slug}/assets/{$audioRelPath}"))) {
                                    $currentMusicUrl = url('/mau-thiep/' . $selectedTemplate->slug . '/assets/' . $audioRelPath);
                                    break;
                                }
                            }
                            if (empty($currentMusicUrl)) {
                                $currentMusicUrl = asset('assets/client/audio/canon-in-d.mp3');
                            }
                        }
                    @endphp
                    <input type="hidden" name="wedding[music_url]" id="wedding_music_url" data-sync-key="wedding.music_url" value="{{ $currentMusicUrl }}">

                    @foreach ($sections as $index => $section)
                        <div class="mayhen_editor_step_content {{ $index === 0 ? 'mayhen_editor_step_active' : '' }}" data-step-panel="{{ $index + 1 }}" data-section-id="{{ $section['id'] }}">
                            <div class="mayhen_editor_step_header">
                                <h2 class="mayhen_editor_step_heading">
                                    <span>{{ $index + 1 }}. {{ $section['title'] }}</span>
                                </h2>
                                @if (!empty($section['description']))
                                    <p class="mayhen_editor_step_subtext">{{ $section['description'] }}</p>
                                @endif
                            </div>

                            @if ($section['id'] === 'story')
                                <div class="mayhen_editor_ai_story_banner" style="margin-bottom: 20px; background: linear-gradient(135deg, #FFFDF9 0%, #FBF6EE 100%); border: 1px solid #EADECA; border-radius: 12px; padding: 14px 16px; box-shadow: 0 2px 8px rgba(197, 168, 128, 0.1); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); display: flex; align-items: center; justify-content: center; color: #FFF; font-size: 16px; flex-shrink: 0;">
                                            ✨
                                        </div>
                                        <div>
                                            <strong style="font-size: 13px; color: #1F1D1A; display: block;">Trợ Lý Viết Lời Ngỏ Tình Yêu (AI Story Writer)</strong>
                                            <span style="font-size: 12px; color: #7A726A;">Nhập kỷ niệm, AI gợi ý 3 phương án lời ngỏ Quiet Luxury chạm tới trái tim.</span>
                                        </div>
                                    </div>
                                    <button type="button" class="mayhen_client_button_base mayhen_client_button_sm btn-open-ai-suite" data-default-ai-tab="story" id="btn-open-ai-story" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 12px; font-weight: 600; padding: 8px 14px; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                                        <span>Gợi Ý Lời Ngỏ</span>
                                    </button>
                                </div>
                            @elseif ($section['id'] === 'events')
                                <div class="mayhen_editor_ai_story_banner" style="margin-bottom: 20px; background: linear-gradient(135deg, #FFFDF9 0%, #FBF6EE 100%); border: 1px solid #EADECA; border-radius: 12px; padding: 14px 16px; box-shadow: 0 2px 8px rgba(197, 168, 128, 0.1); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); display: flex; align-items: center; justify-content: center; color: #FFF; font-size: 16px; flex-shrink: 0;">
                                            💌
                                        </div>
                                        <div>
                                            <strong style="font-size: 13px; color: #1F1D1A; display: block;">Trợ Lý Soạn Lời Mời Cưới (AI Invitation Copywriter)</strong>
                                            <span style="font-size: 12px; color: #7A726A;">Gợi ý lời mời trang trọng chuẩn lễ nghi hoặc hiện đại, tối giản.</span>
                                        </div>
                                    </div>
                                    <button type="button" class="mayhen_client_button_base mayhen_client_button_sm btn-open-ai-suite" data-default-ai-tab="invitations" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 12px; font-weight: 600; padding: 8px 14px; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                                        <span>Gợi Ý Lời Mời</span>
                                    </button>
                                </div>
                            @elseif ($section['id'] === 'gift')
                                <div class="mayhen_editor_ai_story_banner" style="margin-bottom: 20px; background: linear-gradient(135deg, #FFFDF9 0%, #FBF6EE 100%); border: 1px solid #EADECA; border-radius: 12px; padding: 14px 16px; box-shadow: 0 2px 8px rgba(197, 168, 128, 0.1); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); display: flex; align-items: center; justify-content: center; color: #FFF; font-size: 16px; flex-shrink: 0;">
                                            🕊️
                                        </div>
                                        <div>
                                            <strong style="font-size: 13px; color: #1F1D1A; display: block;">Trợ Lý Tâm Thư Cảm Ơn (AI Thank You Notes)</strong>
                                            <span style="font-size: 12px; color: #7A726A;">Gợi ý lời tri ân sâu sắc gửi quan khách, bạn bè và hai bên gia đình.</span>
                                        </div>
                                    </div>
                                    <button type="button" class="mayhen_client_button_base mayhen_client_button_sm btn-open-ai-suite" data-default-ai-tab="thank_you" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 12px; font-weight: 600; padding: 8px 14px; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                                        <span>Gợi Ý Lời Cảm Ơn</span>
                                    </button>
                                </div>
                            @endif

                            <div class="mayhen_editor_fields_container mayhen_editor_fields_grid">
                                @php
                                    $fields = $section['fields'] ?? [];
                                @endphp

                                @foreach ($fields as $field)
                                    @php
                                        $fieldKey = $field['key'] ?? $field['name'] ?? null;
                                        if (empty($fieldKey)) {
                                            continue;
                                        }
                                        if (!str_contains($fieldKey, '.')) {
                                            if (in_array($fieldKey, ['groom_name', 'bride_name', 'wedding_date', 'groom_parents', 'bride_parents', 'cover_photo_url', 'music_url'])) {
                                                $fieldKey = 'wedding.' . $fieldKey;
                                            } else {
                                                $fieldKey = 'wedding.extra_data.' . $fieldKey;
                                            }
                                        }
                                        $inputName = $formatInputName($fieldKey);
                                        $oldKey = $formatOldKey($inputName);
                                        $fieldId = str_replace('.', '_', $fieldKey);

                                        // Lấy giá trị khởi tạo: ưu tiên old input -> giá trị thiệp cũ đang sửa -> default trong schema
                                        $editingVal = null;
                                        $hasEditingValue = false;
                                        if (isset($editingInvitation) && $editingInvitation->wedding) {
                                            $cleanKey = str_replace(['wedding.', 'invitation.'], '', $fieldKey);
                                            if (str_starts_with($cleanKey, 'extra_data.')) {
                                                $extraSub = str_replace('extra_data.', '', $cleanKey);
                                                $editingExtra = $editingInvitation->wedding->extra_data ?? [];
                                                $hasEditingValue = \Illuminate\Support\Arr::has($editingExtra, $extraSub);
                                                $editingVal = \Illuminate\Support\Arr::get($editingExtra, $extraSub);

                                                // Fallback tu chuoi cu neu chua co extra_data
                                                if (!$hasEditingValue) {
                                                    $gParents = (string) ($editingInvitation->wedding->groom_parents ?? "");
                                                    $bParents = (string) ($editingInvitation->wedding->bride_parents ?? "");
                                                    if ($extraSub === "groom_father" && preg_match("/ÔNG:\s*([^&]+?)(?=\s*(&|BÀ:|$))/ui", $gParents, $m)) {
                                                        $editingVal = trim($m[1]);
                                                    } elseif ($extraSub === "groom_mother" && preg_match("/BÀ:\s*(.+)$/ui", $gParents, $m)) {
                                                        $editingVal = trim($m[1]);
                                                    } elseif ($extraSub === "bride_father" && preg_match("/ÔNG:\s*([^&]+?)(?=\s*(&|BÀ:|$))/ui", $bParents, $m)) {
                                                        $editingVal = trim($m[1]);
                                                    } elseif ($extraSub === "bride_mother" && preg_match("/BÀ:\s*(.+)$/ui", $bParents, $m)) {
                                                        $editingVal = trim($m[1]);
                                                    } elseif ($extraSub === "groom_bank_holder") {
                                                        $editingVal = $editingInvitation->wedding->extra_data['groom_account_name'] ?? ($editingInvitation->wedding->bank_account_name ?? null);
                                                    } elseif ($extraSub === "bride_bank_holder") {
                                                        $editingVal = $editingInvitation->wedding->extra_data['bride_account_name'] ?? null;
                                                    } elseif ($extraSub === "groom_bank_account") {
                                                        $editingVal = $editingInvitation->wedding->extra_data['groom_account_number'] ?? ($editingInvitation->wedding->bank_account_number ?? null);
                                                    } elseif ($extraSub === "bride_bank_account") {
                                                        $editingVal = $editingInvitation->wedding->extra_data['bride_account_number'] ?? null;
                                                    } elseif ($extraSub === "groom_party_address") {
                                                        $editingVal = $editingInvitation->wedding->extra_data['event_party_address'] ?? ($editingInvitation->wedding->venue_address ?? null);
                                                    }
                                                    $hasEditingValue = $editingVal !== null;
                                                }
                                            } else {
                                                $hasEditingValue = array_key_exists($cleanKey, $editingInvitation->wedding->getAttributes());
                                                $editingVal = $editingInvitation->wedding->{$cleanKey} ?? null;
                                            }
                                        }

                                        // Không điền sẵn bản đồ của địa điểm mẫu: để trống thì mẫu tự dựng bản đồ theo địa chỉ khách nhập.
                                        $isDemoMapLink = preg_match('/map_(link|url)$/', $fieldKey) === 1;
                                        $defaultVal = $hasEditingValue ? $editingVal : ($isDemoMapLink ? '' : ($field['default'] ?? ''));
                                        $val = old($oldKey, $defaultVal);
                                        $type = $field['type'] ?? 'text';
                                        if ($type === 'date' && $val instanceof \DateTimeInterface) {
                                            $val = $val->format('Y-m-d');
                                        }
                                        $label = $field['label'] ?? $fieldKey;
                                        $isRequired = !empty($field['required']);
                                        $isFullWidth = in_array($type, ['repeater', 'gallery', 'textarea', 'color'])
                                            || ($type === 'image' && !str_contains($fieldKey, 'groom_photo') && !str_contains($fieldKey, 'bride_photo'))
                                            || str_contains($fieldKey, 'extra_data.qr_')
                                            || str_contains($fieldKey, 'dresscode_colors')
                                            || str_contains($fieldKey, 'music_url')
                                            || str_contains($fieldKey, 'map_')
                                            || str_contains($fieldKey, 'address')
                                            || $fieldKey === 'wedding.wedding_date';
                                        $groupClass = 'mayhen_client_form_group' . ($isFullWidth ? ' is-full-width' : '');
                                    @endphp

                                    @if (str_contains($fieldKey, 'lunar'))
                                        {{-- Trường Ngày Âm lịch: Tự động tính toán theo Dương lịch 100%, ẩn ô nhập liệu để người dùng không phải chọn thủ công --}}
                                        <input type="hidden" 
                                               id="{{ $fieldId }}" 
                                               name="{{ $inputName }}" 
                                               data-sync-key="{{ $fieldKey }}" 
                                               value="{{ is_string($val) ? $val : '' }}"
                                               class="mayhen_auto_lunar_input">

                                    @elseif ($type === 'repeater')
                                        {{-- Trường dạng danh sách repeater (Ví dụ Timeline) --}}
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label">{{ $label }}</label>
                                            <div class="mayhen_editor_repeater_list">
                                                @php
                                                    $items = is_array($val) ? $val : ($field['default'] ?? []);
                                                @endphp
                                                @foreach ($items as $rIdx => $rItem)
                                                    <div class="mayhen_editor_repeater_item">
                                                        <input type="time" 
                                                               name="{{ $inputName }}[{{ $rIdx }}][time]" 
                                                               class="mayhen_client_form_input mayhen_time_picker_input mayhen_picker_must_select" 
                                                               value="{{ is_array($rItem) && array_key_exists('time', $rItem) ? ($rItem['time'] ?? '') : '' }}"
                                                               onkeydown="if(event.key!=='Tab'&&event.key!=='Enter'&&event.key!=='Escape')return false;"
                                                               onpaste="return false;"
                                                               data-sync-key="{{ $fieldKey }}.{{ $rIdx }}.time">
                                                        <input type="text" 
                                                               name="{{ $inputName }}[{{ $rIdx }}][title]" 
                                                               class="mayhen_client_form_input" 
                                                               value="{{ $rItem['title'] ?? '' }}" 
                                                               placeholder="Nội dung sự kiện..."
                                                               data-sync-key="{{ $fieldKey }}.{{ $rIdx }}.title">
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div class="mayhen_editor_input_help">Chỉnh sửa giờ và các mốc trình tự cử hành hôn lễ</div>
                                        </div>

                                    @elseif ($type === 'gallery')
                                        {{-- Trường Album ảnh kèm nút tải ảnh trực tiếp --}}
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label">{{ $label }}</label>
                                            <div class="mayhen_editor_gallery_grid">
                                                @php
                                                    $defaultGalleryList = !empty($field['default']) && is_array($field['default'])
                                                        ? $field['default']
                                                        : ($selectedTemplate->default_gallery ?? []);
                                                @endphp
                                                @for ($gIdx = 0; $gIdx < ($field['max_items'] ?? 10); $gIdx++)
                                                    @php
                                                        $defaultImg = $defaultGalleryList[$gIdx] ?? '';
                                                        $cleanDefaultImg = ltrim(preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $defaultImg), '/');
                                                        $cleanDefaultImg = ltrim(preg_replace('#^assets/#', '', $cleanDefaultImg), '/');
                                                        $defaultImgUrl = !empty($cleanDefaultImg) 
                                                            ? "/mau-thiep/{$selectedTemplate->slug}/assets/{$cleanDefaultImg}" 
                                                            : $selectedTemplate->thumbnail_url;

                                                        $rawItemVal = is_array($val) && isset($val[$gIdx]) && !empty($val[$gIdx]) ? $val[$gIdx] : null;
                                                        $isUserUploaded = is_string($rawItemVal) && (str_starts_with($rawItemVal, 'data:image/') || preg_match('#^(?:https?://[^/]+)?/?(storage|uploads)/#', $rawItemVal));

                                                        if ($isUserUploaded) {
                                                            $gVal = $rawItemVal;
                                                            $galleryThumbSrc = $rawItemVal;
                                                        } else {
                                                            $gVal = $defaultImgUrl;
                                                            $galleryThumbSrc = $defaultImgUrl;
                                                        }
                                                        $gId = "gallery_photo_{$gIdx}";
                                                    @endphp
                                                    <div class="mayhen_editor_gallery_item_box">
                                                        <div class="mayhen_editor_image_field_row">
                                                            <img src="{{ $galleryThumbSrc }}" 
                                                                 alt="Ảnh {{ $gIdx + 1 }}" 
                                                                 class="mayhen_editor_image_field_preview"
                                                                 id="preview_thumb_{{ $gId }}"
                                                                 loading="lazy"
                                                                 decoding="async"
                                                                 onerror="this.onerror=null; this.src='{{ $defaultImgUrl }}'">
                                                            <div style="flex: 1; display: flex; flex-direction: column; gap: 6px;">
                                                                <input type="hidden" 
                                                                       id="{{ $gId }}"
                                                                       name="{{ $inputName }}[{{ $gIdx }}]" 
                                                                       value="{{ $gVal }}" 
                                                                       data-sync-key="{{ $fieldKey }}.{{ $gIdx }}"
                                                                       data-default-src="{{ $defaultImgUrl }}">
                                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                                    <label for="upload_{{ $gId }}" class="mayhen_editor_upload_btn mayhen_editor_upload_btn_sm" title="Tải ảnh từ máy tính hoặc điện thoại">
                                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                                                        </svg>
                                                                        <span>Tải ảnh {{ $gIdx + 1 }}</span>
                                                                    </label>
                                                                    <input type="file" 
                                                                           id="upload_{{ $gId }}" 
                                                                           class="mayhen_editor_file_uploader" 
                                                                           data-target-input="{{ $gId }}"
                                                                           data-target-thumb="preview_thumb_{{ $gId }}"
                                                                           data-template-slug="{{ $selectedTemplate->slug }}"
                                                                           accept="image/*" 
                                                                           style="display: none;">
                                                                    <span class="mayhen_editor_upload_status" id="status_{{ $gId }}" style="font-size: 0.7rem; color: var(--mayhen-color-text-muted);"></span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endfor
                                            </div>
                                            <div class="mayhen_editor_input_help">Tải ảnh kỷ niệm cưới từ máy tính hoặc điện thoại của bạn</div>
                                        </div>

                                    @elseif (str_contains($fieldKey, 'dresscode_colors'))
                                        {{-- Bộ chọn màu trang phục trực quan (không bắt khách nhập mã HEX) --}}
                                        @php
                                            $dcRawVal = is_string($val) ? $val : '';
                                            $dcColors = array_values(array_filter(
                                                array_map('trim', explode(',', $dcRawVal)),
                                                fn ($c) => preg_match('/^#[0-9A-Fa-f]{3,6}$/', $c)
                                            ));
                                            if (empty($dcColors)) {
                                                $dcColors = ['#9B2E33', '#D8A85C', '#F5EFE6', '#1E5631'];
                                            }
                                            $dcCleanVal = implode(',', $dcColors);
                                            $dcPresets = [
                                                ['name' => 'Đỏ Son & Vàng', 'colors' => '#9B2E33,#D8A85C,#F5EFE6,#1E5631'],
                                                ['name' => 'Kem & Nâu Trầm', 'colors' => '#6B503D,#ECDBD4,#F1F3F4,#C5A880'],
                                                ['name' => 'Hồng Phấn & Be', 'colors' => '#E8C5C0,#F6EFE8,#B76E79,#5C4B47'],
                                                ['name' => 'Xanh Rêu & Kem', 'colors' => '#5E6F52,#EFECE4,#C8A96E,#2C3527'],
                                                ['name' => 'Đen & Champagne', 'colors' => '#1F1D1A,#D4AF6A,#FAF6F0,#8C7A6B'],
                                            ];
                                        @endphp
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label" for="{{ $fieldId }}">
                                                Bảng màu trang phục gợi ý
                                            </label>
                                            <div class="mayhen_editor_dresscode_picker" data-dresscode-picker>
                                                <input type="hidden"
                                                       id="{{ $fieldId }}"
                                                       name="{{ $inputName }}"
                                                       data-sync-key="{{ $fieldKey }}"
                                                       value="{{ $dcCleanVal }}"
                                                       data-dresscode-hidden>

                                                <div class="mayhen_editor_dresscode_swatches" data-dresscode-swatches></div>

                                                <div class="mayhen_editor_dresscode_presets_wrap">
                                                    <span class="mayhen_editor_dresscode_presets_title">Gợi ý phối màu nhanh:</span>
                                                    <div class="mayhen_editor_dresscode_presets">
                                                        @foreach ($dcPresets as $preset)
                                                            <button type="button"
                                                                    class="mayhen_editor_dresscode_preset_btn"
                                                                    data-dresscode-preset="{{ $preset['colors'] }}">
                                                                <span class="mayhen_editor_dresscode_preset_dots" aria-hidden="true">
                                                                    @foreach (explode(',', $preset['colors']) as $dotHex)
                                                                        <i style="background: {{ $dotHex }};"></i>
                                                                    @endforeach
                                                                </span>
                                                                <span>{{ $preset['name'] }}</span>
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mayhen_editor_input_help">Chạm vào từng chấm màu để đổi màu trực tiếp hoặc chọn nhanh bộ phối màu có sẵn</div>
                                        </div>

                                    @elseif ($fieldKey === 'wedding.music_url')
                                        {{-- Trường Nhạc nền: Chọn bài hát thông minh từ thư viện --}}
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label" for="{{ $fieldId }}">
                                                {{ $label }}
                                                @if ($isRequired)
                                                    <span style="color: var(--mayhen-color-danger);">*</span>
                                                @endif
                                            </label>
                                            <div style="display: flex; gap: 8px; align-items: center;">
                                                <input type="text" 
                                                       id="{{ $fieldId }}" 
                                                       name="{{ $inputName }}" 
                                                       class="mayhen_client_form_input" 
                                                       data-sync-key="{{ $fieldKey }}" 
                                                       value="{{ is_string($val) ? $val : '' }}" 
                                                       placeholder="Chọn bài hát từ danh sách..."
                                                       readonly
                                                       style="background: var(--mayhen-color-bg-soft); cursor: pointer;"
                                                       data-mayhen-action="open-music-modal">
                                                <button type="button" 
                                                        class="mayhen_editor_upload_btn" 
                                                        data-mayhen-action="open-music-modal"
                                                        title="Chọn bài hát từ kho nhạc cưới">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                                                    <span>Chọn bài hát</span>
                                                </button>
                                            </div>
                                            <div class="mayhen_editor_input_help">Kho nhạc lãng mạn bản quyền chất lượng cao, tìm kiếm theo tên bài hát hoặc ca sĩ</div>
                                        </div>

                                    @elseif ($fieldKey === 'wedding.extra_data.qr_groom_image' || $fieldKey === 'wedding.extra_data.qr_bride_image')
                                        {{-- Trường QR Mừng Cưới: Tạo VietQR ngân hàng an toàn tuyệt đối hoặc Tải ảnh QR có sẵn --}}
                                        @php
                                            $isGroomQr = str_contains($fieldKey, 'groom');
                                            $prefixQr = $isGroomQr ? 'groom_qr' : 'bride_qr';
                                            $sideLabel = $isGroomQr ? 'Nhà Trai (Chú Rể)' : 'Nhà Gái (Cô Dâu)';
                                            $bankNameField = $isGroomQr ? 'groom_bank_name' : 'bride_bank_name';
                                            $bankAccField = $isGroomQr ? 'groom_bank_account' : 'bride_bank_account';
                                            $bankHolderField = $isGroomQr ? 'groom_bank_holder' : 'bride_bank_holder';

                                            $curExtra = (isset($editingInvitation) && $editingInvitation->wedding && is_array($editingInvitation->wedding->extra_data)) 
                                                ? $editingInvitation->wedding->extra_data 
                                                : [];
                                            $curBank = old('wedding.extra_data.' . $bankNameField, $curExtra[$bankNameField] ?? '');
                                            $curAcc = old('wedding.extra_data.' . $bankAccField, array_key_exists($bankAccField, $curExtra) ? ($curExtra[$bankAccField] ?? '') : ($curExtra[$isGroomQr ? 'groom_account_number' : 'bride_account_number'] ?? ''));
                                            $curHolder = old('wedding.extra_data.' . $bankHolderField, array_key_exists($bankHolderField, $curExtra) ? ($curExtra[$bankHolderField] ?? '') : ($curExtra[$isGroomQr ? 'groom_account_name' : 'bride_account_name'] ?? ''));
                                        @endphp
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label">{{ $label }}</label>
                                            <div class="mayhen_vietqr_box">
                                                <div class="mayhen_vietqr_preview_wrap">
                                                    @php
                                                        $qrPreviewSrc = is_string($val) && trim($val) !== ''
                                                            ? ((str_starts_with($val, 'http') || str_starts_with($val, '/') || str_starts_with($val, 'data:')) ? $val : url('/mau-thiep/' . $selectedTemplate->slug . '/assets/' . $val))
                                                            : $selectedTemplate->thumbnail_url;
                                                    @endphp
                                                    <div class="mayhen_vietqr_img_wrapper" style="position: relative; flex-shrink: 0;">
                                                        <img src="{{ $qrPreviewSrc }}" 
                                                             alt="Mã QR {{ $sideLabel }}" 
                                                             class="mayhen_vietqr_img" 
                                                             id="preview_thumb_{{ $fieldId }}"
                                                             loading="lazy"
                                                             decoding="async"
                                                             onerror="this.onerror=null; this.src='{{ $selectedTemplate->thumbnail_url }}'">
                                                    </div>
                                                    <div class="mayhen_vietqr_fields">
                                                        <select class="mayhen_client_form_input mayhen_vietqr_bank_select" 
                                                                data-qr-side="{{ $prefixQr }}" 
                                                                data-target-input="{{ $fieldId }}"
                                                                data-target-bank="input_{{ $bankNameField }}">
                                                            <option value="">-- Chọn ngân hàng thụ hưởng --</option>
                                                            @foreach ($banks as $b)
                                                                <option value="{{ $b['code'] }}" {{ (strtoupper((string) $curBank) === strtoupper((string) $b['code']) || strtoupper((string) $curBank) === strtoupper((string) $b['short_name'])) ? 'selected' : '' }}>
                                                                    {{ $b['short_name'] }} - {{ $b['name'] }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <input type="text" 
                                                               class="mayhen_client_form_input mayhen_vietqr_acc_input" 
                                                               data-qr-side="{{ $prefixQr }}" 
                                                               data-target-input="{{ $fieldId }}"
                                                               data-target-acc="input_{{ $bankAccField }}"
                                                               value="{{ $curAcc }}"
                                                               placeholder="Số tài khoản ngân hàng...">
                                                        <input type="text" 
                                                               class="mayhen_client_form_input mayhen_vietqr_name_input" 
                                                               data-qr-side="{{ $prefixQr }}" 
                                                               data-target-input="{{ $fieldId }}"
                                                               data-target-name="input_{{ $bankHolderField }}"
                                                               value="{{ $curHolder }}"
                                                               placeholder="Tên chủ tài khoản (không dấu)...">
                                                    </div>
                                                </div>

                                                {{-- Hidden inputs lưu trữ đồng bộ dữ liệu vào DB --}}
                                                <input type="hidden" 
                                                       id="{{ $fieldId }}" 
                                                       name="{{ $inputName }}" 
                                                       data-sync-key="{{ $fieldKey }}" 
                                                       value="{{ is_string($val) ? $val : '' }}">
                                                <input type="hidden" 
                                                       id="input_{{ $bankNameField }}" 
                                                       name="wedding[extra_data][{{ $bankNameField }}]" 
                                                       data-sync-key="wedding.extra_data.{{ $bankNameField }}" 
                                                       value="{{ $curBank }}">
                                                <input type="hidden" 
                                                       id="input_{{ $bankAccField }}" 
                                                       name="wedding[extra_data][{{ $bankAccField }}]" 
                                                       data-sync-key="wedding.extra_data.{{ $bankAccField }}" 
                                                       value="{{ $curAcc }}">
                                                <input type="hidden" 
                                                       id="input_{{ $bankHolderField }}" 
                                                       name="wedding[extra_data][{{ $bankHolderField }}]" 
                                                       data-sync-key="wedding.extra_data.{{ $bankHolderField }}" 
                                                       value="{{ $curHolder }}">

                                                {{-- Input file ẩn để tải ảnh mã QR cá nhân từ máy --}}
                                                <input type="file" 
                                                       id="upload_qr_{{ $fieldId }}" 
                                                       accept="image/*" 
                                                       style="display: none;" 
                                                       class="mayhen_vietqr_file_input" 
                                                       data-target-input="{{ $fieldId }}">

                                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px; flex-wrap: wrap; gap: 6px;">
                                                    <span id="status_{{ $fieldId }}" style="font-size: 0.75rem; color: #10B981; font-weight: 500;">✓ Tự động tạo mã VietQR</span>
                                                    <div style="display: flex; gap: 6px;">
                                                        <button type="button" class="mayhen_cropper_btn_tool" onclick="document.getElementById('upload_qr_{{ $fieldId }}').click();" style="padding: 4px 10px; font-size: 11px; background: rgba(0,0,0,0.05); color: #333;" title="Chọn ảnh mã QR từ thiết bị của bạn">
                                                            📷 Tải ảnh QR có sẵn
                                                        </button>
                                                        <button type="button" class="mayhen_cropper_btn_tool mayhen_btn_gen_vietqr" data-qr-side="{{ $prefixQr }}" data-target-input="{{ $fieldId }}" style="padding: 4px 12px; font-size: 11px;">
                                                            ⚡ Cập nhật mã VietQR
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    @elseif ($type === 'image')
                                        {{-- Trường Ảnh đơn kèm kiểm tra tỷ lệ 3/4 và popup cắt ảnh --}}
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label" for="{{ $fieldId }}">
                                                {{ $label }}
                                                @if ($isRequired)
                                                    <span style="color: var(--mayhen-color-danger);">*</span>
                                                @endif
                                            </label>
                                            <div class="mayhen_editor_image_field_row">
                                                @php
                                                    $defaultFieldImg = $field['default'] ?? '';
                                                    $cleanDefaultFieldImg = ltrim(preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $defaultFieldImg), '/');
                                                    $cleanDefaultFieldImg = ltrim(preg_replace('#^assets/#', '', $cleanDefaultFieldImg), '/');
                                                    $defaultFieldUrl = !empty($cleanDefaultFieldImg) 
                                                        ? "/mau-thiep/{$selectedTemplate->slug}/assets/{$cleanDefaultFieldImg}" 
                                                        : $selectedTemplate->thumbnail_url;

                                                    $isUserUploaded = is_string($val) && (str_starts_with($val, 'data:image/') || preg_match('#^(?:https?://[^/]+)?/?(storage|uploads)/#', $val));
                                                    if ($isUserUploaded) {
                                                        $imageVal = $val;
                                                        $imagePreviewSrc = $val;
                                                    } else {
                                                        $imageVal = $defaultFieldUrl;
                                                        $imagePreviewSrc = $defaultFieldUrl;
                                                    }
                                                @endphp
                                                <img src="{{ $imagePreviewSrc }}" 
                                                     alt="Xem trước ảnh" 
                                                     class="mayhen_editor_image_field_preview"
                                                     id="preview_thumb_{{ $fieldId }}"
                                                     loading="lazy"
                                                     decoding="async"
                                                     onerror="this.onerror=null; this.src='{{ $defaultFieldUrl }}'">
                                                <div style="flex: 1; display: flex; flex-direction: column; gap: 8px;">
                                                    <input type="hidden" 
                                                           id="{{ $fieldId }}" 
                                                           name="{{ $inputName }}" 
                                                           data-sync-key="{{ $fieldKey }}" 
                                                           value="{{ $imageVal }}"
                                                           data-default-src="{{ $defaultFieldUrl }}">
                                                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                                        <label for="upload_{{ $fieldId }}" class="mayhen_editor_upload_btn" title="Chọn ảnh từ máy tính hoặc điện thoại">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                                            </svg>
                                                            <span>Chọn ảnh</span>
                                                        </label>
                                                        <input type="file" 
                                                               id="upload_{{ $fieldId }}" 
                                                               class="mayhen_editor_file_uploader" 
                                                               data-target-input="{{ $fieldId }}"
                                                               data-target-thumb="preview_thumb_{{ $fieldId }}"
                                                               data-template-slug="{{ $selectedTemplate->slug }}"
                                                               data-is-main-photo="{{ str_contains($fieldKey, 'cover_photo') || str_contains($fieldKey, 'hero_photo') || str_contains($fieldKey, 'groom_photo') || str_contains($fieldKey, 'bride_photo') ? '1' : '0' }}"
                                                               accept="image/*" 
                                                               style="display: none;">
                                                        <span class="mayhen_editor_upload_status" id="status_{{ $fieldId }}" style="font-size: 0.75rem; color: var(--mayhen-color-text-muted);"></span>
                                                    </div>
                                                </div>
                                            </div>
                                            @if (str_contains($fieldKey, 'cover_photo') || str_contains($fieldKey, 'hero_photo') || str_contains($fieldKey, 'groom_photo') || str_contains($fieldKey, 'bride_photo'))
                                                <div class="mayhen_editor_input_help">Ảnh chân dung / đại diện sẽ được tự động căn chỉnh khung hình dọc tỉ lệ chuẩn 3:4 đẹp nhất</div>
                                            @endif
                                        </div>

                                    @elseif ($type === 'textarea')
                                        {{-- Trường Textarea --}}
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label" for="{{ $fieldId }}">
                                                {{ $label }}
                                                @if ($isRequired)
                                                    <span style="color: var(--mayhen-color-danger);">*</span>
                                                @endif
                                            </label>
                                            <textarea id="{{ $fieldId }}" 
                                                      name="{{ $inputName }}" 
                                                      class="mayhen_client_form_textarea" 
                                                      rows="2" 
                                                      data-sync-key="{{ $fieldKey }}" 
                                                      placeholder="{{ $field['placeholder'] ?? '' }}"
                                                      {{ $isRequired ? 'required' : '' }}>{{ is_string($val) ? $val : '' }}</textarea>
                                        </div>

                                    @elseif ($type === 'color')
                                        {{-- Trường Color Accent --}}
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label">{{ $label }}</label>
                                            <div class="mayhen_editor_color_picker_wrap">
                                                <input type="color" 
                                                       id="{{ $fieldId }}" 
                                                       name="{{ $inputName }}" 
                                                       class="mayhen_editor_color_input" 
                                                       data-sync-key="{{ $fieldKey }}" 
                                                       value="{{ $val ?: '#151515' }}">
                                                <span style="font-size: 0.8125rem; color: var(--mayhen-color-text-main); font-weight: 500;">Bấm để đổi tông màu thiệp</span>
                                            </div>
                                        </div>

                                    @elseif ($type === 'date')
                                        {{-- Trường Date: Tự động tính toán Âm lịch và gắn thẻ thông tin tự động dưới ô chọn ngày --}}
                                        @php
                                            $lunarFieldId = match($fieldKey) {
                                                'wedding.wedding_date', 'wedding_date' => 'wedding_extra_data_wedding_lunar_date',
                                                'wedding.extra_data.groom_party_date', 'groom_party_date' => 'wedding_extra_data_groom_party_lunar',
                                                'wedding.extra_data.bride_party_date', 'bride_party_date' => 'wedding_extra_data_bride_party_lunar',
                                                default => 'wedding_extra_data_wedding_lunar_date',
                                            };
                                            $lunarInitVal = '';
                                            if (isset($editingInvitation) && $editingInvitation->wedding) {
                                                $lunarSub = str_replace(['wedding_extra_data_', 'wedding_'], '', $lunarFieldId);
                                                $lunarInitVal = $editingInvitation->wedding->extra_data[$lunarSub] ?? '';
                                            }
                                            if (empty($lunarInitVal)) {
                                                $lunarInitVal = 'Tự động tính theo ngày cử hành';
                                            }
                                        @endphp
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label" for="{{ $fieldId }}">
                                                {{ $label }}
                                                @if ($isRequired)
                                                    <span style="color: var(--mayhen-color-danger);">*</span>
                                                @endif
                                            </label>
                                            <input type="date" 
                                                   id="{{ $fieldId }}" 
                                                   name="{{ $inputName }}" 
                                                   class="mayhen_client_form_input mayhen_date_with_auto_lunar mayhen_picker_must_select" 
                                                   data-sync-key="{{ $fieldKey }}" 
                                                   data-lunar-target="{{ $lunarFieldId }}"
                                                   value="{{ is_string($val) ? $val : '' }}" 
                                                   onkeydown="if(event.key!=='Tab'&&event.key!=='Enter'&&event.key!=='Escape')return false;"
                                                   onpaste="return false;"
                                                   {{ $isRequired ? 'required' : '' }}>
                                            <div class="mayhen_editor_lunar_badge" id="badge_{{ $lunarFieldId }}">
                                                <span class="mayhen_editor_lunar_icon">🌙</span>
                                                <span>Âm lịch:</span>
                                                <span class="mayhen_editor_lunar_val" id="text_{{ $lunarFieldId }}">{{ $lunarInitVal }}</span>
                                                <span class="mayhen_editor_lunar_tag">Tự động</span>
                                            </div>
                                            @if ($fieldKey === 'wedding.wedding_date')
                                                <div class="mayhen_editor_input_help">Ngày cử hành hôn lễ chính thức (Dương lịch & tự động đối soát Âm lịch)</div>
                                            @endif
                                        </div>

                                    @elseif ($type === 'time' || str_ends_with($fieldKey, '_time') || str_contains($fieldKey, 'party_time'))
                                        {{-- Trường Time 24h: Bắt buộc chọn từ bộ chọn thời gian 24h, cấm nhập tay --}}
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label" for="{{ $fieldId }}">
                                                {{ $label }}
                                                @if ($isRequired)
                                                    <span style="color: var(--mayhen-color-danger);">*</span>
                                                @endif
                                            </label>
                                            @php
                                                $timeVal = '18:00';
                                                if (!empty($val) && is_string($val)) {
                                                    $ts = strtotime(trim($val));
                                                    $timeVal = ($ts !== false) ? date('H:i', $ts) : trim($val);
                                                } elseif (!empty($field['default']) && is_string($field['default'])) {
                                                    $ts = strtotime(trim($field['default']));
                                                    $timeVal = ($ts !== false) ? date('H:i', $ts) : trim($field['default']);
                                                }
                                            @endphp
                                            <input type="time" 
                                                   id="{{ $fieldId }}" 
                                                   name="{{ $inputName }}" 
                                                   class="mayhen_client_form_input mayhen_time_picker_input mayhen_picker_must_select" 
                                                   data-sync-key="{{ $fieldKey }}" 
                                                   value="{{ $timeVal }}" 
                                                   onkeydown="if(event.key!=='Tab'&&event.key!=='Enter'&&event.key!=='Escape')return false;"
                                                   onpaste="return false;"
                                                   {{ $isRequired ? 'required' : '' }}>
                                            <div class="mayhen_editor_input_help">Định dạng 24h, bấm để chọn giờ và phút (không cho phép nhập tay)</div>
                                        </div>

                                    @else
                                        {{-- Trường Text thông thường --}}
                                        @php
                                            $isNameField = in_array($fieldKey, [
                                                'wedding.groom_name',
                                                'wedding.bride_name',
                                                'wedding.extra_data.groom_father',
                                                'wedding.extra_data.groom_mother',
                                                'wedding.extra_data.bride_father',
                                                'wedding.extra_data.bride_mother',
                                            ]);
                                        @endphp
                                        <div class="{{ $groupClass }}">
                                            <label class="mayhen_client_form_label" for="{{ $fieldId }}">
                                                {{ $label }}
                                                @if ($isRequired)
                                                    <span style="color: var(--mayhen-color-danger);">*</span>
                                                @endif
                                            </label>
                                            <input type="text" 
                                                   id="{{ $fieldId }}" 
                                                   name="{{ $inputName }}" 
                                                   class="mayhen_client_form_input {{ $isNameField ? 'mayhen_validate_human_name' : '' }}" 
                                                   data-sync-key="{{ $fieldKey }}" 
                                                   value="{{ is_string($val) ? $val : '' }}" 
                                                   placeholder="{{ $field['placeholder'] ?? '' }}"
                                                   @if ($isNameField)
                                                       maxlength="30"
                                                       data-max-words="4"
                                                       autocomplete="off"
                                                   @endif
                                                   {{ $isRequired ? 'required' : '' }}>
                                            @if ($isNameField)
                                                <div class="mayhen_editor_input_help" style="font-size: 0.72rem; color: #a8a29e;">
                                                    Tối đa 4 chữ, không quá 30 ký tự, không chứa số hoặc ký tự đặc biệt.
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </form>

                <!-- Sticky Stepper Footer Action Buttons (Ghim cố định ở chân Drawer) -->
                <div class="mayhen_editor_drawer_footer">
                    <button type="button" class="mayhen_editor_btn_nav mayhen_editor_btn_nav_prev" data-mayhen-action="prev-step" id="mayhen_btn_prev" disabled>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                        <span>Quay Lại</span>
                    </button>
                    <div class="mayhen_editor_drawer_step_indicator" id="mayhen_step_indicator">
                        <span class="mayhen_step_current">Bước 1</span> / <span class="mayhen_step_total">{{ count($sections) }}</span>
                    </div>
                    <button type="button" class="mayhen_editor_btn_nav mayhen_editor_btn_nav_next" data-mayhen-action="next-step" id="mayhen_btn_next">
                        <span>Tiếp Tục</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>
                </div>

                <!-- Subpanel 2: Bố Cục Section Kéo Thả (Direct Drag-and-Drop) -->
                <div class="mayhen_editor_subpanel" data-panel-name="sections" style="display: none; padding: 20px;">
                    <div style="margin-bottom: 16px;">
                        <h3 style="font-size: 1.05rem; font-weight: 600; color: var(--mayhen-color-text-main); margin-bottom: 4px;">Sắp Xếp Bố Cục Thiệp</h3>
                        <p style="font-size: 0.75rem; color: var(--mayhen-color-text-muted);">Nhấn giữ biểu tượng ⠿ để kéo thả đổi vị trí các phần thiệp, hoặc bấm mắt để ẩn bớt phần không cần thiết.</p>
                    </div>

                    <ul class="mayhen_editor_sections_list">
                        @foreach ($sections as $sec)
                            <li class="mayhen_editor_section_card" data-section-id="{{ $sec['id'] }}">
                                <span class="mayhen_editor_drag_handle" title="Nhấn giữ và kéo để đổi thứ tự">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                                </span>
                                <div class="mayhen_editor_section_info">
                                    <div class="mayhen_editor_section_name">{{ $sec['title'] }}</div>
                                    <div class="mayhen_editor_section_sub">{{ $sec['description'] ?? 'Khối nội dung thiệp cưới' }}</div>
                                </div>
                                <div class="mayhen_editor_section_actions">
                                    <button type="button" class="mayhen_editor_btn_icon" data-section-action="move-up" title="Di chuyển lên">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 15-6-6-6 6"/></svg>
                                    </button>
                                    <button type="button" class="mayhen_editor_btn_icon" data-section-action="move-down" title="Di chuyển xuống">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    <button type="button" class="mayhen_editor_btn_icon" data-section-action="toggle-visibility" title="Ẩn/Hiện khối này">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <!-- Subpanel 3: 6 Bảng Màu Thượng Lưu & Tem Sáp -->
                <div class="mayhen_editor_subpanel" data-panel-name="theme" style="display: none; padding: 20px;">
                    <div style="margin-bottom: 16px;">
                        <h3 style="font-size: 1.05rem; font-weight: 600; color: var(--mayhen-color-text-main); margin-bottom: 4px;">6 Bảng Màu Quiet Luxury</h3>
                        <p style="font-size: 0.75rem; color: var(--mayhen-color-text-muted);">Đổi tông màu toàn bộ thiệp cưới chỉ với 1 chạm tinh tế.</p>
                    </div>

                    <div class="mayhen_editor_palette_grid">
                        <div class="mayhen_editor_palette_card active" data-palette-id="quiet-luxury">
                            <div class="mayhen_editor_swatch_row">
                                <span class="mayhen_editor_swatch_circle" style="background: #FAF8F5;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #B45309;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #1C1917;"></span>
                            </div>
                            <div class="mayhen_editor_palette_name">Quiet Luxury</div>
                            <div class="mayhen_editor_palette_desc">Vàng cát ấm áp trên nền giấy ngà</div>
                        </div>
                        <div class="mayhen_editor_palette_card" data-palette-id="sage-botanic">
                            <div class="mayhen_editor_swatch_row">
                                <span class="mayhen_editor_swatch_circle" style="background: #F5F7F5;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #3A4D39;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #739072;"></span>
                            </div>
                            <div class="mayhen_editor_palette_name">Sage Botanic</div>
                            <div class="mayhen_editor_palette_desc">Thảo mộc thanh tao & xanh rêu ô-liu</div>
                        </div>
                        <div class="mayhen_editor_palette_card" data-palette-id="warm-terracotta">
                            <div class="mayhen_editor_swatch_row">
                                <span class="mayhen_editor_swatch_circle" style="background: #FAF4EF;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #C85A32;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #E07A5F;"></span>
                            </div>
                            <div class="mayhen_editor_palette_name">Warm Terracotta</div>
                            <div class="mayhen_editor_palette_desc">Đất nung Địa Trung Hải nồng nàn</div>
                        </div>
                        <div class="mayhen_editor_palette_card" data-palette-id="rose-vintage">
                            <div class="mayhen_editor_swatch_row">
                                <span class="mayhen_editor_swatch_circle" style="background: #FCF7F7;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #9D5C63;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #D8A47F;"></span>
                            </div>
                            <div class="mayhen_editor_palette_name">Rose Vintage</div>
                            <div class="mayhen_editor_palette_desc">Hồng khói Pháp dịu dàng lãng mạn</div>
                        </div>
                        <div class="mayhen_editor_palette_card" data-palette-id="champagne-glam">
                            <div class="mayhen_editor_swatch_row">
                                <span class="mayhen_editor_swatch_circle" style="background: #FAF6F0;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #A67C37;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #C5A059;"></span>
                            </div>
                            <div class="mayhen_editor_palette_name">Champagne Glam</div>
                            <div class="mayhen_editor_palette_desc">Vàng rượu sâm panh hoàng gia</div>
                        </div>
                        <div class="mayhen_editor_palette_card" data-palette-id="noir-chic">
                            <div class="mayhen_editor_swatch_row">
                                <span class="mayhen_editor_swatch_circle" style="background: #F5F5F5;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #1F1F1F;"></span>
                                <span class="mayhen_editor_swatch_circle" style="background: #BFA46F;"></span>
                            </div>
                            <div class="mayhen_editor_palette_name">Noir Chic</div>
                            <div class="mayhen_editor_palette_desc">Tương phản đen tuyền & vàng ánh kim</div>
                        </div>
                    </div>

                    <!-- Tùy Biến Con Dấu Sáp Mở Thiệp -->
                    <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--mayhen-color-border, #e7e5e4);">
                        <label class="mayhen_client_form_label" style="font-weight: 600;">Màu Con Dấu Sáp Hoàng Gia</label>
                        <div class="mayhen_editor_seal_swatches">
                            <button type="button" class="mayhen_editor_seal_btn active" data-seal-color="#8A151B" style="background: #8A151B;" title="Đỏ Bordeaux"></button>
                            <button type="button" class="mayhen_editor_seal_btn" data-seal-color="#C5A059" style="background: #C5A059;" title="Vàng Hoàng Kim"></button>
                            <button type="button" class="mayhen_editor_seal_btn" data-seal-color="#9D5C63" style="background: #9D5C63;" title="Hồng Khói"></button>
                            <button type="button" class="mayhen_editor_seal_btn" data-seal-color="#3A4D39" style="background: #3A4D39;" title="Xanh Rêu"></button>
                            <button type="button" class="mayhen_editor_seal_btn" data-seal-color="#1C1917" style="background: #1C1917;" title="Đen Huyền Bí"></button>
                        </div>
                        <div class="mayhen_client_form_group" style="margin-top: 14px;">
                            <label class="mayhen_client_form_label" for="mayhen_seal_monogram_input">Ký Tự Dập Nổi Monogram (Tối đa 4 chữ cái)</label>
                            <input type="text" id="mayhen_seal_monogram_input" class="mayhen_client_form_input" maxlength="4" placeholder="Ví dụ: MH, ĐP, 2027" value="MH" style="text-transform: uppercase; font-family: var(--mayhen-font-serif); letter-spacing: 2px;">
                        </div>
                    </div>
                </div>

                <!-- Subpanel 4: Nhạc Nền Đám Cưới -->
                <div class="mayhen_editor_subpanel" data-panel-name="music" style="display: none; padding: 20px;">
                    <div style="margin-bottom: 16px;">
                        <h3 style="font-size: 1.05rem; font-weight: 600; color: var(--mayhen-color-text-main); margin-bottom: 4px;">Nhạc Nền Hôn Lễ</h3>
                        <p style="font-size: 0.75rem; color: var(--mayhen-color-text-muted);">Giai điệu tình yêu sẽ tự động ngân vang khi khách chạm mở phong thư.</p>
                    </div>

                    <div style="background-color: var(--mayhen-color-bg-soft, #f7f5f2); border: 1px solid var(--mayhen-color-border, #e7e5e4); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--mayhen-color-primary-soft, #fef3c7); color: var(--mayhen-color-primary, #b45309); display: flex; align-items: center; justify-content: center;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div id="mayhen_active_music_title" style="font-size: 0.875rem; font-weight: 600; color: var(--mayhen-color-text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Ánh Nắng Của Anh (Đức Phúc)</div>
                                <div style="font-size: 0.6875rem; color: var(--mayhen-color-text-muted);">Nhạc cưới bản quyền chất lượng cao</div>
                            </div>
                        </div>

                        <button type="button" class="mayhen_editor_btn_nav" id="mayhen_open_music_modal_btn" style="width: 100%; justify-content: center; padding: 10px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <span>Duyệt Kho 20+ Bài Hát Đám Cưới</span>
                        </button>
                    </div>
                </div>

                <!-- Subpanel 5: Kho Trang Trí Trực Quan Studio V3 (Text / Sticker SVG / Khung Ảnh / Hình Khối / Lớp) -->
                <div class="mayhen_editor_subpanel" data-panel-name="decor" style="display: none; padding: 18px; overflow-y: auto;">
                    <div style="margin-bottom: 14px;">
                        <h3 style="font-size: 1.02rem; font-weight: 600; color: var(--mayhen-color-text-main); margin-bottom: 4px;">Kho Trang Trí & Lớp Đồ Họa</h3>
                        <p style="font-size: 0.75rem; color: var(--mayhen-color-text-muted);">Thêm chữ nghệ thuật, dấu sáp, sticker SVG đổi màu và khung ảnh trực tiếp lên từng mục của thiệp.</p>
                    </div>
                    <div id="mayhen_v3_decor_drawer_body" style="display: flex; flex-direction: column; gap: 12px;"></div>
                </div>
            </div>

            <!-- Zone 3: Center Stage Live Mockup Canvas -->
            <main class="mayhen_editor_center_stage" id="mayhen_editor_center_stage">
                <div class="mayhen_editor_mockup_phone" data-mayhen-tour="center-preview">
                    <div class="mayhen_editor_phone_island"></div>
                    <div class="mayhen_editor_phone_poster" id="mayhen_editor_preview_poster" aria-hidden="true">
                        <img src="{{ $selectedTemplate->thumbnail_url }}" alt="" class="mayhen_editor_phone_poster_img" loading="eager" decoding="async">
                        <div class="mayhen_editor_phone_poster_badge">
                            <span class="mayhen_editor_phone_poster_dot"></span>
                            <span>Đang mở thiệp {{ $selectedTemplate->name }}...</span>
                        </div>
                    </div>
                    <iframe 
                        id="mayhen_editor_preview_iframe"
                        src="/xem-thu/{{ $selectedTemplate->slug }}?embed=1&mode=editor{{ isset($editingInvitation) && $editingInvitation ? '&edit=' . $editingInvitation->slug : '' }}"
                        class="mayhen_editor_iframe_viewport"
                        title="Bản xem trước trực tiếp mẫu thiệp cưới {{ $selectedTemplate->name }}"
                        loading="eager"
                    ></iframe>
                </div>

                <div class="mayhen_editor_preview_hint" style="margin-top: 14px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>Chạm trực tiếp vào bất kỳ chữ hoặc ảnh nào trên thiệp để chỉnh sửa ngay lập tức</span>
                </div>
            </main>

            <!-- Zone 4: Right Contextual Visual Inspector (Studio V3) -->
            <aside class="mayhen_editor_v3_inspector" id="mayhen_v3_inspector" aria-label="Bảng tùy chỉnh trực quan phần tử đang chọn">
                <div class="mayhen_editor_v3_inspector_head">
                    <div style="min-width: 0;">
                        <div class="mayhen_editor_v3_inspector_title" id="mayhen_v3_inspector_title">Trình Chỉnh Sửa Trực Quan V3</div>
                        <div class="mayhen_editor_v3_inspector_sub" id="mayhen_v3_inspector_sub">Chạm trực tiếp vào chữ hoặc ảnh trên thiệp để sửa ngay</div>
                    </div>
                    <button type="button" class="mayhen_editor_v3_inspector_close" id="mayhen_v3_inspector_close" title="Bỏ chọn phần tử (Esc)">✕</button>
                </div>
                <div class="mayhen_editor_v3_inspector_tabs" id="mayhen_v3_inspector_tabs" style="display: none;">
                    <button type="button" class="mayhen_editor_v3_tab_btn is-active" data-v3-tab="style">Thuộc Tính & Kiểu</button>
                    <button type="button" class="mayhen_editor_v3_tab_btn" data-v3-tab="motion">Chuyển Động</button>
                </div>
                <div class="mayhen_editor_v3_inspector_body" id="mayhen_v3_inspector_body"></div>
            </aside>
        </div>

        <!-- 5. Modal Fullscreen Preview trên Mobile -->
        <div class="mayhen_editor_modal_preview" id="mayhen_mobile_preview_modal" role="dialog" aria-modal="true" aria-label="Xem trước thiệp cưới toàn màn hình">
            <div class="mayhen_editor_modal_sheet">
                <div class="mayhen_editor_modal_header">
                    <div style="font-weight: 600; font-size: 0.9375rem; color: var(--mayhen-color-text-main);">
                        Bản Xem Thử Trực Tiếp ({{ $selectedTemplate->name }})
                    </div>
                    <button type="button" class="mayhen_editor_modal_close_btn" data-mayhen-action="close-preview-modal" aria-label="Đóng bản xem trước">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="mayhen_editor_modal_body" id="mayhen_mobile_modal_body" style="padding: 0; height: calc(100vh - 120px); overflow: hidden;">
                    <iframe 
                        id="mayhen_editor_mobile_preview_iframe"
                        data-src="/xem-thu/{{ $selectedTemplate->slug }}?embed=1&mode=editor{{ isset($editingInvitation) && $editingInvitation ? '&edit=' . $editingInvitation->slug : '' }}"
                        src="about:blank"
                        style="width: 100%; height: 100%; border: none; display: block;"
                        title="Bản xem trước di động"
                        loading="lazy"
                    ></iframe>
                </div>
            </div>
        </div>

        <!-- 6. Modal Đổi Mẫu Thiệp (Tìm kiếm không dấu + Lọc danh mục + Responsive Bottom Sheet) -->
        @php
            $switcherCategories = $allTemplates
                ->map(fn ($t) => [
                    'slug' => (string) ($t->category ?: 'other'),
                    'label' => (string) ($t->category_label ?: 'Phong Cách Khác'),
                ])
                ->unique('slug')
                ->values();
            $switcherFreeCount = $allTemplates->where('tier', 'free')->count();
        @endphp
        <div class="mayhen_editor_template_modal" id="mayhen_template_switcher_modal" role="dialog" aria-modal="true" aria-label="Đổi mẫu thiệp cưới">
            <div class="mayhen_editor_template_modal_box">
                <div class="mayhen_editor_tpl_sheet_handle" aria-hidden="true"><span></span></div>

                <div class="mayhen_editor_tpl_header">
                    <div class="mayhen_editor_tpl_header_copy">
                        <div class="mayhen_editor_tpl_title_row">
                            <h3 class="mayhen_editor_tpl_title">Chọn Mẫu Thiệp Cưới</h3>
                            <span class="mayhen_editor_tpl_count_pill" id="mayhen_tpl_count_pill">{{ $allTemplates->count() }} mẫu</span>
                        </div>
                        <p class="mayhen_editor_tpl_subtitle">Đổi phong cách bất cứ lúc nào — toàn bộ thông tin &amp; ảnh bạn đã nhập đều được giữ nguyên.</p>
                    </div>
                    <button type="button" class="mayhen_editor_modal_close_btn" data-mayhen-action="close-template-modal" aria-label="Đóng cửa sổ">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <!-- Thanh tìm kiếm nhanh + Lọc 1 chạm -->
                <div class="mayhen_editor_tpl_toolbar">
                    <div class="mayhen_editor_tpl_search_wrap">
                        <svg class="mayhen_editor_tpl_search_icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input
                            type="search"
                            id="mayhen_tpl_search_input"
                            class="mayhen_editor_tpl_search_input"
                            placeholder="Tìm nhanh theo tên mẫu, màu sắc, phong cách (vd: sonata, đỏ, hoàng gia)..."
                            autocomplete="off"
                            aria-label="Tìm kiếm mẫu thiệp cưới"
                        >
                        <button type="button" id="mayhen_tpl_search_clear" class="mayhen_editor_tpl_search_clear" aria-label="Xóa từ khóa tìm kiếm" hidden>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    <div class="mayhen_editor_tpl_filter_bar" id="mayhen_tpl_filter_bar" role="tablist" aria-label="Lọc theo phong cách">
                        <button type="button" class="mayhen_editor_tpl_filter_chip is-active" data-tpl-filter="all" role="tab" aria-selected="true">
                            Tất cả ({{ $allTemplates->count() }})
                        </button>
                        @if ($switcherFreeCount > 0)
                            <button type="button" class="mayhen_editor_tpl_filter_chip" data-tpl-filter="tier:free" role="tab" aria-selected="false">
                                Miễn phí ({{ $switcherFreeCount }})
                            </button>
                        @endif
                        @foreach ($switcherCategories as $cat)
                            <button type="button" class="mayhen_editor_tpl_filter_chip" data-tpl-filter="cat:{{ $cat['slug'] }}" role="tab" aria-selected="false">
                                {{ $cat['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Lưới mẫu thiệp cuộn độc lập -->
                <div class="mayhen_editor_tpl_body">
                    <div class="mayhen_editor_template_grid" id="mayhen_tpl_switcher_grid">
                        @foreach ($allTemplates as $tpl)
                            @php
                                $isCurrent = $tpl->id === $selectedTemplate->id;
                                $isLocked = $tpl->tier !== 'free' && !auth()->check();
                                $targetUrl = $isLocked
                                    ? route('login', ['redirect' => route('invitation.create', ['template' => $tpl->slug])])
                                    : route('invitation.create', ['template' => $tpl->slug]);
                                $previewImg = $tpl->full_page_preview ?: $tpl->thumbnail_url;
                                $tierUpper = strtoupper((string) ($tpl->tier ?? 'FREE'));
                                $searchHaystack = trim(($tpl->name ?? '') . ' ' . ($tpl->category_label ?? '') . ' ' . ($tpl->description ?? '') . ' ' . ($tpl->tier ?? 'free') . ' ' . ($tpl->tier === 'free' ? 'mien phi' : ''));
                            @endphp
                            <a href="{{ $targetUrl }}"
                               class="mayhen_editor_template_radio_card {{ $isCurrent ? 'mayhen_editor_template_radio_selected' : '' }} {{ $isLocked ? 'is-locked' : '' }}"
                               data-template-switch="true"
                               data-template-id="{{ $tpl->id }}"
                               data-template-slug="{{ $tpl->slug }}"
                               data-template-name="{{ $tpl->name }}"
                               data-template-thumb="{{ $tpl->thumbnail_url }}"
                               data-template-tier="{{ $tpl->tier }}"
                               data-template-category="{{ $tpl->category ?: 'other' }}"
                               data-template-search="{{ $searchHaystack }}"
                               data-template-locked="{{ $isLocked ? 'true' : 'false' }}">
                                <div class="mayhen_editor_tpl_card_media">
                                    <img src="{{ $previewImg }}" alt="{{ $tpl->name }}" class="mayhen_editor_template_radio_thumb" loading="lazy" decoding="async">
                                    <div class="mayhen_editor_tpl_card_badges">
                                        @if ($isCurrent)
                                            <span class="mayhen_editor_tpl_badge is-current">
                                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                                <span>Đang dùng</span>
                                            </span>
                                        @elseif ($isLocked)
                                            <span class="mayhen_editor_tpl_badge is-locked">
                                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                <span>{{ $tierUpper }}</span>
                                            </span>
                                        @else
                                            <span class="mayhen_editor_tpl_badge {{ $tpl->tier === 'free' ? 'is-free' : 'is-tier' }}">{{ $tpl->tier === 'free' ? 'FREE' : $tierUpper }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="mayhen_editor_tpl_card_info">
                                    <span class="mayhen_editor_tpl_card_cat">{{ $tpl->category_label }}</span>
                                    <div class="mayhen_editor_template_radio_name">{{ $tpl->name }}</div>
                                    <div class="mayhen_editor_tpl_card_cta {{ $isCurrent ? 'is-current' : ($isLocked ? 'is-locked' : '') }}">
                                        @if ($isCurrent)
                                            <span>Đang chỉnh sửa</span>
                                        @elseif ($isLocked)
                                            <span>Đăng nhập để dùng</span>
                                        @else
                                            <span>Chọn mẫu này</span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <div class="mayhen_editor_tpl_empty" id="mayhen_tpl_empty_state" hidden>
                        <div class="mayhen_editor_tpl_empty_icon" aria-hidden="true">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        </div>
                        <p class="mayhen_editor_tpl_empty_title">Không tìm thấy mẫu thiệp phù hợp</p>
                        <p class="mayhen_editor_tpl_empty_sub">Thử từ khóa khác ngắn gọn hơn hoặc xem lại toàn bộ bộ sưu tập mẫu.</p>
                        <button type="button" class="mayhen_editor_tpl_empty_reset" id="mayhen_tpl_reset_filters_btn">Xem tất cả mẫu</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Modal Cắt Ảnh 3/4 Thông Minh (Pure Canvas Cropper) -->
        <div class="mayhen_cropper_modal" id="mayhen_cropper_modal" role="dialog" aria-modal="true" aria-label="Cắt ảnh theo tỷ lệ 3/4">
            <div class="mayhen_cropper_box">
                <div class="mayhen_cropper_header">
                    <div class="mayhen_cropper_header_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg>
                        <span>Căn chỉnh ảnh bìa thiệp cưới</span>
                    </div>
                    <button type="button" class="mayhen_editor_modal_close_btn" id="mayhen_cropper_close_btn" aria-label="Hủy cắt ảnh">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="mayhen_cropper_body">
                    <div class="mayhen_cropper_aspect_bar" id="mayhen_cropper_aspect_bar">
                        <button type="button" class="mayhen_cropper_aspect_pill is-active" data-crop-aspect="slot">Theo khung gốc</button>
                        <button type="button" class="mayhen_cropper_aspect_pill" data-crop-aspect="0.75">3 : 4</button>
                        <button type="button" class="mayhen_cropper_aspect_pill" data-crop-aspect="1">1 : 1</button>
                        <button type="button" class="mayhen_cropper_aspect_pill" data-crop-aspect="1.333">4 : 3</button>
                        <button type="button" class="mayhen_cropper_aspect_pill" data-crop-aspect="0.5625">9 : 16</button>
                    </div>
                    <div class="mayhen_cropper_stage" id="mayhen_cropper_stage">
                        <canvas id="mayhen_cropper_canvas" class="mayhen_cropper_canvas"></canvas>
                        <div class="mayhen_cropper_overlay" id="mayhen_cropper_overlay"></div>
                    </div>
                    <div class="mayhen_cropper_controls">
                        <button type="button" class="mayhen_cropper_btn_tool" id="mayhen_cropper_zoom_in">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                            <span>Phóng to</span>
                        </button>
                        <button type="button" class="mayhen_cropper_btn_tool" id="mayhen_cropper_zoom_out">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                            <span>Thu nhỏ</span>
                        </button>
                        <button type="button" class="mayhen_cropper_btn_tool" id="mayhen_cropper_rotate_left">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                            <span>Xoay trái</span>
                        </button>
                        <button type="button" class="mayhen_cropper_btn_tool" id="mayhen_cropper_rotate_right">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                            <span>Xoay phải</span>
                        </button>
                        <button type="button" class="mayhen_cropper_btn_tool" id="mayhen_cropper_reset">
                            <span>Đặt lại</span>
                        </button>
                    </div>
                </div>
                <div class="mayhen_cropper_footer">
                    <button type="button" class="mayhen_cropper_btn_cancel" id="mayhen_cropper_btn_cancel">Hủy bỏ</button>
                    <button type="button" class="mayhen_cropper_btn_confirm" id="mayhen_cropper_btn_confirm">
                        <span>✓ Cắt & Sử Dụng Ảnh Này</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 8. Modal Chọn Nhạc Cưới Thông Minh -->
        <div class="mayhen_music_picker_modal" id="mayhen_music_picker_modal" role="dialog" aria-modal="true" aria-label="Kho nhạc đám cưới">
            <div class="mayhen_music_picker_box">
                <div class="mayhen_cropper_header">
                    <div class="mayhen_cropper_header_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                        <span>Kho Nhạc Cưới Lãng Mạn Bản Quyền</span>
                    </div>
                    <button type="button" class="mayhen_editor_modal_close_btn" id="mayhen_music_close_btn" aria-label="Đóng kho nhạc">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="mayhen_music_search_bar">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--mayhen-color-text-muted);"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" class="mayhen_music_search_input" id="mayhen_music_search_input" placeholder="Tìm theo tên bài hát hoặc ca sĩ (ví dụ: Kai Đinh, Váy Cưới...)...">
                </div>
                <div class="mayhen_music_list" id="mayhen_music_list">
                    <p style="text-align: center; color: var(--mayhen-color-text-muted); padding: 24px; font-style: italic;">Đang tải danh sách bài hát...</p>
                </div>
            </div>
        </div>
        <audio id="mayhen_music_preview_audio" preload="none"></audio>

        <!-- 9. Modal Trợ Lý AI Biên Tập Nội Dung Cưới Toàn Diện (Đề Án 84 — Mục 2.9 & 2.10 DOCX) -->
        <div class="mayhen_editor_ai_story_modal" id="mayhen_ai_story_modal" role="dialog" aria-modal="true" aria-label="Bộ Công Cụ Trợ Lý AI Biên Tập Cưới">
            <div class="mayhen_editor_ai_story_box" style="background: #ffffff; border-radius: 18px; width: 100%; max-width: 680px; max-height: 90vh; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
                <div class="mayhen_cropper_header" style="padding: 16px 20px; border-bottom: 1px solid #EAE3D9;">
                    <div class="mayhen_cropper_header_title">
                        <span style="font-size: 18px;">✨</span>
                        <span>Trợ Lý AI Biên Tập Nội Dung Cưới (Wedding AI Copywriting)</span>
                    </div>
                    <button type="button" class="mayhen_editor_modal_close_btn" id="mayhen_ai_story_close_btn" aria-label="Đóng cửa sổ">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <!-- Navigation Tabs cho 5 phân hệ AI -->
                <div class="mayhen_editor_ai_tabs" style="display: flex; gap: 4px; padding: 10px 20px 0; background: #FAF8F5; border-bottom: 1px solid #EAE3D9; overflow-x: auto;">
                    <button type="button" class="mayhen_ai_nav_tab is-active" data-ai-target="invitations" style="padding: 8px 14px; font-size: 12px; font-weight: 600; color: #1F1D1A; background: #FFF; border: 1px solid #EAE3D9; border-bottom: none; border-radius: 8px 8px 0 0; cursor: pointer; white-space: nowrap;">
                        💌 Lời Mời Cưới
                    </button>
                    <button type="button" class="mayhen_ai_nav_tab" data-ai-target="story" style="padding: 8px 14px; font-size: 12px; font-weight: 500; color: #7A726A; background: transparent; border: none; border-radius: 8px 8px 0 0; cursor: pointer; white-space: nowrap;">
                        📖 Lời Ngỏ & Kỷ Niệm
                    </button>
                    <button type="button" class="mayhen_ai_nav_tab" data-ai-target="thank_you" style="padding: 8px 14px; font-size: 12px; font-weight: 500; color: #7A726A; background: transparent; border: none; border-radius: 8px 8px 0 0; cursor: pointer; white-space: nowrap;">
                        🕊️ Lời Cảm Ơn
                    </button>
                    <button type="button" class="mayhen_ai_nav_tab" data-ai-target="polish" style="padding: 8px 14px; font-size: 12px; font-weight: 500; color: #7A726A; background: transparent; border: none; border-radius: 8px 8px 0 0; cursor: pointer; white-space: nowrap;">
                        💎 Soát Lỗi & Tinh Chỉnh
                    </button>
                    <button type="button" class="mayhen_ai_nav_tab" data-ai-target="translate" style="padding: 8px 14px; font-size: 12px; font-weight: 500; color: #7A726A; background: transparent; border: none; border-radius: 8px 8px 0 0; cursor: pointer; white-space: nowrap;">
                        🌐 Dịch Đa Ngôn Ngữ
                    </button>
                </div>

                <div style="padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 16px;">
                    <!-- TAB 1: LỜI MỜI CƯỚI -->
                    <div class="mayhen_ai_tab_pane" id="ai-pane-invitations" style="display: flex; flex-direction: column; gap: 14px;">
                        <div style="background: #FAF8F5; border: 1px solid #EAE3D9; border-radius: 12px; padding: 12px 14px; font-size: 12px; color: #5A534B;">
                            💡 <strong>Gợi ý lời mời cưới:</strong> Chọn vai trò chủ hôn và phong cách mong muốn, AI sẽ biên soạn 3 phương án chuẩn chỉnh lễ nghi, sẵn sàng áp dụng hoặc chỉnh sửa.
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="mayhen_client_form_label" style="font-size: 12px;">Chủ Thể Đứng Tên Mời</label>
                                <select id="ai-inv-host-type" class="mayhen_client_form_input" style="font-size: 13px;">
                                    <option value="parents_both">Hai bên gia đình kính mời (Trang trọng)</option>
                                    <option value="parents_groom">Gia đình Nhà Trai (Lễ Thành Hôn)</option>
                                    <option value="parents_bride">Gia đình Nhà Gái (Lễ Vu Quy)</option>
                                    <option value="couple">Đôi uyên ương thân mời (Hiện đại / Bạn bè)</option>
                                </select>
                            </div>
                            <div>
                                <label class="mayhen_client_form_label" style="font-size: 12px;">Tông Giọng & Phong Cách</label>
                                <select id="ai-inv-tone" class="mayhen_client_form_input" style="font-size: 13px;">
                                    <option value="formal">Trang trọng & Chuẩn mực truyền thống</option>
                                    <option value="modern">Thanh lịch Quiet Luxury</option>
                                    <option value="intimate">Thân mật & Ấm áp chân thành</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="mayhen_client_form_label" style="font-size: 12px;">Ghi chú hoặc mong muốn thêm (tùy chọn)</label>
                            <input type="text" id="ai-inv-note" class="mayhen_client_form_input" style="font-size: 13px;" placeholder="Ví dụ: Tiệc thân mật ngoài trời, trang phục thanh lịch...">
                        </div>

                        <button type="button" id="btn-generate-ai-invitations" class="mayhen_client_button_base" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 13px; font-weight: 600; padding: 10px 16px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <span>✨ Tạo 3 Phương Án Lời Mời Cưới</span>
                        </button>

                        <div id="ai-invitations-results" style="display: flex; flex-direction: column; gap: 12px; margin-top: 4px;"></div>
                    </div>

                    <!-- TAB 2: LỜI NGỎ & KỶ NIỆM (HIỆN HÀNH) -->
                    <div class="mayhen_ai_tab_pane" id="ai-pane-story" style="display: none; flex-direction: column; gap: 14px;">
                        <div style="background: #FAF8F5; border: 1px solid #EAE3D9; border-radius: 12px; padding: 12px 14px; font-size: 12px; color: #5A534B;">
                            💡 <strong>Cách hoạt động:</strong> Điền vài kỷ niệm của hai bạn, AI sẽ tự động dệt nên 3 câu chuyện Quiet Luxury với phong cách khác nhau để bạn chọn lựa và áp dụng ngay vào thiệp.
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="mayhen_client_form_label" style="font-size: 12px;">Tên Chú Rể</label>
                                <input type="text" id="ai-story-groom" class="mayhen_client_form_input" style="font-size: 13px;" value="{{ old('wedding.groom_name', $editingInvitation->wedding->groom_name ?? '') }}" placeholder="Chú rể...">
                            </div>
                            <div>
                                <label class="mayhen_client_form_label" style="font-size: 12px;">Tên Cô Dâu</label>
                                <input type="text" id="ai-story-bride" class="mayhen_client_form_input" style="font-size: 13px;" value="{{ old('wedding.bride_name', $editingInvitation->wedding->bride_name ?? '') }}" placeholder="Cô dâu...">
                            </div>
                        </div>

                        <div>
                            <label class="mayhen_client_form_label" style="font-size: 12px;">Kỷ niệm đáng nhớ / Từ khóa (cách nhau bằng dấu phẩy)</label>
                            <input type="text" id="ai-story-keywords" class="mayhen_client_form_input" style="font-size: 13px;" placeholder="Ví dụ: Gặp ở Đà Lạt, yêu xa 3 năm, quán cafe quen, cùng thích đi phượt...">
                        </div>

                        <div>
                            <label class="mayhen_client_form_label" style="font-size: 12px;">Chọn phong cách mong muốn:</label>
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;">
                                <button type="button" class="mayhen_ai_tone_btn is-active" data-tone="romantic" style="padding: 8px; border-radius: 8px; border: 1px solid #C5A880; background: #FAF8F5; font-size: 12px; font-weight: 600; color: #1F1D1A; cursor: pointer; text-align: center;">
                                    🌟 Lãng Mạn Sâu Lắng
                                </button>
                                <button type="button" class="mayhen_ai_tone_btn" data-tone="minimal" style="padding: 8px; border-radius: 8px; border: 1px solid #E5DCCD; background: #FFF; font-size: 12px; color: #5A534B; cursor: pointer; text-align: center;">
                                    🕊️ Tối Giản Thanh Lịch
                                </button>
                                <button type="button" class="mayhen_ai_tone_btn" data-tone="cheerful" style="padding: 8px; border-radius: 8px; border: 1px solid #E5DCCD; background: #FFF; font-size: 12px; color: #5A534B; cursor: pointer; text-align: center;">
                                    💖 Trẻ Trung Hóm Hỉnh
                                </button>
                            </div>
                        </div>

                        <button type="button" id="btn-generate-ai-story" class="mayhen_client_button_base" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 13px; font-weight: 600; padding: 10px 16px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <span>✨ Tạo Lời Ngỏ Tình Yêu</span>
                        </button>

                        <div id="ai-story-results" style="display: flex; flex-direction: column; gap: 12px; margin-top: 4px;"></div>
                    </div>

                    <!-- TAB 3: LỜI CẢM ƠN (THANK YOU) -->
                    <div class="mayhen_ai_tab_pane" id="ai-pane-thank_you" style="display: none; flex-direction: column; gap: 14px;">
                        <div style="background: #FAF8F5; border: 1px solid #EAE3D9; border-radius: 12px; padding: 12px 14px; font-size: 12px; color: #5A534B;">
                            💡 <strong>Tâm thư cảm ơn:</strong> Tạo lời tri ân gửi đến quan khách, bạn bè hoặc cha mẹ sau ngày cưới trọn vẹn, ấm áp.
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="mayhen_client_form_label" style="font-size: 12px;">Đối Tượng Gửi Lời Tri Ân</label>
                                <select id="ai-thank-audience" class="mayhen_client_form_input" style="font-size: 13px;">
                                    <option value="all_guests">Toàn thể Quý Quan Khách</option>
                                    <option value="close_friends">Bạn Bè & Đồng Nghiệp Thân Thiết</option>
                                    <option value="parents_family">Bố Mẹ & Gia Đình Hai Bên</option>
                                </select>
                            </div>
                            <div>
                                <label class="mayhen_client_form_label" style="font-size: 12px;">Tông Giọng</label>
                                <select id="ai-thank-tone" class="mayhen_client_form_input" style="font-size: 13px;">
                                    <option value="heartfelt">Xúc động & Sâu lắng</option>
                                    <option value="formal">Trang nhã & Kính trọng</option>
                                    <option value="brief">Ngắn gọn & Tinh tế</option>
                                </select>
                            </div>
                        </div>

                        <button type="button" id="btn-generate-ai-thank-you" class="mayhen_client_button_base" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 13px; font-weight: 600; padding: 10px 16px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <span>✨ Tạo 3 Phương Án Lời Cảm Ơn</span>
                        </button>

                        <div id="ai-thank-you-results" style="display: flex; flex-direction: column; gap: 12px; margin-top: 4px;"></div>
                    </div>

                    <!-- TAB 4: SOÁT LỖI CHÍNH TẢ & TINH CHỈNH -->
                    <div class="mayhen_ai_tab_pane" id="ai-pane-polish" style="display: none; flex-direction: column; gap: 14px;">
                        <div style="background: #FAF8F5; border: 1px solid #EAE3D9; border-radius: 12px; padding: 12px 14px; font-size: 12px; color: #5A534B;">
                            💡 <strong>Soát lỗi & Nâng cấp câu chữ:</strong> Dán văn bản thiệp cưới của bạn vào đây. AI sẽ rà soát lỗi chính tả, chuẩn hóa dấu câu và gợi ý nâng tầm câu chữ lên phong cách Quiet Luxury trang nhã.
                        </div>

                        <div>
                            <label class="mayhen_client_form_label" style="font-size: 12px;">Đoạn văn bản cần kiểm tra</label>
                            <textarea id="ai-polish-input" class="mayhen_client_form_input" style="font-size: 13px; min-height: 90px; resize: vertical;" placeholder="Dán lời mời, lời ngỏ hoặc bất kỳ thông điệp nào bạn muốn kiểm tra..."></textarea>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <label style="font-size: 12px; color: #5A534B;">Phong cách:</label>
                                <select id="ai-polish-style" class="mayhen_client_form_input" style="font-size: 12px; padding: 4px 8px; width: auto;">
                                    <option value="quiet_luxury">Quiet Luxury (Quý Phái & Tinh Tế)</option>
                                    <option value="romantic">Lãng Mạn (Thơ Mộng)</option>
                                    <option value="traditional">Truyền Thống (Lễ Nghi)</option>
                                </select>
                            </div>
                            <button type="button" id="btn-run-ai-polish" class="mayhen_client_button_base" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 12px; font-weight: 600; padding: 8px 16px; border-radius: 8px; cursor: pointer;">
                                <span>💎 Kiểm Tra & Tinh Chỉnh</span>
                            </button>
                        </div>

                        <div id="ai-polish-results" style="display: flex; flex-direction: column; gap: 12px; margin-top: 4px;"></div>
                    </div>

                    <!-- TAB 5: DỊCH ĐA NGÔN NGỮ (BẢO TOÀN TÊN RIÊNG) -->
                    <div class="mayhen_ai_tab_pane" id="ai-pane-translate" style="display: none; flex-direction: column; gap: 14px;">
                        <div style="background: #FAF8F5; border: 1px solid #EAE3D9; border-radius: 12px; padding: 12px 14px; font-size: 12px; color: #5A534B;">
                            💡 <strong>Dịch chuẩn nghi thức cưới:</strong> Hỗ trợ dịch lời mời sang Tiếng Anh, Tiếng Trung, Tiếng Hàn. Thuật toán của {{ \App\Models\PlatformSetting::getBrandName() }} <strong>bảo toàn 100% tên cô dâu, chú rể, cha mẹ và địa điểm</strong>, tuyệt đối không dịch máy sai lệch tên người.
                        </div>

                        <div>
                            <label class="mayhen_client_form_label" style="font-size: 12px;">Đoạn văn bản tiếng Việt cần dịch</label>
                            <textarea id="ai-translate-input" class="mayhen_client_form_input" style="font-size: 13px; min-height: 80px; resize: vertical;" placeholder="Nhập lời mời hoặc lời nhắn muốn dịch sang ngôn ngữ khác..."></textarea>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <label style="font-size: 12px; color: #5A534B;">Ngôn ngữ đích:</label>
                                <select id="ai-translate-lang" class="mayhen_client_form_input" style="font-size: 12px; padding: 4px 8px; width: auto;">
                                    <option value="en">Tiếng Anh (English)</option>
                                    <option value="zh">Tiếng Trung (中文)</option>
                                    <option value="ko">Tiếng Hàn (한국어)</option>
                                </select>
                            </div>
                            <button type="button" id="btn-run-ai-translate" class="mayhen_client_button_base" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none; font-size: 12px; font-weight: 600; padding: 8px 16px; border-radius: 8px; cursor: pointer;">
                                <span>🌐 Dịch Nghi Thức Cưới</span>
                            </button>
                        </div>

                        <div id="ai-translate-results" style="display: flex; flex-direction: column; gap: 12px; margin-top: 4px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 10. Modal Cảnh Báo Thông Tin Chưa Thêm / Chưa Sửa -->
        <div class="mayhen_editor_quality_doctor_modal" id="mayhen_quality_doctor_modal" role="dialog" aria-modal="true" aria-label="Danh sách thông tin trên thiệp chưa thêm hoặc chưa sửa">
            <div class="mayhen_editor_quality_doctor_box" style="background: #ffffff; border-radius: 18px; width: 100%; max-width: 640px; max-height: 90vh; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
                <div class="mayhen_cropper_header">
                    <div class="mayhen_cropper_header_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B45309" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                        <span>Thông Tin Chưa Thêm / Chưa Sửa</span>
                    </div>
                    <button type="button" class="mayhen_editor_modal_close_btn" id="mayhen_doctor_close_btn" aria-label="Đóng cửa sổ">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div style="padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 16px;">
                    <!-- Summary Header -->
                    <div style="background: linear-gradient(135deg, #FAF8F5 0%, #F5EFEB 100%); border: 1px solid #E5DCCD; border-radius: 14px; padding: 16px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                        <div>
                            <span style="font-size: 11px; letter-spacing: 1.2px; text-transform: uppercase; color: #9C7A4A; font-weight: 600; display: block; margin-bottom: 2px;">Rà Soát Trước Khi Xuất Bản</span>
                            <div style="display: flex; align-items: baseline; gap: 6px;">
                                <span id="doctor-modal-score" style="font-family: 'Cormorant Garamond', Georgia, serif; font-size: 32px; font-weight: 700; color: #1F1D1A;">0</span>
                                <span style="font-size: 13.5px; color: #7A726A;">mục cần thêm hoặc chỉnh sửa</span>
                            </div>
                            <p id="doctor-modal-summary" style="font-size: 12.5px; color: #5A534B; margin: 4px 0 0 0;">Bấm vào bất kỳ mục nào bên dưới để cuộn thẳng tới ô chỉnh sửa tương ứng.</p>
                        </div>
                        <div id="doctor-modal-badge" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; background: #FFF3E0; color: #B45309;">
                            Cần kiểm tra
                        </div>
                    </div>

                    <!-- Danh sách các mục chưa thêm / chưa sửa -->
                    <div>
                        <h4 style="font-size: 13.5px; font-weight: 600; color: #1F1D1A; margin: 0 0 10px 0;">Các thông tin trong thiệp chưa được cập nhật:</h4>
                        <div id="doctor-check-list" style="display: flex; flex-direction: column; gap: 10px;"></div>
                    </div>
                </div>
                <div class="mayhen_editor_drawer_footer" style="padding: 14px 20px; justify-content: flex-end; background: #FAF8F5; border-top: 1px solid #EAE3D9;">
                    <button type="button" class="mayhen_client_button_base mayhen_client_button_sm" id="doctor-close-bottom-btn" style="background: #1F1D1A; color: #FFF; padding: 8px 18px; border-radius: 8px; border: none; font-size: 13px; cursor: pointer;">
                        Đóng & Tiếp Tục Sửa
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Floating Action Bar (Nổi gọn 1 dòng khi xem trước trên mobile) -->
        <div class="mayhen_editor_mobile_floating_bar" role="toolbar" aria-label="Thao tác nhanh trên điện thoại">
            <button type="button" class="mayhen_editor_mobile_floating_btn" data-editor-mode="form">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                <span>Sửa Thiệp</span>
            </button>
            <button type="button" class="mayhen_editor_mobile_floating_btn" data-mayhen-action="open-template-modal">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                <span>Đổi Mẫu</span>
            </button>
            <button type="button" class="mayhen_editor_mobile_floating_btn btn-primary" data-mayhen-action="trigger-submit">
                <span>Xuất Bản</span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </button>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.__MAYHEN_TEMPLATE_SLUG = "{{ $selectedTemplate->slug }}";
        window.__MAYHEN_TEMPLATE_ID = {{ $selectedTemplate->id }};
        window.__MAYHEN_INVITATION_ID = {{ isset($editingInvitation) && $editingInvitation ? $editingInvitation->id : 'null' }};
        window.__MAYHEN_REVISION_ID = {{ isset($editingInvitation) && $editingInvitation ? ($editingInvitation->revision_id ?? 0) : 0 }};
        window.__MAYHEN_CSRF_TOKEN = "{{ csrf_token() }}";
        window.__MAYHEN_UPLOAD_URL = "{{ route('invitation.uploadAsset') }}";
        window.__MAYHEN_AUTOSAVE_URL = "{{ route('invitation.autosave') }}";
        window.__MAYHEN_AI_STORY_URL = "{{ route('invitation.aiStory') }}";
        window.__MAYHEN_AI_INVITATIONS_URL = "{{ route('api.ai.invitations') }}";
        window.__MAYHEN_AI_THANK_YOU_URL = "{{ route('api.ai.thank_you') }}";
        window.__MAYHEN_AI_INTRO_URL = "{{ route('api.ai.introduction') }}";
        window.__MAYHEN_AI_POLISH_URL = "{{ route('api.ai.polish') }}";
        window.__MAYHEN_AI_TRANSLATE_URL = "{{ route('api.ai.translate') }}";
        window.__MAYHEN_AUTH_USER_ID = {{ auth()->id() ?? 'null' }};
        window.__MAYHEN_STUDIO_DOCS_URL = "{{ route('docs.show', ['category' => 'studio-editor', 'slug' => 'CLI-EDIT-001']) }}";
        window.__MAYHEN_V3_CATALOG = {!! json_encode($v3Catalog ?? \App\Services\StudioDecorationLibraryService::frontendCatalog(), JSON_UNESCAPED_UNICODE) !!};
        window.__MAYHEN_EDITOR_ASSET_VERSIONS = {
            studio_v3: "{{ asset_v('assets/client/js/editor/v3/studio-v3-controller.js') }}",
            webp_compressor: "{{ asset_v('assets/client/js/common/image-webp-compressor.js') }}"
        };
    </script>
    <script type="module" src="{{ asset_v('assets/client/js/pages/editor.js') }}"></script>
@endpush
