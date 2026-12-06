---
id: ADM-COMM-003
title: "Cấu Hình & Vận Hành AI Đăng Bài Tự Động Cộng Đồng & Reels (/admin/community/auto-publish)"
category: "Vận hành Cộng Đồng & Reels"
summary: "Hướng dẫn SOP chi tiết cấu hình, vận hành và tắt 1 chạm hệ thống AI Đăng Bài Tự Động cho /community và /reels (/admin/community/auto-publish): kết nối mô hình AI từ AI Governance, lịch ngẫu nhiên 3 bài/ngày, nguồn Facebook sạch 0 link ngoài và giám sát Cron mayhen:community-auto-publish."
reader: "PER-ADM-01 (Super Admin & Trưởng nhóm Tăng trưởng)"
order: 3
updated_at: "2026-12-06"
tags: [admin, ai-auto-publish, cron-job, community, reels, facebook-graph, 9router, ai-governance, sop]
mapped_page: "ADM-COMMUNITY-AUTO-PUBLISH"
mapped_route: "admin.community.auto_publish.index"
risk_level: "HIGH"
required_role: "admin"
---

# Cấu Hình & Vận Hành AI Đăng Bài Tự Động (`/admin/community/auto-publish`)

> [!CAUTION]
> **Tài liệu nội bộ tuyệt mật (Super Admin Only):** Hệ thống AI Đăng Bài Tự Động chỉ phục vụ giai đoạn khởi động để tạo nguồn cảm hứng và độ sôi nổi ban đầu cho `/community` và `/reels`. **Tuyệt đối không công bố** tính năng này ra tài liệu Khách hàng (Client Docs) hay giao diện công khai.

![Giao diện điều khiển AI Đăng Bài Tự Động Cộng Đồng và Reels trên Admin](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-003-step-1.webp)
*Bảng điều khiển AI Đăng Bài Tự Động (`/admin/community/auto-publish`): Hiển thị mô hình AI đang kết nối, tiến độ lịch đăng trong ngày, công tắc tổng và nút chạy thử ngay 1 bài.*

---

## 1. Kiến Trúc Kết Nối AI Dùng Chung Từ Phần Huấn Luyện AI

Hệ thống **không yêu cầu nhập lại khóa API riêng**. `AutoPublishSettingsService` đọc trực tiếp cấu hình mô hình AI đang chạy ổn định từ **[Quản lý Trợ lý AI → Tab Quản trị AI (`/admin/ai-chatbot?tab=governance`)](/admin/ai-chatbot?tab=governance)**:

- **Máy chủ AI (`base_url`):** Tự động lấy từ cấu hình `9Router / OpenAI API` đã lưu trong AI Governance.
- **Mô hình viết lại bài (`model`):** Tự động sử dụng đúng mô hình AI trả lời khách hàng đã kiểm thử kết nối thành công.
- Khi cần nâng cấp hoặc đổi mô hình AI, chỉ cần đổi duy nhất tại `/admin/ai-chatbot?tab=governance` — hệ thống Đăng Bài Tự Động sẽ đồng bộ ngay lập tức.

![Trang cấu hình mô hình AI dùng chung tại AI Governance](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-003-step-3.webp)
*Trang Quản trị AI (`/admin/ai-chatbot?tab=governance`): Cấu hình địa chỉ 9Router, khóa API và bấm **Kiểm tra kết nối & Test 2 Mô hình AI ngay** trước khi bật Đăng Tự Động.*

---

## 2. Thiết Lập Nguồn Bài Facebook, Khung Giờ Ngẫu Nhiên & Bộ Lọc Sạch 3 Lớp

![Khu vực cấu hình nguồn Facebook, khung giờ ngẫu nhiên và nhật ký lịch đăng](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-003-step-2.webp)
*Khu vực thiết lập chi tiết trên `/admin/community/auto-publish`: Bật/tắt độc lập từng kênh `/community` và `/reels`, nhập Facebook Page IDs / Graph Access Token, chỉnh khung giờ đăng ngẫu nhiên và theo dõi nhật ký từng khung giờ.*

### Các thông số cấu hình cốt lõi

| Cấu hình | Giá trị khuyến nghị | Tác dụng vận hành |
| :--- | :--- | :--- |
| **Công tắc tổng (`enabled`)** | Mặc định **TẮT (`false`)** | Bật trong giai đoạn đầu gieo mầm; **TẮT 1 chạm** ngay khi cộng đồng đã đông người dùng & đối tác thật |
| **Số bài / ngày mỗi kênh** | `3` bài `/community` + `3` bài `/reels` | Tự động phân bổ ngẫu nhiên thời điểm trong ngày (tránh đăng dồn cùng 1 giờ) |
| **Khung giờ hoạt động (UTC+7)** | `08:00` – `21:30` | Chỉ đăng vào khung giờ tự nhiên của người dùng Việt Nam |
| **Facebook Graph Token & Page IDs** | Tùy chọn (nhập nhiều Page ID mỗi dòng) | `AutoPublishDiscoveryService` tìm bài & ảnh cưới công khai mới nhất, tự khử trùng qua bảng `community_auto_publish_sources` để không bao giờ lấy lặp lại |
| **Tài khoản đăng bài** | Chọn tài khoản biên tập / đối tác mẫu | Đảm bảo hiển thị tự nhiên, sạch sẽ như nội dung biên tập chuẩn |

### Cơ chế làm sạch nội dung 3 lớp (Zero External Link Guarantee)
Trước khi lưu xuống cơ sở dữ liệu công khai, `CommunityAutoPublishService` bắt buộc chạy qua 3 tầng lọc độc lập:
1. **Lớp 1 — Prompt AI biên tập lại hoàn toàn:** AI viết lại nội dung bằng tiếng Việt tự nhiên, giàu cảm xúc cưới hỏi Việt Nam, cấm tuyệt đối sao chép tên miền, đường dẫn, tên trang web khác hoặc lời kêu gọi sang nền tảng khác.
2. **Lớp 2 — Bộ lọc Regex & Sanitizer hậu kiểm:** Xóa triệt để mọi chuỗi `http://`, `https://`, `www.`, tên miền `.com/.vn/.net/...`, đường dẫn Facebook/TikTok/Zalo lạ, email và số điện thoại ngoại lai (kể cả khi AI vô tình sinh ra).
3. **Lớp 3 — Local WebP Media Localization:** Toàn bộ ảnh hợp lệ tải về đều được kiểm tra MIME/kích thước, giải mã qua GD và lưu thành tệp `.webp` cục bộ trong `public/storage/community/` — **0% hotlink từ Facebook/web ngoài**.

---

## 3. Vận Hành Cron Job & Kiểm Thử Trước Khi Bật Chính Thức

Hệ thống đã đăng ký lịch tự động trong `routes/console.php` chạy mỗi **5 phút**:

```bash
php artisan mayhen:community-auto-publish
```

### Quy trình kiểm thử an toàn trước khi bật (Checklist 4 bước)
1. Vào `/admin/ai-chatbot?tab=governance`, bấm **Kiểm tra kết nối & Test 2 Mô hình AI ngay** để chắc chắn máy chủ AI phản hồi `200 OK`.
2. Vào `/admin/community/auto-publish`, kiểm tra cấu hình nguồn bài và bấm **Đăng thử 1 bài `/community`** và **Đăng thử 1 bài `/reels`**.
3. Mở thực tế `/community` và `/reels` kiểm tra: văn phong tự nhiên, **không lọt bất kỳ link web ngoài nào**, hình ảnh hiển thị sắc nét từ local WebP.
4. Khi mọi thứ đã chuẩn sạch, gạt **Bật AI Đăng Bài Tự Động**, bấm **Lưu cấu hình** và bấm **Tạo lại giờ ngẫu nhiên hôm nay** nếu muốn sinh lịch ngay cho ngày hiện tại.

---

## 4. Quy Trình Tắt Tự Động Khi Cộng Đồng Đã Có Người Dùng Thật

Khi lượng người dùng và đối tác thật đăng bài đều đặn mỗi ngày:
1. Mở `/admin/community/auto-publish`.
2. Gạt **TẮT** công tắc tổng **Bật AI Đăng Bài Tự Động** (hoặc tắt riêng từng kênh `/community` hoặc `/reels`) rồi bấm **Lưu cấu hình**.
3. Toàn bộ khung giờ chờ (`pending`) sẽ ngừng xuất bản lập tức mà **không làm ảnh hưởng hay xóa** bất kỳ bài viết nào đã đăng trước đó.
