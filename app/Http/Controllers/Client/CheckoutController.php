<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Coupon;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\PartnerShop;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Community\CommunityPaymentService;
use App\Services\Metaverse\MetaverseCommerceService;
use App\Services\OrderSettlementService;
use App\Services\PartnerReferralService;
use App\Services\PartnerShop\PartnerShopBillingService;
use App\Services\Payments\TinoPayGatewayService;
use App\Services\PlanAccessService;
use App\Services\PlanUpgradeService;
use App\Services\PostPaymentOnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CheckoutController extends Controller
{
    private const CHECKOUT_SESSION_MINUTES = 30;

    private const CLIENT_VERIFY_COOLDOWN_SECONDS = 10;

    public function __construct(
        protected TinoPayGatewayService $tinoPayGateway,
        protected PlanAccessService $planAccess
    ) {}

    /**
     * Hiển thị trang khởi tạo thanh toán cho gói dịch vụ (Bắt buộc đã đăng nhập tài khoản chính chủ).
     */
    public function show(Request $request, string $planSlug): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user || $this->planAccess->isGuestUser($user)) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()
                ->route('login', ['redirect' => $request->fullUrl()])
                ->with('info', 'Vui lòng đăng nhập tài khoản Mây Hẹn để tiến hành thanh toán và tự động kích hoạt gói dịch vụ vào tài khoản của bạn.');
        }

        $plan = Plan::where('slug', $planSlug)->where('is_active', true)->firstOrFail();
        $normalizedPlanSlug = strtolower(trim((string) $plan->slug));
        if (! in_array($normalizedPlanSlug, ['plus', 'pro'], true) && (int) $plan->price <= 0) {
            return redirect()
                ->route('pricing')
                ->with('warning', 'Gói miễn phí không cần thanh toán. Vui lòng chọn Gói Plus hoặc Gói Pro để nâng cấp.');
        }

        $invitation = null;
        $invParam = $request->query('invitation_id') ?: $request->query('invitation');
        if ($invParam) {
            $inv = Invitation::with(['wedding', 'template'])
                ->where(is_numeric($invParam) ? 'id' : 'slug', $invParam)
                ->first();
            if ($inv && $inv->isOwner()) {
                $invitation = $inv;
            }
        }

        // Nếu mở với ?order=MH... thuộc chính chủ -> chuyển thẳng sang URL phiên thanh toán bền vững
        $resumeCode = strtoupper(trim((string) $request->query('order', '')));
        if ($resumeCode !== '') {
            $existingOrder = Order::where('order_code', $resumeCode)
                ->where('user_id', $user->id)
                ->where('plan_id', $plan->id)
                ->where('status', 'pending')
                ->first();

            if ($existingOrder) {
                if (! $existingOrder->checkout_token) {
                    $existingOrder->forceFill(['checkout_token' => bin2hex(random_bytes(32))])->save();
                }

                return redirect()->route('checkout.session', [
                    'orderCode' => $existingOrder->order_code,
                    'token' => $existingOrder->checkout_token,
                ]);
            }
        }

        // Đánh giá chặt chẽ điều kiện đăng ký gói (Admin luôn Pro, Pro còn hạn không mua thêm, Plus chỉ nâng lên Pro, tối đa 1 đơn pending)
        $eligibility = $this->planAccess->evaluatePurchaseEligibility($user, $plan, checkPendingOrder: true);
        $pendingOrder = $eligibility['pending_order'];
        if ($pendingOrder && ! $pendingOrder->checkout_token) {
            $pendingOrder->forceFill(['checkout_token' => bin2hex(random_bytes(32))])->save();
        }

        $accountPlanSlug = $eligibility['current_plan'];
        $accountPlanExpiry = $eligibility['current_plan_expires_at'];
        $planRule = $this->resolvePlanRule($plan, $normalizedPlanSlug);
        $paymentAvailability = $this->tinoPayGateway->getPaymentAvailability();
        $activeGateway = $this->tinoPayGateway->getActiveGateway();
        $activeGatewayLabel = $this->tinoPayGateway->getGatewayLabel($activeGateway);

        return view('client.pages.checkout', [
            'plan' => $plan,
            'planRule' => $planRule,
            'user' => $user,
            'beneficiaryName' => $user->name ?: 'Thành viên',
            'beneficiaryEmail' => $user->email,
            'isSharedPayerView' => false,
            'isSessionMode' => false,
            'sessionOrder' => null,
            'isSessionActivePending' => false,
            'isSessionTerminated' => false,
            'terminatedTitle' => '',
            'terminatedMessage' => '',
            'eligibility' => $eligibility,
            'activePendingOrder' => $pendingOrder,
            'invitation' => $invitation,
            'accountPlanSlug' => $accountPlanSlug,
            'accountPlanLabel' => $this->planAccess->getTierLabel($accountPlanSlug),
            'accountPlanExpiry' => $accountPlanExpiry,
            'isUpgradeFromPlus' => $eligibility['is_upgrade'],
            'suggestedPartnerCode' => app(PartnerReferralService::class)->suggestedCode($user, $invitation),
            'upgradeQuote' => $normalizedPlanSlug === 'pro' && $eligibility['allowed'] ? app(PlanUpgradeService::class)->quote($user) : null,
            'canManualVerify' => $this->tinoPayGateway->canQueryApi(),
            'activeGateway' => $activeGateway,
            'activeGatewayLabel' => $activeGatewayLabel,
            'paymentAvailability' => $paymentAvailability,
            'isPaymentMaintenance' => $paymentAvailability['maintenance'],
            'paymentMaintenanceMessage' => $paymentAvailability['user_message'],
            'resumedOrderPayload' => null,
            'supportPhone' => PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'support_phone', '0969.888.999'),
            'supportZaloUrl' => PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'zalo_url', ''),
        ]);
    }

    /**
     * Link phiên thanh toán bền vững & có thể gửi cho người khác thanh toán hộ.
     * URL: /thanh-toan/phien/{orderCode}/{token}
     * - F5 / tải lại trang hoặc chuyển app ngân hàng quay lại luôn giữ nguyên màn hình QR & đếm ngược khi phiên còn hiệu lực.
     * - Ngay khi chính chủ hủy phiên hoặc phiên quá hạn 30 phút, link tự động vô hiệu hóa (ẩn toàn bộ QR/STK, báo đỏ rõ ràng).
     */
    public function showSession(Request $request, string $orderCode, string $token): View
    {
        $order = Order::with(['plan', 'user', 'invitation.wedding', 'invitation.template'])
            ->where('order_code', strtoupper(trim($orderCode)))
            ->firstOrFail();

        abort_unless($order->hasValidCheckoutToken($token), 403, 'Liên kết phiên thanh toán không hợp lệ hoặc đã hết hạn.');

        $plan = $order->plan;
        abort_if(! $plan, 404);

        // Tự động đóng phiên nếu đơn pending đã quá hạn 30 phút (không cần chờ tới nhịp Cron)
        if ($order->status === 'pending' && $order->checkout_expires_at !== null && $order->checkout_expires_at->isPast()) {
            $this->planAccess->expireStalePendingOrders($order->user);
            $order->refresh();
        }

        $beneficiary = $order->user;
        $viewer = $request->user();
        $isOwnerOrAdmin = $viewer !== null && ($viewer->id === $order->user_id || $viewer->isAdmin());
        $isSharedPayerView = ! $isOwnerOrAdmin;

        $normalizedPlanSlug = strtolower(trim((string) $plan->slug));
        $planRule = $this->resolvePlanRule($plan, $normalizedPlanSlug);

        $accountPlanSlug = $beneficiary ? $this->planAccess->getAccountActivePlanSlug($beneficiary) : 'premium';
        $accountPlanExpiry = $beneficiary ? $this->planAccess->getAccountPlanExpiresAt($beneficiary) : null;

        $isSessionPaid = $order->isPaid();
        $isSessionActivePending = $order->status === 'pending'
            && ($order->checkout_expires_at === null || $order->checkout_expires_at->isFuture());
        $isSessionTerminated = ! $isSessionPaid && ! $isSessionActivePending;
        [$terminatedTitle, $terminatedMessage] = $this->resolveTerminatedSessionCopy($order, $isSharedPayerView);

        $cfg = $this->tinoPayGateway->getConfig();
        $paymentAvailability = $this->tinoPayGateway->getPaymentAvailability($cfg);
        $isSessionMaintenance = ! $isSessionPaid && $isSessionActivePending && $paymentAvailability['maintenance'];
        $sessionPayload = null;
        if ($isSessionActivePending && $paymentAvailability['available']) {
            $originalAmount = $order->upgrade_from_order_id ? (int) $order->amount : (int) $plan->price;
            $discount = max(0, $originalAmount - (int) $order->amount);
            $sessionPayload = $this->formatCheckoutResponse($order, $originalAmount, $discount, null, $cfg, $isOwnerOrAdmin);
        }

        $beneficiaryEmail = $beneficiary?->email ?? '';
        $displayEmail = $isSharedPayerView ? $this->maskEmail($beneficiaryEmail) : $beneficiaryEmail;

        return view('client.pages.checkout', [
            'plan' => $plan,
            'planRule' => $planRule,
            'user' => $beneficiary,
            'beneficiaryName' => $beneficiary?->name ?: 'Thành viên Mây Hẹn',
            'beneficiaryEmail' => $displayEmail,
            'isSharedPayerView' => $isSharedPayerView,
            'isSessionMode' => true,
            'sessionOrder' => $order,
            'isSessionActivePending' => $isSessionActivePending && ! $isSessionMaintenance,
            'isSessionTerminated' => $isSessionTerminated,
            'terminatedTitle' => $terminatedTitle,
            'terminatedMessage' => $terminatedMessage,
            'eligibility' => [
                'allowed' => true,
                'code' => 'SESSION_VIEW',
                'message' => null,
                'pending_order' => null,
            ],
            'activePendingOrder' => null,
            'invitation' => $isOwnerOrAdmin ? $order->invitation : null,
            'accountPlanSlug' => $accountPlanSlug,
            'accountPlanLabel' => $this->planAccess->getTierLabel($accountPlanSlug),
            'accountPlanExpiry' => $isOwnerOrAdmin ? $accountPlanExpiry : null,
            'isUpgradeFromPlus' => $accountPlanSlug === 'plus' && $normalizedPlanSlug === 'pro',
            'canManualVerify' => $this->tinoPayGateway->canQueryApi($cfg),
            'activeGateway' => $cfg['gateway'],
            'activeGatewayLabel' => $cfg['gateway_label'],
            'paymentAvailability' => $paymentAvailability,
            'isPaymentMaintenance' => $isSessionMaintenance,
            'paymentMaintenanceMessage' => $paymentAvailability['user_message'],
            'resumedOrderPayload' => $sessionPayload,
            'supportPhone' => PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'support_phone', '0969.888.999'),
            'supportZaloUrl' => PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'zalo_url', ''),
        ]);
    }

    /**
     * Khởi tạo đơn hàng gắn chính chủ tài khoản đăng nhập + sinh checkout_token riêng + VietQR / SePay QR.
     */
    public function process(CreateOrderRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $this->planAccess->isGuestUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng đăng nhập tài khoản Mây Hẹn trước khi thanh toán.',
            ], 401);
        }

        $plan = Plan::where('is_active', true)->findOrFail($request->validated('plan_id'));
        $normalizedPlanSlug = strtolower(trim((string) $plan->slug));
        if (! in_array($normalizedPlanSlug, ['plus', 'pro'], true) && (int) $plan->price <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ hỗ trợ thanh toán cho Gói Plus (chu kỳ 6 tháng) và Gói Pro (chu kỳ 1 năm).',
            ], 422);
        }
        $periodMonths = $normalizedPlanSlug === 'pro' ? 12 : ($normalizedPlanSlug === 'plus' ? 6 : null);

        $invitationId = $request->validated('invitation_id');
        if ($invitationId !== null) {
            $invitation = Invitation::with('wedding')->findOrFail($invitationId);
            abort_unless($invitation->isOwner(), 404);
        }

        $cfg = $this->tinoPayGateway->getConfig();
        $availability = $this->tinoPayGateway->getPaymentAvailability($cfg);
        if (! $availability['available']) {
            return response()->json([
                'success' => false,
                'maintenance' => true,
                'code' => $availability['code'],
                'message' => $availability['user_message'],
            ], 503);
        }

        // Bổ sung SĐT/Họ tên vào hồ sơ tài khoản nếu trước đó còn trống (không bao giờ ghi đè email tài khoản)
        $submittedPhone = trim((string) $request->validated('customer_phone'));
        $submittedName = trim((string) ($request->validated('customer_name') ?? ''));
        $profileUpdates = [];
        if (empty($user->phone) && $submittedPhone !== '') {
            $profileUpdates['phone'] = $submittedPhone;
        }
        if (empty($user->name) && $submittedName !== '') {
            $profileUpdates['name'] = $submittedName;
        }
        if ($profileUpdates !== []) {
            $user->forceFill($profileUpdates)->save();
        }

        $orderCode = TinoPayGatewayService::generatePlanOrderCode();
        $checkoutToken = bin2hex(random_bytes(32));
        $couponCode = strtoupper(trim((string) $request->input('coupon_code', '')));
        $appliedCouponCode = null;
        $discountAmount = 0;
        $isUpgrade = $request->validated('purchase_type') === 'upgrade';

        if ($isUpgrade && ($normalizedPlanSlug !== 'pro' || $couponCode !== '')) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn nâng cấp bù chênh lệch chỉ áp dụng cho Plus lên Pro và không dùng kèm mã ưu đãi.',
            ], 422);
        }

        $partnerCode = trim((string) $request->validated('partner_code'));
        $referralPartner = $partnerCode !== '' ? app(PartnerReferralService::class)->resolve($partnerCode, $user->fresh()) : null;
        if ($partnerCode !== '' && $referralPartner === null) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_PARTNER_CODE',
                'message' => 'Mã đối tác không đúng hoặc không áp dụng được cho tài khoản này. Vui lòng kiểm tra lại hoặc để trống ô mã đối tác.',
            ], 422);
        }

        $creationOutcome = DB::transaction(function () use (
            $referralPartner,
            $isUpgrade,
            $user,
            $plan,
            $couponCode,
            $orderCode,
            $checkoutToken,
            $invitationId,
            $request,
            $periodMonths,
            &$appliedCouponCode,
            &$discountAmount
        ): array {
            // Khóa hàng User trong Transaction để chống 100% race condition tạo 2 đơn pending cùng lúc
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $eligibility = $this->planAccess->evaluatePurchaseEligibility($lockedUser, $plan, checkPendingOrder: true);

            if (! $eligibility['allowed']) {
                $pendingOrder = $eligibility['pending_order'];
                if ($pendingOrder && ! $pendingOrder->checkout_token) {
                    $pendingOrder->forceFill(['checkout_token' => bin2hex(random_bytes(32))])->save();
                }

                return [
                    'blocked' => true,
                    'http_status' => $eligibility['http_status'],
                    'payload' => [
                        'success' => false,
                        'code' => $eligibility['code'],
                        'message' => $eligibility['message'],
                        'pending_order_code' => $pendingOrder?->order_code,
                        'pending_session_url' => $pendingOrder ? route('checkout.session', [
                            'orderCode' => $pendingOrder->order_code,
                            'token' => $pendingOrder->checkout_token,
                        ]) : null,
                    ],
                ];
            }

            $orderAmount = (int) $plan->price;
            $appliedCouponId = null;
            $upgradeSourceId = null;

            // Số tiền bù luôn do server tính lại trong transaction đã khóa tài khoản.
            if ($isUpgrade) {
                $quote = app(PlanUpgradeService::class)->quote($lockedUser);
                if ($quote === null) {
                    return [
                        'blocked' => true,
                        'http_status' => 422,
                        'payload' => ['success' => false, 'code' => 'UPGRADE_NOT_AVAILABLE', 'message' => 'Tài khoản không còn đủ điều kiện nâng cấp bù chênh lệch. Vui lòng tải lại trang.'],
                    ];
                }
                $orderAmount = $quote['amount'];
                $upgradeSourceId = $quote['source']->id;
                $invitationId = null; // Nâng cấp tự chuyển mọi thiệp Plus lên Pro.
            }

            if ($couponCode !== '') {
                $coupon = Coupon::where('code', $couponCode)->lockForUpdate()->first();
                if ($coupon && $coupon->isValid($plan->price)) {
                    $discountAmount = (int) $coupon->calculateDiscount($plan->price);
                    $orderAmount = max(0, (int) $plan->price - $discountAmount);
                    $appliedCouponId = $coupon->id;
                    $appliedCouponCode = $coupon->code;
                    $coupon->incrementUsage();
                }
            }

            $isZeroAmountPaid = $orderAmount === 0 && $appliedCouponId !== null;

            $createdOrder = Order::create([
                'order_code' => $orderCode,
                'checkout_token' => $checkoutToken,
                'user_id' => $lockedUser->id,
                'plan_id' => $plan->id,
                'invitation_id' => $invitationId,
                'upgrade_from_order_id' => $upgradeSourceId,
                'referral_partner_id' => $referralPartner?->id,
                'coupon_id' => $appliedCouponId,
                'coupon_code' => $appliedCouponCode,
                'amount' => $orderAmount,
                'discount_amount' => $discountAmount,
                'status' => $isZeroAmountPaid ? 'paid' : 'pending',
                'paid_at' => $isZeroAmountPaid ? now() : null,
                'payment_method' => $request->validated('payment_method'),
                'period_months' => $periodMonths,
                'checkout_expires_at' => $isZeroAmountPaid ? null : now()->addMinutes(self::CHECKOUT_SESSION_MINUTES),
            ]);

            if ($isZeroAmountPaid) {
                app(OrderSettlementService::class)->activateEntitlementForApprovedOrder($createdOrder->fresh(['invitation', 'plan', 'user']));
            }

            return [
                'blocked' => false,
                'order' => $createdOrder,
            ];
        });

        if ($creationOutcome['blocked']) {
            return response()->json($creationOutcome['payload'], $creationOutcome['http_status']);
        }

        /** @var Order $order */
        $order = $creationOutcome['order'];

        $originalAmount = $order->upgrade_from_order_id ? (int) $order->amount : (int) $plan->price;

        return response()->json($this->formatCheckoutResponse($order, $originalAmount, $discountAmount, $appliedCouponCode, $cfg, true));
    }

    /**
     * Chính chủ hủy phiên thanh toán đang chờ (pending) để giải phóng khóa và chọn gói khác.
     * Nếu khách lỡ chuyển tiền sau khi hủy, Webhook SePay / Admin Check SePay vẫn tự phục hồi an toàn.
     */
    public function cancelPendingOrder(Request $request, string $orderCode): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $outcome = DB::transaction(function () use ($user, $orderCode): array {
            $order = Order::where('order_code', strtoupper(trim($orderCode)))
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->user_id !== $user->id && ! $user->isAdmin()) {
                return [
                    'ok' => false,
                    'http_status' => 403,
                    'flash_type' => 'error',
                    'message' => 'Bạn không có quyền hủy đơn hàng này.',
                ];
            }

            if ($order->isPaid()) {
                return [
                    'ok' => false,
                    'http_status' => 409,
                    'flash_type' => 'error',
                    'message' => "Đơn hàng #{$order->order_code} đã được thanh toán thành công, không thể hủy.",
                ];
            }

            if ($order->status !== 'pending') {
                return [
                    'ok' => true,
                    'http_status' => 200,
                    'flash_type' => 'info',
                    'message' => "Phiên thanh toán #{$order->order_code} đã được đóng trước đó.",
                ];
            }

            $order->forceFill([
                'status' => 'cancelled',
                'checkout_expires_at' => now(),
                'last_sepay_check_message' => 'Khách hàng tự hủy phiên chờ thanh toán để chọn gói khác.',
            ])->save();

            $order->releaseCouponUsageIfNeeded();

            return [
                'ok' => true,
                'http_status' => 200,
                'flash_type' => 'success',
                'message' => "Đã hủy phiên chờ thanh toán #{$order->order_code}. Bạn có thể tạo đơn thanh toán mới ngay bây giờ.",
            ];
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $outcome['ok'],
                'message' => $outcome['message'],
            ], $outcome['http_status']);
        }

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
            return redirect($redirectTo)->with($outcome['flash_type'], $outcome['message']);
        }

        return back()->with($outcome['flash_type'], $outcome['message']);
    }

    /**
     * Polling kiểm tra trạng thái thanh toán của đơn hàng.
     * Bảo vệ chặt bằng checkout_token 256-bit (hoặc Admin) — hỗ trợ cả chủ đơn lẫn người nhận link thanh toán hộ.
     */
    public function checkStatus(Request $request, string $orderCode): JsonResponse
    {
        $user = $request->user();
        $order = Order::with('user')->where('order_code', strtoupper(trim($orderCode)))->firstOrFail();

        if (! $this->canAccessOrderCheckout($order, $user, $request)) {
            return response()->json([
                'success' => false,
                'message' => 'Token xác thực phiên thanh toán không hợp lệ hoặc bạn không có quyền kiểm tra đơn hàng này.',
            ], 403);
        }

        // Tự động đóng đơn pending đã quá hạn 30 phút để vô hiệu hóa đồng bộ trên mọi tab đang mở
        if ($order->status === 'pending' && $order->checkout_expires_at !== null && $order->checkout_expires_at->isPast()) {
            $this->planAccess->expireStalePendingOrders($order->user);
            $order->refresh();
        }

        $isOwnerOrAdmin = $user !== null && ($order->user_id === $user->id || $user->isAdmin());
        $isSharedPayerView = ! $isOwnerOrAdmin;
        $isPaid = $order->isPaid();
        $isExpired = ! $isPaid && $order->checkout_expires_at !== null && $order->checkout_expires_at->isPast();
        $isCancelled = $order->status === 'cancelled';
        $isTerminated = ! $isPaid && ($order->status !== 'pending' || $isExpired);
        [$terminatedTitle, $terminatedMessage] = $isTerminated
            ? $this->resolveTerminatedSessionCopy($order, $isSharedPayerView)
            : [null, null];

        return response()->json([
            'success' => true,
            'order_code' => $order->order_code,
            'status' => $order->status,
            'is_paid' => $isPaid,
            'is_cancelled' => $isCancelled,
            'is_expired' => $isExpired,
            'is_terminated' => $isTerminated,
            'terminated_title' => $terminatedTitle,
            'terminated_message' => $terminatedMessage,
            'expires_at' => $order->checkout_expires_at?->toIso8601String(),
            'last_sepay_check_at' => $order->last_sepay_check_at?->toIso8601String(),
            'last_sepay_check_message' => $order->last_sepay_check_message,
            'success_url' => $isOwnerOrAdmin ? route('checkout.first_success', $order->order_code) : null,
        ]);
    }

    /**
     * Chủ động bấm "Tôi đã chuyển khoản — Kiểm tra với TinoPay".
     * Bảo vệ chặt bằng checkout_token 256-bit (hỗ trợ cả chủ đơn lẫn người trả hộ mở link chia sẻ) + cooldown 10s.
     */
    public function verifyWithTinoPay(Request $request, string $orderCode): JsonResponse
    {
        return $this->verifyWithSepay($request, $orderCode);
    }

    /**
     * Alias tương thích ngược cho đối soát chủ động đơn hàng với TinoPay API.
     */
    public function verifyWithSepay(Request $request, string $orderCode): JsonResponse
    {
        $user = $request->user();
        $order = Order::with(['plan', 'invitation'])
            ->where('order_code', strtoupper(trim($orderCode)))
            ->firstOrFail();

        if (! $this->canAccessOrderCheckout($order, $user, $request)) {
            return response()->json([
                'success' => false,
                'is_paid' => false,
                'message' => 'Token xác thực phiên thanh toán không hợp lệ hoặc đã hết hạn.',
            ], 403);
        }

        $isOwnerOrAdmin = $user !== null && ($order->user_id === $user->id || $user->isAdmin());
        $successUrl = $isOwnerOrAdmin ? route('checkout.first_success', $order->order_code) : null;

        if ($order->isPaid()) {
            return response()->json([
                'success' => true,
                'is_paid' => true,
                'status' => 'paid',
                'message' => "Đơn hàng #{$order->order_code} đã được xác nhận thanh toán thành công!",
                'success_url' => $successUrl,
            ]);
        }

        if ($order->status === 'refunded') {
            return response()->json([
                'success' => false,
                'is_paid' => false,
                'is_terminated' => true,
                'status' => 'refunded',
                'message' => "Đơn hàng #{$order->order_code} đã được hoàn tiền và không thể kích hoạt lại.",
            ], 409);
        }

        if ($order->last_sepay_check_at !== null) {
            $elapsed = (int) $order->last_sepay_check_at->diffInSeconds(now(), true);
            if ($elapsed < self::CLIENT_VERIFY_COOLDOWN_SECONDS) {
                $wait = self::CLIENT_VERIFY_COOLDOWN_SECONDS - $elapsed;
                $gwLabel = $this->tinoPayGateway->getGatewayLabel();

                return response()->json([
                    'success' => false,
                    'is_paid' => false,
                    'status' => 'cooldown',
                    'retry_after' => $wait,
                    'message' => "Hệ thống vừa kiểm tra {$gwLabel} xong. Vui lòng chờ {$wait} giây rồi thử lại.",
                ], 429);
            }
        }

        $trigger = $isOwnerOrAdmin ? 'client' : 'shared_payer';
        $result = $this->tinoPayGateway->reconcileOrderWithGateway($order, $user, $trigger);
        $order->refresh();

        $isTerminated = ! $result['is_paid'] && $order->status !== 'pending';
        [$terminatedTitle, $terminatedMessage] = $isTerminated
            ? $this->resolveTerminatedSessionCopy($order, ! $isOwnerOrAdmin)
            : [null, null];

        $responseStatus = $result['is_paid']
            ? 200
            : (in_array($result['http_status'], [429, 503], true) ? $result['http_status'] : 200);

        return response()->json([
            'success' => $result['ok'],
            'is_paid' => $result['is_paid'],
            'maintenance' => $result['status'] === 'payment_maintenance',
            'is_terminated' => $isTerminated,
            'terminated_title' => $terminatedTitle,
            'terminated_message' => $terminatedMessage,
            'status' => $result['status'],
            'message' => $result['message'],
            'cooldown_seconds' => self::CLIENT_VERIFY_COOLDOWN_SECONDS,
            'success_url' => $successUrl,
        ], $responseStatus);
    }

    /**
     * Webhook receiver chuyên biệt cho TinoPay (URL: https://mayhen.vn/api/payments/tinopay/webhook).
     */
    public function handleTinoPayWebhook(Request $request): JsonResponse
    {
        return $this->processWebhookForGateway($request, TinoPayGatewayService::GATEWAY_TINOPAY);
    }

    /**
     * Webhook receiver chuyên biệt cho SePay (URL: https://mayhen.vn/api/payments/sepay/webhook).
     * Xác thực ưu tiên theo cấu hình SePay; hỗ trợ tự chuyển sang TinoPay nếu có header ALLPAY-TOKEN / virtualAccount
     * hoặc khi cổng đang bật là TinoPay nhưng merchant vẫn giữ URL webhook cũ.
     */
    public function handleSepayWebhook(Request $request): JsonResponse
    {
        $sepayAuth = $this->tinoPayGateway->verifyWebhookRequest($request, TinoPayGatewayService::GATEWAY_SEPAY);
        if ($sepayAuth['ok']) {
            return $this->processWebhookForGateway($request, TinoPayGatewayService::GATEWAY_SEPAY, $sepayAuth);
        }

        $looksLikeTinoPay = trim((string) $request->header('ALLPAY-TOKEN')) !== ''
            || $request->filled('virtualAccount')
            || $request->filled('virtual_account')
            || $this->tinoPayGateway->getActiveGateway() === TinoPayGatewayService::GATEWAY_TINOPAY;

        if ($looksLikeTinoPay) {
            $tinoAuth = $this->tinoPayGateway->verifyWebhookRequest($request, TinoPayGatewayService::GATEWAY_TINOPAY);
            if ($tinoAuth['ok']) {
                return $this->processWebhookForGateway($request, TinoPayGatewayService::GATEWAY_TINOPAY, $tinoAuth);
            }
        }

        return $this->processWebhookForGateway($request, TinoPayGatewayService::GATEWAY_SEPAY, $sepayAuth);
    }

    /**
     * Webhook receiver chung (/api/webhook/payment): xử lý theo cổng đang kích hoạt.
     */
    public function handleWebhook(Request $request): JsonResponse
    {
        return $this->processWebhookForGateway($request, $this->tinoPayGateway->getActiveGateway());
    }

    /**
     * Bộ xử lý Webhook hợp nhất cho cả SePay và TinoPay (xác thực độc lập theo đúng cấu hình từng cổng).
     *
     * @param  array{ok: bool, http_status: int, method: string, error: ?string, gateway: string}|null  $preverifiedAuth
     */
    protected function processWebhookForGateway(Request $request, string $gateway, ?array $preverifiedAuth = null): JsonResponse
    {
        $resolvedGateway = $this->tinoPayGateway->normalizeGateway($gateway);
        $gwLabel = $this->tinoPayGateway->getGatewayLabel($resolvedGateway);
        $auth = $preverifiedAuth ?? $this->tinoPayGateway->verifyWebhookRequest($request, $resolvedGateway);
        if (! $auth['ok']) {
            if ($auth['http_status'] === 401) {
                $txFallback = $request->input('transaction_id')
                    ?? $request->input('id')
                    ?? $request->input('referenceCode');
                $this->tinoPayGateway->recordAuditLog(
                    status: 'error',
                    dbStatus: 'unverified',
                    message: "Từ chối webhook {$gwLabel} không hợp lệ ({$auth['method']})",
                    orderCode: null,
                    amount: 0,
                    transactionId: is_scalar($txFallback) ? (string) $txFallback : null,
                    ip: $request->ip(),
                    content: is_string($request->input('content')) ? $request->input('content') : '',
                    rawPayload: ['auth_method' => $auth['method']],
                    gateway: $gwLabel
                );
            }

            return response()->json(['error' => $auth['error']], $auth['http_status']);
        }

        $transferTypeRaw = $request->input('transferType') ?? $request->input('transfer_type') ?? $request->input('type');
        $transferType = is_string($transferTypeRaw) ? strtolower(trim($transferTypeRaw)) : '';
        if (in_array($transferType, ['out', 'debit'], true)) {
            return response()->json(['success' => true]);
        }
        if ($transferType !== 'in') {
            return response()->json(['success' => false, 'message' => 'Invalid transfer type'], 422);
        }

        $cfg = $this->tinoPayGateway->getConfig($resolvedGateway);
        if ($this->tinoPayGateway->resolveQrAccountNumber($cfg) === '') {
            return response()->json(['error' => 'Payment account is not configured'], 503);
        }

        $receivedAccount = $request->input('accountNumber') ?? $request->input('account_number');
        $receivedVirtualAccount = $request->input('virtualAccount') ?? $request->input('virtual_account') ?? $request->input('va');
        $receivedSubAccount = $request->input('subAccount') ?? $request->input('sub_account');

        $accountMatched = $this->tinoPayGateway->matchesConfiguredAccount(
            $cfg,
            is_scalar($receivedAccount) ? (string) $receivedAccount : null,
            is_scalar($receivedVirtualAccount) ? (string) $receivedVirtualAccount : null,
            is_scalar($receivedSubAccount) ? (string) $receivedSubAccount : null
        );

        if (! $accountMatched) {
            $txFallback = $request->input('transaction_id') ?? $request->input('id') ?? $request->input('referenceCode');
            $this->tinoPayGateway->recordAuditLog(
                status: 'error',
                dbStatus: 'unverified',
                message: "Tài khoản / VA nhận tiền trong webhook {$gwLabel} không khớp cấu hình Mây Hẹn",
                orderCode: null,
                amount: is_numeric($request->input('transferAmount') ?? $request->input('amount'))
                    ? (int) ($request->input('transferAmount') ?? $request->input('amount'))
                    : 0,
                transactionId: is_scalar($txFallback) ? (string) $txFallback : null,
                ip: $request->ip(),
                content: is_string($request->input('content')) ? $request->input('content') : '',
                rawPayload: $request->all(),
                gateway: $gwLabel
            );

            return response()->json(['success' => false, 'message' => 'Invalid payment account'], 422);
        }

        $content = $request->input('content') ?? $request->input('description') ?? $request->input('transaction_content') ?? '';
        $rawAmount = $request->input('transferAmount') ?? $request->input('transfer_amount') ?? $request->input('amount') ?? $request->input('amount_in');
        if (! is_string($content) || (! is_int($rawAmount) && ! is_string($rawAmount) && ! is_float($rawAmount))) {
            return response()->json(['success' => false, 'message' => 'Invalid payment data'], 422);
        }

        $amount = $this->tinoPayGateway->parseApiAmountVnd($rawAmount);
        if ($amount === null) {
            return response()->json(['success' => false, 'message' => 'Invalid payment data'], 422);
        }

        $paymentCode = $request->input('code') ?? $request->input('payment_code');
        $orderCode = $this->tinoPayGateway->extractOrderCode(is_string($paymentCode) ? $paymentCode : null, $content);
        $rawTransId = $request->input('transaction_id')
            ?? $request->input('transactionId')
            ?? $request->input('id')
            ?? $request->input('referenceCode')
            ?? $request->input('reference_number');
        $providerTransId = is_scalar($rawTransId) && trim((string) $rawTransId) !== ''
            ? trim((string) $rawTransId)
            : null;

        if (! $orderCode) {
            $mvOrderCode = $this->tinoPayGateway->extractMetaverseOrderCode(is_string($paymentCode) ? $paymentCode : null, $content);
            if ($mvOrderCode) {
                $mvRes = app(MetaverseCommerceService::class)->settleFromWebhook(
                    $mvOrderCode,
                    $amount,
                    $providerTransId
                );

                if ($mvRes['ok']) {
                    $this->tinoPayGateway->invalidateMonthlyUsageCache();
                }

                $mvDbStatus = match (true) {
                    $mvRes['log_level'] === 'success' => 'success',
                    $mvRes['log_level'] === 'info' => 'duplicate',
                    $mvRes['http_status'] === 400 => 'mismatch',
                    $mvRes['http_status'] === 409 => 'duplicate',
                    default => 'pending_review',
                };

                $this->tinoPayGateway->recordAuditLog(
                    status: $mvRes['log_level'],
                    dbStatus: $mvDbStatus,
                    message: $mvRes['message'],
                    orderCode: $mvOrderCode,
                    amount: $amount,
                    transactionId: $providerTransId,
                    ip: $request->ip(),
                    content: $content,
                    rawPayload: $request->all(),
                    gateway: $gwLabel
                );

                return response()->json([
                    'success' => $mvRes['ok'],
                    'message' => $mvRes['message'],
                    'order_code' => $mvOrderCode,
                ], $mvRes['http_status']);
            }

            $cmOrderCode = $this->tinoPayGateway->extractCommunityOrderCode(is_string($paymentCode) ? $paymentCode : null, $content);
            if ($cmOrderCode) {
                $cmRes = app(CommunityPaymentService::class)->settleFromWebhook(
                    $cmOrderCode,
                    $amount,
                    $providerTransId,
                    source: "{$gwLabel}-Webhook"
                );

                if ($cmRes['ok']) {
                    $this->tinoPayGateway->invalidateMonthlyUsageCache();
                }

                $cmDbStatus = match (true) {
                    $cmRes['log_level'] === 'success' => 'success',
                    $cmRes['log_level'] === 'info' => 'duplicate',
                    $cmRes['http_status'] === 400 => 'mismatch',
                    $cmRes['http_status'] === 409 => 'duplicate',
                    default => 'pending_review',
                };

                $this->tinoPayGateway->recordAuditLog(
                    status: $cmRes['log_level'],
                    dbStatus: $cmDbStatus,
                    message: $cmRes['message'],
                    orderCode: $cmOrderCode,
                    amount: $amount,
                    transactionId: $providerTransId,
                    ip: $request->ip(),
                    content: $content,
                    rawPayload: $request->all(),
                    gateway: $gwLabel
                );

                return response()->json([
                    'success' => $cmRes['ok'],
                    'message' => $cmRes['message'],
                    'order_code' => $cmOrderCode,
                ], $cmRes['http_status']);
            }

            // Nhánh thanh toán phí Gian Hàng Đối Tác (mã PS...)
            $psBilling = app(PartnerShopBillingService::class);
            $psCode = $psBilling->extractPartnerShopCode(is_string($paymentCode) ? $paymentCode : null, $content);
            if ($psCode) {
                $txDateRaw = $request->input('transactionDate') ?: $request->input('transaction_date');
                $verifiedPaidAt = null;
                if (is_string($txDateRaw) && trim($txDateRaw) !== '') {
                    try {
                        $verifiedPaidAt = Carbon::parse(trim($txDateRaw), PartnerShop::TIMEZONE)->utc();
                    } catch (\Throwable) {
                        $verifiedPaidAt = null;
                    }
                }

                $psRes = $psBilling->settlePayment(
                    requestCode: $psCode,
                    receivedAmountVnd: $amount,
                    providerTransactionId: $providerTransId,
                    verifiedPaidAtUtc: $verifiedPaidAt,
                    source: "{$gwLabel}-Webhook",
                    rawPayload: $request->all()
                );

                if ($psRes['ok']) {
                    $this->tinoPayGateway->invalidateMonthlyUsageCache();
                }

                $psDbStatus = match (true) {
                    $psRes['log_level'] === 'success' => 'success',
                    $psRes['log_level'] === 'info' => 'duplicate',
                    $psRes['http_status'] === 400 => 'mismatch',
                    $psRes['http_status'] === 409 => 'duplicate',
                    default => 'pending_review',
                };

                $this->tinoPayGateway->recordAuditLog(
                    status: $psRes['log_level'],
                    dbStatus: $psDbStatus,
                    message: $psRes['message'],
                    orderCode: $psCode,
                    amount: $amount,
                    transactionId: $providerTransId,
                    ip: $request->ip(),
                    content: $content,
                    rawPayload: $request->all(),
                    gateway: $gwLabel
                );

                return response()->json([
                    'success' => $psRes['ok'],
                    'message' => $psRes['message'],
                    'order_code' => $psCode,
                ], $psRes['http_status']);
            }

            $this->tinoPayGateway->recordAuditLog(
                status: 'warning',
                dbStatus: 'pending_review',
                message: "Không tìm thấy mã đơn hàng trong nội dung chuyển khoản {$gwLabel}",
                orderCode: null,
                amount: $amount,
                transactionId: $providerTransId,
                ip: $request->ip(),
                content: $content,
                rawPayload: $request->all(),
                gateway: $gwLabel
            );

            return response()->json(['success' => false, 'message' => 'No order code detected in description'], 200);
        }

        $result = app(OrderSettlementService::class)->settleFromWebhook(
            $orderCode,
            $amount,
            $providerTransId
        );

        if ($result['log_level'] === 'success') {
            $this->tinoPayGateway->invalidateMonthlyUsageCache();
        }

        $dbStatus = match (true) {
            $result['log_level'] === 'success' => 'success',
            $result['log_level'] === 'info' => 'duplicate',
            $result['http_status'] === 400 => 'mismatch',
            $result['http_status'] === 409 => 'duplicate',
            default => 'pending_review',
        };

        $this->tinoPayGateway->recordAuditLog(
            status: $result['log_level'],
            dbStatus: $dbStatus,
            message: $result['log_message'],
            orderCode: $orderCode,
            amount: $amount,
            transactionId: $providerTransId,
            ip: $request->ip(),
            content: $content,
            rawPayload: $request->all(),
            gateway: $gwLabel
        );

        return response()->json($result['payload'], $result['http_status']);
    }

    /**
     * Màn hình Onboarding Khởi Đầu Thành Công Sau Thanh Toán (Bắt buộc chính chủ hoặc Admin).
     */
    public function firstSuccess(Request $request, string $orderCode, PostPaymentOnboardingService $service): View
    {
        $order = Order::with(['plan', 'invitation.wedding'])
            ->where('order_code', strtoupper($orderCode))
            ->firstOrFail();

        $user = $request->user();
        abort_unless($user && ($order->user_id === $user->id || $user->isAdmin()), 403);

        if (! $order->checkout_token) {
            $order->forceFill(['checkout_token' => bin2hex(random_bytes(32))])->save();
        }

        $guide = $service->getOnboardingGuide($order);

        return view('client.pages.checkout-first-success', [
            'order' => $order,
            'guide' => $guide,
        ]);
    }

    /**
     * Kiểm tra tính hợp lệ và tính mức giảm của mã ưu đãi (Wave 06 - ADM-A11).
     */
    public function applyCoupon(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->input('code', '')));
        $planId = $request->input('plan_id');

        if ($code === '' || ! $planId) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng cung cấp mã ưu đãi và gói dịch vụ hợp lệ.',
            ], 422);
        }

        $plan = Plan::where('is_active', true)->find($planId);
        if (! $plan) {
            return response()->json([
                'success' => false,
                'message' => 'Gói dịch vụ không tồn tại hoặc đã tạm dừng.',
            ], 404);
        }

        $coupon = Coupon::where('code', $code)->first();
        if (! $coupon || ! $coupon->isValid($plan->price)) {
            return response()->json([
                'success' => false,
                'message' => 'Mã giảm giá không hợp lệ, đã hết hạn hoặc chưa đạt điều kiện đơn hàng.',
            ], 422);
        }

        $discount = (int) $coupon->calculateDiscount($plan->price);
        $finalAmount = max(0, (int) $plan->price - $discount);

        return response()->json([
            'success' => true,
            'coupon' => [
                'code' => $coupon->code,
                'name' => $coupon->name,
                'discount_type' => $coupon->discount_type,
                'discount_value' => $coupon->discount_value,
                'discount_amount' => $discount,
                'final_amount' => $finalAmount,
                'formatted_discount' => number_format($discount, 0, ',', '.').'đ',
                'formatted_final_amount' => number_format($finalAmount, 0, ',', '.').'đ',
            ],
            'message' => "Áp dụng mã ưu đãi \"{$coupon->code}\" thành công! Giảm ".number_format($discount, 0, ',', '.').'đ',
        ]);
    }

    /**
     * Xác minh quyền truy cập API trạng thái / đối soát phiên thanh toán:
     * - Admin luôn có quyền.
     * - Mọi yêu cầu từ khách hàng hoặc người thanh toán hộ BẮT BUỘC mang đúng checkout_token 256-bit của đơn hàng.
     */
    protected function canAccessOrderCheckout(Order $order, ?User $user, Request $request): bool
    {
        if ($user && $user->isAdmin()) {
            return true;
        }

        $providedToken = $request->header('X-Checkout-Token')
            ?? $request->input('checkout_token')
            ?? $request->query('token');

        return $order->hasValidCheckoutToken(is_string($providedToken) ? $providedToken : null);
    }

    /**
     * @return array{duration_months: int, duration_days: int, max_invitations: int}
     */
    protected function resolvePlanRule(Plan $plan, string $normalizedPlanSlug): array
    {
        if (in_array($normalizedPlanSlug, ['plus', 'pro'], true)) {
            $rule = $this->planAccess->getPlanRule($normalizedPlanSlug);

            return [
                'duration_months' => $rule['duration_months'],
                'duration_days' => $rule['duration_days'],
                'max_invitations' => $rule['max_invitations'],
            ];
        }

        return [
            'duration_months' => max(1, (int) round(($plan->duration_days ?: 180) / 30)),
            'duration_days' => (int) ($plan->duration_days ?: 180),
            'max_invitations' => (int) ($plan->max_invitations ?: 1),
        ];
    }

    /**
     * Thông điệp tiêu chuẩn khi phiên thanh toán đã bị hủy, hết hạn hoặc hoàn tiền.
     *
     * @return array{0: string, 1: string}
     */
    protected function resolveTerminatedSessionCopy(Order $order, bool $isSharedPayerView): array
    {
        $sharedHint = $isSharedPayerView
            ? ' Vui lòng KHÔNG chuyển khoản cho mã đơn này; hãy liên hệ chủ tài khoản để nhận đường dẫn thanh toán mới nếu cần.'
            : ' Vui lòng KHÔNG chuyển khoản cho mã đơn này; bạn có thể quay lại bảng giá để khởi tạo phiên thanh toán mới bất cứ lúc nào.';

        if ($order->status === 'refunded') {
            return [
                'Đơn Hàng Đã Được Hoàn Tiền',
                "Đơn hàng #{$order->order_code} đã được hoàn tiền và chấm dứt hiệu lực.{$sharedHint}",
            ];
        }

        if ($order->status === 'failed') {
            return [
                'Phiên Thanh Toán Không Còn Hiệu Lực',
                "Đơn hàng #{$order->order_code} đã chuyển sang trạng thái thất bại và bị đóng.{$sharedHint}",
            ];
        }

        return [
            'Phiên Thanh Toán Đã Bị Hủy',
            "Phiên thanh toán #{$order->order_code} đã bị chủ tài khoản hủy hoặc đã quá thời hạn 30 phút.{$sharedHint}",
        ];
    }

    /**
     * Che bớt địa chỉ email chủ tài khoản khi hiển thị trên link thanh toán chia sẻ cho người trả hộ.
     */
    protected function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local, 'UTF-8')), 'UTF-8');

        return $visible.'***@'.$domain;
    }

    /**
     * Chuẩn hóa payload trả về sau khi khởi tạo hoặc khôi phục phiên thanh toán.
     *
     * @param  array<string, string>  $cfg
     * @return array<string, mixed>
     */
    protected function formatCheckoutResponse(
        Order $order,
        int $originalAmount,
        int $discountAmount,
        ?string $appliedCouponCode,
        array $cfg,
        bool $includeOwnerSuccessUrl = true
    ): array {
        $qr = $this->tinoPayGateway->buildQrPayload($order, $cfg);
        $expiresAt = $order->checkout_expires_at ?? now()->addMinutes(self::CHECKOUT_SESSION_MINUTES);
        $remainingSeconds = max(0, (int) now()->diffInSeconds($expiresAt, false));

        return [
            'success' => true,
            'gateway' => $cfg['gateway'],
            'gateway_label' => $cfg['gateway_label'],
            'order_code' => $order->order_code,
            'checkout_token' => $order->checkout_token,
            'session_url' => route('checkout.session', [
                'orderCode' => $order->order_code,
                'token' => $order->checkout_token,
            ]),
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in_seconds' => $remainingSeconds,
            'original_amount' => $originalAmount,
            'discount_amount' => $discountAmount,
            'coupon_code' => $appliedCouponCode,
            'amount' => $order->amount,
            'formatted_amount' => number_format($order->amount, 0, ',', '.').'đ',
            'vietqr_url' => $qr['vietqr_url'],
            'tinopay_qr_url' => $qr['tinopay_qr_url'],
            'qr_fallback_url' => $qr['qr_fallback_url'],
            'sepay_qr_url' => $qr['sepay_qr_url'],
            'bank_info' => $qr['bank_info'],
            'status_url' => route('checkout.status', $order->order_code),
            'verify_url' => route('checkout.verify', $order->order_code),
            'success_url' => $includeOwnerSuccessUrl ? route('checkout.first_success', $order->order_code) : null,
            'can_manual_verify' => $this->tinoPayGateway->canQueryApi($cfg),
        ];
    }

    /**
     * Proxy SVG VietQR của TinoPay và nhúng trực tiếp các logo (VietQR, Napas 247, Ngân hàng) dạng base64 data URI.
     * Khắc phục triệt để lỗi trình duyệt chặn tài nguyên ảnh ngoài (<image href="https://tino.vn/assets/...">)
     * bên trong thẻ <img src="...svg">.
     */
    public function tinopayQrImage(Request $request): Response|RedirectResponse
    {
        $bank = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('bank', 'BIDV')) ?? 'BIDV');
        $acc = preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('acc', '')) ?? '';
        $template = $this->tinoPayGateway->normalizeTinoPayQrTemplate((string) $request->query('template', 'compact'));
        $amount = max(0, (int) $request->query('amount', 0));
        $des = mb_substr(trim((string) $request->query('des', '')), 0, 50);
        $holder = mb_substr(trim((string) $request->query('holder', '')), 0, 120);
        $shop = mb_substr(trim((string) $request->query('shop', '')), 0, 120);

        if ($bank === '' || $acc === '') {
            abort(404);
        }

        $params = [
            'bank' => $bank,
            'acc' => $acc,
            'template' => $template,
        ];
        if ($amount > 0) {
            $params['amount'] = $amount;
        }
        if ($des !== '') {
            $params['des'] = $des;
        }
        if ($holder !== '') {
            $params['holder'] = $holder;
        }
        if ($shop !== '') {
            $params['shop'] = $shop;
        }

        $upstreamUrl = TinoPayGatewayService::DEFAULT_TINOPAY_QR_IMAGE_URL.'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        $fallbackTpl = match ($template) {
            'standee' => 'print',
            'qronly' => 'qr_only',
            default => 'compact2',
        };
        $fallbackUrl = 'https://img.vietqr.io/image/'
            .rawurlencode($bank).'-'
            .rawurlencode($acc).'-'
            .rawurlencode($fallbackTpl).'.png?'
            .http_build_query([
                'amount' => $amount,
                'addInfo' => $des,
                'accountName' => $holder,
            ]);

        try {
            $resp = Http::timeout(6)
                ->connectTimeout(3)
                ->withHeaders(['Accept' => 'image/svg+xml,image/*'])
                ->get($upstreamUrl);

            $svg = (string) $resp->body();
            if (! $resp->successful() || ! str_contains($svg, '<svg')) {
                return redirect()->away($fallbackUrl);
            }

            // Nhúng toàn bộ ảnh logo thuộc domain chính thức https://tino.vn/assets/ thành data URI (cache 7 ngày)
            $inlinedSvg = (string) preg_replace_callback(
                '/\b(href|xlink:href)=["\'](https:\/\/tino\.vn\/assets\/[A-Za-z0-9._\-\/]+)["\']/i',
                static function (array $matches): string {
                    $attr = $matches[1];
                    $assetUrl = $matches[2];
                    $cacheKey = 'mayhen_tinopay_qr_logo_'.sha1($assetUrl);

                    $dataUri = Cache::remember($cacheKey, now()->addDays(7), static function () use ($assetUrl): ?string {
                        try {
                            $imgResp = Http::timeout(5)->connectTimeout(3)->get($assetUrl);
                            if (! $imgResp->successful()) {
                                return null;
                            }
                            $bytes = $imgResp->body();
                            if ($bytes === '' || strlen($bytes) > 512 * 1024) {
                                return null;
                            }
                            $mime = strtolower(trim(explode(';', (string) $imgResp->header('Content-Type', 'image/png'))[0]));
                            if (! in_array($mime, ['image/png', 'image/jpeg', 'image/jpg', 'image/webp', 'image/svg+xml'], true)) {
                                return null;
                            }
                            if ($mime === 'image/jpg') {
                                $mime = 'image/jpeg';
                            }

                            return 'data:'.$mime.';base64,'.base64_encode($bytes);
                        } catch (\Throwable) {
                            return null;
                        }
                    });

                    return is_string($dataUri) && $dataUri !== ''
                        ? $attr.'="'.$dataUri.'"'
                        : $matches[0];
                },
                $svg
            );

            return response($inlinedSvg, 200, [
                'Content-Type' => 'image/svg+xml; charset=UTF-8',
                'Cache-Control' => 'public, max-age=1800',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Throwable) {
            return redirect()->away($fallbackUrl);
        }
    }
}
