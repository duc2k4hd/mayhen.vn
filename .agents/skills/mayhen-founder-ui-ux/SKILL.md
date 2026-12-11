---
name: mayhen-founder-ui-ux
description: Gu thiết kế UI/UX chuẩn của Chủ dự án Mây Hẹn (mayhen.vn) cho các trang landing, phần Hero, trang công cụ văn hóa/AI và giao diện Client: bố cục 2–3 khối thoáng mở ít card đóng hộp, bảng màu thương hiệu Quiet Luxury tiết chế (không màu mè, không đen trắng lạnh), animation kết nối SVG + Pure CSS 60fps mang bản sắc riêng từng trang, tận dụng tối đa khoảng trắng và tối ưu cực gọn sắc nét trên Mobile. Kích hoạt bắt buộc bất cứ khi nào người dùng yêu cầu làm đẹp giao diện, thiết kế lại Hero, chia 2 bên, thêm animation kết nối, hoặc tối ưu bố cục/mobile trên mayhen.vn.
---

# Mây Hẹn Founder UI/UX — Chuẩn Gu Giao Diện Chủ Dự Án (`mayhen.vn`)

> **Tài liệu chuẩn mực bắt buộc đọc trước khi thiết kế hoặc đại tu bất kỳ giao diện trang/section nào trên Mây Hẹn.**
> Mọi quy tắc dưới đây được đúc kết trực tiếp từ yêu cầu thẩm mỹ và trải nghiệm thực tế của Chủ dự án.

---

## 1. Triết Lý Cốt Lõi (5 Trụ Cột Bất Biến)

1. **Tối giản nhưng Đẳng cấp — Không màu mè, KHÔNG đen trắng lạnh**:
   - "Đơn giản, không màu mè" nghĩa là **tiết chế bảng màu, không lòe loẹt, không gradient chói, không nhiều màu rực rỡ hỗn tạp**.
   - **TUYỆT ĐỐI KHÔNG làm đen trắng thuần (`#000 / #fff / #161513` lạnh lẽo)** gây lạc tông khỏi hệ sinh thái Mây Hẹn.
   - Bắt buộc bám sát **Bảng Màu Thương Hiệu Mây Hẹn Quiet Luxury** (ấm áp, tinh tế, sang trọng).
2. **Ít Card đóng hộp — Ưu tiên Nền Mở Kiến Trúc (Open Editorial Canvas)**:
   - Không bọc cả section hay khối Hero vào một cái hộp card dày có `border-radius` lớn và `box-shadow` nặng.
   - Đặt chữ, chỉ số, đồ họa động **trực tiếp trên nền kiến trúc mở** (nền kem ấm có lưới chấm tọa độ siêu mảnh), dùng **đường kẻ hairline mảnh (`1px solid #E6D9C4`)** để phân tách vùng nội dung thay cho hộp card chồng hộp card.
   - Với khối Form/Bảng tương tác (nếu bắt buộc có khung): dùng **panel phẳng hairline** (`background: rgba(255, 255, 255, 0.88)`, `border: 1px solid #E4D7C3`, `box-shadow: none`, `border-radius: 10px–12px`).
3. **Không bao giờ để Hero "toàn chữ căn giữa" nhàm chán**:
   - Mọi phần Hero / đầu trang đều phải có **bố cục đa cột cân đối** (2 cột hoặc 3 khối liền mạch), **căn trái nội dung chữ** rõ nhịp thị giác, đi kèm một **khối đồ họa chuyển động tương tác / kết nối sống động**.
   - **Mỗi trang phải có một kiểu đồ họa & nhịp bố cục riêng** mang đúng bản sắc chủ đề trang đó — tuyệt đối không sao chép y hệt một mẫu cho tất cả các trang.
4. **Tận dụng tối đa mọi khoảng trắng — Phạm vi Full-Width chính xác**:
   - Không để khoảng trống vô nghĩa ở 2 bên hay khoảng hở lớn ở giữa các cột.
   - Khi người dùng yêu cầu `full width` (ví dụ `max-width: 1400px`) cho một phần (như phần Hero): **CHỈ mở rộng riêng container của phần đó** (tạo class riêng như `.mayhen_*_hero_container { max-width: 1400px; }`), **KHÔNG tự ý làm full-width toàn bộ các section bên dưới**.
   - Cân mật độ thông tin hợp lý: thêm hàng 3 chỉ số ngang gọn (ngăn bằng hairline đứng), dòng trạng thái, hoặc nút thao tác nhanh để màn hình đầu tiên (Above the Fold) giàu giá trị mà vẫn thoáng mắt.
5. **Mobile-First Thực Chiến — Đẹp, Gọn, Không Tràn Ngang, Giữ Trọn Animation**:
   - Trên màn hình điện thoại, **không ẩn mất phần đồ họa đẹp** — hãy biến đổi nó thành phiên bản **dải ngang hoặc khung tỉ lệ `16:10` siêu gọn** (cao ~80px–220px) để người dùng mobile vẫn thấy sự cao cấp ngay màn hình đầu tiên.
   - Tận dụng từng pixel chiều ngang trên Mobile: giảm padding ngoài về `12px`, giữ các hàng 3 chỉ số trên **1 hàng ngang duy nhất**, lưới nút phụ `2 cột`, nút chính full-width dễ bấm bằng ngón cái.

---

## 2. Hệ Thống Bảng Màu Thương Hiệu Tiết Chế (Brand Quiet Luxury Palette)

Chỉ sử dụng đúng các sắc độ này (tối đa 2 màu nhấn trên 1 màn hình):

| Vai trò | Mã màu | Cách dùng chuẩn |
| :--- | :--- | :--- |
| **Nền mở chính (Warm Cream)** | `#FAF6EE` → `#FDFBF7` | Nền section Hero mở, nền sân khấu đồ họa, nút phụ nhẹ |
| **Nền bề mặt phẳng (Paper White)** | `#FFFFFF` / `rgba(255,255,255,0.88)` | Panel form phẳng, chip vệ tinh nổi, lõi trung tâm |
| **Mực chữ chính (Warm Espresso)** | `#1F1915` / `#2A231E` | Tiêu đề `H1`, số liệu `strong`, văn bản nhấn |
| **Mực chữ phụ (Warm Charcoal)** | `#544A42` / `#6B6156` | Đoạn mô tả, chú thích nhỏ, nhãn trạng thái |
| **Màu nhấn chính (Đỏ Son Hoàng Gia)** | `#85182A` (hover `#6D1221`) | Từ khóa nhấn `H1`, nút CTA chính, chấm nhịp sống `live-dot`, hạt xung tín hiệu, tab/thẻ `.is-active`, dấu sáp |
| **Màu nhấn cấu trúc (Vàng Champagne)** | `#B88B42` / `#DEC9A4` / `#E6D9C4` | Lưới chấm nền (`rgba(184,145,82,0.17)`), đường hairline `1px`, vòng quỹ đạo, đường nét mảnh SVG, viền nhẹ |
| **Màu nhấn phụ tin cậy (Xanh Ngọc Trầm)** | `#1E4D3B` (hover `#163C2D`) | Trạng thái miễn phí/hợp lệ, nút `Tiếp tục` trong form tra cứu |

> **Cấm tuyệt đối**:
> - Không dùng màu neon, tím/xanh công nghệ kiểu SaaS AI đại trà (`#6366F1`, `#3B82F6`, `#EC4899`).
> - Không dùng đen trắng lạnh (`#000000`, `#161513`, `#F3F4F6`) thiếu hơi ấm thương hiệu.
> - Không dùng bóng đổ dày màu đen (`box-shadow: 0 24px 60px rgba(0,0,0,0.18)`).

---

## 3. Hệ Thống Chữ & Nhịp Điệu Nội Dung (Typography & Copy)

- **Font Tiêu đề (`H1`)**: Serif sang trọng của dự án (`var(--mayhen-font-serif, 'Playfair Display', 'Times New Roman', serif)` — **TUYỆT ĐỐI KHÔNG dùng `Georgia`** vì lỗi dấu tiếng Việt).
  - Desktop: `clamp(26px, 2.8vw, 40px)`, `line-height: 1.16–1.2`, `letter-spacing: -0.015em`.
  - Mobile (`<= 640px`): `21px–23px`, `line-height: 1.22`, căn trái gọn gàng.
- **Nhãn Eyebrow (Kicker)**:
  - Chữ in hoa `10.5px–11px`, `letter-spacing: 0.06–0.08em`, màu `#7D1B2B`.
  - Luôn gắn kèm **chấm nhịp sống (`live-dot`)** `7px` màu `#85182A` có vòng ping lan tỏa nhẹ (`2.2s infinite`).
  - Ưu tiên kiểu **gạch chân hairline mảnh** (`border-bottom: 1px solid rgba(184,145,82,0.38)`) thay vì viên thuốc đặc màu nặng nề.
- **Hàng 3 Chỉ Số Nổi Bật (Metrics Strip)**:
  - Luôn dùng `grid-template-columns: repeat(3, minmax(0, 1fr))` trên **cả Desktop lẫn Mobile**.
  - Ngăn cách bằng đường kẻ đứng `1px solid #EAE0CF` và đường kẻ trên `1px solid #E6D9C4` — **không bọc hộp từng ô**.

---

## 4. Kiến Trúc Bố Cục & Chống Trùng Lặp Giữa Các Trang

Khi thiết kế một trang mới, **chọn cấu trúc khác với các trang liền kề** và đặt tên class theo tiền tố chuẩn của trang đó (`mayhen_{page}_*`):

| Mẫu kiến trúc | Cấu trúc Desktop | Phù hợp cho trang | Tham chiếu đã triển khai |
| :--- | :--- | :--- | :--- |
| **A. 2 Cột Cân Đối (`1.06fr : 0.94fr`)** | Trái: Nội dung + 3 chỉ số + điều hướng<br>Phải: Sân khấu Mạng Kết Nối 6 Nút Vệ Tinh | Kho mẫu, bộ sưu tập, trang danh mục | `/thiep-su-kien` (`event-invitations.css`) |
| **B. 2 Cột Luồng 3 Tầng AI (`1.08fr : 0.92fr`)** | Trái: Nội dung + 3 chỉ số + thanh bước nhanh<br>Phải: 3 Đầu vào → Lõi AI trung tâm → 3 Đầu ra | Công cụ AI, tạo tự động, trình sinh nội dung | `/tao-thiep-tu-dong` (`curated-wizard.css`) |
| **C. 3 Khối Full-Width `1400px` (`1.06fr : 256px : 1.04fr`)** | Trái: Nội dung + CTA<br>Giữa: Biểu đồ Thiên Văn / Bát Quái quay đồng tâm nối trục ngang<br>Phải: Bảng chọn nhanh chế độ | Công cụ văn hóa, lịch, dịch học, bói toán minh bạch | `/gieo-que` (`iching.css`) |
| **D. 3 Khối Nền Mở Không Card (`1.06fr : 232px : 1.04fr`, Hero riêng `1400px`)** | Trái: Open Typography (0 card)<br>Giữa: Ma trận / Hình học động vẽ thẳng lên nền mở<br>Phải: Form tra cứu phẳng hairline | Trang có form nhập liệu ngay trên Hero (Thần số học, Tử vi, Bát tự, Xem tuổi, Xem ngày cưới) | `/than-so-hoc` (`numerology.css`) |

---

## 5. Tiêu Chuẩn Animation Kết Nối Nâng Cao (Pure SVG + Pure CSS 60fps)

Mọi đồ họa chuyển động phải mang cảm giác **"đang kết nối trực tiếp, có nhịp thở, tinh xảo như đồng hồ cơ / bản vẽ kiến trúc"**:

### 5.1. Bộ Thành Phần Animation Khuyên Dùng (0 JS thừa, 0 thư viện ngoài)
1. **Đường dẫn kết nối SVG Bézier / Trục hình học**:
   - Lớp 1 (nền): `stroke: rgba(184, 145, 82, 0.26–0.34)`, `stroke-width: 1–1.1`.
   - Lớp 2 (dòng chảy): `stroke: rgba(133, 24, 42, 0.4)`, `stroke-dasharray: 4 8` hoặc `4 10`, chạy `stroke-dashoffset` mượt (`2.8s–4.2s linear infinite`).
2. **Hạt xung tín hiệu (`<circle r="2.6–3.2">` + `<animateMotion>`)**:
   - Màu Đỏ Son `#85182A`, di chuyển theo `<mpath href="#..." />` dọc các đường kết nối, lệch pha `begin="0.3s"`, `0.8s`, `1.4s` để tạo nhịp truyền dữ liệu tự nhiên 2 chiều hoặc từ Đầu vào → Lõi → Đầu ra.
3. **Điểm neo kết nối (Anchor Dots)**:
   - `<circle r="2.5">` nền `#FAF6EE`, viền `#B88B42` `stroke-width: 1.3–1.4` đặt tại đầu/cuối mỗi tuyến nối.
4. **Sóng Radar / Vòng Quỹ Đạo Đồng Tâm**:
   - 2–3 vòng `border: 1px solid rgba(184, 139, 66, 0.34)` lan tỏa lệch pha (`scale(0.75) → scale(2.2)`, `opacity: 0.55 → 0`).
   - 2 vòng quỹ đạo quay ngược chiều cực chậm (`32s–48s linear infinite`) để không gây chóng mặt.
5. **Biểu tượng chủ đề động ở tâm**:
   - Thiệp sự kiện: Phong bì 3D có nắp mở nhẹ (`rotateX(148deg)`) + tờ thiệp bên trong nhô lên.
   - Tạo thiệp AI: Ngôi sao 4 cánh AI xoay êm + đường quét ánh sáng ngang (`scanline`).
   - Kinh Dịch: La bàn 8 quẻ Bát Quái (`☰ ☱ ☲ ☳ ☴ ☵ ☶ ☷`) + 24 vạch độ + 6 hào Âm/Dương nhịp thở.
   - Thần Số Học: Ma trận `3×3` Pythagorean (`3-6-9 / 2-5-8 / 1-4-7`) + Mũi tên `1-5-9` + Kim tự tháp 4 Đỉnh cao.
   - *Gợi ý cho các trang chưa làm*:
     - `/tu-vi`: Tinh bàn 12 cung Tử Vi thu nhỏ với tia Tam Phương Tứ Chính (`Mệnh – Tài – Quan – Di`) phát xung.
     - `/bat-tu`: 4 cột Tứ Trụ (Năm – Tháng – Ngày – Giờ) kết nối vòng tròn Ngũ Hành tương sinh (Kim – Thủy – Mộc – Hỏa – Thổ).
     - `/xem-tarot`: 3 lá bài Tarot xòe quạt 3D nhẹ + cung trăng & đường chòm sao nối 3 lá.
     - `/xem-ngay-cuoi` / `/lich-am`: Vòng tròn Tiết Khí & Pha Mặt Trăng kết nối ngày Dương – Âm.
     - `/xem-tuoi-vo-chong`: 2 vòng tròn bản mệnh giao nhau (Venn) phát xung hòa hợp Ngũ Hành – Thiên Can – Địa Chi.

### 5.2. Quy Tắc Hiệu Năng & Tiếp Cận (Bắt Buộc)
- **Chỉ animate các thuộc tính GPU**: `transform`, `opacity`, `stroke-dashoffset`, và SVG native `<animateMotion>`. Tuyệt đối không animate `top/left/width/height/margin`.
- **0% JavaScript cho animation trang trí** (để giữ `INP` và `TBT` tối ưu tuyệt đối, CPU gần như 0%).
- **Bắt buộc hỗ trợ `@media (prefers-reduced-motion: reduce)`**: tắt toàn bộ `animation` cho người nhạy cảm với chuyển động.

---

## 6. Quy Chuẩn Responsive Mobile (`<= 768px` & `<= 640px`)

1. **Tận dụng 100% chiều ngang màn hình**:
   - Padding ngang container: `0 12px` (không để `20px–24px` lãng phí 2 mép).
   - Padding dọc Hero: `14px 0 18px` (rút gọn, đưa nội dung chính và nút bấm lên ngay màn hình đầu).
2. **Bố cục chữ & nút bấm trên Mobile**:
   - Tiêu đề & mô tả **căn trái** (dễ đọc nhanh, trông cao cấp hơn căn giữa trên màn nhỏ).
   - Nút CTA: lưới 2 cột (`grid-template-columns: repeat(2, minmax(0, 1fr))`), nút chính `grid-column: 1 / -1` cao `41px–44px`, 2 nút phụ nằm cạnh nhau trên 1 hàng (`37px–40px`).
   - Hàng 3 chỉ số: giữ nguyên `repeat(3, minmax(0, 1fr))`, chữ nhỏ gọn (`strong: 11px–15px`, `span: 9.8px–10.5px`), không bọc hộp dày.
   - Input/Select trong form: `font-size: 16px` để chặn iOS Safari tự zoom.
3. **Biến đổi Đồ họa Kết Nối trên Mobile**:
   - Với sân khấu rộng (mẫu A, B): dùng `aspect-ratio: 16 / 10`, thu nhỏ lõi và chip vệ tinh (`font-size: 9.5px`, `padding: 4px 7px`) sao cho 0 chữ nào bị cắt hay đè lên tâm.
   - Với khối giữa của bố cục 3 cột (mẫu C, D): chuyển sang **dải ngang tinh gọn** (`flex-direction: row`, cao ~76px–92px, SVG thu về `72px–80px` nằm bên trái + dòng trạng thái kết nối bên phải, phân tách bằng hairline trên/dưới).
4. **Chống tràn ngang tuyệt đối**: mọi cột Grid phải dùng `minmax(0, 1fr)` và `min-width: 0`, không bao giờ sinh thanh cuộn ngang trên màn `320px–430px`.

---

## 7. An Toàn Kỹ Thuật & Không Làm Gãy Chức Năng Cũ

- **Giữ nguyên 100% ID, `data-*`, `name`, `href` neo và cấu trúc form** mà file JS hiện tại đang lắng nghe (ví dụ: `data-hero-method`, `#mayhenIchingQuotaRemainText`, `#numBirthDay`, `data-num-tab`, `data-num-panel`, `data-num-next`, `.step_pill`).
- **Tuân thủ tuyệt đối chuẩn Mây Hẹn**: 100% HTML thuần + Vanilla CSS thuần (đúng prefix `mayhen_*`), không inline `<style>`/`<script>`, không thư viện ngoài.
- **Kiểm tra `.min.css`**: kiểm tra xem có tệp `*.min.css` cùng tên đang tồn tại không (vì `asset_v()` ưu tiên `.min.css`); nếu có thì chạy `php artisan mayhen:optimize-assets`.

---

## 8. Checklist Tự Nghiệm Thu Trước Khi Báo Cáo

- [ ] Đúng bảng màu thương hiệu Mây Hẹn (`#FAF6EE`, `#1F1915`, `#85182A`, `#B88B42`, `#1E4D3B`) — tiết chế, không màu mè, không đen trắng lạnh.
- [ ] Ít dạng card đóng hộp (ưu tiên nền mở + hairline mảnh, bỏ bóng đổ dày).
- [ ] Nếu có yêu cầu `full width` (`max-width: 1400px`) cho Hero: chỉ áp dụng riêng cho Hero, không làm phình các section bên dưới.
- [ ] Đồ họa animation kết nối (SVG + Pure CSS 60fps) mang bản sắc riêng của trang đó, không trùng lặp y hệt trang khác, có `@media (prefers-reduced-motion: reduce)`.
- [ ] Mobile (`360px–430px`): gọn gàng, tận dụng mọi khoảng trắng, 0 tràn ngang, vẫn hiển thị đẹp khối animation kết nối.
- [ ] Đã kiểm tra cân ngoặc `{` / `}` của tệp CSS, đã chạy `php artisan view:clear` và chạy test Pest liên quan.
- [ ] Đã cập nhật `context.gemini.md` và đính kèm sẵn lệnh `git add` + `git commit` bằng Tiếng Việt.
