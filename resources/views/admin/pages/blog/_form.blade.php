@php
    $isEdit = isset($post) && $post !== null;
    $formAction = $isEdit ? route('admin.blog.update', $post->id) : route('admin.blog.store');
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $tinymceApiKey = trim((string) config('services.tinymce.key', ''));
    $currentStatus = old('status', $isEdit ? $post->status : 'draft');
    $currentCover = old('cover_image_url', $isEdit ? ($post->cover_image_url ?? '') : '');
    $currentTags = old('tags', ($isEdit && is_array($post->tags)) ? implode(', ', $post->tags) : '');
    $currentPublishedAt = old('published_at', ($isEdit && $post->published_at) ? $post->published_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'));
    $currentAuthor = old('author_name', $isEdit ? ($post->author_name ?: ('Ban Biên Tập ' . $brandName)) : ('Ban Biên Tập ' . $brandName));

    $quickLinksCatalog = [
        'Trang chuyển đổi chính' => [
            ['label' => 'Studio Tạo Thiệp Cưới Miễn Phí', 'url' => '/tao-thiep'],
            ['label' => 'Tạo Thiệp Cưới Bằng AI Nhanh', 'url' => '/tao-thiep-tu-dong'],
            ['label' => 'Kho Mẫu Thiệp Cưới Online', 'url' => '/mau-thiep'],
            ['label' => 'Thiệp Sự Kiện (Thôi nôi, Tân gia...)', 'url' => '/thiep-su-kien'],
            ['label' => 'Bảng Giá Gói Dịch Vụ Mây Hẹn', 'url' => '/bang-gia'],
            ['label' => 'Tư Vấn Chọn Gói Cưới Phù Hợp', 'url' => '/tu-van-goi-cuoi'],
            ['label' => 'Dịch Vụ In Thiệp Cưới Cao Cấp', 'url' => '/dich-vu'],
            ['label' => 'Liên Hệ Tư Vấn 1:1', 'url' => '/lien-he'],
        ],
        'Công cụ & Tiện ích cưới' => [
            ['label' => 'Tổ Chức Đám Cưới & Sơ Đồ Bàn Tiệc', 'url' => '/to-chuc-dam-cuoi'],
            ['label' => 'Cẩm Nang Nghi Lễ Cưới Hỏi', 'url' => '/to-chuc-dam-cuoi/nghi-le'],
            ['label' => 'Xem Ngày Cưới Đẹp Theo Lịch Âm', 'url' => '/xem-ngay-cuoi'],
            ['label' => 'Xem Tuổi Vợ Chồng Hợp Khắc', 'url' => '/xem-tuoi-vo-chong'],
            ['label' => 'Tra Cứu Cao Ly Đầu Hình', 'url' => '/cao-ly-dau-hinh'],
            ['label' => 'Lịch Âm Dương & Ngày Hoàng Đạo', 'url' => '/lich-am'],
            ['label' => 'Thần Số Học Tình Duyên', 'url' => '/than-so-hoc/tinh-duyen'],
            ['label' => 'Tử Vi Nhân Duyên Vợ Chồng', 'url' => '/tu-vi/nhan-duyen'],
        ],
        'Hướng dẫn tính năng (/docs)' => [
            ['label' => 'Tạo link thiệp cá nhân hóa tên khách', 'url' => '/docs/guest-rsvp/CLI-GUEST-003'],
            ['label' => 'Tính năng xác nhận tham dự RSVP', 'url' => '/docs/guest-rsvp/CLI-GUEST-004'],
            ['label' => 'RSVP theo hộ gia đình & món ăn chay', 'url' => '/docs/guest-rsvp/CLI-GUEST-005'],
            ['label' => 'Theo dõi danh sách khách phản hồi', 'url' => '/docs/guest-rsvp/CLI-GUEST-006'],
            ['label' => 'Gửi tin nhắn nhắc hẹn lịch sự', 'url' => '/docs/guest-rsvp/CLI-GUEST-007'],
            ['label' => 'Tạo mã QR in lên thiệp giấy', 'url' => '/docs/public-invitation/CLI-INVT-002'],
            ['label' => 'Xếp sơ đồ bàn tiệc từ RSVP', 'url' => '/docs/seating-planner/CLI-SEAT-001'],
            ['label' => 'Cài đặt mã VietQR hộp mừng cưới', 'url' => '/docs/gift-budget/CLI-GIFT-001'],
        ],
    ];

    if (! empty($recentBlogLinks)) {
        $quickLinksCatalog['Bài viết Cẩm Nang Cưới liên quan'] = array_map(
            static fn (array $item): array => ['label' => $item['title'], 'url' => $item['url']],
            $recentBlogLinks
        );
    }

    $suggestedTags = [
        'thiệp cưới online',
        'cách tạo RSVP cưới',
        'quản lý khách mời',
        'xếp bàn tiệc cưới',
        'Quiet Luxury',
        'kinh nghiệm cưới',
        'lễ nghi ngày cưới',
        'mã QR đám cưới',
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/blog-editor.css') }}">
@endpush

@push('scripts')
    @if ($tinymceApiKey !== '')
        <script src="https://cdn.tiny.cloud/1/{{ $tinymceApiKey }}/tinymce/8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
    @else
        <script src="{{ asset_v('assets/admin/vendor/tinymce/tinymce.min.js') }}"></script>
    @endif
    <script type="module" src="{{ asset_v('assets/admin/js/pages/blog-editor.js') }}"></script>
@endpush

<div class="mayhen_admin_blog_wrap" id="mayhenBlogEditorWrap">
    {{-- Sticky Top Action Bar --}}
    <header class="mayhen_admin_blog_topbar">
        <div class="mayhen_admin_blog_topbar_left">
            <div class="mayhen_admin_blog_breadcrumb">
                <a href="{{ route('admin.dashboard') }}">Tổng quan</a>
                <span>/</span>
                <a href="{{ route('admin.blog.index') }}">Cẩm nang cưới</a>
                <span>/</span>
                <span>{{ $isEdit ? 'Chỉnh sửa bài viết #' . $post->id : 'Soạn bài viết mới' }}</span>
            </div>
            <div class="mayhen_admin_blog_heading_row">
                <h1 class="mayhen_admin_blog_heading">
                    {{ $isEdit ? 'Chỉnh Sửa Bài Viết #' . $post->id : 'Soạn Thảo Bài Viết Mới' }}
                </h1>
                <div class="mayhen_admin_blog_live_badges">
                    <span class="mayhen_admin_blog_stat_chip" id="mayhenBlogWordStat">0 từ &bull; ~1 phút đọc</span>
                    <span class="mayhen_admin_blog_stat_chip" id="mayhenBlogStructStat">0 H2 &bull; 0 ảnh &bull; 0 link</span>
                    <span class="mayhen_admin_blog_stat_chip" id="mayhenBlogSeoScoreChip">SEO: 0/100</span>
                </div>
            </div>
        </div>

        <div class="mayhen_admin_blog_topbar_actions">
            <button type="button" id="mayhenBlogFocusToggleBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost" title="Thu gọn cột phải để viết toàn màn hình">
                ⛶ Tập trung viết
            </button>
            <button type="button" id="mayhenBlogPreviewBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost" title="Xem trước bài viết theo bố cục ngoài trang">
                👁 Xem trước
            </button>
            <button type="button" id="mayhenBlogTopDraftBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost" title="Đặt trạng thái nháp và lưu (Ctrl+S)">
                Lưu nháp
            </button>
            <button type="button" id="mayhenBlogTopStayBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_gold" title="Lưu thay đổi và ở lại trang soạn thảo">
                Lưu &amp; Sửa tiếp
            </button>
            <button type="button" id="mayhenBlogTopPublishBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_primary">
                {{ $isEdit ? '✓ Cập Nhật Bài' : '✓ Xuất Bản Ngay' }}
            </button>
            @if ($isEdit)
                <a href="{{ route('blog.show', $post->slug) }}" target="_blank" rel="noopener" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost">
                    Mở bài &nearr;
                </a>
            @endif
            <a href="{{ route('admin.blog.index') }}" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost">
                &larr; Danh sách
            </a>
        </div>
    </header>

    @if (session('success'))
        <div class="mayhen_admin_blog_alert mayhen_admin_blog_alert_success" role="status">
            <span>✓ {{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mayhen_admin_blog_alert mayhen_admin_blog_alert_error" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        id="mayhenAdminBlogForm"
        method="POST"
        action="{{ $formAction }}"
        enctype="multipart/form-data"
        data-upload-url="{{ route('admin.blog.upload_image') }}"
        data-media-url="{{ route('admin.blog.media_library') }}"
        data-media-rename-url="{{ route('admin.blog.media_rename') }}"
        data-media-delete-url="{{ route('admin.blog.media_delete') }}"
        data-public-base-url="{{ url('/cam-nang-cuoi') }}"
        data-brand-name="{{ $brandName }}"
        data-tinymce-mode="{{ $tinymceApiKey !== '' ? 'cloud' : 'local' }}"
        data-tinymce-fallback="{{ asset_v('assets/admin/vendor/tinymce/tinymce.min.js') }}"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="save_action" id="mayhenBlogSaveAction" value="index">

        <div class="mayhen_admin_blog_grid">
            {{-- ================================================================
                 CỘT TRÁI: THÔNG TIN CHÍNH, THANH NÚT NHANH, TINYMCE & SEO SERP
                 ================================================================ --}}
            <div class="mayhen_admin_blog_col_main">
                {{-- Card 1: Tiêu đề, Slug, Sapo & TinyMCE --}}
                <section class="mayhen_admin_blog_card" id="mayhenBlogMainCard">
                    <div class="mayhen_admin_blog_field">
                        <div class="mayhen_admin_blog_label_row">
                            <label for="mayhenBlogTitle" class="mayhen_admin_blog_label">
                                Tiêu Đề Bài Viết (H1) <span class="mayhen_admin_blog_req">*</span>
                            </label>
                            <span class="mayhen_admin_blog_counter" id="mayhenBlogTitleCounter">0/72 ký tự</span>
                        </div>
                        <input
                            id="mayhenBlogTitle"
                            type="text"
                            name="title"
                            value="{{ old('title', $isEdit ? $post->title : '') }}"
                            required
                            placeholder="Ví dụ: Cách Tạo RSVP Cưới Chi Tiết Từ A–Z: Chuẩn Đẹp & Dễ Dùng..."
                            class="mayhen_admin_blog_input mayhen_admin_blog_input_title"
                        >
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <div class="mayhen_admin_blog_label_row">
                            <label for="mayhenBlogSlug" class="mayhen_admin_blog_label">Đường Dẫn Tĩnh (Slug URL)</label>
                            <span class="mayhen_admin_blog_help">Nên ngắn 3–7 từ, không dấu, không chứa năm</span>
                        </div>
                        <div class="mayhen_admin_blog_slug_group">
                            <span class="mayhen_admin_blog_slug_prefix">/cam-nang-cuoi/</span>
                            <input
                                id="mayhenBlogSlug"
                                type="text"
                                name="slug"
                                value="{{ old('slug', $isEdit ? $post->slug : '') }}"
                                placeholder="tu-dong-tao-tu-tieu-de"
                                class="mayhen_admin_blog_input mayhen_admin_blog_slug_input"
                            >
                            <button type="button" id="mayhenBlogRegenSlugBtn" class="mayhen_admin_blog_slug_btn" title="Tạo lại slug tiếng Việt không dấu từ tiêu đề">
                                ↻ Tạo lại
                            </button>
                            <button type="button" id="mayhenBlogCopyUrlBtn" class="mayhen_admin_blog_slug_btn" title="Sao chép đường dẫn bài viết">
                                ⧉ Chép link
                            </button>
                        </div>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <div class="mayhen_admin_blog_label_row">
                            <label for="mayhenBlogSummary" class="mayhen_admin_blog_label">
                                Tóm Tắt Ngắn (Sapo / Speakable Lead cho Google &amp; AI Search)
                            </label>
                            <div class="mayhen_admin_blog_card_head_actions">
                                <span class="mayhen_admin_blog_counter" id="mayhenBlogSummaryCounter">0 từ</span>
                                <button type="button" id="mayhenBlogExtractSummaryBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm">
                                    ⚡ Lấy từ đoạn đầu
                                </button>
                            </div>
                        </div>
                        <textarea
                            id="mayhenBlogSummary"
                            name="summary"
                            rows="2"
                            placeholder="Đoạn mở đầu 2–3 câu (45–70 từ) tóm trọn lợi ích bài viết, hiển thị ngay dưới tiêu đề..."
                            class="mayhen_admin_blog_textarea"
                        >{{ old('summary', $isEdit ? $post->summary : '') }}</textarea>
                    </div>

                    {{-- Trình soạn thảo TinyMCE + Thanh Nút Nhanh (min-height 1000px + Smart Sticky Dock) --}}
                    <div class="mayhen_admin_blog_editor_stage" id="mayhenBlogEditorStage">
                        <div class="mayhen_admin_blog_field mayhen_admin_blog_editor_field" id="mayhenBlogEditorField">
                            <div class="mayhen_admin_blog_label_row">
                                <label for="mayhenBlogContent" class="mayhen_admin_blog_label">
                                    Nội Dung Bài Viết (TinyMCE — Đưa chuột vào để ghim đầu &amp; chỉ cuộn nội dung bên trong) <span class="mayhen_admin_blog_req">*</span>
                                </label>
                                <div class="mayhen_admin_blog_card_head_actions">
                                    <button type="button" id="mayhenBlogDockToggleBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm is-active" title="Bật/tắt tự động ghim khung soạn thảo lên đầu khi đưa chuột vào">
                                        📌 Ghim &amp; Cuộn trong: Bật
                                    </button>
                                    <button type="button" id="mayhenBlogJumpTopBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm" title="Cuộn nhanh lên phần Tiêu đề & Slug">
                                        ↑ Tiêu đề
                                    </button>
                                    <button type="button" id="mayhenBlogJumpSeoBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm" title="Cuộn nhanh xuống phần Tối ưu SEO">
                                        ↓ Khối SEO
                                    </button>
                                    <span class="mayhen_admin_blog_editor_engine_badge" id="mayhenBlogEngineBadge">
                                        {{ $tinymceApiKey !== '' ? 'TinyMCE 8 Cloud' : 'TinyMCE Local' }}
                                    </span>
                                </div>
                            </div>

                            <div class="mayhen_admin_blog_quickbar" aria-label="Thanh công cụ chèn nhanh">
                                <span class="mayhen_admin_blog_quickbar_label">Chèn nhanh:</span>

                                <button type="button" id="mayhenBlogOpenEditorMediaBtn" class="mayhen_admin_blog_quick_btn mayhen_admin_blog_quick_btn--media">
                                    🖼 Thư viện ảnh
                                </button>

                                <span class="mayhen_admin_blog_quick_divider"></span>

                                <button type="button" class="mayhen_admin_blog_quick_btn" data-quick-insert="callout-note" title="Chèn hộp tóm tắt nhanh xanh dương (.callout-note)">
                                    📌 Tóm tắt
                                </button>
                                <button type="button" class="mayhen_admin_blog_quick_btn" data-quick-insert="callout-tip" title="Chèn hộp mẹo hay / CTA xanh lá (.callout-tip)">
                                    💡 Mẹo hay
                                </button>
                                <button type="button" class="mayhen_admin_blog_quick_btn" data-quick-insert="callout-warning" title="Chèn hộp cảnh báo / sai lầm cần tránh (.callout-warning)">
                                    ⚠️ Lưu ý
                                </button>
                                <button type="button" class="mayhen_admin_blog_quick_btn" data-quick-insert="table" title="Chèn khung bảng so sánh chuẩn SEO">
                                    📊 Bảng
                                </button>
                                <button type="button" class="mayhen_admin_blog_quick_btn" data-quick-insert="blockquote" title="Chèn mẫu câu / trích dẫn dùng ngay">
                                    💬 Trích dẫn
                                </button>
                                <button type="button" class="mayhen_admin_blog_quick_btn" data-quick-insert="faq" title="Chèn khối câu hỏi thường gặp FAQ chuẩn GEO">
                                    ❓ Khối FAQ
                                </button>

                                <span class="mayhen_admin_blog_quick_divider"></span>

                                <div class="mayhen_admin_blog_link_wrap">
                                    <button type="button" id="mayhenBlogQuickLinkToggleBtn" class="mayhen_admin_blog_quick_btn mayhen_admin_blog_quick_btn--accent">
                                        🔗 Link nội bộ ▾
                                    </button>
                                    <div class="mayhen_admin_blog_link_popover mayhen_admin_blog_hidden" id="mayhenBlogQuickLinkPopover">
                                        <input
                                            type="search"
                                            id="mayhenBlogQuickLinkSearch"
                                            data-ignore-unsaved="true"
                                            class="mayhen_admin_blog_link_search"
                                            placeholder="Tìm trang đích, công cụ, hướng dẫn..."
                                        >
                                        <div class="mayhen_admin_blog_link_list" id="mayhenBlogQuickLinkList">
                                            @foreach ($quickLinksCatalog as $groupLabel => $items)
                                                <div class="mayhen_admin_blog_link_group">{{ $groupLabel }}</div>
                                                @foreach ($items as $linkItem)
                                                    <button
                                                        type="button"
                                                        class="mayhen_admin_blog_link_item"
                                                        data-internal-url="{{ $linkItem['url'] }}"
                                                        data-internal-label="{{ $linkItem['label'] }}"
                                                    >
                                                        <strong>{{ $linkItem['label'] }}</strong>
                                                        <small>{{ $linkItem['url'] }}</small>
                                                    </button>
                                                @endforeach
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <button type="button" id="mayhenBlogPasteHtmlBtn" class="mayhen_admin_blog_quick_btn" title="Dán nguyên đoạn mã HTML có sẵn vào TinyMCE">
                                    &lt;/&gt; Dán HTML
                                </button>
                                <button type="button" id="mayhenBlogCleanHtmlBtn" class="mayhen_admin_blog_quick_btn" title="Dọn thẻ rỗng, style thừa và chuẩn hóa đường dẫn ảnh">
                                    🧹 Dọn mã
                                </button>
                            </div>

                            <div class="mayhen_admin_blog_editor_shell">
                                <textarea
                                    id="mayhenBlogContent"
                                    name="content"
                                    rows="24"
                                    required
                                    placeholder="Nhập hoặc dán nội dung bài viết tại đây..."
                                    class="mayhen_admin_blog_textarea"
                                >{{ old('content', $isEdit ? $post->content : '') }}</textarea>
                            </div>

                            <div class="mayhen_admin_blog_editor_meta_bar">
                                <span>Mẹo: Đưa chuột vào khung này để ghim dính các nút trên đầu và chỉ cuộn nội dung bài viết &bull; Nhấn <strong>Ctrl + S</strong> để lưu tức thì.</span>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Card 2: Tối ưu SEO & Google SERP Preview --}}
                <section class="mayhen_admin_blog_card" id="mayhenBlogSeoSection">
                    <div class="mayhen_admin_blog_card_head">
                        <h2 class="mayhen_admin_blog_card_title">Tối Ưu SEO &amp; Xem Trước Kết Quả Google</h2>
                        <div class="mayhen_admin_blog_card_head_actions">
                            <button type="button" id="mayhenBlogAutoSeoBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_gold mayhen_admin_blog_btn_sm">
                                ⚡ Điền nhanh SEO từ bài viết
                            </button>
                        </div>
                    </div>

                    <div class="mayhen_admin_blog_serp_box">
                        <div class="mayhen_admin_blog_serp_label">Xem trước hiển thị thực tế trên Google (tự nối gọn | {{ $brandName }})</div>
                        <div class="mayhen_admin_blog_serp_url" id="mayhenBlogSerpUrl">{{ url('/cam-nang-cuoi/' . ($isEdit ? $post->slug : 'bai-viet-moi')) }}</div>
                        <div class="mayhen_admin_blog_serp_title" id="mayhenBlogSerpTitle">{{ old('meta_title', $isEdit ? ($post->meta_title ?: $post->title) : 'Tiêu đề SEO bài viết') }} | {{ $brandName }}</div>
                        <div class="mayhen_admin_blog_serp_desc" id="mayhenBlogSerpDesc">{{ old('meta_description', $isEdit ? ($post->meta_description ?: $post->summary) : 'Mô tả SEO chuẩn 145–160 ký tự hiển thị trên Google...') }}</div>
                    </div>

                    <div class="mayhen_admin_blog_row_2col">
                        <div class="mayhen_admin_blog_field">
                            <div class="mayhen_admin_blog_label_row">
                                <label for="mayhenBlogMetaTitle" class="mayhen_admin_blog_label">Thẻ Tiêu Đề SEO (Meta Title)</label>
                                <span class="mayhen_admin_blog_counter" id="mayhenBlogMetaTitleCounter">0/60 ký tự</span>
                            </div>
                            <input
                                id="mayhenBlogMetaTitle"
                                type="text"
                                name="meta_title"
                                value="{{ old('meta_title', $isEdit ? $post->meta_title : '') }}"
                                placeholder="50–58 ký tự (KHÔNG cần ghi | {{ $brandName }})"
                                class="mayhen_admin_blog_input"
                            >
                        </div>

                        <div class="mayhen_admin_blog_field">
                            <div class="mayhen_admin_blog_label_row">
                                <label for="mayhenBlogMetaKeywords" class="mayhen_admin_blog_label">Từ Khóa (Meta Keywords)</label>
                                <span class="mayhen_admin_blog_help">Phân cách bằng dấu phẩy</span>
                            </div>
                            <input
                                id="mayhenBlogMetaKeywords"
                                type="text"
                                name="meta_keywords"
                                value="{{ old('meta_keywords', $isEdit ? $post->meta_keywords : '') }}"
                                placeholder="cách tạo rsvp cưới, thiệp cưới online, quản lý khách mời"
                                class="mayhen_admin_blog_input"
                            >
                        </div>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <div class="mayhen_admin_blog_label_row">
                            <label for="mayhenBlogMetaDesc" class="mayhen_admin_blog_label">Mô Tả SEO (Meta Description)</label>
                            <span class="mayhen_admin_blog_counter" id="mayhenBlogMetaDescCounter">0/160 ký tự</span>
                        </div>
                        <textarea
                            id="mayhenBlogMetaDesc"
                            name="meta_description"
                            rows="2"
                            placeholder="145–160 ký tự mô tả rõ giá trị bài viết, chứa từ khóa chính & phụ để tăng tỷ lệ nhấp..."
                            class="mayhen_admin_blog_textarea"
                        >{{ old('meta_description', $isEdit ? $post->meta_description : '') }}</textarea>
                    </div>
                </section>
            </div>

            {{-- ================================================================
                 CỘT PHẢI STICKY: XUẤT BẢN, ẢNH BÌA, PHÂN LOẠI, SEO CHECK & TOC
                 ================================================================ --}}
            <aside class="mayhen_admin_blog_col_side">
                {{-- Card 1: Thiết lập xuất bản --}}
                <section class="mayhen_admin_blog_card mayhen_admin_blog_card_compact">
                    <div class="mayhen_admin_blog_card_head">
                        <h2 class="mayhen_admin_blog_card_title">Thiết Lập Xuất Bản</h2>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <label class="mayhen_admin_blog_label">Trạng Thái Bài Viết</label>
                        <select id="mayhenBlogStatusSelect" name="status" data-no-slimselect="true" class="mayhen_admin_blog_select mayhen_admin_blog_hidden">
                            <option value="published" {{ $currentStatus === 'published' ? 'selected' : '' }}>Xuất bản ngay</option>
                            <option value="draft" {{ $currentStatus === 'draft' ? 'selected' : '' }}>Bản nháp</option>
                            <option value="scheduled" {{ $currentStatus === 'scheduled' ? 'selected' : '' }}>Hẹn giờ đăng</option>
                            @if ($isEdit)
                                <option value="archived" {{ $currentStatus === 'archived' ? 'selected' : '' }}>Lưu trữ ẩn</option>
                            @endif
                        </select>
                        <div class="mayhen_admin_blog_status_pills" id="mayhenBlogStatusPills">
                            <button type="button" class="mayhen_admin_blog_status_pill {{ $currentStatus === 'published' ? 'is-active' : '' }}" data-status="published">● Xuất bản</button>
                            <button type="button" class="mayhen_admin_blog_status_pill {{ $currentStatus === 'draft' ? 'is-active' : '' }}" data-status="draft">✎ Bản nháp</button>
                            <button type="button" class="mayhen_admin_blog_status_pill {{ $currentStatus === 'scheduled' ? 'is-active' : '' }}" data-status="scheduled">⏰ Hẹn giờ</button>
                            @if ($isEdit)
                                <button type="button" class="mayhen_admin_blog_status_pill {{ $currentStatus === 'archived' ? 'is-active' : '' }}" data-status="archived">📦 Lưu trữ</button>
                            @endif
                        </div>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <div class="mayhen_admin_blog_label_row">
                            <label for="mayhenBlogPublishedAt" class="mayhen_admin_blog_label">Thời Gian Xuất Bản</label>
                            <button type="button" id="mayhenBlogNowBtn" class="mayhen_admin_blog_chip_btn">⏱ Bây giờ</button>
                        </div>
                        <input
                            id="mayhenBlogPublishedAt"
                            type="datetime-local"
                            name="published_at"
                            value="{{ $currentPublishedAt }}"
                            class="mayhen_admin_blog_input"
                        >
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <label class="mayhen_admin_blog_checkbox">
                            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $isEdit ? $post->is_featured : false) ? 'checked' : '' }}>
                            <span>Đặt làm <strong>Bài Viết Nổi Bật</strong> đầu trang</span>
                        </label>
                    </div>

                    <div class="mayhen_admin_blog_submit_stack">
                        <button type="submit" id="mayhenBlogMainSubmitBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_primary mayhen_admin_blog_btn_block">
                            {{ $isEdit ? '✓ Lưu & Quay Về Danh Sách' : '✓ Lưu & Xuất Bản Bài Viết' }}
                        </button>
                        <button type="button" id="mayhenBlogSideStayBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_gold mayhen_admin_blog_btn_block">
                            ✦ Lưu &amp; Tiếp Tục Chỉnh Sửa
                        </button>
                    </div>
                </section>

                {{-- Card 2: Ảnh Đại Diện (Cover Image + Popup Media Picker) --}}
                <section class="mayhen_admin_blog_card mayhen_admin_blog_card_compact">
                    <div class="mayhen_admin_blog_card_head">
                        <h2 class="mayhen_admin_blog_card_title">Ảnh Đại Diện (Cover 1200×630)</h2>
                    </div>

                    <input type="hidden" name="remove_cover_image" id="mayhenBlogRemoveCoverHidden" data-track-unsaved="true" value="0">
                    <input type="file" name="cover_image" id="mayhenBlogCoverFileInput" accept="image/jpeg,image/png,image/webp" class="mayhen_admin_blog_hidden">

                    <div id="mayhenBlogCoverPreviewWrap" class="mayhen_admin_blog_cover_preview {{ empty($currentCover) ? 'mayhen_admin_blog_hidden' : '' }}">
                        <img id="mayhenBlogCoverPreviewImg" src="{{ $currentCover }}" alt="Xem trước ảnh đại diện bài viết">
                        <div class="mayhen_admin_blog_cover_overlay">
                            <button type="button" id="mayhenBlogCoverChangeBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_sm">Đổi ảnh</button>
                            <button type="button" id="mayhenBlogCoverRemoveBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_danger mayhen_admin_blog_btn_sm">✕ Xóa</button>
                        </div>
                    </div>

                    <div id="mayhenBlogCoverDropzone" class="mayhen_admin_blog_cover_dropzone">
                        <p class="mayhen_admin_blog_cover_dropzone_title">Kéo thả ảnh bìa vào đây hoặc bấm để tải</p>
                        <p class="mayhen_admin_blog_cover_dropzone_sub">Tự nén WebP lưu phẳng vào /images/blog/ (≤ 8MB)</p>
                    </div>

                    <div class="mayhen_admin_blog_cover_actions">
                        <button type="button" id="mayhenBlogOpenCoverMediaBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_gold mayhen_admin_blog_btn_sm">
                            🖼 Chọn từ Media
                        </button>
                        <button type="button" id="mayhenBlogTriggerCoverUploadBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm">
                            ⬆ Tải từ máy
                        </button>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <label for="mayhenBlogCoverUrlInput" class="mayhen_admin_blog_label">Đường dẫn ảnh bìa đang chọn</label>
                        <input
                            id="mayhenBlogCoverUrlInput"
                            type="text"
                            name="cover_image_url"
                            value="{{ $currentCover }}"
                            placeholder="/assets/client/images/blog/..."
                            class="mayhen_admin_blog_input mayhen_admin_blog_cover_path"
                        >
                    </div>
                </section>

                {{-- Card 3: Phân loại, Tác giả & Tags --}}
                <section class="mayhen_admin_blog_card mayhen_admin_blog_card_compact">
                    <div class="mayhen_admin_blog_card_head">
                        <h2 class="mayhen_admin_blog_card_title">Phân Loại &amp; Tác Giả</h2>
                        <a href="{{ route('admin.blog.categories') }}" target="_blank" class="mayhen_admin_blog_chip_btn">+ Chuyên mục</a>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <label for="mayhenBlogCategory" class="mayhen_admin_blog_label">Chuyên Mục</label>
                        <select id="mayhenBlogCategory" name="category_id" class="mayhen_admin_blog_select">
                            <option value="">-- Chọn Chuyên Mục --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $isEdit ? $post->category_id : '') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <label for="mayhenBlogAuthor" class="mayhen_admin_blog_label">Tác Giả / Bút Danh</label>
                        <input
                            id="mayhenBlogAuthor"
                            type="text"
                            name="author_name"
                            value="{{ $currentAuthor }}"
                            class="mayhen_admin_blog_input"
                        >
                        <div class="mayhen_admin_blog_chips">
                            <button type="button" class="mayhen_admin_blog_chip_btn" data-set-author="Ban Biên Tập Mây Hẹn">Ban Biên Tập Mây Hẹn</button>
                            <button type="button" class="mayhen_admin_blog_chip_btn" data-set-author="{{ $brandName }}">{{ $brandName }}</button>
                        </div>
                    </div>

                    <div class="mayhen_admin_blog_field">
                        <label for="mayhenBlogTags" class="mayhen_admin_blog_label">Tags (Phân cách bởi dấu phẩy)</label>
                        <input
                            id="mayhenBlogTags"
                            type="text"
                            name="tags"
                            value="{{ $currentTags }}"
                            placeholder="cách tạo RSVP cưới, thiệp cưới online..."
                            class="mayhen_admin_blog_input"
                        >
                        <div class="mayhen_admin_blog_chips">
                            @foreach ($suggestedTags as $tagLabel)
                                <button type="button" class="mayhen_admin_blog_chip_btn" data-add-tag="{{ $tagLabel }}">+ {{ $tagLabel }}</button>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- Card 4: Điểm SEO Thời Gian Thực & Mục Lục Tự Động --}}
                <section class="mayhen_admin_blog_card mayhen_admin_blog_card_compact">
                    <div class="mayhen_admin_blog_card_head">
                        <h2 class="mayhen_admin_blog_card_title">Kiểm Tra SEO Trực Tiếp</h2>
                        <span class="mayhen_admin_blog_stat_chip" id="mayhenBlogSeoScoreBadge">0/100</span>
                    </div>
                    <div class="mayhen_admin_blog_seo_meter">
                        <div class="mayhen_admin_blog_seo_meter_fill" id="mayhenBlogSeoMeterFill"></div>
                    </div>
                    <ul class="mayhen_admin_blog_seo_checklist" id="mayhenBlogSeoChecklist"></ul>
                </section>

                <section class="mayhen_admin_blog_card mayhen_admin_blog_card_compact">
                    <div class="mayhen_admin_blog_card_head">
                        <h2 class="mayhen_admin_blog_card_title">Mục Lục Tự Động (H2 / H3)</h2>
                        <span class="mayhen_admin_blog_stat_chip" id="mayhenBlogTocCount">0 mục</span>
                    </div>
                    <ul class="mayhen_admin_blog_toc_preview" id="mayhenBlogTocPreview"></ul>
                    <p class="mayhen_admin_blog_toc_empty" id="mayhenBlogTocEmpty">Thêm thẻ &lt;h2&gt; hoặc &lt;h3&gt; trong nội dung để tự tạo mục lục.</p>
                </section>
            </aside>
        </div>
    </form>
</div>

{{-- ============================================================================
     POPUP 1: MEDIA PICKER CHUYÊN NGHIỆP (CHÈN VÀO TINYMCE & CHỌN ẢNH ĐẠI DIỆN)
     ============================================================================ --}}
<div id="mayhenBlogMediaModal" class="mayhen_admin_blog_modal mayhen_admin_blog_hidden" role="dialog" aria-modal="true" aria-labelledby="mayhenBlogMediaModalTitle">
    <div class="mayhen_admin_blog_modal_backdrop" data-close-media-modal></div>

    <div class="mayhen_admin_blog_modal_dialog">
        <div class="mayhen_admin_blog_modal_header">
            <div class="mayhen_admin_blog_modal_title_group">
                <p class="mayhen_admin_blog_modal_eyebrow">Thư Viện Media Cẩm Nang Cưới (Lưu phẳng /assets/client/images/blog/)</p>
                <h2 class="mayhen_admin_blog_modal_title" id="mayhenBlogMediaModalTitle">Chọn Ảnh Chèn Vào Bài Viết</h2>
            </div>

            <div class="mayhen_admin_blog_modal_tabs">
                <button type="button" class="mayhen_admin_blog_modal_tab is-active" data-media-tab="library">Thư viện ảnh</button>
                <button type="button" class="mayhen_admin_blog_modal_tab" data-media-tab="upload">⬆ Tải ảnh mới lên</button>
            </div>

            <button type="button" class="mayhen_admin_blog_modal_close" data-close-media-modal aria-label="Đóng cửa sổ thư viện ảnh">&times;</button>
        </div>

        <div class="mayhen_admin_blog_modal_body" id="mayhenBlogMediaModalBody">
            {{-- Global Drag & Drop Overlay --}}
            <div class="mayhen_admin_blog_drag_overlay mayhen_admin_blog_hidden" id="mayhenBlogMediaDragOverlay">
                <div class="mayhen_admin_blog_drag_box">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <h4>Thả ảnh vào đây để tải lên ngay</h4>
                    <p>Tự động nén WebP chuẩn tốc độ &amp; lưu phẳng vào /assets/client/images/blog/</p>
                </div>
            </div>

            {{-- Tab 1: Thư viện ảnh --}}
            <div class="mayhen_admin_blog_media_pane" id="mayhenBlogMediaTabLibrary">
                <div class="mayhen_admin_blog_media_toolbar">
                    <div class="mayhen_admin_blog_media_toolbar_left">
                        <input type="search" id="mayhenBlogMediaSearch" class="mayhen_admin_blog_media_search" placeholder="Tìm theo tên tệp ảnh (ví dụ: rsvp, thiep-cuoi)...">

                        <select id="mayhenBlogMediaFolder" class="mayhen_admin_blog_media_select">
                            <option value="blog" selected>Thư viện Blog (/images/blog)</option>
                            <option value="all">Tất cả thư viện</option>
                            <option value="news">Thư viện Tin tức (/images/news)</option>
                            <option value="legacy_covers">Ảnh bìa cũ (/storage/blog_covers)</option>
                        </select>

                        <select id="mayhenBlogMediaSort" class="mayhen_admin_blog_media_select">
                            <option value="newest">Mới nhất trước</option>
                            <option value="name">Tên tệp A → Z</option>
                            <option value="size">Dung lượng lớn trước</option>
                        </select>
                    </div>

                    <div class="mayhen_admin_blog_media_toolbar_right">
                        <button type="button" id="mayhenBlogMediaMultiToggleBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm" title="Bật để chọn nhiều ảnh chèn cùng lúc">
                            ☑ Chọn nhiều
                        </button>
                        <button type="button" id="mayhenBlogMediaRefreshBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm">
                            ↻ Quét lại
                        </button>
                        <div class="mayhen_admin_blog_view_switch">
                            <button type="button" class="mayhen_admin_blog_view_btn is-active" data-media-view="grid">Lưới</button>
                            <button type="button" class="mayhen_admin_blog_view_btn" data-media-view="list">Danh sách</button>
                        </div>
                    </div>
                </div>

                <div class="mayhen_admin_blog_media_workspace">
                    <div class="mayhen_admin_blog_media_browser">
                        <div id="mayhenBlogMediaGrid" class="mayhen_admin_blog_media_grid"></div>
                    </div>

                    <aside class="mayhen_admin_blog_media_inspector">
                        <div id="mayhenBlogInspectorEmpty" class="mayhen_admin_blog_inspector_empty">
                            <h4>Chọn một ảnh để thao tác</h4>
                            <p>Bấm vào ảnh bất kỳ để xem kích thước, chỉnh Alt text chuẩn SEO, nhập chú thích, đổi tên file, sao chép URL hoặc chèn ngay vào bài viết.</p>
                        </div>

                        <div id="mayhenBlogInspectorContent" class="mayhen_admin_blog_hidden">
                            <div class="mayhen_admin_blog_inspector_preview">
                                <img id="mayhenBlogInspectorImg" src="" alt="">
                            </div>

                            <div class="mayhen_admin_blog_inspector_facts">
                                <div><span>Kích thước</span><strong id="mayhenBlogInspectorDims">—</strong></div>
                                <div><span>Dung lượng</span><strong id="mayhenBlogInspectorSize">—</strong></div>
                                <div><span>Định dạng</span><strong id="mayhenBlogInspectorExt">—</strong></div>
                                <div><span>Cập nhật</span><strong id="mayhenBlogInspectorDate">—</strong></div>
                            </div>

                            <div id="mayhenBlogInspectorUsageBox" class="mayhen_admin_blog_inspector_used_box mayhen_admin_blog_hidden"></div>

                            <div class="mayhen_admin_blog_field">
                                <label for="mayhenBlogInspectorAlt" class="mayhen_admin_blog_label">Văn bản thay thế (Alt chuẩn SEO)</label>
                                <input type="text" id="mayhenBlogInspectorAlt" class="mayhen_admin_blog_input" placeholder="Mô tả tiếng Việt ngắn gọn, đúng nội dung ảnh...">
                            </div>

                            <div class="mayhen_admin_blog_field" id="mayhenBlogInspectorCaptionGroup">
                                <label for="mayhenBlogInspectorCaption" class="mayhen_admin_blog_label">Chú thích dưới ảnh (&lt;figcaption&gt;)</label>
                                <textarea id="mayhenBlogInspectorCaption" rows="2" class="mayhen_admin_blog_textarea" placeholder="Để trống nếu không cần dòng chú thích dưới ảnh..."></textarea>
                            </div>

                            <div class="mayhen_admin_blog_field" id="mayhenBlogInspectorFigureGroup">
                                <label class="mayhen_admin_blog_checkbox">
                                    <input type="checkbox" id="mayhenBlogInspectorWrapFigure" checked>
                                    <span>Bọc khung &lt;figure&gt; chuẩn SEO (kèm width/height)</span>
                                </label>
                            </div>

                            <div class="mayhen_admin_blog_field" id="mayhenBlogInspectorRenameGroup">
                                <label for="mayhenBlogInspectorRenameInput" class="mayhen_admin_blog_label">Đổi tên tệp SEO (tự cập nhật bài cũ)</label>
                                <div class="mayhen_admin_blog_input_action_row">
                                    <input type="text" id="mayhenBlogInspectorRenameInput" class="mayhen_admin_blog_input" placeholder="ten-anh-khong-dau">
                                    <button type="button" id="mayhenBlogInspectorRenameBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm">Đổi tên</button>
                                </div>
                            </div>

                            <div class="mayhen_admin_blog_inspector_actions">
                                <button type="button" id="mayhenBlogInspectorCopyBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm">⧉ Chép URL</button>
                                <a id="mayhenBlogInspectorOpenBtn" href="#" target="_blank" rel="noopener" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost mayhen_admin_blog_btn_sm">↗ Mở ảnh gốc</a>
                                <button type="button" id="mayhenBlogInspectorDeleteBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_danger mayhen_admin_blog_btn_sm mayhen_admin_blog_btn_block mayhen_admin_blog_inspector_full">
                                    🗑 Xóa ảnh khỏi thư viện
                                </button>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>

            {{-- Tab 2: Tải ảnh mới lên --}}
            <div class="mayhen_admin_blog_upload_pane mayhen_admin_blog_hidden" id="mayhenBlogMediaTabUpload">
                <div class="mayhen_admin_blog_field">
                    <label for="mayhenBlogUploadPrefix" class="mayhen_admin_blog_label">Tiền tố tên tệp SEO (tùy chọn — tự động lấy theo slug bài viết)</label>
                    <input type="text" id="mayhenBlogUploadPrefix" class="mayhen_admin_blog_input" placeholder="Ví dụ: cach-tao-rsvp-cuoi">
                </div>

                <div id="mayhenBlogModalUploadZone" class="mayhen_admin_blog_upload_zone">
                    <input type="file" id="mayhenBlogModalFileInput" accept="image/jpeg,image/png,image/webp" multiple class="mayhen_admin_blog_hidden">
                    <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="1.8">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <h4>Kéo thả nhiều ảnh vào đây hoặc bấm để chọn từ máy tính</h4>
                    <p>Hỗ trợ JPG, PNG, WebP (tối đa 8MB/ảnh) &bull; Tự động nén sang WebP tối ưu &amp; lưu phẳng vào /assets/client/images/blog/</p>
                </div>

                <div id="mayhenBlogUploadStatus" class="mayhen_admin_blog_upload_status mayhen_admin_blog_hidden"></div>
            </div>
        </div>

        <div class="mayhen_admin_blog_modal_footer">
            <div class="mayhen_admin_blog_modal_footer_info" id="mayhenBlogMediaSelectionInfo">Chưa chọn ảnh nào</div>
            <div class="mayhen_admin_blog_modal_footer_actions">
                <button type="button" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost" data-close-media-modal>Hủy</button>
                <button type="button" id="mayhenBlogMediaConfirmBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_primary" disabled>
                    Chèn vào bài viết
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================================
     POPUP 2: XEM TRƯỚC BÀI VIẾT TRỰC TIẾP (LIVE ARTICLE PREVIEW)
     ============================================================================ --}}
<div id="mayhenBlogPreviewModal" class="mayhen_admin_blog_modal mayhen_admin_blog_hidden" role="dialog" aria-modal="true" aria-labelledby="mayhenBlogPreviewModalTitle">
    <div class="mayhen_admin_blog_modal_backdrop" data-close-preview-modal></div>
    <div class="mayhen_admin_blog_modal_dialog mayhen_admin_blog_modal_dialog--preview">
        <div class="mayhen_admin_blog_modal_header">
            <div class="mayhen_admin_blog_modal_title_group">
                <p class="mayhen_admin_blog_modal_eyebrow">Xem Trước Hiển Thị Thực Tế</p>
                <h2 class="mayhen_admin_blog_modal_title" id="mayhenBlogPreviewModalTitle">Bản Xem Trước Bài Viết Cẩm Nang Cưới</h2>
            </div>
            <button type="button" class="mayhen_admin_blog_modal_close" data-close-preview-modal aria-label="Đóng xem trước">&times;</button>
        </div>
        <div class="mayhen_admin_blog_preview_body">
            <article class="mayhen_admin_blog_preview_article" id="mayhenBlogPreviewCanvas"></article>
        </div>
    </div>
</div>

{{-- ============================================================================
     POPUP 3: DÁN NHANH MÃ HTML CHUẨN SEO VÀO TINYMCE
     ============================================================================ --}}
<div id="mayhenBlogHtmlModal" class="mayhen_admin_blog_modal mayhen_admin_blog_hidden" role="dialog" aria-modal="true" aria-labelledby="mayhenBlogHtmlModalTitle">
    <div class="mayhen_admin_blog_modal_backdrop" data-close-html-modal></div>
    <div class="mayhen_admin_blog_modal_dialog mayhen_admin_blog_modal_dialog--compact">
        <div class="mayhen_admin_blog_modal_header">
            <div class="mayhen_admin_blog_modal_title_group">
                <p class="mayhen_admin_blog_modal_eyebrow">Nạp Nội Dung Nhanh</p>
                <h2 class="mayhen_admin_blog_modal_title" id="mayhenBlogHtmlModalTitle">Dán Mã HTML Chuẩn Vào Trình Soạn Thảo</h2>
            </div>
            <button type="button" class="mayhen_admin_blog_modal_close" data-close-html-modal aria-label="Đóng hộp dán HTML">&times;</button>
        </div>
        <div class="mayhen_admin_blog_html_body">
            <textarea id="mayhenBlogHtmlPasteInput" class="mayhen_admin_blog_html_textarea" placeholder="Dán mã HTML bài viết (hỗ trợ đầy đủ <h2>, <h3>, <figure>, <table>, .callout-note, .callout-tip, <blockquote>...)"></textarea>
        </div>
        <div class="mayhen_admin_blog_modal_footer">
            <div class="mayhen_admin_blog_modal_footer_info">Tự động giữ nguyên cấu trúc SEO, bảng biểu và thẻ hình ảnh</div>
            <div class="mayhen_admin_blog_modal_footer_actions">
                <button type="button" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_ghost" data-close-html-modal>Hủy</button>
                <button type="button" id="mayhenBlogHtmlInsertBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_gold">Chèn tại con trỏ</button>
                <button type="button" id="mayhenBlogHtmlReplaceBtn" class="mayhen_admin_blog_btn mayhen_admin_blog_btn_primary">Thay toàn bộ nội dung</button>
            </div>
        </div>
    </div>
</div>

{{-- Toast thông báo --}}
<div id="mayhenBlogToast" class="mayhen_admin_blog_toast" role="status" aria-live="polite"></div>
