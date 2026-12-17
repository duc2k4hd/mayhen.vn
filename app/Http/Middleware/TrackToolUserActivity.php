<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\UserActivityLog;
use App\Services\Admin\ToolInsightCollectorService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Middleware ghi nhận hành vi sử dụng các công cụ Mây Hẹn (siêu nhẹ, không làm chậm response).
 * - Chặn tuyệt đối bot/crawler/scanner để không làm phình bảng user_activity_logs.
 * - Chống ghi trùng lặp page_view trong 10 phút/phiên/công cụ; luôn ghi đầy đủ thao tác ghi (POST/PUT/PATCH/DELETE).
 */
class TrackToolUserActivity
{
    /** @var array<string, string> Prefix URL => tool_key */
    protected const TRACKED_PREFIXES = [
        'xem-ngay-cuoi' => 'wedding_date',
        'to-chuc-dam-cuoi' => 'wedding_journey',
        'cao-ly-dau-hinh' => 'marriage_compatibility',
        'xem-tuoi-vo-chong' => 'marriage_compatibility',
        'bat-tu' => 'bazi',
        'lich-am' => 'calendar',
        'tarot' => 'tarot',
        'than-so-hoc' => 'numerology',
        'tu-vi' => 'tuvi',
        'gieo-que' => 'iching',
        'gia-pha' => 'family_tree',
    ];

    /** @var string Regex nhận diện nhanh bot tìm kiếm, SEO crawler, uptime monitor & script tự động */
    protected const BOT_UA_PATTERN = '/bot|crawl|spider|slurp|mediapartners|adsbot|bingpreview|ahrefs|semrush|mj12|dotbot|bytespider|petalbot|yandex|baidu|duckduck|sogou|exabot|facebot|facebookexternalhit|twitterbot|linkedinbot|telegrambot|whatsapp|zalo|discordbot|pinterest|applebot|gptbot|oai-searchbot|chatgpt|claudebot|claude-user|perplexity|google-extended|lighthouse|pagespeed|gtmetrix|pingdom|uptimerobot|statuscake|headless|phantomjs|selenium|playwright|puppeteer|curl|wget|python-requests|python-urllib|go-http-client|java\/|okhttp|axios|postman|insomnia|scrapy/i';

    protected static ?bool $hasLogsTable = null;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $path = ltrim($request->path(), '/');
            $toolKey = $this->resolveToolKey($path);
            if ($toolKey === null) {
                return $response;
            }

            $statusCode = $response->getStatusCode();
            if ($statusCode >= 400 || ! $this->hasActivityLogsTable()) {
                return $response;
            }

            // Bỏ qua 100% bot/crawler/script tự động để tránh phình DB hàng chục nghìn dòng rác
            $userAgent = trim((string) $request->userAgent());
            if ($this->isAutomatedTraffic($userAgent)) {
                return $response;
            }

            // Chỉ ghi log đối với thao tác ghi (POST/PATCH/PUT/DELETE) hoặc lượt truy cập trang chính của công cụ
            $method = strtoupper($request->method());
            $isWrite = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
            $isPageView = $method === 'GET' && ! $request->expectsJson() && $statusCode >= 200 && $statusCode < 300;

            if (! $isWrite && ! $isPageView) {
                return $response;
            }

            // Chống spam trùng lặp page_view: mỗi người dùng / IP chỉ ghi tối đa 1 lượt xem cho mỗi công cụ trong 10 phút
            if ($isPageView && ! app()->runningUnitTests()) {
                $actorKey = $request->user()?->id
                    ? 'u_'.$request->user()->id
                    : 'ip_'.sha1((string) $request->ip());
                $dedupeKey = "mayhen_tool_pv_{$toolKey}_{$actorKey}";
                if (! Cache::add($dedupeKey, 1, 600)) {
                    return $response;
                }
            }

            $routeName = $request->route()?->getName();
            $action = $isWrite ? 'submit_or_mutate' : 'page_view';

            UserActivityLog::create([
                'user_id' => $request->user()?->id,
                'session_id' => $request->hasSession() ? substr((string) $request->session()->getId(), 0, 100) : null,
                'tool_key' => $toolKey,
                'action' => $action,
                'route_name' => $routeName ? substr($routeName, 0, 120) : null,
                'method' => $method,
                'url' => substr($request->fullUrl(), 0, 300),
                'summary' => ($isWrite ? 'Thao tác dữ liệu' : 'Truy cập trang').' · '.$path,
                'metadata_json' => [
                    'status_code' => $statusCode,
                    'referer' => $request->headers->get('referer') ? substr((string) $request->headers->get('referer'), 0, 180) : null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr($userAgent, 0, 300),
                'created_at' => now(),
            ]);

            // Tự động lưu dữ liệu người dùng nhập + kết quả phân tích gọn sạch (tách riêng từng loại công cụ) cho AI phân tích nhu cầu
            if ($isWrite && $statusCode >= 200 && $statusCode < 400) {
                $analysisPayload = [];
                if ($response instanceof JsonResponse) {
                    $decoded = $response->getData(true);
                    if (is_array($decoded)) {
                        $analysisPayload = $decoded;
                    }
                }

                $intent = $routeName ? str_replace('.', '_', $routeName) : str_replace('/', '_', substr($path, 0, 55));
                app(ToolInsightCollectorService::class)->record(
                    $toolKey,
                    $intent,
                    $request->all(),
                    $analysisPayload,
                    null,
                    $request
                );
            }
        } catch (Throwable) {
            // Không bao giờ làm gián đoạn trải nghiệm người dùng nếu ghi log lỗi
        }

        return $response;
    }

    protected function resolveToolKey(string $path): ?string
    {
        foreach (self::TRACKED_PREFIXES as $prefix => $key) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return $key;
            }
        }

        return null;
    }

    protected function isAutomatedTraffic(string $userAgent): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }

        if ($userAgent === '' || strlen($userAgent) < 12) {
            return true;
        }

        return preg_match(self::BOT_UA_PATTERN, $userAgent) === 1;
    }

    protected function hasActivityLogsTable(): bool
    {
        if (self::$hasLogsTable === null || app()->runningUnitTests()) {
            self::$hasLogsTable = Schema::hasTable('user_activity_logs');
        }

        return self::$hasLogsTable;
    }
}
