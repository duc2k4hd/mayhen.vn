@php
    $footerBrandName = \App\Models\PlatformSetting::getBrandName();
    $footerBrandNameUpper = \App\Models\PlatformSetting::getBrandNameUpper();
    $footerBrandLogo = \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'brand_logo',
        '/storage/images/client/business/mayhen-logo.png'
    );
    $footerTagline = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'tagline',
        'Nền tảng thiệp cưới trực tuyến cao cấp'
    ));
    $footerHotline = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'hotline',
        ''
    ));
    $footerHotlineDigits = preg_replace('/[^0-9+]/', '', $footerHotline) ?: '';
    $footerHasCallableHotline = $footerHotline !== '' && ! str_contains(strtolower($footerHotline), 'x') && strlen($footerHotlineDigits) >= 8;

    $footerSupportEmail = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'support_email',
        'support@mayhen.vn'
    )) ?: 'support@mayhen.vn';

    $footerCompanyName = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'company_name',
        $footerBrandName . ' (mayhen.vn)'
    )) ?: ($footerBrandName . ' (mayhen.vn)');

    $footerBusinessLicense = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'business_license',
        ''
    ));

    $footerBusinessAddress = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'business_address',
        'Hà Nội, Việt Nam'
    )) ?: 'Hà Nội, Việt Nam';

    $footerWorkingHours = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_BRAND_SEO,
        'working_hours',
        '08:00 - 22:00 (Thứ 2 - Chủ Nhật)'
    )) ?: '08:00 - 22:00 (Thứ 2 - Chủ Nhật)';

    $footerBankName = trim((string) \App\Models\PlatformSetting::getValue(
        \App\Models\PlatformSetting::GROUP_PAYMENT,
        'bank_name',
        'Ngân hàng TMCP Quân Đội (MBBank)'
    ));

    $footerSocials = \App\Models\PlatformSetting::getSocialLinks();
@endphp
<footer class="mayhen_client_footer_wrapper">
    <!-- 1. Thanh Cam Kết Giá Trị (Value Proposition Bar) -->
    <div class="mayhen_client_footer_value_strip">
        <div class="mayhen_client_layout_container">
            <div class="mayhen_client_footer_value_grid">
                <div class="mayhen_client_footer_value_item">
                    <div class="mayhen_client_footer_value_icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 3h12l4 6-10 12L2 9l4-6z"/>
                            <path d="M2 9h20"/>
                            <path d="m10 3 2 6 2-6"/>
                        </svg>
                    </div>
                    <div class="mayhen_client_footer_value_content">
                        <p class="mayhen_client_footer_value_title">Chuẩn Quiet Luxury</p>
                        <p class="mayhen_client_footer_value_desc">Thiết kế tối giản, tinh tế và trân quý cảm xúc</p>
                    </div>
                </div>

                <div class="mayhen_client_footer_value_item">
                    <div class="mayhen_client_footer_value_icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                        </svg>
                    </div>
                    <div class="mayhen_client_footer_value_content">
                        <p class="mayhen_client_footer_value_title">Khởi Tạo Trong 5 Phút</p>
                        <p class="mayhen_client_footer_value_desc">Tự chỉnh sửa, xem trước tức thì trên di động</p>
                    </div>
                </div>

                <div class="mayhen_client_footer_value_item">
                    <div class="mayhen_client_footer_value_icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </div>
                    <div class="mayhen_client_footer_value_content">
                        <p class="mayhen_client_footer_value_title">Cá Nhân Hóa Khách Mời</p>
                        <p class="mayhen_client_footer_value_desc">Tên riêng từng khách, gửi link Zalo 1 chạm</p>
                    </div>
                </div>

                <div class="mayhen_client_footer_value_item">
                    <div class="mayhen_client_footer_value_icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </div>
                    <div class="mayhen_client_footer_value_content">
                        <p class="mayhen_client_footer_value_title">Bảo Mật &amp; Riêng Tư</p>
                        <p class="mayhen_client_footer_value_desc">Tuân thủ Luật BVDLCN 91/2025/QH15, tùy chọn khóa mật khẩu</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Khối Khởi Tạo Nhanh & Cổng Thanh Toán Thực Tế -->
    <div class="mayhen_client_footer_newsletter_strip">
        <div class="mayhen_client_layout_container">
            <div class="mayhen_client_footer_newsletter_grid">
                <div class="mayhen_client_footer_newsletter_left">
                    <div class="mayhen_client_footer_newsletter_badge">TRẢI NGHIỆM MIỄN PHÍ 0Đ</div>
                    <h3 class="mayhen_client_footer_newsletter_title">Tự Thiết Kế Thiệp Cưới Online &amp; Đặt In Thiệp Giấy</h3>
                    <p class="mayhen_client_footer_newsletter_sub">
                        Khởi tạo bản nháp hoàn toàn miễn phí trong Studio {{ $footerBrandName }} hoặc liên hệ tư vấn trực tiếp về in thiệp giấy mỹ thuật cao cấp.
                    </p>
                    <div class="mayhen_client_footer_cta_actions">
                        <a href="{{ route('invitation.create') }}" class="mayhen_client_footer_submit_btn">
                            <span>Tạo Thiệp Ngay</span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                        <a href="{{ route('contact') }}" class="mayhen_client_footer_secondary_btn">
                            <span>Tư Vấn In Thiệp Giấy</span>
                        </a>
                    </div>
                </div>

                <div class="mayhen_client_footer_payments_right">
                    <a href="{{ route('policy.payment') }}" class="mayhen_client_footer_payments_label">
                        Phương thức thanh toán minh bạch &rarr;
                    </a>
                    <div class="mayhen_client_footer_payments_badges">
                        <span class="mayhen_client_footer_pay_pill" title="Chuyển khoản nhanh NAPAS 24/7 qua mã VietQR">VietQR NAPAS 24/7</span>
                        <span class="mayhen_client_footer_pay_pill" title="Đối soát giao dịch tự động 5-15 giây qua SePay &amp; TinoPay">Đối Soát Tự Động</span>
                        <span class="mayhen_client_footer_pay_pill" title="Quét mã QR bằng hơn 40 ứng dụng ngân hàng Việt Nam">Mobile Banking QR</span>
                        <span class="mayhen_client_footer_pay_pill" title="Hỗ trợ chuyển khoản trực tiếp vào tài khoản thụ hưởng">Chuyển Khoản Ngân Hàng</span>
                        <span class="mayhen_client_footer_pay_pill" title="0% phí trung gian khi khách mừng cưới về tài khoản cặp đôi">0% Phí Mừng Cưới</span>
                    </div>
                    @if ($footerBankName !== '')
                        <p class="mayhen_client_footer_payment_note">
                            Đối soát tự động qua hệ thống {{ $footerBankName }} &bull; Xem chi tiết tại <a href="{{ route('policy.payment') }}">Chính sách thanh toán</a>.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Lưới Thông Tin & Điều Hướng 5 Cột Chính -->
    <div class="mayhen_client_footer_main_section">
        <div class="mayhen_client_layout_container">
            <div class="mayhen_client_footer_grid_5col">
                <!-- Cột 1: Logo Thật & Thông Tin Liên Hệ Thực Tế -->
                <div class="mayhen_client_footer_col mayhen_client_footer_col_brand">
                    <a href="{{ route('home') }}" class="mayhen_client_footer_brand_logo" aria-label="Trang chủ {{ $footerBrandName }}">
                        <span class="mayhen_client_footer_brand_logo_frame">
                            <img src="{{ asset($footerBrandLogo) }}"
                                 alt="{{ $footerBrandName }} - {{ $footerTagline }}"
                                 class="mayhen_client_footer_brand_logo_img"
                                 width="184"
                                 height="44"
                                 loading="lazy"
                                 decoding="async">
                        </span>
                    </a>
                    <p class="mayhen_client_footer_brand_desc">
                        {{ $footerTagline }}. Nơi từng khuôn hình, nét chữ và giai điệu hòa quyện thành tấm thiệp cưới điện tử và thiệp giấy mỹ thuật chuẩn Quiet Luxury.
                    </p>

                    <div class="mayhen_client_footer_contact_box">
                        <div class="mayhen_client_footer_hotline_card">
                            <div class="mayhen_client_footer_hotline_icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            </div>
                            <div>
                                <span class="mayhen_client_footer_hotline_sub">Hỗ trợ khách hàng ({{ $footerWorkingHours }})</span>
                                @if ($footerHasCallableHotline)
                                    <a href="tel:{{ $footerHotlineDigits }}" class="mayhen_client_footer_hotline_num">{{ $footerHotline }}</a>
                                @else
                                    <a href="{{ route('contact') }}" class="mayhen_client_footer_hotline_num">Gửi Yêu Cầu Tư Vấn &rarr;</a>
                                @endif
                            </div>
                        </div>

                        <div class="mayhen_client_footer_contact_item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            <span>Email: <a href="mailto:{{ $footerSupportEmail }}">{{ $footerSupportEmail }}</a></span>
                        </div>

                        <div class="mayhen_client_footer_contact_item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Địa chỉ: {{ $footerBusinessAddress }}</span>
                        </div>

                        <div class="mayhen_client_footer_contact_item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            <span>Giờ hỗ trợ: {{ $footerWorkingHours }}</span>
                        </div>
                    </div>

                    @if (! empty($footerSocials))
                        <!-- Mạng xã hội chính thức (chỉ hiển thị khi có đường dẫn thật trong Admin) -->
                        <div class="mayhen_client_footer_socials">
                            <span class="mayhen_client_footer_socials_title">Kênh chính thức {{ $footerBrandName }}:</span>
                            <div class="mayhen_client_footer_social_icons">
                                @foreach ($footerSocials as $socialSlug => $socialItem)
                                    <a href="{{ $socialItem['url'] }}" target="_blank" rel="noopener noreferrer" class="mayhen_client_footer_social_btn" aria-label="{{ $socialItem['label'] }} {{ $footerBrandName }}" title="{{ $socialItem['label'] }}">
                                        @switch($socialSlug)
                                            @case('facebook')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                                @break
                                            @case('instagram')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                                @break
                                            @case('tiktok')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.97v7.54c-.01 1.95-.73 3.91-2.07 5.34-1.76 1.9-4.4 2.85-6.95 2.5-2.74-.36-5.07-2.31-5.91-4.94-.97-3.04.14-6.52 2.75-8.28 1.58-1.07 3.53-1.48 5.41-1.19v4.11c-.93-.31-1.99-.24-2.87.23-.97.51-1.62 1.54-1.67 2.64-.06 1.43.91 2.75 2.3 3.09 1.34.34 2.82-.26 3.47-1.48.24-.46.36-.98.35-1.51V.02h2.95z"/></svg>
                                                @break
                                            @case('youtube')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                                @break
                                            @case('x')
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                                @break
                                            @case('linkedin')
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 0 1-2.063-2.065 2.064 2.064 0 1 1 2.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                                                @break
                                            @case('threads')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.59 12c.025 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65Zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.103-2.98.946-2.916 2.143.067 1.256 1.452 1.839 2.784 1.767 1.224-.065 2.818-.543 3.086-3.71a10.5 10.5 0 0 0-2.215-.221z"/></svg>
                                                @break
                                            @case('pinterest')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0C5.373 0 0 5.372 0 12c0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738a.36.36 0 0 1 .083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24 12 24c6.627 0 12-5.373 12-12 0-6.628-5.373-12-12-12z"/></svg>
                                                @break
                                            @case('behance')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 7h-7v-2h7v2zm1.726 10c-.442 1.297-2.029 3-5.101 3-3.074 0-5.564-1.729-5.564-5.675 0-3.91 2.325-5.92 5.466-5.92 3.082 0 4.964 1.782 5.375 4.426.078.506.109 1.188.095 2.14H15.97c.13 3.211 3.483 3.312 4.588 2.029h3.168zm-7.686-4h4.965c-.105-1.547-1.136-2.219-2.477-2.219-1.466 0-2.277.768-2.488 2.219zm-9.574 6.988H0V5.021h6.953c5.476.081 5.58 5.444 2.72 6.906 3.461 1.26 3.577 8.061-3.207 8.061zM3 11h3.584c2.508 0 2.906-3-.312-3H3v3zm3.391 3H3v3.016h3.341c3.055 0 2.868-3.016.05-3.016z"/></svg>
                                                @break
                                            @case('dribbble')
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 24C5.385 24 0 18.615 0 12S5.385 0 12 0s12 5.385 12 12-5.385 12-12 12zm10.12-10.358c-.35-.11-3.17-.953-6.384-.438 1.34 3.684 1.887 6.684 1.992 7.308 2.3-1.555 3.936-4.02 4.392-6.87zm-6.115 7.808c-.153-.9-.75-4.032-2.19-7.77l-.066.02c-5.79 2.015-7.86 6.025-8.04 6.4 1.73 1.358 3.92 2.166 6.29 2.166 1.42 0 2.77-.29 4-.816zm-11.62-2.58c.232-.4 3.045-5.055 8.332-6.765.135-.045.27-.084.405-.12-.26-.585-.54-1.167-.832-1.74C7.17 11.775 2.206 11.71 1.756 11.7l-.004.312c0 2.633.998 5.037 2.634 6.855zm-2.42-8.955c.46.008 4.683.026 9.477-1.248-1.698-3.018-3.53-5.558-3.8-5.928-2.868 1.35-5.01 3.99-5.676 7.17zm7.6-7.924c.282.382 2.145 2.922 3.822 6.003 3.645-1.366 5.19-3.438 5.374-3.7C17.2 2.41 14.74 1.75 12 1.75c-.848 0-1.675.105-2.467.3zm10.67 3.74c-.21.288-1.91 2.487-5.735 4.025.242.495.474.998.693 1.508.078.18.152.362.225.544 3.41-.428 6.8.262 7.136.332-.024-2.44-.894-4.677-2.32-6.41z"/></svg>
                                                @break
                                            @case('tumblr')
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14.563 24c-5.093 0-7.031-3.756-7.031-6.411V9.747H5.116V6.648c3.63-1.313 4.512-4.596 4.71-6.469C9.84.051 9.941 0 9.999 0h3.517v6.114h4.801v3.633h-4.82v7.47c.016 1.001.375 2.371 2.207 2.371h.09c.631-.02 1.486-.205 1.936-.419l1.156 3.425c-.436.636-2.4 1.374-4.323 1.406z"/></svg>
                                                @break
                                            @case('zalo')
                                                <span class="mayhen_client_footer_social_zalo">Zalo</span>
                                                @break
                                        @endswitch
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Cột 2: Kho Mẫu Thiệp -->
                <div class="mayhen_client_footer_col">
                    <h3 class="mayhen_client_footer_nav_title">Kho Mẫu Thiệp</h3>
                    <ul class="mayhen_client_footer_nav_list">
                        <li><a href="{{ route('templates.index', ['category' => 'luxury']) }}" class="mayhen_client_footer_nav_link">Quiet Luxury Hoàng Gia</a></li>
                        <li><a href="{{ route('templates.index', ['category' => 'editorial']) }}" class="mayhen_client_footer_nav_link">Tạp Chí Editorial Hiện Đại</a></li>
                        <li><a href="{{ route('templates.index', ['category' => 'envelope']) }}" class="mayhen_client_footer_nav_link">Phong Bì Tem Sáp 3D</a></li>
                        <li><a href="{{ route('templates.index', ['category' => 'minimal']) }}" class="mayhen_client_footer_nav_link">Tối Giản Tinh Tế (Minimalist)</a></li>
                        <li><a href="{{ route('templates.index', ['category' => 'romantic']) }}" class="mayhen_client_footer_nav_link">Hoa Cỏ Lãng Mạn (Flora)</a></li>
                        <li><a href="{{ route('templates.index', ['category' => 'tradition']) }}" class="mayhen_client_footer_nav_link">Lễ Vu Quy &amp; Thành Hôn</a></li>
                        <li><a href="{{ route('event_invitations.index') }}" class="mayhen_client_footer_nav_link">Thiệp Sự Kiện &amp; Lễ Hội (PRO)</a></li>
                        <li><a href="{{ route('templates.index') }}" class="mayhen_client_footer_nav_link mayhen_client_footer_highlight_link">Xem Toàn Bộ Mẫu Thiệp &rarr;</a></li>
                    </ul>
                </div>

                <!-- Cột 3: Dịch Vụ & Tài Nguyên (Cân bằng 9 mục chuẩn chiều cao với các cột bên cạnh) -->
                <div class="mayhen_client_footer_col">
                    <h3 class="mayhen_client_footer_nav_title">Khám Phá &amp; Hỗ Trợ</h3>
                    <ul class="mayhen_client_footer_nav_list">
                        <li><a href="{{ route('shop.index') }}" class="mayhen_client_footer_nav_link mayhen_client_footer_highlight_link">Shop Phụ Kiện &amp; Sính Lễ Cưới</a></li>
                        <li><a href="{{ route('about') }}" class="mayhen_client_footer_nav_link">Về {{ $footerBrandName }}</a></li>
                        <li><a href="{{ route('services') }}" class="mayhen_client_footer_nav_link">Tính Năng &amp; Dịch Vụ Cưới</a></li>
                        <li><a href="{{ route('pricing') }}" class="mayhen_client_footer_nav_link">Bảng Giá Các Gói Cưới</a></li>
                        <li><a href="{{ route('pricing.advisor') }}" class="mayhen_client_footer_nav_link">Tư Vấn Chọn Gói Phù Hợp</a></li>
                        <li><a href="{{ route('blog.index') }}" class="mayhen_client_footer_nav_link">Cẩm Nang &amp; Ý Tưởng Cưới</a></li>
                        <li><a href="{{ route('news.index') }}" class="mayhen_client_footer_nav_link">Tin Tức &amp; Ra Mắt Mẫu Mới</a></li>
                        <li><a href="{{ route('docs.index') }}" class="mayhen_client_footer_nav_link">Trung Tâm Hướng Dẫn (Docs)</a></li>
                        <li><a href="{{ route('faq') }}" class="mayhen_client_footer_nav_link">Câu Hỏi Thường Gặp (FAQ)</a></li>
                        <li><a href="{{ route('partner.register') }}" class="mayhen_client_footer_nav_link">Đăng Ký Đối Tác Studio B2B</a></li>
                    </ul>
                </div>

                <!-- Cột 4: Chính Sách & Quy Định (Đủ 7 mục Bộ Công Thương + Cookie + Điều Khoản) -->
                <div class="mayhen_client_footer_col">
                    <h3 class="mayhen_client_footer_nav_title">Chính Sách &amp; Quy Định</h3>
                    <ul class="mayhen_client_footer_nav_list">
                        <li><a href="{{ route('privacy') }}" class="mayhen_client_footer_nav_link">Chính Sách Bảo Mật</a></li>
                        <li><a href="{{ route('policy.cookies') }}" class="mayhen_client_footer_nav_link">Chính Sách Cookie &amp; Dữ Liệu</a></li>
                        <li><a href="{{ route('policy.complaints') }}" class="mayhen_client_footer_nav_link">Giải Quyết Phản Ánh &amp; Khiếu Nại</a></li>
                        <li><a href="{{ route('policy.pricing') }}" class="mayhen_client_footer_nav_link">Chính Sách Giá Dịch Vụ</a></li>
                        <li><a href="{{ route('policy.payment') }}" class="mayhen_client_footer_nav_link">Chính Sách Về Thanh Toán</a></li>
                        <li><a href="{{ route('policy.service_conditions') }}" class="mayhen_client_footer_nav_link">Điều Kiện Cung Cấp Dịch Vụ</a></li>
                        <li><a href="{{ route('policy.delivery_refund') }}" class="mayhen_client_footer_nav_link">Giao Hàng, Đổi Trả &amp; Hoàn Tiền</a></li>
                        <li><a href="{{ route('policy.support') }}" class="mayhen_client_footer_nav_link">Hình Thức Hỗ Trợ Trực Tuyến</a></li>
                        <li><a href="{{ route('terms') }}" class="mayhen_client_footer_nav_link">Điều Khoản Sử Dụng</a></li>
                    </ul>
                </div>

                <!-- Cột 5: Trải Nghiệm Thực Tế & Tiêu Chuẩn Pháp Lý -->
                <div class="mayhen_client_footer_col">
                    <h3 class="mayhen_client_footer_nav_title">Bắt Đầu &amp; Pháp Lý</h3>
                    <div class="mayhen_client_footer_action_card">
                        <span class="mayhen_client_footer_qr_label">Studio Tạo Thiệp V2</span>
                        <span class="mayhen_client_footer_qr_desc">Chọn mẫu, nhập thông tin và xem trước trực tiếp trên di động mà không cần trả phí trước.</span>
                        <a href="{{ route('invitation.create') }}" class="mayhen_client_footer_action_link">Mở Studio Miễn Phí &rarr;</a>
                    </div>

                    <div class="mayhen_client_footer_badges_group">
                        <span class="mayhen_client_footer_cert_label">Tiêu chuẩn vận hành</span>
                        <div class="mayhen_client_footer_cert_row">
                            <a href="{{ route('privacy') }}" class="mayhen_client_footer_cert_badge" title="Tuân thủ Luật Bảo vệ dữ liệu cá nhân 91/2025/QH15">
                                <span class="mayhen_client_footer_cert_dot mayhen_client_footer_cert_dot--green"></span>
                                <span>Luật BVDLCN 91/2025/QH15</span>
                            </a>
                            <a href="{{ route('policy.complaints') }}" class="mayhen_client_footer_cert_badge" title="Tuân thủ Luật Thương mại điện tử 122/2025/QH15 và Bảo vệ quyền lợi người tiêu dùng">
                                <span class="mayhen_client_footer_cert_dot mayhen_client_footer_cert_dot--blue"></span>
                                <span>Luật TMĐT 122/2025/QH15</span>
                            </a>
                            <a href="{{ route('policy.payment') }}" class="mayhen_client_footer_cert_badge" title="Kết nối mã hóa HTTPS / TLS 1.3 bảo vệ toàn bộ giao dịch">
                                <span class="mayhen_client_footer_cert_dot mayhen_client_footer_cert_dot--gold"></span>
                                <span>Bảo Mật HTTPS / TLS 1.3</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3.5. Thanh Công Cụ Trực Tuyến Miễn Phí (Tách khỏi cột Khám Phá để cân đối 5 cột Footer) -->
    <div class="mayhen_client_footer_ecosystem_strip">
        <div class="mayhen_client_layout_container">
            <div class="mayhen_client_footer_ecosystem_inner">
                <span class="mayhen_client_footer_ecosystem_label">Công cụ miễn phí:</span>
                <div class="mayhen_client_footer_ecosystem_tags">
                    <a href="{{ route('tools.hub') }}" class="mayhen_client_footer_eco_pill">Tất Cả 13 Công Cụ</a>
                    <a href="{{ route('wedding.dates.index') }}" class="mayhen_client_footer_eco_pill">Xem Ngày Cưới</a>
                    <a href="{{ route('wedding.planner.index') }}" class="mayhen_client_footer_eco_pill">Tổ Chức Đám Cưới</a>
                    <a href="{{ route('wedding.ceremonies') }}" class="mayhen_client_footer_eco_pill">Nghi Lễ 3 Miền</a>
                    <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_client_footer_eco_pill">Xem Tuổi Vợ Chồng</a>
                    <a href="{{ route('marriage.caoly.index') }}" class="mayhen_client_footer_eco_pill">Cao Ly Đầu Hình</a>
                    <a href="{{ route('calendar.index') }}" class="mayhen_client_footer_eco_pill">Lịch Âm &amp; Vạn Niên</a>
                    <a href="{{ route('bazi.index') }}" class="mayhen_client_footer_eco_pill">Tra Cứu Bát Tự</a>
                    <a href="{{ route('tuvi.index') }}" class="mayhen_client_footer_eco_pill">Tử Vi Đẩu Số</a>
                    <a href="{{ route('numerology.index') }}" class="mayhen_client_footer_eco_pill">Thần Số Học</a>
                    <a href="{{ route('iching.index') }}" class="mayhen_client_footer_eco_pill">Gieo Quẻ Kinh Dịch</a>
                    <a href="{{ route('iching.library') }}" class="mayhen_client_footer_eco_pill">Thư Viện 64 Quẻ</a>
                    <a href="{{ route('tarot.index') }}" class="mayhen_client_footer_eco_pill">Xem Tarot</a>
                    <a href="{{ route('palmistry.index') }}" class="mayhen_client_footer_eco_pill">Xem Chỉ Tay AI</a>
                    <a href="{{ route('personality.index') }}" class="mayhen_client_footer_eco_pill">Trắc Nghiệm Tính Cách</a>
                    <a href="{{ route('personality.big_five') }}" class="mayhen_client_footer_eco_pill">Big Five (OCEAN)</a>
                    <a href="{{ route('family_tree.index') }}" class="mayhen_client_footer_eco_pill">Dựng Gia Phả</a>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Thanh Hệ Sinh Thái Nền Tảng -->
    <div class="mayhen_client_footer_ecosystem_strip">
        <div class="mayhen_client_layout_container">
            <div class="mayhen_client_footer_ecosystem_inner">
                <span class="mayhen_client_footer_ecosystem_label">Hệ sinh thái {{ $footerBrandName }}:</span>
                <div class="mayhen_client_footer_ecosystem_tags">
                    <a href="{{ route('templates.index') }}" class="mayhen_client_footer_eco_pill">Thiệp Cưới Online</a>
                    <a href="{{ route('shop.index') }}" class="mayhen_client_footer_eco_pill">Shop Phụ Kiện Cưới</a>
                    <a href="{{ route('event_invitations.index') }}" class="mayhen_client_footer_eco_pill">Thiệp Sự Kiện PRO</a>
                    <a href="{{ route('community.index') }}" class="mayhen_client_footer_eco_pill">Cộng Đồng Cưới Hỏi</a>
                    <a href="{{ route('reels.index') }}" class="mayhen_client_footer_eco_pill">Reels Khoảnh Khắc Cưới</a>
                    <a href="{{ route('metaverse.landing') }}" class="mayhen_client_footer_eco_pill">Đám Cưới Online 3D</a>
                    <a href="{{ route('slideshow.landing') }}" class="mayhen_client_footer_eco_pill">Slide Tiệc Cưới 16:9 LED</a>
                    <a href="{{ route('rsvp_seating.landing') }}" class="mayhen_client_footer_eco_pill">Quản Lý RSVP &amp; Khách Mời</a>
                    <a href="{{ route('contact') }}" class="mayhen_client_footer_eco_pill">In Thiệp Giấy Mỹ Thuật</a>
                    <a href="{{ route('partner.register') }}" class="mayhen_client_footer_eco_pill">Đối Tác Studio B2B</a>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. Khối Từ Khóa Tìm Kiếm Nổi Bật -->
    <div class="mayhen_client_footer_seo_strip">
        <div class="mayhen_client_layout_container">
            <div class="mayhen_client_footer_seo_inner">
                <span class="mayhen_client_footer_seo_title">Khám phá nhanh:</span>
                <div class="mayhen_client_footer_seo_links">
                    <a href="{{ route('templates.index') }}">Thiệp cưới online</a>
                    <span>|</span>
                    <a href="{{ route('templates.index') }}">Mẫu thiệp cưới đẹp</a>
                    <span>|</span>
                    <a href="{{ route('event_invitations.category', 'tet-nguyen-dan') }}">Thiệp chúc Tết</a>
                    <span>|</span>
                    <a href="{{ route('event_invitations.category', 'day-thang-thoi-noi') }}">Thiệp đầy tháng thôi nôi</a>
                    <span>|</span>
                    <a href="{{ route('event_invitations.category', 'tan-gia-nha-moi') }}">Thiệp mời tân gia</a>
                    <span>|</span>
                    <a href="{{ route('services') }}">Tạo thiệp cưới online miễn phí</a>
                    <span>|</span>
                    <a href="{{ route('services') }}#rsvp">RSVP xác nhận tham dự</a>
                    <span>|</span>
                    <a href="{{ route('services') }}#vietqr">Mừng cưới VietQR</a>
                    <span>|</span>
                    <a href="{{ route('docs.index') }}">Hướng dẫn gửi thiệp Zalo</a>
                    <span>|</span>
                    <a href="{{ route('blog.index') }}">Cẩm nang cưới</a>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. Chân Trang Pháp Lý & Bản Quyền (Legal Bottom Bar) -->
    <div class="mayhen_client_footer_bottom">
        <div class="mayhen_client_layout_container">
            <div class="mayhen_client_footer_bottom_inner">
                <div class="mayhen_client_footer_legal_info">
                    <p class="mayhen_client_footer_company_name">{{ mb_strtoupper($footerCompanyName, 'UTF-8') }}</p>
                    <p class="mayhen_client_footer_company_meta">
                        @if ($footerBusinessLicense !== '')
                            {{ $footerBusinessLicense }} &bull;
                        @endif
                        Địa chỉ: {{ $footerBusinessAddress }}
                        @if ($footerHasCallableHotline)
                            &bull; Hotline: {{ $footerHotline }}
                        @endif
                        &bull; Email: {{ $footerSupportEmail }}
                    </p>
                    <p class="mayhen_client_footer_copyright">
                        &copy; {{ date('Y') }} {{ $footerBrandName }} (mayhen.vn). Bảo lưu mọi quyền.
                    </p>
                </div>

                <div class="mayhen_client_footer_legal_links">
                    <a href="{{ route('privacy') }}" class="mayhen_client_footer_legal_link">Bảo Mật</a>
                    <span class="mayhen_client_footer_legal_sep">&bull;</span>
                    <a href="{{ route('policy.complaints') }}" class="mayhen_client_footer_legal_link">Khiếu Nại</a>
                    <span class="mayhen_client_footer_legal_sep">&bull;</span>
                    <a href="{{ route('policy.pricing') }}" class="mayhen_client_footer_legal_link">Chính Sách Giá</a>
                    <span class="mayhen_client_footer_legal_sep">&bull;</span>
                    <a href="{{ route('policy.payment') }}" class="mayhen_client_footer_legal_link">Thanh Toán</a>
                    <span class="mayhen_client_footer_legal_sep">&bull;</span>
                    <a href="{{ route('policy.delivery_refund') }}" class="mayhen_client_footer_legal_link">Hoàn Tiền</a>
                    <span class="mayhen_client_footer_legal_sep">&bull;</span>
                    <a href="{{ route('terms') }}" class="mayhen_client_footer_legal_link">Điều Khoản</a>
                </div>
            </div>
        </div>
    </div>
</footer>
