{{--
    Logo và lời giới thiệu Mây Hẹn ở cuối thiệp của gói miễn phí.
    Gói nào được bỏ logo do quyền 'remove_branding' quyết định (Admin → Gói Cước).

    $creditOwner      : chủ thiệp (null = khách chưa đăng nhập)
    $creditInvitation : thiệp cưới, để tính cả gói gắn riêng trên thiệp (thiệp sự kiện bỏ trống)
    $creditCreateUrl  : đường dẫn tạo thiệp, dạng /tao-thiep...
    $creditSource     : utm_source, để biết khách đến từ loại thiệp nào
    $creditTemplate   : slug mẫu thiệp
    $creditForOwner   : người đang xem là chủ thiệp
--}}
@php
    $creditAccess = app(\App\Services\FeatureAccess::class);
    $showBrandCredit = ! $creditAccess->allows($creditOwner ?? null, 'remove_branding', $creditInvitation ?? null);
@endphp
@if($showBrandCredit)
    @php
        $creditBrand = \App\Models\PlatformSetting::getBrandName();
        $creditLogo = \App\Models\PlatformSetting::getValue(\App\Models\PlatformSetting::GROUP_BRAND_SEO, 'brand_logo', '/storage/images/client/business/mayhen-logo.png');
        // Thiệp có thể mở trên tên miền riêng nên luôn trỏ về trang chính.
        $creditBase = rtrim((string) config('app.url', 'https://mayhen.vn'), '/');
        $creditUrl = static fn (string $path, string $position): string => $creditBase.$path.(str_contains($path, '?') ? '&' : '?').http_build_query([
            'utm_source' => $creditSource,
            'utm_medium' => $position,
            'utm_campaign' => 'gioi_thieu_tu_thiep',
            'utm_content' => $creditTemplate ?? '',
        ]);
    @endphp
    <style>
        .mayhen_invitation_brand_credit {
            position: relative;
            z-index: 1;
            clear: both;
            flex: 0 0 100%;
            width: 100%;
            box-sizing: border-box;
            padding: 28px 20px calc(92px + env(safe-area-inset-bottom, 0px));
            background: #FAF8F5;
            border-top: 1px solid #EFE8DD;
            color: #5C5349;
            font-family: Inter, system-ui, -apple-system, 'Segoe UI', sans-serif;
            font-size: 14px;
            line-height: 1.55;
            text-align: center;
        }
        .mayhen_invitation_brand_credit_home {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: inherit;
            text-decoration: none;
        }
        .mayhen_invitation_brand_credit_logo { display: block; width: auto; height: 40px; max-width: 180px; object-fit: contain; }
        .mayhen_invitation_brand_credit_home strong { color: #1F1D1A; font-weight: 600; }
        .mayhen_invitation_brand_credit_cta {
            display: flex;
            align-items: center;
            justify-content: center;
            width: fit-content;
            min-height: 44px;
            margin: 14px auto 0;
            padding: 0 22px;
            border: 1px solid #85182A;
            border-radius: 999px;
            color: #85182A;
            font-weight: 600;
            text-decoration: none;
        }
        .mayhen_invitation_brand_credit_cta:hover { background: #85182A; color: #FFFFFF; }
        .mayhen_invitation_brand_credit a:focus-visible { outline: 2px solid #85182A; outline-offset: 3px; }
        .mayhen_invitation_brand_credit_owner { margin: 16px auto 0; max-width: 420px; font-size: 13px; }
        .mayhen_invitation_brand_credit_owner a { color: #85182A; font-weight: 600; }
        @media print { .mayhen_invitation_brand_credit { display: none; } }
    </style>
    <aside class="mayhen_invitation_brand_credit" aria-label="Giới thiệu {{ $creditBrand }}">
        <a class="mayhen_invitation_brand_credit_home" href="{{ $creditUrl('/', 'logo') }}" target="_blank" rel="noopener">
            <img class="mayhen_invitation_brand_credit_logo" src="{{ resolve_webp_asset($creditLogo) }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">
            <span>Thiệp được tạo miễn phí tại <strong>{{ $creditBrand }}</strong></span>
        </a>
        <a class="mayhen_invitation_brand_credit_cta" href="{{ $creditUrl($creditCreateUrl, 'nut_tao_thiep') }}" target="_blank" rel="noopener">Tạo thiệp của bạn</a>
        @if(! empty($creditForOwner))
            <p class="mayhen_invitation_brand_credit_owner">
                Chỉ bạn thấy dòng này: từ gói {{ $creditAccess->planName('remove_branding') }}, thiệp không còn logo {{ $creditBrand }}.
                <a href="{{ $creditBase.route('checkout.show', $creditAccess->checkoutSlug('remove_branding'), false) }}">Nâng cấp</a>
            </p>
        @endif
    </aside>
@endif
