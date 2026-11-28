---
id: CLI-START-006
title: "Quản lý Tài khoản, Danh sách Thiệp, Đơn hàng Gia hạn & Gửi Ticket Hỗ trợ"
category: "Bắt đầu với Mây Hẹn"
summary: "Hướng dẫn sử dụng Trung tâm Tài khoản Khách hàng tại /tai-khoan: xem tổng quan hạn mức gói cước, quản lý toàn bộ thiệp cưới đã tạo (/tai-khoan/thiep), tra cứu đơn hàng VietQR (/tai-khoan/don-hang), cập nhật hồ sơ bảo mật (/tai-khoan/ho-so) và gửi yêu cầu hỗ trợ kỹ thuật (/tai-khoan/ho-tro)."
reader: "PER-CLI-01 (Cô dâu chú rể & Thành viên Mây Hẹn)"
order: 6
updated_at: "2026-11-28"
tags: [mayhen, tai-khoan, dashboard, quan-ly-thiep, don-hang, ho-tro, ticket]
mapped_page: "CLI-ACCOUNT-PAGE"
mapped_route: "account.dashboard"
risk_level: "MEDIUM"
required_role: "customer"
---

# Quản lý Tài khoản, Danh sách Thiệp, Đơn hàng Gia hạn & Gửi Ticket Hỗ trợ

> **Dành cho:** Thành viên đã đăng ký tài khoản Mây Hẹn  
> **Vị trí trong ứng dụng:** **[Trung tâm Tài khoản (`/tai-khoan`)](/tai-khoan)**, **[Thiệp Của Tôi (`/tai-khoan/thiep`)](/tai-khoan/thiep)**, **[Đơn Hàng (`/tai-khoan/don-hang`)](/tai-khoan/don-hang)** và **[Hỗ Trợ (`/tai-khoan/ho-tro`)](/tai-khoan/ho-tro)**

Sau khi đăng nhập, toàn bộ hệ sinh thái thiệp cưới, khách mời, hóa đơn nâng cấp và công cụ văn hóa của hai bạn được quy tụ gọn gàng trong **Trung tâm Tài khoản Khách hàng**.

![Tổng quan Bảng điều khiển Tài khoản Khách hàng Mây Hẹn trên Desktop](/assets/client/docs/images/client/01-getting-started/cli-start-006-step-1.png)
*Màn hình Tổng quan Tài khoản (`/tai-khoan`): Hiển thị gói dịch vụ hiện tại, hạn dùng liên kết, số lượng thiệp và lối tắt vào từng phân hệ.*

---

## 1. Quản lý Danh sách Thiệp Cưới (`/tai-khoan/thiep`)

Tại mục **Thiệp Của Tôi**, mọi tấm thiệp bạn đã tạo (bản nháp, đã xuất bản, thiệp tách lễ Nhà Trai/Nhà Gái hoặc thiệp sự kiện) đều hiển thị thành từng thẻ trực quan:

![Trang Quản lý Thiệp Của Tôi với đầy đủ công cụ điều phối](/assets/client/docs/images/client/01-getting-started/cli-start-006-step-2.png)
*Quản lý Thiệp Của Tôi (`/tai-khoan/thiep`): Chỉnh sửa trong Studio V2, mở Slide Trình Chiếu 16:9, Quản lý khách mời, Cổng Check-in QR, Tên miền riêng và Quyền riêng tư.*

Từ từng thẻ thiệp, bạn có thể bấm trực tiếp để truy cập nhanh:
1. **Chỉnh sửa Studio V2** (`/tao-thiep/{id}`): Cập nhật chữ, ảnh cưới, nhạc nền và giao diện.
2. **Slide Trình Chiếu 16:9** (`/tai-khoan/thiep-cuoi/{id}/slide-trinh-chieu`): Biên tập slide màn LED sân khấu kiểu Canva.
3. **Khách mời & RSVP / Sơ đồ bàn tiệc / Lễ tân QR / Live Wall**: Điều phối trọn vẹn ngày cưới.
4. **Nhân bản thiệp / Tách Nhà Trai – Nhà Gái**: Tạo phiên bản thiệp riêng cho hai họ từ 1 bản gốc.
5. **Trung tâm Quyền riêng tư** (`/tai-khoan/thiep/{id}/trung-tam-quyen-rieng-tu`): Bật/tắt mật khẩu thiệp, ẩn công cụ tìm kiếm Google và xem nhật ký bảo mật.

---

## 2. Lịch sử Đơn hàng, Hóa đơn & Gia hạn (`/tai-khoan/don-hang`)

![Màn hình Lịch sử Đơn hàng và Gia hạn gói dịch vụ](/assets/client/docs/images/client/01-getting-started/cli-start-006-step-3.png)
*Lịch sử Đơn hàng (`/tai-khoan/don-hang`): Theo dõi mã đơn hàng VietQR SePay, gói đã kích hoạt, thời hạn sử dụng và thao tác gia hạn thêm.*

---

## 3. Trung tâm Ticket Hỗ trợ Kỹ thuật (`/tai-khoan/ho-tro`)

Khi cần đội ngũ kỹ thuật hỗ trợ căn chỉnh giao diện, kiểm tra DNS tên miền riêng hoặc đối soát giao dịch:
1. Truy cập **[Hỗ Trợ Khách Hàng (`/tai-khoan/ho-tro`)](/tai-khoan/ho-tro)**.
2. Chọn mức độ ưu tiên (hỗ trợ phản hồi hỏa tốc trong 15 phút nếu lễ cưới diễn ra trong 48 giờ tới).
3. Theo dõi toàn bộ lịch sử trao đổi minh bạch ngay trên trang Ticket.

![Trang Gửi Ticket và Theo dõi Hỗ trợ Kỹ thuật Mây Hẹn](/assets/client/docs/images/client/01-getting-started/cli-start-006-step-4.png)
*Trung tâm Hỗ trợ (`/tai-khoan/ho-tro`): Gửi yêu cầu trực tiếp cho đội ngũ kỹ thuật và nhận phản hồi theo thời gian thực.*

---

## 4. Trải nghiệm Quản trị Tài khoản trên Điện thoại Di động

Giao diện Tài khoản Khách hàng được tối ưu sạch sẽ cho thao tác một tay trên điện thoại, giúp cô dâu chú rể kiểm tra lượt RSVP hoặc mở Slide/QR ngay tại sảnh tiệc:

![Giao diện Tài khoản Khách hàng Mây Hẹn trên Mobile](/assets/client/docs/images/client/01-getting-started/cli-start-006-step-5.png)
*Bản Mobile `/tai-khoan`: Thanh điều hướng gọn gàng, thao tác nhanh mọi tính năng không bị vỡ khung.*
