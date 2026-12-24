/**
 * Mây Hẹn Admin — Nhập / Xuất Excel kho kiến thức đang chạy.
 * Trình duyệt tự tạo và đọc .xlsx; khi nhập chỉ gửi lên server những ô thực sự thay đổi.
 */
import { createXlsxWriter, readXlsxRows } from '../lib/xlsx-lite.js';

const LOOKUP_SIZE = 2000;
const IMPORT_SIZE = 500;
const MAX_SHOWN_ERRORS = 100;

const root = document.getElementById('mayhenKnowledgeExcel');

const init = () => {
    const columns = JSON.parse(root.dataset.columns);
    const categories = JSON.parse(root.dataset.categories);
    columns.forEach((column) => {
        if (column.key === 'category') column.list = Object.values(categories);
        if (column.key === 'is_active') column.list = ['Có', 'Không'];
    });

    const $ = (selector) => root.querySelector(selector);
    const exportBoxes = $('[data-excel-export-columns]');
    const importBoxes = $('[data-excel-import-columns]');
    const fileInput = $('input[type="file"]');
    const status = $('[data-excel-status]');
    const bar = $('progress');
    const errorBox = $('[data-excel-errors]');
    const applyButton = $('[data-excel-apply]');
    let pending = null;
    let busy = false;

    const say = (message, tone = 'info') => {
        status.textContent = message;
        status.dataset.tone = tone;
    };

    const setBusy = (value) => {
        busy = value;
        bar.hidden = !value;
        root.querySelectorAll('button, input').forEach((element) => {
            element.disabled = value || element.dataset.locked === '1';
        });
    };

    const request = async (url, body) => {
        const response = await fetch(url, {
            method: body ? 'POST' : 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
            },
            body: body ? JSON.stringify(body) : undefined,
            credentials: 'same-origin',
        });
        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            throw new Error(response.status === 419
                ? 'Phiên làm việc đã hết hạn, hãy tải lại trang.'
                : data.message || `Máy chủ trả lỗi ${response.status}.`);
        }
        return response.json();
    };

    const renderBoxes = (container, keys) => {
        container.replaceChildren(...columns.filter((c) => keys.includes(c.key)).map((column) => {
            const label = document.createElement('label');
            const input = document.createElement('input');
            input.type = 'checkbox';
            input.value = column.key;
            input.checked = true;
            if (column.locked) {
                input.disabled = true;
                input.dataset.locked = '1';
            }
            label.append(input, document.createTextNode(column.locked ? `${column.label} (bắt buộc)` : column.label));
            return label;
        }));
    };

    const chosen = (container) => {
        const keys = new Set([...container.querySelectorAll('input:checked')].map((input) => input.value));
        return columns.filter((c) => keys.has(c.key));
    };

    const save = (blob, name) => {
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = name;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 30000);
    };

    /* ── Xuất ── */

    const exportFile = async (withData) => {
        const selected = chosen(exportBoxes);
        const positions = selected.map((column) => columns.indexOf(column));
        const writer = createXlsxWriter({ sheetName: 'Kien thuc', columns: selected });
        let total = 0;
        let after = 0;

        setBusy(true);
        bar.removeAttribute('value');
        errorBox.hidden = true;
        try {
            while (withData && after !== null) {
                const page = await request(`${root.dataset.rowsUrl}?after=${after}`);
                await writer.addRows(page.rows.map((row) => positions.map((i) => row[i])));
                total += page.rows.length;
                after = page.next;
                say(`Đang xuất… ${total.toLocaleString('vi-VN')} dòng`);
            }
            const stamp = new Date().toLocaleDateString('sv-SE');
            save(await writer.finish(), withData ? `kien-thuc-may-hen-${stamp}.xlsx` : 'kien-thuc-may-hen-mau.xlsx');
            say(withData ? `Đã xuất ${total.toLocaleString('vi-VN')} dòng.` : 'Đã tải file mẫu.', 'ok');
        } catch (error) {
            say(error.message, 'error');
        } finally {
            setBusy(false);
        }
    };

    /* ── Nhập ── */

    const normalizeHeader = (value) => String(value ?? '').normalize('NFC').trim().toLowerCase();

    const findColumn = (header) => {
        const name = normalizeHeader(header);
        return columns.find((c) => normalizeHeader(c.label) === name || c.key === name);
    };

    const normalizeValue = (value, column) => {
        let text = String(value ?? '').replace(/\r\n?/g, '\n').trim();
        // Ô ngày do Excel tự đổi thành số thứ tự ngày.
        if (column.type === 'date' && /^\d+(\.\d+)?$/.test(text)) {
            text = new Date(Math.round((Number(text) - 25569) * 1440) * 60000).toISOString().slice(0, 16).replace('T', ' ');
        }
        return text;
    };

    /** Đọc dòng dữ liệu kèm vị trí các cột nhận ra theo tên, bỏ qua sheet không có cột nào khớp. */
    async function* dataRows(file) {
        let sheet = null;
        let map = [];
        for await (const row of readXlsxRows(file)) {
            if (row.sheet !== sheet) {
                sheet = row.sheet;
                map = [];
                row.cells.forEach((header, index) => {
                    const column = findColumn(header);
                    if (column && !map.some((m) => m.column === column)) map.push({ index, column });
                });
                continue;
            }
            if (map.length && row.cells.some((value) => value !== undefined && String(value).trim() !== '')) {
                yield { sheet, number: row.number, cells: row.cells, map };
            }
        }
    }

    const readHeaders = async (file) => {
        const keys = new Set();
        let sheet = null;
        for await (const row of readXlsxRows(file)) {
            if (row.sheet === sheet) continue;
            sheet = row.sheet;
            row.cells.forEach((header) => {
                const column = findColumn(header);
                if (column) keys.add(column.key);
            });
            // File do trang này xuất có các sheet cùng cột, chỉ cần dòng tiêu đề đầu tiên khớp.
            if (keys.size) break;
        }
        return keys;
    };

    const resetAnalysis = () => {
        pending = null;
        applyButton.hidden = true;
        errorBox.hidden = true;
    };

    /** So file với dữ liệu hiện tại, chỉ giữ lại dòng mới và ô đã đổi. */
    const analyze = async () => {
        const file = fileInput.files[0];
        if (!file) return;
        resetAnalysis();
        const keys = new Set(chosen(importBoxes).map((c) => c.key));
        const clearEmpty = $('[data-excel-clear-empty]').checked;
        const result = { rows: [], errors: [], total: 0, created: 0, updated: 0, unchanged: 0 };
        const seen = new Set();
        let batch = [];

        const compare = async () => {
            if (!batch.length) return;
            const { rows } = await request(root.dataset.lookupUrl, { ids: batch.map((item) => item.id) });
            const current = new Map(rows.map((row) => [Number(row[0]), row]));
            for (const item of batch) {
                const before = current.get(item.id);
                if (!before) {
                    result.errors.push({ row: item.row, message: `ID ${item.id} không có trong kho đang chạy (để trống ô ID nếu muốn thêm mới).` });
                    continue;
                }
                const changes = {};
                for (const [key, value] of Object.entries(item.values)) {
                    if (value === '' && !clearEmpty) continue;
                    const position = columns.findIndex((c) => c.key === key);
                    if (value !== normalizeValue(before[position], columns[position])) changes[key] = value;
                }
                if (Object.keys(changes).length) {
                    result.rows.push({ row: String(item.row), id: String(item.id), ...changes });
                    result.updated++;
                } else {
                    result.unchanged++;
                }
            }
            batch = [];
        };

        setBusy(true);
        bar.removeAttribute('value');
        try {
            for await (const row of dataRows(file)) {
                result.total++;
                const values = {};
                let rawId = '';
                for (const { index, column } of row.map) {
                    if (column.key === 'id') rawId = String(row.cells[index] ?? '').trim();
                    else if (keys.has(column.key)) values[column.key] = normalizeValue(row.cells[index], column);
                }

                if (rawId === '') {
                    // Dòng mới: bỏ ô trống để server dùng giá trị mặc định và gói gửi đi gọn hơn.
                    result.rows.push({ row: String(row.number), ...Object.fromEntries(Object.entries(values).filter(([, value]) => value !== '')) });
                    result.created++;
                } else if (!/^\d+$/.test(rawId) || Number(rawId) < 1) {
                    result.errors.push({ row: row.number, message: `ID "${rawId}" không hợp lệ.` });
                } else if (seen.has(Number(rawId))) {
                    result.errors.push({ row: row.number, message: `ID ${rawId} bị lặp trong file, chỉ lấy dòng đầu.` });
                } else {
                    seen.add(Number(rawId));
                    batch.push({ row: row.number, id: Number(rawId), values });
                    if (batch.length === LOOKUP_SIZE) await compare();
                }
                if (result.total % 2000 === 0) say(`Đang đọc… ${result.total.toLocaleString('vi-VN')} dòng`);
            }
            await compare();

            if (!result.total) {
                say('Không tìm thấy dữ liệu. Dòng đầu tiên cần là tên cột giống file xuất.', 'error');
                return;
            }
            pending = result;
            say(`Đã đọc ${result.total.toLocaleString('vi-VN')} dòng: thêm mới ${result.created.toLocaleString('vi-VN')}, `
                + `cập nhật ${result.updated.toLocaleString('vi-VN')}, không đổi ${result.unchanged.toLocaleString('vi-VN')}, `
                + `lỗi ${result.errors.length.toLocaleString('vi-VN')}.`, result.errors.length ? 'warn' : 'ok');
            showErrors(result.errors);
            applyButton.hidden = !result.rows.length;
            applyButton.textContent = `Nhập ${result.rows.length.toLocaleString('vi-VN')} dòng thay đổi`;
        } catch (error) {
            say(error.message, 'error');
        } finally {
            setBusy(false);
        }
    };

    const showErrors = (errors) => {
        errorBox.hidden = !errors.length;
        const list = errorBox.querySelector('ul');
        list.replaceChildren(...errors.slice(0, MAX_SHOWN_ERRORS).map((error) => {
            const item = document.createElement('li');
            item.textContent = `Dòng ${error.row}: ${error.message}`;
            return item;
        }));
        if (errors.length > MAX_SHOWN_ERRORS) {
            const more = document.createElement('li');
            more.textContent = `… và ${(errors.length - MAX_SHOWN_ERRORS).toLocaleString('vi-VN')} lỗi khác.`;
            list.append(more);
        }
    };

    const apply = async () => {
        if (!pending) return;
        const { rows, errors } = pending;
        if (!window.confirm(`Ghi ${rows.length.toLocaleString('vi-VN')} dòng vào kho kiến thức AI đang chạy?`)) return;

        const totals = { created: 0, updated: 0, unchanged: 0 };
        const failed = [...errors];
        let done = 0;
        applyButton.hidden = true;
        setBusy(true);
        bar.max = rows.length;
        bar.value = 0;
        try {
            // Tuần tự từng lô để không dồn tải máy chủ; lỗi mạng thì dừng, không tự gửi lại để tránh thêm trùng.
            while (done < rows.length) {
                const result = await request(root.dataset.importUrl, { rows: rows.slice(done, done + IMPORT_SIZE) });
                totals.created += result.created;
                totals.updated += result.updated;
                totals.unchanged += result.unchanged;
                failed.push(...result.errors);
                done = Math.min(rows.length, done + IMPORT_SIZE);
                bar.value = done;
                say(`Đang nhập… ${done.toLocaleString('vi-VN')}/${rows.length.toLocaleString('vi-VN')}`);
            }
            say(`Xong: thêm mới ${totals.created.toLocaleString('vi-VN')}, cập nhật ${totals.updated.toLocaleString('vi-VN')}, `
                + `lỗi ${failed.length.toLocaleString('vi-VN')}. Đóng hộp này để xem danh sách mới.`, failed.length ? 'warn' : 'ok');
            root.dataset.changed = '1';
        } catch (error) {
            say(`${error.message} Đã ghi chắc chắn ${done.toLocaleString('vi-VN')} dòng. Hãy xuất file mới để kiểm tra trước khi nhập tiếp.`, 'error');
            root.dataset.changed = '1';
        } finally {
            pending = null;
            fileInput.value = '';
            showErrors(failed);
            setBusy(false);
        }
    };

    renderBoxes(exportBoxes, columns.map((c) => c.key));

    document.getElementById('mayhenKnowledgeExcelBtn')?.addEventListener('click', () => root.showModal());
    $('[data-excel-close]').addEventListener('click', () => root.close());
    root.addEventListener('cancel', (event) => {
        if (busy) event.preventDefault();
    });
    root.addEventListener('close', () => {
        if (root.dataset.changed === '1') window.location.reload();
    });
    $('[data-excel-export]').addEventListener('click', () => exportFile(true));
    $('[data-excel-template]').addEventListener('click', () => exportFile(false));
    applyButton.addEventListener('click', apply);
    importBoxes.addEventListener('change', () => analyze());
    $('[data-excel-clear-empty]').addEventListener('change', () => analyze());

    fileInput.addEventListener('change', async () => {
        resetAnalysis();
        importBoxes.replaceChildren();
        const file = fileInput.files[0];
        if (!file) return;
        if (!file.name.toLowerCase().endsWith('.xlsx')) {
            fileInput.value = '';
            say('Chỉ nhận file .xlsx.', 'error');
            return;
        }
        try {
            const keys = await readHeaders(file);
            if (!keys.size) {
                say('Không thấy cột nào khớp tên. Hãy dùng file mẫu hoặc file đã xuất.', 'error');
                return;
            }
            renderBoxes(importBoxes, [...keys]);
            await analyze();
        } catch (error) {
            say(error.message, 'error');
        }
    });
};

if (root) {
    if (typeof CompressionStream === 'function' && typeof DecompressionStream === 'function') {
        init();
    } else {
        document.getElementById('mayhenKnowledgeExcelBtn')?.addEventListener('click', () => {
            window.alert('Trình duyệt này quá cũ để xử lý Excel. Hãy cập nhật Chrome, Edge, Firefox hoặc Safari.');
        });
    }
}
