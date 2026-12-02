# Mây Hẹn – The Art of Palmistry ("Dấu Ấn Bàn Tay"): Kiến Trúc, State Machine, Database & API

## 1. Tổng Quan Hệ Thống & Ranh Giới Phân Hệ

Chức năng **Xem Chỉ Tay Online & Bói Chỉ Tay Qua Ảnh Bằng AI** được xây dựng dưới URL công khai `/xem-chi-tay` và khu quản trị `/admin/palmistry`, hoàn toàn độc lập về dữ liệu riêng tư nhưng tái sử dụng trọn vẹn hệ thống xác thực (`auth`), gói dịch vụ (`User` + `PlanAccessService`), cổng AI (`9router` tại `http://localhost:20128/v1`), SEO Sitemap và Admin Shell của `mayhen.vn`.

### Sơ đồ phân tầng (Backend Services)
- `PalmistrySettingsService`: Quản trị cấu hình động (`palmistry_settings`), cấu hình 2 model AI độc lập (`palmistry_model_configs`), phiên bản prompt (`palmistry_prompt_versions`), kèm Audit Log.
- `PalmistryAccessService`: Đọc trạng thái gói thực tế (`free`, `premium`, `plus`, `pro`; Admin mặc định `pro`), tôn trọng `plan_expires_at` và `current_plan_slug === 'free'`.
- `PalmistryQuotaService`: Kiểm tra hạn mức + cooldown theo múi giờ `Asia/Ho_Chi_Minh`, giữ chỗ atomic (`lockForUpdate`), chuyển trạng thái `RESERVED -> CONSUMED | RELEASED`, bảo toàn hạn mức khi xóa lịch sử và không xóa cooldown khi qua nửa đêm.
- `PalmistryUploadSecurityService`: Kiểm định ảnh đơn lẻ (<= 10MB, >= 720px, <= 25MP, chỉ JPEG/PNG/WebP tĩnh), từ chối polyglot/SVG/HTML/PHP/animated WebP/GIF, re-encode bằng GD xóa 100% EXIF/GPS, sinh `sha256_hash`, `canonical_pixel_hash`, `perceptual_dhash`, lưu vào disk riêng tư `palmistry_private`.
- `PalmistryImageQualityService`: Đo trên vùng lòng bàn tay trung tâm (Central Palm ROI) bằng GD thuần: Variance of Laplacian (độ nét), Tenengrad (cạnh/nếp chỉ), độ sáng trung bình, tỷ lệ clipping tối/sáng, RMS contrast và mật độ biên hỗ trợ đối chiếu CV.
- `PalmistryAiGatewayService`: Kết nối trực tiếp tới 9router bằng đúng alias được cấu hình (không fallback sang model khác), hỗ trợ multimodal `image_url` cho AI 1 và text-only JSON cho AI 2, circuit breaker riêng, quét duplicate JSON keys, log đầy đủ vào `palmistry_ai_logs`.
- `PalmistryVisionValidatorService`: Xác thực chặt chẽ JSON đầu ra của AI 1 theo `palm-vision-v1.schema.json`, kiểm tra mâu thuẫn (`PASS` nhưng `hand_count !== 1`, `palm_visible !== true`, `feature` không đủ tọa độ hoặc thiếu đường chính) và đối chiếu mật độ biên CV trên từng polyline.
- `PalmistryCanonicalDataService`: Khóa bất biến `Canonical Palm Data`, sinh `canonical_hash` SHA-256, `overlay_json` cho bản đồ 2D, và `mesh_config` cho tượng 3D.
- `PalmistryRuleEngineService`: Ánh xạ deterministic từ `Canonical Palm Data` sang danh sách `approved_rules` lấy từ `palmistry_rules` + `palmistry_sources`.
- `PalmistryFinalSecurityGateService`: Cổng kiểm duyệt đầu ra 15 lớp trước khi phát hành báo cáo (JSON strict + duplicate keys, Unicode NFKC/BiDi/zero-width, cấm URL/HTML/script/Markdown, xác thực `feature_id` & `rule_id`, chặn nội dung mê tín/y tế/tuổi thọ/ngoại tình/ly hôn/làm giàu chắc chắn).
- `PalmistryPipelineService`: Điều phối máy trạng thái từ đầu đến cuối, hỗ trợ deduplication tái sử dụng snapshot bất biến cùng user (0 AI call, 0 quota), hỗ trợ cả chế độ `sync` (cPanel không có Queue Worker) và `queue` (`ProcessPalmistryAnalysisJob`).

---

## 2. Máy Trạng Thái (State Machine)

| Trạng thái | Ý nghĩa | Quyền chuyển tiếp |
| --- | --- | --- |
| `UPLOADED` | Đã tiếp nhận ảnh vào `quarantine/` và giữ chỗ quota `RESERVED` | `IMAGE_VALIDATING`, `REJECTED`, `FAILED` |
| `IMAGE_VALIDATING` | Đang chạy kiểm tra chất lượng ảnh CV (độ nét, sáng, tương phản) | `VISION_QUEUED`, `REJECTED`, `FAILED` |
| `VISION_QUEUED` | Đã đạt chất lượng ảnh, chuẩn bị gọi AI 1 | `VISION_PROCESSING`, `FAILED` |
| `VISION_PROCESSING` | Đang gọi AI 1 (`ag/gemini-4-hydrogen-medium`) | `VISION_VALIDATED`, `REJECTED`, `FAILED` |
| `VISION_VALIDATED` | Đã khóa Canonical Palm Data + đối khớp Rule Engine | `INTERPRETATION_QUEUED`, `FAILED` |
| `INTERPRETATION_QUEUED` | Chuẩn bị gọi AI 2 (`cx/gpt-6-luna`) | `INTERPRETATION_PROCESSING`, `FAILED` |
| `INTERPRETATION_PROCESSING` | Đang sinh báo cáo diễn giải từ Canonical + Rules | `FINAL_VALIDATING`, `FAILED` |
| `FINAL_VALIDATING` | Chạy cổng kiểm duyệt 15 lớp (Final Content Security Gate) | `COMPLETED`, `FAILED` |
| `COMPLETED` | Báo cáo hợp lệ, ảnh chuyển `accepted/`, quota thành `CONSUMED` | (Terminal) |
| `REJECTED` | Từ chối do ảnh lỗi chất lượng / không phải bàn tay / lạm dụng — quota `RELEASED` | (Terminal) |
| `FAILED` | Lỗi AI / timeout / vi phạm Final Gate — quota `RELEASED` | Retry qua `POST /api/palmistry/analyses/{uuid}/retry` |

---

## 3. Lược Đồ Cơ Sở Dữ Liệu (19 Bảng Chuẩn Hóa)

Migration: `database/migrations/2026_12_02_190000_create_palmistry_tables.php`
Seeder: `database/seeders/PalmistryKnowledgeSeeder.php`

1. `palmistry_sources` — Source Registry (tác giả, tác phẩm, ấn bản, giấy phép, giới hạn).
2. `palmistry_rules` — Luật diễn giải truyền thống liên kết `source_id`.
3. `palmistry_model_configs` — Cấu hình version hóa cho 2 vai trò `vision` & `interpretation`.
4. `palmistry_prompt_versions` — Quản lý phiên bản Prompt (`DRAFT`, `ACTIVE`, `ARCHIVED`).
5. `palmistry_settings` — Cấu hình gói, hạn mức, cooldown, ngưỡng chất lượng, retention, kill-switch, execution_mode.
6. `palmistry_requests` — Bảng trung tâm phiên phân tích (`uuid`, `idempotency_key`, `status`, `plan_snapshot`, `reused_from_request_id`, `error_code`).
7. `palmistry_images` — Siêu dữ liệu file trên disk `palmistry_private` (`storage_zone`, `sanitized_path`, `thumbnail_path`, `sha256_hash`, `canonical_pixel_hash`, `perceptual_dhash`, `expires_at`).
8. `palmistry_quality_checks` — Chỉ số CV thực đo (Laplacian, Tenengrad, luminance, clipping, contrast, pass/reject reasons).
9. `palmistry_vision_results` — Kết quả kiểm duyệt & JSON thô đã qua schema validation từ AI 1.
10. `palmistry_canonical_data` — Dữ liệu bàn tay bất biến (`canonical_hash`, `canonical_json`, `overlay_json`, `mesh_config_json`, `approved_rules_json`).
11. `palmistry_features` — Từng đường/vùng phát hiện được (`feature_id`, `feature_type`, `visibility_status`, `confidence`, `polyline_json`, `cv_support_score`).
12. `palmistry_reports` — Báo cáo JSON đã vượt qua Final Security Gate (`report_hash`, `report_version`, `report_json`, `is_published`).
13. `palmistry_report_assets` — Lưu vết snapshot/export báo cáo.
14. `palmistry_quota_reservations` — Giữ chỗ hạn mức atomic (`RESERVED`, `CONSUMED`, `RELEASED`).
15. `palmistry_usage_ledger` — Sổ cái sử dụng bất biến (không xóa khi người dùng xóa lịch sử; khóa unique theo `user_id + period_type + period_key`).
16. `palmistry_attempt_logs` — Chống spam retry/upload theo giờ.
17. `palmistry_ai_logs` — Log gọi AI 1 & AI 2 (model, latency, HTTP status, token, chi phí ước tính).
18. `palmistry_abuse_flags` — Hàng đợi kiểm duyệt ảnh vi phạm / nghi ngờ prompt injection.
19. `palmistry_audit_logs` — Nhật ký mọi thao tác quản trị trên Admin Palmistry.

---

## 4. Hợp Đồng API & Mã Lỗi Chuẩn

Tất cả API riêng tư nằm dưới `/api/palmistry/*` (bảo vệ bằng `auth` + `PalmistryPolicy`, ngoại trừ `GET /api/palmistry/entitlement` trả trạng thái khách cho giao diện công khai):

- `GET /api/palmistry/entitlement`: Trả gói hiện tại, hạn mức còn lại, `cooldown_remaining_seconds`, quyền phân tích & xuất báo cáo.
- `POST /api/palmistry/analyses`: Nhận duy nhất 1 file `image` (`multipart/form-data`), tùy chọn `idempotency_key`. Cấm tuyệt đối `custom_prompt`, `system_prompt`, `model_name`, `provider`, `temperature`, `image_url`.
- `GET /api/palmistry/analyses/{uuid}/status`: Trả trạng thái thật từ DB (không giả phần trăm).
- `GET /api/palmistry/analyses/{uuid}/report`: Trả báo cáo đầy đủ (chỉ chủ sở hữu hoặc Admin).
- `POST /api/palmistry/analyses/{uuid}/retry`: Thử lại phiên ở trạng thái `FAILED`.
- `GET /api/palmistry/history`: Danh sách lịch sử đã hoàn thành của người dùng (kèm tổng quan, không lộ báo cáo người khác).
- `DELETE /api/palmistry/analyses/{uuid}`: Xóa ảnh vật lý và ẩn/xóa lịch sử của người dùng **nhưng không hoàn lại lượt đã tiêu thụ**.
- `GET /api/palmistry/analyses/{uuid}/image/{variant}` (`sanitized` | `thumbnail`): Stream file riêng tư với `Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`, `X-Robots-Tag: noindex, nofollow`.

### Mã lỗi chính (`App\Enums\PalmistryErrorCode`)
`AUTH_REQUIRED`, `PLAN_REQUIRED`, `PLAN_EXPIRED`, `QUOTA_EXCEEDED`, `COOLDOWN_ACTIVE`, `RATE_LIMITED`, `SERVICE_PAUSED`, `INVALID_FILE_TYPE`, `FILE_TOO_LARGE`, `LOW_RESOLUTION`, `IMAGE_TOO_BLURRY`, `IMAGE_TOO_DARK`, `IMAGE_OVEREXPOSED`, `NOT_A_PALM`, `MULTIPLE_HANDS`, `SYNTHETIC_OR_DRAWING`, `INAPPROPRIATE_CONTENT`, `SUSPICIOUS_INSTRUCTIONS`, `AI_UNAVAILABLE`, `AI_TIMEOUT`, `AI_INVALID_RESPONSE`, `REPORT_VALIDATION_FAILED`.

---

## 5. Lưu Trữ Riêng Tư & Tự Động Dọn Dẹp (Retention)

- Disk cấu hình: `palmistry_private` -> `storage/app/palmistry-private` (`serve: false`, `visibility: private`, không nằm trong `public/`).
- Phân vùng thư mục: `quarantine/`, `accepted/`, `rejected/`, `thumbnails/`.
- Thời hạn mặc định (cấu hình được trong Admin):
  - `quarantine`: 24 giờ
  - `rejected`: 7 ngày
  - `accepted`: 90 ngày
- Lệnh dọn dẹp: `php artisan mayhen:prune-palmistry-data` (lập lịch chạy hằng ngày lúc 04:00 trong `routes/console.php`, đồng thời có nút chạy tay trong `/admin/palmistry?tab=settings`).
