@php
    /** @var array<string, mixed> $card */
    $isDetail = (bool) ($isDetail ?? false);
    $partner = $card['partner'] ?? [];
    $stats = $card['stats'] ?? [];
    $viewerState = $card['viewer'] ?? [];
    $media = is_array($card['media'] ?? null) ? $card['media'] : [];
    $mediaCount = count($media);
    $reactionMap = [
        'like' => ['label' => 'Thích', 'icon' => '👍'],
        'love' => ['label' => 'Yêu thích', 'icon' => '❤️'],
        'care' => ['label' => 'Ủng hộ', 'icon' => '💐'],
        'wow' => ['label' => 'Ấn tượng', 'icon' => '✨'],
    ];
    $activeReaction = $viewerState['reaction'] ?? null;
    $activeReactionInfo = $activeReaction && isset($reactionMap[$activeReaction]) ? $reactionMap[$activeReaction] : null;
    $rawContent = (string) ($card['content'] ?? '');
    $isLongContent = ! $isDetail && mb_strlen($rawContent, 'UTF-8') > 260;
    $cleanPhone = ! empty($card['contact_phone']) ? preg_replace('/[^0-9+]/', '', (string) $card['contact_phone']) : '';
    $zaloDigits = ! empty($card['contact_zalo']) ? preg_replace('/[^0-9]/', '', (string) $card['contact_zalo']) : '';
@endphp

<article class="mayhen_community_card {{ ! empty($card['is_featured']) ? 'mayhen_community_card_featured' : '' }}"
         data-post-card
         data-post-id="{{ $card['id'] }}"
         data-post-uuid="{{ $card['uuid'] }}"
         data-post-url="{{ $card['url'] }}"
         data-post-title="{{ $card['title'] }}"
         data-synced-reaction="{{ $activeReaction ?? '' }}"
         data-synced-saved="{{ ! empty($viewerState['saved']) ? '1' : '0' }}"
         data-base-reactions="{{ (int) ($stats['reactions'] ?? 0) }}">
    {{-- Card Header --}}
    <header class="mayhen_community_card_head">
        <div class="mayhen_community_card_author_wrap">
            @php
                $rawLogo = $partner['logo_url'] ?? null;
                $resolvedAvatar = is_string($rawLogo) && trim($rawLogo) !== ''
                    ? ((str_starts_with($rawLogo, 'https://') || str_starts_with($rawLogo, 'http://')) ? $rawLogo : asset(ltrim($rawLogo, '/')))
                    : null;
            @endphp
            @if (! empty($partner['profile_url']))
                <a href="{{ $partner['profile_url'] }}" class="mayhen_community_avatar" aria-label="{{ $partner['name'] ?? 'Thành viên' }}">
                    @if ($resolvedAvatar)
                        <img src="{{ $resolvedAvatar }}" alt="{{ $partner['name'] ?? 'Thành viên' }}" loading="lazy" width="40" height="40" referrerpolicy="no-referrer">
                    @else
                        <span>{{ $partner['initial'] ?? 'Đ' }}</span>
                    @endif
                </a>
            @else
                <span class="mayhen_community_avatar" aria-hidden="true">
                    @if ($resolvedAvatar)
                        <img src="{{ $resolvedAvatar }}" alt="{{ $partner['name'] ?? 'Thành viên' }}" loading="lazy" width="40" height="40" referrerpolicy="no-referrer">
                    @else
                        <span>{{ $partner['initial'] ?? 'Đ' }}</span>
                    @endif
                </span>
            @endif

            <div class="mayhen_community_card_author_meta">
                <div class="mayhen_community_card_author_line">
                    @if (! empty($partner['profile_url']))
                        <a href="{{ $partner['profile_url'] }}" class="mayhen_community_card_author_name">{{ $partner['name'] ?? 'Đối tác Mây Hẹn' }}</a>
                    @else
                        <span class="mayhen_community_card_author_name">{{ $partner['name'] ?? 'Đối tác Mây Hẹn' }}</span>
                    @endif
                    @if (! empty($partner['verified']))
                        <span class="mayhen_community_verified_badge" title="Đối tác xác thực">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Đối tác</span>
                        </span>
                    @endif
                    @if (! empty($card['is_urgent']))
                        <span class="mayhen_community_badge_urgent">
                            <span class="mayhen_community_urgent_dot" aria-hidden="true"></span>
                            <span>Cần gấp</span>
                        </span>
                    @elseif (! empty($card['is_featured']))
                        <span class="mayhen_community_badge_featured">Nổi bật</span>
                    @endif
                </div>

                <div class="mayhen_community_card_submeta">
                    <a href="{{ $card['url'] }}" class="mayhen_community_card_time">{{ $card['published_human'] ?? 'Mới đăng' }}</a>
                    <span aria-hidden="true">&middot;</span>
                    <span class="mayhen_community_card_loc">
                        <span>{{ $card['location_text'] ?? $card['province_name'] ?? 'Toàn quốc' }}</span>
                        @if (! empty($card['distance_label']))
                            <span class="mayhen_community_card_dist">&bull; {{ $card['distance_label'] }}</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <div class="mayhen_community_card_menu_wrap">
            <button type="button" class="mayhen_community_icon_btn" data-action="toggle-post-menu" aria-label="Tùy chọn bài viết" aria-expanded="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>
            </button>
            <div class="mayhen_community_dropdown_menu" data-post-menu hidden>
                <button type="button" class="mayhen_community_dropdown_item" data-action="toggle-save">
                    <span>{{ ! empty($viewerState['saved']) ? 'Bỏ lưu bài viết' : 'Lưu bài viết' }}</span>
                </button>
                <button type="button" class="mayhen_community_dropdown_item" data-action="copy-link">
                    <span>Sao chép liên kết</span>
                </button>
                <a href="{{ $card['url'] }}" class="mayhen_community_dropdown_item">
                    <span>Xem chi tiết</span>
                </a>
                @if (! empty($viewerState['can_manage']))
                    <button type="button" class="mayhen_community_dropdown_item mayhen_community_dropdown_danger" data-action="delete-post">
                        <span>Xóa bài viết</span>
                    </button>
                @else
                    <button type="button" class="mayhen_community_dropdown_item mayhen_community_dropdown_danger" data-action="open-report">
                        <span>Báo cáo vi phạm</span>
                    </button>
                @endif
            </div>
        </div>
    </header>

    {{-- Category & Type Sub-Row (Tinh gọn, trung tính không rối màu) --}}
    <div class="mayhen_community_card_pills">
        <a href="{{ route('community.index', ['category' => $card['category']]) }}" class="mayhen_community_pill_cat">
            {{ $card['category_label'] ?? 'Dịch vụ cưới' }}
        </a>
        <span class="mayhen_community_pill_type">{{ $card['post_type_label'] ?? 'Tin cộng đồng' }}</span>
    </div>

    {{-- Title & Body --}}
    <div class="mayhen_community_card_body">
        @if ($isDetail)
            <h1 class="mayhen_community_card_title_detail">{{ $card['title'] }}</h1>
        @else
            <h2 class="mayhen_community_card_title">
                <a href="{{ $card['url'] }}">{{ $card['title'] }}</a>
            </h2>
        @endif

        <div class="mayhen_community_card_text {{ $isLongContent ? 'is-clamped' : '' }}" data-post-text>{!! nl2br(e($rawContent)) !!}</div>
        @if ($isLongContent)
            <button type="button" class="mayhen_community_readmore_btn" data-action="expand-text">Xem thêm</button>
        @endif
    </div>

    {{-- Verified External Link Card (Chỉ hiển thị cho gói cho phép 1 link an toàn) --}}
    @if (! empty($card['external_url']))
        <div class="mayhen_community_ext_link_wrap">
            <a href="{{ $card['external_url'] }}" target="_blank" rel="noopener noreferrer nofollow ugc" class="mayhen_community_ext_link_card">
                <span class="mayhen_community_ext_link_ico" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </span>
                <span class="mayhen_community_ext_link_text">
                    <strong>{{ $card['external_url_domain'] ?? 'Liên kết ngoài' }}</strong>
                    <small>{{ \Illuminate\Support\Str::limit($card['external_url'], 72) }}</small>
                </span>
            </a>
        </div>
    @endif

    {{-- Key Facts & Direct Contact Bar --}}
    @if (! empty($card['budget_label']) || ! empty($card['event_date']) || $cleanPhone !== '' || $zaloDigits !== '')
        <div class="mayhen_community_card_facts">
            <div class="mayhen_community_card_facts_info">
                @if (! empty($card['budget_label']))
                    <span class="mayhen_community_fact_chip mayhen_community_fact_budget">
                        Ngân sách: <strong>{{ $card['budget_label'] }}</strong>
                    </span>
                @endif
                @if (! empty($card['event_date']))
                    <span class="mayhen_community_fact_chip">
                        Ngày lễ: <strong>{{ $card['event_date'] }}</strong>
                    </span>
                @endif
            </div>

            @if ($cleanPhone !== '' || $zaloDigits !== '')
                <div class="mayhen_community_card_contact_btns">
                    @if ($cleanPhone !== '')
                        <a href="tel:{{ $cleanPhone }}" class="mayhen_community_contact_btn" rel="nofollow">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <span>Gọi</span>
                        </a>
                    @endif
                    @if ($zaloDigits !== '')
                        <a href="https://zalo.me/{{ $zaloDigits }}" target="_blank" rel="noopener noreferrer nofollow" class="mayhen_community_contact_btn">
                            <span>Zalo</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- Responsive Facebook-Style Multi-Photo Collage Grid (1, 2, 3, 4, 5+ với ô +N) --}}
    @if ($mediaCount > 0)
        @php
            $resolvedMedia = array_values(array_map(static fn (string $u): string => asset($u), $media));
            $visibleLimit = $mediaCount >= 5 ? 5 : $mediaCount;
            $useColsLayout = ((int) ($card['id'] ?? 0)) % 2 === 1;
            $gridClass = match (true) {
                $mediaCount === 1 => 'mayhen_community_media_1',
                $mediaCount === 2 => 'mayhen_community_media_2',
                $mediaCount === 3 => 'mayhen_community_media_3',
                $mediaCount === 4 => 'mayhen_community_media_4',
                default => $useColsLayout ? 'mayhen_community_media_5_cols' : 'mayhen_community_media_5_rows',
            };
        @endphp
        <div class="mayhen_community_media_grid {{ $gridClass }}"
             data-media-grid
             data-media-list="{{ json_encode($resolvedMedia, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
             data-media-title="{{ $card['title'] }}">
            @foreach (array_slice($resolvedMedia, 0, $visibleLimit) as $idx => $imgFullUrl)
                <button type="button"
                        class="mayhen_community_media_tile"
                        data-action="open-lightbox"
                        data-src="{{ $imgFullUrl }}"
                        data-index="{{ $idx }}"
                        aria-label="Xem ảnh {{ $idx + 1 }} / {{ $mediaCount }} của {{ $card['title'] }}">
                    <img src="{{ $imgFullUrl }}" alt="{{ $card['title'] }} - ảnh {{ $idx + 1 }}" loading="lazy" decoding="async">
                    @if ($idx === 4 && $mediaCount > 5)
                        <span class="mayhen_community_media_more" aria-label="Còn {{ $mediaCount - 5 }} ảnh khác">+{{ $mediaCount - 5 }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    {{-- Stats Summary Row --}}
    <div class="mayhen_community_card_stats">
        <div class="mayhen_community_stats_left">
            <span class="mayhen_community_stat_react_pill" data-stat-reactions-wrap {{ ((int) ($stats['reactions'] ?? 0)) === 0 ? 'hidden' : '' }}>
                <span class="mayhen_community_stat_dot_ico" aria-hidden="true">👍</span>
                <span data-stat-reactions>{{ (int) ($stats['reactions'] ?? 0) }}</span>
            </span>
        </div>
        <div class="mayhen_community_stats_right">
            <button type="button" class="mayhen_community_stat_link" data-action="toggle-comments">
                <span data-stat-comments>{{ (int) ($stats['comments'] ?? 0) }}</span> bình luận
            </button>
            <span aria-hidden="true">&middot;</span>
            <span><span data-stat-shares>{{ (int) ($stats['shares'] ?? 0) }}</span> chia sẻ</span>
        </div>
    </div>

    {{-- 4-Button Facebook Action Bar (Có cầu hover liền mạch — không bao giờ tụt mất khi di chuột lên!) --}}
    <footer class="mayhen_community_card_actions">
        <div class="mayhen_community_react_slot" data-react-slot>
            <button type="button"
                    class="mayhen_community_action_btn {{ $activeReaction ? 'is-reacted is-react-'.$activeReaction : '' }}"
                    data-action="quick-react"
                    data-current-reaction="{{ $activeReaction ?? '' }}">
                <span class="mayhen_community_action_icon" data-react-icon>
                    @if ($activeReactionInfo)
                        {{ $activeReactionInfo['icon'] }}
                    @else
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                    @endif
                </span>
                <span data-react-label>{{ $activeReactionInfo['label'] ?? 'Thích' }}</span>
            </button>

            <div class="mayhen_community_react_tray_bridge" data-react-tray-wrap>
                <div class="mayhen_community_react_tray" role="group" aria-label="Chọn cảm xúc">
                    @foreach ($reactionMap as $rKey => $rInfo)
                        <button type="button"
                                class="mayhen_community_react_pick"
                                data-action="pick-react"
                                data-reaction="{{ $rKey }}"
                                title="{{ $rInfo['label'] }}"
                                aria-label="{{ $rInfo['label'] }}">{{ $rInfo['icon'] }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <button type="button" class="mayhen_community_action_btn" data-action="toggle-comments">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <span>Bình luận</span>
        </button>

        <button type="button" class="mayhen_community_action_btn" data-action="open-share">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            <span>Chia sẻ</span>
        </button>

        <button type="button"
                class="mayhen_community_action_btn {{ ! empty($viewerState['saved']) ? 'is-saved' : '' }}"
                data-action="toggle-save"
                data-current-saved="{{ ! empty($viewerState['saved']) ? '1' : '0' }}"
                aria-pressed="{{ ! empty($viewerState['saved']) ? 'true' : 'false' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="{{ ! empty($viewerState['saved']) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
            <span data-save-label>{{ ! empty($viewerState['saved']) ? 'Đã lưu' : 'Lưu' }}</span>
        </button>
    </footer>

    {{-- Inline Comments Drawer --}}
    <div class="mayhen_community_comments_box" data-comments-box {{ $isDetail ? '' : 'hidden' }}>
        <div class="mayhen_community_comments_list" data-comments-list>
            @if ($isDetail && ! empty($comments))
                @foreach ($comments as $cmt)
                    <div class="mayhen_community_comment_item" data-comment-id="{{ $cmt['id'] }}">
                        <span class="mayhen_community_comment_avatar" aria-hidden="true">
                            @if (! empty($cmt['author_avatar']))
                                <img src="{{ $cmt['author_avatar'] }}" alt="{{ $cmt['author_name'] }}" loading="lazy" width="30" height="30" referrerpolicy="no-referrer">
                            @else
                                <span>{{ $cmt['author_initial'] }}</span>
                            @endif
                        </span>
                        <div class="mayhen_community_comment_main">
                            <div class="mayhen_community_comment_bubble">
                                <div class="mayhen_community_comment_author">
                                    <strong>{{ $cmt['author_name'] }}</strong>
                                    @if (! empty($cmt['is_post_author']))
                                        <span class="mayhen_community_comment_tag">Chủ tin</span>
                                    @elseif (! empty($cmt['is_partner']))
                                        <span class="mayhen_community_comment_tag">Đối tác</span>
                                    @endif
                                </div>
                                <p class="mayhen_community_comment_body">{{ $cmt['body'] }}</p>
                            </div>
                            <div class="mayhen_community_comment_meta">
                                <span>{{ $cmt['created_human'] }}</span>
                                <button type="button" class="mayhen_community_comment_act" data-action="reply-comment" data-parent-id="{{ $cmt['id'] }}" data-author-name="{{ $cmt['author_name'] }}">Phản hồi</button>
                                @if (! empty($cmt['can_delete']))
                                    <button type="button" class="mayhen_community_comment_act mayhen_community_comment_del" data-action="delete-comment" data-comment-id="{{ $cmt['id'] }}">Xóa</button>
                                @endif
                            </div>

                            @if (! empty($cmt['replies']))
                                <div class="mayhen_community_comment_replies">
                                    @foreach ($cmt['replies'] as $rep)
                                        <div class="mayhen_community_comment_item mayhen_community_comment_reply" data-comment-id="{{ $rep['id'] }}">
                                            <span class="mayhen_community_comment_avatar" aria-hidden="true">
                                                @if (! empty($rep['author_avatar']))
                                                    <img src="{{ $rep['author_avatar'] }}" alt="{{ $rep['author_name'] }}" loading="lazy" width="30" height="30" referrerpolicy="no-referrer">
                                                @else
                                                    <span>{{ $rep['author_initial'] }}</span>
                                                @endif
                                            </span>
                                            <div class="mayhen_community_comment_main">
                                                <div class="mayhen_community_comment_bubble">
                                                    <div class="mayhen_community_comment_author">
                                                        <strong>{{ $rep['author_name'] }}</strong>
                                                        @if (! empty($rep['is_post_author']))
                                                            <span class="mayhen_community_comment_tag">Chủ tin</span>
                                                        @elseif (! empty($rep['is_partner']))
                                                            <span class="mayhen_community_comment_tag">Đối tác</span>
                                                        @endif
                                                    </div>
                                                    <p class="mayhen_community_comment_body">{{ $rep['body'] }}</p>
                                                </div>
                                                <div class="mayhen_community_comment_meta">
                                                    <span>{{ $rep['created_human'] }}</span>
                                                    @if (! empty($rep['can_delete']))
                                                        <button type="button" class="mayhen_community_comment_act mayhen_community_comment_del" data-action="delete-comment" data-comment-id="{{ $rep['id'] }}">Xóa</button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        @auth
            <form class="mayhen_community_comment_form" data-comment-form>
                <input type="hidden" name="parent_id" value="">
                <div class="mayhen_community_replying_bar" data-replying-bar hidden>
                    <span>Đang trả lời <strong data-replying-name></strong></span>
                    <button type="button" data-action="cancel-reply" aria-label="Hủy trả lời">&times;</button>
                </div>
                <div class="mayhen_community_comment_input_row">
                    <input type="text"
                           name="body"
                           class="mayhen_community_comment_input"
                           placeholder="Viết bình luận hỏi lịch, báo giá hoặc nhận show..."
                           maxlength="1000"
                           autocomplete="off"
                           required>
                    <button type="submit" class="mayhen_community_comment_send" aria-label="Gửi bình luận">Gửi</button>
                </div>
            </form>
        @else
            <div class="mayhen_community_comment_login_hint">
                <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}">Đăng nhập</a> để bình luận và trao đổi trực tiếp.
            </div>
        @endauth
    </div>
</article>
