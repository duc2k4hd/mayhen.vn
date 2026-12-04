# 05. ĐẶC TẢ REST API & GIAO THỨC REALTIME NHỊ PHÂN (DELIVERABLES #10 & #11)

---

## PHẦN A — REST API SPECIFICATION (LARAVEL 13 CONTROL PLANE — DELIVERABLE #10)

> **Quy ước bảo mật chung:**
> - Toàn bộ route quản trị của Chủ thiệp (`/tai-khoan/api/metaverse/*`) dùng session guard `web` + CSRF + `MetaverseEventPolicy` + `PlanAccessService::hasPlanAtLeast($user, 'pro', $invitation)`.
> - Toàn bộ route Khách mời (`/api/metaverse/{slug}/*`) đặt trong `routes/api.php` (bổ sung mới, stateless JSON, không phụ thuộc cookie cho token bearer) hoặc miễn CSRF có chủ đích với JWT Bearer `Authorization: Bearer <token>` + Rate Limiter chuyên biệt.
> - Mọi thao tác tạo sự kiện, đặt MC, thanh toán bắt buộc header `Idempotency-Key` (UUID v4).

### A.1. Host Control Center APIs (Chủ thiệp PRO)

| Method & Endpoint | Chức năng | Request chính | Response & Mã trạng thái |
| :--- | :--- | :--- | :--- |
| `POST /tai-khoan/api/thiep/{invitationId}/metaverse` | Tạo đám cưới online + Auto-hydrate từ thiệp gốc | `Idempotency-Key`, `{venue_slug, custom_opens_at?}` | `201 Created` (`metaverse_event`, `status`, `opens_at`, `closes_at`, `preview_url`). `403` nếu không phải PRO; `409` nếu đã tồn tại sự kiện. |
| `GET /tai-khoan/api/metaverse/{eventId}` | Lấy tổng quan Control Center + thống kê online thực tế (đọc từ Redis) | — | `200 OK` (trạng thái, đồng hồ server UTC, online theo instance/zone, hàng đợi MC, doanh thu). |
| `PATCH /tai-khoan/api/metaverse/{eventId}/settings` | Sửa thông tin riêng cho 3D (tự đánh dấu vào `customized_fields_json`) | `{title?, slogan?, video_url?, music_url?, allow_public_code?, enable_paid_mc?, voice_radius_m?, ...}` | `200 OK` + đẩy lệnh cập nhật sang NATS không cần restart sự kiện. |
| `POST /tai-khoan/api/metaverse/{eventId}/sync-from-invitation` | Đồng bộ lại dữ liệu từ thiệp gốc | `{mode: "safe_merge" \| "force_overwrite", fields?: [...]}` | `200 OK` + trả danh sách `updated_fields` và `skipped_customized_fields`. |
| `GET/POST/PUT/DELETE /tai-khoan/api/metaverse/{eventId}/timeline[/{itemId}]` | CRUD & sắp xếp lịch trình đám cưới | `{title, activity_type, starts_at, ends_at, priority, npc_script_json, lighting_preset, audio_cue_json, interrupt_policy}` | `200/201` + đẩy `TimelineUpdated` qua NATS tới mọi Instance. |
| `GET/POST/PUT /tai-khoan/api/metaverse/{eventId}/tables/mapping` | Ánh xạ `wedding_tables` ↔ 16 slot 3D + phân ghế `metaverse_seats` | `[{wedding_table_id, venue_slot_key, table_type, access_rule, seat_assignments}]` | `200 OK` (xác thực không trùng `venue_slot_key`). |
| `GET/POST/DELETE /tai-khoan/api/metaverse/{eventId}/access-codes[/{codeId}]` | Tạo / Thu hồi 9 loại mã tham gia (và xuất batch mã từ danh sách `guests`) | `{code_type, label, max_uses?, guest_id?, expires_at?}` | `201 Created` (chỉ trả mã gốc **1 lần duy nhất** lúc tạo; lưu `code_hash`). |
| `POST /tai-khoan/api/metaverse/{eventId}/stage-control` | Điều khiển sân khấu nóng (ánh sáng, nhạc, pháo hoa, thông báo toàn sảnh) | `{action: "lighting"\|"music"\|"fx"\|"announcement", payload}` | `202 Accepted` + ghi `metaverse_audit_logs` + phát NATS. |
| `POST /tai-khoan/api/metaverse/{eventId}/livestream/start` | Khởi tạo phiên Livestream từ điện thoại chủ thiệp | `{camera_facing, resolution_hint}` | `200 OK` (`livestream_id`, `whip_url`, `whip_token`, `heartbeat_interval_sec: 10`). |
| `POST /tai-khoan/api/metaverse/{eventId}/livestream/{lsId}/heartbeat` | Gia hạn phiên phát sóng (chống mất mạng đột ngột) | `{bitrate_kbps, fps, rtt_ms}` | `200 OK` (`viewer_count`, `status`). |
| `POST /tai-khoan/api/metaverse/{eventId}/livestream/{lsId}/stop` | Kết thúc Livestream & trả sân khấu mượt về lịch trình | `{reason?}` | `200 OK` + phát `LivestreamEnding` qua NATS. |
| `POST /tai-khoan/api/metaverse/{eventId}/mc/{bookingId}/emergency-mute` | Chủ thiệp tắt mic MC khẩn cấp (< 200ms) | `{reason, refund_eligible: bool}` | `200 OK` + gọi LiveKit `MutePublishedTrack` + ghi Audit Log. |
| `POST /tai-khoan/api/metaverse/{eventId}/moderation` | Tắt mic / Đuổi / Cấm người chơi vi phạm | `{participant_uuid, action: "mute"\|"kick"\|"ban", reason}` | `200 OK` + ghi Redis ban + phát NATS ngắt kết nối WS & LiveKit tức thì + Audit Log. |
| `GET /tai-khoan/api/metaverse/{eventId}/audit-logs` | Xem nhật ký quản trị & doanh thu MC/Quà | `?page=1&action=...` | `200 OK` (phân trang). |

### A.2. Guest Onboarding, Session & Commercial APIs

| Method & Endpoint | Chức năng | Request chính | Response & Mã trạng thái |
| :--- | :--- | :--- | :--- |
| `GET /api/metaverse/{slug}/lobby` | Lấy thông tin sảnh chờ, đồng hồ server (`server_now_utc`), danh sách avatar preset | `?token={guest_token?}` | `200 OK` (`status`, `opens_at`, `closes_at`, `server_now_utc`, `couple_info`, `requires_code`, `prefilled_guest_name?`, `avatar_catalog`). |
| `POST /api/metaverse/{slug}/join` | Xác thực mã mời/link cá nhân, chọn nhân vật, phân bổ Instance & cấp JWT | `{access_code?, guest_token?, display_name, avatar_id, avatar_config, preferred_quality, terms_accepted: true}` | `200 OK` (`access_token` JWT 15p, `refresh_token`, `participant_uuid`, `role`, `is_vip`, `assigned_table?`, `assigned_seat?`, `instance_id`, `ws_url`, `asset_manifest`). `403` nếu sai mã / bị ban / chưa tới giờ mở cửa (trừ Host Preview). |
| `POST /api/metaverse/{slug}/session/refresh` | Làm mới JWT khi hết hạn 15 phút hoặc khôi phục phiên sau mất mạng/F5 | `{refresh_token, last_instance_id?}` | `200 OK` (JWT mới, `jti` mới; thu hồi `jti` cũ trong Redis). |
| `PATCH /api/metaverse/{slug}/me/avatar` | Đổi trang phục / ngoại hình nhân vật | `Bearer JWT`, `{avatar_id, avatar_config}` | `200 OK` + đẩy bản tin `AvatarChanged` vào Zone Server. |
| `GET /api/metaverse/{slug}/my-seat` | Tìm bàn & ghế của tôi (dữ liệu thật từ `wedding_tables` + `metaverse_seats`) | `Bearer JWT` | `200 OK` (`table_name`, `table_type`, `venue_slot_key`, `coords {x,y,z}`, `seat_index`, `table_mates[]`). |
| `POST /api/metaverse/{slug}/mc/checkout` | Đăng ký thuê quyền làm MC trực tiếp (tạo đơn SePay VietQR) | `Bearer JWT`, `Idempotency-Key`, `{package_id, mic_check_passed: true}` | `201 Created` (`booking_id`, `order_code`, `checkout_token`, `amount_vnd`, `vietqr_url`, `expires_at`, `estimated_queue_wait_sec`). |
| `GET /api/metaverse/{slug}/mc/queue` | Xem hàng đợi MC & trạng thái đơn thanh toán của bản thân | `Bearer JWT` | `200 OK` (`current_mc`, `queue[]`, `my_booking?`). *(Lưu ý: Quyền phát sóng chỉ kích hoạt khi webhook `SepayGatewayService` xác nhận `paid` — tuyệt đối không tin phản hồi từ frontend.)* |
| `POST /api/metaverse/{slug}/photobooth/upload` | Lưu ảnh chụp 3D vào album kỷ niệm (upload R2 qua kiểm tra MIME/kích thước) | `Bearer JWT`, `multipart/form-data` (`image` WebP/JPEG ≤ 5MB) | `201 Created` (`shot_id`, `image_url`). |
| `POST /api/metaverse/{slug}/report` | Báo cáo hành vi quấy rối (giọng nói / tin nhắn / chặn đường) | `Bearer JWT`, `{target_participant_uuid, category, detail}` | `201 Created` (ghi báo cáo cho Chủ thiệp & Admin). |

### A.3. Internal Service-to-Service APIs (mTLS / HMAC-SHA256)
- `POST /internal/v1/metaverse/verify-settlement` (Laravel → Coordinator/NATS): đẩy xác nhận thanh toán MC thành công để xếp hàng đợi.
- `POST /internal/v1/livekit/webhook` (LiveKit → Laravel): xử lý `room_started`, `track_published` (kích hoạt màn LED livestream), `participant_left` (kích hoạt cửa sổ reconnect 30s của chủ thiệp), `egress_ended`.

---

## PHẦN B — REALTIME BINARY WIRE PROTOCOL SPECIFICATION (DELIVERABLE #11)

### B.1. Vận chuyển & Khung gói tin (Framing)
- **Transport:** `WSS` (WebSocket Secure over TLS 1.3), subprotocol `mayhen.mv.v1.pb` (Protocol Buffers v3 binary frames).
- **Xác thực bắt tay:** Client gửi `Hello` ngay sau khi mở socket mang JWT ký `Ed25519` (không đặt JWT trong URL query log để tránh rò rỉ trong access log!). Server xác minh chữ ký, `exp`, `event_id`, `instance_id`, kiểm tra Redis `mv:jti:revoked` và `mv:evt:*:ban` trong `< 2 ms`.
- **Cấu trúc Envelope chuẩn (`proto3`):**
  ```protobuf
  message Envelope {
    uint32 msg_type = 1;       // Enum mã loại gói tin
    uint32 seq = 2;            // Số thứ tự gói tin (chống đảo thứ tự / phát hiện mất gói)
    uint64 server_tick = 3;    // Nhịp đồng hồ authoritative 20Hz của server
    uint64 server_time_ms = 4; // Unix epoch ms từ server (nguồn thời gian duy nhất)
    bytes payload = 5;         // Bản tin cụ thể đã mã hóa Protobuf
  }
  ```

### B.2. Tối ưu Băng thông bằng Lượng tử hóa & Nén Delta (Quantization + Delta Compression)
Để chịu tải hàng trăm người trong 1 khu vực trên mạng 4G di động, trạng thái mỗi nhân vật được nén cực gọn:
- **Vị trí `(x, y, z)`**: Lưu bằng `sint32` đơn vị **centimet** (`x_cm = round(x * 100)`), chỉ cần `3–6 bytes` varint thay vì 12–24 bytes float! Sai số `±0.5 cm`, quá mịn cho không gian 40m × 40m.
- **Góc nhìn `(yaw, pitch)`**: Lưu bằng `uint16` ánh xạ `[0..65535]` tương ứng `[0..2π)` (`2 bytes`, độ chính xác `0.0055°`).
- **Tốc độ & Trạng thái hoạt ảnh**: `uint8 anim_state` (Idle/Walk/Run/Jump/Sit/Wave/Clap/Dance/Bow/Photo/Talk) + `uint8 move_speed_dm_s` (decimet/giây) + `uint16 flags` (bitmask: `is_seated`, `is_talking`, `is_vip`, `is_in_voice_group`, `has_hand_raised`).
- **Kết quả kích thước gói tin 1 nhân vật (Delta Update):** chỉ **`14–18 bytes/nhân vật/snapshot`**!
  - Với 30 người ở vòng AOI gần (`20 Hz`): `30 × 16 B × 20 = 9.6 KB/s` (~`77 kbps`) — cực nhẹ ngay cả trên 3G/4G yếu!

### B.3. Danh mục Bản tin Realtime Chính (Client ↔ Server)

| Hướng | `msg_type` | Tần suất | Nội dung & Cơ chế chống gian lận |
| :---: | :--- | :--- | :--- |
| `C → S` | `HELLO_AUTH` | 1 lần khi nối | `jwt`, `protocol_version`, `client_quality_tier`, `last_known_seq` (để resume). |
| `C → S` | `PLAYER_INPUT` | `20–30 Hz` (khi có thay đổi) | `input_seq`, `dt_ms`, `move_x_i8` (`-127..127`), `move_z_i8`, `yaw_u16`, `pitch_i16`, `action_bits` (sprint/jump/crouch). **Client KHÔNG gửi tọa độ tuyệt đối để server tin tưởng** — server tự chạy bộ mô phỏng di chuyển/collider từ `PLAYER_INPUT`! |
| `S → C` | `PLAYER_RECONCILE` | `20 Hz` (hoặc khi lệch > 8cm) | `ack_input_seq`, `auth_x_cm`, `auth_y_cm`, `auth_z_cm`, `auth_vy_cm`, `ground_state`. Client đối chiếu bộ đệm `pendingInputs[]`, giữ phản hồi khung hình 0-trễ (Client-Side Prediction) và nội suy mềm nếu sai lệch (Server Reconciliation). |
| `S → C` | `WORLD_DELTA_SNAPSHOT` | `20 Hz` (AOI Near), `5 Hz` (Mid), `2 Hz` (Far) | `entered_entities[]` (kèm `avatar_id`, `display_name`, `role`, `is_vip`), `updated_entities[]` (chỉ gửi các trường thay đổi!), `left_entity_ids[]`. Client giữ bộ đệm **Snapshot Interpolation (`100 ms` delay)** để chuyển động người khác luôn trơn mượt dù có jitter mạng. |
| `C → S` | `SEAT_ACTION` | Theo thao tác | `action: SIT \| STAND`, `seat_id`. Server kiểm tra khoảng cách `< 2.5m`, kiểm tra quyền VIP/assigned, khóa Redis `SET NX`, trả `SEAT_RESULT` + broadcast trạng thái ghế. |
| `C → S` | `EMOTE_ACTION` | Giới hạn 1/giây | `emote_id` (wave/clap/handshake/dance/bow/heart/toast), `target_participant_uuid?`. |
| `C ↔ S` | `CONSENT_REQUEST` / `CONSENT_DECISION` / `CONSENT_STATUS` | Theo thao tác | Khởi tạo/duyệt yêu cầu nhóm cho riêng `channel = VOICE` hoặc `channel = TEXT`, mang `member_version` để đảm bảo **100% thành viên hiện tại đồng ý**. |
| `C ↔ S` | `PROXIMITY_TEXT_MSG` | Giới hạn 3/giây | `group_id`, `text` (tối đa 500 ký tự, sanitize XSS). **Server bắt buộc kiểm tra lại khoảng cách thực tế giữa người gửi và thành viên nhóm trước khi phát** — không chỉ ẩn nút trên frontend! |
| `S → C` | `TIMELINE_EVENT` | Khi đổi pha | `activity_id`, `phase`, `lighting_preset`, `audio_cue`, `npc_commands[]`, `transition_sec`. |
| `S → C` | `NPC_BATCH_DELTA` | `10 Hz` (trong AOI) | Trạng thái & điểm đến waypoint + hành động (bưng mâm, đặt đĩa, phát biểu MC) của NPC gần người chơi. |
| `S → C` | `LIVESTREAM_STATE` | Khi chuyển cảnh | `state` (`PREPARE\|LIVE\|RECONNECTING\|ENDING\|OFF`), `whep_url?`, `hls_url?`, `led_anim_progress`, `audio_duck_db`. |
| `S → C` | `MC_STAGE_STATE` | Khi đổi lượt MC | `active_mc_name`, `remaining_sec`, `livekit_stage_room`, `npc_mc_lip_level` (mức biên độ âm lượng 10Hz để lái blendshape miệng NPC MC). |
| `C ↔ S` | `PING` / `PONG` | Mỗi `5 giây` | Đo RTT thực tế, đồng bộ lệch đồng hồ (NTP-style offset) và giữ kết nối sống. |

### B.4. Xử lý Mất mạng, Đảo gói tin, Trùng phiên & Khởi động lại Server
- **Mất gói & Đảo thứ tự:** Mọi gói `WORLD_DELTA_SNAPSHOT` có `base_tick`; nếu client bị hụt `base_tick`, client gửi `SNAPSHOT_ACK(last_full_tick)` và server tự gửi lại 1 gói Full AOI Snapshot ở tick kế tiếp. Gói `PLAYER_INPUT` có `input_seq` tăng dần; gói đến trễ có `input_seq <= last_processed_seq` bị bỏ qua.
- **Reconnect mượt (Không bắt chọn lại nhân vật):** Khi mạng di động chuyển 4G↔WiFi, client tự exponential backoff (`0.5s → 1s → 2s → 4s`), gọi `/session/refresh` nếu JWT hết hạn, nối lại đúng `last_instance_id` bằng `HELLO_AUTH`. Trong vòng `120s`, ghế ngồi và vị trí cũ vẫn được Redis giữ nguyên!
- **Trùng phiên (Duplicate Tab/Device):** Mở tab thứ 2 cùng `participant_uuid` → server gửi `SESSION_REPLACED` cho tab cũ và thu hồi `jti` cũ (không cho nhân bản 2 avatar cùng 1 khách VIP).
- **Graceful Shutdown / Restart Server:** Zone Server nhận `SIGTERM` → thông báo Coordinator chuyển khách sang Pod thay thế (`MIGRATE_INSTANCE` tới URL mới) trong `30s` Connection Draining; lịch trình lễ cưới được tái tạo từ `metaverse_timeline_items` + đồng hồ server nên **không bị phát lại từ đầu**.
