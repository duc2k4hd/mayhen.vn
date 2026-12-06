---
id: ADM-CMS-005
title: "Quản Trị Xem Chỉ Tay AI (/admin/palmistry), Hạn Mức AI (/admin/ai-quotas) & Nhạc DJ 3D (/admin/metaverse-music)"
category: "Nội dung, SEO & Tài liệu"
summary: "Sổ tay SOP vận hành 3 bảng điều khiển mới trên Admin Mây Hẹn: cấu hình Vision/Prompt & kiểm duyệt Xem Chỉ Tay AI (/admin/palmistry), điều chỉnh hạn mức luận giải AI theo gói trên toàn bộ công cụ (/admin/ai-quotas) và quản lý kho nhạc DJ Private Storage cho Đám Cưới Online 3D (/admin/metaverse-music)."
reader: "PER-ADM-01 / PER-ADM-02 (Super Admin & Vận hành Sản phẩm)"
order: 5
updated_at: "2026-12-06"
tags: [admin, palmistry, xem-chi-tay, ai-quotas, han-muc-ai, metaverse-music, dj-deck, sop]
mapped_page: "ADM-PALMISTRY-QUOTAS-MUSIC"
mapped_route: "admin.palmistry.index"
risk_level: "MEDIUM"
required_role: "manager"
---

# Quản Trị Xem Chỉ Tay AI, Hạn Mức AI & Kho Nhạc DJ Đám Cưới 3D

> [!IMPORTANT]
> **Route 3 màn hình vận hành:**
> - Xem Chỉ Tay AI: `GET /admin/palmistry` (`admin.palmistry.index`)
> - Hạn Mức Luận Giải AI Toàn Hệ Thống: `GET /admin/ai-quotas` (`admin.ai_quotas.index`)
> - Nhạc DJ & Nhạc Nền Đám Cưới 3D: `GET /admin/metaverse-music` (`admin.metaverse_music.index`)

---

## 1. Quản Trị Phân Hệ Xem Chỉ Tay AI (`/admin/palmistry`)

![Giao diện quản trị phân hệ Xem Chỉ Tay AI trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-005-step-1.webp)
*Bảng điều khiển Xem Chỉ Tay AI (`/admin/palmistry`): Theo dõi tổng lượt phân tích, cấu hình mô hình Vision/LLM, quản lý phiên bản Prompt và duyệt cờ lạm dụng.*

### Các thao tác vận hành định kỳ tại `/admin/palmistry`
1. **Cấu hình ngưỡng chất lượng & mô hình AI (`settings` & `models`):**
   - Điều chỉnh ngưỡng độ sáng/độ nét tối thiểu của ảnh lòng bàn tay trước khi gửi sang Vision API để tránh tốn chi phí cho ảnh mờ, chụp sai góc.
   - Bấm **Kiểm tra kết nối (`test-connection`)** và **Kiểm tra JSON Schema (`validate-schemas`)** sau mỗi lần đổi mô hình AI.
2. **Quản lý Phiên bản Prompt (`prompts.store` / `prompts.activate`):**
   - Tạo phiên bản Prompt mới (giữ nguyên phiên bản cũ để dễ rollback nếu chất lượng báo cáo giảm).
   - Bấm **Kích hoạt** phiên bản đã kiểm thử đạt chuẩn ngôn ngữ nhân văn, không mê tín hù dọa.
3. **Duyệt cờ lạm dụng & Dọn dẹp lưu trữ (`abuse.review` / `retention/prune`):**
   - Xem xét các cờ bất thường (tải ảnh không phải bàn tay, spam liên tục) và chạy lệnh dọn dẹp dữ liệu hết hạn định kỳ theo chính sách bảo mật Luật 91/2025/QH15.

---

## 2. Quản Trị Hạn Mức Luận Giải AI Toàn Hệ Thống (`/admin/ai-quotas`)

![Giao diện cấu hình Hạn Mức Luận Giải AI trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-005-step-2.webp)
*Bảng Hạn Mức AI (`/admin/ai-quotas`): Điều chỉnh số lượt luận giải AI mỗi ngày và thời gian nghỉ giữa 2 lượt (cooldown) cho từng gói Free, Premium, Plus, Pro.*

### Nguyên tắc điều chỉnh hạn mức an toàn
- **Hạn mức chung vs. Hạn mức từng công cụ:** Có thể thiết lập mặt bằng chung cho cả hệ thống (Gieo Quẻ, Tử Vi, Thần Số Học, Tarot, Bát Tự, Xem Tuổi, Tính Cách, Chỉ Tay) hoặc tùy chỉnh riêng cho một công cụ đang có lưu lượng đột biến.
- **Hỗ trợ sự cố cho 1 khách hàng (`reset-user`):** Khi khách bị lỗi mạng làm mất lượt AI trong ngày, nhập Email/ID người dùng để khôi phục riêng hạn mức cho đúng tài khoản đó.
- **Khôi phục mặc định (`reset`) & Reset toàn bộ (`reset-all`):** Chỉ sử dụng khi có chiến dịch tri ân hoặc sau sự cố gián đoạn máy chủ AI trên diện rộng.

> [!WARNING]
> Không hạ thời gian giãn cách (`cooldown_seconds`) về `0` trên môi trường production để tránh người dùng nhấn gửi liên tiếp gây quá tải máy chủ AI và tăng đột biến chi phí token.

---

## 3. Quản Trị Kho Nhạc DJ & Nhạc Nền Đám Cưới 3D (`/admin/metaverse-music`)

![Giao diện quản trị Kho Nhạc DJ Đám Cưới Online 3D trên Admin](/assets/client/docs/images/admin/12-content-seo-growth/adm-cms-005-step-3.webp)
*Quản trị Nhạc Đám Cưới 3D (`/admin/metaverse-music`): Tải file nhạc lên kho Private Storage, sắp xếp thứ tự phát và bật/tắt nhanh từng bản nhạc trên DJ Deck.*

### Quy trình cập nhật danh sách phát Đám Cưới 3D
1. **Tải tệp nhạc mới (`metaverse-music/upload`):** Ưu tiên định dạng `MP3` hoặc `M4A` đã xử lý cân bằng âm lượng (`-14 LUFS`), dung lượng gọn để khách mở 3D trên mạng 4G phát nhạc không bị khựng. Tệp được lưu an toàn trong Private Storage và phát qua endpoint stream có kiểm soát.
2. **Sắp xếp & Bật/Tắt (`reorder` / `toggle`):** Kéo hoặc cập nhật thứ tự ưu tiên để bản nhạc du dương nhất phát đầu tiên khi khách bước vào sảnh cưới 3D.
3. **Nghe thử trước khi kích hoạt:** Bấm nút phát trực tiếp ngay trong bảng quản trị để kiểm tra không có tiếng rè, lỗi mã hóa hoặc đoạn im lặng quá dài ở đầu bài.
