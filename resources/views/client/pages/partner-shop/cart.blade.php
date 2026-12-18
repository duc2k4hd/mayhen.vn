@extends('client.layouts.partner-storefront')

@section('title', 'Giỏ hàng gian hàng đối tác')
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ url()->previous() }}" class="mayhen_pshop_icon_btn">←</a>
                <h1 class="mayhen_pshop_shop_name">Giỏ hàng ({{ $cartCount }})</h1>
            </div>
            @auth
                <a href="{{ route('account.partner_shop_orders') }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Đơn đã đặt</a>
            @endauth
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        @if($hasAnyUnavailable)
            <div class="mayhen_pshop_notice is-error">
                Một số sản phẩm trong giỏ hiện không thể đặt mua (gian hàng hết hạn, tạm ẩn hoặc hết tồn kho). Bạn có thể xóa các dòng đó và tiếp tục đặt mua hàng hợp lệ từ gian hàng khác.
            </div>
        @endif

        @forelse($groups as $group)
            <section class="mayhen_pshop_section">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
                    <h2 class="mayhen_pshop_section_title" style="margin: 0;">
                        Gian hàng: {{ $group['shop_name'] }}
                    </h2>
                    @if(!$group['shop_public'])
                        <span class="mayhen_pshop_status_tag is-err">Hiện không thể đặt mua</span>
                    @endif
                </div>

                <div class="mayhen_pshop_row_list">
                    @foreach($group['lines'] as $line)
                        <div class="mayhen_pshop_row" style="{{ $line['unavailable'] ? 'opacity: 0.72;' : '' }}">
                            <div style="flex: 1; min-width: 180px;">
                                <div style="font-size: 14px; font-weight: 600;">{{ $line['product_name'] }}</div>
                                @if($line['variant_label'])
                                    <div style="font-size: 12px; color: var(--pshop-muted);">Phân loại: {{ $line['variant_label'] }}</div>
                                @endif
                                @if($line['unavailable'])
                                    <div class="mayhen_pshop_error">{{ $line['unavailable_reason'] }}</div>
                                @else
                                    <div style="font-size: 13.5px; color: var(--pshop-accent); font-weight: 700; margin-top: 4px;">
                                        {{ number_format($line['unit_price_vnd'], 0, ',', '.') }} đ × {{ $line['quantity'] }} = {{ number_format($line['line_total_vnd'], 0, ',', '.') }} đ
                                    </div>
                                @endif
                            </div>

                            <div style="display: flex; align-items: center; gap: 6px;">
                                @if(!$line['unavailable'])
                                    <form action="{{ route('partner_shops.cart.update') }}" method="POST" style="display: inline-flex; gap: 4px; align-items: center;">
                                        @csrf
                                        <input type="hidden" name="line_key" value="{{ $line['line_key'] }}">
                                        <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="1" max="99" class="mayhen_pshop_input" style="width: 68px; min-height: 36px; padding: 4px 8px;">
                                        <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Lưu</button>
                                    </form>
                                @endif
                                <form action="{{ route('partner_shops.cart.remove') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="line_key" value="{{ $line['line_key'] }}">
                                    <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm mayhen_pshop_btn_danger">Xóa</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($group['can_checkout'])
                    <form action="{{ route('partner_shops.cart.checkout') }}" method="POST" style="margin-top: 14px;" data-pshop-single-submit>
                        @csrf
                        <input type="hidden" name="shop_id" value="{{ $group['shop_id'] }}">
                        <div style="font-size: 14px; font-weight: 700; margin-bottom: 10px;">
                            Tạm tính gian hàng này: <span style="color: var(--pshop-accent);">{{ number_format($group['available_subtotal_vnd'], 0, ',', '.') }} đ</span>
                        </div>
                        <div class="mayhen_pshop_form_grid mayhen_pshop_form_grid_2">
                            <div>
                                <label class="mayhen_pshop_label">Họ tên người nhận *</label>
                                <input type="text" name="buyer_name" required value="{{ old('buyer_name', auth()->user()?->name) }}" class="mayhen_pshop_input">
                            </div>
                            <div>
                                <label class="mayhen_pshop_label">Số điện thoại *</label>
                                <input type="text" name="buyer_phone" required value="{{ old('buyer_phone', auth()->user()?->phone) }}" class="mayhen_pshop_input">
                            </div>
                            <div>
                                <label class="mayhen_pshop_label">Email (tùy chọn)</label>
                                <input type="email" name="buyer_email" value="{{ old('buyer_email', auth()->user()?->email) }}" class="mayhen_pshop_input">
                            </div>
                            <div>
                                <label class="mayhen_pshop_label">Hình thức thanh toán</label>
                                <select name="payment_method" class="mayhen_pshop_select">
                                    <option value="cod">Thanh toán khi nhận hàng (COD)</option>
                                    <option value="bank_transfer">Chuyển khoản trực tiếp cho người bán sau xác nhận</option>
                                </select>
                            </div>
                            <div style="grid-column: 1 / -1;">
                                <label class="mayhen_pshop_label">Địa chỉ giao hàng *</label>
                                <input type="text" name="shipping_address" required value="{{ old('shipping_address') }}" class="mayhen_pshop_input" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành">
                            </div>
                            <div style="grid-column: 1 / -1;">
                                <label class="mayhen_pshop_label">Ghi chú cho gian hàng</label>
                                <input type="text" name="buyer_note" value="{{ old('buyer_note') }}" class="mayhen_pshop_input" placeholder="Thời gian nhận hàng, yêu cầu đóng gói...">
                            </div>
                        </div>
                        <div style="margin-top: 12px;">
                            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary">
                                Gửi đơn đặt hàng cho {{ $group['shop_name'] }} ({{ number_format($group['available_subtotal_vnd'], 0, ',', '.') }} đ)
                            </button>
                            <span class="mayhen_pshop_help">Đơn hàng sẽ được gửi tới người bán xác nhận, không trừ tiền tự động trên sàn.</span>
                        </div>
                    </form>
                @endif
            </section>
        @empty
            <div style="padding: 48px 0; text-align: center; color: var(--pshop-muted);">
                Giỏ hàng của bạn đang trống.
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
