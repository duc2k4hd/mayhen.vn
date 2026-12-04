# 07. KẾ HOẠCH BẢO MẬT, TỐI ƯU HIỆU NĂNG & KIỂM THỬ TOÀN DIỆN (DELIVERABLES #17, #18 & #19)

---

## PHẦN 1 — KẾ HOẠCH BẢO MẬT & CHỐNG GIAN LẬN (DELIVERABLE #17)

### 1.1. Mô hình Đe dọa & Biện pháp Phòng thủ (Zero-Trust Server Authority)

| Bề mặt tấn công | Cách tấn công điển hình | Biện pháp phòng thủ bắt buộc ở Server |
| :--- | :--- | :--- |
| **Giả mạo gói PRO** | Client sửa JSON/DOM để gọi API tạo đám cưới 3D | Xác minh 100% ở backend qua `PlanAccessService::hasPlanAtLeast($user, 'pro', $invitation)` + `MetaverseEventPolicy`; **vá ngay bug `OrderRefundService`** để hạ `users.current_plan_slug` tức thì khi hoàn tiền đơn PRO! |
| **Giả mạo Token / Leo thang VIP** | Sửa payload JWT, sửa biến JS `isVip = true`, dùng mã cũ | Ký JWT bất đối xứng **Ed25519** (`exp = 15 phút`, `jti`, `event_id`, `participant_uuid`, `role`, `is_vip`); lưu `code_hash` SHA-256 + pepper; thu hồi `jti` tức thì qua Redis khi đổi phiên/ban; **từ chối nâng quyền từ mọi gói tin client**. |
| **Speed Hack / Teleport / Wall Hack** | Sửa tọa độ JS gửi lên server hoặc chạy tốc độ 20 m/s | Client chỉ gửi `PLAYER_INPUT` (vector hướng + trạng thái); Go Zone Server chạy bộ mô phỏng collider swept-AABB/Circle & kiểm tra vận tốc tối đa (`3.8 m/s`), giới hạn bước nhảy, khóa vùng cấm sân khấu (`STAGE_RESTRICTED`). Vi phạm 3 lần liên tiếp → tự reconcile + ghi cờ abuse. |
| **Chiếm ghế trái phép / Tranh chấp** | Gửi gói `SEAT_ACTION` tới ghế VIP hoặc bấm đồng thời 50 request | Server kiểm tra khoảng cách thực `< 2.5m`, kiểm tra `is_vip` / `assigned_guest_id`, dùng khóa nguyên tử Redis `SET seat:{inst}:{id} {uid} NX EX 120` → **chỉ 1 người thắng, 49 người kia nhận `SEAT_OCCUPIED`**. |
| **Nghe lén Voice Chat** | Hack client subscribe luồng audio người khác hoặc đứng sát nhóm | Phân quyền track ở tầng **LiveKit SFU Server** (`UpdateSubscriptions` + token scoped theo `group_channel_id`); không định tuyến gói SRTP ra ngoài danh sách thành viên đã đồng thuận 100%. |
| **Spam mời Voice/Chat & Quấy rối** | Bot gửi 100 lời mời/giây hoặc bật mic la hét | Rate limit phân tán Redis (`3` lời mời voice/phút, `3` tin nhắn/giây, `1` emote/giây), bộ lọc từ ngữ phản cảm phía server, Blocklist cá nhân, nút Báo cáo 1 chạm, nút Tắt mic/Cấm tức thì của Chủ thiệp (`< 200ms` cắt cả WS lẫn LiveKit). |
| **Giả mạo Thanh toán / Chiếm quyền MC** | Gọi giả thành công từ frontend hoặc gửi lại giao dịch SePay cũ | Chỉ kích hoạt MC khi webhook `SepayGatewayService` xác thực chữ ký hợp lệ + khớp chính xác `accountNumber`, `order_code`, `amount_vnd` + `DB::transaction()` + `lockForUpdate()` + unique `provider_transaction_id`. |
| **Truy cập trái phép Livestream riêng tư** | Đoán URL `.m3u8` LL-HLS trên CDN | URL LL-HLS sử dụng **Cloudflare Signed URL / Signed Cookie** (TTL `5–10 phút`, tự làm mới khi còn trong phiên hợp lệ); cấm liệt kê bucket R2. |
| **DDoS & Bot Flood** | Tấn công HTTP `/join` hoặc mở 100K WS rỗng | Cloudflare WAF + Turnstile challenge khi phát hiện bất thường (chỉ bật khi surge), giới hạn kết nối WS/IP (`max 10/IP`, nới linh hoạt cho IP WiFi sảnh cưới thật qua `guest_interactions` session-key), tắt kết nối WS chưa xác thực sau `5 giây`, kích hoạt `SecurityIpFirewall` middleware đã có sẵn. |
| **Quyền riêng tư (Luật 91/2025/QH15)** | Rò rỉ danh sách khách mời, ghi âm lén | **Không ghi âm Voice Chat / Livestream mặc định**; chỉ trả tối thiểu `display_name` & `avatar_id` cho người chơi khác (tuyệt đối không gửi SĐT, email, danh sách toàn bộ khách); mã hóa TLS 1.3 + DTLS-SRTP; hỗ trợ quyền xóa dữ liệu qua `privacy_erasure_requests`; ghi toàn bộ hành động quản trị vào bảng bất biến `metaverse_audit_logs`. |

---

## PHẦN 2 — KẾ HOẠCH TỐI ƯU HIỆU NĂNG 3D, MẠNG & 5 MỨC ĐỒ HỌA (DELIVERABLE #19)

### 2.1. Pipeline Tối ưu Tài nguyên Blender `royal-crimson-marquee` (Giữ 100% Mỹ thuật, Cắt >80% Tải GPU)

Từ số liệu kiểm toán nhị phân đã xác minh ở Tài liệu `01`, lộ trình tối ưu ở Giai đoạn 2 gồm 6 bước định lượng:

| Bước tối ưu | Hiện trạng đã xác minh `[VERIFIED]` | Mục tiêu sau tối ưu `[TARGET]` | Tác động kỹ thuật |
| :--- | :--- | :--- | :--- |
| **1. Tách 28 NPC khỏi Venue GLB** | `14.9 MB` (66% file), `392,903` tris, `273` draws, `1,876` bones | Venue GLB sạch 0 NPC; thư viện Avatar riêng (`6–10` base GLBs, mỗi file **`350–500 KB`** Draco+WebP) | Giảm ngay GLB venue từ **`22.44 MB → ~7.5 MB`** trước khi nén! |
| **2. GPU Instancing (`EXT_mesh_gpu_instancing`)** | `160` ghế (`640` draws), `82` cụm hoa (`410` draws), `16` bàn (`192` draws), `24` cây (`96`), `14` xe (`88`), `20` đèn (`60`), `11` đèn chùm (`44`) = **`1,530` draws** | Gộp bằng `EXT_mesh_gpu_instancing` (8 loại × 1–3 prims sau khi gộp material) → **`~20–30` draw calls!** | Cắt gần **1,500 draw calls/pass** chỉ bằng instancing! |
| **3. Decimate & LOD cho Ghế/Bàn/Hàng rào** | Ghế `2,720` tris × 160 = `435K` tris; Bàn `12,040` tris × 16 = `192K` tris; Hàng rào `30K` tris | LOD0 ghế `600` tris / LOD1 `220` tris; LOD0 bàn `3,200` tris / LOD1 `900` tris; Hàng rào `8K` tris | Giảm tổng tam giác venue từ **`1.48M → < 280K` tris/pass** (mắt thường khó phân biệt nhờ normal map!). |
| **4. Meshopt + KTX2/BasisU Compression** | Geometry float chưa nén + WebP giải nén thành RGBA8 tốn VRAM; 6 normal maps `1.96 MB` | `gltfpack` / `gltf-transform` với `EXT_meshopt_compression` + `KHR_mesh_quantization` + **KTX2 UASTC/ETC1S** (`512px` cho normal/tile, `1024px` cho bảng hiệu 2K) | Tổng gói **Venue Core GLB xuống `2.8 – 4.0 MB`**, giảm **65–75% VRAM trên iOS Safari**! |
| **5. Culling + Shadow Whitelist + Baked Lightmap** | `0` Frustum culling, `0` Backface culling, Shadow Pass vẽ cả ghế/dao dĩa/thành phố (~6,700 draws/frame) | Bật Frustum Culling + Backface Culling (`CULL_FACE`) + Occlusion cổng rạp + Baked Lightmap tĩnh cho trần/tường/đèn chùm + Shadow chỉ vẽ tường/trụ/sân khấu/nhân vật gần (`< 25m`) | Cắt tổng draw calls toàn khung hình từ **`~6,700 → < 220` draw calls/frame**! |
| **6. Progressive Asset Streaming** | Chặn tải 1 cục `22.44 MB` rồi mới vào sảnh | **Chunk 1 (`~2.5 MB`):** Đại sảnh + Sân khấu + Cổng (vào chơi ngay trong `< 3s` trên 4G); **Chunk 2 (`~1.5 MB`):** Thành phố 360° & xe cộ tải nền; **Chunk 3:** Avatar & Clip animation tải theo nhu cầu + Object Pooling | Tối ưu Time-to-Interactive (TTI) cho người dùng di động. |

### 2.2. Hệ thống 5 Mức Chất lượng Đồ họa Tự động (Chuyển nóng — Không Mất Kết nối)

| Thông số | **Ultra** | **High** | **Medium** | **Low** | **Ultra Low / Viewer** |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Đối tượng thiết bị** | Desktop GPU rời / Apple M2+ | Desktop phổ thông / Flagship Mobile | Mobile tầm trung | Mobile yếu / 4G kém | Máy rất yếu / chỉ muốn xem livestream |
| **Render Resolution Scale** | `1.0` (max DPR 2.0) | `1.0` (max DPR 1.5) | `0.85` (max DPR 1.25) | `0.70` (DPR 1.0) | **2D Interactive Stage + Chat + Livestream** (0 tải WebGL!) |
| **Shadow Map** | `2048px` PCF Soft | `1024px` PCF | `512px` / Blob shadow nhân vật | Blob shadow / Tắt | Tắt |
| **Planar Mirror & Bloom** | Bật cả hai | Bloom bật, Mirror tùy chọn | Tắt Mirror, Bloom nhẹ | Tắt cả hai | Tắt |
| **Texture Max / LOD Bias** | `2048px` / LOD0 | `1024px` / LOD0–1 | `1024px` / LOD1 | `512px` / LOD2 | Ảnh nền + Video |
| **Max Visible Avatars** | `60` | `40` | `25` | `12` | `0` (hiện danh sách online & chat) |
| **3D Particles (Hoa/Pháo)** | `100%` (880 hạt) | `65%` | `30%` | Tắt | Hiệu ứng CSS nhẹ |

- **Bộ điều khiển Tự động (Adaptive Quality Governor):**
  - Ban đầu chấm điểm thiết bị từ `navigator.hardwareConcurrency`, `navigator.deviceMemory`, `WEBGL_debug_renderer_info` (nếu có), DPR và loại mạng (`navigator.connection`).
  - Trong lúc chạy, theo dõi trượt (rolling window `5 giây`) khung hình **P95 Frame Time**: nếu FPS tụt dưới `28 FPS` liên tục 5 giây → tự động hạ 1 bậc mượt mà (chỉ thay đổi resolution scale, tắt post-processing, hạ `maxVisibleAvatars` và gửi `SET_QUALITY_HINT` để server giảm bán kính AOI — **tuyệt đối không ngắt WS, không mất ghế, không reload trang**). Người dùng luôn có thể chọn thủ công trong menu Cài đặt.

### 2.3. Tách bạch Chỉ số Đo đạc Độ trễ (P50 / P95 / P99)
Hệ thống telemetry client & server tách riêng 7 chỉ số (không gộp chung hay chỉ lấy trung bình):
1. `input_latency_ms`: Thời điểm bấm phím/joystick → frame render phản hồi cục bộ.
2. `frame_time_ms`: Thời gian vẽ 1 khung hình GPU/CPU (P50, P95, P99).
3. `network_rtt_ms`: Thời gian khứ hồi `PING/PONG` WS tới Gateway.
4. `movement_replication_ms`: Từ lúc người A gửi input → người B nhìn thấy chuyển động nội suy.
5. `server_tick_duration_ms`: Thời gian tính 1 tick 20Hz trên Go Zone Server (ngưỡng cảnh báo `> 25 ms`, ngưỡng đỏ `> 40 ms`).
6. `voice_e2e_latency_ms`: Độ trễ miệng-tới-tai qua LiveKit WebRTC stats (`googCurrentDelayMs` / `jitterBufferDelay`).
7. `livestream_g2g_latency_ms`: Glass-to-glass từ camera điện thoại chủ thiệp → hiển thị trên màn LED 3D (đo riêng nhóm WHEP và nhóm LL-HLS).

---

## PHẦN 3 — KẾ HOẠCH KIỂM THỬ TOÀN DIỆN (DELIVERABLE #18)

### 3.1. Ma trận 17 Loại Kiểm thử Bắt buộc

| Nhóm | Công cụ / Phương pháp | Phạm vi xác minh |
| :--- | :--- | :--- |
| **1. Unit Test** | Pest PHP 5.3 (Laravel) + `go test -race` (Go) + Vitest (Client math/protocol) | PRO gating, 72h clock, safe-merge sync, spatial hash, consent state machine, Protobuf encode/decode, SePay signature. |
| **2. Integration Test** | Pest Feature Tests + Testcontainers (MySQL + Redis + NATS) | Toàn bộ REST API, DB transactions, Redis seat lock, SePay webhook → MC Queue → NATS event. |
| **3. End-to-End (E2E)** | Playwright (`playwright-core 1.65.1`) | Luồng đầy đủ: Chủ thiệp PRO tạo đám cưới → Khách mở link thiệp → chọn avatar → ngồi bàn → gửi lời chúc → kiểm tra không hỏng trang thiệp cũ. |
| **4. Multiplayer Bot Simulation** | Go Headless Bot Swarm (`cmd/loadgen`) | Hàng trăm/nghìn bot di chuyển thật theo NavMesh, ngồi ghế, đổi khu, gửi emote, xác minh không lệch trạng thái. |
| **5. Browser Compatibility** | Chrome, Edge, Firefox, Safari macOS | WebGL2/WebGPU, WebRTC, WebAudio HRTF, Fullscreen, Pointer Lock. |
| **6. Real Mobile Compatibility** | **Thiết bị thật** (iOS Safari iPhone 12/15 + Android Chrome Snapdragon tầm trung) | Touch joystick, xoay camera 1 ngón, bàn phím ảo, khóa màn hình khi livestream, nhiệt độ/RAM, âm thanh sau user gesture. |
| **7. Physics & Stairs Test** | Go deterministic physics suite + Playwright visual check | Kiểm tra toàn bộ 18 AABB, 34 vòng tròn, góc tường, nhảy liên tục vào tường, leo 3 bậc sân khấu không kẹt/không lơ lửng. |
| **8. Animation & IK Test** | Visual QA + frame-step assertion | Không foot skating, crossfade không giật, đạo cụ dính đúng xương tay, chân đặt đúng mặt bậc cầu thang. |
| **9. Network Chaos Test** | Linux `tc netem` / Toxiproxy | Packet loss `3%–10%`, jitter `80ms`, đảo thứ tự gói tin, cắt mạng `15s` (giữ ghế) vs `150s` (trả ghế), đổi 4G ↔ WiFi. |
| **10. Voice Chat Test** | LiveKit CLI + 2–5 trình duyệt thật | Kiểm tra HRTF trái/phải, suy hao 0–10m, hysteresis 11.5m/3s, **bằng chứng người ngoài đứng cách 0.5m nhận 0 gói RTP**. |
| **11. Livestream Test** | Điện thoại thật iOS & Android phát qua 4G/WiFi | Chuyển camera trước/sau nóng, chuyển cảnh LED mượt 11 bước, chế độ 2D fullscreen, tắt mạng đột ngột 30s. |
| **12. Payment & MC Test** | SePay webhook simulator (valid/invalid/replay/mismatch/concurrent) | Idempotency, 2 khách trả tiền cùng 1 mili-giây, emergency mute `< 200ms`, livestream ngắt MC đang nói. |
| **13. Security & Pentest** | Automated fuzzing + Strix / OWASP API Top 10 checklist | Giả mạo JWT/VIP, speed hack, teleport, wall-clip seat steal, XSS chat, CSRF, truy cập trái phép HLS/event khác. |
| **14–16. Load, Stress & Soak Test** | Go Loadgen + Kubernetes Staging Cluster + Prometheus | Chạy liên tục **Soak Test 72 giờ** mô phỏng trọn vòng đời 1 đám cưới (kiểm tra rò rỉ RAM/goroutine/Redis keys). |
| **17. Failover Test** | Kill Pod đột ngột (`kubectl delete pod`) giữa giờ cao điểm | Khởi động lại Zone Server, Coordinator, Redis Primary, LiveKit Node — kiểm tra khôi phục lịch trình & reconnect mượt. |

### 3.2. Ma trận Kiểm thử Tải 6 Cấp độ (`10 → 1.000.000`) `[BENCHMARK-REQUIRED]`
Mọi báo cáo kiểm thử tải **bắt buộc phân tách 4 hồ sơ tải** (không gộp kết nối rảnh để thổi phồng số liệu):
- **Mix A (Idle Connected):** Đứng yên nhận heartbeat/timeline.
- **Mix B (Active Locomotion):** 70% di chuyển + 30% ngồi bàn/emote ở 20Hz.
- **Mix C (Social + Voice):** Mix B + 20% khách mở proximity voice nhóm 2–4 người.
- **Mix D (Full Gala Livestream):** Mix C + Chủ thiệp phát livestream 1080p tới toàn bộ khán giả (WebRTC + LL-HLS).

| Cấp độ tải | Hạ tầng kiểm thử yêu cầu | Chỉ số bắt buộc đo & công bố thật |
| :---: | :--- | :--- |
| **10 – 100 CCU** | Local / 1 VPS Dev (Giai đoạn 4–5) | CPU/RAM/băng thông/người, tick P99, độ trễ voice, FPS mobile thật. |
| **1.000 CCU** | 1 Cluster Staging nhỏ (3–4 Instances) | Ngưỡng tối đa 1 Instance, chất lượng đồng bộ đa Instance qua NATS. |
| **10.000 CCU** | Cloud Staging Cluster (~30–40 Instances + 2–3 SFU + CDN) | Băng thông SFU, tốc độ auto-scaling, thời gian phát livestream LL-HLS, P95/P99 latency. |
| **100.000 CCU** | Multi-Node Cloud Loadgen (có phê duyệt ngân sách test riêng) | Băng thông egress thực tế, áp lực Redis/NATS/MySQL `/join` burst (thundering herd 09:00 mở cửa). |
| **1.000.000 CCU** | Multi-Region Distributed Loadgen (có ngân sách & lịch cloud riêng) | Xác thực công suất toàn hệ thống theo mô hình Sharding + CDN; xuất báo cáo chi phí thực tế trên 1.000 CCU/giờ. |

### 3.3. 12 Kịch bản Biên Bắt buộc Phải Pass 100% (Mục 27 Master Prompt)
1. **50 người cùng bấm ngồi 1 ghế trong 10ms** → Đúng 1 người ngồi, 49 người nhận thông báo ghế đã có người, không xuất hiện 2 avatar chồng nhau.
2. **5 khách cùng thanh toán quyền MC trong 1 giây** → Tất cả giao dịch hợp lệ ghi nhận không mất tiền, xếp hàng đợi FIFO đúng thứ tự server xác nhận `paid_at`, chỉ 1 MC hoạt động tại 1 thời điểm.
3. **Nhóm chat/voice 3 người (A, B, C), D xin vào; A và B đồng ý, C từ chối (hoặc im lặng 20s)** → D bị từ chối tuyệt đối; nếu B rời nhóm lúc đang bầu thì `member_version` tăng và hệ thống kiểm tra lại đúng danh sách còn lại.
4. **Người dùng đi ra khỏi phạm vi 11.5m của nhóm Voice > 3 giây** → Server thu hồi quyền subscribe LiveKit, ngắt tiếng mượt; đứng lắc lư quanh 10.2m không bị rớt/nối liên tục nhờ Hysteresis.
5. **Chủ thiệp đột ngột rớt mạng khi đang Livestream** → Hiện bảng chờ `30s` trên màn LED; nếu nối lại trong 30s luồng phát tiếp không thu màn hình; nếu quá 30s tự thu màn LED và trả về đúng lịch trình hiện tại.
6. **Chủ thiệp bật Livestream đúng lúc Paid MC đang phát biểu còn 112 giây** → Giảm tiếng MC mượt, đóng băng `remaining_seconds = 112s`, phát livestream; kết thúc livestream ưu tiên phát tiếp hoặc kích hoạt quy trình hoàn/bảo lưu.
7. **Khởi động lại Go Zone Server & Coordinator giữa lễ cưới (11:45)** → Client tự reconnect trong `< 5s`, sự kiện tiếp tục đúng pha `11:45` (không phát lại pha `09:00` hay `11:00`).
8. **Khách dùng JWT cũ (đã thu hồi do mở tab thứ 2 hoặc bị ban) để reconnect** → Gateway từ chối ngay mã `401/403` trong `< 2ms`.
9. **Điện thoại đổi từ WiFi sang 4G giữa lúc đang ngồi bàn** → Reconnect tự động, khôi phục đúng avatar, quyền VIP và giữ nguyên ghế trong cửa sổ `120s`.
10. **Client chỉnh sửa tốc độ 15 m/s hoặc gửi gói đi xuyên tường / xuyên bàn** → Server bác bỏ, reconcile về vị trí hợp lệ trước vật cản và ghi log chống gian lận.
11. **Khách thường sửa request/token gửi lên để vào bàn VIP hoặc mở Control Center** → Backend & Zone Server từ chối `403 Forbidden`, ghi `metaverse_audit_logs`.
12. **Đồng hồ server chạm mốc `closes_at` (72 giờ)** → Trước 60 phút chuyển `ENDING` mượt mà; đúng `closes_at` chuyển `EXPIRED`, đóng toàn bộ phiên 3D, khóa link tham gia mới và giữ nguyên album/lời chúc kỷ niệm.
