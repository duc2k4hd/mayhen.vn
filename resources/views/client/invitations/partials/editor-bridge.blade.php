{{-- 
    MAYHEN.VN — INVITATION EDITOR REALTIME BRIDGE
    Bộ kết nối chuẩn hóa 2 chiều giữa Studio Editor V2 và tất cả các Template thiệp cưới (Native Vanilla JS).
--}}

{{-- QUY TẮC TOÀN CỤC: TỰ ĐỘNG MỞ SẴN NỘI DUNG THIỆP MỜI TRONG IFRAME (ZERO-FRICTION AUTO-OPENED PROTOCOL) --}}
<style id="mayhen_global_auto_opened_styles">
    /* 1. Mở khóa cuộn mượt mà, triệt tiêu 100% margin thừa, FULL VIỀN TUYỆT ĐỐI và ẨN HOÀN TOÀN thanh scrollbar trong iframe */
    html,
    body,
    html.mayhen_embed_mode,
    html.mayhen_template_auto_opened {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
        scroll-behavior: smooth !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        height: auto !important;
        position: static !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    body,
    body.mayhen_embed_mode,
    body.mayhen_template_auto_opened,
    body.mayhen_invitation_embed_mode {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
        overflow: visible !important;
        overflow-y: visible !important;
        overflow-x: hidden !important;
        height: auto !important;
        position: static !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    /* Mẫu thiệp khi preview trong Studio: Full viền tràn mép 100%, không margin thụt lề */
    .mayhen_embed_mode .mayhen_invitation_root,
    .mayhen_template_auto_opened .mayhen_invitation_root,
    .mayhen_invitation_embed_mode .mayhen_invitation_root,
    .mayhen_invitation_root--embed {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }

    html.mayhen_embed_mode::-webkit-scrollbar,
    body.mayhen_embed_mode::-webkit-scrollbar,
    html.mayhen_template_auto_opened::-webkit-scrollbar,
    body.mayhen_template_auto_opened::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    /* 2. Cưỡng chế ẩn triệt để 100% tất cả các màn che, cánh cửa 3D, popup nút bấm mở đầu của MỌI template */
    .mayhen_embed_mode .mayhen_invitation_opening,
    .mayhen_embed_mode .mayhen_invitation_envelope,
    .mayhen_embed_mode .mayhen_invitation_open_btn,
    .mayhen_embed_mode #mayhen-door-stage,
    .mayhen_embed_mode [id*="door-stage"],
    .mayhen_embed_mode [class*="door_stage"],
    .mayhen_embed_mode #POPUP8,
    .mayhen_embed_mode .ladi-popup:has(#BUTTON18),
    .mayhen_embed_mode .mayhen_invitation_sr_cua,
    .mayhen_embed_mode [class*="_sr_cua"],
    .mayhen_embed_mode [class*="open_hint"],
    .mayhen_embed_mode [id*="open-hint"] {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    /* 3. Cưỡng chế hiển thị nội dung chính của thiệp cưới, giải phóng triệt để overflow trap */
    .mayhen_embed_mode .mayhen_invitation_ladi_wraper,
    .mayhen_embed_mode .ladi-wraper,
    .mayhen_embed_mode [class*="ladi_wraper"],
    .mayhen_embed_mode [class*="card_wrapper"],
    .mayhen_embed_mode #mayhen_invitation_main_content {
        display: block !important;
        opacity: 1 !important;
        visibility: visible !important;
        overflow: visible !important;
        overflow-y: visible !important;
        height: auto !important;
        box-shadow: none !important;
    }

    /* 4. Cưỡng chế các animation khởi đầu hiển thị ngay lập tức (không bị ẩn trắng hoặc mờ nhòe khi chưa cuộn) */
    .mayhen_embed_mode .ladi-animation-hidden,
    .mayhen_embed_mode [class*="ladi-animation-hidden"],
    .mayhen_embed_mode [class*="_rv"],
    .mayhen_embed_mode [class*="sr_hien"],
    .mayhen_embed_mode [class*="sr_con"],
    .mayhen_embed_mode [class*="sr_anh_cho"],
    .mayhen_embed_mode:not(.mayhen_is_crafting) .mayhen_invitation_reveal,
    .mayhen_embed_mode:not(.mayhen_is_crafting) [class*="mayhen_invitation_reveal"],
    .mayhen_embed_mode:not(.mayhen_is_crafting) .mayhen_invitation_hero_card,
    .mayhen_embed_mode .mayhen_invitation_reveal.mayhen_invitation_visible,
    html.mayhen_embed_mode .mayhen_invitation_visible,
    body.mayhen_embed_mode .mayhen_invitation_visible,
    .mayhen_embed_mode .mayhen_invitation_visible {
        opacity: 1 !important;
        visibility: visible !important;
        transform: none !important;
        filter: none !important;
    }

    /* 5. Ẩn tuyệt đối 100% thanh điều hướng bottom nav dock khi nhúng trong iframe xem mẫu hoặc editor */
    .mayhen_embed_mode .mayhen_invitation_bottom_nav,
    .mayhen_embed_mode [class*="bottom_nav"],
    body.mayhen_embed_mode [class*="bottom_nav"],
    [data-in-iframe="true"] [class*="bottom_nav"] {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    /* 7. Hiệu ứng Highlight vàng kim Quiet Luxury khi người dùng click/focus vào trường hoặc ảnh trong Studio Editor */
    @keyframes mayhenTargetPulse {
        0% {
            outline: 3px solid rgba(197, 168, 128, 0.95);
            outline-offset: 4px;
            box-shadow: 0 0 0 6px rgba(197, 168, 128, 0.35), 0 10px 30px rgba(197, 168, 128, 0.3);
            transform: scale(1.02);
        }
        40% {
            outline: 3px solid rgba(197, 168, 128, 0.8);
            outline-offset: 3px;
            box-shadow: 0 0 0 10px rgba(197, 168, 128, 0.15), 0 8px 24px rgba(197, 168, 128, 0.2);
        }
        100% {
            outline: 2px solid transparent;
            outline-offset: 0;
            box-shadow: none;
            transform: scale(1);
        }
    }
    .mayhen_editor_target_highlight {
        animation: mayhenTargetPulse 1.8s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
        position: relative;
        z-index: 10;
        transition: transform 0.3s ease, outline 0.3s ease, box-shadow 0.3s ease;
    }
</style>

<script>
(function() {
    'use strict';

    // Nhận diện trạng thái nhúng (Showcase, Editor, Preview iframe)
    var inIframe = false;
    try {
        inIframe = window.self !== window.top;
    } catch (e) {
        inIframe = true;
    }

    var isEmbed = Boolean(
        window.__MAYHEN_IS_EMBED || 
        inIframe || 
        new URLSearchParams(window.location.search).get('embed') === '1' ||
        ['editor', 'showcase', 'home', 'preview_card', 'iframe'].indexOf(new URLSearchParams(window.location.search).get('mode')) !== -1
    );

    if (isEmbed) {
        window.__MAYHEN_IS_EMBED = true;
        document.documentElement.classList.add('mayhen_embed_mode', 'mayhen_template_auto_opened');
        document.documentElement.style.setProperty('margin', '0px', 'important');
        document.documentElement.style.setProperty('padding', '0px', 'important');
        if (document.body) {
            document.body.classList.add('mayhen_embed_mode', 'mayhen_template_auto_opened');
            document.body.classList.remove('mayhen_invitation_scroll_locked', 'scroll_locked', 'no-scroll');
            document.body.style.overflow = 'auto';
            document.body.style.setProperty('margin', '0px', 'important');
            document.body.style.setProperty('padding', '0px', 'important');
        }

        var autoOpenInvitation = function() {
            if (document.body) {
                document.body.classList.add('mayhen_embed_mode', 'mayhen_template_auto_opened');
                document.body.classList.remove('mayhen_invitation_scroll_locked', 'scroll_locked', 'no-scroll');
                document.body.style.overflow = 'auto';
                document.body.style.setProperty('margin', '0px', 'important');
                document.body.style.setProperty('padding', '0px', 'important');
            }

            // Đánh dấu đã mở và ẩn các container mở đầu
            var doorStages = document.querySelectorAll(
                '.mayhen_invitation_opening, .mayhen_invitation_envelope, #mayhen-door-stage, [id*="door-stage"], [class*="door_stage"], #POPUP8, [class*="_sr_cua"]'
            );
            doorStages.forEach(function(el) {
                el.classList.add('opened', 'mayhen_invitation_opened', 'mayhen_door_hidden');
                el.style.setProperty('display', 'none', 'important');
            });

            // Ẩn triệt để và gỡ bỏ thanh bottom nav dock chân trang bên trong iframe
            var internalBottomNav = document.querySelectorAll('.mayhen_invitation_bottom_nav, [class*="bottom_nav"]');
            internalBottomNav.forEach(function(el) {
                el.remove();
            });

            // Cưỡng chế hiển thị toàn bộ các phần tử reveal khi nhúng trong iframe xem thử bình thường
            if (!new URLSearchParams(window.location.search).has('crafting')) {
                document.querySelectorAll('.mayhen_invitation_reveal, [class*="mayhen_invitation_reveal"], [class*="sr_hien"], [class*="sr_con"], [class*="sr_anh_cho"]').forEach(function(el) {
                    el.classList.add('mayhen_invitation_visible', 'mayhen_invitation_da_hien');
                    el.style.setProperty('opacity', '1', 'important');
                    el.style.setProperty('visibility', 'visible', 'important');
                    el.style.setProperty('transform', 'none', 'important');
                    el.style.setProperty('filter', 'none', 'important');
                });
            }
            var openTriggers = document.querySelectorAll(
                '.mayhen_invitation_open_btn, #mayhen_open_invitation_btn, #BUTTON18, [id*="open_btn"]'
            );
            openTriggers.forEach(function(btn) {
                try { btn.click(); } catch(e) {}
            });

            // Gọi các hàm mở thiệp của từng template nếu có
            if (typeof window.openWeddingCeremony === 'function') {
                try { window.openWeddingCeremony(); } catch(e) {}
            }
            if (typeof window.openWeddingDoors === 'function') {
                try { window.openWeddingDoors(); } catch(e) {}
            }
            if (typeof window.openInvitation === 'function') {
                try { window.openInvitation(); } catch(e) {}
            }
            if (typeof window.openIntro === 'function') {
                try { window.openIntro(); } catch(e) {}
            }
            if (typeof window.triggerInitialAnimations === 'function') {
                try { window.triggerInitialAnimations(); } catch(e) {}
            }
            if (typeof window.syncStage === 'function') {
                try { window.syncStage(); } catch(e) {}
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', autoOpenInvitation);
        } else {
            autoOpenInvitation();
        }
        window.addEventListener('load', autoOpenInvitation);
    }

    window.__MAYHEN_LOCAL_STATE = window.__MAYHEN_LOCAL_STATE || {
        groom_name: "{{ addslashes($groomName ?? '') }}",
        bride_name: "{{ addslashes($brideName ?? '') }}",
        groom_father: "{{ addslashes($groomFather ?? '') }}",
        groom_mother: "{{ addslashes($groomMother ?? '') }}",
        bride_father: "{{ addslashes($brideFather ?? '') }}",
        bride_mother: "{{ addslashes($brideMother ?? '') }}",
        wedding_date: @json(($wedding ?? null)?->wedding_date?->format('Y-m-d') ?? ''),
        party_time: @json(($wedding ?? null)?->extra_data['party_time'] ?? ''),
        party_venue: @json(($wedding ?? null)?->extra_data['party_venue'] ?? (($wedding ?? null)?->venue_name ?? '')),
        event_party_address: @json(($wedding ?? null)?->extra_data['event_party_address'] ?? (($wedding ?? null)?->venue_address ?? ''))
    };

    var assetBase = "{{ isset($template) ? ('/mau-thiep/' . $template->slug . '/assets') : '' }}";
    var resolveUrl = function(raw) {
        var s = (raw || '').toString().trim();
        if (!s) return '';
        if (s.indexOf('localhost:8000/mau-thiep/') !== -1 || s.indexOf('127.0.0.1:8000/mau-thiep/') !== -1) {
            s = s.replace(/^https?:\/\/[^\/]+/, '');
        }
        if (s.startsWith('http://') || s.startsWith('https://') || s.startsWith('/') || s.startsWith('blob:') || s.startsWith('data:')) {
            return s;
        }
        var cleanPath = s.replace(/^assets\//, '').replace(/^\/+/, '');
        return assetBase ? (assetBase.replace(/\/+$/, '') + '/' + cleanPath) : ('/mau-thiep/assets/' + cleanPath);
    };

    // Thuật toán chuyển đổi ngày Dương Lịch sang Âm Lịch Việt Nam chuẩn thiên văn (Hồ Ngọc Đức - GMT+7)
    var calcVietnameseLunar = function(solarDateStr) {
        if (!solarDateStr) return '';
        var parts = solarDateStr.toString().trim().split('-');
        if (parts.length !== 3) return '';
        var yy = parseInt(parts[0], 10);
        var mm = parseInt(parts[1], 10);
        var dd = parseInt(parts[2], 10);
        if (isNaN(yy) || isNaN(mm) || isNaN(dd)) return '';

        function INT(d) { return Math.floor(d); }
        function jdFromDate(d, m, y) {
            var a = INT((14 - m) / 12);
            var y1 = y + 4800 - a;
            var m1 = m + 12 * a - 3;
            return d + INT((153 * m1 + 2) / 5) + 365 * y1 + INT(y1 / 4) - INT(y1 / 100) + INT(y1 / 400) - 32045;
        }
        function getNewMoonDay(k, tz) {
            var T = k / 1236.85;
            var T2 = T * T;
            var T3 = T2 * T;
            var dr = Math.PI / 180;
            var Jd1 = 2415020.75933 + 29.53058868 * k + 0.0001178 * T2 - 0.000000155 * T3;
            var M = 359.2242 + 29.10535608 * k - 0.0000333 * T2 - 0.00000347 * T3;
            var Mprime = 306.0253 + 385.81691806 * k + 0.0107306 * T2 + 0.00001236 * T3;
            var F = 21.2964 + 390.67050646 * k - 0.0016528 * T2 - 0.00000239 * T3;
            var C1 = (0.1734 - 0.000393 * T) * Math.sin(M * dr) + 0.0021 * Math.sin(2 * dr * M)
                   - 0.4068 * Math.sin(Mprime * dr) + 0.0161 * Math.sin(2 * dr * Mprime)
                   - 0.0004 * Math.sin(3 * dr * Mprime) + 0.0104 * Math.sin(2 * dr * F)
                   - 0.0051 * Math.sin(dr * (M + Mprime)) - 0.0074 * Math.sin(dr * (M - Mprime))
                   + 0.0004 * Math.sin(dr * (2 * F + M)) - 0.0004 * Math.sin(dr * (2 * F - M))
                   - 0.0006 * Math.sin(dr * (2 * F + Mprime)) + 0.001 * Math.sin(dr * (2 * F - Mprime))
                   + 0.0005 * Math.sin(dr * (M + 2 * Mprime));
            var sunAnomaly = 0.00033 * Math.sin((166.56 + 132.87 * T - 0.009173 * T2) * dr);
            var deltaT = T < -11
                ? 0.001 + 0.000839 * T + 0.0002261 * T2 - 0.00000845 * T3 - 0.000000081 * T * T3
                : -0.000278 + 0.000265 * T + 0.000262 * T2;
            return INT(Jd1 + sunAnomaly + C1 - deltaT + 0.5 + tz / 24);
        }
        function getSunLongitude(jdn, tz) {
            var T = (jdn - 2451545.5 - tz / 24) / 36525;
            var dr = Math.PI / 180;
            var M = 357.5291 + 35999.0503 * T - 0.0001559 * T * T - 0.00000048 * T * T * T;
            var L0 = 280.46645 + 36000.76983 * T + 0.0003032 * T * T;
            var DL = (1.9146 - 0.004817 * T - 0.000014 * T * T) * Math.sin(dr * M)
                   + (0.019993 - 0.000101 * T) * Math.sin(2 * dr * M) + 0.00029 * Math.sin(3 * dr * M);
            var L = (L0 + DL) * dr;
            L = L - Math.PI * 2 * INT(L / (Math.PI * 2));
            return INT(L / (Math.PI / 6));
        }
        function getLunarMonth11(y, tz) {
            var off = jdFromDate(31, 12, y) - 2415021;
            var k = INT(off / 29.530588853);
            var nm = getNewMoonDay(k, tz);
            if (getSunLongitude(nm, tz) >= 9) {
                nm = getNewMoonDay(k - 1, tz);
            }
            return nm;
        }
        function getLeapOffset(a11, tz) {
            var k = INT((a11 - 2415021.076998695) / 29.530588853 + 0.5);
            var last = 0, i = 1, arc = getSunLongitude(getNewMoonDay(k + i, tz), tz);
            do {
                last = arc;
                i++;
                arc = getSunLongitude(getNewMoonDay(k + i, tz), tz);
            } while (arc !== last && i < 14);
            return i - 1;
        }

        var tz = 7;
        var dayNumber = jdFromDate(dd, mm, yy);
        var k = INT((dayNumber - 2415021.076998695) / 29.530588853);
        var monthStart = getNewMoonDay(k + 1, tz);
        if (monthStart > dayNumber) {
            monthStart = getNewMoonDay(k, tz);
        }
        var a11 = getLunarMonth11(yy, tz);
        var b11 = a11;
        var lunarYear = yy;
        if (a11 >= monthStart) {
            a11 = getLunarMonth11(yy - 1, tz);
        } else {
            lunarYear = yy + 1;
            b11 = getLunarMonth11(yy + 1, tz);
        }
        var lunarDay = dayNumber - monthStart + 1;
        var diff = INT((monthStart - a11) / 29);
        var lunarLeap = 0;
        var lunarMonth = diff + 11;
        if (b11 - a11 > 365) {
            var leapDiff = getLeapOffset(a11, tz);
            if (diff >= leapDiff) {
                lunarMonth = diff + 10;
                if (diff === leapDiff) lunarLeap = 1;
            }
        }
        if (lunarMonth > 12) lunarMonth -= 12;
        if (lunarMonth >= 11 && diff < 4) lunarYear -= 1;

        var canList = ['Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý'];
        var chiList = ['Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi'];

        var canYear = canList[(lunarYear + 6) % 10];
        var chiYear = chiList[(lunarYear + 8) % 12];
        var leapText = lunarLeap === 1 ? ' nhuận' : '';

        var dStr = lunarDay < 10 ? '0' + lunarDay : '' + lunarDay;
        var mStr = lunarMonth < 10 ? '0' + lunarMonth : '' + lunarMonth;

        return 'Nhằm ngày ' + dStr + ' tháng ' + mStr + leapText + ' năm ' + canYear + ' ' + chiYear;
    };

    // Helper 1: Tìm phần tử hiển thị thực tế (bỏ qua triệt để màn mở đầu / cánh cửa 3D bị ẩn)
    var findVisibleTarget = function(selector) {
        if (!selector) return null;
        try {
            var list = document.querySelectorAll(selector);
            for (var i = 0; i < list.length; i++) {
                var el = list[i];
                if (el.closest('.mayhen_invitation_opening, .mayhen_invitation_envelope, #mayhen-door-stage, [id*="door-stage"], [class*="door_stage"], #POPUP8, [class*="_sr_cua"]')) {
                    continue;
                }
                var rect = el.getBoundingClientRect();
                var style = window.getComputedStyle(el);
                if (style.display !== 'none' && style.visibility !== 'hidden' && (rect.width > 0 || rect.height > 0 || el.getClientRects().length > 0)) {
                    return el;
                }
            }
            for (var j = 0; j < list.length; j++) {
                if (!list[j].closest('.mayhen_invitation_opening, .mayhen_invitation_sr_cua, [class*="opening"], [class*="door_stage"]')) {
                    return list[j];
                }
            }
            return list[0] || null;
        } catch (e) {
            return document.querySelector(selector);
        }
    };

    // Helper 2: Cuộn mượt mà độc lập, tính toán pixel chính xác 100% trong Iframe
    var smoothScrollToTarget = function(el, block) {
        if (!el) return;

        // Phá bỏ mọi lớp khóa cuộn trên html và body
        document.documentElement.classList.remove('mayhen_invitation_scroll_locked', 'scroll_locked', 'no-scroll', 'mayhen_invitation_sr_khoa');
        if (document.body) {
            document.body.classList.remove('mayhen_invitation_scroll_locked', 'scroll_locked', 'no-scroll', 'mayhen_invitation_sr_khoa');
            document.body.style.setProperty('overflow', 'visible', 'important');
            document.body.style.setProperty('overflow-y', 'visible', 'important');
        }

        // Giải phóng triệt để overflow: hidden của bất kỳ container cha nào trên cây DOM
        var p = el.parentElement;
        while (p && p !== document.body && p !== document.documentElement) {
            var cs = window.getComputedStyle(p);
            if (cs.overflow === 'hidden' || cs.overflowY === 'hidden') {
                p.style.setProperty('overflow', 'visible', 'important');
                p.style.setProperty('overflow-y', 'visible', 'important');
            }
            p = p.parentElement;
        }

        var rect = el.getBoundingClientRect();
        var currentScroll = window.pageYOffset || (document.documentElement ? document.documentElement.scrollTop : 0) || (document.body ? document.body.scrollTop : 0) || 0;
        var targetY = currentScroll + rect.top;

        if (block === 'center') {
            var winH = window.innerHeight || (document.documentElement ? document.documentElement.clientHeight : 667);
            targetY = targetY - (winH / 2) + (rect.height / 2);
        } else {
            targetY = Math.max(0, targetY - 24);
        }

        if (targetY < 0) targetY = 0;

        // Ưu tiên scrollIntoView tự nhiên của trình duyệt
        try {
            el.scrollIntoView({ behavior: 'smooth', block: block || 'center', inline: 'nearest' });
        } catch (e) {
            try {
                window.scrollTo({ top: targetY, behavior: 'smooth' });
            } catch (err) {
                window.scrollTo(0, targetY);
            }
        }

        // Dự phòng đa tầng cho mọi phiên bản trình duyệt (đặc biệt khi scrollIntoView bị can thiệp trong iframe)
        setTimeout(function() {
            var currentRect = el.getBoundingClientRect();
            var inView = currentRect.top >= -50 && currentRect.top <= (window.innerHeight || 667) * 0.85;
            if (!inView) {
                try {
                    window.scrollTo({ top: targetY, behavior: 'smooth' });
                } catch (e) {
                    window.scrollTo(0, targetY);
                }
                if (document.documentElement) {
                    try { document.documentElement.scrollTo({ top: targetY, behavior: 'smooth' }); } catch(e) { document.documentElement.scrollTop = targetY; }
                }
                if (document.body) {
                    try { document.body.scrollTo({ top: targetY, behavior: 'smooth' }); } catch(e) { document.body.scrollTop = targetY; }
                }
            }
        }, 80);
    };

    // Helper 3: Tìm kiếm section mục tiêu theo ID hoặc Step (1..10) chuẩn 10 Section của SKILL.md
    var findSectionTarget = function(secId, step) {
        secId = (secId || '').toString().toLowerCase().trim();
        step = parseInt(step, 10) || 0;

        // SECTION 1: TRANG BÌA CHÍNH (HERO COVER)
        if (secId === 'hero' || (secId === 'couple' && step <= 1) || step === 1) {
            return findVisibleTarget('.mayhen_invitation_hero, [data-mayhen-section*="hero"], [data-mayhen-section="couple"]');
        }

        var sectionMap = {
            // Section 1: Hero Cover
            'hero': ['.mayhen_invitation_hero', '[data-mayhen-section*="hero"]', '[data-mayhen-section="couple"]'],
            // Section 2: Love Story & Quote
            'story': ['.mayhen_invitation_story', '.mayhen_invitation_quote', '[data-mayhen-section*="story"]'],
            // Section 3: Family & Couple
            'parents': ['.mayhen_invitation_parents', '.mayhen_invitation_couple', '[data-mayhen-section*="parents"]', '[data-mayhen-section*="family"]'],
            'groom_family': ['.mayhen_invitation_family_groom_title', '[data-mayhen-section="groom_family"]', '.mayhen_invitation_parents'],
            'bride_family': ['.mayhen_invitation_family_bride_title', '[data-mayhen-section="bride_family"]', '.mayhen_invitation_parents'],
            'couple': ['.mayhen_invitation_couple', '.mayhen_invitation_parents', '.mayhen_invitation_hero'],
            // Section 4: Countdown & Calendar
            'countdown_calendar': ['.mayhen_invitation_countdown_calendar', '.mayhen_invitation_countdown', '.mayhen_invitation_calendar', '[data-mayhen-section*="countdown_calendar"]'],
            // Section 5: Events & Maps
            'events': ['.mayhen_invitation_events', '.mayhen_invitation_maps', '[data-mayhen-section*="events"]', '[data-mayhen-section*="wedding_event"]'],
            // Section 6: Wedding Timeline
            'timeline': ['.mayhen_invitation_timeline', '[data-mayhen-section*="timeline"]'],
            // Section 7: Dresscode
            'dresscode': ['.mayhen_invitation_dresscode', '[data-mayhen-section*="dresscode"]'],
            // Section 8: Album 10 Photos
            'album': ['.mayhen_invitation_gallery', '[data-mayhen-section*="album"]', '[data-mayhen-section*="gallery"]'],
            'gallery': ['.mayhen_invitation_gallery', '[data-mayhen-section*="gallery"]', '[data-mayhen-section*="album"]'],
            // Section 9: Wedding Gift & VietQR
            'gift': ['.mayhen_invitation_gift', '[data-mayhen-section*="gift"]'],
            // Section 10: Interactive, RSVP, Wishes & Ending
            'ending': ['.mayhen_invitation_interactive_ending', '.mayhen_invitation_ending', '.mayhen_invitation_rsvp', '.mayhen_invitation_wishes', '[data-mayhen-section*="ending"]', '[data-mayhen-section*="rsvp"]'],
            'rsvp': ['.mayhen_invitation_rsvp', '.mayhen_invitation_interactive_ending'],
            'wishes': ['.mayhen_invitation_wishes', '.mayhen_invitation_interactive_ending']
        };

        // 1. Tìm theo ánh xạ map
        if (sectionMap[secId]) {
            for (var i = 0; i < sectionMap[secId].length; i++) {
                var el = findVisibleTarget(sectionMap[secId][i]);
                if (el) return el;
            }
        }

        // 2. Tìm theo data-mayhen-section trực tiếp
        if (secId) {
            var directEl = findVisibleTarget('[data-mayhen-section="' + secId + '"], [data-mayhen-section*="' + secId + '"]');
            if (directEl) return directEl;
        }

        // 3. Fallback theo số thứ tự step (1..10)
        var standardStepSelectors = [
            '.mayhen_invitation_hero, [data-mayhen-section*="hero"], [data-mayhen-section="couple"]',
            '.mayhen_invitation_story, [data-mayhen-section*="story"]',
            '.mayhen_invitation_parents, [data-mayhen-section*="parents"], [data-mayhen-section*="family"]',
            '.mayhen_invitation_countdown_calendar, .mayhen_invitation_countdown, .mayhen_invitation_calendar, [data-mayhen-section*="countdown_calendar"]',
            '.mayhen_invitation_events, [data-mayhen-section*="events"], [data-mayhen-section*="wedding_event"]',
            '.mayhen_invitation_timeline, [data-mayhen-section*="timeline"]',
            '.mayhen_invitation_dresscode, [data-mayhen-section*="dresscode"]',
            '.mayhen_invitation_gallery, [data-mayhen-section*="album"], [data-mayhen-section*="gallery"]',
            '.mayhen_invitation_gift, [data-mayhen-section*="gift"]',
            '.mayhen_invitation_interactive_ending, .mayhen_invitation_ending, .mayhen_invitation_rsvp, .mayhen_invitation_wishes, [data-mayhen-section*="ending"]'
        ];

        if (step >= 1 && step <= standardStepSelectors.length) {
            var stepEl = findVisibleTarget(standardStepSelectors[step - 1]);
            if (stepEl) return stepEl;
        }

        return null;
    };

    // Helper 4: Tìm kiếm phần tử theo Key dữ liệu (Chuẩn 100% Class BEM & data-sync-target của SKILL.md)
    var findFieldTarget = function(rawKey, step) {
        if (!rawKey) return null;
        var cleanKey = (rawKey || '').toString().trim().replace(/^wedding\./, '').replace(/^extra_data\./, '');
        step = parseInt(step, 10) || 0;
        var targetEl = null;

        // SECTION 1: TRANG BÌA CHÍNH (HERO COVER)
        if (cleanKey === 'ceremony_type') {
            targetEl = findVisibleTarget('.mayhen_invitation_ladi_headline_ceremony_type, [data-sync-target="ceremony_type"]');
        } else if (cleanKey === 'groom_name') {
            targetEl = findVisibleTarget('.mayhen_invitation_hero .mayhen_invitation_ladi_headline_name_groom, .mayhen_invitation_groom_name, [data-sync-target="groom_name"]');
        } else if (cleanKey === 'bride_name') {
            targetEl = findVisibleTarget('.mayhen_invitation_hero .mayhen_invitation_ladi_headline_name_bride, .mayhen_invitation_bride_name, [data-sync-target="bride_name"]');
        } else if (cleanKey === 'hero_photo_url' || cleanKey === 'cover_photo_url') {
            targetEl = findVisibleTarget('.mayhen_invitation_hero_media, .mayhen_invitation_hero .mayhen_invitation_ladi_image, [data-sync-target="hero_photo_url"], [data-sync-target="cover_photo_url"]');
        } else if (cleanKey === 'wedding_date' || cleanKey === 'wedding_date_digits') {
            if (step === 4) {
                targetEl = findVisibleTarget('.mayhen_invitation_calendar_selected_day, .mayhen_invitation_calendar, .mayhen_invitation_countdown_calendar');
            } else if (step === 5) {
                targetEl = findVisibleTarget('.mayhen_invitation_party_date, .mayhen_invitation_event_card_party');
            }
            if (!targetEl) {
                targetEl = findVisibleTarget('.mayhen_invitation_ladi_headline_wedding_day, [data-sync-target="wedding_date_digits"], [data-sync-target="wedding_date"], .mayhen_invitation_calendar_selected_day');
            }
        } else if (cleanKey === 'wedding_lunar_date') {
            targetEl = findVisibleTarget('.mayhen_invitation_ladi_paragraph_lunar_calendar, [data-sync-target="wedding_lunar_date"]');
        } else if (cleanKey === 'slogan') {
            targetEl = findVisibleTarget('.mayhen_invitation_ladi_paragraph_slogan');

        // SECTION 2: LỜI NGỎ & CHUYỆN TÌNH YÊU (LOVE STORY & QUOTE)
        } else if (cleanKey === 'story_title') {
            targetEl = findVisibleTarget('.mayhen_invitation_ladi_headline_story, [data-sync-target="story_title"]');
        } else if (cleanKey === 'save_date_photo_url') {
            targetEl = findVisibleTarget('.mayhen_invitation_story_img, [data-sync-target="save_date_photo_url"]');
        } else if (cleanKey === 'story_subtitle') {
            targetEl = findVisibleTarget('.mayhen_invitation_story_subtitle, [data-sync-target="story_subtitle"]');
        } else if (cleanKey === 'couple_quote' || cleanKey === 'quote') {
            targetEl = findVisibleTarget('.mayhen_invitation_quote_text, [data-sync-target="couple_quote"]');
        } else if (cleanKey === 'story_content') {
            targetEl = findVisibleTarget('.mayhen_invitation_story_content, [data-sync-target="story_content"]');

        // SECTION 3: SONG THÂN & ĐÔI UYÊN ƯƠNG (FAMILY & COUPLE)
        } else if (cleanKey === 'groom_father') {
            targetEl = findVisibleTarget('.mayhen_invitation_family_groom_father, [data-sync-target="groom_father"]');
        } else if (cleanKey === 'groom_mother') {
            targetEl = findVisibleTarget('.mayhen_invitation_family_groom_mother, [data-sync-target="groom_mother"]');
        } else if (cleanKey === 'groom_parents_address') {
            targetEl = findVisibleTarget('.mayhen_invitation_family_groom_address, [data-sync-target="groom_parents_address"]');
        } else if (cleanKey === 'bride_father') {
            targetEl = findVisibleTarget('.mayhen_invitation_family_bride_father, [data-sync-target="bride_father"]');
        } else if (cleanKey === 'bride_mother') {
            targetEl = findVisibleTarget('.mayhen_invitation_family_bride_mother, [data-sync-target="bride_mother"]');
        } else if (cleanKey === 'bride_parents_address') {
            targetEl = findVisibleTarget('.mayhen_invitation_family_bride_address, [data-sync-target="bride_parents_address"]');
        } else if (cleanKey === 'groom_photo_url') {
            targetEl = findVisibleTarget('.mayhen_invitation_groom_photo, [data-sync-target="groom_photo_url"]');
        } else if (cleanKey === 'groom_bio') {
            targetEl = findVisibleTarget('.mayhen_invitation_groom_bio, [data-sync-target="groom_bio"]');
        } else if (cleanKey === 'bride_photo_url') {
            targetEl = findVisibleTarget('.mayhen_invitation_bride_photo, [data-sync-target="bride_photo_url"]');
        } else if (cleanKey === 'bride_bio') {
            targetEl = findVisibleTarget('.mayhen_invitation_bride_bio, [data-sync-target="bride_bio"]');

        // SECTION 4: ĐẾM NGƯỢC & LỊCH THÁNG (COUNTDOWN & CALENDAR)
        } else if (cleanKey === 'event_target_time' || cleanKey.indexOf('countdown') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_countdown, .mayhen_invitation_countdown_calendar');
        } else if (cleanKey === 'calendar_month_year' || cleanKey.indexOf('calendar') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_calendar_month_year, .mayhen_invitation_calendar, [data-sync-target="calendar_month_year"]');

        // SECTION 5: THÔNG TIN SỰ KIỆN & BẢN ĐỒ (EVENTS & MAPS)
        } else if (cleanKey === 'party_time') {
            targetEl = findVisibleTarget('.mayhen_invitation_party_time, [data-sync-target="party_time"]');
        } else if (cleanKey === 'party_venue') {
            targetEl = findVisibleTarget('.mayhen_invitation_party_venue, [data-sync-target="party_venue"]');
        } else if (cleanKey === 'event_party_address' || cleanKey === 'party_address') {
            targetEl = findVisibleTarget('.mayhen_invitation_party_address, .mayhen_invitation_map_address_text, [data-sync-target="event_party_address"]');
        } else if (cleanKey === 'ceremony_time') {
            targetEl = findVisibleTarget('.mayhen_invitation_ceremony_bride_time, [data-sync-target="ceremony_time"]');
        } else if (cleanKey === 'ceremony_address') {
            targetEl = findVisibleTarget('.mayhen_invitation_ceremony_bride_address, [data-sync-target="ceremony_address"]');
        } else if (cleanKey === 'ceremony_groom_time') {
            targetEl = findVisibleTarget('.mayhen_invitation_ceremony_groom_time, [data-sync-target="ceremony_groom_time"]');
        } else if (cleanKey === 'ceremony_groom_address') {
            targetEl = findVisibleTarget('.mayhen_invitation_ceremony_groom_address, [data-sync-target="ceremony_groom_address"]');
        } else if (cleanKey === 'event_party_map_link' || cleanKey.indexOf('map') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_map_box, .mayhen_invitation_map_iframe, .mayhen_invitation_map_toggle_btn');

        // SECTION 6: LỊCH TRÌNH HÔN LỄ (WEDDING TIMELINE)
        } else if (cleanKey.indexOf('timeline') !== -1) {
            var tMatch = cleanKey.match(/timeline\.(\d+)/);
            var tIdx = tMatch ? parseInt(tMatch[1], 10) : null;
            if (tIdx !== null) {
                targetEl = findVisibleTarget('[data-sync-target="timeline.' + tIdx + '.time"], [data-sync-target="timeline.' + tIdx + '.title"]');
                if (!targetEl) {
                    var tlItems = document.querySelectorAll('.mayhen_invitation_timeline_item');
                    if (tlItems && tlItems[tIdx]) targetEl = tlItems[tIdx];
                }
            }
            if (!targetEl) {
                targetEl = findVisibleTarget('.mayhen_invitation_timeline_list, .mayhen_invitation_timeline, [data-mayhen-section*="timeline"]');
            }

        // SECTION 7: QUY ĐỊNH TRANG PHỤC (DRESSCODE)
        } else if (cleanKey.indexOf('dresscode_colors') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_dresscode_swatches, .mayhen_invitation_dresscode');
        } else if (cleanKey === 'dresscode_note' || cleanKey.indexOf('dresscode') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_dresscode_note, [data-sync-target="dresscode_note"], .mayhen_invitation_dresscode');

        // SECTION 8: KHOẢNH KHẮC HẠNH PHÚC (ALBUM 10 PHOTOS)
        } else if (cleanKey.indexOf('gallery') !== -1 || cleanKey.indexOf('album') !== -1) {
            var gMatch = cleanKey.match(/(?:gallery|album|photo)[_.]?(\d+)/i);
            var gIdx = gMatch ? parseInt(gMatch[1], 10) : null;
            if (gIdx !== null) {
                targetEl = findVisibleTarget('[data-sync-target="gallery.' + gIdx + '"], .mayhen_invitation_gallery_item[data-index="' + gIdx + '"]');
                if (!targetEl) {
                    var gItems = document.querySelectorAll('.mayhen_invitation_gallery_item');
                    if (gItems && gItems[gIdx]) targetEl = gItems[gIdx];
                }
            }
            if (!targetEl) {
                targetEl = findVisibleTarget('.mayhen_invitation_gallery_wrap, .mayhen_invitation_gallery, [data-mayhen-section*="album"]');
            }

        // SECTION 9: HỘP MỪNG CƯỚI & VIETQR (WEDDING GIFT & VIETQR)
        } else if (cleanKey === 'qr_groom_image') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_qr_groom, [data-sync-target="qr_groom_image"]');
        } else if (cleanKey === 'groom_bank_name') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_bank_name_groom, [data-sync-target="groom_bank_name"]');
        } else if (cleanKey === 'groom_bank_account') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_account_number_groom, [data-sync-target="groom_bank_account"]');
        } else if (cleanKey === 'groom_account_name' || cleanKey === 'groom_bank_holder') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_account_holder_groom, [data-sync-target="groom_account_name"]');
        } else if (cleanKey === 'qr_bride_image') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_qr_bride, [data-sync-target="qr_bride_image"]');
        } else if (cleanKey === 'bride_bank_name') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_bank_name_bride, [data-sync-target="bride_bank_name"]');
        } else if (cleanKey === 'bride_bank_account') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_account_number_bride, [data-sync-target="bride_bank_account"]');
        } else if (cleanKey === 'bride_account_name' || cleanKey === 'bride_bank_holder') {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_account_holder_bride, [data-sync-target="bride_account_name"]');
        } else if (cleanKey.indexOf('gift') !== -1 || cleanKey.indexOf('banking') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_gift_box, .mayhen_invitation_gift, [data-mayhen-section*="gift"]');

        // SECTION 10: TƯƠNG TÁC, RSVP, LƯU BÚT & CẢM ƠN
        } else if (cleanKey === 'thank_you_title') {
            targetEl = findVisibleTarget('.mayhen_invitation_ending_title, [data-sync-target="thank_you_title"]');
        } else if (cleanKey === 'thank_you_quote' || cleanKey.indexOf('thank_you') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_ending_text, [data-sync-target="thank_you_quote"]');
        } else if (cleanKey.indexOf('signature') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_signature, .mayhen_invitation_signature_open_btn');
        } else if (cleanKey.indexOf('rsvp') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_rsvp_form, .mayhen_invitation_rsvp');
        } else if (cleanKey.indexOf('wish') !== -1) {
            targetEl = findVisibleTarget('.mayhen_invitation_wish_form, .mayhen_invitation_wishes');
        }

        // Tự động mở hộp quà nếu đang tìm kiếm thông tin mừng cưới
        if (cleanKey.indexOf('qr') !== -1 || cleanKey.indexOf('bank') !== -1 || cleanKey.indexOf('gift') !== -1) {
            try {
                var giftBox = document.querySelector('.mayhen_invitation_gift_box, [class*="gift_box"], [class*="hop_qua"]');
                if (giftBox) giftBox.click();
                var qrWrap = document.querySelector('.mayhen_invitation_gift_card_groom, .mayhen_invitation_gift_card_bride, [class*="gift_card"], [class*="sr_qr"]');
                if (qrWrap && qrWrap.parentElement) {
                    qrWrap.parentElement.style.setProperty('display', 'flex', 'important');
                    qrWrap.parentElement.style.setProperty('opacity', '1', 'important');
                    qrWrap.parentElement.style.setProperty('visibility', 'visible', 'important');
                }
            } catch (e) {}
        }

        // Fallback: Tìm bằng data-sync-target trực tiếp
        if (!targetEl) {
            targetEl = findVisibleTarget('[data-sync-target="' + rawKey + '"], [data-sync-target="' + cleanKey + '"], [data-sync-target*="' + cleanKey + '"]');
        }

        return targetEl;
    };

    // Hàm thực thi Cuộn Section
    var executeScrollToSection = function(secId, step) {
        secId = (secId || '').toString().toLowerCase().trim();
        step = parseInt(step, 10) || 0;

        if (secId === 'hero' || (secId === 'couple' && step <= 1) || step === 1) {
            try {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } catch (e) {
                window.scrollTo(0, 0);
            }
            if (document.documentElement) {
                try { document.documentElement.scrollTo({ top: 0, behavior: 'smooth' }); } catch(e) { document.documentElement.scrollTop = 0; }
            }
            if (document.body) {
                try { document.body.scrollTo({ top: 0, behavior: 'smooth' }); } catch(e) { document.body.scrollTop = 0; }
            }
            return;
        }

        var target = findSectionTarget(secId, step);
        if (target) {
            if (secId === 'gift' || step === 9) {
                try {
                    var giftBoxEl = document.querySelector('.mayhen_invitation_gift_box, [class*="gift_box"], [class*="hop_qua"]');
                    if (giftBoxEl) giftBoxEl.click();
                    var qrWrapEl = document.querySelector('.mayhen_invitation_gift_card_groom, .mayhen_invitation_gift_card_bride, [class*="gift_card"], [class*="sr_qr"]');
                    if (qrWrapEl && qrWrapEl.parentElement) {
                        qrWrapEl.parentElement.style.setProperty('display', 'flex', 'important');
                        qrWrapEl.parentElement.style.setProperty('opacity', '1', 'important');
                        qrWrapEl.parentElement.style.setProperty('visibility', 'visible', 'important');
                    }
                } catch (e) {}
            }
            var scrollEl = target.closest('section, article, [class*="_sec"], [class*="_card"], [class*="_flow"]') || target;
            smoothScrollToTarget(scrollEl, 'start');
        }
    };

    // Hàm thực thi Cuộn Target và Highlight
    var executeScrollToTarget = function(rawKey, action, step) {
        if (!rawKey) return;
        var targetEl = findFieldTarget(rawKey, step);

        if (targetEl) {
            smoothScrollToTarget(targetEl, 'center');

            // Gắn class highlight hiệu ứng vàng kim Quiet Luxury
            document.querySelectorAll('.mayhen_editor_target_highlight').forEach(function(el) {
                el.classList.remove('mayhen_editor_target_highlight');
            });
            void targetEl.offsetWidth; // Force reflow
            targetEl.classList.add('mayhen_editor_target_highlight');

            setTimeout(function() {
                targetEl.classList.remove('mayhen_editor_target_highlight');
            }, 2000);
        }
    };

    // Gắn NGAY LẬP TỨC lên window để trang Studio Editor cha gọi tức thời (Dual Channel Direct Call)
    window.__mayhenScrollToSection = executeScrollToSection;
    window.__mayhenScrollToTarget = executeScrollToTarget;
    window.__mayhenSmoothScroll = smoothScrollToTarget;
    window.__mayhenFindVisibleTarget = findVisibleTarget;
    window.__mayhenFindFieldTarget = findFieldTarget;
    window.__mayhenFindSectionTarget = findSectionTarget;

    // Cập nhật liên kết Google Calendar có sẵn trên mẫu theo dữ liệu đang nhập.
    // Chỉ thay phần đang khớp giá trị cũ, nên liên kết của sự kiện khác không bị ghi đè.
    function syncCalendarLinks(key, previousVal, nextVal) {
        var previous = (previousVal || '').toString().trim();
        var next = (nextVal || '').toString().trim();
        if (!previous || !next || previous === next) return;

        var textKeys = ['groom_name', 'bride_name'];
        var placeKeys = ['party_venue', 'event_party_venue', 'event_party_address', 'party_address'];
        var isDate = key === 'wedding_date' || key === 'event_party_date';
        var isTime = key === 'party_time' || key === 'event_party_time' || key === 'event_target_time';
        var pad2 = function(n) { return String(n).padStart(2, '0'); };

        document.querySelectorAll('a[href*="calendar.google.com"]').forEach(function(link) {
            var url = new URL(link.href);
            var replaceIn = function(param) {
                var current = url.searchParams.get(param);
                if (current) url.searchParams.set(param, current.split(previous).join(next));
            };

            if (textKeys.indexOf(key) !== -1) {
                replaceIn('text');
                replaceIn('details');
            } else if (placeKeys.indexOf(key) !== -1) {
                replaceIn('location');
                replaceIn('details');
            } else if (isDate || isTime) {
                var range = (url.searchParams.get('dates') || '').split('/');
                var parse = function(stamp) {
                    var m = /^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z?)$/.exec(stamp || '');
                    if (!m) return null;
                    var ms = Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4], +m[5], +m[6]);
                    // Đưa về "giờ Việt Nam" biểu diễn bằng trường UTC
                    return { local: m[7] ? ms + 7 * 3600000 : ms, zulu: m[7] === 'Z' };
                };
                var start = parse(range[0]);
                var end = parse(range[1]);
                if (!start || !end) return;

                var iso = new Date(start.local).toISOString();
                var date = iso.slice(0, 10);
                var time = iso.slice(11, 16);
                if (isDate) {
                    if (date !== previous || !/^\d{4}-\d{2}-\d{2}$/.test(next)) return;
                    date = next;
                } else {
                    if (time !== previous || !/^\d{2}:\d{2}$/.test(next)) return;
                    time = next;
                }

                var newStart = Date.parse(date + 'T' + time + ':00Z');
                if (isNaN(newStart)) return;
                var format = function(localMs, zulu) {
                    var d = new Date(zulu ? localMs - 7 * 3600000 : localMs);
                    return d.getUTCFullYear() + pad2(d.getUTCMonth() + 1) + pad2(d.getUTCDate())
                        + 'T' + pad2(d.getUTCHours()) + pad2(d.getUTCMinutes()) + '00' + (zulu ? 'Z' : '');
                };
                url.searchParams.set('dates', format(newStart, start.zulu) + '/' + format(newStart + (end.local - start.local), end.zulu));
            } else {
                return;
            }

            link.href = url.toString();
        });
    }

    function handleSyncInput(key, val) {
        if (key === undefined || key === null) return;
        val = val !== undefined && val !== null ? val : '';

            // Chuẩn hóa key: loại bỏ wedding. hoặc extra_data.
            var cleanKey = key.replace(/^wedding\./, '').replace(/^extra_data\./, '');
            var previousVal = window.__MAYHEN_LOCAL_STATE[cleanKey];
            window.__MAYHEN_LOCAL_STATE[cleanKey] = val;
            try {
                syncCalendarLinks(cleanKey, previousVal, val);
            } catch (e) {}

            if (cleanKey === 'engagement_date') {
                var engagementLunar = calcVietnameseLunar(val);
                if (engagementLunar) {
                    document.querySelectorAll('[data-sync-target="engagement_lunar_date"]').forEach(function(el) {
                        var wrapped = (el.textContent || '').trim().startsWith('(');
                        el.textContent = wrapped ? '(' + engagementLunar + ')' : engagementLunar;
                    });
                }
            }

            // Xây dựng danh sách selector bao gồm cả alias tương thích giữa các mẫu
            var aliasList = [key, cleanKey, 'wedding.' + cleanKey, 'extra_data.' + cleanKey];
            var aliasesMap = {
                'groom_bank_account': ['groom_account_number'],
                'groom_account_number': ['groom_bank_account'],
                'bride_bank_account': ['bride_account_number'],
                'bride_account_number': ['bride_bank_account'],
                'groom_bank_holder': ['groom_account_name'],
                'groom_account_name': ['groom_bank_holder'],
                'bride_bank_holder': ['bride_account_name'],
                'bride_account_name': ['bride_bank_holder'],
                'event_party_address': ['party_address'],
                'party_address': ['event_party_address'],
                'party_venue': ['event_party_venue'],
                'event_party_venue': ['party_venue'],
                'event_party_time': ['party_time'],
                'party_time': ['event_party_time'],
                'groom_party_time': ['groom_ceremony_time'],
                'bride_party_time': ['bride_ceremony_time'],
                'groom_party_address': ['groom_ceremony_address'],
                'bride_party_address': ['bride_ceremony_address'],
                'event_party_date': ['wedding_date', 'groom_party_date', 'bride_party_date'],
                'wedding_date': ['event_party_date', 'groom_party_date', 'bride_party_date', 'wedding_date_digits'],
                'wedding_date_digits': ['wedding_date', 'event_party_date'],
                'event_party_lunar': ['groom_party_lunar', 'bride_party_lunar', 'bride_ceremony_lunar', 'wedding_lunar_date'],
                'wedding_lunar_date': ['event_party_lunar', 'groom_party_lunar', 'bride_party_lunar'],
                'hero_photo_url': ['cover_photo_url'],
                'cover_photo_url': ['hero_photo_url'],
                'save_date_photo_url': ['couple_photo_url'],
                'couple_photo_url': ['save_date_photo_url'],
                'qr_groom_image': ['groom_qr_url'],
                'groom_qr_url': ['qr_groom_image'],
                'qr_bride_image': ['bride_qr_url'],
                'bride_qr_url': ['qr_bride_image'],
                'couple_quote': ['quote', 'story', 'love_quote'],
                'quote': ['couple_quote'],
                'story': ['couple_quote'],
                'thank_you_title': ['ending_title'],
                'ending_title': ['thank_you_title'],
                'thank_you_quote': ['ending_text'],
                'ending_text': ['thank_you_quote'],
                'event_target_time': ['countdown_time'],
                'countdown_time': ['event_target_time']
            };

            if (aliasesMap[cleanKey]) {
                aliasesMap[cleanKey].forEach(function(ak) {
                    aliasList.push(ak);
                    aliasList.push('wedding.' + ak);
                    aliasList.push('extra_data.' + ak);
                });
            }

            var uniqueAliases = [];
            aliasList.forEach(function(item) {
                if (uniqueAliases.indexOf(item) === -1) uniqueAliases.push(item);
            });

            var selector = uniqueAliases.map(function(k) { return '[data-sync-target="' + k + '"]'; }).join(', ');
            var targets = document.querySelectorAll(selector);

            targets.forEach(function(el) {
                if (window.__MAYHEN_ACTIVE_INLINE_EL && (el === window.__MAYHEN_ACTIVE_INLINE_EL || el.contains(window.__MAYHEN_ACTIVE_INLINE_EL))) {
                    return;
                }
                if (cleanKey === 'dresscode_colors' || el.classList.contains('mayhen_invitation_dresscode_swatches')) {
                    return;
                }
                var isUppercase = el.getAttribute('data-sync-transform') === 'uppercase' || 
                                  el.classList.contains('uppercase') || 
                                  el.classList.contains('ladi-headline-uppercase');
                var displayVal = isUppercase ? (val || '').toUpperCase() : val;

                if (el.tagName === 'IMG') {
                    if (val && val.indexOf('motdoi.com') === -1 && val.indexOf('ladicdn.com') === -1) {
                        var resolved = resolveUrl(val);
                        if (resolved) el.src = resolved;
                    }
                } else if (el.tagName === 'A' && (cleanKey.indexOf('map_url') !== -1 || cleanKey.indexOf('map_link') !== -1)) {
                    try {
                        var mapUrl = new URL(val, window.location.origin);
                        if (mapUrl.protocol === 'https:' || mapUrl.protocol === 'http:') el.href = mapUrl.href;
                    } catch (e) {}
                } else if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                    el.value = val;
                } else {
                    if (cleanKey.indexOf('photo') !== -1 || cleanKey.indexOf('image') !== -1 || cleanKey.indexOf('cover') !== -1 || cleanKey.indexOf('gallery') !== -1 || cleanKey.indexOf('album') !== -1 || cleanKey.indexOf('qr') !== -1 || cleanKey.indexOf('triptych') !== -1) {
                        if (val && val.indexOf('motdoi.com') === -1 && val.indexOf('ladicdn.com') === -1) {
                            var bgUrl = resolveUrl(val);
                            if (bgUrl) {
                                el.style.setProperty('background-image', 'url("' + bgUrl + '")', 'important');
                                el.style.removeProperty('display');
                                var parentEl = el.closest('.ladi-element');
                                if (parentEl) parentEl.style.removeProperty('display');
                                var parentGrp = el.closest('[id*="GROUP"]');
                                if (parentGrp) parentGrp.style.removeProperty('display');
                                var giftSection = document.querySelector('[data-mayhen-section="gift"], #SECTION27');
                                if (giftSection) giftSection.style.removeProperty('display');
                            }
                        } else if (!val && cleanKey.indexOf('qr') !== -1) {
                            el.style.setProperty('background-image', 'none', 'important');
                            var parentEl = el.closest('.ladi-element');
                            if (parentEl) parentEl.style.setProperty('display', 'none', 'important');
                            var parentGrp = el.closest('[id*="GROUP"]');
                            if (parentGrp) parentGrp.style.setProperty('display', 'none', 'important');
                        }
                    } else if (!el.querySelector('[data-sync-target]')) {
                        el.textContent = displayVal;
                    } else {
                        // Thẻ bao có chứa thẻ con [data-sync-target]: chỉ cập nhật các text node trực tiếp ngoài thẻ con
                        Array.from(el.childNodes).forEach(function(child) {
                            if (child.nodeType === 3 && child.nodeValue && child.nodeValue.trim().length > 2) {
                                child.nodeValue = ' ' + displayVal;
                            }
                        });
                    }
                }
            });

            // Đồng bộ định dạng ngày cưới nếu là wedding_date hoặc event_party_date
            var isDateKey = (cleanKey === 'wedding_date' || cleanKey === 'event_party_date');
            var isTimeKey = (cleanKey === 'event_target_time' || cleanKey === 'party_time' || cleanKey === 'event_party_time');

            if (isDateKey) {
                try {
                    var d, m, y, parsedDate;
                    if (val && typeof val === 'string' && val.indexOf('-') !== -1) {
                        var parts = val.trim().split('-');
                        y = parseInt(parts[0], 10);
                        m = String(parseInt(parts[1], 10)).padStart(2, '0');
                        d = String(parseInt(parts[2], 10)).padStart(2, '0');
                        parsedDate = new Date(y, parseInt(m, 10) - 1, parseInt(d, 10));
                    } else if (val && typeof val === 'string' && val.indexOf('/') !== -1) {
                        var parts = val.trim().split('/');
                        d = String(parseInt(parts[0], 10)).padStart(2, '0');
                        m = String(parseInt(parts[1], 10)).padStart(2, '0');
                        y = parseInt(parts[2], 10);
                        parsedDate = new Date(y, parseInt(m, 10) - 1, parseInt(d, 10));
                    } else {
                        parsedDate = new Date(val);
                        if (!isNaN(parsedDate.getTime())) {
                            d = String(parsedDate.getDate()).padStart(2, '0');
                            m = String(parsedDate.getMonth() + 1).padStart(2, '0');
                            y = parsedDate.getFullYear();
                        }
                    }

                    if (parsedDate && !isNaN(parsedDate.getTime())) {
                        var weekdays = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
                        var wName = weekdays[parsedDate.getDay()] || 'Chủ Nhật';

                        document.querySelectorAll('[data-sync-target="wedding_date"], [data-sync-target="wedding_date_digits"]').forEach(function(el) {
                            var cur = el.textContent || '';
                            if (cur.indexOf('/') !== -1) {
                                el.textContent = d + '/' + m + '/' + y;
                            } else {
                                el.textContent = d + ' . ' + m + ' . ' + y;
                            }
                        });

                        document.querySelectorAll('[data-sync-target="wedding_day"]').forEach(function(el) { el.textContent = d; });
                        document.querySelectorAll('[data-sync-target="wedding_month"]').forEach(function(el) { el.textContent = m; });
                        document.querySelectorAll('[data-sync-target="wedding_year"]').forEach(function(el) { el.textContent = y; });
                        document.querySelectorAll('[data-sync-target="wedding_weekday"]').forEach(function(el) { el.textContent = wName; });
                        document.querySelectorAll('[data-sync-target="wedding_date_full"]').forEach(function(el) {
                            el.textContent = wName + ' ' + d + '.' + m + '.' + y;
                        });

                        // Cập nhật toàn bộ các tiêu đề tháng/năm của lịch cưới
                        document.querySelectorAll('[data-sync-target="calendar_month_year"], .mayhen_invitation_calendar_month_year').forEach(function(el) {
                            el.innerHTML = 'Tháng <span data-sync-target="wedding_month">' + m + '</span> · <span data-sync-target="wedding_year">' + y + '</span>';
                        });

                        // Tự động vẽ lại Lịch Cưới tương ứng tháng/năm/ngày đã chọn (Realtime Calendar Sync)
                        if (typeof window.renderMayhenWeddingCalendar === 'function') {
                            window.renderMayhenWeddingCalendar(parsedDate);
                        } else {
                            var calGrid = document.querySelector('[data-sync-target="wedding_calendar"]') ||
                                          document.querySelector('.mayhen_invitation_calendar_body') ||
                                          document.querySelector('.mayhen_invitation_calendar');
                            if (calGrid) {
                                var yr = parsedDate.getFullYear();
                                var mo = parsedDate.getMonth();
                                var tgt = parsedDate.getDate();
                                var tot = new Date(yr, mo + 1, 0).getDate();
                                var prevTot = new Date(yr, mo, 0).getDate();
                                var fst = (new Date(yr, mo, 1).getDay() + 6) % 7; // Chuẩn thứ Hai đầu tuần (Monday-first)
                                var calHtml = '';
                                for (var ei = fst - 1; ei >= 0; ei--) {
                                    calHtml += '<div class="mayhen_invitation_calendar_day mayhen_invitation_empty">' + (prevTot - ei) + '</div>';
                                }
                                for (var di = 1; di <= tot; di++) {
                                    var cls = 'mayhen_invitation_calendar_day' + (di === tgt ? ' mayhen_invitation_selected mayhen_invitation_cal_selected_bob mayhen_invitation_calendar_selected_day' : '');
                                    calHtml += '<div class="' + cls + '">' + di + '</div>';
                                }
                                var totalCells = fst + tot;
                                var rem = totalCells % 7;
                                var nxt = rem === 0 ? 0 : 7 - rem;
                                for (var ni = 1; ni <= nxt; ni++) {
                                    calHtml += '<div class="mayhen_invitation_calendar_day mayhen_invitation_empty">' + ni + '</div>';
                                }
                                calGrid.innerHTML = calHtml;
                                calGrid.dataset.date = yr + '-' + m + '-' + d;
                            }
                        }

                        // Tự động tính và đồng bộ ngày Âm lịch nếu có thay đổi ngày cưới
                        var calculatedLunar = calcVietnameseLunar(val);
                        if (calculatedLunar) {
                            window.__MAYHEN_LOCAL_STATE['wedding_lunar_date'] = calculatedLunar;
                            document.querySelectorAll('[data-sync-target="wedding_lunar_date"], [data-sync-target="event_party_lunar"], [data-sync-target="lunar_date"], [data-sync-target="wedding_date_lunar"]').forEach(function(el) {
                                var curText = el.textContent || '';
                                if (curText.trim().startsWith('(') && curText.trim().endsWith(')')) {
                                    el.textContent = '(' + calculatedLunar + ')';
                                } else {
                                    el.textContent = calculatedLunar;
                                }
                            });
                        }
                    }
                } catch (e) {}
            }

            // Đồng bộ đồng hồ đếm ngược khi thay đổi ngày cưới hoặc giờ mục tiêu đếm ngược (Realtime Countdown Sync)
            if (isDateKey || isTimeKey) {
                try {
                    var curDateVal = window.__MAYHEN_LOCAL_STATE['wedding_date'] || window.__MAYHEN_LOCAL_STATE['event_party_date'];
                    var curTimeVal = window.__MAYHEN_LOCAL_STATE['event_target_time'] || window.__MAYHEN_LOCAL_STATE['party_time'] || window.__MAYHEN_LOCAL_STATE['event_party_time'];

                    var cdEl = document.querySelector('[data-countdown]');
                    var baseTargetIso = cdEl ? cdEl.getAttribute('data-countdown') : null;

                    // Giá trị sẵn có trên mẫu, quy về giờ Việt Nam (không phụ thuộc múi giờ máy người xem)
                    var baseVnIso = '';
                    if (baseTargetIso) {
                        var baseMs = new Date(baseTargetIso).getTime();
                        if (!isNaN(baseMs)) {
                            baseVnIso = new Date(baseMs + 7 * 3600000).toISOString();
                        }
                    }
                    if (!curTimeVal) {
                        curTimeVal = baseVnIso ? baseVnIso.slice(11, 16) : '18:00';
                    }

                    var targetY, targetM, targetD, targetH = 18, targetMin = 0;
                    if (curTimeVal && typeof curTimeVal === 'string' && curTimeVal.indexOf(':') !== -1) {
                        var tP = curTimeVal.trim().split(':');
                        targetH = parseInt(tP[0], 10) || 0;
                        targetMin = parseInt(tP[1], 10) || 0;
                    }

                    if (curDateVal && typeof curDateVal === 'string') {
                        if (curDateVal.indexOf('-') !== -1) {
                            var dP = curDateVal.trim().split('-');
                            targetY = parseInt(dP[0], 10);
                            targetM = parseInt(dP[1], 10);
                            targetD = parseInt(dP[2], 10);
                        } else if (curDateVal.indexOf('/') !== -1) {
                            var dP = curDateVal.trim().split('/');
                            targetD = parseInt(dP[0], 10);
                            targetM = parseInt(dP[1], 10);
                            targetY = parseInt(dP[2], 10);
                        }
                    } else if (baseVnIso) {
                        targetY = parseInt(baseVnIso.slice(0, 4), 10);
                        targetM = parseInt(baseVnIso.slice(5, 7), 10);
                        targetD = parseInt(baseVnIso.slice(8, 10), 10);
                    }

                    if (targetY && targetM && targetD) {
                        var pad2 = function(n) { return String(n).padStart(2, '0'); };
                        var cdIso = targetY + '-' + pad2(targetM) + '-' + pad2(targetD) + 'T' + pad2(targetH) + ':' + pad2(targetMin) + ':00+07:00';
                        var cdTargetDate = new Date(cdIso);
                        if (!isNaN(cdTargetDate.getTime())) {
                            if (cdEl) {
                                cdEl.setAttribute('data-countdown', cdIso);
                            }
                            if (typeof window.updateMayhenCountdown === 'function') {
                                window.updateMayhenCountdown(cdTargetDate);
                            }
                            var now = Date.now();
                            var diff = Math.max(0, Math.floor((cdTargetDate.getTime() - now) / 1000));
                            var cDays = Math.floor(diff / 86400);
                            var cHours = Math.floor((diff % 86400) / 3600);
                            var cMins = Math.floor((diff % 3600) / 60);
                            var cSecs = diff % 60;
                            document.querySelectorAll('.mayhen_invitation_cd_day, [data-sync-target="countdown_day"], .mayhen_cd_day').forEach(function(e) { e.textContent = cDays; });
                            document.querySelectorAll('.mayhen_invitation_cd_hour, [data-sync-target="countdown_hour"], .mayhen_cd_hour').forEach(function(e) { e.textContent = cHours; });
                            document.querySelectorAll('.mayhen_invitation_cd_min, [data-sync-target="countdown_min"], .mayhen_cd_min').forEach(function(e) { e.textContent = cMins; });
                            document.querySelectorAll('.mayhen_invitation_cd_sec, [data-sync-target="countdown_sec"], .mayhen_cd_sec').forEach(function(e) { e.textContent = cSecs; });
                        }
                    }
                } catch (e) {}
            }

            // Đồng bộ nhạc nền hôn lễ (music_url)
            if (cleanKey === 'music_url' || cleanKey === 'wedding_music_url' || cleanKey === 'music') {
                if (window.MAYHEN_INVITATION_CONFIG) {
                    window.MAYHEN_INVITATION_CONFIG.music = val;
                }
                if (typeof window.updateMayhenMusic === 'function') {
                    window.updateMayhenMusic(val);
                }
                document.querySelectorAll('audio, [data-sync-target="music_url"], [data-sync-target="wedding.music_url"]').forEach(function(a) {
                    if (a.tagName === 'AUDIO') {
                        a.src = val;
                        var srcNode = a.querySelector('source');
                        if (srcNode) srcNode.src = val;
                        try { a.load(); } catch (e) {}
                    }
                });
            }

            // QR is supplied by a locally stored wedding asset; never fetch it from a remote image service.

            // Đồng bộ tên đôi uyên ương gộp (couple_names / opening_names / ending_couple_name)
            if (cleanKey === 'groom_name' || cleanKey === 'bride_name') {
                var g = window.__MAYHEN_LOCAL_STATE['groom_name'] || '';
                var b = window.__MAYHEN_LOCAL_STATE['bride_name'] || '';

                if (cleanKey === 'groom_name') g = val;
                if (cleanKey === 'bride_name') b = val;

                // Dự phòng lấy trực tiếp từ DOM nếu state chưa kịp cập nhật một trong hai tên
                if (!g) {
                    var domG = document.querySelector('[data-sync-target="groom_name"]');
                    if (domG && domG.textContent) g = domG.textContent.trim();
                }
                if (!b) {
                    var domB = document.querySelector('[data-sync-target="bride_name"]');
                    if (domB && domB.textContent) b = domB.textContent.trim();
                }

                // Tự động tìm cả phần tử có class hoặc contract couple_names / ending_couple_name
                document.querySelectorAll('[data-sync-target="couple_names"], .mayhen_invitation_ending_couple_name, .mayhen_invitation_footer_names').forEach(function(el) {
                    var gEl = el.querySelector('[data-sync-target="groom_name"]');
                    var bEl = el.querySelector('[data-sync-target="bride_name"]');
                    if (gEl && bEl) {
                        if (cleanKey === 'groom_name') gEl.textContent = val;
                        if (cleanKey === 'bride_name') bEl.textContent = val;
                    } else {
                        var isUpper = el.getAttribute('data-sync-transform') === 'uppercase';
                        var gTxt = isUpper ? (g || 'CHÚ RỂ').toUpperCase() : (g || 'Chú Rể');
                        var bTxt = isUpper ? (b || 'CÔ DÂU').toUpperCase() : (b || 'Cô Dâu');
                        el.innerHTML = '<span data-sync-target="groom_name">' + gTxt + '</span> <span class="mayhen_amp">&amp;</span> <span data-sync-target="bride_name">' + bTxt + '</span>';
                    }
                });

                // Cập nhật Monogram chữ cái đầu tên cô dâu chú rể
                if (cleanKey === 'groom_name') {
                    document.querySelectorAll('[data-monogram-role="groom"]').forEach(function(el) {
                        el.textContent = (val && val.trim().length > 0) ? val.trim().charAt(0).toUpperCase() : 'G';
                    });
                } else if (cleanKey === 'bride_name') {
                    document.querySelectorAll('[data-monogram-role="bride"]').forEach(function(el) {
                        el.textContent = (val && val.trim().length > 0) ? val.trim().charAt(0).toUpperCase() : 'B';
                    });
                }
            }

            // Đồng bộ cha mẹ hai bên gia đình
            if (cleanKey === 'groom_father' || cleanKey === 'groom_mother') {
                var gf = window.__MAYHEN_LOCAL_STATE['groom_father'] || '';
                var gm = window.__MAYHEN_LOCAL_STATE['groom_mother'] || '';
                var pGroom = [];
                if (gf) pGroom.push('ÔNG: ' + gf);
                if (gm) pGroom.push('BÀ: ' + gm);
                if (pGroom.length > 0) {
                    document.querySelectorAll('[data-sync-target="groom_parents"]').forEach(function(el) {
                        el.innerHTML = pGroom.join('<br>');
                    });
                }
            } else if (cleanKey === 'bride_father' || cleanKey === 'bride_mother') {
                var bf = window.__MAYHEN_LOCAL_STATE['bride_father'] || '';
                var bm = window.__MAYHEN_LOCAL_STATE['bride_mother'] || '';
                var pBride = [];
                if (bf) pBride.push('ÔNG: ' + bf);
                if (bm) pBride.push('BÀ: ' + bm);
                if (pBride.length > 0) {
                    document.querySelectorAll('[data-sync-target="bride_parents"]').forEach(function(el) {
                        el.innerHTML = pBride.join('<br>');
                    });
                }
            }
    }

    // Gắn NGAY LẬP TỨC lên window để trang Studio Editor cha gọi tức thời (Dual Channel Direct Call)
    window.__mayhenSyncInput = handleSyncInput;

    window.addEventListener('message', function(event) {
        if (event.origin !== window.location.origin || (event.source !== window.parent && event.source !== window)) return;
        if (!event.data || typeof event.data !== 'object') return;
        var data = event.data;

        // 1. Đồng bộ Input Text & Ảnh động (Live Typing Sync)
        if (data.type === 'MAYHEN_SYNC_INPUT') {
            handleSyncInput(data.key, data.value);
        }


        // 5. Cuộn tới Section theo Tab Stepper đang chọn (10 Section Tiêu Chuẩn)
        if (data.type === 'MAYHEN_SCROLL_TO_SECTION') {
            executeScrollToSection(data.section_id, data.step);
        }

        // 5.1. Smart Scroll-on-Action: Tự động cuộn đến đúng phần tử và Highlight vàng kim Quiet Luxury
        if (data.type === 'MAYHEN_SCROLL_TO_TARGET') {
            executeScrollToTarget(data.target, data.action, data.step);
        }

        // 6. Tự động cuộn mượt mà khi hiển thị trên Showcase Card trang chủ
        if (data.type === 'MAYHEN_AUTOSCROLL_START') {
            startSmoothScroll();
        } else if (data.type === 'MAYHEN_AUTOSCROLL_STOP') {
            stopSmoothScroll();
        } else if (data.type === 'MAYHEN_SCROLL_TOP') {
            resetScrollToTop();
        }
    });

    // Hàm hỗ trợ tự cuộn chậm rãi mượt mà bên trong iframe
    var autoScrollRaf = null;
    var isScrolling = false;
    var currentScrollPos = 0;

    function resetScrollToTop() {
        isScrolling = false;
        cancelAnimationFrame(autoScrollRaf);
        currentScrollPos = 0;
        try {
            document.documentElement.style.setProperty('scroll-behavior', 'auto', 'important');
            if (document.body) document.body.style.setProperty('scroll-behavior', 'auto', 'important');
        } catch (e) {}
        window.scrollTo(0, 0);
        if (document.documentElement) document.documentElement.scrollTop = 0;
        if (document.body) document.body.scrollTop = 0;
    }

    function startSmoothScroll() {
        if (isScrolling) return;
        isScrolling = true;
        cancelAnimationFrame(autoScrollRaf);

        try {
            document.documentElement.style.setProperty('scroll-behavior', 'auto', 'important');
            if (document.body) document.body.style.setProperty('scroll-behavior', 'auto', 'important');
        } catch (e) {}

        currentScrollPos = window.scrollY || (document.documentElement ? document.documentElement.scrollTop : 0) || (document.body ? document.body.scrollTop : 0) || 0;
        var speed = 2.2; // Tốc độ trôi êm ái, rõ ràng (~130px/s)

        function step() {
            if (!isScrolling) return;

            var docH = Math.max(
                document.body ? document.body.scrollHeight : 0,
                document.documentElement ? document.documentElement.scrollHeight : 0,
                document.body ? document.body.offsetHeight : 0
            );
            var winH = window.innerHeight || 667;
            var maxScroll = Math.max(0, docH - winH);

            // Nếu trang có nội dung dài hơn màn hình (maxScroll > 60) và vị trí hiện tại đã tới sát đáy trang
            if (maxScroll > 60 && currentScrollPos >= maxScroll - 6) {
                isScrolling = false;
                return;
            }

            currentScrollPos += speed;
            window.scrollTo(0, currentScrollPos);
            if (document.documentElement) document.documentElement.scrollTop = currentScrollPos;
            if (document.body) document.body.scrollTop = currentScrollPos;

            autoScrollRaf = requestAnimationFrame(step);
        }
        autoScrollRaf = requestAnimationFrame(step);
    }

    function stopSmoothScroll() {
        isScrolling = false;
        cancelAnimationFrame(autoScrollRaf);
        try {
            document.documentElement.style.removeProperty('scroll-behavior');
            if (document.body) document.body.style.removeProperty('scroll-behavior');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (e) {
            window.scrollTo(0, 0);
            if (document.documentElement) document.documentElement.scrollTop = 0;
            if (document.body) document.body.scrollTop = 0;
        }
        currentScrollPos = 0;
    }

    // Đưa ra window để trang cha có thể gọi trực tiếp
    window.__mayhenStartSmoothScroll = startSmoothScroll;
    window.__mayhenStopSmoothScroll = stopSmoothScroll;

    // Bắt tay 2 chiều: Thông báo cho Studio Editor biết Iframe đã nạp xong và sẵn sàng nhận dữ liệu
    var notifyParentReady = function() {
        try {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({ type: 'MAYHEN_BRIDGE_READY' }, window.location.origin);
            }
        } catch (e) {}
    };

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        notifyParentReady();
    } else {
        document.addEventListener('DOMContentLoaded', notifyParentReady);
    }
    window.addEventListener('load', notifyParentReady);
})();
</script>
@if(!empty($isStudioEditor) || request()->query('mode') === 'editor')
    <script type="module" src="{{ asset_v('assets/client/js/editor/v3/iframe-canvas-agent.js') }}"></script>
@endif
