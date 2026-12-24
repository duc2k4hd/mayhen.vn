<?php

return [

    /*
    | Gợi ý hạng đối tác theo doanh số giới thiệu (tiền khách thực trả, đơn đã thanh toán).
    | Chỉ để tham khảo ở trang hồ sơ đối tác: hạng và hoa hồng vẫn do admin quyết định.
    */
    'tier_suggestion' => [
        'window_days' => 90,
        'gold' => (int) env('PARTNER_GOLD_REVENUE', 10_000_000),
        'platinum' => (int) env('PARTNER_PLATINUM_REVENUE', 30_000_000),
    ],

];
