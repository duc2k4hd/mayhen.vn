/**
 * MAYHEN.VN — ADMIN SHOP AFFILIATE MANAGER (PURE VANILLA ES MODULE)
 * Tính năng tăng tốc nhập liệu & chịu tải cao:
 * 1. Sửa nhanh Giá / Link Shopee / Thứ tự & gạt Ẩn/Hiện/Hot ngay trên bảng (AJAX 0 reload).
 * 2. Động cơ nhập CSV đa luồng streaming cắt mảnh 512KB (O(1) RAM, chịu tải hàng triệu dòng, diff từng ô).
 * 3. Tải hàng loạt ảnh sản phẩm song song theo micro-batch (giữ nguyên 100% tên gốc, trùng tự ghi đè).
 * 4. Tự sinh Slug Tiếng Việt, tự tính % Giảm giá, tự điền Meta SEO & SERP Preview 1 chạm.
 */

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function showAdminShopToast(message, isError = false) {
    let toast = document.getElementById('mayhenAdminShopToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'mayhenAdminShopToast';
        toast.className = 'mayhen_admin_shop_toast';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.borderColor = isError ? '#E57373' : '#C5A880';
    toast.style.color = isError ? '#FFD7D7' : '#F6E7C8';
    toast.hidden = false;

    window.clearTimeout(toast._hideTimer);
    toast._hideTimer = window.setTimeout(() => {
        toast.hidden = true;
    }, 3200);
}

function toVietnameseSlug(str) {
    return String(str || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[đĐ]/g, 'd')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 180);
}

function parseVndInt(val) {
    const digits = String(val || '').replace(/[^0-9]/g, '');
    return digits ? parseInt(digits, 10) : 0;
}

function formatVnd(num) {
    const n = Math.max(0, Number(num) || 0);
    return n.toLocaleString('vi-VN') + 'đ';
}

function extractBaseFilename(urlOrPath) {
    const clean = String(urlOrPath || '').split('?')[0].split('#')[0];
    const parts = clean.split('/');
    return parts[parts.length - 1] || '';
}

function withCacheBust(url) {
    const str = String(url || '');
    if (!str) return '';
    const sep = str.includes('?') ? '&' : '?';
    return `${str}${sep}v=${Date.now()}`;
}

function sleepMs(ms) {
    return new Promise((resolve) => window.setTimeout(resolve, ms));
}

/* =========================================================================
 * 1A. STREAMING RFC-4180 CSV PARSER (ĐỌC CẮT MẢNH 512KB — O(1) RAM TRÌNH DUYỆT)
 * Không bao giờ nạp cả file 200MB-2GB vào RAM; hỗ trợ đầy đủ ngoặc kép, dấu phẩy & xuống dòng trong ô.
 * ========================================================================= */
async function* streamCsvRows(file, chunkBytes = 524288) {
    const decoder = new TextDecoder('utf-8');
    let offset = 0;
    let row = [];
    let field = '';
    let inQuotes = false;
    let sawQuoteInQuotes = false;
    let lineNo = 1;
    let rowStartLine = 1;
    let isFirstChar = true;

    while (offset < file.size) {
        const end = Math.min(file.size, offset + chunkBytes);
        const buf = await file.slice(offset, end).arrayBuffer();
        offset = end;

        const isLastChunk = offset >= file.size;
        let text = decoder.decode(buf, { stream: !isLastChunk });

        if (isFirstChar) {
            if (text.charCodeAt(0) === 0xfeff) {
                text = text.slice(1);
            }
            isFirstChar = false;
        }

        for (let i = 0; i < text.length; i++) {
            const ch = text[i];

            if (inQuotes) {
                if (sawQuoteInQuotes) {
                    if (ch === '"') {
                        field += '"';
                        sawQuoteInQuotes = false;
                        continue;
                    }
                    // Kết thúc chuỗi trong ngoặc kép, xử lý ký tự ngay sau dấu "
                    inQuotes = false;
                    sawQuoteInQuotes = false;
                } else {
                    if (ch === '"') {
                        sawQuoteInQuotes = true;
                        continue;
                    }
                    if (ch === '\n') {
                        lineNo++;
                    }
                    field += ch;
                    continue;
                }
            }

            if (ch === '"' && field.length === 0) {
                inQuotes = true;
                continue;
            }
            if (ch === ',') {
                row.push(field);
                field = '';
                continue;
            }
            if (ch === '\r') {
                continue;
            }
            if (ch === '\n') {
                row.push(field);
                field = '';
                const completedRow = row;
                const completedLine = rowStartLine;
                row = [];
                lineNo++;
                rowStartLine = lineNo;
                yield { row: completedRow, lineNo: completedLine, bytesRead: offset };
                continue;
            }
            field += ch;
        }
    }

    if (sawQuoteInQuotes) {
        inQuotes = false;
        sawQuoteInQuotes = false;
    }

    if (field.length > 0 || row.length > 0) {
        row.push(field);
        yield { row, lineNo: rowStartLine, bytesRead: file.size };
    }
}

/* =========================================================================
 * 1B. ĐỘNG CƠ NHẬP CSV ĐA LUỒNG CHIA BATCH + TẠM DỪNG / HỦY / AUTO-RETRY
 * ========================================================================= */
function initMultiThreadCsvImporter() {
    const form = document.getElementById('mayhenShopCsvImportForm');
    if (!form) return;

    const batchUrl = form.getAttribute('data-batch-url') || '';
    const finalizeUrl = form.getAttribute('data-finalize-url') || '';
    if (!batchUrl || !finalizeUrl) return;

    const fileInput = document.getElementById('mayhenShopCsvFile');
    const threadsSelect = document.getElementById('mayhenShopCsvThreads');
    const batchSizeSelect = document.getElementById('mayhenShopCsvBatchSize');
    const startBtn = document.getElementById('mayhenShopCsvStartBtn');
    const pauseBtn = document.getElementById('mayhenShopCsvPauseBtn');
    const cancelBtn = document.getElementById('mayhenShopCsvCancelBtn');
    const reloadBtn = document.getElementById('mayhenShopCsvReloadBtn');

    const hud = document.getElementById('mayhenShopCsvHud');
    const statusText = document.getElementById('mayhenShopCsvStatusText');
    const speedText = document.getElementById('mayhenShopCsvSpeedText');
    const percentEl = document.getElementById('mayhenShopCsvPercent');
    const trackEl = document.getElementById('mayhenShopCsvProgressTrack');
    const barEl = document.getElementById('mayhenShopCsvProgressBar');
    const statCreated = document.getElementById('mayhenShopCsvStatCreated');
    const statUpdated = document.getElementById('mayhenShopCsvStatUpdated');
    const statCells = document.getElementById('mayhenShopCsvStatCells');
    const statUnchanged = document.getElementById('mayhenShopCsvStatUnchanged');
    const statSkipped = document.getElementById('mayhenShopCsvStatSkipped');
    const errWrap = document.getElementById('mayhenShopCsvErrorWrap');
    const errList = document.getElementById('mayhenShopCsvErrorList');

    let running = false;
    let paused = false;
    let cancelled = false;
    let resumeResolver = null;

    reloadBtn?.addEventListener('click', () => window.location.reload());

    pauseBtn?.addEventListener('click', () => {
        if (!running) return;
        paused = !paused;
        pauseBtn.textContent = paused ? '▶ Tiếp Tục' : '⏸ Tạm Dừng';
        if (statusText) {
            statusText.textContent = paused ? 'Đã tạm dừng — các batch đang chạy sẽ hoàn tất an toàn.' : 'Đang tiếp tục nhập đa luồng...';
        }
        if (!paused && resumeResolver) {
            const fn = resumeResolver;
            resumeResolver = null;
            fn();
        }
    });

    cancelBtn?.addEventListener('click', () => {
        if (!running) return;
        if (!window.confirm('Hủy phiên nhập CSV đang chạy? Các batch đã ghi xong vẫn được giữ nguyên an toàn.')) {
            return;
        }
        cancelled = true;
        paused = false;
        if (resumeResolver) {
            const fn = resumeResolver;
            resumeResolver = null;
            fn();
        }
    });

    async function waitIfPaused() {
        while (paused && !cancelled) {
            await new Promise((resolve) => {
                resumeResolver = resolve;
            });
        }
    }

    async function sendBatchWithRetry(header, rows, startLine) {
        const maxAttempts = 4;
        for (let attempt = 1; attempt <= maxAttempts; attempt++) {
            try {
                const res = await fetch(batchUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        header,
                        rows,
                        start_line: startLine,
                    }),
                });

                if ((res.status === 429 || res.status >= 500) && attempt < maxAttempts) {
                    await sleepMs(450 * Math.pow(2, attempt - 1));
                    continue;
                }

                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || `HTTP ${res.status}`);
                }
                return data.stats;
            } catch (err) {
                if (attempt >= maxAttempts) {
                    throw err;
                }
                await sleepMs(450 * Math.pow(2, attempt - 1));
            }
        }
        throw new Error('Không thể gửi batch lên máy chủ.');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (running) return;

        const file = fileInput?.files?.[0];
        if (!file) {
            showAdminShopToast('Vui lòng chọn tệp CSV trước khi bắt đầu.', true);
            return;
        }

        const concurrency = Math.max(1, Math.min(6, parseInt(threadsSelect?.value || '2', 10) || 2));
        const batchSize = Math.max(50, Math.min(1000, parseInt(batchSizeSelect?.value || '500', 10) || 500));

        running = true;
        paused = false;
        cancelled = false;

        if (hud) hud.hidden = false;
        if (startBtn) startBtn.disabled = true;
        if (pauseBtn) {
            pauseBtn.hidden = false;
            pauseBtn.textContent = '⏸ Tạm Dừng';
        }
        if (cancelBtn) cancelBtn.hidden = false;
        if (reloadBtn) reloadBtn.hidden = true;
        if (errWrap) errWrap.hidden = true;
        if (errList) errList.replaceChildren();

        const totals = {
            created: 0,
            updated: 0,
            unchanged: 0,
            updated_cells: 0,
            skipped: 0,
            processed: 0,
            batchesDone: 0,
            errorCountShown: 0,
        };

        const startedAt = performance.now();

        const renderProgress = (bytesRead, customStatus = null) => {
            const pct = file.size > 0 ? Math.min(100, Math.round((bytesRead / file.size) * 100)) : 100;
            const elapsedSec = Math.max(0.1, (performance.now() - startedAt) / 1000);
            const rowsPerSec = Math.round(totals.processed / elapsedSec);

            if (barEl) barEl.style.width = `${pct}%`;
            if (percentEl) percentEl.textContent = `${pct}%`;
            if (trackEl) trackEl.setAttribute('aria-valuenow', String(pct));
            if (speedText) speedText.textContent = `${rowsPerSec.toLocaleString('vi-VN')} dòng/giây`;
            if (statusText && customStatus) statusText.textContent = customStatus;

            if (statCreated) statCreated.textContent = totals.created.toLocaleString('vi-VN');
            if (statUpdated) statUpdated.textContent = totals.updated.toLocaleString('vi-VN');
            if (statCells) statCells.textContent = totals.updated_cells.toLocaleString('vi-VN');
            if (statUnchanged) statUnchanged.textContent = totals.unchanged.toLocaleString('vi-VN');
            if (statSkipped) statSkipped.textContent = totals.skipped.toLocaleString('vi-VN');
        };

        const appendErrors = (items) => {
            if (!errList || !errWrap || !Array.isArray(items) || items.length === 0) return;
            for (const item of items) {
                if (totals.errorCountShown >= 50) break;
                const li = document.createElement('li');
                li.textContent = item.line > 0 ? `Dòng ${item.line}: ${item.reason}` : item.reason;
                errList.appendChild(li);
                totals.errorCountShown++;
            }
            if (totals.errorCountShown > 0) {
                errWrap.hidden = false;
            }
        };

        renderProgress(0, `Đang đọc luồng CSV (${concurrency} luồng song song • ${batchSize} dòng/batch)...`);

        let header = null;
        let currentBatch = [];
        let batchStartLine = 2;
        let lastBytesRead = 0;
        const inFlight = new Set();

        const dispatchBatch = async (rowsToSend, startLineToSend, bytesSnapshot) => {
            const promise = (async () => {
                try {
                    const stats = await sendBatchWithRetry(header, rowsToSend, startLineToSend);
                    totals.created += Number(stats.created || 0);
                    totals.updated += Number(stats.updated || 0);
                    totals.unchanged += Number(stats.unchanged || 0);
                    totals.updated_cells += Number(stats.updated_cells || 0);
                    totals.skipped += Number(stats.skipped || 0);
                    totals.processed += Number(stats.processed || 0);
                    totals.batchesDone++;
                    appendErrors(stats.errors || []);
                    renderProgress(
                        bytesSnapshot,
                        `Đang xử lý song song ${concurrency} luồng (xong ${totals.batchesDone} batch • ${totals.processed.toLocaleString('vi-VN')} dòng)...`
                    );
                } catch (err) {
                    totals.skipped += rowsToSend.length;
                    appendErrors([{
                        line: startLineToSend,
                        reason: `Batch từ dòng ${startLineToSend} thất bại: ${err instanceof Error ? err.message : 'Lỗi kết nối'}`,
                    }]);
                    renderProgress(bytesSnapshot);
                }
            })();

            inFlight.add(promise);
            promise.finally(() => inFlight.delete(promise));

            if (inFlight.size >= concurrency) {
                await Promise.race(inFlight);
            }
        };

        try {
            for await (const item of streamCsvRows(file)) {
                if (cancelled) break;
                await waitIfPaused();
                if (cancelled) break;

                lastBytesRead = item.bytesRead;
                const rowCells = item.row;
                const isBlank = rowCells.every((c) => String(c || '').trim() === '');
                if (isBlank) continue;

                if (header === null) {
                    header = rowCells;
                    continue;
                }

                if (currentBatch.length === 0) {
                    batchStartLine = item.lineNo;
                }
                currentBatch.push(rowCells);

                if (currentBatch.length >= batchSize) {
                    const rowsPayload = currentBatch;
                    const startLinePayload = batchStartLine;
                    currentBatch = [];
                    await dispatchBatch(rowsPayload, startLinePayload, lastBytesRead);
                }
            }

            if (!cancelled && header !== null && currentBatch.length > 0) {
                await dispatchBatch(currentBatch, batchStartLine, file.size);
                currentBatch = [];
            }

            if (inFlight.size > 0) {
                await Promise.allSettled(Array.from(inFlight));
            }

            if (header === null) {
                renderProgress(0, 'Tệp CSV rỗng hoặc không có dòng tiêu đề hợp lệ.');
                showAdminShopToast('Tệp CSV rỗng hoặc sai cấu trúc.', true);
            } else {
                renderProgress(cancelled ? lastBytesRead : file.size, 'Đang đồng bộ cache & cập nhật sitemap-shop.xml...');
                try {
                    const finRes = await fetch(finalizeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            created: totals.created,
                            updated: totals.updated,
                            unchanged: totals.unchanged,
                            updated_cells: totals.updated_cells,
                            skipped: totals.skipped,
                        }),
                    });
                    const finData = await finRes.json();
                    const finalMsg = cancelled
                        ? `Đã dừng theo yêu cầu. Đã ghi an toàn ${totals.created} mới, ${totals.updated} cập nhật, ${totals.unchanged} giữ nguyên.`
                        : (finData.message || 'Hoàn tất nhập CSV đa luồng!');
                    renderProgress(cancelled ? lastBytesRead : file.size, finalMsg);
                    showAdminShopToast(finalMsg);
                } catch {
                    renderProgress(cancelled ? lastBytesRead : file.size, 'Đã nhập dữ liệu xong (không gọi được bước làm mới sitemap).');
                }
                if (reloadBtn) reloadBtn.hidden = false;
            }
        } catch (err) {
            const msg = `Lỗi đọc luồng CSV: ${err instanceof Error ? err.message : 'Không xác định'}`;
            renderProgress(lastBytesRead, msg);
            showAdminShopToast(msg, true);
        } finally {
            running = false;
            paused = false;
            if (startBtn) startBtn.disabled = false;
            if (pauseBtn) pauseBtn.hidden = true;
            if (cancelBtn) cancelBtn.hidden = true;
        }
    });
}

/* =========================================================================
 * 1C. TẢI HÀNG LOẠT ẢNH SẢN PHẨM SONG SONG (GIỮ NGUYÊN 100% TÊN GỐC, TỰ GHI ĐÈ)
 * ========================================================================= */
function initBulkImageUploader() {
    const dropzone = document.getElementById('mayhenShopBulkImageZone');
    const fileInput = document.getElementById('mayhenShopBulkImageInput');
    if (!dropzone || !fileInput) return;

    const uploadUrl = dropzone.getAttribute('data-bulk-upload-url') || '';
    if (!uploadUrl) return;

    const hud = document.getElementById('mayhenShopBulkImgHud');
    const statusEl = document.getElementById('mayhenShopBulkImgStatus');
    const percentEl = document.getElementById('mayhenShopBulkImgPercent');
    const barEl = document.getElementById('mayhenShopBulkImgProgressBar');
    const createdEl = document.getElementById('mayhenShopBulkImgCreated');
    const replacedEl = document.getElementById('mayhenShopBulkImgReplaced');
    const failedEl = document.getElementById('mayhenShopBulkImgFailed');
    const logEl = document.getElementById('mayhenShopBulkImgLog');
    const copyBtn = document.getElementById('mayhenShopBulkImgCopyBtn');

    let uploadedFilenames = [];
    let busy = false;

    copyBtn?.addEventListener('click', async () => {
        if (uploadedFilenames.length === 0) return;
        const text = uploadedFilenames.join(', ');
        try {
            await navigator.clipboard.writeText(text);
            showAdminShopToast(`Đã copy ${uploadedFilenames.length} tên ảnh chuẩn cho cột images trong Excel!`);
        } catch {
            showAdminShopToast('Không truy cập được Clipboard trình duyệt.', true);
        }
    });

    function appendLogRow(filename, kind, extra = '') {
        if (!logEl) return;
        const row = document.createElement('div');
        row.className = 'mayhen_admin_shop_bulk_log_item';

        const nameSpan = document.createElement('span');
        nameSpan.textContent = extra ? `${filename} (${extra})` : filename;

        const tag = document.createElement('span');
        tag.className = `mayhen_admin_shop_bulk_tag mayhen_admin_shop_bulk_tag--${kind}`;
        tag.textContent = kind === 'new' ? 'Mới' : (kind === 'replaced' ? 'Ghi đè' : 'Lỗi');

        row.append(nameSpan, tag);
        logEl.prepend(row);

        // Giữ tối đa 150 dòng DOM log để trình duyệt luôn mượt dù tải 5.000 ảnh
        while (logEl.children.length > 150) {
            logEl.lastElementChild?.remove();
        }
    }

    async function runBulkImageUpload(fileList) {
        if (busy) {
            showAdminShopToast('Đang có phiên tải ảnh chạy, vui lòng đợi hoàn tất.', true);
            return;
        }
        const files = Array.from(fileList || []).filter((f) => f && f.size > 0);
        if (files.length === 0) return;

        busy = true;
        uploadedFilenames = [];
        if (hud) hud.hidden = false;
        if (logEl) logEl.replaceChildren();
        if (copyBtn) copyBtn.hidden = true;

        // Gom micro-batch thông minh: tối đa 5 ảnh & <= 3.5MB / request để hosting yếu không bao giờ bị giới hạn post_max_size
        const MAX_FILES_PER_BATCH = 5;
        const MAX_BYTES_PER_BATCH = 3_670_016; // 3.5 MB
        const batches = [];
        let bucket = [];
        let bucketBytes = 0;

        for (const f of files) {
            if (bucket.length >= MAX_FILES_PER_BATCH || (bucket.length > 0 && bucketBytes + f.size > MAX_BYTES_PER_BATCH)) {
                batches.push(bucket);
                bucket = [];
                bucketBytes = 0;
            }
            bucket.push(f);
            bucketBytes += f.size;
        }
        if (bucket.length > 0) {
            batches.push(bucket);
        }

        let created = 0;
        let replaced = 0;
        let failed = 0;
        let doneFiles = 0;

        const updateHud = (msg) => {
            const pct = Math.min(100, Math.round((doneFiles / files.length) * 100));
            if (statusEl) statusEl.textContent = msg;
            if (percentEl) percentEl.textContent = `${pct}%`;
            if (barEl) barEl.style.width = `${pct}%`;
            if (createdEl) createdEl.textContent = created.toLocaleString('vi-VN');
            if (replacedEl) replacedEl.textContent = replaced.toLocaleString('vi-VN');
            if (failedEl) failedEl.textContent = failed.toLocaleString('vi-VN');
        };

        updateHud(`Đang tải song song ${files.length} ảnh (${batches.length} lượt)...`);

        const CONCURRENCY = 3;
        let cursor = 0;

        async function worker() {
            while (cursor < batches.length) {
                const batch = batches[cursor++];
                const fd = new FormData();
                batch.forEach((f) => fd.append('images[]', f, f.name));

                let ok = false;
                for (let attempt = 1; attempt <= 3; attempt++) {
                    try {
                        const res = await fetch(uploadUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: fd,
                        });
                        if ((res.status === 429 || res.status >= 500) && attempt < 3) {
                            await sleepMs(400 * attempt);
                            continue;
                        }
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            throw new Error(data.message || `HTTP ${res.status}`);
                        }

                        created += Number(data.created || 0);
                        replaced += Number(data.replaced || 0);
                        failed += Number(data.failed || 0);

                        (data.files || []).forEach((item) => {
                            uploadedFilenames.push(item.filename);
                            appendLogRow(item.filename, item.replaced ? 'replaced' : 'new');
                        });
                        (data.errors || []).forEach((errItem) => {
                            appendLogRow(errItem.filename || 'Tệp lỗi', 'err', errItem.reason || 'Không hợp lệ');
                        });

                        ok = true;
                        break;
                    } catch (err) {
                        if (attempt >= 3) {
                            failed += batch.length;
                            batch.forEach((f) => appendLogRow(f.name, 'err', err instanceof Error ? err.message : 'Lỗi mạng'));
                        } else {
                            await sleepMs(400 * attempt);
                        }
                    }
                }

                doneFiles += batch.length;
                if (ok || doneFiles >= files.length) {
                    updateHud(`Đã xử lý ${doneFiles}/${files.length} ảnh...`);
                }
            }
        }

        const workers = [];
        for (let i = 0; i < Math.min(CONCURRENCY, batches.length); i++) {
            workers.push(worker());
        }
        await Promise.all(workers);

        const doneMsg = `Hoàn tất tải ${files.length} ảnh: ${created} mới, ${replaced} ghi đè ảnh cũ${failed > 0 ? `, ${failed} lỗi` : ''}.`;
        updateHud(doneMsg);
        if (copyBtn && uploadedFilenames.length > 0) {
            copyBtn.hidden = false;
        }
        showAdminShopToast(doneMsg, failed > 0 && created === 0 && replaced === 0);
        busy = false;
        fileInput.value = '';
    }

    dropzone.addEventListener('click', (e) => {
        if (e.target === fileInput) return;
        fileInput.click();
    });
    dropzone.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            fileInput.click();
        }
    });
    fileInput.addEventListener('change', () => runBulkImageUpload(fileInput.files));
    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('is-dragover');
    });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('is-dragover');
        runBulkImageUpload(e.dataTransfer?.files);
    });
}

/* =========================================================================
 * 1. DANH SÁCH SẢN PHẨM: CSV DRAWER + INLINE QUICK EDIT + 1-TAP TOGGLES
 * ========================================================================= */
function initProductTableActions() {
    const csvToggleBtn = document.querySelector('[data-mayhen-shop-action="toggle-csv-panel"]');
    const csvPanel = document.getElementById('mayhenAdminShopCsvPanel');
    if (csvToggleBtn && csvPanel) {
        csvToggleBtn.addEventListener('click', () => {
            csvPanel.hidden = !csvPanel.hidden;
        });
    }

    // Xác nhận xóa an toàn không dùng inline onclick
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const confirmMsg = form.getAttribute('data-confirm-message');
        if (confirmMsg && !window.confirm(confirmMsg)) {
            e.preventDefault();
        }
    });

    // Inline Quick-Edit AJAX
    document.querySelectorAll('[data-mayhen-shop-quick-form]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            const origText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Đang lưu...';
            }

            try {
                const fd = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showAdminShopToast(data.message || 'Không thể lưu nhanh sản phẩm.', true);
                } else {
                    const row = form.closest('tr');
                    const badgeEl = row?.querySelector('[data-shop-discount-badge]');
                    if (badgeEl) {
                        if (data.discount_percent > 0) {
                            badgeEl.textContent = `-${data.discount_percent}%`;
                            badgeEl.hidden = false;
                        } else {
                            badgeEl.hidden = true;
                        }
                    }
                    showAdminShopToast(data.message || 'Đã lưu nhanh thành công!');
                }
            } catch {
                showAdminShopToast('Lỗi kết nối mạng khi lưu nhanh.', true);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = origText;
                }
            }
        });
    });

    // 1-Tap Toggle Active / Featured
    document.querySelectorAll('[data-mayhen-shop-toggle-form]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            try {
                const fd = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });
                const data = await res.json();
                if (res.ok && data.success && btn) {
                    if (data.field === 'is_active') {
                        btn.classList.toggle('is-on', Boolean(data.value));
                        btn.textContent = data.value ? '● Đang bán' : '○ Đang ẩn';
                    } else if (data.field === 'is_featured') {
                        btn.classList.toggle('is-featured', Boolean(data.value));
                        btn.textContent = data.value ? '★ Nổi bật' : '☆ Thường';
                    }
                    showAdminShopToast(data.message || 'Đã cập nhật trạng thái!');
                }
            } catch {
                form.submit();
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    });
}

/* =========================================================================
 * 2. FORM THÊM / SỬA SẢN PHẨM & DANH MỤC: SLUG, GIÁ, SEO 1 CHẠM, CTRL+V ẢNH
 * ========================================================================= */
function initProductAndCategoryForm() {
    const nameInput = document.getElementById('shopFieldName');
    const slugInput = document.getElementById('shopFieldSlug');
    if (nameInput && slugInput) {
        let slugTouched = slugInput.value.trim() !== '';
        slugInput.addEventListener('input', () => {
            slugTouched = slugInput.value.trim() !== '';
        });
        nameInput.addEventListener('input', () => {
            if (!slugTouched) {
                slugInput.value = toVietnameseSlug(nameInput.value);
                updateSerpPreview();
            }
        });
    }

    // Dán nhanh Link Shopee từ Clipboard & Mở thử link
    const pasteAffBtn = document.querySelector('[data-mayhen-shop-action="paste-affiliate"]');
    const testAffBtn = document.querySelector('[data-mayhen-shop-action="test-affiliate"]');
    const affInput = document.getElementById('shopFieldAffiliateUrl');
    if (pasteAffBtn && affInput) {
        pasteAffBtn.addEventListener('click', async () => {
            try {
                const clipText = await navigator.clipboard.readText();
                if (clipText && clipText.trim()) {
                    affInput.value = clipText.trim();
                    showAdminShopToast('Đã dán link Affiliate từ bộ nhớ tạm!');
                }
            } catch {
                affInput.focus();
                showAdminShopToast('Hãy bấm Ctrl+V vào ô đường dẫn Affiliate.');
            }
        });
    }
    if (testAffBtn && affInput) {
        testAffBtn.addEventListener('click', () => {
            const url = affInput.value.trim();
            if (!/^https?:\/\//i.test(url)) {
                showAdminShopToast('Vui lòng nhập đường dẫn bắt đầu bằng https:// trước khi mở thử.', true);
                return;
            }
            window.open(url, '_blank', 'noopener,noreferrer');
        });
    }

    // Tính % giảm giá trực tiếp
    const priceInput = document.getElementById('shopFieldPrice');
    const origPriceInput = document.getElementById('shopFieldOriginalPrice');
    const discountBadge = document.getElementById('shopDiscountLivePreview');
    const recalcDiscount = () => {
        if (!priceInput || !discountBadge) return;
        const price = parseVndInt(priceInput.value);
        const orig = origPriceInput ? parseVndInt(origPriceInput.value) : 0;
        if (price > 0 && orig > price) {
            const pct = Math.min(95, Math.max(1, Math.round(((orig - price) / orig) * 100)));
            discountBadge.textContent = `Giảm ${pct}% (Tiết kiệm ${formatVnd(orig - price)})`;
            discountBadge.hidden = false;
        } else {
            discountBadge.hidden = true;
        }
        updateSerpPreview();
    };
    priceInput?.addEventListener('input', recalcDiscount);
    origPriceInput?.addEventListener('input', recalcDiscount);

    // Bảng thông số kỹ thuật động
    const specList = document.getElementById('shopSpecList');
    const addSpecBtn = document.querySelector('[data-mayhen-shop-action="add-spec-row"]');
    const seedSpecsBtn = document.querySelector('[data-mayhen-shop-action="seed-wedding-specs"]');

    const appendSpecRow = (label = '', value = '') => {
        if (!specList) return;
        const row = document.createElement('div');
        row.className = 'mayhen_admin_shop_spec_row';

        const lblInput = document.createElement('input');
        lblInput.type = 'text';
        lblInput.name = 'spec_labels[]';
        lblInput.className = 'mayhen_admin_shop_input';
        lblInput.placeholder = 'Tên thông số (VD: Chất liệu)';
        lblInput.value = label;

        const valInput = document.createElement('input');
        valInput.type = 'text';
        valInput.name = 'spec_values[]';
        valInput.className = 'mayhen_admin_shop_input';
        valInput.placeholder = 'Giá trị (VD: Nhung mịn cao cấp)';
        valInput.value = value;

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'mayhen_admin_shop_btn mayhen_admin_shop_btn--danger mayhen_admin_shop_btn--sm';
        delBtn.textContent = '✕';
        delBtn.addEventListener('click', () => row.remove());

        row.append(lblInput, valInput, delBtn);
        specList.appendChild(row);
    };

    specList?.querySelectorAll('[data-remove-spec-row]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.mayhen_admin_shop_spec_row')?.remove());
    });

    addSpecBtn?.addEventListener('click', () => appendSpecRow('', ''));
    seedSpecsBtn?.addEventListener('click', () => {
        appendSpecRow('Chất liệu', '');
        appendSpecRow('Kích thước / Quy cách', '');
        appendSpecRow('Tông màu phù hợp', '');
        showAdminShopToast('Đã chèn 3 dòng thông số gợi ý!');
    });

    // SERP Live Preview & 1-Click Auto SEO Fill
    const metaTitleInput = document.getElementById('shopFieldMetaTitle');
    const metaDescInput = document.getElementById('shopFieldMetaDesc');
    const metaKeywordsInput = document.getElementById('shopFieldMetaKeywords');
    const altInput = document.getElementById('shopFieldImageAlt');
    const summaryInput = document.getElementById('shopFieldSummary');
    const stageSelect = document.getElementById('shopFieldStage');
    const autoSeoBtn = document.querySelector('[data-mayhen-shop-action="autofill-seo"]');

    function updateSerpPreview() {
        const serpTitle = document.getElementById('shopSerpTitle');
        const serpUrl = document.getElementById('shopSerpUrl');
        const serpDesc = document.getElementById('shopSerpDesc');
        const serpRich = document.getElementById('shopSerpRich');
        const titleCount = document.getElementById('shopMetaTitleCount');
        const descCount = document.getElementById('shopMetaDescCount');

        const rawName = nameInput?.value.trim() || 'Tên sản phẩm phụ kiện cưới';
        const priceVal = priceInput ? parseVndInt(priceInput.value) : 0;
        const computedTitle = metaTitleInput?.value.trim() || `${rawName} — Giá Ưu Đãi ${priceVal > 0 ? formatVnd(priceVal) : 'Tốt Nhất'}`;
        const computedDesc = metaDescInput?.value.trim()
            || summaryInput?.value.trim()
            || `Mua ${rawName} đẹp chuẩn đám cưới Việt, chọn lọc chất lượng cao, giao hàng tận nơi nhanh chóng.`;

        if (serpTitle) serpTitle.textContent = computedTitle.slice(0, 68);
        if (serpUrl && slugInput) {
            const prefix = serpUrl.getAttribute('data-url-prefix') || 'mayhen.vn › shop › ';
            serpUrl.textContent = prefix + (slugInput.value.trim() || 'san-pham');
        }
        if (serpDesc) serpDesc.textContent = computedDesc.slice(0, 162);
        if (serpRich && priceInput) {
            serpRich.textContent = priceVal > 0
                ? `${formatVnd(priceVal)} · Còn hàng · Đánh giá biên tập Mây Hẹn`
                : 'Còn hàng · Phụ kiện cưới tuyển chọn Mây Hẹn';
        }
        if (titleCount && metaTitleInput) {
            titleCount.textContent = `${metaTitleInput.value.length}/65`;
        }
        if (descCount && metaDescInput) {
            descCount.textContent = `${metaDescInput.value.length}/158`;
        }
    }

    [metaTitleInput, metaDescInput, summaryInput, slugInput].forEach((el) => {
        el?.addEventListener('input', updateSerpPreview);
    });
    updateSerpPreview();

    autoSeoBtn?.addEventListener('click', () => {
        const rawName = nameInput?.value.trim() || '';
        if (!rawName) {
            showAdminShopToast('Vui lòng nhập Tên sản phẩm/danh mục trước khi điền tự động SEO.', true);
            nameInput?.focus();
            return;
        }
        const priceVal = priceInput ? parseVndInt(priceInput.value) : 0;
        const stageText = stageSelect && stageSelect.selectedIndex > 0
            ? stageSelect.options[stageSelect.selectedIndex].text.trim()
            : 'Đám Cưới';
        const summary = summaryInput?.value.trim() || '';

        if (metaTitleInput) {
            const suffix = priceVal > 0 ? ` — Ưu Đãi ${formatVnd(priceVal)}` : ' — Chọn Lọc Giá Tốt';
            const maxBase = Math.max(20, 62 - suffix.length);
            metaTitleInput.value = rawName.slice(0, maxBase).trim() + suffix;
        }
        if (metaDescInput) {
            const baseDesc = summary !== ''
                ? `${summary} Giá ưu đãi ${priceVal > 0 ? formatVnd(priceVal) : 'hấp dẫn'}, phù hợp cho ${stageText}.`
                : `Sắm ngay ${rawName} tinh tế dành cho ${stageText}. Chọn lọc chất lượng đẹp, lên hình sang trọng, giá ưu đãi ${priceVal > 0 ? formatVnd(priceVal) : 'tốt nhất'}.`;
            metaDescInput.value = baseDesc.slice(0, 156);
        }
        if (metaKeywordsInput) {
            metaKeywordsInput.value = `${rawName.toLowerCase()}, phụ kiện ${stageText.toLowerCase()}, đồ cưới đẹp, shop cưới mây hẹn`.slice(0, 240);
        }
        if (altInput) {
            altInput.value = `${rawName} — Phụ kiện ${stageText} tuyển chọn Mây Hẹn`.slice(0, 210);
        }

        updateSerpPreview();
        showAdminShopToast('✦ Đã điền tự động Meta Title, Description, Keywords & Alt ảnh chuẩn SEO!');
    });

    initMediaBox(slugInput, nameInput);
}

/* =========================================================================
 * 3. HỘP UPLOAD ẢNH 3-TRONG-1: CTRL+V CLIPBOARD / DRAG-DROP / FETCH URL -> WEBP
 * ========================================================================= */
function initMediaBox(slugInput, nameInput) {
    const pasteZone = document.getElementById('shopMediaPasteZone');
    if (!pasteZone) return;

    const uploadEndpoint = pasteZone.getAttribute('data-upload-url') || '';
    const hiddenCover = document.getElementById('shopHiddenCoverUrl');
    const hiddenThumb = document.getElementById('shopHiddenThumbUrl');
    const hiddenGallery = document.getElementById('shopHiddenGalleryJson');
    const coverImg = document.getElementById('shopCoverPreviewImg');
    const coverNameHint = document.getElementById('shopCoverFilenameHint');
    const galleryGrid = document.getElementById('shopGalleryGrid');
    const ajaxFileInput = document.getElementById('shopAjaxFileInput');
    const remoteUrlInput = document.getElementById('shopRemoteImageUrl');
    const fetchUrlBtn = document.querySelector('[data-mayhen-shop-action="fetch-image-url"]');

    function updateCoverFilenameHint(urlOrFilename) {
        if (!coverNameHint) return;
        const name = extractBaseFilename(urlOrFilename);
        coverNameHint.replaceChildren(
            document.createTextNode('Ảnh chính: '),
            Object.assign(document.createElement('code'), { textContent: name || 'Chưa chọn' })
        );
    }

    let galleryItems = [];
    if (hiddenGallery && hiddenGallery.value.trim() !== '') {
        try {
            const parsed = JSON.parse(hiddenGallery.value);
            if (Array.isArray(parsed)) {
                galleryItems = parsed;
            }
        } catch {
            galleryItems = [];
        }
    }

    function syncGalleryState() {
        if (hiddenGallery) {
            hiddenGallery.value = JSON.stringify(galleryItems);
        }
        if (!galleryGrid) return;
        galleryGrid.replaceChildren();

        galleryItems.forEach((item, index) => {
            const card = document.createElement('div');
            card.className = 'mayhen_admin_shop_gallery_item';

            const img = document.createElement('img');
            img.src = item.thumb_full_url || item.thumb || item.cover;
            img.alt = item.alt || `Ảnh phụ ${index + 1}`;

            const fname = extractBaseFilename(item.cover || item.thumb);
            const nameBadge = document.createElement('div');
            nameBadge.className = 'mayhen_admin_shop_gallery_name';
            nameBadge.title = fname;
            nameBadge.textContent = fname;

            const actions = document.createElement('div');
            actions.className = 'mayhen_admin_shop_gallery_actions';

            const promoteBtn = document.createElement('button');
            promoteBtn.type = 'button';
            promoteBtn.className = 'mayhen_admin_shop_gallery_mini_btn';
            promoteBtn.textContent = 'Đặt chính';
            promoteBtn.addEventListener('click', () => {
                if (hiddenCover) hiddenCover.value = item.cover;
                if (hiddenThumb) hiddenThumb.value = item.thumb || item.cover;
                if (coverImg) coverImg.src = item.cover_full_url || item.cover;
                updateCoverFilenameHint(item.cover);
                showAdminShopToast(`Đã đặt "${fname}" làm ảnh đại diện chính!`);
            });

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'mayhen_admin_shop_gallery_mini_btn';
            removeBtn.textContent = 'Xóa';
            removeBtn.addEventListener('click', () => {
                galleryItems.splice(index, 1);
                syncGalleryState();
            });

            actions.append(promoteBtn, removeBtn);
            card.append(img, nameBadge, actions);
            galleryGrid.appendChild(card);
        });
    }

    syncGalleryState();

    async function sendToWebpConverter(formData) {
        if (!uploadEndpoint) return;
        formData.append('slug_hint', slugInput?.value.trim() || nameInput?.value.trim() || 'phu-kien-cuoi');
        pasteZone.classList.add('is-dragover');

        try {
            const res = await fetch(uploadEndpoint, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showAdminShopToast(data.message || 'Không thể xử lý ảnh.', true);
                return;
            }

            const previewCoverUrl = data.replaced ? withCacheBust(data.cover_full_url) : data.cover_full_url;
            const previewThumbUrl = data.replaced ? withCacheBust(data.thumb_full_url) : data.thumb_full_url;

            const hasCoverAlready = hiddenCover && hiddenCover.value.trim() !== '' && !hiddenCover.value.includes('default-product');
            const replacingCurrentCover = hasCoverAlready && hiddenCover.value.trim() === data.cover;

            if (!hasCoverAlready || replacingCurrentCover) {
                if (hiddenCover) hiddenCover.value = data.cover;
                if (hiddenThumb) hiddenThumb.value = data.thumb;
                if (coverImg) coverImg.src = previewCoverUrl;
                updateCoverFilenameHint(data.filename || data.cover);
            } else {
                const existingIdx = galleryItems.findIndex((g) => g.cover === data.cover);
                const newEntry = {
                    cover: data.cover,
                    thumb: data.thumb,
                    cover_full_url: previewCoverUrl,
                    thumb_full_url: previewThumbUrl,
                    alt: nameInput?.value.trim() || '',
                };
                if (existingIdx >= 0) {
                    galleryItems[existingIdx] = newEntry;
                } else {
                    galleryItems.push(newEntry);
                }
                syncGalleryState();
            }

            showAdminShopToast(data.message || `Đã lưu ảnh "${data.filename || ''}" giữ nguyên tên gốc!`);
        } catch {
            showAdminShopToast('Lỗi kết nối khi tải ảnh lên máy chủ.', true);
        } finally {
            pasteZone.classList.remove('is-dragover');
        }
    }

    // Chọn hoặc kéo thả nhiều file ảnh
    pasteZone.addEventListener('click', (e) => {
        if (e.target === ajaxFileInput) return;
        ajaxFileInput?.click();
    });

    ajaxFileInput?.addEventListener('change', async () => {
        const files = Array.from(ajaxFileInput.files || []);
        for (const file of files) {
            const fd = new FormData();
            fd.append('image_file', file);
            await sendToWebpConverter(fd);
        }
        ajaxFileInput.value = '';
    });

    pasteZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        pasteZone.classList.add('is-dragover');
    });
    pasteZone.addEventListener('dragleave', () => pasteZone.classList.remove('is-dragover'));
    pasteZone.addEventListener('drop', async (e) => {
        e.preventDefault();
        pasteZone.classList.remove('is-dragover');
        const files = Array.from(e.dataTransfer?.files || []).filter((f) => f.type.startsWith('image/'));
        for (const file of files) {
            const fd = new FormData();
            fd.append('image_file', file);
            await sendToWebpConverter(fd);
        }
    });

    // Bắt sự kiện Ctrl+V dán ảnh chụp màn hình ở bất kỳ đâu trên trang form!
    document.addEventListener('paste', async (e) => {
        const items = Array.from(e.clipboardData?.items || []);
        const imageItem = items.find((it) => it.type.startsWith('image/'));
        if (!imageItem) return;

        const blob = imageItem.getAsFile();
        if (!blob) return;

        e.preventDefault();
        showAdminShopToast('Đang cắt & nén ảnh vừa dán sang WebP cục bộ...');
        const fd = new FormData();
        fd.append('image_file', blob, 'pasted-product.png');
        await sendToWebpConverter(fd);
    });

    // Tải ảnh từ URL ngoài về WebP cục bộ
    fetchUrlBtn?.addEventListener('click', async () => {
        const rawUrl = remoteUrlInput?.value.trim() || '';
        if (!/^https?:\/\//i.test(rawUrl)) {
            showAdminShopToast('Vui lòng dán URL ảnh hợp lệ (bắt đầu bằng https://).', true);
            return;
        }
        const fd = new FormData();
        fd.append('image_url', rawUrl);
        await sendToWebpConverter(fd);
        if (remoteUrlInput) remoteUrlInput.value = '';
    });
}

initProductTableActions();
initMultiThreadCsvImporter();
initBulkImageUploader();
initProductAndCategoryForm();
