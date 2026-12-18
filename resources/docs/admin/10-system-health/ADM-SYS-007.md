---
id: ADM-SYS-007
title: "SOP Quản trị Khóa API, Phân quyền Scope, Xoay khóa & Bảo mật Webhook"
category: "Quản trị Hệ thống & An ninh"
summary: "Quy trình chuẩn cho quản trị viên khi phát hành Khóa API đối tác, áp nguyên tắc tối thiểu quyền (Least Privilege), xoay khóa khi rò rỉ, giám sát chống lạm dụng API và xử lý sự cố ngắt mạch Webhook."
reader: "PER-ADM-01 / PER-ADM-03 (Super Admin & Technical Lead)"
order: 7
updated_at: "2026-12-18"
tags: [admin, api-keys, webhook, security, rate-limit, sop, developer-integrations]
mapped_page: "ADM-DEV-INTEGRATIONS"
mapped_route: "admin.settings.developer.index"
risk_level: "HIGH"
required_role: "admin"
---

# SOP Quản trị Khóa API, Phân quyền Scope, Xoay khóa & Bảo mật Webhook

> [!IMPORTANT]
> **Vai trò thực hiện:** `Super Admin` hoặc `Technical Lead`.  
> **Trang quản trị:** `/admin/settings/developer-integrations` (`admin.settings.developer.index`).  
> **Tài liệu công khai gửi cho đối tác:** `/docs/partner-privacy/CLI-PART-007`.

---

## 1. Kiến Trúc Bảo Vệ Chống Phá Web Của Partner API v1

Hệ thống Partner API v1 (`/api/v1/*`) được bảo vệ bởi `App\Http\Middleware\AuthenticateDeveloperApiKey` với **5 lớp phòng thủ bắt buộc**:

1. **Chặn Brute-Force theo IP (0 DB Query):** Nếu một IP gửi sai/thiếu khóa quá **20 lần/phút**, hệ thống tự động trả `429 TOO_MANY_AUTH_FAILURES` ngay từ tầng Cache, không truy vấn MySQL.
2. **Kiểm tra định dạng khóa tại RAM:** Mọi chuỗi không khớp mẫu `^mh_(live|test)_[A-Za-z0-9]{24,64}$` bị loại ngay lập tức.
3. **Chỉ đọc (Read-Only) & Ẩn tuyệt đối PII:** Toàn bộ 8 endpoint `/api/v1/*` chỉ hỗ trợ `GET`, ẩn hoàn toàn số điện thoại (`phone`), mã link riêng (`guest_token`), địa chỉ IP (`ip_address`) và thông tin cá nhân người mua đơn hàng.
4. **Giới hạn phân trang & chống khóa bảng DB:** Giới hạn cứng `per_page <= 50` và `page <= 100` (chống tấn công `OFFSET` sâu), đồng thời debounce ghi `last_used_at` tối đa 1 lần/60 giây cho mỗi khóa.
5. **Chặn Index & Cache rò rỉ:** Mọi response đều gắn `X-Robots-Tag: noindex, nofollow, noarchive` và `Cache-Control: no-store, private`.

---

## 2. Quy Trình Phát Hành Khóa API An Toàn

1. Truy cập **Hệ Thống & Cài Đặt → Khóa API & Webhooks** (`/admin/settings/developer-integrations`).
2. Bấm **+ Tạo Khóa API Mới** và điền:
   - **Tên Ứng Dụng / Đối Tác:** Ghi rõ tên Studio hoặc hệ thống kết nối (ví dụ: `Studio Hà Nội CRM`).
   - **Môi Trường:** Chọn `Test` khi đối tác đang thử nghiệm; chỉ cấp `Live` khi đã sẵn sàng chạy thật.
   - **Giới Hạn Tốc Độ:** Giữ mặc định `60 req/phút` (chỉ tăng khi đối tác có nhu cầu đồng bộ lớn).
   - **Phân Quyền (Scopes) theo nguyên tắc Tối Thiểu Quyền:** Chỉ tích đúng scope đối tác cần (ví dụ: đối tác chỉ nhúng danh sách mẫu thiệp thì **chỉ cấp `templates:read`**, tuyệt đối không tích hết tất cả các quyền).
3. Bấm **Phát Hành Khóa API** → sao chép chuỗi khóa hiển thị ở khung cảnh báo xanh (chỉ hiện **duy nhất 1 lần** do hệ thống chỉ lưu mã băm `SHA-256`) và gửi cho đối tác qua kênh bảo mật kèm link hướng dẫn công khai `/docs/partner-privacy/CLI-PART-007`.

---

## 3. Xoay Khóa (Rotate) & Thu Hồi Khẩn Cấp (Revoke)

- **Khi đối tác quên sao chép khóa hoặc cần đổi khóa định kỳ (90 ngày):**
  - Bấm nút **Cấp lại** ngay trên dòng khóa đó → hệ thống sinh chuỗi khóa mới, vô hiệu hóa khóa cũ ngay lập tức và hiển thị khung **Sao Chép Khóa** 1 chạm.
- **Khi nghi ngờ rò rỉ khóa hoặc đối tác ngừng hợp tác:**
  - Bấm **Thu hồi** để ngắt toàn bộ truy cập ngay lập tức (API trả `401 REVOKED_API_KEY`) mà vẫn giữ lại lịch sử kiểm toán trong `AuditLogger`.
  - Chỉ bấm **Xóa** khi chắc chắn không cần giữ bản ghi tham chiếu.

---

## 4. Giám Sát Webhook & Xử Lý Ngắt Mạch (Circuit Breaker)

- Nếu máy chủ đối tác phản hồi lỗi liên tiếp **≥ 10 lần**, Webhook tự động chuyển trạng thái **Ngắt Mạch** để không gây nghẽn hàng đợi máy chủ Mây Hẹn.
- Mở Tab **📜 Nhật Ký Giao Vận (Deliveries Log)** để kiểm tra mã HTTP và lý do lỗi từ máy chủ đối tác.
- Sau khi đối tác khắc phục endpoint, vào Tab **📡 Quản Trị Webhooks** → bấm **Ping Test** xác nhận HTTP `200`, sau đó bật lại Webhook (hệ thống tự reset bộ đếm lỗi về `0`) hoặc bấm **Gửi lại** ở từng lượt giao vận bị lỗi.
