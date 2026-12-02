# Mây Hẹn – The Art of Palmistry: Kho Tri Thức, Source Registry & Tính Nhất Quán

## 1. Phân Biệt 3 Lớp Dữ Liệu (Nguyên Tắc Bắt Buộc)

Toàn bộ kiến trúc dữ liệu và báo cáo tách bạch nghiêm ngặt 3 lớp để tránh ngộ nhận khoa học hoặc suy diễn quá mức:

1. **Lớp A — Đặc điểm quan sát được (Observable Geometry & Visibility)**
   - Trích xuất từ ảnh thật: hướng bàn tay (`LEFT` / `RIGHT` / `UNKNOWN`), độ rõ của vùng lòng bàn tay, sự hiện diện/che khuất (`VISIBLE`, `FAINT`, `PARTIAL`, `NOT_VISIBLE`, `OCCLUDED`), tọa độ polyline chuẩn hóa và mật độ hỗ trợ biên CV.
2. **Lớp B — Cách diễn giải truyền thống có nguồn (Traditional Symbolic Interpretation)**
   - Chỉ được ánh xạ thông qua `PalmistryRuleEngineService` từ các quy tắc đã kiểm duyệt trong bảng `palmistry_rules` gắn chặt với `palmistry_sources`.
   - Không gộp lẫn nhiều trường phái Đông – Tây thành một “quy chuẩn duy nhất”.
3. **Lớp C — Gợi ý chiêm nghiệm hiện đại (Modern Reflective Prompts)**
   - Các câu hỏi mở giúp người dùng tự quan sát thói quen sống, cách ra quyết định, giao tiếp cảm xúc và định hướng nghề nghiệp — tuyệt đối không dự đoán tương lai.

---

## 2. Source Registry (6 Nguồn Đã Kiểm Duyệt & Seed Trong Database)

| Source ID | Tác giả | Tác phẩm | Ấn bản / Phạm vi | Giấy phép | Giới hạn học thuật |
| --- | --- | --- | --- | --- | --- |
| `SRC_CHEIRO_1916` | Cheiro (William John Warner) | *Palmistry for All* | 1916 (Project Gutenberg #20480) | Public Domain | Diễn giải biểu tượng phương Tây đầu thế kỷ XX; không phải bằng chứng khoa học thực nghiệm. |
| `SRC_CHEIRO_1897` | Cheiro (William John Warner) | *Cheiro's Language of the Hand* | 1897 / Library of Congress | Public Domain | Phản ánh trường phái Chiromancy cổ điển châu Âu; mang tính tham khảo lịch sử – văn hóa. |
| `SRC_BENHAM_1901` | William George Benham | *The Laws of Scientific Hand Reading* | 1901 First Edition | Public Domain | Dù tựa sách dùng từ "Scientific", hệ thống phân loại gò và đường chỉ vẫn là kinh nghiệm truyền thống, không phải phương pháp chẩn đoán y học. |
| `SRC_GUJIN_640` | Trần Mộng Lôi & Tưởng Đình Tích | *Khâm Định Cổ Kim Đồ Thư Tập Thành · Quyển 640* | Triều Thanh (Wikisource) | Public Domain | Văn bản tướng pháp cổ Á Đông (Thiên – Nhân – Địa văn); thuật ngữ lịch sử không thay thế tư vấn hiện đại. |
| `SRC_SHENXIANG_MAYI` | Viên Trung Triệt (biên tập) | *Thần Tướng Toàn Biên & Ma Y Tướng Pháp* | Bản cổ thư số hóa (Wikimedia) | Public Domain | Tổng hợp khẩu quyết dân gian Á Đông; có nhiều dị bản và không có giá trị dự báo định mệnh. |
| `SRC_PMC9590507` | Tài liệu giải phẫu & sinh trắc học | *Morphology and Anatomical Study of Palmar Flexion Creases* | PubMed Central (PMC9590507) | Open Access (PMC) | Chỉ cung cấp cơ sở giải phẫu nếp gấp da tay (thenar, proximal/distal transverse creases); không xác nhận bất kỳ diễn giải bói toán nào. |

---

## 3. Bảng Quy Tắc Deterministic (`palmistry_rules`)

Hiện đã nạp 13 luật chuẩn hóa cho các nhóm đặc điểm:
- `LIFE_LINE` (Đường Sinh Đạo / Địa Văn): rõ & cong rộng, mờ/gián đoạn, không đủ dữ liệu.
- `HEAD_LINE` (Đường Trí Đạo / Nhân Văn): ngang rõ/thực tế, uốn cong/sáng tạo, không đủ dữ liệu.
- `HEART_LINE` (Đường Tâm Đạo / Thiên Văn): cao/rõ nét, sâu/điều độ, không đủ dữ liệu.
- `FATE_LINE` (Đường Vận Mệnh / Ngọc Trụ Văn): hiện rõ trục giữa, chưa hiện rõ/không thấy (ghi rõ điều này hoàn toàn bình thường theo truyền thống).
- `MARRIAGE_ZONE` (Vùng Hôn Nhân): nhắc rõ giới hạn góc chụp chính diện 2D, không suy đoán số lần kết hôn.
- `LETTER_M_PATTERN` & `LETTER_X_PATTERN`: chỉ kích hoạt khi đủ thành phần cấu trúc rõ ràng.

---

## 4. Cơ Chế Đảm Bảo Tính Nhất Quán (Consistency & Deduplication)

1. **Tái sử dụng báo cáo bất biến cùng người dùng**:
   - Khi người dùng tải lại chính xác bức ảnh cũ (trùng `sha256_hash` hoặc `canonical_pixel_hash` sau re-encode), hệ thống tự động liên kết `reused_from_request_id` và trả về đúng snapshot báo cáo đã hoàn thành.
   - **0 lượt gọi AI mới, 0 lượt quota bị trừ thêm, `report_hash` khớp 100%**.
2. **Khóa Canonical Data**:
   - Trước khi gọi AI 2, toàn bộ kết quả hình học từ AI 1 được chuẩn hóa thành `Canonical Palm Data` bất biến kèm `canonical_hash`.
   - Nếu cần thử lại bước viết báo cáo (`retry`), hệ thống giữ nguyên `Canonical Palm Data` đã khóa, không để kết luận đổi chiều ngẫu nhiên.
3. **Seed & Temperature thấp**:
   - AI 1 cấu hình `temperature = 0.05` + `seed` cố định; AI 2 cấu hình `temperature = 0.15` + `seed` cố định (cấu hình được trong Admin).
