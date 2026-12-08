<?php

namespace App\Services\Payments;

/**
 * Lớp tương thích ngược (Backward-Compatibility Adapter) chuyển tiếp 100% sang TinoPayGatewayService.
 * Toàn bộ logic cổng thanh toán mới (TinoPay Webhook, VA, GET /api/transactions và Bảo vệ Hạn mức)
 * được tập trung duy nhất tại {@see TinoPayGatewayService}.
 */
class SepayGatewayService extends TinoPayGatewayService {}
