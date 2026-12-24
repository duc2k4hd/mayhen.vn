<?php

namespace App\Models;

use App\Http\Controllers\Client\PageController;
use App\Services\AiQuotaConfigService;
use App\Services\FeatureAccess;
use App\Services\PlanAccessService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Plan extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget('mayhen_pricing_plans');
            PageController::clearPricingMemoization();
        });
        static::deleted(function () {
            Cache::forget('mayhen_pricing_plans');
            PageController::clearPricingMemoization();
        });
    }

    protected $fillable = [
        'slug',
        'name',
        'price',
        'duration_days',
        'max_invitations',
        'features',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'duration_days' => 'integer',
            'max_invitations' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Quyền lợi gốc của 4 gói (đúng nội dung đang công bố trên /bang-gia). Sau khi vào database, Admin sửa tự do.
     * Chỗ trống tự điền theo cấu hình: {so_thiep}, {thoi_han}, {luot_ai}.
     * KHÔNG viết ở đây tính năng có trong config/plan_features.php: thẻ giá tự thêm theo bảng tích.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_FEATURES = [
        'free' => [
            'Tạo {so_thiep} thiệp cưới không cần đăng nhập, link tồn tại {thoi_han}',
            'Thiệp đủ 10 phần: Bìa, Đếm ngược, Bản đồ, Album, VietQR, Ký tên, RSVP',
            'Studio kéo sửa trực tiếp, xem trước không giới hạn',
            'Quản lý danh sách khách mời & nhận xác nhận tham dự RSVP',
            'Kho mẫu thiệp Free & kho nhạc nền cưới có sẵn',
            'Tra cứu Vạn Niên Lịch, ngày cưới đẹp & Nghi Lễ 3 Miền',
            'Dùng thử Thiệp Sự Kiện & Gia Phả Online (chưa xuất bản)',
            'Xem cơ bản Tử Vi, Bát Tự, Thần Số Học, Tarot, Kinh Dịch, MBTI',
        ],
        'premium' => [
            'Toàn bộ gói Free + tạo tối đa {so_thiep} thiệp, lưu {thoi_han}, miễn phí khi đăng nhập',
            'Mở khóa kho mẫu thiệp Premium & căn tiêu điểm ảnh thông minh',
            'Sổ khách mời, sổ lưu bút, sổ mừng cưới & chia sẻ Zalo theo tên khách',
            'Mật khẩu thiệp, Album ảnh, Hành trình yêu, Dresscode & Bác sĩ chất lượng thiệp',
            'Trợ lý AI viết lời mời, lời cảm ơn & tải trọn gói dữ liệu thiệp .ZIP',
            'Xuất bản 1 Thiệp Sự Kiện, 3 cây gia phả & 2 hồ sơ kế hoạch cưới (5 lượt AI/ngày)',
            '{luot_ai} cho mỗi công cụ Tử Vi, Bát Tự, Tarot, Kinh Dịch...',
        ],
        'plus' => [
            'Toàn bộ gói Premium + tạo tối đa {so_thiep} thiệp, mỗi thiệp lưu {thoi_han}',
            'Xuất bản tới 10 Thiệp Sự Kiện',
            '{luot_ai} cho mỗi công cụ Tử Vi, Bát Tự, Tarot, Kinh Dịch...',
            'Tarot trải tới 5 lá',
            '5 hồ sơ kế hoạch cưới, 15 lượt AI/ngày',
            '10 cây gia phả online',
            'Đăng 10 video Reels & 5 bài cộng đồng kèm liên kết mỗi tháng',
        ],
        'pro' => [
            'Toàn bộ gói Plus + tạo tối đa {so_thiep} thiệp, mỗi thiệp lưu {thoi_han}',
            'Mở khóa toàn bộ mẫu thiệp Hoàng Gia Pro',
            'Thiệp Sự Kiện không giới hạn tổng số (tối đa 5 thiệp mới/ngày)',
            '{luot_ai} cho mỗi công cụ Tử Vi, Bát Tự, Tarot, Kinh Dịch...',
            'Tarot trải tới 10 lá, hỏi tiếp nhiều hơn',
            '20 hồ sơ kế hoạch cưới, 50 lượt AI/ngày',
            '30 cây gia phả online',
            'Đăng 30 video Reels & 20 bài cộng đồng mỗi tháng',
            'Dung lượng ảnh tới 1 GB mỗi thiệp',
        ],
    ];

    /**
     * Số thiệp và thời hạn hệ thống THỰC SỰ áp dụng. 4 gói chuẩn được thực thi theo PlanAccessService::PLAN_RULES,
     * nên chữ quảng cáo phải lấy từ đó, không lấy số nhập tay có thể lệch.
     */
    protected function enforcedMaxInvitations(): Attribute
    {
        return Attribute::make(
            get: fn (): int => (int) (PlanAccessService::PLAN_RULES[$this->slug]['max_invitations'] ?? $this->max_invitations),
        );
    }

    protected function enforcedDurationDays(): Attribute
    {
        return Attribute::make(
            get: fn (): int => (int) (PlanAccessService::PLAN_RULES[$this->slug]['duration_days'] ?? $this->duration_days),
        );
    }

    /** Thời hạn đọc được, ví dụ 90 ngày -> "3 tháng", 365 ngày -> "1 năm". */
    protected function durationLabel(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $days = $this->enforced_duration_days;

                return match (true) {
                    $days > 0 && $days % 365 === 0 => ($days / 365).' năm',
                    $days > 0 && $days % 30 === 0 => ($days / 30).' tháng',
                    default => $days.' ngày',
                };
            },
        );
    }

    /**
     * Quyền lợi đã điền chỗ trống: trang khách và admin cùng dùng nên luôn giống nhau.
     */
    protected function displayFeatures(): Attribute
    {
        return Attribute::make(
            get: function (): array {
                $features = $this->features ?: (self::DEFAULT_FEATURES[$this->slug] ?? []);
                $tokens = [
                    '{so_thiep}' => (string) $this->enforced_max_invitations,
                    '{thoi_han}' => $this->duration_label,
                ];
                if (str_contains(implode('', $features), '{luot_ai}')) {
                    $tokens['{luot_ai}'] = app(AiQuotaConfigService::class)->formatTierSummary((string) $this->slug);
                }

                $lines = array_values(array_map(fn ($line) => strtr((string) $line, $tokens), $features));

                // Tính năng bật/tắt không viết tay trong `features`: sinh theo bảng tích để không bao giờ lệch.
                return [...$lines, ...app(FeatureAccess::class)->cardLinesFor((string) $this->slug)];
            },
        );
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    protected function formattedPrice(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->price === 0 ? '0đ' : number_format($this->price, 0, ',', '.').'đ',
        );
    }

    protected function isFeatured(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->slug === 'plus',
        );
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->slug) {
                'free' => 'Tạo nhanh tối đa 1 thiệp không cần đăng nhập, link lưu trữ 3 tháng (tự động dọn khi hết hạn).',
                'premium' => 'Mặc định miễn phí khi đăng ký tài khoản: tạo tối đa 3 thiệp, mở khóa mẫu Premium, lưu trữ 3 tháng.',
                'plus' => 'Gói Plus đăng ký & gia hạn theo chu kỳ 6 tháng: tạo tối đa 10 thiệp, mỗi thiệp tồn tại trọn vẹn 6 tháng.',
                default => 'Gói Pro đăng ký & gia hạn theo chu kỳ 1 năm: tạo tối đa 30 thiệp, mỗi thiệp tồn tại trọn vẹn 1 năm & mở khóa Thiệp Sự Kiện PRO.',
            },
        );
    }

    protected function period(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->slug) {
                'free' => '/ 3 tháng (tối đa 1 thiệp)',
                'premium' => '/ 3 tháng (tối đa 3 thiệp)',
                'plus' => '/ 6 tháng (tối đa 10 thiệp)',
                'pro' => '/ 1 năm (tối đa 30 thiệp)',
                default => $this->price === 0 ? '' : '/ chu kỳ',
            },
        );
    }

    protected function cta(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $shortPrice = $this->price > 0 && $this->price % 1000 === 0
                    ? ((int) ($this->price / 1000)).'k'
                    : $this->formatted_price;

                return match ($this->slug) {
                    'free' => "Tạo Thiệp Ngay ({$shortPrice})",
                    'premium' => 'Đăng Nhập & Tạo Thiệp',
                    'plus' => "Chọn Gói Plus ({$shortPrice})",
                    default => "Chọn Gói Pro ({$shortPrice})",
                };
            },
        );
    }
}
