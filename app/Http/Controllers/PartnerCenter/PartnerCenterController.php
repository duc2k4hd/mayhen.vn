<?php

declare(strict_types=1);

namespace App\Http\Controllers\PartnerCenter;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopAuditLog;
use App\Models\PartnerShopNotification;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopSupportTicket;
use App\Services\PartnerShop\PartnerCenterAccessService;
use App\Services\PartnerShop\PartnerShopAnalyticsService;
use App\Services\PartnerShop\PartnerShopBillingService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use App\Services\PartnerShop\PartnerShopMediaService;
use App\Services\PartnerShop\PartnerShopThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Controller cốt lõi của Partner Center (`/partner/*`):
 * Đăng ký, Tổng quan, Thông tin & Cài đặt gian hàng, Thống kê, Thanh toán, Thông báo, Tài khoản, Bảo mật, Hoạt động, Hỗ trợ.
 */
class PartnerCenterController extends Controller
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected PartnerShopBillingService $billing,
        protected PartnerShopAnalyticsService $analytics,
        protected PartnerCenterAccessService $access,
        protected PartnerShopMediaService $media
    ) {}

    /**
     * @return array{shop: PartnerShop, actor_role: string, is_owner: bool, staff: mixed, permissions: list<string>}
     */
    protected function ctx(Request $request): array
    {
        return $request->attributes->get('partner_context');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        $existing = $this->access->resolveContext($request->user());
        if ($existing !== null) {
            return redirect()->route('partner_center.dashboard');
        }

        return view('client.pages.partner-center.register', [
            'hasUsedTrial' => $this->entitlement->hasEverUsedTrial($request->user()),
        ]);
    }

    public function storeRegister(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($this->access->resolveContext($user) !== null) {
            return redirect()->route('partner_center.dashboard');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'public_phone' => ['nullable', 'string', 'max:30'],
            'public_email' => ['nullable', 'email', 'max:160'],
            'public_address' => ['nullable', 'string', 'max:300'],
            'shipping_contact_name' => ['nullable', 'string', 'max:160'],
            'shipping_phone' => ['nullable', 'string', 'max:30'],
            'shipping_address' => ['nullable', 'string', 'max:400'],
        ]);

        $shop = $this->entitlement->registerShop($user, $validated);
        $this->access->recordAudit(
            $shop,
            $user,
            'owner',
            'shop_registered',
            'partner_shop',
            $shop->id,
            'Đăng ký mở gian hàng đối tác mới',
            null,
            ['name' => $shop->name, 'slug' => $shop->slug],
            'success',
            $request
        );

        $status = $this->entitlement->resolveStatus($shop);

        return redirect()->route('partner_center.dashboard')->with(
            'success',
            $status['code'] === 'trial'
                ? "Đăng ký gian hàng thành công! Bạn được sử dụng miễn phí 7 ngày đầu tiên (đến {$status['expires_at_vn']})."
                : 'Khởi tạo gian hàng thành công. Vì tài khoản đã từng sử dụng 7 ngày đầu, hãy thanh toán 299.000đ để mở bán công khai.'
        );
    }

    public function dashboard(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $range = (string) $request->query('range', '30d');
        $from = $request->query('from');
        $to = $request->query('to');

        $status = $this->entitlement->resolveStatus($shop);
        $metrics = $this->analytics->getPartnerMetrics($shop, $range, is_string($from) ? $from : null, is_string($to) ? $to : null);
        $unreadNotifications = PartnerShopNotification::query()
            ->where('partner_shop_id', $shop->id)
            ->whereNull('read_at')
            ->count();

        return view('client.pages.partner-center.dashboard', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $status,
            'metrics' => $metrics,
            'unreadNotifications' => $unreadNotifications,
        ]);
    }

    public function shopProfile(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        return view('client.pages.partner-center.shop', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
        ]);
    }

    public function updateShopProfile(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        // Đường dẫn (slug) chỉ được nhập 1 lần lúc đăng ký, TUYỆT ĐỐI KHÔNG cho thay đổi sau khi tạo
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:3000'],
            'logo_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'cover_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'public_phone' => ['nullable', 'string', 'max:30'],
            'public_email' => ['nullable', 'email', 'max:160'],
            'public_address' => ['nullable', 'string', 'max:300'],
            'shipping_contact_name' => ['nullable', 'string', 'max:160'],
            'shipping_phone' => ['nullable', 'string', 'max:30'],
            'shipping_address' => ['nullable', 'string', 'max:400'],
            'working_hours' => ['nullable', 'string', 'max:255'],
        ]);

        $before = ['name' => $shop->name, 'slug' => $shop->slug];
        $logoUrl = $shop->logo_url;
        $coverUrl = $shop->cover_url;

        if ($request->hasFile('logo_file')) {
            $logoUrl = $this->media->storeImage($shop, $request->file('logo_file'), 'logo', 'logo_file');
        }
        if ($request->hasFile('cover_file')) {
            $coverUrl = $this->media->storeImage($shop, $request->file('cover_file'), 'cover', 'cover_file');
        }

        // Chỉ cập nhật whitelist trường cho phép — cố định slug, tuyệt đối không đụng expires_at, is_locked, user_id
        $shop->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'logo_url' => $logoUrl,
            'cover_url' => $coverUrl,
            'public_phone' => $validated['public_phone'] ?? null,
            'public_email' => $validated['public_email'] ?? null,
            'public_address' => $validated['public_address'] ?? null,
            'shipping_contact_name' => $validated['shipping_contact_name'] ?? null,
            'shipping_phone' => $validated['shipping_phone'] ?? null,
            'shipping_address' => $validated['shipping_address'] ?? null,
            'working_hours' => $validated['working_hours'] ?? null,
        ]);

        $this->entitlement->clearShopCache($shop);

        $this->access->recordAudit(
            $shop,
            $request->user(),
            $ctx['actor_role'],
            'shop_profile_updated',
            'partner_shop',
            $shop->id,
            'Cập nhật thông tin gian hàng',
            $before,
            ['name' => $shop->name, 'slug' => $shop->slug],
            'success',
            $request
        );

        return redirect()->route('partner_center.shop')->with('success', 'Đã lưu thông tin gian hàng.');
    }

    public function shopSettings(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $pendingThemePayment = PartnerShopPayment::query()
            ->where('partner_shop_id', $shop->id)
            ->where('payment_type', PartnerShopPayment::TYPE_THEME_SWITCH)
            ->where('status', PartnerShopPayment::STATUS_PENDING)
            ->latest('id')
            ->first();

        return view('client.pages.partner-center.shop-settings', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'themes' => PartnerShopThemeRegistry::all(),
            'freeThemeSwitchLeft' => max(0, PartnerShop::FREE_THEME_SWITCHES - (int) $shop->theme_switch_count),
            'pendingThemePayment' => $pendingThemePayment,
            'pendingThemeQrUrl' => $pendingThemePayment ? $this->billing->buildQrUrl($pendingThemePayment) : null,
            'bankConfig' => $this->billing->getBankTransferConfig(),
        ]);
    }

    public function updateShopSettings(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $validated = $request->validate([
            'theme_key' => ['required', 'in:'.implode(',', PartnerShopThemeRegistry::keys())],
            'sales_policy' => ['nullable', 'string', 'max:4000'],
            'warranty_policy' => ['nullable', 'string', 'max:4000'],
            'return_policy' => ['nullable', 'string', 'max:4000'],
            'facebook' => ['nullable', 'url', 'max:300'],
            'zalo' => ['nullable', 'string', 'max:300'],
            'tiktok' => ['nullable', 'url', 'max:300'],
            'instagram' => ['nullable', 'url', 'max:300'],
            'website' => ['nullable', 'url', 'max:300'],
            'is_visible' => ['nullable', 'boolean'],
        ]);

        $currentTheme = $shop->theme_key ?: PartnerShopThemeRegistry::DEFAULT_THEME;
        $requestedTheme = $validated['theme_key'];
        $before = ['is_visible' => (bool) $shop->is_visible, 'theme_key' => $currentTheme];

        $updatePayload = [
            'sales_policy' => $validated['sales_policy'] ?? null,
            'warranty_policy' => $validated['warranty_policy'] ?? null,
            'return_policy' => $validated['return_policy'] ?? null,
            'social_links_json' => array_filter([
                'facebook' => $validated['facebook'] ?? null,
                'zalo' => $validated['zalo'] ?? null,
                'tiktok' => $validated['tiktok'] ?? null,
                'instagram' => $validated['instagram'] ?? null,
                'website' => $validated['website'] ?? null,
            ]),
            'is_visible' => $request->boolean('is_visible'),
        ];

        $flashMessage = 'Đã lưu cài đặt gian hàng.';

        if ($requestedTheme !== $currentTheme) {
            if ((int) $shop->theme_switch_count < PartnerShop::FREE_THEME_SWITCHES) {
                // Lần chuyển mẫu đầu tiên: MIỄN PHÍ 100%
                $updatePayload['theme_key'] = $requestedTheme;
                $updatePayload['theme_switch_count'] = (int) $shop->theme_switch_count + 1;
                $themeName = PartnerShopThemeRegistry::get($requestedTheme)['name'];
                $flashMessage = "Đã áp dụng {$themeName} (đã dùng 1/1 lượt chuyển mẫu miễn phí). Các lần đổi mẫu tiếp theo phí là 50.000đ/lần.";
            } else {
                // Đã dùng hết 1 lần miễn phí -> tạo yêu cầu thanh toán 50.000đ (tự động chuyển mẫu khi nhận tiền)
                $themePayment = $this->billing->createThemeSwitchPayment($shop, $request->user(), $requestedTheme);
                $themeName = PartnerShopThemeRegistry::get($requestedTheme)['name'];
                $flashMessage = "Bạn đã sử dụng hết 1 lượt đổi mẫu miễn phí. Vui lòng chuyển khoản 50.000đ với mã {$themePayment->request_code} bên dưới — hệ thống sẽ tự động chuyển sang {$themeName} ngay khi nhận tiền.";
            }
        }

        $shop->update($updatePayload);

        $this->entitlement->clearShopCache($shop);
        $this->access->recordAudit(
            $shop,
            $request->user(),
            $ctx['actor_role'],
            'shop_settings_updated',
            'partner_shop',
            $shop->id,
            'Cập nhật mẫu giao diện, chính sách & trạng thái hiển thị gian hàng',
            $before,
            ['is_visible' => (bool) $shop->is_visible, 'theme_key' => $shop->theme_key, 'requested_theme' => $requestedTheme],
            'success',
            $request
        );

        return redirect()->route('partner_center.shop.settings')->with('success', $flashMessage);
    }

    public function previewShop(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $device = $request->query('device') === 'mobile' ? 'mobile' : 'desktop';

        $categories = $shop->categories()->where('is_active', true)->orderBy('sort_order')->get();
        $products = $shop->products()->where('status', 'active')->latest('id')->limit(24)->get();

        return view('client.pages.partner-center.shop-preview', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'device' => $device,
            'categories' => $categories,
            'products' => $products,
        ]);
    }

    public function analytics(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $range = (string) $request->query('range', '30d');
        $from = $request->query('from');
        $to = $request->query('to');

        return view('client.pages.partner-center.analytics', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'metrics' => $this->analytics->getPartnerMetrics($shop, $range, is_string($from) ? $from : null, is_string($to) ? $to : null),
        ]);
    }

    public function billing(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $status = $this->entitlement->resolveStatus($shop);
        $bankConfig = $this->billing->getBankTransferConfig();

        $pendingPayment = PartnerShopPayment::query()
            ->where('partner_shop_id', $shop->id)
            ->where('status', PartnerShopPayment::STATUS_PENDING)
            ->latest('id')
            ->first();

        $qrUrl = $pendingPayment ? $this->billing->buildQrUrl($pendingPayment) : null;
        $periods = $shop->periods()->limit(10)->get();

        return view('client.pages.partner-center.billing', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $status,
            'bankConfig' => $bankConfig,
            'pendingPayment' => $pendingPayment,
            'qrUrl' => $qrUrl,
            'periods' => $periods,
            'needsEarlyRenewalConfirm' => $status['is_public'] && $this->entitlement->hasEverPaid($shop),
        ]);
    }

    public function createBillingPayment(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $payment = $this->billing->createRenewalPayment(
            $shop,
            $request->user(),
            $request->boolean('early_renewal_confirmed')
        );

        $this->access->recordAudit(
            $shop,
            $request->user(),
            $ctx['actor_role'],
            'billing_payment_created',
            'partner_shop_payment',
            $payment->id,
            "Khởi tạo yêu cầu thanh toán gia hạn {$payment->request_code}",
            null,
            ['request_code' => $payment->request_code, 'amount_vnd' => $payment->amount_vnd],
            'success',
            $request
        );

        return redirect()->route('partner_center.billing')->with('success', "Đã tạo mã thanh toán {$payment->request_code} (299.000đ).");
    }

    public function cancelBillingPayment(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $payment = PartnerShopPayment::query()
            ->where('partner_shop_id', $ctx['shop']->id)
            ->where('id', $id)
            ->firstOrFail();

        $this->billing->markPaymentStatus($payment, PartnerShopPayment::STATUS_CANCELLED, 'Đối tác tự hủy yêu cầu chờ thanh toán');

        return redirect()->route('partner_center.billing')->with('success', 'Đã hủy yêu cầu thanh toán chờ.');
    }

    public function billingHistory(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        return view('client.pages.partner-center.billing-history', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'payments' => PartnerShopPayment::query()->where('partner_shop_id', $shop->id)->latest('id')->paginate(20),
            'periods' => $shop->periods()->paginate(20, ['*'], 'periods_page'),
        ]);
    }

    public function notifications(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $notifications = PartnerShopNotification::query()
            ->where('partner_shop_id', $shop->id)
            ->latest('id')
            ->paginate(25);

        return view('client.pages.partner-center.notifications', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'notifications' => $notifications,
        ]);
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        PartnerShopNotification::query()
            ->where('partner_shop_id', $ctx['shop']->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->route('partner_center.notifications')->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    public function accountSettings(Request $request): View
    {
        $ctx = $this->ctx($request);

        return view('client.pages.partner-center.settings', [
            'ctx' => $ctx,
            'shop' => $ctx['shop'],
            'status' => $this->entitlement->resolveStatus($ctx['shop']),
            'user' => $request->user(),
        ]);
    }

    public function updateAccountSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        // Tuyệt đối không cho chỉnh role, is_locked, current_plan_slug...
        $user->update([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
        ]);

        return redirect()->route('partner_center.settings')->with('success', 'Đã cập nhật thông tin tài khoản.');
    }

    public function security(Request $request): View
    {
        $ctx = $this->ctx($request);

        return view('client.pages.partner-center.security', [
            'ctx' => $ctx,
            'shop' => $ctx['shop'],
            'status' => $this->entitlement->resolveStatus($ctx['shop']),
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'last_password_reset_at' => now(),
        ]);

        $this->access->recordAudit(
            $ctx['shop'],
            $user,
            $ctx['actor_role'],
            'password_changed',
            'user',
            $user->id,
            'Đổi mật khẩu tài khoản trong Partner Center',
            null,
            null,
            'success',
            $request
        );

        return redirect()->route('partner_center.security')->with('success', 'Đã đổi mật khẩu thành công.');
    }

    public function activity(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $logs = PartnerShopAuditLog::query()
            ->with('actor:id,name,email')
            ->where('partner_shop_id', $shop->id)
            ->latest('id')
            ->paginate(30);

        return view('client.pages.partner-center.activity', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'logs' => $logs,
        ]);
    }

    public function support(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $tickets = PartnerShopSupportTicket::query()
            ->where('partner_shop_id', $shop->id)
            ->latest('id')
            ->paginate(20);

        return view('client.pages.partner-center.support', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'tickets' => $tickets,
        ]);
    }

    public function storeSupportTicket(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $validated = $request->validate([
            'subject' => ['required', 'string', 'min:4', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        $ticket = PartnerShopSupportTicket::create([
            'partner_shop_id' => $ctx['shop']->id,
            'user_id' => $request->user()->id,
            'type' => PartnerShopSupportTicket::TYPE_SUPPORT,
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => PartnerShopSupportTicket::STATUS_OPEN,
        ]);

        $this->access->recordAudit(
            $ctx['shop'],
            $request->user(),
            $ctx['actor_role'],
            'support_ticket_created',
            'partner_shop_support_ticket',
            $ticket->id,
            $ticket->subject,
            null,
            ['status' => $ticket->status],
            'success',
            $request
        );

        return redirect()->route('partner_center.support')->with('success', 'Đã gửi yêu cầu hỗ trợ đến ban quản trị.');
    }
}
