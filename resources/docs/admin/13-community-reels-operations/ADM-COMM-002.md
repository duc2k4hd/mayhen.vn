---
id: ADM-COMM-002
title: "Vận Hành & Kiểm Duyệt Reels Khoảnh Khắc Cưới (/reels): Hạn Mức Plus/Pro, Trần Ngầm Đối Tác & Kiểm Tra Video MP4"
category: "Vận hành Cộng Đồng & Reels"
summary: "Sổ tay SOP nội bộ quản trị phân hệ Reels Khoảnh Khắc Cưới (/reels): tiêu chuẩn kiểm duyệt ảnh WebP (1-6 ảnh) và video MP4 dưới 60 giây (hộp mvhd), ma trận hạn mức Plus/Pro và trần bảo vệ băng thông ngầm 100 video/tháng cho Đối tác Cộng Đồng."
reader: "PER-ADM-01 / PER-ADM-02 (Quản trị viên Hệ thống & Kiểm duyệt Media)"
order: 2
updated_at: "2026-12-06"
tags: [admin, reels, khoanh-khac-cuoi, video-mp4, mvhd, han-muc-video, kiem-duyet-media, sop]
mapped_page: "ADM-REELS-OPS"
mapped_route: "reels.index"
risk_level: "MEDIUM"
required_role: "manager"
---

# Vận Hành & Kiểm Duyệt Reels Khoảnh Khắc Cưới (`/reels`)

> [!IMPORTANT]
> **Tài liệu nội bộ (Admin Only):** Bài viết này chứa thông số giới hạn kỹ thuật nội bộ của phân hệ `/reels`. **Tuyệt đối không chia sẻ** con số trần bảo vệ băng thông ngầm ra giao diện khách hàng, email CSKH hay tài liệu Client Docs.

![Giao diện vận hành Reels Khoảnh Khắc Cưới trên Desktop](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-002-step-1.webp)
*Trang Reels Khoảnh Khắc Cưới (`/reels`): Không gian trình chiếu dọc video ngắn dưới 60 giây và bộ 1–6 ảnh cưới sắc nét.*

---

## 1. Ma Trận Hạn Mức Đăng Video Ngắn & Quy Tắc Bảo Mật Nội Bộ

Toàn bộ hạn mức đăng video trong tháng được kiểm soát tập trung tại `ReelQuotaService` (`config/reels.php`):

| Nhóm tài khoản | Đăng Bộ Ảnh Cưới (1–6 ảnh WebP) | Hạn mức Video MP4 (≤ 60 giây) / tháng | Thông điệp hiển thị cho khách hàng |
| :--- | :--- | :--- | :--- |
| **Free / Premium** | Được phép đăng | `0` (chỉ đăng ảnh cưới) | Nâng cấp Plus/Pro hoặc Gói Đối Tác để đăng video |
| **Gói Thiệp Plus** | Được phép đăng | **10 video / tháng** | Hiển thị rõ số lượt còn lại trên 10 video/tháng |
| **Gói Thiệp Pro VIP** | Được phép đăng | **30 video / tháng** | Hiển thị rõ số lượt còn lại trên 30 video/tháng |
| **Đối Tác Cộng Đồng đang hoạt động** | Được phép đăng | **Trần bảo vệ kỹ thuật ngầm: `100` video / tháng** (`partner_stealth_cap`) | Hiển thị là **"Không giới hạn"** — **TUYỆT ĐỐI KHÔNG** để lộ con số `100` ra UI/JSON/Client Docs |

> [!CAUTION]
> **Chính sách Zero-Leak đối với trần bảo vệ `100` video/tháng:**
> - Con số `100` chỉ dùng ở tầng backend để bảo vệ dung lượng lưu trữ và băng thông máy chủ khỏi hành vi spam/tấn công upload tự động.
> - Nếu Đối tác thật có nhu cầu đăng vượt ngưỡng kỹ thuật này cho chiến dịch truyền thông hợp lệ, CSKH báo lên Super Admin kiểm tra log lưu trữ và hỗ trợ mở rộng thủ công, **không trả lời lộ ngưỡng cứng 100**.

---

## 2. Cơ Chế Kiểm Tra Media Phía Server (`ReelMediaService`)

Để đảm bảo tốc độ tải mượt mà trên 4G và không phụ thuộc cài đặt FFmpeg trên shared hosting/VPS:

1. **Bộ Ảnh Cưới (`media_type = photo`):**
   - Cho phép tải từ **1 đến 6 ảnh** mỗi bài (`JPG`, `PNG`, `WebP`).
   - Máy chủ tự động giải mã ảnh thật (chống tệp giả mạo đuôi), nén chuẩn **WebP cục bộ** và sinh ảnh thumbnail phục vụ lướt danh sách tức thì.
2. **Video Cưới Ngắn (`media_type = video`):**
   - Chấp nhận định dạng `MP4` / `MOV` với thời lượng tối đa **60 giây**.
   - `ReelMediaService` đọc trực tiếp cấu trúc nhị phân **hộp `mvhd` (Movie Header Box)** bên trong file MP4 để tính chuẩn xác `duration / timescale` ngay bằng PHP thuần — từ chối mọi tệp video quá 60 giây hoặc file hỏng trước khi lưu lên ổ đĩa.
3. **Kiểm tra nội dung văn bản & liên kết:**
   - Áp dụng bộ lọc `NoProfanity` cho tiêu đề, mô tả, bình luận và `CommunityLinkSecurityService` để chặn toàn bộ liên kết lạ/độc hại.

---

## 3. Quy Trình Kiểm Duyệt Nội Dung & Xử Lý Vi Phạm

![Trung tâm Kiểm duyệt Nội dung và Báo cáo vi phạm trên Admin](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-002-step-2.webp)
*Trung tâm Kiểm duyệt (`/admin/moderation`): Theo dõi các nội dung người dùng tạo (UGC), báo cáo vi phạm và nhật ký xử lý tập trung.*

Khi phát hiện video/ảnh vi phạm bản quyền, sai chủ đề cưới hỏi hoặc bình luận phản cảm trên `/reels`:
1. Đăng nhập tài khoản quyền `admin` hoặc `manager` để hiển thị quyền xóa trực tiếp trên từng Reel và bình luận vi phạm.
2. Gỡ bỏ Reel vi phạm (`DELETE /reels/items/{uuid}`) — hệ thống đồng thời dọn dẹp tệp media cục bộ tương ứng để tránh tạo file rác mồ côi.
3. Kiểm tra thêm tại `/admin/media/orphans` định kỳ hàng tháng để giữ dung lượng đĩa sạch gọn.

---

## 4. Chính Sách SEO & Bảo Vệ Crawl Budget Cho `/reels`

- **CHỈ URL gốc sạch `/reels`** được gắn `index, follow`, schema `CollectionPage` + `ItemList` và xuất hiện trong `/sitemap-pages.xml`.
- Mọi URL xem từng reel cụ thể (`/reels/xem/{slug}`) và mọi URL có tham số lọc (`/reels?media_type=video`, `/reels?category=...`) đều trả `noindex, follow` kèm `<link rel="canonical" href="https://mayhen.vn/reels">`.
- Các endpoint cá nhân và JSON nội bộ (`/reels/cua-toi`, `/reels/da-luu`, `/reels/feed`, `/reels/items/*`) đều bị chặn trong `public/robots.txt` và trả `X-Robots-Tag: noindex, nofollow`.
