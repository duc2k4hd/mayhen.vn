@extends('admin.layouts.master')

@section('title', 'Quản Lý Gói Cước & Đăng Ký')
@section('page_title', 'Gói Cước & Bảng Giá Dịch Vụ')

@section('content')
    <!-- KPI Header -->
    <div class="mayhen_admin_kpi_grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div class="mayhen_admin_kpi_card" style="background: #fff; padding: 18px 20px; border-radius: 12px; border: 1px solid var(--mh-admin-border-subtle); box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--mh-admin-muted); font-weight: 600;">Tổng Số Gói Cước</div>
            <div style="font-size: 1.75rem; font-weight: 700; color: var(--mh-admin-charcoal); margin-top: 6px;">{{ $stats['total_plans'] }}</div>
            <div style="font-size: 0.8125rem; color: #2E7D32; margin-top: 4px;">{{ $stats['active_plans'] }} gói đang mở bán</div>
        </div>

        <div class="mayhen_admin_kpi_card" style="background: #fff; padding: 18px 20px; border-radius: 12px; border: 1px solid var(--mh-admin-border-subtle); box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--mh-admin-muted); font-weight: 600;">Tổng Đơn Hàng Thành Công</div>
            <div style="font-size: 1.75rem; font-weight: 700; color: #1B5E20; margin-top: 6px;">{{ number_format($stats['total_paid_orders']) }}</div>
            <div style="font-size: 0.8125rem; color: var(--mh-admin-muted); margin-top: 4px;">Đã hoàn tất thanh toán</div>
        </div>

        <div class="mayhen_admin_kpi_card" style="background: #fff; padding: 18px 20px; border-radius: 12px; border: 1px solid var(--mh-admin-border-subtle); box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--mh-admin-muted); font-weight: 600;">Doanh Thu Đăng Ký</div>
            <div style="font-size: 1.75rem; font-weight: 700; color: #85182A; margin-top: 6px;">{{ number_format($stats['total_revenue'], 0, ',', '.') }}đ</div>
            <div style="font-size: 0.8125rem; color: var(--mh-admin-muted); margin-top: 4px;">Giá trị thực tế thu từ gói</div>
        </div>

        <div class="mayhen_admin_kpi_card" style="background: #fff; padding: 18px 20px; border-radius: 12px; border: 1px solid var(--mh-admin-border-subtle); box-shadow: 0 1px 3px rgba(0,0,0,0.02); display: flex; flex-direction: column; justify-content: space-between; align-items: flex-start;">
            <div style="font-size: 0.8125rem; color: var(--mh-admin-muted); margin-bottom: 8px;">Xem bảng giá công khai của khách hàng:</div>
            <a href="{{ route('pricing') }}" target="_blank" class="mayhen_admin_btn mayhen_admin_btn_outline" style="font-size: 0.8125rem; width: 100%; text-align: center;">
                Xem Landing Page Bảng Giá &nearr;
            </a>
        </div>
    </div>

    <!-- Promise-to-Proof Monitor Banner (Innovation #6) -->
    @if(isset($promiseAudit))
        <div class="mayhen_admin_card" style="margin-bottom: 24px; padding: 18px 20px; border-radius: 12px; border-left: 4px solid {{ $promiseAudit['is_aligned'] ? '#2E7D32' : '#C62828' }}; background: {{ $promiseAudit['is_aligned'] ? '#F1F8F5' : '#FFF5F5' }};">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <span style="font-size: 1.4rem;">{{ $promiseAudit['is_aligned'] ? '🛡️' : '⚠️' }}</span>
                    <div>
                        <strong style="font-size: 0.95rem; color: {{ $promiseAudit['is_aligned'] ? '#1B5E20' : '#B71C1C' }};">
                            Promise-to-Proof Monitor: {{ $promiseAudit['is_aligned'] ? '100% Khớp Đúng Lời Hứa Marketing' : 'Phát Hiện Sai Lệch Giữa CSDL & Landing Page' }}
                        </strong>
                        <div style="font-size: 0.8125rem; color: #555; margin-top: 2px;">
                            Đối chiếu tự động giữa cam kết quyền lợi trên trang <code>/bang-gia</code> và cấu hình kỹ thuật thực tế trong hệ thống &bull; Kiểm tra lúc {{ $promiseAudit['checked_at'] }}
                        </div>

                        @if(! $promiseAudit['is_aligned'])
                            <ul style="margin: 8px 0 0 0; padding-left: 20px; font-size: 0.8125rem; color: #C62828;">
                                @foreach($promiseAudit['discrepancies'] as $disc)
                                    <li>{{ $disc }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                <div>
                    <span class="mayhen_admin_badge {{ $promiseAudit['is_aligned'] ? 'mayhen_admin_badge_success' : 'mayhen_admin_badge_danger' }}">
                        {{ $promiseAudit['is_aligned'] ? 'Audit Verified' : 'Cần Khắc Phục' }}
                    </span>
                </div>
            </div>
        </div>
    @endif

    <!-- Alert / Notice -->
    @if(session('success'))
        <div class="mayhen_admin_alert mayhen_admin_alert_success" style="margin-bottom: 20px; padding: 14px 18px; border-radius: 8px; background: #E8F5E9; border: 1px solid #C8E6C9; color: #2E7D32;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Plans Cards Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
        @foreach($plans as $plan)
            <div class="mayhen_admin_card" style="background: #fff; border-radius: 14px; border: {{ $plan->slug === 'plus' ? '2px solid var(--mh-admin-gold, #C5A880)' : '1px solid var(--mh-admin-border-subtle)' }}; padding: 24px; position: relative; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                @if($plan->slug === 'plus')
                    <div style="position: absolute; top: -12px; right: 20px; background: var(--mh-admin-gold, #C5A880); color: #fff; font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; padding: 3px 12px; border-radius: 999px;">
                        Gói Trọng Tâm
                    </div>
                @endif

                <div>
                    <!-- Header -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                        <div>
                            <span class="mayhen_admin_badge {{ $plan->is_active ? 'mayhen_admin_badge_success' : 'mayhen_admin_badge_warning' }}" style="display: inline-block; padding: 2px 8px; font-size: 0.6875rem; border-radius: 4px; margin-bottom: 6px;">
                                {{ $plan->is_active ? 'Đang Mở Bán' : 'Tạm Dừng' }}
                            </span>
                            <h3 style="font-size: 1.4rem; color: var(--mh-admin-charcoal); margin: 0;">
                                {{ $plan->name }}
                            </h3>
                            <code style="font-size: 0.75rem; color: var(--mh-admin-muted);">slug: {{ $plan->slug }}</code>
                        </div>

                        <div style="text-align: right;">
                            <div style="font-size: 1.5rem; font-weight: 700; color: #85182A;">
                                {{ $plan->formatted_price }}
                            </div>
                            <div style="font-size: 0.75rem; color: var(--mh-admin-muted);">
                                {{ $plan->price == 0 ? 'Trải nghiệm' : 'Thanh toán 1 lần' }}
                            </div>
                        </div>
                    </div>

                    <!-- Meta specs -->
                    <div style="background: #FAF8F5; border-radius: 8px; padding: 12px 14px; margin-bottom: 18px; font-size: 0.8125rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span style="color: var(--mh-admin-muted);">Thời hạn lưu trữ:</span>
                            <strong style="color: var(--mh-admin-charcoal);">{{ $plan->enforced_duration_days }} ngày</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span style="color: var(--mh-admin-muted);">Số thiệp tối đa:</span>
                            <strong style="color: var(--mh-admin-charcoal);">{{ $plan->enforced_max_invitations }} thiệp</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span style="color: var(--mh-admin-muted);">Doanh thu thu được:</span>
                            <strong style="color: #1B5E20;">{{ number_format((int) $plan->paid_revenue, 0, ',', '.') }}đ</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--mh-admin-muted);">Đơn hàng đã thanh toán:</span>
                            <strong style="color: #1B5E20;">{{ number_format($plan->paid_orders_count) }} đơn</strong>
                        </div>
                    </div>

                    <!-- Features checklist -->
                    <div style="margin-bottom: 20px;">
                        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--mh-admin-muted); margin-bottom: 10px;">
                            Quyền lợi khách đang thấy ({{ count($plan->display_features) }} mục)
                        </div>
                        <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.8125rem; color: #4A453E;">
                            @forelse($plan->display_features as $feature)
                                <li style="display: flex; align-items: flex-start; gap: 8px; margin-bottom: 6px;">
                                    <span style="color: #2E7D32; font-weight: bold;">✓</span>
                                    <span>{{ $feature }}</span>
                                </li>
                            @empty
                                <li style="color: var(--mh-admin-muted); font-style: italic;">Chưa cấu hình danh sách quyền lợi.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <!-- Card Actions -->
                <div style="border-top: 1px solid var(--mh-admin-border-subtle); padding-top: 16px; display: flex; gap: 10px; justify-content: flex-end;">
                    <form action="{{ route('admin.plans.toggle_active', $plan) }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_outline" style="font-size: 0.8125rem;">
                            {{ $plan->is_active ? 'Tạm Dừng' : 'Mở Bán' }}
                        </button>
                    </form>

                    <a href="{{ route('admin.plans.edit', $plan) }}" class="mayhen_admin_btn mayhen_admin_btn_primary" style="font-size: 0.8125rem;">
                        Chỉnh Sửa
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Bảng tích tính năng theo gói -->
    @php
        $tierColumns = ['free' => 'Free', 'premium' => 'Premium', 'plus' => 'Plus', 'pro' => 'Pro'];
        $tierRank = \App\Services\PlanAccessService::TIER_RANK;
        $canEditFeatures = auth()->user()?->isSuperAdmin();
    @endphp
    <div class="mayhen_admin_card" id="tinh-nang-theo-goi" style="margin-top: 28px; padding: 22px 24px; border-radius: 14px; background: #fff; border: 1px solid var(--mh-admin-border-subtle);">
        <h3 style="margin: 0 0 6px; font-size: 1.15rem; color: var(--mh-admin-charcoal);">Tính năng mở cho từng gói</h3>
        <p style="margin: 0 0 16px; font-size: 0.8125rem; color: var(--mh-admin-muted);">
            Tích ô ở gói nào thì gói đó <strong>và mọi gói cao hơn</strong> dùng được. Cột Pro luôn được tích.
            Free là khách chưa đăng nhập; các trang quản lý trong tài khoản vẫn yêu cầu đăng nhập.
            Thẻ giá và bảng so sánh ở /bang-gia tự cập nhật theo bảng này.
            Lượt AI, số thiệp, dung lượng không nằm trong bảng này.
        </p>

        <form action="{{ route('admin.plans.features') }}" method="POST" id="planFeatureForm">
            @csrf
            @method('PUT')
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem; min-width: 560px;">
                    <thead>
                        <tr style="text-align: center; border-bottom: 2px solid var(--mh-admin-border-subtle);">
                            <th style="text-align: left; padding: 8px 6px;">Tính năng</th>
                            @foreach ($tierColumns as $label)
                                <th style="padding: 8px 6px; width: 90px;">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (config('plan_features.groups') as $groupKey => $groupLabel)
                            <tr>
                                <td colspan="5" style="padding: 12px 6px 6px; font-weight: 700; color: #85182A;">{{ $groupLabel }}</td>
                            </tr>
                            @foreach (config('plan_features.features') as $key => $feature)
                                @continue($feature['group'] !== $groupKey)
                                <tr data-feature-row="{{ $key }}" data-requires="{{ $feature['requires'] ?? '' }}" style="border-bottom: 1px solid var(--mh-admin-border-subtle);">
                                    <td style="padding: 7px 6px;">{{ $feature['label'] }}@isset($feature['requires'])
                                            <small style="color: var(--mh-admin-muted);">(cần {{ config("plan_features.features.{$feature['requires']}.label") }})</small>
                                        @endisset
                                    </td>
                                    @foreach ($tierColumns as $tier => $label)
                                        <td style="text-align: center; padding: 7px 6px;">
                                            <input type="checkbox" name="grants[{{ $key }}][]" value="{{ $tier }}"
                                                aria-label="{{ $feature['label'] }} — {{ $label }}"
                                                @checked($tierRank[$tier] >= $tierRank[$featureTiers[$key]])
                                                @disabled($tier === 'pro' || ! $canEditFeatures)>
                                        </td>
                                    @endforeach
                                </tr>
                                {{-- Luôn gửi Pro để tính năng không tích ô nào vẫn có mặt trong dữ liệu gửi lên. --}}
                                <input type="hidden" name="grants[{{ $key }}][]" value="pro">
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($canEditFeatures)
                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px; flex-wrap: wrap;">
                    <button type="submit" name="reset" value="1" class="mayhen_admin_btn mayhen_admin_btn_outline" style="font-size: 0.8125rem;"
                        onclick="return confirm('Đưa toàn bộ tính năng về gói mặc định?')">Khôi phục mặc định</button>
                    <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="font-size: 0.8125rem;">Lưu quyền tính năng</button>
                </div>
            @else
                <p style="margin: 12px 0 0; font-size: 0.8125rem; color: var(--mh-admin-muted);">Chỉ quản trị viên cấp cao mới được thay đổi.</p>
            @endif
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        // Tích gói thấp thì gói cao tự tích; bỏ gói cao thì gói thấp hơn cũng bỏ.
        (function () {
            const form = document.getElementById('planFeatureForm');
            if (!form) return;
            const boxesOf = (row) => Array.from(row.querySelectorAll('input[type="checkbox"]'));
            const setCell = function (row, index, checked) {
                boxesOf(row).forEach(function (box, i) {
                    if (box.disabled) return;
                    if (checked && i >= index) box.checked = true;
                    if (!checked && i <= index) box.checked = false;
                });
            };

            form.addEventListener('change', function (event) {
                const row = event.target.closest('[data-feature-row]');
                if (!row) return;
                const index = boxesOf(row).indexOf(event.target);
                const checked = event.target.checked;
                setCell(row, index, checked);

                // Mở tính năng phụ thuộc thì mở luôn tính năng gốc; đóng gốc thì đóng luôn phần phụ thuộc.
                if (checked && row.dataset.requires) {
                    setCell(form.querySelector('[data-feature-row="' + row.dataset.requires + '"]'), index, true);
                }
                if (!checked) {
                    form.querySelectorAll('[data-requires="' + row.dataset.featureRow + '"]').forEach(function (dependent) {
                        setCell(dependent, index, false);
                    });
                }
            });
        })();
    </script>
@endpush

