# Hồ sơ đối chiếu hình ảnh — Kết Duyên Giữa Miền Thiên Thạch

Đối chiếu bản dựng `http://127.0.0.1:8000/xem-thu/ket-duyen-giua-mien-thien-thach` với mẫu gốc `invio.click/mau/huong-cang/xem` bằng Chromium (Playwright) ở `320×720`, `375×812`, `390×844`, `430×932`, `480×900`, `1440×900`: trạng thái đóng, đã mở, toàn trang sau khi cuộn hết. Ảnh chụp để đối chiếu nằm ngoài kho mã nguồn, không đóng gói.

## Kết quả kiểm tra tự động (6 viewport)
| Chỉ số | Kết quả |
|---|---|
| Tràn ngang (`scrollWidth ≤ innerWidth`) | 0px ở cả 6 viewport |
| Ảnh hiển thị bị vỡ (`naturalWidth = 0`) | 0 |
| HTTP ≥ 400 (ảnh, font, nhạc, CSS, JS) | 0 |
| Lỗi console / `pageerror` | 0 |
| Khóa cuộn còn sót sau khi mở | Không |
| Khối reveal đã hiện sau khi cuộn | 12/12 |

## Khớp với mẫu gốc (đã đối chiếu cạnh nhau)
Cổng cửa nhung + sáp vàng, bìa vầng trăng + biển neon, vòm kem + tên + ngày, thẻ thông tin lễ cưới, khung 3 ảnh, lịch tháng chữ Hỷ, đồng hồ quân bài, băng chuyền 3D, thẻ tiệc cưới, lịch trình sợi chỉ, hộp lì xì, lời cảm ơn, rail desktop. Cách xuống dòng "THÁNG 12 · 2026" và các cỡ chữ trùng với bản gốc.

## Sai khác có chủ đích
| # | Sai khác | Lý do |
|---|---|---|
| 1 | Khung bản đồ là khung giữ chỗ vẽ bằng CSS/SVG (ghim + nhãn "Bản đồ"), không nhúng Google Maps | Mẫu gốc cũng chỉ có khung giữ chỗ; luật Zero External URL |
| 2 | RSVP gửi `adults_count` + `children_count` thay cho một ô "Số người" và bỏ lựa chọn "Bạn là khách của" | Payload bắt buộc khớp `SubmitRsvpRequest`; không có trường phía máy chủ cho lựa chọn nhà trai/nhà gái |
| 3 | Tên cha mẹ giữ nhãn "Ông Bà" riêng, script tự bỏ tiền tố "Ông/Bà" khi khách nhập | Giữ đúng hình dạng gốc và tránh lặp khi Studio có tiền tố |
| 4 | Thêm mục Lời ngỏ, Sổ ký tên, khối Lễ vu quy, tiểu sử, slogan | Bắt buộc theo 10 section chuẩn của Mây Hẹn (xem `reference-audit.md` mục 5) |
| 5 | Album có 10 ảnh (mẫu gốc 7); ảnh 08–10 dùng lại ảnh bìa và hai chân dung | Mây Hẹn yêu cầu đủ 10 ảnh |
| 6 | Hình QR trong phong bao là mã VietQR sinh động theo STK khách nhập | Mẫu gốc chỉ có khung trống "Tải ảnh QR" |
| 7 | Không tổng hợp tiếng pháo bằng WebAudio khi bấm sáp | Âm thanh phát tự động do bên nguồn tạo; nhạc nền Canon in D vẫn phát khi mở |
| 8 | Cột trái ≥1100px dùng chữ Great Vibes thay cho font serif nghiêng của khung bên nguồn | Khung này thuộc nền tảng nguồn, không thuộc thiết kế thiệp |
| 9 | Vùng RSVP/Sổ ký tên không có ảnh người | Luật Mây Hẹn #8; mẫu gốc cũng chỉ dùng dấu sáp và chữ Hỷ ở vùng RSVP |
| 10 | Ở trang `/xem-thu/...` (không nhúng), nền tảng tự khóa RSVP và Lưu bút bằng banner "Chế độ xem thử" | Hành vi chung của `invitation-config.js` cho mọi mẫu |

## Hạn chế chưa kiểm chứng
- Chưa chạy luồng đăng nhập `/tao-thiep` → `/thiep/{slug}` bằng trình duyệt; luồng này được kiểm bằng Pest (tạo thiệp thật, hiển thị VietQR theo STK mới, RSVP 200, lưu bút 201, ký tên 200).
- Chưa thử trên thiết bị thật (iOS Safari, Android Chrome), chỉ giả lập viewport bằng Chromium.
- Chưa so khớp pixel (SSIM) với mẫu gốc; đối chiếu bằng mắt cạnh nhau.
