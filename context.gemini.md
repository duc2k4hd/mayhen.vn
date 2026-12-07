# MÂY HẸN (`mayhen.vn`) — CONTEXT & ARCHITECTURE GUIDE

> **Bản Context tinh gọn (khởi tạo lại 2026-12-06)** — Dành cho mọi phiên AI Agent đọc nhanh toàn bộ kiến trúc cốt lõi, quy tắc bất biến và trạng thái hệ thống hiện hành.
> **Kho lưu trữ lịch sử chi tiết**:
> - Đề án #1 → #83 (đến 2026-11-15): [`docs/archive/context.gemini.archive.md`](docs/archive/context.gemini.archive.md)
> - Đề án #84 → #158 & toàn bộ cập nhật đến 2026-12-06: [`docs/archive/context.gemini.archive-2026-12-06.md`](docs/archive/context.gemini.archive-2026-12-06.md)
>
> **Quy ước giữ file nhẹ**: Các phiên sau chỉ cần ghi tóm tắt ngắn gọn (3–6 gạch đầu dòng) vào **Mục 9 — Nhật Ký Thay Đổi Mới Nhất**; khi file vượt ~450 dòng thì tiếp tục lưu trữ vào `docs/archive/`.

---

## 1. TỔNG QUAN HỆ THỐNG & STACK KỸ THUẬT

- **Sản phẩm**: **Mây Hẹn (`mayhen.vn`)** — Nền tảng Thiệp Cưới Online, Thiệp Sự Kiện, Đám Cưới Online 3D, Cộng Đồng Cưới Hỏi & Hệ Sinh Thái 13 Công Cụ Văn Hóa/Bản Mệnh theo phong cách _Quiet Luxury, Editorial, Minimal, Romantic_.
- **Backend**: Laravel 13 (PHP 8.5 local / PHP 8.2+ hosting cPanel), `170` Models, `125` Migrations, MySQL/MariaDB (production) & SQLite (Pest 5.3 testing).
- **Hạ tầng lưu trữ & tích hợp**:
  - Ảnh/Media phân tán: Local `public/` + Cloudflare R2 (`https://media.mayhen.vn`, `CloudflareR2StorageService`, tự set `Cache-Control: public, max-age=31536000, immutable`).
  - Thanh toán: VietQR + SePay (`Webhook Authorization: Apikey` + Cron tự vớt đơn lỡ webhook + Đối soát Admin).
  - Trợ lý AI / Vision: 9Router / OpenAI-compatible cấu hình tập trung qua `AiGovernanceService` (`/admin/ai-chatbot?tab=governance`).
- **Quy tắc Frontend TUYỆT ĐỐI**:
  - **100% Thuần (Vanilla)**: HTML5 ngữ nghĩa + CSS thuần (CSS Custom Properties) + JavaScript Native ES Modules.
  - **CẤM TUYỆT ĐỐI**: Bootstrap, Tailwind CSS, Bulma, jQuery, Vue, React, Alpine.js, GSAP, Anime.js, AOS, Swiper.js, Slick Slider.
  - **100% Tài nguyên cục bộ**: Không dùng CDN bên ngoài cho icon/script/ảnh (trừ Google Fonts có fallback metric chống CLS & GTM trì hoãn).
  - **Tổ chức tài nguyên**: Client CSS tại `public/assets/client/css/`, Client JS tại `public/assets/client/js/`, Admin tách biệt hoàn toàn tại `public/assets/admin/`. Dùng `asset_v(...)` để tự ưu tiên `.min.css`/`.min.js` + `?v={filemtime}`.

---

## 2. QUY CHUẨN AI AGENT BẮT BUỘC (MANDATORY PROTOCOL)

1. **ĐỌC TRƯỚC – CẬP NHẬT SAU**: Luôn đọc `context.gemini.md` và `AGENTS.md` trước khi làm; kết thúc công việc trong repo phải cập nhật ngắn gọn vào **Mục 9** (tuyệt đối không ghi file tạm ngoài repo).
2. **SỬA FILE MINH BẠCH**: Luôn dùng `edit_file` / `write_file` trực tiếp; không dùng script ngầm sửa mã nguồn.
3. **KHÔNG TỰ COMMIT / PUSH**: Tuyệt đối không chạy `git commit` hay `git push`; luôn đính kèm **gợi ý nội dung Git Commit bằng Tiếng Việt có dấu** theo chuẩn Conventional Commits ở cuối câu trả lời.
4. **CHẤT LƯỢNG MÃ & KIỂM THỬ**:
   - Sau khi sửa PHP, bắt buộc chạy `php vendor/bin/pint --dirty --format agent`.
   - File test đặt trong `tests/Feature/` hoặc `tests/Unit/`, chạy lọc hẹp nhất bằng `php artisan test --compact <file>`.
5. **BẢO VỆ PHẦN CỨNG — TRẦN CPU `<= 25%` (`<= 30%`)**: Mọi lệnh nặng (Pest, Pint, Blender, Playwright, Node/Vite) chạy **tuần tự từng lệnh một** qua wrapper Windows `/belownormal /affinity` giới hạn `<= 25%` luồng CPU.
6. **MIGRATION AN TOÀN CHO CPANEL MYSQL/MARIADB**: Mọi migration mới **bắt buộc dùng [`App\Support\SafeMigrationHelper`](app/Support/SafeMigrationHelper.php)** (`dropEmptyHalfCreatedTables`, `shouldCreateTable`, `useInnoDb`, `foreignColumn`, `addInlineForeignKeysForNonMySql`, `attachMySqlForeignKeys`) để tránh triệt để lỗi `errno: 150` trên hosting có bảng cũ `MyISAM`/khác kiểu khóa chính và tự dọn bảng rỗng tạo dở (không bao giờ xóa bảng đã có dữ liệu thật).

---

## 3. QUY TẮC CSS CLASS PREFIXING (BEM)

| Phân hệ | Tiền tố bắt buộc |
| :--- | :--- |
| Trang chủ / SEO Landing | `mayhen_home_*`, `mayhen_seo_*` |
| Dịch vụ / Bảng giá / Liên hệ / FAQ / About | `mayhen_service_*`, `mayhen_pricing_*`, `mayhen_contact_*`, `mayhen_faq_*`, `mayhen_about_*` |
| Kho Mẫu / Chi tiết Mẫu / Studio V2 / Khách mời | `mayhen_templates_*`, `mayhen_template_detail_*`, `mayhen_editor_*`, `mayhen_guest_*` |
| Thiệp cưới Public (`31` mẫu) | `mayhen_invitation_*` |
| Cộng Đồng & Reels Cưới | `mayhen_community_*`, `mayhen_reels_*` |
| Cửa Hàng Phụ Kiện Cưới Affiliate (`/shop`) | `mayhen_shop_*`, `mayhen_admin_shop_*` |
| Trung tâm Docs (`/docs`, `/admin/docs`) | `mayhen_docs_*`, `mayhen_docs_detail_*` |
| Thành phần Client dùng chung | `mayhen_client_*` (`header`, `footer`, `bottom_nav`, `button`, `cookie`, `chatbot`, `modal`) |
| Trang Quản trị Admin | `mayhen_admin_*` (chuẩn hợp nhất tại `public/assets/admin/css/common/layout.css`) |

---

## 4. 8 NGUYÊN TẮC BẤT BIẾN CHO MẪU THIỆP CƯỚI (`resources/views/client/invitations/`)

1. Đủ **10 Section tiêu chuẩn** theo đúng thứ tự (`Opening → Hero → Love Story → Family & Couple → Countdown & Calendar → Events & Maps → Timeline → Dresscode → Album 10 Photos → Gift, Signature/RSVP & Ending`) — chi tiết tại `.agents/skills/mayhen-invitation-standards/SKILL.md`.
2. 100% dùng class BEM toàn cục `mayhen_invitation_*` (tùy biến qua modifier).
3. 100% Flow Layout (Flexbox & Grid) — CẤM layout `position: absolute` kéo-thả kiểu LadiPage.
4. Gắn đầy đủ `data-sync-target="{field}"` cho mọi trường dữ liệu Live Sync với Studio V2.
5. Hỗ trợ `$isEmbed = true` trong Studio: mở sẵn thiệp, ẩn màn mở đầu, không khóa cuộn `no-scroll`, `.card-wrapper { display: block !important; }`.
6. 100% tài nguyên ảnh/font/icon/audio cục bộ trong `assets/` của mẫu + fallback ảnh thật.
7. Kế thừa `@extends('client.layouts.invitation')` để tự gắn `editor-bridge.blade.php` (`MAYHEN_BRIDGE_READY`).
8. Bắt buộc có **Sổ ký tên & RSVP**; **CẤM TUYỆT ĐỐI** đặt ảnh chụp cặp đôi/người thật vào 2 phần này (chỉ dùng hoa văn/SVG/tem sáp/canvas thuần).

---

## 5. BẢN ĐỒ TOÀN BỘ PHÂN HỆ HIỆN HÀNH (SNAPSHOT 2026-12-06)

### 5.1. Điều Hướng, Hiệu Suất & Trang Chủ (`/`)
- **Header (`resources/views/client/components/header.blade.php`)**: 6 mục cân đối: `Mẫu Thiệp Cưới → Thiệp Sự Kiện PRO → Tạo Thiệp AI → Cộng Đồng → Công Cụ (Mega-Menu 2 nhóm, Gieo Quẻ & Tử Vi nổi bật) → Bảng Giá`. Menu tài khoản dạng popover 2 cột gọn nhẹ (chống tràn mobile). Bottom Nav 5 nút: `Trang chủ`, `Mẫu thiệp`, `Tạo thiệp`, `Thiệp sự kiện`, `Trợ lý AI`.
- **Trang chủ ([`HomeController`](app/Http/Controllers/Client/HomeController.php), [`home.blade.php`](resources/views/client/pages/home.blade.php))**:
  - Guest Full-Page HTML Cache + ETag 304 (tắt ở `local`/`testing`, có `client_chrome_etag_salt()`).
  - **PageSpeed tối ưu**: `head.blade.php` inline `#mayhen-core-css` (gồm cả `bottom-nav.css` & `cookie-consent.css` triệt tiêu CLS 0.215) + `@font-face` fallback chuẩn metric trong `tokens.css`; giữ `home.css` & `templates.css` tải đồng bộ (0% FOUC khi F5); dàn sẵn 3D Coverflow bằng pure CSS (`data-init-diff` + `.is-hydrating`) và chỉ chạy auto-pan khi đo xong chiều cao thật (`.is-pan-ready`); lazy-load động `chatbot.js`, `seasonal-fall.js`, `atelier-loader.js`; `resolve_webp_asset()` tự phục vụ logo WebP; `.htaccess` cache CSS/JS 1 năm (`immutable`); `<meta name="viewport">` chuẩn WCAG mở zoom (Tiếp cận 100).

### 5.2. Thiệp Cưới, Thiệp Sự Kiện, Gói Cước & Thanh Toán
- **Kho 31 Mẫu Thiệp Cưới (`/mau-thiep`) & Studio V2 (`/tao-thiep`)**: [`InvitationTemplateCatalog`](app/Services/InvitationTemplateCatalog.php) (Static RAM + Cache 24h, 0 DB query), Tạo Thiệp Tự Động AI Curated (`/tao-thiep-tu-dong`), Dịch vụ in thiệp giấy (`/dich-vu`).
- **Thiệp Sự Kiện 3D (`/thiep-su-kien`)**: 138 mẫu tích hợp hiệu ứng mở phong bì 3D chuẩn Paperless Post.
- **Phân quyền 4 Gói Cước (`PlanAccessService`)**: `Free 0đ` (1 thiệp/3 tháng) → `Premium 0đ` (3 thiệp/3 tháng) → `Plus 99k` (10 thiệp/6 tháng) → `Pro 199k` (30 thiệp/1 năm). Tài khoản Admin mặc định đặc quyền Pro vĩnh viễn.
- **Thanh toán SePay VietQR**: Bắt buộc đăng nhập, khóa 1 đơn pending, `Authorization: Apikey` webhook, Cron vớt đơn lỡ webhook & tự gỡ gói hết hạn (`mayhen:sync-plan-expirations`), Đối soát 5 điểm trên Admin.

### 5.3. Quản Lý Khách Mời, Slideshow & Đám Cưới Online 3D (Metaverse)
- **Khách mời, RSVP, Bàn tiệc 2D, QR Check-in & Live Wall**: `/quan-ly-khach-moi-rsvp`, `/diem-danh`, `/dieu-phoi-ban-tiec`.
- **Slide Trình Chiếu 16:9 LED & Xuất MP4**: `/slide-trinh-chieu-dam-cuoi`, `/trinh-chieu`.
- **Đám Cưới Online 3D — Mayhen Wedding Metaverse**:
  - Trang SEO landing `/dam-cuoi-online` (`index, follow`); các phòng sự kiện thật `/dam-cuoi-online/{slug}` & `/ky-niem` là `noindex, nofollow`.
  - Sảnh 3D mặc định `royal-crimson-marquee-v1` (*Royal Grand Palace V3* — GLB PBR, 16 bàn / 160 ghế, kịch bản 72 giờ, Photobooth có thẻ tên, phòng triển lãm ảnh cưới, DJ Music quản trị tại `/admin/metaverse-music`, tự ẩn/tắt nhạc khi hết giờ DJ, chặn chuột phải/F12 riêng trong phòng 3D).

### 5.4. Hệ Sinh Thái 13 Công Cụ Văn Hóa, Bản Mệnh & Gia Đình (`/cong-cu`)
- **Bản mệnh & Tâm linh (8 công cụ)**:
  1. Gieo Quẻ Kinh Dịch (`/gieo-que` + Thư viện 64 Quẻ SEO `/gieo-que/64-que` & `/gieo-que/que/{slug}`)
  2. Tử Vi Đẩu Số (`/tu-vi`)
  3. Thần Số Học (`/than-so-hoc`)
  4. Xem Tarot 78 lá 3D (`/xem-tarot`)
  5. Xem Chỉ Tay AI (`/xem-chi-tay`, quản trị `/admin/palmistry`, tri thức nạp qua `PalmistryKnowledgeSeeder`)
  6. Tra Cứu Bát Tự (`/bat-tu`)
  7. Trắc Nghiệm 16 Tính Cách (`/trac-nghiem-tinh-cach`)
  8. Xem Lịch Âm — Vạn Niên Lịch (`/lich-am`, các trang con `/lich-am/*` giữ `noindex, follow`)
- **Chuẩn bị cưới & Gia đình (5 công cụ)**:
  9. Xem Ngày Cưới (`/xem-ngay-cuoi`)
  10. Tổ Chức Đám Cưới (`/to-chuc-dam-cuoi`)
  11. Xem Tuổi Vợ Chồng (`/xem-tuoi-vo-chong`)
  12. Cao Ly Đầu Hình 120 tổ hợp (`/cao-ly-dau-hinh/{slug}` có JSON-LD + Prev/Next)
  13. Dựng Gia Phả Online (`/gia-pha`)

### 5.5. Cộng Đồng Đối Tác (`/community`), Reels (`/reels`) & AI Đăng Bài Tự Động
- **Cộng Đồng (`/community`)**: Kết nối dịch vụ cưới (bê tráp, rạp cưới, bát đũa, gia tiên...), Tin 24h (Stories), bảng giá Gói Đối tác 299k/30 ngày & tin lẻ 10k/20k, lọc khoảng cách thông minh, trang thanh toán/gia hạn riêng, quản trị tại `/admin/community`.
- **Reels Khoảnh Khắc Cưới (`/reels`)**: Đăng ảnh 1–6 tấm hoặc video `< 60 giây` (kiểm tra hộp `mvhd` phía server), quota theo gói. **QUY TẮC BẢO MẬT**: Tuyệt đối không hiển thị công khai trần ngầm 100 video/tháng của Đối tác trên Client hay Client Docs.
- **AI Đăng Bài Tự Động (`/admin/community/auto-publish`)**: Mặc định **TẮT** (bật/tắt 1 chạm trong Admin), dùng trực tiếp máy chủ/model từ AI Governance, sinh khung giờ ngẫu nhiên 3 bài `/community` + 3 bài `/reels` mỗi ngày (`fee_amount = 0` sạch doanh thu), thu thập đa kênh hợp lệ + lưu ảnh WebP cục bộ + bộ lọc 3 lớp chặn 100% link ngoài/SĐT/email, chạy bằng Cron `mayhen:community-auto-publish` (mỗi 5 phút).

### 5.6. Trợ Lý AI Chatbot, SEO (6 Sitemap XML) & Trung Tâm Docs
- **AI Chatbot (`/admin/ai-chatbot`, `/admin/ai-quotas`)**: Zero-Trust Grounded AI, 3 lớp chặn ngoài phạm vi, 0-token chặn link ngoài, khóa lạm dụng 24h độc lập theo IP + Machine ID, phòng Simulator, tự học nền.
- **Kiến trúc 7 XML Sitemap Tĩnh (`public/sitemap*.xml`, `889+` URL)**: `sitemap.xml` (index) → `sitemap-pages.xml`, `sitemap-blog.xml`, `sitemap-news.xml`, `sitemap-docs.xml`, `sitemap-tarot.xml`, `sitemap-culture.xml` (64 quẻ Kinh Dịch + 120 Cao Ly), `sitemap-shop.xml` (Shop Phụ Kiện & Sính Lễ Cưới `/shop`, `/shop/danh-muc/*`, `/shop/*`). Giữ chặt chính sách `noindex` cho `/shop/di/*`, `/mau-thiep/{slug}`, `/lich-am/*`, `/community/*`, `/reels/*`, `/dam-cuoi-online/*`, `/tao-thiep*`, `/tai-khoan*`.
- **Trung tâm Tài liệu ([`DocumentationService`](app/Services/DocumentationService.php))**: `82` bài Client Docs (`/docs` — **0 DB queries, ETag 304, tuyệt đối 0 rò rỉ thông số/AI/Admin nội bộ**) & `63` bài Admin SOP (`/admin/docs`), hỗ trợ bảng Markdown + ảnh WebP cục bộ.
- **Admin Portal**: Hệ CSS hợp nhất tại [`public/assets/admin/css/common/layout.css`](public/assets/admin/css/common/layout.css) (đủ nút/badge/KPI grid/filter bar/pagination, 0 thiếu class); breadcrumb tự động tại `admin/layouts/master.blade.php`.

---

## 6. LỆNH VẬN HÀNH & DEPLOY PRODUCTION (QUICK CHEATSHEET)

### Local Development & QA
```powershell
# 1. Định dạng PHP sau mỗi lần sửa code
php vendor/bin/pint --dirty --format agent

# 2. Nén CSS/JS (.min), ảnh Hero/Mockup/Vignette/Logo WebP & PNG nặng trên R2
php artisan mayhen:optimize-assets

# 3. Tạo mới 7 tệp XML Sitemap tĩnh trong public/
php artisan sitemap:generate

# 4. Chạy bộ test mục tiêu (luôn chạy tuần tự, bọc /belownormal /affinity <= 25% CPU)
php artisan test --compact tests/Feature/HomepagePageSpeedOptimizationTest.php
```

### Server Production (`cPanel`) — Sau khi `git pull`
```bash
php artisan migrate --force
php artisan db:seed --class=MetaverseVenueSeeder --force
php artisan db:seed --class=MayHenInitialSeeder --force
php artisan db:seed --class=PalmistryKnowledgeSeeder --force
php artisan db:seed --class=ShopInitialCategorySeeder --force
php artisan mayhen:optimize-assets
php artisan sitemap:generate
php artisan optimize:clear
php artisan optimize
```
> **CẢNH BÁO SEEDER PRODUCTION**:
> - **TUYỆT ĐỐI KHÔNG** chạy `php artisan db:seed` trần hoặc `AdminUserSeeder` trên server đã vận hành (sẽ reset mật khẩu `admin@mayhen.vn` và ghi đè `BlogSeeder`/`NewsSeeder`).
> - Chỉ chạy thêm `AiKnowledgeEntrySeeder` / `CmsPageSeeder` nếu server cài mới chưa từng seed.
> - **Nên bỏ qua** `CommunityShowcaseSeeder` & `CommunityReelsShowcaseSeeder` trên production (tạo bài/SĐT demo và lẫn doanh thu 299k) — hãy dùng AI Đăng Bài Tự Động (`/admin/community/auto-publish`).

---

## 7. NHẬT KÝ THAY ĐỔI MỚI NHẤT (APPEND HERE)

> *Các phiên AI tiếp theo chỉ cần bổ sung ngắn gọn từng hạng mục mới ngay dưới đây (ngày, file chính, route/thay đổi chính, kết quả test).*

- **2026-12-06 — Khởi tạo bản Context tinh gọn**: Lưu trữ bản cũ `3.285` dòng (`760 KB`) sang [`docs/archive/context.gemini.archive-2026-12-06.md`](docs/archive/context.gemini.archive-2026-12-06.md) và chuẩn hóa lại `context.gemini.md` ngắn gọn (~160 dòng) phản ánh đầy đủ toàn bộ kiến trúc tính đến bản tối ưu PageSpeed Trang chủ & `SafeMigrationHelper`.
- **2026-12-06 — Sửa lỗi Multiplayer 2 người không gặp nhau & Tối ưu giao diện Sảnh Đám Cưới 3D Responsive**:
  - *Multiplayer 3D (`/dam-cuoi-online/{slug}`)*: Khắc phục triệt để 5 nguyên nhân khiến 2 người vào cùng link không thấy nhau: (1) Tách mỗi người chơi sang cache key độc lập `mv:evt:{id}:inst:{inst}:e:{uuid}` + index `uuids` có khóa trên non-Redis (`CACHE_STORE=file`/`database`), bỏ hẳn lost-update race & tăng `presence_ttl_seconds` `8s → 25s` ([`config/metaverse.php`](config/metaverse.php), [`MetaverseSpatialService.php`](app/Services/Metaverse/MetaverseSpatialService.php)); (2) Không thu hồi phiên cũ khi cùng tài khoản Chủ thiệp/Admin hoặc cùng link mời mở 2 máy/2 tab đồng thời, hỗ trợ `client_participant_uuid` theo từng tab `sessionStorage` có xác thực chủ sở hữu chống spoof UUID ([`MetaversePublicController.php`](app/Http/Controllers/Client/MetaversePublicController.php)); (3) Gửi song song header `X-Metaverse-Token` cùng `Authorization: Bearer` chống cPanel/Apache lột header; (4) Server cấp vị trí spawn so le `registerInitialSpawn` (10 slot thảm đỏ tránh trụ hoa, người #2 đứng chếch trước-phải `(0.72, 22.7)` để cả mobile dọc & desktop nhìn thấy ngay) truyền vào `options.initialSpawn` của [`mayhen-webgl-glb-viewer.js`](public/assets/virtual-venues/royal-crimson-marquee/v1/mayhen-webgl-glb-viewer.js); (5) Chạy `runSyncTick()` ngay khi nhấn vào lễ đường (song song lúc tải GLB) và đẩy peer ngay khung hình đầu ([`metaverse-world.js`](public/assets/client/js/pages/metaverse-world.js)).
  - *Sảnh Chờ Đám Cưới 3D (`Lobby`)*: Chuẩn hóa cấu trúc metadata 3 dòng + rút gọn label `<select>` chất lượng đồ họa ([`metaverse-world.blade.php`](resources/views/client/pages/metaverse-world.blade.php)), viết lại toàn bộ CSS Sảnh chờ zero-overflow trên mọi thiết bị `320px–1440px+`, thanh cuộn vàng mảnh tùy biến, layout 2 cột gọn cho Tablet, lưới nhân vật **2 cột cân đối trên Mobile** (gỡ rule `@media (max-width: 860px)` đè xuống 1 cột), nâng chất Quiet Luxury Hoàng Gia ([`metaverse-world.css`](public/assets/client/css/pages/metaverse-world.css)).
  - *Kiểm thử*: `node --check` PASS, `vendor/bin/pint --dirty` PASS, `WeddingMetaverseCoreTest` + `WeddingMetaverseMultiplayerSocialTest` + `WeddingMetaverseLivestreamCommerceTest` **26/26 PASS (687 assertions, 0 SQL queries trên `/sync`)**.
- **2026-12-07 — Đồng Bộ Toàn Diện Thông Tin Trang Liên Hệ (`/lien-he`) Với Cài Đặt Nền Tảng (`PlatformSetting`)**:
  - *Hồ sơ liên hệ dùng chung & Cache Invalidation*: Thêm `PlatformSetting::getPublicContactProfile()` (O(1) từ RAM/Cache 24h, chuẩn hóa `hotline`, `has_callable_hotline`, `telephone_e164`, `support_email`, `company_name`, `business_license`, `business_address`, `google_maps_url`, `working_hours`, `opens_at`/`closes_at`, `zalo_url`, `social_links` và `signature`) cùng tự động gọi `PageController::clearMemoization()` khi lưu/xóa nhóm `brand_seo` hoặc `mail` ([`PlatformSetting.php`](app/Models/PlatformSetting.php)); đưa `signature` vào ETag trang `/lien-he` để tự động làm mới ngay khi Admin đổi Settings ([`PageController.php`](app/Http/Controllers/Client/PageController.php)).
  - *Giao diện & JSON-LD Schema*: Thay thế 100% thông tin cứng (`0988000000`, `0988.xxx.xxx`, `hotro@mayhen.vn`, `doitac@mayhen.vn`, `Quận Đống Đa`, `8:30 - 21:30`, `og-share.jpg`, `https://zalo.me`, `https://maps.google.com`) trên [`contact.blade.php`](resources/views/client/pages/contact.blade.php) & bổ sung class Vanilla CSS [`contact.css`](public/assets/client/css/pages/contact.css) đồng bộ tuyệt đối với Settings và Footer (kể cả Schema `LocalBusiness`, `sameAs`, nút Google Maps theo địa chỉ động và xử lý an toàn khi hotline chưa cấu hình số thật).
  - *Kiểm thử*: `vendor/bin/pint --dirty` PASS, [`ContactSettingsSyncTest.php`](tests/Feature/ContactSettingsSyncTest.php) **3/3 PASS (39 assertions)** và hồi quy Settings (`HomeHeroBannerCustomizationTest` + `AdminSystemEmailSettingsTest`) **10/10 PASS (54 assertions)**.
- **2026-12-07 — Nâng Cấp Toàn Diện Trình Soạn Thảo Blog Admin (TinyMCE 8 + Media Picker + Full-Width Quick Tools)**:
  - *Cấu hình TinyMCE & API Media Blog*: Bổ sung `services.tinymce.key` đọc từ `APP_KEY_TINYMCE` ([`config/services.php`](config/services.php), [`.env.example`](.env.example)), tự động nạp TinyMCE 8 Cloud CDN khi có key và fallback mượt sang bản TinyMCE cục bộ [`public/assets/admin/vendor/tinymce/tinymce.min.js`](public/assets/admin/vendor/tinymce/tinymce.min.js) khi chưa cấu hình/offline; bổ sung bộ API Media phẳng tại [`routes/admin.php`](routes/admin.php) & [`Admin\BlogController.php`](app/Http/Controllers/Admin/BlogController.php) (`POST /admin/blog/upload-image` hỗ trợ đơn/nhiều ảnh nén WebP lưu phẳng vào `public/assets/client/images/blog/`, `GET /admin/blog/media-library` có thống kê số bài đang dùng + kích thước thực, `POST /admin/blog/media-library/rename` tự động đồng bộ lại `cover_image_url` & `content` các bài viết liên quan, `DELETE /admin/blog/media-library/delete` chống xóa nhầm ảnh đang dùng HTTP 409 + Audit Log); chuẩn hóa URL ảnh cục bộ trong `content` về gốc `/assets/...` hoặc `/storage/...` và tính thời gian đọc chuẩn UTF-8 tiếng Việt trong [`BlogService.php`](app/Services/BlogService.php).
  - *Giao diện Full-Width, Nhiều Nút Nhanh & Popup Media Picker*: Gỡ hoàn toàn `max-width: 1000px` & inline styles, hợp nhất [`create.blade.php`](resources/views/admin/pages/blog/create.blade.php) và [`edit.blade.php`](resources/views/admin/pages/blog/edit.blade.php) dùng chung [`_form.blade.php`](resources/views/admin/pages/blog/_form.blade.php) kèm Pure Vanilla CSS [`blog-editor.css`](public/assets/admin/css/pages/blog-editor.css) (`mayhen_admin_blog_*`) và ES Module [`blog-editor.js`](public/assets/admin/js/pages/blog-editor.js): Sticky Topbar (`Tập trung viết`, `Xem trước`, `Lưu nháp`, `Lưu & Sửa tiếp`, `Xuất bản`, phím tắt `Ctrl+S`), Thanh nút chèn nhanh (`Thư viện ảnh`, `.callout-note`/`.callout-tip`/`.callout-warning`, `Bảng`, `Trích dẫn`, `Khối FAQ`, Popover `Link nội bộ`, `Dán HTML`, `Dọn mã`), Google SERP Preview khớp định dạng `Meta Title | BrandName`, nút `Điền nhanh SEO`, Chấm điểm SEO trực tiếp `0–100` + Mục lục H2/H3 tự động, và Popup Media Picker 3 vùng (Thư viện + Kéo thả upload hàng loạt + Inspector sửa Alt/Figcaption/Đổi tên SEO/Xóa an toàn, dùng chung cho cả TinyMCE lẫn Ảnh đại diện Cover).
  - *Kiểm thử*: `node --check` PASS, CSS braces balanced, `vendor/bin/pint --dirty` PASS, [`AdminBlogEditorAndMediaPickerTest.php`](tests/Feature/AdminBlogEditorAndMediaPickerTest.php) + [`BlogPagePerformanceTest.php`](tests/Feature/BlogPagePerformanceTest.php) **11/11 PASS (77 assertions)**.
- **2026-12-07 — Cảnh Báo Chưa Lưu Toàn `/admin`, SlimSelect Toàn Cục & Khung TinyMCE 1000px Bám Dính Cuộn Trong**:
  - *SlimSelect 3.4.3 toàn `/admin`*: Tích hợp bản cục bộ [`public/assets/admin/vendor/slimselect/`](public/assets/admin/vendor/slimselect/) vào [`admin/layouts/master.blade.php`](resources/views/admin/layouts/master.blade.php), tùy biến giao diện sắc nét trong [`layout.css`](public/assets/admin/css/common/layout.css) (kèm đổi `.mayhen_admin_layout` từ `overflow-x: hidden` sang `overflow-x: clip` để `position: sticky` hoạt động chuẩn), và nâng cấp `initSearchableSelects()` trong [`admin-core.js`](public/assets/admin/js/common/admin-core.js) tự động bọc toàn bộ thẻ `<select>` (tìm kiếm Tiếng Việt không dấu, MutationObserver cho DOM động, `window.refreshAdminSlimSelect()` đồng bộ 2 chiều, loại trừ select ẩn & TinyMCE).
  - *Popup cảnh báo chưa lưu toàn `/admin`*: Thêm huy hiệu `#mayhen_admin_unsaved_badge` trên topbar, Popup tự CSS `#mayhen_admin_unsaved_modal` (3 nút: Ở lại / Lưu ngay / Vẫn rời trang) và `initUnsavedChangesGuard()` theo dõi mọi `input`/`textarea`/`select`/SlimSelect/TinyMCE ở toàn bộ form ghi dữ liệu; chặn link điều hướng, Command Palette `Ctrl+K`, phím `F5`/`Ctrl+R` bằng Popup tự CSS và giữ `beforeunload` cho nút Reload/đóng tab.
  - *Khung nội dung HTML Blog `min-height: 1000px` tự giãn (`autoresize`), Sticky Toolbar gốc & Sửa ảnh trực quan kiểu CKEditor 5*: Chuyển `.mayhen_admin_blog_topbar` về `position: static`, gỡ hoàn toàn cơ chế tự cuộn/chặn `wheel` và thanh cuộn lồng; kích hoạt `autoresize` (`min_height: 1000`, tự `mceAutoResize` khi ảnh tải xong) + `toolbar_sticky: true` (`toolbar_sticky_offset: 64`, `menubar: false`, 2 hàng gồm định dạng + 10 nút chèn nhanh Mây Hẹn, modal Link nội bộ `#mayhenBlogLinkModal`); bổ sung thanh công cụ nổi trên ảnh (`mayhenImageToolbar` với icon SVG nét mảnh không bị tô đen: Bật/tắt Chú thích `<figcaption>` gõ trực tiếp + nhấn `Enter` tự thoát xuống đoạn mới, Sửa nhanh `ALT`/Title/Caption chuẩn SEO, Căn trái/giữa/phải `.align-left`/`.align-center`/`.align-right`, Đổi ảnh trực tiếp từ Media Picker, Cài đặt kích thước, Xóa ảnh), **mặc định tự bật `<figcaption>` và tự điền sẵn nội dung từ `ALT`** khi chèn ảnh/thay ảnh/bật chú thích, cùng 2 nút tròn xanh `↵` chèn đoạn văn góc trên-trái/dưới-phải ảnh (`data-mce-bogus="all"` sạch 100% HTML lưu DB), khóa 100% nội dung (`figure.image` chuyển sang `display: block; width: fit-content; max-width: 100% !important`, `figcaption`, `img`, `table`, `pre`, `iframe`) nằm gọn vừa khít khung soạn thảo & trang blog công khai chống tràn ngang tại [`_form.blade.php`](resources/views/admin/pages/blog/_form.blade.php), [`blog-editor.css`](public/assets/admin/css/pages/blog-editor.css), [`blog-editor.js`](public/assets/admin/js/pages/blog-editor.js), [`blog.css`](public/assets/client/css/pages/blog.css) và [`admin-core.js`](public/assets/admin/js/common/admin-core.js).
  - *Mở rộng cột SEO/Media DB, làm sạch HTML lưu trữ & tối ưu thao tác ảnh trong Media Picker / TinyMCE*: Tạo và chạy migration [`2026_12_07_100922_widen_seo_and_media_columns_on_blog_and_news_posts_tables.php`](database/migrations/2026_12_07_100922_widen_seo_and_media_columns_on_blog_and_news_posts_tables.php) mở rộng `meta_keywords` → `TEXT`, `cover_image_url` → `VARCHAR(500)`, `title` & `meta_title` → `VARCHAR(255)` trên `blog_posts` & `news_posts` (giữ `slug VARCHAR(191)` an toàn `UNIQUE`), đồng bộ validation tại [`Admin\BlogController.php`](app/Http/Controllers/Admin/BlogController.php) & [`Admin\NewsController.php`](app/Http/Controllers/Admin/NewsController.php), bật `entity_encoding: 'raw'` lưu tiếng Việt UTF-8 sạch và lọc bỏ thuộc tính rác extension (`bis_size`, `bis_skin_checked`, `bis_id`, `bis_register`); chặn sự kiện `change` tổng hợp do `SlimSelect.setData()` phát ra trong `refreshAdminSlimSelect()` ([`admin-core.js`](public/assets/admin/js/common/admin-core.js)) diệt vòng lặp reset ô Alt/Chú thích, bổ sung bộ nhớ nháp `mediaState.customMeta`, bỏ tự chèn `<p></p>` trống thừa sau ảnh và giữ nguyên vị trí con trỏ ngay chỗ ảnh cũ khi xóa bằng nút thùng rác hoặc phím `Backspace`/`Delete` trong [`blog-editor.js`](public/assets/admin/js/pages/blog-editor.js). *Kiểm thử*: `php artisan migrate` DONE (MySQL), `node --check` PASS, `vendor/bin/pint --dirty` PASS, `AdminBlogEditorAndMediaPickerTest` **5/5 PASS (64 assertions)**.
- **2026-12-07 — Quản Lý Nhạc Mẫu Thiệp & Xuất/Nhập Nhạc Bằng ZIP Trong Admin (`/admin/template-music` & `/admin/metaverse-music`)**:
  - *Kho Nhạc Mẫu Thiệp & Xuất/Nhập ZIP (`/admin/template-music`)*: Mở rộng [`WeddingMusicService.php`](app/Services/WeddingMusicService.php) hỗ trợ `.mp3/.m4a/.wav/.ogg` kèm metadata (`relative_url`, `relative_path`, `storage_scope`, `size_bytes`); xây dựng [`TemplateMusicManagerService.php`](app/Services/TemplateMusicManagerService.php) và [`AdminTemplateMusicController.php`](app/Http/Controllers/Admin/AdminTemplateMusicController.php) (tải lên hàng loạt theo Ca sĩ/gốc, nghe thử HTTP 206 Byte-Range, đổi tên bài hát/thư mục Ca sĩ **tự động đồng bộ lại `default_config.music_url` trên toàn bộ `InvitationTemplate` đang dùng**, xóa lẻ/hàng loạt tự dọn thư mục rỗng, gắn nhạc nhanh 1 chạm cho 1 hoặc nhiều mẫu thiệp, Xuất ZIP dùng `CM_STORE` siêu nhanh kèm `manifest.json` & bản đồ nhạc mẫu thiệp `template_music_map`, Nhập ZIP hỗ trợ cả gói Mây Hẹn lẫn ZIP tự nén theo thư mục Ca sĩ hoặc `Ca sĩ - Bài hát.mp3`, chọn `skip`/`overwrite`, chống Zip Slip/Zip Bomb/mã độc PHP & ghi `AuditLogger`).
  - *Xuất/Nhập ZIP Nhạc DJ & Sảnh Cưới 3D (`/admin/metaverse-music`)*: Bổ sung [`MetaverseMusicArchiveService.php`](app/Services/Metaverse/MetaverseMusicArchiveService.php) cùng 2 route `GET /admin/metaverse-music/export-zip` và `POST /admin/metaverse-music/import-zip` tại [`AdminMetaverseMusicController.php`](app/Http/Controllers/Admin/AdminMetaverseMusicController.php) (đóng gói/khôi phục trọn bộ `manifest.json` + file Private Storage + link YouTube/URL hoặc nhập ZIP âm thanh trực tiếp).
  - *Giao diện Pure Vanilla Admin & Điều hướng*: Tạo [`admin/pages/template-music/index.blade.php`](resources/views/admin/pages/template-music/index.blade.php), [`template-music.css`](public/assets/admin/css/pages/template-music.css) (`mayhen_admin_tmusic_*`), [`template-music.js`](public/assets/admin/js/pages/template-music.js); bổ sung khung Xuất/Nhập ZIP trên [`metaverse-music/index.blade.php`](resources/views/admin/pages/metaverse-music/index.blade.php) & [`metaverse-music.css`](public/assets/admin/css/pages/metaverse-music.css); đăng ký route tại [`routes/admin.php`](routes/admin.php), thêm mục Sidebar & Command Palette (`Ctrl+K`) trong [`admin/layouts/master.blade.php`](resources/views/admin/layouts/master.blade.php), gắn lối tắt trên [`templates/index.blade.php`](resources/views/admin/pages/templates/index.blade.php) & [`templates/edit.blade.php`](resources/views/admin/pages/templates/edit.blade.php) (cùng chuẩn hóa khớp URL tương đối `/storage/...` khi sửa mẫu).
  - *Kiểm thử*: `node --check` PASS, CSS braces balanced, `vendor/bin/pint --dirty` PASS, [`AdminTemplateMusicAndZipTest.php`](tests/Feature/AdminTemplateMusicAndZipTest.php) + `WeddingMusicSuiteTest` + `AdminTemplateTest` + `AdminTemplateCustomizationTest` **26/26 PASS (213 assertions)**.
- **2026-12-07 — Đổi Tên Bot Thành "Mây" & Khóa Cứng Danh Tính 100% Bằng Code (Không Dùng Prompt)**:
  - *Cơ chế khóa danh tính bằng PHP thuần ([`BotIdentityEnforcer.php`](app/Services/Chatbot/BotIdentityEnforcer.php))*: Hằng số cứng `BOT_NAME = 'Mây'` chạy hoàn toàn ở tầng code (tuyệt đối không phụ thuộc system prompt): (1) **Tầng tiền xử lý Pre-LLM (0 token)** chặn cứng mọi nỗ lực đổi tên/xóa tên Mây/nhập vai nhân vật khác (hỗ trợ Tiếng Việt có dấu, không dấu, Tiếng Anh, chống chèn khoảng trắng `d o i  t e n` & ký tự ẩn zero-width, phân biệt không chặn nhầm khách tự xưng tên mình hoặc hỏi đổi tên trên thiệp cưới) và trả lời trực tiếp câu hỏi danh tính (`Bạn là ai?`, `Tên bạn là gì?`); (2) **Tầng hậu kiểm Post-LLM** áp dụng cho 100% đầu ra (LLM, Critic, Cache `v2_may`, Fallback, Security Refusal, Admin Simulator) tự động chuyển mọi cụm `"trợ lý / trợ lý AI / trợ lý Mây Hẹn / Mây Hẹn rất hân hạnh..."` sang **`Mây`** chuẩn ngữ pháp và lập tức ghi đè cứng nếu LLM bị bẻ lái tự nhận tên/mô hình khác (ChatGPT, Claude, Gemini hoặc tên giả từ câu hỏi); (3) **Làm sạch lịch sử đa lượt** loại bỏ các lượt cũ cố đổi tên và chuẩn hóa log cũ sang `Mây` ([`ProjectChatbotService.php`](app/Services/Chatbot/ProjectChatbotService.php), [`SecurityPolicyGate.php`](app/Services/Intelligence/SecurityPolicyGate.php), [`AiChatPipelineTracerService.php`](app/Services/Intelligence/AiChatPipelineTracerService.php)).
  - *Giao diện Client*: Đổi tiêu đề khung chat từ `"Trợ lý Thiệp cưới Mây Hẹn"` thành **`Mây`**, lời chào & placeholder sang `Mây` tại [`chatbot.blade.php`](resources/views/client/components/chatbot.blade.php), nhãn thanh điều hướng dưới [`bottom-nav.blade.php`](resources/views/client/components/bottom-nav.blade.php) và thông báo JS tại [`chatbot.js`](public/assets/client/js/components/chatbot.js) (đã nén lại [`chatbot.min.js`](public/assets/client/js/components/chatbot.min.js)).
  - *Kiểm thử*: `node --check` PASS, `vendor/bin/pint --dirty` PASS, [`ChatbotMayIdentityLockTest.php`](tests/Feature/ChatbotMayIdentityLockTest.php) + `ChatbotAbuseRateLimitProtectionTest` + `SecurityPolicyGateRedTeamTest` + `ChatbotDocsSectionRetrievalTest` **158/158 PASS (551 assertions)**.
- **2026-12-07 — Logo AI Mây Dùng Favicon Trong Settings & Tự Động Fallback Sang SVG Chatbot Đẹp**:
  - *Chuẩn hóa lấy Favicon an toàn & tối ưu WebP*: Thêm `PlatformSetting::getValidFaviconUrl()` (kiểm tra cấu hình `brand_favicon` trong Admin Settings, chuẩn hóa hai chiều `/storage/images/client/business/` ↔ `/storage/client/images/business/`, xác thực tệp cục bộ hoặc URL ngoài hợp lệ, ưu tiên bản WebP qua `resolve_webp_asset()`, trả `null` khi trống/thiếu tệp để không phát sinh lỗi 404) tại [`PlatformSetting.php`](app/Models/PlatformSetting.php); bổ sung bản nén `128x128` trong suốt [`mayhen-favicon.webp`](storage/app/public/images/client/business/mayhen-favicon.webp) (`5,4 KB`, nhẹ hơn 8x so với PNG 42,5 KB để giữ trọn PageSpeed 100) và gắn `chatbot.blade.php` + `chatbot-logo.blade.php` vào `client_chrome_etag_salt()` ([`app/helpers.php`](app/helpers.php)).
  - *Component dùng chung & Fallback 2 tầng (Server + Native JS)*: Tạo [`chatbot-logo.blade.php`](resources/views/client/components/chatbot-logo.blade.php) gắn riêng cho avatar header trong popup [`chatbot.blade.php`](resources/views/client/components/chatbot.blade.php) (còn nút mở popup trên thanh điều hướng dưới [`bottom-nav.blade.php`](resources/views/client/components/bottom-nav.blade.php) giữ nguyên icon SVG chatbot dễ nhận diện); tạo kiểu huy hiệu medallion nền espresso viền vàng champagne tương phản sắc nét với favicon vàng kim tại [`chatbot.css`](public/assets/client/css/components/chatbot.css); bổ sung bắt lỗi ảnh thuần bằng ES Modules (0 inline `onerror`) tự chuyển mượt sang SVG chatbot bong bóng thoại + ánh sao AI tại [`header.js`](public/assets/client/js/components/header.js) & [`chatbot.js`](public/assets/client/js/components/chatbot.js) (đã nén lại toàn bộ `.min.css`/`.min.js` qua `mayhen:optimize-assets`).
  - *Kiểm thử*: `node --check` PASS, `vendor/bin/pint --dirty` PASS, `ChatbotMayIdentityLockTest` + `ChatbotAbuseRateLimitProtectionTest` + `ChatbotComprehensiveServicesKnowledgeTest` + `ChatbotDocsSectionRetrievalTest` + `ZeroTrustProjectChatbotTest` + `HomepagePageSpeedOptimizationTest` **64/64 PASS**.
- **2026-12-07 — Nâng Cấp Toàn Diện Studio Lập Kế Hoạch Đám Cưới 3D, Ghép Đôi Cô Dâu ♥ Chú Rể Online & Trang Hướng Dẫn 6 Bước (`/to-chuc-dam-cuoi`)**:
  - *Sửa 2 lỗi nghiêm trọng & Mở rộng DB qua `SafeMigrationHelper`*: Sửa lỗi SQL 500 `Invitation::where('user_id')` → `whereIn('owner_user_id', ...)` tại [`WeddingJourneyController.php`](app/Http/Controllers/Client/WeddingJourneyController.php); khôi phục [`WeddingVendor.php`](app/Models/WeddingVendor.php) (`wedding_vendors`) và tách [`WeddingJourneyVendor.php`](app/Models/WeddingJourneyVendor.php) (`wedding_journey_vendors`); tạo & chạy migration [`2026_12_07_210000_upgrade_wedding_planner_collaboration_3d_and_gifts_tables.php`](database/migrations/2026_12_07_210000_upgrade_wedding_planner_collaboration_3d_and_gifts_tables.php) bổ sung ghép đôi `co_planner_user_id`, `invite_token`, `public_share_token`, `hall_theme`, `guests_pool_json`, `crew_roles_json` trên `wedding_projects` và bảng riêng tư `wedding_project_gifts` ([`WeddingProjectGift.php`](app/Models/WeddingProjectGift.php)).
  - *Động cơ Sảnh Tiệc 3D Canvas 60fps & Tự Xếp Bàn Thông Minh*: Xây dựng [`wedding-hall-3d.js`](public/assets/client/js/pages/wedding-hall-3d.js) (Pure Vanilla HTML5 Canvas 3D event-driven 0% idle CPU, 4 Concept màu cưới, Sân khấu màn LED monogram + Cổng hoa + Lối đi trụ hoa + Bàn lễ tân thùng tiền mừng + Photobooth + Bàn tiệc tròn/VIP có ghế 3D lẻ theo sức chứa & nhóm màu Nhà Trai/Nhà Gái/VIP/Bạn bè/Đồng nghiệp, tìm tên khách tô sáng bàn 3D, xuất PNG phối cảnh); nâng cấp [`WeddingSeatingAndTimelineEngine.php`](app/Services/Wedding/WeddingSeatingAndTimelineEngine.php) với thuật toán **"Mây Tự Xếp Bàn Thông Minh"** (`autoSeatGuests` không tách lẻ hộ gia đình), kịch bản 3 buổi Ngày Cưới & 7 vai trò đầu mối; nâng cấp [`WeddingChecklistService.php`](app/Services/Wedding/WeddingChecklistService.php) lên **35+ đầu việc thực chiến 6 giai đoạn 3 miền**.
  - *Ghép đôi Cặp Đôi, Chia sẻ Run-sheet 3D Bảo Mật, Đồng bộ Thiệp Cưới, Sổ Tiền Mừng & Hướng Dẫn 6 Bước*: Ghép đôi tài khoản Cô dâu ♥ Chú rể qua `/to-chuc-dam-cuoi/ket-noi/{token}` ([`join-invite.blade.php`](resources/views/client/pages/wedding/join-invite.blade.php)) có heartbeat đồng bộ trực tuyến; Link Điều phối ngày cưới & Tra bàn 3D công khai `/to-chuc-dam-cuoi/chia-se/{token}` ([`share-runsheet.blade.php`](resources/views/client/pages/wedding/share-runsheet.blade.php), `noindex, nofollow`, hỗ trợ in A4 và **ẩn 100% Ngân sách & Sổ tiền mừng**); đồng bộ 1 chạm khách RSVP & tiền mừng QR từ Thiệp Cưới Online Mây Hẹn, Sổ tiền mừng & vàng cưới đối soát Thu–Chi, xuất lịch `.ics`; thêm trang SEO Hướng Dẫn 6 Bước `/to-chuc-dam-cuoi/huong-dan` ([`tutorial.blade.php`](resources/views/client/pages/wedding/tutorial.blade.php), đã thêm vào `SitemapGeneratorService` `872` URL), bổ sung alias `saveNow: save` trong [`tool-draft.js`](public/assets/client/js/common/tool-draft.js) (đồng thời trị dứt lỗi submit nháp cho cả `/to-chuc-dam-cuoi`, `/bat-tu` và `/xem-tuoi-vo-chong`), cùng giao diện Quiet Luxury zero-reload tại [`workspace.blade.php`](resources/views/client/pages/wedding/workspace.blade.php), [`wedding-journey.css`](public/assets/client/css/pages/wedding-journey.css), [`wedding-journey.js`](public/assets/client/js/pages/wedding-journey.js).
  - *Kiểm thử*: `php artisan migrate` DONE, `node --check` PASS, CSS braces `346/346` balanced, `vendor/bin/pint --dirty` PASS, [`WeddingPlanner3DCollaborationTest.php`](tests/Feature/WeddingPlanner3DCollaborationTest.php) + `WeddingVendorManagementTest` + `WeddingPlannerAndBudgetTest` **20/20 PASS**.
- **2026-12-07 — Xây Dựng Phân Hệ Cửa Hàng Phụ Kiện Cưới Affiliate (`/shop` & `/admin/shop`) Ẩn 100% Link Shopee, Chuẩn Schema Product & `sitemap-shop.xml`**:
  - *CSDL (`SafeMigrationHelper`), Bảo mật Affiliate & Nén ảnh WebP cục bộ 1:1*: Tạo & chạy migration [`2026_12_07_220000_create_shop_affiliate_tables.php`](database/migrations/2026_12_07_220000_create_shop_affiliate_tables.php) (`shop_categories`, `shop_products`, `shop_outbound_clicks`); Models [`ShopCategory.php`](app/Models/ShopCategory.php), [`ShopProduct.php`](app/Models/ShopProduct.php) (`$hidden = ['affiliate_url']`, tự sinh `public_code` & `discount_percent`, payload Xem nhanh 0 rò rỉ link ngoài), [`ShopOutboundClick.php`](app/Models/ShopOutboundClick.php); [`ShopImageService.php`](app/Services/Shop/ShopImageService.php) hỗ trợ Upload file, Dán ảnh trực tiếp `Ctrl+V` từ Clipboard và Tải ảnh từ URL ngoài (chống SSRF) tự cắt/đóng khung `1:1` nén sang WebP `800×800` & `400×400` lưu tại `public/assets/client/images/shop/`; nạp 8 danh mục cưới thực chiến qua [`ShopInitialCategorySeeder.php`](database/seeders/ShopInitialCategorySeeder.php).
  - *Cơ chế ẩn link Shopee tuyệt đối & Giao diện Mobile-First mật độ cao (`/shop`, `/shop/danh-muc/{categorySlug}`, `/shop/{productSlug}`, `POST /shop/di/{publicCode}`)*: [`ShopController.php`](app/Http/Controllers/Client/ShopController.php) không bao giờ xuất chuỗi `shopee.vn`/`s.shopee.vn` ra HTML/JS/JSON-LD; mọi nút mua dùng `<form method="POST" action="/shop/di/{publicCode}" target="_blank">` giữ nguyên thao tác chạm tự nhiên để mở thẳng ứng dụng Shopee trên điện thoại, ghi thống kê click theo vị trí nút (`grid_card`, `quick_view`, `detail_hero`, `sticky_bar`, `bundle_rail`) có khử bot & chống đúp 12s rồi trả `302` kèm `X-Robots-Tag: noindex, nofollow, noarchive` + `Referrer-Policy: no-referrer` (truy cập `GET /shop/di/{code}` quay về trang chi tiết SP); giao diện Pure Vanilla [`shop.css`](public/assets/client/css/pages/shop.css) (`mayhen_shop_*`) & [`shop.js`](public/assets/client/js/pages/shop.js) gồm dải Pill danh mục có ảnh, chip lọc 1 chạm, lưới 2 cột Mobile / 5 cột Desktop, ngăn kéo Xem nhanh, trang chi tiết 3 cột kín (Gallery + Chốt đơn/Voucher/Thông số + Hộp Kinh nghiệm cưới & Mua kèm 1 chạm) và Thanh mua ghim đáy Mobile (`Sticky Buy Bar`); gắn lối vào trên Header, Mega-Menu, Mobile Drawer, Footer và `/to-chuc-dam-cuoi`.
  - *Quản trị sản phẩm siêu tốc (`/admin/shop` & `/admin/shop/categories`) + SEO Schema & `sitemap-shop.xml`*: Xây dựng [`AdminShopController.php`](app/Http/Controllers/Admin/AdminShopController.php), [`SaveShopProductRequest.php`](app/Http/Requests/Admin/SaveShopProductRequest.php), [`SaveShopCategoryRequest.php`](app/Http/Requests/Admin/SaveShopCategoryRequest.php), [`admin/pages/shop/index.blade.php`](resources/views/admin/pages/shop/index.blade.php), [`form.blade.php`](resources/views/admin/pages/shop/form.blade.php), [`categories.blade.php`](resources/views/admin/pages/shop/categories.blade.php), [`public/assets/admin/css/pages/shop.css`](public/assets/admin/css/pages/shop.css) & [`shop.js`](public/assets/admin/js/pages/shop.js) (4 KPI hoa hồng + Top 5 SP hút click, sửa nhanh Giá/Link Shopee/Ẩn-Hiện/Hot ngay trên bảng, nhân bản 1 chạm, nhập/xuất CSV, dán ảnh `Ctrl+V` nén WebP và điền nhanh Meta SEO + Google SERP Preview); xây dựng [`ShopSeoSchemaService.php`](app/Services/Shop/ShopSeoSchemaService.php) (`BreadcrumbList` + `Product` + `Offer` số nguyên VND + `Review` biên tập, `CollectionPage` + `ItemList`) và mở rộng [`SitemapGeneratorService.php`](app/Services/SitemapGeneratorService.php), [`SitemapController.php`](app/Http/Controllers/Client/SitemapController.php), [`public/robots.txt`](public/robots.txt) sinh tệp tĩnh riêng `public/sitemap-shop.xml`.
  - *Kiểm thử*: `php artisan migrate` & `ShopInitialCategorySeeder` DONE, `mayhen:optimize-assets` DONE, `node --check` PASS, CSS braces balanced, `vendor/bin/pint --dirty` PASS, [`ShopAffiliateSystemTest.php`](tests/Feature/ShopAffiliateSystemTest.php) + `SitemapIndexArchitectureTest` + `SeoPagesAndDocsIntegrityTest` + `SeoRobotsPolicyTest` + `HomepagePageSpeedOptimizationTest` **26/26 PASS (1.724 assertions)**.
