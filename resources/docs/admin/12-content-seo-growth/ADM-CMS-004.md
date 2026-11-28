---
id: ADM-CMS-004
title: "Trình Quản Lý Tài Liệu Docs Manager (/admin/docs-manager), Biên Tập Live Preview & Trang Tĩnh (/admin/pages)"
category: "Nội dung, SEO & Tài liệu"
summary: "Hướng dẫn sử dụng Trình Quản Lý Tài Liệu Docs Manager (/admin/docs-manager): tìm kiếm toàn bộ tài liệu Client/Admin, tạo mới và chỉnh sửa trực tiếp file Markdown với Live Preview song song, cập nhật cache Docs tự động và quản lý các trang nội dung tĩnh (/admin/pages)."
reader: "PER-ADM-01 / PER-ADM-03 (Quản trị viên Hệ thống & Biên tập Tài liệu)"
order: 4
updated_at: "2026-11-28"
tags: [admin, docs-manager, markdown-editor, live-preview, client-docs, admin-docs, pages]
mapped_page: "ADM-DOCS-MANAGER-PAGE"
mapped_route: "admin.docs_manager.index"
risk_level: "MEDIUM"
required_role: "admin"
---

# Trình Quản Lý Tài Liệu Docs Manager (`/admin/docs-manager`) & Trang Tĩnh (`/admin/pages`)

> [!IMPORTANT]
> **Route màn hình:** `GET /admin/docs-manager` (`admin.docs_manager.index`), `GET /admin/docs` (Cổng đọc Admin SOP) và `GET /admin/pages` (Trang tĩnh & Pháp lý).

---

## 1. Quản Lý Tập Trung Kho Tài Liệu Client & Admin (`/admin/docs-manager`)

**Docs Manager** quét trực tiếp toàn bộ tệp `.md` trong `resources/docs/client/` và `resources/docs/admin/` kèm cấu trúc YAML Frontmatter:

![Danh sách toàn bộ tài liệu Client và Admin trong Docs Manager](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-004-step-1.png)
*Màn hình Docs Manager (`/admin/docs-manager`): Lọc theo không gian (Client / Admin), chuyên mục, từ khóa và xem nhanh số lượng bài viết toàn hệ thống.*

---

## 2. Trình Soạn Thảo Markdown Kết Hợp Live Preview (`/admin/docs-manager/{space}/{category}/{slug}/edit`)

Khi mở bất kỳ bài viết nào để chỉnh sửa (hoặc tạo mới tại `/admin/docs-manager/create`):
- Khung bên trái cho phép sửa YAML Frontmatter (`title`, `order`, `summary`, `tags`, `mapped_route`) và nội dung Markdown.
- Khung bên phải gọi endpoint `POST /admin/docs-manager/preview` để hiển thị tức thì giao diện thực tế (Alert Boxes, Bảng Markdown, Hình ảnh đính kèm, Mục lục TOC).
- Ngay khi bấm **Lưu thay đổi**, hệ thống tự động gọi `DocumentationService::clearCache()` để bài viết cập nhật ngay trên `/docs` và `/admin/docs`.

![Trình soạn thảo Markdown kèm Live Preview trực tiếp trong Docs Manager](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-004-step-2.png)
*Màn hình Chỉnh sửa Tài liệu (`/admin/docs-manager/.../edit`): Sửa nội dung và kiểm tra Live Preview chuẩn giao diện xuất bản ngay tại chỗ.*

---

## 3. Cổng Đọc Sổ Tay Admin (`/admin/docs`) & Trang Nội Dung Tĩnh (`/admin/pages`)

![Cổng đọc Sổ tay Quy trình Vận hành Tiêu chuẩn Admin SOP](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-004-step-3.png)
*Cổng đọc Admin Docs (`/admin/docs`): Nhân sự vận hành, tài chính, CSKH tra cứu quy trình SOP kèm ảnh màn hình thật.*

![Giao diện Quản lý Trang Nội Dung Tĩnh và Pháp Lý trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-004-step-4.png)
*Quản lý Trang Tĩnh (`/admin/pages`): Cập nhật nội dung Điều khoản Dịch vụ, Chính sách Bảo mật và Quy định Cookie.*
