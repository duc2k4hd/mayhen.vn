@extends('client.pages.account.layout')

@php
    $pageTitle = 'Quét Thiệp Giấy Cưới Bằng AI';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/paper_scan.css') }}">
@endpush

@section('account_breadcrumb', 'Quét Thiệp Giấy AI')

@section('account_content')
    <div class="mayhen_paperscan_header">
        <div class="mayhen_paperscan_eyebrow">
            <span>Trợ Lý Số Hóa Thiệp Giấy</span>
        </div>
        <h2 class="mayhen_paperscan_title">
            Trích Xuất Thông Tin Từ Ảnh Thiệp Cưới Giấy
        </h2>
        <p class="mayhen_paperscan_desc">
            Bạn đã in thiệp cưới truyền thống hoặc nhận được bản thiết kế từ xưởng in? Hãy tải lên ảnh chụp thiệp giấy, AI của {{ \App\Models\PlatformSetting::getBrandName() }} sẽ tự động bóc tách tên cô dâu chú rể, cha mẹ hai bên, ngày giờ, địa điểm tổ chức để điền tự động vào thiệp cưới online sau bước rà soát thủ công.
        </p>
    </div>

    @if(session('success'))
        <div class="mayhen_paperscan_alert mayhen_paperscan_alert--success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mayhen_paperscan_alert mayhen_paperscan_alert--error">
            <strong>Không thể xử lý ảnh:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mayhen_paperscan_body">
        <form action="{{ route('account.paper_scan.store', $invitation->id) }}" method="POST" enctype="multipart/form-data">
            @csrf

            <label for="mayhen_scan_file_input" id="mayhen_scan_dropzone" class="mayhen_paperscan_dropzone">
                <input
                    type="file"
                    id="mayhen_scan_file_input"
                    name="image"
                    accept="image/jpeg,image/png,image/webp,image/jpg"
                    hidden
                    required
                >
                <div class="mayhen_paperscan_icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                    </svg>
                </div>
                <h3 class="mayhen_paperscan_drop_title">Chụp Hoặc Chọn Tệp Ảnh Thiệp Cưới Của Bạn</h3>
                <p class="mayhen_paperscan_drop_hint">
                    Hỗ trợ định dạng JPG, PNG, WebP (Tối đa 10MB). Hãy chụp rõ nét chữ để AI nhận diện chuẩn xác nhất.
                </p>
                <span class="mayhen_account_btn mayhen_account_btn_gold mayhen_paperscan_pick_btn">
                    Chọn Ảnh Từ Thiết Bị
                </span>

                <div id="mayhen_scan_preview_box" class="mayhen_paperscan_preview_box">
                    <img id="mayhen_scan_preview_img" src="" alt="Xem trước thiệp giấy" class="mayhen_paperscan_preview_img">
                </div>
            </label>

            <div class="mayhen_paperscan_actions">
                <button
                    type="submit"
                    id="mayhen_scan_submit_btn"
                    class="mayhen_account_btn mayhen_account_btn_primary mayhen_paperscan_submit_btn"
                    disabled
                >
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                    <span>Bắt Đầu Quét &amp; Bóc Tách Dữ Liệu AI</span>
                </button>
            </div>
        </form>

        @if($recentScans->isNotEmpty())
            <div class="mayhen_paperscan_history">
                <h4 class="mayhen_paperscan_history_title">
                    Lịch Sử Quét Thiệp Gần Đây
                </h4>
                <div class="mayhen_paperscan_history_list">
                    @foreach($recentScans as $recent)
                        <div class="mayhen_paperscan_history_item">
                            <div class="mayhen_paperscan_history_meta">
                                <img src="{{ $recent->image_url }}" alt="Ảnh thiệp đã quét" class="mayhen_paperscan_history_thumb">
                                <div>
                                    <div class="mayhen_paperscan_history_score">
                                        Độ tin cậy: <span>{{ $recent->confidence_score }}%</span>
                                    </div>
                                    <div class="mayhen_paperscan_history_date">
                                        {{ $recent->created_at->format('d/m/Y H:i') }} • Trạng thái: <strong>{{ $recent->status_label }}</strong>
                                    </div>
                                </div>
                            </div>
                            <a href="{{ route('account.paper_scan.review', [$invitation->id, $recent->id]) }}" class="mayhen_account_btn mayhen_account_btn_outline mayhen_account_btn_sm">
                                Xem &amp; Rà Soát
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/paper_scan.js') }}"></script>
@endpush

