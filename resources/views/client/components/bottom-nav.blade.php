<!-- May Hen Bottom Navigation Dock (SVG Icon kèm Nhãn Text, Nút Tạo Thiệp Nổi Bật) -->
<nav class="mayhen_client_bottom_nav_wrapper" aria-label="Điều hướng nhanh chân trang">
    <div class="mayhen_client_bottom_nav_container">
        <!-- 1. Trang Chủ -->
        <a href="{{ route('home') }}" 
           class="mayhen_client_bottom_nav_item {{ request()->routeIs('home') ? 'mayhen_client_bottom_nav_item_active' : '' }}" 
           title="Trang chủ" 
           aria-label="Trang chủ">
            <span class="mayhen_client_bottom_nav_icon">
                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5L12 3l9 7.5V20a1.5 1.5 0 0 1-1.5 1.5H4.5A1.5 1.5 0 0 1 3 20v-9.5z"/>
                    <path d="M9 21v-7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v7"/>
                </svg>
            </span>
            <span class="mayhen_client_bottom_nav_label">Trang chủ</span>
        </a>

        <!-- 2. Mẫu Thiệp -->
        <a href="{{ route('templates.index') }}" 
           class="mayhen_client_bottom_nav_item {{ request()->routeIs('templates.*') ? 'mayhen_client_bottom_nav_item_active' : '' }}" 
           title="Mẫu thiệp cưới" 
           aria-label="Mẫu thiệp">
            <span class="mayhen_client_bottom_nav_icon">
                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="9" rx="1.5"/>
                    <rect x="14" y="3" width="7" height="5" rx="1.5"/>
                    <rect x="14" y="12" width="7" height="9" rx="1.5"/>
                    <rect x="3" y="16" width="7" height="5" rx="1.5"/>
                </svg>
            </span>
            <span class="mayhen_client_bottom_nav_label">Mẫu thiệp</span>
        </a>

        <!-- 3. Tạo Thiệp (Nổi bật ở giữa với nút tròn và nhãn text) -->
        @php
            $currentTemplateSlug = (isset($template) && !empty($template->slug)) 
                ? $template->slug 
                : (request()->routeIs('templates.show', 'templates.preview') ? request()->route('slug') : null);
            $createNavUrl = $currentTemplateSlug 
                ? route('invitation.create', ['template' => $currentTemplateSlug]) 
                : route('templates.index');
        @endphp
        <a href="{{ $createNavUrl }}" 
           class="mayhen_client_bottom_nav_item mayhen_client_bottom_nav_item_center mayhen_client_bottom_nav_item_create {{ request()->routeIs('invitation.create') ? 'mayhen_client_bottom_nav_item_active' : '' }}" 
           title="Tạo thiệp cưới ngay" 
           aria-label="Tạo thiệp">
            <span class="mayhen_client_bottom_nav_create_btn">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m18 2 4 4-14 14H4v-4L18 2z"/>
                    <path d="m14.5 5.5 4 4"/>
                    <path d="M8.5 2.5 10 4"/>
                    <path d="M2.5 8.5 4 10"/>
                </svg>
            </span>
            <span class="mayhen_client_bottom_nav_label mayhen_client_bottom_nav_label_create">Tạo thiệp</span>
        </a>

        <!-- 4. Thiệp Sự Kiện -->
        <a href="{{ route('event_invitations.index') }}"
           class="mayhen_client_bottom_nav_item {{ request()->routeIs('event_invitations.*') ? 'mayhen_client_bottom_nav_item_active' : '' }}"
           title="Thiệp sự kiện"
           aria-label="Thiệp sự kiện">
            <span class="mayhen_client_bottom_nav_icon">
                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="17" rx="2.5"/>
                    <path d="M16 2v4"/>
                    <path d="M8 2v4"/>
                    <path d="M3 10h18"/>
                    <path d="M12 13.5l.8 1.7 1.9.3-1.4 1.3.3 1.9-1.6-.9-1.6.9.3-1.9-1.4-1.3 1.9-.3.8-1.7z"/>
                </svg>
            </span>
            <span class="mayhen_client_bottom_nav_label">Thiệp sự kiện</span>
        </a>

        <!-- 5. Trợ Lý AI (Mở Popup Chatbot AI Mây Hẹn) -->
        <a href="#tro-ly-ai"
           id="mayhenBottomNavAiTrigger"
           data-chatbot-trigger="true"
           role="button"
           aria-expanded="false"
           aria-controls="mayhenChatbotPopup"
           class="mayhen_client_bottom_nav_item"
           title="Trợ lý AI {{ \App\Models\PlatformSetting::getBrandName() }}"
           aria-label="Mở Trợ lý AI {{ \App\Models\PlatformSetting::getBrandName() }}">
            <span class="mayhen_client_bottom_nav_icon">
                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="10" rx="4"/>
                    <circle cx="12" cy="5" r="2"/>
                    <path d="M12 7v4"/>
                    <line x1="8" y1="15" x2="8.01" y2="15" stroke-width="2.5"/>
                    <line x1="16" y1="15" x2="16.01" y2="15" stroke-width="2.5"/>
                    <path d="M9 18h6"/>
                    <path d="M2 15h1"/>
                    <path d="M21 15h1"/>
                </svg>
            </span>
            <span class="mayhen_client_bottom_nav_label">Trợ lý AI</span>
        </a>
    </div>
</nav>
