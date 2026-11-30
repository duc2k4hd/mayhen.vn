# Hồ sơ khảo sát mẫu tham chiếu — Kết Duyên Giữa Miền Thiên Thạch

- **Nguồn:** `https://invio.click/mau/huong-cang/xem` (tên gốc "Hương Cảng Hỷ Sự"), khảo sát ngày 30/11/2026.
- **Cách đo:** mở bằng Chromium thật, đọc DOM + CSS đã tải (`observed`), đọc giá trị trong CSS (`measured`), đọc timeline hoạt ảnh trong mã nguồn bản dựng của trang (`measured`). Mục `estimated` ghi rõ.
- **Loại bỏ khỏi bản dựng:** hộp thoại nâng cấp, banner cookie, nhãn "Invio" cuối trang, mọi liên kết tạo thiệp của bên nguồn.

## 0. Khung trình duyệt (shell)
| Mục | Giá trị | Mức tin cậy |
|---|---|---|
| Mobile (<640px) | Thẻ rộng 100%, nền `#8E0C14` | measured |
| ≥640px | Nền `#1b1517`, thẻ tối đa 480px, bo 28px, bóng `0 50px 120px -30px rgba(0,0,0,.6)`, nền mờ ảnh bìa (blur 28px, opacity .55) | measured |
| ≥1100px | Lưới 3 cột `1fr 480px 1fr`, cột trái "Thiệp mời cưới / tên / ngày / Cuộn để xem thiệp" dính trên | measured |
| Chiều cao màn cổng/bìa | `--lx-screen: max(620px, min(100svh, 880px))` | measured |

## 1. Bảng màu
`#A3121F` đỏ son (chính) · `#6E0A12` đỏ đậm · `#8E0C14` nhung · `#FBF1E0` kem · `#FFFAF1` thẻ · `#5A0C14` mực · `#8A4A4F` chữ phụ · `#D9AD55` vàng kim · `#F3D58F` vàng sáng · `#F3C9A8` đào · `#2E8B7A` ngọc (đáy quân bài). Gradient vàng: `170deg, #f8e2a6, #f3d58f 30%, #c9953f 70%, #e8c06f`. (measured)

## 2. Font
Cormorant Garamond 500–600 (tiêu đề, số) · Great Vibes 400 (chữ viết tay, tên) · Lora 400–500 (nội dung) · Oswald 300–600 (nhãn, nút) · Be Vietnam Pro 400/600 (biểu mẫu). Mỗi họ có subset vietnamese + latin-ext + latin, tự lưu trong `assets/fonts/` (21 file `.woff2`). (observed)

## 3. Từng khối theo thứ tự nguồn
1. **Cổng mở thiệp** (`observed`/`measured`): hai cánh cửa nhung (`cua-nhung.webp`, viền vàng 2px, cánh phải lật gương), chữ Hỷ vàng gradient bị cắt đôi theo hai cánh, tên dọc "VĂN HOÀNG | THỊ LAN" (Cormorant 19px, tracking 6px), tem đỏ "NHÀ TRAI / NHÀ GÁI", mây trôi 6s, dấu sáp vàng 110×116 (`sap-vang.webp`) phủ chữ Hỷ đỏ, vòng sáng nhấp nháy 2s, dòng "Thân mời …" Great Vibes 30px và "Chạm sáp vàng để mở" Oswald 12px nhấp nháy 2,2s.
2. **Timeline mở cửa** (`measured`, GSAP trong nguồn): sáp thở 0,15s → vầng sáng tan 0,45s → khe sáng xuất hiện ở 0,4s, bóng vàng 0,5s → hai cánh xoay `rotateY ∓108°` 1,8s `power3.inOut` từ 0,5s → bóng tối cánh cửa 0,55 → bloom sáng 0,9–1,75s → cửa mờ 2,3s → cổng ẩn 2,8s; bìa phóng `scale 1,12 + blur 6px → 1` trong 1,8s trễ 0,5s; 40 hạt pháo bay (CSS, trễ 1s). Nguồn còn tổng hợp tiếng pháo bằng WebAudio (không dựng lại).
3. **Bìa** (`measured`): vầng trăng 300×300 viền vàng 3px nền song cửa, ảnh tròn; hai mây trôi; biển neon dọc "Hỷ Sự · 12.12.2026" (nhấp nháy 7s) ở góc phải; vòm kem bo `50%/70px`, chữ "Save the date", tên Great Vibes 66px, hàng ngày "Thứ Bảy | 12 | Tháng 12 · 2026". Phần tử hiện lần lượt trễ 1,4s–2,2s sau khi mở.
4. **Thông tin lễ cưới** (`observed`): cổ áo đỏ SVG viền đào, thẻ kem 300px bo `60px 60px 8px 8px`, ren giấy trên/dưới, hai cột Nhà trai/Nhà gái, lời mời, hai tên đầy đủ, khối Lễ thành hôn và Tiệc cưới (ngày lớn 58px).
5. **Save the date** (`observed`): 3 khung ảnh cắt góc viền vàng gắn số 12/12/2026, lịch tháng kèm chữ Hỷ tim đập (1,8s), liên kết "Thêm vào lịch" (Google Calendar, `ctz=Asia/Ho_Chi_Minh`, +3 giờ), đồng hồ đếm ngược dạng quân bài mạt chược có chân ngọc.
6. **Cô dâu & chú rể** (`observed`): hai ảnh tròn trong hoa văn SVG vàng, nhãn Oswald, tên Great Vibes 30px, hình papercut cô dâu chú rể.
7. **Album** (`measured`): băng chuyền 3D 7 ảnh, ảnh giữa 220×300 viền vàng; vị trí `x=118px·d, z=-110px·|d|, rotateY ∓35°`, độ mờ 1/.45/0, tự chạy 3s khi nằm trong khung nhìn và 6s sau thao tác; có nút ‹ ›, đếm "1 / 7", bấm ảnh giữa để phóng to.
8. **Tiệc cưới + bản đồ + dress code** (`observed`): thẻ viền vàng có tán lá ở đỉnh, giờ 30px, đón khách 16:30 / khai tiệc 18:00, nút "Xác nhận tham dự", khung bản đồ (nguồn chỉ có khung giữ chỗ "Bản đồ"), "Chỉ đường →", 4 ô màu dress code, ghi chú nghiêng.
9. **Lịch trình** (`observed`): sợi chỉ đỏ giữa, 4 mốc so le trái/phải, nút thắt họa tiết kim cương vàng, sợi chỉ vẽ dần 1,6s.
10. **Xác nhận tham dự** (`observed`): thẻ kem viền vàng, dấu sáp nghiêng 12° ở góc, chữ Hỷ tim; trường họ tên, Sẽ tham dự/Tiếc quá, số người, lời nhắn, "Bạn là khách của" (Nhà trai/Nhà gái), nút Oswald.
11. **Sổ lưu bút** (`observed`): danh sách lời chúc viền trái đỏ có chữ Hỷ mờ, nút "Viết lời chúc" mở bottom sheet.
12. **Hộp quà mừng** (`observed`): phong bao lì xì xoay −6°; mở ra hai phong bao đỏ (nắp lật, mã QR, tên ngân hàng/STK) bay ra hai bên; 4 ngôi sao nhấp nháy.
13. **Cảm ơn** (`observed`): hai dây pháo đung đưa, ảnh tròn viền vàng, hình papercut, "Đa tạ quý khách" Great Vibes 44px, tên viết tắt, dải sóng vàng.
14. **Dock** (`observed`): nút nhạc đĩa tròn nền `#6E0A12` viền vàng + nút về đầu trang có vòng tiến độ cuộn.

## 4. Tương tác JavaScript thực tế (observed)
Mở cổng bằng chạm dấu sáp; reveal khi cuộn; đếm ngược mỗi giây; băng chuyền tự chạy + phóng to; mở phong bao lì xì; bottom sheet lưu bút; nhạc Canon in D (Pachelbel, miền công cộng).

## 5. Phần Mây Hẹn bổ sung (không có ở nguồn, theo chuẩn hệ thống)
| Hạng mục | Cách chèn |
|---|---|
| Lời ngỏ & Chuyện tình yêu (section 2) | Mục kem sau Save the date, khung vòm vàng, chữ Great Vibes — cùng ngôn ngữ các mục liền kề |
| Sổ ký tên canvas | Thẻ kem viền vàng sau RSVP, nền giấy thuần, không ảnh người |
| Lễ vu quy (Nhà gái) | Khối cùng kiểu Lễ thành hôn, ẩn cho tới khi nhập giờ/địa chỉ |
| Tiểu sử cô dâu chú rể, slogan, địa chỉ tư gia | Dòng phụ nhỏ, tự ẩn khi để trống |
| Sao chép STK | Nút nhỏ trong phong bao lì xì |
