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
         data-post-title="{{ $card['title'] }}">
    {{-- Card Header --}}
    <header class="mayhen_community_card_head">
        <div class="mayhen_community_card_author_wrap">
            @if (! empty($partner['profile_url']))
                <a href="{{ $partner['profile_url'] }}" class="mayhen_community_avatar" aria-label="{{ $partner['name'] ?? 'Đối tác' }}">
                    @if (! empty($partner['logo_url']))
                        <img src="{{ asset($partner['logo_url']) }}" alt="{{ $partner['name'] ?? 'Đối tác' }}" loading="lazy" width="42" height="42">
                    @else
                        <span>{{ $partner['initial'] ?? 'Đ' }}</span>
                    @endif
                </a>
            @else
                <span class="mayhen_community_avatar" aria-hidden="true">{{ $partner['initial'] ?? 'Đ' }}</span>
            @endif

            <div class="mayhen_community_card_author_meta">
                <div class="mayhen_community_card_author_line">
                    @if (! empty($partner['profile_url']))
                        <a href="{{ $partner['profile_url'] }}" class="mayhen_community_card_author_name">{{ $partner['name'] ?? 'Đối tác Mây Hẹn' }}</a>
                    @else
                        <span class="mayhen_community_card_author_name">{{ $partner['name'] ?? 'Đối tác Mây Hẹn' }}</span>
                    @endif
                    @if (! empty($partner['verified']))
                        <span class="mayhen_community_verified_badge" title="Đối tác xác thực Mây Hẹn">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Đối tác</span>
                        </span>
                    @endif
                    @if (! empty($card['is_urgent']))
                        <span class="mayhen_community_badge_urgent">Cần gấp</span>
                    @elseif (! empty($card['is_featured']))
                        <span class="mayhen_community_badge_featured">Nổi bật</span>
                    @endif
                </div>

                <div class="mayhen_community_card_submeta">
                    <a href="{{ $card['url'] }}" class="mayhen_community_card_time">{{ $card['published_human'] ?? 'Mới đăng' }}</a>
                    <span aria-hidden="true">&middot;</span>
                    <span class="mayhen_community_card_loc">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>{{ $card['location_text'] ?? $card['province_name'] ?? 'Toàn quốc' }}</span>
                        @if (! empty($card['distance_label']))
                            <strong class="mayhen_community_card_dist">({{ $card['distance_label'] }})</strong>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <div class="mayhen_community_card_menu_wrap">
            <button type="button" class="mayhen_community_icon_btn" data-action="toggle-post-menu" aria-label="Tùy chọn bài viết" aria-expanded="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
            </button>
            <div class="mayhen_community_dropdown_menu" data-post-menu hidden>
                <button type="button" class="mayhen_community_dropdown_item" data-action="toggle-save">
                    <span>{{ ! empty($viewerState['saved']) ? 'Bỏ lưu bài viết' : 'Lưu bài viết' }}</span>
                </button>
                <button type="button" class="mayhen_community_dropdown_item" data-action="copy-link">
                    <span>Sao chép liên kết</span>
                </button>
                <a href="{{ $card['url'] }}" class="mayhen_community_dropdown_item">
                    <span>Xem chi tiết bài viết</span>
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

    {{-- Category & Need Type Pills --}}
    <div class="mayhen_community_card_pills">
        <a href="{{ route('community.index', ['category' => $card['category']]) }}" class="mayhen_community_pill_cat">
            {{ $card['category_label'] ?? 'Dịch vụ cưới' }}
        </a>
        <span class="mayhen_community_pill_type">{{ $card['post_type_label'] ?? 'Tin đối tác' }}</span>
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

    {{-- Key Facts & Direct Contact Bar --}}
    @if (! empty($card['budget_label']) || ! empty($card['event_date']) || $cleanPhone !== '' || $zaloDigits !== '')
        <div class="mayhen_community_card_facts">
            <div class="mayhen_community_card_facts_info">
                @if (! empty($card['budget_label']))
                    <span class="mayhen_community_fact_chip mayhen_community_fact_budget">
                        <strong>Ngân sách:</strong> {{ $card['budget_label'] }}
                    </span>
                @endif
                @if (! empty($card['event_date']))
                    <span class="mayhen_community_fact_chip">
                        <strong>Ngày lễ:</strong> {{ $card['event_date'] }}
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
                        <a href="https://zalo.me/{{ $zaloDigits }}" target="_blank" rel="noopener noreferrer nofollow" class="mayhen_community_contact_btn mayhen_community_contact_zalo">
                            <span>Zalo</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- Responsive Facebook-Style Media Grid --}}
    @if ($mediaCount > 0)
        @php
            $gridClass = match (true) {
                $mediaCount === 1 => 'mayhen_community_media_1',
                $mediaCount === 2 => 'mayhen_community_media_2',
                $mediaCount === 3 => 'mayhen_community_media_3',
                default => 'mayhen_community_media_4',
            };
        @endphp
        <div class="mayhen_community_media_grid {{ $gridClass }}" data-media-grid>
            @foreach (array_slice($media, 0, 4) as $idx => $imgUrl)
                <button type="button"
                        class="mayhen_community_media_tile"
                        data-action="open-lightbox"
                        data-src="{{ asset($imgUrl) }}"
                        data-index="{{ $idx }}"
                        aria-label="Xem ảnh {{ $idx + 1 }} của {{ $card['title'] }}">
                    <img src="{{ asset($imgUrl) }}" alt="{{ $card['title'] }} - ảnh {{ $idx + 1 }}" loading="lazy">
                    @if ($idx === 3 && $mediaCount > 4)
                        <span class="mayhen_community_media_more">+{{ $mediaCount - 4 }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    {{-- Stats Summary Row --}}
    <div class="mayhen_community_card_stats">
        <div class="mayhen_community_stats_left">
            <span class="mayhen_community_stat_react_pill" data-stat-reactions-wrap {{ ((int) ($stats['reactions'] ?? 0)) === 0 ? 'hidden' : '' }}>
                <span aria-hidden="true">❤️👍</span>
                <span data-stat-reactions>{{ (int) ($stats['reactions'] ?? 0) }}</span>
            </span>
        </div>
        <div class="mayhen_community_stats_right">
            <button type="button" class="mayhen_community_stat_link" data-action="toggle-comments">
                <span data-stat-comments>{{ (int) ($stats['comments'] ?? 0) }}</span> bình luận
            </button>
            <span class="mayhen_community_stat_dot" aria-hidden="true">&middot;</span>
            <span class="mayhen_community_stat_text">
                <span data-stat-shares>{{ (int) ($stats['shares'] ?? 0) }}</span> chia sẻ
            </span>
        </div>
    </div>

    {{-- 4-Button Facebook Action Bar --}}
    <footer class="mayhen_community_card_actions">
        <div class="mayhen_community_react_slot">
            <button type="button"
                    class="mayhen_community_action_btn {{ $activeReaction ? 'is-reacted is-react-'.$activeReaction : '' }}"
                    data-action="quick-react"
                    data-current-reaction="{{ $activeReaction ?? '' }}">
                <span class="mayhen_community_action_icon" data-react-icon>{{ $activeReactionInfo['icon'] ?? '👍' }}</span>
                <span data-react-label>{{ $activeReactionInfo['label'] ?? 'Thích' }}</span>
            </button>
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
                aria-pressed="{{ ! empty($viewerState['saved']) ? 'true' : 'false' }}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="{{ ! empty($viewerState['saved']) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
            <span data-save-label>{{ ! empty($viewerState['saved']) ? 'Đã lưu' : 'Lưu' }}</span>
        </button>
    </footer>

    {{-- Inline Comments Drawer (Desktop & Detail Page) --}}
    <div class="mayhen_community_comments_box" data-comments-box {{ $isDetail ? '' : 'hidden' }}>
        <div class="mayhen_community_comments_list" data-comments-list>
            @if ($isDetail && ! empty($comments))
                @foreach ($comments as $cmt)
                    <div class="mayhen_community_comment_item" data-comment-id="{{ $cmt['id'] }}">
                        <span class="mayhen_community_comment_avatar" aria-hidden="true">{{ $cmt['author_initial'] }}</span>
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
                                            <span class="mayhen_community_comment_avatar" aria-hidden="true">{{ $rep['author_initial'] }}</span>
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
                <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}">Đăng nhập</a> để bình luận, thả cảm xúc và trao đổi trực tiếp với đối tác.
            </div>
        @endauth
    </div>
</article>
