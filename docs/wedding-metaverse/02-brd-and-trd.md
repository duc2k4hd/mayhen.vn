# 02. ĐẶC TẢ YÊU CẦU NGHIỆP VỤ (BRD) & ĐẶC TẢ YÊU CẦU KỸ THUẬT (TRD) — DELIVERABLES #3 & #4

---

## PHẦN A — ĐẶC TẢ YÊU CẦU NGHIỆP VỤ (BUSINESS REQUIREMENTS DOCUMENT — BRD)

### A.1. Tầm nhìn & Nguyên tắc Sản phẩm
**Mayhen Wedding Metaverse** là không gian tổ chức đám cưới 3D thời gian thực chạy trực tiếp trên trình duyệt web (không cài app), cho phép khách mời di chuyển, trò chuyện giọng nói/nhắn tin theo khoảng cách, ngồi đúng bàn tiệc đã xếp từ thiệp cưới, xem nghi lễ tự động theo lịch trình và xem livestream trực tiếp từ điện thoại chủ thiệp.

**Thứ tự ưu tiên quyết định khi đánh đổi kỹ thuật:**
1. Trải nghiệm người dùng (UX) → 2. Tính ổn định → 3. Hiệu năng → 4. Tính nhất quán dữ liệu → 5. Khả năng mở rộng → 6. Chất lượng hình ảnh (linh hoạt theo thiết bị) → 7. Chi phí vận hành.

---

### A.2. Quy định Tạo & Quản lý Đám cưới Online (Host Lifecycle)

| Mã YC | Yêu cầu nghiệp vụ chi tiết |
| :--- | :--- |
| **BR-01 (Quyền PRO)** | Chỉ tài khoản sở hữu gói **PRO** hợp lệ (xác minh tại backend qua `PlanAccessService::hasPlanAtLeast($user, 'pro', $invitation)` + xác minh quyền sở hữu thiệp) mới được phép tạo/mở sự kiện Wedding Metaverse. Không tin dữ liệu gói từ frontend. |
| **BR-02 (1 Thiệp — 1 Sự kiện & Chống trùng)** | Mặc định 1 `invitation_id` tương ứng tối đa 1 `metaverse_event` đang hoạt động (ràng buộc `UNIQUE(invitation_id)` có soft-archive khi hủy/tạo lại theo chính sách). Bấm nút tạo nhiều lần đồng thời phải chống trùng bằng `Idempotency-Key` + DB unique lock. |
| **BR-03 (Tự động kế thừa dữ liệu — Zero Re-entry)** | Khi bấm **"Tạo đám cưới online"** tại trang quản lý thiệp, hệ thống tự động hút (hydrate) toàn bộ dữ liệu sẵn có: tên dâu/rể, ảnh đại diện & album ảnh cưới (`extra_data.gallery`), link video kỷ niệm (nếu có từ `wedding_keepsakes`), ngày giờ cưới, địa điểm, song thân hai họ, lời chúc (`wedding_wishes`), danh sách khách mời (`guests`), khách VIP, danh sách bàn tiệc (`wedding_tables`) và vị trí xếp bàn, nhạc cưới (`custom_config.music`). |
| **BR-04 (Tùy chỉnh độc lập & Đồng bộ không ghi đè)** | Chủ thiệp được phép chỉnh sửa thông tin dành riêng cho đám cưới 3D (như tiêu đề biển bảng LED, danh sách ảnh trưng bày, nhạc sảnh, lịch trình 3D) mà **không bắt buộc thay đổi thiệp cưới gốc**. Hệ thống lưu tập khóa `customized_fields[]`; khi chủ thiệp bấm **"Đồng bộ lại từ thiệp gốc"**, chỉ cập nhật các trường chưa tùy chỉnh riêng (trừ khi chủ thiệp chủ động chọn "Ghi đè toàn bộ"). |
| **BR-05 (Khung thời hạn 72 giờ — Server Time Authority)** | Múi giờ mặc định `Asia/Ho_Chi_Minh`. Thời điểm mở cửa mặc định: **`05:00` ngày `D - 1`** (trước ngày tổ chức hôn lễ 1 ngày). Thời điểm đóng cửa mặc định: **`05:00` ngày `D + 2`** (tổng **72 giờ**). Mọi tham số (`pre_open_hours`, `duration_hours`, `late_create_extend_policy`) đều cấu hình được ở backend/platform settings. **Không phụ thuộc đồng hồ máy khách.** |
| **BR-06 (Tạo sớm & Tạo muộn)** | - **Tạo trước `opens_at`:** Trạng thái `SCHEDULED`. Chủ thiệp được vào xem trước (Preview Mode) & cấu hình; khách mời chỉ thấy **Trang chờ + Đồng hồ đếm ngược**. Đúng `05:00 D-1`, hệ thống tự chuyển `ACTIVE`.<br>- **Tạo sau `opens_at` (Tạo muộn):** Trạng thái `ACTIVE` ngay lập tức, khởi tạo tiến độ lịch trình theo **giờ thực tế hiện tại** (không phát lại hoạt động đã qua), và **vẫn kết thúc đúng `05:00 D+2`** (không cộng thêm 72 giờ từ lúc bấm tạo). |
| **BR-07 (7 Trạng thái Sự kiện & Kết thúc êm dịu)** | `DRAFT` → `SCHEDULED` → `ACTIVE` → `ENDING` (60 phút cuối) → `EXPIRED` → `ARCHIVED` (hoặc `CANCELLED`). Trong pha `ENDING`: hiện banner thông báo đếm ngược đóng cửa, nhạc nền nhỏ dần, NPC chuyển hoạt động tiễn khách, mở form lời chúc kỷ niệm cuối cùng; khi `EXPIRED`: đóng kết nối realtime, khóa truy cập 3D, bảo lưu album kỷ niệm/lời chúc theo chính sách lưu trữ. |

---

### A.3. Quy trình Tham gia, Mã mời & Danh tính Khách mời

| Mã YC | Yêu cầu nghiệp vụ chi tiết |
| :--- | :--- |
| **BR-08 (Tham gia không rào cản)** | Khách vào từ link trên thiệp cưới (không bắt buộc tạo tài khoản Mây Hẹn). Luồng chào mừng gồm: (1) Nhập/xác nhận tên hiển thị, (2) Tự điền hoặc nhập Mã tham gia, (3) Chọn & tùy chỉnh nhân vật 3D, (4) Chọn mức đồ họa (có đề xuất tự động), (5) Kiểm tra microphone (tùy chọn), (6) Xác nhận quy tắc ứng xử tương tác. |
| **BR-09 (9 Loại Mã tham gia)** | Hỗ trợ đầy đủ: `vip`, `standard`, `bride_family`, `groom_family`, `staff`, `mc`, `admin`, `public` (chỉ bật nếu chủ thiệp cho phép), và `personal_guest` (gắn trực tiếp `guest_id` / `guest_token` từ danh sách khách mời hiện tại). |
| **BR-10 (Tách biệt 6 Định danh)** | Hệ thống bắt buộc tách rõ: `invitation_code` (mã mời), `guest_id` (khách trong DB nếu có), `participant_id` (định danh thực thể người tham dự), `session_id` (phiên WS hiện tại), `access_token` (JWT ký bởi server), `avatar_id` (preset/cấu hình nhân vật), `seat_id` (ghế đang ngồi/được gán). Không dùng `display_name` làm định danh duy nhất. Không cho nâng quyền từ client. Mất mạng / F5 phải khôi phục đúng quyền, avatar và vị trí gần nhất. |

---

### A.4. Nhân vật 3D, Di chuyển, Vật lý & Tích hợp Bàn tiệc

| Mã YC | Yêu cầu nghiệp vụ chi tiết |
| :--- | :--- |
| **BR-11 (Thư viện Nhân vật & Góc nhìn)** | Thư viện nhân vật lịch sự chuẩn lễ cưới Việt Nam (nam vest, nữ váy dạ hội, nam/nữ áo dài, người lớn tuổi, trẻ trung, nhân viên phục vụ, MC, nhiếp ảnh gia, cô dâu/chú rể). Tùy chỉnh kiểu tóc, khuôn mặt, trang phục, màu sắc, phụ kiện. Mặc định **First-Person View (FPV)** — bản thân nhìn góc nhìn thứ nhất, người khác nhìn thấy toàn thân avatar mình chọn; hỗ trợ chuyển **Third-Person View (TPV)** và **Cinematic Camera**. |
| **BR-12 (Di chuyển & Hoạt ảnh tự nhiên)** | Hỗ trợ đi bộ, chạy, nhảy, xoay người mượt, ngồi/đứng ghế, leo cầu thang từng bậc (Foot IK), vẫy tay, bắt tay, vỗ tay, nhảy múa, chụp ảnh, cúi chào. Desktop: `WASD` + Chuột + `Shift` + `Space` + `E` (tùy biến phím tắt). Mobile: Joystick ảo + vuốt xoay góc nhìn + nút Chạy/Nhảy/Tương tác/Mic/Chat. |
| **BR-13 (Tái sử dụng Bàn tiệc & Quy tắc ngồi)** | Tái sử dụng trực tiếp `wedding_tables` và `guests.table_id` hiện tại (không tạo danh sách bàn song song). Mỗi bàn liên kết 1-1 với vị trí 3D và tối đa `capacity` ghế (`metaverse_seats`). Quy tắc: VIP ngồi đúng bàn VIP; khách đã xếp bàn có nút **"Tìm bàn của tôi"** + dẫn đường phát sáng; 1 ghế chỉ 1 người ngồi cùng lúc trong cùng Instance (server khóa chống tranh chấp); mất kết nối giữ ghế theo `seat_grace_seconds` (mặc định 120s); hết ghế vẫn đứng xem được; **tuyệt đối không nhân bản ghế VIP sang Overflow Instance**. |

---

### A.5. Tương tác Xã hội (Proximity Voice & Text), Timeline, NPC, Paid MC & Livestream

| Mã YC | Yêu cầu nghiệp vụ chi tiết |
| :--- | :--- |
| **BR-14 (Đồng thuận Tuyệt đối cho Voice & Chat)** | Chỉ được gửi yêu cầu Voice/Chat với người trong phạm vi gần. **Không ai được tự phát giọng nói vào tai người khác khi chưa được đồng ý.** Với nhóm đang có `N` người, người thứ `N+1` chỉ được vào khi **100% thành viên hiện tại bấm Đồng ý**; im lặng/hết giờ = **Từ chối**; nếu danh sách nhóm thay đổi trong lúc chờ duyệt thì phải xác thực lại theo danh sách mới. Quyền đồng ý Text Chat và Voice Chat **tách biệt hoàn toàn**. Người ngoài nhóm đứng sát vẫn **không nghe lén được** (cách ly kênh ở server SFU). |
| **BR-15 (Âm thanh 3D & Ngoại lệ Sân khấu)** | Voice theo khoảng cách (`0–3m` rõ, `3–6m` giảm dần, `6–10m` nhỏ, ngoài phạm vi ngắt kèm vùng đệm Hysteresis) + định hướng trái/phải (HRTF). Âm thanh công khai từ sân khấu (MC, nhạc nền, livestream) có suy hao theo khoảng cách và hướng nhìn, là ngoại lệ hợp lệ không cần xin phép từng cá nhân. |
| **BR-16 (Lịch trình Tự động & NPC Sống động)** | Wedding Timeline Engine chạy trên server (tự khôi phục đúng pha nếu server restart). Chủ thiệp tùy chỉnh tự do giờ, thêm/xóa/sắp xếp hoạt động. NPC Phục vụ bưng bê/đặt đồ/dọn bàn tránh vật cản, MC phát biểu trên sân khấu, Ban nhạc/Nhiếp ảnh gia/Cô dâu Chú rể hoạt động đúng kịch bản giờ. |
| **BR-17 (Thuê quyền làm MC Trực tiếp)** | Chủ thiệp bật/tắt tính năng, cài giá tiền & thời lượng. Khách kiểm tra mic → thanh toán VietQR/SePay → **chỉ sau khi backend xác minh giao dịch thành công** mới cấp quyền hoặc xếp hàng đợi FIFO theo thời điểm xác nhận giao dịch. Khi đến lượt: tắt giọng NPC MC mặc định, lấy mic thật của khách phát từ vị trí sân khấu, giảm nhạc nền (ducking), NPC MC cử động theo giọng (lip-sync). Chủ thiệp có nút **Tắt mic khẩn cấp**. Có chính sách giữ chỗ khi mất mạng và hoàn tiền/bảo lưu nếu bị gián đoạn. |
| **BR-18 (Livestream từ Điện thoại Chủ thiệp)** | Chủ thiệp phát trực tiếp bằng camera trước/sau điện thoại trên trình duyệt (không cần OBS/app ngoài). Có **độ ưu tiên cao nhất**: chuyển cảnh mượt (thông báo → giảm nhạc → dừng MC → đổi đèn → màn hình LED sân khấu xuất hiện bằng animation → phát video texture trực tiếp trong 3D + âm thanh sân khấu; hỗ trợ xem toàn màn hình 2D trên điện thoại). Tạm dừng đồng hồ đếm ngược nếu đang có MC trả phí. Mất mạng đột ngột giữ cửa sổ kết nối lại (`30s`) rồi mới tự động khôi phục lịch trình đúng giờ hiện tại (không tua lại sự kiện đã qua). |
| **BR-19 (Wedding Control Center)** | Bảng điều khiển thời gian thực cho chủ thiệp: bật/tắt sự kiện, sửa lịch trình nóng không cần restart, quản lý khách/bàn/mã mời/VIP, xem số người online theo từng khu vực, điều khiển ánh sáng/nhạc/hiệu ứng/sân khấu, bật/tắt livestream, quản lý hàng đợi MC & tắt mic khẩn cấp, xem doanh thu/quà/lời chúc, cấm người vi phạm, gửi thông báo toàn sự kiện. Mọi thao tác quản trị ghi **Audit Log**. |

---

## PHẦN B — ĐẶC TẢ YÊU CẦU KỸ THUẬT (TECHNICAL REQUIREMENTS DOCUMENT — TRD)

### B.1. Yêu cầu Phi chức năng & Chỉ tiêu Hiệu năng (SLOs) `[TARGET]` / `[BENCHMARK-REQUIRED]`

| Nhóm chỉ số | Chỉ tiêu thiết kế (`[TARGET]`) | Lưu ý đo đạc (`[BENCHMARK-REQUIRED]`) |
| :--- | :--- | :--- |
| **Frame Rate (Desktop chuẩn)** | `≥ 60 FPS` (P50), `≥ 45 FPS` (P95); hỗ trợ `90–120 FPS` trên màn hình tần số quét cao. | Đo trên GPU tích hợp Intel Iris Xe / Apple M1 & GPU rời ở 1440p. |
| **Frame Rate (Mobile phổ thông)** | `≥ 45–60 FPS` ở mức Medium/Low; `≥ 30 FPS` trên thiết bị yếu; có chế độ **Ultra Low / 2D Viewer** đảm bảo xem livestream & chat mượt. | **Bắt buộc đo trên iPhone 12/13/15 Safari & Android Snapdragon 6/7 Chrome thật**, không dùng desktop GPU giả lập. |
| **Input Latency (Cục bộ)** | `< 16.7 ms` (phản hồi di chuyển ở frame kế tiếp nhờ Client-Side Prediction). | Đo từ sự kiện `keydown`/touch đến frame render. |
| **Network RTT & Movement Replication** | RTT `< 40 ms` (nội địa VN), Movement Replication Latency P50 `< 65 ms`, P95 `< 100 ms`, P99 `< 150 ms` trong cùng vùng địa lý có hạ tầng tối ưu. | Không tuyên bố `< 100 ms` xuyên lục địa (ví dụ VN ↔ Mỹ RTT vật lý ~180–240ms). |
| **Server Tick Time (Zone Server)** | `20 Hz` (`50 ms` budget/tick, P99 xử lý `< 15 ms`/tick ở `250–500` người chơi/instance). | Benchmark bằng bot load generator ở Giai đoạn 4 & 8. |
| **Voice Chat End-to-End Latency** | P50 `< 120 ms`, P95 `< 200 ms` (WebRTC SFU + Opus 20ms frame + DTX/FEC). | Đo trên mạng 4G LTE & WiFi thực tế. |
| **Livestream Glass-to-Glass Latency** | **Nhóm tương tác WebRTC (WHEP):** `< 0.5 – 1.0 s`. **Khán giả quy mô lớn (LL-HLS/CDN):** `2.5 – 5.0 s`. | Cân bằng rõ độ trễ vs chi phí băng thông quy mô hàng trăm nghìn người xem. |
| **Cold Load Time (Lần tải 3D đầu)** | Venue Core GLB + KTX2 `< 4.0 MB` (P50 tải xong < 3.5s trên 4G 20 Mbps); Progressive streaming cho ngoại cảnh & avatar phụ. | Cắt từ `22.44 MB` hiện tại xuống `< 4.0 MB`. |
| **Tính sẵn sàng (Availability)** | `99.9%` cho Control Plane & Realtime Cluster trong khung 72 giờ sự kiện; Zero-downtime rolling deploy với Connection Draining. | Kiểm chứng bằng Chaos / Failover test (restart server giữa lễ cưới). |

### B.2. Ràng buộc Nền tảng Trình duyệt & Di động (Đặc biệt iOS Safari) `[VERIFIED]`
- **HTTPS bắt buộc (`Secure Context`)**: `getUserMedia()`, WebRTC, WebAudio, WakeLock API và WebGPU yêu cầu 100% HTTPS trên production.
- **iOS Safari Audio & Video Autoplay**: Không được tự phát âm thanh/video chưa mute trước thao tác chạm đầu tiên (`user gesture`). Quy trình Onboarding ("Bước vào sảnh cưới") bắt buộc dùng cú chạm nút đó để unlock `AudioContext.resume()` và thẻ `<video playsinline muted>` cho màn LED.
- **iOS Background Kill & Screen Lock (Chủ thiệp Livestream)**: Safari trên iOS tạm dừng WebRTC camera khi khóa màn hình hoặc chuyển app. Giao diện Host Livestream phải: (a) kích hoạt `navigator.wakeLock.request('screen')`, (b) hiện cảnh báo giữ màn hình sáng khi phát sóng, (c) lắng nghe `visibilitychange` + `pagehide` để giữ cửa sổ reconnect 30 giây trên server và tự nối lại luồng WHIP khi quay lại tab.
- **iOS WebGL Memory Ceiling**: Safari iOS thường tự reload tab nếu VRAM + JS Heap vượt ~`350–500 MB`. Bắt buộc nén texture GPU **KTX2/BasisU (ASTC/ETC2/BC7)**, giới hạn max texture `1024px` trên mobile và giới hạn số avatar chi tiết đồng thời (`≤ 20–35` tùy tier).

### B.3. Ràng buộc Tích hợp & Quản trị Mã nguồn (`AGENTS.md` Compliance)
- **Không phá vỡ chức năng hiện tại:** 100% route thiệp cưới (`/thiep/*`, `/mau-thiep/*`, `/tao-thiep`, `/tai-khoan/*`, `/admin/*`) và toàn bộ 146 bảng hiện tại phải giữ nguyên tương thích ngược; mọi kiểm thử Pest hiện có tiếp tục pass.
- **Tách biệt Asset & Quy chuẩn Frontend:**
  - Các trang quản trị Wedding Control Center trong `/tai-khoan/*` tuân thủ 100% Pure Vanilla CSS/ES Modules với tiền tố BEM **`mayhen_metaverse_*`** (không Bootstrap/Tailwind/jQuery/CDN).
  - Riêng không gian đồ họa 3D (`/dam-cuoi-online/*`), đề xuất đóng gói cục bộ (self-hosted, 0 CDN) theo tiền lệ `vite.export.config.js` (xem phân tích chi tiết ở Tài liệu `03`).
- **Quyền riêng tư & Pháp lý (Luật 91/2025/QH15 & Bảo vệ dữ liệu cá nhân):**
  - Không ghi âm cuộc trò chuyện riêng tư và không ghi hình livestream mặc định khi chưa có chính sách & sự đồng ý rõ ràng.
  - Khách mời trong sự kiện A tuyệt đối không truy vấn được danh sách khách, ghế hay mã mời của sự kiện B.
  - Hỗ trợ xóa/ẩn danh dữ liệu cá nhân theo cơ chế `privacy_erasure_requests` hiện có của Mây Hẹn.
