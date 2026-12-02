<?php

declare(strict_types=1);

namespace App\Enums;

enum PalmistryRequestStatus: string
{
    case Created = 'CREATED';
    case QuotaReserved = 'QUOTA_RESERVED';
    case UploadReceived = 'UPLOAD_RECEIVED';
    case FileValidated = 'FILE_VALIDATED';
    case ImageSanitized = 'IMAGE_SANITIZED';
    case QualityChecked = 'QUALITY_CHECKED';
    case VisionPending = 'VISION_PENDING';
    case VisionCompleted = 'VISION_COMPLETED';
    case VisionValidated = 'VISION_VALIDATED';
    case GeometryValidated = 'GEOMETRY_VALIDATED';
    case CanonicalDataLocked = 'CANONICAL_DATA_LOCKED';
    case InterpretationPending = 'INTERPRETATION_PENDING';
    case InterpretationCompleted = 'INTERPRETATION_COMPLETED';
    case FinalValidation = 'FINAL_VALIDATION';
    case ReportPersisted = 'REPORT_PERSISTED';
    case Completed = 'COMPLETED';
    case Rejected = 'REJECTED';
    case Failed = 'FAILED';
    case Cancelled = 'CANCELLED';
    case Expired = 'EXPIRED';

    /**
     * @return array<int, string>
     */
    public static function activeStatuses(): array
    {
        return [
            self::Created->value,
            self::QuotaReserved->value,
            self::UploadReceived->value,
            self::FileValidated->value,
            self::ImageSanitized->value,
            self::QualityChecked->value,
            self::VisionPending->value,
            self::VisionCompleted->value,
            self::VisionValidated->value,
            self::GeometryValidated->value,
            self::CanonicalDataLocked->value,
            self::InterpretationPending->value,
            self::InterpretationCompleted->value,
            self::FinalValidation->value,
            self::ReportPersisted->value,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::Created => [self::QuotaReserved->value, self::Rejected->value, self::Failed->value, self::Cancelled->value],
            self::QuotaReserved => [self::UploadReceived->value, self::Completed->value, self::Rejected->value, self::Failed->value, self::Cancelled->value],
            self::UploadReceived => [self::FileValidated->value, self::Rejected->value, self::Failed->value],
            self::FileValidated => [self::ImageSanitized->value, self::Rejected->value, self::Failed->value],
            self::ImageSanitized => [self::QualityChecked->value, self::Completed->value, self::Rejected->value, self::Failed->value],
            self::QualityChecked => [self::VisionPending->value, self::Rejected->value, self::Failed->value],
            self::VisionPending => [self::VisionCompleted->value, self::Rejected->value, self::Failed->value],
            self::VisionCompleted => [self::VisionValidated->value, self::Rejected->value, self::Failed->value],
            self::VisionValidated => [self::GeometryValidated->value, self::Rejected->value, self::Failed->value],
            self::GeometryValidated => [self::CanonicalDataLocked->value, self::Rejected->value, self::Failed->value],
            self::CanonicalDataLocked => [self::InterpretationPending->value, self::Failed->value],
            self::InterpretationPending => [self::InterpretationCompleted->value, self::Failed->value],
            self::InterpretationCompleted => [self::FinalValidation->value, self::Failed->value],
            self::FinalValidation => [self::ReportPersisted->value, self::Failed->value],
            self::ReportPersisted => [self::Completed->value, self::Failed->value],
            default => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next->value, $this->allowedNextStatuses(), true);
    }

    public function userFriendlyMessage(): string
    {
        return match ($this) {
            self::Created, self::QuotaReserved, self::UploadReceived, self::FileValidated, self::ImageSanitized => 'Đang kiểm tra ảnh.',
            self::QualityChecked, self::VisionPending => 'Đang xác định vùng lòng bàn tay.',
            self::VisionCompleted, self::VisionValidated => 'Đang nhận diện những đường nét nhìn thấy.',
            self::GeometryValidated, self::CanonicalDataLocked => 'Đang xây dựng bản đồ chỉ tay.',
            self::InterpretationPending, self::InterpretationCompleted => 'Đang hoàn thiện luận giải.',
            self::FinalValidation => 'Đang kiểm tra chất lượng báo cáo.',
            self::ReportPersisted => 'Đang lưu kết quả.',
            self::Completed => 'Đã hoàn thành báo cáo Dấu Ấn Bàn Tay.',
            self::Rejected => 'Ảnh chưa phù hợp để phân tích.',
            self::Failed => 'Chưa thể hoàn thành phân tích lúc này.',
            self::Cancelled => 'Yêu cầu đã được hủy.',
            self::Expired => 'Yêu cầu đã hết thời gian xử lý.',
        };
    }
}
