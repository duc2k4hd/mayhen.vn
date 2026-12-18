# Triển khai gian hàng đối tác với phí 299.000 đồng mỗi tháng

Hãy làm việc trực tiếp trên mã nguồn website hiện tại với vai trò lập trình viên full-stack phụ trách cả nghiệp vụ, giao diện và kiểm thử. Hãy cho phép khách hàng dùng tài khoản hiện có để mở gian hàng, đăng bán sản phẩm, nhận đơn và gia hạn quyền bán hàng. Người mua có thể tìm sản phẩm, xem gian hàng và đặt hàng trên điện thoại.

Dùng trải nghiệm quen thuộc của các sàn thương mại điện tử làm tham khảo. Giữ nhận diện, kiểu chữ, màu chủ đạo và cách điều hướng của website hiện tại. Ưu tiên luồng mua hàng ngắn và thao tác quản lý nhanh.

## 1. Khảo sát dự án và thực hiện

Đọc hướng dẫn trong dự án. Xác định cách hệ thống quản lý tài khoản, phân quyền, sản phẩm, danh mục, tồn kho, giỏ hàng, đơn hàng, thanh toán, SEO, sitemap, tìm kiếm, cache và giao diện mobile. Kiểm tra cả đường dẫn cũ, API và các trang được dựng sẵn.

Trình bày ngắn gọn những phần sẽ tái sử dụng và những phần cần bổ sung, sau đó triển khai ngay. Dùng framework, thư viện, cấu trúc thư mục và quy ước sẵn có. Không viết lại website, thay cổng thanh toán hoặc đổi URL hiện hữu nếu không cần thiết. Phạm vi bao gồm dữ liệu, backend, giao diện, phân quyền, xử lý thanh toán và kiểm thử. Mọi nút hiển thị phải có luồng xử lý thật.

Bốn điều kiện bắt buộc phải được kiểm tra xuyên suốt là đúng kỳ hạn, đúng chủ sở hữu, đúng mã HTTP và đúng phạm vi SEO. Giữ nguyên hoạt động của cửa hàng chính và các đối tác khác.

## 2. Đăng ký và quyền của người dùng

- Thêm mục **Đăng ký bán hàng** trong tài khoản. Nếu chưa đăng nhập, đưa khách về đúng bước đăng ký sau khi đăng nhập thành công. Nếu đã có gian hàng, hiển thị **Quản lý gian hàng** và trạng thái hiện tại.
- Tận dụng thông tin đã có. Biểu mẫu gồm tên gian hàng, đường dẫn xem trước, thông tin liên hệ, mô tả ngắn, logo tùy chọn và thông tin cần cho quy trình giao hàng hiện có. Phân biệt thông tin công khai với dữ liệu dùng để xử lý đơn.
- Kiểm tra tên đường dẫn ở máy chủ, xử lý tiếng Việt có dấu, trùng tên, ký tự không hợp lệ và tên dành riêng. Dùng ràng buộc cơ sở dữ liệu để hai yêu cầu đồng thời không tạo trùng.
- Trước khi xác nhận, cho người bán thấy phí **299.000 đ/tháng**, thời hạn 7 ngày đầu, cách tính kỳ mới, điều gì xảy ra khi hết hạn và nút đồng ý đăng ký. Sau khi tạo thành công, hiển thị ngày giờ hết hạn chính xác và các nút **Đăng sản phẩm**, **Tạo danh mục**, **Thanh toán ngay**.
- Mặc định mỗi tài khoản có một gian hàng và giữ nguyên khả năng mua hàng. Nếu dự án đã cho phép nhiều gian hàng, giữ cơ chế đó và quản lý phí riêng từng gian hàng. Một đối tác chỉ được hưởng 7 ngày đầu một lần. Đổi tên, đổi đường dẫn, gửi lại biểu mẫu, xóa rồi tạo lại hoặc mở thêm gian hàng không cấp lại 7 ngày.
- Ghi nhận thời điểm đăng ký lần đầu khi máy chủ tạo thành công gian hàng đầu tiên. Lưu dấu mốc này bền vững theo đối tác. Việc mở biểu mẫu hoặc lưu nháp không bắt đầu tính giờ.
- Người bán chỉ quản lý dữ liệu thuộc quyền của mình. Tài khoản quản trị có quyền xem trạng thái, lịch sử phí, khóa và mở khóa theo phân quyền hiện có. Ghi lại người thao tác, thời gian, lý do và giá trị trước/sau với mỗi thay đổi quyền bán hoặc xác nhận tiền thủ công.

## 3. Quy tắc tính phí và thời hạn

**Phí mỗi kỳ là 299.000 VND cho một gian hàng trong một tháng dương lịch tính từ lúc thanh toán thành công.** Lưu số tiền dưới dạng số nguyên VND. Phí này độc lập với tiền khách mua hàng. Không tự thêm hoa hồng, tự động trừ tiền hay truy thu thời gian gian hàng đã bị ẩn.

| Tình huống | Quy tắc cần áp dụng |
| --- | --- |
| Đăng ký gian hàng đầu tiên | Cho phép đăng bán và nhận đơn ngay trong 7 ngày liên tục kể từ thời điểm đăng ký thành công. Chỉ áp dụng một lần. |
| Hết 7 ngày và chưa thanh toán | Ngay tại mốc hết hạn, mọi URL công khai thuộc gian hàng trả HTTP 404. |
| Thanh toán lần đầu trong 7 ngày | Kỳ trả phí bắt đầu ngay lúc thanh toán thành công. Không cộng phần còn lại của 7 ngày. |
| Hết kỳ trả phí và chưa gia hạn | Trả HTTP 404 ngay khi hết kỳ. Không phát sinh thêm 7 ngày chậm thanh toán. |
| Gia hạn sau khi hết hạn | Mở lại ngay khi giao dịch hợp lệ được ghi nhận, nếu các điều kiện công khai khác vẫn thỏa mãn. Tính kỳ mới từ thời điểm thanh toán thành công, không tính từ hạn cũ. |
| Gia hạn khi vẫn còn hạn | Tính lại từ lúc thanh toán thành công. Trước khi chuyển sang thanh toán, hiển thị hạn cũ, hạn mới dự kiến và yêu cầu xác nhận rõ phần thời gian còn lại sẽ không được cộng dồn. |
| Giao dịch đang chờ, thất bại hoặc bị hủy | Giữ nguyên hạn hiện tại. Không mở lại gian hàng đã hết hạn. |
| Quản trị viên khóa gian hàng | Khóa được ưu tiên cao hơn thời hạn. Ghi nhận giao dịch hợp lệ nhưng không tự gỡ khóa. Khi gỡ khóa, kiểm tra lại hạn thực tế. |

### Quy ước thời gian

- Dùng đồng hồ máy chủ. Lưu các thời điểm theo UTC và tính lịch tháng, hiển thị ngày giờ theo `Asia/Ho_Chi_Minh`. Dùng định dạng `dd/MM/yyyy HH:mm` trên giao diện, lưu đủ độ chính xác khi so sánh.
- Thời hạn đầu kết thúc sau đúng 168 giờ. Mọi khoảng hiệu lực đều bao gồm thời điểm bắt đầu và loại trừ thời điểm kết thúc. Tại đúng giây hết hạn, quyền bán đã hết.
- Kỳ trả phí kết thúc cùng ngày, cùng giờ của tháng kế tiếp. Nếu tháng sau thiếu ngày đó, lấy ngày cuối cùng của tháng sau và giữ nguyên giờ. Không quy đổi thành 30 ngày, không để hàm cộng tháng đẩy ngày sang tháng thứ ba.
- Với cổng thanh toán, dùng thời điểm giao dịch thành công đã xác minh. Với đối soát thủ công chưa có thời điểm giao dịch đáng tin cậy, dùng thời điểm quản trị viên có quyền xác nhận đã nhận đủ tiền. Không tính từ lúc tạo yêu cầu, mở trang thanh toán hoặc nhận lại thông báo trùng.

### Ví dụ dùng để đối chiếu

Các dòng dưới đây là những kịch bản độc lập, theo giờ Việt Nam.

| Sự kiện | Kết quả |
| --- | --- |
| Đăng ký lúc 09:00 ngày 01/03/2027, chưa trả phí | Lúc 08:59:59 ngày 08/03 vẫn bán được. Từ 09:00 ngày 08/03 trả 404. |
| Đăng ký 01/03, thanh toán lúc 14:30 ngày 04/03/2027 | Hạn mới là 14:30 ngày 04/04/2027. |
| Hết hạn ngày 08/03, trả tiền lúc 10:15 ngày 15/03/2027 | Mở lại khi xác nhận thành công. Hạn mới là 10:15 ngày 15/04/2027. |
| Hạn cũ 20/06, chủ shop xác nhận gia hạn sớm lúc 11:00 ngày 15/06/2027 | Hạn mới là 11:00 ngày 15/07/2027. Hiển thị cảnh báo trước khi người bán trả tiền. |
| Thanh toán 31/01/2027 lúc 16:00 | Hết hạn 28/02/2027 lúc 16:00. |
| Thanh toán 31/01/2028 lúc 16:00 | Hết hạn 29/02/2028 lúc 16:00. |
| Thanh toán 31/12/2027 lúc 16:00 | Hết hạn 31/01/2028 lúc 16:00. |

## 4. Một quy tắc chung để xác định quyền bán

Tách tình trạng thanh toán khỏi trạng thái kiểm duyệt, khóa, tạm ẩn, lưu nháp và xóa. Tạo một hàm hoặc dịch vụ dùng chung ở backend. Áp dụng cùng điều kiện cho truy vấn danh sách, truy cập trực tiếp, tìm kiếm và giao dịch mua.

```text
nếu gian hàng đã có kỳ trả phí hợp lệ
    còn_quyền_bán = bắt_đầu_kỳ <= hiện_tại < kết_thúc_kỳ
nếu chưa từng có kỳ trả phí
    còn_quyền_bán = đã_được_cấp_7_ngày_và_đang_trong_khoảng_đó

công_khai_gian_hàng = còn_quyền_bán
                      và gian_hàng_được_phép_hiển_thị
                      và không_bị_khóa
                      và chưa_bị_xóa

công_khai_tài_nguyên = công_khai_gian_hàng
                       và tài_nguyên_thuộc_đúng_gian_hàng
                       và tài_nguyên_đủ_điều_kiện_hiển_thị
```

Chỉ điều kiện công khai quyết định khách có xem được gian hàng hay không. Kiểm tra thêm giá, trạng thái bán, biến thể và tồn kho khi nhận đơn. Sản phẩm hết hàng áp dụng chính sách hiển thị hết hàng của website.

Không phụ thuộc vào lịch chạy tác vụ để khóa đúng giờ. Không sửa hàng loạt trạng thái của sản phẩm hoặc danh mục khi hết hạn. Khi gia hạn, sản phẩm đang bán trước đó tự xuất hiện lại, sản phẩm nháp, đã ẩn hoặc bị khóa vẫn giữ trạng thái cũ.

## 5. Dữ liệu và thanh toán

Bổ sung các trường hoặc bảng còn thiếu theo mô hình dự án. Không tạo bảng trùng chức năng.

| Nhóm dữ liệu | Thông tin tối thiểu cần lưu |
| --- | --- |
| Đối tác và gian hàng | Định danh chủ sở hữu, mốc đăng ký đầu tiên, gian hàng được cấp 7 ngày, hạn ban đầu, thông tin công khai, trạng thái quản lý và khóa. |
| Kỳ bán hàng | Gian hàng, nguồn cấp quyền, thời điểm bắt đầu, thời điểm kết thúc, giao dịch tương ứng, lịch sử thay đổi. |
| Giao dịch phí | Mã yêu cầu duy nhất, gian hàng, số tiền tại lúc tạo, tiền tệ, phương thức, mã giao dịch bên cung cấp, trạng thái, thời điểm thanh toán và xác nhận. |
| Danh mục, sản phẩm, đơn hàng | Quan hệ sở hữu rõ ràng. Với danh mục sản phẩm dùng chung, tách thông tin chào bán riêng của từng đối tác. Lưu thông tin người bán, sản phẩm, giá và số lượng tại lúc đặt hàng để tra cứu đơn cũ. |

- Tạo migration an toàn và có cách hoàn tác. Dữ liệu của website chính vẫn thuộc website chính. Không đưa sản phẩm cũ vào diện phải đóng phí chỉ vì thêm trường chủ sở hữu.
- Tái sử dụng kênh thanh toán hiện tại. Máy chủ quyết định số tiền và gian hàng từ yêu cầu hợp lệ. Xác minh thông báo thanh toán theo cơ chế của nhà cung cấp, đối chiếu mã yêu cầu, gian hàng, số tiền, tiền tệ và trạng thái thành công. Trang quay lại sau thanh toán chỉ đọc kết quả từ máy chủ.
- Nếu chưa có cổng thanh toán, hỗ trợ tạo yêu cầu chuyển khoản có mã đối soát riêng và màn hình xác nhận cho quản trị viên. Lấy thông tin nhận tiền từ cấu hình. Nếu chưa cấu hình, báo rõ phần còn thiếu cho quản trị viên. Không bịa tài khoản nhận tiền hoặc cho phép người bán tự xác nhận đã trả phí.
- Dùng giao dịch cơ sở dữ liệu, khóa hoặc cập nhật có điều kiện cùng ràng buộc duy nhất để một khoản thanh toán chỉ tạo một kỳ. Chặn bấm trùng, xử lý thông báo lặp và hai tác vụ đồng thời. Thông báo cũ đến muộn không được ghi đè kỳ mới hơn. Ghi nhận khoản tiền thực nhận bất thường để đối soát, không bỏ qua âm thầm.
- Sau khi ghi nhận thành công, cập nhật hạn, lịch sử và quyền hiển thị cùng nhau. Làm mới cache sau khi dữ liệu đã được lưu thành công. Hiển thị biên nhận với mã giao dịch, số tiền và hạn mới. Nếu có hệ thống thông báo, tận dụng để nhắc trước khi hết hạn, khi hết hạn và khi thanh toán thành công. Mỗi sự kiện chỉ gửi một lần cho mỗi kỳ.

## 6. Trang công khai, HTTP 404 và SEO

Dùng cấu trúc URL hiện có nếu đáp ứng được phân quyền và SEO. Khi cần tuyến mới, đề xuất các đường dẫn dễ hiểu như sau.

| Khu vực | Đường dẫn gợi ý |
| --- | --- |
| Trang gian hàng | `/shops/{shopSlug}` |
| Danh sách danh mục | `/shops/{shopSlug}/categories` |
| Chi tiết danh mục | `/shops/{shopSlug}/categories/{categorySlug}` |
| Danh sách sản phẩm | `/shops/{shopSlug}/products` |
| Chi tiết sản phẩm | `/shops/{shopSlug}/products/{productSlug}` |
| Tìm kiếm trong gian hàng | `/shops/{shopSlug}/search?q=...` |
| Kênh người bán và thanh toán | `/seller`, `/seller/billing` |

**Khi gian hàng còn hiệu lực**

- Mọi trang HTML công khai thuộc đối tác phải có đúng một chỉ thị robots thống nhất trong phần `<head>` của HTML trả về từ máy chủ.

```html
<meta name="robots" content="noindex, follow">
```

- Áp dụng cho trang chính gian hàng, danh sách, danh mục con, sản phẩm, tìm kiếm, phân trang, biến thể, bộ lọc, sắp xếp, đường dẫn cũ và các URL thay thế hiển thị cùng nội dung. Kiểm tra cả thẻ SEO mặc định, header HTTP và cấu hình plugin để tránh lệnh mâu thuẫn.
- Loại URL của đối tác khỏi mọi nguồn tạo sitemap, kể cả sitemap con, sitemap ảnh liên quan riêng đến đối tác và bản đã cache. Tạo lại sitemap khi triển khai nếu cần. Không thêm quy tắc chặn thu thập các trang này trong `robots.txt`. Giữ các liên kết nội bộ thông thường có thể theo dõi.
- Phân biệt URL chào bán riêng của đối tác với URL sản phẩm chung của website. Không gắn `noindex` cho toàn bộ website, trang tìm kiếm chung, danh mục chung hoặc trang sản phẩm gốc chỉ vì có đối tác cùng bán.

**Khi gian hàng hết hạn hoặc bị khóa**

- Tất cả URL công khai riêng của gian hàng và mọi trang con trả mã **HTTP 404 thật ngay trong phản hồi máy chủ**, dùng mẫu 404 chung. Không chuyển hướng về trang chủ, trang đăng nhập hoặc trang gia hạn. Không trả mã 200 kèm giao diện báo lỗi. Điều này áp dụng cả khi tải lại trang, truy cập bằng liên kết cũ hoặc chủ shop mở URL công khai.
- Kiểm tra quyền công khai trước khi trả nội dung, chuyển hướng đường dẫn cũ, tạo tiêu đề, dữ liệu Open Graph, JSON-LD hoặc dữ liệu nhúng cho frontend. API công khai truy vấn trực tiếp tài nguyên không còn hiển thị phải trả 404, kể cả khi truy vấn bằng ID.
- Loại gian hàng và sản phẩm liên quan khỏi kết quả tìm kiếm nội bộ, gợi ý, trang chủ, danh sách chung, sản phẩm liên quan, bộ đếm, API danh sách và nguồn cấp công khai. Lọc trước khi đếm và phân trang. Kiểm tra lại kết quả từ chỉ mục tìm kiếm nếu chỉ mục chưa cập nhật.
- Không để cache trang, API, CDN hoặc service worker phục vụ trang cũ sau hạn. Giới hạn thời gian cache theo hạn còn lại hoặc bỏ cache các phản hồi phụ thuộc quyền bán khi cần. Xử lý cả cache 404 để gian hàng mở lại ngay sau khi gia hạn. Kiểm thử với cache đã được làm nóng.
- Kênh người bán vẫn cho chủ sở hữu đăng nhập, xem lý do ẩn, gia hạn và xử lý đơn cũ. Nếu cần xem trước nội dung nháp, dùng URL riêng có kiểm tra quyền. Không tạo tham số công khai để vượt qua kiểm tra hết hạn.

## 7. Quản lý bán hàng, giỏ hàng và đơn hàng

- Người bán có thể sửa hồ sơ, tạo và sắp xếp danh mục, thêm, sửa, nhân bản, lưu nháp, ẩn, hiện sản phẩm, cập nhật giá và tồn kho. Tận dụng trường mã hàng, ảnh, biến thể và thuộc tính sẵn có. Chỉ cho phép gán danh mục, ảnh riêng và biến thể hợp lệ của đúng gian hàng.
- Chặn mọi thao tác đọc hoặc thay đổi dữ liệu riêng của gian hàng khác tại backend, kể cả khi thay ID, slug, tham số lọc, danh sách ID thao tác hàng loạt hoặc dữ liệu gửi lên. Xác định chủ sở hữu từ phiên đăng nhập và quyền đã kiểm tra. Người mua chỉ xem được lịch sử đơn của chính mình.
- Trên trang sản phẩm, cho khách biết rõ tên gian hàng, giá, tình trạng hàng, lựa chọn biến thể, số lượng và đường dẫn về đúng gian hàng. Tìm trong gian hàng chỉ trả sản phẩm của gian hàng đó.
- Kiểm tra lại quyền bán khi thêm vào giỏ, mua ngay và ngay trước khi chốt đơn ở máy chủ. Nếu khách mở trang khi gian hàng còn hạn nhưng đặt hàng sau hạn, từ chối phần hàng đó, không thu tiền hoặc trừ kho cho phần không hợp lệ. Đánh dấu dòng trong giỏ là **Hiện không thể đặt mua** và cho phép xóa. Giữ các hàng hợp lệ khác, cập nhật lại tổng và yêu cầu khách xác nhận trước khi tiếp tục.
- Tận dụng luồng đặt hàng hiện có. Nếu hệ thống hỗ trợ nhiều người bán trong một lần mua, nhóm theo gian hàng và tách phần đơn, phí vận chuyển, tồn kho và quyền xem. Nếu chỉ hỗ trợ một người bán mỗi đơn, cho khách đặt từng nhóm riêng và giữ các nhóm còn lại trong giỏ. Không gộp dữ liệu riêng của nhiều đối tác vào một màn hình người bán.
- Nếu dự án chưa có luồng nhận đơn, triển khai tối thiểu quy trình gửi đơn chờ xác nhận và để người bán xử lý trong kênh quản lý. Phân biệt rõ việc gửi đơn với việc trả tiền. Không tự xây ví, chia tiền hoặc tự chuyển tiền cho đối tác.
- Đơn đã tạo hợp lệ trước khi hết hạn vẫn được theo dõi, giao, hủy, đổi trả hoặc hoàn tiền theo quyền và quy trình hiện có. Hết hạn không được xóa dữ liệu, tự hủy đơn hoặc thay đổi lịch sử giao dịch.

## 8. Thiết kế giao diện ưu tiên điện thoại

**Nền trắng, không dùng card.** Áp dụng cho gian hàng, danh mục, sản phẩm, đăng ký, quản lý và thanh toán. Không dùng các hộp nổi có bóng đổ, cụm ô thống kê, khối màu lớn, gradient hoặc banner trang trí cao chiếm màn hình. Không biến mỗi sản phẩm thành một khung riêng. Tổ chức nội dung bằng tiêu đề, cỡ chữ, đường kẻ mảnh, căn cột và khoảng cách có chủ đích. Dùng màu chủ đạo sẵn có cho nút chính, liên kết và trạng thái đang chọn. Chỉ bo nhẹ ở ảnh, nút và ô nhập liệu.

### Bố cục cần triển khai

| Màn hình | Tổ chức nội dung và thao tác nhanh |
| --- | --- |
| Trang gian hàng | Hàng đầu có nút quay lại, tên hoặc logo nhỏ, chia sẻ và giỏ hàng. Ngay dưới là ô tìm kiếm trong shop, thanh danh mục cuộn ngang và hàng lọc, sắp xếp. Đưa sản phẩm lên gần đầu màn hình. |
| Danh mục và tìm kiếm | Trên mobile dùng hai cột ảnh và chữ liền nền trắng, không khung bao. Nếu tên hoặc thông số dài, có chế độ danh sách hàng ngang. Tên tối đa hai dòng, giá dễ đọc, mã hàng nếu có và nút thêm nhanh. Giữ bộ lọc cùng vị trí cuộn khi quay lại. |
| Chi tiết sản phẩm | Ưu tiên ảnh, tên, giá, biến thể và tồn kho. Thanh dưới cố định có **Giỏ hàng**, **Thêm vào giỏ**, **Mua ngay**. Mở bảng chọn từ dưới màn hình khi cần chọn biến thể. Không tự chọn sai biến thể để thêm nhanh. |
| Kênh người bán | Dòng trạng thái ghi rõ hạn đến ngày giờ nào, nút **Gia hạn** luôn dễ tìm. Dùng thanh thao tác với **Thêm sản phẩm**, **Đơn mới**, **Danh mục**, **Xem shop**. Khi hết hạn, thay liên kết xem công khai bằng thông tin mở lại hoặc xem trước có quyền. |
| Quản lý sản phẩm | Danh sách hàng gọn gồm ảnh nhỏ, tên, giá, tồn và trạng thái. Cho sửa nhanh giá, tồn, ẩn/hiện và mở thao tác phụ như nhân bản, sao chép liên kết. Hỗ trợ chọn nhiều dòng với xác nhận khi cần. |
| Thanh toán | Hiển thị số tiền, hạn hiện tại, hạn dự kiến, quy tắc tính kỳ và một nút chính rõ nghĩa. Bên dưới là lịch sử giao dịch dạng hàng, có trạng thái đang chờ, thành công và thất bại. |
| Quản trị | Bảng tìm theo tên gian hàng, chủ sở hữu hoặc mã giao dịch. Lọc theo sắp hết hạn, đã hết hạn, đang hoạt động, bị khóa và chờ đối soát. Có lịch sử thao tác và xác nhận trước khi khóa, mở khóa hoặc ghi nhận tiền. |

### Yêu cầu khi thao tác thực tế

- Ở chiều rộng 360–430 px, ưu tiên lề ngang khoảng 12 px, khoảng cách phần tử 8–12 px và vùng chạm khoảng 44 × 44 px. Điều chỉnh theo giao diện hiện tại để tránh chạm nhầm. Tại 320 px vẫn phải đọc được giá và thao tác mua mà không cuộn ngang toàn trang.
- Đặt thao tác thường dùng trong tầm ngón tay. Chỉ giữ các nút quan trọng trên thanh cố định, gom thao tác phụ vào **Thêm** hoặc bảng trượt. Không xếp nhiều thanh cố định chồng nhau. Chừa khoảng an toàn ở đáy màn hình và kiểm tra khi bàn phím mở.
- Không hiển thị nút yêu thích, chat, gọi điện hoặc chia sẻ nếu chức năng tương ứng không hoạt động. Khi có hỗ trợ, đặt các nút này đúng ngữ cảnh. Có phản hồi sau thao tác, trạng thái đang tải, trống, lỗi và thử lại. Chặn bấm lặp trong lúc gửi dữ liệu.
- Desktop dùng chiều rộng nội dung sẵn có của website, tăng số cột phù hợp, giữ nền trắng và bố cục không card. Dùng nhãn dễ hiểu, hỗ trợ bàn phím, báo lỗi tại trường nhập và không dùng màu làm dấu hiệu duy nhất.
- Tối ưu ảnh theo kích thước hiển thị, dự trù chiều cao ảnh để hạn chế nhảy bố cục. Phân trang phía máy chủ, tránh truy vấn lặp theo từng sản phẩm. Không tải toàn bộ danh mục sản phẩm xuống điện thoại chỉ để lọc.

## 9. Kiểm thử nghiệm thu

Viết kiểm thử tự động theo bộ công cụ của dự án. Dùng đồng hồ giả lập cho các mốc ở mục 3. Dựng dữ liệu gồm website chính, hai đối tác A và B, mỗi bên có danh mục và sản phẩm. Thêm ít nhất một sản phẩm nháp, một sản phẩm đang ẩn và một đơn cũ. Kiểm tra các nhóm sau.

| Mã | Thao tác | Kết quả bắt buộc |
| --- | --- | --- |
| T01 | Gửi đăng ký hai lần đồng thời, sau đó đổi tên hoặc tạo lại | Không tạo trùng và không cấp thêm 7 ngày. |
| T02 | Kiểm tra ngay trước hạn, đúng hạn và sau hạn lần đầu khi tác vụ định kỳ chưa chạy | Trước hạn xem và mua được. Đúng hạn trở đi trả 404 và chặn đơn mới. |
| T03 | Trả tiền trong 7 ngày, gia hạn sớm, gia hạn muộn, kiểm tra cuối tháng, năm nhuận và qua năm | Khớp toàn bộ ví dụ mục 3. Không tự cộng ngày cũ hoặc thêm 7 ngày sau kỳ trả phí. |
| T04 | Giả lập giao dịch chờ, thất bại, sai tiền hoặc thông báo không xác minh được | Không thay đổi hạn hoặc mở gian hàng. |
| T05 | Gửi cùng một giao dịch thành công hai lần, xử lý đồng thời và gửi thông báo kỳ cũ sau kỳ mới | Một giao dịch tạo đúng một kỳ. Hạn mới nhất không bị lùi hoặc tăng sai. |
| T06 | Khóa A rồi ghi nhận thanh toán và thử mở khóa khi còn hạn hoặc đã hết hạn | Thanh toán không tự gỡ khóa. Mở khóa chỉ khôi phục công khai nếu còn hạn. |
| T07 | Làm nóng cache rồi cho A hết hạn, truy cập bằng URL chính, URL cũ, bộ lọc, phân trang, ID và API | Mọi tài nguyên riêng của A trả 404 thật. Không lộ nội dung trong HTML hoặc dữ liệu nhúng. B và website chính vẫn bình thường. |
| T08 | Gia hạn A sau khi đã nhận 404 | URL cũ hợp lệ hoạt động lại ngay. Sản phẩm nháp, đã ẩn và bị khóa giữ nguyên trạng thái. |
| T09 | Kiểm tra HTML gốc, header, sitemap tổng, sitemap con và sitemap cache khi A đang hoạt động và sau gia hạn | URL đối tác có `noindex, follow` và không xuất hiện trong sitemap. SEO của website chính không thay đổi. |
| T10 | Dùng tài khoản A thay ID để đọc, sửa, xóa sản phẩm, xem đơn, sửa hạn hoặc xác nhận tiền của B | Máy chủ từ chối, không trả dữ liệu riêng và không thay đổi dữ liệu của B. |
| T11 | Thêm hàng A và B vào giỏ, để A hết hạn trước lúc đặt | Không thu tiền hoặc trừ kho hàng A. Khách có thể xác nhận mua hàng B. Đơn cũ của A vẫn xử lý được. |
| T12 | Kiểm tra tìm kiếm, gợi ý, danh mục chung và sản phẩm có nhiều đối tác cùng bán | Loại đúng phần chào bán của A khi A hết hạn. Sản phẩm gốc và phần của B vẫn giữ nguyên. |
| T13 | Dùng trình duyệt kiểm tra ở 320, 360, 390, 430, 768 và 1440 px với tên dài, nhiều danh mục, giá lớn và bàn phím mở | Không tràn trang, không che nút, không dùng card. Hoàn thành được đăng ký, đăng sản phẩm, mua hàng và gia hạn. |

## 10. Bàn giao sau khi code

Chạy migration trên môi trường kiểm thử, kiểm thử tự động, kiểm tra build và xem giao diện ở các kích thước nêu trên khi môi trường hỗ trợ. Không thao tác với tiền thật hoặc dữ liệu sản xuất khi kiểm thử.

Khi hoàn tất, báo cáo ngắn gọn các phần đã sửa, đường dẫn để dùng thử từng vai trò, thay đổi cơ sở dữ liệu, lệnh triển khai và hoàn tác, cấu hình thanh toán, cache, tác vụ định kỳ nếu có. Liệt kê kết quả từng nhóm kiểm thử, ảnh chụp mobile nếu có thể và những phần chưa xác minh kèm lý do. Chỉ đánh dấu đạt cho những nội dung đã thực sự kiểm tra.
