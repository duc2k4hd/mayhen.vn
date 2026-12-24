<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Plan;
use App\Services\AuditLogger;
use App\Services\FeatureAccess;
use App\Services\PlanAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    /**
     * Danh sách gói cước và đăng ký (Wave 06 - ADM-A10).
     */
    public function index(Request $request): View
    {
        $plans = Plan::withCount([
            'orders as total_orders_count',
            'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
        ])
            ->withSum(['orders as paid_revenue' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->orderBy('price', 'asc')
            ->get();

        $stats = [
            'total_plans' => $plans->count(),
            'active_plans' => $plans->where('is_active', true)->count(),
            'total_paid_orders' => Order::where('status', 'paid')->count(),
            'total_revenue' => Order::where('status', 'paid')->sum('amount'),
        ];

        // Promise-to-Proof Monitor (Innovation #6)
        // Đối chiếu tự động giữa dữ liệu gói đang hiển thị trên /bang-gia (cache/live) và CSDL
        $requiredSlugs = [
            'free' => 'Trải Nghiệm (Free)',
            'premium' => 'Thành Viên (Premium)',
            'plus' => 'Hạnh Phúc (Plus)',
            'pro' => 'Trọn Vẹn (Wedding Pro)',
        ];
        $cachedPublicPlans = PageController::getCachedPlans()->keyBy('slug');

        $isAligned = true;
        $discrepancies = [];

        foreach ($requiredSlugs as $slug => $fallbackLabel) {
            $dbPlan = $plans->firstWhere('slug', $slug);
            $publicPlan = $cachedPublicPlans->get($slug);

            if (! $dbPlan) {
                $isAligned = false;
                $discrepancies[] = "Gói công khai \"{$fallbackLabel}\" (slug: {$slug}) chưa có trong CSDL.";
            } elseif (! $dbPlan->is_active) {
                $isAligned = false;
                $discrepancies[] = "Gói \"{$dbPlan->name}\" đang bị tạm tắt (inactive) nên sẽ ẩn khỏi trang /bang-gia.";
            } elseif (! $publicPlan || (int) $publicPlan->price !== (int) $dbPlan->price) {
                $isAligned = false;
                $formattedDb = number_format($dbPlan->price, 0, ',', '.');
                $formattedPublic = $publicPlan ? number_format((int) $publicPlan->price, 0, ',', '.').'đ' : 'chưa có cache';
                $discrepancies[] = "Giá gói \"{$dbPlan->name}\" trong CSDL ({$formattedDb}đ) chưa khớp với cache trang /bang-gia ({$formattedPublic}).";
            }
        }

        $promiseAudit = [
            'is_aligned' => $isAligned,
            'discrepancies' => $discrepancies,
            'checked_at' => now()->format('d/m/Y H:i'),
            'advertised_count' => count($requiredSlugs),
        ];

        $featureTiers = app(FeatureAccess::class)->tiers();

        return view('admin.pages.plans.index', compact('plans', 'stats', 'promiseAudit', 'featureTiers'));
    }

    /**
     * Lưu bảng tích "tính năng nào mở cho gói nào". Gói tối thiểu = ô thấp nhất được tích.
     */
    public function updateFeatures(Request $request, FeatureAccess $features): RedirectResponse
    {
        $validated = $request->validate([
            'reset' => 'nullable|boolean',
            'grants' => 'required_without:reset|array',
            'grants.*' => 'array',
            'grants.*.*' => 'in:free,premium,plus,pro',
        ]);

        $before = $features->tiers();
        $wanted = [];
        if ($request->boolean('reset')) {
            foreach (config('plan_features.features') as $key => $feature) {
                $wanted[$key] = $feature['tier'];
            }
        } else {
            foreach ($validated['grants'] as $key => $ticked) {
                // Không tích gì thì chỉ còn Pro (gói cao nhất luôn có mọi tính năng).
                $wanted[$key] = collect($ticked)->sortBy(fn (string $t) => PlanAccessService::TIER_RANK[$t])->first() ?? 'pro';
            }
        }

        $features->save($wanted, $request->user()?->id);
        PageController::clearPricingMemoization();

        $changed = array_diff_assoc($features->tiers(), $before);
        if ($changed !== []) {
            AuditLogger::log(
                'plan_features_updated',
                'PlatformSetting',
                0,
                'Cập nhật bảng tính năng theo gói ('.count($changed).' thay đổi)',
                ['before' => array_intersect_key($before, $changed), 'after' => $changed]
            );
        }

        return redirect()->route('admin.plans.index')
            ->with('success', $changed === [] ? 'Không có thay đổi nào.' : 'Đã lưu quyền tính năng: '.count($changed).' thay đổi.');
    }

    /**
     * Màn hình chỉnh sửa gói cước.
     */
    public function edit(Plan $plan): View
    {
        $plan->loadCount([
            'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
        ]);

        return view('admin.pages.plans.edit', compact('plan'));
    }

    /**
     * Cập nhật thông tin gói cước và ghi audit log (Bảo toàn snapshot cho đơn cũ).
     */
    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'price' => 'required|integer|min:0',
            'duration_days' => 'required|integer|min:0',
            'max_invitations' => 'required|integer|min:1',
            'features' => 'nullable|array',
            'features.*' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Tên gói cước không được để trống.',
            'price.required' => 'Giá gói cước không được để trống.',
            'price.min' => 'Giá gói cước không được nhỏ hơn 0đ.',
            'max_invitations.min' => 'Số lượng thiệp tối đa phải từ 1 trở lên.',
        ]);

        $oldPrice = $plan->price;
        $oldName = $plan->name;

        // Lọc bỏ feature rỗng
        $features = array_values(array_filter($request->input('features', []), fn ($f) => filled(trim((string) $f))));

        $plan->update([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'duration_days' => $validated['duration_days'],
            'max_invitations' => $validated['max_invitations'],
            'features' => $features,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogger::log(
            'plan_updated',
            'Plan',
            $plan->id,
            "Cập nhật gói cước [{$plan->name}] (Giá cũ: ".number_format($oldPrice, 0, ',', '.').'đ -> Mới: '.number_format($plan->price, 0, ',', '.').'đ)',
            [
                'plan_id' => $plan->id,
                'slug' => $plan->slug,
                'old_name' => $oldName,
                'new_name' => $plan->name,
                'old_price' => $oldPrice,
                'new_price' => $plan->price,
                'is_active' => $plan->is_active,
            ]
        );

        return redirect()->route('admin.plans.index')
            ->with('success', "Gói cước \"{$plan->name}\" đã được cập nhật thành công.");
    }

    /**
     * Bật/Tắt trạng thái hoạt động của gói cước.
     */
    public function toggleActive(Plan $plan): RedirectResponse
    {
        $newStatus = ! $plan->is_active;
        $plan->update(['is_active' => $newStatus]);

        AuditLogger::log(
            'plan_status_toggled',
            'Plan',
            $plan->id,
            ($newStatus ? 'Kích hoạt' : 'Tạm dừng')." gói cước [{$plan->name}]",
            ['plan_id' => $plan->id, 'slug' => $plan->slug, 'is_active' => $newStatus]
        );

        $statusText = $newStatus ? 'kích hoạt' : 'tạm dừng';

        return back()->with('success', "Đã {$statusText} gói cước \"{$plan->name}\".");
    }
}
