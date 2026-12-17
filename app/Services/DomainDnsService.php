<?php

namespace App\Services;

use App\Models\PlatformSetting;

class DomainDnsService
{
    /**
     * Kiểm tra tên miền đã được mua/đăng ký và có Nameserver hoặc bản ghi DNS hoạt động trên Internet chưa.
     * Chặn người dùng nhập bừa tên miền chưa mua rồi hiểu nhầm là nhập tên nào cũng tự chạy.
     *
     * @return array{exists: bool, root_domain: string, nameservers: list<string>, message: string}
     */
    public function checkDomainExists(string $customDomain): array
    {
        $domain = strtolower(trim($customDomain));
        $domain = (string) preg_replace('#^https?://#', '', $domain);
        $domain = rtrim(explode('/', $domain)[0], '.');

        if ($domain === '' || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || ! str_contains($domain, '.')) {
            return [
                'exists' => false,
                'root_domain' => $domain,
                'nameservers' => [],
                'message' => 'Định dạng tên miền không hợp lệ.',
            ];
        }

        $rootDomain = $this->extractRegistrableDomain($domain);

        if (app()->environment('testing')) {
            if (str_contains($domain, 'unregistered') || str_contains($domain, 'nonexistent') || str_contains($domain, 'not-bought')) {
                return [
                    'exists' => false,
                    'root_domain' => $rootDomain,
                    'nameservers' => [],
                    'message' => "Tên miền \"{$domain}\" chưa được đăng ký hoặc chưa có Nameserver hoạt động. Bạn cần mua tên miền riêng tại nhà cung cấp (Cloudflare, Mắt Bão, PA Việt Nam, Tenten...) trước khi gắn vào Mây Hẹn.",
                ];
            }

            return [
                'exists' => true,
                'root_domain' => $rootDomain,
                'nameservers' => ['ns1.example-dns.net', 'ns2.example-dns.net'],
                'message' => "Tên miền \"{$domain}\" đã tồn tại trên hệ thống DNS.",
            ];
        }

        $nameservers = [];
        $hasAnyDns = false;

        foreach (array_unique(array_filter([$domain, $rootDomain])) as $host) {
            $ns = @dns_get_record($host, DNS_NS) ?: [];
            foreach ($ns as $rec) {
                $t = rtrim(strtolower((string) ($rec['target'] ?? '')), '.');
                if ($t !== '') {
                    $nameservers[] = $t;
                    $hasAnyDns = true;
                }
            }

            if (! $hasAnyDns) {
                $soa = @dns_get_record($host, DNS_SOA) ?: [];
                $a = @dns_get_record($host, DNS_A) ?: [];
                $cname = @dns_get_record($host, DNS_CNAME) ?: [];
                if ($soa !== [] || $a !== [] || $cname !== []) {
                    $hasAnyDns = true;
                }
            }
        }

        $nameservers = array_values(array_unique($nameservers));

        if (! $hasAnyDns) {
            return [
                'exists' => false,
                'root_domain' => $rootDomain,
                'nameservers' => [],
                'message' => "Tên miền \"{$domain}\" chưa được đăng ký hoặc chưa có Nameserver hoạt động trên Internet. Bạn cần mua tên miền tại nhà cung cấp (Cloudflare, Mắt Bão, PA Việt Nam, Tenten...) trước khi gắn vào Mây Hẹn.",
            ];
        }

        return [
            'exists' => true,
            'root_domain' => $rootDomain,
            'nameservers' => $nameservers,
            'message' => "Tên miền \"{$domain}\" đã được đăng ký và có DNS hoạt động.",
        ];
    }

    /**
     * Trích xuất tên miền gốc (hỗ trợ các đuôi 2 cấp phổ biến tại Việt Nam như .com.vn, .net.vn, .org.vn, .edu.vn...).
     */
    protected function extractRegistrableDomain(string $domain): string
    {
        $parts = explode('.', $domain);
        $count = count($parts);
        if ($count <= 2) {
            return $domain;
        }

        $twoLevelTlds = ['com.vn', 'net.vn', 'org.vn', 'edu.vn', 'gov.vn', 'biz.vn', 'info.vn', 'pro.vn', 'co.uk', 'com.au'];
        $lastTwo = $parts[$count - 2].'.'.$parts[$count - 1];
        if (in_array($lastTwo, $twoLevelTlds, true)) {
            return $count >= 3 ? implode('.', array_slice($parts, -3)) : $domain;
        }

        return implode('.', array_slice($parts, -2));
    }

    /**
     * Xác minh cấu hình DNS của tên miền riêng (hỗ trợ cả CNAME, bản ghi A cho root/apex domain và Cloudflare CNAME Flattening).
     *
     * @return array{verified: bool, records: array<int, array<string, mixed>>, message: string}
     */
    public function verifyCname(string $customDomain, string $expectedTarget = 'cname.mayhen.vn'): array
    {
        $domain = strtolower(trim($customDomain));
        $domain = (string) preg_replace('#^https?://#', '', $domain);
        $domain = rtrim(explode('/', $domain)[0], '.');
        $target = rtrim(strtolower(trim($expectedTarget)), '.');

        // 1. Kiểm tra định dạng tên miền
        if ($domain === '' || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return [
                'verified' => false,
                'records' => [],
                'message' => 'Định dạng tên miền không hợp lệ.',
            ];
        }

        // 2. Chế độ kiểm thử (Testing / Mock)
        if (app()->environment('testing')) {
            if (str_contains($domain, 'invalid') || str_contains($domain, 'fail')) {
                return [
                    'verified' => false,
                    'records' => [],
                    'message' => 'Không tìm thấy bản ghi CNAME hoặc bản ghi A trỏ về '.$target,
                ];
            }

            return [
                'verified' => true,
                'records' => [
                    ['host' => $domain, 'type' => 'CNAME', 'target' => $target],
                ],
                'message' => 'Xác minh bản ghi CNAME thành công.',
            ];
        }

        $rootDomain = rtrim(strtolower(trim((string) PlatformSetting::getValue('routing', 'root_domain', 'mayhen.vn'))), '.');
        if ($rootDomain === '') {
            $rootDomain = 'mayhen.vn';
        }

        // 3. Truy vấn CNAME trực tiếp trên tên miền
        $cnameRecords = @dns_get_record($domain, DNS_CNAME) ?: [];
        foreach ($cnameRecords as $record) {
            $recordTarget = rtrim(strtolower((string) ($record['target'] ?? '')), '.');
            if ($recordTarget !== '' && ($recordTarget === $target || $recordTarget === $rootDomain || str_ends_with($recordTarget, '.'.$rootDomain))) {
                return [
                    'verified' => true,
                    'records' => $cnameRecords,
                    'message' => 'Bản ghi CNAME đã trỏ chính xác về '.$target,
                ];
            }
        }

        // 4. Truy vấn bản ghi A (hỗ trợ tên miền gốc / Apex domain & Cloudflare CNAME Flattening)
        $aRecords = @dns_get_record($domain, DNS_A) ?: [];
        $allowedIps = $this->resolveAllowedServerIps($target, $rootDomain);
        $matchedIps = [];

        foreach ($aRecords as $record) {
            $ip = trim((string) ($record['ip'] ?? ''));
            if ($ip !== '' && in_array($ip, $allowedIps, true)) {
                $matchedIps[] = $ip;
            }
        }

        if ($matchedIps !== []) {
            $allRecords = array_values(array_merge($cnameRecords, $aRecords));

            return [
                'verified' => true,
                'records' => $allRecords,
                'message' => 'Xác minh DNS thành công qua bản ghi A / CNAME Flattening (IP: '.implode(', ', array_unique($matchedIps)).').',
            ];
        }

        // 5. Fallback: kiểm tra CNAME trên www.{domain} nếu người dùng chỉ trỏ www
        if (! str_starts_with($domain, 'www.')) {
            $wwwCname = @dns_get_record('www.'.$domain, DNS_CNAME) ?: [];
            foreach ($wwwCname as $record) {
                $recordTarget = rtrim(strtolower((string) ($record['target'] ?? '')), '.');
                if ($recordTarget !== '' && ($recordTarget === $target || $recordTarget === $rootDomain || str_ends_with($recordTarget, '.'.$rootDomain))) {
                    return [
                        'verified' => true,
                        'records' => array_values(array_merge($cnameRecords, $aRecords, $wwwCname)),
                        'message' => 'Bản ghi CNAME trên www.'.$domain.' đã trỏ chính xác về '.$target,
                    ];
                }
            }
        }

        $foundRecords = array_values(array_merge($cnameRecords, $aRecords));
        if ($foundRecords === []) {
            $primaryIp = $allowedIps[0] ?? '';
            $hint = $primaryIp !== ''
                ? " Với tên miền gốc (như {$domain}), hãy tạo bản ghi A (@) trỏ về IP {$primaryIp} hoặc CNAME trỏ về {$target}."
                : " Hãy tạo bản ghi CNAME trỏ về {$target}.";

            return [
                'verified' => false,
                'records' => [],
                'message' => 'Chưa tìm thấy bản ghi DNS (CNAME hoặc A) nào cho tên miền này.'.$hint,
            ];
        }

        $primaryIp = $allowedIps[0] ?? '';
        $ipHint = $primaryIp !== '' ? " hoặc bản ghi A về IP {$primaryIp}" : '';

        return [
            'verified' => false,
            'records' => $foundRecords,
            'message' => "Tên miền đã có bản ghi DNS nhưng chưa trỏ về {$target}{$ipHint}.",
        ];
    }

    /**
     * Phân giải danh sách IPv4 hợp lệ của máy chủ đích (từ mục tiêu CNAME, cấu hình Admin và tên miền gốc).
     *
     * @return list<string>
     */
    public function resolveAllowedServerIps(string $expectedTarget = 'cname.mayhen.vn', string $rootDomain = 'mayhen.vn'): array
    {
        $ips = [];

        $configuredIp = trim((string) PlatformSetting::getValue('routing', 'server_ip', ''));
        if ($configuredIp !== '' && filter_var($configuredIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ips[] = $configuredIp;
        }

        if (! app()->environment('testing')) {
            foreach (array_unique(array_filter([$expectedTarget, $rootDomain])) as $host) {
                $records = @dns_get_record($host, DNS_A) ?: [];
                foreach ($records as $rec) {
                    $ip = trim((string) ($rec['ip'] ?? ''));
                    if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        $ips[] = $ip;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * Lấy mục tiêu CNAME chuẩn từ cấu hình Admin (/admin/settings/domains?tab=settings).
     */
    public function resolveDefaultCnameTarget(): string
    {
        $configured = trim((string) PlatformSetting::getValue('routing', 'cname_target', ''));

        return $configured !== '' ? $configured : 'cname.mayhen.vn';
    }

    /**
     * Lấy IPv4 ưu tiên hiển thị hướng dẫn trỏ bản ghi A cho tên miền gốc:
     * Ưu tiên tuyệt đối giá trị Admin đã cấu hình tại /admin/settings/domains?tab=settings.
     */
    public function resolvePrimaryServerIp(string $expectedTarget = 'cname.mayhen.vn'): string
    {
        $configuredIp = trim((string) PlatformSetting::getValue('routing', 'server_ip', ''));
        if ($configuredIp !== '' && filter_var($configuredIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return $configuredIp;
        }

        if (! app()->environment('testing')) {
            $cnameA = @dns_get_record($expectedTarget, DNS_A) ?: [];
            foreach ($cnameA as $rec) {
                $ip = trim((string) ($rec['ip'] ?? ''));
                if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $ip;
                }
            }
        }

        return '';
    }
}
