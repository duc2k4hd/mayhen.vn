# 06. THIẾT KẾ PHÂN VÙNG KHÔNG GIAN, VOICE CHAT, LIVESTREAM, TIMELINE ENGINE & MC TRẢ PHÍ (DELIVERABLES #12 – #16)

---

## PHẦN 1 — PHÂN VÙNG KHÔNG GIAN, VẬT LÝ, VA CHẠM & INTEREST MANAGEMENT (DELIVERABLE #12)

### 1.1. Mô hình Phân cấp Không gian 5 Tầng (Chống sập ở 1.000.000 CCU)
```
Wedding (1 Sự kiện logic thống nhất — cùng giờ, cùng lịch trình, cùng Livestream, cùng MC)
  └── Region (VN / SG / US / EU — chọn theo GeoIP RTT gần nhất)
       └── Instance (Mỗi Instance ≤ 250–400 người chơi hoạt động [TARGET])
            ├── Instance #0: MAIN OFFICIAL HALL (Gắn 16 bàn wedding_tables & ghế VIP chính thức)
            └── Instance #1..K: OVERFLOW VIEWING HALLS (Tự động mở thêm khi đông; KHÔNG nhân bản ghế VIP!)
                 └── Zone (6 khu vực nghiệp vụ: Plaza, QR Check-in, Photobooth, Dragon Gate, Banquet Hall, Stage)
                      └── Spatial Hash Cell (Lưới tĩnh 4m × 4m trong RAM của Zone Server)
```
- **Gặp gỡ bạn bè giữa các Instance:** Khi khách B nhận lời mời "Gặp bạn A" (bằng mã hẹn / link), Coordinator kiểm tra Instance chứa A — nếu còn dưới ngưỡng mềm (`< 320` người) sẽ đưa B vào đúng Instance của A; nếu Main Hall đầy, cả nhóm có thể đồng thuận chuyển sang 1 Overflow Instance còn rộng chỗ.
- **Minh bạch kiến trúc:** Không tuyên bố 1.000.000 người đứng vật lý trong 1 phòng 26m × 39m; hệ thống chia ngang sang `2.500–4.000` Instances đồng bộ tuyệt đối về **Thời gian, Lịch trình chính, MC, Livestream, Thông báo chủ thiệp và Sổ lưu bút/Quà cưới**.

### 1.2. Interest Management & Vòng AOI (Area of Interest)
Mỗi người chơi chỉ nhận dữ liệu nhân vật trong lưới `Spatial Hash Grid (4m × 4m)` theo 4 mức động (tự co bán kính khi Instance đông hoặc thiết bị ở mức Low):

| Vòng AOI | Bán kính | Tần suất đồng bộ | Mức hiển thị trên Client 3D |
| :--- | :---: | :---: | :--- |
| **Tier 0 — Immediate (Tương tác)** | `0 – 8 m` | `20 Hz` | Full Avatar LOD0, Full 67-bone animation + BlendTree + Foot IK + Facial Morphs + Voice/Chat eligible |
| **Tier 1 — Near (Quan sát rõ)** | `8 – 18 m` | `10 Hz` | Avatar LOD1 (~4K tris), animation 30fps, bỏ khớp ngón tay |
| **Tier 2 — Mid (Đám đông xa)** | `18 – 32 m` | `3 – 5 Hz` | Avatar LOD2 (~1.2K tris) hoặc GPU-instanced low-poly proxy, animation 15fps |
| **Tier 3 — Culled** | `> 32 m` hoặc vượt trần `maxVisibleAvatars` | **`0 Hz` (Không gửi!)** | Không render; hiển thị chấm tổng hợp nếu cần trên bản đồ |

- **Ngưỡng bảo vệ thiết bị (`maxVisibleAvatars`):** Ultra: `60`, High: `40`, Medium: `25`, Low: `12`, Ultra Low Viewer: `0` (chỉ xem sân khấu & livestream). Luôn ưu tiên giữ **Cô dâu/Chú rể, MC, Thành viên nhóm Voice/Chat và bạn cùng bàn** trong danh sách hiển thị!

### 1.3. Vật lý, Va chạm Đơn giản hóa & Leo Cầu thang Chân thực (IK)
- **Authoritative Server Simulation + Client Prediction:**
  - Dùng chung 1 tệp đặc tả hình học tối giản `venue_colliders.v2.json` (Capsule bán kính `0.34m`, cao `1.75m`; Static AABBs; Static Cylinders cho 16 bàn + trụ hoa; Elevation Surfaces; Stair Volumes; Restricted Trigger Zones) cho **cả Client JS lẫn Go Zone Server** — tuyệt đối không dùng mesh 553K tam giác làm collider!
  - **Cơ chế chống ùn tắc & chống cố ý chặn cửa (Anti-Griefing):** Không mô phỏng va chạm cứng (rigid body blocking) giữa người chơi với nhau. Áp dụng **Soft Separation Steering** (lực đẩy nhẹ khi 2 người chồng `< 0.55m` ở sảnh) và **tắt hoàn toàn va chạm người-người tại nút cổ chai** (Cổng Rồng Phượng `3.10m`, Bậc cầu thang lên sân khấu `2.40m`, lối đi quanh ghế) để không ai có thể đứng chắn cổng phá lễ cưới.
  - **Chống gian lận di chuyển (Server-Side):** Go Server kiểm tra từng bước `PLAYER_INPUT`: vận tốc tối đa đi bộ `1.9 m/s`, chạy `3.8 m/s`, giới hạn bước nhảy `v_y`, cấm đi vào vùng hạn chế (`STAGE_RESTRICTED` trừ Host/MC/Staff/Bride/Groom), chống wall-clip bằng swept circle-vs-AABB và chặn teleport (`delta_pos > max_step + jitter_margin` → ép reconcile về vị trí hợp lệ + ghi cờ bất thường).
- **Di chuyển, Animation Blending & Foot Placement IK khi Leo Cầu thang:**
  - **Animation State Machine + 2D Blend Tree:** Trộn mượt (`0.18–0.25s` crossfade) giữa `Idle ↔ Walk ↔ Run ↔ TurnInPlace ↔ JumpStart/Fall/Land ↔ SitEnter/SittingIdle/SitExit ↔ Emotes`. Tốc độ phát clip `Walk`/`Run` được tỷ lệ trực tiếp theo vận tốc ngang thực tế `clipSpeed = horizontalSpeed / referenceClipSpeed` để triệt tiêu 100% lỗi trượt chân (*foot skating*).
  - **Leo cầu thang từng bậc (2-Bone Analytic Foot IK):**
    - Tại khu vực lên sân khấu (`Z_gl ∈ [-8.5, -4.6]`, lên cao `0.00 → 0.22 → 0.45 → 0.65m`), chia bổ sung bậc thang chuẩn `16–17 cm/bậc` (`Step Offset = 0.25m`, `Max Slope = 35°`).
    - Mỗi frame trên Avatar Tier 0, bắn 2 tia ray dọc xuống từ khớp mắt cá trái/phải (`LeftFoot`, `RightFoot`) chạm mặt bậc thực tế → tính góc gập khớp hông/gối (`UpLeg → Leg → Foot` bằng giải tích 2-bone IK) và hạ khớp `Hips` theo chân thấp hơn. Nhờ đó chân nhân vật **bước lên từng bậc thực sự** chứ không bị kéo lơ lửng theo mặt nghiêng!

---

## PHẦN 2 — PROXIMITY VOICE CHAT, TEXT CHAT & SPATIAL AUDIO (DELIVERABLE #13)

### 2.1. Máy trạng thái Đồng thuận Nghiêm ngặt (Unanimous Group Consent)
Áp dụng cho **cả Voice và Text**, nhưng **quản lý 2 quyền độc lập hoàn toàn** (`channel = VOICE` vs `channel = TEXT` — đồng ý chat chữ KHÔNG bao giờ tự mở mic!):

```mermaid
stateDiagram-v2
    [*] --> Idle
    Idle --> PendingConsent : Người C gửi yêu cầu (Server kiểm tra dist <= 6m, chưa block, chưa spam)
    PendingConsent --> Approved : 100% thành viên tại member_version hiện tại bấm APPROVE
    PendingConsent --> Rejected : Bất kỳ 1 thành viên bấm REJECT
    PendingConsent --> ExpiredDenied : Hết TTL 20s (Im lặng = TỪ CHỐI)
    PendingConsent --> RevalidateNeeded : Danh sách thành viên nhóm đổi (member_version++)
    RevalidateNeeded --> PendingConsent : Giữ phiếu người cũ + hỏi thêm thành viên mới (nếu nhóm còn >= 1)
    RevalidateNeeded --> ExpiredDenied : Nhóm giải tán
    Approved --> ActiveSession : Server cấp LiveKit Scoped Token (Voice) hoặc mở Room ID (Text)
    ActiveSession --> OutOfRangeGrace : Khoảng cách > 11.5m (vùng đệm Hysteresis)
    OutOfRangeGrace --> ActiveSession : Quay lại <= 9.5m trong vòng 3.0s
    OutOfRangeGrace --> Disconnected : Quá 3.0s ngoài phạm vi -> Server thu hồi token SFU / khóa gửi chat
    ActiveSession --> Disconnected : Người dùng tự rời hoặc bị kick/ban
```

- **Quy tắc bảo vệ chống nghe lén 100% (Server-Enforced SFU Isolation):**
  - Mỗi nhóm Voice hợp lệ `G` có 1 `group_channel_id` bí mật trong LiveKit.
  - Go Server gọi LiveKit Server SDK cập nhật `UpdateSubscriptions` / cấp token chỉ cho phép danh sách `members(G)` được subscribe track âm thanh của nhau.
  - Khách D đứng cách nhóm 0.5m nhưng không nằm trong `members(G)` → **LiveKit tuyệt đối không định tuyến gói RTP/SRTP âm thanh của nhóm G về máy D** (kể cả D hack client JS cũng không nhận được byte âm thanh nào!).
- **Khoảng cách, Suy hao & Vùng đệm Hysteresis (Chống giật ranh giới):**
  - `0 – 3 m`: Gain `1.0` (nghe rõ 100%).
  - `3 – 6 m`: Suy hao mượt theo đường cong logarit (`1.0 → 0.45`).
  - `6 – 10 m`: Suy hao nhỏ dần (`0.45 → 0.12`).
  - **Vùng đệm Hysteresis:** Cho phép gửi lời mời khi `≤ 6.0 m`; đang nói chuyện chỉ kích hoạt cảnh báo "Sắp ra khỏi phạm vi" khi `> 10.0 m` và **chỉ ngắt phiên khi vượt `11.5 m` liên tục `> 3.0 giây`** (khôi phục nếu quay về `≤ 9.5 m`), loại bỏ hoàn toàn hiện tượng rớt-nối liên tục ở ranh giới 10m!
- **Quyền riêng tư mặc định:** Mic mặc định **TẮT (Muted)** khi vào sảnh; hỗ trợ Push-to-Talk (phím `V`/giữ nút mobile), VAD, WebRTC `echoCancellation: true`, `noiseSuppression: true`, `autoGainControl: true`, Chặn người dùng (blocklist lưu theo `participant_uuid`), Tắt nhận lời mời ("Không làm phiền"), Rate-limit tối đa 3 lời mời/phút, **KHÔNG ghi âm mặc định**.

### 2.2. Spatial Audio Engine 8 Kênh & Audio Ducking
Sử dụng Web Audio API với `AudioListener` gắn chặt vào vị trí/hướng nhìn Camera và `PannerNode` (`panningModel = 'HRTF'`, `distanceModel = 'exponential'`) cho nguồn 3D:
- Người nói đứng bên trái camera → âm thanh tự động thiên sang tai trái; xoay đầu quay lưng → âm sắc trầm ấm tự nhiên.
- **Thứ tự ưu tiên Trộn & Giảm âm tự động (Auto-Ducking Matrix):**

| Ưu tiên | Kênh âm thanh | Nguồn vị trí 3D | Hành vi Ducking khi kênh ưu tiên hơn phát |
| :---: | :--- | :--- | :--- |
| **1 (Cao nhất)** | `Livestream Audio` | 2 Tháp loa sân khấu `(±6.85, 2.2, -8.85)` + màn LED | Giảm Music xuống `-18 dB` (hoặc tắt), tắt Auto MC, tạm dừng Paid MC, giảm Ambient `-10 dB` |
| **2** | `Paid MC Stage Audio` | Sân khấu `(0, 2.0, -9.0)` + 2 tháp loa | Tắt Auto MC, giảm Music xuống `-12 dB`, giảm Ambient `-6 dB` |
| **3** | `Auto MC / Stage Speech` | Sân khấu `(0, 2.0, -9.0)` | Giảm Music xuống `-10 dB` |
| **4** | `Private Proximity Voice` | Tọa độ đầu avatar từng thành viên nhóm (HRTF) | Giảm Music & Ambient cục bộ `-8 dB` để hội thoại rõ tiếng |
| **5** | `DJ / Stage Music` | Sân khấu & loa trần đại sảnh (Lowpass `18.5 kHz` trong sảnh vs `1.8 kHz` ngoài sân) | Mức nền chuẩn |
| **6** | `NPC & Crowd Ambience` | Quầy lễ tân, bàn tiệc, tiếng bát đĩa/vỗ tay | Tự hạ khi có phát biểu/livestream |
| **7** | `Footsteps / Chair / Fireworks SFX` | Chân nhân vật / Ghế / Bầu trời pháo hoa | Limiter tổng (`DynamicsCompressorNode`) chống vỡ tiếng |
| **8** | `UI Audio` | 2D Stereo nhẹ (thông báo lời mời, check-in) | Luôn rõ nhẹ, có công tắc tắt riêng |

---

## PHẦN 3 — LIVESTREAM TỪ ĐIỆN THOẠI CHỦ THIỆP (DELIVERABLE #14)

### 3.1. Luồng Phát sóng từ Trình duyệt Điện thoại (Không cần OBS)
- Chủ thiệp mở đường dẫn `/tai-khoan/metaverse/{eventId}/livestream` ngay trên Safari (iOS) hoặc Chrome (Android):
  - Chọn **Camera trước / sau** (`facingMode: 'environment' | 'user'`, chuyển camera nóng bằng `sender.replaceTrack()` không làm đứt luồng!), bật/tắt Mic, xem chỉ báo mạng (`uplink bitrate`, `packet loss`, `RTT`) và số người xem thực tế.
  - Bật `navigator.wakeLock.request('screen')` + cảnh báo chống tắt màn hình trên iOS.
  - Gửi **Simulcast 3 lớp** (`1080p @ 2.5 Mbps`, `720p @ 1.2 Mbps`, `360p @ 450 kbps`) + Audio Opus `96 kbps` qua **WHIP** tới LiveKit Ingress.
- **Phân phối 2 Tầng tự động:**
  - **Tầng Tương tác (WebRTC WHEP qua LiveKit):** Dành cho Main Instance & khách đứng gần sân khấu → độ trễ **`< 0.5 – 1.0 giây`**.
  - **Tầng Quy mô lớn (LL-HLS qua LiveKit Egress → Cloudflare R2/CDN):** Tự kích hoạt ngay khi bắt đầu phát sóng; toàn bộ Overflow Instances & chế độ 2D Viewer/Mobile yếu dùng LL-HLS (`2.5 – 5.0 giây`), chịu tới **1.000.000 người xem** không làm nghẽn Game Server hay SFU!

### 3.2. Quy trình Chuyển cảnh 11 Bước Mượt mà trên Sân khấu 3D (Zero Teleport / Zero Pop)
1. LiveKit gửi webhook `track_published` xác nhận đã có khung hình & âm thanh hợp lệ (không mở màn hình đen!).
2. Coordinator phát `LIVESTREAM_STATE(PHASE=PREPARE)` qua NATS tới mọi Instance.
3. Banner tinh tế hiện lên: *"Cô dâu & Chú rể sắp phát sóng trực tiếp từ lễ đường..."* (`T + 0.0s`).
4. Nhạc nền & DJ fade-out mượt trong `3.0s`.
5. Nếu Auto MC đang nói → kết thúc câu hiện tại và cúi chào lùi nhẹ về cánh gà; nếu **Paid MC** đang nói → tạm đóng băng đồng hồ `remaining_seconds`, thông báo ưu tiên và giữ suất phát tiếp sau livestream (hoặc hoàn tiền tự động nếu hết khung giờ sự kiện).
6. Ánh sáng đại sảnh & sân khấu giảm cường độ mượt (`dim to 45%` theo phong cách rạp chiếu gala) trong `2.5s`.
7. **2 Màn hình LED 16:9 hai bên** (`LED_Screen_Left/Right_16x9_Surface`) chuyển fade từ ảnh chờ sang luồng live; đồng thời **Màn hình LED Trung tâm 6.4m × 3.6m** hạ trượt cơ học mượt mà từ giàn truss trần sân khấu (`easeInOutCubic`, `2.5s`) xuống vị trí trung tâm `Y ∈ [1.15, 4.75]`.
8. Video HTML5 `<video playsinline muted>` gắn thẳng làm **VideoTexture** GPU lên bề mặt màn LED; âm thanh phát qua `MediaElementAudioSourceNode` → `PannerNode` tại 2 tháp loa sân khấu (khách đứng xa thấy màn hình xa & nghe nhỏ, đi gần nghe to rõ).
9. Khách có nút **"Xem Toàn Màn Hình 2D"** (đặc biệt hữu ích cho điện thoại/mạng yếu) — chuyển đổi tức thì mà **không rời phòng, không mất ghế, không tải lại trang**.
10. **Mất mạng chủ thiệp đột ngột:** Nếu heartbeat ngừng hoặc LiveKit báo `participant_left`, server giữ trạng thái `RECONNECTING` trong **`30 giây`** (hiện bảng chờ nghệ thuật trên màn LED + nhạc đệm nhẹ thay vì cắt bụp). Quá 30s không nối lại → tự động chuyển sang Bước 11.
11. **Kết thúc Livestream:** Fade-out âm thanh live (`2.5s`) → hiện thông báo cảm ơn → thu nâng màn hình LED trung tâm về giàn truss (`2.5s`) → đèn sáng dần về preset của pha lịch trình **thực tế hiện tại** (KHÔNG phát lại các pha đã qua giờ) → nhạc nền fade-in → NPC & Paid MC (nếu còn lượt) tiếp tục hoạt động tự nhiên.

---

## PHẦN 4 — WEDDING TIMELINE ENGINE & SMART NPC AI (DELIVERABLE #15)

### 4.1. Kiến trúc Timeline Engine Authoritative (Chịu khởi động lại Server)
- **Nguồn thời gian duy nhất:** Đồng hồ UTC của máy chủ (quy đổi hiển thị `Asia/Ho_Chi_Minh`). Tuyệt đối không chạy timer quyết định trạng thái trên trình duyệt.
- **Thuật toán Đánh giá Trạng thái Tất định (Deterministic State Evaluator):**
  - World Coordinator chạy vòng quét mỗi `1 giây` (được bảo vệ bằng Redis Leader Lease để tránh split-brain khi có 2 Coordinator HA).
  - Tại mọi thời điểm `now`:
    - Nếu `now < opens_at` → `SCHEDULED`.
    - Nếu `opens_at <= now < ending_starts_at` → `ACTIVE`; chọn hoạt động có `starts_at <= now < ends_at` với `priority` cao nhất (trừ khi `active_livestream_id != null` sẽ ghi đè tạm thời các hoạt động có `interrupt_policy = yield_to_livestream`).
    - Nếu `ending_starts_at <= now < closes_at` → `ENDING`.
    - Nếu `now >= closes_at` → `EXPIRED` → phát `EVENT_EXPIRED` đóng quyền truy cập.
  - **Tự phục hồi sau Restart & Tạo muộn:** Khi server khởi động lại giữa lễ cưới hoặc chủ thiệp tạo muộn lúc `10:00 D0`, Coordinator chỉ cần đọc `metaverse_timeline_items` và so với `now`: mọi mục `ends_at <= now` đánh dấu `skipped`, mục đang chứa `now` kích hoạt ngay tại đúng mốc tiến độ hiện tại — **không bao giờ chạy lại từ đầu hay kích hoạt trùng**.
  - **Sửa nóng từ Control Center:** Chủ thiệp thêm/sửa/kéo thả giờ hoạt động → Laravel lưu MySQL → bắn NATS `TIMELINE_RELOAD` → Coordinator tính lại ngay lập tức và đồng bộ tới mọi Instance.

### 4.2. Hệ thống NPC Thông minh & Tối ưu CPU (LOD-Gated AI)
- **NavMesh + A* + Local Avoidance (RVO2 nhẹ):**
  - Dựng 1 NavMesh phẳng (khoảng 120–180 đa giác lồi) từ chính `venue_colliders.v2.json` bao phủ Quảng trường, Tiền sảnh, Cổng Rồng Phượng, Đại sảnh, hành lang phục vụ `X = ±4.90m` và Cầu thang Sân khấu.
  - **Behavior Tree (BT) theo vai trò:**
    - **Nhân viên Phục vụ (Waiters):** `PickUpFood(Kitchen/Backstage)` → `NavigateToTable(A* + né người chơi đang đứng)` → `PlayAnim(CarryTray gắn xương RightHand!)` → `PlaceDish` → `CheckTableFinished(sau 12:00)` → `ClearDishes & WipeTable`. Nếu lối đi bị khách chắn quá 3s → tự tìm đường vòng hành lang phụ.
    - **MC:** Đi lên bậc cầu thang sân khấu → cầm micro gắn xương `RightHand` → phát biểu + cử chỉ tay tự nhiên + **Lip-Sync morph target** theo biên độ âm thanh (từ file thoại mặc định hoặc từ giọng Paid MC thật!).
    - **Cô dâu & Chú rể:** Đón khách ở Photobooth (`08:00–10:30`), tiến vào thảm đỏ cùng đội lễ (`11:30`), cắt bánh & rót tháp champagne (`12:00`), đi chúc rượu các bàn (`13:00`).
    - **Nhiếp ảnh gia, Ban nhạc, DJ, Lễ tân QR, An ninh:** Chuyển trạng thái theo từng pha lịch trình.
- **Tối ưu CPU (Zero Waste):** Nếu một Zone/Instance có `0` người chơi quan sát, **dừng hoàn toàn tick AI NPC** (chỉ giữ trạng thái logic pha lịch trình); khi có khách bước vào, khởi tạo vị trí NPC ngay tại waypoint tương ứng với đồng hồ lịch trình.

---

## PHẦN 5 — THANH TOÁN & HÀNG ĐỢI MC TRỰC TIẾP (DELIVERABLE #16)

### 5.1. Kiến trúc Tái sử dụng SePay & Đảm bảo Tính Nhất quán Tài chính
- **Tái sử dụng trực tiếp** tầng xác thực webhook & đối soát của `App\Services\Payments\SepayGatewayService` (đã xác minh ở Tài liệu `01`).
- **Quy trình 10 bước chuẩn Production (Zero Frontend Trust):**
  1. Khách bấm **"Đăng ký làm MC"** → UI hiện giá VND, thời lượng (VD 3 phút / 5 phút), hàng đợi hiện tại, bắt buộc chạy bài kiểm tra Microphone thật (`getUserMedia` + thanh đo âm lượng > ngưỡng) và đồng ý Quy tắc phát ngôn.
  2. Client gửi `POST /api/metaverse/{slug}/mc/checkout` kèm `Idempotency-Key`.
  3. Backend xác minh sự kiện đang `ACTIVE`, tính năng MC đang bật, khách chưa bị cấm/tắt mic, tạo bản ghi `metaverse_mc_bookings` (`order_code = 'MC' + 10 chars`, `payment_status = 'pending'`, hết hạn sau 10 phút) và trả mã VietQR nền tảng Mây Hẹn.
  4. Khách chuyển khoản → SePay gọi Webhook tới `/api/payments/sepay/webhook`.
  5. Laravel xác thực chữ ký SePay, chạy `DB::transaction()` + `lockForUpdate()` trên `metaverse_mc_bookings`:
     - Kiểm tra `provider_transaction_id` duy nhất (chống replay/thanh toán trùng).
     - Kiểm tra khớp chính xác `amount_vnd`.
     - Chuyển `payment_status = 'paid'`, chốt `paid_at = now()`, chuyển `queue_status = 'queued'`.
     - *(Nếu 2 người cùng thanh toán 1 lúc)*: Thứ tự xếp hàng **tất định 100%** theo `(paid_at ASC, id ASC)` — người có giao dịch hợp lệ được server xác nhận trước đứng trước!
  6. Laravel phát NATS `MC_BOOKING_PAID` tới Coordinator → cập nhật hàng đợi realtime cho toàn bộ khách.
  7. **Đến lượt phát biểu (`CALLING` → `LIVE`):**
     - Server gọi khách trong **`60 giây` (No-Show Grace Window)**: hiện popup chuẩn bị mic + nút **"Bắt đầu lên sân khấu"**. Nếu khách vắng mặt quá 60s → chuyển xuống cuối hàng đợi 1 lần (hoặc `no_show` theo cấu hình, không làm kẹt sân khấu).
     - Khi sẵn sàng: Server cấp LiveKit Stage Publish Token cho đúng `participant_uuid`, **tắt giọng NPC MC mặc định**, **giảm nhạc nền `-12 dB`**, phát luồng giọng thật của khách qua `PannerNode` tại sân khấu cho toàn bộ các Instance, đồng thời phân tích mức biên độ âm lượng (10Hz) để điều khiển **lip-sync & cử chỉ tay** trên NPC MC!
  8. **Mất kết nối giữa chừng khi đang làm MC:** Đóng băng đồng hồ `remaining_seconds` trong tối đa **`45 giây`** để khách nối lại; nếu quá 45s không quay lại → kết thúc lượt gọn gàng, lưu log thời lượng đã dùng để xét chính sách bảo lưu/hoàn tiền.
  9. **Nút Tắt Mic Khẩn Cấp của Chủ thiệp (Moderation):** Chủ thiệp bấm **"Ngắt mic MC ngay"** → Laravel + Coordinator gửi lệnh LiveKit `MutePublishedTrack` + thu hồi publish permission trong **`< 200 ms`**, khôi phục nhạc nền & ghi `metaverse_audit_logs`.
  10. **Chính sách Hoàn tiền minh bạch:** Giao dịch thanh toán trùng, sự kiện bị chủ thiệp hủy sớm, hoặc lượt MC bị gián đoạn bởi Livestream mà hết khung 72h chưa được phát đủ thời lượng → tự động gắn cờ `refund_eligible` vào bảng đối soát (`order_reconciliations`) để bộ phận tài chính/Admin xử lý hoàn tiền có dấu vết kiểm toán.
