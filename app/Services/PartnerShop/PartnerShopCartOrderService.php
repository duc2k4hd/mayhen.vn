<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Models\PartnerShop;
use App\Models\PartnerShopOrder;
use App\Models\PartnerShopProduct;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý giỏ hàng (nhóm theo từng gian hàng) & đặt hàng trực tiếp trên gian hàng đối tác.
 * Luôn kiểm tra lại quyền bán, biến thể và tồn kho tại máy chủ trước khi thêm vào giỏ và trước khi chốt đơn.
 */
class PartnerShopCartOrderService
{
    private const SESSION_KEY = 'mayhen_partner_shop_cart_v1';

    public function __construct(
        protected PartnerShopEntitlementService $entitlement
    ) {}

    /**
     * @return array<string, array{product_id: int, variant_label: ?string, quantity: int}>
     */
    public function rawCart(): array
    {
        $cart = Session::get(self::SESSION_KEY, []);

        return is_array($cart) ? $cart : [];
    }

    public function cartItemCount(): int
    {
        $total = 0;
        foreach ($this->rawCart() as $line) {
            $total += max(0, (int) ($line['quantity'] ?? 0));
        }

        return $total;
    }

    public function buildLineKey(int $productId, ?string $variantLabel): string
    {
        return $productId.'::'.trim((string) $variantLabel);
    }

    /**
     * Thêm sản phẩm vào giỏ hàng sau khi kiểm tra quyền bán, biến thể bắt buộc và tồn kho.
     */
    public function addToCart(int $productId, int $quantity = 1, ?string $variantLabel = null, ?Carbon $now = null): void
    {
        $qty = max(1, min(99, $quantity));
        $product = PartnerShopProduct::with('shop')->find($productId);

        if (! $product || ! $this->entitlement->isProductPublic($product, $now)) {
            throw ValidationException::withMessages([
                'product_id' => 'Sản phẩm hiện không thể đặt mua hoặc gian hàng đã hết hạn.',
            ]);
        }

        $cleanVariant = $variantLabel !== null ? trim($variantLabel) : null;
        if ($product->hasVariants()) {
            $validLabels = array_column($product->normalizedVariants(), 'label');
            if ($cleanVariant === null || $cleanVariant === '' || ! in_array($cleanVariant, $validLabels, true)) {
                throw ValidationException::withMessages([
                    'variant_label' => 'Vui lòng chọn đúng phân loại sản phẩm trước khi thêm vào giỏ.',
                ]);
            }
        } else {
            $cleanVariant = null;
        }

        $availableStock = $product->effectiveStock($cleanVariant);
        $cart = $this->rawCart();
        $lineKey = $this->buildLineKey($product->id, $cleanVariant);
        $newQty = (int) ($cart[$lineKey]['quantity'] ?? 0) + $qty;

        if ($availableStock < $newQty) {
            throw ValidationException::withMessages([
                'quantity' => $availableStock <= 0
                    ? 'Sản phẩm hiện đã hết hàng.'
                    : "Số lượng vượt quá tồn kho hiện còn ({$availableStock} sản phẩm).",
            ]);
        }

        $cart[$lineKey] = [
            'product_id' => $product->id,
            'variant_label' => $cleanVariant,
            'quantity' => $newQty,
        ];

        Session::put(self::SESSION_KEY, $cart);
    }

    public function updateQuantity(string $lineKey, int $quantity): void
    {
        $cart = $this->rawCart();
        if (! isset($cart[$lineKey])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$lineKey]);
        } else {
            $cart[$lineKey]['quantity'] = min(99, $quantity);
        }

        Session::put(self::SESSION_KEY, $cart);
    }

    public function removeLine(string $lineKey): void
    {
        $cart = $this->rawCart();
        unset($cart[$lineKey]);
        Session::put(self::SESSION_KEY, $cart);
    }

    /**
     * Nhóm giỏ hàng theo từng gian hàng và đánh dấu rõ dòng không còn khả dụng ("Hiện không thể đặt mua").
     *
     * @return array{
     *     groups: array<int, array{
     *         shop_id: int,
     *         shop_name: string,
     *         shop_slug: string,
     *         shop_public: bool,
     *         available_subtotal_vnd: int,
     *         has_unavailable: bool,
     *         can_checkout: bool,
     *         lines: list<array<string, mixed>>
     *     }>,
     *     total_available_vnd: int,
     *     has_any_unavailable: bool
     * }
     */
    public function inspectCart(?Carbon $now = null): array
    {
        $cart = $this->rawCart();
        if ($cart === []) {
            return ['groups' => [], 'total_available_vnd' => 0, 'has_any_unavailable' => false];
        }

        $productIds = array_values(array_unique(array_map(static fn ($l) => (int) ($l['product_id'] ?? 0), $cart)));
        $products = PartnerShopProduct::with(['shop' => static fn ($q) => $q->withTrashed()])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $groups = [];
        $totalAvailable = 0;
        $hasAnyUnavailable = false;

        foreach ($cart as $lineKey => $rawLine) {
            $productId = (int) ($rawLine['product_id'] ?? 0);
            $variantLabel = $rawLine['variant_label'] ?? null;
            $qty = max(1, (int) ($rawLine['quantity'] ?? 1));
            /** @var PartnerShopProduct|null $product */
            $product = $products->get($productId);

            $shop = $product?->shop;
            $shopId = (int) ($shop?->id ?? 0);
            $shopPublic = $shop ? $this->entitlement->isShopPublic($shop, $now) : false;

            $unavailable = false;
            $reason = null;

            if (! $product || ! $shop || ! $this->entitlement->isProductPublic($product, $now)) {
                $unavailable = true;
                $reason = 'Hiện không thể đặt mua';
            } else {
                $stock = $product->effectiveStock($variantLabel);
                if ($stock < $qty) {
                    $unavailable = true;
                    $reason = $stock <= 0 ? 'Hiện không thể đặt mua (đã hết hàng)' : "Hiện không thể đặt mua (chỉ còn {$stock})";
                }
            }

            $unitPrice = $product ? $product->effectivePrice($variantLabel) : 0;
            $lineTotal = $unitPrice * $qty;

            if (! isset($groups[$shopId])) {
                $groups[$shopId] = [
                    'shop_id' => $shopId,
                    'shop_name' => $shop?->name ?? 'Gian hàng không còn tồn tại',
                    'shop_slug' => $shop?->slug ?? '',
                    'shop_public' => $shopPublic,
                    'available_subtotal_vnd' => 0,
                    'has_unavailable' => false,
                    'can_checkout' => false,
                    'lines' => [],
                ];
            }

            if ($unavailable) {
                $groups[$shopId]['has_unavailable'] = true;
                $hasAnyUnavailable = true;
            } else {
                $groups[$shopId]['available_subtotal_vnd'] += $lineTotal;
                $totalAvailable += $lineTotal;
            }

            $groups[$shopId]['lines'][] = [
                'line_key' => $lineKey,
                'product_id' => $productId,
                'product_name' => $product?->name ?? 'Sản phẩm không còn tồn tại',
                'product_slug' => $product?->slug ?? '',
                'sku' => $product?->sku,
                'thumbnail_url' => $product?->thumbnail_url,
                'variant_label' => $variantLabel,
                'unit_price_vnd' => $unitPrice,
                'quantity' => $qty,
                'line_total_vnd' => $lineTotal,
                'unavailable' => $unavailable,
                'unavailable_reason' => $reason,
            ];
        }

        foreach ($groups as &$group) {
            $group['can_checkout'] = $group['shop_public'] && $group['available_subtotal_vnd'] > 0 && ! $group['has_unavailable'];
        }
        unset($group);

        return [
            'groups' => $groups,
            'total_available_vnd' => $totalAvailable,
            'has_any_unavailable' => $hasAnyUnavailable,
        ];
    }

    /**
     * Chốt đơn hàng cho một gian hàng cụ thể từ giỏ hàng (hoặc Mua ngay).
     * Kiểm tra lại quyền bán + tồn kho ngay trong DB::transaction + lockForUpdate().
     *
     * @param  array{buyer_name: string, buyer_phone: string, buyer_email?: ?string, shipping_address: string, buyer_note?: ?string, payment_method?: string}  $buyerData
     * @param  ?list<array{product_id: int, variant_label: ?string, quantity: int}>  $directItems
     */
    public function placeOrderForShop(
        int $shopId,
        array $buyerData,
        ?User $buyer = null,
        ?array $directItems = null,
        ?Carbon $now = null
    ): PartnerShopOrder {
        $at = $this->entitlement->nowUtc($now);
        $cart = $this->rawCart();

        $targetItems = [];
        $lineKeysToRemove = [];

        if ($directItems !== null) {
            $targetItems = $directItems;
        } else {
            foreach ($cart as $lineKey => $line) {
                $prod = PartnerShopProduct::query()->select(['id', 'partner_shop_id'])->find((int) ($line['product_id'] ?? 0));
                if ($prod && (int) $prod->partner_shop_id === $shopId) {
                    $targetItems[] = [
                        'product_id' => (int) $line['product_id'],
                        'variant_label' => $line['variant_label'] ?? null,
                        'quantity' => max(1, (int) ($line['quantity'] ?? 1)),
                    ];
                    $lineKeysToRemove[] = $lineKey;
                }
            }
        }

        if ($targetItems === []) {
            throw ValidationException::withMessages([
                'shop_id' => 'Không có sản phẩm hợp lệ nào thuộc gian hàng này để đặt hàng.',
            ]);
        }

        $order = DB::transaction(function () use ($shopId, $buyerData, $buyer, $targetItems, $at): PartnerShopOrder {
            /** @var PartnerShop|null $shop */
            $shop = PartnerShop::withTrashed()->where('id', $shopId)->lockForUpdate()->first();

            if (! $shop || ! $this->entitlement->isShopPublic($shop, $at)) {
                throw ValidationException::withMessages([
                    'shop_id' => 'Gian hàng này hiện không thể nhận đơn (đã hết hạn hoặc tạm ngưng). Các sản phẩm hợp lệ của gian hàng khác vẫn được giữ trong giỏ.',
                ]);
            }

            $subtotal = 0;
            $preparedLines = [];

            foreach ($targetItems as $item) {
                /** @var PartnerShopProduct|null $product */
                $product = PartnerShopProduct::query()
                    ->where('id', (int) $item['product_id'])
                    ->where('partner_shop_id', $shop->id)
                    ->lockForUpdate()
                    ->first();

                if (! $product || $product->status !== PartnerShopProduct::STATUS_ACTIVE) {
                    throw ValidationException::withMessages([
                        'items' => 'Một hoặc nhiều sản phẩm hiện không thể đặt mua. Vui lòng cập nhật lại giỏ hàng.',
                    ]);
                }

                $variantLabel = isset($item['variant_label']) && trim((string) $item['variant_label']) !== ''
                    ? trim((string) $item['variant_label'])
                    : null;
                $qty = max(1, (int) $item['quantity']);

                if ($product->hasVariants()) {
                    $variants = $product->normalizedVariants();
                    $matchedIdx = null;
                    foreach ($variants as $idx => $v) {
                        if ($v['label'] === $variantLabel) {
                            $matchedIdx = $idx;
                            break;
                        }
                    }

                    if ($matchedIdx === null) {
                        throw ValidationException::withMessages([
                            'items' => "Phân loại của sản phẩm '{$product->name}' không còn hợp lệ.",
                        ]);
                    }

                    if ($variants[$matchedIdx]['stock_quantity'] < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Sản phẩm '{$product->name}' ({$variantLabel}) không đủ tồn kho.",
                        ]);
                    }

                    $unitPrice = $variants[$matchedIdx]['price_vnd'];
                    $skuSnap = $variants[$matchedIdx]['sku'] !== '' ? $variants[$matchedIdx]['sku'] : $product->sku;
                    $variants[$matchedIdx]['stock_quantity'] -= $qty;
                    $product->update([
                        'variants_json' => $variants,
                        'stock_quantity' => array_sum(array_column($variants, 'stock_quantity')),
                    ]);
                } else {
                    if ($product->stock_quantity < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Sản phẩm '{$product->name}' không đủ tồn kho.",
                        ]);
                    }
                    $unitPrice = $product->price_vnd;
                    $skuSnap = $product->sku;
                    $product->decrement('stock_quantity', $qty);
                }

                $lineTotal = $unitPrice * $qty;
                $subtotal += $lineTotal;

                $preparedLines[] = [
                    'partner_shop_product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'sku_snapshot' => $skuSnap,
                    'variant_label_snapshot' => $variantLabel,
                    'thumbnail_snapshot' => $product->thumbnail_url,
                    'unit_price_vnd' => $unitPrice,
                    'quantity' => $qty,
                    'line_total_vnd' => $lineTotal,
                ];
            }

            $order = PartnerShopOrder::create([
                'order_code' => $this->generateOrderCode($at),
                'partner_shop_id' => $shop->id,
                'buyer_user_id' => $buyer?->id,
                'shop_name_snapshot' => $shop->name,
                'buyer_name' => trim($buyerData['buyer_name']),
                'buyer_phone' => trim($buyerData['buyer_phone']),
                'buyer_email' => ! empty($buyerData['buyer_email']) ? trim((string) $buyerData['buyer_email']) : null,
                'shipping_address' => trim($buyerData['shipping_address']),
                'buyer_note' => ! empty($buyerData['buyer_note']) ? trim((string) $buyerData['buyer_note']) : null,
                'subtotal_vnd' => $subtotal,
                'shipping_fee_vnd' => 0,
                'total_vnd' => $subtotal,
                'status' => PartnerShopOrder::STATUS_PENDING,
                'payment_method' => in_array($buyerData['payment_method'] ?? 'cod', ['cod', 'bank_transfer'], true) ? ($buyerData['payment_method'] ?? 'cod') : 'cod',
                'payment_status' => 'unpaid',
            ]);

            foreach ($preparedLines as $pl) {
                $order->items()->create($pl);
            }

            return $order->load('items');
        });

        // Chỉ gỡ các dòng thuộc gian hàng vừa đặt thành công, giữ nguyên hàng của gian hàng khác trong giỏ
        if ($lineKeysToRemove !== []) {
            foreach ($lineKeysToRemove as $key) {
                unset($cart[$key]);
            }
            Session::put(self::SESSION_KEY, $cart);
        }

        return $order;
    }

    protected function generateOrderCode(Carbon $at): string
    {
        $datePart = $at->copy()->setTimezone(PartnerShop::TIMEZONE)->format('ymd');

        do {
            $code = 'SO'.$datePart.strtoupper(Str::random(6));
        } while (PartnerShopOrder::query()->where('order_code', $code)->exists());

        return $code;
    }
}
