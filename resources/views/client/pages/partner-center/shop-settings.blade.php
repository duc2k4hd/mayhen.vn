@extends('client.layouts.partner-center')
@section('title', 'Giao diện & Cài đặt gian hàng — '.$shop->name)
@section('breadcrumb', 'Giao diện & Cài đặt')

@section('content')
@php
    $socials = is_array($shop->social_links_json) ? $shop->social_links_json : [];
    $selectedTheme = old('theme_key', $shop->theme_key ?? \App\Services\PartnerShop\PartnerShopThemeRegistry::DEFAULT_THEME);
@endphp
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Chọn Mẫu Giao Diện & Cài Đặt Gian Hàng</h1>
        <p class="mayhen_pc_sub">
            @if(($freeThemeSwitchLeft ?? 0) > 0)
                Bạn còn <strong>{{ $freeThemeSwitchLeft }} lượt chuyển mẫu miễn phí</strong>. Từ lần chuyển thứ 2 trở đi, phí chuyển mẫu là <strong>50.000đ/lần</strong> (tự động chuyển ngay khi thanh toán thành công).
            @else
                Bạn đã dùng hết 1 lượt đổi mẫu miễn phí. Chuyển sang mẫu khác có phí <strong>50.000đ/lần</strong> — hệ thống tự động đổi giao diện ngay sau khi thanh toán thành công.
            @endif
        </p>
    </div>
</div>

@if(!empty($pendingThemePayment))
    @php $targetThemeInfo = \App\Services\PartnerShop\PartnerShopThemeRegistry::get($pendingThemePayment->target_theme_key); @endphp
    <section class="mayhen_pc_section" style="padding-top:0;margin-bottom:16px;">
        <div class="mayhen_pc_alert is-warn" style="margin-bottom:12px;">
            <span><strong>Đang chờ thanh toán 50.000đ để chuyển sang {{ $targetThemeInfo['name'] }}</strong> (Mã: <code>{{ $pendingThemePayment->request_code }}</code>)</span>
        </div>
        <div style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start;">
            @if(!empty($pendingThemeQrUrl))
                <img src="{{ $pendingThemeQrUrl }}" alt="QR 50.000đ {{ $pendingThemePayment->request_code }}" style="width:180px;height:180px;border:1px solid var(--pc-line);border-radius:6px;">
            @endif
            <div style="flex:1;min-width:220px;font-size:13.5px;display:grid;gap:4px;">
                <div><strong>Số tiền chính xác:</strong> 50.000 VNĐ</div>
                <div><strong>Nội dung chuyển khoản:</strong> <code>{{ $pendingThemePayment->request_code }}</code></div>
                @if(!empty($bankConfig['configured']))
                    <div><strong>Ngân hàng:</strong> {{ $bankConfig['bank_name'] }} · STK: <strong>{{ $bankConfig['account_number'] }}</strong> ({{ $bankConfig['account_name'] }})</div>
                @endif
                <div style="color:var(--pc-muted);font-size:12.5px;">Ngay khi ngân hàng báo nhận đủ 50.000đ, giao diện gian hàng sẽ tự động chuyển sang <strong>{{ $targetThemeInfo['name'] }}</strong>.</div>
                <div class="mayhen_pc_actions" style="margin-top:8px;">
                    <button type="button" class="mayhen_pc_btn mayhen_pc_btn_sm" data-pc-copy="{{ $pendingThemePayment->request_code }}">Sao chép mã</button>
                    <form action="{{ route('partner_center.billing.cancel', $pendingThemePayment->id) }}" method="POST">@csrf<button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Hủy yêu cầu chuyển mẫu</button></form>
                </div>
            </div>
        </div>
    </section>
@endif

<form action="{{ route('partner_center.shop.settings.update') }}" method="POST" class="mayhen_pc_form_grid" data-pc-single-submit>
    @csrf

    {{-- Bộ chọn 12 mẫu giao diện trực quan --}}
    <section class="mayhen_pc_section" style="padding-top:0;">
        <h2 class="mayhen_pc_section_title">Kho 12 Mẫu Giao Diện Website Gian Hàng</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:14px;">
            @foreach($themes as $t)
                @php $isChecked = $selectedTheme === $t['key']; @endphp
                <label style="display:flex;flex-direction:column;border:{{ $isChecked ? '2px solid '.$t['primary'] : '1px solid var(--pc-line-strong)' }};border-radius:8px;overflow:hidden;cursor:pointer;background:#FFFFFF;">
                    {{-- Wireframe mô phỏng mini bố cục & màu thật của mẫu --}}
                    <div style="background:{{ $t['surface'] }};padding:10px;border-bottom:1px solid var(--pc-line);">
                        <div style="height:18px;border-radius:4px;background:{{ $t['primary'] }};display:flex;align-items:center;justify-content:space-between;padding:0 6px;margin-bottom:6px;">
                            <span style="width:26px;height:6px;border-radius:2px;background:{{ $t['header_text'] }};opacity:0.9;"></span>
                            <span style="width:52px;height:8px;border-radius:2px;background:#FFFFFF;"></span>
                            <span style="width:14px;height:6px;border-radius:2px;background:{{ $t['badge_bg'] }};"></span>
                        </div>
                        <div style="display:grid;grid-template-columns:{{ $t['layout'] === 'full_banner' ? '1fr' : '38px 1fr' }};gap:5px;margin-bottom:6px;">
                            @if($t['layout'] !== 'full_banner')
                                <div style="height:40px;border-radius:3px;background:#FFFFFF;border:1px solid #E5E7EB;"></div>
                            @endif
                            <div style="height:40px;border-radius:3px;background:linear-gradient(120deg,{{ $t['primary'] }},{{ $t['secondary'] }});opacity:0.88;"></div>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:4px;">
                            @for($i=0;$i<4;$i++)
                                <div style="height:22px;border-radius:3px;background:#FFFFFF;border:1px solid #E5E7EB;"></div>
                            @endfor
                        </div>
                    </div>

                    <div style="padding:10px 12px;display:flex;flex-direction:column;gap:6px;flex:1;">
                        <div style="display:flex;align-items:flex-start;gap:8px;">
                            <input type="radio" name="theme_key" value="{{ $t['key'] }}" {{ $isChecked ? 'checked' : '' }} style="margin-top:3px;">
                            <div>
                                <div style="font-weight:700;font-size:13.5px;line-height:1.3;">{{ $t['name'] }}</div>
                                <div style="font-size:12px;color:var(--pc-muted);margin-top:2px;">{{ $t['subtitle'] }}</div>
                            </div>
                        </div>
                        <div style="margin-top:auto;padding-top:6px;display:flex;justify-content:space-between;align-items:center;">
                            <span style="display:inline-flex;align-items:center;gap:4px;font-size:11.5px;color:var(--pc-muted);">
                                <span style="width:12px;height:12px;border-radius:50%;background:{{ $t['primary'] }};display:inline-block;"></span>
                                <span style="width:12px;height:12px;border-radius:50%;background:{{ $t['secondary'] }};display:inline-block;"></span>
                            </span>
                            @if($status['is_public'])
                                <a href="{{ route('partner_shops.show', $shop->slug) }}?preview_theme={{ $t['key'] }}" target="_blank" rel="noopener" class="mayhen_pc_btn mayhen_pc_btn_sm">Xem thử</a>
                            @endif
                        </div>
                    </div>
                </label>
            @endforeach
        </div>
    </section>

    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Chính sách bán hàng</label>
        <textarea name="sales_policy" class="mayhen_pc_textarea">{{ old('sales_policy', $shop->sales_policy) }}</textarea>
    </div>
    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Chính sách bảo hành</label>
        <textarea name="warranty_policy" class="mayhen_pc_textarea">{{ old('warranty_policy', $shop->warranty_policy) }}</textarea>
    </div>
    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Chính sách đổi trả</label>
        <textarea name="return_policy" class="mayhen_pc_textarea">{{ old('return_policy', $shop->return_policy) }}</textarea>
    </div>

    <div class="mayhen_pc_section">
        <h2 class="mayhen_pc_section_title">Liên kết mạng xã hội</h2>
        <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Facebook</label><input type="url" name="facebook" value="{{ old('facebook', $socials['facebook'] ?? '') }}" class="mayhen_pc_input" placeholder="https://facebook.com/..."></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Zalo</label><input type="text" name="zalo" value="{{ old('zalo', $socials['zalo'] ?? '') }}" class="mayhen_pc_input" placeholder="Số Zalo hoặc liên kết"></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">TikTok</label><input type="url" name="tiktok" value="{{ old('tiktok', $socials['tiktok'] ?? '') }}" class="mayhen_pc_input"></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Instagram</label><input type="url" name="instagram" value="{{ old('instagram', $socials['instagram'] ?? '') }}" class="mayhen_pc_input"></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Website</label><input type="url" name="website" value="{{ old('website', $socials['website'] ?? '') }}" class="mayhen_pc_input"></div>
        </div>
    </div>

    <div class="mayhen_pc_section">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;">
            <input type="checkbox" name="is_visible" value="1" {{ old('is_visible', $shop->is_visible) ? 'checked' : '' }}>
            Đang mở hiển thị công khai (bỏ tích để tạm ngừng bán hàng — khách truy cập sẽ nhận 404)
        </label>
    </div>

    <div class="mayhen_pc_actions">
        <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Lưu mẫu giao diện & Cài đặt</button>
    </div>
</form>
@endsection
