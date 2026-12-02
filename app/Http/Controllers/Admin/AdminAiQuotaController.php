<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AiQuotaConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAiQuotaController extends Controller
{
    public function __construct(
        protected AiQuotaConfigService $quotaConfig
    ) {}

    public function index(): View
    {
        $matrix = $this->quotaConfig->getMatrix();
        $tiers = AiQuotaConfigService::TIERS;
        $modules = AiQuotaConfigService::MODULES;
        $globalPreviews = [];
        foreach (array_keys($tiers) as $tierKey) {
            $globalPreviews[$tierKey] = $this->quotaConfig->formatTierSummary($tierKey, null);
        }

        $modulePreviews = [];
        foreach (array_keys($modules) as $modKey) {
            foreach (array_keys($tiers) as $tierKey) {
                $modulePreviews[$modKey][$tierKey] = $this->quotaConfig->formatTierSummary($tierKey, $modKey);
            }
        }

        return view('admin.pages.ai-quotas.index', [
            'matrix' => $matrix,
            'tiers' => $tiers,
            'modules' => $modules,
            'globalPreviews' => $globalPreviews,
            'modulePreviews' => $modulePreviews,
            'globalResets' => $this->quotaConfig->getGlobalUsageResets(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $globalInput = [];
        foreach (array_keys(AiQuotaConfigService::TIERS) as $tier) {
            $limit = max(0, min(500, (int) $request->input("global.{$tier}.daily_limit", 0)));
            $minutes = max(0, min(1440, (int) $request->input("global.{$tier}.cooldown_minutes", 0)));
            $globalInput[$tier] = [
                'daily_limit' => $limit,
                'cooldown_seconds' => $minutes * 60,
            ];
        }

        $modulesInput = [];
        foreach (array_keys(AiQuotaConfigService::MODULES) as $modKey) {
            $mode = (string) $request->input("modules.{$modKey}.mode", 'global');
            $useGlobal = $mode !== 'custom';
            $modTiers = [];
            foreach (array_keys(AiQuotaConfigService::TIERS) as $tier) {
                $limit = max(0, min(500, (int) $request->input("modules.{$modKey}.tiers.{$tier}.daily_limit", $globalInput[$tier]['daily_limit'])));
                $minutes = max(0, min(1440, (int) $request->input("modules.{$modKey}.tiers.{$tier}.cooldown_minutes", (int) ($globalInput[$tier]['cooldown_seconds'] / 60))));
                $modTiers[$tier] = [
                    'daily_limit' => $limit,
                    'cooldown_seconds' => $minutes * 60,
                ];
            }

            $modulesInput[$modKey] = [
                'use_global' => $useGlobal,
                'tiers' => $modTiers,
            ];
        }

        $this->quotaConfig->saveMatrix($globalInput, $modulesInput, Auth::id());

        return redirect()
            ->route('admin.ai_quotas.index')
            ->with('success', 'Đã lưu và đồng bộ cấu hình hạn mức AI cho toàn bộ 8 công cụ, bảng giá và các trang xem thành công.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $target = (string) $request->input('target', 'all');

        if ($target !== 'all' && array_key_exists($target, AiQuotaConfigService::MODULES)) {
            $this->quotaConfig->resetModuleToGlobal($target, Auth::id());

            return redirect()
                ->route('admin.ai_quotas.index')
                ->with('success', 'Đã đưa công cụ '.AiQuotaConfigService::MODULES[$target]['name'].' về chế độ dùng cấu hình chung.');
        }

        $defaults = AiQuotaConfigService::defaultGlobalMatrix();
        $modules = [];
        foreach (array_keys(AiQuotaConfigService::MODULES) as $modKey) {
            $modules[$modKey] = [
                'use_global' => true,
                'tiers' => $defaults,
            ];
        }

        $this->quotaConfig->saveMatrix($defaults, $modules, Auth::id());

        return redirect()
            ->route('admin.ai_quotas.index')
            ->with('success', 'Đã khôi phục toàn bộ hạn mức AI về chuẩn mặc định (Free 0 · Premium 1 · Plus 3/ngày 5p · Pro 10/ngày 5p).');
    }

    /**
     * Reset AI usage quota & cooldown for ONE specific user (strictly separate from account lock/unlock).
     */
    public function resetUserUsage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_identifier' => ['required', 'string', 'max:190'],
            'scope' => ['required', 'string', 'max:40'],
        ], [
            'user_identifier.required' => 'Vui lòng nhập Email hoặc ID tài khoản cần reset lượt AI.',
        ]);

        $identifier = trim((string) $validated['user_identifier']);
        $user = is_numeric($identifier)
            ? User::query()->find((int) $identifier)
            : User::query()->where('email', $identifier)->first();

        if (! $user) {
            return back()->with('error', "Không tìm thấy tài khoản nào khớp với \"{$identifier}\".");
        }

        $scope = (string) $validated['scope'];
        if ($scope !== 'all' && ! array_key_exists($scope, AiQuotaConfigService::MODULES)) {
            $scope = 'all';
        }

        $this->quotaConfig->resetUsageForUser($user, $scope, Auth::id());

        $scopeLabel = $scope === 'all'
            ? 'toàn bộ 8 công cụ AI'
            : AiQuotaConfigService::MODULES[$scope]['name'];

        $msg = "Đã reset lượt luận AI & thời gian chờ ({$scopeLabel}) cho tài khoản {$user->email}. (Lịch sử cũ và trạng thái khóa tài khoản được giữ nguyên.)";

        if ($request->boolean('redirect_back')) {
            return back()->with('success', $msg);
        }

        return redirect()->route('admin.ai_quotas.index')->with('success', $msg);
    }

    /**
     * Reset AI usage quota & cooldown for ALL accounts (strictly separate from account lock/unlock).
     */
    public function resetAllUsage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', 'max:40'],
            'confirm_reset_all' => ['accepted'],
        ], [
            'confirm_reset_all.accepted' => 'Vui lòng tích xác nhận trước khi reset lượt AI cho toàn bộ tài khoản.',
        ]);

        $scope = (string) $validated['scope'];
        if ($scope !== 'all' && ! array_key_exists($scope, AiQuotaConfigService::MODULES)) {
            $scope = 'all';
        }

        $this->quotaConfig->resetUsageForAll($scope, Auth::id());

        $scopeLabel = $scope === 'all'
            ? 'toàn bộ 8 công cụ AI'
            : AiQuotaConfigService::MODULES[$scope]['name'];

        return redirect()
            ->route('admin.ai_quotas.index')
            ->with('success', "Đã reset lượt luận AI & thời gian chờ ({$scopeLabel}) cho TẤT CẢ tài khoản thành công. (Không ảnh hưởng các tài khoản đang bị khóa.)");
    }
}
