# 08. ƯỚC TÍNH TÀI NGUYÊN HẠ TẦNG, CHI PHÍ VẬN HÀNH & QUẢN TRỊ RỦI RO (DELIVERABLES #20, #21 & #22)

> **Lưu ý minh bạch kỹ thuật:** Toàn bộ bảng ước tính dưới đây dựa trên các tham số thiết kế (`[ASSUMPTION]` / `[TARGET]`) theo kinh nghiệm vận hành cụm Go WebSocket, LiveKit SFU và Cloudflare R2/CDN ở khu vực Đông Nam Á (VN/Singapore). Mọi giới hạn công suất node **bắt buộc phải được hiệu chuẩn lại bằng bài đo tải thực tế (`[BENCHMARK-REQUIRED]`) ở Giai đoạn 4 & 8** trước khi ký cam kết SLA quy mô lớn.

---

## PHẦN 1 — ƯỚC TÍNH TÀI NGUYÊN HẠ TẦNG THEO QUY MÔ (DELIVERABLE #20)

### 1.1. Giả định Tải Thực tế (`Mix D — Realistic Gala Mix` `[ASSUMPTION]`)
- **Mật độ mỗi Instance:** `250 – 400` người chơi hoạt động (tính trung bình an toàn **`300` CCU/Instance**).
- **Băng thông Realtime (Protobuf 20Hz Near / 5Hz Mid):** `~95 kbps` tải xuống + `~12 kbps` tải lên = **`~107 kbps/người`** (`~48 MB/giờ`).
- **Tỷ lệ mở Proximity Voice đồng thời:** `15%` tổng CCU tham gia nhóm voice 2–4 người (Opus `32 kbps` trung bình có DTX ~`18 kbps` thực tế → ~`55 kbps` egress SFU/người bật voice).
- **Tỷ lệ xem Livestream giờ cao điểm:**
  - Tối đa **`3.000`** khách ở Main Instances xem WebRTC độ trễ thấp (`720p @ 1.2 Mbps` từ LiveKit SFU).
  - Toàn bộ khán giả còn lại (**`> 3.000`**) tự động xem qua **LL-HLS trên CDN** (`720p/480p` trung bình `1.0 Mbps` = `450 MB/giờ/người`).
- **Tài nguyên 3D tải lần đầu (từ Cloudflare R2/CDN):** `~4.5 MB` (Core Venue + Avatars + KTX2), lưu cache trình duyệt cho các lần vào sau.

### 1.2. Bảng Công suất Hạ tầng 6 Cấp độ (`100 → 1.000.000` CCU)

| Hạng mục hạ tầng | **100 CCU** (MVP / 1 đám cưới nhỏ) | **1.000 CCU** (3–5 đám cưới cùng lúc) | **10.000 CCU** (Sự kiện lớn / cuối tuần cao điểm) | **100.000 CCU** (Đám cưới KOL / 300 đám cưới) | **1.000.000 CCU** (Toàn nền tảng siêu tải đa vùng) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Số Instance 3D** | `1` Instance | `4` Instances | `34` Instances | `335` Instances | **`3.350` Instances** (đa vùng) |
| **Laravel Control Plane** | 1 node hiện có (`4 vCPU / 8 GB`) | 2 nodes (`4 vCPU / 8 GB`) | 4 nodes (`8 vCPU / 16 GB`) | 12 nodes (`8 vCPU / 16 GB`) + Octane | 40–60 nodes (`16 vCPU / 32 GB`) + Edge Cache |
| **MySQL 8** | 1 Primary hiện có | 1 Primary (`4 vCPU / 16 GB`) | 1 Primary + 1 Replica (`8 vCPU / 32 GB`) | 1 Primary + 3 Replicas (`16 vCPU / 64 GB`) | 1 Primary + 8 Replicas + Sharding/ProxySQL (`32 vCPU / 128 GB`) |
| **Redis Cluster** | 1 node (`2 vCPU / 4 GB`) | 1 Primary + 1 Replica (`4 GB`) | 3 Masters + 3 Replicas (`8 GB/node`) | 6 Masters + 6 Replicas (`16 GB/node`) | 12 Masters + 12 Replicas (`32 GB/node`) |
| **NATS JetStream** | Chạy chung Go VPS | 3 nodes nhẹ (`2 vCPU / 4 GB`) | 3 nodes (`4 vCPU / 8 GB`) | 5 nodes (`8 vCPU / 16 GB`) | 7–9 nodes đa vùng (`16 vCPU / 32 GB`) |
| **Go WS Gateway Pool** | Gộp chung 1 node (`4 vCPU / 8 GB`) | 2 nodes (`4 vCPU / 8 GB`) | 2 nodes (`8 vCPU / 16 GB`) | 4 nodes (`16 vCPU / 32 GB`, ~25K/node) | 25–30 nodes (`16 vCPU / 32 GB`, ~40K/node) |
| **Go Zone/Instance Pool** | Gộp chung | 2 nodes (`4 vCPU / 8 GB`) | 4 nodes (`8 vCPU / 16 GB`) | 25 nodes (`16 vCPU / 32 GB`, ~14 inst/node) | 220–250 nodes (`16 vCPU / 32 GB`, ~15 inst/node) |
| **LiveKit SFU + COTURN** | 1 node (`4 vCPU / 8 GB`) | 1 node (`8 vCPU / 16 GB`) | 3 SFU + 1 TURN (`16 vCPU / 32 GB`) | 8 SFU + 4 TURN (`16 vCPU / 32 GB`, 10 Gbps NIC) | 50–70 SFU + 20 TURN đa vùng (`16 vCPU`, 10–25 Gbps NIC) |
| **Egress Transcoder (LL-HLS)** | 1 worker (`4 vCPU`) | 1–2 workers | 2–4 workers | 10–20 workers (chỉ theo số livestream đang chạy!) | 50–100 workers (tỷ lệ theo **số đám cưới livestream**, không theo số người xem!) |
| **Băng thông Realtime WS** | `~11 Mbps` | `~107 Mbps` | `~1.07 Gbps` | `~10.7 Gbps` | `~107 Gbps` |
| **Băng thông Livestream CDN (LL-HLS)** | `~0.1 Gbps` | `~0.8 Gbps` | `~7 Gbps` | `~97 Gbps` | **`~995 Gbps` (~1 Tbps qua Edge CDN!)** |

> **Phát hiện Kiến trúc Sống còn:** Ở quy mô `100.000 – 1.000.000` CCU, **>85% tổng băng thông và chi phí không nằm ở Game Server hay Database mà nằm ở băng thông Video Egress + WebRTC TURN!** Do đó kiến trúc **Hybrid (WebRTC cho nhóm nhỏ tương tác + LL-HLS qua CDN miễn phí/rẻ egress cho số đông)** là điều kiện tiên quyết để không phá sản vì hóa đơn cloud.

---

## PHẦN 2 — ƯỚC TÍNH CHI PHÍ VẬN HÀNH & KINH TẾ ĐƠN VỊ (DELIVERABLE #21)

> Tỷ giá quy đổi tham chiếu: `1 USD ≈ 25.500 VND` `[ASSUMPTION]`. Giá tính trên cloud thực tế khu vực châu Á (Viettel/VNPT/FPT Cloud, Hetzner/Vultr Singapore, AWS/GCP Singapore + Cloudflare R2/CDN).

### 2.1. Chi phí Cố định Duy trì Hạ tầng Theo Giai đoạn (Baseline Hàng tháng)

| Giai đoạn Kinh doanh | Hạ tầng thường trực | Chi phí ước tính / Tháng (USD) | Quy đổi VND / Tháng |
| :--- | :--- | ---: | ---: |
| **Mốc 1 — MVP & Pilot (`≤ 500` CCU)** | Laravel VPS hiện có + 1 VPS Realtime/Redis/NATS (`8 vCPU/16 GB`) + 1 VPS LiveKit/TURN (`8 vCPU/16 GB`) + Cloudflare R2 | **`$120 – $180`** | **`3.1 – 4.6 triệu ₫`** |
| **Mốc 2 — Thương mại Tăng trưởng (`1.000 – 5.000` CCU)** | 2 Laravel + Managed MySQL HA + Redis HA + 2 Go Gateway + 2 Go Zone + 2 LiveKit + 1 TURN + Grafana/Prometheus | **`$650 – $1.100`** | **`16.5 – 28 triệu ₫`** |
| **Mốc 3 — Nền tảng Quy mô Lớn (`10.000 – 30.000` CCU cuối tuần)** | Kubernetes Auto-Scaling Cluster (scale xuống ban ngày thứ 2–5, scale lên thứ 6–CN) + Cloudflare CDN | **`$2.800 – $5.500`** | **`71 – 140 triệu ₫`** |

### 2.2. Chi phí Biến đổi Theo Sự kiện Đỉnh (Event Burst — Chỉ Trả Khi Có Đám Cưới Lớn!)

Nhờ Auto-Scaling theo sự kiện 72 giờ (giờ cao điểm lễ cưới thật sự chỉ kéo dài **~3–4 giờ** trong 72h), chi phí thực tế cho 1 sự kiện đơn lẻ rất thấp ở quy mô bình thường:

| Quy mô 1 Sự kiện (Đỉnh 3 giờ lễ chính) | Compute Auto-Scale (3–72h) | Băng thông WS + Voice SFU | Băng thông Livestream (CDN LL-HLS) | **Tổng chi phí biến đổi / Sự kiện** |
| :--- | ---: | ---: | ---: | ---: |
| **Đám cưới Tiêu chuẩn (`200` khách)** | `~$1.5` | `~$1.0` | `~$2.5` (300 GB) | **`~$5` (~`128.000 ₫`)** |
| **Đám cưới Lớn (`1.000` khách)** | `~$6` | `~$5` | `~$12` (1.35 TB) | **`~$23` (~`586.000 ₫`)** |
| **Đám cưới KOL (`10.000` khách)** | `~$45` | `~$35` | `~$120` (13.5 TB CDN) | **`~$200` (~`5.1 triệu ₫`)** |
| **Siêu Sự kiện (`100.000` khách)** | `~$420` | `~$280` | `~$1.200` (135 TB CDN) | **`~$1.900` (~`48.5 triệu ₫`)** |
| **Cực đại (`1.000.000` khách, 2h live)** | `~$3.800` | `~$2.200` | `~$8.000 – $12.000` (CDN commit pricing) | **`~$14.000 – $18.000`** *(Bắt buộc bán gói Enterprise / Tài trợ thương hiệu!)* |

### 2.3. Phân tích Kinh tế Đơn vị (Unit Economics Bảo vệ Biên lợi nhuận)
- Với đám cưới phổ thông (`100–300` khách online), chi phí biến đổi chỉ **`~80.000 – 150.000 ₫/sự kiện`** — hoàn toàn có lãi khỏe trong giá gói **PRO** (hoặc gói phụ trợ **Metaverse Add-on** nếu mở Livestream 1080p) + chia sẻ doanh thu dịch vụ **Thuê MC trực tiếp** & **Quà cưới hiệu ứng 3D**!
- **Ràng buộc chống lỗ băng thông bắt buộc:** Gói PRO tiêu chuẩn nên gắn hạn mức công bằng (VD: mặc định miễn phí tới `500` khách online đồng thời & `3` giờ livestream; khi vượt ngưỡng KOL/Event `> 1.000` khách, chủ thiệp nâng cấp gói Capacity Pack hoặc bật tự động chuyển khán giả dư sang LL-HLS 480p).

---

## PHẦN 3 — DANH SÁCH RỦI RO & PHƯƠNG ÁN XỬ LÝ (DELIVERABLE #22)

| ID | Rủi ro | Mức độ | Xác suất | Phương án giảm thiểu & Dự phòng |
| :---: | :--- | :---: | :---: | :--- |
| **R-01** | **Xung đột quy tắc `AGENTS.md` (Pure JS vs Three.js 3D Engine)** | Cao | Cao | Xin phê duyệt chính thức ngoại lệ phạm vi hẹp: chỉ `/dam-cuoi-online/*` dùng Three.js đóng gói cục bộ qua `vite.metaverse.config.js` (0 CDN, tương tự ngoại lệ `pixi.js` hiện có); 100% các trang khác giữ Pure Vanilla JS/CSS. |
| **R-02** | **Crash / Trắng màn hình trên iOS Safari do tràn VRAM WebGL** | Rất cao | Cao | Bắt buộc tách 28 NPC khỏi venue GLB, nén KTX2/ASTC, giới hạn texture `≤ 1024px` trên mobile, `maxVisibleAvatars ≤ 12–25`, lắng nghe `webglcontextlost`, và cung cấp nút chuyển ngay sang **Ultra Low / 2D Viewer** không cần WebGL. |
| **R-03** | **Tệp GLB `22.44 MB` gây bỏ trang > 60% trên 4G** | Rất cao | Rất cao | Thực hiện Pipeline tối ưu Giai đoạn 2 trước khi ra mắt: cắt xuống `< 4.0 MB` Core GLB + Progressive Loading + Cache Immutable trên Cloudflare CDN. |
| **R-04** | **iOS Safari dừng camera khi chủ thiệp khóa màn hình hoặc có cuộc gọi lúc Livestream** | Cao | Cao | Bật WakeLock API, hướng dẫn bật chế độ Không làm phiền khi phát sóng, cửa sổ chờ reconnect `30s` trên màn LED, tự hồi phục WHIP stream khi quay lại tab. |
| **R-05** | **Khách mời mạng 4G/công ty bị chặn UDP khiến WebRTC Voice/Live không kết nối** | Cao | Trung bình | Triển khai cụm **COTURN hỗ trợ TCP/TLS trên cổng 443** (đi qua mọi firewall) + tự fallback Livestream từ WebRTC sang LL-HLS HTTPS. |
| **R-06** | **Nổ chi phí băng thông TURN/SFU nếu 1 đám cưới bất ngờ viral 100K người** | Rất cao | Trung bình | Giới hạn cứng WebRTC video viewer ở `3.000` người đầu tiên; 100% khách sau tự động chuyển LL-HLS CDN; áp dụng trần bitrate & cảnh báo ngân sách tự động (Budget Circuit Breaker). |
| **R-07** | **Hoàn tiền đơn PRO nhưng user vẫn tạo được Metaverse (bug `OrderRefundService` đã phát hiện)** | Cao | Đã xác minh | Vá ngay `OrderRefundService::downgradeOrderServices()` trong Giai đoạn 3 để đồng bộ lại `users.current_plan_slug` ngay khi hoàn tiền. |
| **R-08** | **File animation ngồi bị hỏng (`anim_sitting*.fbx` = 132B Git-LFS stub) & đạo cụ NPC không gắn xương tay** | Trung bình | Đã xác minh | Tải lại file mocap sạch (Mixamo/RPM chuẩn 67 xương) sang GLB và sửa `human_character_builder.py` gắn đạo cụ bằng `Bone Constraint` / `Child Of` vào `RightHand`/`LeftHand` ở Giai đoạn 2. |
| **R-09** | **Quấy rối giọng nói / Phát ngôn phản cảm khi khách thuê quyền MC trực tiếp** | Cao | Trung bình | Nút **Tắt Mic Khẩn Cấp `< 200ms`** luôn ghim trên thanh công cụ Chủ thiệp, xác thực số điện thoại/mã mời trước khi mua gói MC, lưu log kiểm toán (`metaverse_audit_logs`), cho phép Chủ thiệp bật chế độ "Duyệt trước khi lên sóng". |
| **R-10** | **Tranh chấp ghế ngồi hoặc ùn tắc chặn cổng Rồng Phượng** | Trung bình | Cao | Khóa ghế nguyên tử bằng Redis `SET NX` + tắt va chạm cứng giữa người chơi tại nút cổ chai (soft separation steering). |
| **R-11** | **Thundering Herd (10.000 khách bấm vào cùng 1 phút lúc 11:00 lễ cưới)** | Cao | Trung bình | Hàng đợi vào sảnh mượt (Admission Token Bucket), cache `/lobby` trên Cloudflare Edge 5s, phân bổ Instance bằng Redis ZSet `< 1ms`, giảm ghi MySQL trong lúc `/join` (batch/async write). |
| **R-12** | **Server Go restart đột ngột giữa lễ cưới** | Cao | Thấp | Active-Standby Coordinator với Redis Lease, Connection Draining `30s`, Timeline Engine tái tạo tất định từ đồng hồ server + MySQL (0 mất trạng thái lịch trình). |
| **R-13** | **Khách hoàn thành thanh toán SePay nhưng webhook trễ/lỗi mạng** | Cao | Thấp | Kế thừa sẵn cơ chế đối soát chủ động `SepayGatewayService::reconcileOrderWithSepay()` + nút "Kiểm tra thanh toán" (cooldown 10s) + cron đối soát 5 phút. |
| **R-14** | **Rò rỉ dữ liệu cá nhân / Nghe lén Voice Chat (Luật 91/2025/QH15)** | Rất cao | Thấp | Cách ly track tuyệt đối trên LiveKit SFU (không lọc ở client), không ghi âm mặc định, không gửi SĐT/email qua WS, hỗ trợ xóa dữ liệu cá nhân. |
| **R-15** | **Ảnh hưởng ngược tới hệ thống thiệp cưới 2D hiện đang chạy kinh doanh** | Rất cao | Thấp | Tách toàn bộ bảng mới tiền tố `metaverse_*`, tách hẳn Go/LiveKit sang máy chủ độc lập, chạy đầy đủ regression test Pest cho toàn bộ luồng thiệp cưới sau mỗi giai đoạn. |
