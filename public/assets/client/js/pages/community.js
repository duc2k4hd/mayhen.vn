/**
 * MAYHEN.VN — CỘNG ĐỒNG ĐỐI TÁC CƯỚI HỎI (/community)
 * Pure Vanilla ES Module:
 * - Zero external frameworks, XSS-safe DOM builders
 * - Trailing 2-second debounce for Reactions & Saves (spam 20 lần -> chỉ ghi DB đúng 1 lần khi dừng 2s; nếu quay lại trạng thái cũ -> 0 HTTP / 0 DB write!)
 * - Bulletproof Reaction Hover Tray (CSS flush bridge + 260ms JS grace timer — không bao giờ tụt mất khi di chuột lên chọn!)
 */

const REACTION_META = {
    like: { label: 'Thích', icon: '👍' },
    love: { label: 'Yêu thích', icon: '❤️' },
    care: { label: 'Ủng hộ', icon: '💐' },
    wow: { label: 'Ấn tượng', icon: '✨' },
};

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function readJsonIsland(id) {
    const el = document.getElementById(id);
    if (!el) return null;
    try {
        return JSON.parse(el.textContent || '{}');
    } catch {
        return null;
    }
}

function createEl(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (typeof text === 'string') node.textContent = text;
    return node;
}

function showToast(message) {
    const toast = document.querySelector('[data-toast]');
    if (!toast || !message) return;
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(showToast._timer);
    showToast._timer = setTimeout(() => {
        toast.hidden = true;
    }, 3200);
}

async function apiRequest(url, options = {}) {
    const headers = Object.assign(
        {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
        },
        options.headers || {}
    );

    const isFormData = options.body instanceof FormData;
    if (!isFormData && options.body && !headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
    }

    const res = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers,
    });

    let data = {};
    try {
        data = await res.json();
    } catch {
        data = {};
    }

    return { ok: res.ok, status: res.status, data };
}

/* ============================================================
   CHECKOUT MODE (TinoPay VietQR 299k / 10k / 20k)
   ============================================================ */
function initCheckoutMode(cfg) {
    const statusBox = document.querySelector('[data-checkout-status]');
    const paidBlock = document.querySelector('[data-checkout-paid]');
    const pendingBlock = document.querySelector('[data-checkout-pending]');
    const qrImg = document.querySelector('[data-qr-fallback]');
    let pollTimer = null;

    if (qrImg) {
        qrImg.addEventListener('error', () => {
            const fb = qrImg.getAttribute('data-qr-fallback');
            if (fb && qrImg.src !== fb) qrImg.src = fb;
        });
    }

    function markPaidUi() {
        if (paidBlock) paidBlock.hidden = false;
        if (pendingBlock) pendingBlock.hidden = true;
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        showToast('Thanh toán thành công! Đã kích hoạt tự động.');
    }

    async function checkStatus() {
        if (document.hidden) return;
        const { ok, data } = await apiRequest(
            `${cfg.statusUrl}?token=${encodeURIComponent(cfg.checkoutToken || '')}`,
            {
                method: 'GET',
                headers: { 'X-Checkout-Token': cfg.checkoutToken || '' },
            }
        );
        if (ok && data.is_paid) markPaidUi();
    }

    if (!cfg.isPaid) {
        pollTimer = setInterval(checkStatus, 5000);
    }

    document.addEventListener('click', async (event) => {
        const copyBtn = event.target.closest('[data-action="copy-text"]');
        if (copyBtn) {
            const val = copyBtn.getAttribute('data-copy') || '';
            try {
                await navigator.clipboard.writeText(val);
                showToast(`Đã sao chép: ${val}`);
            } catch {
                showToast(val);
            }
            return;
        }

        const verifyBtn = event.target.closest('[data-action="verify-payment"]');
        if (verifyBtn) {
            verifyBtn.disabled = true;
            const prevText = verifyBtn.textContent;
            verifyBtn.textContent = 'Đang kiểm tra giao dịch chuyển khoản...';
            const { ok, data } = await apiRequest(cfg.verifyUrl, {
                method: 'POST',
                headers: { 'X-Checkout-Token': cfg.checkoutToken || '' },
                body: JSON.stringify({ checkout_token: cfg.checkoutToken }),
            });
            verifyBtn.disabled = false;
            verifyBtn.textContent = prevText;

            if (ok && data.is_paid) {
                markPaidUi();
            } else {
                const msg = data.message || 'Chưa nhận thấy giao dịch chuyển khoản. Vui lòng thử lại sau ít giây.';
                if (statusBox) statusBox.textContent = msg;
                showToast(msg);
            }
        }
    });
}

/* ============================================================
   XSS-SAFE DOM BUILDERS FOR DYNAMIC FEED & COMMENTS
   ============================================================ */
function buildCommentNode(cmt) {
    const item = createEl(
        'div',
        cmt.parent_id ? 'mayhen_community_comment_item mayhen_community_comment_reply' : 'mayhen_community_comment_item'
    );
    item.dataset.commentId = String(cmt.id);

    const avatar = createEl('span', 'mayhen_community_comment_avatar');
    avatar.setAttribute('aria-hidden', 'true');
    if (cmt.author_avatar) {
        const avImg = createEl('img');
        avImg.src = cmt.author_avatar;
        avImg.alt = cmt.author_name || 'Thành viên';
        avImg.width = 30;
        avImg.height = 30;
        avImg.loading = 'lazy';
        avImg.referrerPolicy = 'no-referrer';
        avatar.appendChild(avImg);
    } else {
        avatar.textContent = cmt.author_initial || 'T';
    }

    const main = createEl('div', 'mayhen_community_comment_main');
    const bubble = createEl('div', 'mayhen_community_comment_bubble');
    const authorRow = createEl('div', 'mayhen_community_comment_author');
    authorRow.appendChild(createEl('strong', '', cmt.author_name || 'Thành viên'));

    if (cmt.is_post_author) {
        authorRow.appendChild(createEl('span', 'mayhen_community_comment_tag', 'Chủ tin'));
    } else if (cmt.is_partner) {
        authorRow.appendChild(createEl('span', 'mayhen_community_comment_tag', 'Đối tác'));
    }

    bubble.append(authorRow, createEl('p', 'mayhen_community_comment_body', cmt.body || ''));

    const meta = createEl('div', 'mayhen_community_comment_meta');
    meta.appendChild(createEl('span', '', cmt.created_human || 'Vừa xong'));

    if (!cmt.parent_id) {
        const replyBtn = createEl('button', 'mayhen_community_comment_act', 'Phản hồi');
        replyBtn.type = 'button';
        replyBtn.dataset.action = 'reply-comment';
        replyBtn.dataset.parentId = String(cmt.id);
        replyBtn.dataset.authorName = cmt.author_name || 'Thành viên';
        meta.appendChild(replyBtn);
    }

    if (cmt.can_delete) {
        const delBtn = createEl('button', 'mayhen_community_comment_act mayhen_community_comment_del', 'Xóa');
        delBtn.type = 'button';
        delBtn.dataset.action = 'delete-comment';
        delBtn.dataset.commentId = String(cmt.id);
        meta.appendChild(delBtn);
    }

    main.append(bubble, meta);

    if (Array.isArray(cmt.replies) && cmt.replies.length > 0) {
        const repliesWrap = createEl('div', 'mayhen_community_comment_replies');
        cmt.replies.forEach((rep) => repliesWrap.appendChild(buildCommentNode(rep)));
        main.appendChild(repliesWrap);
    }

    item.append(avatar, main);
    return item;
}

function buildPostCardNode(card, cfg) {
    const partner = card.partner || {};
    const stats = card.stats || {};
    const viewer = card.viewer || {};
    const media = Array.isArray(card.media) ? card.media : [];

    const article = createEl(
        'article',
        card.is_featured ? 'mayhen_community_card mayhen_community_card_featured' : 'mayhen_community_card'
    );
    article.dataset.postCard = '';
    article.dataset.postId = String(card.id);
    article.dataset.postUuid = String(card.uuid);
    article.dataset.postUrl = String(card.url || '');
    article.dataset.postTitle = String(card.title || '');
    article.dataset.syncedReaction = viewer.reaction || '';
    article.dataset.syncedSaved = viewer.saved ? '1' : '0';
    article.dataset.baseReactions = String(stats.reactions || 0);

    // Header
    const head = createEl('header', 'mayhen_community_card_head');
    const authorWrap = createEl('div', 'mayhen_community_card_author_wrap');
    const avatarEl = partner.profile_url ? createEl('a', 'mayhen_community_avatar') : createEl('span', 'mayhen_community_avatar');
    if (partner.profile_url) avatarEl.href = partner.profile_url;
    if (partner.logo_url) {
        const img = createEl('img');
        img.src = partner.logo_url;
        img.alt = partner.name || 'Thành viên';
        img.loading = 'lazy';
        img.width = 40;
        img.height = 40;
        img.referrerPolicy = 'no-referrer';
        avatarEl.appendChild(img);
    } else {
        avatarEl.appendChild(createEl('span', '', partner.initial || 'Đ'));
    }

    const authorMeta = createEl('div', 'mayhen_community_card_author_meta');
    const authorLine = createEl('div', 'mayhen_community_card_author_line');
    const nameEl = partner.profile_url
        ? createEl('a', 'mayhen_community_card_author_name', partner.name || 'Đối tác Mây Hẹn')
        : createEl('span', 'mayhen_community_card_author_name', partner.name || 'Đối tác Mây Hẹn');
    if (partner.profile_url) nameEl.href = partner.profile_url;
    authorLine.appendChild(nameEl);

    if (partner.verified) {
        authorLine.appendChild(createEl('span', 'mayhen_community_verified_badge', '✓ Đối tác'));
    }
    if (card.is_urgent) {
        const urg = createEl('span', 'mayhen_community_badge_urgent');
        urg.append(createEl('span', 'mayhen_community_urgent_dot'), createEl('span', '', 'Cần gấp'));
        authorLine.appendChild(urg);
    } else if (card.is_featured) {
        authorLine.appendChild(createEl('span', 'mayhen_community_badge_featured', 'Nổi bật'));
    }

    const subMeta = createEl('div', 'mayhen_community_card_submeta');
    const timeLink = createEl('a', 'mayhen_community_card_time', card.published_human || 'Mới đăng');
    timeLink.href = card.url || '#';
    subMeta.append(timeLink, createEl('span', '', '·'));

    const locSpan = createEl('span', 'mayhen_community_card_loc', card.location_text || card.province_name || 'Toàn quốc');
    if (card.distance_label) {
        locSpan.appendChild(createEl('span', 'mayhen_community_card_dist', ` • ${card.distance_label}`));
    }
    subMeta.appendChild(locSpan);

    authorMeta.append(authorLine, subMeta);
    authorWrap.append(avatarEl, authorMeta);

    const menuWrap = createEl('div', 'mayhen_community_card_menu_wrap');
    const menuBtn = createEl('button', 'mayhen_community_icon_btn', '•••');
    menuBtn.type = 'button';
    menuBtn.dataset.action = 'toggle-post-menu';
    menuBtn.setAttribute('aria-label', 'Tùy chọn bài viết');

    const menuDrop = createEl('div', 'mayhen_community_dropdown_menu');
    menuDrop.dataset.postMenu = '';
    menuDrop.hidden = true;

    const saveItem = createEl('button', 'mayhen_community_dropdown_item', viewer.saved ? 'Bỏ lưu bài viết' : 'Lưu bài viết');
    saveItem.type = 'button';
    saveItem.dataset.action = 'toggle-save';

    const copyItem = createEl('button', 'mayhen_community_dropdown_item', 'Sao chép liên kết');
    copyItem.type = 'button';
    copyItem.dataset.action = 'copy-link';

    const detailItem = createEl('a', 'mayhen_community_dropdown_item', 'Xem chi tiết');
    detailItem.href = card.url || '#';
    menuDrop.append(saveItem, copyItem, detailItem);

    if (viewer.can_manage) {
        const delItem = createEl('button', 'mayhen_community_dropdown_item mayhen_community_dropdown_danger', 'Xóa bài viết');
        delItem.type = 'button';
        delItem.dataset.action = 'delete-post';
        menuDrop.appendChild(delItem);
    } else {
        const repItem = createEl('button', 'mayhen_community_dropdown_item mayhen_community_dropdown_danger', 'Báo cáo vi phạm');
        repItem.type = 'button';
        repItem.dataset.action = 'open-report';
        menuDrop.appendChild(repItem);
    }

    menuWrap.append(menuBtn, menuDrop);
    head.append(authorWrap, menuWrap);
    article.appendChild(head);

    // Category Pills
    const pills = createEl('div', 'mayhen_community_card_pills');
    const catPill = createEl('a', 'mayhen_community_pill_cat', card.category_label || 'Dịch vụ cưới');
    catPill.href = `/community?category=${encodeURIComponent(card.category || '')}`;
    pills.append(catPill, createEl('span', 'mayhen_community_pill_type', card.post_type_label || 'Tin cộng đồng'));
    article.appendChild(pills);

    // Body
    const body = createEl('div', 'mayhen_community_card_body');
    const h2 = createEl('h2', 'mayhen_community_card_title');
    const titleLink = createEl('a', '', card.title || '');
    titleLink.href = card.url || '#';
    h2.appendChild(titleLink);

    const rawText = String(card.content || '');
    const isLong = rawText.length > 260;
    const textDiv = createEl('div', isLong ? 'mayhen_community_card_text is-clamped' : 'mayhen_community_card_text');
    textDiv.dataset.postText = '';
    rawText.split('\n').forEach((line, idx) => {
        if (idx > 0) textDiv.appendChild(document.createElement('br'));
        textDiv.appendChild(document.createTextNode(line));
    });

    body.append(h2, textDiv);
    if (isLong) {
        const moreBtn = createEl('button', 'mayhen_community_readmore_btn', 'Xem thêm');
        moreBtn.type = 'button';
        moreBtn.dataset.action = 'expand-text';
        body.appendChild(moreBtn);
    }
    article.appendChild(body);

    // Verified Safe External Link Card
    if (card.external_url && String(card.external_url).startsWith('https://')) {
        const wrap = createEl('div', 'mayhen_community_ext_link_wrap');
        const linkA = createEl('a', 'mayhen_community_ext_link_card');
        linkA.href = card.external_url;
        linkA.target = '_blank';
        linkA.rel = 'noopener noreferrer nofollow ugc';
        const ico = createEl('span', 'mayhen_community_ext_link_ico', '↗');
        const txt = createEl('span', 'mayhen_community_ext_link_text');
        txt.append(
            createEl('strong', '', card.external_url_domain || 'Liên kết ngoài'),
            createEl('small', '', String(card.external_url).slice(0, 72))
        );
        linkA.append(ico, txt);
        wrap.appendChild(linkA);
        article.appendChild(wrap);
    }

    // Facts & Direct Contact
    const cleanPhone = card.contact_phone ? String(card.contact_phone).replace(/[^0-9+]/g, '') : '';
    const zaloDigits = card.contact_zalo ? String(card.contact_zalo).replace(/[^0-9]/g, '') : '';
    if (card.budget_label || card.event_date || cleanPhone || zaloDigits) {
        const facts = createEl('div', 'mayhen_community_card_facts');
        const info = createEl('div', 'mayhen_community_card_facts_info');
        if (card.budget_label) {
            const b = createEl('span', 'mayhen_community_fact_chip mayhen_community_fact_budget');
            b.append(document.createTextNode('Ngân sách: '), createEl('strong', '', card.budget_label));
            info.appendChild(b);
        }
        if (card.event_date) {
            const d = createEl('span', 'mayhen_community_fact_chip');
            d.append(document.createTextNode('Ngày lễ: '), createEl('strong', '', card.event_date));
            info.appendChild(d);
        }
        facts.appendChild(info);

        if (cleanPhone || zaloDigits) {
            const btns = createEl('div', 'mayhen_community_card_contact_btns');
            if (cleanPhone) {
                const callA = createEl('a', 'mayhen_community_contact_btn', 'Gọi');
                callA.href = `tel:${cleanPhone}`;
                callA.rel = 'nofollow';
                btns.appendChild(callA);
            }
            if (zaloDigits) {
                const zaloA = createEl('a', 'mayhen_community_contact_btn', 'Zalo');
                zaloA.href = `https://zalo.me/${zaloDigits}`;
                zaloA.target = '_blank';
                zaloA.rel = 'noopener noreferrer nofollow';
                btns.appendChild(zaloA);
            }
            facts.appendChild(btns);
        }
        article.appendChild(facts);
    }

    // Responsive Facebook-Style Multi-Photo Collage Grid (1, 2, 3, 4, 5_rows, 5_cols + +N)
    if (media.length > 0) {
        const useColsLayout = Number(card.id || 0) % 2 === 1;
        const gridClass =
            media.length === 1
                ? 'mayhen_community_media_1'
                : media.length === 2
                  ? 'mayhen_community_media_2'
                  : media.length === 3
                    ? 'mayhen_community_media_3'
                    : media.length === 4
                      ? 'mayhen_community_media_4'
                      : useColsLayout
                        ? 'mayhen_community_media_5_cols'
                        : 'mayhen_community_media_5_rows';
        const visibleLimit = media.length >= 5 ? 5 : media.length;
        const grid = createEl('div', `mayhen_community_media_grid ${gridClass}`);
        grid.dataset.mediaGrid = '';
        grid.dataset.mediaList = JSON.stringify(media);
        grid.dataset.mediaTitle = card.title || '';

        media.slice(0, visibleLimit).forEach((src, idx) => {
            const tile = createEl('button', 'mayhen_community_media_tile');
            tile.type = 'button';
            tile.dataset.action = 'open-lightbox';
            tile.dataset.src = src;
            tile.dataset.index = String(idx);
            tile.setAttribute('aria-label', `Xem ảnh ${idx + 1} / ${media.length}`);
            const img = createEl('img');
            img.src = src;
            img.alt = `${card.title || 'Ảnh'} - ${idx + 1}`;
            img.loading = 'lazy';
            img.decoding = 'async';
            tile.appendChild(img);
            if (idx === 4 && media.length > 5) {
                tile.appendChild(createEl('span', 'mayhen_community_media_more', `+${media.length - 5}`));
            }
            grid.appendChild(tile);
        });
        article.appendChild(grid);
    }

    // Stats Row
    const statsRow = createEl('div', 'mayhen_community_card_stats');
    const statsLeft = createEl('div', 'mayhen_community_stats_left');
    const reactPill = createEl('span', 'mayhen_community_stat_react_pill');
    reactPill.dataset.statReactionsWrap = '';
    reactPill.hidden = !(stats.reactions > 0);
    const reactNum = createEl('span', '', String(stats.reactions || 0));
    reactNum.dataset.statReactions = '';
    reactPill.append(createEl('span', 'mayhen_community_stat_dot_ico', '👍'), reactNum);
    statsLeft.appendChild(reactPill);

    const statsRight = createEl('div', 'mayhen_community_stats_right');
    const cmtStatBtn = createEl('button', 'mayhen_community_stat_link');
    cmtStatBtn.type = 'button';
    cmtStatBtn.dataset.action = 'toggle-comments';
    const cmtNum = createEl('span', '', String(stats.comments || 0));
    cmtNum.dataset.statComments = '';
    cmtStatBtn.append(cmtNum, document.createTextNode(' bình luận'));

    const shareSpan = createEl('span');
    const shareNum = createEl('span', '', String(stats.shares || 0));
    shareNum.dataset.statShares = '';
    shareSpan.append(shareNum, document.createTextNode(' chia sẻ'));

    statsRight.append(cmtStatBtn, createEl('span', '', '·'), shareSpan);
    statsRow.append(statsLeft, statsRight);
    article.appendChild(statsRow);

    // 4-Button Action Bar with Flush Hover Bridge
    const footer = createEl('footer', 'mayhen_community_card_actions');
    const reactSlot = createEl('div', 'mayhen_community_react_slot');
    reactSlot.dataset.reactSlot = '';
    const activeReact = viewer.reaction && REACTION_META[viewer.reaction] ? REACTION_META[viewer.reaction] : null;
    const reactBtn = createEl(
        'button',
        activeReact ? `mayhen_community_action_btn is-reacted is-react-${viewer.reaction}` : 'mayhen_community_action_btn'
    );
    reactBtn.type = 'button';
    reactBtn.dataset.action = 'quick-react';
    reactBtn.dataset.currentReaction = viewer.reaction || '';
    const rIcon = createEl('span', 'mayhen_community_action_icon', activeReact ? activeReact.icon : '👍');
    rIcon.dataset.reactIcon = '';
    const rLabel = createEl('span', '', activeReact ? activeReact.label : 'Thích');
    rLabel.dataset.reactLabel = '';
    reactBtn.append(rIcon, rLabel);

    const bridge = createEl('div', 'mayhen_community_react_tray_bridge');
    const tray = createEl('div', 'mayhen_community_react_tray');
    Object.entries(REACTION_META).forEach(([k, meta]) => {
        const pick = createEl('button', 'mayhen_community_react_pick', meta.icon);
        pick.type = 'button';
        pick.dataset.action = 'pick-react';
        pick.dataset.reaction = k;
        pick.title = meta.label;
        tray.appendChild(pick);
    });
    bridge.appendChild(tray);
    reactSlot.append(reactBtn, bridge);

    const cmtBtn = createEl('button', 'mayhen_community_action_btn', 'Bình luận');
    cmtBtn.type = 'button';
    cmtBtn.dataset.action = 'toggle-comments';

    const shareBtn = createEl('button', 'mayhen_community_action_btn', 'Chia sẻ');
    shareBtn.type = 'button';
    shareBtn.dataset.action = 'open-share';

    const saveBtn = createEl('button', viewer.saved ? 'mayhen_community_action_btn is-saved' : 'mayhen_community_action_btn');
    saveBtn.type = 'button';
    saveBtn.dataset.action = 'toggle-save';
    saveBtn.dataset.currentSaved = viewer.saved ? '1' : '0';
    const saveLbl = createEl('span', '', viewer.saved ? 'Đã lưu' : 'Lưu');
    saveLbl.dataset.saveLabel = '';
    saveBtn.appendChild(saveLbl);

    footer.append(reactSlot, cmtBtn, shareBtn, saveBtn);
    article.appendChild(footer);

    // Inline Comments Box
    const cmtBox = createEl('div', 'mayhen_community_comments_box');
    cmtBox.dataset.commentsBox = '';
    cmtBox.hidden = true;
    const cmtList = createEl('div', 'mayhen_community_comments_list');
    cmtList.dataset.commentsList = '';
    cmtBox.appendChild(cmtList);

    if (cfg.isAuth) {
        const form = createEl('form', 'mayhen_community_comment_form');
        form.dataset.commentForm = '';
        const parentInput = createEl('input');
        parentInput.type = 'hidden';
        parentInput.name = 'parent_id';
        parentInput.value = '';

        const replyingBar = createEl('div', 'mayhen_community_replying_bar');
        replyingBar.dataset.replyingBar = '';
        replyingBar.hidden = true;
        const repStrong = createEl('strong');
        repStrong.dataset.replyingName = '';
        const repCancel = createEl('button', '', '×');
        repCancel.type = 'button';
        repCancel.dataset.action = 'cancel-reply';
        replyingBar.append(createEl('span', '', 'Đang trả lời '), repStrong, repCancel);

        const row = createEl('div', 'mayhen_community_comment_input_row');
        const input = createEl('input', 'mayhen_community_comment_input');
        input.type = 'text';
        input.name = 'body';
        input.placeholder = 'Viết bình luận hỏi lịch, báo giá hoặc nhận show...';
        input.maxLength = 1000;
        input.required = true;
        const sendBtn = createEl('button', 'mayhen_community_comment_send', 'Gửi');
        sendBtn.type = 'submit';

        row.append(input, sendBtn);
        form.append(parentInput, replyingBar, row);
        cmtBox.appendChild(form);
    } else {
        const hint = createEl('div', 'mayhen_community_comment_login_hint');
        const loginA = createEl('a', '', 'Đăng nhập');
        loginA.href = cfg.loginUrl || '/dang-nhap';
        hint.append(loginA, document.createTextNode(' để bình luận và trao đổi trực tiếp.'));
        cmtBox.appendChild(hint);
    }

    article.appendChild(cmtBox);
    return article;
}

/* ============================================================
   MAIN COMMUNITY ENGINE (2s DEBOUNCE + BULLETPROOF HOVER TRAY)
   ============================================================ */
function initCommunityHub(cfg) {
    const debounceMs = Math.max(500, Number(cfg.debounceMs || 2000));
    const pendingReactTimers = new Map(); // uuid -> { timer, desired, card }
    const pendingSaveTimers = new Map(); // uuid -> { timer, desired, card }
    const recentShareCooldown = new Map(); // `${uuid}:${channel}` -> timestamp
    const trayCloseTimers = new WeakMap();

    const state = {
        category: cfg.filters?.category || '',
        province: cfg.filters?.province || '',
        post_type: cfg.filters?.post_type || '',
        sort: cfg.filters?.sort || 'smart',
        q: cfg.filters?.q || '',
        radius: Number(cfg.filters?.radius || 50),
        lat: null,
        lng: null,
        loadedIds: Array.isArray(cfg.initialIds) ? [...cfg.initialIds] : [],
        hasMore: Boolean(cfg.hasMore),
        loading: false,
        shareTarget: null,
    };

    const backdrop = document.querySelector('[data-sheet-backdrop]');
    const feedList = document.querySelector('[data-feed-list]');
    const loadMoreBtn = document.querySelector('[data-action="load-more"]');
    const lightbox = document.querySelector('[data-lightbox]');
    const lightboxImg = document.querySelector('[data-lightbox-img]');
    const lightboxCounter = document.querySelector('[data-lightbox-counter]');
    const lightboxCaption = document.querySelector('[data-lightbox-caption]');
    const lightboxThumbs = document.querySelector('[data-lightbox-thumbs]');
    const lightboxPrevBtn = document.querySelector('[data-action="lightbox-prev"]');
    const lightboxNextBtn = document.querySelector('[data-action="lightbox-next"]');
    const lightboxStage = document.querySelector('[data-lightbox-stage]');

    const maxImages = Math.max(1, Number(cfg.maxImages || 12));
    const composerPhotos = []; // [{ file, url, key }]
    const lbState = { items: [], index: 0, title: '', touchStartX: 0 };

    function renderLightboxFrame() {
        if (!lightbox || !lightboxImg || lbState.items.length === 0) return;
        const total = lbState.items.length;
        const idx = ((lbState.index % total) + total) % total;
        lbState.index = idx;

        lightboxImg.src = lbState.items[idx];
        lightboxImg.alt = lbState.title ? `${lbState.title} — ảnh ${idx + 1}/${total}` : `Ảnh ${idx + 1}/${total}`;

        if (lightboxCounter) lightboxCounter.textContent = `${idx + 1} / ${total}`;
        if (lightboxCaption) lightboxCaption.textContent = lbState.title || '';
        if (lightboxPrevBtn) lightboxPrevBtn.hidden = total <= 1;
        if (lightboxNextBtn) lightboxNextBtn.hidden = total <= 1;

        if (lightboxThumbs) {
            lightboxThumbs.hidden = total <= 1;
            lightboxThumbs.querySelectorAll('.mayhen_community_lightbox_thumb').forEach((btn, i) => {
                btn.classList.toggle('is-active', i === idx);
                if (i === idx) {
                    btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                }
            });
        }
    }

    function openLightbox(items, startIndex = 0, title = '') {
        if (!lightbox || !lightboxImg || !Array.isArray(items) || items.length === 0) return;
        lbState.items = items;
        lbState.index = Math.max(0, Math.min(items.length - 1, Number(startIndex) || 0));
        lbState.title = title || '';

        if (lightboxThumbs) {
            lightboxThumbs.textContent = '';
            items.forEach((src, i) => {
                const btn = createEl('button', 'mayhen_community_lightbox_thumb');
                btn.type = 'button';
                btn.dataset.action = 'lightbox-jump';
                btn.dataset.index = String(i);
                btn.setAttribute('aria-label', `Chuyển sang ảnh ${i + 1}`);
                const img = createEl('img');
                img.src = src;
                img.alt = '';
                img.loading = 'lazy';
                btn.appendChild(img);
                lightboxThumbs.appendChild(btn);
            });
        }

        lightbox.hidden = false;
        document.body.style.overflow = 'hidden';
        renderLightboxFrame();
    }

    function closeLightbox() {
        if (!lightbox || lightbox.hidden) return;
        lightbox.hidden = true;
        if (!document.querySelector('[data-sheet-panel]:not([hidden])')) {
            document.body.style.overflow = '';
        }
    }

    function stepLightbox(delta) {
        if (!lightbox || lightbox.hidden || lbState.items.length <= 1) return;
        lbState.index += delta;
        renderLightboxFrame();
    }

    if (lightboxStage) {
        lightboxStage.addEventListener(
            'touchstart',
            (e) => {
                if (e.touches && e.touches[0]) lbState.touchStartX = e.touches[0].clientX;
            },
            { passive: true }
        );
        lightboxStage.addEventListener(
            'touchend',
            (e) => {
                if (!e.changedTouches || !e.changedTouches[0]) return;
                const dx = e.changedTouches[0].clientX - lbState.touchStartX;
                if (Math.abs(dx) > 45) {
                    stepLightbox(dx < 0 ? 1 : -1);
                }
            },
            { passive: true }
        );
    }

    function openSheet(name) {
        closeSheets();
        const panel = document.querySelector(`[data-sheet-panel="${name}"]`);
        if (!panel) return;
        if (backdrop) backdrop.hidden = false;
        panel.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeSheets() {
        document.querySelectorAll('[data-sheet-panel]').forEach((p) => {
            p.hidden = true;
        });
        if (backdrop) backdrop.hidden = true;
        document.body.style.overflow = '';
    }

    function closeAllDropdowns() {
        document.querySelectorAll('[data-post-menu], [data-user-menu]').forEach((m) => {
            m.hidden = true;
        });
    }

    function updateLocationLabels(name) {
        document.querySelectorAll('[data-active-location-label]').forEach((el) => {
            el.textContent = name || 'Toàn quốc';
        });
    }

    function syncFilterUi() {
        document.querySelectorAll('[data-action="filter-category"]').forEach((btn) => {
            btn.classList.toggle('is-active', (btn.dataset.category || '') === state.category);
        });
        document.querySelectorAll('[data-action="filter-sort"], [data-action="pick-mobile-sort"]').forEach((btn) => {
            btn.classList.toggle('is-active', (btn.dataset.sort || 'smart') === state.sort);
        });
        document.querySelectorAll('[data-action="pick-province"]').forEach((btn) => {
            btn.classList.toggle('is-active', (btn.dataset.province || '') === state.province);
        });
        document.querySelectorAll('[data-action="pick-radius"]').forEach((btn) => {
            btn.classList.toggle('is-active', Number(btn.dataset.radius || 50) === state.radius);
        });

        const afWrap = document.querySelector('[data-active-filters]');
        const afList = document.querySelector('[data-active-filters-list]');
        if (!afWrap || !afList) return;
        afList.textContent = '';

        const chips = [];
        if (state.category) chips.push(`Danh mục: ${state.category}`);
        if (state.province) chips.push(`Khu vực: ${state.province}`);
        if (state.post_type) chips.push(`Loại: ${state.post_type}`);
        if (state.q) chips.push(`Tìm: "${state.q}"`);
        if (state.sort && state.sort !== 'smart') chips.push(`Sắp xếp: ${state.sort}`);

        afWrap.hidden = chips.length === 0;
        chips.forEach((label) => {
            afList.appendChild(createEl('span', 'mayhen_community_af_chip', label));
        });
    }

    // Bulletproof Reaction Hover Tray using delegated mouseover / mouseout with 260ms grace timer
    document.addEventListener('mouseover', (event) => {
        const slot = event.target.closest('[data-react-slot]');
        if (!slot) return;
        const t = trayCloseTimers.get(slot);
        if (t) {
            clearTimeout(t);
            trayCloseTimers.delete(slot);
        }
        slot.classList.add('is-tray-open');
    });

    document.addEventListener('mouseout', (event) => {
        const slot = event.target.closest('[data-react-slot]');
        if (!slot) return;
        const related = event.relatedTarget;
        if (related && slot.contains(related)) return;
        const prev = trayCloseTimers.get(slot);
        if (prev) clearTimeout(prev);
        const timer = setTimeout(() => {
            slot.classList.remove('is-tray-open');
            trayCloseTimers.delete(slot);
        }, 260);
        trayCloseTimers.set(slot, timer);
    });

    // Apply optimistic UI immediately for Reactions (0ms) + trailing 2s DB sync
    function applyReactionUi(card, nextReaction) {
        const btn = card.querySelector('[data-action="quick-react"]');
        const iconEl = card.querySelector('[data-react-icon]');
        const labelEl = card.querySelector('[data-react-label]');
        const statWrap = card.querySelector('[data-stat-reactions-wrap]');
        const statNum = card.querySelector('[data-stat-reactions]');

        const synced = card.dataset.syncedReaction || '';
        const baseCount = Number(card.dataset.baseReactions || 0);
        const hadSynced = synced !== '';
        const hasNext = Boolean(nextReaction);
        const optimisticCount = Math.max(0, baseCount + (hasNext ? 1 : 0) - (hadSynced ? 1 : 0));

        if (btn) {
            btn.dataset.currentReaction = nextReaction || '';
            btn.className = nextReaction
                ? `mayhen_community_action_btn is-reacted is-react-${nextReaction}`
                : 'mayhen_community_action_btn';
        }
        if (iconEl) {
            iconEl.textContent = nextReaction && REACTION_META[nextReaction] ? REACTION_META[nextReaction].icon : '👍';
        }
        if (labelEl) {
            labelEl.textContent = nextReaction && REACTION_META[nextReaction] ? REACTION_META[nextReaction].label : 'Thích';
        }
        if (statNum) statNum.textContent = String(optimisticCount);
        if (statWrap) statWrap.hidden = optimisticCount <= 0;
    }

    function scheduleReactionSync(card, nextReaction) {
        if (!cfg.isAuth) {
            window.location.href = cfg.loginUrl;
            return;
        }
        const uuid = card.dataset.postUuid;
        applyReactionUi(card, nextReaction);

        const existing = pendingReactTimers.get(uuid);
        if (existing) clearTimeout(existing.timer);

        const timer = setTimeout(async () => {
            pendingReactTimers.delete(uuid);
            const synced = card.dataset.syncedReaction || '';
            const desiredStr = nextReaction || '';
            // Nếu spam Like -> Unlike quay lại trạng thái gốc -> 0 HTTP, 0 DB write!
            if (desiredStr === synced) return;

            const { ok, data } = await apiRequest(`${cfg.basePostUrl}/${uuid}/react`, {
                method: 'POST',
                body: JSON.stringify({ desired_reaction: nextReaction || null }),
            });

            if (ok && data.success) {
                card.dataset.syncedReaction = data.reaction || '';
                card.dataset.baseReactions = String(data.reactions_count ?? 0);
                applyReactionUi(card, data.reaction || null);
            } else if (!ok && data.message) {
                showToast(data.message);
                applyReactionUi(card, card.dataset.syncedReaction || null);
            }
        }, debounceMs);

        pendingReactTimers.set(uuid, { timer, desired: nextReaction || null, card });
    }

    // Apply optimistic UI immediately for Save (0ms) + trailing 2s DB sync
    function applySaveUi(card, isSaved) {
        const saveBtn = card.querySelector('.mayhen_community_card_actions [data-action="toggle-save"]');
        const saveLbl = card.querySelector('[data-save-label]');
        if (saveBtn) {
            saveBtn.dataset.currentSaved = isSaved ? '1' : '0';
            saveBtn.classList.toggle('is-saved', isSaved);
            saveBtn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
        }
        if (saveLbl) saveLbl.textContent = isSaved ? 'Đã lưu' : 'Lưu';
    }

    function scheduleSaveSync(card) {
        if (!cfg.isAuth) {
            window.location.href = cfg.loginUrl;
            return;
        }
        const uuid = card.dataset.postUuid;
        const saveBtn = card.querySelector('.mayhen_community_card_actions [data-action="toggle-save"]');
        const curSaved = saveBtn ? saveBtn.dataset.currentSaved === '1' : card.dataset.syncedSaved === '1';
        const nextSaved = !curSaved;
        applySaveUi(card, nextSaved);

        const existing = pendingSaveTimers.get(uuid);
        if (existing) clearTimeout(existing.timer);

        const timer = setTimeout(async () => {
            pendingSaveTimers.delete(uuid);
            const synced = card.dataset.syncedSaved === '1';
            if (nextSaved === synced) return;

            const { ok, data } = await apiRequest(`${cfg.basePostUrl}/${uuid}/save`, {
                method: 'POST',
                body: JSON.stringify({ desired_saved: nextSaved }),
            });

            if (ok && data.success) {
                card.dataset.syncedSaved = data.saved ? '1' : '0';
                applySaveUi(card, Boolean(data.saved));
                showToast(data.saved ? 'Đã lưu bài viết.' : 'Đã bỏ lưu bài viết.');
            } else if (!ok && data.message) {
                showToast(data.message);
                applySaveUi(card, synced);
            }
        }, debounceMs);

        pendingSaveTimers.set(uuid, { timer, desired: nextSaved, card });
    }

    // Flush net changes if user leaves page before 2s expires
    window.addEventListener('pagehide', () => {
        pendingReactTimers.forEach((entry, uuid) => {
            clearTimeout(entry.timer);
            const synced = entry.card.dataset.syncedReaction || '';
            if ((entry.desired || '') === synced) return;
            fetch(`${cfg.basePostUrl}/${uuid}/react`, {
                method: 'POST',
                keepalive: true,
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ desired_reaction: entry.desired }),
            }).catch(() => {});
        });
        pendingSaveTimers.forEach((entry, uuid) => {
            clearTimeout(entry.timer);
            const synced = entry.card.dataset.syncedSaved === '1';
            if (entry.desired === synced) return;
            fetch(`${cfg.basePostUrl}/${uuid}/save`, {
                method: 'POST',
                keepalive: true,
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ desired_saved: entry.desired }),
            }).catch(() => {});
        });
    });

    async function fetchFeed(append = false) {
        if (!feedList || state.loading) return;
        state.loading = true;
        if (loadMoreBtn) {
            loadMoreBtn.disabled = true;
            loadMoreBtn.textContent = 'Đang tải tin...';
        }

        const params = new URLSearchParams();
        if (state.category) params.set('category', state.category);
        if (state.province) params.set('province', state.province);
        if (state.post_type) params.set('post_type', state.post_type);
        if (state.sort) params.set('sort', state.sort);
        if (state.q) params.set('q', state.q);
        if (state.radius) params.set('radius', String(state.radius));
        if (state.lat !== null && state.lng !== null) {
            params.set('lat', String(state.lat));
            params.set('lng', String(state.lng));
        }
        if (append && state.loadedIds.length > 0) {
            params.set('exclude', state.loadedIds.join(','));
        }

        const { ok, data } = await apiRequest(`${cfg.feedUrl}?${params.toString()}`, { method: 'GET' });
        state.loading = false;

        if (!ok || !data.success) {
            showToast('Không thể tải bảng tin lúc này.');
            if (loadMoreBtn) {
                loadMoreBtn.disabled = false;
                loadMoreBtn.textContent = 'Xem thêm tin mới';
            }
            return;
        }

        if (!append) {
            feedList.textContent = '';
            state.loadedIds = [];
        }

        const posts = Array.isArray(data.posts) ? data.posts : [];
        if (posts.length === 0 && !append) {
            const empty = createEl('div', 'mayhen_community_empty_state');
            empty.append(
                createEl('h2', 'mayhen_community_empty_title', 'Chưa có tin phù hợp bộ lọc này'),
                createEl('p', 'mayhen_community_empty_sub', 'Hãy thử mở rộng phạm vi toàn quốc hoặc xóa bớt bộ lọc.')
            );
            const resetBtn = createEl('button', 'mayhen_community_ghost_btn', 'Xem toàn quốc');
            resetBtn.type = 'button';
            resetBtn.dataset.action = 'reset-filters';
            empty.appendChild(resetBtn);
            feedList.appendChild(empty);
        } else {
            posts.forEach((p) => {
                state.loadedIds.push(p.id);
                feedList.appendChild(buildPostCardNode(p, cfg));
            });
        }

        state.hasMore = Boolean(data.has_more);
        if (data.active_location?.province_name) {
            updateLocationLabels(data.active_location.province_name);
        }

        if (loadMoreBtn) {
            loadMoreBtn.disabled = false;
            loadMoreBtn.textContent = 'Xem thêm tin mới';
            loadMoreBtn.hidden = !state.hasMore;
        }

        syncFilterUi();
    }

    async function loadCommentsForCard(card) {
        const box = card.querySelector('[data-comments-box]');
        const list = card.querySelector('[data-comments-list]');
        if (!box || !list) return;
        const uuid = card.dataset.postUuid;
        list.textContent = 'Đang tải bình luận...';

        const { ok, data } = await apiRequest(`${cfg.basePostUrl}/${uuid}/comments`, { method: 'GET' });
        list.textContent = '';
        if (!ok || !data.success) {
            list.appendChild(createEl('p', 'mayhen_community_rail_muted', 'Không tải được bình luận.'));
            return;
        }

        const comments = Array.isArray(data.comments) ? data.comments : [];
        if (comments.length === 0) {
            list.appendChild(createEl('p', 'mayhen_community_rail_muted', 'Chưa có bình luận nào. Hãy là người đầu tiên trao đổi!'));
        } else {
            comments.forEach((c) => list.appendChild(buildCommentNode(c)));
        }
        box.dataset.loaded = '1';
    }

    async function handleShare(channel) {
        if (!state.shareTarget) return;
        const { card, uuid, url, title } = state.shareTarget;
        const fullUrl = url.startsWith('http') ? url : `${window.location.origin}${url}`;

        if (channel === 'copy_link') {
            try {
                await navigator.clipboard.writeText(fullUrl);
                showToast('Đã sao chép liên kết bài viết!');
            } catch {
                showToast(fullUrl);
            }
        } else if (channel === 'facebook') {
            window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(fullUrl)}`, '_blank', 'noopener');
        } else if (channel === 'zalo') {
            window.open(`https://zalo.me/share?url=${encodeURIComponent(fullUrl)}`, '_blank', 'noopener');
        } else if (channel === 'native' && navigator.share) {
            try {
                await navigator.share({ title, url: fullUrl });
            } catch {
                return;
            }
        } else {
            try {
                await navigator.clipboard.writeText(fullUrl);
                showToast('Đã sao chép liên kết!');
            } catch {
                // ignore
            }
        }

        closeSheets();

        // Client cooldown 60s chống spam HTTP share lặp trên cùng bài & kênh
        const cdKey = `${uuid}:${channel}`;
        const nowTs = Date.now();
        if (nowTs - (recentShareCooldown.get(cdKey) || 0) < 60000) {
            return;
        }
        recentShareCooldown.set(cdKey, nowTs);

        const { ok, data } = await apiRequest(`${cfg.basePostUrl}/${uuid}/share`, {
            method: 'POST',
            body: JSON.stringify({ channel }),
        });
        if (ok && data.success && card) {
            const shareNum = card.querySelector('[data-stat-shares]');
            if (shareNum) shareNum.textContent = String(data.shares_count ?? 0);
        }
    }

    async function saveViewerLocation(payload) {
        const { ok, data } = await apiRequest(cfg.locationUrl, {
            method: 'POST',
            body: JSON.stringify(payload),
        });
        if (ok && data.success && data.location) {
            updateLocationLabels(data.location.province_name);
        }
    }

    async function startPartnerSubscription() {
        if (!cfg.isAuth) {
            window.location.href = cfg.loginUrl;
            return;
        }
        showToast('Đang tạo mã VietQR Gói Đối tác 299.000đ/tháng...');
        const { ok, data } = await apiRequest(cfg.partnerSubscribeUrl, { method: 'POST' });
        if (ok && data.checkout_url) {
            window.location.href = data.checkout_url;
        } else {
            showToast(data.message || 'Không thể khởi tạo phiên thanh toán lúc này.');
        }
    }

    // Graceful Favicon Fallback -> Burgundy M emblem (không dùng inline onerror trong Blade)
    const brandFaviconImg = document.querySelector('[data-brand-favicon]');
    if (brandFaviconImg) {
        const applyFallbackM = () => {
            const mark = brandFaviconImg.closest('[data-brand-mark]');
            if (!mark) return;
            mark.classList.remove('mayhen_community_brand_mark_img');
            mark.textContent = 'M';
        };
        brandFaviconImg.addEventListener('error', applyFallbackM);
        if (brandFaviconImg.complete && brandFaviconImg.naturalWidth === 0) {
            applyFallbackM();
        }
    }

    // Live Avatar Preview trên trang Cài đặt (/community/cai-dat)
    const settingsAvatarInput = document.getElementById('cmSetAvatar');
    const settingsAvatarPreview = document.querySelector('[data-settings-avatar-preview]');
    if (settingsAvatarInput && settingsAvatarPreview) {
        settingsAvatarInput.addEventListener('change', () => {
            const file = settingsAvatarInput.files?.[0];
            if (!file || !file.type.startsWith('image/')) return;
            settingsAvatarPreview.textContent = '';
            const img = createEl('img');
            img.src = URL.createObjectURL(file);
            img.alt = 'Ảnh đại diện mới';
            settingsAvatarPreview.appendChild(img);
        });
    }

    // Smart Location Onboarding Prompt (Hỏi 1 lần dùng cả đời • Sang máy mới hỏi lại • Cài đặt luôn ưu tiên)
    function maybeTriggerLocationPrompt() {
        const lp = cfg.locationPrompt;
        if (!lp || !lp.shouldPrompt) return;
        if (sessionStorage.getItem('mh_cm_loc_dismissed') === '1') return;

        const panel = document.querySelector('[data-sheet-panel="location-prompt"]');
        if (!panel) return;

        const titleEl = panel.querySelector('[data-loc-prompt-title]');
        const descEl = panel.querySelector('[data-loc-prompt-desc]');
        const gpsLbl = panel.querySelector('[data-loc-prompt-gps-label]');
        const keepBtn = panel.querySelector('[data-loc-prompt-keep]');

        if (lp.reason === 'new_device') {
            const savedName = lp.savedProvinceName || 'khu vực cũ';
            if (titleEl) titleEl.textContent = 'Cập nhật vị trí cho thiết bị mới';
            if (descEl) {
                descEl.textContent = `Tài khoản của bạn đang lưu khu vực ${savedName}. Bạn có muốn cập nhật theo vị trí hiện tại trên thiết bị này để ưu tiên tin cưới hỏi gần hơn không?`;
            }
            if (gpsLbl) gpsLbl.textContent = 'Cập nhật theo vị trí mới (GPS)';
            if (keepBtn) {
                keepBtn.textContent = `Giữ nguyên ${savedName}`;
                keepBtn.hidden = false;
            }
        }

        setTimeout(() => {
            if (!document.querySelector('[data-sheet-panel]:not([hidden])')) {
                openSheet('location-prompt');
            }
        }, 450);
    }

    async function requestGpsAndSave({ forSettingsForm = false } = {}) {
        if (!window.isSecureContext) {
            showToast('Định vị GPS chỉ hoạt động trên HTTPS hoặc localhost. Bạn hãy chọn trực tiếp Tỉnh/Thành phố.');
            if (!forSettingsForm) openSheet('location');
            return;
        }
        if (!navigator.geolocation) {
            showToast('Trình duyệt không hỗ trợ định vị GPS. Bạn hãy chọn trực tiếp Tỉnh/Thành phố.');
            if (!forSettingsForm) openSheet('location');
            return;
        }
        showToast('Đang xác định vị trí của bạn...');
        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                const lat = Number(pos.coords.latitude.toFixed(6));
                const lng = Number(pos.coords.longitude.toFixed(6));

                if (forSettingsForm) {
                    const latIn = document.querySelector('[data-settings-lat]');
                    const lngIn = document.querySelector('[data-settings-lng]');
                    const provSel = document.querySelector('[data-settings-province]');
                    if (latIn) latIn.value = String(lat);
                    if (lngIn) lngIn.value = String(lng);

                    const { ok, data } = await apiRequest(cfg.locationUrl, {
                        method: 'POST',
                        body: JSON.stringify({ latitude: lat, longitude: lng, radius_km: state.radius, source: 'gps', persist: false }),
                    });
                    if (ok && data.location?.province_code && provSel) {
                        provSel.value = data.location.province_code;
                    }
                    showToast(`Đã xác định khu vực ${data.location?.province_name || 'gần bạn'} — nhấn Lưu cài đặt để cố định!`);
                    return;
                }

                state.lat = lat;
                state.lng = lng;
                state.province = '';
                state.sort = 'nearby';
                sessionStorage.setItem('mh_cm_loc_dismissed', '1');
                await saveViewerLocation({
                    latitude: lat,
                    longitude: lng,
                    radius_km: state.radius,
                    source: 'gps',
                    persist: true,
                });
                closeSheets();
                await fetchFeed(false);
                showToast('Đã lưu vị trí và ưu tiên tin cưới hỏi gần bạn nhất!');
            },
            (err) => {
                let msg = 'Không thể lấy vị trí lúc này. Bạn có thể chọn trực tiếp Tỉnh/Thành phố.';
                if (err && err.code === 1) {
                    msg = 'Trình duyệt đang chặn quyền vị trí. Hãy bấm biểu tượng ổ khóa trên thanh địa chỉ để cho phép hoặc chọn Tỉnh/Thành phố.';
                } else if (err && err.code === 2) {
                    msg = 'Thiết bị chưa xác định được tọa độ (kiểm tra mục Vị trí trong cài đặt máy) hoặc chọn Tỉnh/Thành phố.';
                } else if (err && err.code === 3) {
                    msg = 'Lấy vị trí quá thời gian chờ. Vui lòng thử lại hoặc chọn Tỉnh/Thành phố.';
                }
                showToast(msg);
                if (!forSettingsForm) {
                    openSheet('location');
                }
            },
            { enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 }
        );
    }

    // Province Search inside Location Sheet
    const provSearch = document.querySelector('[data-province-search]');
    if (provSearch) {
        provSearch.addEventListener('input', () => {
            const q = provSearch.value.trim().toLowerCase();
            document.querySelectorAll('[data-province-list] [data-search-name]').forEach((btn) => {
                const hay = btn.getAttribute('data-search-name') || '';
                btn.hidden = q !== '' && !hay.includes(q);
            });
        });
    }

    // Composer 10k vs 20k Toggle (tự hiện/ẩn ô nhập link web & đổi giá)
    document.addEventListener('change', (event) => {
        const pkgRadio = event.target.closest('[data-package-radio]');
        if (pkgRadio) {
            const is20k = pkgRadio.value === 'single_20k';
            const urlWrap = document.querySelector('[data-external-url-wrap]');
            const feeLbl = document.querySelector('[data-single-fee-label]');
            if (urlWrap) urlWrap.hidden = !is20k;
            if (!is20k) {
                const urlInput = document.getElementById('cmExternalUrl');
                if (urlInput) urlInput.value = '';
            }
            if (feeLbl) feeLbl.textContent = is20k ? '20.000đ' : '10.000đ';
            return;
        }

        const typeSelect = event.target.closest('[data-action="filter-type"]');
        if (typeSelect) {
            state.post_type = typeSelect.value || '';
            fetchFeed(false);
        }
    });

    // Interactive Facebook-Style Multi-Photo Composer Uploader (Append, Drag-Drop, Paste, Live Collage)
    const composerFiles = document.querySelector('[data-composer-files]');
    const composerDropzone = document.querySelector('[data-composer-dropzone]');
    const composerCollageWrap = document.querySelector('[data-composer-collage-wrap]');
    const composerCollage = document.querySelector('[data-composer-collage]');
    const composerThumbs = document.querySelector('[data-composer-thumbs]');
    const composerCountEl = document.querySelector('[data-composer-photo-count]');
    const composerClearBtn = document.querySelector('[data-composer-clear-btn]');

    function renderComposerPhotos() {
        const total = composerPhotos.length;
        if (composerCountEl) composerCountEl.textContent = `${total} / ${maxImages} ảnh`;
        if (composerClearBtn) composerClearBtn.hidden = total === 0;
        if (!composerCollageWrap || !composerCollage || !composerThumbs) return;

        composerCollageWrap.hidden = total === 0;
        if (composerDropzone) composerDropzone.hidden = total >= maxImages;
        composerCollage.textContent = '';
        composerThumbs.textContent = '';
        if (total === 0) return;

        // Live Facebook-style collage preview
        const gridClass =
            total === 1
                ? 'mayhen_community_media_1'
                : total === 2
                  ? 'mayhen_community_media_2'
                  : total === 3
                    ? 'mayhen_community_media_3'
                    : total === 4
                      ? 'mayhen_community_media_4'
                      : 'mayhen_community_media_5_rows';
        composerCollage.className = `mayhen_community_media_grid ${gridClass}`;

        const visibleLimit = total >= 5 ? 5 : total;
        composerPhotos.slice(0, visibleLimit).forEach((item, idx) => {
            const tile = createEl('div', 'mayhen_community_media_tile');
            const img = createEl('img');
            img.src = item.url;
            img.alt = item.file.name || `Ảnh ${idx + 1}`;
            tile.appendChild(img);
            if (idx === 4 && total > 5) {
                tile.appendChild(createEl('span', 'mayhen_community_media_more', `+${total - 5}`));
            }
            composerCollage.appendChild(tile);
        });

        // Removable thumbnail filmstrip + quick Add tile
        composerPhotos.forEach((item, idx) => {
            const chip = createEl('div', 'mayhen_community_thumb_chip');
            const img = createEl('img');
            img.src = item.url;
            img.alt = item.file.name || `Ảnh ${idx + 1}`;
            const rmBtn = createEl('button', 'mayhen_community_thumb_remove', '×');
            rmBtn.type = 'button';
            rmBtn.dataset.action = 'remove-composer-photo';
            rmBtn.dataset.index = String(idx);
            rmBtn.setAttribute('aria-label', `Xóa ảnh ${idx + 1}`);
            chip.append(img, rmBtn);
            composerThumbs.appendChild(chip);
        });

        if (total < maxImages) {
            const addBtn = createEl('button', 'mayhen_community_thumb_add', '+');
            addBtn.type = 'button';
            addBtn.dataset.action = 'trigger-composer-files';
            addBtn.title = 'Thêm ảnh khác';
            addBtn.setAttribute('aria-label', 'Thêm ảnh khác');
            composerThumbs.appendChild(addBtn);
        }
    }

    function addComposerFiles(fileList) {
        const incoming = Array.from(fileList || []);
        let skippedType = 0;
        let skippedSize = 0;
        let hitLimit = false;

        incoming.forEach((file) => {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                skippedType++;
                return;
            }
            if (file.size > 6 * 1024 * 1024) {
                skippedSize++;
                return;
            }
            if (composerPhotos.length >= maxImages) {
                hitLimit = true;
                return;
            }
            const key = `${file.name}:${file.size}:${file.lastModified}`;
            if (composerPhotos.some((p) => p.key === key)) return;
            composerPhotos.push({ file, url: URL.createObjectURL(file), key });
        });

        if (composerFiles) composerFiles.value = '';
        renderComposerPhotos();

        if (hitLimit) {
            showToast(`Tối đa ${maxImages} ảnh cho mỗi bài viết.`);
        } else if (skippedSize > 0) {
            showToast('Một số ảnh vượt quá 6MB đã được bỏ qua.');
        } else if (skippedType > 0) {
            showToast('Chỉ hỗ trợ định dạng ảnh JPG, PNG, WebP.');
        }
    }

    if (composerFiles) {
        composerFiles.addEventListener('change', () => {
            addComposerFiles(composerFiles.files);
        });
    }

    if (composerDropzone && composerFiles) {
        composerDropzone.addEventListener('click', () => composerFiles.click());
        composerDropzone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                composerFiles.click();
            }
        });
        ['dragenter', 'dragover'].forEach((evName) => {
            composerDropzone.addEventListener(evName, (e) => {
                e.preventDefault();
                composerDropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evName) => {
            composerDropzone.addEventListener(evName, (e) => {
                e.preventDefault();
                composerDropzone.classList.remove('is-dragover');
            });
        });
        composerDropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) {
                addComposerFiles(e.dataTransfer.files);
            }
        });
    }

    // Paste ảnh trực tiếp (Ctrl+V) khi đang mở khung soạn bài
    document.addEventListener('paste', (event) => {
        const composerSheet = document.querySelector('[data-sheet-panel="composer"]');
        if (!composerSheet || composerSheet.hidden) return;
        const items = Array.from(event.clipboardData?.items || []);
        const imageFiles = items
            .filter((it) => it.kind === 'file' && it.type.startsWith('image/'))
            .map((it) => it.getAsFile())
            .filter(Boolean);
        if (imageFiles.length > 0) {
            addComposerFiles(imageFiles);
            showToast(`Đã dán ${imageFiles.length} ảnh vào bài viết.`);
        }
    });

    // Global Click Delegation
    document.addEventListener('click', async (event) => {
        const target = event.target;

        if (!target.closest('.mayhen_community_card_menu_wrap') && !target.closest('.mayhen_community_user_menu_wrap')) {
            closeAllDropdowns();
        }

        if (target.closest('[data-action="toggle-user-menu"]')) {
            const menu = document.querySelector('[data-user-menu]');
            if (menu) menu.hidden = !menu.hidden;
            return;
        }

        if (target.closest('[data-action="subscribe-partner"]')) {
            closeAllDropdowns();
            closeSheets();
            await startPartnerSubscription();
            return;
        }

        if (target === backdrop || target.closest('[data-action="close-sheets"]')) {
            closeSheets();
            return;
        }

        if (target.closest('[data-action="close-lightbox"]') || target === lightbox || target === lightboxStage) {
            closeLightbox();
            return;
        }

        if (target.closest('[data-action="lightbox-prev"]')) {
            stepLightbox(-1);
            return;
        }

        if (target.closest('[data-action="lightbox-next"]')) {
            stepLightbox(1);
            return;
        }

        const lbJump = target.closest('[data-action="lightbox-jump"]');
        if (lbJump) {
            lbState.index = Number(lbJump.dataset.index || 0);
            renderLightboxFrame();
            return;
        }

        if (target.closest('[data-action="trigger-composer-files"]')) {
            if (composerFiles) composerFiles.click();
            return;
        }

        const rmPhotoBtn = target.closest('[data-action="remove-composer-photo"]');
        if (rmPhotoBtn) {
            const idx = Number(rmPhotoBtn.dataset.index);
            if (!Number.isNaN(idx) && composerPhotos[idx]) {
                URL.revokeObjectURL(composerPhotos[idx].url);
                composerPhotos.splice(idx, 1);
                renderComposerPhotos();
            }
            return;
        }

        if (target.closest('[data-action="clear-composer-photos"]')) {
            composerPhotos.forEach((p) => URL.revokeObjectURL(p.url));
            composerPhotos.length = 0;
            renderComposerPhotos();
            return;
        }

        if (target.closest('[data-action="open-composer-photos"]')) {
            if (!cfg.isAuth) {
                window.location.href = cfg.loginUrl;
                return;
            }
            openSheet('composer');
            if (composerFiles) {
                setTimeout(() => composerFiles.click(), 80);
            }
            return;
        }

        const openSheetBtn = target.closest('[data-action="open-sheet"]');
        if (openSheetBtn) {
            openSheet(openSheetBtn.dataset.sheet);
            return;
        }

        const presetBtn = target.closest('[data-action="open-composer-preset"]');
        if (presetBtn) {
            if (!cfg.isAuth) {
                window.location.href = cfg.loginUrl;
                return;
            }
            openSheet('composer');
            const catEl = document.getElementById('cmCat');
            const typeEl = document.getElementById('cmType');
            if (catEl && presetBtn.dataset.presetCat) catEl.value = presetBtn.dataset.presetCat;
            if (typeEl && presetBtn.dataset.presetType) typeEl.value = presetBtn.dataset.presetType;
            return;
        }

        const catBtn = target.closest('[data-action="filter-category"]');
        if (catBtn) {
            state.category = catBtn.dataset.category || '';
            await fetchFeed(false);
            return;
        }

        const sortBtn = target.closest('[data-action="filter-sort"]');
        if (sortBtn) {
            state.sort = sortBtn.dataset.sort || 'smart';
            await fetchFeed(false);
            return;
        }

        const mobileSortBtn = target.closest('[data-action="pick-mobile-sort"]');
        if (mobileSortBtn) {
            state.sort = mobileSortBtn.dataset.sort || 'smart';
            syncFilterUi();
            return;
        }

        if (target.closest('[data-action="dismiss-location-prompt"]')) {
            sessionStorage.setItem('mh_cm_loc_dismissed', '1');
            closeSheets();
            return;
        }

        if (target.closest('[data-action="prompt-use-gps"]')) {
            await requestGpsAndSave({ forSettingsForm: false });
            return;
        }

        if (target.closest('[data-action="prompt-pick-manual"]')) {
            sessionStorage.setItem('mh_cm_loc_dismissed', '1');
            openSheet('location');
            return;
        }

        if (target.closest('[data-action="prompt-keep-current"]')) {
            sessionStorage.setItem('mh_cm_loc_dismissed', '1');
            await saveViewerLocation({ source: 'keep_current' });
            closeSheets();
            showToast('Đã giữ nguyên khu vực ưu tiên cho thiết bị này.');
            return;
        }

        if (target.closest('[data-action="settings-use-gps"]')) {
            await requestGpsAndSave({ forSettingsForm: true });
            return;
        }

        const provBtn = target.closest('[data-action="pick-province"]');
        if (provBtn) {
            state.province = provBtn.dataset.province || '';
            state.lat = null;
            state.lng = null;
            sessionStorage.setItem('mh_cm_loc_dismissed', '1');
            await saveViewerLocation(
                state.province
                    ? { province_code: state.province, radius_km: state.radius, source: 'manual', persist: true }
                    : { clear: true }
            );
            closeSheets();
            await fetchFeed(false);
            return;
        }

        const radBtn = target.closest('[data-action="pick-radius"]');
        if (radBtn) {
            state.radius = Number(radBtn.dataset.radius || 50);
            syncFilterUi();
            await saveViewerLocation({
                province_code: state.province || null,
                latitude: state.lat,
                longitude: state.lng,
                radius_km: state.radius,
                source: 'manual',
                persist: true,
            });
            return;
        }

        if (target.closest('[data-action="use-gps"]')) {
            await requestGpsAndSave({ forSettingsForm: false });
            return;
        }

        if (target.closest('[data-action="reset-filters"]')) {
            state.category = '';
            state.province = '';
            state.post_type = '';
            state.sort = 'smart';
            state.q = '';
            state.lat = null;
            state.lng = null;
            document.querySelectorAll('input[name="q"]').forEach((i) => {
                i.value = '';
            });
            document.querySelectorAll('[data-action="filter-type"], #cmMobileType').forEach((s) => {
                s.value = '';
            });
            await saveViewerLocation({ clear: true });
            closeSheets();
            await fetchFeed(false);
            return;
        }

        if (target.closest('[data-action="load-more"]')) {
            await fetchFeed(true);
            return;
        }

        const doShare = target.closest('[data-action="do-share"]');
        if (doShare) {
            await handleShare(doShare.dataset.channel || 'copy_link');
            return;
        }

        // Card-scoped interactions
        const card = target.closest('[data-post-card]');
        if (!card) return;

        if (target.closest('[data-action="toggle-post-menu"]')) {
            const menu = card.querySelector('[data-post-menu]');
            const wasHidden = menu ? menu.hidden : true;
            closeAllDropdowns();
            if (menu) menu.hidden = !wasHidden;
            return;
        }

        const expandBtn = target.closest('[data-action="expand-text"]');
        if (expandBtn) {
            const textEl = card.querySelector('[data-post-text]');
            if (textEl) textEl.classList.remove('is-clamped');
            expandBtn.remove();
            return;
        }

        const imgBtn = target.closest('[data-action="open-lightbox"]');
        if (imgBtn) {
            const grid = imgBtn.closest('[data-media-grid]');
            let list = [];
            if (grid && grid.dataset.mediaList) {
                try {
                    const parsed = JSON.parse(grid.dataset.mediaList);
                    if (Array.isArray(parsed)) list = parsed;
                } catch {
                    list = [];
                }
            }
            if (list.length === 0 && imgBtn.dataset.src) {
                list = [imgBtn.dataset.src];
            }
            const startIdx = Number(imgBtn.dataset.index || 0);
            const title = grid?.dataset.mediaTitle || card.dataset.postTitle || '';
            openLightbox(list, startIdx, title);
            return;
        }

        const quickReact = target.closest('[data-action="quick-react"]');
        if (quickReact) {
            const cur = quickReact.dataset.currentReaction || '';
            const next = cur ? null : 'like';
            scheduleReactionSync(card, next);
            return;
        }

        const pickReact = target.closest('[data-action="pick-react"]');
        if (pickReact) {
            const chosen = pickReact.dataset.reaction || 'like';
            const slot = pickReact.closest('[data-react-slot]');
            if (slot) slot.classList.remove('is-tray-open');
            scheduleReactionSync(card, chosen);
            return;
        }

        if (target.closest('[data-action="toggle-comments"]')) {
            const box = card.querySelector('[data-comments-box]');
            if (!box) return;
            box.hidden = !box.hidden;
            if (!box.hidden && box.dataset.loaded !== '1') {
                await loadCommentsForCard(card);
            }
            const input = box.querySelector('input[name="body"]');
            if (!box.hidden && input) input.focus();
            return;
        }

        const replyBtn = target.closest('[data-action="reply-comment"]');
        if (replyBtn) {
            const form = card.querySelector('[data-comment-form]');
            if (!form) {
                window.location.href = cfg.loginUrl;
                return;
            }
            const parentInput = form.querySelector('input[name="parent_id"]');
            const repBar = form.querySelector('[data-replying-bar]');
            const repName = form.querySelector('[data-replying-name]');
            if (parentInput) parentInput.value = replyBtn.dataset.parentId || '';
            if (repName) repName.textContent = replyBtn.dataset.authorName || '';
            if (repBar) repBar.hidden = false;
            const bodyInput = form.querySelector('input[name="body"]');
            if (bodyInput) bodyInput.focus();
            return;
        }

        if (target.closest('[data-action="cancel-reply"]')) {
            const form = card.querySelector('[data-comment-form]');
            if (form) {
                const parentInput = form.querySelector('input[name="parent_id"]');
                const repBar = form.querySelector('[data-replying-bar]');
                if (parentInput) parentInput.value = '';
                if (repBar) repBar.hidden = true;
            }
            return;
        }

        const delCmtBtn = target.closest('[data-action="delete-comment"]');
        if (delCmtBtn) {
            const cid = delCmtBtn.dataset.commentId;
            if (!cid || !window.confirm('Bạn có chắc muốn xóa bình luận này?')) return;
            const { ok, data } = await apiRequest(`${cfg.baseCommentUrl}/${cid}`, { method: 'DELETE' });
            if (ok && data.success) {
                const node = card.querySelector(`[data-comment-id="${cid}"]`);
                if (node) node.remove();
                const statCmt = card.querySelector('[data-stat-comments]');
                if (statCmt) statCmt.textContent = String(data.comments_count ?? 0);
                showToast('Đã xóa bình luận.');
            } else {
                showToast(data.message || 'Không thể xóa bình luận.');
            }
            return;
        }

        if (target.closest('[data-action="toggle-save"]')) {
            closeAllDropdowns();
            scheduleSaveSync(card);
            return;
        }

        if (target.closest('[data-action="copy-link"]')) {
            closeAllDropdowns();
            const url = card.dataset.postUrl || window.location.href;
            try {
                await navigator.clipboard.writeText(url);
                showToast('Đã sao chép liên kết bài viết!');
            } catch {
                showToast(url);
            }
            return;
        }

        if (target.closest('[data-action="open-share"]')) {
            state.shareTarget = {
                card,
                uuid: card.dataset.postUuid,
                url: card.dataset.postUrl || window.location.href,
                title: card.dataset.postTitle || document.title,
            };
            const st = document.querySelector('[data-share-title]');
            if (st) st.textContent = state.shareTarget.title;
            openSheet('share');
            return;
        }

        if (target.closest('[data-action="open-report"]')) {
            closeAllDropdowns();
            if (!cfg.isAuth) {
                window.location.href = cfg.loginUrl;
                return;
            }
            const repForm = document.querySelector('[data-report-form]');
            if (repForm) {
                const uuidInput = repForm.querySelector('input[name="post_uuid"]');
                if (uuidInput) uuidInput.value = card.dataset.postUuid || '';
            }
            openSheet('report');
            return;
        }

        if (target.closest('[data-action="delete-post"]')) {
            closeAllDropdowns();
            if (!window.confirm('Bạn chắc chắn muốn xóa bài viết này khỏi cộng đồng?')) return;
            const uuid = card.dataset.postUuid;
            const { ok, data } = await apiRequest(`${cfg.basePostUrl}/${uuid}`, { method: 'DELETE' });
            if (ok && data.success) {
                card.remove();
                showToast('Đã xóa bài viết.');
            } else {
                showToast(data.message || 'Không thể xóa bài viết.');
            }
        }
    });

    // Form Submissions
    document.addEventListener('submit', async (event) => {
        const searchForm = event.target.closest('[data-search-form]');
        if (searchForm) {
            event.preventDefault();
            const qInput = searchForm.querySelector('input[name="q"]');
            state.q = qInput ? qInput.value.trim() : '';
            await fetchFeed(false);
            return;
        }

        const mobileFilterForm = event.target.closest('[data-mobile-filter-form]');
        if (mobileFilterForm) {
            event.preventDefault();
            const qInput = mobileFilterForm.querySelector('input[name="q"]');
            const tSelect = mobileFilterForm.querySelector('select[name="post_type"]');
            state.q = qInput ? qInput.value.trim() : '';
            state.post_type = tSelect ? tSelect.value : '';
            closeSheets();
            await fetchFeed(false);
            return;
        }

        const commentForm = event.target.closest('[data-comment-form]');
        if (commentForm) {
            event.preventDefault();
            const card = commentForm.closest('[data-post-card]');
            if (!card) return;
            const bodyInput = commentForm.querySelector('input[name="body"]');
            const parentInput = commentForm.querySelector('input[name="parent_id"]');
            const bodyVal = bodyInput ? bodyInput.value.trim() : '';
            if (bodyVal.length < 2) return;

            const submitBtn = commentForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            const { ok, data } = await apiRequest(`${cfg.basePostUrl}/${card.dataset.postUuid}/comments`, {
                method: 'POST',
                body: JSON.stringify({
                    body: bodyVal,
                    parent_id: parentInput && parentInput.value ? Number(parentInput.value) : null,
                }),
            });

            if (submitBtn) submitBtn.disabled = false;

            if (!ok || !data.success) {
                showToast(data.message || 'Không thể gửi bình luận.');
                return;
            }

            if (bodyInput) bodyInput.value = '';
            if (parentInput) parentInput.value = '';
            const repBar = commentForm.querySelector('[data-replying-bar]');
            if (repBar) repBar.hidden = true;

            const list = card.querySelector('[data-comments-list]');
            const statCmt = card.querySelector('[data-stat-comments]');
            if (statCmt) statCmt.textContent = String(data.comments_count ?? 0);

            if (list && data.comment) {
                const emptyHint = list.querySelector('.mayhen_community_rail_muted');
                if (emptyHint) emptyHint.remove();

                if (data.comment.parent_id) {
                    const parentNode = list.querySelector(`[data-comment-id="${data.comment.parent_id}"] .mayhen_community_comment_main`);
                    if (parentNode) {
                        let repWrap = parentNode.querySelector('.mayhen_community_comment_replies');
                        if (!repWrap) {
                            repWrap = createEl('div', 'mayhen_community_comment_replies');
                            parentNode.appendChild(repWrap);
                        }
                        repWrap.appendChild(buildCommentNode(data.comment));
                    } else {
                        list.prepend(buildCommentNode(data.comment));
                    }
                } else {
                    list.prepend(buildCommentNode(data.comment));
                }
            }
            return;
        }

        const composerForm = event.target.closest('[data-composer-form]');
        if (composerForm) {
            event.preventDefault();
            const errBox = composerForm.querySelector('[data-composer-error]');
            const submitBtn = composerForm.querySelector('[data-composer-submit]');
            if (errBox) errBox.hidden = true;

            if (composerPhotos.length > maxImages) {
                if (errBox) {
                    errBox.textContent = `Vui lòng chọn tối đa ${maxImages} hình ảnh.`;
                    errBox.hidden = false;
                }
                return;
            }

            const prevLabel = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Đang tải lên...';
            }

            const formData = new FormData(composerForm);
            formData.delete('images[]');
            composerPhotos.forEach((item) => {
                formData.append('images[]', item.file);
            });
            const { ok, data } = await apiRequest(cfg.storePostUrl, {
                method: 'POST',
                body: formData,
            });

            if (!ok || !data.success) {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = prevLabel;
                }
                const firstErr =
                    data.errors && typeof data.errors === 'object'
                        ? Object.values(data.errors).flat()[0]
                        : data.message;
                if (errBox) {
                    errBox.textContent = firstErr || 'Không thể tạo bài đăng. Vui lòng kiểm tra lại.';
                    errBox.hidden = false;
                }
                return;
            }

            if (data.published_immediately && data.post_url) {
                showToast('Đã xuất bản bài viết thành công!');
                window.location.href = data.post_url;
                return;
            }

            showToast('Đang chuyển sang thanh toán VietQR...');
            window.location.href = data.checkout_url;
            return;
        }

        const reportForm = event.target.closest('[data-report-form]');
        if (reportForm) {
            event.preventDefault();
            const fd = new FormData(reportForm);
            const uuid = fd.get('post_uuid');
            const reason = fd.get('reason');
            const details = fd.get('details');
            if (!uuid) return;

            const { ok, data } = await apiRequest(`${cfg.basePostUrl}/${uuid}/report`, {
                method: 'POST',
                body: JSON.stringify({ reason, details }),
            });
            closeSheets();
            showToast(data.message || (ok ? 'Đã gửi báo cáo vi phạm.' : 'Không thể gửi báo cáo.'));
        }
    });

    /* ============================================================
       24-HOUR STORIES ENGINE (RAIL, CREATE BUILDER & 6s VIEWER)
       ============================================================ */
    let storyGroups = Array.isArray(cfg.storyGroups) ? cfg.storyGroups : [];
    const storiesTrack = document.querySelector('[data-stories-track]');
    const storiesItemsEl = document.querySelector('[data-stories-items]');
    const storiesPrevBtn = document.querySelector('.mayhen_community_stories_arrow_prev');
    const storiesNextBtn = document.querySelector('.mayhen_community_stories_arrow_next');

    const storyViewer = document.querySelector('[data-story-viewer]');
    const storyFrame = document.querySelector('[data-story-frame]');
    const storyBarsEl = document.querySelector('[data-story-bars]');
    const storyVAvatar = document.querySelector('[data-story-vavatar]');
    const storyVName = document.querySelector('[data-story-vname]');
    const storyVSub = document.querySelector('[data-story-vsub]');
    const storyVImg = document.querySelector('[data-story-vimg]');
    const storyVText = document.querySelector('[data-story-vtext]');
    const storyVCaption = document.querySelector('[data-story-vcaption]');
    const storyVViews = document.querySelector('[data-story-vviews]');
    const storyVCall = document.querySelector('[data-story-vcall]');
    const storyVZalo = document.querySelector('[data-story-vzalo]');
    const storyDeleteBtn = document.querySelector('[data-story-delete-btn]');
    const storyPauseBtn = document.querySelector('[data-story-pause-btn]');
    const storyStageEl = document.querySelector('[data-story-stage]');

    const STORY_DURATION_MS = 6000;
    const viewedStoryUuids = new Set();
    const sv = {
        groupIdx: 0,
        slideIdx: 0,
        paused: false,
        elapsedMs: 0,
        lastTick: 0,
        rafId: 0,
        touchStartX: 0,
    };

    function syncStoriesScrollArrows() {
        if (!storiesTrack) return;
        const maxScroll = Math.max(0, storiesTrack.scrollWidth - storiesTrack.clientWidth);
        if (storiesPrevBtn) storiesPrevBtn.hidden = storiesTrack.scrollLeft <= 6;
        if (storiesNextBtn) storiesNextBtn.hidden = maxScroll <= 6 || storiesTrack.scrollLeft >= maxScroll - 6;
    }

    if (storiesTrack) {
        storiesTrack.addEventListener('scroll', syncStoriesScrollArrows, { passive: true });
        window.addEventListener('resize', syncStoriesScrollArrows, { passive: true });
        syncStoriesScrollArrows();
    }

    function renderStoriesRail() {
        if (!storiesItemsEl) return;
        storiesItemsEl.textContent = '';

        storyGroups.forEach((group, gIdx) => {
            const count = Array.isArray(group.stories) ? group.stories.length : 0;
            if (count === 0) return;

            const isPhoto = group.cover_type === 'photo' && Boolean(group.cover_media);
            const theme = group.cover_theme || 'burgundy';
            const card = createEl(
                'button',
                isPhoto
                    ? 'mayhen_community_story_card mayhen_community_story_item'
                    : `mayhen_community_story_card mayhen_community_story_item mayhen_community_story_theme_${theme}`
            );
            card.type = 'button';
            card.dataset.action = 'open-story-viewer';
            card.dataset.groupIndex = String(gIdx);
            card.dataset.authorId = String(group.author_id);
            card.setAttribute('aria-label', `Xem tin 24 giờ của ${group.author_name || 'Thành viên'}`);

            if (isPhoto) {
                const bg = createEl('img', 'mayhen_community_story_bg');
                bg.src = group.cover_media;
                bg.alt = `Tin của ${group.author_name || 'Thành viên'}`;
                bg.loading = 'lazy';
                card.appendChild(bg);
            } else {
                const cap = String(group.cover_caption || '');
                card.appendChild(createEl('span', 'mayhen_community_story_text_preview', cap.length > 72 ? `${cap.slice(0, 72)}…` : cap));
            }

            const scrim = createEl('span', 'mayhen_community_story_scrim');
            scrim.setAttribute('aria-hidden', 'true');
            card.appendChild(scrim);

            const ring = createEl(
                'span',
                `mayhen_community_story_ring ${group.has_unseen ? 'is-unseen' : 'is-seen'}`
            );
            ring.dataset.storyRing = '';
            if (group.author_avatar) {
                const av = createEl('img');
                av.src = group.author_avatar;
                av.alt = '';
                av.width = 34;
                av.height = 34;
                av.loading = 'lazy';
                av.referrerPolicy = 'no-referrer';
                ring.appendChild(av);
            } else {
                ring.appendChild(createEl('span', '', group.author_initial || 'M'));
            }
            card.appendChild(ring);

            if (count > 1) {
                card.appendChild(createEl('span', 'mayhen_community_story_count', String(count)));
            }

            card.appendChild(
                createEl('span', 'mayhen_community_story_author', group.is_own ? 'Tin của bạn' : group.author_name || 'Thành viên')
            );
            storiesItemsEl.appendChild(card);
        });

        syncStoriesScrollArrows();
    }

    // Create Story Builder Preview
    const storyForm = document.querySelector('[data-story-form]');
    const storyTypeInput = document.querySelector('[data-story-type-input]');
    const storyThemeInput = document.querySelector('[data-story-theme-input]');
    const storyPreview = document.querySelector('[data-story-preview]');
    const storyPreviewImg = document.querySelector('[data-story-preview-img]');
    const storyPreviewEmpty = document.querySelector('[data-story-preview-empty]');
    const storyPreviewText = document.querySelector('[data-story-preview-text]');
    const storyImageInput = document.querySelector('[data-story-image-input]');
    const storyCaptionInput = document.querySelector('[data-story-caption-input]');
    const storyCaptionLabel = document.querySelector('[data-story-caption-label]');
    const storyPhotoField = document.querySelector('[data-story-photo-field]');
    const storyThemesField = document.querySelector('[data-story-themes-field]');
    let storyPreviewObjectUrl = null;

    function syncStoryBuilderPreview() {
        if (!storyPreview) return;
        const mode = storyTypeInput?.value || 'photo';
        const theme = storyThemeInput?.value || 'burgundy';
        const caption = (storyCaptionInput?.value || '').trim();

        storyPreview.className = `mayhen_community_story_preview mayhen_community_story_theme_${theme}`;
        if (storyPhotoField) storyPhotoField.hidden = mode !== 'photo';
        if (storyThemesField) storyThemesField.hidden = mode !== 'text';
        if (storyCaptionLabel) {
            storyCaptionLabel.textContent = mode === 'text' ? 'Nội dung tin nổi bật (tối đa 280 ký tự) *' : 'Chú thích ngắn (tùy chọn)';
        }

        if (mode === 'photo') {
            const hasImg = Boolean(storyPreviewObjectUrl);
            if (storyPreviewImg) {
                storyPreviewImg.hidden = !hasImg;
                if (hasImg) storyPreviewImg.src = storyPreviewObjectUrl;
            }
            if (storyPreviewEmpty) storyPreviewEmpty.hidden = hasImg;
            if (storyPreviewText) {
                storyPreviewText.hidden = !caption;
                storyPreviewText.textContent = caption;
            }
            if (caption) storyPreview.classList.add('is-photo-caption');
        } else {
            if (storyPreviewImg) storyPreviewImg.hidden = true;
            if (storyPreviewEmpty) storyPreviewEmpty.hidden = true;
            if (storyPreviewText) {
                storyPreviewText.hidden = false;
                storyPreviewText.textContent = caption || 'Nhập nội dung tin 24h của bạn...';
            }
        }
    }

    if (storyImageInput) {
        storyImageInput.addEventListener('change', () => {
            const file = storyImageInput.files?.[0];
            if (storyPreviewObjectUrl) {
                URL.revokeObjectURL(storyPreviewObjectUrl);
                storyPreviewObjectUrl = null;
            }
            if (file && file.type.startsWith('image/')) {
                storyPreviewObjectUrl = URL.createObjectURL(file);
            }
            syncStoryBuilderPreview();
        });
    }

    if (storyCaptionInput) {
        storyCaptionInput.addEventListener('input', syncStoryBuilderPreview);
    }

    function stopStoryTimer() {
        if (sv.rafId) {
            cancelAnimationFrame(sv.rafId);
            sv.rafId = 0;
        }
    }

    function closeStoryViewer() {
        stopStoryTimer();
        if (!storyViewer || storyViewer.hidden) return;
        storyViewer.hidden = true;
        if (!document.querySelector('[data-sheet-panel]:not([hidden])')) {
            document.body.style.overflow = '';
        }
    }

    function tickStoryProgress(now) {
        if (!storyViewer || storyViewer.hidden) return;
        if (!sv.paused) {
            if (sv.lastTick === 0) sv.lastTick = now;
            sv.elapsedMs += now - sv.lastTick;
            sv.lastTick = now;

            const pct = Math.min(100, (sv.elapsedMs / STORY_DURATION_MS) * 100);
            const activeFill = storyBarsEl?.querySelector(`[data-bar-idx="${sv.slideIdx}"]`);
            if (activeFill) activeFill.style.width = `${pct}%`;

            if (sv.elapsedMs >= STORY_DURATION_MS) {
                stepStory(1);
                return;
            }
        } else {
            sv.lastTick = now;
        }
        sv.rafId = requestAnimationFrame(tickStoryProgress);
    }

    function renderActiveStorySlide() {
        const group = storyGroups[sv.groupIdx];
        const slide = group?.stories?.[sv.slideIdx];
        if (!group || !slide || !storyViewer) {
            closeStoryViewer();
            return;
        }

        stopStoryTimer();
        sv.elapsedMs = 0;
        sv.lastTick = 0;
        sv.paused = false;

        // Progress Bars
        if (storyBarsEl) {
            storyBarsEl.textContent = '';
            group.stories.forEach((_, idx) => {
                const bar = createEl('div', 'mayhen_community_story_bar');
                const fill = createEl('div', 'mayhen_community_story_bar_fill');
                fill.dataset.barIdx = String(idx);
                fill.style.width = idx < sv.slideIdx ? '100%' : '0%';
                bar.appendChild(fill);
                storyBarsEl.appendChild(bar);
            });
        }

        // Header
        if (storyVAvatar) {
            storyVAvatar.textContent = '';
            if (group.author_avatar) {
                const av = createEl('img');
                av.src = group.author_avatar;
                av.alt = group.author_name || '';
                av.referrerPolicy = 'no-referrer';
                storyVAvatar.appendChild(av);
            } else {
                storyVAvatar.textContent = group.author_initial || 'M';
            }
        }
        if (storyVName) storyVName.textContent = group.author_name || 'Thành viên';
        if (storyVSub) {
            const parts = [slide.created_human || 'Vừa xong'];
            if (slide.province_name) parts.push(slide.province_name);
            storyVSub.textContent = parts.join(' · ');
        }
        if (storyDeleteBtn) storyDeleteBtn.hidden = !slide.can_delete;

        // Stage Theme & Content
        const theme = slide.bg_theme || 'burgundy';
        if (storyFrame) {
            storyFrame.className = `mayhen_community_story_frame mayhen_community_story_theme_${theme}`;
        }

        const isPhoto = slide.story_type === 'photo' && Boolean(slide.media_url);
        if (storyVImg) {
            storyVImg.hidden = !isPhoto;
            if (isPhoto) storyVImg.src = slide.media_url;
        }
        if (storyVText) {
            storyVText.hidden = isPhoto;
            if (!isPhoto) storyVText.textContent = slide.caption || '';
        }
        if (storyVCaption) {
            const showCap = isPhoto && Boolean(slide.caption);
            storyVCaption.hidden = !showCap;
            if (showCap) storyVCaption.textContent = slide.caption || '';
        }

        // Footer: Views & Quick Contact & Active Reaction
        if (storyVViews) {
            if (slide.views_count !== null && slide.views_count !== undefined) {
                storyVViews.hidden = false;
                storyVViews.textContent = `${slide.views_count} lượt xem`;
            } else {
                storyVViews.hidden = true;
            }
        }

        const cleanPhone = slide.contact_phone ? String(slide.contact_phone).replace(/[^0-9+]/g, '') : '';
        const zaloDigits = slide.contact_phone ? String(slide.contact_phone).replace(/[^0-9]/g, '') : '';
        if (storyVCall) {
            storyVCall.hidden = !cleanPhone;
            if (cleanPhone) storyVCall.href = `tel:${cleanPhone}`;
        }
        if (storyVZalo) {
            storyVZalo.hidden = !zaloDigits;
            if (zaloDigits) storyVZalo.href = `https://zalo.me/${zaloDigits}`;
        }

        storyViewer.querySelectorAll('[data-action="story-react"]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.reaction === (slide.viewer_reaction || ''));
        });

        // Mark viewed (Cache-deduplicated)
        slide.is_seen = true;
        if (!group.stories.some((s) => !s.is_seen)) {
            group.has_unseen = false;
            const ringEl = storiesItemsEl?.querySelector(`[data-author-id="${group.author_id}"] [data-story-ring]`);
            if (ringEl) {
                ringEl.classList.remove('is-unseen');
                ringEl.classList.add('is-seen');
            }
        }

        if (cfg.baseStoryUrl && !viewedStoryUuids.has(slide.uuid)) {
            viewedStoryUuids.add(slide.uuid);
            apiRequest(`${cfg.baseStoryUrl}/${slide.uuid}/view`, { method: 'POST' }).then(({ ok, data }) => {
                if (ok && data.success && slide.views_count !== null && storyVViews && !storyVViews.hidden) {
                    slide.views_count = data.views_count;
                    storyVViews.textContent = `${data.views_count} lượt xem`;
                }
            });
        }

        sv.rafId = requestAnimationFrame(tickStoryProgress);
    }

    function openStoryViewer(groupIdx) {
        const group = storyGroups[groupIdx];
        if (!group || !Array.isArray(group.stories) || group.stories.length === 0 || !storyViewer) return;

        sv.groupIdx = groupIdx;
        const firstUnseen = group.stories.findIndex((s) => !s.is_seen);
        sv.slideIdx = firstUnseen >= 0 ? firstUnseen : 0;

        storyViewer.hidden = false;
        document.body.style.overflow = 'hidden';
        renderActiveStorySlide();
    }

    function stepStory(delta) {
        const group = storyGroups[sv.groupIdx];
        if (!group) {
            closeStoryViewer();
            return;
        }
        const nextSlide = sv.slideIdx + delta;
        if (nextSlide >= 0 && nextSlide < group.stories.length) {
            sv.slideIdx = nextSlide;
            renderActiveStorySlide();
            return;
        }
        const nextGroup = sv.groupIdx + (delta > 0 ? 1 : -1);
        if (nextGroup >= 0 && nextGroup < storyGroups.length) {
            sv.groupIdx = nextGroup;
            sv.slideIdx = delta > 0 ? 0 : Math.max(0, storyGroups[nextGroup].stories.length - 1);
            renderActiveStorySlide();
            return;
        }
        closeStoryViewer();
    }

    if (storyStageEl) {
        storyStageEl.addEventListener(
            'touchstart',
            (e) => {
                if (e.touches?.[0]) sv.touchStartX = e.touches[0].clientX;
            },
            { passive: true }
        );
        storyStageEl.addEventListener(
            'touchend',
            (e) => {
                if (!e.changedTouches?.[0]) return;
                const dx = e.changedTouches[0].clientX - sv.touchStartX;
                if (Math.abs(dx) > 48) {
                    stepStory(dx < 0 ? 1 : -1);
                }
            },
            { passive: true }
        );
    }

    document.addEventListener('click', async (event) => {
        const target = event.target;

        const scrollBtn = target.closest('[data-action="stories-scroll"]');
        if (scrollBtn && storiesTrack) {
            const dir = Number(scrollBtn.dataset.dir || 1);
            storiesTrack.scrollBy({ left: dir * 320, behavior: 'smooth' });
            return;
        }

        if (target.closest('[data-action="open-story-composer"]')) {
            if (!cfg.isAuth) {
                window.location.href = cfg.loginUrl;
                return;
            }
            openSheet('story-composer');
            syncStoryBuilderPreview();
            return;
        }

        const modeBtn = target.closest('[data-action="switch-story-mode"]');
        if (modeBtn) {
            const mode = modeBtn.dataset.mode || 'photo';
            if (storyTypeInput) storyTypeInput.value = mode;
            document.querySelectorAll('[data-action="switch-story-mode"]').forEach((b) => {
                b.classList.toggle('is-active', b === modeBtn);
            });
            syncStoryBuilderPreview();
            return;
        }

        const swatchBtn = target.closest('[data-action="pick-story-theme"]');
        if (swatchBtn) {
            if (storyThemeInput) storyThemeInput.value = swatchBtn.dataset.theme || 'burgundy';
            document.querySelectorAll('[data-action="pick-story-theme"]').forEach((b) => {
                b.classList.toggle('is-active', b === swatchBtn);
            });
            syncStoryBuilderPreview();
            return;
        }

        const openStoryBtn = target.closest('[data-action="open-story-viewer"]');
        if (openStoryBtn) {
            openStoryViewer(Number(openStoryBtn.dataset.groupIndex || 0));
            return;
        }

        if (target.closest('[data-action="story-close"]') || target === storyViewer) {
            closeStoryViewer();
            return;
        }

        if (target.closest('[data-action="story-prev"]')) {
            stepStory(-1);
            return;
        }

        if (target.closest('[data-action="story-next"]')) {
            stepStory(1);
            return;
        }

        if (target.closest('[data-action="story-toggle-pause"]')) {
            sv.paused = !sv.paused;
            if (storyPauseBtn) storyPauseBtn.setAttribute('aria-label', sv.paused ? 'Tiếp tục' : 'Tạm dừng');
            showToast(sv.paused ? 'Đã tạm dừng tin' : 'Tiếp tục phát tin');
            return;
        }

        const sReactBtn = target.closest('[data-action="story-react"]');
        if (sReactBtn) {
            if (!cfg.isAuth) {
                closeStoryViewer();
                window.location.href = cfg.loginUrl;
                return;
            }
            const slide = storyGroups[sv.groupIdx]?.stories?.[sv.slideIdx];
            if (!slide) return;
            const rType = sReactBtn.dataset.reaction || 'love';
            slide.viewer_reaction = rType;
            storyViewer?.querySelectorAll('[data-action="story-react"]').forEach((btn) => {
                btn.classList.toggle('is-active', btn === sReactBtn);
            });
            const { ok } = await apiRequest(`${cfg.baseStoryUrl}/${slide.uuid}/react`, {
                method: 'POST',
                body: JSON.stringify({ reaction_type: rType }),
            });
            if (ok) showToast(`Đã gửi cảm xúc ${sReactBtn.textContent}`);
            return;
        }

        if (target.closest('[data-action="story-delete"]')) {
            const group = storyGroups[sv.groupIdx];
            const slide = group?.stories?.[sv.slideIdx];
            if (!slide || !window.confirm('Bạn có chắc muốn xóa tin 24 giờ này?')) return;
            sv.paused = true;
            const { ok, data } = await apiRequest(`${cfg.baseStoryUrl}/${slide.uuid}`, { method: 'DELETE' });
            if (ok && data.success) {
                group.stories.splice(sv.slideIdx, 1);
                if (group.stories.length === 0) {
                    storyGroups.splice(sv.groupIdx, 1);
                } else {
                    const last = group.stories[group.stories.length - 1];
                    group.cover_type = last.story_type;
                    group.cover_media = last.media_url;
                    group.cover_caption = last.caption;
                    group.cover_theme = last.bg_theme;
                }
                renderStoriesRail();
                closeStoryViewer();
                showToast('Đã xóa tin 24 giờ.');
            } else {
                sv.paused = false;
                showToast(data.message || 'Không thể xóa tin này.');
            }
        }
    });

    if (storyForm) {
        storyForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const errBox = storyForm.querySelector('[data-story-error]');
            const submitBtn = storyForm.querySelector('[data-story-submit]');
            if (errBox) errBox.hidden = true;

            const prevText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Đang đăng...';
            }

            const fd = new FormData(storyForm);
            const { ok, data } = await apiRequest(cfg.storyStoreUrl, {
                method: 'POST',
                body: fd,
            });

            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = prevText;
            }

            if (!ok || !data.success) {
                const firstErr =
                    data.errors && typeof data.errors === 'object'
                        ? Object.values(data.errors).flat()[0]
                        : data.message;
                if (errBox) {
                    errBox.textContent = firstErr || 'Không thể đăng tin lúc này. Vui lòng kiểm tra lại.';
                    errBox.hidden = false;
                }
                return;
            }

            if (Array.isArray(data.story_groups)) {
                storyGroups = data.story_groups;
                renderStoriesRail();
            }

            storyForm.reset();
            if (storyPreviewObjectUrl) {
                URL.revokeObjectURL(storyPreviewObjectUrl);
                storyPreviewObjectUrl = null;
            }
            if (storyTypeInput) storyTypeInput.value = 'photo';
            if (storyThemeInput) storyThemeInput.value = 'burgundy';
            document.querySelectorAll('[data-action="switch-story-mode"]').forEach((b) => {
                b.classList.toggle('is-active', b.dataset.mode === 'photo');
            });
            syncStoryBuilderPreview();
            closeSheets();
            showToast(data.message || 'Đã đăng tin 24 giờ thành công!');
        });
    }

    document.addEventListener('keydown', (event) => {
        if (storyViewer && !storyViewer.hidden) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                stepStory(-1);
                return;
            }
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                stepStory(1);
                return;
            }
            if (event.key === ' ') {
                event.preventDefault();
                sv.paused = !sv.paused;
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                closeStoryViewer();
                return;
            }
        }
        if (lightbox && !lightbox.hidden) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                stepLightbox(-1);
                return;
            }
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                stepLightbox(1);
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                closeLightbox();
                return;
            }
        }
        if (event.key === 'Escape') {
            closeSheets();
            closeAllDropdowns();
        }
    });

    syncFilterUi();
    maybeTriggerLocationPrompt();
}

const checkoutCfg = readJsonIsland('mayhenCommunityCheckoutConfig');
if (checkoutCfg && checkoutCfg.mode === 'checkout') {
    initCheckoutMode(checkoutCfg);
}

const hubCfg = readJsonIsland('mayhenCommunityConfig');
if (hubCfg) {
    initCommunityHub(hubCfg);
}
