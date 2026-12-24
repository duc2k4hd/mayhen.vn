{{-- Nhập / Xuất Excel kho kiến thức đang chạy (xử lý .xlsx ngay trên trình duyệt) --}}
<dialog id="mayhenKnowledgeExcel" class="mayhen_admin_ai_excel"
    data-rows-url="{{ route('admin.ai_chatbot.excel.rows') }}"
    data-lookup-url="{{ route('admin.ai_chatbot.excel.lookup') }}"
    data-import-url="{{ route('admin.ai_chatbot.excel.import') }}"
    data-columns='@json(\App\Services\Chatbot\KnowledgeExcelService::COLUMNS)'
    data-categories='@json($categories)'
    aria-labelledby="mayhenKnowledgeExcelTitle">
    <div class="mayhen_admin_ai_excel_head">
        <h2 id="mayhenKnowledgeExcelTitle" class="mayhen_admin_ai_card_title">Nhập / Xuất Excel</h2>
        <button type="button" class="mayhen_admin_ai_btn mayhen_admin_ai_btn_ghost" data-excel-close>Đóng</button>
    </div>

    <section class="mayhen_admin_ai_excel_section">
        <h3>Xuất file</h3>
        <p>Chọn cột cần xuất. Cột ID luôn có để khi nhập lại biết dòng nào cần cập nhật.</p>
        <div class="mayhen_admin_ai_excel_columns" data-excel-export-columns></div>
        <div class="mayhen_admin_ai_excel_actions">
            <button type="button" class="mayhen_admin_ai_btn mayhen_admin_ai_btn_primary" data-excel-export>Xuất toàn bộ (.xlsx)</button>
            <button type="button" class="mayhen_admin_ai_btn mayhen_admin_ai_btn_ghost" data-excel-template>Tải file mẫu</button>
        </div>
    </section>

    <section class="mayhen_admin_ai_excel_section">
        <h3>Nhập file</h3>
        <p>Dòng có ID: cập nhật đúng những ô đã đổi. Dòng để trống ID: thêm mới. Cột được nhận theo tên, không cần đúng thứ tự.</p>
        <input type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" aria-label="Chọn file Excel .xlsx">
        <div class="mayhen_admin_ai_excel_columns" data-excel-import-columns></div>
        <label class="mayhen_admin_ai_excel_option">
            <input type="checkbox" data-excel-clear-empty>
            Xóa giá trị đang có khi ô trong file để trống (mặc định: giữ nguyên)
        </label>
        <div class="mayhen_admin_ai_excel_actions">
            <button type="button" class="mayhen_admin_ai_btn mayhen_admin_ai_btn_primary" data-excel-apply hidden></button>
        </div>
    </section>

    <progress hidden></progress>
    <p class="mayhen_admin_ai_excel_status" data-excel-status aria-live="polite"></p>
    <div class="mayhen_admin_ai_excel_errors" data-excel-errors hidden>
        <ul></ul>
    </div>
</dialog>
