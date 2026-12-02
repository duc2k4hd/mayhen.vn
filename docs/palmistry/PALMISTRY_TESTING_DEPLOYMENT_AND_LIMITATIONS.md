# Mây Hẹn – The Art of Palmistry: Kiểm Thử, Triển Khai, Rollback & Giới Hạn Thực Tế

## 1. Kết Quả Kiểm Thử Đã Chạy Thực Tế

### A. Bộ kiểm thử tự động Pest (100% PASS)
Lệnh đã chạy:
`php artisan test --compact tests/Unit/PalmistrySecurityAndGateTest.php tests/Feature/PalmistryFeatureTest.php`

- **Kết quả**: **20 / 20 tests PASSED · 116 assertions · 3.10 giây** (`0 errors`, `0 warnings`).
- **Phạm vi đã chứng minh bằng test**:
  1. `PalmistryVisionValidatorService`: Chấp nhận JSON chuẩn schema; từ chối mâu thuẫn `PASS` khi `hand_count !== 1`, `palm_view === false`, tọa độ ngoài `[0..1]`; chấp nhận `palm_bbox: null` trên nhánh `REJECT`.
  2. `PalmistryFinalSecurityGateService`: Chấp nhận báo cáo tiếng Việt hợp lệ có căn cứ; chặn URL (`https://...`), HTML/XSS (`<script>`, `onerror=`), Markdown (`**bold**`, `##`, code fence), ký tự BiDi/zero-width Unicode (`\u{202E}`), `feature_id`/`rule_id` giả tạo, gán `SUPPORTED` cho đặc điểm `INSUFFICIENT_EVIDENCE`, và các tuyên bố cấm (y tế, tuổi thọ, ngoại tình, ly hôn, bùa chú, trúng số).
  3. `PalmistryAiGatewayService::hasDuplicateJsonKeys()`: Phát hiện trùng khóa trong cùng đối tượng JSON và cho phép khóa trùng tên ở các phần tử mảng khác nhau.
  4. Public SEO & Sitemap: `/xem-chi-tay` và toàn bộ 9 trang chủ đề con trả HTTP 200, có JSON-LD sạch (không có `AggregateRating` giả); `SitemapGeneratorService::buildPagesXml()` bao gồm toàn bộ 10 URL công khai và không lộ `/api/palmistry/*`.
  5. Plan, Quota & Cooldown: Free nhận `403 PLAN_REQUIRED` (0 AI call); Premium đúng 1 lượt/kỳ gói và xóa lịch sử **không hoàn lượt**; Plus giữ chặt cooldown 15 phút ngay cả khi vượt mốc nửa đêm `Asia/Ho_Chi_Minh`.
  6. Upload Security & CV Quality: Từ chối tham số `custom_prompt`, `model_name`, `image_url` (`422`); từ chối polyglot `<?php` + `<svg><script>`; ảnh mờ/phẳng bị từ chối ở bước CV Quality (`422`), hoàn chỗ quota (`RELEASED`) và 0 AI call.
  7. Full 2-AI Pipeline, IDOR & Deduplication: Xác nhận đúng 2 request tới 9router (`ag/gemini-4-hydrogen-medium` nhận `image_url`, `cx/gpt-6-luna` thuần text); User B nhận `403` khi cố truy cập status/report/image/delete của User A; tải lại đúng ảnh cũ dưới tên khác trả về snapshot bất biến (`reused_snapshot: true`, khớp `report_hash`, 0 AI call mới, 0 lượt quota mới).
  8. AI 1 Prompt Injection & AI 2 Gate Reject: AI 1 báo `SUSPICIOUS_INSTRUCTIONS` tạo `PalmistryAbuseFlag`, bỏ qua AI 2 và hoàn lượt; AI 2 vi phạm Final Gate bị chặn (`REPORT_VALIDATION_FAILED`), không xuất bản báo cáo và hoàn lượt.
  9. Admin & Pruning: Customer bị chặn khỏi `/admin/palmistry`; Admin mở được đủ 8 tab, lưu settings/prompt tạo `PalmistryAuditLog`; lệnh `php artisan mayhen:prune-palmistry-data` xóa sạch file quá hạn trên disk `palmistry_private`.

### B. Kiểm tra tích hợp trực tiếp trên môi trường local
- **Kiểm tra 9router thật (`testProviderConnection`)**: `ok: true`, `base_url: http://localhost:20128/v1`, `ag/gemini-4-hydrogen-medium: available`, `cx/gpt-6-luna: available` (131 models trên router).
- **Kiểm tra cú pháp ES Modules (`node --check`)**: 4/4 tệp JS (`palmistry.js`, `palmistry-atlas-2d.js`, `palmistry-3d.js`, `admin/.../palmistry.js`) exit code `0`.
- **Kiểm tra Laravel Pint (`vendor/bin/pint --dirty --format agent`)**: Clean.
- **Kiểm tra HTTP & độ trễ thực đo trên `http://127.0.0.1:8000`**:
  - `GET /xem-chi-tay`: HTTP 200 · Cold `105 ms` · Warm `36 ms` (158 KB HTML).
  - `GET /xem-chi-tay/duong-sinh-dao`: HTTP 200 · `43 ms`.
  - Tất cả 6 tệp CSS/JS và `GET /api/palmistry/entitlement`: HTTP 200.
- **Lưu ý trung thực về kiểm tra trình duyệt trực quan**: Phiên Chrome trên máy hiện chưa bật remote debugging (`chrome://inspect/#remote-debugging`), do đó chưa chụp ảnh trực quan tự động trên Chrome. Cần mở trực tiếp `http://127.0.0.1:8000/xem-chi-tay` và `/admin/palmistry` trên trình duyệt thật để nghiệm thu hiển thị và tương tác 2D/3D lần cuối.

---

## 2. Quy Trình Triển Khai Production (Deployment Checklist)

1. Kiểm tra `.env` trên production:
   - `NINEROUTER_ENABLED=true`
   - `NINEROUTER_BASE_URL=...` (trỏ tới cổng 9router nội bộ)
   - `NINEROUTER_API_KEY=...`
2. Bảo đảm thư mục lưu trữ riêng tư có quyền ghi (ngoài `public/`): `storage/app/palmistry-private`.
3. Chạy migration và seeder tri thức mặc định (idempotent, an toàn cho dữ liệu hiện có):
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=PalmistryKnowledgeSeeder --force
   ```
4. Tạo lại Sitemap tĩnh công khai và dọn cache route/view:
   ```bash
   php artisan optimize:clear
   php artisan tinker --execute "app(App\Services\SitemapGeneratorService::class)->generateAndWriteAll();"
   ```
5. Kiểm tra cron scheduler đang chạy `php artisan schedule:run` mỗi phút để lệnh `mayhen:prune-palmistry-data` tự chạy lúc `04:00` hằng ngày.
6. Đăng nhập `/admin/palmistry` -> bấm **"Kiểm tra 9router"** và **"Kiểm định Schema"** xác nhận `ok: true`. Nếu hosting có Queue Worker ổn định, có thể chuyển `execution_mode` từ `sync` sang `queue` trong tab **Gói, Hạn Mức & Bảo Mật**.

---

## 3. Kế Hoạch Rollback An Toàn

- **Ngắt khẩn cấp không cần deploy (0 giây)**: Vào `/admin/palmistry?tab=settings` -> bật **Kill-Switch khẩn cấp** (`global_kill_switch = true`). Toàn bộ yêu cầu phân tích mới lập tức tạm dừng an toàn, trang SEO công khai và lịch sử cũ vẫn giữ nguyên.
- **Rollback Prompt hoặc Model Alias**: Vào tab **Phiên Bản Prompt** bấm **Kích hoạt / Rollback** bản `v1`; hoặc tab **Mô Hình AI & Logs** nhập lại alias ổn định (`ag/gemini-4-hydrogen-medium` / `cx/gpt-6-luna`).
- **Rollback mã nguồn / DB (nếu cần)**: Toàn bộ 19 bảng đều có tiền tố `palmistry_*` độc lập, không chỉnh sửa cấu trúc bất kỳ bảng hiện có nào của hệ thống (`users`, `orders`, `invitations`...), nên không gây rủi ro phụ thuộc chéo.

---

## 4. Các Giới Hạn Thực Tế Đã Được Ghi Nhận Trung Thực

1. **Mô hình 3D mô phỏng từ 1 ảnh 2D**: Không phải bản quét 3D vật lý (LiDAR/photogrammetry). Độ cong, tỷ lệ ngón và độ sâu nếp da được tham số hóa từ thông số 2D của ảnh chụp đơn lẻ.
2. **Thị giác máy tính trên PHP GD (Hosting-friendly)**: Kiểm định độ nét/ánh sáng/tương phản và đối chiếu mật độ biên CV được triển khai bằng PHP GD thuần để chạy được trên mọi hosting PHP 8.5 / cPanel mà không cần GPU/Python/OpenCV server. Độ chính xác phân đoạn hình học phụ thuộc chất lượng ánh sáng ảnh và phản hồi AI 1 (`ag/gemini-4-hydrogen-medium`).
3. **Chống ảnh giả mạo (Anti-spoofing) trên ảnh tĩnh**: Từ một bức ảnh tĩnh duy nhất không thể khẳng định 100% ảnh chụp thật so với ảnh AI sinh cao cấp hay ảnh chụp lại từ màn hình; hệ thống sử dụng kết hợp kiểm tra metadata, CV và đánh giá `authenticity_assessment` của AI 1 ở mức thận trọng.
4. **Học thuật & Văn hóa**: Thuật xem chỉ tay là di sản văn hóa biểu tượng; báo cáo không có giá trị dự báo tương lai, tuổi thọ, y khoa, tài chính hay quyết định hôn nhân.
