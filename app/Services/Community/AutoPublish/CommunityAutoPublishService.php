<?php

declare(strict_types=1);

namespace App\Services\Community\AutoPublish;

use App\Models\CommunityAutoPublishSchedule;
use App\Models\CommunityAutoPublishSource;
use App\Models\CommunityPost;
use App\Models\CommunityReel;
use App\Models\Partner;
use App\Models\User;
use App\Services\Community\CommunityLinkSecurityService;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * Bộ điều phối AI Tự Động Đăng Bài (/community & /reels) theo khung giờ ngẫu nhiên mỗi ngày:
 * - Tái sử dụng 100% mô hình & API AI đã cài đặt trong /admin/ai-chatbot?tab=governance (LlmProviderInterface + AiGovernanceService).
 * - Lên lịch ngẫu nhiên N khung giờ/ngày (mặc định 3 bài Cộng đồng + 3 Reels) chia đều sáng/chiều/tối, tôn trọng khoảng cách tối thiểu.
 * - Viết lại toàn bộ nội dung bằng AI chuẩn tiếng Việt tự nhiên, TUYỆT ĐỐI loại bỏ mọi link website ngoài, tên miền, SĐT/email người lạ & dấu gạch trừ thừa.
 * - Lưu ảnh 100% cục bộ dạng WebP (không hotlink ngoài) và không làm sai lệch chỉ số doanh thu Admin (`fee_amount = 0`).
 */
class CommunityAutoPublishService
{
    public function __construct(
        protected AutoPublishSettingsService $settingsService,
        protected AutoPublishDiscoveryService $discovery,
        protected LlmProviderInterface $llm,
        protected AiGovernanceService $aiGovernance,
        protected CommunityLinkSecurityService $linkSecurity
    ) {}

    /**
     * Tạo lịch khung giờ ngẫu nhiên trong ngày cho cả 2 kênh (`community` và `reels`).
     * Hoàn toàn idempotent: slot đã tồn tại trong ngày sẽ được giữ nguyên trừ khi `$forceReplan = true`.
     *
     * @return array{community_planned: int, reels_planned: int}
     */
    public function planDailySlots(?CarbonInterface $date = null, bool $forceReplan = false): array
    {
        $settings = $this->settingsService->getSettings();
        $targetDate = ($date ? Carbon::instance($date) : now())->startOfDay();
        $dateStr = $targetDate->toDateString();

        if ($forceReplan) {
            CommunityAutoPublishSchedule::query()
                ->whereDate('schedule_date', $dateStr)
                ->where('status', CommunityAutoPublishSchedule::STATUS_PENDING)
                ->delete();
        }

        $planned = [
            'community_planned' => 0,
            'reels_planned' => 0,
        ];

        $channels = [
            CommunityAutoPublishSchedule::CHANNEL_COMMUNITY => [
                'enabled' => (bool) $settings['community_enabled'],
                'count' => (int) $settings['community_posts_per_day'],
                'result_key' => 'community_planned',
            ],
            CommunityAutoPublishSchedule::CHANNEL_REELS => [
                'enabled' => (bool) $settings['reels_enabled'],
                'count' => (int) $settings['reels_per_day'],
                'result_key' => 'reels_planned',
            ],
        ];

        foreach ($channels as $channel => $cfg) {
            if (! $cfg['enabled'] || $cfg['count'] <= 0) {
                continue;
            }

            $existingCount = CommunityAutoPublishSchedule::query()
                ->whereDate('schedule_date', $dateStr)
                ->where('target_channel', $channel)
                ->count();

            if ($existingCount >= $cfg['count']) {
                continue;
            }

            $needed = $cfg['count'] - $existingCount;
            $times = $this->generateRandomDailyTimes(
                date: $targetDate,
                count: $needed,
                startHour: (int) $settings['window_start_hour'],
                endHour: (int) $settings['window_end_hour'],
                minGapMinutes: (int) $settings['min_gap_minutes'],
                channelOffsetMinutes: $channel === CommunityAutoPublishSchedule::CHANNEL_REELS ? 23 : 0
            );

            $maxSlot = (int) CommunityAutoPublishSchedule::query()
                ->whereDate('schedule_date', $dateStr)
                ->where('target_channel', $channel)
                ->max('slot_index');

            foreach ($times as $idx => $scheduledAt) {
                $slotIdx = $maxSlot + $idx + 1;
                CommunityAutoPublishSchedule::query()->create([
                    'schedule_date' => $dateStr,
                    'target_channel' => $channel,
                    'slot_index' => $slotIdx,
                    'scheduled_at' => $scheduledAt,
                    'status' => CommunityAutoPublishSchedule::STATUS_PENDING,
                ]);
                $planned[$cfg['result_key']]++;
            }
        }

        return $planned;
    }

    /**
     * Nhịp chạy Cron: thoát ngay khi Admin đang TẮT; lên lịch ngày mới nếu chưa có;
     * chỉ xử lý tối đa 1 slot đã đến giờ mỗi nhịp để bảo vệ CPU/RAM hosting.
     *
     * @return array{ok: bool, status: string, message: string, schedule_id?: int, post_id?: int, reel_id?: int}
     */
    public function processDueSlot(bool $skipDnsLookup = false): array
    {
        $settings = $this->settingsService->getSettings();
        if (! $settings['enabled']) {
            return [
                'ok' => true,
                'status' => 'disabled',
                'message' => 'Tính năng AI Đăng Tự Động đang TẮT trong Admin.',
            ];
        }

        $this->planDailySlots(now(), false);

        // Hồi phục slot kẹt quá 20 phút (nếu tiến trình trước bị hosting kill)
        CommunityAutoPublishSchedule::query()
            ->where('status', CommunityAutoPublishSchedule::STATUS_RUNNING)
            ->where('updated_at', '<', now()->subMinutes(20))
            ->update([
                'status' => CommunityAutoPublishSchedule::STATUS_FAILED,
                'error_message' => 'Phiên xử lý trước quá thời gian phản hồi.',
                'executed_at' => now(),
            ]);

        $enabledChannels = [];
        if ($settings['community_enabled']) {
            $enabledChannels[] = CommunityAutoPublishSchedule::CHANNEL_COMMUNITY;
        }
        if ($settings['reels_enabled']) {
            $enabledChannels[] = CommunityAutoPublishSchedule::CHANNEL_REELS;
        }

        if ($enabledChannels === []) {
            return [
                'ok' => true,
                'status' => 'no_channel_enabled',
                'message' => 'Cả 2 kênh Cộng đồng và Reels đều đang tắt tự động đăng.',
            ];
        }

        $candidate = CommunityAutoPublishSchedule::query()
            ->where('status', CommunityAutoPublishSchedule::STATUS_PENDING)
            ->whereIn('target_channel', $enabledChannels)
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->first();

        if (! $candidate instanceof CommunityAutoPublishSchedule) {
            return [
                'ok' => true,
                'status' => 'idle',
                'message' => 'Chưa có khung giờ nào đến hạn đăng lúc này.',
            ];
        }

        // Khóa nguyên tử chống chạy đè
        $claimed = CommunityAutoPublishSchedule::query()
            ->whereKey($candidate->id)
            ->where('status', CommunityAutoPublishSchedule::STATUS_PENDING)
            ->update(['status' => CommunityAutoPublishSchedule::STATUS_RUNNING]);

        if ($claimed === 0) {
            return [
                'ok' => true,
                'status' => 'already_claimed',
                'message' => 'Khung giờ đã được tiến trình khác xử lý.',
            ];
        }

        $candidate->refresh();

        return $this->executeScheduleSlot($candidate, $settings, $skipDnsLookup);
    }

    /**
     * Admin bấm chạy thử ngay 1 bài cho kênh `community` hoặc `reels`.
     *
     * @return array{ok: bool, status: string, message: string, schedule_id?: int, post_id?: int, reel_id?: int}
     */
    public function runNowForChannel(string $channel, bool $skipDnsLookup = false): array
    {
        $safeChannel = $channel === CommunityAutoPublishSchedule::CHANNEL_REELS
            ? CommunityAutoPublishSchedule::CHANNEL_REELS
            : CommunityAutoPublishSchedule::CHANNEL_COMMUNITY;

        $settings = $this->settingsService->getSettings();
        $today = now()->toDateString();
        $nextSlot = ((int) CommunityAutoPublishSchedule::query()
            ->whereDate('schedule_date', $today)
            ->where('target_channel', $safeChannel)
            ->max('slot_index')) + 1;

        $schedule = CommunityAutoPublishSchedule::query()->create([
            'schedule_date' => $today,
            'target_channel' => $safeChannel,
            'slot_index' => $nextSlot,
            'scheduled_at' => now(),
            'status' => CommunityAutoPublishSchedule::STATUS_RUNNING,
        ]);

        return $this->executeScheduleSlot($schedule, $settings, $skipDnsLookup);
    }

    /**
     * Thực thi trọn quy trình cho 1 slot: Tìm nguồn -> Tải ảnh WebP cục bộ -> AI viết lại -> Lọc sạch link -> Xuất bản.
     *
     * @param  array<string, mixed>  $settings
     * @return array{ok: bool, status: string, message: string, schedule_id: int, post_id?: int, reel_id?: int}
     */
    protected function executeScheduleSlot(
        CommunityAutoPublishSchedule $schedule,
        array $settings,
        bool $skipDnsLookup
    ): array {
        $channel = $schedule->target_channel;

        try {
            $candidate = $this->discovery->discoverCandidate($channel, $settings, $skipDnsLookup);
            $aiRes = $this->rewriteWithTrainedAi($channel, $candidate);

            if (! $aiRes['ok']) {
                $schedule->update([
                    'status' => CommunityAutoPublishSchedule::STATUS_FAILED,
                    'source_type' => $candidate['source_type'],
                    'source_hash' => $candidate['source_hash'],
                    'source_title' => $candidate['source_title'],
                    'ai_model' => $aiRes['model'],
                    'error_message' => Str::limit((string) $aiRes['error'], 280, ''),
                    'executed_at' => now(),
                ]);

                return [
                    'ok' => false,
                    'status' => 'ai_failed',
                    'message' => 'AI chưa phản hồi hợp lệ: '.$aiRes['error'],
                    'schedule_id' => $schedule->id,
                ];
            }

            $imagesRes = $this->discovery->storeCleanLocalImages(
                imageUrls: $candidate['image_urls'],
                channel: $channel,
                maxImages: $channel === CommunityAutoPublishSchedule::CHANNEL_REELS ? 3 : 4,
                skipDnsLookup: $skipDnsLookup
            );

            [$authorUser, $authorPartner] = $this->resolveNaturalPersona($channel);

            if ($channel === CommunityAutoPublishSchedule::CHANNEL_REELS) {
                $reel = $this->publishReelFromAiPayload($aiRes['payload'], $imagesRes['urls'], $authorUser, $authorPartner);

                $this->recordUsedSource($candidate, $channel, $imagesRes['primary_image_hash']);
                $schedule->update([
                    'status' => CommunityAutoPublishSchedule::STATUS_PUBLISHED,
                    'source_type' => $candidate['source_type'],
                    'source_hash' => $candidate['source_hash'],
                    'source_title' => $candidate['source_title'],
                    'published_reel_id' => $reel->id,
                    'ai_model' => $aiRes['model'],
                    'prompt_tokens' => $aiRes['prompt_tokens'],
                    'completion_tokens' => $aiRes['completion_tokens'],
                    'error_message' => null,
                    'executed_at' => now(),
                ]);

                return [
                    'ok' => true,
                    'status' => 'published',
                    'message' => "Đã tự động đăng Reel: {$reel->title}",
                    'schedule_id' => $schedule->id,
                    'reel_id' => $reel->id,
                ];
            }

            $post = $this->publishCommunityPostFromAiPayload($aiRes['payload'], $imagesRes['urls'], $authorUser, $authorPartner);

            $this->recordUsedSource($candidate, $channel, $imagesRes['primary_image_hash']);
            $schedule->update([
                'status' => CommunityAutoPublishSchedule::STATUS_PUBLISHED,
                'source_type' => $candidate['source_type'],
                'source_hash' => $candidate['source_hash'],
                'source_title' => $candidate['source_title'],
                'published_post_id' => $post->id,
                'ai_model' => $aiRes['model'],
                'prompt_tokens' => $aiRes['prompt_tokens'],
                'completion_tokens' => $aiRes['completion_tokens'],
                'error_message' => null,
                'executed_at' => now(),
            ]);

            return [
                'ok' => true,
                'status' => 'published',
                'message' => "Đã tự động đăng bài Cộng đồng: {$post->title}",
                'schedule_id' => $schedule->id,
                'post_id' => $post->id,
            ];
        } catch (Throwable $e) {
            $schedule->update([
                'status' => CommunityAutoPublishSchedule::STATUS_FAILED,
                'error_message' => Str::limit($e->getMessage(), 280, ''),
                'executed_at' => now(),
            ]);

            return [
                'ok' => false,
                'status' => 'exception',
                'message' => 'Lỗi xử lý tự động đăng: '.$e->getMessage(),
                'schedule_id' => $schedule->id,
            ];
        }
    }

    /**
     * Gọi đúng AI đã cấu hình trong /admin/ai-chatbot?tab=governance để viết lại bài sạch sẽ 100%, không chứa link ngoài.
     *
     * @param  array<string, mixed>  $candidate
     * @return array{ok: bool, payload: array<string, mixed>, model: string, prompt_tokens: int, completion_tokens: int, error: string}
     */
    protected function rewriteWithTrainedAi(string $channel, array $candidate): array
    {
        $policy = $this->aiGovernance->getPolicy();
        $model = trim((string) ($policy['draft_model'] ?: $policy['reviewer_model'] ?: ''));
        $provinces = array_keys((array) config('community.provinces', []));
        $sampleProvinces = implode(', ', array_slice($provinces, 0, 12));

        if ($channel === CommunityAutoPublishSchedule::CHANNEL_REELS) {
            $categories = implode(', ', array_keys((array) config('reels.categories', [])));
            $systemPrompt = implode("\n", [
                'Bạn là biên tập viên nội dung cưới hỏi Việt Nam cho chuyên mục Reels Khoảnh Khắc Cưới.',
                'Nhiệm vụ: Dựa trên tư liệu tham khảo bên dưới, viết lại hoàn toàn mới 1 bài đăng khoe bộ ảnh cưới ngắn gọn, giàu cảm xúc và chân thật bằng Tiếng Việt.',
                'QUY TẮC SẠCH SẼ BẮT BUỘC:',
                '1. TUYỆT ĐỐI KHÔNG viết bất kỳ liên kết website, tên miền (.vn, .com, .net, facebook.com, zalo.me, tiktok, instagram...), địa chỉ email hay số điện thoại nào.',
                '2. TUYỆT ĐỐI KHÔNG nhắc tên Fanpage/website gốc, không dùng từ "sưu tầm", "AI viết", "nguồn Facebook".',
                '3. Tiêu đề ngắn gọn (25-95 ký tự), tự nhiên, hấp dẫn, KHÔNG dùng dấu gạch trừ (— hoặc -), được dùng dấu phẩy (,) và dấu (&).',
                '4. Mô tả (caption) từ 90 đến 280 ký tự, văn phong ấm áp của cặp đôi hoặc ekip cưới hỏi.',
                "5. Chọn 1 category hợp lệ trong: {$categories}.",
                "6. Chọn 1 province_code hợp lệ trong danh sách 34 tỉnh/thành mới của Việt Nam (ví dụ: {$sampleProvinces}).",
                'CHỈ TRẢ VỀ 1 ĐỐI TƯỢNG JSON HỢP LỆ:',
                '{"title":"...","caption":"...","category":"khoanh_khac","province_code":"ha-noi"}',
            ]);
        } else {
            $categories = implode(', ', array_keys((array) config('community.categories', [])));
            $postTypes = implode(', ', array_keys((array) config('community.post_types', [])));
            $systemPrompt = implode("\n", [
                'Bạn là biên tập viên cộng đồng đối tác cưới hỏi Việt Nam (bê tráp ăn hỏi, cho thuê rạp cưới, bát đũa, trang trí gia tiên, chụp ảnh, MC, xe hoa).',
                'Nhiệm vụ: Đọc tư liệu tham khảo bên dưới và viết lại HOÀN TOÀN MỚI thành 1 bài chia sẻ / kết nối dịch vụ cưới hỏi thực tế, hữu ích, rõ ràng, tự nhiên bằng Tiếng Việt.',
                'QUY TẮC SẠCH SẼ BẮT BUỘC:',
                '1. TUYỆT ĐỐI KHÔNG viết bất kỳ đường link website, tên miền (.vn, .com, .net, facebook.com, fb.com, zalo.me, bit.ly...), email, tài khoản mạng xã hội hay số điện thoại cá nhân thật nào.',
                '2. TUYỆT ĐỐI KHÔNG sao chép nguyên văn nguồn gốc, không nhắc tên nguồn/Fanpage/website bên ngoài, không viết nhãn AI hay sưu tầm.',
                '3. Tiêu đề rõ ý (30-115 ký tự), KHÔNG dùng dấu gạch trừ dài (—), ưu tiên dùng dấu phẩy (,) và (&).',
                '4. Nội dung (content) dài 260-750 ký tự, chia 2-3 đoạn hoặc gạch đầu dòng ngắn gọn, chân thực, kết bằng lời mời bình luận trực tiếp trên cộng đồng để trao đổi.',
                "5. Chọn category trong: {$categories}; post_type trong: {$postTypes}.",
                "6. Chọn province_code hợp lệ thuộc 34 tỉnh/thành mới của Việt Nam (ví dụ: {$sampleProvinces}) và quận/huyện/phường tiêu biểu (district_name).",
                'CHỈ TRẢ VỀ 1 ĐỐI TƯỢNG JSON HỢP LỆ:',
                '{"title":"...","content":"...","category":"be_trap","post_type":"service_offer","province_code":"ha-noi","district_name":"Cầu Giấy","budget_min":300000,"budget_max":500000,"budget_unit":"người/ca","tags":["Bê tráp","Ăn hỏi"]}',
            ]);
        }

        $userPrompt = "Chủ đề trọng tâm: {$candidate['seed_keyword']}\n"
            ."Tư liệu tham khảo (CHỈ lấy ý tưởng, viết lại hoàn toàn sạch, bỏ mọi link & thông tin liên hệ ngoài):\n"
            ."<source_excerpt>\n{$candidate['raw_text']}\n</source_excerpt>";

        $res = $this->llm->completeJson(
            systemPrompt: $systemPrompt,
            userPrompt: $userPrompt,
            model: $model !== '' ? $model : null,
            temperature: 0.55,
            maxTokens: 900,
            timeoutSeconds: 60
        );

        if (! $res['ok'] || ! is_array($res['data']) || $res['data'] === []) {
            return [
                'ok' => false,
                'payload' => [],
                'model' => (string) ($res['model'] ?? $model),
                'prompt_tokens' => (int) ($res['prompt_tokens'] ?? 0),
                'completion_tokens' => (int) ($res['completion_tokens'] ?? 0),
                'error' => (string) ($res['status'] ?? 'ai_unavailable'),
            ];
        }

        return [
            'ok' => true,
            'payload' => $res['data'],
            'model' => (string) ($res['model'] ?? $model),
            'prompt_tokens' => (int) ($res['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($res['completion_tokens'] ?? 0),
            'error' => '',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $imageUrls
     */
    protected function publishCommunityPostFromAiPayload(
        array $payload,
        array $imageUrls,
        User $author,
        ?Partner $partner
    ): CommunityPost {
        $categories = array_keys((array) config('community.categories', []));
        $postTypes = array_keys((array) config('community.post_types', []));
        $provinces = (array) config('community.provinces', []);

        $category = in_array((string) ($payload['category'] ?? ''), $categories, true)
            ? (string) $payload['category']
            : 'be_trap';
        $postType = in_array((string) ($payload['post_type'] ?? ''), $postTypes, true)
            ? (string) $payload['post_type']
            : 'service_offer';

        $provCode = strtolower(trim((string) ($payload['province_code'] ?? 'ha-noi')));
        $legacyMap = (array) config('community.legacy_province_map', []);
        if (isset($legacyMap[$provCode])) {
            $provCode = (string) $legacyMap[$provCode];
        }
        if (! isset($provinces[$provCode])) {
            $provCode = 'ha-noi';
        }
        $provMeta = $provinces[$provCode];

        $title = $this->stripExternalLinksAndUnsafePatterns((string) ($payload['title'] ?? ''));
        $title = preg_replace('/\s*[—–]\s*/u', ', ', $title) ?? $title;
        $title = Str::limit(trim($title), 140, '');
        if (mb_strlen($title, 'UTF-8') < 12) {
            $title = 'Kết nối dịch vụ cưới hỏi uy tín tại '.$provMeta['name'];
        }

        $content = $this->stripExternalLinksAndUnsafePatterns((string) ($payload['content'] ?? ''));
        $content = Str::limit(trim($content), 2400, '');
        if (mb_strlen($content, 'UTF-8') < 60) {
            $content = "Chia sẻ kinh nghiệm và kết nối nhanh các dịch vụ cưới hỏi chuyên nghiệp tại {$provMeta['name']}. Anh chị cô dâu chú rể hoặc đối tác cần trao đổi lịch sự kiện có thể bình luận trực tiếp bên dưới bài viết này.";
        }

        // Kiểm tra chéo lần cuối bằng CommunityLinkSecurityService (allowExternalLink = false)
        $secCheck = $this->linkSecurity->validateForPost($title, $content, null, false);
        if (! $secCheck['ok']) {
            $title = $this->hardScrubDomains($title);
            $content = $this->hardScrubDomains($content);
        }

        $district = $this->stripExternalLinksAndUnsafePatterns((string) ($payload['district_name'] ?? ''));
        $district = $district !== '' ? Str::limit($district, 80, '') : null;

        $budgetMin = isset($payload['budget_min']) && is_numeric($payload['budget_min'])
            ? max(0, min(500_000_000, (int) $payload['budget_min']))
            : null;
        $budgetMax = isset($payload['budget_max']) && is_numeric($payload['budget_max'])
            ? max(0, min(500_000_000, (int) $payload['budget_max']))
            : null;
        if ($budgetMin !== null && $budgetMax !== null && $budgetMax < $budgetMin) {
            [$budgetMin, $budgetMax] = [$budgetMax, $budgetMin];
        }
        $budgetUnit = $this->stripExternalLinksAndUnsafePatterns((string) ($payload['budget_unit'] ?? ''));
        $budgetUnit = $budgetUnit !== '' ? Str::limit($budgetUnit, 35, '') : null;

        $rawTags = is_array($payload['tags'] ?? null) ? $payload['tags'] : [];
        $tags = [];
        foreach (array_slice($rawTags, 0, 4) as $tag) {
            $t = trim($this->stripExternalLinksAndUnsafePatterns((string) $tag));
            if ($t !== '' && mb_strlen($t, 'UTF-8') <= 32) {
                $tags[] = $t;
            }
        }
        if ($tags === []) {
            $tags = [(string) config("community.categories.{$category}.short", 'Cưới hỏi')];
        }

        $baseSlug = Str::slug(mb_substr($title, 0, 72, 'UTF-8')) ?: 'cong-dong-cuoi-hoi';
        $slug = $baseSlug.'-'.strtolower(Str::random(6));

        return CommunityPost::query()->create([
            'uuid' => (string) Str::uuid(),
            'slug' => $slug,
            'user_id' => $author->id,
            'partner_id' => $partner?->id,
            'category' => $category,
            'post_type' => $postType,
            'title' => $title,
            'content' => $content,
            'province_code' => $provCode,
            'province_name' => (string) $provMeta['name'],
            'district_name' => $district,
            'latitude' => isset($provMeta['lat']) ? (float) $provMeta['lat'] : null,
            'longitude' => isset($provMeta['lng']) ? (float) $provMeta['lng'] : null,
            'budget_min' => $budgetMin,
            'budget_max' => $budgetMax,
            'budget_unit' => $budgetUnit,
            'contact_visible' => false,
            'external_url' => null,
            'external_url_domain' => null,
            'allows_external_link' => false,
            'media_json' => $imageUrls,
            'tags_json' => $tags,
            'status' => CommunityPost::STATUS_PUBLISHED,
            'is_featured' => false,
            'is_urgent' => false,
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
            'fee_amount' => 0,
            'billing_tier' => CommunityPost::TIER_ADMIN,
            'payment_status' => CommunityPost::PAY_PAID,
            'payment_order_code' => 'CMAU'.strtoupper(Str::random(8)),
            'paid_at' => now(),
            'quality_score' => 84,
            'risk_score' => 0,
            'ai_signals_json' => ['origin' => 'auto_publish'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $imageUrls
     */
    protected function publishReelFromAiPayload(
        array $payload,
        array $imageUrls,
        User $author,
        ?Partner $partner
    ): CommunityReel {
        $categories = array_keys((array) config('reels.categories', []));
        $provinces = (array) config('community.provinces', []);

        $category = in_array((string) ($payload['category'] ?? ''), $categories, true)
            ? (string) $payload['category']
            : 'khoanh_khac';

        $provCode = strtolower(trim((string) ($payload['province_code'] ?? 'ha-noi')));
        $legacyMap = (array) config('community.legacy_province_map', []);
        if (isset($legacyMap[$provCode])) {
            $provCode = (string) $legacyMap[$provCode];
        }
        $provMeta = $provinces[$provCode] ?? null;

        $title = $this->stripExternalLinksAndUnsafePatterns((string) ($payload['title'] ?? ''));
        $title = preg_replace('/\s*[—–]\s*/u', ', ', $title) ?? $title;
        $title = Str::limit(trim($title), 130, '');
        if (mb_strlen($title, 'UTF-8') < 10) {
            $title = 'Khoảnh khắc cưới ngọt ngào & tinh tế mùa cưới năm nay';
        }

        $caption = $this->stripExternalLinksAndUnsafePatterns((string) ($payload['caption'] ?? ''));
        $caption = Str::limit(trim($caption), 520, '');

        $secCheck = $this->linkSecurity->validateForPost($title, $caption, null, false);
        if (! $secCheck['ok']) {
            $title = $this->hardScrubDomains($title);
            $caption = $this->hardScrubDomains($caption);
        }

        $photos = $imageUrls !== [] ? $imageUrls : ['/assets/client/images/blog/wedding-ceremony.webp'];
        $baseSlug = Str::slug(mb_substr($title, 0, 72, 'UTF-8')) ?: 'khoanh-khac-cuoi';
        $slug = $baseSlug.'-'.strtolower(Str::random(6));

        return CommunityReel::query()->create([
            'uuid' => (string) Str::uuid(),
            'slug' => $slug,
            'user_id' => $author->id,
            'partner_id' => $partner?->id,
            'media_type' => CommunityReel::TYPE_PHOTO,
            'category' => $category,
            'title' => $title,
            'caption' => $caption !== '' ? $caption : null,
            'video_url' => null,
            'poster_url' => $photos[0],
            'duration_seconds' => null,
            'photos_json' => $photos,
            'province_code' => $provMeta !== null ? $provCode : null,
            'province_name' => $provMeta !== null ? (string) $provMeta['name'] : null,
            'tags_json' => [(string) config("reels.categories.{$category}.short", 'Khoảnh khắc')],
            'status' => CommunityReel::STATUS_PUBLISHED,
            'is_featured' => false,
            'published_at' => now(),
        ]);
    }

    /**
     * Lọc triệt để mọi link ngoài, tên miền (kể cả viết lách `[.]`), email, SĐT và thẻ HTML.
     */
    public function stripExternalLinksAndUnsafePatterns(string $raw): string
    {
        $text = strip_tags($raw);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Xóa URL đầy đủ, www., link mạng xã hội rút gọn
        $text = preg_replace('/https?:\/\/\S+/iu', '', $text) ?? $text;
        $text = preg_replace('/\bwww\.[^\s,;)"]+/iu', '', $text) ?? $text;
        $text = preg_replace('/\b(?:fb\.com|facebook\.com|m\.facebook\.com|zalo\.me|tiktok\.com|instagram\.com|youtu\.be|youtube\.com|bit\.ly|tinyurl\.com|t\.me)(?:\/\S*)?/iu', '', $text) ?? $text;

        // Xóa tên miền trần & tên miền viết lách (vd: abc.vn, abc [.] com)
        $text = preg_replace('/\b[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\s*(?:\.|\[\.\]|\(\.\)|\s+chấm\s+)(?:vn|com\.vn|net\.vn|org\.vn|edu\.vn|com|net|org|io|co|info|shop|store|site|xyz|online|click|top|me|tv)(?:\/\S*)?/iu', '', $text) ?? $text;

        // Xóa email & số điện thoại Việt Nam để bảo vệ quyền riêng tư người lạ
        $text = preg_replace('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/iu', '', $text) ?? $text;
        $text = preg_replace('/(?:\+84|84|0)(?:[\s.\-]*\d){8,10}\b/u', '', $text) ?? $text;

        // Dọn khoảng trắng thừa nhưng giữ xuống dòng hợp lý
        $text = preg_replace('/[ \t]{2,}/u', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;

        return trim($text);
    }

    protected function hardScrubDomains(string $text): string
    {
        $clean = preg_replace('/\b[a-z0-9-]+\.[a-z]{2,10}(?:\/\S*)?/iu', '', $text) ?? $text;
        $clean = preg_replace('/\s{2,}/u', ' ', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Sinh N mốc thời gian ngẫu nhiên trải đều trong khung giờ ngày (ví dụ 07:00 - 22:00),
     * đảm bảo khoảng cách tối thiểu giữa các bài để nhìn tự nhiên như cộng đồng thật.
     *
     * @return list<Carbon>
     */
    public function generateRandomDailyTimes(
        CarbonInterface $date,
        int $count,
        int $startHour = 7,
        int $endHour = 22,
        int $minGapMinutes = 150,
        int $channelOffsetMinutes = 0
    ): array {
        $count = max(1, min(10, $count));
        $startMin = max(0, min(22 * 60, ($startHour * 60) + $channelOffsetMinutes));
        $endMin = max($startMin + 60, min(23 * 60 + 50, $endHour * 60));
        $span = $endMin - $startMin;

        $effectiveGap = min($minGapMinutes, (int) floor($span / max(1, $count)) - 10);
        $effectiveGap = max(15, $effectiveGap);

        $bucketSize = (int) floor($span / $count);
        $minutes = [];
        $prevMinute = $startMin - $effectiveGap;

        for ($i = 0; $i < $count; $i++) {
            $bucketStart = max($prevMinute + $effectiveGap, $startMin + ($i * $bucketSize));
            $bucketEnd = ($i === $count - 1) ? $endMin : min($endMin, $startMin + (($i + 1) * $bucketSize) - 10);
            if ($bucketEnd < $bucketStart) {
                $bucketEnd = $bucketStart;
            }
            $picked = random_int($bucketStart, $bucketEnd);
            $minutes[] = $picked;
            $prevMinute = $picked;
        }

        sort($minutes);
        $dayStart = Carbon::instance($date)->startOfDay();

        return array_map(
            static fn (int $m): Carbon => $dayStart->copy()->addMinutes($m),
            $minutes
        );
    }

    /**
     * Xoay vòng nhóm hồ sơ đối tác/cộng đồng tự nhiên (không dùng nhãn Bot/AI).
     *
     * @return array{0: User, 1: ?Partner}
     */
    protected function resolveNaturalPersona(string $channel): array
    {
        $personas = [
            ['email' => 'hylac.curator@mayhen.local', 'name' => 'Đội Hình Bê Tráp Hỷ Lạc', 'slug' => 'doi-hinh-be-trap-hy-lac-auto', 'biz' => 'Đội Hình Bê Tráp Hỷ Lạc'],
            ['email' => 'ankhang.curator@mayhen.local', 'name' => 'Nhà Rạp & Tiệc Cưới An Khang', 'slug' => 'nha-rap-tiec-cuoi-an-khang-auto', 'biz' => 'Nhà Rạp & Tiệc Cưới An Khang'],
            ['email' => 'mocmien.curator@mayhen.local', 'name' => 'Mộc Miên Wedding Decor', 'slug' => 'moc-mien-wedding-decor-auto', 'biz' => 'Mộc Miên Wedding Decor'],
            ['email' => 'luastudio.curator@mayhen.local', 'name' => 'Lụa Studio Phóng Sự Cưới', 'slug' => 'lua-studio-phong-su-cuoi-auto', 'biz' => 'Lụa Studio Phóng Sự Cưới'],
            ['email' => 'minhanh.curator@mayhen.local', 'name' => 'Minh Anh & Quốc Bảo', 'slug' => null, 'biz' => null],
        ];

        $pool = $channel === CommunityAutoPublishSchedule::CHANNEL_REELS
            ? [$personas[2], $personas[3], $personas[4]]
            : [$personas[0], $personas[1], $personas[2], $personas[3]];

        $pick = $pool[array_rand($pool)];

        $user = User::query()->firstOrCreate(
            ['email' => $pick['email']],
            [
                'name' => $pick['name'],
                'password' => Hash::make(Str::random(32)),
                'role' => 'user',
                'current_plan_slug' => 'pro',
                'email_verified_at' => now(),
            ]
        );

        $partner = null;
        if ($pick['slug'] !== null && $pick['biz'] !== null) {
            $partner = Partner::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'business_name' => $pick['biz'],
                    'slug' => $pick['slug'],
                    'partner_code' => 'MHAU-'.strtoupper(substr(md5($pick['slug']), 0, 6)),
                    'phone' => '0000000000',
                    'email' => $pick['email'],
                    'tier' => 'silver',
                    'status' => 'active',
                ]
            );
        }

        return [$user, $partner];
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    protected function recordUsedSource(array $candidate, string $channel, ?string $imageHash): void
    {
        CommunityAutoPublishSource::query()->firstOrCreate(
            ['source_hash' => (string) $candidate['source_hash']],
            [
                'target_channel' => $channel,
                'source_type' => (string) $candidate['source_type'],
                'source_domain' => Str::limit((string) ($candidate['source_domain'] ?? ''), 120, ''),
                'source_title' => Str::limit((string) ($candidate['source_title'] ?? ''), 200, ''),
                'image_hash' => $imageHash,
                'used_at' => now(),
            ]
        );
    }
}
