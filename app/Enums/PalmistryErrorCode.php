<?php

declare(strict_types=1);

namespace App\Enums;

enum PalmistryErrorCode: string
{
    case PlanRequired = 'PLAN_REQUIRED';
    case QuotaExceeded = 'QUOTA_EXCEEDED';
    case CooldownActive = 'COOLDOWN_ACTIVE';
    case RequestInProgress = 'REQUEST_IN_PROGRESS';
    case AttemptLimitExceeded = 'ATTEMPT_LIMIT_EXCEEDED';
    case InvalidFile = 'INVALID_FILE';
    case ImageTooLarge = 'IMAGE_TOO_LARGE';
    case ImageTooSmall = 'IMAGE_TOO_SMALL';
    case ImageBlur = 'IMAGE_BLUR';
    case ImageLowLight = 'IMAGE_LOW_LIGHT';
    case ImageOverexposed = 'IMAGE_OVEREXPOSED';
    case HandNotFound = 'HAND_NOT_FOUND';
    case MultipleHands = 'MULTIPLE_HANDS';
    case PalmIncomplete = 'PALM_INCOMPLETE';
    case ImageUnsuitable = 'IMAGE_UNSUITABLE';
    case VisionFailed = 'VISION_FAILED';
    case InterpretationFailed = 'INTERPRETATION_FAILED';
    case ReportValidationFailed = 'REPORT_VALIDATION_FAILED';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';
    case StorageFailed = 'STORAGE_FAILED';
    case UnauthorizedAccess = 'UNAUTHORIZED_ACCESS';
    case AccountSuspended = 'ACCOUNT_SUSPENDED';
    case DuplicateRequest = 'DUPLICATE_REQUEST';

    public function message(): string
    {
        return match ($this) {
            self::PlanRequired => 'Tính năng phân tích ảnh cần gói Premium, Plus hoặc Pro.',
            self::QuotaExceeded => 'Bạn đã sử dụng hết lượt phân tích được cấp.',
            self::CooldownActive => 'Vui lòng chờ hết thời gian hiển thị bên dưới trước khi gửi ảnh tiếp theo.',
            self::RequestInProgress => 'Bạn đang có một lượt phân tích chưa hoàn thành.',
            self::AttemptLimitExceeded => 'Hệ thống đang tạm nghỉ một chút để ổn định kết nối. Vui lòng chờ một lát rồi thử lại.',
            self::InvalidFile => 'Ảnh này không được hỗ trợ. Vui lòng chọn ảnh khác.',
            self::ImageTooLarge => 'Ảnh vượt quá dung lượng cho phép.',
            self::ImageTooSmall => 'Ảnh chưa đủ độ phân giải.',
            self::ImageBlur => 'Ảnh hơi mờ, hãy chụp lại để nhìn rõ đường chỉ tay.',
            self::ImageLowLight => 'Ảnh thiếu sáng, hãy chụp ở nơi có ánh sáng đều hơn.',
            self::ImageOverexposed => 'Ảnh quá sáng khiến các đường chỉ chưa nhìn rõ.',
            self::HandNotFound => 'Chưa nhận diện được lòng bàn tay trong ảnh.',
            self::MultipleHands => 'Vui lòng chỉ chụp một bàn tay trong mỗi ảnh.',
            self::PalmIncomplete => 'Hãy để toàn bộ lòng bàn tay nằm trong khung chụp.',
            self::ImageUnsuitable => 'Ảnh chưa phù hợp để phân tích. Vui lòng sử dụng ảnh chụp bàn tay thật.',
            self::VisionFailed => 'Hệ thống chưa thể kiểm tra ảnh lúc này. Vui lòng thử lại.',
            self::InterpretationFailed => 'Chưa thể hoàn thành phần luận giải. Dữ liệu của bạn đã được xử lý theo chính sách hệ thống.',
            self::ReportValidationFailed => 'Báo cáo chưa đạt yêu cầu kiểm tra chất lượng. Vui lòng thử lại sau.',
            self::ServiceUnavailable => 'Chức năng đang tạm thời gián đoạn.',
            self::StorageFailed => 'Chưa thể lưu kết quả. Vui lòng thử lại.',
            self::UnauthorizedAccess => 'Bạn không có quyền truy cập báo cáo này.',
            self::AccountSuspended => 'Tài khoản của bạn hiện đang tạm ngừng truy cập để đảm bảo chất lượng dịch vụ. Để được hỗ trợ mở lại tài khoản, vui lòng liên hệ quản trị viên hoặc gửi email tới support@mayhen.vn.',
            self::DuplicateRequest => 'Yêu cầu này đã được ghi nhận trước đó.',
        };
    }

    public function httpStatus(): int
    {
        return match ($this) {
            self::PlanRequired, self::UnauthorizedAccess, self::AccountSuspended => 403,
            self::QuotaExceeded, self::CooldownActive, self::AttemptLimitExceeded => 429,
            self::RequestInProgress, self::DuplicateRequest => 409,
            self::InvalidFile, self::ImageTooLarge, self::ImageTooSmall,
            self::ImageBlur, self::ImageLowLight, self::ImageOverexposed,
            self::HandNotFound, self::MultipleHands, self::PalmIncomplete,
            self::ImageUnsuitable => 422,
            self::ServiceUnavailable => 503,
            default => 500,
        };
    }
}
