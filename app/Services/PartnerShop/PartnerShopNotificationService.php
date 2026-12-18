<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Mail\PartnerShopLifecycleMail;
use App\Models\PartnerShop;
use App\Models\PartnerShopNotification;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Thông báo vòng đời kỳ bán hàng cho chủ gian hàng đối tác.
 * Đảm bảo mỗi sự kiện (payment_success, expiring_soon, expired) chỉ gửi ĐÚNG 1 LẦN cho mỗi kỳ.
 */
class PartnerShopNotificationService
{
    public const EVENT_PAYMENT_SUCCESS = 'payment_success';

    public const EVENT_EXPIRING_7D = 'expiring_7d';

    public const EVENT_EXPIRING_3D = 'expiring_3d';

    public const EVENT_EXPIRING_1D = 'expiring_1d';

    public const EVENT_EXPIRING_SOON = 'expiring_soon';

    public const EVENT_EXPIRED = 'expired';

    public function __construct(
        protected PartnerShopEntitlementService $entitlement
    ) {}

    /**
     * Gửi email xác nhận thanh toán thành công cho đúng 1 kỳ bán hàng.
     */
    public function notifyPaymentSuccess(
        PartnerShop $shop,
        PartnerShopPayment $payment,
        PartnerShopPeriod $period
    ): bool {
        $recipient = $this->resolveRecipientEmail($shop);
        if ($recipient === null) {
            return false;
        }

        if (! $this->claimPeriodEventOnce($period->id, self::EVENT_PAYMENT_SUCCESS)) {
            return false;
        }

        $startsVn = $this->entitlement->formatVnDateTime($period->starts_at);
        $endsVn = $this->entitlement->formatVnDateTime($period->ends_at);
        $amountFormatted = number_format((int) $payment->amount_vnd, 0, ',', '.').'đ';

        $bodyLines = [
            "Thanh toán phí duy trì gian hàng \"{$shop->name}\" đã được hệ thống xác nhận thành công.",
            $shop->is_locked
                ? 'Kỳ bán hàng mới đã được ghi nhận, tuy nhiên gian hàng hiện đang bị tạm khóa bởi quản trị viên nên chưa mở bán công khai.'
                : 'Gian hàng của bạn đang hoạt động công khai và có thể tiếp nhận đơn hàng ngay bây giờ.',
        ];

        $sent = $this->sendSafely($recipient, new PartnerShopLifecycleMail([
            'event' => self::EVENT_PAYMENT_SUCCESS,
            'subject' => "Thanh toán thành công gian hàng {$shop->name} ({$payment->request_code})",
            'headline' => 'Gia hạn gian hàng thành công',
            'shop_name' => $shop->name,
            'greeting' => 'Xin chào '.($shop->owner?->name ?: 'đối tác').',',
            'body_lines' => $bodyLines,
            'summary_items' => [
                ['label' => 'Gian hàng', 'value' => $shop->name],
                ['label' => 'Mã thanh toán', 'value' => $payment->request_code],
                ['label' => 'Số tiền đã nhận', 'value' => $amountFormatted],
                ['label' => 'Kỳ hiệu lực', 'value' => "{$startsVn} — {$endsVn}"],
            ],
            'cta_label' => 'Xem gian hàng công khai',
            'cta_url' => route('partner_shops.show', ['shopSlug' => $shop->slug]),
            'secondary_cta_label' => 'Lịch sử thanh toán',
            'secondary_cta_url' => route('partner_center.billing'),
        ]), $period->id, self::EVENT_PAYMENT_SUCCESS);

        $this->pushInAppNotification(
            $shop->id,
            'billing',
            'Gia hạn gian hàng thành công',
            "Đã xác nhận thanh toán {$amountFormatted} ({$payment->request_code}). Kỳ hiệu lực đến {$endsVn}.",
            route('partner_center.billing'),
            "period_{$period->id}_payment_success"
        );

        return $sent;
    }

    /**
     * Quét định kỳ gửi thông báo sắp hết hạn (trước <= 48 giờ) và vừa hết hạn.
     * Mỗi sự kiện chỉ gửi đúng 1 lần cho mỗi kỳ (`partner_shop_periods`).
     *
     * @return array{scanned: int, expiring_soon_sent: int, expired_sent: int}
     */
    public function dispatchLifecycleReminders(?Carbon $now = null): array
    {
        $at = $this->entitlement->nowUtc($now);
        $soonThreshold = $at->copy()->addHours(48);
        $expiredLookback = $at->copy()->subDays(7);

        $stats = [
            'scanned' => 0,
            'expiring_soon_sent' => 0,
            'expired_sent' => 0,
        ];

        $shops = PartnerShop::query()
            ->with('owner')
            ->whereNull('deleted_at')
            ->where('is_locked', false)
            ->get();

        foreach ($shops as $shop) {
            $stats['scanned']++;
            $recipient = $this->resolveRecipientEmail($shop);
            if ($recipient === null) {
                continue;
            }

            /** @var PartnerShopPeriod|null $latestPeriod */
            $latestPeriod = PartnerShopPeriod::query()
                ->where('partner_shop_id', $shop->id)
                ->orderByDesc('ends_at')
                ->orderByDesc('id')
                ->first();

            if (! $latestPeriod || $latestPeriod->ends_at === null) {
                continue;
            }

            $endsAt = $latestPeriod->ends_at->copy()->setTimezone((string) config('app.timezone', PartnerShop::TIMEZONE));

            // 1. Nhắc trước khi hết hạn theo các mốc 7 ngày, 3 ngày, 1 ngày (Mục 10)
            $hoursLeft = $at->diffInHours($endsAt, false);
            if ($hoursLeft > 0 && $hoursLeft <= 168) {
                $milestoneKey = match (true) {
                    $hoursLeft <= 24 => self::EVENT_EXPIRING_1D,
                    $hoursLeft <= 72 => self::EVENT_EXPIRING_3D,
                    default => self::EVENT_EXPIRING_7D,
                };
                $milestoneLabel = match ($milestoneKey) {
                    self::EVENT_EXPIRING_1D => 'còn dưới 1 ngày',
                    self::EVENT_EXPIRING_3D => 'còn dưới 3 ngày',
                    default => 'còn dưới 7 ngày',
                };

                // Giữ tương thích ngược mốc expiring_soon (<= 48h)
                if ($hoursLeft <= 48 && $this->claimPeriodEventOnce($latestPeriod->id, self::EVENT_EXPIRING_SOON)) {
                    $endsVn = $this->entitlement->formatVnDateTime($endsAt);
                    $periodLabel = $latestPeriod->source === PartnerShopPeriod::SOURCE_TRIAL
                        ? '7 ngày dùng thử đầu tiên'
                        : 'kỳ bán hàng hiện tại';

                    $sent = $this->sendSafely($recipient, new PartnerShopLifecycleMail([
                        'event' => self::EVENT_EXPIRING_SOON,
                        'subject' => "Gian hàng {$shop->name} sắp hết hạn ({$milestoneLabel}) vào {$endsVn}",
                        'headline' => 'Nhắc gia hạn gian hàng trước khi hết hạn',
                        'shop_name' => $shop->name,
                        'greeting' => 'Xin chào '.($shop->owner?->name ?: 'đối tác').',',
                        'body_lines' => [
                            "Thời hạn {$periodLabel} của gian hàng \"{$shop->name}\" ({$milestoneLabel}) sẽ kết thúc vào lúc {$endsVn} (giờ Việt Nam).",
                            'Sau thời điểm này, gian hàng sẽ tạm ngừng hiển thị công khai (HTTP 404). Dữ liệu sản phẩm và đơn hàng vẫn được giữ nguyên để bạn mở lại bất cứ lúc nào.',
                            'Phí duy trì mỗi tháng dương lịch là 299.000đ. Lưu ý: nếu gia hạn trước khi hết hạn, kỳ mới sẽ tính từ thời điểm thanh toán thành công và không cộng dồn thời gian cũ.',
                        ],
                        'summary_items' => [
                            ['label' => 'Gian hàng', 'value' => $shop->name],
                            ['label' => 'Thời điểm hết hạn', 'value' => $endsVn],
                            ['label' => 'Phí gia hạn 1 tháng', 'value' => '299.000đ'],
                        ],
                        'cta_label' => 'Gia hạn gian hàng ngay',
                        'cta_url' => route('partner_center.billing'),
                    ]), $latestPeriod->id, self::EVENT_EXPIRING_SOON);

                    if ($sent) {
                        $stats['expiring_soon_sent']++;
                    }
                }

                // Tạo thông báo trong ứng dụng cho đủ mốc 7 ngày / 3 ngày / 1 ngày (chống trùng bằng dedupe_key)
                $this->pushInAppNotification(
                    $shop->id,
                    'billing',
                    "Gian hàng sắp hết hạn ({$milestoneLabel})",
                    "Kỳ hiện tại sẽ kết thúc vào {$this->entitlement->formatVnDateTime($endsAt)}. Gia hạn 299.000đ/tháng để tránh gián đoạn hiển thị.",
                    route('partner_center.billing'),
                    "period_{$latestPeriod->id}_{$milestoneKey}"
                );

                continue;
            }

            // 2. Thông báo khi hết hạn (đã qua ends_at trong 7 ngày gần nhất và không còn quyền mở bán)
            if (
                $endsAt->lessThanOrEqualTo($at)
                && $endsAt->greaterThanOrEqualTo($expiredLookback)
                && ! $this->entitlement->hasSellingEntitlement($shop, $at)
            ) {
                if ($this->claimPeriodEventOnce($latestPeriod->id, self::EVENT_EXPIRED)) {
                    $endsVn = $this->entitlement->formatVnDateTime($endsAt);

                    $sent = $this->sendSafely($recipient, new PartnerShopLifecycleMail([
                        'event' => self::EVENT_EXPIRED,
                        'subject' => "Gian hàng {$shop->name} đã hết hạn hiển thị công khai",
                        'headline' => 'Gian hàng đã hết hạn và tạm ngừng hiển thị',
                        'shop_name' => $shop->name,
                        'greeting' => 'Xin chào '.($shop->owner?->name ?: 'đối tác').',',
                        'body_lines' => [
                            "Gian hàng \"{$shop->name}\" đã hết thời hạn hiển thị công khai vào lúc {$endsVn} (giờ Việt Nam).",
                            'Khách hàng truy cập liên kết công khai sẽ nhận trang không tồn tại (404). Toàn bộ sản phẩm, danh mục và lịch sử đơn hàng của bạn vẫn được giữ nguyên.',
                            'Bạn vẫn có thể xem trước giao diện gian hàng trong trang quản lý và thanh toán 299.000đ để mở lại bán hàng ngay lập tức.',
                        ],
                        'summary_items' => [
                            ['label' => 'Gian hàng', 'value' => $shop->name],
                            ['label' => 'Hết hạn lúc', 'value' => $endsVn],
                            ['label' => 'Phí mở lại 1 tháng', 'value' => '299.000đ'],
                        ],
                        'cta_label' => 'Mở lại gian hàng (299.000đ)',
                        'cta_url' => route('partner_center.billing'),
                        'secondary_cta_label' => 'Xem trước gian hàng',
                        'secondary_cta_url' => route('partner_center.shop.preview'),
                    ]), $latestPeriod->id, self::EVENT_EXPIRED);

                    $this->pushInAppNotification(
                        $shop->id,
                        'billing',
                        'Gian hàng đã hết hạn hiển thị công khai',
                        "Gian hàng đã hết hạn lúc {$endsVn} và tạm trả HTTP 404. Dữ liệu vẫn giữ nguyên, bạn có thể gia hạn 299.000đ để mở bán lại.",
                        route('partner_center.billing'),
                        "period_{$latestPeriod->id}_expired"
                    );

                    if ($sent) {
                        $stats['expired_sent']++;
                    }
                }
            }
        }

        return $stats;
    }

    /**
     * Đánh dấu sự kiện trên bản ghi kỳ bán hàng trong transaction khóa hàng (`lockForUpdate`)
     * để đảm bảo mỗi sự kiện chỉ gửi đúng 1 lần cho mỗi kỳ.
     */
    protected function claimPeriodEventOnce(int $periodId, string $eventKey): bool
    {
        return (bool) DB::transaction(function () use ($periodId, $eventKey): bool {
            /** @var PartnerShopPeriod|null $period */
            $period = PartnerShopPeriod::query()
                ->where('id', $periodId)
                ->lockForUpdate()
                ->first();

            if (! $period) {
                return false;
            }

            $meta = is_array($period->meta_json) ? $period->meta_json : [];
            $notifications = is_array($meta['notifications'] ?? null) ? $meta['notifications'] : [];

            if (! empty($notifications[$eventKey])) {
                return false;
            }

            $notifications[$eventKey] = now()->toIso8601String();
            $meta['notifications'] = $notifications;

            $period->update(['meta_json' => $meta]);

            return true;
        });
    }

    public function pushInAppNotification(
        int $shopId,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl = null,
        ?string $dedupeKey = null
    ): void {
        if ($dedupeKey !== null && PartnerShopNotification::query()->where('dedupe_key', $dedupeKey)->exists()) {
            return;
        }

        PartnerShopNotification::create([
            'partner_shop_id' => $shopId,
            'type' => $type,
            'title' => mb_substr($title, 0, 200),
            'body' => $body,
            'action_url' => $actionUrl,
            'dedupe_key' => $dedupeKey,
            'created_at' => now(),
        ]);
    }

    protected function resolveRecipientEmail(PartnerShop $shop): ?string
    {
        $ownerEmail = trim((string) ($shop->owner?->email ?? ''));
        if ($ownerEmail !== '' && filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
            return $ownerEmail;
        }

        $publicEmail = trim((string) ($shop->public_email ?? ''));
        if ($publicEmail !== '' && filter_var($publicEmail, FILTER_VALIDATE_EMAIL)) {
            return $publicEmail;
        }

        return null;
    }

    protected function sendSafely(string $recipient, PartnerShopLifecycleMail $mailable, int $periodId, string $eventKey): bool
    {
        try {
            Mail::to($recipient)->send($mailable);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi email vòng đời gian hàng đối tác', [
                'period_id' => $periodId,
                'event' => $eventKey,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
