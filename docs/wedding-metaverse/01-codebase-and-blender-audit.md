# 01. BÁO CÁO PHÂN TÍCH DỰ ÁN HIỆN TẠI & TÀI NGUYÊN BLENDER (DELIVERABLES #1 & #2)

> Mọi thông số gắn nhãn `[VERIFIED]` trong tài liệu này được kiểm chứng trực tiếp từ mã nguồn `D:/Project/Laravel/mayhen.vn`, lệnh `php artisan config:show`, `composer.lock`, `package.json`, tệp nhị phân `.glb` (glTF 2.0 JSON chunk) và tệp `.blend` qua **Blender 5.2.3 CLI**. Không có bất kỳ tệp nào bị giả định chưa đọc.

---

## PHẦN A — BÁO CÁO PHÂN TÍCH DỰ ÁN LARAVEL HIỆN TẠI (DELIVERABLE #1)

### A.1. Hạ tầng Runtime, Thư viện & Cấu hình Hệ thống `[VERIFIED]`

| Hạng mục | Thực trạng đã xác minh | Nguồn xác minh |
| :--- | :--- | :--- |
| **PHP Runtime** | `PHP 8.5.10 (cli, ZTS)` (yêu cầu `^8.3`). Extensions: `curl`, `gd`, `mysqli`, `openssl`, `PDO`, `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`. **Thiếu `phpredis`**. | `php -v`, `php -m`, `composer.json` |
| **Laravel Framework** | **`v13.35.0`** (`laravel/tinker 3.0.2`, `pestphp/pest 5.3.1`, `laravel/pint 1.32.1`, `laravel/boost 2.10.3`). | `composer.lock`, `php artisan --version` |
| **Node.js & Build** | `Node v24.19.0`, `Vite 8.0.0`, `playwright-core 1.65.1`, `pixi.js 8.23.0`, `mediabunny 1.66.5`. **Không có `three`, `babylonjs`, `socket.io`, `laravel-echo`**. | `node -v`, `package.json` |
| **Database** | Active runtime: **`mysql`** (utf8mb4 strict), `Schema::defaultStringLength(191)`. Gồm **115 migrations**, **146 bảng đang hoạt động** (147 tạo, 1 đã drop là `slideshow_video_renders`), **139 Models**, **248 Services**. | `config/database.php`, `database/migrations/` |
| **Cache & Session** | Active runtime: `CACHE_STORE=file`, `SESSION_DRIVER=file` (lifetime 120 phút, `http_only: true`, `same_site: lax`, JSON serialization). | `php artisan config:show`, `config/cache.php`, `config/session.php` |
| **Queue & Scheduler** | Active runtime: `QUEUE_CONNECTION=database`. Cron trong `routes/console.php` chạy `queue:work --stop-when-empty --tries=3 --timeout=25` mỗi phút (mô hình shared hosting/cPanel, chưa có Supervisor/Horizon). Hiện chỉ có 2 Job (`ProcessPalmistryAnalysisJob`, `PurgeExpiredInvitationJob`). | `config/queue.php`, `routes/console.php` |
| **Storage / CDN** | `CloudflareR2StorageService` tự triển khai cURL AWS SigV4 (do **không cài** `league/flysystem-aws-s3-v3`), public URL `https://media.mayhen.vn`, tự fallback sang local disk `public` (`storage/app/public`). **Chỉ cho phép ảnh/audio/pdf — chưa cho phép upload video**. | `app/Services/CloudflareR2StorageService.php`, `config/filesystems.php` |
| **Realtime / Broadcast** | **HOÀN TOÀN VẮNG MẶT**: Không có `config/broadcasting.php`, `routes/api.php`, `routes/channels.php`, `app/Events/`, `laravel/reverb`, `pusher`, `predis`, `phpredis`, `laravel/sanctum`, SSE hay WebSocket. Tất cả màn hình "live" hiện dùng HTTP JSON polling 8–10 giây (`throttle:120,1`). | `bootstrap/app.php`, `composer.lock`, toàn bộ `app/` |
| **Auth & Routing** | Guard duy nhất: `web` (session cookie + CSRF). Toàn bộ ~45 endpoint `/api/*` nằm trong `routes/web.php` (kế thừa CSRF), chỉ miễn CSRF cho 2 webhook SePay (`api/payments/sepay/webhook`, `api/webhook/payment`). Có 9 named rate limiters trong `AppServiceProvider`. | `bootstrap/app.php`, `routes/web.php`, `config/auth.php` |
| **Audit Logging** | `AuditLogger` (`325` lệnh gọi trong `app/`) ghi vào file phẳng JSONL `storage/logs/admin_audit.jsonl` (tự lọc mật khẩu/secret/token). **Chưa có bảng DB `audit_logs` chung** (chỉ có `palmistry_audit_logs` và `user_activity_logs`). | `app/Services/AuditLogger.php` |
| **Frontend Convention** | Toàn bộ trang Client dùng HTML/CSS/ES Modules thuần (`public/assets/client/`), load qua `asset_v()`, BEM nghiêm ngặt (`mayhen_account_*`, `mayhen_inv_*`, `mayhen_seat_*`, `mayhen_guest_*`). Ngoại lệ build duy nhất: `vite.export.config.js` biên dịch sẵn PixiJS+Mediabunny thành static ESM tại `public/assets/client/js/export/`. | `AGENTS.md`, `vite.export.config.js`, `app/helpers.php` |

---

### A.2. Kiểm toán Chi tiết các Module Có thể Tái sử dụng `[VERIFIED]`

#### 1. Xác thực Quyền sở hữu & Gói PRO (`PlanAccessService`)
- **Phân tầng thực tế trong `app/Services/PlanAccessService.php` (`TIER_RANK`)**:
  - `free` (rank 0): 1 thiệp, 90 ngày, khách vãng lai (`guest@mayhen.vn`).
  - `premium` (rank 1): 3 thiệp, 90 ngày, **mặc định miễn phí cho mọi tài khoản đã đăng ký** (`User::creating` gán `current_plan_slug = 'premium'`).
  - `plus` (rank 2): 10 thiệp/chu kỳ, 180 ngày, trả phí.
  - `pro` (rank 3): 30 thiệp/chu kỳ, 365 ngày, trả phí — **điều kiện bắt buộc để tạo Mayhen Wedding Metaverse**.
- **Luồng kiểm tra PRO chuẩn xác cần tái sử dụng**:
  - Tài khoản Admin/Manager (`$user->isAdmin()`) mặc định trả về `'pro'`.
  - Gọi `PlanAccessService::hasPlanAtLeast($user, 'pro', $invitation)` — phương thức này kiểm tra **cả 2 tầng**:
    1. `getAccountActivePlanSlug($user)`: đối chiếu `users.current_plan_slug` + `users.plan_expires_at->isFuture()` VÀ cross-check `orders` (`status='paid'`, `plan.slug='pro'`, còn hạn).
    2. `getEffectivePlanSlug($user, $invitation)`: kiểm tra thêm `invitations.plan_slug` & đơn hàng gắn trực tiếp với `$invitation` (kèm `EntitlementStateMachineService::getSubscriptionState($invitation)` không phải `refunded`/`expired`).
- **3 Lệch pha (Divergences) đã phát hiện trong codebase cần lưu ý/vá trước Giai đoạn 3**:
  1. `OrderRefundService::downgradeOrderServices()` thu hồi `invitation` nhưng **chưa hạ `users.current_plan_slug` / `plan_expires_at`** khi hoàn tiền đơn gói PRO cấp tài khoản (`invitation_id = null`). → *Rủi ro:* khách hoàn tiền PRO vẫn có thể bấm tạo Metaverse cho tới khi `plan_expires_at` hết hạn nếu không đồng bộ lại ngay khi refund!
  2. `WeddingStorageService::getQuotaLimitBytes()` đọc thẳng `orders` bỏ qua `PlanAccessService` (và bỏ qua Admin override).
  3. `EntitlementStateMachineService::getActivePlan()` chỉ kiểm tra đơn gắn `invitation_id`, bỏ qua gói PRO cấp tài khoản.
  → **Kết luận:** Metaverse **bắt buộc** dùng duy nhất `PlanAccessService::hasPlanAtLeast($user, 'pro', $invitation)` (sau khi vá bug refund ở `OrderRefundService`) và bổ sung Policy `MetaverseEventPolicy` / Middleware `EnsureMetaverseProAccess`.

#### 2. Cổng Thanh toán SePay & VietQR (`SepayGatewayService` + `OrderSettlementService`)
- **Tái sử dụng 100% cho thanh toán quyền MC trả phí và Quà ảo cao cấp**:
  - `Order` đã có `order_code` (`MH` + 10 ký tự), `checkout_token` 256-bit (`hash_equals`), `provider_transaction_id` **unique index** (chống replay).
  - `SepayGatewayService::verifyWebhookRequest()` xác thực `Authorization: Apikey` / `X-SePay-Api-Key` / legacy HMAC SHA-256 (`±300s`), fail-closed HTTP `503` nếu thiếu secret, lọc chặt `transferType === 'in'`, khớp đúng `accountNumber`/`subAccount`, khớp chính xác số tiền VND.
  - `OrderSettlementService` xử lý giao dịch trong `DB::transaction()` + `Order::lockForUpdate()`, trả `409` khi trùng `provider_transaction_id`, `400` khi lệch tiền, `200` idempotent khi đơn đã thanh toán, đồng thời ghi log kép (`payment_webhook_logs` + `storage/logs/payment_webhooks.jsonl`).
  - *Lưu ý:* `orders.plan_id` hiện có khóa ngoại bắt buộc tới `plans`. Khi bán gói **Thuê MC** hoặc **Gói Quà Metaverse**, cần hoặc tạo sản phẩm tương ứng / thêm cột nullable `order_type` (`plan|metaverse_mc|metaverse_gift`) + `metaverse_booking_id` (hoặc bảng `metaverse_orders` tái dùng chung `SepayGatewayService` với tiền tố mã đơn riêng như `MC...` — xem Tài liệu `04` & `06`).
  - `VietQrService` sinh mã VietQR NAPAS 247 nội bộ (SVG/base64, 0 gọi API ngoài) cho mừng cưới trực tiếp tới tài khoản cô dâu chú rể — tách biệt tuyệt đối với QR thanh toán nền tảng (đúng skill `mayhen-payments`).

#### 3. Dữ liệu Thiệp cưới (`weddings` + `invitations` + `wedding_events` + `wedding_wishes`)
- **Trường có sẵn để Auto-Hydrate khi tạo đám cưới online**:
  - `weddings`: `groom_name`, `bride_name`, `groom_parents`, `bride_parents`, `wedding_date`, `venue_name`, `venue_address`, `story`, `cover_photo_url`, `music_url`, `bank_name`, `bank_account_number`, `bank_account_name`, `extra_data` (chứa hơn 50 khóa JSON gồm ảnh cô dâu/chú rể, `gallery` tới 20 ảnh, `timeline`, `party_time`, `ceremony_time`, `groom_father/mother`, `bride_father/mother`, `dresscode_colors`, `bank_accounts`, `qr_groom_image`, `qr_bride_image`).
  - `invitations`: `slug`, `title`, `custom_config` (nhạc nền, thư viện ảnh `gallery`, bảng màu, mật khẩu/PIN, `rsvp_deadline`).
  - `wedding_events`: lịch trình nhiều buổi lễ (`ceremony_bride`, `ceremony_groom`, `banquet`, `after_party`).
  - `wedding_wishes` & `guest_photos`: lời chúc, chữ ký ảnh, ảnh khách đăng.
  - `WeddingSlideshowService::extractInvitationPhotos()` đã có sẵn hàm gom tới 24 ảnh cưới chất lượng từ thiệp.
  - `WeddingMusicService`: 8 bản nhạc chuẩn local + kho nhạc MP3 + upload nhạc riêng tối đa 15 MB.
- **Khoảng trống dữ liệu**:
  - **Video cưới:** `weddings` và `invitations` **chưa có cột video** (chỉ `wedding_keepsakes.video_url` lưu link YouTube/Vimeo embed). `CloudflareR2StorageService` chưa hỗ trợ định dạng `.mp4/.webm`. → Cần bổ sung cấu hình nguồn video cưới (URL R2/HLS hoặc link embed) trong cấu hình Metaverse (không ép sửa bảng `weddings`).

#### 4. Khách mời, RSVP & Bàn tiệc (`guests`, `guest_responses`, `wedding_tables`)
- **Đã có sẵn và chạy production**:
  - `wedding_tables`: `id`, `wedding_id`, `event_id`, `name`, `shape` (`round|long|square`), `capacity` (mặc định 10), `pos_x`, `pos_y` (tọa độ 2D px), `zone`, `notes`, `display_order`.
  - `guests`: `id`, `wedding_id`, `name`, `salutation`, `group_name`, `table_id` (FK `wedding_tables`), `table_name` (đồng bộ 2 chiều qua `booted()`), `guest_token` (32 ký tự unique), `revoked_tokens`, `phone`, `expected_attendees`, `max_attendees`, `event_ids`, `checked_in_at`, `checked_in_attendees`.
  - Services tái sử dụng: `SeatingPlannerController`, `SeatingCapacityGuardianService`, `GuestTableFinderService` (`POST /thiep/{slug}/tra-cuu-ban-tiec`), `TableCapacityWaveService`, `RsvpLedgerService`, `WeddingGuestMetricsService`.
  - *(Lưu ý: Không nhầm lẫn với `wedding_projects.floorplan_json` — đây là công cụ lập kế hoạch riêng tách biệt khỏi `wedding_tables` và `guests`.)*
- **Khoảng trống cần mở rộng phi phá hủy (Non-Destructive)**:
  1. `guests` **chưa có cột `is_vip` hay `family_side`** (`groom|bride`) — hiện chỉ dùng chuỗi tự do `group_name LIKE '%VIP%'` hoặc `'%Nhà Trai%'`.
  2. `guests` mới xếp ở **cấp bàn (`table_id`)**, chưa có **cấp ghế (`seat_index 1..10`)** để 10 khách trong 1 bàn không ngồi đè nhau trong 3D.
  3. `wedding_tables` chỉ có tọa độ 2D (`pos_x`, `pos_y`), **chưa có ánh xạ sang 16 slot 3D** (`Banquet_Table_01..16`), góc xoay, loại bàn chuẩn (`vip|family|bride|groom|standard`), quyền truy cập.

#### 5. Điểm tích hợp UI Nút "Tạo đám cưới online"
- **Vị trí chính #1:** `resources/views/client/pages/account/invitations.blade.php` — bên trong thẻ `.mayhen_account_invitation_card`, đặt 1 thanh CTA nổi bật riêng (hoặc nút vào Studio Metaverse) giữa `.mayhen_inv_primary_row` và lưới 3×2 `.mayhen_inv_quick_grid` (giữ nguyên đối xứng 6 nút sẵn có: `Khách Mời`, `Slide 16:9`, `Xếp Bàn`, `Lưu Bút`, `Sổ Mừng`, `Cài Đặt`), học theo đúng kiến trúc module liền kề `WeddingSlideshowController`.
- **Vị trí chính #2:** `resources/views/client/pages/account/dashboard.blade.php` — thêm 1 ô `.mayhen_account_tool_tile` trong `.mayhen_account_overview_tools`.
- **Điểm vào phía Khách mời:** Trên thiệp công khai `/thiep/{slug}` (hoặc `/khach-moi/{guestToken}`), chỉ hiển thị banner/nút **"Tham dự Đám cưới 3D Online"** khi thiệp đã kích hoạt sự kiện Metaverse (`SCHEDULED` / `ACTIVE` / `ENDING`), đính kèm sẵn `?token={guest_token}` nếu khách mở từ link cá nhân.

#### 6. Lỗi tồn đọng nhỏ phát hiện thêm trong codebase
- `routes/web.php` dòng 615–616 bị trùng URI/route name bởi dòng 837–838 (`/tai-khoan/thiep/{id}/da-ngon-ngu`).
- `routes/admin.php` dòng 580–590 bị nhân đôi nguyên văn ở dòng 591–601 (`inbox/mail`).
- `SecurityIpFirewall` middleware đã viết nhưng chưa đăng ký trong `bootstrap/app.php`.
- `SeatingPlannerController` chưa lọc theo cột `wedding_tables.event_id` dù cột đã tồn tại.

---

## PHẦN B — BÁO CÁO PHÂN TÍCH TÀI NGUYÊN BLENDER & WEBGL2 (DELIVERABLE #2)

### B.1. Kiểm kê Tài nguyên Thực tế `[VERIFIED]`

| Hạng mục | Đường dẫn | Kích thước / Số lượng thực tế | Ghi chú xác minh |
| :--- | :--- | :--- | :--- |
| **File Blender Master** | `Blender/venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.blend` | **10.87 MB** (`11,399,111 B`) — Blender 5.2.3, `METRIC 1.0m`, `24 fps`, `1,001` objects (`949 MESH`, `28 ARMATURE`, `17 LIGHT`, `7 CAMERA`), `291` materials, `620` meshes. | Xác minh trực tiếp qua Blender 5.2.3 CLI `--background`. Có sẵn các collection rỗng `COLLIDERS`, `NAVIGATION`, `INTERACTION_ZONES` chờ dựng. |
| **File GLB Xuất Web** | `public/assets/virtual-venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.glb` | **22.44 MB** (`23,525,236 B`): JSON `2.18 MB` + BIN `20.26 MB`. `2,860` nodes, `620` unique meshes, `774` primitives, `276` materials, `298` textures, `71` WebP images (`4.17 MB`), **`28` skins (67 joints/skin)**, **`28` animations**, `7` cameras, `0` lights. | Xác minh trực tiếp từ glTF 2.0 binary header. *(Cảnh báo: `context.gemini.md` và `docs/virtual-wedding-3d/` ghi số cũ `17.74 MB` / `5.90 MB` — đã lỗi thời!)* |
| **Tệp Scripts dựng cảnh** | `Blender/scripts/` (9 file `.py`/`.mjs`) | `build_w03_venue.py` (1,245 dòng), `wedding_assets_builder.py` (1,828 dòng), `city_environment_builder.py` (712 dòng), `human_character_builder.py` (542 dòng), `generate_pbr_textures.py`, `generate_signage_textures.mjs`, `verify_webgl2_v2.mjs`, v.v. | Toàn bộ cảnh được dựng có tính lặp lại (deterministic procedural Python `bmesh` + Playwright 2K typography). |
| **Kho Texture gốc** | `Blender/venues/royal-crimson-marquee/v1/textures/` | **45 PNG** (~40.7 MB): 42 PNG đang dùng (25 PBR albedo/normal/emissive + 10 biển bảng tiếng Việt 2K + 7 ảnh cưới) + 3 PNG cũ không còn dùng. | Đã xác minh đối chiếu `build_w03_venue.py`. |
| **Kho Nhân vật RPM** | `Blender/characters/rpm/` (21 file) | **11 avatar GLB** (`rpm_char_1..3`, `rpm_avatar_a..f`, `michelle`, `soldier`), **8 mocap animation GLB** (`anim_f/m_idle/walk/talk1/talk2`, 70–392 KB, 53–63 channels — **chưa sử dụng!**), và **2 file Git-LFS stub hỏng** (`anim_sitting.fbx`, `anim_sitting_talking.fbx` chỉ `132 B`). | Xác minh trực tiếp từng GLB header: `rpm_avatar_a..f` và `rpm_char_1..3` dùng chung bộ xương Wolf3D 67 xương + có **8–18 morph targets khuôn mặt** (dùng được cho lip-sync & biểu cảm!). |
| **Collider & Viewer hiện tại** | `public/assets/virtual-venues/royal-crimson-marquee/v1/` | `venue_colliders.json` (`7.8 KB`: 18 AABB, 34 circle, 3 elevation, 6 zones), `mayhen-webgl-glb-viewer.js` (`117 KB`, 2,578 dòng Pure WebGL2), `walkthrough-demo.html` (`47 KB`), `media/` (`wedding-bgm.mp3` + 7 ảnh WebP). | **0 dòng kết nối vào Laravel** (`routes/`, `app/`, `resources/`). |

---

### B.2. Hệ Tọa độ, Tỷ lệ & Bản đồ Vật thể Chính xác `[VERIFIED]`

- **Quy đổi trục (`export_yup=True`)**: `1.0 unit = 1.0 mét`
  - `X_webgl = +X_blender` (Trái `-X`, Phải `+X`)
  - `Y_webgl = +Z_blender` (Chiều cao thẳng đứng)
  - `Z_webgl = -Y_blender` (Cổng vào Quảng trường `+Z`, Sân khấu `-Z`)
- **Giới hạn Không gian**:
  - Thành phố 360°: `420m × 420m`, 21 nhà phố + 31 cao ốc (cao nhất `122m`), 24 cây, 20 đèn đường, 14 ô tô (gồm xe hoa Maybach).
  - Hàng rào Quảng trường: `X ∈ [-14.0, +14.0]`, `Z_gl ∈ [-14.8, +28.8]`.
  - **Vùng đi bộ hợp lệ (`venue_colliders.json`)**: `X ∈ [-13.30, +13.30]` (`26.6m`), `Z_gl ∈ [-11.35, +28.15]` (`39.5m`), `playerRadius = 0.34m`, tầm mắt đứng `1.62m`, ngồi `1.24m`.
- **Tọa độ Vật thể Nghiệp vụ Cốt lõi (Hệ WebGL `(X, Y, Z)`)**:
  - **Cổng Vòm Quảng trường**: `Z = +28.80m`, rộng thông thủy `6.70m` (`X ∈ [-3.35, +3.35]`).
  - **Tiền sảnh có mái che (Foyer)**: `Z ∈ [+13.50, +20.50]` (`18.4m × 7.0m`):
    - Quầy Lễ tân & Hòm Mừng cưới: `(-5.65, 0.43, +16.80)`, Hòm tiền `(-6.57, 1.09, +16.88)`, Sổ lưu bút `(-5.95, 0.91, +16.96)`.
    - Kiosk QR Check-in: `(-3.55, 1.19, +17.10)`.
    - Photobooth Song Hỷ & NT: Bục cao `0.12m` tại `(+5.55, 0.06, +16.10)` (rộng `5.2m × 2.2m`).
  - **Cổng Rồng Phượng Bạch Ngọc 3D**: `Z = +13.50m`, cửa vòm rộng `3.10m` (`X ∈ [-1.55, +1.55]`, cao `3.4m`).
  - **Đại Sảnh Tiệc & Lối đi (Ballroom)**: `X ∈ [-9.26, +9.26]`, `Z ∈ [-12.00, +13.50]`, trần `4.60–6.50m`, thảm đỏ gương rộng `2.20m × 33.60m` (`Y = 0.018m`).
  - **16 Bàn Tiệc Tròn (`Ø 1.50m`, `H = 0.758m`, 10 ghế Chiavari bán kính `1.04m`, collider `R = 1.36m`)**:
    - 4 cột `X ∈ {-6.65, -3.15, +3.15, +6.65}` (2 hành lang phục vụ tại `X = ±4.90m`, lối đi chính giữa rộng `6.30m`).
    - 4 hàng `Z_gl ∈ {+10.40, +6.50, +2.60, -1.30}` (khoảng cách hàng `3.90m`).
    - **Tổng sức chứa vật lý 1 Instance:** `16 bàn × 10 ghế = 160 ghế ngồi`. Hàng gần sân khấu nhất là `T13–T16` (`Z = -1.30m`, trong đó `T14, T15` là VIP mặt tiền).
  - **Cầu thang lên Sân khấu & Sân khấu Chính**:
    - Bậc 1 (`Stage_Aisle_Step`): `Y = +0.22m`, `X ∈ [-1.35, +1.35]`, `Z ∈ [-5.22, -4.65]` (cao bậc `22cm`).
    - Sàn Catwalk (`Stage_Catwalk_Runway`): `Y = +0.45m`, `X ∈ [-1.45, +1.45]`, `Z ∈ [-8.42, -5.20]` (chênh `23cm`).
    - Sân khấu Chính (`Stage_Main_Platform`): `Y = +0.65m`, `11.60m × 3.45m` (`X ∈ [-5.75, +5.75]`, `Z ∈ [-11.40, -8.40]`, chênh `20cm`).
    - *(Lưu ý kỹ thuật cho Animation/IK)*: Hiện mới có 3 mặt phẳng cao độ nhảy bậc (`0 → 0.22 → 0.45 → 0.65m`), chưa có lưới bậc thang chi tiết 15–17cm giữa Catwalk và Sân khấu hoặc hai bên cánh gà — cần bổ sung bậc chuyển tiếp/NavMesh link ở Giai đoạn 2 để Foot Placement IK bước từng bậc mượt mà.
  - **Hệ thống Màn hình LED 16:9 cho Livestream**:
    - **Đã có sẵn 2 màn hình LED 2 cánh (UV `0..1`, `Mat_LED_Screen`)**: `LED_Screen_Left_16x9_Surface` (`3.10m × 1.74m` tại `(-6.12, 2.65, -10.35)`, xoay `+15°`) và `LED_Screen_Right_16x9_Surface` (`3.10m × 1.74m` tại `(+6.12, 2.65, -10.35)`, xoay `-15°`).
    - **Vùng lắp Màn hình LED Trung tâm Khổng lồ (cho chế độ Livestream Chủ Thiệp)**: `X ∈ [-3.20, +3.20]`, `Z ≈ -11.55m`, `Y ∈ [1.15, 4.75]` → kích thước tới **`6.4m × 3.6m` (16:9)**, có thể thiết kế trượt hạ/nâng từ giàn truss trên cao bằng animation mượt khi bắt đầu livestream mà không làm biến mất đột ngột vòng hoa/vòm vàng!

---

### B.3. Kiểm toán Điểm nghẽn Nghiêm trọng (Bottlenecks & Bugs) `[VERIFIED]`

#### 1. Điểm nghẽn Dung lượng File GLB (`22.44 MB` — quá nặng cho 4G Mobile)
- **~14.9 MB (66% dung lượng toàn file)** chỉ để chứa 28 bản sao NPC nhân bản không dùng chung mesh (`7.21 MB` vertices + `4.46 MB` skin weights + `~1.8 MB` JSON cho 1,876 bone nodes và 5,632 animation channels + `0.82 MB` IBMs/anim/textures).
- **Không nén geometry** (không `KHR_draco_mesh_compression` hay `EXT_meshopt_compression`) và **không nén texture GPU** (không `KHR_texture_basisu` / KTX2 — WebP giải nén ra RGBA8 chưa nén trong VRAM, 6 normal maps chiếm 1.96 MB file và >90 MB VRAM!).

#### 2. Điểm nghẽn GPU Draw Calls & Tam giác
- **Thực tế vẽ mỗi 1 pass đầy đủ:** **`1,480,399` tam giác** và **`2,281` draw calls** (gấp **3.6×** con số `413k` tam giác do bug telemetry chỉ cộng unique meshes).
- Khi chạy chế độ `High` (Shadow Pass + Planar Mirror Reflection Pass + Main Pass): **~6,700 draw calls/frame và >4.0 triệu tam giác/frame**!
- Chỉ **8 loại đối tượng lặp lại** chiếm **79% draw calls & 90.1% tam giác**:
  1. `160` ghế Chiavari: `640` draw calls, `435,200` tris (`2,720 tris/ghế` quá nặng!).
  2. `82` cụm hoa: `410` draw calls, `177,776` tris.
  3. `28` NPC: `273` draw calls, `392,903` tris + **`~3.3 MB/frame` truyền uniform ma trận `mat4[72]`**.
  4. `16` bàn tiệc: `192` draw calls, `192,640` tris (`12,040 tris/bàn`, 12 sub-meshes).
  5. `24` cây phố (`96` draws), `14` ô tô (`88` draws), `20` đèn đường (`60` draws), `11` đèn chùm (`44` draws).
- **0 GPU Instancing**, **0 Frustum Culling**, **0 Backface Culling (`gl.disable(gl.CULL_FACE)`)**, **0 LOD**.

#### 3. Các Lỗi Kỹ thuật Đã Xác minh trong `mayhen-webgl-glb-viewer.js` & `human_character_builder.py`
1. **Bỏ qua `KHR_texture_transform`** (dù GLB khai báo `extensionsRequired`): 6 vật liệu vải/lụa/thảm sao bị sai tỷ lệ lặp UV trong WebGL2.
2. **Quaternion NLERP thiếu kiểm tra bán cầu (`dot < 0`)** + khóa cứng vòng lặp `timeSec % 3.0` + tính toàn bộ 5,632 kênh trên CPU mỗi frame kể cả NPC đang ẩn.
3. **Lỗi gắn đạo cụ NPC (`human_character_builder.py`)**: Bó hoa cưới, mâm phục vụ, micro MC, máy ảnh DSLR được gắn vào gốc Armature (`prop.parent = arm`) thay vì xương bàn tay (`LeftHand`/`RightHand`) → đạo cụ lơ lửng khi tay chuyển động.
4. **Shape keys khuôn mặt bị xóa cứng (`shape_key_clear()`)**: Mất toàn bộ blendshapes nháy mắt và lip-sync sẵn có của ReadyPlayerMe.
5. **Fake Livestream vẽ Canvas2D `640×360` và `gl.texImage2D` mỗi frame (60–100Hz)** — lãng phí băng thông CPU→GPU.
6. **Sai lệch vị trí collider 2 trụ hoa ngoài sân**: Mesh ở `(±2.05, Z_gl=17.45)` nhưng `venue_colliders.json` ghi `(±2.15, Z_gl=16.80)`.
7. **Benchmark Mobile chưa phải thiết bị thật**: `verify_webgl2_v2.mjs` đo viewport `390×844` trên desktop GPU rời RTX 4060 (D3D11) → **không đại diện cho iPhone/Android tầm trung** `[BENCHMARK-REQUIRED]`.
