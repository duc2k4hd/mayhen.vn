<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mỗi người chỉ có một yêu cầu "tốn lượt" đang chạy trên mỗi công cụ.
 * Nhờ vậy việc "đếm lượt → gọi AI → lưu" không bị các yêu cầu song song lách giới hạn.
 */
class SerializeQuotaRequests
{
    /** Controller (bỏ đuôi "Controller") => các action tốn lượt. */
    public const ACTIONS = [
        'Tarot' => ['createSession', 'completeSession', 'manualPhysicalReading', 'followup', 'reinterpret'],
        'TuVi' => ['generate', 'followup', 'synastryCreate'],
        'Iching' => ['cast', 'followup', 'reinterpret'],
        'Numerology' => ['store', 'followup', 'loveStore'],
        'Bazi' => ['calculate', 'compareMethods', 'annualFlow', 'analyzeLove', 'followup', 'searchReverse'],
        'MarriageCompatibility' => ['analyze', 'followup'],
        'Personality' => ['submit', 'analyzeWithAi', 'askCoach', 'generateGrowthPlan'],
        'Palmistry' => ['store', 'retry'],
        'Community' => ['storePost'],
        'CommunityStory' => ['store'],
        'Reel' => ['store'],
        'WeddingJourney' => ['createProject', 'apiGenerateScript', 'enrichStandardTasks'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->lockKey($request);
        if ($key === null) {
            return $next($request);
        }

        // Tự nhả sau 3 phút nếu tiến trình chết giữa chừng.
        $lock = Cache::lock($key, 180);
        if (! $lock->get()) {
            $message = 'Yêu cầu trước của bạn đang được xử lý. Vui lòng đợi xong rồi thử lại.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'code' => 'REQUEST_IN_PROGRESS', 'message' => $message], 429)
                : back()->withInput()->with('error', $message);
        }

        try {
            return $next($request);
        } finally {
            $lock->release();
        }
    }

    public function lockKey(Request $request): ?string
    {
        $action = (string) $request->route()?->getActionName();
        if (! preg_match('/^App\\\\Http\\\\Controllers\\\\Client\\\\(\w+)Controller@(\w+)$/', $action, $match)
            || ! in_array($match[2], self::ACTIONS[$match[1]] ?? [], true)) {
            return null;
        }

        $who = $request->user()?->id ?? 'guest:'.$request->session()->getId();

        return "quota-request:{$match[1]}:{$who}";
    }
}
