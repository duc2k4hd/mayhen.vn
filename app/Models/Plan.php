<?php

namespace App\Models;

use App\Http\Controllers\Client\PageController;
use App\Services\AiQuotaConfigService;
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
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_FEATURES = [
        'free' => [
            'Tạo tối đa {so_thiep} thiệp cưới, link tồn tại {thoi_han}',
            'Đủ 10 Section chuẩn: Bìa, Đếm ngược, Bản đồ, Album, VietQR, Ký tên, RSVP',
            'Studio Tạo Thiệp V2 kéo sửa realtime, xem trước không giới hạn',
            'Mở kho mẫu thiệp Free & kho nhạc nền cưới có sẵn',
            'Dùng thử Thiệp Sự Kiện & tạo thử Gia Phả Online',
            'Tra cứu Vạn Niên Lịch, Xem Ngày Cưới Đẹp & Nghi Lễ 3 Miền',
            'Trải nghiệm cơ bản Tử Vi, Bát Tự, Thần Số Học, Tarot, Kinh Dịch, MBTI',
        ],
        'premium' => [
            'Bao gồm toàn bộ gói Free + tạo tối đa {so_thiep} thiệp, lưu {thoi_han}',
            'Mở khóa kho mẫu Premium & Căn tiêu điểm ảnh thông minh',
            'Quản lý Danh sách khách mời, RSVP, Sổ lưu bút & Sổ mừng cưới',
            'Chia sẻ Zalo cá nhân hóa tên khách & Bác sĩ chất lượng thiệp',
            'Bảo vệ mật khẩu thiệp, quản lý Album, Hành trình yêu & Dresscode',
            'Xuất bản Gia Phả Online (tối đa 3 cây) & Lưu Lịch Gia Đình (.ics)',
            '2 hồ sơ Kế hoạch cưới & {luot_ai} cho mỗi công cụ',
        ],
        'plus' => [
            'Bao gồm toàn bộ gói Premium + tạo tối đa {so_thiep} thiệp, lưu {thoi_han}',
            'Tạo Thiệp Tự Động bằng AI & Quét thiệp giấy sang thiệp online',
            'Slide Trình Chiếu 16:9 (Màn LED) — 3 mẫu điện ảnh, chỉnh kiểu Canva',
            'Sơ đồ xếp bàn tiệc 2D, Khách tra cứu bàn & Cổng Gia Đình 2 bên',
            'Tách lễ tiệc Nhà Trai/Nhà Gái, Đa sự kiện & Lời ngỏ theo nhóm khách',
            'Tem sáp hoàng gia, tải MP3 riêng, Nhắc hẹn RSVP & Khảo sát bếp/xe',
            'Két Kỷ Niệm, Sách kỷ yếu, Bộ ấn phẩm QR & 10 gia phả · 10 AI/ngày',
        ],
        'pro' => [
            'Bao gồm toàn bộ gói Plus + tạo tối đa {so_thiep} thiệp, lưu {thoi_han}',
            'Mở khóa toàn bộ mẫu Hoàng Gia Pro & Tên miền riêng (Custom Domain)',
            'Thiệp cưới Đa ngôn ngữ quốc tế (Việt – Anh – Nhật – Hàn...)',
            'Cổng QR Check-in Lễ Tân, Điều phối trực tiếp, Usher Tablet & Kiosk Sảnh',
            'Màn hình Live Wall, Photo Drop QR & Tranh Ký Tên Vàng toàn màn hình',
            'Hộp Thời Gian (Time Capsule), Gói dự phòng mất mạng & Tải gói .ZIP lưu ngoại tuyến',
            'Xuất bản link thật Thiệp Sự Kiện, 30 gia phả · {luot_ai}',
        ],
    ];

    /** Thời hạn đọc được, ví dụ 90 ngày -> "3 tháng", 365 ngày -> "1 năm". */
    protected function durationLabel(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $days = (int) $this->duration_days;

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
                    '{so_thiep}' => (string) $this->max_invitations,
                    '{thoi_han}' => $this->duration_label,
                ];
                if (str_contains(implode('', $features), '{luot_ai}')) {
                    $tokens['{luot_ai}'] = app(AiQuotaConfigService::class)->formatTierSummary((string) $this->slug);
                }

                return array_values(array_map(fn ($line) => strtr((string) $line, $tokens), $features));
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
