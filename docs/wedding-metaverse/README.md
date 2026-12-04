# MAYHEN WEDDING METAVERSE — BỘ TÀI LIỆU KIẾN TRÚC & ĐẶC TẢ KỸ THUẬT (GIAI ĐOẠN 1)

> **Dự án:** Mayhen Wedding Metaverse (tích hợp trên nền tảng `mayhen.vn` — `D:/Project/Laravel/mayhen.vn`)
> **Phiên bản tài liệu:** `v1.0.0` (Giai đoạn 1 — Audit & Kiến trúc Tổng thể)
> **Ngày lập:** `2026-12-04`
> **Phạm vi hiện tại:** Hoàn thành 100% bước Kiểm toán (Audit) mã nguồn Laravel + tài nguyên Blender/GLB/WebGL2 và thiết kế đầy đủ **25 hạng mục tài liệu kiến trúc** trước khi bắt đầu triển khai mã nguồn từ Giai đoạn 2. **Chưa thay đổi bất kỳ mã nguồn chức năng, database hay file Blender nào đang hoạt động.**

---

## 1. Quy ước Phân loại Độ tin cậy Thông tin (Epistemic Tagging)

Toàn bộ bộ tài liệu này phân biệt nghiêm ngặt 4 loại thông tin để đảm bảo trung thực kỹ thuật, không có số liệu benchmark giả hoặc suy đoán không căn cứ:

| Nhãn | Ý nghĩa |
| :--- | :--- |
| **`[VERIFIED]`** | Dữ liệu đã đọc và kiểm chứng trực tiếp từ mã nguồn, `composer.lock`, `package.json`, `php artisan config:show`, cấu trúc nhị phân `.glb` (glTF 2.0 JSON chunk), tệp `.blend` qua Blender 5.2.3 CLI, hoặc báo cáo chạy thực tế. |
| **`[ASSUMPTION]`** | Giả định kỹ thuật hoặc giả định tải người dùng dùng cho mô hình tính toán công suất / chi phí; cần xác nhận lại khi vận hành thực tế. |
| **`[TARGET]`** | Mục tiêu thiết kế / chỉ tiêu SLO hướng tới của kiến trúc mới (không phải cam kết tuyệt đối trên mọi thiết bị/mạng). |
| **`[BENCHMARK-REQUIRED]`** | Thông số hiệu năng, độ trễ hoặc ngưỡng chịu tải **bắt buộc phải đo đạc thực nghiệm** trên hạ tầng mục tiêu và thiết bị di động thật ở Giai đoạn 2–8 trước khi công bố. |

---

## 2. Bản đồ 25 Hạng mục Tài liệu (Deliverables Mapping)

| STT | Hạng mục yêu cầu (Mục 29 Master Prompt) | Tài liệu tương ứng |
| :---: | :--- | :--- |
| **01** | Báo cáo phân tích dự án Laravel hiện tại | [`01-codebase-and-blender-audit.md`](./01-codebase-and-blender-audit.md) (Phần A) |
| **02** | Báo cáo phân tích tài nguyên Blender & WebGL2 | [`01-codebase-and-blender-audit.md`](./01-codebase-and-blender-audit.md) (Phần B) |
| **03** | Đặc tả yêu cầu nghiệp vụ (BRD) | [`02-brd-and-trd.md`](./02-brd-and-trd.md) (Phần A) |
| **04** | Đặc tả yêu cầu kỹ thuật (TRD) | [`02-brd-and-trd.md`](./02-brd-and-trd.md) (Phần B) |
| **05** | Kiến trúc tổng thể & Ma trận đánh giá công nghệ (10 tiêu chí) | [`03-system-architecture-and-tech-stack.md`](./03-system-architecture-and-tech-stack.md) (Mục 1–3) |
| **06** | Sơ đồ luồng dữ liệu (Data Flow Diagrams) | [`03-system-architecture-and-tech-stack.md`](./03-system-architecture-and-tech-stack.md) (Mục 4) |
| **07** | Sơ đồ triển khai hạ tầng (Deployment Topology) | [`03-system-architecture-and-tech-stack.md`](./03-system-architecture-and-tech-stack.md) (Mục 5) |
| **08** | Sơ đồ thực thể liên kết (ERD) | [`04-database-erd-and-schema.md`](./04-database-erd-and-schema.md) (Mục 1–2) |
| **09** | Thiết kế Database Schema & Chiến lược phân tầng dữ liệu | [`04-database-erd-and-schema.md`](./04-database-erd-and-schema.md) (Mục 3–5) |
| **10** | Đặc tả REST API (Control Plane & Guest Entry) | [`05-api-and-realtime-protocol-spec.md`](./05-api-and-realtime-protocol-spec.md) (Phần A) |
| **11** | Đặc tả Giao thức Realtime Nhị phân (Wire Protocol) | [`05-api-and-realtime-protocol-spec.md`](./05-api-and-realtime-protocol-spec.md) (Phần B) |
| **12** | Thiết kế hệ thống phân vùng không gian, Vật lý & Va chạm | [`06-spatial-voice-livestream-timeline-design.md`](./06-spatial-voice-livestream-timeline-design.md) (Phần 1) |
| **13** | Thiết kế hệ thống Voice Chat, Text Chat & Spatial Audio | [`06-spatial-voice-livestream-timeline-design.md`](./06-spatial-voice-livestream-timeline-design.md) (Phần 2) |
| **14** | Thiết kế hệ thống Livestream từ điện thoại chủ thiệp | [`06-spatial-voice-livestream-timeline-design.md`](./06-spatial-voice-livestream-timeline-design.md) (Phần 3) |
| **15** | Thiết kế Wedding Timeline Engine & Smart NPC AI | [`06-spatial-voice-livestream-timeline-design.md`](./06-spatial-voice-livestream-timeline-design.md) (Phần 4) |
| **16** | Thiết kế Thanh toán & Hàng đợi MC trực tiếp | [`06-spatial-voice-livestream-timeline-design.md`](./06-spatial-voice-livestream-timeline-design.md) (Phần 5) |
| **17** | Kế hoạch Bảo mật & Chống gian lận | [`07-security-performance-and-testing-plan.md`](./07-security-performance-and-testing-plan.md) (Phần 1) |
| **18** | Kế hoạch Kiểm thử toàn diện & Tải 10 → 1.000.000 | [`07-security-performance-and-testing-plan.md`](./07-security-performance-and-testing-plan.md) (Phần 3) |
| **19** | Kế hoạch Tối ưu hiệu năng 3D, Mạng & 5 mức Đồ họa động | [`07-security-performance-and-testing-plan.md`](./07-security-performance-and-testing-plan.md) (Phần 2) |
| **20** | Ước tính tài nguyên hạ tầng (100 → 1.000.000 CCU) | [`08-infrastructure-cost-and-risk-analysis.md`](./08-infrastructure-cost-and-risk-analysis.md) (Phần 1) |
| **21** | Ước tính chi phí vận hành & Kinh tế đơn vị (Unit Economics) | [`08-infrastructure-cost-and-risk-analysis.md`](./08-infrastructure-cost-and-risk-analysis.md) (Phần 2) |
| **22** | Danh sách rủi ro & Phương án giảm thiểu | [`08-infrastructure-cost-and-risk-analysis.md`](./08-infrastructure-cost-and-risk-analysis.md) (Phần 3) |
| **23** | Roadmap triển khai 9 Giai đoạn | [`09-roadmap-tasks-acceptance-and-innovations.md`](./09-roadmap-tasks-acceptance-and-innovations.md) (Phần 1) |
| **24** | Danh sách Task kỹ thuật chi tiết theo từng Giai đoạn | [`09-roadmap-tasks-acceptance-and-innovations.md`](./09-roadmap-tasks-acceptance-and-innovations.md) (Phần 2) |
| **25** | Tiêu chí nghiệm thu (Definition of Done) cho từng Giai đoạn | [`09-roadmap-tasks-acceptance-and-innovations.md`](./09-roadmap-tasks-acceptance-and-innovations.md) (Phần 3) |
| **Bonus** | Đề xuất tính năng mới tạo khác biệt & tăng doanh thu | [`09-roadmap-tasks-acceptance-and-innovations.md`](./09-roadmap-tasks-acceptance-and-innovations.md) (Phần 4) |

---

## 3. Tóm tắt Phát hiện Quan trọng Nhất từ Kiểm toán (Executive Findings)

1. **Nền tảng Laravel hiện tại rất vững để làm Control Plane `[VERIFIED]`**:
   - Đang chạy **Laravel 13.35.0** trên **PHP 8.5.10**, gồm **146 bảng MySQL**, **139 Model**, **248 Service**.
   - Đã có sẵn các khối nghiệp vụ giá trị cao có thể tái sử dụng trực tiếp: `PlanAccessService` (phân tầng `free`/`premium`/`plus`/`pro`), `SepayGatewayService` + `OrderSettlementService` (webhook xác thực + idempotency + `lockForUpdate`), `WeddingTable` + `SeatingPlannerController` + `GuestTableFinderService`, `Guest` (`guest_token` 32 ký tự + `revoked_tokens`), `WeddingMusicService`, `CloudflareR2StorageService`.
   - **Khoảng trống lớn `[VERIFIED]`**: Chưa có bất kỳ hạ tầng realtime nào (`laravel/reverb`, `predis`, `phpredis`, `laravel/horizon`, `laravel/sanctum`, `routes/api.php`, `config/broadcasting.php`, WebSocket, Redis đều vắng mặt; cache/session đang là `file`, queue là `database` cron mỗi phút). Chưa có **0 dòng code Laravel nào** kết nối với `public/assets/virtual-venues/`.
2. **Không gian Blender `royal-crimson-marquee` rất đẹp về mỹ thuật nhưng đang có điểm nghẽn GPU/File nghiêm trọng `[VERIFIED]`**:
   - Đã kiểm tra trực tiếp cả tệp `.blend` (Blender 5.2.3 CLI: `1,001` đối tượng, hệ mét `1.0m`, 16 bàn × 10 ghế = 160 ghế, 2 màn hình LED 16:9 sẵn sàng, 17 nguồn sáng) và tệp nhị phân `.glb`.
   - **Phát hiện nghiêm trọng**: Tệp `.glb` thực tế nặng **`22.44 MB`** (`23,525,236 B`) — không phải `17.74 MB` như tài liệu cũ. Trong đó **~14.9 MB (~66%)** là do **28 NPC ReadyPlayerMe (Wolf3D, 67 xương/NPC)** bị nhân bản geometry riêng lẻ và nhúng cứng vào file venue tĩnh!
   - **Phát hiện nghiêm trọng về GPU**: Số tam giác thực tế vẽ mỗi pass là **`1,480,399` tam giác / `2,281` draw calls** (**~6,700 draw calls/frame** khi tính cả Shadow Pass + Planar Mirror Pass + Main Pass!). Bộ đếm nội bộ của viewer đang báo thiếu cả instanced tris lẫn shadow draws, và kết quả `86–100 FPS Mobile Lite` trước đây chạy trên **GPU rời RTX 4060 desktop qua D3D11**, chưa đo trên điện thoại thật.
   - **Tài nguyên sẵn có bị bỏ phí**: Trong `Blender/characters/rpm/` đã có sẵn 8 file mocap GLB (`anim_f/m_idle/walk/talk1/talk2.glb`) và 11 avatar GLB (gồm morph targets khuôn mặt), nhưng scene hiện chỉ dùng 3 avatar và 9 keyframe thủ công; 2 file `anim_sitting*.fbx` là file stub Git-LFS hỏng (`132 bytes`).
3. **Kiến trúc mở rộng 10 → 1.000.000 người đồng thời `[TARGET]`**:
   - Không dùng Laravel/PHP hay MySQL cho vòng lặp vật lý/tọa độ 20–60Hz.
   - Áp dụng **Kiến trúc Hybrid Tách Mặt phẳng**:
     - **Control Plane (Laravel 13 + MySQL 8 + R2):** Tài khoản, gói PRO, dữ liệu thiệp/khách/bàn tiệc, mã mời, thanh toán SePay, lịch trình lưu trữ, Wedding Control Center, Audit Logs.
     - **Realtime World Plane (Go Game Server + Spatial Grid + Redis Cluster + NATS JetStream):** Authoritative movement, va chạm đơn giản hóa, AOI Interest Management, Seat Locks, Social Consent State Machine, Timeline Engine đồng bộ giữa các Instance (`250–500` người/instance; 1.000.000 CCU = cụm `2.000–4.000` instances theo mô hình `Wedding → Region → Instance → Zone → Cell`).
     - **Media Plane (LiveKit SFU Cluster + TURN + LL-HLS/CDN):** Proximity Voice Chat theo quyền cấp từ server (không nghe lén), Paid MC Stage Audio, Host Mobile Livestream (WHIP → WebRTC cho khu vực tương tác + LL-HLS/CDN cho lượng khán giả cực lớn).

---

## 4. Các Quyết định Quản trị Kiến trúc Cần Chốt Trước Giai đoạn 2

Trước khi viết dòng code đầu tiên của Giai đoạn 2, chủ dự án cần phê duyệt 4 quyết định chiến lược sau (chi tiết phân tích có trong Tài liệu `03` & `08`):

1. **Engine 3D phía Trình duyệt vs Quy tắc `AGENTS.md`**:
   - `AGENTS.md` quy định toàn bộ trang Client dùng HTML/CSS/JS thuần, không CDN. Tuy nhiên dự án đã có tiền lệ hợp lệ là `vite.export.config.js` (đóng gói nội bộ PixiJS + Mediabunny vào `public/assets/client/js/export/` để chạy trên shared hosting không cần Node/CDN).
   - **Đề xuất:** Cho phép đóng gói cục bộ **Three.js (WebGL2 + WebGPU Renderer, KTX2/Meshopt/Draco decoder nội bộ)** qua `vite.metaverse.config.js` **chỉ riêng cho route `/dam-cuoi-online/*`**, giữ nguyên 100% Pure Vanilla JS/CSS cho toàn bộ website thiệp cưới & dashboard. *(Phương án dự phòng: tiếp tục mở rộng `mayhen-webgl-glb-viewer.js` thuần — tốn thêm ~6–8 tuần kỹ sư cho Instancing, KTX2/Meshopt, Animation Blending, IK, PBR IBL, VideoTexture và rủi ro lỗi thiết bị iOS/Android cao hơn nhiều).*
2. **Ngôn ngữ Realtime Game Server**:
   - **Đề xuất chính:** **Go** (1 binary tĩnh, tương thích gốc với hệ sinh thái LiveKit viết bằng Go, ~10–15 KB RAM/kết nối, 50K–100K WS/node, dễ bảo trì cùng team Laravel). *(Tùy chọn nâng cao: **Rust** cho Zone Simulation mật độ cực cao nếu có kỹ sư Rust chuyên trách).*
3. **Vị trí Bàn Tiệc Chính thức vs Phân khu Mở rộng (Overflow)**:
   - Không gian `royal-crimson-marquee` có đúng **16 bàn × 10 ghế = 160 chỗ ngồi vật lý**.
   - **Đề xuất:** Instance #0 (Main Hall) gắn trực tiếp với `wedding_tables` chính thức & khách VIP/có mã ghế; khi vượt ngưỡng (ví dụ > 250–400 người/instance), khách mới vào Instance mở rộng (Overflow Hall) có cùng Livestream, MC, Timeline và ghế xem tự do — **tuyệt đối không nhân bản ghế VIP của khách chính thức**.
4. **Cơ sở hạ tầng Triển khai Tối thiểu cho Giai đoạn 2–4**:
   - Chuyển `CACHE_STORE` và `SESSION_DRIVER` từ `file` sang **Redis**, bật **Supervisor** cho queue worker, và bố trí 1 VPS Linux (Docker/Kubernetes) chạy Go Realtime Server + LiveKit SFU + COTURN bên cạnh máy chủ Laravel hiện tại.
