<!DOCTYPE html>
<html lang="vi">
<head>
    @include('client.components.head')
</head>
<body class="@yield('body_class')">
    @include('client.components.impersonation-banner')
    @include('client.components.announcement-bar')

    @unless(View::hasSection('hide_chrome'))
        @include('client.components.header')
    @endunless

    <main class="mayhen_client_layout_main @yield('main_class')">
        @yield('content')
    </main>

    @unless(View::hasSection('hide_chrome'))
        @include('client.components.footer')
        @unless(request()->is('tai-khoan*') || request()->is('diem-danh*') || request()->is('dieu-phoi-ban-tiec*') || request()->is('khach-moi*') || request()->routeIs('shop.show'))
            @include('client.components.bottom-nav')
        @endunless
        @unless(request()->is('diem-danh*') || request()->is('dieu-phoi-ban-tiec*') || request()->is('trinh-chieu*'))
            @include('client.components.chatbot')
            @include('client.components.cookie-consent-banner')
        @endunless
    @endunless

    <!-- May Hen Core Scripts (Giảm chuỗi phụ thuộc mạng: tải tức thì header/cookie, lazy-load chatbot & seasonal-fall đúng lúc) -->
    <script type="module" src="{{ asset_v('assets/client/js/components/header.js') }}"></script>
    @unless(View::hasSection('hide_chrome') || request()->is('diem-danh*') || request()->is('dieu-phoi-ban-tiec*') || request()->is('trinh-chieu*'))
        <script type="module" src="{{ asset_v('assets/client/js/components/cookie-consent.js') }}"></script>
        <script type="module">
            const chatbotSrc = @json(asset_v('assets/client/js/components/chatbot.js'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            const seasonalSrc = @json(asset_v('assets/client/js/components/seasonal-fall.js'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            let chatbotBoot = null;
            let seasonalLoaded = false;

            const ensureChatbot = (reclickEl = null) => {
                if (!chatbotBoot) {
                    chatbotBoot = import(chatbotSrc).catch(() => { chatbotBoot = null; });
                }
                if (reclickEl) {
                    chatbotBoot.then(() => {
                        if (typeof window.__mayhenOpenChatbot === 'function') {
                            window.__mayhenOpenChatbot();
                        } else {
                            reclickEl.click();
                        }
                    });
                }
            };

            document.addEventListener('click', (ev) => {
                const trigger = ev.target && ev.target.closest ? ev.target.closest('[data-chatbot-trigger="true"]') : null;
                if (!trigger || window.__mayhenChatbotReady) return;
                ev.preventDefault();
                ensureChatbot(trigger);
            }, true);

            try {
                if (window.localStorage && window.localStorage.getItem('mayhen_client_chatbot_open_v1') === '1') {
                    ensureChatbot();
                }
            } catch {}

            const loadSeasonal = () => {
                if (seasonalLoaded) return;
                seasonalLoaded = true;
                if (window.location.pathname.startsWith('/shop')) return;
                import(seasonalSrc).catch(() => {});
            };

            ['pointerdown', 'scroll', 'touchstart', 'keydown'].forEach((evt) => {
                window.addEventListener(evt, loadSeasonal, { once: true, passive: true });
            });
            const scheduleSeasonal = () => window.setTimeout(loadSeasonal, 4200);
            if (document.readyState === 'complete') {
                scheduleSeasonal();
            } else {
                window.addEventListener('load', scheduleSeasonal, { once: true });
            }
        </script>
    @endunless
    @stack('scripts')
</body>
</html>
