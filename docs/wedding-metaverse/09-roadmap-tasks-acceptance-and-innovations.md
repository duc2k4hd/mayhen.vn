# 09. ROADMAP 9 GIAI ĐOẠN, DANH SÁCH TASK CHI TIẾT, TIÊU CHÍ NGHIỆM THU & ĐỀ XUẤT SÁNG TẠO (DELIVERABLES #23, #24, #25)

---

## PHẦN 1 — ROADMAP TRIỂN KHAI 9 GIAI ĐOẠN (DELIVERABLE #23)

Mỗi giai đoạn kết thúc bằng **1 phiên bản chạy được thực tế**, có bộ test tự động vượt qua 100%, không làm hỏng bất kỳ tính năng thiệp cưới hay giai đoạn trước nào.

```mermaid
flowchart LR
    P1["GĐ 1: Audit & Kiến trúc (ĐÃ XONG)"] --> P2["GĐ 2: Nền tảng 3D & Tối ưu GLB"]
    P1 --> P3["GĐ 3: Wedding Core, PRO, 72h & Bàn tiệc"]
    P2 --> P4["GĐ 4: Multiplayer Realtime (Go + AOI)"]
    P3 --> P4
    P4 --> P5["GĐ 5: Voice/Chat Đồng thuận & Spatial Audio"]
    P4 --> P6["GĐ 6: Timeline Engine & Smart NPC AI"]
    P5 --> P7["GĐ 7: Mobile Livestream & Paid MC Queue"]
    P6 --> P7
    P7 --> P8["GĐ 8: Multi-Instance Scale, Monitoring & Load Test"]
    P8 --> P9["GĐ 9: Mở rộng Trải nghiệm & Thương mại hóa"]
```

| Giai đoạn | Trọng tâm bàn giao | Ước lượng thời gian (`[ASSUMPTION]`, team 2–3 kỹ sư) |
| :--- | :--- | :---: |
| **GĐ 1** | Audit mã nguồn & Blender + Bộ 25 tài liệu kiến trúc (`docs/wedding-metaverse/`) | **Hoàn thành** |
| **GĐ 2** | Tối ưu Blender GLB (`22.44MB → <4MB`, `<220` draws), Engine 3D, FPV/TPV, Va chạm, Cầu thang Foot IK, Mobile Joystick, 5 mức Đồ họa | `3 – 4 tuần` |
| **GĐ 3** | Tích hợp Laravel: PRO Gate (+ vá bug refund), Auto-hydrate & Sync không ghi đè, 72h State Machine, 9 loại Mã mời, JWT, Thư viện Avatar, Mapping `wedding_tables` ↔ 160 ghế 3D, Control Center cơ bản | `3 tuần` |
| **GĐ 4** | Go Realtime Gateway + Zone Server, Protobuf 20Hz, Prediction/Reconciliation/Interpolation, Spatial Hash AOI, Redis Seat Locks, Reconnect mượt | `3 – 4 tuần` |
| **GĐ 5** | LiveKit SFU + COTURN, Proximity Voice & Text với Đồng thuận N người (tách quyền), Spatial Audio HRTF 8 kênh + Ducking, Emotes | `3 tuần` |
| **GĐ 6** | Server-Authoritative Wedding Timeline Engine (tùy biến + phục hồi sau restart), NavMesh + A* + RVO2 + Behavior Tree NPC (Phục vụ, MC, Dâu Rể, Ban nhạc), Ánh sáng/Nhạc theo giờ | `3 tuần` |
| **GĐ 7** | Host Mobile Livestream (WHIP → WebRTC + LL-HLS), Chuyển cảnh LED 11 bước, 2D Fullscreen mode, Thuê quyền MC qua SePay + Hàng đợi FIFO + Emergency Mute + Xử lý gián đoạn | `3 – 4 tuần` |
| **GĐ 8** | Multi-Instance Coordinator, SFU Cluster, Cloudflare CDN Signed LL-HLS, Auto-Scaling K8s, Prometheus/Grafana/Loki, Security Audit & Load Test `10 → 100K/1M` | `3 – 4 tuần` |
| **GĐ 9** | Photobooth 3D + Album, Sổ lưu bút 3D, Quà cưới hiệu ứng, Sàn nhảy & DJ, Minigame (Bắt hoa cưới, Đố vui), Chế độ Điện ảnh & Thời tiết/Pháo hoa | `3 – 4 tuần` |

---

## PHẦN 2 — DANH SÁCH TASK KỸ THUẬT CHI TIẾT TỪNG GIAI ĐOẠN (DELIVERABLE #24)

### Giai đoạn 2 — Nền tảng 3D & Tối ưu Tài nguyên Blender
- **T2.1 (Blender Pipeline):** Cập nhật `build_w03_venue.py` tách 28 NPC ra khỏi venue tĩnh; tách thành `venue_core.glb` (Đại sảnh + Sân khấu + Cổng) và `venue_exterior.glb` (Thành phố 360° + xe cộ); áp dụng `EXT_mesh_gpu_instancing` cho 160 ghế, 82 cụm hoa, 16 bàn, 24 cây, 20 đèn, 14 xe, 11 đèn chùm; decimate LOD0/LOD1 cho ghế/bàn/hàng rào; thêm mặt bậc cầu thang sân khấu `16–17cm`; bổ sung khung Màn hình LED Trung tâm `6.4m × 3.6m` có khớp trượt hạ từ truss.
- **T2.2 (Compression Pipeline):** Xây dựng script nén tự động (`gltf-transform` / `gltfpack`): Meshopt + Quantization + KTX2 (UASTC/ETC1S) + baked lightmap tĩnh; sửa sai lệch collider 2 trụ hoa `(±2.05, Z=17.45)` trong `venue_colliders.v2.json`.
- **T2.3 (Modular Avatars & Animations):** Dựng 8–10 preset Avatar chuẩn lễ cưới VN (giữ lại facial morph targets, không gọi `shape_key_clear()`), thay thế 2 file `anim_sitting*.fbx` hỏng bằng mocap GLB chuẩn 67 xương, gom trọn bộ animation (Idle, Walk, Run, Jump, SitEnter/Idle/Exit, Wave, Clap, Handshake, Dance, Bow, Photo, CarryTray, HoldMic) và sửa lỗi gắn đạo cụ sang xương `LeftHand`/`RightHand`.
- **T2.4 (3D Web Client Core):** Tạo `vite.metaverse.config.js` đóng gói cục bộ Three.js (WebGL2 + WebGPURenderer fallback, KTX2/Meshopt/Draco loader nội bộ) ra `public/assets/metaverse/js/`; triển khai Character Controller (FPV mặc định + TPV + Cinematic, chống xuyên tường), Animation State Machine + 2D Blend Tree (triệt tiêu foot skating), 2-Bone Analytic Foot Placement IK bước cầu thang, Mobile Virtual Joystick + Touch Look + nút hành động, và 5 mức Đồ họa động (`Ultra → Ultra Low 2D Viewer`) chuyển nóng không reload.

### Giai đoạn 3 — Wedding Core & Tích hợp Laravel
- **T3.1 (Bugfix & PRO Gate):** Vá `OrderRefundService::downgradeOrderServices()` để đồng bộ `users.current_plan_slug` ngay khi hoàn tiền; tạo `MetaverseEventPolicy` dùng duy nhất `PlanAccessService::hasPlanAtLeast($user, 'pro', $invitation)`.
- **T3.2 (Migrations & Models):** Viết các migration phi phá hủy cho `metaverse_venues`, `metaverse_events`, `metaverse_access_codes`, `metaverse_participants`, `metaverse_table_mappings`, `metaverse_seats`, `metaverse_timeline_items`, `metaverse_audit_logs` + Seed `royal-crimson-marquee-v1`.
- **T3.3 (Auto-Hydration & Safe-Merge Sync):** Viết `MetaverseHydrationService` kế thừa 100% dữ liệu từ `Wedding`, `Invitation`, `WeddingTable`, `Guest`, `WeddingWish`, `WeddingMusicService`; triển khai `customized_fields_json` để đồng bộ lại không ghi đè trường chủ thiệp đã chỉnh riêng; chống tạo trùng bằng `Idempotency-Key` + `UNIQUE(invitation_id)`.
- **T3.4 (72h Lifecycle & Server Clock):** Viết `MetaverseLifecycleService` & scheduled command 1 phút xử lý `DRAFT → SCHEDULED → ACTIVE → ENDING → EXPIRED → ARCHIVED` theo `Asia/Ho_Chi_Minh` (`05:00 D-1 → 05:00 D+2`), xử lý tạo sớm (trang chờ + Host Preview) và tạo muộn (chạy đúng mốc hiện tại, không cộng thêm 72h).
- **T3.5 (9 Access Codes, Guest Onboarding & Seating):** Xây dựng `MetaverseAccessCodeService` (9 loại mã + hash SHA-256), `MetaverseAuthTokenService` (JWT Ed25519 15p + refresh token), giao diện Onboarding chọn avatar/mức đồ họa/test mic, tính năng **"Tìm bàn của tôi"** + dẫn đường phát sáng tới ghế `metaverse_seats` gắn với `wedding_tables`.
- **T3.6 (UI Integration & Control Center v1):** Tích hợp nút **"Tạo đám cưới online"** vào `invitations.blade.php` & `dashboard.blade.php` (tuân thủ BEM `mayhen_metaverse_*`, Pure Vanilla CSS/JS), thêm banner vào sự kiện trên thiệp `/thiep/{slug}` khi `SCHEDULED/ACTIVE/ENDING`, và trang Control Center quản lý cấu hình, mã mời, bàn tiệc 3D.

### Giai đoạn 4 — Multiplayer Realtime (Go Server)
- **T4.1 (Proto & Transport):** Định nghĩa `metaverse.proto`, sinh mã Go & JS; xây dựng Go Realtime Gateway (`WSS`, xác thực JWT Ed25519 + Redis JTI/ban, ping/pong đồng bộ giờ).
- **T4.2 (Authoritative Zone Simulation):** Vòng tick `20 Hz` chạy chung `venue_colliders.v2.json`; xử lý `PLAYER_INPUT`, kiểm tra speed/teleport/wall-clip/restricted zones, trả `PLAYER_RECONCILE`; triển khai Soft Separation chống chặn cửa.
- **T4.3 (Client Prediction & Interpolation):** Triển khai input buffer + reconciliation mượt cho local player, snapshot interpolation `100ms` + avatar pool cho remote players; đồng bộ trạng thái ngồi/đứng/emote/đổi trang phục.
- **T4.4 (AOI & Redis Seat Locks):** Spatial Hash Grid `4m × 4m`, 4 vòng AOI thích ứng; khóa ghế nguyên tử Redis `SET NX` + giữ ghế `120s` khi mất mạng; reconnect tự động khôi phục vị trí & quyền.

### Giai đoạn 5 — Tương tác Xã hội (Proximity Voice, Chat & Spatial Audio)
- **T5.1 (LiveKit & COTURN Setup):** Triển khai LiveKit SFU + COTURN (TCP/TLS 443 + UDP); tích hợp LiveKit Server SDK trong Go Server để quản lý quyền publish/subscribe chặt chẽ theo nhóm.
- **T5.2 (Unanimous Consent Engine):** Máy trạng thái đồng thuận nhóm `N` người trên Go + Redis cho **riêng Voice và riêng Text**, `member_version` chống race condition khi thành viên đổi, TTL 20s (im lặng = từ chối), vùng đệm Hysteresis (`enter ≤ 6m`, `disconnect > 11.5m` quá `3s`), blocklist & rate limit.
- **T5.3 (Spatial Audio 8 Kênh):** Xây dựng `MayhenSpatialAudioEngine` dùng WebAudio `PannerNode` HRTF (trái/phải + suy hao 0–3–6–10m), 8 bus âm lượng độc lập, Auto-Ducking mượt, giải quyết chuẩn iOS Safari AudioContext unlock.

### Giai đoạn 6 — Wedding Automation (Timeline Engine & Smart NPC AI)
- **T6.1 (Timeline Engine):** Bộ đánh giá lịch trình tất định trên World Coordinator + NATS fanout; UI quản lý lịch trình kéo-thả/thêm/sửa/xóa nóng trên Control Center; kiểm thử phục hồi đúng pha sau restart.
- **T6.2 (NavMesh & Smart NPCs):** Sinh NavMesh phẳng + A* + RVO2 local avoidance; Behavior Tree cho Phục vụ (bưng món, đặt đĩa, dọn bàn, né khách), MC sân khấu, Cô dâu/Chú rể, Ban nhạc, Nhiếp ảnh gia; tự tắt tick AI tại zone trống người.
- **T6.3 (Dynamic Atmosphere):** Đồng bộ chuyển cảnh ánh sáng Bình minh / Ban ngày / Hoàng hôn / Ban đêm + nhạc nền + hiệu ứng sân khấu theo lịch trình hoặc điều khiển nóng của Chủ thiệp.

### Giai đoạn 7 — Livestream từ Điện thoại & Thuê Quyền MC Trực tiếp
- **T7.1 (Host Mobile Broadcaster):** Trang phát sóng trình duyệt cho Chủ thiệp (đổi camera trước/sau nóng, bật/tắt mic, WakeLock, chỉ báo bitrate/viewer, reconnect 30s), đẩy WHIP Simulcast tới LiveKit + Egress LL-HLS lên Cloudflare R2/CDN.
- **T7.2 (11-Step Smooth Stage LED Transition):** VideoTexture trực tiếp lên 2 màn hình LED 16:9 hai cánh + màn hình LED trung tâm hạ từ truss; audio livestream qua 2 tháp loa sân khấu; nút **Xem Toàn Màn Hình 2D** không mất phiên; tự thu hồi mượt khi kết thúc hoặc hết hạn 30s mất mạng.
- **T7.3 (Paid MC Queue & SePay Settlement):** Mở rộng webhook `SepayGatewayService` xử lý đơn `MC*` trong `DB::transaction() + lockForUpdate()`; hàng đợi FIFO theo `paid_at`; cấp LiveKit Stage Publish Token; tắt tiếng NPC MC mặc định + lip-sync morph target theo giọng thật; nút **Tắt Mic Khẩn Cấp `< 200ms`**; quy tắc tạm dừng đồng hồ MC khi Livestream chen ngang + quy trình hoàn tiền/đối soát.

### Giai đoạn 8 — Mở rộng Quy mô, Giám sát & Load Testing
- **T8.1 (Multi-Instance Sharding):** Tách Go Gateway & Zone Server thành Deployment độc lập trên K8s HPA; World Coordinator tự mở Overflow Instances (không nhân bản ghế VIP); đồng bộ chéo Instance qua NATS JetStream; chức năng "Gặp bạn cùng Instance".
- **T8.2 (Media Scale & Security):** Cụm LiveKit SFU đa node + Cloudflare Signed LL-HLS URL + chuyển đổi tự động WebRTC ↔ LL-HLS theo ngưỡng `3.000` người; Cloudflare WAF + kích hoạt `SecurityIpFirewall`.
- **T8.3 (Observability & Chaos/Load Test):** Bộ Dashboard Grafana (CCU theo wedding/instance/zone, Tick P99, WS/SFU bandwidth, error rate, queue lag); xây dựng Go Loadgen Swarm chạy kiểm thử tải tuần tự `100 → 1K → 10K → 100K+` + Soak Test 72h + Failover Kill-Pod Test + Pentest bảo mật.

### Giai đoạn 9 — Mở rộng Trải nghiệm & Thương mại hóa
- **T9.1:** Photobooth 3D chụp ảnh cá nhân/nhóm/cùng Dâu Rể có khung cưới & lưu Album online.
- **T9.2:** Gửi Quà cưới 3D (hoa, pháo hoa, nâng ly, phong bao VietQR trực tiếp minh bạch) kèm hiệu ứng & lịch sử.
- **T9.3:** Sổ lưu bút 3D tại quầy lễ tân (ký tên, lời chúc, đính ảnh, hiển thị lên màn sảnh & tải album).
- **T9.4:** Sàn nhảy đồng bộ nhịp nhạc + DJ yêu cầu bài hát + Minigame (Bắt hoa cưới, Đố vui về Dâu Rể) + Chế độ Điện ảnh tự động + Pháo hoa cuối lễ.

---

## PHẦN 3 — TIÊU CHÍ NGHIỆM THU CHO TỪNG GIAI ĐOẠN (DEFINITION OF DONE — DELIVERABLE #25)

| Giai đoạn | Tiêu chí nghiệm thu định lượng bắt buộc |
| :---: | :--- |
| **GĐ 1** | Hoàn thành đủ **25 hạng mục tài liệu** tại `docs/wedding-metaverse/`; không sót kiểm tra file; đã tách rõ `[VERIFIED]` / `[ASSUMPTION]` / `[TARGET]` / `[BENCHMARK-REQUIRED]`; không sửa hỏng bất kỳ code hiện hữu nào. |
| **GĐ 2** | `venue_core.glb` **`≤ 4.0 MB`**; tổng draw calls/frame **`≤ 250`**; **≥ 60 FPS** Desktop và **≥ 30–45 FPS trên iPhone & Android thật** (Medium/Low); 0 lỗi xuyên tường/lơ lửng/foot skating; leo cầu thang từng bậc bằng Foot IK; chuyển đổi 5 mức đồ họa không reload. |
| **GĐ 3** | 100% Pest tests pass (bao gồm toàn bộ bộ test thiệp cưới cũ + test mới cho PRO Gate, vá bug refund, chống tạo trùng, safe-merge sync, 72h clock tạo sớm/muộn, 9 loại mã, ánh xạ `wedding_tables` ↔ 160 ghế); Pint pass; 0 lỗi console. |
| **GĐ 4** | 200 bot + 10 trình duyệt thật di chuyển mượt cùng 1 Instance; Zone tick P99 **`< 20 ms`**; Movement replication P95 **`< 100 ms`** (mạng nội địa); tranh chấp 50 người/1 ghế chỉ 1 người ngồi; rớt mạng 60s vẫn giữ ghế; anti-cheat chặn 100% speed/teleport/wall-clip. |
| **GĐ 5** | Đạt 100% kịch bản đồng thuận nhóm N người (cả đổi thành viên giữa chừng & hết giờ); tách biệt quyền Voice/Text; **bằng chứng packet capture 0 gói RTP lọt ra người đứng cách 0.5m**; HRTF trái/phải chuẩn; Hysteresis không rớt-nối lặp ở 10m; chạy tốt trên iOS Safari & Android Chrome. |
| **GĐ 6** | Chạy tự động trọn lịch trình mẫu không cần chủ thiệp online; kill/restart server giữa lễ tiếp tục đúng pha hiện tại (không chạy lại pha cũ); NPC phục vụ bưng/đặt/dọn tránh được người chơi chắn đường; CPU AI giảm về ~0% ở zone không có người. |
| **GĐ 7** | Chủ thiệp phát trực tiếp từ iPhone Safari & Android Chrome (đổi camera nóng, WakeLock); chuyển cảnh LED 11 bước mượt không nháy/teleport; mất mạng 30s giữ chờ rồi phục hồi; SePay webhook kích hoạt Paid MC đúng FIFO + chống replay; livestream tự đóng băng đồng hồ Paid MC; nút tắt mic khẩn cấp **`< 200 ms`**. |
| **GĐ 8** | Chuyển tải tự động sang Overflow Instances (không nhân bản ghế VIP); kết quả benchmark thật bằng số liệu P50/P95/P99 đạt mục tiêu ở cấp độ tải đã phê duyệt; Soak Test 72h 0 memory leak; toàn bộ **12 kịch bản biên Mục 27** PASS 100%; Security audit 0 lỗ hổng Critical/High. |
| **GĐ 9** | Mỗi tính năng mở rộng (Photobooth, Quà cưới, Sổ lưu bút 3D, Sàn nhảy, Minigame) có feature flag bật/tắt riêng, không làm giảm FPS cơ sở quá 5%, có kiểm thử tự động & kiểm toán giao dịch đầy đủ. |

---

## PHẦN 4 — ĐỀ XUẤT TÍNH NĂNG MỚI TẠO KHÁC BIỆT & TĂNG DOANH THU (MỤC 23 & 31 #9)

Dưới đây là 8 ý tưởng thực chiến dành riêng cho thị trường đám cưới Việt Nam & cộng đồng Việt Kiều (phân loại rõ Ưu tiên / Chi phí / Độ phức tạp / Giá trị thương mại — **không đưa vào lõi GĐ 2–7** để tránh loãng tiến độ):

| STT | Tính năng đề xuất | Giá trị trải nghiệm & Lý do khách sẵn sàng trả tiền | Độ phức tạp | Chi phí vận hành | Khả năng tạo doanh thu | Ưu tiên |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: |
| **1** | **Phòng Tiệc Gia Đình Việt Kiều (Diaspora VIP Table Video Booth)** | Bàn VIP riêng tích hợp khung video WebRTC 4–8 ô mặt thật ngay trên bàn ăn 3D cho ông bà/người thân ở Mỹ, Úc, Châu Âu "ngồi chung mâm nâng ly" với gia đình tại Việt Nam. Giải quyết nỗi đau thật sự lớn nhất của đám cưới xa quê! | Trung bình | Trung bình (SFU) | **Rất cao** (Upsell gói PRO+ / Việt Kiều) | **P1 (GĐ 9A)** |
| **2** | **Mưa Lì Xì / Mừng Cưới VietQR Đồng bộ Hiệu ứng Sân khấu** | Khi khách chuyển khoản mừng cưới thật (trực tiếp vào STK cô dâu chú rể qua VietQR có sẵn của Mây Hẹn) hoặc gửi quà ảo, bầu trời sảnh cưới nở một chùm pháo hoa vàng / cánh hoa sen mang tên & lời chúc của khách bay lên màn LED. | Thấp | Rất thấp | **Cao** (Tăng mạnh tương tác & chuyển đổi PRO) | **P1 (GĐ 9A)** |
| **3** | **Tủ Áo Dài & Lễ Phục Truyền Thống 3D (Virtual Boutique)** | Cho khách chọn miễn phí trang phục tiêu chuẩn, và mở khóa các bộ Áo Dài Gấm Hoàng Gia, Nhật Bình, Vest Bespoke, vương miện/hoa cài đặc biệt (hoặc gói trang phục đồng bộ "Team Phù Dâu / Phù Rể"). | Trung bình | Rất thấp | **Cao** (Micro-transaction biên lợi nhuận >90%) | **P2 (GĐ 9B)** |
| **4** | **Quay Phim Kỷ Niệm Tự động (Cinematic Highlight Reel Recorder)** | Sau khi sự kiện 72h kết thúc, hệ thống kết xuất 1 video tổng hợp 60–90 giây (tận dụng luôn hạ tầng `SlideshowVideoExportService` / FFmpeg sẵn có): ảnh Photobooth 3D, lời chúc tiêu biểu, khoảnh khắc pháo hoa & danh sách khách tham dự làm quà lưu niệm cho Dâu Rể. | Trung bình | Thấp | **Cao** (Bán gói Lưu giữ Kỷ niệm vĩnh viễn) | **P1 (GĐ 9A)** |
| **5** | **Minigame "Tung Hoa Cưới Vật Lý 3D" & "Đố Vui Cặp Đôi"** | Đúng giờ vàng, NPC Cô dâu quay lưng tung bó hoa cưới vật lý; khách đứng ở khu sân khấu di chuyển bắt hoa nhận quà/badge may mắn từ Dâu Rể + bảng đố vui trắc nghiệm về chuyện tình 2 người hiện ngay trên 2 màn LED hai bên. | Trung bình | Rất thấp | Trung bình (Tăng giữ chân & viral chia sẻ) | **P2 (GĐ 9B)** |
| **6** | **Bia Kỷ Niệm Sổ Lưu Bút 3D & Triển Lãm Ảnh Cưới Tương tác** | Chuyển 6 khung ảnh cưới trên tường đại sảnh & 4 giá vẽ ngoài quảng trường thành triển lãm động lấy ảnh thật từ `weddings.extra_data.gallery`; khách đi ngang bấm vào xem chú thích chuyện tình và thả tim bay lên. | **Rất thấp** (Đã có sẵn 10 khung ảnh trong Blender!) | Rất thấp | Cao (Nâng tầm cảm xúc PRO ngay từ GĐ 3!) | **P0 (Có thể làm nhẹ ngay GĐ 3!)** |
| **7** | **Nút "Tìm Bạn & Hẹn Gặp 1 Chạm" (Party Teleport / Waypoint)** | Khách tạo link mời nhanh gửi qua Zalo ("Tớ đang ở bàn số 6 đây!") → bạn bấm vào tự động vào đúng Instance và hiện dải ánh sáng dẫn đường thẳng tới bàn đó (không phá luật cấm teleport vào vùng VIP/sân khấu). | Thấp | Rất thấp | Tăng mạnh viral truyền miệng | **P1 (GĐ 8/9)** |
| **8** | **Chế độ "Trải nghiệm Mẫu Tương tác 5 Phút" Cho Studio / Nhà Hàng Tiệc Cưới (B2B Partner)** | Tận dụng ngay module `partners` sẵn có của Mây Hẹn: cho các trung tâm tiệc cưới & wedding planner dựng phiên bản 3D sảnh tiệc thật của họ để khách xem trước bố trí bàn, ánh sáng và đặt lịch trực tiếp. | Cao | Trung bình | **Rất cao** (Nguồn thu B2B bền vững) | **P3 (Sau GĐ 9)** |
