<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PartnerShopOrder;
use App\Services\PartnerShop\PartnerShopCartOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerShopCartController extends Controller
{
    public function __construct(
        protected PartnerShopCartOrderService $cartService
    ) {}

    /**
     * GET /shops-cart — Giỏ hàng chia nhóm theo từng gian hàng đối tác.
     */
    public function index(): View
    {
        $inspection = $this->cartService->inspectCart();

        return view('client.pages.partner-shop.cart', [
            'groups' => $inspection['groups'],
            'totalAvailableVnd' => $inspection['total_available_vnd'],
            'hasAnyUnavailable' => $inspection['has_any_unavailable'],
            'cartCount' => $this->cartService->cartItemCount(),
        ]);
    }

    /**
     * POST /shops-cart/add — Thêm sản phẩm vào giỏ hàng (hoặc Mua ngay).
     */
    public function add(Request $request): RedirectResponse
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
            return redirect()->route('partner_shops.cart.index')
                ->with('success', 'Đã thêm sản phẩm vào giỏ hàng. Vui lòng điền thông tin giao hàng để gửi đơn.');
        }

        return back()->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    /**
     * POST /shops-cart/update — Cập nhật số lượng dòng hàng.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'line_key' => ['required', 'string', 'max:160'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $this->cartService->updateQuantity($validated['line_key'], (int) $validated['quantity']);

        return redirect()->route('partner_shops.cart.index')->with('success', 'Đã cập nhật giỏ hàng.');
    }

    /**
     * POST /shops-cart/remove — Xóa một dòng khỏi giỏ (kể cả dòng "Hiện không thể đặt mua").
     */
    public function remove(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'line_key' => ['required', 'string', 'max:160'],
        ]);

        $this->cartService->removeLine($validated['line_key']);

        return redirect()->route('partner_shops.cart.index')->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    /**
     * POST /shops-cart/checkout — Đặt hàng riêng theo từng gian hàng (shop_id).
     */
    public function checkout(Request $request): RedirectResponse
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

        $order = $this->cartService->placeOrderForShop(
            shopId: (int) $validated['shop_id'],
            buyerData: $validated,
            buyer: $request->user()
        );

        return redirect()->route('partner_shops.cart.order_confirmation', $order->order_code)
            ->with('success', "Đã gửi đơn hàng #{$order->order_code} thành công tới gian hàng {$order->shop_name_snapshot}.");
    }

    /**
     * GET /shops-cart/don-hang/{orderCode} — Trang xác nhận sau khi đặt hàng.
     */
    public function orderConfirmation(Request $request, string $orderCode): View
    {
        $order = PartnerShopOrder::with('items')->where('order_code', $orderCode)->firstOrFail();

        // Nếu đơn gắn với tài khoản người mua, chỉ chính người mua (hoặc admin) mới được xem
        if ($order->buyer_user_id !== null) {
            $user = $request->user();
            if (! $user || ((int) $user->id !== (int) $order->buyer_user_id && ! $user->isAdmin())) {
                abort(403);
            }
        }

        return view('client.pages.partner-shop.order-confirmation', [
            'order' => $order,
            'cartCount' => $this->cartService->cartItemCount(),
        ]);
    }

    /**
     * GET /tai-khoan/don-hang-gian-hang — Lịch sử đơn mua của khách hàng (chỉ xem đơn của chính mình).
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
}
