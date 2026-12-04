# ĐẶC TẢ KỸ THUẬT CẢNH BLENDER, ĐÔ THỊ 360° & TƯƠNG TÁC METAVERSE V4 (V4 LIVING CINEMA SPECIFICATION)

## 1. Hệ Tọa Độ, Đơn Vị Đo & Cấu Trúc Không Gian Đô Thị 360° Sống Động
- **Phần mềm dựng gốc:** Blender `5.2.3 LTS` (xuất `glTF 2.0 Binary .glb` nén texture WebP 86% + gộp trùng texture theo SHA-256 + tệp va chạm `venue_colliders.json`).
- **Hệ đơn vị:** `Metric` (`Unit Scale = 1.000`, `1 Blender Unit = 1,00 mét`).
- **Quy ước trục tọa độ (Blender Z-up → WebGL glTF Y-up: `z_webgl = -y_blender`)**:
  - **Vòng Đô thị 360° (`X, Y ∈ [-210m, +210m]`):** 4 đại lộ nhựa đường bao quanh quảng trường (`Y = -36m`, `Y = +22m`, `X = ±24m`), vỉa hè đá granite, hàng cây xanh 216 lá/cây, 20 cột đèn 2 tay cổ điển, 21 nhà phố Tân Cổ Điển (Vòng 1), 31 tòa cao ốc chọc trời cao đến `108m` (Vòng 2) và Xe Hoa Cô Dâu đỗ ngay mặt tiền đại lộ Nam (`Y = -34.2m`).
  - **Quảng Trường Đám Cưới Trung Tâm (`X ∈ [-14.2m, +14.2m], Y ∈ [-29.0m, +15.0m]`):** Bao bọc bởi hàng rào đá & sắt nghệ thuật, cổng trụ bình hoa hồng lớn; mặt sân lát đá granite PBR.
  - **Tiền Sảnh Có Mái Che (`Y = -20.5m .. -13.5m`):** Nằm gọn dưới 2 khoang mái rạp bảo vệ mưa nắng — Cánh trái: Quầy Lễ Tân + Kiosk QR Check-In + Bảng chào `Lễ Tân Hôn`; Cánh phải: Bục Photobooth chữ Song Hỷ `囍` 3D & Monogram `NT` có chân chữ.
  - **Cổng Rồng Phượng Bạch Ngọc 3D Điêu Khắc (`Y = -13.5m`):** 2 cánh rèm nhung đỏ xếp nếp chắn vật lý (`X ∈ [-9.35..-1.55]` và `[+1.55..+9.35]`), bắt buộc khách bước qua cửa vòm chính thông thủy rộng `3,16 m`.
  - **Đại Sảnh Tiệc Bầu Trời Sao (`Y = -13.5m .. +5.0m`):** 16 bàn tròn `Ø1.50m` (160 ghế Chiavari trắng hướng mặt vào tâm bàn), lối đi Thảm Đỏ Hoàng Gia rộng `2,20 m` ở giữa và 2 hành lang phục vụ sạch tại `X = ±4,90 m`.
  - **Sân Khấu Nghi Lễ & Catwalk (`Y = +4.7m .. +12.0m`):** Bậc bước lên `0,22 m` → Sàn Catwalk `0,45 m` → Sân khấu chính `0,65 m` (bánh cưới 5 tầng, tháp 30 ly Champagne, 6 Mâm Quả truyền thống, ban nhạc 3 thành viên và 2 màn hình LED 16:9).

---

## 2. Cơ Chế Giới Hạn Di Chuyển & Va Chạm Vật Lý (`venue_colliders.json`)
Tệp `public/assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders.json` được xuất đồng bộ 1:1 từ tọa độ hình học Blender trong `build_w03_venue.py` và thực thi trực tiếp trong `MayHenVirtualVenueViewer._resolveCollisions()`:
1. **Ranh giới Bao ngoài Quảng trường (`perimeter`):** Cưỡng chế tuyệt đối `X ∈ [-13.30, +13.30]` và `Z ∈ [-11.35, +28.15]` (bán kính thân người `playerRadius = 0.34m`), ngăn nhân vật xuyên qua hàng rào ra đại lộ giao thông và hiển thị thông báo Toast ngữ cảnh + vòng ranh giới nét đứt vàng trên Minimap 2D trực tiếp.
2. **18 Khối hộp Va chạm Cứng (`aabbs`):** 2 cánh Cổng Rồng Phượng (bắt buộc đi qua vòm trung tâm), 2 vách rạp trái/phải, Quầy Lễ Tân, Kiosk QR, Bảng chào, Bục Photobooth, 2 mép sân khấu không có bậc thang (ép đi lên qua bậc Catwalk), Bánh cưới, Tháp ly, Bàn Mâm Quả, Trống, Piano, 2 Tháp loa và Bàn FOH.
3. **34 Vòng tròn Va chạm (`circles`):** 16 cụm Bàn tiệc + vòng ghế (`R = 1.36m`, kèm xử lý an toàn chống kẹt tâm chết `dist < 1e-4`), 14 trụ hoa pha lê và 4 giá ảnh cưới quảng trường.
4. **3 Bậc Độ Cao Sàn (`elevations`):** Tự động nội suy mượt độ cao mắt nhìn (`eyeHeight = 1.62m + groundH`) khi bước từ Sàn chính (`0.00m`) → Bậc Catwalk (`0.22m`) → Catwalk (`0.45m`) → Sân khấu chính (`0.65m`).
5. **6 Vùng Ngữ Cảnh (`zones`):** Tự động cập nhật thanh vị trí thời gian thực khi di chuyển qua Cổng Quảng Trường, Quầy QR, Photobooth, Cổng Rồng Phượng, Đại Sảnh và Sân Khấu.

---

## 3. Năm Trạng Thái Ánh Sáng & Chuyển Pha Nghiệp Vụ Tiệc Cưới

| Mã khung giờ | Pha Nghiệp Vụ | Bầu trời 360° & Thành phố | Trạng thái Nhân vật & Ánh sáng Rạp |
| :--- | :--- | :--- | :--- |
| `DAWN_05H` (`05:00`) | **PREPARATION** (Chuẩn bị sảnh) | Bình minh xanh chàm ánh hồng, đèn thành phố bật `85%` | Ẩn Cô dâu Chú rể, Ban nhạc & Khách tiệc; chỉ nhân sự chuẩn bị và ánh sáng ấm dịu |
| `MORNING_08H` (`08:00`) | **GUEST_ARRIVAL** (Đón khách Tiền sảnh) | Nắng sáng trong xanh, đèn cao ốc tắt dần (`15%`) | **Bật Cô Dâu & Chú Rể đón khách tại Photobooth Tiền sảnh** (`NPC_Arrival_*`), ẩn nhóm sân khấu (`NPC_Ceremony_*`) |
| `NOON_12H` (`12:00`) | **CEREMONY** (Cử hành Lễ Tân Hôn) | Nắng trưa rực rỡ ngoài phố, đèn cao ốc tắt (`8%`) | Cô Dâu & Chú Rể tiến lên Sân khấu chính + Ban nhạc biểu diễn + Khách ngồi bàn tiệc (`NPC_Ceremony_*`), ẩn `NPC_Arrival_*` |
| `SUNSET_17H` (`17:00`) | **BANQUET** (Tiệc Hoàng Hôn) | Hoàng hôn cam hổ phách rực rỡ, đèn thành phố bật `95%` | Ánh nắng xiên vàng ấm hòa quyện đèn chùm pha lê, giữ nguyên tổ chức Nghi lễ & Tiệc |
| `NIGHT_20H` (`20:00`) | **GALA** (Dạ Tiệc Đêm Thành Phố) | Bầu trời đêm có sao + **Pháo hoa 3D nở rực trên bầu trời cao ốc** + 6 xe chạy quanh 4 đại lộ + 52 tòa nhà lên đèn | 8 đèn chùm pha lê + trần sao + 4 đèn Moving-Head quét nhịp + MC cầm micro + 12 khách ngồi bàn tiệc + 2 màn LED 16:9 rực rỡ |

---

## 4. Kiến Trúc Điện Ảnh Sống & Tương Tác Trực Tiếp V4 (`mayhen-webgl-glb-viewer.js` & `walkthrough-demo.html`)
1. **Phản Chiếu Gương Mặt Phẳng Thời Gian Thực (Pass 1B Planar Mirror Reflection):** Phản chiếu camera qua mặt phẳng `y = 0.018m` vào bộ đệm FBO bán phân giải, chiếu UV chính xác lên vật liệu `Mat_Red_Carpet_Royal` với lớp phủ ruby bóng gương — loại bỏ hoàn toàn vệt lóa trắng giả và soi ngược sắc nét đèn chùm, vòm sân khấu và trụ hoa.
2. **Đô Thị Sống & Pháo Hoa Bầu Trời 3D:** 6 xe sedan (`City_TrafficCar_S1/S2/N1/N2/W1/E1`) chạy liên tục quanh 4 đại lộ, 4 đèn sân khấu `Stage_MovingBeam_01..04` quét nhịp nhàng, cùng 360 hạt pháo hoa 3D (6 chùm nở xen kẽ trên bầu trời cao ốc) và mái rạp ngoài gắn sống nóc & thanh gân vàng 24K.
3. **Click Raycasting 3D (27 Điểm Chạm) & 4 Modal Tương Tác Quiet Luxury:**
   - **Quầy Lễ Tân / Kiosk QR (`qr`):** Mở mã VietQR mừng cưới & Sổ Lưu Bút trực tuyến (gửi lời chúc thả bong bóng vàng bay lên trời + bắn pháo hoa).
   - **16 Bàn Tiệc VIP (`table_1..16`):** Xem Thực đơn Hoàng Gia 6 món và nút **"Ngồi Vào Bàn Tiệc"** (`sitAtTable`, hạ mắt nhìn về `1.24m` hướng thẳng Sân khấu; nhấn WASD tự động đứng dậy mượt mà).
   - **Photobooth & 7 Đại Tranh Cưới (`album`):** Mở Lightbox HD duyệt mượt 7 ảnh cưới cục bộ trong `media/*.webp`.
   - **Sân Khấu & Bánh Cưới (`stage`):** Khai hỏa Pháo Điện & Pháo Hoa Thành Phố, bật/tắt Livestream LED 16:9 và gửi nhanh lời chúc.
4. **Âm Thanh Không Gian 3D Web Audio API (`100% Local`):** Nạp `media/wedding-bgm.mp3` đi qua bộ lọc `BiquadFilterNode (lowpass)` và `GainNode` tự động trầm ấm/nhỏ dần ngoài Quảng trường và trong trẻo vang rộng khi bước qua Cổng Rồng Phượng vào Đại sảnh, kèm chuông lấp lánh tổng hợp khi chúc phúc.
