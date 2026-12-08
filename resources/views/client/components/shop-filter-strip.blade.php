@php
    /** @var string $baseRouteUrl */
    $currentGia = $filters['gia'] ?? '';
    $currentDip = $filters['dip'] ?? '';
    $currentSort = $filters['sap_xep'] ?? '';
    $currentQ = $filters['q'] ?? '';

    $buildChipUrl = static function (array $overrides) use ($baseRouteUrl, $currentGia, $currentDip, $currentSort, $currentQ): string {
        $params = array_filter([
            'q' => $overrides['q'] ?? $currentQ,
            'gia' => array_key_exists('gia', $overrides) ? $overrides['gia'] : $currentGia,
            'dip' => array_key_exists('dip', $overrides) ? $overrides['dip'] : $currentDip,
            'sap-xep' => array_key_exists('sap-xep', $overrides) ? $overrides['sap-xep'] : $currentSort,
        ], static fn ($v) => $v !== null && $v !== '');

        return $params === [] ? $baseRouteUrl : ($baseRouteUrl . '?' . http_build_query($params));
    };

    $hasAnyFilter = $currentGia !== '' || $currentDip !== '' || $currentSort !== '' || $currentQ !== '';
@endphp

@if (($mode ?? 'tabs') === 'tabs')
    {{-- Thanh Tab Danh Mục Tinh Gọn (0 icon li ti, gạch chân vàng đồng Mây Hẹn thanh lịch) --}}
    <div class="mayhen_shop_cat_tabs_wrap">
        <nav class="mayhen_shop_cat_rail" aria-label="Danh mục phụ kiện cưới">
            <a href="{{ route('shop.index') }}"
               class="mayhen_shop_cat_tab {{ empty($activeCategory) ? 'is-active' : '' }}">
                <span>Tất cả</span>
            </a>

            @foreach ($categories as $catItem)
                <a href="{{ route('shop.category', ['categorySlug' => $catItem->slug]) }}"
                   class="mayhen_shop_cat_tab {{ isset($activeCategory) && $activeCategory->id === $catItem->id ? 'is-active' : '' }}">
                    <span>{{ $catItem->name }}</span>
                    <span class="mayhen_shop_cat_tab_count">{{ $catItem->active_products_count }}</span>
                </a>
            @endforeach
        </nav>
    </div>
@else
    {{-- Thanh Chip Lọc Nhanh & Sắp Xếp Nằm Gọn Trên Nền Kem Dịu --}}
    <div class="mayhen_shop_utility_bar">
        <div class="mayhen_shop_chip_rail" role="navigation" aria-label="Lọc nhanh theo tầm giá và dịp lễ">
            @if ($hasAnyFilter)
                <a href="{{ $baseRouteUrl }}" class="mayhen_shop_quick_chip">
                    &times; Xóa lọc
                </a>
            @endif

            <a href="{{ $buildChipUrl(['sap-xep' => $currentSort === 'ban-chay' ? '' : 'ban-chay']) }}"
               class="mayhen_shop_quick_chip {{ $currentSort === 'ban-chay' ? 'is-active' : '' }}">
                Chọn nhiều
            </a>

            <a href="{{ $buildChipUrl(['gia' => $currentGia === 'duoi-99k' ? '' : 'duoi-99k']) }}"
               class="mayhen_shop_quick_chip {{ $currentGia === 'duoi-99k' ? 'is-active' : '' }}">
                Dưới 99k
            </a>

            <a href="{{ $buildChipUrl(['gia' => $currentGia === '100k-299k' ? '' : '100k-299k']) }}"
               class="mayhen_shop_quick_chip {{ $currentGia === '100k-299k' ? 'is-active' : '' }}">
                100k – 299k
            </a>

            <a href="{{ $buildChipUrl(['gia' => $currentGia === 'giam-sau' ? '' : 'giam-sau']) }}"
               class="mayhen_shop_quick_chip {{ $currentGia === 'giam-sau' ? 'is-active' : '' }}">
                Giảm sâu &ge;30%
            </a>

            @foreach ($stages as $stageKey => $stageLabel)
                <a href="{{ $buildChipUrl(['dip' => $currentDip === $stageKey ? '' : $stageKey]) }}"
                   class="mayhen_shop_quick_chip {{ $currentDip === $stageKey ? 'is-active' : '' }}">
                    {{ $stageLabel }}
                </a>
            @endforeach
        </div>

        <div class="mayhen_shop_sort_wrap">
            @if (isset($totalCount))
                <span class="mayhen_shop_result_count">{{ number_format((int) $totalCount) }} sản phẩm</span>
            @endif
            <select class="mayhen_shop_sort_select" data-mayhen-shop-autosort aria-label="Sắp xếp sản phẩm">
                <option value="" {{ $currentSort === '' ? 'selected' : '' }}>Đề xuất Mây Hẹn</option>
                <option value="ban-chay" {{ $currentSort === 'ban-chay' ? 'selected' : '' }}>Được chọn nhiều nhất</option>
                <option value="giam-nhieu" {{ $currentSort === 'giam-nhieu' ? 'selected' : '' }}>Giảm giá sâu nhất</option>
                <option value="gia-thap" {{ $currentSort === 'gia-thap' ? 'selected' : '' }}>Giá thấp &rarr; cao</option>
                <option value="gia-cao" {{ $currentSort === 'gia-cao' ? 'selected' : '' }}>Giá cao &rarr; thấp</option>
                <option value="moi-nhat" {{ $currentSort === 'moi-nhat' ? 'selected' : '' }}>Mới cập nhật</option>
            </select>
        </div>
    </div>
@endif
