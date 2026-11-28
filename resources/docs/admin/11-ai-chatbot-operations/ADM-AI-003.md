---
id: ADM-AI-003
title: "Autonomous Intelligence Engine V4: Giáo Án 18 Học Phần (144 Chủ Đề), AI Observatory & Intelligence Radar"
category: "Trợ lý AI & Kiểm thử Pipeline"
summary: "Hướng dẫn quản trị Bộ não AI Tự học V4 ngay trong Trung tâm Trợ lý AI (/admin/ai-chatbot?tab=learning), giám sát AI Observatory (/admin/ai-observatory) và Radar Trí Tuệ Vận Hành (/admin/intelligence/radar): học liên tục theo ngân sách token/tiền ngày, giáo án 18 Học phần (144 Chủ đề) phủ kín 10 công cụ văn hóa & ngành cưới, kiểm định 8 cổng và duyệt Atomic Claims."
reader: "PER-ADM-01 (Quản trị viên Hệ thống & Vận hành AI)"
order: 3
updated_at: "2026-11-28"
tags: [admin, ai-brain-v4, autonomous-learning, curriculum, atomic-claims, ai-observatory, intelligence-radar]
mapped_page: "ADM-AI-KNOWLEDGE-PAGE"
mapped_route: "admin.ai_chatbot.index"
risk_level: "MEDIUM"
required_role: "admin"
---

# Autonomous Intelligence Engine V4: Giáo Án 18 Học Phần (144 Chủ Đề), AI Observatory & Intelligence Radar

> [!IMPORTANT]
> **Route màn hình chính:** `GET /admin/ai-chatbot?tab=learning` (Bộ não Tự học V4), `GET /admin/ai-observatory` (Đài Quan Sát AI & Token) và `GET /admin/intelligence/radar` (Radar Trí Tuệ Vận Hành).

![Giao diện Bộ não AI Tự học V4 và Giáo án 18 Học phần trên Admin](/assets/client/docs/images/admin/11-ai-chatbot-operations/adm-ai-003-step-1.png)
*Tab Tự học & Duyệt tri thức (`/admin/ai-chatbot?tab=learning`): Điều chỉnh ngân sách token/ngày, giáo án 18 Học phần (144 chủ đề) và hàng đợi duyệt tri thức.*

---

## 1. Cách Hệ Thống Tự Học Liên Tục Vận Hành

- **Cron mỗi phút**: Worker nền kiểm tra điều kiện an toàn, chọn chủ đề ưu tiên theo chỉ số `last_researched_at` hoặc lỗ hổng tri thức người dùng thực tế (`AiKnowledgeGap`).
- **Chế độ Continuous Learning**: Chừng nào ngân sách Token & Chi phí ngày (cấu hình trực tiếp tại `/admin/ai-chatbot`) vẫn còn, hệ thống tự xoay vòng học đều toàn bộ các chủ đề theo `last_researched_at` mà không ngủ chờ `next_research_at`. Khi chạm hạn mức ngày, worker tự dừng an toàn đến ngày hôm sau.
- **Tài liệu Giáo án Chuẩn hóa**: Tệp [docs/AI_AUTONOMOUS_CURRICULUM_V4.md](file:///d:/Project/Laravel/mayhen.vn/docs/AI_AUTONOMOUS_CURRICULUM_V4.md) quy định **18 Học phần (144 Chủ đề)** bao phủ **10 Công cụ** (*Gia Phả, Kinh Dịch, Tử Vi Nam Phái, Thần Số Học, Tarot, Lịch Âm UTC+7, Bát Tự, Cao Ly Đầu Hình, Xem Ngày & Tổ Chức Cưới, MBTI & Big Five*), Luật 91/2025 & Chuẩn Mây Hẹn (50/50 không tự chọn mã nhóm, không % giả, 6/7/8/10 section).

![Chi tiết danh sách tri thức Atomic Claims chờ duyệt và lịch sử tự học](/assets/client/docs/images/admin/11-ai-chatbot-operations/adm-ai-003-step-2.png)
*Bảng kiểm duyệt tri thức thu thập & các yêu cầu Atomic Claims chờ Admin xác nhận trước khi nạp vào kho RAG/BM25.*

## 2. Kiểm Định 8 Cổng & Quy Trình Admin Duyệt Tri Thức

1. Mọi câu tri thức sinh ra (**Atomic Claim**) phải đi qua **8 lớp kiểm tra** (*chống bịa công thức, chống dùng chuẩn Bắc Phái sai cho Tử Vi Nam Phái, chống ép Thể-Dụng Mai Hoa cho 3 đồng xu, chống % hợp nhau giả, chống lộ PII, kiểm tra độ trùng lặp vector/BM25*).
2. Tạm dừng khẩn cấp toàn bộ học nền (không ảnh hưởng Chatbot khách hàng): bật nút **PAUSE ALL AI LEARNING** trong `/admin/ai-chatbot`.
3. Dữ liệu chỉ được đưa lên Chatbot thực tế khi Admin bấm **Duyệt (Promote)** — đảm bảo 100% độ tin cậy học thuật và nghiệp vụ.

## 3. AI Observatory (`/admin/ai-observatory`) & Intelligence Radar (`/admin/intelligence/radar`)

![Đài Quan Sát AI Observatory theo dõi chi phí token và độ trễ mô hình](/assets/client/docs/images/admin/11-ai-chatbot-operations/adm-ai-003-step-3.png)
*AI Observatory (`/admin/ai-observatory`): Giám sát chi tiêu token theo ngày/từng tính năng, tỷ lệ cache hit và trạng thái nhà cung cấp AI.*

![Trung tâm Radar Trí Tuệ Vận Hành phân tích tín hiệu toàn hệ thống](/assets/client/docs/images/admin/11-ai-chatbot-operations/adm-ai-003-step-4.png)
*Intelligence Radar (`/admin/intelligence/radar`): Cảnh báo sớm biến động đơn hàng, độ trễ bất thường và nhu cầu chủ đề từ khách hàng.*
