<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopOrder;
use App\Services\PartnerShop\PartnerShopCartOrderService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerShopCartController extends Controller
{
    public function __construct(
        protected PartnerShopCartOrderService $cartService,
        protected PartnerShopEntitlementService $entitlement
    ) {}

    /**
     * GET /shops/{shopSlug}/cart — Giỏ hàng riêng đồng bộ 100% giao diện & mẫu của gian hàng.
     */
    public function shopCart(string $shopSlug): View
    {
        $shop = $this->resolvePublicShopOrAbort($shopSlug);
        $inspection = $this->cartService->inspectCart();
        $shopGroups = array_values(array_filter(
            $inspection['groups'],
            static fn (array $g): bool => (int) ($g['shop_id'] ?? 0) === (int) $shop->id
        ));

        $shopTotal = 0;
        $shopItemCount = 0;
        $hasUnavailable = false;
        foreach ($shopGroups as $g) {
            $shopTotal += (int) ($g['available_subtotal_vnd'] ?? 0);
            foreach ($g['lines'] ?? [] as $line) {
                $shopItemCount += (int) ($line['quantity'] ?? 0);
                if (! empty($line['unavailable'])) {
                    $hasUnavailable = true;
                }
            }
        }

        return view('client.pages.partner-shop.cart', [
            'shop' => $shop,
            'groups' => $shopGroups,
            'totalAvailableVnd' => $shopTotal,
            'hasAnyUnavailable' => $hasUnavailable,
            'cartCount' => $shopItemCount,
        ]);
    }

    /**
     * GET /shops-cart — Giỏ hàng tổng hợp (giữ tương thích ngược cho nhiều gian hàng).
     */
    public function index(): View
    {
        $inspection = $this->cartService->inspectCart();

        return view('client.pages.partner-shop.cart', [
            'shop' => null,
            'groups' => $inspection['groups'],
            'totalAvailableVnd' => $inspection['total_available_vnd'],
            'hasAnyUnavailable' => $inspection['has_any_unavailable'],
            'cartCount' => $this->cartService->cartItemCount(),
        ]);
    }

    /**
     * POST /shops/{shopSlug}/cart/add hoặc /shops-cart/add
     */
    public function add(Request $request, ?string $shopSlug = null): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'variant_label' => ['nullable', 'string', 'max:120'],
            'buy_now' => ['nullable', 'boolean'],
        ]);

        $this->cartService->addToCart(
            productId: (int) $validated['product_id'],
            quantity: (int) ($validated['quantity'] ?? 1),
            variantLabel: $validated['variant_label'] ?? null
        );

        if ($request->boolean('buy_now')) {
            $redirect = $shopSlug
                ? route('partner_shops.shop_cart', $shopSlug)
                : route('partner_shops.cart.index');

            return redirect($redirect)
                ->with('success', 'Đã thêm sản phẩm vào giỏ hàng. Vui lòng điền thông tin giao hàng để gửi đơn.');
        }

        return back()->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    /**
     * POST /shops/{shopSlug}/cart/update hoặc /shops-cart/update
     */
    public function update(Request $request, ?string $shopSlug = null): RedirectResponse
    {
        $validated = $request->validate([
            'line_key' => ['required', 'string', 'max:160'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $this->cartService->updateQuantity($validated['line_key'], (int) $validated['quantity']);

        $redirect = $shopSlug
            ? route('partner_shops.shop_cart', $shopSlug)
            : route('partner_shops.cart.index');

        return redirect($redirect)->with('success', 'Đã cập nhật giỏ hàng.');
    }

    /**
     * POST /shops/{shopSlug}/cart/remove hoặc /shops-cart/remove
     */
    public function remove(Request $request, ?string $shopSlug = null): RedirectResponse
    {
        $validated = $request->validate([
            'line_key' => ['required', 'string', 'max:160'],
        ]);

        $this->cartService->removeLine($validated['line_key']);

        $redirect = $shopSlug
            ? route('partner_shops.shop_cart', $shopSlug)
            : route('partner_shops.cart.index');

        return redirect($redirect)->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    /**
     * POST /shops/{shopSlug}/cart/checkout hoặc /shops-cart/checkout
     */
    public function checkout(Request $request, ?string $shopSlug = null): RedirectResponse
    {
        $validated = $request->validate([
            'shop_id' => ['required', 'integer', 'min:1'],
            'buyer_name' => ['required', 'string', 'max:160'],
            'buyer_phone' => ['required', 'string', 'max:30'],
            'buyer_email' => ['nullable', 'email', 'max:160'],
            'shipping_address' => ['required', 'string', 'max:400'],
            'buyer_note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:cod,bank_transfer'],
        ], [
            'buyer_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'buyer_phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
        ]);

        $shopId = (int) $validated['shop_id'];
        if ($shopSlug !== null) {
            $shop = $this->resolvePublicShopOrAbort($shopSlug);
            $shopId = (int) $shop->id;
        }

        $order = $this->cartService->placeOrderForShop(
            shopId: $shopId,
            buyerData: $validated,
            buyer: $request->user()
        );

        if ($shopSlug !== null) {
            return redirect()->route('partner_shops.shop_order_confirmation', [$shopSlug, $order->order_code])
                ->with('success', "Đã gửi đơn hàng #{$order->order_code} thành công tới gian hàng {$order->shop_name_snapshot}.");
        }

        return redirect()->route('partner_shops.cart.order_confirmation', $order->order_code)
            ->with('success', "Đã gửi đơn hàng #{$order->order_code} thành công tới gian hàng {$order->shop_name_snapshot}.");
    }

    /**
     * GET /shops/{shopSlug}/orders/{orderCode} — Trang xác nhận đơn đồng bộ giao diện gian hàng.
     */
    public function shopOrderConfirmation(Request $request, string $shopSlug, string $orderCode): View
    {
        $shop = $this->resolvePublicShopOrAbort($shopSlug);
        $order = PartnerShopOrder::with('items')
            ->where('partner_shop_id', $shop->id)
            ->where('order_code', $orderCode)
            ->firstOrFail();

        if ($order->buyer_user_id !== null) {
            $user = $request->user();
            if (! $user || ((int) $user->id !== (int) $order->buyer_user_id && ! $user->isAdmin())) {
                abort(403);
            }
        }

        return view('client.pages.partner-shop.order-confirmation', [
            'shop' => $shop,
            'order' => $order,
            'cartCount' => 0,
        ]);
    }

    /**
     * GET /shops-cart/don-hang/{orderCode} — Giữ tương thích ngược.
     */
    public function orderConfirmation(Request $request, string $orderCode): View
    {
        $order = PartnerShopOrder::with(['items', 'shop'])->where('order_code', $orderCode)->firstOrFail();

        if ($order->buyer_user_id !== null) {
            $user = $request->user();
            if (! $user || ((int) $user->id !== (int) $order->buyer_user_id && ! $user->isAdmin())) {
                abort(403);
            }
        }

        return view('client.pages.partner-shop.order-confirmation', [
            'shop' => $order->shop,
            'order' => $order,
            'cartCount' => $this->cartService->cartItemCount(),
        ]);
    }

    /**
     * GET /tai-khoan/don-hang-gian-hang
     */
    public function buyerOrders(Request $request): View
    {
        $orders = PartnerShopOrder::with('items')
            ->where('buyer_user_id', $request->user()->id)
            ->latest('id')
            ->paginate(15);

        return view('client.pages.partner-shop.buyer-orders', [
            'orders' => $orders,
        ]);
    }

    protected function resolvePublicShopOrAbort(string $shopSlug): PartnerShop
    {
        $shop = PartnerShop::query()->where('slug', $shopSlug)->first();
        if (! $shop || ! $this->entitlement->isShopPublic($shop)) {
            abort(404);
        }

        return $shop;
    }
}
