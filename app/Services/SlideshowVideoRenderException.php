<?php

namespace App\Services;

use RuntimeException;

/**
 * Lỗi nghiệp vụ khi yêu cầu xuất video slide: mang kèm mã HTTP và mã lỗi máy đọc được.
 */
class SlideshowVideoRenderException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 422,
        public readonly string $errorCode = 'render_error',
    ) {
        parent::__construct($message);
    }
}
