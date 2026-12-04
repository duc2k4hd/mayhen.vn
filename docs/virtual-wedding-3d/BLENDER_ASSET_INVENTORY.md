# MÂY HẸN — VIRTUAL WEDDING WORLD 3D
## BLENDER ASSET INVENTORY & PBR VENUE SPECIFICATION (W03 — V2 CITY-CENTER EDITION)

**Tên không gian:** Royal Crimson Grand Pavilion — Quảng Trường Trung Tâm Thành Phố (`V2 Photorealistic City-Center Edition`)  
**Mã định danh:** `royal-crimson-marquee`  
**Phiên bản:** `v1` (Bản tái thiết V2 Trung tâm Thành phố 360° + Điêu khắc Rồng Phượng 3D + Va chạm Thực)  
**Video tham chiếu:** `D:\File\FDown.vn_Tai_video_Facebook_720p (HD)_7b85.mp4` ("Lễ Tân Hôn — Cao Nhân & Trần Thảo", 29.09.2026, Monogram `NT`)  
**Tệp nguồn 3D (Blender 5.2.3 LTS):** `Blender/venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.blend` (`8,367,598 bytes`)  
**Tệp runtime WebGL (GLB + WebP PBR):** `public/assets/virtual-venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.glb` (`17,450,632 bytes` / **16.64 MB**)  
**Bản đồ Ranh giới & Va chạm Vật lý:** `public/assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders.json` (`7,855 bytes`)  
**Video Walkthrough MP4 (Path-Traced Cycles GPU):** `docs/virtual-wedding-3d/renders/w03-pbr/w03_venue_walkthrough.mp4` (`2,084,580 bytes`, 60 khung hình @ 24fps)  
**Bản Demo Trình Duyệt (Pure Vanilla WebGL2 GGX PBR + Shadows + Collision + Minimap):** `public/assets/virtual-venues/royal-crimson-marquee/v1/walkthrough-demo.html`  

---

## 1. THÔNG SỐ HÌNH HỌC, ĐÔ THỊ 360° VÀ KHÔNG GIAN CHUẨN METRIC (1 UNIT = 1.0M)

| Hạng mục | Kích thước / Tọa độ | Chi tiết Kiến trúc & Nghiệp vụ Tiệc cưới Chuẩn V2 |
| :--- | :--- | :--- |
| **Bối cảnh Thành phố 360° (`city_environment_builder.py`)** | Nền đô thị `420m × 420m`, Quảng trường trung tâm `28.4m × 44.0m` | 4 đại lộ nhựa đường kẻ vạch vàng + vạch sang đường, vỉa hè đá granite, **24 cây xanh đô thị** (216 lá tách góc/cây), **20 đèn đường cổ điển 2 tay**, **21 nhà phố Tân Cổ Điển** (Vòng 1, cửa kính ấm + mái hiên + ban công), **31 tòa cao ốc kính chọc trời** (Vòng 2, cao tới `108m` + ăng-ten/đèn tín hiệu), bảng hiệu mái `MÂY HẸN LUXURY`, **Xe Hoa Cô Dâu** sơn trắng ngọc trai kết hoa hồng 3D + 7 xe sedan khách đỗ ven đại lộ |
| **Hàng rào Quảng trường & Ranh giới Di chuyển** | Khung bảo vệ `X ∈ [-13.30m, +13.30m]`, `Z ∈ [-11.35m, +28.15m]` | Hàng rào đá & sắt nghệ thuật mũi giáo mạ vàng + hàng cây hoàng dương + trụ cổng bình hoa hồng lớn; khóa chặt nhân vật trong khuôn viên tiệc cưới (không đi lạc ra đại lộ) |
| **Khung Rạp Hoàng Gia (`wedding_assets_builder.py`)** | Khẩu độ `18.60m` (`X = -9.3m..+9.3m`), dài `32.5m` (`Y = -20.5m..+12.0m`) | **Giàn truss nhôm không gian 4 thanh chủ + giằng zíc-zắc thật** (không dùng hộp vuông thô), mái 2 mái lót bạt đen bầu trời sao tách riêng bản đồ phát sáng `tex_starlight_emissive.png` |
| **Tiền sảnh có mái che (`Y = -20.5m .. -13.5m`)** | 2 khoang mái phía trước Cổng Rồng Phượng | Nghiệp vụ chuẩn thực tế: **Quầy Lễ tân + Kiosk Quét mã QR Check-In + Bảng chào Lễ Tân Hôn** (cánh trái) và **Photobooth chữ Song Hỷ `囍` 3D + Monogram `NT` có chân chữ + tháp hoa hồng 3D** (cánh phải) được che mưa nắng hoàn toàn dưới mái rạp |
| **Cổng Rồng Phượng Bạch Ngọc 3D Điêu Khắc** | `Y = -13.50m`, rộng `18.40m × 4.45m`, cửa vòm thông thủy `3.16m` | **100% Điêu khắc hình khối 3D thuần (`bmesh`)**: Rồng Bạch Ngọc uốn lượn đủ lớp vảy nổi, sừng hươu, râu, móng vuốt, mây lành; Phượng Hoàng sải cánh xếp tầng với 18 lông đuôi uốn cong chữ S kép; vòm hoa hồng đỏ nhiều lớp cánh (14 cánh/bông) xoay hướng trực diện khán giả; nền rèm nhung đỏ rượu vang xếp nếp 3D + đèn chùm pha lê + dây bóng Edison |
| **Đại sảnh Bầu trời sao & Thảm đỏ Hoàng gia** | `Y = -13.5m .. +5.0m`, lối đi rộng `2.20m` | 14 múi vòm sen nhung đỏ + vòng treo vàng 24K, dải lụa kem gợn sóng 3D, **8 đèn chùm pha lê 8 tay cong chữ S** đủ nến/bầu pha lê/chuỗi hạt, 8 trụ pha lê phát sáng gắn hoa hồng 3D, 6 đại tranh cưới viền vàng dọc 2 vách |
| **16 Bàn tiệc 5 sao & 160 Ghế Tiffany/Chiavari** | `16 bàn` (`Ø1.50m`) / `160 ghế` xoay mặt **hướng vào tâm bàn** | Khăn trải bàn xếp nếp gợn sóng chạm sàn, chân nến đồng 5 ngọn + cụm hoa hồng 3D tâm bàn, menu thực đơn & biển số bàn VIP chữ Việt 2K, **10 bộ chén đĩa 5 sao/bàn** (đĩa lót vàng, đĩa sứ lõm, bát súp, khăn ăn gấp tam giác đỏ, đũa gác đũa, ly rượu vang pha lê rỗng chân cao) |
| **Sân khấu Nghi lễ, Catwalk & 2 Màn LED 16:9** | Bậc tam cấp (`+0.22m`) → Catwalk (`+0.45m`) → Sân khấu (`+0.65m`) | Phông nhung xếp nếp + vòng hào quang đôi + chữ `NT` serif 3D, bánh cưới 5 tầng, tháp 30 ly Champagne 4 tầng, **6 Tráp Mâm Quả đỏ-vàng truyền thống Việt Nam**, bộ trống Jazz 5 mảnh + đàn phím 61 phím + 2 tháp loa lưới đen + máy làm mát hướng vào sảnh + bàn FOH, 2 màn LED `3.10m × 1.74m` hỗ trợ phát Livestream trực tiếp, gobo ánh sáng alpha mềm trong suốt |

---

## 2. BẢNG ĐO LƯỜNG HIỆU NĂNG & KIỂM ĐỊNH VA CHẠM THỰC TẾ (WEBGL2 BENCHMARK)

Đo tự động bằng Headless Chromium (`Blender/scripts/verify_webgl2_v2.mjs`, `--enable-webgl --use-angle=d3d11`) trên `walkthrough-demo.html`:

| Chỉ số kỹ thuật | Kết quả đo thực tế (`V2 City-Center`) | Đánh giá |
| :--- | :--- | :--- |
| **Dung lượng tệp `.glb` (nén WebP 86%)** | **16.64 MB** (`17,450,632 bytes`, giảm 40% so với V1 dù bổ sung toàn bộ thành phố 360° + 39 texture PBR 2K) | **ĐẠT (Nạp tức thì 305–380 ms)** |
| **Tổng số Tam giác / Đỉnh** | **381,397 triangles / 253,718 vertices** | **ĐẠT** |
| **Số Mesh / Node / Draw Calls** | **490 meshes / 2,008 nodes / 1,911 draw calls** | **ĐẠT** |
| **FPS Desktop (`1440×900`, High + Shadow 2K + GGX PBR)** | **94–100 FPS** (`10.0 ms/frame`) | **ĐẠT** |
| **FPS Mobile (`390×844`, Lite Tier)** | **83–91 FPS** (`10–20 ms/frame`, thanh camera 1 hàng cuộn ngang) | **ĐẠT** |
| **Kiểm định Ranh giới Hàng rào Quảng trường** | `fenceClamped = true` (cưỡng chế `z ≤ 28.15m`, bật toast cảnh báo) | **100% ĐẠT** |
| **Kiểm định Cổng Rồng Phượng (Chặn cánh / Mở cửa vòm)** | `gateWallBlocked = true`, `gateArchClear = true` | **100% ĐẠT** |
| **Kiểm định Va chạm 16 Bàn tiệc (gồm cả tâm chết)** | `tableBlocked = true` (`tablePushDist = 2.35m`) | **100% ĐẠT** |
| **Kiểm định Leo bậc Sân khấu & Nghiệp vụ 5 Khung giờ** | `elevationsOk = true` (`0m → 0.45m → 0.65m`), `businessTimelineValid = true` | **100% ĐẠT** |
| **Lỗi Console / PageError (Desktop + Mobile)** | **0 lỗi** (`TOTAL_ERRORS: 0`) | **ĐẠT** |

---

## 3. HỆ THỐNG 39 TEXTURE PBR 2K & BIỂN BẢNG TIẾNG VIỆT NỘI BỘ

Sinh tự động bằng `Blender/scripts/generate_signage_textures.mjs` (Chromium 2K `'Times New Roman'` có dấu Việt sắc nét, loại bỏ hoàn toàn chữ bitmap pixel 5×7) và `Blender/scripts/generate_pbr_textures.py` (100% nội bộ, không dùng CDN ngoài):

- **8 Biển bảng & Ấn phẩm Tiếng Việt 2K**: `tex_led_idle_slate.png`, `tex_qr_checkin_standee.png`, `tex_welcome_left.png`, `tex_welcome_right.png`, `tex_gate_monogram_plaque.png`, `tex_table_menu.png`, `tex_table_number.png`, `tex_city_billboard_01.png`.
- **Bộ PBR Đô thị & Quảng trường (Albedo + Normal + Emissive)**: `tex_plaza_granite_*`, `tex_city_asphalt_*`, `tex_city_shophouse_*`, `tex_city_tower_*`.
- **Bộ PBR Vật liệu Cưới & Ánh sáng**: `tex_velvet_burgundy*`, `tex_ivory_silk_*`, `tex_red_carpet_*`, `tex_starlight_velvet.png` + `tex_starlight_emissive.png`, `tex_turf_*`, `tex_gobo_alpha.png` (alpha mềm trong suốt), cùng 7 ảnh cưới nội bộ độ phân giải cao (`tex_couple_canvas.png`, `tex_wedding_photo_01..06.png`).

---

## 4. NHÂN VẬT NGƯỜI THẬT 3D & NGHIỆP VỤ THEO DÒNG THỜI GIAN TIỆC CƯỚI

Toàn bộ nhân vật dùng mô hình 65-bone đã tinh chỉnh trong `Blender/scripts/human_character_builder.py` (loại bỏ râu/kính/hóa trang lạ, đồng bộ `arm.rotation_mode = "XYZ"`, tóc đen tự nhiên người Việt, hạ góc vai tự nhiên `±27°..29°` triệt tiêu lỗi giơ tay cứng, váy cưới satin xếp nếp + khăn voan + bó hoa hồng 3D cho Cô dâu, nhạc cụ 3D thật cho ban nhạc) và gắn thẻ nghiệp vụ chuyển đổi tự động theo 5 khung giờ:

- **`05:00 — PREPARATION` (`DAWN_05H`)**: Chỉ nhân sự chuẩn bị & lễ tân (`NPC_Always_*`), ẩn cô dâu chú rể/ban nhạc/khách tiệc.
- **`08:00 — GUEST_ARRIVAL` (`MORNING_08H`)**: Bật `NPC_Arrival_Bride` & `NPC_Arrival_Groom` đón khách chụp ảnh tại Photobooth tiền sảnh; ẩn nhóm sân khấu (`NPC_Ceremony_*`).
- **`12:00 / 17:00 / 20:00 — CEREMONY / BANQUET / GALA`**: Bật `NPC_Ceremony_*` (Cô dâu & Chú rể trên Sân khấu chính, ban nhạc 3 thành viên biểu diễn, 4 khách ngồi đúng hướng trên ghế Tiffany quanh bàn tiệc), ẩn `NPC_Arrival_*` để tuyệt đối không bao giờ trùng lặp Cô dâu/Chú rể ở 2 nơi cùng lúc.
- **Nhóm cố định hành lang sạch (`NPC_Always_*`)**: 2 nhân viên phục vụ bê khay đi trong hành lang `X = ±4.90m` (không xuyên bàn/không chắn thảm đỏ), lễ tân quầy QR, khách đang quét QR đối diện lễ tân, lễ tân đón cổng và cặp khách trò chuyện cánh quảng trường.

---

## 5. BỘ ẢNH RENDER CYCLES, VIDEO WALKTHROUGH & ẢNH CHỤP WEBGL2 (100% V2 CITY)

1. **7 Góc nhìn Kiến trúc Đô thị, Cổng Rồng Phượng & Chi tiết PBR (Cycles GPU CUDA)**:
   - [w03_01_overview.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_01_overview.png) — Toàn cảnh đám cưới nằm giữa Quảng trường Trung tâm Thành phố 360°
   - [w03_02_foyer_entrance.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_02_foyer_entrance.png) — Cận cảnh Cổng Rồng Phượng Bạch Ngọc 3D điêu khắc, hoa hồng nhiều cánh & Tiền sảnh có mái che
   - [w03_03_aisle_to_stage.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_03_aisle_to_stage.png) — Trục Thảm đỏ Đại sảnh Bầu trời sao, vòm sen nhung đỏ, 8 đèn chùm pha lê & Sân khấu
   - [w03_04_stage_gala_night.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_04_stage_gala_night.png) — Sân khấu Nghi lễ, Cô dâu Chú rể, bánh cưới 5 tầng, tháp ly Champagne, 6 Mâm Quả, ban nhạc & 2 màn LED
   - [w03_05_foyer_photobooth.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_05_foyer_photobooth.png) — Tiền sảnh Quầy Lễ tân QR Check-In 2K tiếng Việt, bảng chào & tương tác đón khách
   - [w03_06_dining_table_detail.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_06_dining_table_detail.png) — Cận cảnh Bàn tiệc 5 sao, bộ chén đĩa/ly pha lê, thực đơn 2K & ghế Chiavari hướng vào tâm bàn
   - [w03_07_characters_closeup.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_07_characters_closeup.png) — Mặt tiền Đại lộ Thành phố, Xe Hoa Cô Dâu, hàng rào quảng trường, cây xanh & nhà phố
2. **5 Khung giờ Ánh sáng & Nghiệp vụ trên nền Thành phố (Cycles GPU CUDA)**:
   - [w03_lighting_01_dawn_05h.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_lighting_01_dawn_05h.png) — `05:00` Bình minh chuẩn bị sảnh
   - [w03_lighting_02_morning_08h.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_lighting_02_morning_08h.png) — `08:00` Đón khách sáng (Cô Dâu Chú Rể đứng đón tại Photobooth Tiền sảnh)
   - [w03_lighting_03_noon_12h.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_lighting_03_noon_12h.png) — `12:00` Nghi lễ giữa trưa nắng trong
   - [w03_lighting_04_sunset_17h.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_lighting_04_sunset_17h.png) — `17:00` Hoàng hôn cam hổ phách trung tâm thành phố
   - [w03_lighting_05_night_20h.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_lighting_05_night_20h.png) — `20:00` Dạ tiệc đêm thành phố lên đèn rực rỡ
3. **6 Ảnh chụp Chạy thực tế trên Trình duyệt WebGL2 GGX PBR (Desktop & Mobile — 0 lỗi)**:
   - [w03_browser_01_desktop_foyer.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_01_desktop_foyer.png) — Desktop `1440×900` tại Quảng trường & Cổng Rồng Phượng 3D kèm Minimap ranh giới (`100 FPS`)
   - [w03_browser_02_desktop_aisle.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_02_desktop_aisle.png) — Desktop `1440×900` Đại sảnh Bầu trời sao & 2 màn LED tĩnh sắc nét (`100 FPS`)
   - [w03_browser_03_desktop_stage_live.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_03_desktop_stage_live.png) — Desktop `1440×900` Sân khấu bật Livestream LED 16:9 tiếng Việt (`100 FPS`)
   - [w03_browser_04_mobile_390x844.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_04_mobile_390x844.png) — Mobile `390×844` chế độ `Lite` thanh camera cuộn ngang 1 hàng (`83–91 FPS`)
   - [w03_browser_05_desktop_qr_reception.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_05_desktop_qr_reception.png) — Desktop `1440×900` Quầy Lễ tân QR Check-In dưới ánh Hoàng hôn 17:00 (`100 FPS`)
   - [w03_browser_06_city_overview.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_06_city_overview.png) — Desktop `1440×900` Toàn cảnh 360° Thành phố Đêm & Quảng trường Tiệc cưới (`100 FPS`)
4. **Video Walkthrough MP4 (Path-Traced Cycles GPU)**:
   - [w03_venue_walkthrough.mp4](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_venue_walkthrough.mp4) (`2,084,580 bytes`, 60 khung hình @ 24fps từ Quảng trường qua Cổng Rồng Phượng vào tới Sân khấu)
