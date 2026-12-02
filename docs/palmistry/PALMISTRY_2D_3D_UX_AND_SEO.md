# Mây Hẹn – The Art of Palmistry: Bản Đồ 2D, Tượng Bàn Tay 3D, UI/UX & SEO

## 1. Hệ Thống Hiển Thị Tương Tác 2D & 3D

### Bản đồ tương tác 2D (`public/assets/client/js/pages/palmistry-atlas-2d.js`)
- Hiển thị trực tiếp ảnh bàn tay đã chuẩn hóa (hoặc bản minh họa SVG cho chế độ Demo) cùng lớp overlay vector chuẩn hóa `[0..1]`.
- Hỗ trợ:
  - Phóng to (`+`), thu nhỏ (`−`), đặt lại khung nhìn (`Đặt lại`), và bật/tắt lớp nét vẽ (`Ẩn nét vẽ` / `Hiện nét vẽ`) để đối chiếu trực tiếp với ảnh thật.
  - Chọn trực tiếp từng đường trên ảnh, trên chú giải (legend) hoặc từ mục lục báo cáo -> đồng bộ highlight 2 chiều (`feature_id` <-> chương báo cáo) và mở hộp mô tả ngắn ngay dưới khung nhìn.
  - Mỗi chương báo cáo có nút **"Xem căn cứ"** hiển thị chính xác `feature_id`, `rule_id`, nguồn tham khảo từ `Source Registry` và trạng thái quan sát được.

### Tượng Bàn Tay 3D Mô Phỏng (`public/assets/client/js/pages/palmistry-3d.js`)
- **Chiến lược hiệu năng & độc lập hoàn toàn**: Không nạp Three.js từ CDN ngoài (tuân thủ quy tắc dự án: Pure Vanilla ES Modules, zero external CDN). Mô-đun `palmistry-3d.js` được **lazy-load bằng dynamic `import()`** chỉ khi người dùng bấm nút **Tượng 3D**.
- **Dựng hình tham số (Parametric Hand Sculpture)**:
  - Chiếu phối cảnh 3D thực với trục xoay tự do bằng chuột/cảm ứng (`Orbit Drag`), phóng to/thu nhỏ, nút quay về chính diện lòng bàn tay (`Mặt lòng tay`) và đặt lại (`Xoay lại`).
  - Hình học lòng bàn tay và 5 ngón tay tự điều chỉnh theo `handedness` (`LEFT`/`RIGHT`) và tỷ lệ bề ngang `palm_width_scale` từ `Canonical Palm Data`.
  - Chiếu các đường chỉ tay lên **duy nhất bề mặt lòng bàn tay** theo hệ tọa độ UV cục bộ, đồng bộ highlight `feature_id` khi bấm chọn trên 3D <-> 2D <-> báo cáo.
  - 3 chất liệu mỹ thuật: **Ngà (Ivory)**, **Ngọc (Jade)**, **Tự nhiên (Natural)**.
  - Tuyên bố minh bạch bắt buộc ngay dưới khung nhìn 3D: *"Mô hình 3D mô phỏng từ một ảnh, không phải bản quét 3D chính xác."*
  - Fallback tự động sang bản đồ 2D nếu báo cáo không đủ dữ liệu ánh xạ 3D (`is_mappable = false`).

---

## 2. Thẩm Mỹ Giao Diện (Quiet Luxury Fine Art Palmistry)

- Bảng màu độc quyền đồng điệu thương hiệu Mây Hẹn:
  - Nền giấy mỹ thuật ấm: `#FAF5EB`
  - Ngọc bích cổ điển: `#1E4D3B`
  - Đỏ son niêm phong: `#85182A`
  - Vàng ánh kim mờ: `#CFA860`
  - Mực than ấm: `#292524` & Nâu óc chó `#4E342E`
- Quy chuẩn kỹ thuật frontend:
  - 100% Pure Blade + Vanilla CSS (`mayhen_palmistry_*` cho client, `mayhen_admin_palmistry_*` cho admin) + Pure Vanilla ES Modules.
  - **0 `innerHTML`** khi hiển thị dữ liệu AI hoặc dữ liệu người dùng (100% dùng `document.createElement` & `textContent`).
  - **0 inline `<script>` / `onclick=` / `style=`** trong Blade.
  - Trạng thái chờ ("The Palm Engraving Ritual") chỉ hiển thị nhãn trạng thái thật từ API `/status`, không giả lập phần trăm tiến trình.

---

## 3. Kiến Trúc SEO & Cụm Nội Dung Công Khai (Topic Cluster)

### Trang chính: `/xem-chi-tay`
- Title: `Xem Chỉ Tay Online & Bói Chỉ Tay Qua Ảnh Bằng AI Miễn Phí | Mây Hẹn`
- H1 duy nhất: `Xem Chỉ Tay Online & Bói Chỉ Tay Qua Ảnh Bằng AI Miễn Phí`
- Nội dung server-rendered hoàn chỉnh cho Googlebot: giải thích khái niệm, quy trình AI có kiểm duyệt, bảng tra nhanh 4 đường chính, bàn tay trái/phải, chữ M/chữ X/đường hôn nhân, tuyên bố giới hạn & bảo mật, FAQ, Source Registry và liên kết nội bộ tới cụm chủ đề.
- Structured Data JSON-LD sạch (`WebApplication`, `BreadcrumbList`, `FAQPage`) — **tuyệt đối không tạo `AggregateRating` hay review giả**.

### 9 Trang Chủ Đề Con Công Khai
1. `/xem-chi-tay/huong-dan`
2. `/xem-chi-tay/thu-vien`
3. `/xem-chi-tay/duong-sinh-dao`
4. `/xem-chi-tay/duong-tri-dao`
5. `/xem-chi-tay/duong-tam-dao`
6. `/xem-chi-tay/duong-van-menh`
7. `/xem-chi-tay/chi-tay-chu-m`
8. `/xem-chi-tay/chi-tay-chu-x`
9. `/xem-chi-tay/chi-tay-hon-nhan`

### XML Sitemap & Quyền Riêng Tư SEO
- `SitemapGeneratorService` chỉ đưa `/xem-chi-tay` và 9 trang chủ đề công khai vào `sitemap-pages.xml`.
- Mọi endpoint `/api/palmistry/*`, ảnh riêng tư và báo cáo cá nhân đều yêu cầu đăng nhập, trả header `X-Robots-Tag: noindex, nofollow` và không bao giờ xuất hiện trong sitemap.
