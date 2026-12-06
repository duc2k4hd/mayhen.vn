@extends('admin.layouts.master')

@section('title', 'AI Đăng Bài Tự Động, Cộng Đồng & Reels')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/ai-chatbot.css') }}">
@endpush

@section('content')
<div class="mayhen_admin_page_header">
    <div class="mayhen_admin_page_header_left">
        <div class="mayhen_admin_ai_title_row">
            <h1 class="mayhen_admin_page_title">AI Đăng Bài Tự Động (/community &amp; /reels)</h1>
            @if ($settings['enabled'])
                <span class="mayhen_admin_ai_pill mayhen_admin_ai_pill_ok">
                    <span class="mayhen_admin_ai_dot"></span>Đang BẬT Cron tự động
                </span>
            @else
                <span class="mayhen_admin_ai_pill mayhen_admin_ai_pill_danger">
                    <span class="mayhen_admin_ai_dot"></span>Đang TẮT
                </span>
            @endif
        </div>
        <p class="mayhen_admin_page_subtitle">Tự động tìm tư liệu &amp; ảnh cưới công khai, viết lại bằng AI đã cài trong phần Huấn luyện AI (sạch 100%, không chèn link web ngoài) và đăng ngẫu nhiên khung giờ trong ngày. Có thể tắt bất kỳ lúc nào khi cộng đồng đã đông người dùng thật.</p>
    </div>
    <div class="mayhen_admin_page_actions">
        <a href="{{ route('admin.community.index') }}" class="mayhen_admin_btn mayhen_admin_btn_secondary">Quay lại Quản trị Cộng đồng</a>
        <a href="{{ route('admin.ai_chatbot.index', ['tab' => 'governance']) }}" class="mayhen_admin_btn mayhen_admin_btn_secondary">Cấu hình AI Huấn luyện</a>
    </div>
</div>

@if (session('success'))
    <div class="mayhen_admin_alert mayhen_admin_alert_success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mayhen_admin_alert mayhen_admin_alert_danger">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="mayhen_admin_alert mayhen_admin_alert_danger">{{ $errors->first() }}</div>
@endif

{{-- KPI & Trạng Thái Kết Nối AI Huấn Luyện --}}
<div class="mayhen_admin_kpi_grid">
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">AI Đang Kết Nối (Huấn luyện AI)</span>
        <strong class="mayhen_admin_kpi_value">{{ $settings['ai_connection']['draft_model'] ?: 'Chưa chọn model' }}</strong>
        <small>{{ $settings['ai_connection']['base_url'] ?: 'Chưa cấu hình máy chủ AI' }}</small>
    </div>
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">Lịch Hôm Nay ({{ now()->format('d/m') }})</span>
        <strong class="mayhen_admin_kpi_value">{{ $stats['today_published'] }} / {{ $stats['today_total'] }}</strong>
        <small>{{ $stats['today_pending'] }} khung giờ đang chờ đến lượt</small>
    </div>
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">Tổng Đã Đăng Tự Động</span>
        <strong class="mayhen_admin_kpi_value">{{ number_format($stats['all_published']) }}</strong>
        <small>Cộng đồng &amp; Reels</small>
    </div>
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">Nguồn Đã Khử Trùng</span>
        <strong class="mayhen_admin_kpi_value">{{ number_format($stats['sources_indexed']) }}</strong>
        <small>Không đăng lặp lại bài/ảnh cũ</small>
    </div>
</div>

{{-- Nút Thao Tác Nhanh & Kiểm Thử Ngay --}}
<div class="mayhen_admin_card">
    <div class="mayhen_admin_card_header">
        <div class="mayhen_admin_page_header_left">
            <h2 class="mayhen_admin_card_title">Điều Khiển &amp; Chạy Thử Ngay</h2>
            <p class="mayhen_admin_ai_card_desc">Cron hệ thống tự chạy lệnh <code>mayhen:community-auto-publish</code> mỗi 5 phút. Bạn có thể bấm chạy thử thủ công 1 bài ngay dưới đây để kiểm tra chất lượng viết lại của AI.</p>
        </div>
        <div class="mayhen_admin_inline_actions">
            <form method="POST" action="{{ route('admin.community.auto_publish.replan') }}">
                @csrf
                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_secondary">Tạo lại giờ ngẫu nhiên hôm nay</button>
            </form>
            <form method="POST" action="{{ route('admin.community.auto_publish.run_now') }}">
                @csrf
                <input type="hidden" name="channel" value="community">
                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Đăng thử 1 bài /community</button>
            </form>
            <form method="POST" action="{{ route('admin.community.auto_publish.run_now') }}">
                @csrf
                <input type="hidden" name="channel" value="reels">
                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Đăng thử 1 bài /reels</button>
            </form>
        </div>
    </div>
</div>

{{-- Form Cài Đặt Chính --}}
<div class="mayhen_admin_card">
    <div class="mayhen_admin_card_header">
        <div>
            <h2 class="mayhen_admin_card_title">Cấu Hình Lịch Ngẫu Nhiên &amp; Nguồn Bài AI</h2>
            <p class="mayhen_admin_ai_card_desc">Mọi bài viết sau khi AI viết lại đều đi qua bộ lọc chặn 100% đường link ngoài, tên miền, SĐT/email người lạ và tải ảnh về WebP cục bộ.</p>
        </div>
    </div>

    <div class="mayhen_admin_card_body">
        <form method="POST" action="{{ route('admin.community.auto_publish.update') }}" class="mayhen_admin_ai_settings_stack">
        @csrf

        <div class="mayhen_admin_ai_toggle_list">
            <label class="mayhen_admin_ai_toggle_row">
                <div>
                    <strong>Bật AI Đăng Bài Tự Động (Công tắc tổng)</strong>
                    <p>Bật trong giai đoạn đầu để tạo nguồn nội dung cưới hỏi đều đặn thu hút khách hàng; tắt 1 chạm khi cộng đồng đã có nhiều người dùng &amp; đối tác thật.</p>
                </div>
                <input type="checkbox" class="mayhen_admin_ai_switch" name="enabled" value="1" @checked($settings['enabled'])>
            </label>

            <label class="mayhen_admin_ai_toggle_row">
                <div>
                    <strong>Tự động đăng bài bảng tin Cộng Đồng (/community)</strong>
                    <p>AI viết bài kết nối bê tráp, cho thuê rạp cưới, bát đũa, trang trí gia tiên, chụp ảnh &amp; dịch vụ cưới hỏi theo 34 tỉnh/thành mới.</p>
                </div>
                <input type="checkbox" class="mayhen_admin_ai_switch" name="community_enabled" value="1" @checked($settings['community_enabled'])>
            </label>

            <label class="mayhen_admin_ai_toggle_row">
                <div>
                    <strong>Tự động đăng bộ ảnh cưới lên Reels (/reels)</strong>
                    <p>AI biên tập tiêu đề, mô tả cảm xúc và tự ghép bộ ảnh cưới sạch cục bộ (WebP) đăng đều đặn lên trang Reels.</p>
                </div>
                <input type="checkbox" class="mayhen_admin_ai_switch" name="reels_enabled" value="1" @checked($settings['reels_enabled'])>
            </label>
        </div>

        <div class="mayhen_admin_ai_form_grid">
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apCommunityPerDay">Số bài /community mỗi ngày (mặc định 3)</label>
                <input type="number" id="apCommunityPerDay" name="community_posts_per_day" min="0" max="10" value="{{ old('community_posts_per_day', $settings['community_posts_per_day']) }}" class="mayhen_admin_input" required>
            </div>
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apReelsPerDay">Số bài /reels mỗi ngày (mặc định 3)</label>
                <input type="number" id="apReelsPerDay" name="reels_per_day" min="0" max="10" value="{{ old('reels_per_day', $settings['reels_per_day']) }}" class="mayhen_admin_input" required>
            </div>
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apStartHour">Khung giờ bắt đầu trong ngày (giờ)</label>
                <input type="number" id="apStartHour" name="window_start_hour" min="5" max="21" value="{{ old('window_start_hour', $settings['window_start_hour']) }}" class="mayhen_admin_input" required>
            </div>
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apEndHour">Khung giờ kết thúc trong ngày (giờ)</label>
                <input type="number" id="apEndHour" name="window_end_hour" min="7" max="23" value="{{ old('window_end_hour', $settings['window_end_hour']) }}" class="mayhen_admin_input" required>
            </div>
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apMinGap">Khoảng cách tối thiểu giữa 2 bài (phút)</label>
                <input type="number" id="apMinGap" name="min_gap_minutes" min="30" max="360" value="{{ old('min_gap_minutes', $settings['min_gap_minutes']) }}" class="mayhen_admin_input" required>
            </div>
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apSourceMode">Chế độ lấy nguồn bài &amp; ảnh</label>
                <select id="apSourceMode" name="source_mode" class="mayhen_admin_select">
                    <option value="hybrid" @selected($settings['source_mode'] === 'hybrid')>Kết hợp thông minh (Facebook Graph + Tìm kiếm công khai + AI biên tập)</option>
                    <option value="facebook_and_web" @selected($settings['source_mode'] === 'facebook_and_web')>Ưu tiên Facebook Graph API &amp; Tìm kiếm công khai</option>
                    <option value="ai_editorial_only" @selected($settings['source_mode'] === 'ai_editorial_only')>Chỉ AI tự biên tập theo từ khóa &amp; kho ảnh cục bộ</option>
                </select>
            </div>
        </div>

        <div class="mayhen_admin_ai_form_grid">
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apFbPages">Danh sách Facebook Page ID công khai (tùy chọn, mỗi dòng 1 Page ID)</label>
                <textarea id="apFbPages" name="facebook_page_ids" rows="4" class="mayhen_admin_input" placeholder="Ví dụ:&#10;100083456789012&#10;cuoihoidepvietnam">{{ old('facebook_page_ids', $settings['facebook_page_ids_raw']) }}</textarea>
            </div>
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apFbToken">Facebook Graph Access Token (tùy chọn — mã hóa an toàn trong DB)</label>
                <input type="password" id="apFbToken" name="facebook_access_token" autocomplete="off" class="mayhen_admin_input" placeholder="{{ $settings['has_facebook_token'] ? '•••••••• (Đang lưu token — nhập mới nếu muốn thay)' : 'Để trống nếu dùng tìm kiếm công khai tự động' }}">
                @if ($settings['has_facebook_token'])
                    <label class="mayhen_admin_checkbox_inline">
                        <input type="checkbox" name="clear_facebook_token" value="1">
                        <span>Xóa Facebook Access Token đang lưu</span>
                    </label>
                @endif
            </div>
        </div>

        <div class="mayhen_admin_ai_form_grid">
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apCommunityKw">Từ khóa tìm nguồn bài /community (mỗi dòng 1 từ khóa)</label>
                <textarea id="apCommunityKw" name="search_keywords" rows="5" class="mayhen_admin_input">{{ old('search_keywords', $settings['search_keywords_raw']) }}</textarea>
            </div>
            <div class="mayhen_admin_form_group">
                <label class="mayhen_admin_label" for="apReelsKw">Từ khóa tìm nguồn ảnh /reels (mỗi dòng 1 từ khóa)</label>
                <textarea id="apReelsKw" name="reels_keywords" rows="5" class="mayhen_admin_input">{{ old('reels_keywords', $settings['reels_keywords_raw']) }}</textarea>
            </div>
        </div>

        <div class="mayhen_admin_inline_actions">
            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Lưu cài đặt AI Đăng Tự Động</button>
        </div>
        </form>
    </div>
</div>

{{-- Bảng Lịch Ngẫu Nhiên Hôm Nay & Nhật Ký Gần Đây --}}
<div class="mayhen_admin_card">
    <div class="mayhen_admin_card_header">
        <h2 class="mayhen_admin_card_title">Lịch Khung Giờ Ngẫu Nhiên &amp; Nhật Ký Đăng Gần Đây</h2>
    </div>
    <div class="mayhen_admin_table_wrap">
        <table class="mayhen_admin_table">
            <thead>
                <tr>
                    <th>Thời điểm dự kiến</th>
                    <th>Kênh</th>
                    <th>Trạng thái</th>
                    <th>Bài đã đăng</th>
                    <th>Nguồn &amp; Mô hình AI</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentSchedules as $sc)
                    <tr>
                        <td>
                            <strong>{{ $sc->scheduled_at?->format('H:i d/m/Y') }}</strong>
                            <div><small>Slot #{{ $sc->slot_index }}</small></div>
                        </td>
                        <td>
                            <span class="mayhen_admin_badge {{ $sc->target_channel === 'reels' ? 'mayhen_admin_badge_info' : 'mayhen_admin_badge_secondary' }}">
                                {{ $sc->target_channel === 'reels' ? '/reels' : '/community' }}
                            </span>
                        </td>
                        <td>
                            @if ($sc->status === 'published')
                                <span class="mayhen_admin_badge mayhen_admin_badge_success">Đã đăng</span>
                            @elseif ($sc->status === 'pending')
                                <span class="mayhen_admin_badge mayhen_admin_badge_warning">Chờ đến giờ</span>
                            @elseif ($sc->status === 'running')
                                <span class="mayhen_admin_badge mayhen_admin_badge_info">Đang xử lý</span>
                            @else
                                <span class="mayhen_admin_badge mayhen_admin_badge_danger">Lỗi</span>
                            @endif
                            @if ($sc->error_message)
                                <div><small class="mayhen_admin_text_danger">{{ $sc->error_message }}</small></div>
                            @endif
                        </td>
                        <td>
                            @if ($sc->publishedPost)
                                <a href="{{ route('community.show', $sc->publishedPost->slug) }}" target="_blank" rel="noopener">{{ $sc->publishedPost->title }}</a>
                            @elseif ($sc->publishedReel)
                                <a href="{{ route('reels.show', $sc->publishedReel->slug) }}" target="_blank" rel="noopener">{{ $sc->publishedReel->title }}</a>
                            @else
                                <small>Chưa xuất bản</small>
                            @endif
                        </td>
                        <td>
                            <div><small>Nguồn: {{ $sc->source_type ?: 'Chờ lấy' }}</small></div>
                            @if ($sc->ai_model)
                                <div><small>AI: {{ $sc->ai_model }} ({{ $sc->prompt_tokens + $sc->completion_tokens }} tok)</small></div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">Chưa có lịch đăng nào. Hãy bật công tắc và lưu cài đặt (hoặc bấm "Tạo lại giờ ngẫu nhiên hôm nay").</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
