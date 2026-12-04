# MÂY HẸN — VIRTUAL WEDDING WORLD 3D
## BLENDER ASSET INVENTORY & PBR VENUE SPECIFICATION (W03 — V4 LIVING CINEMA & INTERACTIVE METAVERSE)

**Tên không gian:** Royal Crimson Grand Palace — Cung Điện Tiệc Cưới Hoàng Gia Trung Tâm Thành Phố (`V4 Living Cinema & Interactive Metaverse`)  
**Mã định danh:** `royal-crimson-marquee`  
**Phiên bản:** `v1` (Bản V4 Điện Ảnh Sống & Tương Tác Trực Tiếp — Phản Chiếu Gương Thực, Pháo Hoa Bầu Trời Thành Phố, Xe Lưu Thông, 28 Nhân Vật, Click Raycasting 27 Điểm Chạm & Nhạc Không Gian 3D)  
**Video tham chiếu:** `D:\File\FDown.vn_Tai_video_Facebook_720p (HD)_7b85.mp4` ("Lễ Tân Hôn — Cao Nhân & Trần Thảo", 29.09.2026, Monogram `NT`)  
**Tệp nguồn 3D (Blender 5.2.3 LTS):** `Blender/venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.blend` (`11,399,111 bytes`)  
**Tệp runtime WebGL (GLB + WebP PBR + SHA-256 Texture Dedup):** `public/assets/virtual-venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.glb` (`23,525,236 bytes` / **22.44 MB**)  
**Bản đồ Ranh giới & Va chạm Vật lý:** `public/assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders.json` (`7,855 bytes`)  
**Tài nguyên Âm thanh & Album Cưới Cục Bộ (`100% Local`):** `public/assets/virtual-venues/royal-crimson-marquee/v1/media/` (`wedding-bgm.mp3` `529,244 bytes` + 7 ảnh cưới HD `.webp`)  
**Video Walkthrough MP4 (Path-Traced Cycles GPU):** `docs/virtual-wedding-3d/renders/w03-pbr/w03_venue_walkthrough.mp4` (`2,084,580 bytes`, 60 khung hình @ 24fps)  
**Bản Demo Trình Duyệt (Pure Vanilla WebGL2 GGX PBR + Planar Mirror + MRT HDR Bloom + 880 Particles/Fireworks + 3D Raycasting + Spatial Web Audio):** `public/assets/virtual-venues/royal-crimson-marquee/v1/walkthrough-demo.html`  

---

## 1. THÔNG SỐ HÌNH HỌC, ĐÔ THỊ 360° VÀ KHÔNG GIAN CHUẨN METRIC (1 UNIT = 1.0M)

| Hạng mục | Kích thước / Tọa độ | Chi tiết Kiến trúc & Nghiệp vụ Tiệc cưới Chuẩn V2 |
| :--- | :--- | :--- |
| **Bối cảnh Thành phố 360° Sống Động (`city_environment_builder.py`)** | Nền đô thị `420m × 420m`, Quảng trường trung tâm `28.4m × 44.0m` | 4 đại lộ nhựa đường bóng nhẹ về đêm + **6 xe sedan chuyển động thực tế (`City_TrafficCar_S1/S2/N1/N2/W1/E1`) chạy quanh 4 đại lộ** + **360 hạt pháo hoa 3D bắn nở trên bầu trời cao ốc**, vỉa hè granite + ghế đá, **24 cây xanh đô thị** (216 lá/cây), **20 đèn đường cổ điển**, **21 nhà phố Tân Cổ Điển** (**12 biển cửa hiệu**), **31 cao ốc kính** (`108m`), bảng hiệu `MÂY HẸN LUXURY`, **Xe Hoa Maybach 10 chấu** kết tim 24 bông hồng 3D + 7 xe khách đỗ; mái ngoài rạp bọc **sống nóc vương miện vàng 24K + dải LED nóc & thanh gân mái vàng 24K** cho góc Flycam |
| **Cổng Vòm Quảng Trường & Ranh giới Di chuyển** | Khung bảo vệ `X ∈ [-13.30m, +13.30m]`, `Z ∈ [-11.35m, +28.15m]` | Hàng rào đá & sắt nghệ thuật mũi giáo mạ vàng + hàng cây hoàng dương + **Cổng Vòm Vàng 24K bắc qua 2 trụ đá Tân Cổ Điển kết 5 cụm hoa hồng 3D** + 2 bồn hoa đá cẩm thạch; khóa chặt nhân vật trong khuôn viên tiệc cưới |
| **Mặt Tiền Rạp Hoàng Gia & Tiền Sảnh 5 Sao** | Mặt tiền `Y = -20.58m`, Tiền sảnh có mái che `Y = -20.5m .. -13.5m` | **Diềm nhung đỏ lượn sóng + 2K Facade Crest (`LỄ TÂN HÔN — Cao Nhân & Trần Thảo`) + 46 chuỗi đèn pha lê rủ**; vách trái Quầy Lễ Tân ốp **nhung đỏ + khung phào chỉ vàng 24K + 3 đại tranh cưới có đèn rọi tranh**; 2 đèn chùm pha lê trần + Quầy QR + Photobooth Song Hỷ `囍` & `NT` 3D có **Thợ chụp ảnh DSLR chuyên nghiệp** tác nghiệp |
| **Cổng Rồng Phượng Bạch Ngọc & Chỉ Vàng 24K** | `Y = -13.50m`, rộng `18.40m × 4.45m`, cửa vòm thông thủy `3.16m` | **100% Điêu khắc 3D (`bmesh`) ngọc ngà ấm (`Roughness=0.34`, không cháy Bloom) điểm chỉ vàng 24K**: Rồng Bạch Ngọc sống lưng mạ vàng, sừng hươu & râu vàng, **Minh Châu phát sáng ("Long Phượng Chầu Ngọc")**, Phượng Hoàng cánh xếp tầng điểm vàng + 18 lông đuôi chữ S kép gắn mắt công vàng phát sáng, vòm LED hắt viền + vòm hoa hồng 3D nhiều cánh |
| **Đại Sảnh Sàn Gương Phản Chiếu Thực & Mưa Pha Lê** | `Y = -13.5m .. +5.0m`, lối đi gương rộng `2.20m` | **Phản Chiếu Gương Mặt Phẳng Thời Gian Thực (Pass 1B Planar Reflection FBO)** trên thảm lối đi Đỏ Ruby bóng gương viền LED vàng (triệt tiêu hoàn toàn vệt lóa trắng giả, soi ngược đèn chùm/vòm sân khấu/trụ hoa sắc nét), **Thảm Đại sảnh Damask 5 sao**, **Vòng hoa hồng treo trần mạ vàng 24K + 84 chuỗi mưa pha lê rủ**, 14 múi vòm sen nhung đỏ, 8 đèn chùm pha lê, 8 trụ pha lê, 6 đại tranh cưới |
| **16 Bàn tiệc 5 sao & 160 Ghế Tiffany/Chiavari** | `16 bàn` (`Ø1.50m`) / `160 ghế` xoay mặt **hướng vào tâm bàn** | Khăn trải bàn xếp nếp + dải váy nhung đỏ 2 viền vàng (0 Z-fighting), chân nến đồng 5 ngọn + hoa hồng 3D + **2 chai rượu vang Bordeaux nút vàng + 4 cốc nến thủy tinh phát sáng** + menu 2K + 10 bộ chén đĩa/ly Champagne; **12 khách dự tiệc ngồi kín 6 bàn trung tâm** + hỗ trợ **Click trực tiếp từng bàn để xem Thực Đơn 6 Món & Ngồi Vào Bàn (`sitAtTable`)** |
| **Sân Khấu 3 Lớp Vòm, Đèn Quét Moving-Head & Pháo Điện** | Bậc tam cấp (`+0.22m`) → Catwalk (`+0.45m`) → Sân khấu (`+0.65m`) | **3 lớp vòm ánh sáng vàng 24K đồng tâm + mành đèn đom đóm 22 sợi + 4 luồng đèn Moving-Head quét nhịp nhàng (`Stage_MovingBeam_01..04`)**, **4 máy Pháo Điện (Cold Spark Fountains)** + **MC dẫn lễ cầm micro không dây**, bánh cưới 5 tầng, tháp 30 ly Champagne, 6 Mâm Quả, ban nhạc 3 người, 2 màn LED `3.10m × 1.74m` phát Livestream trực tiếp |

---

## 2. BẢNG ĐO LƯỜNG HIỆU NĂNG & KIỂM ĐỊNH VA CHẠM THỰC TẾ (WEBGL2 BENCHMARK)

Đo tự động bằng Headless Chromium (`Blender/scripts/verify_webgl2_v2.mjs`, `--enable-webgl --use-angle=d3d11`) trên `walkthrough-demo.html`:

| Chỉ số kỹ thuật | Kết quả đo thực tế (`V4 Living Cinema & Interactive`) | Đánh giá |
| :--- | :--- | :--- |
| **Dung lượng tệp `.glb` (WebP 86% + SHA-256 Texture Dedup)** | **22.44 MB** (`23,525,236 bytes`, gồm 28 nhân vật, Thành phố 360°, 6 xe lưu thông, mái vàng 24K & 43 texture PBR 2K) | **ĐẠT (Nạp tức thì 339–517 ms)** |
| **Tổng số Tam giác / Đỉnh** | **553,609 triangles / 361,120 vertices** | **ĐẠT** |
| **Số Mesh / Node / Draw Calls** | **620 meshes / 2,860 nodes / 2,258–4,503 draw calls** (đã gồm Pass 1B Planar Reflection, Shadow 2K, 880 hạt & 5 pass MRT HDR Bloom) | **ĐẠT** |
| **FPS Desktop (`1440×900`, High + Planar Mirror + HDR Bloom)** | **60–97 FPS** (`9.9–20 ms/frame`, thanh Topbar 1 hàng `48px` không đè UI) | **ĐẠT** |
| **FPS Mobile (`390×844`, Lite Tier)** | **86–100 FPS** (`10.0 ms/frame`, thanh camera 1 hàng cuộn ngang) | **ĐẠT** |
| **Kiểm định V4 (Phản chiếu gương, Xe chạy, Đèn quét, 27 Hotspot)** | `reflSupported = true`, `trafficMoved = true` (6 xe), `movingBeams = 4`, `hotspotCount = 27`, `seatedOk = true` (`y = 1.24m`), `topbarSingleRow = true` | **100% ĐẠT** |
| **Kiểm định Ranh giới Hàng rào & Cổng Rồng Phượng** | `fenceClamped = true` (`z ≤ 28.15m`), `gateWallBlocked = true`, `gateArchClear = true` | **100% ĐẠT** |
| **Kiểm định Va chạm 16 Bàn tiệc, Độ cao Sân khấu & 5 Khung giờ** | `tableBlocked = true` (`2.35m`), `elevationsOk = true` (`0m → 0.45m → 0.65m`), `businessTimelineValid = true` | **100% ĐẠT** |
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
- **`12:00 / 17:00 / 20:00 — CEREMONY / BANQUET / GALA`**: Bật `NPC_Ceremony_*` (Cô dâu & Chú rể trên Sân khấu chính, **MC dẫn lễ cầm micro không dây**, ban nhạc 3 thành viên biểu diễn, **12 khách dự tiệc ngồi kín 6 bàn trung tâm** đúng hướng trên ghế Tiffany quanh bàn tiệc), ẩn `NPC_Arrival_*` để tuyệt đối không bao giờ trùng lặp Cô dâu/Chú rể ở 2 nơi cùng lúc.
- **Nhóm cố định hành lang sạch (`NPC_Always_*`, tổng 28 nhân vật toàn cảnh)**: 2 nhân viên phục vụ bê khay đi trong hành lang `X = ±4.90m` (không xuyên bàn/không chắn thảm đỏ), **Thợ chụp ảnh chuyên nghiệp cầm DSLR tại Photobooth**, lễ tân quầy QR, khách đang quét QR đối diện lễ tân, lễ tân đón cổng và cặp khách trò chuyện cánh quảng trường. Toàn bộ texture nhân vật được gộp trùng thông minh theo mã băm nội dung SHA-256 (`hashlib.sha256`) đảm bảo khuôn mặt sắc nét 100% và giữ file `.glb` gọn nhẹ.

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
3. **7 Ảnh chụp Chạy thực tế trên Trình duyệt WebGL2 V4 Living Cinema (Desktop & Mobile — 0 lỗi)**:
   - [w03_browser_01_desktop_foyer.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_01_desktop_foyer.png) — Desktop `1440×900` tại Quảng trường, Cổng Rồng Phượng Vàng 24K, Thợ chụp ảnh DSLR & Phản chiếu gương (`72–91 FPS`)
   - [w03_browser_02_desktop_aisle.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_02_desktop_aisle.png) — Desktop `1440×900` Đại sảnh Bầu trời sao, 12 khách ngồi bàn tiệc, Mưa pha lê & Sàn gương ruby phản chiếu thực (`72–94 FPS`)
   - [w03_browser_03_desktop_stage_live.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_03_desktop_stage_live.png) — Desktop `1440×900` Sân khấu có MC cầm micro, Pháo điện lạnh & bật Livestream LED 16:9 tiếng Việt (`91 FPS`)
   - [w03_browser_04_mobile_390x844.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_04_mobile_390x844.png) — Mobile `390×844` chế độ `Lite` thanh camera cuộn ngang 1 hàng (`86–100 FPS`)
   - [w03_browser_05_desktop_qr_reception.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_05_desktop_qr_reception.png) — Desktop `1440×900` Quầy Lễ tân QR Check-In dưới ánh Hoàng hôn 17:00 (`91 FPS`)
   - [w03_browser_06_city_overview.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_06_city_overview.png) — Desktop `1440×900` Toàn cảnh 360° Thành phố Đêm, mái rạp gân vàng 24K, 6 xe chạy quanh đại lộ & **Pháo hoa 3D nở rực bầu trời cao ốc** (`97–100 FPS`)
   - [w03_browser_07_interactive_modal.png](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_browser_07_interactive_modal.png) — Giao diện Modal Quiet-Luxury khi Click trực tiếp Bàn Tiệc VIP #06 (Thực đơn Hoàng Gia 6 món + nút Ngồi Vào Bàn Tiệc)
4. **Video Walkthrough MP4 (Path-Traced Cycles GPU)**:
   - [w03_venue_walkthrough.mp4](file:///d:/Project/Laravel/mayhen.vn/docs/virtual-wedding-3d/renders/w03-pbr/w03_venue_walkthrough.mp4) (`2,084,580 bytes`, 60 khung hình @ 24fps từ Quảng trường qua Cổng Rồng Phượng vào tới Sân khấu)
