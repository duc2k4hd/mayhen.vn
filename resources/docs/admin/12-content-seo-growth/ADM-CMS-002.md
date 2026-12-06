---
id: ADM-CMS-002
title: "Quản Trị SEO, 6 Sitemap XML Tĩnh, Banner MXH 1200×600 & Trình Quản Lý Tài Liệu (/admin/seo)"
category: "Nội dung, SEO & Tài liệu"
summary: "Hướng dẫn SOP vận hành Trung Tâm Điều Hành SEO (/admin/seo): kiểm tra bảng Sức Khỏe SEO toàn site, quản lý Redirect 301/302 chống vòng lặp, bật/tắt và xuất 6 tệp XML Sitemap tĩnh vào /public, cấu hình Banner Open Graph 1200×600 cho từng trang SEO và quản lý Docs Manager."
reader: "PER-ADM-01 (Super Admin & SEO Lead)"
order: 2
updated_at: "2026-12-06"
tags: [admin, seo, sitemap-xml, sitemap-culture, social-banner-1200x600, redirect-301, docs-manager, google-search-console]
mapped_page: "ADM-SEO-PAGE"
mapped_route: "admin.settings.seo"
risk_level: "MEDIUM"
required_role: "manager"
---

# Quản Trị SEO, 6 Sitemap XML Tĩnh, Banner MXH 1200×600 & Docs Manager

> [!IMPORTANT]
> **Route màn hình:** `GET /admin/seo` (hoặc `GET /admin/settings/seo`) và `GET /admin/docs-manager` (Trình quản lý tài liệu Markdown Client & Admin).

![Giao diện Quản trị SEO & Sitemap XML trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-002-step-1.png)
*Trung Tâm Điều Hành SEO (`/admin/seo`): Theo dõi Điểm Sức Khỏe SEO, số tuyến Redirect 301/302 đang hoạt động và nút Tái Tạo Sitemap XML nhanh.*

---

## 1. Kiến Trúc Sitemap Index & 6 Tệp XML Sitemap Con Tĩnh (`/public/*.xml`)

Mây Hẹn sử dụng kiến trúc **Sitemap Index (`/sitemap.xml`)** trỏ tới **6 tệp Sitemap con chuyên biệt**, được xuất trực tiếp thành file `.xml` vật lý trong thư mục `/public` (phục vụ Googlebot với `0ms PHP`, đồng thời hỗ trợ `ETag` / `304 Not Modified`):

| Tệp XML Sitemap | Phạm vi URL lập chỉ mục (`index, follow`) | Nguyên tắc loại trừ bắt buộc |
| :--- | :--- | :--- |
| **`/sitemap-pages.xml`** | Trang chủ, Kho Mẫu Thiệp, Tạo Thiệp AI, 10 Danh mục Thiệp Sự Kiện, `/cong-cu`, `/dam-cuoi-online`, `/slide-trinh-chieu-dam-cuoi`, `/quan-ly-khach-moi-rsvp`, 13 Công cụ & chuyên đề, 16 Nhóm tính cách MBTI, `/community`, `/reels`, Chính sách & Trang CMS công khai | Loại trừ `/mau-thiep/{slug}`, các trang con ngày/năm `/lich-am/*`, toàn bộ `/community/*` & `/reels/*`, trang đăng nhập/thanh toán/thiệp riêng |
| **`/sitemap-blog.xml`** | Toàn bộ bài viết Cẩm Nang Cưới (`/cam-nang-cuoi/{slug}`) có trạng thái `published` | Tự động loại trừ bài `draft` / chưa đến giờ xuất bản |
| **`/sitemap-news.xml`** | Trang Tin Tức (`/tin-tuc`) và toàn bộ bản tin `published` (`/tin-tuc/{slug}`) | Loại trừ bản tin nháp |
| **`/sitemap-docs.xml`** | Trang chủ `/docs` và **100% tài liệu Client Docs** trong `resources/docs/client/` | **Tuyệt đối không** chứa bất kỳ bài Admin SOP nào (`/admin/docs/*`) |
| **`/sitemap-tarot.xml`** | 5 trang chính Tarot (`/tarot`, `/tarot/tinh-yeu`, `/tarot/hom-nay`, `/tarot/celtic-cross`, `/tarot/78-la-bai`) + trọn bộ **78 trang lá bài Rider–Waite–Smith** | Loại trừ phiên trải bài cá nhân `/tarot/ket-qua/*` |
| **`/sitemap-culture.xml`** | Thư viện **64 Quẻ Kinh Dịch** (`/gieo-que/64-que` + 64 trang `/gieo-que/que/{slug}`) và trọn bộ **120 Tổ Hợp Cao Ly Đầu Hình** (`/cao-ly-dau-hinh/{slug}`) | Loại trừ hồ sơ gieo quẻ cá nhân `/gieo-que/ket-qua/*` |

![Khu vực cài đặt bật tắt và xuất 6 tệp Sitemap XML tĩnh vào thư mục /public](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-002-step-4.webp)
*Khối Cài Đặt & Xuất Sitemap XML Tĩnh (`/admin/seo`): Cho phép bật/tắt từng nhóm Sitemap, xem dung lượng KB thực tế, thời gian cập nhật gần nhất và xuất lại toàn bộ file `.xml` chỉ với 1 chạm.*

---

## 2. Quản Lý Banner Mạng Xã Hội 1200×600 Độc Lập Cho Từng Trang SEO

![Khu vực quản lý Banner Social Open Graph 1200x600 cho từng trang SEO và công cụ](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-002-step-5.webp)
*Quản lý Banner Social 1200×600 (`SocialBannerService`): Cài đặt ảnh chia sẻ Zalo/Facebook/X riêng cho từng trang chính (Trang chủ, Cộng Đồng, Reels, Đám Cưới 3D, Slide 16:9, Quản lý RSVP...) và từng công cụ.*

- Khi tải ảnh mới lên, hệ thống tự động căn giữa (`center-crop`) về đúng kích thước **`1200×600px`**, nén **WebP**, xóa tệp cũ không còn dùng và đồng bộ 2 chiều với trang quản trị công cụ tương ứng (`0 DB query` trên trang khách).

---

## 3. Quản Lý Chuyển Hướng 301/302 & Trình Quản Lý Tài Liệu (`/admin/docs-manager`)

![Bảng cấu hình Redirect 301 và Sitemap XML từng nhóm](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-002-step-3.png)
*Quản lý Redirect 301/302 tích hợp kiểm tra vòng lặp vô tận (`SeoService::detectLoop`) để bảo toàn sức mạnh SEO khi thay đổi đường dẫn cũ.*

![Giao diện Trình Quản Lý Tài Liệu Docs Manager trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-002-step-2.png)
*Trình Quản Lý Tài Liệu (`/admin/docs-manager`): Quản lý tập trung Client Docs (`resources/docs/client/`) và Admin SOP (`resources/docs/admin/`), hỗ trợ biên tập Markdown kèm Live Preview và tự làm mới cache Docs.*

### Checklist SOP sau khi thêm trang SEO hoặc viết bài Docs mới
1. Vào `/admin/seo` bấm **Tái Tạo Sitemap XML** (hoặc **Lưu Cài Đặt & Xuất File .XML Ra `/public`**) để cập nhật ngay 6 tệp `.xml` vật lý.
2. Kiểm tra bảng **Thanh Tra Sức Khỏe SEO** đảm bảo các trang trọng yếu đều đạt **Tốt 100%** (đủ Title chuẩn độ dài, Description 120–160 ký tự, Canonical và ảnh Open Graph).
3. Kiểm tra `/robots.txt` xác nhận có đầy đủ dòng `Sitemap: https://mayhen.vn/sitemap.xml` và không vô tình chặn tài nguyên CSS/JS/WebP.
