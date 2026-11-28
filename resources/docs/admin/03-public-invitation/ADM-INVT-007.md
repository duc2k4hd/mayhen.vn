---
id: ADM-INVT-007
title: "Quản trị Số hóa Thiệp Giấy OCR, Hộp Kỷ Niệm Số, Điều phối Dời Lịch Cưới & Kiểm duyệt Tương tác"
category: "Thiệp cưới Công cộng & Tương tác"
summary: "Hướng dẫn đội ngũ Vận hành quản trị Đài Quét Thiệp Giấy AI OCR (/admin/paper-scans), Quản lý Kỷ Niệm Hậu Sự Kiện & Time Capsule (/admin/keepsakes), Điều phối Dời Lịch Cưới & Tái Xác Nhận RSVP (/admin/reschedule), kiểm duyệt Lời chúc (/admin/wishes) và Ảnh khách mời (/admin/guest-photos)."
reader: "PER-ADM-01 / PER-ADM-02 (Vận hành, CSKH & Super Admin)"
order: 7
updated_at: "2026-11-28"
tags: [admin, paper-scans, ocr, keepsakes, time-capsule, reschedule, wishes, guest-photos]
mapped_page: "ADM-INVT-OPS-PAGE"
mapped_route: "admin.paper_scans.index"
risk_level: "HIGH"
required_role: "manager"
---

# Quản trị Số hóa Thiệp Giấy OCR, Hộp Kỷ Niệm Số, Điều phối Dời Lịch Cưới & Kiểm duyệt Tương tác

> [!IMPORTANT]
> **Phân quyền thực hiện:** `Manager`, `Support Lead` hoặc `Super Admin`.  
> **Các màn hình quản trị:** `/admin/paper-scans`, `/admin/keepsakes`, `/admin/reschedule`, `/admin/wishes`, `/admin/guest-photos`.

---

## 1. Đài Giám Sát Số Hóa Thiệp Giấy AI OCR (`/admin/paper-scans`)

Cặp đôi gửi ảnh chụp thiệp cưới giấy vào Studio V2 để AI Vision tự động trích xuất họ tên hai họ, ngày giờ và địa điểm tiệc. Quản trị viên giám sát độ tin cậy (`confidence_score`) và hỗ trợ đối chiếu dữ liệu bóc tách tại **`/admin/paper-scans`**:

![Đài Giám Sát Số Hóa Thiệp Giấy AI OCR trên Admin Desktop](/assets/client/docs/images/admin/03-public-invitation/adm-invt-007-step-1.png)
*Màn hình `/admin/paper-scans`: Theo dõi danh sách lượt quét OCR, độ chính xác mô hình AI, rà soát trường JSON bóc tách và áp dụng lên thiệp khi khách yêu cầu.*

![Đài Giám Sát Quét Thiệp Giấy AI OCR hiển thị trên Mobile](/assets/client/docs/images/admin/03-public-invitation/adm-invt-007-step-6.png)
*Giao diện Mobile `/admin/paper-scans`: Kiểm tra nhanh các ca quét độ tin cậy thấp ngay trên điện thoại.*

---

## 2. Quản Lý Kỷ Niệm Hậu Sự Kiện & Time Capsules (`/admin/keepsakes`)

Sau hôn lễ, Mây Hẹn chuyển đổi thiệp thành không gian lưu giữ ký ức (**Memory Vault & Time Capsule**). Tại `/admin/keepsakes`, Admin quản lý cấu hình lời cảm ơn hậu sự kiện, xuất gói kỷ niệm và kiểm soát mở/khóa Hộp Thời Gian theo đúng quy định bảo mật:

![Giao diện Quản lý Kỷ Niệm Hậu Sự Kiện và Time Capsules](/assets/client/docs/images/admin/03-public-invitation/adm-invt-007-step-2.png)
*Trang `/admin/keepsakes`: Thống kê các tiệc cưới đã kích hoạt Hậu sự kiện, kiểm soát Hộp Thời Gian và xuất dữ liệu lưu trữ.*

---

## 3. Điều Phối Dời Lịch Cưới & Tái Xác Nhận RSVP (`/admin/reschedule`)

Khi cặp đôi gặp sự cố bất khả kháng cần dời ngày cưới hoặc đổi sảnh tiệc, Admin hỗ trợ ghi nhận nhật ký đổi lịch có kiểm toán và kích hoạt chiến dịch thông báo tái xác nhận RSVP cho toàn bộ danh sách khách mời bị ảnh hưởng tại **`/admin/reschedule`**:

![Giao diện Điều phối Dời Lịch Cưới và Tái Xác Nhận RSVP](/assets/client/docs/images/admin/03-public-invitation/adm-invt-007-step-3.png)
*Trang `/admin/reschedule`: Ghi nhận ngày/địa điểm mới, chọn giữ RSVP cũ hay yêu cầu khách xác nhận lại (`request_reconfirm`) và gửi thông báo hàng loạt.*

---

## 4. Kiểm Duyệt Lời Chúc (`/admin/wishes`) & Kho Ảnh Khách Mời (`/admin/guest-photos`)

Để ngăn chặn spam/nội dung phản cảm hiển thị lên màn hình LED Live Wall ngày cưới, đội ngũ vận hành kiểm duyệt lời chúc và ảnh Photo Drop từ khách mời tại:

![Giao diện Kiểm duyệt Sổ Lời Chúc Khách Mời](/assets/client/docs/images/admin/03-public-invitation/adm-invt-007-step-4.png)
*Trang `/admin/wishes`: Rà soát, ẩn hoặc phê duyệt nhanh lời chúc từ quan khách trước khi hiển thị công khai.*

![Giao diện Quản lý và Trình chiếu Kho Ảnh Khách Mời Photo Drop](/assets/client/docs/images/admin/03-public-invitation/adm-invt-007-step-5.png)
*Trang `/admin/guest-photos`: Kiểm duyệt ảnh Photo Drop do khách chụp tại bàn tiệc và điều phối slideshow sân khấu.*
