---
id: ADM-CMS-003
title: "Trung Tâm Quản Trị 10 Công Cụ (/admin/tools-hub), AI Insights .JSONL, Banner MXH 1200×600 & Lưu Trữ 6 Tháng"
category: "Nội dung, SEO & Tài liệu"
summary: "Hướng dẫn quản trị hệ sinh thái 10 công cụ văn hóa – tâm lý trên Mây Hẹn (/admin/tools-hub và 10 route /admin/{moduleSlug} gồm cả /admin/personality): theo dõi KPI, xuất bộ dữ liệu AI-Ready .JSONL, quản lý Banner chia sẻ mạng xã hội chuẩn 1200×600px và vận hành cron dọn dữ liệu quá hạn 6 tháng."
reader: "PER-ADM-01 (Quản trị viên Hệ thống & SEO/Growth)"
order: 3
updated_at: "2026-11-28"
tags: [admin, tools-hub, 10-cong-cu, personality, ai-insights, jsonl, social-banner, og-image, retention, cookie-consent]
mapped_page: "ADM-TOOLS-HUB-PAGE"
mapped_route: "admin.tools_hub.index"
risk_level: "MEDIUM"
required_role: "admin"
---

# Trung Tâm Quản Trị 10 Công Cụ, AI Insights & Banner Mạng Xã Hội

> [!IMPORTANT]
> **Route tổng quan:** `GET /admin/tools-hub` (`admin.tools_hub.index`) và 10 trang quản trị độc lập `/admin/family-tree`, `/admin/iching`, `/admin/tuvi`, `/admin/numerology`, `/admin/tarot`, `/admin/calendar`, `/admin/bazi`, `/admin/marriage-compatibility`, `/admin/wedding-journey`, `/admin/personality`.

![Trung Tâm Quản Trị Hệ Sinh Thái 10 Công Cụ trên Admin Desktop](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-1.png)
*Trung Tâm Quản Trị (`/admin/tools-hub`): Giám sát tổng quan lượt sử dụng, nhật ký hoạt động, Cookie Consent và kho lưu trữ 6 tháng của cả 10 công cụ.*

---

## 1. Quản Trị Toàn Diện 10 Công Cụ (`/admin/tools-hub`) & 10 Phân Hệ Độc Lập

- Truy cập **`/admin/tools-hub`** để xem KPI tổng quan toàn bộ **10 công cụ**, nhật ký hành vi ẩn danh (`user_activity_logs`), bằng chứng đồng ý Cookie (`user_cookie_consents`) và kho lưu trữ 6 tháng (`tool_retention_archives`).
- Mở từng phân hệ chuyên sâu trực tiếp từ menu quản trị:
  - **Tử Vi – Thiên Mệnh (`/admin/tuvi`)**, **Bát Tự (`/admin/bazi`)**, **Thần Số Học (`/admin/numerology`)**, **Tarot (`/admin/tarot`)**, **Kinh Dịch (`/admin/iching`)**
  - **Gia Phả Online (`/admin/family-tree`)**, **Vạn Niên Lịch (`/admin/calendar`)**, **Cao Ly / Xem Tuổi (`/admin/marriage-compatibility`)**
  - **Xem Ngày & Kế Hoạch Cưới (`/admin/wedding-journey`)** và **Tính Cách MBTI & Big Five (`/admin/personality`)**

![Màn hình quản trị chi tiết phân hệ Tử Vi Đẩu Số trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-2.png)
*Trang quản trị Tử Vi (`/admin/tuvi`): Kiểm tra danh sách lá số, trạng thái ẩn danh và thu hồi link chia sẻ nếu cần.*

![Màn hình quản trị chi tiết phân hệ Tính Cách MBTI và Big Five trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-3.png)
*Trang quản trị Tính Cách (`/admin/personality`): Theo dõi bài test 32/64/96 câu, Big Five IPIP-50 và thống kê nhóm tính cách cặp đôi.*

![Màn hình quản trị chi tiết phân hệ Gia Phả Online trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-4.png)
*Trang quản trị Gia Phả (`/admin/family-tree`): Quản lý cây phả đồ dòng họ, trạng thái xuất bản công khai/bảo mật.*

![Màn hình quản trị chi tiết phân hệ Hành Trình Cưới và Kế Hoạch Cưới](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-5.png)
*Trang quản trị Hành Trình Cưới (`/admin/wedding-journey`): Giám sát dự án lập kế hoạch đám cưới 3 miền của thành viên.*

![Giao diện Trung tâm Quản trị Công cụ hiển thị trên Mobile](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-6.png)
*Phiên bản Mobile `/admin/tools-hub`: Theo dõi nhanh số liệu từ điện thoại quản trị.*

---

## 2. Xuất Dữ Liệu AI-Ready (`.JSONL` / `.CSV`) & Kho Lưu Trữ 6 Tháng

![Tab AI Insights và xuất bộ dữ liệu JSONL trong Tools Hub](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-7.png)
*Tab AI Insights (`/admin/tools-hub?tab=insights`): Phân tích nhu cầu chủ đề người dùng và tải bộ dữ liệu chuẩn AI `.JSONL` / `.CSV` đã ẩn danh 100%.*

![Tab Kho Lưu Trữ 6 Tháng và chạy tác vụ dọn dữ liệu quá hạn](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-003-step-8.png)
*Tab Kho Lưu Trữ 6 Tháng (`/admin/tools-hub?tab=archives`): Kiểm tra các bản nén ẩn danh và kích hoạt thủ công quy trình tuân thủ Luật 91/2025/QH15.*

- Tác vụ tự động `php artisan mayhen:prune-tools-retention` chạy lúc **02:30 sáng mỗi ngày**: nén bản tóm tắt **không chứa PII**, xóa vĩnh viễn bản ghi chi tiết quá 6 tháng và vô hiệu hóa mọi link chia sẻ liên quan.
- Quản lý Banner chia sẻ mạng xã hội (Open Graph `1200×600px`) tại **`/admin/settings/seo`** hoặc trực tiếp trên từng trang `/admin/{moduleSlug}` của 10 công cụ.
