---
id: CLI-SVC-009
title: "Hướng dẫn Tra Cứu Thần Số Học Online & Thần Số Học Tình Duyên Miễn Phí"
category: "Dịch vụ Mở rộng & Trợ lý AI"
summary: "Hướng dẫn sử dụng Mây Hẹn – Dấu Ấn Con Số (/than-so-hoc): tra cứu miễn phí không cần đăng nhập theo phương pháp Hans Decoz & David A. Phillips, xử lý họ tên tiếng Việt & quy ước chữ Y, mở bảng Cách tính của tôi, Biểu đồ ngày sinh 3×3 & 8 Mũi tên, Kim tự tháp 4 Đỉnh cao, Chu kỳ năm cá nhân, Thần Số Học Tình Duyên 10 chủ đề & Câu chuyện hai chúng ta."
reader: "PER-CLI-01 (Cặp đôi, Gia đình & Thành viên Mây Hẹn)"
order: 9
updated_at: "2026-11-28"
tags: [mayhen, than-so-hoc, than-so-hoc-tinh-duyen, pythagorean, hans-decoz, david-phillips, bieu-do-ngay-sinh, so-chu-dao, nam-ca-nhan, premium]
mapped_page: "CLI-NUMEROLOGY-PAGE"
mapped_route: "numerology.index"
risk_level: "LOW"
required_role: "customer"
---

# Hướng dẫn Tra Cứu Thần Số Học Online & Thần Số Học Tình Duyên Miễn Phí

> **Thông điệp:** *“Khám phá những con số gắn với ngày sinh và họ tên của bạn. Hiểu thêm về bản thân, tình yêu và những điều hai người có thể cùng vun đắp.”*  
> **Chi phí:** **Khách chưa đăng nhập** được tra cứu miễn phí tức thời toàn bộ bộ chỉ số, bảng “Cách tính của tôi”, Biểu đồ ngày sinh 3×3 và nội dung biên tập chuẩn hóa. **Thành viên đăng nhập** (tự động cấp gói **Thành Viên Premium 0đ**) được lưu hồ sơ riêng tư, nhận Luận giải AI 6 tầng, Hỏi Sâu AI, Nhật ký phát triển, Thần Số Học Tình Duyên và Xuất Thẻ Nghệ Thuật PNG (`1:1`, `9:16`, `4:5`).  
> **Vị trí trong ứng dụng:** **[Tra Cứu Thần Số Học](/than-so-hoc)**, **[Thần Số Học Tình Duyên](/than-so-hoc/tinh-duyen)** và **[Hồ Sơ Thần Số Học](/than-so-hoc/ho-so)**.

![Trang Tra Cứu Thần Số Học Online trên Desktop](/assets/client/docs/images/client/11-services-and-ai/cli-svc-009-step-1.png)
*Trang Tra Cứu Thần Số Học (`/than-so-hoc`): Nhập ngày sinh và họ tên tiếng Việt để xem ngay con số chủ đạo theo Hans Decoz hoặc David A. Phillips.*

![Trực quan hóa Kim tự tháp đỉnh cao, chỉ số tên và năm cá nhân](/assets/client/docs/images/client/11-services-and-ai/cli-svc-009-step-2.png)
*Cấu trúc hệ thống chỉ số Pythagorean, Bảng "Cách tính của tôi" và chu kỳ Năm Cá Nhân trên `/than-so-hoc`.*

![Trang Biểu Đồ Ngày Sinh 3x3 và 8 Đường Mũi Tên](/assets/client/docs/images/client/11-services-and-ai/cli-svc-009-step-6.png)
*Biểu Đồ Ngày Sinh 3×3 & 8 Đường Mũi Tên (`/than-so-hoc/bieu-do-ngay-sinh`): Phân tích điểm mạnh bẩm sinh và con số cần rèn luyện.*

---

## 1. Minh Bạch 2 Phương Pháp Độc Lập

Mây Hẹn tuyệt đối không trộn lẫn công thức của các trường phái:
1. **Pythagorean Hiện Đại — Tham chiếu Hans Decoz (`pythagorean_decoz_v1`, mặc định)**: Rút gọn riêng Ngày, Tháng, Năm (Đường đời) và từng nhóm Họ, Tên đệm, Tên chính (Sứ mệnh, Linh hồn, Nhân cách); giữ Master Number `11/2`, `22/4`, `33/6` tại các chỉ số quy định; Năm/Tháng/Ngày cá nhân theo năm dương lịch `01/01–31/12` (`Asia/Ho_Chi_Minh`) rút về `1–9`.
2. **Nhân Số Học — Tham chiếu Dr. David A. Phillips (`phillips_vn_v1`)**: Cộng thẳng từng chữ số ngày sinh dương lịch giữ `10`, `11`, `22/4` (`2–11`, `22/4`), kết hợp **Biểu đồ ngày sinh 3×3** (`3-6-9` trên, `2-5-8` giữa, `1-4-7` dưới) và **8 Đường Mũi Tên** (được gắn nhãn lớp phân tích độc lập khi bạn chọn Decoz).

---

## 2. Xử Lý Họ Tên Tiếng Việt & Bảng “Cách Tính Của Tôi”

- Chuẩn hóa đồng nhất Unicode NFC/NFD, bỏ dấu thanh/mũ, ánh xạ `Đ → D` theo quy ước bản địa hóa công khai.
- Hỗ trợ tùy chỉnh phân nhóm **Họ ghép / Tên ghép** và **quy ước chữ `Y`**: mặc định theo ngữ âm tiếng Việt (`Yến, Vy, Mỹ, Duy, Nguyễn, Quỳnh` xem `Y` là nguyên âm), đồng thời cho phép bật/tắt từng chữ `Y` ngay trong mục **“Cách tính của tôi”** và kiểm tra bất biến `Tổng nguyên âm + Tổng phụ âm = Tổng toàn tên`.

---

## 3. Thần Số Học Tình Duyên & “Câu Chuyện Hai Chúng Ta”

- Truy cập **[/than-so-hoc/tinh-duyen](/than-so-hoc/tinh-duyen)**, nhập thông tin 2 người (có thể chỉ nhập ngày sinh hoặc đủ họ tên) và xác nhận sự đồng thuận của người đồng hành.
- Hệ thống đối chiếu đa tầng trên **45 tổ hợp số nền đối xứng** và **10 chủ đề ứng dụng thực tế** (*Dấu ấn riêng, Điểm đồng điệu, Cách thể hiện tình yêu, Nhu cầu tình cảm, Giao tiếp, Khác biệt, Mâu thuẫn, Tài chính, Gia đình hai bên, Chuẩn bị hôn nhân*) — **tuyệt đối không chấm `% hợp nhau` hay phán định chia ly**.
- Cuối báo cáo có không gian **“Câu chuyện hai chúng ta”** để cặp đôi cùng trả lời 5 câu hỏi thực tế, viết lời nhắn và đặt **Lời hẹn 30 ngày**.

![Giao diện Thần Số Học Tình Duyên cho Cặp Đôi](/assets/client/docs/images/client/11-services-and-ai/cli-svc-009-step-3.png)
*Thần Số Học Tình Duyên (`/than-so-hoc/tinh-duyen`): Đối chiếu 2 hồ sơ trên 10 chủ đề tình yêu – hôn nhân.*

![Kho Hồ Sơ Thần Số Học và Lịch Sử Phiên Bản](/assets/client/docs/images/client/11-services-and-ai/cli-svc-009-step-4.png)
*Hồ Sơ Thần Số Học (`/than-so-hoc/ho-so`): Lưu giữ báo cáo riêng tư và quản lý nhật ký thay đổi qua từng phiên bản.*

![Giao diện Tra Cứu Thần Số Học trên Điện thoại](/assets/client/docs/images/client/11-services-and-ai/cli-svc-009-step-5.png)
*Phiên bản Mobile `/than-so-hoc`: Nhập họ tên và xem nhanh biểu đồ ngày sinh gọn đẹp trên điện thoại.*

---

## 4. Quyền Riêng Tư, Xuất Thẻ PNG & Hạn Mức AI

- Mọi hồ sơ cá nhân (`/than-so-hoc/ket-qua/{slug}`) và báo cáo tình duyên (`/than-so-hoc/tinh-duyen/{slug}`) đều riêng tư mặc định (`403` cho người khác, `noindex, nofollow`).
- **Xuất Thẻ Nghệ Thuật PNG (`1:1`, `9:16`, `4:5`)** và **Thẻ Chia Sẻ Online** mặc định **ẩn ngày sinh đầy đủ**; link chia sẻ có thể thu hồi bất kỳ lúc nào.
- Hạn mức AI phân tầng (đồng bộ Mây Hẹn Dịch Tâm & Tử Vi): **Premium 0đ** (`5 lượt/ngày`, `5 phút/lần`), **Plus** (`10 lượt/ngày`, `1 phút/lần`), **Pro** (`30 lượt/ngày`, luận liên tục).
