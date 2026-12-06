<?php

declare(strict_types=1);

namespace App\Services\Community;

/**
 * Bộ kiểm định bảo mật liên kết & chống chèn mã độc / lừa đảo / spam SEO cho bài đăng Cộng Đồng:
 * - Gói 10k (không link): CẤM TUYỆT ĐỐI mọi URL hoặc tên miền (kể cả viết lách `abc [.] com`) trong tiêu đề và nội dung.
 * - Gói cho phép 1 link (Đối tác 299k/tháng, Pro, Plus, Trả lẻ 20k):
 *   + Tối đa ĐÚNG 1 liên kết HTTPS hợp lệ, công khai, rõ nguồn gốc.
 *   + Chặn tuyệt đối XSS (`javascript:`, `data:`, HTML tags), SSRF/IP nội bộ (`127.0.0.1`, `localhost`, `10.x`, `192.168.x`),
 *     userinfo giả mạo (`mayhen.vn@evil.com`), dịch vụ rút gọn ẩn đích (`bit.ly`, `tinyurl.com`, `t.me`...),
 *     file thực thi/tải độc hại (`.exe`, `.apk`, `.php`, `.js`, `.zip`...) và domain cờ bạc/lừa đảo/giả mạo thương hiệu.
 */
class CommunityLinkSecurityService
{
    /**
     * Dịch vụ rút gọn ẩn link đích dễ lợi dụng lừa đảo / chuyển hướng độc hại.
     *
     * @var list<string>
     */
    private const BLOCKED_SHORTENERS = [
        'bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'ow.ly', 'is.gd', 'v.gd',
        'cutt.ly', 'rb.gy', 'shorturl.at', 's.id', 'rebrand.ly', 'adf.ly',
        'tiny.cc', 'bl.ink', 'lnkd.in', 'buff.ly', 't.me', 'telegram.me',
        'telegram.dog', 'wa.me', 'clk.sh', 'ouo.io', 'shrinkme.io',
    ];

    /**
     * Đuôi tệp độc hại / thực thi / có thể chứa mã độc.
     *
     * @var list<string>
     */
    private const DANGEROUS_EXTENSIONS = [
        '.exe', '.apk', '.bat', '.cmd', '.msi', '.scr', '.ps1', '.sh', '.vbs',
        '.jar', '.dmg', '.iso', '.dll', '.com', '.pif', '.hta', '.php', '.phtml',
        '.asp', '.aspx', '.jsp', '.js', '.mjs', '.svg', '.swf', '.zip', '.rar', '.7z',
    ];

    /**
     * Từ khóa tên miền/đường dẫn rủi ro cao (cờ bạc, tín dụng đen, đồi trụy, tấn công).
     *
     * @var list<string>
     */
    private const BLOCKED_DOMAIN_PATTERNS = [
        'kubet', 'sunwin', 'go88', 'hitclub', 'rikvip', '789bet', 'jun88', 'hi88',
        'new88', 'f8bet', 'shbet', 'mb66', 'okvip', 'fb88', 'w88', 'fun88', '188bet',
        'm88', 'vn88', 'taixiu', 'tai-xiu', 'lode', 'lo-de', 'casino', 'banca',
        'xoso88', 'bong88', 'vaynhanh', 'tindungden', 'porn', 'xxx', 'sex',
        'phishing', 'malware', 'exploit', 'shell', 'webshell',
    ];

    /**
     * Kiểm tra toàn diện tiêu đề, nội dung và liên kết ngoài theo đúng quyền gói đăng bài.
     *
     * @return array{ok: bool, error: ?string, external_url: ?string, external_url_domain: ?string, risk_delta: float}
     */
    public function validateForPost(
        string $title,
        string $content,
        ?string $rawExternalUrl,
        bool $allowsExternalLink
    ): array {
        // 1. Chặn ngay các mẫu tấn công XSS / injection thô trong tiêu đề & nội dung
        $combined = $title."\n".$content."\n".($rawExternalUrl ?? '');
        if ($this->containsAttackPayload($combined)) {
            return [
                'ok' => false,
                'error' => 'Nội dung hoặc liên kết chứa cú pháp không an toàn bị hệ thống chặn bảo vệ.',
                'external_url' => null,
                'external_url_domain' => null,
                'risk_delta' => 60.0,
            ];
        }

        // 2. Dò toàn bộ URL / tên miền trong tiêu đề và nội dung (kể cả viết lách `abc [.] com`)
        $titleLinks = $this->extractLinksFromText($title);
        if ($titleLinks !== []) {
            return [
                'ok' => false,
                'error' => 'Không được chèn liên kết hoặc tên miền vào tiêu đề bài viết.',
                'external_url' => null,
                'external_url_domain' => null,
                'risk_delta' => 20.0,
            ];
        }

        $contentLinks = $this->extractLinksFromText($content);
        $cleanInputUrl = is_string($rawExternalUrl) ? trim($rawExternalUrl) : '';

        // 3. Trường hợp gói KHÔNG ĐƯỢC PHÉP LINK (VD: Gói lẻ 10.000đ)
        if (! $allowsExternalLink) {
            if ($cleanInputUrl !== '' || $contentLinks !== []) {
                return [
                    'ok' => false,
                    'error' => 'Gói đăng tin 10.000đ không hỗ trợ chèn liên kết hoặc tên miền website khác. Vui lòng xóa link hoặc chọn gói 20.000đ (kèm 1 link) / Gói Đối tác 299.000đ/tháng.',
                    'external_url' => null,
                    'external_url_domain' => null,
                    'risk_delta' => 15.0,
                ];
            }

            return [
                'ok' => true,
                'error' => null,
                'external_url' => null,
                'external_url_domain' => null,
                'risk_delta' => 0.0,
            ];
        }

        // 4. Trường hợp ĐƯỢC PHÉP TỐI ĐA 1 LINK (Đối tác 299k/tháng, Pro, Plus, Trả lẻ 20k)
        // Nếu người dùng điền vào trường external_url -> cấm nhồi thêm link khác trong nội dung
        if ($cleanInputUrl === '' && count($contentLinks) === 1) {
            $cleanInputUrl = $contentLinks[0];
        } elseif ($cleanInputUrl !== '' && count($contentLinks) > 0) {
            $normalizedMainHost = strtolower((string) parse_url($this->ensureHttpsPreview($cleanInputUrl), PHP_URL_HOST));
            foreach ($contentLinks as $cLink) {
                $cHost = strtolower((string) parse_url($this->ensureHttpsPreview($cLink), PHP_URL_HOST));
                if ($cHost !== '' && $cHost !== $normalizedMainHost) {
                    return [
                        'ok' => false,
                        'error' => 'Mỗi bài viết chỉ được phép gắn tối đa 1 liên kết website duy nhất.',
                        'external_url' => null,
                        'external_url_domain' => null,
                        'risk_delta' => 15.0,
                    ];
                }
            }
        } elseif (count($contentLinks) > 1) {
            return [
                'ok' => false,
                'error' => 'Mỗi bài viết chỉ được phép gắn tối đa 1 liên kết website duy nhất (phát hiện '.count($contentLinks).' liên kết trong nội dung).',
                'external_url' => null,
                'external_url_domain' => null,
                'risk_delta' => 20.0,
            ];
        }

        if ($cleanInputUrl === '') {
            return [
                'ok' => true,
                'error' => null,
                'external_url' => null,
                'external_url_domain' => null,
                'risk_delta' => 0.0,
            ];
        }

        return $this->validateSingleHttpsUrl($cleanInputUrl);
    }

    /**
     * Kiểm định cực kỳ nghiêm ngặt 1 URL HTTPS công khai an toàn.
     *
     * @return array{ok: bool, error: ?string, external_url: ?string, external_url_domain: ?string, risk_delta: float}
     */
    public function validateSingleHttpsUrl(string $rawUrl): array
    {
        $url = trim(preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $rawUrl) ?? $rawUrl);

        if ($url === '' || strlen($url) > 350) {
            return $this->reject('Liên kết website phải có độ dài hợp lệ (tối đa 350 ký tự).');
        }

        if (preg_match('/[\s<>"\'\\\\`\x00-\x1F\x7F]/', $url) === 1) {
            return $this->reject('Liên kết chứa ký tự không hợp lệ hoặc khoảng trắng.', 30.0);
        }

        if (preg_match('/\A(?:javascript|vbscript|data|file|ftp|blob):/i', $url) === 1) {
            return $this->reject('Giao thức liên kết không được phép vì lý do bảo mật.', 50.0);
        }

        if (! preg_match('/\Ahttps:\/\//i', $url)) {
            return $this->reject('Chỉ chấp nhận liên kết an toàn bắt đầu bằng https:// (không chấp nhận http:// không mã hóa).', 10.0);
        }

        $parsed = parse_url($url);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return $this->reject('Định dạng liên kết website không hợp lệ.');
        }

        if (isset($parsed['user']) || isset($parsed['pass']) || str_contains($url, '@')) {
            return $this->reject('Liên kết chứa ký tự xác thực (@) không được phép để chống giả mạo tên miền.', 40.0);
        }

        if (isset($parsed['port']) && (int) $parsed['port'] !== 443) {
            return $this->reject('Không cho phép liên kết trỏ tới cổng mạng tùy biến.', 25.0);
        }

        $host = strtolower(rtrim((string) $parsed['host'], '.'));
        if (str_starts_with($host, 'www.')) {
            $displayDomain = substr($host, 4);
        } else {
            $displayDomain = $host;
        }

        // Chặn IPv4 / IPv6 / localhost / mạng nội bộ / tên miền giả / Punycode homograph
        if (
            filter_var($host, FILTER_VALIDATE_IP) !== false
            || str_contains($host, ':')
            || str_contains($host, 'xn--')
            || $host === 'localhost'
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.arpa')
            || str_ends_with($host, '.onion')
            || preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*\.[a-z]{2,18}\z/', $host) !== 1
        ) {
            return $this->reject('Tên miền liên kết không hợp lệ hoặc thuộc nhóm địa chỉ bị hạn chế bảo mật.', 35.0);
        }

        // Chặn dịch vụ rút gọn ẩn đích
        foreach (self::BLOCKED_SHORTENERS as $shortener) {
            if ($displayDomain === $shortener || str_ends_with($displayDomain, '.'.$shortener)) {
                return $this->reject("Không chấp nhận liên kết rút gọn ({$shortener}). Vui lòng điền thẳng tên miền website hoặc fanpage chính thức của bạn.", 20.0);
            }
        }

        // Chặn giả mạo thương hiệu Mây Hẹn (cho phép đúng mayhen.vn và subdomain chính thức)
        if (str_contains($displayDomain, 'mayhen') && $displayDomain !== 'mayhen.vn' && ! str_ends_with($displayDomain, '.mayhen.vn')) {
            return $this->reject('Tên miền có dấu hiệu mạo danh thương hiệu Mây Hẹn.', 45.0);
        }

        // Chặn tên miền / đường dẫn cờ bạc, tín dụng đen, đồi trụy, độc hại
        $haystack = strtolower($displayDomain.($parsed['path'] ?? '').'?'.($parsed['query'] ?? ''));
        foreach (self::BLOCKED_DOMAIN_PATTERNS as $bad) {
            if (str_contains($haystack, $bad)) {
                return $this->reject('Liên kết thuộc nhóm nội dung bị cấm trên nền tảng Mây Hẹn.', 50.0);
            }
        }

        // Chặn đuôi file thực thi / lưu trữ nguy hiểm
        $pathLower = strtolower((string) ($parsed['path'] ?? ''));
        foreach (self::DANGEROUS_EXTENSIONS as $ext) {
            if (str_ends_with($pathLower, $ext)) {
                return $this->reject("Không cho phép liên kết trỏ trực tiếp tới tệp tin tải xuống ({$ext}).", 35.0);
            }
        }

        return [
            'ok' => true,
            'error' => null,
            'external_url' => $url,
            'external_url_domain' => $displayDomain,
            'risk_delta' => 0.0,
        ];
    }

    /**
     * Dò tất cả URL hoặc tên miền (bao gồm cả viết lách kiểu `abc [.] com` hoặc `www.abc.vn`) trong văn bản.
     *
     * @return list<string>
     */
    public function extractLinksFromText(string $text): array
    {
        $found = [];

        // 1. URL chuẩn http(s):// hoặc www.
        if (preg_match_all('/(?:https?:\/\/|www\.)[^\s<>"\'\)\]]+/iu', $text, $m1)) {
            foreach ($m1[0] as $raw) {
                $found[] = rtrim($raw, '.,;:!?');
            }
        }

        // 2. Tên miền trần (VD: shopcuoi.vn, facebook.com/abc) và kiểu lách (shop [.] com, shop(dot)vn)
        $deobfuscated = preg_replace('/\s*(?:\[\s*\.\s*\]|\(\s*\.\s*\)|\[\s*dot\s*\]|\(\s*dot\s*\))\s*/i', '.', $text) ?? $text;
        $withoutEmails = preg_replace('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', ' ', $deobfuscated) ?? $deobfuscated;

        if (preg_match_all('/(?<![a-z0-9@\/.-])([a-z0-9](?:[a-z0-9-]{1,61}[a-z0-9])?\.(?:vn|com|net|org|io|co|info|biz|edu|gov|me|shop|store|site|online|xyz|top|vip|club|app|page|link|click|tk|ml|ga|cf|gq|com\.vn|net\.vn|edu\.vn|org\.vn))(?:\/[^\s<>"\'\)\]]*)?(?![a-z0-9-])/iu', $withoutEmails, $m2)) {
            foreach ($m2[0] as $rawDom) {
                $clean = rtrim($rawDom, '.,;:!?');
                $already = false;
                foreach ($found as $existing) {
                    if (stripos($existing, $clean) !== false) {
                        $already = true;
                        break;
                    }
                }
                if (! $already) {
                    $found[] = $clean;
                }
            }
        }

        return array_values(array_unique($found));
    }

    protected function containsAttackPayload(string $text): bool
    {
        return preg_match('/<\s*\/?\s*(?:script|iframe|object|embed|svg|style|form|meta|link)|javascript\s*:|vbscript\s*:|data\s*:\s*text\/html|on(?:error|load|click|mouseover|focus)\s*=/i', $text) === 1;
    }

    protected function ensureHttpsPreview(string $candidate): string
    {
        if (preg_match('/\Ahttps?:\/\//i', $candidate) === 1) {
            return $candidate;
        }

        return 'https://'.ltrim($candidate, '/');
    }

    /**
     * @return array{ok: bool, error: string, external_url: null, external_url_domain: null, risk_delta: float}
     */
    protected function reject(string $message, float $riskDelta = 15.0): array
    {
        return [
            'ok' => false,
            'error' => $message,
            'external_url' => null,
            'external_url_domain' => null,
            'risk_delta' => $riskDelta,
        ];
    }
}
