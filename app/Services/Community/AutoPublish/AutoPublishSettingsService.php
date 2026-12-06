<?php

declare(strict_types=1);

namespace App\Services\Community\AutoPublish;

use App\Models\PlatformSetting;
use App\Services\AuditLogger;
use App\Services\Intelligence\AiGovernanceService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Quản lý cài đặt AI Đăng Bài Tự Động cho /community & /reels trong Admin:
 * - Mặc định TẮT cho tới khi Admin chủ động bật; có thể tắt bất cứ lúc nào khi đã có người dùng thật.
 * - Tái sử dụng 100% máy chủ AI, API key và mô hình từ cấu hình Huấn luyện AI (/admin/ai-chatbot?tab=governance).
 */
class AutoPublishSettingsService
{
    public const CACHE_KEY = 'mayhen_community_autopub_settings_v1';

    public const SETTING_GROUP = 'community_auto_publish';

    public const SETTING_PREFIX = 'cm_autopub_';

    public function __construct(
        protected AiGovernanceService $aiGovernance
    ) {}

    /**
     * @return array{
     *     enabled: bool,
     *     community_enabled: bool,
     *     reels_enabled: bool,
     *     community_posts_per_day: int,
     *     reels_per_day: int,
     *     window_start_hour: int,
     *     window_end_hour: int,
     *     min_gap_minutes: int,
     *     source_mode: string,
     *     facebook_page_ids: list<string>,
     *     facebook_page_ids_raw: string,
     *     facebook_access_token: string,
     *     has_facebook_token: bool,
     *     search_keywords: list<string>,
     *     search_keywords_raw: string,
     *     reels_keywords: list<string>,
     *     reels_keywords_raw: string,
     *     ai_connection: array{base_url: string, draft_model: string, reviewer_model: string, configured: bool}
     * }
     */
    public function getSettings(): array
    {
        $base = Cache::remember(self::CACHE_KEY, 120, function (): array {
            $sourceMode = trim($this->read('source_mode', 'hybrid'));
            if (! in_array($sourceMode, ['hybrid', 'facebook_and_web', 'ai_editorial_only'], true)) {
                $sourceMode = 'hybrid';
            }

            $windowStart = max(5, min(21, (int) $this->read('window_start_hour', '7')));
            $windowEnd = max($windowStart + 2, min(23, (int) $this->read('window_end_hour', '22')));

            $fbPagesRaw = trim($this->read('facebook_page_ids', ''));
            $fbPages = $this->parseLines($fbPagesRaw);

            $rawKeywords = trim($this->read('search_keywords', ''));
            if ($rawKeywords === '') {
                $rawKeywords = implode("\n", $this->defaultCommunityKeywords());
            }

            $rawReelsKeywords = trim($this->read('reels_keywords', ''));
            if ($rawReelsKeywords === '') {
                $rawReelsKeywords = implode("\n", $this->defaultReelsKeywords());
            }

            $encryptedToken = trim($this->read('facebook_access_token', ''));
            $fbToken = '';
            if ($encryptedToken !== '' && $encryptedToken !== PlatformSetting::MASKED_SECRET) {
                try {
                    $fbToken = trim(Crypt::decryptString($encryptedToken));
                } catch (Throwable) {
                    $fbToken = '';
                }
            }

            return [
                'enabled' => filter_var($this->read('enabled', '0'), FILTER_VALIDATE_BOOL),
                'community_enabled' => filter_var($this->read('community_enabled', '1'), FILTER_VALIDATE_BOOL),
                'reels_enabled' => filter_var($this->read('reels_enabled', '1'), FILTER_VALIDATE_BOOL),
                'community_posts_per_day' => max(0, min(10, (int) $this->read('community_posts_per_day', '3'))),
                'reels_per_day' => max(0, min(10, (int) $this->read('reels_per_day', '3'))),
                'window_start_hour' => $windowStart,
                'window_end_hour' => $windowEnd,
                'min_gap_minutes' => max(30, min(360, (int) $this->read('min_gap_minutes', '150'))),
                'source_mode' => $sourceMode,
                'facebook_page_ids' => $fbPages,
                'facebook_page_ids_raw' => implode("\n", $fbPages),
                'facebook_access_token' => $fbToken,
                'has_facebook_token' => $fbToken !== '',
                'search_keywords' => $this->parseLines($rawKeywords),
                'search_keywords_raw' => $rawKeywords,
                'reels_keywords' => $this->parseLines($rawReelsKeywords),
                'reels_keywords_raw' => $rawReelsKeywords,
            ];
        });

        $aiPolicy = $this->aiGovernance->getPolicy();
        $draftModel = trim((string) ($aiPolicy['draft_model'] ?? ''));
        $reviewerModel = trim((string) ($aiPolicy['reviewer_model'] ?? ''));
        $baseUrl = trim((string) ($aiPolicy['ninerouter_base_url'] ?? ''));

        $base['ai_connection'] = [
            'base_url' => $baseUrl,
            'draft_model' => $draftModel,
            'reviewer_model' => $reviewerModel,
            'configured' => $baseUrl !== '' && ($draftModel !== '' || $reviewerModel !== ''),
        ];

        return $base;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateSettings(array $input, ?int $adminUserId = null): void
    {
        $startHour = max(5, min(21, (int) ($input['window_start_hour'] ?? 7)));
        $endHour = max($startHour + 2, min(23, (int) ($input['window_end_hour'] ?? 22)));
        $sourceMode = trim((string) ($input['source_mode'] ?? 'hybrid'));
        if (! in_array($sourceMode, ['hybrid', 'facebook_and_web', 'ai_editorial_only'], true)) {
            $sourceMode = 'hybrid';
        }

        $fbPages = $this->parseLines((string) ($input['facebook_page_ids'] ?? ''));
        $communityKeywords = $this->parseLines((string) ($input['search_keywords'] ?? ''));
        if ($communityKeywords === []) {
            $communityKeywords = $this->defaultCommunityKeywords();
        }
        $reelsKeywords = $this->parseLines((string) ($input['reels_keywords'] ?? ''));
        if ($reelsKeywords === []) {
            $reelsKeywords = $this->defaultReelsKeywords();
        }

        $pairs = [
            'enabled' => filter_var($input['enabled'] ?? false, FILTER_VALIDATE_BOOL) ? '1' : '0',
            'community_enabled' => filter_var($input['community_enabled'] ?? false, FILTER_VALIDATE_BOOL) ? '1' : '0',
            'reels_enabled' => filter_var($input['reels_enabled'] ?? false, FILTER_VALIDATE_BOOL) ? '1' : '0',
            'community_posts_per_day' => (string) max(0, min(10, (int) ($input['community_posts_per_day'] ?? 3))),
            'reels_per_day' => (string) max(0, min(10, (int) ($input['reels_per_day'] ?? 3))),
            'window_start_hour' => (string) $startHour,
            'window_end_hour' => (string) $endHour,
            'min_gap_minutes' => (string) max(30, min(360, (int) ($input['min_gap_minutes'] ?? 150))),
            'source_mode' => $sourceMode,
            'facebook_page_ids' => implode("\n", $fbPages),
            'search_keywords' => implode("\n", $communityKeywords),
            'reels_keywords' => implode("\n", $reelsKeywords),
        ];

        $clearFbToken = filter_var($input['clear_facebook_token'] ?? false, FILTER_VALIDATE_BOOL);
        $rawFbToken = trim((string) ($input['facebook_access_token'] ?? ''));
        $secretPairs = [];
        if ($clearFbToken) {
            $secretPairs['facebook_access_token'] = '';
        } elseif ($rawFbToken !== '' && $rawFbToken !== PlatformSetting::MASKED_SECRET) {
            $secretPairs['facebook_access_token'] = Crypt::encryptString($rawFbToken);
        }

        if (Schema::hasTable('platform_settings')) {
            foreach ($pairs as $k => $v) {
                $this->persistSingle($k, $v, false, $adminUserId);
            }
            foreach ($secretPairs as $k => $v) {
                $this->persistSingle($k, $v, true, $adminUserId);
            }
            PlatformSetting::clearRuntimeCache();
        }

        $this->clearCache();

        AuditLogger::log(
            action: 'admin.community_auto_publish.updated',
            targetType: 'PlatformSetting',
            targetId: self::SETTING_GROUP,
            description: 'Admin cập nhật cấu hình AI Đăng Tự Động (/community & /reels): '
                .($pairs['enabled'] === '1' ? 'BẬT' : 'TẮT')
                ." ({$pairs['community_posts_per_day']} bài Cộng đồng/ngày, {$pairs['reels_per_day']} Reels/ngày)",
            details: [
                'enabled' => $pairs['enabled'] === '1',
                'community_posts_per_day' => (int) $pairs['community_posts_per_day'],
                'reels_per_day' => (int) $pairs['reels_per_day'],
                'source_mode' => $sourceMode,
            ]
        );
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return list<string>
     */
    public function defaultCommunityKeywords(): array
    {
        return [
            'tìm người bê tráp ăn hỏi Hà Nội',
            'cho thuê rạp cưới bát đũa bàn ghế tiệc cưới',
            'trang trí gia tiên lễ ăn hỏi đẹp',
            'tuyển đội bê tráp nam nữ đám cưới TPHCM',
            'dịch vụ chụp phóng sự cưới quay highlight',
            'cho thuê xe hoa cưới MC đám cưới sự kiện',
        ];
    }

    /**
     * @return list<string>
     */
    public function defaultReelsKeywords(): array
    {
        return [
            'bộ ảnh cưới phóng sự rước dâu đẹp Việt Nam',
            'ảnh cưới pre wedding Đà Lạt lãng mạn',
            'trang trí lễ gia tiên hoa tươi đám cưới',
            'khoảnh khắc cô dâu chú rể ngày cưới đẹp',
            'váy cưới sang trọng tiệc cưới tối giản',
            'hậu trường đội bê tráp ăn hỏi vui nhộn',
        ];
    }

    protected function persistSingle(string $shortKey, string $val, bool $isSecret, ?int $adminUserId): void
    {
        $fullKey = self::SETTING_PREFIX.$shortKey;
        $existing = PlatformSetting::query()
            ->where('group', self::SETTING_GROUP)
            ->where('key', $fullKey)
            ->first();

        PlatformSetting::query()->updateOrCreate(
            ['group' => self::SETTING_GROUP, 'key' => $fullKey],
            [
                'label' => 'AI Auto-Publish: '.$shortKey,
                'description' => 'Cấu hình AI tự động biên tập và đăng bài Cộng Đồng / Reels Mây Hẹn',
                'value' => $val,
                'is_secret' => $isSecret,
                'version' => ((int) ($existing?->version ?? 0)) + 1,
                'updated_by' => $adminUserId,
            ]
        );
    }

    protected function read(string $shortKey, string $default): string
    {
        if (! Schema::hasTable('platform_settings')) {
            return $default;
        }

        $val = PlatformSetting::getValue(self::SETTING_GROUP, self::SETTING_PREFIX.$shortKey, $default);

        return $val !== null ? (string) $val : $default;
    }

    /**
     * @return list<string>
     */
    protected function parseLines(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $clean[] = $trimmed;
            }
        }

        return array_values(array_unique(array_slice($clean, 0, 30)));
    }
}
