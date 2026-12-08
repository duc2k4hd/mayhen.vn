@php
    /** @var list<array<string, mixed>> $storyGroups */
    $storyUser = $viewer ?? auth()->user();
    $storyUserName = $storyUser?->partner?->business_name ?: ($storyUser?->name ?: 'Bạn');
    $storyUserAvatar = $storyUser?->avatar_url;
    $storyUserInitial = mb_strtoupper(mb_substr(trim($storyUserName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';
    $themes = $storyThemes ?? \App\Models\CommunityStory::THEMES;
@endphp

{{-- ================= 24H STORIES RAIL ================= --}}
<section class="mayhen_community_stories_wrap" aria-label="Tin 24 giờ">
    <button type="button" class="mayhen_community_stories_arrow mayhen_community_stories_arrow_prev" data-action="stories-scroll" data-dir="-1" aria-label="Cuộn tin sang trái" hidden>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
    </button>

    <div class="mayhen_community_stories_track" data-stories-track>
        {{-- Card 1: Tạo Tin 24h --}}
        @auth
            <button type="button" class="mayhen_community_story_card mayhen_community_story_create" data-action="open-story-composer" aria-label="Tạo tin 24 giờ mới">
                <span class="mayhen_community_story_create_top">
                    @if ($storyUserAvatar)
                        <img src="{{ $storyUserAvatar }}" alt="{{ $storyUserName }}" loading="lazy" width="112" height="136" referrerpolicy="no-referrer">
                    @else
                        <span class="mayhen_community_story_create_mono" aria-hidden="true">{{ $storyUserInitial }}</span>
                    @endif
                </span>
                <span class="mayhen_community_story_create_plus" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </span>
                <span class="mayhen_community_story_create_foot">Tạo tin</span>
            </button>
        @else
            <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_story_card mayhen_community_story_create" aria-label="Đăng nhập để tạo tin 24 giờ">
                <span class="mayhen_community_story_create_top">
                    <span class="mayhen_community_story_create_mono" aria-hidden="true">+</span>
                </span>
                <span class="mayhen_community_story_create_plus" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </span>
                <span class="mayhen_community_story_create_foot">Tạo tin</span>
            </a>
        @endauth

        {{-- Active 24h Story Cards --}}
        <div class="mayhen_community_stories_items" data-stories-items>
            @foreach ($storyGroups as $gIdx => $group)
                @php
                    $storyCount = count($group['stories'] ?? []);
                    $isPhoto = ($group['cover_type'] ?? 'photo') === 'photo' && ! empty($group['cover_media']);
                    $theme = $group['cover_theme'] ?? 'burgundy';
                @endphp
                <button type="button"
                        class="mayhen_community_story_card mayhen_community_story_item {{ $isPhoto ? '' : 'mayhen_community_story_theme_'.$theme }}"
                        data-action="open-story-viewer"
                        data-group-index="{{ $gIdx }}"
                        data-author-id="{{ $group['author_id'] }}"
                        aria-label="Xem tin 24 giờ của {{ $group['author_name'] }}">
                    @if ($isPhoto)
                        <img src="{{ $group['cover_media'] }}" alt="Tin của {{ $group['author_name'] }}" class="mayhen_community_story_bg" loading="lazy">
                    @else
                        <span class="mayhen_community_story_text_preview">{{ \Illuminate\Support\Str::limit((string) ($group['cover_caption'] ?? ''), 72) }}</span>
                    @endif

                    <span class="mayhen_community_story_scrim" aria-hidden="true"></span>

                    <span class="mayhen_community_story_ring {{ ! empty($group['has_unseen']) ? 'is-unseen' : 'is-seen' }}" data-story-ring>
                        @if (! empty($group['author_avatar']))
                            <img src="{{ $group['author_avatar'] }}" alt="" width="34" height="34" loading="lazy" referrerpolicy="no-referrer">
                        @else
                            <span>{{ $group['author_initial'] ?? 'M' }}</span>
                        @endif
                    </span>

                    @if ($storyCount > 1)
                        <span class="mayhen_community_story_count">{{ $storyCount }}</span>
                    @endif

                    <span class="mayhen_community_story_author">{{ ! empty($group['is_own']) ? 'Tin của bạn' : $group['author_name'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <button type="button" class="mayhen_community_stories_arrow mayhen_community_stories_arrow_next" data-action="stories-scroll" data-dir="1" aria-label="Xem thêm tin 24 giờ">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
    </button>
</section>

{{-- ================= CREATE 24H STORY MODAL ================= --}}
@auth
    <div class="mayhen_community_sheet mayhen_community_sheet_lg" data-sheet-panel="story-composer" role="dialog" aria-modal="true" aria-label="Tạo tin 24 giờ" hidden>
        <div class="mayhen_community_sheet_head">
            <div>
                <h3 class="mayhen_community_sheet_title">Tạo Tin Mới</h3>
                <span class="mayhen_community_sheet_sub">Hiển thị nổi bật trên bảng tin và tự động ẩn sau 24 giờ</span>
            </div>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <form class="mayhen_community_story_form" data-story-form enctype="multipart/form-data">
                <input type="hidden" name="story_type" value="photo" data-story-type-input>
                <input type="hidden" name="bg_theme" value="burgundy" data-story-theme-input>

                <div class="mayhen_community_story_mode_tabs" role="tablist">
                    <button type="button" class="mayhen_community_story_mode_btn is-active" data-action="switch-story-mode" data-mode="photo">Tin hình ảnh</button>
                    <button type="button" class="mayhen_community_story_mode_btn" data-action="switch-story-mode" data-mode="text">Tin chữ nổi bật</button>
                </div>

                <div class="mayhen_community_story_builder_grid">
                    {{-- Live 9:16 Vertical Preview --}}
                    <div class="mayhen_community_story_preview mayhen_community_story_theme_burgundy" data-story-preview>
                        <img src="" alt="Xem trước tin 24h" class="mayhen_community_story_preview_img" data-story-preview-img hidden>
                        <div class="mayhen_community_story_preview_empty" data-story-preview-empty>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <span>Chọn ảnh để xem trước</span>
                        </div>
                        <div class="mayhen_community_story_preview_text" data-story-preview-text hidden></div>
                    </div>

                    {{-- Controls --}}
                    <div class="mayhen_community_story_builder_controls">
                        <div class="mayhen_community_field_group" data-story-photo-field>
                            <label class="mayhen_community_label" for="cmStoryImage">Chọn hình ảnh (JPG, PNG, WebP ≤ 6MB) *</label>
                            <input type="file" id="cmStoryImage" name="image" accept="image/jpeg,image/png,image/webp" class="mayhen_community_input" data-story-image-input>
                        </div>

                        <div class="mayhen_community_field_group" data-story-themes-field hidden>
                            <label class="mayhen_community_label">Màu nền tin chữ</label>
                            <div class="mayhen_community_story_swatches">
                                @foreach ($themes as $tKey => $tLabel)
                                    <button type="button"
                                            class="mayhen_community_story_swatch mayhen_community_story_theme_{{ $tKey }} {{ $tKey === 'burgundy' ? 'is-active' : '' }}"
                                            data-action="pick-story-theme"
                                            data-theme="{{ $tKey }}"
                                            title="{{ $tLabel }}"
                                            aria-label="{{ $tLabel }}"></button>
                                @endforeach
                            </div>
                        </div>

                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmStoryCaption" data-story-caption-label>Chú thích ngắn (tùy chọn)</label>
                            <textarea id="cmStoryCaption" name="caption" class="mayhen_community_textarea" rows="3" maxlength="280" placeholder="Vd: Còn trống 1 slot đội bê tráp sáng Chủ nhật khu vực Cầu Giấy..." data-story-caption-input></textarea>
                        </div>

                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmStoryProvince">Khu vực hiển thị ưu tiên</label>
                            <select id="cmStoryProvince" name="province_code" class="mayhen_community_input">
                                <option value="">Toàn quốc</option>
                                @foreach ($provinces as $pCode => $pInfo)
                                    <option value="{{ $pCode }}" {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'selected' : '' }}>{{ $pInfo['name'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <label class="mayhen_community_checkbox_row">
                            <input type="checkbox" name="show_contact" value="1" checked>
                            <span>Hiển thị nút liên hệ nhanh (Gọi / Zalo) trên tin</span>
                        </label>

                        <div class="mayhen_community_form_error" data-story-error hidden></div>

                        <div class="mayhen_community_sheet_footer_btns">
                            <button type="button" class="mayhen_community_ghost_btn" data-action="close-sheets">Hủy</button>
                            <button type="submit" class="mayhen_community_primary_btn" data-story-submit>Chia sẻ lên tin</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endauth

{{-- ================= FULL-SCREEN 24H STORY VIEWER ================= --}}
<div class="mayhen_community_story_viewer" data-story-viewer hidden role="dialog" aria-modal="true" aria-label="Xem tin 24 giờ">
    <button type="button" class="mayhen_community_story_vnav mayhen_community_story_vnav_prev" data-action="story-prev" aria-label="Tin trước">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
    </button>

    <div class="mayhen_community_story_frame" data-story-frame>
        {{-- Segmented Top Progress Bars --}}
        <div class="mayhen_community_story_bars" data-story-bars></div>

        {{-- Header --}}
        <header class="mayhen_community_story_vhead">
            <div class="mayhen_community_story_vauthor">
                <span class="mayhen_community_story_vavatar" data-story-vavatar></span>
                <div class="mayhen_community_story_vmeta">
                    <strong data-story-vname></strong>
                    <span data-story-vsub></span>
                </div>
            </div>
            <div class="mayhen_community_story_vtools">
                <button type="button" class="mayhen_community_story_vtool_btn" data-action="story-toggle-pause" data-story-pause-btn aria-label="Tạm dừng">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                </button>
                <button type="button" class="mayhen_community_story_vtool_btn" data-action="story-delete" data-story-delete-btn aria-label="Xóa tin" title="Xóa tin" hidden>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                </button>
                <button type="button" class="mayhen_community_story_vtool_btn" data-action="story-close" aria-label="Đóng">&times;</button>
            </div>
        </header>

        {{-- Main 9:16 Content Stage --}}
        <div class="mayhen_community_story_stage" data-story-stage>
            <img src="" alt="Tin 24 giờ" class="mayhen_community_story_vimg" data-story-vimg hidden>
            <div class="mayhen_community_story_vtext" data-story-vtext hidden></div>
            <div class="mayhen_community_story_vcaption" data-story-vcaption hidden></div>

            <button type="button" class="mayhen_community_story_tap mayhen_community_story_tap_left" data-action="story-prev" aria-label="Tin trước"></button>
            <button type="button" class="mayhen_community_story_tap mayhen_community_story_tap_right" data-action="story-next" aria-label="Tin tiếp theo"></button>
        </div>

        {{-- Footer: Contact + Views (Owner) + Quick Reactions --}}
        <footer class="mayhen_community_story_vfoot">
            <div class="mayhen_community_story_vfoot_left">
                <span class="mayhen_community_story_vviews" data-story-vviews hidden></span>
                <a href="" class="mayhen_community_story_vcontact" data-story-vcall rel="nofollow" hidden>Gọi</a>
                <a href="" target="_blank" rel="noopener noreferrer nofollow" class="mayhen_community_story_vcontact" data-story-vzalo hidden>Zalo</a>
            </div>
            <div class="mayhen_community_story_vreacts" role="group" aria-label="Thả cảm xúc nhanh">
                <button type="button" class="mayhen_community_story_vreact_btn" data-action="story-react" data-reaction="like" aria-label="Thích">👍</button>
                <button type="button" class="mayhen_community_story_vreact_btn" data-action="story-react" data-reaction="love" aria-label="Yêu thích">❤️</button>
                <button type="button" class="mayhen_community_story_vreact_btn" data-action="story-react" data-reaction="care" aria-label="Ủng hộ">💐</button>
                <button type="button" class="mayhen_community_story_vreact_btn" data-action="story-react" data-reaction="wow" aria-label="Ấn tượng">✨</button>
            </div>
        </footer>
    </div>

    <button type="button" class="mayhen_community_story_vnav mayhen_community_story_vnav_next" data-action="story-next" aria-label="Tin tiếp theo">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
    </button>
</div>
