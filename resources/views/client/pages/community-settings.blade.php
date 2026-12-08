@extends('client.layouts.community')

@section('title', 'Cài Đặt Vị Trí & Hồ Sơ, Cộng Đồng Cưới Hỏi')
@section('robots', 'noindex, nofollow')

@section('content')
@php
    $clientConfig = [
        'isAuth' => true,
        'canCreatePost' => false,
        'hasIncludedQuota' => ! empty($quota['can_publish_now']),
        'maxImages' => (int) config('community.max_images_per_post', 12),
        'debounceMs' => (int) config('community.interaction_shield.client_debounce_ms', 2000),
        'loginUrl' => route('login'),
        'partnerSubscribeUrl' => route('community.partner_subscribe'),
        'feedUrl' => route('community.feed'),
        'storePostUrl' => route('community.posts.store'),
        'locationUrl' => route('community.viewer_location'),
        'basePostUrl' => url('/community/posts'),
        'baseCommentUrl' => url('/community/comments'),
        'initialIds' => [],
        'hasMore' => false,
        'filters' => ['category' => '', 'province' => '', 'post_type' => '', 'sort' => 'smart', 'q' => '', 'radius' => 50],
        'activeLocation' => [
            'province_code' => $locationState['province_code'] ?? null,
            'province_name' => $locationState['province_name'] ?? 'Toàn quốc',
            'radius_km' => (int) ($locationState['radius_km'] ?? 50),
            'has_coords' => ! empty($locationState['latitude']) && ! empty($locationState['longitude']),
        ],
    ];
    $currentProv = old('province_code', $viewer->community_province_code ?? '');
    $currentRadius = (int) old('radius_km', $viewer->community_radius_km ?: 50);
    $isLockedSettings = old('lock_in_settings', ($viewer->community_location_source ?? 'settings') === 'settings');
    $userInitial = mb_strtoupper(mb_substr(trim((string) $viewer->name), 0, 1, 'UTF-8'), 'UTF-8') ?: 'T';
@endphp

<div class="mayhen_community_page" id="mayhenCommunityRoot">
    <div class="mayhen_community_checkout_shell">
        <a href="{{ route('community.index') }}" class="mayhen_community_back_link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            <span>Quay lại Bảng tin</span>
        </a>

        <div class="mayhen_community_settings_card">
            <header class="mayhen_community_settings_head">
                <h1 class="mayhen_community_manage_h1">Cài Đặt Vị Trí &amp; Hồ Sơ</h1>
                <p class="mayhen_community_rail_muted">Thiết lập khu vực ưu tiên một lần để bảng tin luôn hiển thị đúng tin cưới hỏi gần bạn nhất trên mọi thiết bị.</p>
            </header>

            @if (session('success'))
                <div class="mayhen_community_alert_success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="mayhen_community_form_error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('community.settings.update') }}" enctype="multipart/form-data" class="mayhen_community_settings_form" data-settings-form>
                @csrf

                {{-- 1. Cài Đặt Vị Trí --}}
                <section class="mayhen_community_settings_section">
                    <div class="mayhen_community_settings_sec_top">
                        <div>
                            <h2 class="mayhen_community_section_h2">Khu vực hiển thị mặc định</h2>
                            <p class="mayhen_community_rail_muted">
                                Đang áp dụng: <strong>{{ $locationState['province_name'] ?? 'Toàn quốc' }}</strong>
                                ({{ (int) ($locationState['radius_km'] ?? 50) }} km)
                                @if (($viewer->community_location_source ?? '') === 'settings')
                                    &bull; <strong>Ưu tiên cố định theo Cài đặt</strong>
                                @endif
                            </p>
                        </div>
                        <button type="button" class="mayhen_community_ghost_btn mayhen_community_btn_sm" data-action="settings-use-gps">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                            <span>Lấy vị trí GPS hiện tại</span>
                        </button>
                    </div>

                    <input type="hidden" name="latitude" value="{{ old('latitude', $viewer->community_latitude) }}" data-settings-lat>
                    <input type="hidden" name="longitude" value="{{ old('longitude', $viewer->community_longitude) }}" data-settings-lng>

                    <div class="mayhen_community_field_group">
                        <label class="mayhen_community_label" for="cmSetProvince">Tỉnh / Thành phố ưu tiên</label>
                        <select id="cmSetProvince" name="province_code" class="mayhen_community_input" data-settings-province>
                            <option value="">Toàn quốc (không giới hạn tỉnh/thành)</option>
                            @foreach ($provinces as $pCode => $pInfo)
                                @php
                                    $mFrom = is_array($pInfo['merged_from'] ?? null) ? $pInfo['merged_from'] : [];
                                    $optLabel = $pInfo['name'].($mFrom !== [] ? ' (gồm '.implode(', ', $mFrom).')' : '');
                                @endphp
                                <option value="{{ $pCode }}" {{ $currentProv === $pCode ? 'selected' : '' }}>{{ $optLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mayhen_community_field_group">
                        <label class="mayhen_community_label">Bán kính ưu tiên</label>
                        <div class="mayhen_community_radius_pills">
                            @foreach ([15, 30, 50, 100, 200] as $rad)
                                <label class="mayhen_community_radio_pill">
                                    <input type="radio" name="radius_km" value="{{ $rad }}" {{ $currentRadius === $rad ? 'checked' : '' }}>
                                    <span>{{ $rad }} km</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="mayhen_community_checkbox_row">
                        <input type="hidden" name="lock_in_settings" value="0">
                        <input type="checkbox" name="lock_in_settings" value="1" {{ $isLockedSettings ? 'checked' : '' }}>
                        <span>Luôn ưu tiên cố định vị trí này theo Cài đặt (không hỏi lại khi đăng nhập trên thiết bị khác)</span>
                    </label>
                </section>

                {{-- 2. Ảnh Đại Diện Hồ Sơ --}}
                <section class="mayhen_community_settings_section">
                    <h2 class="mayhen_community_section_h2">Ảnh đại diện tài khoản</h2>
                    <div class="mayhen_community_avatar_setting_row">
                        <span class="mayhen_community_avatar mayhen_community_avatar_lg" data-settings-avatar-preview>
                            @if ($viewer->avatar_url)
                                <img src="{{ $viewer->avatar_url }}" alt="{{ $viewer->name }}" width="54" height="54" referrerpolicy="no-referrer">
                            @else
                                <span>{{ $userInitial }}</span>
                            @endif
                        </span>
                        <div class="mayhen_community_avatar_setting_info">
                            <strong>{{ $viewer->name }}</strong>
                            <p class="mayhen_community_rail_muted">Tài khoản đăng nhập bằng Google sẽ tự động đồng bộ ảnh đại diện. Bạn cũng có thể tải lên ảnh mới (JPG, PNG, WebP tối đa 3MB).</p>
                            <input type="file" name="avatar" id="cmSetAvatar" accept="image/jpeg,image/png,image/webp" class="mayhen_community_input">
                        </div>
                    </div>
                </section>

                <div class="mayhen_community_sheet_footer_btns">
                    <a href="{{ route('community.index') }}" class="mayhen_community_ghost_btn">Hủy</a>
                    <button type="submit" class="mayhen_community_primary_btn">Lưu cài đặt</button>
                </div>
            </form>
        </div>
    </div>
    <div class="mayhen_community_toast" data-toast role="status" aria-live="polite" hidden></div>
</div>

<script type="application/json" id="mayhenCommunityConfig">{!! json_encode($clientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/community.js') }}"></script>
@endpush
