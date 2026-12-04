# 03. KIẾN TRÚC TỔNG THỂ, ĐÁNH GIÁ CÔNG NGHỆ, LUỒNG DỮ LIỆU & HẠ TẦNG (DELIVERABLES #5, #6 & #7)

---

## 1. So sánh 3 Phương án Kiến trúc Tổng thể

Trước khi chốt kiến trúc, ta đối chiếu 3 mô hình phổ biến với bài toán thực tế của `mayhen.vn` (từ MVP 100 người → sự kiện viral 100.000 người → toàn nền tảng 1.000.000 kết nối đồng thời):

| Tiêu chí | Phương án A: Monolith Laravel + Reverb | Phương án B: Hybrid Tách 3 Mặt phẳng *(ĐƯỢC CHỌN)* | Phương án C: Managed SaaS 100% (Photon/Agora/PlayCanvas) |
| :--- | :--- | :--- | :--- |
| **Thành phần** | Laravel 13 + Laravel Reverb + MySQL + LiveKit | **Control Plane (Laravel 13 + MySQL)** + **Realtime World Plane (Go Zone/Gateway + Redis + NATS)** + **Media Plane (LiveKit SFU + LL-HLS/CDN)** | Laravel + Photon Fusion/Colyseus Cloud + Agora Voice/Live |
| **Mở rộng tới 1M CCU** | **KHÔNG ĐẠT** (PHP/Reverb không phù hợp vòng lặp va chạm 20Hz + spatial hashing + delta compression nhị phân mật độ lớn). | **ĐẠT** (mở rộng ngang theo cụm `Region → Instance → Zone`, chia tách hoàn toàn tải WS, vật lý, voice và video). | Đạt kỹ thuật nhưng **chi phí nổ tung** ở 100K–1M CCU (vendor lock-in). |
| **Tái sử dụng `mayhen.vn`** | Cao, nhưng sớm đụng trần và phải viết lại toàn bộ khi vượt ~2.000–5.000 người. | **TỐI ƯU**: Giữ nguyên 100% Laravel 13 cho PRO, SePay, Thiệp, Khách mời, Bàn tiệc, Admin; tách đúng phần realtime nặng sang Go & LiveKit. | Trung bình; đồng bộ trạng thái ghế/VIP/SePay khó hơn do server game nằm ở bên thứ ba. |
| **Chi phí ở 10K–100K CCU** | Rất đắt compute PHP khi cố scale. | **Thấp nhất dài hạn** (tự chủ cụm Go + LiveKit + Cloudflare R2/CDN). | Rất cao (Agora video/voice phút-người dùng cực đắt ở VN). |
| **Độ phức tạp ban đầu** | Thấp. | **Trung bình – kiểm soát tốt** (ở MVP chỉ cần 1 node Laravel + 1 binary Go + 1 node LiveKit + Redis). | Thấp ban đầu, rất khó tùy biến quy tắc đồng thuận nhóm N người ở tầng SFU. |

**Kết luận Kiến trúc:** Chọn **Phương án B — Kiến trúc Hybrid Tách 3 Mặt phẳng (Control Plane / Realtime World Plane / Media Plane)**. Ở Giai đoạn 2–5, toàn bộ Realtime World Plane chạy gọn trên **1 binary Go duy nhất** (Modular Monolith cho Game Server) để đơn giản hóa vận hành, nhưng kiến trúc giao tiếp qua **NATS + Redis** cho phép tách ngang thành hàng trăm node Gateway + Zone Server ở Giai đoạn 8 mà **không phải viết lại logic**.

---

## 2. Sơ đồ Kiến trúc Tổng thể (Deliverable #5)

```mermaid
flowchart TB
    subgraph ClientLayer["Trình duyệt Web (Desktop / iOS Safari / Android Chrome)"]
        WebApp["Mây Hẹn Client & Control Center (Blade + Vanilla JS)"]
        World3D["Mayhen 3D World Client (Self-Hosted Three.js WebGL2/WebGPU + Spatial Audio + WebRTC)"]
        HostCam["Host Mobile Broadcaster (getUserMedia + WHIP)"]
    end

    subgraph EdgeLayer["Edge & CDN Layer"]
        CF["Cloudflare WAF / DDoS / TLS / Anycast DNS"]
        CDN["Cloudflare R2 + CDN (GLB / KTX2 / Avatars / LL-HLS Segments)"]
    end

    subgraph ControlPlane["Control Plane — Laravel 13 + MySQL 8 (Hiện có)"]
        LaravelAPI["Laravel 13 Control Plane (PRO Gate, Auth, Hydrate, Tables, Codes, SePay, Control Center)"]
        MySQL["MySQL 8 Primary + Read Replicas (Dữ liệu lâu dài & Sổ cái tài chính)"]
        QueueWorkers["Laravel Queue Workers + Scheduler (Supervisor)"]
    end

    subgraph RealtimePlane["Realtime World Plane — Go Cluster (Mở rộng ngang)"]
        WSGateway["Go Realtime Gateway Pool (WSS + Binary Protobuf + JWT Auth + Rate Limit)"]
        Coordinator["World Coordinator (Instance Allocation, 72h Clock, Global Timeline, Livestream Lock)"]
        ZonePool["Go Zone / Instance Servers (20Hz Authoritative Physics, Colliders, AOI Spatial Grid, NPC AI, Seat Locks, Consent)"]
        Redis["Redis Cluster (Presence, Seat Leases, Consent State, JTI Revocation)"]
        NATS["NATS JetStream (Cross-Instance Timeline, Livestream & MC Broadcast Bus)"]
    end

    subgraph MediaPlane["Media Plane — WebRTC SFU & Livestream"]
        LiveKit["LiveKit SFU Cluster (Proximity Voice Rooms + Paid MC Stage Audio + WHIP Ingest)"]
        TURN["COTURN Cluster (UDP/TCP 443 Fallback cho mạng công ty/4G NAT chặt)"]
        Egress["Media Transcoder / Egress (WHIP -> Adaptive LL-HLS cho >5K khán giả)"]
    end

    WebApp --> CF
    World3D --> CF
    HostCam --> CF
    CF --> LaravelAPI
    CF --> CDN
    CF --> WSGateway
    World3D -->|"WebRTC SRTP (Voice & Stage)"| LiveKit
    World3D -->|"NAT Fallback"| TURN
    HostCam -->|"WHIP (Camera + Mic)"| LiveKit
    World3D -->|"LL-HLS (Overflow / 2D Viewer)"| CDN

    LaravelAPI --> MySQL
    LaravelAPI --> Redis
    LaravelAPI --> QueueWorkers
    LaravelAPI <-->|"Internal Signed RPC + NATS"| Coordinator
    LaravelAPI -->|"Token & Room Control API"| LiveKit

    WSGateway <--> ZonePool
    WSGateway --> Redis
    ZonePool <--> Redis
    ZonePool <--> NATS
    Coordinator <--> NATS
    Coordinator <--> Redis
    LiveKit --> Egress
    Egress --> CDN
```

---

## 3. Ma trận Đánh giá Công nghệ Chi tiết (Đủ 10 Tiêu chí Bắt buộc)

### 3.1. Công nghệ Đồ họa 3D Trình duyệt: **Self-Hosted Three.js (WebGL2 + WebGPU Renderer)**
- **Vì sao lựa chọn:** Đáp ứng đầy đủ chuỗi công nghệ cần thiết mà `mayhen-webgl-glb-viewer.js` thuần chưa có (GPU Instancing, KTX2/BasisU, Meshopt/Draco, AnimationMixer + Crossfade/BlendTree, Morph Targets Lip-Sync, VideoTexture WebRTC/HLS, PMREM IBL, Frustum Culling, WebGPU tự động fallback WebGL2). Đóng gói nội bộ thành static ES Module qua `vite.metaverse.config.js` theo đúng tiền lệ `vite.export.config.js` (PixiJS + Mediabunny) đang có sẵn trong repo — **0 CDN bên ngoài**.
- **Các phương án thay thế:** (1) Tiếp tục mở rộng `mayhen-webgl-glb-viewer.js` Pure WebGL2; (2) Babylon.js; (3) PlayCanvas.
- **Ưu điểm:** Hệ sinh thái glTF 2.0 hoàn thiện nhất thế giới (hỗ trợ đầy đủ `KHR_texture_transform`, `KHR_mesh_quantization`, `EXT_mesh_gpu_instancing`, `KHR_texture_basisu`, `KHR_draco_mesh_compression`); dung lượng bundle tree-shaken gọn (~170–220 KB gzip); WebGPURenderer đã sẵn fallback WebGL2; cộng đồng sửa lỗi Safari/iOS WebGL nhanh nhất.
- **Nhược điểm:** Cần xin chấp thuận ngoại lệ `AGENTS.md` riêng cho route `/dam-cuoi-online/*` (tương tự ngoại lệ `pixi.js` ở slideshow export); không tích hợp sẵn physics engine (ghép riêng collider JSON / Rapier WASM nếu cần).
- **Hiệu năng dự kiến `[TARGET]` / `[BENCHMARK-REQUIRED]`:** Kết hợp tối ưu GLB (Instancing + KTX2 + Culling) đạt `60–120 FPS` trên desktop và `45–60 FPS` trên mobile phổ thông (so với ~6,700 draw calls hiện tại của viewer tự viết).
- **Khả năng mở rộng:** Hoàn toàn chạy phía client (không tốn GPU server); hỗ trợ động 5 mức đồ họa `Ultra → Ultra Low`.
- **Chi phí:** 0đ bản quyền (MIT License).
- **Độ phức tạp:** Trung bình (giảm 60–70% công sức kỹ sư so với tự viết lại KTX2/Meshopt/BlendTree/WebGPU trong engine WebGL2 thuần).
- **Khả năng bảo trì:** Rất cao; dễ tuyển 3D Web Graphics Engineer tại Việt Nam.
- **Mức độ phù hợp với Laravel hiện tại:** Rất cao — build ra `public/assets/metaverse/js/` bằng Vite 8 có sẵn trong `package.json`, Blade chỉ cần nạp `<script type="module" src="{{ asset_v(...) }}">`, không cần Node.js chạy trên server production.

> **So sánh nhanh với phương án giữ Pure WebGL2 (`mayhen-webgl-glb-viewer.js`):** Giữ Pure WebGL2 tuân thủ máy móc quy tắc "0 thư viện ngoài", nhưng phải tự viết lại từ đầu: `KHR_texture_transform`, Meshopt/Draco WASM, KTX2 transcoder, GPU Instancing, Frustum Culling, Animation State Machine/Blending, Morph Target Lip-Sync, VideoTexture, PBR IBL, WebGL Context Lost Recovery và xử lý hàng chục quirk riêng của iOS Safari GPU. Chi phí kỹ sư và rủi ro crash mobile tăng gấp 3–4 lần. **Do đó khuyến nghị dùng Self-Hosted Three.js chỉ trong `/dam-cuoi-online/*`, và giữ lại các thuật toán hay từ viewer cũ (hệ hạt 3D hoa rơi/pháo điện, cấu trúc `venue_colliders.json`, bảng màu Royal Grand Palace).**

### 3.2. Realtime Game Server & Gateway: **Go (`nhooyr.io/websocket` / `gobwas/ws` + Protobuf)**
- **Vì sao lựa chọn:** Cân bằng tối ưu giữa hiệu năng xử lý đồng thời cực cao, bộ nhớ thấp (~10–15 KB/kết nối WS khi dùng `gobwas/ws` zero-copy), triển khai bằng **1 binary tĩnh duy nhất**, không có độ trễ GC lớn khi sử dụng `sync.Pool`, và **đồng ngôn ngữ với LiveKit SFU (viết bằng Go)** nên tích hợp SDK quản lý phòng/token cực kỳ mượt mà.
- **Các phương án thay thế:** (1) Rust (`tokio` + `rapier3d`); (2) Node.js (`Colyseus` / `uWebSockets.js`); (3) Laravel Reverb (PHP).
- **Ưu điểm:** Chịu 50.000–100.000 kết nối WS/node vật lý (`[ASSUMPTION]`/`[BENCHMARK-REQUIRED]`); goroutines cực nhẹ cho mạng & I/O; vòng lặp tick 20Hz ổn định; compile nhanh; dễ tuyển & đào tạo đội ngũ backend Laravel chuyển sang đọc/bảo trì.
- **Nhược điểm:** Có Garbage Collector (phải thiết kế zero-allocation trong vòng tick 20Hz bằng `sync.Pool` và struct arrays); thư viện vật lý 3D mesh phức tạp ít hơn Rust (`rapier3d`), nhưng hệ thống chỉ dùng collider hình học đơn giản hóa (Capsule, AABB, Circle, Elevation Planes, NavMesh) nên tự viết toán học 3D trong Go rất gọn, sạch và nhanh hơn nhiều!
- **Hiệu năng dự kiến `[TARGET]` / `[BENCHMARK-REQUIRED]`:** 1 Instance `250–500` người chơi hoạt động ở `20 Hz` tốn `< 0.5 vCPU` và `< 80 MB RAM`; 1 node Gateway 8 vCPU chịu `50.000–80.000` WS kết nối.
- **Khả năng mở rộng:** Mở rộng ngang tuyến tính theo cặp stateless WS Gateway + stateful Zone/Instance Server điều phối qua NATS + Redis.
- **Chi phí:** 0đ bản quyền; tiết kiệm 3–5× chi phí RAM/CPU so với Node.js hoặc PHP ở tải lớn.
- **Độ phức tạp:** Trung bình.
- **Khả năng bảo trì:** Rất cao (cú pháp tối giản, tường minh, static typing).
- **Mức độ phù hợp với Laravel hiện tại:** Rất cao — Laravel chỉ giao tiếp với Go qua Internal REST/gRPC hoặc Redis/NATS bằng JWT ký chung (`Ed25519`), không làm nặng tiến trình PHP-FPM của website thiệp cưới.

> *(Ghi chú nâng cấp)*: Nếu sau này mật độ 1 zone cần vượt 2.000+ người chơi với mô phỏng vật lý cứng phức tạp, có thể thay riêng **Zone Simulation Worker** bằng **Rust (`tokio` + `parry3d`)** mà giữ nguyên giao thức Protobuf + NATS.

### 3.3. Voice Chat & Interactive Stage Media (WebRTC SFU): **LiveKit (Self-Hosted Open Source Cluster)**
- **Vì sao lựa chọn:** Là SFU mã nguồn mở chuẩn production viết bằng **Go + Pion WebRTC**, hỗ trợ sẵn: phân quyền cực mịn từng Track (`canPublish`, `canSubscribe`, cấp phép subscribe từng nhóm voice riêng biệt để chống nghe lén 100%), **WHIP Ingest** (chủ thiệp phát trực tiếp từ trình duyệt điện thoại), **Simulcast/SVC + Adaptive Bitrate**, **Dynacast** (tự ngắt gửi luồng khi không ai nghe), **LiveKit Egress** (xuất LL-HLS cho CDN), và **Multi-node SFU Cluster** nối nhau qua Redis.
- **Các phương án thay thế:** (1) Mediasoup (C++/Node.js); (2) Janus Gateway; (3) Agora / Daily / Cloudflare Calls (Managed SaaS).
- **Ưu điểm:** Không cần tự viết tầng signaling/ICE/DTLS/SRTP/Simulcast của WebRTC; hỗ trợ Audio Opus + DTX (im lặng = ~0 kbps) + FEC; kiểm soát quyền subscribe ở server nên người ngoài nhóm đứng cách 0.5m cũng **không nhận được gói âm thanh**; tự chủ chi phí server so với Agora (rẻ hơn 5–10× ở quy mô lớn).
- **Nhược điểm:** Tự vận hành cụm SFU + COTURN đòi hỏi kỹ năng DevOps mạng UDP/TCP; cần mở dải port UDP `50000–60000` và cấu hình TURN over TLS 443.
- **Hiệu năng dự kiến `[TARGET]` / `[BENCHMARK-REQUIRED]`:** 1 node LiveKit 16 vCPU chịu ~`3.000–5.000` track audio đồng thời hoặc ~`1.500–3.000` người xem WebRTC video 720p (`[BENCHMARK-REQUIRED]`).
- **Khả năng mở rộng:** Cluster ngang đa node qua Redis + vùng địa lý (VN/SG/US/EU).
- **Chi phí:** Apache-2.0 (0đ bản quyền); chỉ trả tiền máy chủ & băng thông egress.
- **Độ phức tạp:** Trung bình (dễ triển khai hơn Mediasoup rất nhiều nhờ binary/Docker chuẩn sẵn).
- **Khả năng bảo trì:** Cao (cộng đồng lớn, phát triển rất tích cực, SDK JS/Go/PHP đầy đủ).
- **Mức độ phù hợp với Laravel hiện tại:** Rất cao — Laravel cấp JWT LiveKit (hoặc qua Go Service) chỉ khi kiểm tra xong PRO/VIP/Consent/Paid MC.

### 3.4. Phân phối Livestream Quy mô Lớn (> 5.000 → 1.000.000 người): **Hybrid WebRTC (WHEP) + LL-HLS qua Cloudflare CDN / R2**
- **Vì sao lựa chọn:** WebRTC SFU có độ trễ `< 0.5s` nhưng tốn băng thông theo tuyến tính `O(N)` và đắt nếu phát video cho 500.000 người. Kiến trúc Hybrid tự động phân luồng:
  - **Khách ở Main Instance / gần sân khấu / tương tác cao:** xem qua **LiveKit WebRTC** (`< 0.5–1.0s`).
  - **Khách ở Overflow Instances / chế độ 2D Viewer / sự kiện > 3.000–5.000 người:** xem qua **LL-HLS (`m3u8` + `m4s` partial segments 200–500ms)** phát qua **CDN** (`2.5–5.0s`), chịu tải **1.000.000+ người xem đồng thời** với chi phí rẻ hơn 10–20× so với WebRTC thuần!
- **Các phương án thay thế:** (1) 100% WebRTC SFU Cascade (quá đắt ở 100K–1M); (2) 100% HLS truyền thống (độ trễ 15–30s quá chậm cho lễ cưới tương tác); (3) Cloudflare Stream / AWS IVS (dễ dùng cho MVP nếu ngân sách cho phép, có thể làm adapter dự phòng).
- **Ưu điểm:** Không bị sập băng thông khi sự kiện viral; hỗ trợ Adaptive Bitrate (`1080p / 720p / 480p / 360p / Audio-Only`); tương thích 100% iOS Safari (native HLS) và Chrome/Android (`hls.js` đóng gói cục bộ).
- **Nhược điểm:** Độ trễ chênh ~2–4s giữa nhóm WebRTC và nhóm LL-HLS (chấp nhận được với khán giả ngồi ở phân khu mở rộng).
- **Hiệu năng / Mở rộng / Chi phí / Phù hợp Laravel:** Tận dụng ngay hạ tầng **Cloudflare** sẵn có của `mayhen.vn` (`media.mayhen.vn`); chi phí egress trên R2 + CDN tối ưu nhất.

### 3.5. Message Broker & Distributed State: **Redis Cluster + NATS JetStream**
- **Vì sao lựa chọn:**
  - **Redis Cluster:** Lưu dữ liệu trạng thái ngắn hạn cần truy xuất siêu nhanh `< 1 ms`: session/token revocation (JTI), khóa ghế nguyên tử (`SET NX EX`), trạng thái phòng đồng thuận voice/chat, đếm người online theo wedding/instance/zone, rate limiting phân tán, và thay thế `CACHE_STORE=file`/`SESSION_DRIVER=file` hiện tại của Laravel.
  - **NATS JetStream:** Xương sống Pub/Sub siêu nhẹ cho Realtime Plane — phát sự kiện đồng bộ Timeline, Livestream Start/Stop, MC Queue, Host Broadcast và Moderation Ban tới hàng nghìn Instance với độ trễ dưới mili-giây và hỗ trợ phát lại tin nhắn khi node mới khởi động (JetStream replay).
- **Các phương án thay thế:** (1) Chỉ dùng Redis Pub/Sub (không có bền vững/replay, quá tải fanout ở hàng nghìn node); (2) Apache Kafka (quá nặng vận hành JVM cho độ trễ game sub-ms).
- **Ưu/Nhược/Phù hợp:** Redis giúp nâng cấp ngay cả website Laravel hiện tại (từ `file` sang `redis`); NATS chỉ nặng ~20 MB RAM, triển khai 1 binary cực gọn.

### 3.6. Giao thức Truyền tải Realtime: **Protocol Buffers (Protobuf) trên WebSocket (WSS) — sẵn sàng mở rộng WebTransport**
- **Vì sao lựa chọn:** Nhỏ hơn **65–75%** so với JSON cho gói tin di chuyển 20Hz; giải mã cực nhanh ở cả Go và trình duyệt (JS/TS); schema tường minh `.proto` tránh lỗi lệch định dạng giữa client & server; WebSocket chạy qua cổng 443 đi qua mọi tường lửa doanh nghiệp/di động (WebTransport trên HTTP/3 vẫn bị Safari hỗ trợ chưa đầy đủ nên để làm tầng tối ưu tùy chọn sau).
- **Các phương án thay thế:** JSON over WS (tốn băng thông gấp 3–4× và tạo rác GC); MessagePack (không schema mạnh); FlatBuffers (zero-copy tốt nhưng phức tạp hơn Protobuf cho web client).

### 3.7. Control Plane & Database: **Giữ nguyên Laravel 13.35.0 + MySQL 8 (Hiện có)**
- **Vì sao lựa chọn:** Tái sử dụng 100% tài khoản, gói PRO (`PlanAccessService`), SePay (`SepayGatewayService`, `OrderSettlementService`), Thiệp, Khách mời (`guests`), Bàn tiệc (`wedding_tables`), R2 Storage (`CloudflareR2StorageService`) và Admin Panel. Tuyệt đối **không tạo microservice thừa** cho phần nghiệp vụ CRUD.
- **Lưu ý nâng cấp bắt buộc:** Chuyển `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis` (với Supervisor/Horizon thay cron 1 phút/lần), bật Read Replica cho MySQL khi vượt 50K CCU.

---

## 4. Sơ đồ Luồng Dữ liệu Chính (Deliverable #6)

### 4.1. Luồng Khách mời Tham gia, Xác thực & Nhận Vị trí Bàn tiệc
```mermaid
sequenceDiagram
    actor Guest as Khách mời (Browser)
    participant Laravel as Laravel 13 Control Plane
    participant MySQL as MySQL 8
    participant Redis as Redis Cluster
    participant Coord as Go World Coordinator
    participant Zone as Go Zone/Instance Server
    participant CDN as R2 / CDN

    Guest->>Laravel: 1. Mở /dam-cuoi-online/{slug}?token={guest_token}
    Laravel->>MySQL: Kiểm tra Event status (72h server clock) + Venue
    Laravel-->>Guest: Trả Lobby UI (Đếm ngược nếu SCHEDULED / Form vào nếu ACTIVE)
    Guest->>Laravel: 2. POST /api/metaverse/{slug}/join (code/token, display_name, avatar_cfg)
    Laravel->>MySQL: Xác thực AccessCode / Guest + Quyền VIP + Bàn tiệc (wedding_tables)
    Laravel->>Coord: 3. Yêu cầu phân bổ Instance (ưu tiên Main Hall nếu VIP/có ghế)
    Coord->>Redis: Kiểm tra tải các Instance + giữ chỗ (reservation)
    Coord-->>Laravel: Trả instance_id, ws_url, spawn_point
    Laravel-->>Guest: 4. Trả Short-Lived Signed JWT (15m) + Refresh Token + Asset Manifest
    par Tải tài nguyên 3D & Kết nối Realtime
        Guest->>CDN: Tải Venue Core GLB (<4MB) + KTX2 + Avatar GLBs
        Guest->>Zone: 5. WSS Connect + Auth JWT (Binary Hello)
    end
    Zone->>Redis: Kiểm tra JTI chưa bị ban + đồng bộ vị trí ghế & lịch trình hiện tại
    Zone-->>Guest: 6. WorldSnapshot (ServerClock, TimelineState, OccupiedSeats, NearPlayers, ActiveLivestream)
```

### 4.2. Luồng Trò chuyện Giọng nói Theo khoảng cách & Đồng thuận Nhóm N Người
```mermaid
sequenceDiagram
    actor C as Khách C (Muốn tham gia nhóm A+B)
    participant Zone as Go Zone Server (Authoritative)
    participant A as Khách A (Trong nhóm)
    participant B as Khách B (Trong nhóm)
    participant LK as LiveKit SFU

    C->>Zone: 1. VoiceJoinRequest(group_id, target=A)
    Zone->>Zone: Kiểm tra khoảng cách dist(C, Group) <= 6m & chưa bị block & rate-limit OK
    Zone->>Zone: Chốt member_version = v3 (members = [A, B]), TTL = 20s
    Zone-->>A: VoiceConsentPrompt(req_id, from=C, expires_in=20s)
    Zone-->>B: VoiceConsentPrompt(req_id, from=C, expires_in=20s)
    A->>Zone: VoiceConsentDecision(req_id, APPROVE)
    B->>Zone: VoiceConsentDecision(req_id, APPROVE)
    Zone->>Zone: Kiểm tra lại: 100% thành viên hiện tại == [A, B] đã APPROVE & dist <= 8m
    Zone->>LK: 2. Cấp Scoped LiveKit Token (chỉ subscribe room/track nhóm G1)
    Zone-->>C: VoiceGroupJoined(lk_url, lk_token, group_members=[A,B,C])
    Note over C,LK: Khách D đứng cách 0.5m nhưng không có token nhóm G1 -> KHÔNG THỂ NGHE LÉN
```

### 4.3. Luồng Chủ thiệp Livestream từ Điện thoại & Gián đoạn MC Trả phí
```mermaid
sequenceDiagram
    actor Host as Chủ thiệp (Mobile Browser)
    participant Laravel as Laravel Control Plane
    participant LK as LiveKit SFU + Egress
    participant NATS as NATS JetStream
    participant Zones as Tất cả Go Instances (1..K)
    actor Guests as Khách mời 3D

    Host->>Laravel: 1. POST /tai-khoan/api/metaverse/{id}/livestream/start
    Laravel->>Laravel: Xác minh Owner + Event ACTIVE + tạo Livestream Session
    Laravel->>LK: Cấp WHIP Publish Token + khởi tạo Egress LL-HLS
    Laravel-->>Host: Trả whip_url + publish_token
    Host->>LK: 2. Đẩy luồng Camera/Mic qua WHIP (Simulcast 1080p/720p/360p)
    LK->>Laravel: 3. Webhook track_published (luồng đã sẵn sàng!)
    Laravel->>NATS: 4. Phát LivestreamTransitionEvent(PHASE=PREPARE, pause_paid_mc=true)
    NATS-->>Zones: Fanout tới 100% Instances cùng đám cưới
    Zones-->>Guests: 5. Hiện thông báo + Giảm nhạc + Tạm dừng đồng hồ MC trả phí + Đổi ánh sáng + Hạ màn LED 3D
    Zones-->>Guests: 6. Phát LiveReady (WHEP URL cho Main Hall / LL-HLS CDN URL cho Overflow)
    Guests->>Guests: Gắn VideoTexture trực tiếp lên màn hình LED sân khấu + Audio 3D suy hao khoảng cách
```

---

## 5. Sơ đồ Triển khai Hạ tầng theo Quy mô (Deliverable #7)

```mermaid
flowchart LR
    subgraph GlobalEdge["Global Edge"]
        DNS["Cloudflare Anycast DNS + WAF + Rate Limit"]
        R2["Cloudflare R2 + Global CDN (3D Assets & LL-HLS)"]
    end

    subgraph PrimaryRegion["Region Chính — Việt Nam / Singapore (ap-southeast-1)"]
        LB["L4/L7 Load Balancer (Nginx / Envoy — Sticky WSS + Health Check)"]
        subgraph AppTier["Control Plane Tier (Auto-Scaling)"]
            LaravelPool["Laravel 13 PHP-FPM / Octane Nodes"]
            QueuePool["Queue Workers + Timeline Cron"]
        end
        subgraph RealtimeTier["Realtime World Tier (Kubernetes HPA)"]
            GWPool["Go WS Gateway Pods (Stateless, 50K conn/pod)"]
            ZonePool["Go Zone/Instance Pods (Stateful, 10–20 instances/pod)"]
            CoordHA["World Coordinator (Active-Standby Raft/Redis Lease)"]
        end
        subgraph MediaTier["Media Tier (Dedicated Network Nodes)"]
            LKPool["LiveKit SFU Pods (HostNetwork UDP 50000-60000)"]
            TURNP["COTURN Pods (TCP/TLS 443 + UDP 3478)"]
            EgressPool["FFmpeg / LiveKit Egress Workers"]
        end
        subgraph DataTier["Data & Telemetry Tier"]
            MySQLHA["MySQL 8 Primary + Read Replicas"]
            RedisC["Redis Cluster (3 Masters + 3 Replicas)"]
            NATSC["NATS JetStream Cluster (3 Nodes)"]
            Obs["Prometheus + Grafana + Loki + OpenTelemetry"]
        end
    end

    subgraph EdgeRegions["Vùng Mở rộng (Chỉ bật ở 100K–1M CCU: US-West / EU-Central)"]
        EdgeGW["Edge Go Gateway + Overflow Zone Pods"]
        EdgeLK["Edge LiveKit SFU Relay"]
    end

    DNS --> LB
    DNS --> R2
    LB --> LaravelPool
    LB --> GWPool
    GWPool --> ZonePool
    ZonePool --> RedisC
    ZonePool --> NATSC
    CoordHA --> NATSC
    CoordHA --> RedisC
    LaravelPool --> MySQLHA
    LaravelPool --> RedisC
    LKPool --> EgressPool
    EgressPool --> R2
    EdgeGW <--> NATSC
    EdgeLK <--> LKPool
```

- **Chiến lược khởi đầu gọn (MVP — Giai đoạn 2 đến 5):** Toàn bộ tầng Realtime + Media chạy trong Docker Compose trên **1–2 máy chủ VPS tại Việt Nam/Singapore** (`1 node 8 vCPU / 16 GB RAM` cho Go Server + Redis + NATS, `1 node 8 vCPU / 16 GB RAM` cho LiveKit + COTURN), kết nối tới Laravel + MySQL + Cloudflare R2 hiện có. Khi tăng tải ở Giai đoạn 8, chỉ cần triển khai chính các container đó lên Kubernetes HPA mà không đổi kiến trúc.
