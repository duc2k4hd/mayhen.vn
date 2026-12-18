---
id: CLI-PART-007
title: "Hướng dẫn tích hợp Partner API v1 & Xác thực Webhook Mây Hẹn"
category: "Đối tác Studio & Bảo mật"
summary: "Tài liệu kỹ thuật công khai dành cho đối tác Studio, Wedding Planner và lập trình viên tích hợp Partner API v1 (Read-Only) của Mây Hẹn, phân quyền Scope, giới hạn tốc độ và xác thực chữ ký Webhook HMAC-SHA256."
reader: "PER-CLI-04 (Studio Cưới, Đối tác & Lập trình viên)"
order: 7
updated_at: "2026-12-18"
tags: [api, partner-api, webhook, hmac, studio, integration, developer]
mapped_page: "CLI-PART-API-DOCS"
mapped_route: "api.v1.ping"
risk_level: "MEDIUM"
required_role: "public"
---

# Hướng dẫn tích hợp Partner API v1 & Xác thực Webhook Mây Hẹn

> [!NOTE]
> **Base URL chính thức:** `https://mayhen.vn`  
> **Định dạng dữ liệu:** `application/json` (UTF-8)  
> **Phạm vi truy cập:** Chỉ đọc (Read-Only), bảo vệ quyền riêng tư theo Luật Bảo vệ Dữ liệu Cá nhân 91/2025/QH15 (tuyệt đối không trả về số điện thoại, địa chỉ IP hay mã link riêng tư của khách mời).

---

## 1. Cách Xác Thực (Authentication)

Mỗi đối tác Studio được cấp Khóa API dạng `mh_live_...` (môi trường chính thức) hoặc `mh_test_...` (môi trường thử nghiệm). Khi gọi API, truyền khóa qua 1 trong 2 HTTP Header sau:

- **Cách 1 (Khuyên dùng):** `Authorization: Bearer mh_live_YOUR_API_KEY`
- **Cách 2:** `X-API-Key: mh_live_YOUR_API_KEY`

> [!WARNING]
> **Bảo mật khóa bí mật:** Không nhúng Khóa API vào mã nguồn frontend (JavaScript trình duyệt hoặc ứng dụng di động công khai). Hãy gọi API từ máy chủ backend của bạn và lưu khóa trong biến môi trường (`.env`).

---

## 2. Danh Sách Endpoint Partner API v1

| Method | Endpoint | Scope bắt buộc | Mô tả & Tham số Query |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/ping` | Bất kỳ khóa hợp lệ | Kiểm tra kết nối, xem thông tin khóa, danh sách scope và hạn mức tốc độ. |
| `GET` | `/api/v1/templates` | `templates:read` | Danh sách mẫu thiệp đang hoạt động. Hỗ trợ: `category`, `featured=1`, `q`, `page` (tối đa 100), `per_page` (tối đa 50). |
| `GET` | `/api/v1/templates/{slug}` | `templates:read` | Xem chi tiết một mẫu thiệp theo `slug` (bao gồm `thumbnail_url`, `demo_url`, `preview_url`, `version`). |
| `GET` | `/api/v1/invitations` | `invitations:read` | Danh sách thiệp cưới đã xuất bản. Hỗ trợ: `q` (tìm theo slug hoặc tên dâu rể), `page`, `per_page`. |
| `GET` | `/api/v1/invitations/{slug}` | `invitations:read` | Chi tiết 1 thiệp cưới kèm thống kê tổng quan `stats` (tổng khách mời, đã check-in, tổng RSVP tham dự/từ chối). |
| `GET` | `/api/v1/orders` | `orders:read` | Danh sách đơn hàng gần nhất (ẩn PII người mua). Hỗ trợ: `status` (`pending`, `paid`, `cancelled`, `refunded`, `failed`), `from=YYYY-MM-DD`, `to=YYYY-MM-DD`. |
| `GET` | `/api/v1/guests` | `guests:read` | Danh bạ khách mời của một tiệc cưới (ẩn SĐT & token). Bắt buộc: `wedding_id`. Hỗ trợ: `group`, `checked_in=0|1`. |
| `GET` | `/api/v1/rsvps` | `rsvps:read` | Phản hồi RSVP của tiệc cưới (ẩn SĐT & IP; chỉ trả lời chúc công khai). Bắt buộc: `wedding_id`. Hỗ trợ: `attending_status` (`attending`, `declined`, `maybe`). |

---

## 3. Ví Dụ Gọi API

### 3.1. cURL (Terminal)
```bash
curl -X GET "https://mayhen.vn/api/v1/templates?per_page=10" \
  -H "Authorization: Bearer mh_live_YOUR_API_KEY" \
  -H "Accept: application/json"
```

### 3.2. JavaScript (Node.js / Fetch)
```javascript
const response = await fetch('https://mayhen.vn/api/v1/invitations?per_page=10', {
  headers: {
    'Authorization': 'Bearer mh_live_YOUR_API_KEY',
    'Accept': 'application/json',
  },
});
const payload = await response.json();
console.log(payload.data, payload.meta);
```

### 3.3. PHP (Laravel Http Client)
```php
use Illuminate\Support\Facades\Http;

$response = Http::withToken(config('services.mayhen.api_key'))
    ->acceptJson()
    ->get('https://mayhen.vn/api/v1/rsvps', [
        'wedding_id' => 123,
        'attending_status' => 'attending',
    ]);

$rsvps = $response->json('data');
```

---

## 4. Giới Hạn Tốc Độ & Mã Lỗi Chuẩn

Mỗi phản hồi API luôn trả kèm header `X-RateLimit-Limit` và `X-RateLimit-Remaining`:

| Mã HTTP | Mã lỗi (`error`) | Ý nghĩa & Cách xử lý |
| :--- | :--- | :--- |
| `401` | `MISSING_API_KEY` / `INVALID_API_KEY` / `REVOKED_API_KEY` / `EXPIRED_API_KEY` | Thiếu khóa, khóa sai, đã thu hồi hoặc đã hết hạn. |
| `403` | `INSUFFICIENT_SCOPE` | Khóa hợp lệ nhưng chưa được cấp Scope tương ứng cho endpoint. |
| `404` | `TEMPLATE_NOT_FOUND` / `INVITATION_NOT_FOUND` | Không tìm thấy tài nguyên theo `slug`. |
| `422` | Validation error | Thiếu tham số bắt buộc (ví dụ `wedding_id`) hoặc sai định dạng ngày. |
| `429` | `RATE_LIMIT_EXCEEDED` / `TOO_MANY_AUTH_FAILURES` | Vượt hạn mức yêu cầu/phút hoặc gửi sai khóa quá nhiều lần. Đọc header `Retry-After` trước khi gọi lại. |

---

## 5. Xác Thực Chữ Ký Webhook (HMAC-SHA256)

Khi đăng ký nhận sự kiện Webhook (`order.paid`, `invitation.published`, `rsvp.submitted`, `wish.created`, `gift.received`, `lead.submitted`), Mây Hẹn gửi HTTP `POST` JSON kèm 3 header:

- `X-MayHen-Event`: Tên sự kiện (ví dụ `rsvp.submitted`)
- `X-MayHen-Delivery`: Mã duy nhất của lượt gửi (dùng chống xử lý trùng lặp)
- `X-MayHen-Signature`: Chữ ký định dạng `sha256=<hmac_hex>` tính bằng thuật toán HMAC-SHA256 trên **raw request body** với `webhook_secret` của bạn.

```php
$rawBody = file_get_contents('php://input');
$receivedSig = $_SERVER['HTTP_X_MAYHEN_SIGNATURE'] ?? '';
$expectedSig = 'sha256=' . hash_hmac('sha256', $rawBody, $webhookSecret);

if (! hash_equals($expectedSig, $receivedSig)) {
    http_response_code(401);
    exit('Invalid signature');
}
```
