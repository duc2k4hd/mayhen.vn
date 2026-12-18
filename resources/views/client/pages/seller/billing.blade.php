@extends('client.layouts.master')

@section('title', 'Thanh toán & Gia hạn gian hàng — '.$shop->name)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ route('seller.dashboard') }}" class="mayhen_pshop_icon_btn">←</a>
                <h1 class="mayhen_pshop_shop_name">Thanh toán & Gia hạn quyền bán</h1>
            </div>
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Thông tin kỳ thanh toán</h2>
            <div class="mayhen_pshop_row_list">
                <div class="mayhen_pshop_row">
                    <span>Trạng thái gian hàng hiện tại</span>
                    <strong class="mayhen_pshop_status_tag {{ $status['is_public'] ? 'is-ok' : 'is-err' }}">{{ $status['label'] }}</strong>
                </div>
                <div class="mayhen_pshop_row">
                    <span>Phí duy trì mỗi kỳ (1 tháng dương lịch)</span>
                    <strong style="color: var(--pshop-accent); font-size: 16px;">{{ number_format($monthlyFeeVnd, 0, ',', '.') }} đ</strong>
                </div>
                <div class="mayhen_pshop_row">
                    <span>Hạn hiện tại</span>
                    <strong>{{ $status['expires_at_vn'] }}</strong>
                </div>
                <div class="mayhen_pshop_row">
                    <span>Hạn mới dự kiến nếu thanh toán ngay</span>
                    <strong>{{ $expectedEndsAtVn }}</strong>
                </div>
            </div>

            <div class="mayhen_pshop_notice" style="margin-top: 12px;">
                <strong>Quy tắc tính kỳ:</strong> Kỳ 1 tháng dương lịch tính từ thời điểm thanh toán thành công (giờ Việt Nam). Phần thời gian còn lại của 7 ngày đầu hoặc kỳ cũ sẽ không được cộng dồn.
                @if($shop->is_locked)
                    <div style="color: var(--pshop-danger); margin-top: 6px;"><strong>Lưu ý:</strong> Gian hàng đang bị quản trị viên khóa ({{ $shop->locked_reason }}). Thanh toán vẫn được ghi nhận kỳ mới nhưng không tự động mở khóa.</div>
                @endif
            </div>

            @if($activePending)
                <div class="mayhen_pshop_section" style="border-bottom: none; padding-bottom: 4px;">
                    <h3 class="mayhen_pshop_section_title">Yêu cầu đang chờ chuyển khoản: #{{ $activePending->request_code }}</h3>
                    @if($bankConfig['configured'])
                        <div style="display: flex; gap: 20px; flex-wrap: wrap; align-items: flex-start;">
                            @if($qrUrl)
                                <img src="{{ $qrUrl }}" alt="Mã QR thanh toán {{ $activePending->request_code }}" style="width: 180px; height: 180px; border: 1px solid var(--pshop-line); border-radius: 6px;">
                            @endif
                            <div style="font-size: 13.5px; line-height: 1.75; flex: 1; min-width: 220px;">
                                <div>Ngân hàng: <strong>{{ $bankConfig['bank_name'] }}</strong></div>
                                <div>Số tài khoản: <strong>{{ $bankConfig['account_number'] }}</strong></div>
                                <div>Chủ tài khoản: <strong>{{ $bankConfig['account_name'] }}</strong></div>
                                <div>Số tiền chính xác: <strong style="color: var(--pshop-accent);">{{ number_format($activePending->amount_vnd, 0, ',', '.') }} đ</strong></div>
                                <div>Nội dung chuyển khoản (bắt buộc đúng): <strong style="font-family: monospace; font-size: 15px;">{{ $activePending->request_code }}</strong></div>
                                <div style="margin-top: 10px;">
                                    <form action="{{ route('seller.billing.cancel', $activePending->id) }}" method="POST" onsubmit="return confirm('Hủy yêu cầu chờ thanh toán này?');">
                                        @csrf
                                        <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm mayhen_pshop_btn_danger">Hủy yêu cầu chờ</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="mayhen_pshop_notice is-error">
                            Hệ thống chưa cấu hình đủ thông tin tài khoản nhận tiền ({{ implode(', ', $bankConfig['missing_fields']) }}). Vui lòng liên hệ quản trị viên để cấu hình tại Cài đặt Ngân hàng & VietQR.
                        </div>
                    @endif
                </div>
            @else
                <form action="{{ route('seller.billing.checkout') }}" method="POST" style="margin-top: 14px;" data-pshop-single-submit>
                    @csrf
                    @if($needsEarlyConfirm)
                        <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 13.5px; cursor: pointer; margin-bottom: 12px; color: var(--pshop-warn);">
                            <input type="checkbox" name="early_renewal_confirmed" value="1" required style="margin-top: 3px; width: 18px; height: 18px;">
                            <span>Tôi xác nhận gia hạn sớm: hạn cũ (<strong>{{ $status['expires_at_vn'] }}</strong>) sẽ được tính lại theo hạn mới (dự kiến <strong>{{ $expectedEndsAtVn }}</strong>) từ lúc thanh toán thành công và không cộng dồn phần thời gian còn lại.</span>
                        </label>
                    @endif
                    <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary">
                        Thanh toán 299.000 đ (Gia hạn 1 tháng)
                    </button>
                </form>
            @endif
        </section>

        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Lịch sử giao dịch phí gian hàng</h2>
            <div class="mayhen_pshop_row_list">
                @forelse($payments as $pay)
                    <div class="mayhen_pshop_row">
                        <div>
                            <strong style="font-family: monospace;">{{ $pay->request_code }}</strong> · {{ number_format($pay->amount_vnd, 0, ',', '.') }} đ
                            <div style="font-size: 12px; color: var(--pshop-muted); margin-top: 2px;">
                                Tạo lúc: {{ $pay->created_at?->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
                                @if($pay->period)
                                    · Hiệu lực: {{ $pay->period->starts_at?->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} → {{ $pay->period->ends_at?->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
                                @endif
                            </div>
                        </div>
                        <span class="mayhen_pshop_status_tag {{ $pay->status === 'paid' ? 'is-ok' : ($pay->status === 'pending' ? 'is-warn' : 'is-err') }}">
                            {{ $pay->statusLabel() }}
                        </span>
                    </div>
                @empty
                    <div style="padding: 20px 0; color: var(--pshop-muted); font-size: 13.5px;">Chưa có giao dịch thanh toán nào.</div>
                @endforelse
            </div>
            @if($payments->hasPages())
                <div style="padding-top: 12px;">{{ $payments->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
