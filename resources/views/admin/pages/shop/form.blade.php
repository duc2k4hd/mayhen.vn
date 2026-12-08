@extends('admin.layouts.master')

@section('title', $isEdit ? 'Chỉnh Sửa Sản Phẩm Shop Cưới' : 'Thêm Sản Phẩm Shop Cưới Mới')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/shop.css') }}">
@endpush

@section('content')
@php
    $highlightsTextDefault = is_array($product->highlights_json)
        ? implode("\n", $product->highlights_json)
        : '';
    $specsDefault = is_array($product->specs_json) && count($product->specs_json) > 0
        ? $product->specs_json
        : [
            ['label' => 'Chất liệu', 'value' => ''],
            ['label' => 'Kích thước / Quy cách', 'value' => ''],
        ];
    $selectedRelatedIds = array_map('intval', (array) old('related_product_ids', $product->related_product_ids_json ?? []));
    $initialGalleryJson = old(
        'gallery_payload_json',
        json_encode(
            collect($product->gallery_json ?? [])->map(function ($g) {
                $cover = (string) ($g['cover'] ?? '');
                $thumb = (string) ($g['thumb'] ?? $cover);

                return [
                    'cover' => $cover,
                    'thumb' => $thumb,
                    'cover_full_url' => (str_starts_with($cover, 'http://') || str_starts_with($cover, 'https://')) ? $cover : asset(ltrim($cover, '/')),
                    'thumb_full_url' => (str_starts_with($thumb, 'http://') || str_starts_with($thumb, 'https://')) ? $thumb : asset(ltrim($thumb, '/')),
                    'alt' => (string) ($g['alt'] ?? ''),
                ];
            })->values()->all(),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        )
    );
@endphp

<div class="mayhen_admin_shop_page">
    <form action="{{ $isEdit ? route('admin.shop.products.update', $product->id) : route('admin.shop.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <header class="mayhen_admin_shop_header">
            <div>
                <h1 class="mayhen_admin_shop_title">
                    {{ $isEdit ? 'Chỉnh sửa: ' . $product->name : 'Thêm Sản Phẩm Affiliate Mới' }}
                </h1>
                <p class="mayhen_admin_shop_subtitle">
                    Mẹo nhập siêu tốc: Tải tệp ảnh từ máy tính để <strong>giữ nguyên 100% tên gốc</strong> (trùng tên tự ghi đè), hoặc bấm <strong>Ctrl + V</strong> dán ảnh chụp màn hình trực tiếp.
                </p>
            </div>

            <div class="mayhen_admin_shop_header_actions">
                <a href="{{ route('admin.shop.index') }}" class="mayhen_admin_shop_btn">
                    &larr; Danh Sách SP
                </a>
                @if ($isEdit)
                    <a href="{{ route('shop.show', ['productSlug' => $product->slug]) }}" target="_blank" rel="noopener" class="mayhen_admin_shop_btn">
                        Xem Trang SP &nearr;
                    </a>
                    <button type="submit" name="after_save" value="stay" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold">
                        Lưu &amp; Tiếp Tục Sửa
                    </button>
                @else
                    <button type="submit" name="after_save" value="create_another" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold">
                        Lưu &amp; Thêm Tiếp SP Mới
                    </button>
                @endif
                <button type="submit" name="after_save" value="list" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary">
                    ✓ Lưu Sản Phẩm
                </button>
            </div>
        </header>

        @if ($errors->any())
            <div class="mayhen_admin_alert mayhen_admin_alert_danger" role="alert">
                <div>
                    <strong>Vui lòng kiểm tra lại thông tin:</strong>
                    <ul>
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="mayhen_admin_shop_form_grid">
            {{-- CỘT TRÁI: THÔNG TIN CHÍNH, GIÁ, LINK SHOPEE & NỘI DUNG CƯỚI --}}
            <div>
                {{-- KHỐI 1: THÔNG TIN CỐT LÕI & LINK SHOPEE BÍ MẬT --}}
                <section class="mayhen_admin_shop_section">
                    <div class="mayhen_admin_shop_section_head">
                        <h2 class="mayhen_admin_shop_section_title">1. Thông Tin Sản Phẩm &amp; Đường Dẫn Shopee Bí Mật</h2>
                        <span id="shopDiscountLivePreview" class="mayhen_admin_shop_discount_preview" {{ $product->discount_percent > 0 ? '' : 'hidden' }}>
                            Giảm {{ $product->discount_percent }}%
                        </span>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldName" class="mayhen_admin_shop_label">
                            <span>Tên sản phẩm hiển thị <span class="mayhen_admin_shop_req">*</span></span>
                        </label>
                        <input type="text" id="shopFieldName" name="name" value="{{ old('name', $product->name) }}" required maxlength="220" placeholder="VD: Hộp Đựng Nhẫn Cưới Nhung Kem Khe Đôi Phong Cách Bắc Âu" class="mayhen_admin_shop_input">
                    </div>

                    <div class="mayhen_admin_shop_field_grid_3">
                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldCategory" class="mayhen_admin_shop_label">
                                <span>Danh mục <span class="mayhen_admin_shop_req">*</span></span>
                            </label>
                            <select id="shopFieldCategory" name="category_id" required class="mayhen_admin_shop_select" data-slim-select>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ (int) old('category_id', $product->category_id) === $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldSlug" class="mayhen_admin_shop_label">
                                <span>Đường dẫn SEO (/shop/...) <span class="mayhen_admin_shop_req">*</span></span>
                            </label>
                            <input type="text" id="shopFieldSlug" name="slug" value="{{ old('slug', $product->slug) }}" required maxlength="190" placeholder="tu-dong-sinh-tu-ten-san-pham" class="mayhen_admin_shop_input">
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldSku" class="mayhen_admin_shop_label">
                                <span>Mã SKU (Tự sinh nếu để trống)</span>
                            </label>
                            <input type="text" id="shopFieldSku" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="60" placeholder="MH-SP-XXXXXX" class="mayhen_admin_shop_input">
                        </div>
                    </div>

                    {{-- Hộp Link Shopee Affiliate Bí Mật --}}
                    <div class="mayhen_admin_shop_aff_box">
                        <label for="shopFieldAffiliateUrl" class="mayhen_admin_shop_label">
                            <span>🔒 Link Shopee Affiliate Đích (Ẩn 100% Khỏi Google &amp; HTML) <span class="mayhen_admin_shop_req">*</span></span>
                        </label>
                        <div class="mayhen_admin_shop_aff_input_row">
                            <input type="url" id="shopFieldAffiliateUrl" name="affiliate_url" value="{{ old('affiliate_url', $product->getAttribute('affiliate_url')) }}" required placeholder="https://s.shopee.vn/xxxxxxxx hoặc https://shopee.vn/..." class="mayhen_admin_shop_input">
                            <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm" data-mayhen-shop-action="paste-affiliate">
                                Dán Link
                            </button>
                            <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold mayhen_admin_shop_btn--sm" data-mayhen-shop-action="test-affiliate">
                                Mở Thử &nearr;
                            </button>
                        </div>
                        <div class="mayhen_admin_shop_help">
                            Khách hàng chỉ kích hoạt được link này khi bấm nút Mua qua phương thức <code>POST /shop/di/{{ $product->public_code ?: 'ma-ngau-nhien' }}</code> (tự mở thẳng ứng dụng Shopee trên điện thoại).
                        </div>
                    </div>

                    <div class="mayhen_admin_shop_field_grid_3">
                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldPrice" class="mayhen_admin_shop_label">
                                <span>Giá ưu đãi hiển thị (VND) <span class="mayhen_admin_shop_req">*</span></span>
                            </label>
                            <input type="text" id="shopFieldPrice" name="price_vnd" value="{{ old('price_vnd', $product->price_vnd ? number_format($product->price_vnd, 0, ',', '.') : '') }}" required placeholder="VD: 89.000" class="mayhen_admin_shop_input">
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldOriginalPrice" class="mayhen_admin_shop_label">
                                <span>Giá gốc gạch ngang (VND)</span>
                            </label>
                            <input type="text" id="shopFieldOriginalPrice" name="original_price_vnd" value="{{ old('original_price_vnd', $product->original_price_vnd ? number_format($product->original_price_vnd, 0, ',', '.') : '') }}" placeholder="VD: 145.000" class="mayhen_admin_shop_input">
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldSoldDisplay" class="mayhen_admin_shop_label">
                                <span>Nhãn tín nhiệm / Lượt chọn</span>
                            </label>
                            <input type="text" id="shopFieldSoldDisplay" name="sold_display" value="{{ old('sold_display', $product->sold_display) }}" maxlength="60" placeholder="VD: Đã chọn 1,4k+" class="mayhen_admin_shop_input">
                        </div>
                    </div>

                    <div class="mayhen_admin_shop_field_grid_3">
                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldVoucherCode" class="mayhen_admin_shop_label">
                                <span>Mã giảm giá (Nếu có)</span>
                            </label>
                            <input type="text" id="shopFieldVoucherCode" name="voucher_code" value="{{ old('voucher_code', $product->voucher_code) }}" maxlength="80" placeholder="VD: CUOI20K" class="mayhen_admin_shop_input">
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldVoucherNote" class="mayhen_admin_shop_label">
                                <span>Ghi chú ưu đãi kích thích bấm</span>
                            </label>
                            <input type="text" id="shopFieldVoucherNote" name="voucher_note" value="{{ old('voucher_note', $product->voucher_note) }}" maxlength="220" placeholder="VD: Áp mã Freeship &amp; giảm thêm trên sàn" class="mayhen_admin_shop_input">
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldPlatformLabel" class="mayhen_admin_shop_label">
                                <span>Nhãn nguồn uy tín</span>
                            </label>
                            <input type="text" id="shopFieldPlatformLabel" name="platform_label" value="{{ old('platform_label', $product->platform_label ?: 'Gian Hàng Chính Hãng') }}" maxlength="80" placeholder="Gian Hàng Chính Hãng" class="mayhen_admin_shop_input">
                        </div>
                    </div>
                </section>

                {{-- KHỐI 2: TƯ VẤN ĐÁM CƯỚI & THÔNG SỐ (TĂNG CHUYỂN ĐỔI + CHỐNG THIN AFFILIATE) --}}
                <section class="mayhen_admin_shop_section">
                    <div class="mayhen_admin_shop_section_head">
                        <h2 class="mayhen_admin_shop_section_title">2. Gợi Ý Chuẩn Bị Cưới, Ưu Điểm &amp; Thông Số Kỹ Thuật</h2>
                    </div>

                    <div class="mayhen_admin_shop_field_grid_2">
                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldStage" class="mayhen_admin_shop_label">
                                <span>Dùng cho dịp / hạng mục cưới nào?</span>
                            </label>
                            <select id="shopFieldStage" name="wedding_stage_tag" class="mayhen_admin_shop_select">
                                <option value="">-- Chọn dịp sử dụng để khách lọc nhanh --</option>
                                @foreach ($stages as $stageKey => $stageLabel)
                                    <option value="{{ $stageKey }}" {{ old('wedding_stage_tag', $product->wedding_stage_tag) === $stageKey ? 'selected' : '' }}>
                                        {{ $stageLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldDaysBefore" class="mayhen_admin_shop_label">
                                <span>Nên đặt trước ngày cưới bao nhiêu ngày?</span>
                            </label>
                            <input type="number" id="shopFieldDaysBefore" name="recommended_days_before" value="{{ old('recommended_days_before', $product->recommended_days_before) }}" min="0" max="365" placeholder="VD: 14" class="mayhen_admin_shop_input">
                        </div>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldSummary" class="mayhen_admin_shop_label">
                            <span>Tóm tắt ngắn 2 dòng (Hiển thị ngay dưới giá &amp; trong Xem nhanh)</span>
                        </label>
                        <textarea id="shopFieldSummary" name="short_summary" rows="2" maxlength="400" placeholder="Mô tả gọn vì sao món này đáng sắm cho đám cưới..." class="mayhen_admin_shop_textarea">{{ old('short_summary', $product->short_summary) }}</textarea>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldHighlights" class="mayhen_admin_shop_label">
                            <span>Điểm nổi bật (Mỗi dòng là 1 gạch đầu dòng thuyết phục khách mua)</span>
                        </label>
                        <textarea id="shopFieldHighlights" name="highlights_text" rows="4" placeholder="Chất nhung lì mịn tông kem ngà lên ảnh cực sang&#10;Thiết kế 2 khe giữ đứng cả nhẫn nam lẫn nhẫn nữ&#10;Giao hàng đóng hộp chống móp kỹ lưỡng" class="mayhen_admin_shop_textarea">{{ old('highlights_text', $highlightsTextDefault) }}</textarea>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <div class="mayhen_admin_shop_label">
                            <span>Bảng thông số nhanh (2 cột gọn trên điện thoại)</span>
                            <div class="mayhen_admin_shop_header_actions">
                                <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm" data-mayhen-shop-action="seed-wedding-specs">
                                    + Chèn Mẫu Nhanh
                                </button>
                                <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm" data-mayhen-shop-action="add-spec-row">
                                    + Thêm Dòng
                                </button>
                            </div>
                        </div>

                        <div id="shopSpecList" class="mayhen_admin_shop_spec_list">
                            @php
                                $oldLabels = old('spec_labels');
                                $oldValues = old('spec_values');
                                $specRows = is_array($oldLabels)
                                    ? collect($oldLabels)->map(fn ($l, $i) => ['label' => $l, 'value' => $oldValues[$i] ?? ''])->all()
                                    : $specsDefault;
                            @endphp
                            @foreach ($specRows as $specRow)
                                <div class="mayhen_admin_shop_spec_row">
                                    <input type="text" name="spec_labels[]" value="{{ $specRow['label'] ?? '' }}" placeholder="Tên thông số (VD: Chất liệu)" class="mayhen_admin_shop_input">
                                    <input type="text" name="spec_values[]" value="{{ $specRow['value'] ?? '' }}" placeholder="Giá trị (VD: Gỗ bọc nhung kem)" class="mayhen_admin_shop_input">
                                    <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--danger mayhen_admin_shop_btn--sm" data-remove-spec-row>✕</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldWeddingTip" class="mayhen_admin_shop_label">
                            <span>Mẹo kinh nghiệm chuẩn bị cưới (Hiển thị ở cột tư vấn bên phải)</span>
                        </label>
                        <textarea id="shopFieldWeddingTip" name="wedding_tip_note" rows="2" maxlength="360" placeholder="VD: Nên chuẩn bị sẵn từ tối hôm trước cùng thiệp giấy và nước hoa để sáng sớm thợ phóng sự chụp flatlay đẹp nhất." class="mayhen_admin_shop_textarea">{{ old('wedding_tip_note', $product->wedding_tip_note) }}</textarea>
                    </div>

                    <div class="mayhen_admin_shop_field_grid_2">
                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldEditorialRating" class="mayhen_admin_shop_label">
                                <span>Điểm biên tập Mây Hẹn (1.0 – 5.0, xuất Schema Review hợp lệ)</span>
                            </label>
                            <input type="number" id="shopFieldEditorialRating" name="editorial_rating" step="0.1" min="1" max="5" value="{{ old('editorial_rating', $product->editorial_rating) }}" placeholder="4.9" class="mayhen_admin_shop_input">
                        </div>

                        <div class="mayhen_admin_shop_field">
                            <label for="shopFieldRelatedIds" class="mayhen_admin_shop_label">
                                <span>Gợi ý "Mua Kèm Trọn Bộ" (Tăng nhân đôi hoa hồng)</span>
                            </label>
                            <select id="shopFieldRelatedIds" name="related_product_ids[]" multiple class="mayhen_admin_shop_select" data-slim-select>
                                @foreach ($candidateBundles as $cand)
                                    <option value="{{ $cand->id }}" {{ in_array($cand->id, $selectedRelatedIds, true) ? 'selected' : '' }}>
                                        {{ $cand->name }} ({{ number_format($cand->price_vnd, 0, ',', '.') }}đ)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldEditorialNote" class="mayhen_admin_shop_label">
                            <span>Nhận định thực tế từ Ban Biên Tập (Hiển thị trên trang &amp; đồng bộ JSON-LD Review)</span>
                        </label>
                        <textarea id="shopFieldEditorialNote" name="editorial_review_note" rows="2" maxlength="2000" placeholder="Nhận xét thực tế về chất liệu, độ ăn ảnh, độ tiện lợi trong ngày cưới..." class="mayhen_admin_shop_textarea">{{ old('editorial_review_note', $product->editorial_review_note) }}</textarea>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldContentHtml" class="mayhen_admin_shop_label">
                            <span>Mô tả chi tiết mở rộng (Hỗ trợ văn bản hoặc HTML sạch)</span>
                        </label>
                        <textarea id="shopFieldContentHtml" name="content_html" rows="5" placeholder="Hướng dẫn cách phối màu, cách sử dụng trong lễ ăn hỏi / tiệc cưới..." class="mayhen_admin_shop_textarea">{{ old('content_html', $product->content_html) }}</textarea>
                    </div>
                </section>
            </div>

            {{-- CỘT PHẢI: HÌNH ẢNH 3-TRONG-1 WEBP, TRẠNG THÁI & META SEO SERP PREVIEW --}}
            <div>
                {{-- KHỐI 3: TRẠNG THÁI HIỂN THỊ --}}
                <section class="mayhen_admin_shop_section">
                    <div class="mayhen_admin_shop_section_head">
                        <h2 class="mayhen_admin_shop_section_title">3. Trạng Thái &amp; Độ Ưu Tiên</h2>
                    </div>

                    <div class="mayhen_admin_shop_check_list">
                        <label class="mayhen_admin_shop_check_item">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}>
                            <span><strong>Hiển thị mở bán công khai</strong> trên <code>/shop</code> và đưa vào <code>sitemap-shop.xml</code></span>
                        </label>

                        <label class="mayhen_admin_shop_check_item">
                            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured ?? false) ? 'checked' : '' }}>
                            <span><strong>Gắn nhãn Hot Cưới / Đề xuất đầu kệ</strong></span>
                        </label>

                        <label class="mayhen_admin_shop_check_item">
                            <input type="checkbox" name="in_stock" value="1" {{ old('in_stock', $product->in_stock ?? true) ? 'checked' : '' }}>
                            <span><strong>Đang còn hàng</strong> (Schema <code>InStock</code>)</span>
                        </label>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldSortOrder" class="mayhen_admin_shop_label">
                            <span>Thứ tự ưu tiên (Số nhỏ xếp trước)</span>
                        </label>
                        <input type="number" id="shopFieldSortOrder" name="sort_order" value="{{ old('sort_order', $product->sort_order ?? 0) }}" min="0" max="99999" class="mayhen_admin_shop_input">
                    </div>
                </section>

                {{-- KHỐI 4: HỘP ẢNH ĐA NĂNG 3-TRONG-1 (GIỮ NGUYÊN TÊN GỐC & TỰ GHI ĐÈ) --}}
                <section class="mayhen_admin_shop_section">
                    <div class="mayhen_admin_shop_section_head">
                        <h2 class="mayhen_admin_shop_section_title">4. Ảnh Sản Phẩm (Giữ Nguyên Tên Gốc / Ctrl+V / URL)</h2>
                    </div>

                    <input type="hidden" id="shopHiddenCoverUrl" name="cover_image_url" value="{{ old('cover_image_url', $product->cover_image_url) }}">
                    <input type="hidden" id="shopHiddenThumbUrl" name="thumbnail_url" value="{{ old('thumbnail_url', $product->thumbnail_url) }}">
                    <input type="hidden" id="shopHiddenGalleryJson" name="gallery_payload_json" value="{{ $initialGalleryJson }}">

                    <div class="mayhen_admin_shop_cover_preview_wrap">
                        <img id="shopCoverPreviewImg" src="{{ $product->resolvedCoverUrl() }}" alt="Xem trước ảnh đại diện" class="mayhen_admin_shop_cover_preview_img" width="240" height="240">
                    </div>
                    <div id="shopCoverFilenameHint" class="mayhen_admin_shop_filename_hint">
                        Ảnh chính: <code>{{ $product->cover_image_url ? basename($product->cover_image_url) : 'Chưa chọn' }}</code>
                    </div>

                    <div id="shopMediaPasteZone" class="mayhen_admin_shop_paste_zone" tabindex="0" data-upload-url="{{ route('admin.shop.media.upload') }}">
                        <div class="mayhen_admin_shop_paste_title">📁 Chọn / Kéo Thả Nhiều Ảnh Hoặc Bấm Ctrl+V Dán Ảnh</div>
                        <div class="mayhen_admin_shop_paste_desc">
                            Ảnh tải từ máy tính giữ nguyên <strong>chính xác tên &amp; đuôi gốc</strong> tại <code>/assets/client/images/shop/products/</code> (không thêm tiền tố/hậu tố, trùng tên tự ghi đè).
                        </div>
                        <input type="file" id="shopAjaxFileInput" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" multiple hidden>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopRemoteImageUrl" class="mayhen_admin_shop_label">
                            <span>Hoặc dán URL ảnh ngoài để tải về máy chủ</span>
                        </label>
                        <div class="mayhen_admin_shop_aff_input_row">
                            <input type="url" id="shopRemoteImageUrl" placeholder="https://..." class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                            <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold mayhen_admin_shop_btn--sm" data-mayhen-shop-action="fetch-image-url">
                                Tải Về Máy Chủ
                            </button>
                        </div>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFallbackCoverFile" class="mayhen_admin_shop_label">
                            <span>Tải trực tiếp tệp ảnh đại diện mới (Giữ nguyên tên gốc)</span>
                        </label>
                        <input type="file" id="shopFallbackCoverFile" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                    </div>

                    <div id="shopGalleryGrid" class="mayhen_admin_shop_gallery_grid" aria-label="Danh sách ảnh phụ"></div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldImageAlt" class="mayhen_admin_shop_label">
                            <span>Thẻ Alt mô tả ảnh chuẩn Google Image SEO</span>
                        </label>
                        <input type="text" id="shopFieldImageAlt" name="image_alt" value="{{ old('image_alt', $product->image_alt) }}" maxlength="220" placeholder="Tự động điền theo tên sản phẩm nếu để trống" class="mayhen_admin_shop_input">
                    </div>
                </section>

                {{-- KHỐI 5: META SEO & XEM TRƯỚC GOOGLE SERP --}}
                <section class="mayhen_admin_shop_section">
                    <div class="mayhen_admin_shop_section_head">
                        <h2 class="mayhen_admin_shop_section_title">5. Tối Ưu SEO &amp; Schema Product</h2>
                        <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold mayhen_admin_shop_btn--sm" data-mayhen-shop-action="autofill-seo">
                            ✦ Điền Nhanh SEO
                        </button>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldMetaTitle" class="mayhen_admin_shop_label">
                            <span>Meta Title (Chuẩn 50–65 ký tự)</span>
                            <span id="shopMetaTitleCount">0/65</span>
                        </label>
                        <input type="text" id="shopFieldMetaTitle" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" maxlength="180" placeholder="Để trống hệ thống tự tối ưu theo Tên + Giá ưu đãi" class="mayhen_admin_shop_input">
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldMetaDesc" class="mayhen_admin_shop_label">
                            <span>Meta Description (Chuẩn 135–158 ký tự)</span>
                            <span id="shopMetaDescCount">0/158</span>
                        </label>
                        <textarea id="shopFieldMetaDesc" name="meta_description" rows="3" maxlength="320" placeholder="Mô tả cuốn hút hiển thị trên kết quả tìm kiếm Google..." class="mayhen_admin_shop_textarea">{{ old('meta_description', $product->meta_description) }}</textarea>
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldMetaKeywords" class="mayhen_admin_shop_label">
                            <span>Từ khóa trọng tâm (Meta Keywords)</span>
                        </label>
                        <input type="text" id="shopFieldMetaKeywords" name="meta_keywords" value="{{ old('meta_keywords', $product->meta_keywords) }}" maxlength="255" placeholder="hộp nhẫn cưới, phụ kiện lễ ăn hỏi..." class="mayhen_admin_shop_input">
                    </div>

                    <div class="mayhen_admin_shop_serp_box" aria-label="Xem trước kết quả tìm kiếm Google">
                        <div id="shopSerpUrl" class="mayhen_admin_shop_serp_site" data-url-prefix="mayhen.vn › shop › ">
                            mayhen.vn › shop › {{ $product->slug ?: 'san-pham' }}
                        </div>
                        <div id="shopSerpTitle" class="mayhen_admin_shop_serp_title">
                            {{ $product->resolvedMetaTitle() }}
                        </div>
                        <div id="shopSerpRich" class="mayhen_admin_shop_serp_rich">
                            {{ $product->price_vnd > 0 ? $product->formattedPrice() . ' · Còn hàng' : 'Còn hàng · Phụ kiện cưới tuyển chọn' }}
                        </div>
                        <div id="shopSerpDesc" class="mayhen_admin_shop_serp_desc">
                            {{ $product->resolvedMetaDescription() }}
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/admin/js/pages/shop.js') }}"></script>
@endpush
