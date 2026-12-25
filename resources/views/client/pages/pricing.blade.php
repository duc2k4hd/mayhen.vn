@extends('client.layouts.master')

@php
    $pricingBrandName = \App\Models\PlatformSetting::getBrandShortName();
    $pricingBrandNameUpper = \App\Models\PlatformSetting::getBrandNameUpper();

    // Nguồn giá duy nhất từ Admin (bảng plans) — mọi khối trên trang /bang-gia đọc đồng bộ từ đây
    $plansBySlug = $plans->keyBy('slug');
    $freePlan = $plansBySlug->get('free');
    $premiumPlan = $plansBySlug->get('premium');
    $plusPlan = $plansBySlug->get('plus');
    $proPlan = $plansBySlug->get('pro');

    $freePrice = (int) ($freePlan?->price ?? 0);
    $premiumPrice = (int) ($premiumPlan?->price ?? 0);
    $plusPrice = (int) ($plusPlan?->price ?? 0);
    $proPrice = (int) ($proPlan?->price ?? 0);

    $freePriceFormatted = $freePlan?->formatted_price ?? '0đ';
    $premiumPriceFormatted = $premiumPlan?->formatted_price ?? '0đ';
    $plusPriceFormatted = $plusPlan?->formatted_price ?? (number_format($plusPrice, 0, ',', '.') . 'đ');
    $proPriceFormatted = $proPlan?->formatted_price ?? (number_format($proPrice, 0, ',', '.') . 'đ');

    $pricingLowPrice = (string) ((int) ($plans->min('price') ?? 0));
    $pricingHighPrice = (string) ((int) ($plans->max('price') ?? $proPrice));
    $pricingOfferList = $plans->map(fn ($p) => [
        '@type' => 'Offer',
        'name' => $p->name,
        'price' => (string) ((int) $p->price),
        'priceCurrency' => 'VND',
        'availability' => 'https://schema.org/InStock',
    ])->values()->all();

    $saveScale1 = number_format(max(0, 1200000 - $plusPrice), 0, ',', '.') . 'đ';
    $saveScale2 = number_format(max(0, 2800000 - $plusPrice), 0, ',', '.') . 'đ';
    $saveScale3 = number_format(max(0, 5200000 - $proPrice), 0, ',', '.') . 'đ';
    $saveScale4 = number_format(max(0, 8500000 - $proPrice), 0, ',', '.') . 'đ';
@endphp

@section('title', 'Bảng Giá Thiệp Cưới Online, Xem Bảng Giá Chi Tiết ' . date('Y'))
@section('meta_description', 'Xem bảng giá thiệp cưới online mới nhất '. date('Y').' tại ' . $pricingBrandName . '. 4 gói minh bạch: Free ' . $freePriceFormatted . ' (3 tháng), Premium ' . $premiumPriceFormatted . ' (3 tháng), Plus ' . $plusPriceFormatted . ' (6 tháng), Pro ' . $proPriceFormatted . ' (1 năm). Thanh toán 1 lần, không phí ẩn.')
@section('meta_keywords', 'bảng giá thiệp cưới, giá thiệp cưới, giá thiệp cưới online, chi phí làm thiệp cưới, giá in thiệp cưới, thiệp cưới online giá rẻ, thiệp cưới online miễn phí, ' . mb_strtolower($pricingBrandName, 'UTF-8'))

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            '@id' => url('/bang-gia') . '/#breadcrumb',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Trang chủ',
                    'item' => url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Bảng giá',
                    'item' => url('/bang-gia'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => 'Bảng giá thiệp cưới',
                    'item' => url('/bang-gia'),
                ],
            ],
        ],
        [
            '@type' => 'Product',
            '@id' => url('/bang-gia') . '/#product',
            'name' => 'Thiệp Cưới Online ' . $pricingBrandName,
            'description' => 'Nền tảng tạo thiệp cưới online, thiệp cưới điện tử cao cấp. Bảng giá minh bạch theo chu kỳ 3 tháng, 6 tháng và 1 năm, thanh toán 1 lần không phát sinh phí ẩn.',
            'brand' => [
                '@type' => 'Brand',
                'name' => $pricingBrandName,
            ],
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'VND',
                'lowPrice' => $pricingLowPrice,
                'highPrice' => $pricingHighPrice,
                'offerCount' => (string) count($pricingOfferList),
                'availability' => 'https://schema.org/InStock',
                'offers' => $pricingOfferList,
            ],
        ],
        [
            '@type' => 'FAQPage',
            '@id' => url('/bang-gia') . '/#faq',
            'mainEntity' => [
                [
                    '@type' => 'Question',
                    'name' => 'Giá thiệp cưới online tại ' . $pricingBrandName . ' là bao nhiêu?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'Bảng giá thiệp cưới online tại ' . $pricingBrandName . ' gồm 4 gói: Gói Trải Nghiệm (Free) giá ' . $freePriceFormatted . ' không cần đăng nhập, Gói Thành Viên (Premium) giá ' . $premiumPriceFormatted . ' yêu cầu đăng nhập, Gói Hạnh Phúc (Plus) giá ' . $plusPriceFormatted . ' và Gói Trọn Vẹn (Pro VIP) giá ' . $proPriceFormatted . '. Thanh toán 1 lần duy nhất cho toàn bộ đám cưới, không thu phí duy trì hàng tháng.',
                    ],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'Chi phí làm thiệp cưới online so với giá in thiệp cưới giấy chênh lệch thế nào?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'Với giả định một đám cưới 300 - 500 khách in thiệp giấy tốn khoảng 3.000.000đ đến 6.000.000đ, chưa kể thời gian đi phát tận tay, thì giá thiệp cưới online chỉ từ ' . $freePriceFormatted . ' đến ' . $proPriceFormatted . ' và bạn gửi cùng một link cho khách mời qua Zalo, mạng xã hội. Mức tiết kiệm thực tế tùy số lượng và chất liệu thiệp giấy bạn chọn.',
                    ],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'Gói thiệp cưới miễn phí (0đ) có bị giới hạn khách mời hay bị xóa sau đám cưới không?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'Gói miễn phí tại ' . $pricingBrandName . ' cho phép bạn tạo 1 thiệp cưới, xem trước và chia sẻ link mà không giới hạn lượt khách xem, không chèn quảng cáo của bên thứ ba. Cuối thiệp miễn phí có logo ' . $pricingBrandName . '. Thiệp tồn tại 3 tháng kể từ ngày tạo; hết hạn thì link ngừng hiển thị và ảnh, nhạc được dọn khỏi máy chủ.',
                    ],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'Đám cưới có 2 lễ ở 2 quê (Nhà Trai và Nhà Gái) thì tính giá thiệp cưới thế nào?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'Trong trang Thiệp của tôi, bạn dùng chức năng Nhân bản Vu Quy / Tân Hôn để tạo thêm link riêng cho Nhà Trai (Lễ Thành Hôn) hoặc Nhà Gái (Lễ Vu Quy), rồi chỉnh ngày giờ, địa chỉ của từng bên. Mỗi bản nhân ra được tính vào hạn mức số thiệp của gói.',
                    ],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'Có phát sinh khoản phí duy trì, phí server hay phí nhận tiền mừng cưới không?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'Hoàn toàn không. ' . $pricingBrandName . ' cam kết không phí duy trì server, không phí gia hạn ẩn. Tiền mừng cưới qua mã QR chuyển thẳng 100% vào tài khoản ngân hàng chính chủ của cô dâu chú rể, ' . $pricingBrandName . ' không giữ tiền và không thu bất kỳ đồng phí giao dịch nào.',
                    ],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'Mất bao lâu để hoàn thiện một mẫu thiệp cưới sau khi chọn gói?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'Bạn chỉ mất khoảng 2 phút với mẫu thiệp tối giản (nhập tên và địa điểm tiệc cưới) hoặc 5 đến 10 phút với mẫu thiệp hoa lá, phong thư tem sáp đầy đủ album ảnh và nhạc nền. Bạn có thể tự tạo và xem thử hoàn toàn miễn phí; chỉ cần thanh toán khi chọn mẫu hoặc tính năng của gói Plus, Pro VIP.',
                    ],
                ],
            ],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/pricing.css') }}">
@endpush

@section('content')
    @php
        $invitationParam = request()->query('invitation_id') ?: request()->query('invitation');
        $checkoutParams = fn ($slug) => $invitationParam ? ['planSlug' => $slug, 'invitation_id' => $invitationParam] : ['planSlug' => $slug];
    @endphp
    <div class="mayhen_client_layout_container mayhen_pricing_wrapper">
        @if (session('plan_lock'))
            <div role="alert" style="background: #FFF7E6; border: 1px solid #C5A880; border-radius: 14px; padding: 14px 20px; margin-bottom: 20px; color: #1F1D1A; font-size: 14px; font-weight: 600;">
                🔒 {{ session('plan_lock') }}
            </div>
        @endif
        @if($invitationParam)
            <div style="background: rgba(197, 168, 128, 0.12); border: 1px solid #C5A880; border-radius: 14px; padding: 16px 20px; margin-bottom: 28px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #9C7A4A; font-weight: 600;">Nâng Cấp Gói Thiệp Cưới</span>
                    <p style="margin: 4px 0 0 0; font-size: 14px; color: #1F1D1A; font-weight: 500;">
                        Lựa chọn gói dịch vụ phù hợp để mở khóa thời hạn lưu trữ trọn vẹn, không giới hạn khách mời và nhạc nền độc quyền.
                    </p>
                </div>
                <a href="{{ route('account.invitations') }}" style="font-size: 13px; color: #1F1D1A; text-decoration: none; font-weight: 600;">
                    &larr; Về danh sách thiệp
                </a>
            </div>
        @endif
        <!-- ==========================================
             1. HERO HEADER
             ========================================== -->
        <header class="mayhen_pricing_header">
            <span class="mayhen_pricing_kicker">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                Bảng Giá Thiệp Cưới Minh Bạch {{ date('Y') }}
            </span>
            <h1 class="mayhen_pricing_title">
                Bảng Giá Thiệp Cưới Online <br>
                <span class="mayhen_pricing_title_accent">Minh Bạch 1 Lần, Không Phí Ẩn</span>
            </h1>
            <p class="mayhen_pricing_desc">
                So với giá in thiệp cưới giấy truyền thống từ 3 - 6 triệu đồng, thiệp cưới online {{ $pricingBrandName }} giúp bạn giảm đáng kể chi phí in ấn. Tạo thử và xem trước miễn phí; chỉ trả tiền khi chọn mẫu hoặc tính năng của gói Plus, Pro VIP.
            </p>

            <div class="mayhen_pricing_trust_strip">
                <div class="mayhen_pricing_trust_item">
                    <svg class="mayhen_pricing_trust_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Không phí phát sinh ẩn</span>
                </div>
                <div class="mayhen_pricing_trust_item">
                    <svg class="mayhen_pricing_trust_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Không giới hạn lượt khách xem</span>
                </div>
                <div class="mayhen_pricing_trust_item">
                    <svg class="mayhen_pricing_trust_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Không chèn quảng cáo của bên thứ ba</span>
                </div>
                <div class="mayhen_pricing_trust_item">
                    <svg class="mayhen_pricing_trust_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Nhận mừng cưới 0% phí trung gian</span>
                </div>
            </div>

            {{-- TASK-VAL-25: Plan Fit Advisor Banner --}}
            <div class="mayhen_pricing_advisor_banner">
                <span class="mayhen_pricing_advisor_text">
                    Chưa biết chọn gói nào phù hợp với quy mô hôn lễ?
                </span>
                <a href="{{ route('pricing.advisor') }}" class="mayhen_pricing_advisor_link">
                    Làm khảo sát 30 giây để nhận tư vấn &rarr;
                </a>
            </div>
        </header>

        <!-- ==========================================
             2. PRICING CARDS (BẢNG 4 GÓI GIÁ THIỆP CƯỚI)
             ========================================== -->
        @php
            $pricingUserState = $userPricingState ?? null;
            $pricingPendingOrder = is_array($pricingUserState) ? ($pricingUserState['pending_order'] ?? null) : null;
        @endphp

        @if ($pricingUserState && ($pricingUserState['is_admin'] ?? false))
            <div style="background: #1F1D1A; color: #F7F1E8; border: 1px solid #9C7A4A; border-radius: 14px; padding: 14px 20px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="font-size: 0.875rem;">
                    <strong>Đặc quyền Quản trị viên:</strong> Tài khoản của bạn luôn được cấp <strong>Gói Pro VIP vĩnh viễn</strong> (không giới hạn lượt tạo thiệp) — không cần đăng ký hay thanh toán thêm gói cước.
                </div>
                <a href="{{ route('admin.dashboard') }}" class="mayhen_pricing_advisor_link" style="color: #E8D5B7;">
                    Về Trang Quản Trị &rarr;
                </a>
            </div>
        @elseif ($pricingPendingOrder)
            <div style="background: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; border-radius: 14px; padding: 14px 20px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="font-size: 0.875rem;">
                    <strong>Bạn đang có phiên thanh toán #{{ $pricingPendingOrder->order_code }} chưa hoàn tất</strong>
                    ({{ $pricingPendingOrder->plan?->name ?? 'Gói dịch vụ' }} &bull; {{ number_format($pricingPendingOrder->amount, 0, ',', '.') }}đ). Vui lòng hoàn tất hoặc hủy phiên cũ trước khi tạo đơn mới.
                </div>
                <a href="{{ route('checkout.session', ['orderCode' => $pricingPendingOrder->order_code, 'token' => $pricingPendingOrder->checkout_token]) }}" class="mayhen_client_button_base mayhen_client_button_primary mayhen_client_button_sm">
                    Mở Lại Mã QR Thanh Toán &rarr;
                </a>
            </div>
        @elseif ($pricingUserState && ($pricingUserState['active_plan_slug'] ?? null) === 'pro')
            <div style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; border-radius: 14px; padding: 14px 20px; margin-bottom: 24px; font-size: 0.875rem;">
                <strong>Tài khoản của bạn đang ở Gói Pro VIP</strong>
                @if (! empty($pricingUserState['active_plan_expiry']))
                    (còn hiệu lực đến hết ngày <strong>{{ $pricingUserState['active_plan_expiry']->format('d/m/Y') }}</strong>)
                @endif
                — Bạn đã mở khóa toàn bộ đặc quyền cao nhất và không cần đăng ký thêm gói nào trong thời gian này.
            </div>
        @endif

        <div class="mayhen_pricing_grid" id="bang-gia-cac-goi">
            @foreach ($plans as $plan)
                @php
                    $isProPlan = $plan->slug === 'pro';
                    $tierEyebrow = match ($plan->slug) {
                        'free' => 'Khởi đầu nhanh',
                        'premium' => 'Tài khoản thành viên',
                        'plus' => 'Gói nổi bật',
                        'pro' => 'Trọn gói cao cấp',
                        default => 'Gói dịch vụ',
                    };
                    $periodLabel = match ($plan->slug) {
                        'free' => 'Miễn phí · Không cần đăng nhập',
                        'premium' => 'Miễn phí · Khi đăng nhập tài khoản',
                        'plus', 'pro' => 'Thanh toán 1 lần · Lưu trữ ' . $plan->duration_label,
                        default => trim((string) ($plan->period ?? ''), '/ '),
                    };
                    // Số thiệp, thời hạn và quyền lợi đều lấy từ Admin → Gói Cước & Đăng Ký.
                    $quotaPill = $plan->enforced_max_invitations . ' thiệp · Lưu ' . $plan->duration_label;
                    $canonicalCardFeatures = $plan->display_features;
                    $cardModifiers = [];
                    if ($plan->is_featured) {
                        $cardModifiers[] = 'mayhen_pricing_card_featured';
                    }
                    if ($isProPlan) {
                        $cardModifiers[] = 'mayhen_pricing_card_pro';
                    }
                @endphp
                <article class="mayhen_pricing_card {{ implode(' ', $cardModifiers) }}">
                    <div class="mayhen_pricing_card_top">
                        <span class="mayhen_pricing_tier_tag {{ $plan->is_featured ? 'mayhen_pricing_tier_tag--featured' : '' }} {{ $isProPlan ? 'mayhen_pricing_tier_tag--pro' : '' }}">
                            {{ $tierEyebrow }}
                        </span>
                        <h2 class="mayhen_pricing_name">{{ $plan->name }}</h2>
                        <p class="mayhen_pricing_card_desc">{{ $plan->description }}</p>
                    </div>

                    <div class="mayhen_pricing_price_wrap">
                        <div class="mayhen_pricing_price_row">
                            <span class="mayhen_pricing_amount">{{ $plan->formatted_price }}</span>
                            @if ($quotaPill)
                                <span class="mayhen_pricing_quota_pill">{{ $quotaPill }}</span>
                            @endif
                        </div>
                        <span class="mayhen_pricing_period">{{ $periodLabel }}</span>
                    </div>

                    <ul class="mayhen_pricing_feature_list">
                        @foreach ($canonicalCardFeatures as $feature)
                            <li class="mayhen_pricing_feature_item">
                                <svg class="mayhen_pricing_feature_check" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mayhen_pricing_card_footer">
                        <a href="#chi-tiet-tinh-nang-theo-goi" class="mayhen_pricing_card_more_link">
                            Xem bảng chi tiết &amp; hướng dẫn &darr;
                        </a>
                        @php
                            $uIsAdmin = is_array($pricingUserState) && ($pricingUserState['is_admin'] ?? false);
                            $uPlanSlug = is_array($pricingUserState) ? ($pricingUserState['active_plan_slug'] ?? null) : null;
                            $uPlanExpiry = is_array($pricingUserState) ? ($pricingUserState['active_plan_expiry'] ?? null) : null;
                        @endphp

                        @if ($plan->slug === 'free')
                            <a href="{{ route('templates.index', ['tier' => 'free']) }}" class="mayhen_pricing_cta mayhen_pricing_cta--outline">
                                {{ $plan->cta }}
                            </a>
                        @elseif ($plan->slug === 'premium')
                            <a href="{{ auth()->check() ? route('templates.index', ['tier' => 'premium']) : route('login', ['redirect' => route('templates.index', ['tier' => 'premium'])]) }}" class="mayhen_pricing_cta mayhen_pricing_cta--outline">
                                {{ $plan->cta }}
                            </a>
                        @elseif ($uIsAdmin)
                            <span class="mayhen_pricing_cta mayhen_pricing_cta--status" aria-disabled="true">
                                Đặc Quyền Admin · Pro
                            </span>
                        @elseif ($uPlanSlug === 'pro')
                            <span class="mayhen_pricing_cta mayhen_pricing_cta--status" aria-disabled="true">
                                {{ $plan->slug === 'pro' ? ('Đang Sử Dụng'.($uPlanExpiry ? ' · '.$uPlanExpiry->format('d/m/Y') : '')) : 'Đang Ở Gói Pro VIP' }}
                            </span>
                        @elseif ($uPlanSlug === 'plus' && $plan->slug === 'plus')
                            <span class="mayhen_pricing_cta mayhen_pricing_cta--status" aria-disabled="true">
                                Đang Sử Dụng{{ $uPlanExpiry ? ' · '.$uPlanExpiry->format('d/m/Y') : '' }}
                            </span>
                        @elseif ($pricingPendingOrder)
                            <a href="{{ route('checkout.session', ['orderCode' => $pricingPendingOrder->order_code, 'token' => $pricingPendingOrder->checkout_token]) }}" class="mayhen_pricing_cta {{ $plan->slug === 'pro' ? 'mayhen_pricing_cta--gold' : 'mayhen_pricing_cta--primary' }}">
                                Tiếp Tục Đơn #{{ $pricingPendingOrder->order_code }}
                            </a>
                        @elseif ($plan->slug === 'pro')
                            <a href="{{ route('checkout.show', $checkoutParams('pro')) }}" class="mayhen_pricing_cta mayhen_pricing_cta--gold">
                                {{ $uPlanSlug === 'plus' ? 'Nâng Cấp Lên Pro VIP →' : $plan->cta }}
                            </a>
                        @else
                            <a href="{{ route('checkout.show', $checkoutParams($plan->slug)) }}" class="mayhen_pricing_cta mayhen_pricing_cta--primary">
                                {{ $plan->cta }}
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <!-- ==========================================
             2.5. BẢNG ĐỐI CHIẾU CHI TIẾT TOÀN BỘ TÍNH NĂNG THEO GÓI (CÓ LINK & HƯỚNG DẪN)
             ========================================== -->
        @php
            $accountInvUrl = auth()->check() ? route('account.invitations') : route('login', ['redirect' => route('account.invitations')]);
            $featureMatrixGroups = [
                [
                    'id' => 'nhom-thiet-ke-ai',
                    'label' => '1. Tạo Thiệp & AI',
                    'title' => '1. Tạo & Thiết Kế Thiệp Cưới (Studio & AI)',
                    'docs_url' => route('docs.show', ['category' => '02-studio-editor', 'slug' => 'CLI-EDIT-001']),
                    'docs_label' => 'Hướng dẫn Studio',
                    'rows' => [
                        ['name' => 'Hạn mức số lượng thiệp & Thời hạn lưu trữ link', 'url' => route('invitation.create'), ...array_merge(array_fill_keys(['free', 'premium', 'plus', 'pro'], '—'), $plans->mapWithKeys(fn ($p) => [$p->slug => $p->enforced_max_invitations . ' thiệp · ' . $p->duration_label])->all())],
                        ['name' => 'Kho mẫu thiệp cưới & Xem thử tương tác', 'url' => route('templates.index'), 'free' => 'Mẫu Free', 'premium' => 'Free + Premium', 'plus' => 'Free + Premium', 'pro' => 'Toàn bộ, gồm mẫu Pro'],
                        ['name' => 'Studio tạo thiệp (chỉnh sửa trực tiếp, tải ảnh, tự động lưu)', 'url' => route('invitation.create'), 'free' => true, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['name' => 'Căn tiêu điểm ảnh thông minh (Smart Focal Point) & Soi đa thiết bị', 'url' => $accountInvUrl, 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['feature' => 'ai_studio', 'name' => 'Tạo Thiệp Tự Động bằng AI (tự viết lời ngỏ, tự phối bố cục và phối lại)', 'url' => route('curated.create'), 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['name' => 'AI Copywriting Suite (viết chuyện tình yêu, lời mời, cảm ơn, dịch thuật)', 'url' => route('invitation.create'), 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['feature' => 'paper_scan', 'name' => 'Quét & bóc tách thiệp cưới giấy sang thiệp online bằng AI', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'ceremony_fork', 'name' => 'Nhân bản thiệp & Tách lễ tiệc riêng (Nhà Trai / Nhà Gái / Báo Hỷ)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                    ],
                ],
                [
                    'id' => 'nhom-tuy-bien',
                    'label' => '2. Tùy Biến Thiệp',
                    'title' => '2. Tùy Biến Nội Dung & Trải Nghiệm Trong Thiệp',
                    'docs_url' => route('docs.show', ['category' => '03-public-invitation', 'slug' => 'CLI-INVT-001']),
                    'docs_label' => 'Hướng dẫn Tùy biến',
                    'rows' => [
                        ['name' => 'Đủ 10 phần: Bìa, Gia đình, Đếm ngược, Bản đồ, Album, VietQR, Ký tên, RSVP', 'url' => route('templates.index'), 'free' => true, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['name' => 'Quản lý Hành trình yêu, Album ảnh, Dresscode, Lịch trình (.ics), Bản đồ & Thời tiết', 'url' => $accountInvUrl, 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['name' => 'Hộp mừng cưới VietQR (0% phí) & Danh sách quà tân hôn (Gift Registry)', 'url' => $accountInvUrl, 'free' => 'Cơ bản', 'premium' => true, 'plus' => true, 'pro' => true],
                        ['name' => 'Kho nhạc nền cưới lãng mạn có sẵn', 'url' => $accountInvUrl, 'free' => true, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['feature' => 'music_upload', 'name' => 'Tự tải nhạc nền MP3 riêng', 'url' => $accountInvUrl],
                        ['name' => 'Mật khẩu bảo vệ thiệp & Trung tâm minh bạch quyền riêng tư', 'url' => $accountInvUrl, 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['feature' => 'wax_seal', 'name' => 'Tem sáp hoàng gia (Wax Seal) tùy chỉnh màu & monogram', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'multi_event', 'name' => 'Quản lý Đa sự kiện (Dạm ngõ, Ăn hỏi, Thành hôn, Báo hỷ trong 1 thiệp)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'smart_groups', 'name' => 'Cá nhân hóa lời ngỏ & nội dung riêng theo nhóm khách (Persona / Smart Groups)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'remove_branding', 'name' => 'Bỏ logo và lời giới thiệu ' . $pricingBrandName . ' ở cuối thiệp', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'multilingual', 'name' => 'Thiệp cưới Đa ngôn ngữ quốc tế (Việt – Anh – Nhật – Hàn...)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                    ],
                ],
                [
                    'id' => 'nhom-khach-rsvp',
                    'label' => '3. Khách Mời & RSVP',
                    'title' => '3. Quản Lý Khách Mời, RSVP & Phân Phối Thiệp',
                    'docs_url' => route('docs.show', ['category' => '04-guest-rsvp', 'slug' => 'CLI-GUEST-001']),
                    'docs_label' => 'Hướng dẫn Khách mời',
                    'rows' => [
                        ['name' => 'Quản lý danh sách khách mời, Nhập/Xuất CSV, In sổ & Link cá nhân hóa từng khách', 'url' => $accountInvUrl, 'free' => true, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['name' => 'Sổ lưu bút, Kiểm duyệt lời chúc & Sổ mừng cưới (theo dõi tiền mừng, đánh dấu cảm ơn)', 'url' => $accountInvUrl, 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['name' => 'Bộ công cụ chia sẻ Zalo, Thẻ chia sẻ SVG & Phân phối thiệp hàng loạt', 'url' => $accountInvUrl, 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['feature' => 'gentle_reminder', 'name' => 'Nhắc hẹn tinh tế (Gentle Reminder) cho khách chưa xác nhận RSVP', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'rsvp_survey', 'name' => 'Hạn chót RSVP, Khảo sát suất ăn chay/dị ứng & Xe đưa đón (Xuất file Bếp/Xe)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'duplicate_guest', 'name' => 'Lọc trùng khách mời, Gộp bản ghi thông minh & Sổ kiểm toán lịch sử RSVP', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'family_portal', 'name' => 'Cổng Gia Đình Hai Bên (Phụ huynh tự nhập khách bằng mã PIN)','url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'broadcast', 'name' => 'Thông báo khẩn cấp trên thiệp & Dời lịch cưới kèm tái xác nhận RSVP', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                    ],
                ],
                [
                    'id' => 'nhom-van-hanh',
                    'label' => '4. Vận Hành Ngày Cưới',
                    'title' => '4. Vận Hành Sảnh Tiệc & Trình Chiếu Ngày Cưới',
                    'docs_url' => route('docs.show', ['category' => '06-checkin-livewall', 'slug' => 'CLI-CKIN-001']),
                    'docs_label' => 'Hướng dẫn Vận hành',
                    'rows' => [
                        ['feature' => 'slideshow', 'name' => 'Slide Trình Chiếu Tiệc Cưới 16:9 (Màn LED — 3 mẫu điện ảnh, chỉnh sửa kiểu Canva)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'video_1080p', 'name' => 'Xuất video trình chiếu Full HD 1080p', 'url' => $accountInvUrl],
                        ['feature' => 'video_4k', 'name' => 'Xuất video trình chiếu 4K', 'url' => $accountInvUrl],
                        ['feature' => 'metaverse', 'name' => 'Đám Cưới Online 3D (khách ở xa vào dự tiệc trực tuyến)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                        ['feature' => 'seating', 'name' => 'Sơ đồ xếp bàn tiệc trực quan 2D & In bản đồ chỗ ngồi cho nhà hàng', 'url' => route('premium.preview', 'seating'), 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'table_finder', 'name' => 'Khách tự tra cứu vị trí bàn tiệc', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'live_coordination', 'name' => 'Bảng điều phối ngày cưới trực tiếp & Radar sẵn sàng Tuần lễ cưới', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                        ['feature' => 'checkin', 'name' => 'Cổng lễ tân quét QR Check-in, xử lý khách phát sinh & Bàn giao ca trực', 'url' => route('premium.preview', 'checkin'), 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                        ['feature' => 'kiosk', 'name' => 'Màn hình Kiosk chào mừng sảnh cưới (Welcome Kiosk)', 'url' => route('premium.preview', 'welcome-kiosk'), 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                        ['feature' => 'live_wall', 'name' => 'Bức tường chiếu trực tiếp (Live Wall)', 'url' => route('premium.preview', 'live-wall')],
                        ['feature' => 'photo_drop', 'name' => 'Album ảnh khách chụp tại tiệc (Photo Drop QR)', 'url' => $accountInvUrl],
                        ['feature' => 'signature_mosaic', 'name' => 'Bức tranh Ký Tên Vàng trình chiếu toàn màn hình (Signature Mosaic Wall)', 'url' => route('premium.preview', 'signature-mosaic'), 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                        ['feature' => 'usher_tablet', 'name' => 'Tablet điều phối chỗ ngồi cơ động (Usher Tablet)', 'url' => $accountInvUrl],
                        ['feature' => 'last_minute_log', 'name' => 'Nhật ký phát sinh giờ chót', 'url' => $accountInvUrl],
                        ['feature' => 'offline_pack', 'name' => 'Gói dự phòng mất mạng ngày cưới (Offline Pack HTML/JSON) & Vendor Brief', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                    ],
                ],
                [
                    'id' => 'nhom-ke-hoach-ky-niem',
                    'label' => '5. Kế Hoạch & Kỷ Niệm',
                    'title' => '5. Kế Hoạch Cưới & Lưu Giữ Kỷ Niệm Hậu Sự Kiện',
                    'docs_url' => route('docs.show', ['category' => '09-time-capsule', 'slug' => 'CLI-TIME-001']),
                    'docs_label' => 'Hướng dẫn Kỷ niệm',
                    'rows' => [
                        ['name' => 'Xem ngày cưới hỏi đẹp & Cẩm nang Nghi lễ 3 miền', 'url' => route('wedding.dates.index'), 'free' => true, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['name' => 'Lập kế hoạch cưới, Checklist 3 miền, Ngân sách VND & Quản lý nhà cung cấp', 'url' => route('wedding.planner.index'), 'free' => 'Tính nhanh', 'premium' => '2 hồ sơ · 5 AI/ngày', 'plus' => '5 hồ sơ · 15 AI/ngày', 'pro' => '20 hồ sơ · 50 AI/ngày'],
                        ['feature' => 'stationery', 'name' => 'Bộ ấn phẩm đồng bộ & Thẻ kẹp thiệp giấy / QR để bàn in ấn (SVG/PDF)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'memory_vault', 'name' => 'Két kỷ niệm số (Memory Vault) & Sách kỷ yếu in ấn lưu giữ lời chúc', 'url' => route('premium.preview', 'memory-vault'), 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'time_capsule', 'name' => 'Hộp Thời Gian Kỷ Niệm Tương Lai (Time Capsule)', 'url' => $accountInvUrl],
                        ['feature' => 'anniversary', 'name' => 'Nhắc hẹn kỷ niệm ngày cưới', 'url' => $accountInvUrl],
                    ],
                ],
                [
                    'id' => 'nhom-ky-thuat-ten-mien',
                    'label' => '6. Kỹ Thuật & Tên Miền',
                    'title' => '6. Kỹ Thuật, Kiểm Định Chất Lượng & Tên Miền Riêng',
                    'docs_url' => route('docs.show', ['category' => '10-partner-privacy', 'slug' => 'CLI-PART-001']),
                    'docs_label' => 'Hướng dẫn Kỹ thuật',
                    'rows' => [
                        ['name' => 'Bác Sĩ Chất Lượng Thiệp & Kho tệp Media quản lý dung lượng', 'url' => $accountInvUrl, 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                        ['feature' => 'publish_diff', 'name' => 'So sánh bản nháp vs bản xuất bản & Khôi phục phiên bản cũ (Rollback)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'analytics', 'name' => 'Báo cáo thống kê lượt xem, tương tác chi tiết & Xuất CSV', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => true, 'pro' => true],
                        ['feature' => 'custom_domain', 'name' => 'Tên miền riêng (Custom Domain) & Subdomain đẹp (tenban.mayhen.vn)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => false, 'pro' => true],
                        ['name' => 'Tải trọn gói dữ liệu thiệp của bạn (.ZIP)', 'url' => $accountInvUrl, 'free' => false, 'premium' => true, 'plus' => true, 'pro' => true],
                    ],
                ],
                [
                    'id' => 'nhom-he-sinh-thai',
                    'label' => '7. Hệ Sinh Thái & Công Cụ',
                    'title' => '7. Hệ Sinh Thái Thiệp Sự Kiện & Công Cụ Văn Hóa – Tâm Lý',
                    'docs_url' => route('docs.show', ['category' => '11-services-and-ai', 'slug' => 'CLI-SVC-001']),
                    'docs_label' => 'Hướng dẫn Hệ sinh thái',
                    'rows' => [
                        ['name' => 'Hệ sinh thái Thiệp Sự Kiện (Sinh nhật, Tân gia, Thôi nôi, Khai trương, Mừng thọ)', 'url' => route('event_invitations.index'), 'free' => 'Dùng thử', 'premium' => '1 thiệp xuất bản', 'plus' => '10 thiệp xuất bản', 'pro' => 'Không giới hạn (5/ngày)'],
                        ['name' => 'Gia Phả Online 2D/3D (kéo thả, 4 mẫu di sản, khóa mật khẩu)', 'url' => route('family_tree.index'), 'free' => 'Tạo thử', 'premium' => 'Tối đa 3 cây', 'plus' => 'Tối đa 10 cây', 'pro' => 'Tối đa 30 cây'],
                        ['name' => 'Vạn Niên Lịch & Lịch Gia Đình Âm Lịch (đổi ngày, 24 tiết khí, ngày giỗ, xuất .ics)', 'url' => route('calendar.index'), 'free' => 'Tra cứu', 'premium' => 'Lưu & Xuất .ics', 'plus' => true, 'pro' => true],
                        ['name' => 'Tử Vi Đẩu Số, Bát Tự (Tứ Trụ), Thần Số Học, Tarot, Kinh Dịch, Xem Tuổi Vợ Chồng, Xem Chỉ Tay, MBTI & Big Five', 'url' => route('tuvi.index'), 'free' => app(\App\Services\AiQuotaConfigService::class)->formatTierSummary('free'), 'premium' => app(\App\Services\AiQuotaConfigService::class)->formatTierSummary('premium'), 'plus' => app(\App\Services\AiQuotaConfigService::class)->formatTierSummary('plus'), 'pro' => app(\App\Services\AiQuotaConfigService::class)->formatTierSummary('pro')],
                        ['feature' => 'bazi_advanced', 'name' => 'Bát Tự nâng cao (giờ mặt trời, so sánh trường phái, tra ngược)', 'url' => route('bazi.reverse')],
                        ['feature' => 'tarot_manual', 'name' => 'Tarot tự nhập lá bài đã rút', 'url' => route('tuvi.index')],
                        ['feature' => 'palm_export', 'name' => 'Xuất kết quả Xem Chỉ Tay', 'url' => route('tuvi.index')],
                        ['name' => 'Tạo video Reels kỷ niệm (mỗi tháng)', 'url' => $accountInvUrl, 'free' => false, 'premium' => false, 'plus' => '10 video', 'pro' => '30 video'],
                        ['name' => 'Đăng bài cộng đồng có gắn liên kết (mỗi tháng)', 'url' => route('community.index'), 'free' => false, 'premium' => false, 'plus' => '5 bài', 'pro' => '20 bài'],
                        ['name' => 'Trung tâm Hướng dẫn (/docs), Cẩm nang cưới, FAQ & Hỗ trợ kỹ thuật Ticket', 'url' => route('docs.index'), 'free' => 'Docs & FAQ', 'premium' => 'Ticket Hỗ trợ', 'plus' => 'Ticket Hỗ trợ', 'pro' => 'Ticket Hỗ trợ'],
                    ],
                ],
            ];

            // Dòng có 'feature' lấy đúng bảng tích trong Admin → Gói Cước, cùng nguồn với phần khóa trong code.
            $featureAccess = app(\App\Services\FeatureAccess::class);
            foreach ($featureMatrixGroups as $gi => $group) {
                foreach ($group['rows'] as $ri => $row) {
                    if (isset($row['feature'])) {
                        foreach (['free', 'premium', 'plus', 'pro'] as $colKey) {
                            $featureMatrixGroups[$gi]['rows'][$ri][$colKey] = $featureAccess->tierAllows($row['feature'], $colKey);
                        }
                    }
                }
            }
        @endphp

        <section class="mayhen_pricing_section mayhen_pricing_matrix_section" id="chi-tiet-tinh-nang-theo-goi" aria-labelledby="matrix-heading">
            <div class="mayhen_pricing_section_header">
                <span class="mayhen_pricing_section_kicker">Minh Bạch 100% Quyền Lợi</span>
                <h2 id="matrix-heading" class="mayhen_pricing_section_title">
                    Toàn Bộ Tính Năng Theo Từng Gói — Kèm Link &amp; Hướng Dẫn
                </h2>
                <p class="mayhen_pricing_section_desc">
                    Quyền lợi áp dụng theo nguyên tắc lũy tiến: gói cao hơn tự động bao gồm toàn bộ tính năng của gói thấp hơn. Bấm trực tiếp vào tên tính năng để trải nghiệm hoặc mở tài liệu hướng dẫn chi tiết.
                </p>
            </div>

            <nav class="mayhen_pricing_matrix_nav" aria-label="Nhảy nhanh tới nhóm tính năng">
                @foreach ($featureMatrixGroups as $grp)
                    <a href="#{{ $grp['id'] }}" class="mayhen_pricing_matrix_nav_pill">{{ $grp['label'] }}</a>
                @endforeach
            </nav>

            <div class="mayhen_pricing_matrix_groups">
                @foreach ($featureMatrixGroups as $grp)
                    <div class="mayhen_pricing_matrix_group" id="{{ $grp['id'] }}">
                        <div class="mayhen_pricing_matrix_group_head">
                            <h3 class="mayhen_pricing_matrix_group_title">{{ $grp['title'] }}</h3>
                            <a href="{{ $grp['docs_url'] }}" class="mayhen_pricing_matrix_docs_link">
                                {{ $grp['docs_label'] }} &rarr;
                            </a>
                        </div>

                        <div class="mayhen_pricing_matrix_table_wrap">
                            <table class="mayhen_pricing_matrix_table">
                                <thead>
                                    <tr>
                                        <th class="mayhen_pricing_matrix_col_feat">Tính Năng</th>
                                        <th>Free<small>{{ $freePriceFormatted }}</small></th>
                                        <th>Premium<small>{{ $premiumPriceFormatted }}</small></th>
                                        <th class="is-highlight">Plus<small>{{ $plusPriceFormatted }}</small></th>
                                        <th class="is-pro">Pro VIP<small>{{ $proPriceFormatted }}</small></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($grp['rows'] as $row)
                                        <tr>
                                            <td class="mayhen_pricing_matrix_col_feat">
                                                <a href="{{ $row['url'] }}" class="mayhen_pricing_matrix_feat_link">
                                                    {{ $row['name'] }}
                                                </a>
                                            </td>
                                            @foreach (['free', 'premium', 'plus', 'pro'] as $colKey)
                                                @php
                                                    $val = $row[$colKey];
                                                    $colClass = $colKey === 'plus' ? 'is-highlight' : ($colKey === 'pro' ? 'is-pro' : '');
                                                @endphp
                                                <td class="mayhen_pricing_matrix_cell {{ $colClass }}">
                                                    @if ($val === true)
                                                        <span class="mayhen_pricing_matrix_yes" aria-label="Có">✓</span>
                                                    @elseif ($val === false)
                                                        <span class="mayhen_pricing_matrix_no" aria-label="Không">—</span>
                                                    @else
                                                        <span class="mayhen_pricing_matrix_note">{{ $val }}</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Cầu nối Chương trình Đối tác Studio & Hệ sinh thái Công cụ --}}
            <div class="mayhen_pricing_matrix_footer_bar">
                <div>
                    <strong>Bạn là Studio Áo Cưới, Ảnh Viện hay Wedding Planner?</strong>
                    <p>Khởi tạo thiệp không giới hạn cho khách hàng, gắn logo thương hiệu Co-Branding độc quyền, bàn giao 1-chạm và nhận chiết khấu 20% – 30%.</p>
                </div>
                <div class="mayhen_pricing_matrix_footer_actions">
                    <a href="{{ route('partner.register') }}" class="mayhen_client_button_base mayhen_client_button_primary mayhen_client_button_sm">
                        Đăng Ký Đối Tác Studio &rarr;
                    </a>
                    <a href="{{ route('docs.index') }}" class="mayhen_client_button_base mayhen_client_button_secondary mayhen_client_button_sm">
                        Mở Trung Tâm Hướng Dẫn (/docs)
                    </a>
                </div>
            </div>
        </section>

        {{-- TASK-VAL-27 & TICKET-GATE-E1: Interactive Sandbox Value Preview Booster --}}
        <section class="mayhen_pricing_sandbox_section" aria-labelledby="sandbox-preview-heading">
            <div class="mayhen_pricing_sandbox_header">
                <span class="mayhen_pricing_sandbox_kicker">Trải Nghiệm Thực Tế</span>
                <h2 id="sandbox-preview-heading" class="mayhen_pricing_sandbox_title">
                    Xem Thử Các Tính Năng Cao Cấp Trong Gói Plus &amp; Pro
                </h2>
                <p class="mayhen_pricing_sandbox_desc">
                    {{ $pricingBrandName }} tin vào sự minh bạch tuyệt đối. Hãy trực tiếp trải nghiệm thử 4 tính năng vận hành sảnh tiệc trong môi trường mô phỏng trước khi quyết định nâng cấp.
                </p>
            </div>

            <div class="mayhen_pricing_sandbox_grid">
                <a href="{{ route('premium.preview', 'seating') }}" class="mayhen_pricing_sandbox_card">
                    <div>
                        <div class="mayhen_pricing_sandbox_icon">🍽️</div>
                        <h3 class="mayhen_pricing_sandbox_name">Sơ Đồ Bàn Tiệc</h3>
                        <p class="mayhen_pricing_sandbox_card_text">
                            Kéo thả phân bàn trực quan, tự động cân đối sức chứa, cảnh báo bàn quá tải và xuất bản in A4 cho nhà hàng.
                        </p>
                    </div>
                    <div class="mayhen_pricing_sandbox_btn">
                        <span>Trải nghiệm thử</span> &rarr;
                    </div>
                </a>

                <a href="{{ route('premium.preview', 'checkin') }}" class="mayhen_pricing_sandbox_card">
                    <div>
                        <div class="mayhen_pricing_sandbox_icon">📱</div>
                        <h3 class="mayhen_pricing_sandbox_name">Cổng Check-in Tiếp Tân</h3>
                        <p class="mayhen_pricing_sandbox_card_text">
                            Quét mã QR tra cứu số bàn trong 1 giây, bàn giao ca trực có mã PIN bảo vệ và xử lý ngoại lệ khách phát sinh.
                        </p>
                    </div>
                    <div class="mayhen_pricing_sandbox_btn">
                        <span>Trải nghiệm thử</span> &rarr;
                    </div>
                </a>

                <a href="{{ route('premium.preview', 'live-wall') }}" class="mayhen_pricing_sandbox_card">
                    <div>
                        <div class="mayhen_pricing_sandbox_icon">✨</div>
                        <h3 class="mayhen_pricing_sandbox_name">Màn Hình Chiếu Trực Tiếp</h3>
                        <p class="mayhen_pricing_sandbox_card_text">
                            Trình chiếu lời chúc và ảnh cưới lên màn LED sân khấu tiệc cưới theo thời gian thực với hiệu ứng lãng mạn.
                        </p>
                    </div>
                    <div class="mayhen_pricing_sandbox_btn">
                        <span>Trải nghiệm thử</span> &rarr;
                    </div>
                </a>

                <a href="{{ route('premium.preview', 'memory-vault') }}" class="mayhen_pricing_sandbox_card">
                    <div>
                        <div class="mayhen_pricing_sandbox_icon">📸</div>
                        <h3 class="mayhen_pricing_sandbox_name">Két Kỷ Niệm &amp; Photo Drop</h3>
                        <p class="mayhen_pricing_sandbox_card_text">
                            Khách quét mã tại bàn tải ảnh tự nhiên lên album chung, khóa tâm thư Hộp thời gian và tải Sách kỷ yếu PDF.
                        </p>
                    </div>
                    <div class="mayhen_pricing_sandbox_btn">
                        <span>Trải nghiệm thử</span> &rarr;
                    </div>
                </a>

                <a href="{{ route('premium.preview', 'welcome-kiosk') }}" class="mayhen_pricing_sandbox_card">
                    <div>
                        <div class="mayhen_pricing_sandbox_icon">🏛️</div>
                        <h3 class="mayhen_pricing_sandbox_name">Kiosk Sảnh Cưới</h3>
                        <p class="mayhen_pricing_sandbox_card_text">
                            Màn hình tablet/TV cửa sảnh tiệc: Slideshow Ken Burns, chuông pha lê Web Audio và popup chào đón khách theo số bàn khi check-in.
                        </p>
                    </div>
                    <div class="mayhen_pricing_sandbox_btn">
                        <span>Trải nghiệm thử</span> &rarr;
                    </div>
                </a>

                <a href="{{ route('premium.preview', 'signature-mosaic') }}" class="mayhen_pricing_sandbox_card">
                    <div>
                        <div class="mayhen_pricing_sandbox_icon">✍️</div>
                        <h3 class="mayhen_pricing_sandbox_name">Tranh Ký Tên Vàng</h3>
                        <p class="mayhen_pricing_sandbox_card_text">
                            Lưu lại nét ký tay độc bản của quan khách thành ảnh vector trong suốt và ghép thành bức tranh hoàng kim trình chiếu toàn màn hình.
                        </p>
                    </div>
                    <div class="mayhen_pricing_sandbox_btn">
                        <span>Trải nghiệm thử</span> &rarr;
                    </div>
                </a>
            </div>
        </section>

        <!-- ==========================================
             3. BOX SO SÁNH GIÁ THIỆP CƯỚI GIẤY VS THIỆP ONLINE
             ========================================== -->
        <section class="mayhen_pricing_section" aria-labelledby="so-sanh-gia-heading">
            <div class="mayhen_pricing_section_header">
                <span class="mayhen_pricing_section_kicker">So Sánh Thực Tế</span>
                <h2 id="so-sanh-gia-heading" class="mayhen_pricing_section_title">
                    Giá Thiệp Cưới Giấy Truyền Thống vs Giá Thiệp Cưới Online
                </h2>
                <p class="mayhen_pricing_section_desc">
                    Để bạn có cái nhìn khách quan nhất trước khi quyết định chi ngân sách cho thiệp mời ngày cưới.
                </p>
            </div>

            <div class="mayhen_pricing_table_wrapper">
                <table class="mayhen_pricing_compare_table">
                    <thead>
                        <tr>
                            <th>Tiêu Chí So Sánh</th>
                            <th>Thiệp Cưới In Giấy Truyền Thống</th>
                            <th>Thiệp Cưới Online {{ $pricingBrandName }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Chi phí cho 300 - 500 khách</td>
                            <td>
                                <span class="mayhen_pricing_badge_bad">3.000.000đ – 6.000.000đ</span>
                                <div>Từ 6.000đ – 15.000đ/thiệp. Nếu in thêm số lượng ít sẽ bị đội giá rất cao.</div>
                            </td>
                            <td>
                                <span class="mayhen_pricing_badge_good">{{ $freePriceFormatted }} – {{ $plusPriceFormatted }} – {{ $proPriceFormatted }}</span>
                                <div>Thanh toán 1 lần duy nhất, gửi cho 50 hay 1.000 khách giá vẫn giữ nguyên.</div>
                            </td>
                        </tr>
                        <tr>
                            <td>Thời gian hoàn thành</td>
                            <td>
                                <span class="mayhen_pricing_badge_bad">Chờ từ 7 – 15 ngày</span>
                                <div>Phải chờ nhà in làm phôi, in ấn, vận chuyển và viết tay từng phong bì.</div>
                            </td>
                            <td>
                                <span class="mayhen_pricing_badge_good">Chỉ từ 2 – 5 phút</span>
                                <div>Nhập thông tin trực tiếp trên điện thoại, có link thiệp cưới gửi ngay lập tức.</div>
                            </td>
                        </tr>
                        <tr>
                            <td>Xử lý khi sai sót thông tin</td>
                            <td>
                                <span class="mayhen_pricing_badge_bad">Rất tốn kém & phiền toái</span>
                                <div>Sai ngày, giờ hoặc tên bố mẹ là phải bỏ toàn bộ lô thiệp và tốn tiền in lại từ đầu.</div>
                            </td>
                            <td>
                                <span class="mayhen_pricing_badge_good">Sửa miễn phí trong 10 giây</span>
                                <div>Đăng nhập chỉnh sửa trong thời hạn thiệp, link giữ nguyên và cập nhật ngay.</div>
                            </td>
                        </tr>
                        <tr>
                            <td>Gửi thiệp cho bạn bè ở xa</td>
                            <td>
                                <span class="mayhen_pricing_badge_bad">Khó khăn & dễ thất lạc</span>
                                <div>Phải gửi bưu điện tốn thêm tiền cước, hoặc phải nhờ người chuyển phát hộ.</div>
                            </td>
                            <td>
                                <span class="mayhen_pricing_badge_good">1 chạm qua Zalo / Facebook</span>
                                <div>Gửi link riêng có sẵn tên khách mời, kèm âm thanh và nhạc nền lãng mạn.</div>
                            </td>
                        </tr>
                        <tr>
                            <td>Báo hỷ & đếm số lượng khách (RSVP)</td>
                            <td>
                                <span class="mayhen_pricing_badge_bad">Phải gọi điện hỏi từng người</span>
                                <div>Không biết chính xác có bao nhiêu người đến, rất dễ đặt thừa hoặc thiếu cỗ bàn.</div>
                            </td>
                            <td>
                                <span class="mayhen_pricing_badge_good">Khách bấm xác nhận trên web</span>
                                <div>Hệ thống tự thống kê danh sách khách đi 1 người hay đi kèm gia đình, xuất file Excel dễ dàng.</div>
                            </td>
                        </tr>
                        <tr>
                            <td>Mừng cưới từ xa</td>
                            <td>
                                <span class="mayhen_pricing_badge_bad">Bất tiện cho khách không đến được</span>
                                <div>Khách ngại hỏi số tài khoản, hoặc phải nhờ người đi phong bì hộ.</div>
                            </td>
                            <td>
                                <span class="mayhen_pricing_badge_good">Quét mã QR tiện lợi ngay trên thiệp</span>
                                <div>Mã QR chuyển khoản ngân hàng chính chủ, chúc phúc và mừng cưới chỉ trong 10 giây.</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ==========================================
             4. BẢNG TÍNH DỰ TOÁN CHI PHÍ CƯỚI THEO QUY MÔ
             ========================================== -->
        <section class="mayhen_pricing_section" aria-labelledby="du-toan-chi-phi-heading">
            <div class="mayhen_pricing_section_header">
                <span class="mayhen_pricing_section_kicker">Tính Toán Thực Tế</span>
                <h2 id="du-toan-chi-phi-heading" class="mayhen_pricing_section_title">
                    Dự Toán Chi Phí & Mức Tiết Kiệm Theo Từng Quy Mô Đám Cưới
                </h2>
                <p class="mayhen_pricing_section_desc">
                    Xem bạn sẽ tiết kiệm được bao nhiêu tiền khi kết hợp giữa thiệp giấy mời họ hàng và thiệp cưới online gửi bạn bè.
                </p>
            </div>

            <div class="mayhen_pricing_calc_grid">
                <div class="mayhen_pricing_calc_card">
                    <div class="mayhen_pricing_calc_scale">Tiệc Ấm Cúng</div>
                    <div class="mayhen_pricing_calc_guests">100 – 150 Khách</div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá in thiệp giấy:</span>
                        <strong>1.200.000đ</strong>
                    </div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá thiệp online:</span>
                        <strong>{{ $plusPriceFormatted }}</strong>
                    </div>
                    <div class="mayhen_pricing_calc_saved_wrap">
                        <div class="mayhen_pricing_calc_saved_label">Tiết kiệm dự kiến</div>
                        <div class="mayhen_pricing_calc_saved_amount">~{{ $saveScale1 }}</div>
                    </div>
                </div>

                <div class="mayhen_pricing_calc_card">
                    <div class="mayhen_pricing_calc_scale">Tiệc Tiêu Chuẩn</div>
                    <div class="mayhen_pricing_calc_guests">250 – 350 Khách</div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá in thiệp giấy:</span>
                        <strong>2.800.000đ</strong>
                    </div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá thiệp online:</span>
                        <strong>{{ $plusPriceFormatted }}</strong>
                    </div>
                    <div class="mayhen_pricing_calc_saved_wrap">
                        <div class="mayhen_pricing_calc_saved_label">Tiết kiệm dự kiến</div>
                        <div class="mayhen_pricing_calc_saved_amount">~{{ $saveScale2 }}</div>
                    </div>
                </div>

                <div class="mayhen_pricing_calc_card">
                    <div class="mayhen_pricing_calc_scale">Đại Tiệc Hai Họ</div>
                    <div class="mayhen_pricing_calc_guests">500 – 700 Khách</div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá in thiệp giấy:</span>
                        <strong>5.200.000đ</strong>
                    </div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá thiệp online:</span>
                        <strong>{{ $proPriceFormatted }}</strong>
                    </div>
                    <div class="mayhen_pricing_calc_saved_wrap">
                        <div class="mayhen_pricing_calc_saved_label">Tiết kiệm dự kiến</div>
                        <div class="mayhen_pricing_calc_saved_amount">~{{ $saveScale3 }}</div>
                    </div>
                </div>

                <div class="mayhen_pricing_calc_card">
                    <div class="mayhen_pricing_calc_scale">Đám Cưới Quy Mô Lớn</div>
                    <div class="mayhen_pricing_calc_guests">1.000+ Khách</div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá in thiệp giấy:</span>
                        <strong>8.500.000đ+</strong>
                    </div>
                    <div class="mayhen_pricing_calc_row">
                        <span>Giá thiệp online:</span>
                        <strong>{{ $proPriceFormatted }}</strong>
                    </div>
                    <div class="mayhen_pricing_calc_saved_wrap">
                        <div class="mayhen_pricing_calc_saved_label">Tiết kiệm dự kiến</div>
                        <div class="mayhen_pricing_calc_saved_amount">> {{ $saveScale4 }}</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==========================================
             5. BOX 4 CAM KẾT VỀ GIÁ TẠI {{ $pricingBrandNameUpper }}
             ========================================== -->
        <section class="mayhen_pricing_section" aria-labelledby="cam-ket-gia-heading">
            <div class="mayhen_pricing_section_header">
                <span class="mayhen_pricing_section_kicker">Sự Khác Biệt</span>
                <h2 id="cam-ket-gia-heading" class="mayhen_pricing_section_title">
                    Tại Sao Giá Thiệp Cưới Online {{ $pricingBrandName }} Được Tin Dùng?
                </h2>
                <p class="mayhen_pricing_section_desc">
                    Chúng tôi định giá dựa trên giá trị thật, không cạnh tranh bằng cách giấu bớt chi phí rồi đòi tiền phụ thu về sau.
                </p>
            </div>

            <div class="mayhen_pricing_diff_grid">
                <div class="mayhen_pricing_diff_card">
                    <div class="mayhen_pricing_diff_icon_wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <div>
                        <h3 class="mayhen_pricing_diff_title">1. Tuyệt Đối Không Chèn Quảng Cáo Rác</h3>
                        <p class="mayhen_pricing_diff_text">
                            Nhiều website làm thiệp cưới miễn phí thường chèn banner quảng cáo game, vay tiền, thực phẩm chức năng nhấp nháy làm mất đi sự trang nghiêm của ngày cưới. {{ $pricingBrandName }} không chèn quảng cáo của bên thứ ba vào thiệp. Thiệp miễn phí chỉ có logo {{ $pricingBrandName }} nhỏ ở cuối trang.
                        </p>
                    </div>
                </div>

                <div class="mayhen_pricing_diff_card">
                    <div class="mayhen_pricing_diff_icon_wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    </div>
                    <div>
                        <h3 class="mayhen_pricing_diff_title">2. Thanh Toán 1 Lần — Minh Bạch Chu Kỳ</h3>
                        <p class="mayhen_pricing_diff_text">
                            Không tự động trừ tiền định kỳ, không phí duy trì ẩn. Mỗi gói ghi rõ thời hạn sử dụng trực tuyến (Plus 6 tháng, Pro 1 năm) kèm tùy chọn tải gói lưu trữ ngoại tuyến (.ZIP) hoặc gia hạn linh hoạt khi cần.
                        </p>
                    </div>
                </div>

                <div class="mayhen_pricing_diff_card">
                    <div class="mayhen_pricing_diff_icon_wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                    </div>
                    <div>
                        <h3 class="mayhen_pricing_diff_title">3. Nhận Tiền Mừng Cưới 0% Phí Trung Gian</h3>
                        <p class="mayhen_pricing_diff_text">
                            Khách mời quét mã QR mừng cưới là tiền chuyển thẳng 100% về tài khoản ngân hàng chính chủ của cô dâu chú rể. {{ $pricingBrandName }} không giữ hộ tiền và không thu bất kỳ đồng phí giao dịch nào.
                        </p>
                    </div>
                </div>

                <div class="mayhen_pricing_diff_card">
                    <div class="mayhen_pricing_diff_icon_wrap">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <div>
                        <h3 class="mayhen_pricing_diff_title">4. Tách Biệt 2 Link Cho Nhà Trai & Nhà Gái</h3>
                        <p class="mayhen_pricing_diff_text">
                            Bạn nhân bản thiệp đã nhập để có link riêng cho Lễ Vu Quy và Lễ Thành Hôn, rồi chỉnh địa điểm và giờ tiệc của từng bên. Khách bên nào nhận đúng thông tin bên đó. Mỗi bản tính vào hạn mức thiệp của gói.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==========================================
             6. QUY TRÌNH 3 BƯỚC TẠO THIỆP
             ========================================== -->
        <section class="mayhen_pricing_section" aria-labelledby="cach-tao-thiep-heading">
            <div class="mayhen_pricing_section_header">
                <span class="mayhen_pricing_section_kicker">Rất Đơn Giản</span>
                <h2 id="cach-tao-thiep-heading" class="mayhen_pricing_section_title">
                    Cách Tạo Thiệp Cưới Online Trong 3 Bước
                </h2>
                <p class="mayhen_pricing_section_desc">
                    Ai cũng có thể tự tạo thiệp cưới trên điện thoại chỉ trong vài phút, không cần biết đồ họa hay lập trình.
                </p>
            </div>

            <div class="mayhen_pricing_steps_grid">
                <div class="mayhen_pricing_step_card">
                    <div class="mayhen_pricing_step_num">01</div>
                    <h3 class="mayhen_pricing_step_title">Chọn Mẫu Thiệp Ưng Ý</h3>
                    <p class="mayhen_pricing_step_desc">
                        Lựa chọn phong cách phù hợp với đám cưới của bạn trong kho mẫu thiệp: tối giản, hoa lá, truyền thống Song Hỷ, phong thư hoàng gia tem sáp 3D hay bìa tạp chí thời trang.
                    </p>
                </div>

                <div class="mayhen_pricing_step_card">
                    <div class="mayhen_pricing_step_num">02</div>
                    <h3 class="mayhen_pricing_step_title">Điền Thông Tin Cưới</h3>
                    <p class="mayhen_pricing_step_desc">
                        Nhập tên cô dâu chú rể, ngày giờ làm lễ, địa chỉ sảnh tiệc, tải lên vài bức ảnh cưới và dán link bài hát bạn thích. Mọi thao tác đều có hướng dẫn rõ ràng từng bước.
                    </p>
                </div>

                <div class="mayhen_pricing_step_card">
                    <div class="mayhen_pricing_step_num">03</div>
                    <h3 class="mayhen_pricing_step_title">Xem Thử & Gửi Khách Mời</h3>
                    <p class="mayhen_pricing_step_desc">
                        Mở xem thử trực tiếp trên điện thoại của bạn hoàn toàn miễn phí. Khi thấy thiệp đã đẹp và chính xác, bạn xuất bản để gửi link cho bạn bè; mẫu hạng Plus, Pro VIP cần kích hoạt gói tương ứng.
                    </p>
                </div>
            </div>
        </section>

        <!-- ==========================================
             7. FAQ CHUẨN SEO
             ========================================== -->
        <section class="mayhen_pricing_section" aria-labelledby="faq-gia-heading">
            <div class="mayhen_pricing_section_header">
                <span class="mayhen_pricing_section_kicker">Hỏi Đáp Rõ Ràng</span>
                <h2 id="faq-gia-heading" class="mayhen_pricing_section_title">
                    Câu Hỏi Thường Gặp Về Giá Thiệp Cưới Online
                </h2>
                <p class="mayhen_pricing_section_desc">
                    Giải đáp trung thực mọi băn khoăn của cô dâu chú rể trước khi kích hoạt gói dịch vụ.
                </p>
            </div>

            <div class="mayhen_pricing_faq_list">
                <article class="mayhen_pricing_faq_item">
                    <h3 class="mayhen_pricing_faq_q">
                        <span class="mayhen_pricing_faq_q_badge">Q.</span>
                        Giá thiệp cưới online tại {{ $pricingBrandName }} là bao nhiêu? Có phát sinh thêm tiền không?
                    </h3>
                    <p class="mayhen_pricing_faq_a">
                        {{ $pricingBrandName }} có 4 gói niêm yết rõ ràng: <strong>Gói Trải Nghiệm (Free) giá {{ $freePriceFormatted }}</strong> (tạo ngay không cần đăng nhập), <strong>Gói Thành Viên (Premium) giá {{ $premiumPriceFormatted }}</strong> (yêu cầu đăng nhập tài khoản), <strong>Gói Hạnh Phúc (Plus) giá {{ $plusPriceFormatted }}</strong> và <strong>Gói Trọn Vẹn (Pro) giá {{ $proPriceFormatted }}</strong>. Đây là mức giá trọn gói thanh toán đúng 1 lần cho cả đám cưới, tuyệt đối không có phụ phí hay phát sinh bất kỳ khoản nào khác.
                    </p>
                </article>

                <article class="mayhen_pricing_faq_item">
                    <h3 class="mayhen_pricing_faq_q">
                        <span class="mayhen_pricing_faq_q_badge">Q.</span>
                        Tôi có thể tự làm thiệp cưới và xem thử trước khi trả tiền không?
                    </h3>
                    <p class="mayhen_pricing_faq_a">
                        Chắc chắn có. Bạn hoàn toàn có thể tự chọn mẫu, điền thông tin và bấm xem trước (Live Demo) ngay trên điện thoại miễn phí 100%. Mẫu Free và Premium (khi đăng nhập) xuất bản link không mất phí; bạn chỉ cần thanh toán khi chọn mẫu hạng Plus, Pro VIP hoặc dùng tính năng của các gói này.
                    </p>
                </article>

                <article class="mayhen_pricing_faq_item">
                    <h3 class="mayhen_pricing_faq_q">
                        <span class="mayhen_pricing_faq_q_badge">Q.</span>
                        Đám cưới có 2 lễ (Nhà Trai và Nhà Gái ở 2 quê) thì nên chọn gói nào?
                    </h3>
                    <p class="mayhen_pricing_faq_a">
                        Trong trang Thiệp của tôi, bạn dùng chức năng <strong>Nhân bản Vu Quy / Tân Hôn</strong> để tạo link riêng cho Nhà Trai (Lễ Thành Hôn) và Nhà Gái (Lễ Vu Quy), rồi chỉnh thời gian, địa điểm và số tài khoản mừng cưới của từng bên. Mỗi bản tính vào hạn mức thiệp của gói, nên hãy chọn gói đủ số thiệp và có các tính năng bạn cần.
                    </p>
                </article>

                <article class="mayhen_pricing_faq_item">
                    <h3 class="mayhen_pricing_faq_q">
                        <span class="mayhen_pricing_faq_q_badge">Q.</span>
                        Khách mời lớn tuổi trong gia đình có biết mở xem thiệp cưới online không?
                    </h3>
                    <p class="mayhen_pricing_faq_a">
                        Tất cả mẫu thiệp tại {{ $pricingBrandName }} đều được tối ưu giao diện cực kỳ trực quan, font chữ to rõ ràng, nút bấm lớn. Người nhận chỉ cần bấm vào đường link gửi qua Zalo là xem được ngay trên trình duyệt mà không cần cài đặt thêm ứng dụng nào.
                    </p>
                </article>

                <article class="mayhen_pricing_faq_item">
                    <h3 class="mayhen_pricing_faq_q">
                        <span class="mayhen_pricing_faq_q_badge">Q.</span>
                        Sau khi đám cưới diễn ra thì link thiệp có bị xóa mất không?
                    </h3>
                    <p class="mayhen_pricing_faq_a">
                        Link tồn tại theo thời hạn của gói tính từ ngày tạo thiệp: Free và Premium 3 tháng, Plus 6 tháng, Pro VIP 1 năm. Khi hết hạn, link công khai ngừng hiển thị và ảnh, nhạc được dọn khỏi máy chủ. Hãy gia hạn hoặc tải gói lưu trữ (.ZIP) trước ngày hết hạn để giữ kỷ niệm.
                    </p>
                </article>

                <article class="mayhen_pricing_faq_item">
                    <h3 class="mayhen_pricing_faq_q">
                        <span class="mayhen_pricing_faq_q_badge">Q.</span>
                        Tiền mừng cưới gửi qua mã QR trên thiệp sẽ về tài khoản của ai?
                    </h3>
                    <p class="mayhen_pricing_faq_a">
                        Tiền mừng chuyển thẳng 100% vào tài khoản ngân hàng cá nhân của cô dâu hoặc chú rể theo mã VietQR chính chủ bạn cài đặt. {{ $pricingBrandName }} không can thiệp, không giữ tiền và không thu bất kỳ khoản chiết khấu nào.
                    </p>
                </article>
            </div>
        </section>

        <!-- ==========================================
             8. BOTTOM ACTION BOX
             ========================================== -->
        <section class="mayhen_pricing_cta_box">
            <span class="mayhen_pricing_cta_kicker">Bắt Đầu Thật Dễ Dàng</span>
            <h2 class="mayhen_pricing_cta_title">Tự Tạo Thiệp Cưới Online Của Riêng Bạn</h2>
            <p class="mayhen_pricing_cta_desc">
                Chọn phong cách bạn yêu thích trong kho mẫu thiệp cưới, điền thông tin và xem trước trực tiếp trên điện thoại hoàn toàn miễn phí.
            </p>
            <div class="mayhen_pricing_cta_actions">
                <a href="{{ route('templates.index') }}" class="mayhen_client_button_base mayhen_client_button_primary mayhen_client_button_lg">
                    Khám Phá Kho Mẫu Thiệp Cưới
                </a>
                <a href="{{ route('templates.index', ['tier' => 'free']) }}" class="mayhen_client_button_base mayhen_client_button_ghost mayhen_client_button_lg" style="color: #FFFFFF; border-color: rgba(255, 255, 255, 0.3);">
                    Tạo Thiệp Miễn Phí (0đ)
                </a>
            </div>
        </section>
    </div>
@endsection
