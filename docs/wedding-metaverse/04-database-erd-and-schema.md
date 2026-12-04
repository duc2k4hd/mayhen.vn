# 04. SƠ ĐỒ ERD, DATABASE SCHEMA & PHÂN TẦNG DỮ LIỆU (DELIVERABLES #8 & #9)

---

## 1. Nguyên tắc Thiết kế Dữ liệu Không Phá hủy (Zero-Breakage Strategy)

1. **Tái sử dụng 100% bảng gốc đang chạy production `[VERIFIED]`**: `users`, `weddings`, `invitations`, `guests`, `wedding_tables`, `wedding_events`, `wedding_wishes`, `orders`, `plans`. **Tuyệt đối không xóa/đổi kiểu cột hay tạo migration phá hủy dữ liệu hiện có.**
2. **Không tạo hệ thống bàn tiệc hay khách mời song song**: Mọi thông tin 3D của bàn tiệc và ghế ngồi được gắn bằng **bảng ánh xạ mở rộng** (`metaverse_table_mappings` → `wedding_tables.id`, `metaverse_seats` → `guests.id`), nhờ đó khi chủ thiệp sửa tên bàn hoặc xếp lại khách ở `/tai-khoan/thiep/{id}/so-do-ban-tiec`, Metaverse tự đồng bộ tức thì!
3. **Phân tầng lưu trữ nghiêm ngặt (Hot / Warm / Cold)**:
   - **NEVER MySQL:** Tọa độ nhân vật `(x, y, z, yaw, anim)` 20Hz, vector vận tốc, trạng thái mic VAD, luồng audio/video.
   - **In-Memory Go RAM:** Trạng thái chuyển động 20Hz, spatial hash grid, lịch sử input reconciliation, danh sách AOI.
   - **Redis Cluster:** Trạng thái phiên online (Presence), khóa ghế nguyên tử (Seat Lease + grace timer), phiếu bầu đồng thuận Voice/Chat, JTI token thu hồi, phân bổ Instance, bộ đếm online.
   - **MySQL 8:** Cấu hình sự kiện 72h, ánh xạ bàn/ghế, mã tham gia, hồ sơ người tham dự, lịch trình tùy chỉnh, đơn hàng & hàng đợi MC trả phí, phiên livestream, quà tặng, lời chúc, nhật ký kiểm toán (`metaverse_audit_logs`).
   - **Cloudflare R2 + CDN:** File GLB/KTX2 venue & avatar, ảnh photobooth chụp trong 3D, phân đoạn LL-HLS.

---

## 2. Sơ đồ Thực thể Liên kết (ERD — Deliverable #8)

```mermaid
erDiagram
    users ||--o{ weddings : "owns"
    weddings ||--o{ invitations : "has"
    weddings ||--o{ wedding_tables : "has"
    weddings ||--o{ guests : "invites"
    wedding_tables ||--o{ guests : "seats_table_level"
    users ||--o{ orders : "pays"

    metaverse_venues ||--o{ metaverse_events : "hosts"
    invitations ||--o| metaverse_events : "activates_1_to_1"
    weddings ||--o{ metaverse_events : "belongs_to"

    metaverse_events ||--o{ metaverse_access_codes : "issues"
    guests ||--o{ metaverse_access_codes : "personal_code"

    metaverse_events ||--o{ metaverse_participants : "joins"
    guests ||--o{ metaverse_participants : "binds_guest"
    users ||--o{ metaverse_participants : "optional_account"

    metaverse_events ||--o{ metaverse_table_mappings : "maps_3d"
    wedding_tables ||--o{ metaverse_table_mappings : "linked_table"
    metaverse_table_mappings ||--o{ metaverse_seats : "contains_chairs"
    guests ||--o| metaverse_seats : "assigned_chair"
    metaverse_participants ||--o| metaverse_seats : "currently_seated"

    metaverse_events ||--o{ metaverse_timeline_items : "schedules"
    metaverse_events ||--o{ metaverse_livestreams : "broadcasts"
    metaverse_events ||--o{ metaverse_mc_packages : "offers"
    metaverse_mc_packages ||--o{ metaverse_mc_bookings : "booked_as"
    metaverse_participants ||--o{ metaverse_mc_bookings : "books"
    orders ||--o| metaverse_mc_bookings : "paid_via_sepay"

    metaverse_events ||--o{ metaverse_gifts : "receives"
    metaverse_events ||--o{ metaverse_photobooth_shots : "captures"
    metaverse_events ||--o{ metaverse_audit_logs : "audits"
```

---

## 3. Đặc tả Chi tiết Database Schema — MySQL 8 / Laravel 13 (Deliverable #9)

> Tuân thủ `mayhen-database` (`Schema::defaultStringLength(191)`, index đầy đủ cho FK & cột tra cứu, chỉ dùng `softDeletes()` nơi cần kiểm toán nghiệp vụ).

### 3.1. `metaverse_venues` — Danh mục Không gian 3D (Sẵn sàng nhiều không gian)
| Cột | Kiểu dữ liệu | Ràng buộc / Index | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Định danh không gian 3D |
| `slug` | `varchar(100)` | `UNIQUE` | VD: `royal-crimson-marquee-v1` |
| `name` | `varchar(160)` | NOT NULL | Tên hiển thị (VD: Cung Điện Rạp Đỏ Hoàng Gia) |
| `version` | `varchar(20)` | default `'1.0.0'` | Phiên bản gói tài nguyên 3D |
| `asset_manifest_json` | `json` | NOT NULL | URL các file GLB (core/exterior/LOD), KTX2, collider JSON, navmesh |
| `slot_blueprint_json` | `json` | NOT NULL | Tọa độ chuẩn 16 bàn (`Banquet_Table_01..16`), 160 ghế, vị trí LED, sân khấu, spawn |
| `default_schedule_json` | `json` | NOT NULL | Mẫu lịch trình mặc định ngày `D-1` và `D0` |
| `max_official_tables` | `smallint unsigned` | default `16` | Số bàn tối đa trong Main Instance |
| `max_instance_capacity` | `smallint unsigned` | default `300` | Ngưỡng khách khuyến nghị mỗi Instance |
| `is_active` | `boolean` | default `true`, IDX | Mở cho người dùng PRO chọn |
| `timestamps` | `timestamp` | — | `created_at`, `updated_at` |

### 3.2. `metaverse_events` — Sự kiện Đám cưới Online (1:1 theo Thiệp cưới)
| Cột | Kiểu dữ liệu | Ràng buộc / Index | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | Định danh sự kiện |
| `uuid` | `char(36)` | `UNIQUE` | Định danh công khai cho Realtime Plane & LiveKit |
| `invitation_id` | `bigint unsigned` | FK `invitations.id` CASCADE, `UNIQUE` *(active)* | Bảo đảm mặc định 1 thiệp = 1 sự kiện Metaverse, chống tạo trùng |
| `wedding_id` | `bigint unsigned` | FK `weddings.id` CASCADE, IDX | Liên kết trực tiếp hồ sơ đám cưới gốc |
| `owner_user_id` | `bigint unsigned` | FK `users.id` CASCADE, IDX | Chủ thiệp sở hữu gói PRO |
| `venue_id` | `bigint unsigned` | FK `metaverse_venues.id` | Không gian 3D được chọn |
| `slug` | `varchar(150)` | `UNIQUE` | Đường dẫn công khai `/dam-cuoi-online/{slug}` |
| `status` | `varchar(20)` | IDX (`draft\|scheduled\|active\|ending\|expired\|archived\|cancelled`) | 7 trạng thái vòng đời chuẩn BR-07 |
| `timezone` | `varchar(64)` | default `'Asia/Ho_Chi_Minh'` | Múi giờ chuẩn sự kiện |
| `wedding_date` | `date` | NOT NULL, IDX | Ngày tổ chức hôn lễ `D` |
| `opens_at` | `timestamp` | NOT NULL, IDX | Mặc định `05:00` ngày `D-1` (giờ server UTC lưu DB) |
| `closes_at` | `timestamp` | NOT NULL, IDX | Mặc định `opens_at + 72h` (`05:00` ngày `D+2`), cấu hình được |
| `ending_starts_at` | `timestamp` | NOT NULL | Mặc định `closes_at - 60 phút` |
| `activated_at` | `timestamp` | nullable | Thời điểm thực tế bắt đầu hoạt động (tạo muộn hay đúng giờ) |
| `archived_at` | `timestamp` | nullable | Thời điểm chuyển lưu trữ kỷ niệm |
| `hydrated_snapshot_json` | `json` | NOT NULL | Bản sao dữ liệu hút từ thiệp gốc (tên, ảnh, nhạc, lời chúc, địa điểm...) |
| `custom_overrides_json` | `json` | nullable | Chỉ chứa các trường chủ thiệp đã chỉnh sửa riêng cho 3D |
| `customized_fields_json` | `json` | nullable | Mảng tên trường đã tùy chỉnh để **không ghi đè** khi đồng bộ lại từ thiệp gốc |
| `settings_json` | `json` | NOT NULL | Cấu hình: `allow_public_code`, `enable_paid_mc`, `voice_radius_m`, `seat_grace_sec`, `max_instances`, `video_url`, `weather_fx` |
| `active_livestream_id` | `bigint unsigned` | nullable | Khóa trỏ tới phiên livestream đang phát (nếu có) |
| `last_synced_from_invitation_at` | `timestamp` | nullable | Lần đồng bộ gần nhất từ thiệp gốc |
| `deleted_at`, `timestamps` | `timestamp` | SoftDeletes | Lưu vết kiểm toán |

### 3.3. `metaverse_access_codes` — Hệ thống 9 Loại Mã tham gia
| Cột | Kiểu dữ liệu | Ràng buộc / Index | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | — |
| `metaverse_event_id` | `bigint unsigned` | FK `metaverse_events.id` CASCADE, IDX | Sự kiện sở hữu |
| `code_type` | `varchar(24)` | IDX | `vip`, `standard`, `bride_family`, `groom_family`, `staff`, `mc`, `admin`, `public`, `personal_guest` |
| `code_hash` | `char(64)` | `UNIQUE(metaverse_event_id, code_hash)` | SHA-256 + pepper của mã mời (không lưu plain secret cho mã quyền cao) |
| `code_preview` | `varchar(24)` | nullable | Tiền tố hiển thị trong Control Center (VD: `VIP-88**`) |
| `guest_id` | `bigint unsigned` | nullable, FK `guests.id` NULL ON DELETE | Gắn chặt cho mã `personal_guest` (tận dụng `guest_token`) |
| `label` | `varchar(120)` | nullable | Mô tả (VD: "Họ hàng Nhà Gái", "Nhóm Bạn Đại Học") |
| `role_granted` | `varchar(24)` | default `'guest'` | Quyền cấp bởi server: `guest\|vip\|family_bride\|family_groom\|staff\|mc\|cohost\|host` |
| `max_uses` | `int unsigned` | nullable | `null` = không giới hạn (nhưng vẫn chịu rate limit); `personal_guest` = theo `max_attendees` |
| `used_count` | `int unsigned` | default `0` | Số lượt đã kích hoạt |
| `expires_at` | `timestamp` | nullable | Hạn sử dụng riêng nếu có |
| `revoked_at` | `timestamp` | nullable, IDX | Thu hồi mã tức thì |
| `created_by` | `bigint unsigned` | nullable, FK `users.id` | Người tạo |
| `timestamps` | `timestamp` | — | — |

### 3.4. `metaverse_participants` — Danh tính Người tham dự & Khôi phục Phiên
| Cột | Kiểu dữ liệu | Ràng buộc / Index | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK | — |
| `participant_uuid` | `char(36)` | `UNIQUE` | Định danh duy nhất trong Game Server & LiveKit |
| `metaverse_event_id` | `bigint unsigned` | FK `metaverse_events.id` CASCADE, IDX | — |
| `guest_id` | `bigint unsigned` | nullable, FK `guests.id` NULL ON DELETE, IDX | Liên kết khách mời gốc (nếu vào bằng link/mã cá nhân) |
| `user_id` | `bigint unsigned` | nullable, FK `users.id` NULL ON DELETE | Nếu người dùng đã đăng nhập Mây Hẹn |
| `access_code_id` | `bigint unsigned` | nullable, FK `metaverse_access_codes.id` NULL ON DELETE | Nguồn mã đã dùng để vào |
| `display_name` | `varchar(80)` | NOT NULL | Tên hiển thị trên đầu avatar (**KHÔNG dùng làm khóa định danh**) |
| `role` | `varchar(24)` | IDX | `host\|cohost\|mc\|staff\|vip\|family_bride\|family_groom\|guest` |
| `is_vip` | `boolean` | default `false`, IDX | Cờ VIP xác nhận bởi server |
| `avatar_id` | `varchar(64)` | NOT NULL | Mã preset nhân vật (`vest_01`, `aodai_nu_02`, ...) |
| `avatar_config_json` | `json` | NOT NULL | Tùy chỉnh tóc, mặt, trang phục, màu sắc, phụ kiện |
| `preferred_quality` | `varchar(20)` | default `'auto'` | `auto\|ultra\|high\|medium\|low\|viewer` |
| `refresh_token_hash` | `char(64)` | nullable, IDX | Token khôi phục phiên an toàn khi F5/mất mạng |
| `last_instance_id` | `varchar(64)` | nullable | Instance gần nhất để reconnect về đúng nhóm |
| `last_zone_id` | `varchar(40)` | nullable | Khu vực gần nhất |
| `last_position_json` | `json` | nullable | `{x, y, z, yaw}` lưu định kỳ (chỉ khi rời/ngắt kết nối, **KHÔNG ghi mỗi frame**) |
| `is_muted_by_host` | `boolean` | default `false` | Bị chủ thiệp tắt mic |
| `banned_at` | `timestamp` | nullable, IDX | Bị cấm khỏi đám cưới |
| `ban_reason` | `varchar(255)` | nullable | Lý do cấm |
| `last_seen_at` | `timestamp` | nullable | Thời điểm hoạt động gần nhất |
| `timestamps` | `timestamp` | — | — |

### 3.5. `metaverse_table_mappings` & `metaverse_seats` — Cầu nối 3D cho `wedding_tables`
- **`metaverse_table_mappings`** (liên kết 1-1 `wedding_tables.id` trong phạm vi 1 sự kiện):
  - `id` (PK), `metaverse_event_id` (FK CASCADE), `wedding_table_id` (nullable FK `wedding_tables.id` NULL ON DELETE — `null` chỉ dành cho bàn xem tự do ở khu mở rộng), `venue_slot_key` (`varchar(40)`, VD `Banquet_Table_01..16`), `table_type` (`enum: vip|family|bride|groom|standard|standing_zone|free_zone`), `pos_x`, `pos_y`, `pos_z`, `rotation_y` (`decimal(8,3)`), `zone_id` (`varchar(40)`), `access_rule` (`enum: assigned_only|vip_only|family_only|open`), `is_official` (`boolean`, default `true`), `UNIQUE(metaverse_event_id, venue_slot_key)`.
- **`metaverse_seats`** (từng ghế vật lý xung quanh bàn — giải quyết triệt để khoảng trống thiếu cấp ghế hiện tại):
  - `id` (PK), `metaverse_event_id` (FK CASCADE, IDX), `table_mapping_id` (FK `metaverse_table_mappings.id` CASCADE), `seat_index` (`tinyint unsigned`, `1..10`), `local_offset_x`, `local_offset_z`, `facing_yaw` (`decimal(8,3)`), `assigned_guest_id` (nullable FK `guests.id` NULL ON DELETE), `assigned_guest_slot` (`tinyint unsigned`, default `1` — cho hộ gia đình nhiều người cùng `guest_id`), `is_vip_seat` (`boolean`, default `false`), `UNIQUE(table_mapping_id, seat_index)`.
  - *(Lưu ý hiệu năng)*: Trạng thái **ai đang ngồi tức thời** (`occupant_participant_id` + `grace_expires_at`) được quản lý bằng khóa nguyên tử trong **Redis** (`SET seat:{instance_id}:{seat_id} {participant_uuid} NX EX ...`) để xử lý tranh chấp 100 người bấm cùng 1 ghế trong `< 1 ms`, không khóa bảng MySQL!

### 3.6. `metaverse_timeline_items` — Lịch trình Đám cưới Tùy biến (Wedding Timeline Engine)
- `id` (PK), `metaverse_event_id` (FK CASCADE, IDX), `title` (`varchar(160)`), `activity_type` (`varchar(40)`: `open_doors|staff_prep|table_setup|stage_check|food_service|guest_welcome|photo_session|ceremony_start|couple_entrance|table_cleanup|mc_speech|wishes_exchange|entertainment|gala_dinner|dj_dance|wind_down|closing`), `day_offset` (`tinyint`: `-1`, `0`, `+1`), `starts_at` (`timestamp`, IDX), `ends_at` (`timestamp`), `priority` (`tinyint unsigned`, default `50`), `trigger_condition_json` (`json`, nullable), `npc_script_json` (`json`), `lighting_preset` (`varchar(40)`), `audio_cue_json` (`json`), `animation_cue` (`varchar(64)`), `transition_sec` (`smallint unsigned`, default `8`), `affected_zones_json` (`json`), `interrupt_policy` (`enum: pause_and_resume|yield_to_livestream|never_interrupt|skip_if_missed`, default `'yield_to_livestream'`), `display_order` (`smallint unsigned`), `execution_state` (`enum: pending|running|paused|completed|skipped`, IDX), `last_executed_at` (`timestamp`, nullable), `timestamps`.

### 3.7. `metaverse_mc_packages`, `metaverse_mc_bookings` & `metaverse_livestreams`
- **`metaverse_mc_packages`**: `id`, `metaverse_event_id` (FK), `name` (`varchar(120)`), `duration_seconds` (`int unsigned`, VD `180` / `300`), `price_vnd` (`int unsigned`), `max_slots` (`smallint unsigned`, nullable), `is_active` (`boolean`), `allow_multi_mc` (`boolean`, default `false`), `timestamps`.
- **`metaverse_mc_bookings`**: `id`, `metaverse_event_id` (FK, IDX), `package_id` (FK), `participant_id` (FK `metaverse_participants.id`), `order_code` (`varchar(32)`, `UNIQUE` — định dạng `MC` + 10 ký tự dùng chung `SepayGatewayService`), `provider_transaction_id` (`varchar(64)`, nullable, `UNIQUE` — chống replay thanh toán), `amount_vnd` (`int unsigned`), `payment_status` (`enum: pending|paid|failed|refund_requested|refunded`, IDX), `paid_at` (`timestamp`, nullable, IDX — khóa xếp hàng FIFO), `queue_status` (`enum: awaiting_payment|queued|calling|live|paused_by_livestream|completed|no_show|terminated_by_host|refunded`, IDX), `total_seconds` (`int unsigned`), `remaining_seconds` (`int unsigned`), `started_at`, `paused_at`, `ended_at`, `no_show_deadline_at`, `terminated_reason` (`varchar(255)`), `idempotency_key` (`varchar(64)`, `UNIQUE`), `timestamps`.
- **`metaverse_livestreams`**: `id`, `metaverse_event_id` (FK, IDX), `host_user_id` (FK `users.id`), `livekit_room_name` (`varchar(120)`), `whip_ingress_id` (`varchar(120)`), `hls_egress_id` (`varchar(120)`, nullable), `hls_playlist_url` (`varchar(500)`, nullable), `status` (`enum: initializing|preparing|live|reconnecting|ending|ended|failed`, IDX), `started_at`, `last_heartbeat_at`, `reconnect_deadline_at`, `ended_at`, `peak_viewers` (`int unsigned`, default `0`), `end_reason` (`varchar(80)`), `timestamps`.

### 3.8. `metaverse_gifts`, `metaverse_photobooth_shots` & `metaverse_audit_logs`
- **`metaverse_gifts`**: `id`, `metaverse_event_id` (FK), `sender_participant_id` (FK), `gift_type` (`flower|firework|champagne|lucky_envelope`), `amount_vnd` (`int unsigned`, default `0`), `order_code` (`varchar(32)`, nullable, `UNIQUE`), `payment_channel` (`free|platform_sepay|couple_vietqr_direct`), `message` (`varchar(300)`), `effect_triggered_at` (`timestamp`), `created_at`.
- **`metaverse_photobooth_shots`**: `id`, `metaverse_event_id` (FK), `participant_id` (FK), `image_url` (`varchar(500)`), `frame_theme` (`varchar(40)`), `is_public_album` (`boolean`, default `true`), `created_at`.
- **`metaverse_audit_logs`** (bảng bất biến chỉ INSERT, bổ sung bên cạnh `AuditLogger` JSONL): `id`, `metaverse_event_id` (FK, IDX), `actor_type` (`host|admin|system|participant`), `actor_id` (`bigint unsigned`, nullable), `action` (`varchar(80)`, IDX — VD `event.created`, `mc.emergency_mute`, `guest.banned`, `livestream.started`, `timeline.override`, `mc.refund_approved`), `target_type` (`varchar(50)`), `target_id` (`varchar(64)`), `metadata_json` (`json`), `ip_address` (`varchar(45)`), `created_at` (IDX).

---

## 4. Cấu trúc Khóa Redis (Ephemeral Hot State — Zero SQL Overhead)

| Mẫu khóa Redis | Kiểu | TTL | Mục đích |
| :--- | :--- | :--- | :--- |
| `mv:evt:{event_uuid}:clock` | Hash | `74h` | Trạng thái sự kiện (`status`, `active_timeline_id`, `livestream_state`, `mc_active_booking_id`) |
| `mv:evt:{event_uuid}:instances` | ZSet | `30s` heartbeat | Danh sách `instance_id` kèm điểm = số người online hiện tại (để Coordinator điều phối) |
| `mv:inst:{instance_id}:seat:{seat_id}` | String (JSON) | `120s` (renew mỗi 30s khi đang ngồi) | Khóa nguyên tử `SET NX` chống 2 người ngồi chung 1 ghế; giữ ghế 120s khi mất kết nối |
| `mv:evt:{event_uuid}:consent:{req_id}` | Hash | `25s` | Lưu `group_id`, `channel` (`voice\|text`), `requester_id`, `member_version`, map `{member_id: pending\|approved\|rejected}` |
| `mv:evt:{event_uuid}:group:{group_id}` | Hash + Set | `3600s` | Thành viên nhóm voice/text, `member_version` tăng đơn điệu mỗi khi có người ra/vào |
| `mv:evt:{event_uuid}:ban:{participant_uuid}` | String | `74h` | Kiểm tra cấm tức thì `< 1 ms` trên mọi Gateway & SFU |
| `mv:jti:revoked:{jti}` | String | `900s` (bằng TTL JWT) | Thu hồi tức thì access token cũ khi đăng nhập trùng phiên hoặc bị cấm |
| `mv:rl:{action}:{participant_uuid}` | Counter | `60s` | Chống spam lời mời voice/chat/emote/tìm ghế |

---

## 5. Chiến lược Dữ liệu Lớn & Chính sách Lưu trữ (Retention)
- **Không lưu lịch sử vị trí di chuyển vào DB.**
- **Sau khi sự kiện `EXPIRED`:** Trong vòng 24 giờ, một Queue Job tổng hợp báo cáo (tổng lượt khách, đỉnh CCU, danh sách check-in, lời chúc, ảnh photobooth, doanh thu MC/quà) rồi chuyển sự kiện sang `ARCHIVED` và giải phóng toàn bộ bộ nhớ Redis + LiveKit room.
- **Lưu trữ kỷ niệm:** Giữ ảnh photobooth, lời chúc, sổ ký tên theo thời hạn gói PRO của thiệp (mặc định 12 tháng); hỗ trợ xóa hoàn toàn theo yêu cầu bảo vệ dữ liệu cá nhân (`privacy_erasure_requests` — Luật 91/2025/QH15).
