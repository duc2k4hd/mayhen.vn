/* ==========================================================================
   MÂY HẸN ADMIN — WEBMAIL CONTROLLER (Pure Vanilla ES Module)
   ========================================================================== */

const configEl = document.getElementById('mayhenAdminWebmailConfig');

if (configEl) {
    const cfg = JSON.parse(configEl.textContent || '{}');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const toastEl = document.getElementById('webmailStatusToast');
    const readerEmpty = document.getElementById('webmailReaderEmpty');
    const readerContent = document.getElementById('webmailReaderContent');

    const composeModal = document.getElementById('webmailComposeModal');
    const settingsModal = document.getElementById('webmailSettingsModal');
    const composeForm = document.getElementById('webmailComposeForm');
    const quickReplyForm = document.getElementById('webmailQuickReplyForm');

    let activeMessage = null;

    function showToast(message, isOk = true) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.remove('is-ok', 'is-err');
        toastEl.classList.add('is-visible', isOk ? 'is-ok' : 'is-err');
    }

    function openModal(modal) {
        if (modal) modal.classList.add('is-open');
    }

    function closeModal(modal) {
        if (modal) modal.classList.remove('is-open');
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 B';
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / 1048576).toFixed(1)} MB`;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function loadMessage(messageId, rowEl) {
        const url = (cfg.messageUrlTemplate || '').replace('__ID__', String(messageId));
        if (!url) return;

        document.querySelectorAll('.mayhen_admin_webmail_row.is-selected').forEach((el) => {
            el.classList.remove('is-selected');
        });
        if (rowEl) {
            rowEl.classList.add('is-selected');
            rowEl.classList.remove('is-unread');
        }

        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showToast(data.message || 'Không thể tải nội dung thư.', false);
                return;
            }

            activeMessage = data.message;
            renderMessage(activeMessage);
        } catch (err) {
            showToast('Lỗi mạng khi tải chi tiết email.', false);
        }
    }

    function renderMessage(msg) {
        if (!readerContent || !readerEmpty) return;

        readerEmpty.hidden = true;
        readerContent.hidden = false;

        document.getElementById('wmSubject').textContent = msg.subject || '(Không có tiêu đề)';
        document.getElementById('wmFrom').textContent = msg.from_name
            ? `${msg.from_name} <${msg.from_email}>`
            : msg.from_email;
        document.getElementById('wmTo').textContent = (msg.to_emails || []).join(', ') || msg.mailbox_email;
        document.getElementById('wmTime').textContent = msg.received_at_label || '';
        document.getElementById('wmMailboxBadge').textContent = msg.mailbox_email || '';

        const frame = document.getElementById('wmBodyFrame');
        if (frame) {
            const safeDoc = `<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><base target="_blank"><style>body{margin:0;padding:18px 20px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Inter,Roboto,sans-serif;font-size:14px;line-height:1.65;color:#1E293B;background:#FFFFFF;word-break:break-word;}img{max-width:100%;height:auto;}table{max-width:100%!important;}</style></head><body>${msg.body_html || ''}</body></html>`;
            frame.srcdoc = safeDoc;
        }

        const attWrap = document.getElementById('wmAttachments');
        if (attWrap) {
            const list = msg.attachments || [];
            if (list.length > 0) {
                attWrap.hidden = false;
                attWrap.innerHTML = list
                    .map(
                        (att) =>
                            `<a class="mayhen_admin_webmail_att_chip" href="${escapeHtml(att.download_url)}">📎 ${escapeHtml(att.filename)} <span>(${formatBytes(att.size)})</span></a>`
                    )
                    .join('');
            } else {
                attWrap.hidden = true;
                attWrap.innerHTML = '';
            }
        }

        // Gán sẵn thông tin cho khung Trả lời nhanh
        const qrMailbox = document.getElementById('qrMailboxId');
        const qrTo = document.getElementById('qrTo');
        const qrSubject = document.getElementById('qrSubject');
        const qrInReplyTo = document.getElementById('qrInReplyTo');
        const qrTargetLabel = document.getElementById('qrTargetLabel');

        const replyTarget = msg.direction === 'outbound' ? (msg.to_emails?.[0] || '') : msg.from_email;
        const replySubject = /^Re:/i.test(msg.subject || '') ? msg.subject : `Re: ${msg.subject || ''}`;

        if (qrMailbox) qrMailbox.value = String(msg.mailbox_id || '');
        if (qrTo) qrTo.value = replyTarget;
        if (qrSubject) qrSubject.value = replySubject;
        if (qrInReplyTo) qrInReplyTo.value = msg.message_id || '';
        if (qrTargetLabel) qrTargetLabel.textContent = `Trả lời tới ${replyTarget} từ ${msg.mailbox_email}`;
    }

    // Chọn email trong danh sách
    document.querySelectorAll('.mayhen_admin_webmail_row[data-message-id]').forEach((row) => {
        row.addEventListener('click', () => {
            loadMessage(row.dataset.messageId, row);
        });
    });

    // Mở modal Soạn thư mới
    document.querySelectorAll('[data-open-compose]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (composeForm) composeForm.reset();
            const replyInput = document.getElementById('composeInReplyTo');
            if (replyInput) replyInput.value = '';
            document.getElementById('composeModalTitle').textContent = 'Soạn Thư Mới';
            openModal(composeModal);
        });
    });

    // Nút Trả lời & Chuyển tiếp trong khung đọc
    document.getElementById('wmReplyBtn')?.addEventListener('click', () => {
        if (!activeMessage) return;
        const replyTarget = activeMessage.direction === 'outbound'
            ? (activeMessage.to_emails?.[0] || '')
            : activeMessage.from_email;
        const replySubject = /^Re:/i.test(activeMessage.subject || '')
            ? activeMessage.subject
            : `Re: ${activeMessage.subject || ''}`;

        document.getElementById('composeModalTitle').textContent = 'Trả Lời Email';
        document.getElementById('composeMailboxId').value = String(activeMessage.mailbox_id || '');
        document.getElementById('composeTo').value = replyTarget;
        document.getElementById('composeSubject').value = replySubject;
        document.getElementById('composeInReplyTo').value = activeMessage.message_id || '';
        document.getElementById('composeBody').value = `\n\n--- Thư gốc từ ${activeMessage.from_email} (${activeMessage.received_at_label}) ---\n${activeMessage.body_text || ''}`;
        openModal(composeModal);
    });

    document.getElementById('wmForwardBtn')?.addEventListener('click', () => {
        if (!activeMessage) return;
        const fwdSubject = /^Fwd:/i.test(activeMessage.subject || '')
            ? activeMessage.subject
            : `Fwd: ${activeMessage.subject || ''}`;

        document.getElementById('composeModalTitle').textContent = 'Chuyển Tiếp Email';
        document.getElementById('composeMailboxId').value = String(activeMessage.mailbox_id || '');
        document.getElementById('composeTo').value = '';
        document.getElementById('composeSubject').value = fwdSubject;
        document.getElementById('composeInReplyTo').value = '';
        document.getElementById('composeBody').value = `\n\n--- Chuyển tiếp từ ${activeMessage.from_email} (${activeMessage.received_at_label}) ---\n${activeMessage.body_text || ''}`;
        openModal(composeModal);
    });

    // Đánh dấu chưa đọc / Xóa vào thùng rác
    document.getElementById('wmToggleReadBtn')?.addEventListener('click', async () => {
        if (!activeMessage) return;
        const url = (cfg.toggleReadUrlTemplate || '').replace('__ID__', String(activeMessage.id));
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
        });
        const data = await res.json();
        if (data.ok) {
            const row = document.querySelector(`.mayhen_admin_webmail_row[data-message-id="${activeMessage.id}"]`);
            row?.classList.toggle('is-unread', !data.is_read);
            showToast(data.is_read ? 'Đã đánh dấu là Đã đọc.' : 'Đã đánh dấu là Chưa đọc.', true);
        }
    });

    document.getElementById('wmDeleteBtn')?.addEventListener('click', async () => {
        if (!activeMessage) return;
        const url = (cfg.deleteUrlTemplate || '').replace('__ID__', String(activeMessage.id));
        const res = await fetch(url, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
        });
        const data = await res.json();
        if (data.ok) {
            document.querySelector(`.mayhen_admin_webmail_row[data-message-id="${activeMessage.id}"]`)?.remove();
            activeMessage = null;
            if (readerContent) readerContent.hidden = true;
            if (readerEmpty) readerEmpty.hidden = false;
            showToast(data.message || 'Đã xử lý thư.', true);
        }
    });

    // Trả lời nhanh AJAX
    quickReplyForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = quickReplyForm.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(quickReplyForm.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                body: new FormData(quickReplyForm),
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                quickReplyForm.querySelector('textarea').value = '';
                showToast(data.message || 'Đã gửi phản hồi thành công.', true);
            } else {
                showToast(data.message || 'Không thể gửi phản hồi.', false);
            }
        } catch {
            showToast('Lỗi kết nối khi gửi phản hồi.', false);
        } finally {
            if (btn) btn.disabled = false;
        }
    });

    // Đồng bộ IMAP ngay lập tức
    document.getElementById('wmSyncNowBtn')?.addEventListener('click', async (e) => {
        const btn = e.currentTarget;
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = '⏳ Đang kéo thư IMAP...';

        try {
            const body = new FormData();
            if (cfg.activeMailboxId) {
                body.append('mailbox_id', String(cfg.activeMailboxId));
            }
            const res = await fetch(cfg.syncUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                body,
            });
            const data = await res.json();
            showToast(data.message || 'Đã hoàn tất đồng bộ.', Boolean(data.ok));
            if (data.ok && Number(data.fetched) > 0) {
                window.setTimeout(() => window.location.reload(), 900);
            }
        } catch {
            showToast('Không thể kết nối đến máy chủ để đồng bộ thư.', false);
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    });

    // Mở modal Cấu hình 3 hộp thư
    document.querySelectorAll('[data-open-mailbox-settings]').forEach((btn) => {
        btn.addEventListener('click', () => openModal(settingsModal));
    });

    // Đóng modal
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeModal(composeModal);
            closeModal(settingsModal);
        });
    });

    [composeModal, settingsModal].forEach((modal) => {
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) closeModal(modal);
        });
    });

    // Test kết nối IMAP trực tiếp trong modal cấu hình
    document.querySelectorAll('[data-test-mailbox-url]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.dataset.testMailboxUrl;
            const statusSpan = btn.closest('.mayhen_admin_webmail_mailbox_card')?.querySelector('[data-mailbox-test-result]');
            btn.disabled = true;
            if (statusSpan) statusSpan.textContent = 'Đang kiểm tra IMAP...';

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                });
                const data = await res.json();
                if (statusSpan) {
                    statusSpan.textContent = data.message || (data.ok ? 'Kết nối thành công!' : 'Thất bại');
                    statusSpan.style.color = data.ok ? '#065F46' : '#B91C1C';
                }
            } catch {
                if (statusSpan) {
                    statusSpan.textContent = 'Lỗi kết nối mạng.';
                    statusSpan.style.color = '#B91C1C';
                }
            } finally {
                btn.disabled = false;
            }
        });
    });

    // Tự động mở sẵn thư đầu tiên nếu đang có danh sách
    const firstRow = document.querySelector('.mayhen_admin_webmail_row[data-message-id]');
    if (firstRow) {
        loadMessage(firstRow.dataset.messageId, firstRow);
    }
}
