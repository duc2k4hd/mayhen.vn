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
  - Thanh toán: Hệ thống cổng thanh toán kép **SePay & TinoPay (VietQR)** quản lý song song tại `/admin/settings/banking`, chuyển đổi tức thì qua `active_gateway` + bảo vệ kiểm tra sức khỏe & hạn mức trước khi hiển thị mã QR (`Pre-QR Health & Quota Guard` tự báo **Thanh toán tạm thời bảo trì** khi hết hạn mức hoặc lỗi).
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
- **Thanh toán Kép SePay & TinoPay (VietQR)**: Giữ nguyên 100% luồng SePay truyền thống song song TinoPay (hỗ trợ Tài khoản ảo VA), tick chọn cổng hoạt động tại `/admin/settings/banking` mà không mất cấu hình cổng kia; tích hợp bảo vệ 5 tầng + thăm dò sức khỏe API có cache 90 giây trước khi hiện QR cho cả 2 cổng (hễ hết hạn mức hoặc gặp lỗi 401/402/403/5xx/mất kết nối đều tự ẩn QR và báo **Thanh toán tạm thời bảo trì** trước khi khách chuyển khoản), Cron vớt đơn lỡ webhook & tự gỡ gói hết hạn (`mayhen:sync-plan-expirations`), Đối soát 5 điểm trên Admin.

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
- **Kiến trúc 6 XML Sitemap Tĩnh (`public/sitemap*.xml`, `871` URL)**: `sitemap.xml` (index) → `sitemap-pages.xml`, `sitemap-blog.xml`, `sitemap-news.xml`, `sitemap-docs.xml`, `sitemap-tarot.xml`, `sitemap-culture.xml` (64 quẻ Kinh Dịch + 120 Cao Ly). Giữ chặt chính sách `noindex` cho `/mau-thiep/{slug}`, `/lich-am/*`, `/community/*`, `/reels/*`, `/dam-cuoi-online/*`, `/tao-thiep*`, `/tai-khoan*`.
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
- **2026-12-08 — Xây dựng Đồ Thị Tri Thức Mã Nguồn Graphify (Code AST Knowledge Graph)**:
  - Thiết lập [`.graphifyignore`](.graphifyignore) lọc gọn chỉ giữ mã nguồn viết tay (`1.852` tệp `.php/.js/.css/.json/.mjs`, bỏ ảnh/nhạc/docs/skill/bundle biên dịch) và xây dựng hoàn chỉnh đồ thị tại `graphify-out/` (`13.093` nodes · `33.901` edges · `970` communities đã đặt nhãn ngữ nghĩa, `0` import cycles, `0` token LLM): [`graphify-out/graph.html`](graphify-out/graph.html) (chế độ tổng hợp 970 cụm cộng đồng + 3.129 cạnh liên cụm), [`graphify-out/GRAPH_REPORT.md`](graphify-out/GRAPH_REPORT.md), [`graphify-out/graph.json`](graphify-out/graph.json) và `manifest.json` hỗ trợ cập nhật tăng dần (`graphify update .`) và truy vấn tức thì (`graphify def/callers/callees/chain/query`).
- **2026-12-08 — Cài đặt Archify v3.3.5 & Khởi tạo Bộ 5 Sơ đồ Kiến trúc HTML Tương tác (Drilldown Suite)**:
  - Cài đặt skill `archify` và `archify-pr` v3.3.5 vào `.agents/skills/` (`archify doctor`: 28/28 `[ok]`) và xây dựng trọn bộ 5 sơ đồ HTML độc lập có chứng cứ mã nguồn gắn commit `ad30c5b7e14dbfc03878bf72d774c6996c505b9a` (67 tham chiếu mã nguồn đã xác minh) tại `.archify/architecture-mayhen-full-20261208-110000/`: [`mayhen-overview.html`](.archify/architecture-mayhen-full-20261208-110000/mayhen-overview.html) (`architecture`, liên kết drilldown tới 4 sơ đồ con), [`mayhen-sepay-checkout.html`](.archify/architecture-mayhen-full-20261208-110000/mayhen-sepay-checkout.html) (`sequence`), [`mayhen-wedding-rsvp-workflow.html`](.archify/architecture-mayhen-full-20261208-110000/mayhen-wedding-rsvp-workflow.html) (`workflow` v2), [`mayhen-core-erd.html`](.archify/architecture-mayhen-full-20261208-110000/mayhen-core-erd.html) (`erd`, 9 bảng lõi 3×3) và [`mayhen-metaverse-ai-dataflow.html`](.archify/architecture-mayhen-full-20261208-110000/mayhen-metaverse-ai-dataflow.html) (`dataflow`). Cả 5 sơ đồ đều đạt 4/4 cổng kiểm định tự động (`validate`, `deliver`, `check`, `browser-check`), 0 lỗi, 0 cảnh báo.
- **2026-12-08 — Hệ Thống Cổng Thanh Toán Kép SePay & TinoPay + Bảo Vệ Hạn Mức & Lỗi Trước Khi Hiển Thị Mã QR**:
  - *Kiến trúc đa cổng độc lập (`sepay` ↔ `tinopay`)*: Nâng cấp [`TinoPayGatewayService.php`](app/Services/Payments/TinoPayGatewayService.php) quản lý song song 2 hồ sơ độc lập (`sepay` và `tinopay`, giữ [`SepayGatewayService.php`](app/Services/Payments/SepayGatewayService.php) là adapter tương thích), tách cấu hình `payment` / `sepay` / `tinopay` tại [`config/services.php`](config/services.php), [`.env.example`](.env.example), [`phpunit.xml`](phpunit.xml) và `storage/app/settings/banking.json`. Giữ nguyên toàn bộ luồng SePay (`img.vietqr.io` + `qr.sepay.vn` fallback, SePay API v1/v2, `Authorization: Apikey`/HMAC webhook) song song TinoPay (dùng endpoint ảnh QR chính thức `https://api.tino.vn/vietqr/img` với `bank`, `acc` ưu tiên Tài khoản ảo VA `963988U7YR76`, `template` chuẩn `compact|standee|qronly`, `amount`, `des`, `holder`, `shop=Hộ kinh doanh Thiệp cưới online Mây Hẹn` kèm fallback `img.vietqr.io`; Webhook `ALLPAY-TOKEN` / `Apikey` / `Bearer`, `GET /api/transactions` Bearer). Tách 2 endpoint webhook độc lập tại [`routes/web.php`](routes/web.php) & [`CheckoutController.php`](app/Http/Controllers/Client/CheckoutController.php) (`POST /api/payments/sepay/webhook` xác thực riêng theo cấu hình SePay kèm fallback an toàn cho TinoPay; `POST /api/payments/tinopay/webhook` xác thực riêng theo cấu hình TinoPay) để đơn cũ/mới của cả 2 cổng chốt tiền bình thường không xung đột.
  - *Bảo vệ Fail-Closed 5 tầng & Thăm dò Sức khỏe Trước Khi Hiện QR (`Pre-QR Health & Quota Guard`)*: Áp dụng cho **cả SePay và TinoPay** tại `getPaymentAvailability()` & `runCachedGatewayPreflight()` (cache khỏe 90 giây tránh chậm trang; mạch ngắt độc lập từng cổng `mayhen_payment_circuit_{sepay|tinopay}`). Khi cổng đang chọn hết hạn mức tháng, nhận HTTP `402`/từ khóa hết quota, hoặc gặp **bất kỳ lỗi nào khác** (`401`/`403`/`429`/`5xx`/JSON lỗi/timeout kết nối), hệ thống tự động ngắt mạch, ẩn toàn bộ mã QR & STK và trả về HTTP `503` kèm thông báo **Thanh toán tạm thời bảo trì** trước khi hiện mã QR trên cả 3 luồng Gói Plus/Pro ([`checkout.blade.php`](resources/views/client/pages/checkout.blade.php), [`checkout.js`](public/assets/client/js/pages/checkout.js)), Cộng đồng ([`CommunityPaymentService.php`](app/Services/Community/CommunityPaymentService.php), [`community-checkout.blade.php`](resources/views/client/pages/community-checkout.blade.php)) và Metaverse 3D ([`MetaverseCommerceService.php`](app/Services/Metaverse/MetaverseCommerceService.php)), đồng thời vẫn chốt các giao dịch webhook hợp lệ khách đã chuyển trước đó.
  - *Giao diện Quản trị & Đồng bộ nhãn động*: Nâng cấp [`banking.blade.php`](resources/views/admin/pages/settings/banking.blade.php), [`settings.css`](public/assets/admin/css/pages/settings.css), ES Module [`banking-settings.js`](public/assets/admin/js/pages/banking-settings.js) và [`Admin\SettingController.php`](app/Http/Controllers/Admin/SettingController.php) (có 2 thẻ radio tick chọn **Sử dụng SePay** / **Sử dụng TinoPay**, lưu độc lập cả 2 hồ sơ không mất token cũ, tương thích ngược payload phẳng cũ, nút kiểm tra riêng **SePay API** & **TinoPay API**, công tắc Pre-QR Preflight & Bảo trì thủ công, nút gỡ bảo trì và xem trước VietQR tự đổi theo cổng); đồng bộ nhãn cổng động trên [`Admin\OrderController.php`](app/Http/Controllers/Admin/OrderController.php), [`orders/show.blade.php`](resources/views/admin/pages/orders/show.blade.php), [`OrderSettlementService.php`](app/Services/OrderSettlementService.php), [`SyncPlanExpirationsCommand.php`](app/Console/Commands/SyncPlanExpirationsCommand.php) và các trang Client.
  - *Chuẩn hóa thống nhất cấu trúc mã thanh toán khớp TinoPay (`Tiền tố MH` + `hậu tố 6–10 ký tự chữ & số`)*: Bổ sung bộ sinh mã tập trung `generatePlanOrderCode()` & `generateScopedOrderCode()` tại [`TinoPayGatewayService.php`](app/Services/Payments/TinoPayGatewayService.php) dùng chung cho [`Order.php`](app/Models/Order.php), [`CheckoutController.php`](app/Http/Controllers/Client/CheckoutController.php), [`config/community.php`](config/community.php), [`CommunityPaymentService.php`](app/Services/Community/CommunityPaymentService.php), [`CommunityController.php`](app/Http/Controllers/Client/CommunityController.php) và [`MetaverseCommerceService.php`](app/Services/Metaverse/MetaverseCommerceService.php) để 100% đơn của cả 5 phân hệ đều bắt đầu bằng `MH` + hậu tố 8–10 ký tự `[A-Z0-9]` không đụng nhau (`MH` + 10 ký tự loại trừ `PT|SB|GF|MC` cho Gói Plus/Pro; `MHPT` + 6 cho Tin lẻ Cộng đồng; `MHSB` + 6 cho Đối tác 299k; `MHGF` + 6 cho Quà 3D; `MHMC` + 6 cho MC 3D), đồng thời giữ 100% tương thích ngược webhook cho mã cũ `CMPT*`/`CMSB*`/`MVGF*`/`MVMC*`.
  - *Kiểm thử*: `node --check` 4/4 JS PASS, `vendor/bin/pint --dirty` PASS, 5 bộ test thanh toán & webhook (`TinoPayGatewayAndQuotaMaintenanceTest` **10/10**, `CheckoutAuthorizationTest`, `CheckoutAndBillingWebhookDeepTest`, `SepayCheckoutAndAdminReconcileTest`, `FinancialAndPaymentIntegrityTest`) **75/75 PASS (499 assertions)** cùng `AdminSettingTest`, `AdminOrderTest`, `AdminOrderRefundAndRenewalTest` **100% PASS**.
