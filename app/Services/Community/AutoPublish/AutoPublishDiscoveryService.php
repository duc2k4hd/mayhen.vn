<?php

declare(strict_types=1);

namespace App\Services\Community\AutoPublish;

use App\Models\CommunityAutoPublishSchedule;
use App\Models\CommunityAutoPublishSource;
use App\Services\Intelligence\Research\SafeWebCrawlerService;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Bộ khám phá & thu thập nguồn bài viết + ảnh cưới công khai an toàn:
 * 1. Kênh Facebook Graph API chính thức (khi Admin điền Fanpage ID công khai + Access Token hợp lệ).
 * 2. Kênh tìm kiếm công khai (Bing Web RSS tiếng Việt + trích xuất OpenGraph/ảnh công khai, gồm cả trang Facebook công khai được index).
 *    - TUYỆT ĐỐI tôn trọng robots.txt, chặn SSRF, không vượt tường đăng nhập hay CAPTCHA.
 * 3. Tải ảnh công khai về máy chủ, xác thực ảnh thật, nén WebP sạch EXIF (tuyệt đối không hotlink ngoài),
 *    có fallback ảnh cưới cục bộ đã tinh tuyển để không bao giờ gián đoạn lịch đăng.
 */
class AutoPublishDiscoveryService
{
    public function __construct(
        protected SafeWebCrawlerService $crawler
    ) {}

    /**
     * Tìm 1 nguồn bài cưới chưa từng sử dụng cho kênh `community` hoặc `reels`.
     *
     * @param  array<string, mixed>  $settings
     * @return array{
     *     source_type: string,
     *     source_hash: string,
     *     source_domain: string,
     *     source_title: string,
     *     raw_text: string,
     *     image_urls: list<string>,
     *     seed_keyword: string
     * }
     */
    public function discoverCandidate(string $channel, array $settings, bool $skipDnsLookup = false): array
    {
        $sourceMode = (string) ($settings['source_mode'] ?? 'hybrid');
        $keywords = $channel === CommunityAutoPublishSchedule::CHANNEL_REELS
            ? (array) ($settings['reels_keywords'] ?? [])
            : (array) ($settings['search_keywords'] ?? []);
        $seedKeyword = $keywords !== [] ? (string) $keywords[array_rand($keywords)] : 'dịch vụ cưới hỏi Việt Nam';

        if ($sourceMode !== 'ai_editorial_only') {
            // Kênh 1: Facebook Graph API chính thức (nếu Admin cấu hình Page IDs + Access Token)
            $fbPages = (array) ($settings['facebook_page_ids'] ?? []);
            $fbToken = trim((string) ($settings['facebook_access_token'] ?? ''));
            if ($fbPages !== [] && $fbToken !== '') {
                $fbCandidate = $this->discoverFromFacebookGraph($channel, $fbPages, $fbToken, $seedKeyword);
                if ($fbCandidate !== null) {
                    return $fbCandidate;
                }
            }

            // Kênh 2: Tìm kiếm công khai (ưu tiên kết quả công khai trên Facebook & cổng cưới hỏi VN, tuân thủ SSRF + không vượt login/CAPTCHA)
            $webCandidate = $this->discoverFromPublicSearch($channel, $seedKeyword, $skipDnsLookup);
            if ($webCandidate !== null) {
                return $webCandidate;
            }
        }

        // Kênh 3: Chủ đề biên tập chuyên sâu theo từ khóa khi không có nguồn mở mới
        $editorialSeed = $seedKeyword.'|'.now()->format('Y-m-d').'|'.Str::random(6);

        return [
            'source_type' => 'ai_editorial',
            'source_hash' => hash('sha256', $channel.'|'.$editorialSeed),
            'source_domain' => 'editorial',
            'source_title' => $seedKeyword,
            'raw_text' => "Chủ đề cưới hỏi thực tế tại Việt Nam: {$seedKeyword}. Hãy viết lại hoàn toàn mới, tự nhiên, sinh động, sát nhu cầu thực tế của cô dâu chú rể và đối tác cưới hỏi.",
            'image_urls' => [],
            'seed_keyword' => $seedKeyword,
        ];
    }

    /**
     * Tải ảnh từ danh sách URL công khai về WebP cục bộ (có chống SSRF + kiểm tra ảnh thật + khử trùng ảnh).
     * Nếu không tải được ảnh ngoài hợp lệ, chọn ảnh cưới chất lượng cao từ kho ảnh cục bộ của dự án.
     *
     * @param  list<string>  $imageUrls
     * @return array{urls: list<string>, primary_image_hash: ?string}
     */
    public function storeCleanLocalImages(
        array $imageUrls,
        string $channel,
        int $maxImages = 3,
        bool $skipDnsLookup = false
    ): array {
        $subdir = $channel === CommunityAutoPublishSchedule::CHANNEL_REELS
            ? 'community/reels/photos/auto/'.now()->format('Y/m')
            : 'community/posts/auto/'.now()->format('Y/m');

        $storedUrls = [];
        $primaryHash = null;

        foreach (array_slice(array_values(array_unique($imageUrls)), 0, 8) as $imgUrl) {
            if (count($storedUrls) >= $maxImages) {
                break;
            }

            $downloaded = $this->downloadSingleImageAsWebp($imgUrl, $subdir, $skipDnsLookup);
            if ($downloaded === null) {
                continue;
            }

            $storedUrls[] = $downloaded['url'];
            $primaryHash ??= $downloaded['hash'];
        }

        // Fallback kho ảnh cưới cục bộ đã tinh tuyển của dự án (re-encode về storage cục bộ, xoay vòng không trùng lặp gần đây)
        if ($storedUrls === []) {
            $localFallback = $this->pickLocalCuratedImages($subdir, $channel === CommunityAutoPublishSchedule::CHANNEL_REELS ? 2 : 1);
            $storedUrls = $localFallback['urls'];
            $primaryHash = $localFallback['primary_image_hash'];
        }

        return [
            'urls' => $storedUrls,
            'primary_image_hash' => $primaryHash,
        ];
    }

    /**
     * Kéo bài viết & ảnh công khai từ Fanpage Facebook thông qua Official Graph API.
     *
     * @param  list<string>  $pageIds
     * @return array{source_type: string, source_hash: string, source_domain: string, source_title: string, raw_text: string, image_urls: list<string>, seed_keyword: string}|null
     */
    protected function discoverFromFacebookGraph(string $channel, array $pageIds, string $accessToken, string $seedKeyword): ?array
    {
        $shuffled = $pageIds;
        shuffle($shuffled);

        foreach (array_slice($shuffled, 0, 3) as $rawPageId) {
            $pageId = preg_replace('/[^a-zA-Z0-9._-]/', '', $rawPageId) ?? '';
            if ($pageId === '') {
                continue;
            }

            try {
                $response = Http::timeout(8)
                    ->acceptJson()
                    ->get("https://graph.facebook.com/v21.0/{$pageId}/posts", [
                        'fields' => 'id,message,full_picture,attachments{media{image{src}},subattachments{media{image{src}}}},created_time',
                        'limit' => 10,
                        'access_token' => $accessToken,
                    ]);

                if (! $response->successful()) {
                    continue;
                }

                $items = (array) $response->json('data', []);
                foreach ($items as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $postId = trim((string) ($item['id'] ?? ''));
                    $message = trim((string) ($item['message'] ?? ''));
                    if ($postId === '' || mb_strlen($message, 'UTF-8') < 40) {
                        continue;
                    }

                    $sourceHash = hash('sha256', 'fb_graph|'.$channel.'|'.$postId);
                    if (CommunityAutoPublishSource::query()->where('source_hash', $sourceHash)->exists()) {
                        continue;
                    }

                    $images = $this->extractGraphImages($item);
                    $firstLine = trim((string) (preg_split('/\r\n|\r|\n/', $message)[0] ?? $seedKeyword));

                    return [
                        'source_type' => 'facebook_graph',
                        'source_hash' => $sourceHash,
                        'source_domain' => 'facebook.com',
                        'source_title' => Str::limit($firstLine, 160, ''),
                        'raw_text' => Str::limit($message, 2000, ''),
                        'image_urls' => $images,
                        'seed_keyword' => $seedKeyword,
                    ];
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<string>
     */
    protected function extractGraphImages(array $item): array
    {
        $urls = [];
        $fullPic = trim((string) ($item['full_picture'] ?? ''));
        if ($fullPic !== '') {
            $urls[] = $fullPic;
        }

        $attachments = (array) data_get($item, 'attachments.data', []);
        foreach ($attachments as $att) {
            $src = trim((string) data_get($att, 'media.image.src', ''));
            if ($src !== '') {
                $urls[] = $src;
            }
            $subs = (array) data_get($att, 'subattachments.data', []);
            foreach ($subs as $sub) {
                $subSrc = trim((string) data_get($sub, 'media.image.src', ''));
                if ($subSrc !== '') {
                    $urls[] = $subSrc;
                }
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Khám phá nguồn công khai qua Bing Web RSS (tiếng Việt — gồm cả bài công khai Facebook & cổng cưới hỏi VN).
     * Tôn trọng robots.txt, kiểm tra SSRF và tự bỏ qua trang yêu cầu đăng nhập / CAPTCHA.
     *
     * @return array{source_type: string, source_hash: string, source_domain: string, source_title: string, raw_text: string, image_urls: list<string>, seed_keyword: string}|null
     */
    protected function discoverFromPublicSearch(string $channel, string $seedKeyword, bool $skipDnsLookup): ?array
    {
        $queries = [
            "site:facebook.com {$seedKeyword}",
            "{$seedKeyword} cưới hỏi Việt Nam",
        ];

        foreach ($queries as $query) {
            $hits = $this->searchBingRss($query);
            foreach ($hits as $hit) {
                $url = (string) ($hit['url'] ?? '');
                $title = trim((string) ($hit['title'] ?? ''));
                $snippet = trim((string) ($hit['snippet'] ?? ''));

                $urlCheck = $this->crawler->validateSafePublicUrl($url, $skipDnsLookup);
                if (! $urlCheck['safe']) {
                    continue;
                }

                $canonical = (string) $urlCheck['canonical_url'];
                $domain = (string) $urlCheck['domain'];
                $sourceHash = hash('sha256', 'public_search|'.$channel.'|'.$canonical);

                if (CommunityAutoPublishSource::query()->where('source_hash', $sourceHash)->exists()) {
                    continue;
                }

                // Tải nội dung công khai & ảnh OpenGraph nếu domain cho phép robots.txt và không có tường đăng nhập
                $extracted = $this->extractPublicPageTextAndImages($canonical, $domain);
                $combinedText = trim($title."\n\n".($extracted['text'] !== '' ? $extracted['text'] : $snippet));

                if (mb_strlen($combinedText, 'UTF-8') < 45) {
                    continue;
                }

                return [
                    'source_type' => str_contains($domain, 'facebook.com') ? 'facebook_public_search' : 'public_search',
                    'source_hash' => $sourceHash,
                    'source_domain' => $domain,
                    'source_title' => Str::limit($title !== '' ? $title : $seedKeyword, 160, ''),
                    'raw_text' => Str::limit($combinedText, 2200, ''),
                    'image_urls' => $extracted['images'],
                    'seed_keyword' => $seedKeyword,
                ];
            }
        }

        return null;
    }

    /**
     * @return list<array{title: string, url: string, snippet: string}>
     */
    protected function searchBingRss(string $query): array
    {
        try {
            $res = Http::withHeaders([
                'User-Agent' => 'MayHenCommunityCurator/1.0 (+https://mayhen.vn)',
                'Accept-Language' => 'vi-VN,vi;q=0.9',
            ])
                ->timeout(7)
                ->get('https://www.bing.com/search', [
                    'q' => $query,
                    'format' => 'rss',
                    'mkt' => 'vi-VN',
                    'setlang' => 'vi',
                ]);

            if (! $res->successful()) {
                return [];
            }

            $xmlBody = (string) $res->body();
            if ($xmlBody === '' || ! str_contains($xmlBody, '<item>')) {
                return [];
            }

            $prev = libxml_use_internal_errors(true);
            $dom = new DOMDocument('1.0', 'UTF-8');
            $loaded = @$dom->loadXML($xmlBody, LIBXML_NONET | LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            if (! $loaded) {
                return [];
            }

            $hits = [];
            foreach ($dom->getElementsByTagName('item') as $item) {
                $title = trim((string) ($item->getElementsByTagName('title')->item(0)?->textContent ?? ''));
                $link = trim((string) ($item->getElementsByTagName('link')->item(0)?->textContent ?? ''));
                $desc = trim(strip_tags((string) ($item->getElementsByTagName('description')->item(0)?->textContent ?? '')));

                if ($link !== '' && $title !== '') {
                    $hits[] = [
                        'title' => $title,
                        'url' => $link,
                        'snippet' => $desc,
                    ];
                }
                if (count($hits) >= 8) {
                    break;
                }
            }

            return $hits;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Trích xuất đoạn văn & ảnh công khai (OpenGraph + ảnh bài viết) từ 1 URL công khai;
     * tuyệt đối không vượt login wall hay CAPTCHA.
     *
     * @return array{text: string, images: list<string>}
     */
    protected function extractPublicPageTextAndImages(string $url, string $domain): array
    {
        // Với facebook.com thường yêu cầu đăng nhập hoặc chặn robots -> chỉ dùng snippet tìm kiếm công khai, không cố crawl vượt tường
        if (str_contains($domain, 'facebook.com') || str_contains($domain, 'fb.com')) {
            return ['text' => '', 'images' => []];
        }

        if (! $this->crawler->isAllowedByRobotsTxt($url)) {
            return ['text' => '', 'images' => []];
        }

        try {
            $res = Http::withHeaders([
                'User-Agent' => 'MayHenCommunityCurator/1.0 (+https://mayhen.vn)',
                'Accept' => 'text/html,application/xhtml+xml;q=0.9',
                'Accept-Language' => 'vi-VN,vi;q=0.9',
            ])
                ->timeout(7)
                ->withOptions(['allow_redirects' => ['max' => 3]])
                ->get($url);

            if (! $res->successful()) {
                return ['text' => '', 'images' => []];
            }

            $contentType = strtolower((string) $res->header('Content-Type'));
            if (! str_contains($contentType, 'text/html')) {
                return ['text' => '', 'images' => []];
            }

            $html = substr((string) $res->body(), 0, 450_000);
            if ($html === '' || preg_match('/captcha|cf-turnstile|verify you are human|đăng nhập để tiếp tục/iu', $html) === 1) {
                return ['text' => '', 'images' => []];
            }

            $prev = libxml_use_internal_errors(true);
            $dom = new DOMDocument('1.0', 'UTF-8');
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            $xpath = new DOMXPath($dom);
            $images = [];

            // Ưu tiên og:image / twitter:image
            $metaNodes = $xpath->query('//meta[@property="og:image" or @name="twitter:image"]/@content');
            if ($metaNodes !== false) {
                foreach ($metaNodes as $node) {
                    $resolved = $this->resolveAbsoluteUrl($url, trim((string) $node->nodeValue));
                    if ($resolved !== null) {
                        $images[] = $resolved;
                    }
                }
            }

            // Bổ sung ảnh trong nội dung bài viết (bỏ icon/logo/svg/avatar nhỏ)
            $imgNodes = $xpath->query('//article//img/@src | //main//img/@src | //img/@data-src | //img/@src');
            if ($imgNodes !== false) {
                foreach ($imgNodes as $node) {
                    $src = trim((string) $node->nodeValue);
                    if ($src === '' || str_starts_with($src, 'data:') || preg_match('/(logo|icon|avatar|emoji|spinner|sprite|badge|banner-ad|\.svg)/i', $src) === 1) {
                        continue;
                    }
                    $resolved = $this->resolveAbsoluteUrl($url, $src);
                    if ($resolved !== null) {
                        $images[] = $resolved;
                    }
                    if (count($images) >= 8) {
                        break;
                    }
                }
            }

            $metaDesc = trim((string) ($xpath->query('//meta[@property="og:description" or @name="description"]/@content')->item(0)?->nodeValue ?? ''));
            $paragraphs = [];
            if ($metaDesc !== '') {
                $paragraphs[] = $metaDesc;
            }
            $pNodes = $xpath->query('//article//p | //main//p | //p');
            if ($pNodes !== false) {
                foreach ($pNodes as $p) {
                    $t = trim(preg_replace('/\s+/u', ' ', (string) $p->textContent) ?? '');
                    if (mb_strlen($t, 'UTF-8') >= 40) {
                        $paragraphs[] = $t;
                    }
                    if (count($paragraphs) >= 6) {
                        break;
                    }
                }
            }

            return [
                'text' => implode("\n", array_slice(array_values(array_unique($paragraphs)), 0, 6)),
                'images' => array_values(array_unique($images)),
            ];
        } catch (Throwable) {
            return ['text' => '', 'images' => []];
        }
    }

    /**
     * @return array{url: string, hash: string}|null
     */
    protected function downloadSingleImageAsWebp(string $imgUrl, string $subdir, bool $skipDnsLookup): ?array
    {
        if (! $this->isSafePublicImageUrl($imgUrl, $skipDnsLookup)) {
            return null;
        }

        try {
            $res = Http::withHeaders([
                'User-Agent' => 'MayHenCommunityCurator/1.0 (+https://mayhen.vn)',
                'Accept' => 'image/webp,image/jpeg,image/png,*/*;q=0.5',
            ])
                ->timeout(8)
                ->withOptions(['allow_redirects' => ['max' => 3]])
                ->get($imgUrl);

            if (! $res->successful()) {
                return null;
            }

            $binary = (string) $res->body();
            if ($binary === '' || strlen($binary) > 6 * 1024 * 1024) {
                return null;
            }

            $info = @getimagesizefromstring($binary);
            if (! is_array($info) || empty($info['mime'])) {
                return null;
            }

            $mime = strtolower((string) $info['mime']);
            $w = (int) ($info[0] ?? 0);
            $h = (int) ($info[1] ?? 0);
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $w < 320 || $h < 240) {
                return null;
            }

            $imgHash = hash('sha256', $binary);
            if (CommunityAutoPublishSource::query()->where('image_hash', $imgHash)->exists()) {
                return null;
            }

            $encoded = $this->reencodeBinaryToWebp($binary, 1440);
            if ($encoded === null) {
                return null;
            }

            $relative = $subdir.'/'.Str::uuid()->toString().'.webp';
            Storage::disk('public')->put($relative, $encoded);

            return [
                'url' => '/storage/'.$relative,
                'hash' => $imgHash,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{urls: list<string>, primary_image_hash: ?string}
     */
    protected function pickLocalCuratedImages(string $subdir, int $count): array
    {
        $blogDir = public_path('assets/client/images/blog');
        if (! is_dir($blogDir)) {
            return ['urls' => [], 'primary_image_hash' => null];
        }

        $files = glob($blogDir.'/*.{webp,jpg,jpeg,png}', GLOB_BRACE) ?: [];
        if ($files === []) {
            return ['urls' => [], 'primary_image_hash' => null];
        }

        shuffle($files);
        $urls = [];
        $primaryHash = null;

        foreach (array_slice($files, 0, max(1, $count)) as $absPath) {
            $binary = @file_get_contents($absPath);
            if (! is_string($binary) || $binary === '') {
                continue;
            }
            $encoded = $this->reencodeBinaryToWebp($binary, 1440);
            if ($encoded === null) {
                continue;
            }
            $relative = $subdir.'/'.Str::uuid()->toString().'.webp';
            Storage::disk('public')->put($relative, $encoded);
            $urls[] = '/storage/'.$relative;
            $primaryHash ??= hash('sha256', $binary);
        }

        return [
            'urls' => $urls,
            'primary_image_hash' => $primaryHash,
        ];
    }

    protected function reencodeBinaryToWebp(string $binary, int $maxDim): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        $src = @imagecreatefromstring($binary);
        if ($src === false) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $targetW = $origW;
        $targetH = $origH;

        if ($origW > $maxDim || $origH > $maxDim) {
            $ratio = min($maxDim / max(1, $origW), $maxDim / max(1, $origH));
            $targetW = max(1, (int) round($origW * $ratio));
            $targetH = max(1, (int) round($origH * $ratio));
        }

        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
        imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        ob_start();
        $ok = imagewebp($canvas, null, 84);
        $out = ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($src);

        return ($ok && is_string($out) && $out !== '') ? $out : null;
    }

    protected function isSafePublicImageUrl(string $rawUrl, bool $skipDnsLookup): bool
    {
        $parsed = parse_url(trim($rawUrl));
        if (! is_array($parsed)) {
            return false;
        }
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parsed['host'] ?? '')));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || ! str_contains($host, '.')) {
            return false;
        }
        if (isset($parsed['user']) || isset($parsed['pass'])) {
            return false;
        }

        $blockedHosts = ['localhost', '127.0.0.1', '0.0.0.0', '::1', '169.254.169.254', 'metadata.google.internal'];
        if (in_array($host, $blockedHosts, true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        if (! $skipDnsLookup) {
            $ips = @gethostbynamel($host);
            if (is_array($ips) && $ips !== []) {
                foreach ($ips as $ip) {
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    protected function resolveAbsoluteUrl(string $baseUrl, string $relative): ?string
    {
        $rel = trim($relative);
        if ($rel === '') {
            return null;
        }
        if (str_starts_with($rel, 'https://') || str_starts_with($rel, 'http://')) {
            return $rel;
        }
        $base = parse_url($baseUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }
        if (str_starts_with($rel, '//')) {
            return $base['scheme'].':'.$rel;
        }
        if (str_starts_with($rel, '/')) {
            return $base['scheme'].'://'.$base['host'].$rel;
        }

        return $base['scheme'].'://'.$base['host'].'/'.ltrim($rel, '/');
    }
}
