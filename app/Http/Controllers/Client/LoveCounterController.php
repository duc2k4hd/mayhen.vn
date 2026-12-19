<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\LoveCouple;
use App\Models\LoveEvent;
use App\Models\LoveMemory;
use App\Models\LoveNote;
use App\Services\LoveCounterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoveCounterController extends Controller
{
    public function __construct(
        protected LoveCounterService $loveCounterService
    ) {}

    /**
     * Trang SEO công khai Đếm Ngày Yêu Online (/dem-ngay-yeu).
     * Nếu tài khoản đang đăng nhập đã thiết lập cặp đôi, hiển thị góc kỷ niệm riêng đẹp nhất của hai người thay vì ô nhập mới.
     */
    public function index(): View
    {
        $user = Auth::user();
        $coupleState = null;

        if ($user !== null) {
            $state = $this->loveCounterService->buildPageState($user);
            if (! ($state['needs_setup'] ?? true) && ! empty($state['couple']['id'])) {
                $coupleState = $state;
            }
        }

        return view('client.pages.love-counter.index', [
            'isAuthenticated' => $user !== null,
            'coupleState' => $coupleState,
        ]);
    }

    /**
     * Web App Manifest riêng cho ứng dụng Đếm Ngày Yêu (PWA cài trên Desktop & Mobile).
     */
    public function manifest(): Response
    {
        $payload = [
            'id' => '/dem-ngay-yeu/nhat-ky',
            'name' => 'Đếm Ngày Yêu — Mây Hẹn',
            'short_name' => 'Đếm Ngày Yêu',
            'description' => 'Ứng dụng đếm ngày yêu, lưu giữ nhật ký ảnh kỷ niệm, đếm ngược ngày đặc biệt và sổ ước nguyện riêng tư dành cho hai người.',
            'start_url' => '/dem-ngay-yeu/nhat-ky?source=pwa',
            'scope' => '/dem-ngay-yeu',
            'display' => 'standalone',
            'display_override' => ['window-controls-overlay', 'standalone', 'minimal-ui'],
            'orientation' => 'portrait-primary',
            'background_color' => '#FAF6F1',
            'theme_color' => '#5A0239',
            'lang' => 'vi',
            'dir' => 'ltr',
            'categories' => ['lifestyle', 'social'],
            'icons' => [
                [
                    'src' => asset('assets/client/images/love-counter/pwa/icon-192x192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('assets/client/images/love-counter/pwa/icon-512x512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('assets/client/images/love-counter/pwa/icon-maskable-512x512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Nhật ký kỷ niệm',
                    'short_name' => 'Kỷ niệm',
                    'url' => '/dem-ngay-yeu/nhat-ky#memories',
                    'icons' => [['src' => asset('assets/client/images/love-counter/pwa/icon-192x192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Sự kiện & Cột mốc',
                    'short_name' => 'Sự kiện',
                    'url' => '/dem-ngay-yeu/nhat-ky#milestones',
                    'icons' => [['src' => asset('assets/client/images/love-counter/pwa/icon-192x192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Sổ ước nguyện',
                    'short_name' => 'Ước nguyện',
                    'url' => '/dem-ngay-yeu/nhat-ky#wishes',
                    'icons' => [['src' => asset('assets/client/images/love-counter/pwa/icon-192x192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Thống kê tình yêu',
                    'short_name' => 'Thống kê',
                    'url' => '/dem-ngay-yeu/nhat-ky#stats',
                    'icons' => [['src' => asset('assets/client/images/love-counter/pwa/icon-192x192.png'), 'sizes' => '192x192']],
                ],
            ],
            'screenshots' => [
                [
                    'src' => asset('assets/client/images/love-counter/showcase/desktop-01-tong-quan.webp'),
                    'sizes' => '1440x776',
                    'type' => 'image/webp',
                    'form_factor' => 'wide',
                    'label' => 'Không gian Đếm Ngày Yêu trên máy tính',
                ],
                [
                    'src' => asset('assets/client/images/love-counter/showcase/desktop-02-ky-niem.webp'),
                    'sizes' => '1440x821',
                    'type' => 'image/webp',
                    'form_factor' => 'wide',
                    'label' => 'Nhật ký ảnh kỷ niệm của hai người',
                ],
                [
                    'src' => asset('assets/client/images/love-counter/showcase/mobile-01-tong-quan.webp'),
                    'sizes' => '600x1298',
                    'type' => 'image/webp',
                    'form_factor' => 'narrow',
                    'label' => 'Giao diện Đếm Ngày Yêu trên điện thoại',
                ],
                [
                    'src' => asset('assets/client/images/love-counter/showcase/mobile-02-ky-niem.webp'),
                    'sizes' => '600x1298',
                    'type' => 'image/webp',
                    'form_factor' => 'narrow',
                    'label' => 'Lưu giữ kỷ niệm mượt mà trên di động',
                ],
            ],
        ];

        return response(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '{}',
            200,
            [
                'Content-Type' => 'application/manifest+json; charset=UTF-8',
                'Cache-Control' => 'public, max-age=3600',
            ]
        );
    }

    /**
     * Service Worker cô lập hoàn toàn trong phạm vi /dem-ngay-yeu (không ảnh hưởng các trang khác của Mây Hẹn).
     */
    public function serviceWorker(): Response
    {
        $iconUrl = asset('assets/client/images/love-counter/pwa/icon-192x192.png');

        $script = <<<JS
const CACHE_NAME = 'mayhen-love-pwa-v1';
const STATIC_PRECACHE = [
    '{$iconUrl}',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_PRECACHE))
            .catch(() => {})
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => k.startsWith('mayhen-love-pwa-') && k !== CACHE_NAME)
                    .map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Tuyệt đối không cache API, đăng nhập hay dữ liệu riêng tư
    if (url.pathname.includes('/api/') || url.pathname.startsWith('/dang-nhap')) {
        return;
    }

    // Chỉ cache tài nguyên tĩnh CSS/JS/ảnh của ứng dụng
    if (url.pathname.startsWith('/assets/client/')) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) =>
                cache.match(req).then((cached) => {
                    const networkFetch = fetch(req).then((res) => {
                        if (res && res.ok) {
                            cache.put(req, res.clone()).catch(() => {});
                        }
                        return res;
                    }).catch(() => cached);
                    return cached || networkFetch;
                })
            )
        );
        return;
    }

    // Trang HTML: luôn ưu tiên mạng, chỉ hiển thị màn hình ngoại tuyến thân thiện khi mất mạng
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => new Response(
                '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đếm Ngày Yêu — Ngoại tuyến</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#FAF6F1;color:#2E2520;font-family:system-ui,-apple-system,sans-serif;padding:24px;text-align:center}.box{max-width:360px}h1{font-size:22px;margin:0 0 10px;color:#5A0239}p{font-size:15px;line-height:1.6;color:#6E5F56;margin:0 0 20px}button{background:#5A0239;color:#fff;border:0;border-radius:999px;padding:12px 24px;font-size:15px;font-weight:600;cursor:pointer}</style></head><body><div class="box"><h1>Đang mất kết nối mạng</h1><p>Hãy kiểm tra Wi-Fi hoặc 4G rồi thử tải lại để mở không gian Đếm Ngày Yêu của hai bạn.</p><button onclick="location.reload()">Thử kết nối lại</button></div></body></html>',
                { status: 503, headers: { 'Content-Type': 'text/html; charset=UTF-8' } }
            ))
        );
    }
});
JS;

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Service-Worker-Allowed' => '/dem-ngay-yeu',
        ]);
    }

    /**
     * Trang chức năng & quản lý Đếm Ngày Yêu riêng tư (/dem-ngay-yeu/nhat-ky — yêu cầu đăng nhập).
     */
    public function workspace(Request $request): View
    {
        $user = $request->user();
        $initialState = $this->loveCounterService->buildPageState($user);

        return view('client.pages.love-counter.workspace', [
            'initialState' => $initialState,
            'flashNotice' => $request->session()->get('love_counter_notice'),
            'flashError' => $request->session()->get('love_counter_error'),
        ]);
    }

    /**
     * Chấp nhận lời mời kết nối qua đường dẫn email / Zalo (/dem-ngay-yeu/chap-nhan/{token}).
     */
    public function acceptInviteLink(Request $request, string $token): RedirectResponse
    {
        $user = Auth::user();
        if ($user === null) {
            return redirect()->route('login', [
                'redirect' => route('love_counter.accept', ['token' => $token], false),
            ])->with('info', 'Hãy đăng nhập bằng đúng email nhận lời mời để kết nối Đếm Ngày Yêu cùng người thương.');
        }

        try {
            $couple = $this->loveCounterService->acceptInviteByToken($user, $token);

            return redirect()->route('love_counter.workspace')
                ->with('love_counter_notice', "Kết nối thành công cùng {$couple->partner_one_name}! Hai bạn đã dùng chung trang Đếm Ngày Yêu.");
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?: 'Không thể xác nhận lời mời kết nối.';

            return redirect()->route('love_counter.workspace')
                ->with('love_counter_error', $firstMessage);
        }
    }

    /**
     * Thiết lập ban đầu cho cặp đôi mới (tên 2 người, ngày yêu thật & mời email tùy chọn).
     */
    public function setupCouple(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'partner_one_name' => ['required', 'string', 'max:80'],
            'partner_two_name' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date', 'before_or_equal:today'],
            'partner_email' => ['nullable', 'email', 'max:190'],
        ], [
            'partner_one_name.required' => 'Vui lòng nhập tên của bạn.',
            'partner_two_name.required' => 'Vui lòng nhập tên người thương.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu yêu của hai bạn.',
            'start_date.before_or_equal' => 'Ngày bắt đầu yêu không được lớn hơn hôm nay.',
            'partner_email.email' => 'Địa chỉ email của người thương chưa đúng định dạng.',
        ]);

        $user = $request->user();
        $result = $this->loveCounterService->initializeCoupleSetup($user, $validated);

        $msg = 'Đã tạo xong trang Đếm Ngày Yêu của hai bạn!';
        if (! empty($validated['partner_email'])) {
            $msg = $result['mail_sent']
                ? 'Đã khởi tạo thành công và gửi lời mời kết nối tới email của người thương!'
                : 'Đã khởi tạo thành công! Bạn có thể sao chép đường link lời mời trong mục Cài đặt để gửi Zalo.';
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'invite_url' => $result['invite_url'],
            'mail_warning' => $result['mail_warning'],
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Làm mới trạng thái JSON cho trang quản lý khi đã đăng nhập.
     */
    public function state(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Mời người yêu qua email (quy tắc cứng: 1 cặp đôi = đúng 2 email).
     */
    public function invitePartner(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'partner_name' => ['nullable', 'string', 'max:80'],
        ], [
            'email.required' => 'Vui lòng nhập email của người thương.',
            'email.email' => 'Địa chỉ email chưa đúng định dạng.',
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $result = $this->loveCounterService->invitePartnerByEmail(
            $couple,
            $user,
            (string) $validated['email'],
            $validated['partner_name'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => $result['mail_sent']
                ? 'Đã gửi lời mời ghép đôi tới email của người thương!'
                : 'Đã tạo liên kết lời mời ghép đôi. Bạn có thể sao chép gửi người yêu ngay.',
            'invite_url' => $result['invite_url'],
            'mail_sent' => $result['mail_sent'],
            'mail_warning' => $result['mail_warning'],
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Chấp nhận lời mời trực tiếp từ thông báo trên ứng dụng.
     */
    public function acceptInviteApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->acceptInviteByToken($user, (string) $validated['token']);

        return response()->json([
            'success' => true,
            'message' => "Chúc mừng! Bạn đã ghép đôi thành công cùng {$couple->partner_one_name}.",
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Thu hồi lời mời ghép đôi đang chờ.
     */
    public function cancelInvite(Request $request): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->cancelPendingInvite($couple, $user);

        return response()->json([
            'success' => true,
            'message' => 'Đã thu hồi lời mời ghép đôi.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Hủy ghép đôi để giải phóng cả 2 email.
     */
    public function unpair(Request $request): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->unpairCouple($couple, $user);

        return response()->json([
            'success' => true,
            'message' => 'Đã hủy liên kết ghép đôi. Cả hai địa chỉ email hiện đã được giải phóng.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Cập nhật hồ sơ cặp đôi, ngày yêu, ảnh, màu nhấn và thống kê nền.
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'partner_one_name' => ['sometimes', 'required', 'string', 'max:80'],
            'partner_one_nickname' => ['nullable', 'string', 'max:80'],
            'partner_one_birthday' => ['nullable', 'date'],
            'partner_one_avatar' => ['nullable', 'string', 'max:255'],
            'partner_one_status' => ['nullable', 'string', 'max:140'],
            'partner_two_name' => ['sometimes', 'required', 'string', 'max:80'],
            'partner_two_nickname' => ['nullable', 'string', 'max:80'],
            'partner_two_birthday' => ['nullable', 'date'],
            'partner_two_avatar' => ['nullable', 'string', 'max:255'],
            'partner_two_status' => ['nullable', 'string', 'max:140'],
            'start_date' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'cover_photo_url' => ['nullable', 'string', 'max:255'],
            'polaroid_one_url' => ['nullable', 'string', 'max:255'],
            'polaroid_two_url' => ['nullable', 'string', 'max:255'],
            'today_moment_photo_url' => ['nullable', 'string', 'max:255'],
            'today_moment_caption' => ['nullable', 'string', 'max:255'],
            'love_note_content' => ['nullable', 'string', 'max:500'],
            'love_note_author' => ['nullable', 'string', 'max:80'],
            'accent_theme' => ['nullable', Rule::in([LoveCouple::THEME_TERRACOTTA, LoveCouple::THEME_DUSTY_ROSE, LoveCouple::THEME_SAGE])],
            'floating_hearts_enabled' => ['nullable', 'boolean'],
            'base_trips_count' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'base_photos_count' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'base_dates_count' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'milestone_key' => ['nullable', 'string', 'max:20'],
            'milestone_photo_url' => ['nullable', 'string', 'max:255'],
            'onboarding_dismissed' => ['nullable', 'boolean'],
            'email_notifications' => ['nullable', 'array'],
            'email_notifications.enabled' => ['nullable', 'boolean'],
            'email_notifications.direct_messages' => ['nullable', 'boolean'],
            'email_notifications.events_and_milestones' => ['nullable', 'boolean'],
            'email_notifications.warm_checkins' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->updateProfileAndSettings($couple, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu thay đổi của hai bạn.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Cập nhật nhanh bong bóng trạng thái cảm xúc.
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:140'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->updateStatus($couple, $user, (string) $validated['status']);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật trạng thái cảm xúc.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    /**
     * Gửi lời nhắn yêu thương hoặc thẻ gửi yêu thương nhanh.
     */
    public function sendLoveNote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'author' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', Rule::in([LoveNote::TYPE_NOTE, LoveNote::TYPE_PING])],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->sendLoveNote(
            $couple,
            $user,
            (string) $validated['message'],
            $validated['author'] ?? null,
            (string) ($validated['type'] ?? LoveNote::TYPE_NOTE)
        );

        return response()->json([
            'success' => true,
            'message' => 'Đã gửi yêu thương tới nửa kia!',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->markNotificationsRead($couple);

        return response()->json([
            'success' => true,
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function storeMemory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'memory_date' => ['required', 'date'],
            'category' => ['required', Rule::in([LoveMemory::CATEGORY_TRIP, LoveMemory::CATEGORY_DATE, LoveMemory::CATEGORY_MILESTONE])],
            'content' => ['required', 'string', 'max:4000'],
            'photo_url' => ['nullable', 'string', 'max:255'],
            'hashtags' => ['nullable'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->storeMemory($couple, $user, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu kỷ niệm mới vào Nhật ký yêu thương!',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function updateMemory(Request $request, int $memoryId): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'memory_date' => ['required', 'date'],
            'category' => ['required', Rule::in([LoveMemory::CATEGORY_TRIP, LoveMemory::CATEGORY_DATE, LoveMemory::CATEGORY_MILESTONE])],
            'content' => ['required', 'string', 'max:4000'],
            'photo_url' => ['nullable', 'string', 'max:255'],
            'hashtags' => ['nullable'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->updateMemory($couple, $memoryId, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật kỷ niệm.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function destroyMemory(Request $request, int $memoryId): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->deleteMemory($couple, $memoryId);

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa kỷ niệm.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function toggleMemoryLike(Request $request, int $memoryId): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->toggleMemoryLike($couple, $user, $memoryId);

        return response()->json([
            'success' => true,
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function addMemoryComment(Request $request, int $memoryId): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:300'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->addMemoryComment($couple, $user, $memoryId, (string) $validated['text']);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm ghi chú cho kỷ niệm.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function storeEvent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'event_date' => ['required', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'theme_tone' => ['nullable', Rule::in([LoveEvent::TONE_BLUSH, LoveEvent::TONE_SAGE])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->storeEvent($couple, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm sự kiện đếm ngược mới!',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function updateEvent(Request $request, int $eventId): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'event_date' => ['required', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'theme_tone' => ['nullable', Rule::in([LoveEvent::TONE_BLUSH, LoveEvent::TONE_SAGE])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->updateEvent($couple, $eventId, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật sự kiện.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function destroyEvent(Request $request, int $eventId): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->deleteEvent($couple, $eventId);

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa sự kiện.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function storeWish(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'plan_note' => ['nullable', 'string', 'max:120'],
            'is_completed' => ['nullable', 'boolean'],
            'photo_url' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->storeWish($couple, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm điều ước vào Sổ ước nguyện!',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function toggleWish(Request $request, int $wishId): JsonResponse
    {
        $validated = $request->validate([
            'is_completed' => ['nullable', 'boolean'],
            'photo_url' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:160'],
            'plan_note' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->toggleOrUpdateWish($couple, $wishId, $validated, $user);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật điều ước.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function destroyWish(Request $request, int $wishId): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->deleteWish($couple, $wishId);

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa điều ước.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function storeMood(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'mood_label' => ['required', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:200'],
            'mood_date' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->recordMood(
            $couple,
            $user,
            (int) $validated['score'],
            (string) $validated['mood_label'],
            $validated['note'] ?? null,
            $validated['mood_date'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Đã ghi nhận tâm trạng hôm nay!',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }

    public function uploadPhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ], [
            'photo.required' => 'Vui lòng chọn một bức ảnh để tải lên.',
            'photo.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'photo.mimes' => 'Chỉ hỗ trợ ảnh định dạng JPG, PNG hoặc WebP.',
            'photo.max' => 'Dung lượng ảnh tối đa là 5MB.',
        ]);

        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $uploaded = $this->loveCounterService->uploadCouplePhoto($couple, $request->file('photo'));

        return response()->json([
            'success' => true,
            'url' => $uploaded['url'],
            'message' => 'Tải ảnh lên thành công!',
        ]);
    }

    public function resetDemo(Request $request): JsonResponse
    {
        $user = $request->user();
        $couple = $this->loveCounterService->resolveOrCreateCoupleForUser($user);
        $this->loveCounterService->resetSampleData($couple, $user);

        return response()->json([
            'success' => true,
            'message' => 'Đã làm mới sạch toàn bộ dữ liệu cá nhân về trạng thái ban đầu.',
            'state' => $this->loveCounterService->buildPageState($user),
        ]);
    }
}
