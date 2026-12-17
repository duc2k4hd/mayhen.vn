<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PlatformSetting;
use App\Models\WeddingDomain;
use App\Services\DomainDnsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class VerifyCustomDomainsCommand extends Command
{
    protected $signature = 'mayhen:verify-custom-domains {--limit=50 : Số lượng tên miền kiểm tra tối đa mỗi lượt}';

    protected $description = 'Liên tục kiểm tra DNS tên miền riêng giống Cloudflare: tự kích hoạt khi trỏ đúng và cảnh báo khi mất trỏ DNS';

    public function handle(DomainDnsService $dnsService): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $defaultTarget = (string) PlatformSetting::getValue('routing', 'cname_target', 'cname.mayhen.vn');

        $domains = WeddingDomain::query()
            ->whereNotNull('custom_domain')
            ->where('custom_domain', '!=', '')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'failed' THEN 1 ELSE 2 END")
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        $activated = 0;
        $degraded = 0;
        $stillWaiting = 0;

        foreach ($domains as $domain) {
            $target = $domain->cname_target ?: $defaultTarget;
            $result = $dnsService->verifyCname((string) $domain->custom_domain, $target);
            $failCacheKey = 'mayhen_domain_active_fail_count_'.$domain->id;

            if ($result['verified']) {
                Cache::forget($failCacheKey);
                if ($domain->status !== 'active' || $domain->ssl_status !== 'active') {
                    $domain->update([
                        'status' => 'active',
                        'ssl_status' => 'active',
                        'dns_verified_at' => now(),
                        'dns_records' => $result['records'],
                    ]);
                    $activated++;
                } else {
                    $domain->update([
                        'dns_verified_at' => now(),
                        'dns_records' => $result['records'],
                    ]);
                }

                continue;
            }

            if ($domain->status === 'active') {
                // Cần 2 lần kiểm tra lỗi liên tiếp (10 phút) mới hạ trạng thái để tránh nhiễu DNS tạm thời
                $fails = (int) Cache::get($failCacheKey, 0) + 1;
                Cache::put($failCacheKey, $fails, now()->addMinutes(30));

                if ($fails >= 2) {
                    $domain->update([
                        'status' => 'failed',
                        'ssl_status' => 'failed',
                        'dns_records' => $result['records'],
                    ]);
                    Cache::forget($failCacheKey);
                    $degraded++;
                }
            } else {
                $domain->update([
                    'dns_records' => $result['records'],
                ]);
                $stillWaiting++;
            }
        }

        $this->info("Đã kiểm tra {$domains->count()} tên miền riêng: kích hoạt mới={$activated}, mất kết nối={$degraded}, đang chờ trỏ DNS={$stillWaiting}.");

        return self::SUCCESS;
    }
}
