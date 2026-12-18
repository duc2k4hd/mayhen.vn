<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Models\PartnerShop;
use App\Models\PartnerShopOrder;
use App\Models\PartnerShopOrderItem;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopPeriod;
use App\Models\PartnerShopProduct;
use Illuminate\Support\Carbon;

/**
 * Thống kê hoạt động cho Partner Center (cô lập theo từng gian hàng)
 * và Dashboard quản trị toàn hệ thống Admin (phân tách rõ phí thuê gian hàng vs doanh thu bán hàng).
 */
class PartnerShopAnalyticsService
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement
    ) {}

    /**
     * Số liệu tổng quan + biểu đồ doanh thu/đơn hàng cho 1 gian hàng cụ thể.
     *
     * @return array<string, mixed>
     */
    public function getPartnerMetrics(PartnerShop $shop, string $range = '30d', ?string $fromDate = null, ?string $toDate = null): array
    {
        $nowVn = now()->setTimezone(PartnerShop::TIMEZONE);
        [$start, $end] = $this->resolveDateRange($nowVn, $range, $fromDate, $toDate);

        // Đơn hàng thuộc riêng gian hàng này
        $orderAgg = PartnerShopOrder::query()
            ->where('partner_shop_id', $shop->id)
            ->selectRaw('COUNT(*) as total_orders')
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as new_orders")
            ->selectRaw("SUM(CASE WHEN status IN ('confirmed', 'shipping') THEN 1 ELSE 0 END) as processing_orders")
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders")
            ->selectRaw("SUM(CASE WHEN status IN ('cancelled', 'refunded') THEN 1 ELSE 0 END) as cancelled_orders")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'completed' THEN total_vnd ELSE 0 END), 0) as completed_revenue_vnd")
            ->selectRaw("COALESCE(SUM(CASE WHEN status IN ('pending', 'confirmed', 'shipping') THEN total_vnd ELSE 0 END), 0) as pending_revenue_vnd")
            ->first();

        // Sản phẩm thuộc riêng gian hàng này
        $products = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->get(['id', 'status', 'is_draft', 'stock_quantity', 'low_stock_threshold', 'variants_json', 'view_count']);

        $activeCount = 0;
        $hiddenCount = 0;
        $draftCount = 0;
        $outOfStockCount = 0;
        $lowStockCount = 0;
        $productViews = 0;

        foreach ($products as $p) {
            $productViews += (int) $p->view_count;
            $stock = $p->effectiveStock();
            $threshold = max(1, (int) ($p->low_stock_threshold ?: 5));
            if ($p->is_draft || $p->status === PartnerShopProduct::STATUS_DRAFT) {
                $draftCount++;
            } elseif ($p->status === PartnerShopProduct::STATUS_ACTIVE) {
                $activeCount++;
            } else {
                $hiddenCount++;
            }
            if ($stock <= 0) {
                $outOfStockCount++;
            } elseif ($stock <= $threshold) {
                $lowStockCount++;
            }
        }

        // Top sản phẩm bán chạy trong gian hàng
        $topProducts = PartnerShopOrderItem::query()
            ->join('partner_shop_orders', 'partner_shop_orders.id', '=', 'partner_shop_order_items.partner_shop_order_id')
            ->where('partner_shop_orders.partner_shop_id', $shop->id)
            ->whereNotIn('partner_shop_orders.status', [PartnerShopOrder::STATUS_CANCELLED, PartnerShopOrder::STATUS_REFUNDED])
            ->groupBy('partner_shop_order_items.partner_shop_product_id', 'partner_shop_order_items.product_name_snapshot')
            ->selectRaw('partner_shop_order_items.partner_shop_product_id as product_id, partner_shop_order_items.product_name_snapshot as name, SUM(partner_shop_order_items.quantity) as total_qty, SUM(partner_shop_order_items.line_total_vnd) as total_vnd')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // Chuỗi biểu đồ theo ngày trong khoảng lọc
        $ordersInRange = PartnerShopOrder::query()
            ->where('partner_shop_id', $shop->id)
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->get(['created_at', 'status', 'total_vnd']);

        $seriesMap = [];
        $cursor = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();
        $maxPoints = 90;
        $stepDays = max(1, (int) ceil(($cursor->diffInDays($endDay) + 1) / $maxPoints));

        while ($cursor->lessThanOrEqualTo($endDay)) {
            $key = $cursor->format('Y-m-d');
            $seriesMap[$key] = [
                'date' => $cursor->format('d/m'),
                'orders' => 0,
                'revenue_vnd' => 0,
            ];
            $cursor->addDays($stepDays);
        }

        foreach ($ordersInRange as $o) {
            $dayKey = $o->created_at?->copy()->setTimezone(PartnerShop::TIMEZONE)->format('Y-m-d');
            if ($dayKey === null) {
                continue;
            }
            if (! isset($seriesMap[$dayKey])) {
                // Gộp vào bucket gần nhất khi stepDays > 1
                $keys = array_keys($seriesMap);
                $bucket = $keys[0] ?? $dayKey;
                foreach ($keys as $k) {
                    if ($k <= $dayKey) {
                        $bucket = $k;
                    }
                }
                $dayKey = $bucket;
            }
            if (isset($seriesMap[$dayKey])) {
                $seriesMap[$dayKey]['orders']++;
                if ($o->status === PartnerShopOrder::STATUS_COMPLETED) {
                    $seriesMap[$dayKey]['revenue_vnd'] += (int) $o->total_vnd;
                }
            }
        }

        return [
            'range' => $range,
            'from_date' => $start->format('Y-m-d'),
            'to_date' => $end->format('Y-m-d'),
            'orders' => [
                'total' => (int) ($orderAgg->total_orders ?? 0),
                'new' => (int) ($orderAgg->new_orders ?? 0),
                'processing' => (int) ($orderAgg->processing_orders ?? 0),
                'completed' => (int) ($orderAgg->completed_orders ?? 0),
                'cancelled' => (int) ($orderAgg->cancelled_orders ?? 0),
            ],
            'revenue' => [
                'completed_vnd' => (int) ($orderAgg->completed_revenue_vnd ?? 0),
                'pending_vnd' => (int) ($orderAgg->pending_revenue_vnd ?? 0),
            ],
            'products' => [
                'total' => $products->count(),
                'active' => $activeCount,
                'hidden' => $hiddenCount,
                'draft' => $draftCount,
                'out_of_stock' => $outOfStockCount,
                'low_stock' => $lowStockCount,
            ],
            'views' => [
                'shop' => (int) $shop->view_count,
                'products' => $productViews,
            ],
            'top_products' => $topProducts,
            'chart' => array_values($seriesMap),
        ];
    }

    /**
     * Số liệu thống kê toàn bộ đối tác cho Admin (Mục 14).
     * Phân biệt rõ: Doanh thu phí thuê gian hàng (của website) vs Doanh thu bán sản phẩm (của đối tác).
     *
     * @return array<string, mixed>
     */
    public function getAdminGlobalAnalytics(): array
    {
        $now = $this->entitlement->nowUtc();
        $shops = PartnerShop::query()->whereNull('deleted_at')->get();

        $total = $shops->count();
        $inTrial = 0;
        $activePaid = 0;
        $expiringSoon = 0;
        $expired = 0;
        $locked = 0;
        $convertedFromTrial = 0;

        foreach ($shops as $shop) {
            $status = $this->entitlement->resolveStatus($shop, $now);
            if ($shop->is_locked) {
                $locked++;
            }
            if ($status['code'] === 'trial') {
                $inTrial++;
            } elseif ($status['code'] === 'active_paid') {
                $activePaid++;
            } elseif ($status['code'] === 'expired') {
                $expired++;
            }

            if ($status['is_public'] && $status['remaining_seconds'] > 0 && $status['remaining_seconds'] <= 7 * 86400) {
                $expiringSoon++;
            }

            if ($shop->current_period_starts_at !== null) {
                $convertedFromTrial++;
            }
        }

        // Phí dịch vụ thuê gian hàng (doanh thu nền tảng)
        $paidPayments = PartnerShopPayment::query()->where('status', PartnerShopPayment::STATUS_PAID);
        $platformFeeRevenueTotal = (int) (clone $paidPayments)->sum('amount_vnd');
        $renewalCount = (int) (clone $paidPayments)->count();

        $nowVn = now()->setTimezone(PartnerShop::TIMEZONE);
        $feeMonth = (int) PartnerShopPayment::query()
            ->where('status', PartnerShopPayment::STATUS_PAID)
            ->where('paid_at', '>=', $nowVn->copy()->startOfMonth())
            ->sum('amount_vnd');
        $feeQuarter = (int) PartnerShopPayment::query()
            ->where('status', PartnerShopPayment::STATUS_PAID)
            ->where('paid_at', '>=', $nowVn->copy()->startOfQuarter())
            ->sum('amount_vnd');
        $feeYear = (int) PartnerShopPayment::query()
            ->where('status', PartnerShopPayment::STATUS_PAID)
            ->where('paid_at', '>=', $nowVn->copy()->startOfYear())
            ->sum('amount_vnd');

        $pendingReconcile = PartnerShopPayment::query()
            ->whereIn('status', [PartnerShopPayment::STATUS_PENDING, PartnerShopPayment::STATUS_AMOUNT_MISMATCH])
            ->count();

        // Tỷ lệ chuyển đổi & gia hạn
        $conversionRate = $total > 0 ? round(($convertedFromTrial / $total) * 100, 1) : 0.0;
        $shopsWithMultiplePaidPeriods = (int) PartnerShopPeriod::query()
            ->whereIn('source', [PartnerShopPeriod::SOURCE_PAYMENT, PartnerShopPeriod::SOURCE_MANUAL_ADMIN])
            ->select('partner_shop_id')
            ->groupBy('partner_shop_id')
            ->havingRaw('COUNT(*) >= 2')
            ->get()
            ->count();
        $renewalRate = $convertedFromTrial > 0 ? round(($shopsWithMultiplePaidPeriods / $convertedFromTrial) * 100, 1) : 0.0;

        // Doanh thu bán sản phẩm thuộc đối tác (GMV — tách bạch với phí gian hàng)
        $partnerGmvTotal = (int) PartnerShopOrder::query()
            ->where('status', PartnerShopOrder::STATUS_COMPLETED)
            ->sum('total_vnd');
        $partnerOrdersTotal = PartnerShopOrder::query()->count();
        $partnerProductsTotal = PartnerShopProduct::query()->count();

        // Top gian hàng hoạt động hiệu quả
        $topShops = PartnerShop::query()
            ->whereNull('deleted_at')
            ->withCount(['products', 'orders'])
            ->withSum(['orders as gmv_vnd' => static fn ($q) => $q->where('status', PartnerShopOrder::STATUS_COMPLETED)], 'total_vnd')
            ->withSum(['payments as fee_paid_vnd' => static fn ($q) => $q->where('status', PartnerShopPayment::STATUS_PAID)], 'amount_vnd')
            ->orderByDesc('gmv_vnd')
            ->limit(10)
            ->get();

        // Đối tác đăng ký mới theo 6 tháng gần nhất
        $monthlyRegistrations = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = $nowVn->copy()->subMonths($i)->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();
            $monthlyRegistrations[] = [
                'month' => $mStart->format('m/Y'),
                'new_shops' => PartnerShop::query()->whereBetween('created_at', [$mStart, $mEnd])->count(),
                'fee_vnd' => (int) PartnerShopPayment::query()
                    ->where('status', PartnerShopPayment::STATUS_PAID)
                    ->whereBetween('paid_at', [$mStart, $mEnd])
                    ->sum('amount_vnd'),
            ];
        }

        return [
            'counts' => [
                'total' => $total,
                'in_trial' => $inTrial,
                'active_paid' => $activePaid,
                'expiring_soon' => $expiringSoon,
                'expired' => $expired,
                'locked' => $locked,
                'pending_reconcile' => $pendingReconcile,
                'renewal_count' => $renewalCount,
                'products_total' => $partnerProductsTotal,
                'orders_total' => $partnerOrdersTotal,
            ],
            'rates' => [
                'trial_to_paid_percent' => $conversionRate,
                'renewal_percent' => $renewalRate,
            ],
            'platform_fee_revenue' => [
                'total_vnd' => $platformFeeRevenueTotal,
                'month_vnd' => $feeMonth,
                'quarter_vnd' => $feeQuarter,
                'year_vnd' => $feeYear,
            ],
            'partner_gmv_vnd' => $partnerGmvTotal,
            'top_shops' => $topShops,
            'monthly_trend' => $monthlyRegistrations,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveDateRange(Carbon $nowVn, string $range, ?string $fromDate, ?string $toDate): array
    {
        if ($range === 'custom' && $fromDate && $toDate) {
            try {
                $s = Carbon::parse($fromDate, PartnerShop::TIMEZONE)->startOfDay();
                $e = Carbon::parse($toDate, PartnerShop::TIMEZONE)->endOfDay();
                if ($s->lessThanOrEqualTo($e) && $s->diffInDays($e) <= 366) {
                    return [$s, $e];
                }
            } catch (\Throwable) {
                // fallback
            }
        }

        return match ($range) {
            'today', '1d' => [$nowVn->copy()->startOfDay(), $nowVn->copy()->endOfDay()],
            '7d', 'week' => [$nowVn->copy()->subDays(6)->startOfDay(), $nowVn->copy()->endOfDay()],
            'year', '365d' => [$nowVn->copy()->startOfYear(), $nowVn->copy()->endOfDay()],
            'month' => [$nowVn->copy()->startOfMonth(), $nowVn->copy()->endOfDay()],
            default => [$nowVn->copy()->subDays(29)->startOfDay(), $nowVn->copy()->endOfDay()],
        };
    }
}
