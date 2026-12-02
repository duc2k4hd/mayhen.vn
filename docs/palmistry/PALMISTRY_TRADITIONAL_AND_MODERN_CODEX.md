# ĐẠI TOÀN THƯ XEM CHỈ TAY DÂN GIAN, CỔ THƯ Á ĐÔNG & ỨNG DỤNG HIỆN ĐẠI
## Mây Hẹn – The Art of Palmistry (Knowledge Codex v1.0)

> **Vai trò trong hệ thống Mây Hẹn (`/xem-chi-tay`)**:  
> Đây là **Kho Tri Thức Gốc** tổng hợp quy chuẩn xem chỉ tay dân gian Việt Nam, cổ thư Á Đông (*Ma Y Thần Tướng*, *Thần Tướng Toàn Biên*, *Khâm Định Cổ Kim Đồ Thư Tập Thành — Quyển 640*), trường phái cổ điển phương Tây (*Cheiro*, *Benham*) và ứng dụng tâm lý – nghề nghiệp – tài chính – hôn nhân thời nay.  
>
> **Cơ chế tiết kiệm token tuyệt đối (Zero-Waste Codex Retrieval)**:  
> Hệ thống **KHÔNG** gửi toàn bộ tài liệu dài này vào AI ở mỗi lượt xem. Thay vào đó, toàn bộ tri thức tại đây được chỉ mục hóa trong [`resources/knowledge/palmistry/codex-v1.json`](../../resources/knowledge/palmistry/codex-v1.json) và bảng `palmistry_rules`. Khi AI 1 đọc ảnh bàn tay thật và trả về cấu trúc hình học, máy lọc PHP [`PalmistryKnowledgeCodexService`](../../app/Services/Palmistry/PalmistryKnowledgeCodexService.php) chạy **0 token (< 3ms)** để rút trích đúng các khẩu quyết khớp 100% với bàn tay người dùng, rồi mới giao cho AI 2 biên tập thành sổ luận giải tự nhiên, chi tiết.

---

## PHẦN I. NGUYÊN LÝ NỀN TẢNG KHI XEM CHỈ TAY

### 1. Quy ước "Nam Tả Nữ Hữu" (Cổ điển Á Đông & Dân gian Việt Nam)
Các cụ thời xưa truyền lại nguyên tắc cốt lõi **Nam tả (tay trái), Nữ hữu (tay phải)**:
- **Tay Tiên Thiên** (*Tay trái của Nam, Tay phải của Nữ*): Biểu trưng cho khí chất bẩm sinh, phúc đức gốc rễ, tính nết tự nhiên khi chưa chịu nhiều va chạm đời sống, cũng như xu hướng giai đoạn tiền vận (trước 30 tuổi).
- **Tay Hậu Thiên** (*Tay phải của Nam, Tay trái của Nữ*): Biểu trưng cho sự chuyển hóa sau khi trưởng thành, thành quả từ nỗ lực, môi trường sống, hôn nhân và hướng đi trung – hậu vận (từ 30 tuổi trở đi).
- **Khẩu quyết dân gian**: *"Tiên thiên định gốc, hậu thiên định quả"* — bàn tay Tiên thiên đẹp nhưng Hậu thiên rối thì dễ chủ quan mà hao lực; Tiên thiên mộc mạc nhưng Hậu thiên sắc nét, vươn lên thì là tướng người càng có tuổi càng vững vàng, tự tay gây dựng cơ nghiệp.

### 2. Quy ước "Tay Thuận – Tay Không Thuận" (Ứng dụng Hiện đại)
Khoa học tâm lý và chỉ tay hiện đại đối chiếu song song theo cơ chế bán cầu não & thói quen vận động:
- **Tay Thuận (Tay Chủ Động)**: Phản ánh hiện tại, lối suy nghĩ thực tế, cách xử lý công việc, các mối quan hệ đang diễn ra và tương lai gần mà người xem đang tự kiến tạo.
- **Tay Không Thuận (Tay Nền Tảng)**: Phản ánh thế giới nội tâm, bản năng cảm xúc, nhu cầu sâu kín và những phẩm chất tiềm ẩn chưa dùng hết.

### 3. Bảng phối hợp 4 trạng thái Hồ sơ Người xem
| Trường hợp | Góc nhìn Dân gian (Nam tả nữ hữu) | Góc nhìn Hiện đại (Tay thuận) | Trọng tâm luận giải |
|---|---|---|---|
| **Nam · Thuận phải · Xem tay phải** | Tay Hậu thiên | Tay Chủ động | Tập trung mạnh vào **hiện tại, sự nghiệp đang xây dựng, khả năng bứt phá tự thân** và bài học từ 30 tuổi trở đi. |
| **Nam · Thuận phải · Xem tay trái** | Tay Tiên thiên | Tay Nền tảng | Tập trung vào **khí chất gốc, tài năng bẩm sinh, nội tâm sâu kín** và nền tảng gia đình. |
| **Nữ · Thuận phải · Xem tay phải** | Tay Tiên thiên | Tay Chủ động | Thể hiện **sự đồng nhất cao giữa bản chất gốc và hành động hiện tại** — người sống thật với chính mình. |
| **Nữ · Thuận phải · Xem tay trái** | Tay Hậu thiên | Tay Nền tảng | Phản ánh **đời sống cảm xúc sâu bên trong, duyên gia đạo và sự chuyển hóa qua trải nghiệm**. |
| *(Trường hợp thuận tay trái)* | Áp dụng đúng quy tắc đảo chiếu tương ứng | Đảo Tay Chủ động sang tay trái | Đặc biệt lưu ý người thuận tay trái thường giàu trực giác, tư duy khác biệt và sức sáng tạo nổi bật. |

---

## PHẦN II. HÌNH DÁNG BÀN TAY & NGŨ HÀNH THỦ TƯỚNG

Dựa trên tỷ lệ chiều rộng/chiều dài lòng bàn tay (`palm_aspect_ratio`) và độ mở các gò:

1. **Bàn tay Vuông – Chắc (Hành Thổ / Hành Kim — `aspect >= 0.88`)**:
   - **Các cụ xưa gọi**: *Thủ phương chưởng hậu* (tay vuông lòng dày) — tướng người giữ chữ tín, làm ăn chắc chắn, nói được làm được, hợp tích lũy bền bỉ.
   - **Thời nay**: Hợp quản trị vận hành, kỹ thuật, tài chính, bất động sản, xây dựng hệ thống hoặc kinh doanh dựa trên uy tín lâu dài.
   - **Điểm cần lưu ý**: Đôi khi hơi cứng nhắc trước thay đổi đột ngột, dễ ôm việc vì ngại giao cho người khác.
2. **Bàn tay Cân đối – Hài hòa (Hành Hỏa / Trung dung — `0.76 <= aspect < 0.88`)**:
   - **Các cụ xưa gọi**: *Chưởng chính hình hòa* — người linh hoạt, biết cương biết nhu, dung hòa được lý trí và tình cảm.
   - **Thời nay**: Dễ thích nghi đa môi trường, hợp điều phối nhóm, kinh doanh dịch vụ, tư vấn, giáo dục, truyền thông hoặc quản lý dự án.
   - **Điểm cần lưu ý**: Vì nhiều thứ đều làm được nên đôi lúc phân tán mục tiêu nếu không chọn 1 mũi nhọn chính.
3. **Bàn tay Thuôn dài – Thanh thoát (Hành Mộc / Hành Thủy — `aspect < 0.76`)**:
   - **Các cụ xưa gọi**: *Thủ trường chỉ tú* (tay dài ngón thanh) — tướng người tinh tế, nhạy cảm, giàu trực giác, có khiếu thẩm mỹ và chiều sâu nội tâm.
   - **Thời nay**: Hợp sáng tạo nội dung, thiết kế, nghệ thuật, công nghệ tư duy, nghiên cứu, trị liệu tinh thần hoặc kinh doanh sản phẩm đòi hỏi gu thẩm mỹ.
   - **Điểm cần lưu ý**: Dễ suy nghĩ nhiều về đêm, nhạy cảm trước lời nói xung quanh, cần kỷ luật tài chính và lịch nghỉ ngơi đều đặn.

---

## PHẦN III. TAM TÀI VĂN — 3 ĐƯỜNG CHỈ TAY CỐT LÕI

### 1. Đường Sinh Đạo (Địa Văn / Sinh Mệnh)
*Vị trí: Khởi giữa gốc ngón cái và ngón trỏ, vòng cung ôm lấy gò Kim Tinh hướng xuống cổ tay.*

- **Khẩu quyết các cụ xưa**: Địa Văn chủ về **gốc rễ, sinh lực, gia đạo, nền tảng vật chất và sự bền bỉ đường dài** (tuyệt đối không đồng nhất đường ngắn với đoản thọ — cổ thư ghi rõ: *"Sinh văn đoản nhi thâm, khí túc nhi bền"*).
- **Sinh Đạo dài, cong rộng ôm gọn gò Kim Tinh (`LONG + CURVED`)**:
  - *Xưa*: Khí huyết dồi dào, lòng rộng rãi, trọng tình gia đình, có sức chịu đựng bền bỉ qua sóng gió.
  - *Nay*: Sức bền công việc tốt, hợp cuộc đua đường dài, dễ tạo cảm giác an toàn cho người thân và cộng sự.
- **Sinh Đạo chạy thẳng hoặc ôm hẹp sát ngón cái (`STRAIGHT` hoặc `SHORT`)**:
  - *Xưa*: Tính nết kín đáo, tiết kiệm năng lượng, tự lập cao, không thích phô trương.
  - *Nay*: Làm việc tập trung theo từng đợt ngắn hiệu quả cao, nhưng dễ kiệt sức nếu ôm quá nhiều việc cùng lúc; cần quản trị nhịp nghỉ ngơi khoa học.
- **Sinh Đạo có đoạn gián đoạn / chuyển nhịp (`POSSIBLY_INTERRUPTED`)**:
  - *Xưa*: Dấu hiệu *"dịch mã – biến thiên"* — thay đổi môi trường sống, chuyển nơi ở, đổi lối làm ăn hoặc bước sang chương mới của cuộc đời.
  - *Nay*: Thường ứng với giai đoạn chuyển việc, khởi nghiệp, lập gia đình hoặc tự tái cấu trúc lối sống; không phải điềm xấu mà là lời nhắc chuẩn bị đệm tài chính & tinh thần khi chuyển giao.
- **Sinh Đạo có nhánh rẽ (`branching = VISIBLE`)**:
  - Nhánh hướng lên: Ý chí vươn lên, mốc nỗ lực đem lại thành quả rõ rệt.
  - Nhánh hướng xuống / tỏa gần cổ tay: Hay đi xa, có duyên công tác/lập nghiệp xa quê, hoặc giai đoạn cần tiết chế hao tổn sức lực.
- **Ước lượng mốc giai đoạn (Lưu niên tham khảo)**: Phần đầu gần ngón trỏ ứng tuổi trẻ (~18–28), đoạn giữa vòng cung ứng giai đoạn gây dựng (~28–45), đoạn gần cổ tay ứng giai đoạn chín muồi (~45 trở đi).

### 2. Đường Trí Đạo (Nhân Văn / Học Vấn & Tư Duy)
*Vị trí: Khởi gần điểm đầu Sinh Đạo, vắt ngang giữa lòng bàn tay hướng về cạnh ngoài.*

- **Khẩu quyết các cụ xưa**: Nhân Văn chủ về **trí tuệ, bản lĩnh xử thế, cách kiếm cơm và năng lực xoay chuyển nghịch cảnh**.
- **Trí Đạo chạy thẳng ngang (`STRAIGHT`)**:
  - *Xưa*: Đầu óc tỉnh táo, trọng thực tế, phân minh phải trái, không dễ bị lời hoa mỹ dẫn dụ.
  - *Nay*: Rất hợp quản trị, tài chính, kinh doanh thực chiến, kỹ thuật, luật, vận hành. Giỏi ra quyết định dựa trên số liệu và hiệu quả thực tế.
  - *Điểm mù*: Đôi lúc quá thẳng thắn khiến người thân cảm thấy khô khan; nên mềm lại một nhịp trong chuyện gia đình.
- **Trí Đạo uốn cong mềm về gò Thái Âm (`CURVED` hoặc `MIXED`)**:
  - *Xưa*: Người giàu mưu lược, đa tài, có óc tưởng tượng phong phú, tinh ý và dễ thấu cảm lòng người.
  - *Nay*: Rất mạnh về sáng tạo, marketing, thương hiệu, thiết kế, cố vấn, kinh doanh lấy cảm xúc khách hàng làm trọng tâm.
  - *Điểm mù*: Dễ cả nghĩ, tự tạo áp lực tinh thần khi mọi việc chưa rõ ràng.
- **Trí Đạo dài vs ngắn (`LONG` / `SHORT`)**:
  - *Dài*: Thích tìm hiểu tận gốc vấn đề, suy xét đa chiều, hợp việc đòi hỏi chiến lược dài hạn; dễ bị "nghĩ quá nhiều rồi chần chừ".
  - *Ngắn gọn*: Phản xạ nhanh, thực dụng, ghét rườm rà, hợp xử lý nhanh và hành động tức thì; cần kiểm tra kỹ chi tiết trước khi ký kết/đầu tư lớn.
- **Trí Đạo phân nhánh (`branching = VISIBLE` — dân gian gọi "đuôi cá / nhánh song tài")**:
  - *Xưa*: Một đầu hai tay nghề, biết nhìn việc từ cả góc thực tế lẫn góc nhân tình.
  - *Nay*: Rất hợp vừa làm chuyên môn vừa kinh doanh riêng, hoặc làm nghề kết nối giữa kỹ thuật và khách hàng.
- **Trí Đạo gián đoạn (`POSSIBLY_INTERRUPTED`)**:
  - *Xưa & Nay*: Dấu hiệu giai đoạn thay đổi tư duy mạnh mẽ, chuyển hướng nghề nghiệp hoặc đang bị quá tải thông tin, thiếu tập trung.
- **Mối quan hệ điểm khởi đầu Trí Đạo & Sinh Đạo (Tính bằng hình học 0-token)**:
  - **Gắn liền đoạn đầu**: Người cẩn trọng, hiếu nghĩa, coi trọng sự an toàn và ý kiến gia đình; tiến chậm mà chắc, chỉ cần mạnh dạn hơn khi cơ hội chín muồi.
  - **Tách rời rõ rệt**: Người độc lập sớm, dám nghĩ dám làm, có chính kiến mạnh, không thích bị sắp đặt; dễ bứt phá sớm nhưng cần lắng nghe lời khuyên khách quan để tránh nóng vội.

### 3. Đường Tâm Đạo (Thiên Văn / Tình Cảm & Đạo Nghĩa)
*Vị trí: Chạy ở phần trên lòng bàn tay, dưới gốc 4 ngón tay từ cạnh ngoài vào trong.*

- **Khẩu quyết các cụ xưa**: Thiên Văn chủ về **tâm tính, duyên nợ, cách đối nhân xử thế và độ ấm lạnh trong tình cảm gia đạo**.
- **Tâm Đạo cong mềm vươn lên (`CURVED`)**:
  - *Xưa*: Người trọng tình nghĩa, yêu hết lòng, ấm áp, sống có trước có sau và đặt nhiều kỳ vọng đẹp vào tình yêu.
  - *Nay*: Trong tình yêu và hôn nhân là người giàu quan tâm, thích sự lãng mạn chân thành; dễ chạnh lòng nếu đối phương vô tâm hoặc ít nói lời yêu thương.
- **Tâm Đạo chạy thẳng (`STRAIGHT`)**:
  - *Xưa*: Tình cảm điềm tĩnh, chín chắn, không bốc đồng, yêu bằng hành động và trách nhiệm hơn là lời nói hoa mỹ.
  - *Nay*: Rất đáng tin cậy trong hôn nhân lâu dài, giữ được sự bình tĩnh khi có mâu thuẫn; cần học cách chia sẻ cảm xúc thành lời để người thương không hiểu lầm là lạnh nhạt.
- **Tâm Đạo phân nhánh (`branching = VISIBLE` — nhánh vươn lên / đuôi phượng)**:
  - *Xưa*: Có duyên giao tiếp, dễ được lòng người xung quanh, biết cân bằng giữa lý trí và trái tim.
  - *Nay*: Hợp xây dựng mối quan hệ vừa là bạn đời vừa là tri kỷ đồng hành; nếu có nhiều nhánh rẽ lộn xộn thì dễ nhạy cảm và hay suy diễn khi thiếu minh bạch.
- **Tâm Đạo gián đoạn (`POSSIBLY_INTERRUPTED`)**:
  - *Xưa & Nay*: Từng hoặc đang trải qua giai đoạn cảm xúc lên xuống thất thường, mang theo bài học từ những kỳ vọng cũ; lời khuyên cốt lõi là chữa lành ranh giới cảm xúc và đối thoại thẳng thắn, không giữ im lặng chịu đựng.

---

## PHẦN IV. CÁC ĐƯỜNG PHỤ QUYẾT ĐỊNH SỰ NGHIỆP, TÀI LỘC & HÔN NHÂN

### 4. Đường Vận Mệnh (Ngọc Trụ Văn / Sự Nghiệp)
- **Hiện rõ, chạy liền mạch (`CLEAR + CONTINUOUS`)**:
  - *Xưa*: Gọi là *Ngọc Trụ thông thiên* — người có chí hướng sớm, tự lập, biết mình muốn gì và bền bỉ đi theo trục sự nghiệp rõ ràng.
  - *Nay*: Dễ xây dựng chuyên môn sâu hoặc thương hiệu cá nhân vững chắc; càng kiên trì 3–5 năm trong một lĩnh vực càng dễ hái quả lớn.
- **Hiện rõ nhưng đứt khúc / chuyển hướng (`POSSIBLY_INTERRUPTED`)**:
  - *Xưa*: Cuộc đời có 1–2 lần "đổi bến đò" — đổi nghề, đổi môi trường hoặc tách ra làm riêng, sau bước ngoặt lại mở ra trang mới sáng hơn.
  - *Nay*: Rất phổ biến ở thế hệ hiện đại làm đa ngành hoặc chuyển việc để nâng tầm thu nhập; điều quan trọng là tích lũy kỹ năng chuyển giao và quỹ dự phòng 6 tháng.
- **Có nhánh rẽ (`branching = VISIBLE`)**:
  - *Xưa & Nay*: Có cơ hội mở thêm nguồn thu tay trái hoặc kết hợp công việc chính với dự án riêng; chú ý tránh dàn trải làm loãng công lực.
- **Không thấy rõ đường Vận Mệnh**:
  - *Các cụ xưa giải thích rất rõ*: Không có Ngọc Trụ Văn **không phải là không có sự nghiệp**, mà là tướng người **không thích bị đóng khung một lối đi cố định**, cuộc sống linh hoạt, tự do lựa chọn, hợp kinh doanh tự chủ, nghề tự do hoặc làm nhiều vai trò khác nhau theo từng giai đoạn.

### 5. Đường Thái Dương (Danh Vọng, Quý Nhân & Sức Hút)
- *Xưa*: Gọi là *Thành Công Văn / Quý Nhân Văn* — tăng thêm ánh sáng cho đường Vận Mệnh, đi đâu cũng dễ có người nâng đỡ, tạo được uy tín và sức hút tự nhiên.
- *Nay*: Dấu hiệu rất đẹp cho người làm thương hiệu cá nhân, kinh doanh dịch vụ, lãnh đạo đội nhóm, nghệ thuật hoặc bất kỳ nghề nào cần niềm tin của khách hàng. Khi gặp khó thường có bạn bè/đối tác giới thiệu cơ hội đúng lúc.

### 6. Đường Thủy Tinh (Tài Vận & Nhạy Bén Kinh Doanh)
- *Xưa*: Gọi là *Thương Mại Văn / Tài Vận Văn* — chủ về tài ăn nói, đầu óc tính toán nhanh, biết xoay đồng vốn và nhìn ra nhu cầu thị trường.
- *Nay*: Hợp kinh doanh, bán hàng, đàm phán, tài chính, quản lý dòng tiền. Nếu đường chạy rõ mà không đứt đoạn cho thấy khả năng biến ý tưởng thành thu nhập thực tế khá tốt.

### 7. Đường Hôn Nhân & Gắn Kết (Tình Duyên & Gia Đạo)
- *Xưa*: Nằm ở cạnh tay dưới gốc ngón út — cổ thư nhấn mạnh phải **xem chung với Đường Tâm Đạo và Gò Kim Tinh**, tuyệt đối không chỉ đếm số vạch mà phán số lần cưới hỏi.
- *Đường rõ, liền mạch*: Xu hướng trân trọng sự gắn bó bền lâu, khi đã chọn bạn đời thường chung thủy và sẵn sàng vun vén tổ ấm.
- *Có phân nhánh / nhiều nét mảnh*: Tâm hồn nhạy cảm, cần người bạn đời biết lắng nghe và đồng hành về mặt tinh thần; gia đạo êm ấm nhất khi cả hai giữ thói quen nói chuyện cởi mở về tài chính, thời gian và kỳ vọng sống.

---

## PHẦN V. BÁT QUÁI — 8 VÙNG GÒ LÒNG BÀN TAY

1. **Gò Mộc Tinh** *(dưới ngón trỏ)*: Khát vọng vươn lên, lòng tự trọng, tố chất dẫn dắt và mong muốn làm chủ cuộc sống.
2. **Gò Thổ Tinh** *(dưới ngón giữa)*: Sự điềm tĩnh, tính kỷ luật, tinh thần trách nhiệm và chiều sâu suy tư.
3. **Gò Thái Dương** *(dưới ngón áp út)*: Gu thẩm mỹ, sức hút cá nhân, sự lạc quan và khả năng được công nhận.
4. **Gò Thủy Tinh** *(dưới ngón út)*: Khả năng giao tiếp, xoay xở linh hoạt, thương mại và nắm bắt tâm lý người đối diện.
5. **Gò Kim Tinh** *(vùng gốc ngón cái)*: Nguồn sinh lực, tình yêu gia đình, sự ấm áp và sức hấp dẫn tự nhiên.
6. **Gò Thái Âm** *(cạnh dưới phía đối diện ngón cái)*: Trực giác, óc sáng tạo, cảm hứng nghệ thuật và duyên đi xa.
7. **Gò Hỏa Tinh Dương & Hỏa Tinh Âm**: Dũng khí khởi đầu (Hỏa Tinh Dương) và sức bền chịu áp lực, nhẫn nại đi đến cuối cùng (Hỏa Tinh Âm).
8. **Bình Nguyên Hỏa Tinh** *(lõm giữa lòng bàn tay — Minh Đường)*: Trong tướng pháp Á Đông, lòng bàn tay có độ lõm tự nhiên gọi là *"Minh Đường tụ thủy"* — biểu trưng cho khả năng tụ tài, giữ được thành quả sau khi làm ra.

---

## PHẦN VI. CÁC TỔ HỢP & DẤU HIỆU ĐẶC BIỆT (PHÁT HIỆN HÌNH HỌC 0-TOKEN)

1. **Tổ Hợp Chữ M Truyền Thống** *(Sinh Đạo + Trí Đạo + Vận Mệnh + Tâm Đạo cùng hiện rõ và liên kết tự nhiên)*:
   - *Dân gian & Cổ điển*: Rất được trân trọng — biểu trưng cho người hội tụ đủ 4 trụ cột: **Sức bền (Sinh Đạo) + Tư duy (Trí Đạo) + Chí hướng (Vận Mệnh) + Chữ tình (Tâm Đạo)**.
   - *Thời nay*: Có trực giác nhìn người và nhìn việc khá nhạy, không hợp làm qua loa; thường phát triển mạnh nhất từ giai đoạn sau 28–30 tuổi khi đủ trải nghiệm để tự chủ công việc.
2. **Tam Giác Tài Lộc / Két Giữ Tiền** *(Trí Đạo + Vận Mệnh + Thủy Tinh cùng hiện rõ giao hội vùng trung tâm)*:
   - *Dân gian*: Gọi là *"Tài Khố"* — dấu hiệu người biết kiếm tiền bằng cái đầu tỉnh táo và biết giữ của, ít tiêu xài bốc đồng.
   - *Thời nay*: Hợp tích sản dài hạn, quản trị tài chính có kế hoạch; lưu ý giữ dòng tiền minh bạch và tránh đầu tư theo phong trào.
3. **Tổ Hợp Lý Trí – Cảm Xúc (Phối hợp Trí Đạo & Tâm Đạo)**:
   - *Trí Đạo thẳng + Tâm Đạo cong*: Bên ngoài tỉnh táo, làm việc nguyên tắc, nhưng bên trong sống rất tình cảm và hết lòng với người thân.
   - *Trí Đạo cong + Tâm Đạo cong*: Tâm hồn tinh tế, giàu cảm xúc và sáng tạo; cần rèn thêm khung kỷ luật thời gian & ranh giới cảm xúc để không tự làm mình mệt.
   - *Trí Đạo thẳng + Tâm Đạo thẳng*: Rất bản lĩnh, thực tế, nói ít làm nhiều, là chỗ dựa vững vàng cho gia đình; nên chủ động bày tỏ sự ấm áp nhiều hơn.
4. **Dấu Hiệu Cần Chú Ý — "Đang Gặp Nút Thắt Gì Ở Giai Đoạn Này?"**:
   - *Đường Vận Mệnh hoặc Trí Đạo có đoạn gián đoạn*: Dễ đang ở ngã rẽ chuyển hướng công việc, hoặc trong đầu đang có quá nhiều dự định cùng lúc khiến năng lượng bị chia nhỏ.
   - *Đường Tâm Đạo nhiều nhánh / chuyển nhịp*: Dễ đang vướng tâm lý kỳ vọng cao nhưng ngại nói thẳng, dẫn đến tự suy diễn hoặc mệt mỏi cảm xúc.
   - *Đường Sinh Đạo mảnh / chuyển nhịp*: Nhịp sống gần đây dễ bị căng thẳng, thiếu giấc ngủ sâu hoặc ôm nhiều trách nhiệm cho gia đình/công việc hơn sức chịu tải.
   - *Gắn liền Sinh Đạo – Trí Đạo quá chặt*: Đôi khi đang chần chừ trước một quyết định lớn vì sợ rủi ro hoặc ngại làm người xung quanh lo lắng.
   - *Tách rời Sinh Đạo – Trí Đạo rộng*: Đôi khi đang nóng ruột muốn thấy kết quả nhanh, dễ bỏ qua bước kiểm chứng chậm mà chắc.

---

## PHẦN VII. BỘ KHUNG 5 CHUYÊN ĐỀ THỰC TIỄN TRONG MỖI BÁO CÁO

Mọi bản luận giải tại Mây Hẹn phải trả lời thấu đáo, bằng ngôn ngữ đời thường dễ hiểu (tuyệt đối không chèn mã kỹ thuật `F001`, `CLEAR`, `Rule ID`...), 5 câu hỏi khách hàng quan tâm nhất:

1. **Tính cách gốc & Khí chất riêng** (đối chiếu đúng Nam/Nữ, Tay thuận, Nam tả nữ hữu, Hình dáng bàn tay).
2. **Công việc, Sự nghiệp & Tài chính thời nay** (điểm mạnh kiếm tiền, môi trường/vai trò hợp, cách giữ tiền tránh hao hụt).
3. **Tình yêu, Hôn nhân & Gia đạo** (cách yêu, kiểu người đồng điệu, điểm dễ va chạm và cách giữ hòa khí).
4. **Nút thắt / Vấn đề dễ gặp hiện tại** (chỉ thẳng điều dễ làm bạn mệt mỏi, phân tâm hoặc chững lại dựa trên đường nét thật).
5. **Lời khuyên hành động thiết thực** (3–5 việc cụ thể, văn minh, tích cực có thể áp dụng ngay cho công việc, tài chính và tình cảm).

---

## PHẦN VIII. NGUYÊN TẮC AN TOÀN & ĐẠO ĐỨC BẮT BUỘC

- Tôn trọng truyền thống văn hóa xem chỉ tay của các cụ xưa, nhưng diễn giải văn minh, nhân văn, hướng người đọc tới sự chủ động hoàn thiện bản thân.
- **Cấm tuyệt đối**: Chẩn đoán bệnh lý y khoa, phán tuổi thọ/chết chóc, khẳng định chắc chắn ly hôn/ngoại tình, xúi chia tay/hủy hôn, cổ xúy mua bùa/vật phẩm giải hạn, hay hứa hẹn trúng số/làm giàu chắc chắn.
- Mọi kết quả chỉ dựa trên đường nét thực sự quan sát được từ ảnh đã xác thực CV; vùng nào ảnh mờ phải nói thật là chưa đủ độ rõ.
