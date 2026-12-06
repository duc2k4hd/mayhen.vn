---
id: ADM-COMM-001
title: "Quản Trị Cộng Đồng Đối Tác Cưới Hỏi (/admin/community): Kiểm Duyệt Tin, Báo Cáo Vi Phạm & Đối Soát Gói 299k"
category: "Vận hành Cộng Đồng & Reels"
summary: "Quy trình SOP vận hành phân hệ Cộng Đồng Đối Tác Cưới Hỏi (/admin/community): kiểm duyệt tin đăng thường và tin Đối tác, ghim Nổi bật, đối soát thanh toán Gói 299k/tháng và tin lẻ 10k/20k, kiểm soát an toàn liên kết ngoài và xử lý báo cáo vi phạm."
reader: "PER-ADM-01 / PER-ADM-02 (Quản trị viên Vận hành & Kiểm duyệt Cộng đồng)"
order: 1
updated_at: "2026-12-06"
tags: [admin, community, cong-dong-doi-tac, kiem-duyet, goi-299k, bao-cao-vi-pham, tin-24h, sop]
mapped_page: "ADM-COMMUNITY-PAGE"
mapped_route: "admin.community.index"
risk_level: "MEDIUM"
required_role: "manager"
---

# Quản Trị Cộng Đồng Đối Tác Cưới Hỏi (`/admin/community`)

> [!IMPORTANT]
> **Route màn hình:** `GET /admin/community` (`admin.community.index`) và `GET /admin/partners` (`admin.partners.index`).  
> **Quyền thực thi:** Yêu cầu vai trò `manager` hoặc `admin` để duyệt tin, ghim nổi bật, duyệt thanh toán thủ công và xử lý báo cáo vi phạm.

![Bảng quản trị Cộng Đồng Đối Tác Cưới Hỏi trên Admin Mây Hẹn](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-001-step-1.webp)
*Màn hình Quản trị Cộng Đồng (`/admin/community`): Theo dõi tổng số tin đang hiển thị, tin chờ thanh toán, báo cáo vi phạm và lối tắt nhanh sang AI Đăng Bài Tự Động.*

---

## 1. Cấu Trúc Bảng Tin & Chính Sách Giá Vận Hành

Cộng Đồng Cưới Hỏi (`/community`) kết nối các cặp đôi với 12 nhóm dịch vụ cưới (bê tráp, rạp cưới, bát đũa, nhiếp ảnh, trang điểm, MC, xe hoa, hoa cưới, mâm quả, váy cưới, địa điểm...). Quản trị viên cần nắm rõ bảng chính sách đang áp dụng trong `config/community.php`:

| Loại quyền lợi / Gói tin | Đơn giá (VND) | Quyền gắn link ngoài | Hạn hiển thị | Ghi chú kiểm duyệt |
| :--- | :--- | :--- | :--- | :--- |
| **Gói Thiệp Plus** | Miễn phí trong gói | Không (chỉ SĐT/Zalo) | 30 ngày / tin | 5 tin / tháng |
| **Gói Thiệp Pro VIP** | Miễn phí trong gói | Không (chỉ SĐT/Zalo) | 30 ngày / tin | 20 tin / tháng |
| **Tin lẻ không gắn link** | `10.000đ` / tin | Không | 30 ngày / tin | Tự động duyệt sau khi SePay khớp tiền |
| **Tin lẻ có gắn link** | `20.000đ` / tin | Có (qua kiểm tra an toàn) | 30 ngày / tin | Bắt buộc vượt bộ lọc `CommunityLinkSecurityService` |
| **Gói Đối Tác Cộng Đồng** | `299.000đ` / 30 ngày | Có (trang chính chủ) | 30 ngày / chu kỳ | Kèm huy hiệu Đối tác xác thực & hồ sơ riêng |

---

## 2. Quy Trình Kiểm Duyệt Tin & Xử Lý Báo Cáo Vi Phạm

![Khu vực danh sách tin đăng và hàng đợi báo cáo vi phạm trên /admin/community](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-001-step-2.webp)
*Bảng kiểm duyệt chi tiết (`/admin/community`): Duyệt nhanh trạng thái hiển thị, ghim Nổi bật (Featured), xác nhận thanh toán thủ công và xử lý báo cáo từ người dùng.*

### A. Kiểm duyệt bài đăng & Ghim Nổi bật
1. Lọc danh sách theo trạng thái (`pending_payment`, `published`, `hidden`, `rejected`) hoặc nhóm dịch vụ.
2. Kiểm tra nội dung văn bản, số điện thoại và hình ảnh WebP đính kèm:
   - **Cho phép hiển thị (`published`):** Nội dung đúng ngành cưới hỏi Việt Nam, thông tin minh bạch, không chứa link lừa đảo/cá cược/rút gọn link mờ ám.
   - **Ẩn tạm thời (`hidden`) hoặc Từ chối (`rejected`):** Tin spam lặp lại, sai chuyên mục, chứa nội dung nhạy cảm hoặc cố tình lách link ngoài trên gói không hỗ trợ link.
3. Bấm **Ghim Nổi bật** (`POST /admin/community/{id}/toggle-featured`) cho các bài đăng chất lượng cao, có hình ảnh thực tế đẹp hoặc tin tuyển dụng/dịch vụ gấp đã xác minh.

### B. Đối soát & Phê duyệt thanh toán thủ công (`approve-payment`)
Thông thường webhook SePay sẽ tự động kích hoạt Gói Đối Tác `299.000đ` hoặc tin lẻ `10k/20k` trong 5–15 giây. Chỉ thao tác bấm **Duyệt thanh toán thủ công** (`POST /admin/community/{id}/approve-payment`) khi:
1. Khách hàng phản hồi đã chuyển khoản nhưng webhook ngân hàng bị trễ hoặc sai cú pháp mã đơn.
2. Nhân sự tài chính/quản trị đã kiểm tra đối chiếu **sao kê ngân hàng thực tế** khớp đúng số tiền (`10.000đ`, `20.000đ` hoặc `299.000đ`) và mã giao dịch thật.

> [!CAUTION]
> Tuyệt đối không bấm duyệt thanh toán thủ công chỉ dựa trên ảnh chụp màn hình chuyển khoản chưa đối chiếu sao kê ngân hàng thật. Mọi thao tác duyệt đều được ghi nhận vào Nhật ký Kiểm toán (`AuditLogger`).

### C. Xử lý hàng đợi Báo Cáo Vi Phạm (`reports/{reportId}/handle`)
Khi người dùng bấm **Báo cáo** bài đăng:
- Mở mục **Báo cáo chờ xử lý** ở cuối trang `/admin/community`.
- Đọc lý do báo cáo (`spam`, `scam`, `inappropriate`, `wrong_category`, `external_link_abuse`).
- Chọn đúng 1 trong 3 quyết định xử lý:
  - **Bỏ qua báo cáo (`dismiss`):** Bài đăng hoàn toàn hợp lệ, báo cáo sai lệch.
  - **Ẩn bài viết (`hide_post`):** Tạm ẩn bài đăng khỏi bảng tin công khai để yêu cầu chủ bài chỉnh sửa.
  - **Xóa bài viết (`delete_post`):** Xóa dứt điểm nội dung lừa đảo/spam nghiêm trọng.

---

## 3. Liên Kết Quản Trị Hồ Sơ Đối Tác Studio (`/admin/partners`) & Chính Sách SEO

![Trang quản trị Mạng lưới Đối Tác và Studio trên Admin](/assets/client/docs/images/admin/13-community-reels-operations/adm-comm-001-step-3.webp)
*Trang Quản trị Đối Tác (`/admin/partners`): Quản lý hồ sơ Studio, trạng thái hoạt động, hạng chiết khấu và liên kết trực tiếp với bảng tin Cộng Đồng.*

> [!NOTE]
> **Nguyên tắc SEO nghiêm ngặt của phân hệ Cộng Đồng:**
> - **CHỈ duy nhất** đường dẫn gốc sạch `/community` được cấp phép `index, follow` và xuất hiện trong `/sitemap-pages.xml`.
> - Toàn bộ đường dẫn con (`/community/bai-viet/*`, `/community/doi-tac/*`, `/community/goi-doi-tac`, `/community?...`) đều giữ `noindex` nhằm bảo toàn crawl budget và ngăn loãng thứ hạng Google.
> - Tuyệt đối không đưa URL bài đăng UGC của người dùng vào XML Sitemap.
