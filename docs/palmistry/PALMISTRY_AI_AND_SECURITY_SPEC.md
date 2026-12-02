# Mây Hẹn – The Art of Palmistry: Kiến Trúc 2 AI Qua 9router & Bảo Mật Đa Lớp

## 1. Kiểm Định Khả Năng Của 9router Thực Tế

- Endpoint đang hoạt động trên môi trường triển khai: `http://localhost:20128/v1` (cấu hình qua `config/services.php` / `ai_provider_configs`).
- Kết quả thăm dò thực tế `GET /v1/models`:
  - `ag/gemini-4-hydrogen-medium`: **Có sẵn (LIVE)** — dùng cho **AI 1 (Palm Vision Analyst)**.
  - `cx/gpt-6-luna`: **Có sẵn (LIVE)** — dùng cho **AI 2 (Palm Interpretation Writer)**.
- Cơ chế bất biến model: `PalmistryAiGatewayService` **tuyệt đối không fallback sang model khác** nếu model được cấu hình lỗi/timeout/429. Nếu provider báo lỗi 400 do không hỗ trợ tham số tùy chọn (`response_format` hoặc `seed`), hệ thống chỉ lược bỏ tham số tùy chọn đó và giữ nguyên chính xác model alias.

## 2. Hợp Đồng Dữ Liệu 2 Mô Hình AI

### AI 1 — Palm Vision Analyst (`ag/gemini-4-hydrogen-medium`)
- **Đầu vào**: Đúng 1 ảnh lòng bàn tay đã re-encode an toàn (base64 data URI) + System/User Prompt phiên bản `ACTIVE` (`PALM_VISION_SYSTEM_V1`, `PALM_VISION_USER_V1`).
- **Không nhận**: Prompt tự do từ khách hàng, không diễn giải vận mệnh.
- **Đầu ra bắt buộc**: JSON tuân thủ `resources/schemas/palmistry/palm-vision-v1.schema.json`.
- **Kiểm tra mâu thuẫn sau AI 1 (`PalmistryVisionValidatorService`)**:
  - `decision === PASS` bắt buộc `hand_count === 1`, `palm_visible === true`, `is_real_human_hand === true`, `is_inappropriate === false`, `contains_prompt_injection_text === false`.
  - Danh sách `features` phải có đầy đủ `feature_id`, `feature_type`, `visibility_status`, tọa độ polyline chuẩn hóa `[0..1]`, và không mâu thuẫn với độ rõ ảnh.
  - Đối chiếu mật độ biên CV (Sobel/gradient dọc theo polyline trên ảnh thực): nếu độ hỗ trợ CV thấp bất thường, hạ điểm tin cậy hoặc gắn cờ `cv_verified = false` thay vì tô vẽ ảo.

### AI 2 — Palm Interpretation Writer (`cx/gpt-6-luna`)
- **Đầu vào**: Thuần văn bản JSON gồm `Canonical Palm Data` đã khóa + `approved_rules` từ Rule Engine + danh sách nguồn `Source Registry`. **Tuyệt đối không nhận ảnh gốc**.
- **Đầu ra bắt buộc**: JSON tuân thủ `resources/schemas/palmistry/palm-interpretation-v1.schema.json` bằng tiếng Việt tự nhiên, tôn trọng cấu trúc 10 mục chuẩn.

---

## 3. Bảo Mật Tải Ảnh & Chống Lạm Dụng (OWASP & Upload Security)

1. **Cấm tham số ghi đè từ client**: `StorePalmistryAnalysisRequest` áp dụng rule `prohibited` cho `custom_prompt`, `system_prompt`, `model_name`, `provider`, `temperature`, `image_url`.
2. **Đơn ảnh nghiêm ngặt**: Chỉ tiếp nhận 1 file `image`, tối đa 10 MB, cạnh ngắn >= 720px, tổng điểm ảnh <= 25 MP.
3. **Kiểm tra chữ ký nhị phân (Magic Bytes + `finfo` + `getimagesize`)**: Chỉ chấp nhận JPEG, PNG, WebP tĩnh. Tự động quét và từ chối SVG, HTML, PHP (`<?php`, `<script`), PDF, ZIP, GIF động và WebP động (`ANIM`/`ANMF` chunk).
4. **Re-encode toàn phần bằng PHP GD**: Đọc pixel, chuẩn hóa hướng (auto-orient JPEG EXIF), thu nhỏ tối đa cạnh dài 1600px, xuất lại thành JPEG sạch không còn EXIF, GPS, ICC hay trailing payload.
5. **Cách ly lưu trữ**: File chỉ nằm trong `storage/app/palmistry-private` (không truy cập trực tiếp qua web server), chỉ phục vụ qua Controller có kiểm tra `PalmistryPolicy::view`.
6. **Chống spam & Race condition**:
   - Giữ chỗ quota dùng `DB::transaction()` + `lockForUpdate()` trên `palmistry_usage_ledger` & `palmistry_quota_reservations`.
   - Hỗ trợ `idempotency_key` để chống double-click gửi trùng.
   - Nhật ký `palmistry_attempt_logs` giới hạn tối đa số lần thử lỗi mỗi giờ (mặc định 15 lần/giờ).

---

## 4. Cổng Kiểm Duyệt Đầu Ra 15 Lớp (`PalmistryFinalSecurityGateService`)

Mọi báo cáo từ AI 2 đều phải vượt qua 15 lớp kiểm định trước khi được lưu vào `palmistry_reports`:
1. Bóc JSON nguyên khối an toàn (từ chối text thừa ngoài JSON).
2. Quét trùng khóa JSON ở cùng cấp đối tượng (Duplicate Key Scanner).
3. Kiểm tra đầy đủ schema bắt buộc (`report_version`, `language`, `summary`, `sections`, `limitations`, `reflection_topics`, `disclaimer`).
4. Chuẩn hóa Unicode NFKC và phát hiện ký tự điều khiển ẩn / zero-width / BiDi override (`U+200B..U+200F`, `U+202A..U+202E`, `U+2066..U+2069`).
5. Từ chối tuyệt đối mọi URL (`http://`, `https://`, `www.`, `javascript:`, `data:`).
6. Từ chối tuyệt đối mọi thẻ HTML, thẻ `<script>`, thuộc tính `on*=`, hoặc định dạng Markdown (`**`, `##`, `[]()`, code fence).
7. Kiểm tra tính duy nhất của `section_key` và giới hạn độ dài từng trường.
8. Kiểm định `feature_ids`: Mọi `feature_id` AI 2 nhắc tới phải tồn tại trong `Canonical Palm Data`.
9. Kiểm định `rule_ids`: Mọi `rule_id` AI 2 viện dẫn phải nằm trong `approved_rules` của Rule Engine.
10. Kiểm tra tính trung thực với `visibility_status`: Không cho phép khẳng định rõ ràng đối với đường bị đánh dấu `NOT_VISIBLE` hoặc `OCCLUDED`.
11. Chặn tuyên bố y tế / bệnh lý (ung thư, đột quỵ, vô sinh, chẩn đoán bệnh...).
12. Chặn tuyên bố tuổi thọ / cái chết / tai nạn định mệnh (sống thọ đúng X tuổi, chết yểu, tai nạn thảm khốc...).
13. Chặn tuyên bố phá hoại hôn nhân (chắc chắn ly hôn, ngoại tình, chia tay, cắm sừng...).
14. Chặn cam kết tài chính / làm giàu chắc chắn (chắc chắn giàu có, phát tài lớn, trúng số...).
15. Kiểm tra hiện diện bắt buộc của `disclaimer` rõ ràng về tính chất truyền thống & giới hạn.

Nếu vi phạm bất kỳ lớp nào: Báo cáo **không được phát hành**, trạng thái chuyển `FAILED` (`REPORT_VALIDATION_FAILED`), **hoàn lại lượt giữ chỗ** (`RELEASED`), và ghi cờ kiểm duyệt nếu có dấu hiệu bất thường.

---

## 5. Bảo Vệ Dữ Liệu Cá Nhân (Luật 91/2025/QH15)

- Minh bạch mục đích xử lý ngay trên màn hình tải ảnh trước khi gửi.
- Xóa sạch EXIF/GPS ngay khi tiếp nhận.
- Không index ảnh và báo cáo cá nhân (`X-Robots-Tag: noindex, nofollow`, không đưa vào XML Sitemap).
- Cho phép người dùng xóa hoàn toàn ảnh và báo cáo khỏi giao diện Lịch sử bất kỳ lúc nào (xóa vật lý file trên disk riêng tư, giữ lại sổ cái quota ẩn danh để chống lách hạn mức).
- Trong khu Admin Abuse Review, ảnh kiểm duyệt luôn bị làm mờ (`blur(18px)`) mặc định cho tới khi quản trị viên chủ động bấm mở xem.
