@extends('client.layouts.partner-storefront')

@section('title', 'Giỏ hàng'.(isset($shop) && $shop ? ' — '.$shop->name : ''))
@section('robots', 'noindex, nofollow')

@section('content')
@php
    $updateUrl = isset($shop) && $shop ? route('partner_shops.shop_cart.update', $shop->slug) : route('partner_shops.cart.update');
    $removeUrl = isset($shop) && $shop ? route('partner_shops.shop_cart.remove', $shop->slug) : route('partner_shops.cart.remove');
    $checkoutUrl = isset($shop) && $shop ? route('partner_shops.shop_cart.checkout', $shop->slug) : route('partner_shops.cart.checkout');
@endphp

<div class="mayhen_sf_wrap" style="padding-top:16px;padding-bottom:28px;">
    @if(isset($shop) && $shop)
        <nav class="mayhen_sf_breadcrumb" aria-label="Đường dẫn" style="padding-top:0;margin-bottom:10px;">
            <a href="{{ route('partner_shops.show', $shop->slug) }}">{{ $shop->name }}</a>
            <span>/</span>
            <span style="color:var(--tm-ink);font-weight:600;">Giỏ hàng ({{ $cartCount }})</span>
        </nav>
    @endif

    @if(session('success'))
        <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
    @endif

    @if(empty($groups))
        <section class="mayhen_tm_block" style="text-align:center;padding:48px 18px;">
            <div style="width:60px;height:60px;margin:0 auto 14px;border-radius:50%;background:var(--tm-surface);border:1px solid var(--tm-line);display:flex;align-items:center;justify-content:center;color:var(--tm-primary);">
                <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="1.8" fill="none"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            </div>
            <h1 style="margin:0 0 6px;font-size:19px;font-weight:800;">Giỏ hàng của bạn đang trống</h1>
            <p style="margin:0 0 18px;font-size:13.5px;color:var(--tm-muted);">Hãy chọn sản phẩm yêu thích và thêm vào giỏ để đặt hàng nhanh chóng.</p>
            <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                @if(isset($shop) && $shop)
                    <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_tm_buy_btn" style="width:auto;padding:0 22px;height:40px;">Tiếp tục mua sắm tại {{ $shop->name }}</a>
                @endif
                @auth
                    <a href="{{ route('account.partner_shop_orders') }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm" style="height:40px;">Xem đơn đã đặt</a>
                @endauth
            </div>
        </section>
    @else
        @foreach($groups as $group)
            <section class="mayhen_tm_block">
                <div class="mayhen_tm_block_head">
                    <h1 class="mayhen_tm_block_title">
                        Giỏ hàng · {{ $group['shop_name'] }}
                        @if(empty($group['shop_public']))
                            <span style="color:#B42318;font-size:12px;">(Hiện không thể đặt mua)</span>
                        @endif
                    </h1>
                    @if(!empty($group['shop_slug']) && !empty($group['shop_public']))
                        <a href="{{ route('partner_shops.show', $group['shop_slug']) }}" style="font-size:13px;font-weight:600;color:var(--tm-primary);text-decoration:none;">← Tiếp tục chọn hàng</a>
                    @endif
                </div>

                <div class="mayhen_tm_pd_two_col" style="margin-bottom:0;">
                    {{-- Cột trái: Danh sách sản phẩm trong giỏ --}}
                    <div>
                        @foreach($group['lines'] as $line)
                            <div class="mayhen_pshop_cart_row">
                                <div style="display:flex;gap:12px;flex:1;min-width:210px;">
                                    @if(!empty($line['thumbnail_url']))
                                        <img src="{{ $line['thumbnail_url'] }}" alt="{{ $line['product_name'] }}" style="width:72px;height:72px;object-fit:cover;border-radius:6px;border:1px solid var(--tm-line);flex-shrink:0;">
                                    @endif
                                    <div style="min-width:0;">
                                        <div style="font-weight:700;font-size:14px;">{{ $line['product_name'] }}</div>
                                        @if(!empty($line['variant_label']))
                                            <div style="font-size:12.5px;color:var(--tm-muted);">Phân loại: {{ $line['variant_label'] }}</div>
                                        @endif
                                        @if(!empty($line['unavailable']))
                                            <div style="font-size:12.5px;color:#B42318;font-weight:700;margin-top:4px;">
                                                Hiện không thể đặt mua ({{ $line['unavailable_reason'] ?? 'Gian hàng tạm ngừng' }})
                                            </div>
                                        @else
                                            <div class="mayhen_tm_price" style="font-size:14.5px;margin-top:4px;">
                                                {{ number_format($line['unit_price_vnd'], 0, ',', '.') }}đ
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div style="display:flex;align-items:center;gap:6px;">
                                    @if(empty($line['unavailable']))
                                        <form action="{{ $updateUrl }}" method="POST" style="display:flex;align-items:center;gap:6px;">
                                            @csrf
                                            <input type="hidden" name="line_key" value="{{ $line['line_key'] }}">
                                            <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="1" max="99" class="mayhen_pshop_input" style="width:68px;min-height:34px;">
                                            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Cập nhật</button>
                                        </form>
                                    @endif
                                    <form action="{{ $removeUrl }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="line_key" value="{{ $line['line_key'] }}">
                                        <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm mayhen_pshop_btn_danger">Xóa</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Cột phải: Tóm tắt đơn hàng & Form đặt hàng --}}
                    <div style="background:var(--tm-surface);border:1px solid var(--tm-line);border-radius:8px;padding:16px;">
                        <div style="display:flex;justify-content:space-between;align-items:baseline;padding-bottom:12px;border-bottom:1px solid var(--tm-line);margin-bottom:12px;">
                            <span style="font-weight:700;">Tạm tính đơn hàng</span>
                            <span class="mayhen_tm_price" style="font-size:20px;">{{ number_format($group['available_subtotal_vnd'], 0, ',', '.') }}đ</span>
                        </div>

                        @if(!empty($group['can_checkout']))
                            <form action="{{ $checkoutUrl }}" method="POST" style="display:grid;gap:10px;" data-pshop-single-submit>
                                @csrf
                                <input type="hidden" name="shop_id" value="{{ $group['shop_id'] }}">
                                <div>
                                    <label class="mayhen_pshop_label">Họ và tên người nhận *</label>
                                    <input type="text" name="buyer_name" value="{{ old('buyer_name', auth()->user()?->name) }}" required class="mayhen_pshop_input" style="width:100%;">
                                </div>
                                <div>
                                    <label class="mayhen_pshop_label">Số điện thoại *</label>
                                    <input type="text" name="buyer_phone" value="{{ old('buyer_phone', auth()->user()?->phone) }}" required class="mayhen_pshop_input" style="width:100%;">
                                </div>
                                <div>
                                    <label class="mayhen_pshop_label">Email (tùy chọn)</label>
                                    <input type="email" name="buyer_email" value="{{ old('buyer_email', auth()->user()?->email) }}" class="mayhen_pshop_input" style="width:100%;">
                                </div>
                                <div>
                                    <label class="mayhen_pshop_label">Địa chỉ giao hàng *</label>
                                    <input type="text" name="shipping_address" value="{{ old('shipping_address') }}" required class="mayhen_pshop_input" style="width:100%;" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/TP">
                                </div>
                                <div>
                                    <label class="mayhen_pshop_label">Ghi chú cho gian hàng</label>
                                    <input type="text" name="buyer_note" value="{{ old('buyer_note') }}" class="mayhen_pshop_input" style="width:100%;">
                                </div>
                                <div>
                                    <label class="mayhen_pshop_label">Phương thức thanh toán</label>
                                    <select name="payment_method" class="mayhen_pshop_select" style="width:100%;">
                                        <option value="cod">Thanh toán khi nhận hàng (COD)</option>
                                        <option value="bank_transfer">Chuyển khoản trực tiếp với gian hàng</option>
                                    </select>
                                </div>
                                <button type="submit" class="mayhen_tm_buy_btn" style="height:44px;font-size:14px;margin-top:4px;">
                                    Gửi đơn đặt hàng · {{ number_format($group['available_subtotal_vnd'], 0, ',', '.') }}đ
                                </button>
                            </form>
                        @else
                            <p style="font-size:13px;color:#B42318;margin:0;">Các sản phẩm trong nhóm này hiện không thể đặt mua. Bạn có thể xóa khỏi giỏ hàng.</p>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    @endif
</div>
@endsection
