/**
 * MAYHEN.VN — ADMIN BLOG EDITORIAL STUDIO (TINYMCE 8 + QUICK TOOLS + MEDIA PICKER)
 * Vanilla ES Module — Zero External Frameworks
 */

const initBlogEditorStudio = () => {
    const form = document.getElementById('mayhenAdminBlogForm');
    if (!form) {
        return;
    }

    const wrap = document.getElementById('mayhenBlogEditorWrap');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const uploadUrl = form.dataset.uploadUrl || '';
    const mediaUrl = form.dataset.mediaUrl || '';
    const renameMediaUrl = form.dataset.mediaRenameUrl || '';
    const deleteMediaUrl = form.dataset.mediaDeleteUrl || '';
    const publicBaseUrl = (form.dataset.publicBaseUrl || 'https://mayhen.vn/cam-nang-cuoi').replace(/\/$/, '');
    const brandName = form.dataset.brandName || 'Mây Hẹn';
    const tinymceFallbackSrc = form.dataset.tinymceFallback || '';

    // Core form elements
    const titleInput = document.getElementById('mayhenBlogTitle');
    const slugInput = document.getElementById('mayhenBlogSlug');
    const summaryInput = document.getElementById('mayhenBlogSummary');
    const contentTextarea = document.getElementById('mayhenBlogContent');
    const metaTitleInput = document.getElementById('mayhenBlogMetaTitle');
    const metaDescInput = document.getElementById('mayhenBlogMetaDesc');
    const metaKeywordsInput = document.getElementById('mayhenBlogMetaKeywords');
    const statusSelect = document.getElementById('mayhenBlogStatusSelect');
    const publishedAtInput = document.getElementById('mayhenBlogPublishedAt');
    const authorInput = document.getElementById('mayhenBlogAuthor');
    const tagsInput = document.getElementById('mayhenBlogTags');
    const saveActionInput = document.getElementById('mayhenBlogSaveAction');

    // Counters & live previews
    const titleCounter = document.getElementById('mayhenBlogTitleCounter');
    const summaryCounter = document.getElementById('mayhenBlogSummaryCounter');
    const metaTitleCounter = document.getElementById('mayhenBlogMetaTitleCounter');
    const metaDescCounter = document.getElementById('mayhenBlogMetaDescCounter');
    const serpUrl = document.getElementById('mayhenBlogSerpUrl');
    const serpTitle = document.getElementById('mayhenBlogSerpTitle');
    const serpDesc = document.getElementById('mayhenBlogSerpDesc');
    const wordStatChip = document.getElementById('mayhenBlogWordStat');
    const structStatChip = document.getElementById('mayhenBlogStructStat');
    const seoScoreChip = document.getElementById('mayhenBlogSeoScoreChip');
    const seoScoreBadge = document.getElementById('mayhenBlogSeoScoreBadge');
    const seoMeterFill = document.getElementById('mayhenBlogSeoMeterFill');
    const seoChecklist = document.getElementById('mayhenBlogSeoChecklist');
    const tocPreview = document.getElementById('mayhenBlogTocPreview');
    const tocEmpty = document.getElementById('mayhenBlogTocEmpty');
    const tocCount = document.getElementById('mayhenBlogTocCount');
    const engineBadge = document.getElementById('mayhenBlogEngineBadge');
    const toastEl = document.getElementById('mayhenBlogToast');

    // =========================================================================
    // HELPERS
    // =========================================================================
    let toastTimer = null;
    const showToast = (message, type = 'default') => {
        if (!toastEl) {
            return;
        }
        toastEl.textContent = message;
        toastEl.className = 'mayhen_admin_blog_toast is-show' + (type === 'success' ? ' is-success' : (type === 'error' ? ' is-error' : ''));
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.classList.remove('is-show');
        }, 3200);
    };

    const escapeHtml = (str) => String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const slugifyVi = (str) => String(str || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[đĐ]/g, 'd')
        .toLowerCase()
        .replace(/[^a-z0-9\s-]/g, ' ')
        .trim()
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-+|-+$/g, '');

    const getEditorInstance = () => (typeof window.tinymce !== 'undefined' ? window.tinymce.get('mayhenBlogContent') : null);

    const getEditorHtml = () => {
        const ed = getEditorInstance();
        return ed ? ed.getContent() : (contentTextarea?.value || '');
    };

    const setEditorHtml = (html) => {
        const ed = getEditorInstance();
        if (ed) {
            ed.setContent(html);
            ed.save();
        } else if (contentTextarea) {
            contentTextarea.value = html;
        }
        scheduleLiveAudit();
    };

    const insertEditorHtml = (html) => {
        const ed = getEditorInstance();
        if (ed) {
            ed.focus();
            ed.insertContent(html);
            ed.save();
        } else if (contentTextarea) {
            const start = contentTextarea.selectionStart || contentTextarea.value.length;
            const end = contentTextarea.selectionEnd || start;
            contentTextarea.value = contentTextarea.value.slice(0, start) + html + contentTextarea.value.slice(end);
        }
        scheduleLiveAudit();
    };

    const copyText = async (text, okMessage) => {
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(text);
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            }
            showToast(okMessage, 'success');
        } catch {
            showToast('Không thể sao chép tự động, vui lòng sao chép thủ công.', 'error');
        }
    };

    // =========================================================================
    // SLUG, META SERP & LIVE SEO CHECKLIST + AUTO TOC
    // =========================================================================
    let slugTouched = Boolean(slugInput && slugInput.value.trim() !== '');

    const stripTrailingBrand = (raw) => String(raw || '')
        .replace(/\s*[|\-–—]\s*(cẩm nang cưới|thiệp cưới mây hẹn|mây hẹn atelier|mây hẹn)\s*$/iu, '')
        .trim();

    const updateSeoAndStats = () => {
        const titleVal = (titleInput?.value || '').trim();
        const slugVal = (slugInput?.value || slugifyVi(titleVal)).trim();
        const summaryVal = (summaryInput?.value || '').trim();
        const rawMetaTitle = (metaTitleInput?.value || titleVal).trim();
        const rawMetaDesc = (metaDescInput?.value || summaryVal).trim();
        const html = getEditorHtml();

        // Title counter
        if (titleCounter) {
            const len = titleVal.length;
            titleCounter.textContent = `${len}/72 ký tự`;
            titleCounter.className = 'mayhen_admin_blog_counter' + (len >= 40 && len <= 72 ? ' is-good' : (len > 72 ? ' is-warn' : ''));
        }

        // Summary word counter
        const summaryWords = summaryVal ? summaryVal.split(/\s+/).filter(Boolean).length : 0;
        if (summaryCounter) {
            summaryCounter.textContent = `${summaryWords} từ (khuyên 45–70 từ)`;
            summaryCounter.className = 'mayhen_admin_blog_counter' + (summaryWords >= 35 && summaryWords <= 80 ? ' is-good' : (summaryWords > 80 ? ' is-warn' : ''));
        }

        // Meta Title counter & SERP preview (khớp đúng quy chuẩn show.blade.php: Tiêu đề | BrandName)
        const displaySerpTitle = rawMetaTitle
            ? (rawMetaTitle.toLowerCase().includes(brandName.toLowerCase()) ? rawMetaTitle : `${rawMetaTitle} | ${brandName}`)
            : `Tiêu đề bài viết | ${brandName}`;

        if (serpUrl) {
            serpUrl.textContent = `${publicBaseUrl}/${slugVal || 'bai-viet-moi'}`;
        }
        if (serpTitle) {
            serpTitle.textContent = displaySerpTitle;
        }
        if (serpDesc) {
            serpDesc.textContent = (rawMetaDesc || 'Mô tả SEO chuẩn 145–160 ký tự hiển thị trên Google...').slice(0, 170);
        }

        if (metaTitleCounter) {
            const len = rawMetaTitle.length;
            metaTitleCounter.textContent = `${len}/60 ký tự`;
            metaTitleCounter.className = 'mayhen_admin_blog_counter' + (len >= 45 && len <= 60 ? ' is-good' : (len > 60 ? ' is-bad' : ' is-warn'));
        }
        if (metaDescCounter) {
            const len = rawMetaDesc.length;
            metaDescCounter.textContent = `${len}/160 ký tự`;
            metaDescCounter.className = 'mayhen_admin_blog_counter' + (len >= 130 && len <= 165 ? ' is-good' : (len > 165 ? ' is-bad' : ' is-warn'));
        }

        // Parse DOM của nội dung bài viết để đếm chuẩn từ, heading, ảnh, alt, link nội bộ
        const parser = new DOMParser();
        const doc = parser.parseFromString(`<div>${html}</div>`, 'text/html');
        const root = doc.body.firstElementChild;

        const plainText = (root?.textContent || '').replace(/\s+/g, ' ').trim();
        const words = plainText ? plainText.split(' ').filter(Boolean).length : 0;
        const mins = Math.max(1, Math.ceil(words / 200));

        const headings = Array.from(root?.querySelectorAll('h2, h3') || []);
        const h2Count = headings.filter((h) => h.tagName === 'H2').length;
        const images = Array.from(root?.querySelectorAll('img') || []);
        const missingAltCount = images.filter((img) => !(img.getAttribute('alt') || '').trim()).length;
        const links = Array.from(root?.querySelectorAll('a[href]') || []);
        const internalLinks = links.filter((a) => {
            const href = (a.getAttribute('href') || '').trim();
            return href.startsWith('/') || href.includes('mayhen.vn');
        }).length;
        const hasH1InBody = Boolean(root?.querySelector('h1'));

        if (wordStatChip) {
            wordStatChip.textContent = `${words.toLocaleString('vi-VN')} từ • ~${mins} phút đọc`;
        }
        if (structStatChip) {
            structStatChip.textContent = `${h2Count} H2 • ${images.length} ảnh • ${internalLinks} link nội bộ`;
        }

        // Auto TOC Preview
        if (tocPreview && tocEmpty && tocCount) {
            tocCount.textContent = `${headings.length} mục`;
            if (headings.length === 0) {
                tocPreview.innerHTML = '';
                tocEmpty.classList.remove('mayhen_admin_blog_hidden');
            } else {
                tocEmpty.classList.add('mayhen_admin_blog_hidden');
                tocPreview.innerHTML = headings.map((h) => {
                    const cls = h.tagName === 'H3' ? 'is-h3' : 'is-h2';
                    const txt = (h.textContent || '').trim();
                    return `<li class="${cls}">${h.tagName === 'H3' ? '↳ ' : ''}${escapeHtml(txt)}</li>`;
                }).join('');
            }
        }

        // Live SEO Checklist (8 tiêu chí, tổng 100 điểm)
        const coverVal = (document.getElementById('mayhenBlogCoverUrlInput')?.value || '').trim();
        const hasCoverFile = Boolean(document.getElementById('mayhenBlogCoverFileInput')?.files?.length);
        const checks = [
            {
                pass: titleVal.length >= 35 && titleVal.length <= 75,
                points: 15,
                label: titleVal.length === 0
                    ? 'Chưa nhập tiêu đề bài viết (H1)'
                    : `Tiêu đề H1: ${titleVal.length} ký tự (chuẩn 40–72)`,
            },
            {
                pass: rawMetaTitle.length >= 42 && rawMetaTitle.length <= 60 && !/\|\s*cẩm nang cưới/i.test(rawMetaTitle),
                points: 15,
                label: `Meta Title: ${rawMetaTitle.length} ký tự (chuẩn 45–60, không lặp hậu tố)`,
            },
            {
                pass: rawMetaDesc.length >= 125 && rawMetaDesc.length <= 165,
                points: 15,
                label: `Meta Description: ${rawMetaDesc.length} ký tự (chuẩn 135–160)`,
            },
            {
                pass: coverVal !== '' || hasCoverFile,
                points: 10,
                label: (coverVal !== '' || hasCoverFile) ? 'Đã có ảnh đại diện bài viết (Cover)' : 'Chưa chọn ảnh đại diện (Cover 1200×630)',
            },
            {
                pass: words >= 800,
                points: 15,
                label: `Độ dài bài: ${words.toLocaleString('vi-VN')} từ (khuyên ≥ 800 từ)`,
            },
            {
                pass: h2Count >= 3 && !hasH1InBody,
                points: 10,
                label: hasH1InBody
                    ? 'Cảnh báo: Có thẻ H1 trùng trong thân bài (nên đổi sang H2)'
                    : `Cấu trúc mục lục: ${h2Count} thẻ H2 (khuyên ≥ 3 H2)`,
            },
            {
                pass: images.length >= 3 && missingAltCount === 0,
                points: 10,
                label: images.length === 0
                    ? 'Chưa có hình ảnh minh họa trong nội dung'
                    : (missingAltCount > 0 ? `${images.length} ảnh (${missingAltCount} ảnh thiếu Alt)` : `${images.length} ảnh đều có đủ Alt SEO`),
            },
            {
                pass: internalLinks >= 3,
                points: 10,
                label: `Liên kết nội bộ: ${internalLinks} link (khuyên ≥ 3 link liên quan)`,
            },
        ];

        const score = checks.reduce((sum, c) => sum + (c.pass ? c.points : 0), 0);
        const tone = score >= 80 ? 'is-good' : (score >= 55 ? 'is-warn' : 'is-bad');

        if (seoScoreChip) {
            seoScoreChip.textContent = `SEO: ${score}/100`;
            seoScoreChip.className = `mayhen_admin_blog_stat_chip ${tone}`;
        }
        if (seoScoreBadge) {
            seoScoreBadge.textContent = `${score}/100`;
            seoScoreBadge.className = `mayhen_admin_blog_stat_chip ${tone}`;
        }
        if (seoMeterFill) {
            seoMeterFill.style.width = `${score}%`;
            seoMeterFill.style.backgroundColor = score >= 80 ? '#10B981' : (score >= 55 ? '#F59E0B' : '#EF4444');
        }
        if (seoChecklist) {
            seoChecklist.innerHTML = checks.map((c) => `
                <li class="mayhen_admin_blog_seo_check_item ${c.pass ? 'is-pass' : 'is-warn'}">
                    <span class="mayhen_admin_blog_seo_dot">${c.pass ? '✓' : '!'}</span>
                    <span>${escapeHtml(c.label)}</span>
                </li>
            `).join('');
        }
    };

    let auditTimer = null;
    const scheduleLiveAudit = () => {
        clearTimeout(auditTimer);
        auditTimer = setTimeout(updateSeoAndStats, 120);
    };

    titleInput?.addEventListener('input', () => {
        if (!slugTouched && slugInput) {
            slugInput.value = slugifyVi(titleInput.value);
        }
        scheduleLiveAudit();
    });

    slugInput?.addEventListener('input', () => {
        slugTouched = slugInput.value.trim() !== '';
        scheduleLiveAudit();
    });

    [summaryInput, metaTitleInput, metaDescInput, metaKeywordsInput].forEach((el) => {
        el?.addEventListener('input', scheduleLiveAudit);
    });

    // =========================================================================
    // TOPBAR & SIDEBAR QUICK ACTION BUTTONS
    // =========================================================================
    // Status pill sync
    const statusPillsWrap = document.getElementById('mayhenBlogStatusPills');
    const syncStatusPills = (val, emitChange = true) => {
        if (statusSelect) {
            statusSelect.value = val;
            if (emitChange) {
                statusSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        statusPillsWrap?.querySelectorAll('.mayhen_admin_blog_status_pill').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.status === val);
        });
    };

    statusPillsWrap?.addEventListener('click', (e) => {
        const pill = e.target.closest('.mayhen_admin_blog_status_pill');
        if (!pill) {
            return;
        }
        syncStatusPills(pill.dataset.status);
    });

    // Submit helper
    const submitBlogForm = (actionMode = 'index', forcedStatus = null) => {
        if (forcedStatus) {
            syncStatusPills(forcedStatus);
        }
        if (saveActionInput) {
            saveActionInput.value = actionMode;
        }
        const ed = getEditorInstance();
        if (ed) {
            ed.save();
        }
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    document.getElementById('mayhenBlogTopDraftBtn')?.addEventListener('click', () => submitBlogForm('stay', 'draft'));
    document.getElementById('mayhenBlogTopStayBtn')?.addEventListener('click', () => submitBlogForm('stay'));
    document.getElementById('mayhenBlogSideStayBtn')?.addEventListener('click', () => submitBlogForm('stay'));
    document.getElementById('mayhenBlogTopPublishBtn')?.addEventListener('click', () => submitBlogForm('index', 'published'));

    form.addEventListener('submit', () => {
        const ed = getEditorInstance();
        if (ed) {
            ed.save();
        }
    });

    // Ctrl + S shortcut -> Lưu & tiếp tục sửa
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            submitBlogForm('stay');
        }
    });

    // Focus writing mode toggle
    const focusToggleBtn = document.getElementById('mayhenBlogFocusToggleBtn');
    focusToggleBtn?.addEventListener('click', () => {
        const active = wrap?.classList.toggle('is-focus-mode');
        focusToggleBtn.classList.toggle('is-active', Boolean(active));
        focusToggleBtn.textContent = active ? '◧ Hiện cột phải' : '⛶ Tập trung viết';
    });

    // Regen slug & Copy URL
    document.getElementById('mayhenBlogRegenSlugBtn')?.addEventListener('click', () => {
        if (!titleInput || !slugInput) {
            return;
        }
        slugInput.value = slugifyVi(titleInput.value);
        slugTouched = true;
        updateSeoAndStats();
        showToast('Đã tạo lại đường dẫn chuẩn SEO từ tiêu đề.', 'success');
    });

    document.getElementById('mayhenBlogCopyUrlBtn')?.addEventListener('click', () => {
        const slugVal = (slugInput?.value || slugifyVi(titleInput?.value || '')).trim();
        copyText(`${publicBaseUrl}/${slugVal}`, 'Đã sao chép đường dẫn bài viết.');
    });

    // Extract summary from first paragraph of content
    document.getElementById('mayhenBlogExtractSummaryBtn')?.addEventListener('click', () => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(`<div>${getEditorHtml()}</div>`, 'text/html');
        const firstP = Array.from(doc.querySelectorAll('p')).find((p) => (p.textContent || '').trim().length >= 40);
        const text = (firstP?.textContent || doc.body.textContent || '').replace(/\s+/g, ' ').trim();
        if (!text) {
            showToast('Chưa có nội dung bài viết để trích xuất tóm tắt.', 'error');
            return;
        }
        if (summaryInput) {
            summaryInput.value = text.length > 260 ? `${text.slice(0, 257).trim()}...` : text;
            summaryInput.dispatchEvent(new Event('input', { bubbles: true }));
            updateSeoAndStats();
            showToast('Đã trích đoạn mở đầu làm Tóm tắt (Sapo).', 'success');
        }
    });

    // Auto fill SEO fields 1-click
    document.getElementById('mayhenBlogAutoSeoBtn')?.addEventListener('click', () => {
        const cleanTitle = stripTrailingBrand(titleInput?.value || '');
        if (!cleanTitle) {
            showToast('Vui lòng nhập tiêu đề bài viết trước.', 'error');
            return;
        }
        if (slugInput && !slugInput.value.trim()) {
            slugInput.value = slugifyVi(cleanTitle);
            slugTouched = true;
            slugInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (metaTitleInput) {
            metaTitleInput.value = cleanTitle.length > 58 ? cleanTitle.slice(0, 58).trim() : cleanTitle;
            metaTitleInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (metaDescInput) {
            const srcDesc = (summaryInput?.value || '').trim()
                || getEditorHtml().replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            if (srcDesc) {
                metaDescInput.value = srcDesc.length > 158 ? `${srcDesc.slice(0, 155).trim()}...` : srcDesc;
                metaDescInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        updateSeoAndStats();
        showToast('Đã điền nhanh Meta Title & Meta Description chuẩn SEO.', 'success');
    });

    // Set published_at to NOW
    document.getElementById('mayhenBlogNowBtn')?.addEventListener('click', () => {
        if (!publishedAtInput) {
            return;
        }
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        publishedAtInput.value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
        publishedAtInput.dispatchEvent(new Event('change', { bubbles: true }));
        showToast('Đã đặt thời gian xuất bản về thời điểm hiện tại.', 'success');
    });

    // Quick author chips & tag chips
    document.querySelectorAll('[data-set-author]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (authorInput) {
                authorInput.value = btn.dataset.setAuthor || '';
                authorInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });

    document.querySelectorAll('[data-add-tag]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!tagsInput) {
                return;
            }
            const tag = (btn.dataset.addTag || '').trim();
            const existing = tagsInput.value.split(',').map((t) => t.trim()).filter(Boolean);
            if (!existing.some((t) => t.toLowerCase() === tag.toLowerCase())) {
                existing.push(tag);
                tagsInput.value = existing.join(', ');
                tagsInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });

    // =========================================================================
    // QUICK INSERT SNIPPETS & INTERNAL LINK POPOVER
    // =========================================================================
    const quickSnippets = {
        'callout-note': `<div class="callout-note"><p><strong>Tóm tắt nhanh:</strong> Nhập câu trả lời trực diện 2–3 dòng cho người đọc bận rộn và chuẩn AI Search...</p></div><p></p>`,
        'callout-tip': `<div class="callout-tip"><p><strong>Mẹo thực tế từ Mây Hẹn:</strong> Chia sẻ bí quyết áp dụng ngay hoặc gợi ý trải nghiệm <a href="/tao-thiep">tạo thiệp cưới online miễn phí</a>.</p></div><p></p>`,
        'callout-warning': `<div class="callout-warning"><p><strong>Lưu ý quan trọng cần tránh:</strong></p><ul><li><strong>Sai lầm 1:</strong> Mô tả ngắn gọn và cách khắc phục...</li><li><strong>Sai lầm 2:</strong> Mô tả ngắn gọn và cách khắc phục...</li></ul></div><p></p>`,
        'table': `<table><caption>Bảng so sánh chi tiết</caption><thead><tr><th>Tiêu chí đánh giá</th><th>Phương án 1</th><th>Phương án 2</th></tr></thead><tbody><tr><td><strong>Thời gian thực hiện</strong></td><td>Nhanh (5–10 phút)</td><td>Cần chuẩn bị trước</td></tr><tr><td><strong>Chi phí dự kiến</strong></td><td>Miễn phí / Tiết kiệm</td><td>Theo số lượng</td></tr><tr><td><strong>Phù hợp với</strong></td><td>Cặp đôi hiện đại</td><td>Tiệc truyền thống</td></tr></tbody></table><p></p>`,
        'blockquote': `<blockquote><p><strong>Mẫu lời mời gợi ý:</strong><br>Sự hiện diện của Quý khách là niềm vinh hạnh lớn của hai bên gia đình. Kính mong Quý khách vui lòng phản hồi trước ngày [Ngày/Tháng/Năm].</p><cite>— Gợi ý mẫu câu chuẩn lễ nghi Mây Hẹn</cite></blockquote><p></p>`,
        'faq': `<h2>Giải đáp các câu hỏi thường gặp (FAQ)</h2><h3>Câu hỏi thường gặp số 1?</h3><p>Trả lời trực diện, dễ hiểu trong 2–3 câu ngắn gọn.</p><h3>Câu hỏi thường gặp số 2?</h3><p>Trả lời trực diện, dễ hiểu trong 2–3 câu ngắn gọn.</p><h3>Câu hỏi thường gặp số 3?</h3><p>Trả lời trực diện, dễ hiểu trong 2–3 câu ngắn gọn.</p><p></p>`,
    };

    document.querySelectorAll('[data-quick-insert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.quickInsert;
            if (key && quickSnippets[key]) {
                insertEditorHtml(quickSnippets[key]);
                showToast('Đã chèn khối mẫu vào trình soạn thảo.', 'success');
            }
        });
    });

    // Internal link quick popover
    const linkToggleBtn = document.getElementById('mayhenBlogQuickLinkToggleBtn');
    const linkPopover = document.getElementById('mayhenBlogQuickLinkPopover');
    const linkSearchInput = document.getElementById('mayhenBlogQuickLinkSearch');
    const linkList = document.getElementById('mayhenBlogQuickLinkList');

    linkToggleBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        linkPopover?.classList.toggle('mayhen_admin_blog_hidden');
        if (linkPopover && !linkPopover.classList.contains('mayhen_admin_blog_hidden')) {
            linkSearchInput?.focus();
        }
    });

    document.addEventListener('click', (e) => {
        if (linkPopover && !linkPopover.classList.contains('mayhen_admin_blog_hidden')) {
            if (!linkPopover.contains(e.target) && e.target !== linkToggleBtn) {
                linkPopover.classList.add('mayhen_admin_blog_hidden');
            }
        }
    });

    linkSearchInput?.addEventListener('input', () => {
        const kw = linkSearchInput.value.trim().toLowerCase();
        linkList?.querySelectorAll('.mayhen_admin_blog_link_item').forEach((item) => {
            const hay = `${item.dataset.internalLabel || ''} ${item.dataset.internalUrl || ''}`.toLowerCase();
            item.classList.toggle('mayhen_admin_blog_hidden', kw !== '' && !hay.includes(kw));
        });
    });

    linkList?.addEventListener('click', (e) => {
        const item = e.target.closest('.mayhen_admin_blog_link_item');
        if (!item) {
            return;
        }
        const url = item.dataset.internalUrl || '';
        const label = item.dataset.internalLabel || url;
        const ed = getEditorInstance();
        const selectedText = ed ? ed.selection.getContent({ format: 'text' }).trim() : '';
        const anchorText = selectedText || label;

        insertEditorHtml(`<a href="${escapeHtml(url)}">${escapeHtml(anchorText)}</a>`);
        linkPopover?.classList.add('mayhen_admin_blog_hidden');
        showToast(`Đã chèn link nội bộ ${url}`, 'success');
    });

    // Clean HTML button
    document.getElementById('mayhenBlogCleanHtmlBtn')?.addEventListener('click', () => {
        let html = getEditorHtml();
        html = html
            .replace(/<p>(\s|&nbsp;|<br\s*\/?>)*<\/p>/gi, '')
            .replace(/\sstyle="[^"]*"/gi, '')
            .replace(/(["'])(?:\.\.\/)+((?:assets|storage)\/[^"']+)\1/gi, '$1/$2$1')
            .replace(new RegExp(`(["'])https?:\\/\\/(?:localhost|127\\.0\\.0\\.1|mayhen\\.vn|www\\.mayhen\\.vn)(?::\\d+)?(\\/(?:assets|storage)\\/[^"']+)\\1`, 'gi'), '$1$2$1');
        setEditorHtml(html.trim());
        showToast('Đã dọn thẻ rỗng, style thừa và chuẩn hóa đường dẫn ảnh.', 'success');
    });

    // =========================================================================
    // PASTE HTML MODAL & LIVE PREVIEW MODAL
    // =========================================================================
    const htmlModal = document.getElementById('mayhenBlogHtmlModal');
    const htmlPasteInput = document.getElementById('mayhenBlogHtmlPasteInput');
    const closeHtmlModal = () => htmlModal?.classList.add('mayhen_admin_blog_hidden');

    document.getElementById('mayhenBlogPasteHtmlBtn')?.addEventListener('click', () => {
        if (htmlPasteInput) {
            htmlPasteInput.value = '';
        }
        htmlModal?.classList.remove('mayhen_admin_blog_hidden');
        htmlPasteInput?.focus();
    });
    document.querySelectorAll('[data-close-html-modal]').forEach((el) => el.addEventListener('click', closeHtmlModal));

    document.getElementById('mayhenBlogHtmlInsertBtn')?.addEventListener('click', () => {
        const raw = (htmlPasteInput?.value || '').trim();
        if (!raw) {
            showToast('Vui lòng dán mã HTML trước.', 'error');
            return;
        }
        insertEditorHtml(raw);
        closeHtmlModal();
        showToast('Đã chèn mã HTML vào bài viết.', 'success');
    });

    document.getElementById('mayhenBlogHtmlReplaceBtn')?.addEventListener('click', () => {
        const raw = (htmlPasteInput?.value || '').trim();
        if (!raw) {
            showToast('Vui lòng dán mã HTML trước.', 'error');
            return;
        }
        setEditorHtml(raw);
        closeHtmlModal();
        showToast('Đã nạp toàn bộ mã HTML vào trình soạn thảo.', 'success');
    });

    // Live Preview Modal
    const previewModal = document.getElementById('mayhenBlogPreviewModal');
    const previewCanvas = document.getElementById('mayhenBlogPreviewCanvas');
    const closePreviewModal = () => previewModal?.classList.add('mayhen_admin_blog_hidden');

    document.getElementById('mayhenBlogPreviewBtn')?.addEventListener('click', () => {
        if (!previewCanvas) {
            return;
        }
        const title = (titleInput?.value || 'Chưa có tiêu đề bài viết').trim();
        const summary = (summaryInput?.value || '').trim();
        const coverSrc = document.getElementById('mayhenBlogCoverPreviewImg')?.getAttribute('src') || '';
        const coverVisible = !document.getElementById('mayhenBlogCoverPreviewWrap')?.classList.contains('mayhen_admin_blog_hidden');

        previewCanvas.innerHTML = `
            <h1>${escapeHtml(title)}</h1>
            ${summary ? `<div class="mayhen_admin_blog_preview_lead">${escapeHtml(summary)}</div>` : ''}
            ${coverVisible && coverSrc ? `<img src="${escapeHtml(coverSrc)}" alt="${escapeHtml(title)}" class="mayhen_admin_blog_preview_cover">` : ''}
            <div>${getEditorHtml()}</div>
        `;
        previewModal?.classList.remove('mayhen_admin_blog_hidden');
    });
    document.querySelectorAll('[data-close-preview-modal]').forEach((el) => el.addEventListener('click', closePreviewModal));

    // =========================================================================
    // COVER IMAGE DRAG & DROP + LIVE PREVIEW
    // =========================================================================
    const coverFileInput = document.getElementById('mayhenBlogCoverFileInput');
    const coverUrlInput = document.getElementById('mayhenBlogCoverUrlInput');
    const removeCoverHidden = document.getElementById('mayhenBlogRemoveCoverHidden');
    const coverDropzone = document.getElementById('mayhenBlogCoverDropzone');
    const coverPreviewWrap = document.getElementById('mayhenBlogCoverPreviewWrap');
    const coverPreviewImg = document.getElementById('mayhenBlogCoverPreviewImg');

    const applyCoverPreview = (src, updateUrlField = false) => {
        if (!coverPreviewWrap || !coverPreviewImg) {
            return;
        }
        if (src) {
            coverPreviewImg.src = src;
            coverPreviewWrap.classList.remove('mayhen_admin_blog_hidden');
            if (removeCoverHidden) {
                removeCoverHidden.value = '0';
                removeCoverHidden.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (updateUrlField && coverUrlInput) {
                coverUrlInput.value = src;
                coverUrlInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        } else {
            coverPreviewImg.removeAttribute('src');
            coverPreviewWrap.classList.add('mayhen_admin_blog_hidden');
        }
        scheduleLiveAudit();
    };

    const handleCoverFileSelected = (file) => {
        if (!file || !file.type.startsWith('image/')) {
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (typeof ev.target?.result === 'string') {
                applyCoverPreview(ev.target.result, false);
                if (coverUrlInput) {
                    coverUrlInput.value = '';
                }
            }
        };
        reader.readAsDataURL(file);
    };

    coverDropzone?.addEventListener('click', () => coverFileInput?.click());
    document.getElementById('mayhenBlogTriggerCoverUploadBtn')?.addEventListener('click', () => coverFileInput?.click());
    coverDropzone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        coverDropzone.classList.add('is-dragover');
    });
    coverDropzone?.addEventListener('dragleave', () => coverDropzone.classList.remove('is-dragover'));
    coverDropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        coverDropzone.classList.remove('is-dragover');
        if (e.dataTransfer?.files?.length && coverFileInput) {
            coverFileInput.files = e.dataTransfer.files;
            handleCoverFileSelected(e.dataTransfer.files[0]);
        }
    });

    coverFileInput?.addEventListener('change', () => {
        if (coverFileInput.files?.[0]) {
            handleCoverFileSelected(coverFileInput.files[0]);
        }
    });

    coverUrlInput?.addEventListener('input', () => {
        const val = coverUrlInput.value.trim();
        if (val.startsWith('/assets/') || val.startsWith('/storage/') || val.startsWith('http')) {
            applyCoverPreview(val, false);
        } else if (val === '') {
            applyCoverPreview('', false);
        }
    });

    document.getElementById('mayhenBlogCoverRemoveBtn')?.addEventListener('click', () => {
        if (coverFileInput) {
            coverFileInput.value = '';
        }
        if (coverUrlInput) {
            coverUrlInput.value = '';
            coverUrlInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (removeCoverHidden) {
            removeCoverHidden.value = '1';
            removeCoverHidden.dispatchEvent(new Event('change', { bubbles: true }));
        }
        applyCoverPreview('', false);
    });

    // =========================================================================
    // POPUP MEDIA PICKER (DUYỆT ẢNH, TẢI HÀNG LOẠT, INSPECTOR, ĐỔI TÊN, XÓA, CHÈN)
    // =========================================================================
    const mediaModal = document.getElementById('mayhenBlogMediaModal');
    const mediaModalTitle = document.getElementById('mayhenBlogMediaModalTitle');
    const mediaModalBody = document.getElementById('mayhenBlogMediaModalBody');
    const mediaDragOverlay = document.getElementById('mayhenBlogMediaDragOverlay');
    const mediaTabLibrary = document.getElementById('mayhenBlogMediaTabLibrary');
    const mediaTabUpload = document.getElementById('mayhenBlogMediaTabUpload');
    const mediaGrid = document.getElementById('mayhenBlogMediaGrid');
    const mediaSearch = document.getElementById('mayhenBlogMediaSearch');
    const mediaFolderSelect = document.getElementById('mayhenBlogMediaFolder');
    const mediaSortSelect = document.getElementById('mayhenBlogMediaSort');
    const mediaMultiBtn = document.getElementById('mayhenBlogMediaMultiToggleBtn');
    const mediaConfirmBtn = document.getElementById('mayhenBlogMediaConfirmBtn');
    const mediaSelectionInfo = document.getElementById('mayhenBlogMediaSelectionInfo');

    const inspectorEmpty = document.getElementById('mayhenBlogInspectorEmpty');
    const inspectorContent = document.getElementById('mayhenBlogInspectorContent');
    const inspectorImg = document.getElementById('mayhenBlogInspectorImg');
    const inspectorDims = document.getElementById('mayhenBlogInspectorDims');
    const inspectorSize = document.getElementById('mayhenBlogInspectorSize');
    const inspectorExt = document.getElementById('mayhenBlogInspectorExt');
    const inspectorDate = document.getElementById('mayhenBlogInspectorDate');
    const inspectorUsageBox = document.getElementById('mayhenBlogInspectorUsageBox');
    const inspectorAlt = document.getElementById('mayhenBlogInspectorAlt');
    const inspectorCaption = document.getElementById('mayhenBlogInspectorCaption');
    const inspectorCaptionGroup = document.getElementById('mayhenBlogInspectorCaptionGroup');
    const inspectorFigureGroup = document.getElementById('mayhenBlogInspectorFigureGroup');
    const inspectorWrapFigure = document.getElementById('mayhenBlogInspectorWrapFigure');
    const inspectorRenameGroup = document.getElementById('mayhenBlogInspectorRenameGroup');
    const inspectorRenameInput = document.getElementById('mayhenBlogInspectorRenameInput');
    const inspectorOpenBtn = document.getElementById('mayhenBlogInspectorOpenBtn');
    const inspectorDeleteBtn = document.getElementById('mayhenBlogInspectorDeleteBtn');

    const uploadPrefixInput = document.getElementById('mayhenBlogUploadPrefix');
    const modalUploadZone = document.getElementById('mayhenBlogModalUploadZone');
    const modalFileInput = document.getElementById('mayhenBlogModalFileInput');
    const uploadStatusBox = document.getElementById('mayhenBlogUploadStatus');

    const mediaState = {
        mode: 'editor', // 'editor' | 'cover' | 'tinymce_picker'
        tinymceCallback: null,
        items: [],
        selectedUrls: [],
        activeItem: null,
        multiSelect: false,
        view: 'grid',
        tab: 'library',
        loadedOnce: false,
    };

    const switchMediaTab = (tabName) => {
        mediaState.tab = tabName;
        mediaModal?.querySelectorAll('[data-media-tab]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.mediaTab === tabName);
        });
        mediaTabLibrary?.classList.toggle('mayhen_admin_blog_hidden', tabName !== 'library');
        mediaTabUpload?.classList.toggle('mayhen_admin_blog_hidden', tabName !== 'upload');
    };

    const updateSelectionFooter = () => {
        const count = mediaState.selectedUrls.length;
        if (mediaSelectionInfo) {
            if (count === 0) {
                mediaSelectionInfo.textContent = 'Chưa chọn ảnh nào';
            } else if (count === 1 && mediaState.activeItem) {
                mediaSelectionInfo.textContent = `Đã chọn: ${mediaState.activeItem.name}`;
            } else {
                mediaSelectionInfo.textContent = `Đã chọn ${count} ảnh để chèn hàng loạt`;
            }
        }
        if (mediaConfirmBtn) {
            mediaConfirmBtn.disabled = count === 0;
            if (mediaState.mode === 'cover') {
                mediaConfirmBtn.textContent = 'Đặt làm ảnh đại diện';
            } else if (mediaState.mode === 'tinymce_picker') {
                mediaConfirmBtn.textContent = 'Chọn ảnh này';
            } else {
                mediaConfirmBtn.textContent = count > 1 ? `Chèn ${count} ảnh vào bài viết` : 'Chèn vào bài viết';
            }
        }
    };

    const renderInspector = (item) => {
        mediaState.activeItem = item || null;
        if (!item) {
            inspectorEmpty?.classList.remove('mayhen_admin_blog_hidden');
            inspectorContent?.classList.add('mayhen_admin_blog_hidden');
            return;
        }

        inspectorEmpty?.classList.add('mayhen_admin_blog_hidden');
        inspectorContent?.classList.remove('mayhen_admin_blog_hidden');

        if (inspectorImg) {
            inspectorImg.src = item.url;
            inspectorImg.alt = item.suggested_alt || item.name;
        }
        if (inspectorDims) {
            inspectorDims.textContent = (item.width && item.height) ? `${item.width} × ${item.height} px` : '—';
        }
        if (inspectorSize) {
            inspectorSize.textContent = item.size_human || '—';
        }
        if (inspectorExt) {
            inspectorExt.textContent = item.ext || '—';
        }
        if (inspectorDate) {
            inspectorDate.textContent = item.mtime_human || '—';
        }
        if (inspectorAlt) {
            inspectorAlt.value = item.suggested_alt || '';
        }
        if (inspectorCaption) {
            inspectorCaption.value = '';
        }
        if (inspectorOpenBtn) {
            inspectorOpenBtn.href = item.url;
        }

        // Usage indicator
        if (inspectorUsageBox) {
            if (item.usage_count > 0) {
                const titles = (item.used_in || []).map((p) => `#${p.id} ${p.title}`).join('; ');
                inspectorUsageBox.textContent = `Đang gắn ở ${item.usage_count} bài viết: ${titles}`;
                inspectorUsageBox.classList.remove('mayhen_admin_blog_hidden');
            } else {
                inspectorUsageBox.classList.add('mayhen_admin_blog_hidden');
            }
        }

        // Show/hide editor-specific & rename/delete controls
        const isEditorMode = mediaState.mode === 'editor';
        inspectorCaptionGroup?.classList.toggle('mayhen_admin_blog_hidden', !isEditorMode);
        inspectorFigureGroup?.classList.toggle('mayhen_admin_blog_hidden', !isEditorMode);

        const canRename = item.folder === 'blog';
        inspectorRenameGroup?.classList.toggle('mayhen_admin_blog_hidden', !canRename);
        if (inspectorRenameInput && canRename) {
            inspectorRenameInput.value = item.name.replace(/\.[^.]+$/, '');
        }
        inspectorDeleteBtn?.classList.toggle('mayhen_admin_blog_hidden', !item.can_manage);
    };

    const renderMediaGrid = () => {
        if (!mediaGrid) {
            return;
        }
        mediaGrid.classList.toggle('is-list', mediaState.view === 'list');

        if (!mediaState.items.length) {
            mediaGrid.innerHTML = `<div class="mayhen_admin_blog_inspector_empty" style="grid-column:1/-1;"><h4>Chưa tìm thấy ảnh phù hợp</h4><p>Hãy kéo thả ảnh vào đây hoặc chuyển sang tab "Tải ảnh mới lên".</p></div>`;
            return;
        }

        mediaGrid.innerHTML = mediaState.items.map((item) => {
            const selected = mediaState.selectedUrls.includes(item.url);
            const dimLabel = (item.width && item.height) ? `${item.width}×${item.height}` : item.ext;
            return `
                <button type="button" class="mayhen_admin_blog_media_card ${selected ? 'is-selected' : ''}" data-media-url="${escapeHtml(item.url)}">
                    <div class="mayhen_admin_blog_media_thumb_wrap">
                        <img src="${escapeHtml(item.url)}" alt="${escapeHtml(item.suggested_alt || item.name)}" loading="lazy" decoding="async">
                        <span class="mayhen_admin_blog_media_check">✓</span>
                        ${item.usage_count > 0 ? `<span class="mayhen_admin_blog_media_usage">Dùng (${item.usage_count})</span>` : ''}
                        <span class="mayhen_admin_blog_media_badge">${escapeHtml(item.ext)} • ${escapeHtml(item.size_human)}</span>
                    </div>
                    <div class="mayhen_admin_blog_media_meta">
                        <span class="mayhen_admin_blog_media_name" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</span>
                        <span class="mayhen_admin_blog_media_sub">${escapeHtml(dimLabel)} • ${escapeHtml(item.mtime_human)}</span>
                    </div>
                </button>
            `;
        }).join('');
    };

    const fetchMediaLibrary = async (autoSelectUrls = []) => {
        if (!mediaUrl || !mediaGrid) {
            return;
        }
        mediaGrid.innerHTML = `<div class="mayhen_admin_blog_inspector_empty" style="grid-column:1/-1;"><h4>Đang quét thư viện ảnh...</h4></div>`;

        try {
            const url = new URL(mediaUrl, window.location.origin);
            url.searchParams.set('folder', mediaFolderSelect?.value || 'blog');
            url.searchParams.set('sort', mediaSortSelect?.value || 'newest');
            const q = (mediaSearch?.value || '').trim();
            if (q) {
                url.searchParams.set('search', q);
            }

            const res = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            const data = await res.json();
            mediaState.items = Array.isArray(data.items) ? data.items : [];
            mediaState.loadedOnce = true;

            // Update folder option counts
            if (data.counts && mediaFolderSelect) {
                const labels = {
                    blog: `Thư viện Blog (/images/blog) — ${data.counts.blog ?? 0}`,
                    all: `Tất cả thư viện — ${data.counts.all ?? 0}`,
                    news: `Thư viện Tin tức (/images/news) — ${data.counts.news ?? 0}`,
                    legacy_covers: `Ảnh bìa cũ (/storage/blog_covers) — ${data.counts.legacy_covers ?? 0}`,
                };
                Array.from(mediaFolderSelect.options).forEach((opt) => {
                    if (labels[opt.value]) {
                        opt.textContent = labels[opt.value];
                    }
                });
                if (typeof window.refreshAdminSlimSelect === 'function') {
                    window.refreshAdminSlimSelect(mediaFolderSelect);
                }
            }

            if (autoSelectUrls.length > 0) {
                mediaState.selectedUrls = mediaState.mode === 'editor' ? autoSelectUrls : [autoSelectUrls[0]];
                const firstFound = mediaState.items.find((i) => i.url === mediaState.selectedUrls[0]) || null;
                renderInspector(firstFound);
            } else {
                mediaState.selectedUrls = mediaState.selectedUrls.filter((u) => mediaState.items.some((i) => i.url === u));
                const active = mediaState.items.find((i) => i.url === mediaState.selectedUrls[mediaState.selectedUrls.length - 1]) || null;
                renderInspector(active);
            }

            renderMediaGrid();
            updateSelectionFooter();
        } catch {
            mediaGrid.innerHTML = `<div class="mayhen_admin_blog_inspector_empty" style="grid-column:1/-1;"><h4>Không thể tải thư viện ảnh</h4><p>Vui lòng thử bấm Quét lại.</p></div>`;
        }
    };

    const buildImageHtmlForEditor = (item, customAlt = '', customCaption = '', wrapFigure = true) => {
        const alt = (customAlt || item.suggested_alt || item.name.replace(/\.[^.]+$/, '')).trim();
        const widthAttr = item.width ? ` width="${item.width}"` : '';
        const heightAttr = item.height ? ` height="${item.height}"` : '';
        const imgTag = `<img src="${escapeHtml(item.url)}" alt="${escapeHtml(alt)}"${widthAttr}${heightAttr} loading="lazy" decoding="async">`;

        if (!wrapFigure) {
            return `<p>${imgTag}</p>`;
        }
        const captionHtml = customCaption ? `<figcaption>${escapeHtml(customCaption)}</figcaption>` : '';
        return `<figure>${imgTag}${captionHtml}</figure><p></p>`;
    };

    const confirmMediaSelection = () => {
        if (!mediaState.selectedUrls.length) {
            return;
        }
        const pickedItems = mediaState.selectedUrls
            .map((u) => mediaState.items.find((i) => i.url === u))
            .filter(Boolean);

        if (!pickedItems.length) {
            return;
        }

        if (mediaState.mode === 'cover') {
            const chosen = pickedItems[0];
            if (coverFileInput) {
                coverFileInput.value = '';
            }
            applyCoverPreview(chosen.url, true);
            closeMediaModal();
            showToast(`Đã chọn ảnh đại diện: ${chosen.name}`, 'success');
            return;
        }

        if (mediaState.mode === 'tinymce_picker' && typeof mediaState.tinymceCallback === 'function') {
            const chosen = pickedItems[0];
            const altVal = (inspectorAlt?.value || chosen.suggested_alt || '').trim();
            mediaState.tinymceCallback(chosen.url, { alt: altVal, title: altVal });
            mediaState.tinymceCallback = null;
            closeMediaModal();
            return;
        }

        // Default: 'editor' (chèn 1 hoặc nhiều ảnh vào TinyMCE)
        const wrapFigure = inspectorWrapFigure ? inspectorWrapFigure.checked : true;
        let html = '';
        pickedItems.forEach((item, idx) => {
            const isActive = mediaState.activeItem && item.url === mediaState.activeItem.url;
            const altVal = isActive ? (inspectorAlt?.value || item.suggested_alt || '') : (item.suggested_alt || '');
            const capVal = (isActive && pickedItems.length === 1) ? (inspectorCaption?.value || '').trim() : '';
            html += buildImageHtmlForEditor(item, altVal, capVal, wrapFigure);
            if (idx === pickedItems.length - 1 && !html.endsWith('<p></p>')) {
                html += '<p></p>';
            }
        });

        insertEditorHtml(html);
        closeMediaModal();
        showToast(pickedItems.length > 1 ? `Đã chèn ${pickedItems.length} ảnh vào bài viết.` : `Đã chèn ảnh ${pickedItems[0].name} vào bài viết.`, 'success');
    };

    const openMediaModal = (mode = 'editor', tinymceCb = null) => {
        mediaState.mode = mode;
        mediaState.tinymceCallback = tinymceCb;
        mediaState.selectedUrls = [];
        mediaState.multiSelect = false;
        mediaMultiBtn?.classList.remove('is-active');
        mediaMultiBtn?.classList.toggle('mayhen_admin_blog_hidden', mode !== 'editor');

        if (mediaModalTitle) {
            mediaModalTitle.textContent = mode === 'cover'
                ? 'Chọn Ảnh Đại Diện (Cover) Cho Bài Viết'
                : 'Chọn Ảnh Chèn Vào Nội Dung Bài Viết';
        }
        if (uploadPrefixInput && !uploadPrefixInput.value.trim()) {
            uploadPrefixInput.value = (slugInput?.value || slugifyVi(titleInput?.value || '')).trim();
        }

        switchMediaTab('library');
        renderInspector(null);
        updateSelectionFooter();
        mediaModal?.classList.remove('mayhen_admin_blog_hidden');
        fetchMediaLibrary();
    };

    const closeMediaModal = () => {
        mediaModal?.classList.add('mayhen_admin_blog_hidden');
        mediaState.tinymceCallback = null;
    };

    document.getElementById('mayhenBlogOpenEditorMediaBtn')?.addEventListener('click', () => openMediaModal('editor'));
    document.getElementById('mayhenBlogOpenCoverMediaBtn')?.addEventListener('click', () => openMediaModal('cover'));
    document.getElementById('mayhenBlogCoverChangeBtn')?.addEventListener('click', () => openMediaModal('cover'));
    document.querySelectorAll('[data-close-media-modal]').forEach((el) => el.addEventListener('click', closeMediaModal));
    mediaConfirmBtn?.addEventListener('click', confirmMediaSelection);

    mediaModal?.querySelectorAll('[data-media-tab]').forEach((btn) => {
        btn.addEventListener('click', () => switchMediaTab(btn.dataset.mediaTab));
    });

    mediaModal?.querySelectorAll('[data-media-view]').forEach((btn) => {
        btn.addEventListener('click', () => {
            mediaState.view = btn.dataset.mediaView || 'grid';
            mediaModal.querySelectorAll('[data-media-view]').forEach((b) => b.classList.toggle('is-active', b === btn));
            renderMediaGrid();
        });
    });

    mediaMultiBtn?.addEventListener('click', () => {
        mediaState.multiSelect = !mediaState.multiSelect;
        mediaMultiBtn.classList.toggle('is-active', mediaState.multiSelect);
    });

    document.getElementById('mayhenBlogMediaRefreshBtn')?.addEventListener('click', () => fetchMediaLibrary());
    mediaFolderSelect?.addEventListener('change', () => fetchMediaLibrary());
    mediaSortSelect?.addEventListener('change', () => fetchMediaLibrary());

    let mediaSearchTimer = null;
    mediaSearch?.addEventListener('input', () => {
        clearTimeout(mediaSearchTimer);
        mediaSearchTimer = setTimeout(() => fetchMediaLibrary(), 220);
    });

    // Event delegation on Media Grid (click select + double-click quick insert)
    mediaGrid?.addEventListener('click', (e) => {
        const card = e.target.closest('.mayhen_admin_blog_media_card');
        if (!card) {
            return;
        }
        const url = card.dataset.mediaUrl || '';
        const item = mediaState.items.find((i) => i.url === url);
        if (!item) {
            return;
        }

        const allowMulti = mediaState.mode === 'editor' && (mediaState.multiSelect || e.ctrlKey || e.metaKey);
        if (allowMulti) {
            if (mediaState.selectedUrls.includes(url)) {
                mediaState.selectedUrls = mediaState.selectedUrls.filter((u) => u !== url);
            } else {
                mediaState.selectedUrls.push(url);
            }
        } else {
            mediaState.selectedUrls = [url];
        }

        const active = mediaState.selectedUrls.includes(url)
            ? item
            : (mediaState.items.find((i) => i.url === mediaState.selectedUrls[mediaState.selectedUrls.length - 1]) || null);

        renderInspector(active);
        renderMediaGrid();
        updateSelectionFooter();
    });

    mediaGrid?.addEventListener('dblclick', (e) => {
        const card = e.target.closest('.mayhen_admin_blog_media_card');
        if (!card) {
            return;
        }
        const url = card.dataset.mediaUrl || '';
        const item = mediaState.items.find((i) => i.url === url);
        if (!item) {
            return;
        }
        mediaState.selectedUrls = [url];
        renderInspector(item);
        confirmMediaSelection();
    });

    // Inspector actions: Copy URL, Rename, Delete
    document.getElementById('mayhenBlogInspectorCopyBtn')?.addEventListener('click', () => {
        if (mediaState.activeItem) {
            copyText(mediaState.activeItem.url, 'Đã sao chép đường dẫn ảnh.');
        }
    });

    document.getElementById('mayhenBlogInspectorRenameBtn')?.addEventListener('click', async () => {
        if (!mediaState.activeItem || !renameMediaUrl) {
            return;
        }
        const newName = (inspectorRenameInput?.value || '').trim();
        if (!newName) {
            showToast('Vui lòng nhập tên tệp mới.', 'error');
            return;
        }

        try {
            const res = await fetch(renameMediaUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    url: mediaState.activeItem.url,
                    new_name: newName,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showToast(data.message || 'Không thể đổi tên tệp.', 'error');
                return;
            }

            // Đồng bộ ngay trong editor & cover hiện tại nếu đang dùng URL cũ
            if (data.old_url && data.new_url && data.old_url !== data.new_url) {
                const curHtml = getEditorHtml();
                if (curHtml.includes(data.old_url)) {
                    setEditorHtml(curHtml.split(data.old_url).join(data.new_url));
                }
                if (coverUrlInput && coverUrlInput.value.trim() === data.old_url) {
                    applyCoverPreview(data.new_url, true);
                }
            }

            showToast(data.message || 'Đã đổi tên tệp thành công.', 'success');
            await fetchMediaLibrary([data.new_url]);
        } catch {
            showToast('Lỗi kết nối khi đổi tên tệp.', 'error');
        }
    });

    inspectorDeleteBtn?.addEventListener('click', async () => {
        if (!mediaState.activeItem || !deleteMediaUrl) {
            return;
        }
        const target = mediaState.activeItem;
        if (!window.confirm(`Bạn có chắc muốn xóa ảnh "${target.name}" khỏi thư viện?`)) {
            return;
        }

        const sendDelete = async (force = false) => {
            const res = await fetch(deleteMediaUrl, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({ url: target.url, force }),
            });
            return { res, data: await res.json() };
        };

        try {
            let { res, data } = await sendDelete(false);
            if (res.status === 409 && data.in_use) {
                const usedNames = (data.used_in || []).map((p) => `#${p.id} ${p.title}`).join('\n- ');
                const forceOk = window.confirm(`${data.message}\n\nBài viết đang dùng:\n- ${usedNames}\n\nBấm OK để vẫn xóa vĩnh viễn ảnh này?`);
                if (!forceOk) {
                    return;
                }
                ({ res, data } = await sendDelete(true));
            }

            if (!res.ok || !data.success) {
                showToast(data.message || 'Không thể xóa ảnh.', 'error');
                return;
            }

            showToast(data.message || 'Đã xóa ảnh.', 'success');
            mediaState.selectedUrls = mediaState.selectedUrls.filter((u) => u !== target.url);
            await fetchMediaLibrary();
        } catch {
            showToast('Lỗi kết nối khi xóa ảnh.', 'error');
        }
    });

    // Batch upload inside Media Picker (Tab Upload + Global Drag & Drop)
    const uploadFilesToBlogLibrary = async (fileList) => {
        const files = Array.from(fileList || []).filter((f) => f.type.startsWith('image/'));
        if (!files.length || !uploadUrl) {
            return;
        }

        if (uploadStatusBox) {
            uploadStatusBox.textContent = `Đang tải lên và nén WebP ${files.length} ảnh...`;
            uploadStatusBox.classList.remove('mayhen_admin_blog_hidden');
        }
        showToast(`Đang tải lên ${files.length} ảnh...`);

        const fd = new FormData();
        files.forEach((f) => fd.append('files[]', f));
        const prefix = (uploadPrefixInput?.value || slugInput?.value || slugifyVi(titleInput?.value || '')).trim();
        if (prefix) {
            fd.append('seo_prefix', prefix);
        }

        try {
            const res = await fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: fd,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Tải ảnh thất bại.');
            }

            const newUrls = (data.items || []).map((i) => i.url);
            if (uploadStatusBox) {
                uploadStatusBox.textContent = data.message || `Đã tải lên ${newUrls.length} ảnh thành công!`;
            }
            showToast(data.message || 'Đã tải ảnh lên thư viện Blog.', 'success');

            if (mediaFolderSelect) {
                mediaFolderSelect.value = 'blog';
            }
            switchMediaTab('library');
            await fetchMediaLibrary(newUrls);
        } catch (err) {
            const msg = err instanceof Error ? err.message : 'Lỗi tải ảnh lên máy chủ.';
            if (uploadStatusBox) {
                uploadStatusBox.textContent = msg;
            }
            showToast(msg, 'error');
        }
    };

    modalUploadZone?.addEventListener('click', () => modalFileInput?.click());
    modalFileInput?.addEventListener('change', () => {
        if (modalFileInput.files?.length) {
            uploadFilesToBlogLibrary(modalFileInput.files);
            modalFileInput.value = '';
        }
    });

    if (modalUploadZone) {
        ['dragenter', 'dragover'].forEach((evt) => {
            modalUploadZone.addEventListener(evt, (e) => {
                e.preventDefault();
                modalUploadZone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            modalUploadZone.addEventListener(evt, (e) => {
                e.preventDefault();
                modalUploadZone.classList.remove('is-dragover');
            });
        });
        modalUploadZone.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) {
                uploadFilesToBlogLibrary(e.dataTransfer.files);
            }
        });
    }

    // Global Drag & Drop anywhere inside Media Modal
    if (mediaModalBody) {
        let dragDepth = 0;
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach((evt) => {
            mediaModalBody.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
            });
        });
        mediaModalBody.addEventListener('dragenter', (e) => {
            if (e.dataTransfer?.types && Array.from(e.dataTransfer.types).includes('Files')) {
                dragDepth++;
                mediaDragOverlay?.classList.remove('mayhen_admin_blog_hidden');
            }
        });
        mediaModalBody.addEventListener('dragleave', () => {
            dragDepth = Math.max(0, dragDepth - 1);
            if (dragDepth === 0) {
                mediaDragOverlay?.classList.add('mayhen_admin_blog_hidden');
            }
        });
        mediaModalBody.addEventListener('drop', (e) => {
            dragDepth = 0;
            mediaDragOverlay?.classList.add('mayhen_admin_blog_hidden');
            if (e.dataTransfer?.files?.length) {
                uploadFilesToBlogLibrary(e.dataTransfer.files);
            }
        });
    }

    // Escape closes active modal
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (mediaModal && !mediaModal.classList.contains('mayhen_admin_blog_hidden')) {
                closeMediaModal();
            } else if (previewModal && !previewModal.classList.contains('mayhen_admin_blog_hidden')) {
                closePreviewModal();
            } else if (htmlModal && !htmlModal.classList.contains('mayhen_admin_blog_hidden')) {
                closeHtmlModal();
            }
        }
    });

    // =========================================================================
    // SMOOTH STICKY EDITOR + NATURAL INNER-FIRST SCROLL (KHÔNG GIẬT, KHÔNG NHẢY)
    // =========================================================================
    const editorField = document.getElementById('mayhenBlogEditorField');
    const dockToggleBtn = document.getElementById('mayhenBlogDockToggleBtn');
    const jumpTopBtn = document.getElementById('mayhenBlogJumpTopBtn');
    const jumpSeoBtn = document.getElementById('mayhenBlogJumpSeoBtn');

    let stickyEditorEnabled = true;

    const normalizeWheelDeltaY = (e) => {
        if (e.deltaMode === 1) return e.deltaY * 32;
        if (e.deltaMode === 2) return e.deltaY * 420;
        return e.deltaY;
    };

    const TARGET_TOP = 72;
    const TOP_TOLERANCE = 4;

    /**
     * Cơ chế cuộn mượt không giật, không nhảy:
     * - Không tự cuộn khi mới rê chuột vào (mouseenter).
     * - Khi lăn chuột trong khung soạn thảo:
     *   1) Nếu khung chưa chạm đỉnh (72px), trượt mượt trang ngoài theo đúng nhịp lăn chuột tới đúng vạch 72px (không lố).
     *   2) Khi đã bám đỉnh 72px, giữ nguyên nút bấm ở đầu màn hình và CHỈ cuộn nội dung bên trong TinyMCE.
     *   3) Khi nội dung chạm hẳn đáy (cuộn xuống) hoặc đỉnh (cuộn lên), tự trả quyền cuộn về trang ngoài để tới Tiêu đề / Khối SEO.
     */
    const handleSmoothInnerWheel = (e) => {
        if (!stickyEditorEnabled || !editorField || window.innerWidth <= 820) return;
        if (editorField.querySelector('.tox-fullscreen')) return;
        if (e.ctrlKey || e.metaKey) return;

        // Cho phép cuộn tự do bên trong popover link nội bộ nếu chuột đang ở đó
        if (linkPopover && !linkPopover.classList.contains('mayhen_admin_blog_hidden') && linkPopover.contains(e.target)) {
            return;
        }

        const deltaY = normalizeWheelDeltaY(e);
        if (deltaY === 0) return;

        const ed = getEditorInstance();
        const scrollEl = ed
            ? (ed.getDoc()?.scrollingElement || ed.getDoc()?.documentElement || ed.getBody())
            : contentTextarea;
        if (!scrollEl) return;

        const maxScrollTop = Math.max(0, scrollEl.scrollHeight - scrollEl.clientHeight);
        const canScrollInnerDown = maxScrollTop > 2 && scrollEl.scrollTop < maxScrollTop - 1;
        const canScrollInnerUp = maxScrollTop > 2 && scrollEl.scrollTop > 1;

        const maxWindowScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const windowCanScrollDown = window.scrollY < maxWindowScroll - 1;
        const windowCanScrollUp = window.scrollY > 1;

        const fieldRect = editorField.getBoundingClientRect();
        const isFromIframe = e.currentTarget !== editorField;

        // 1. Cuộn XUỐNG
        if (deltaY > 0) {
            if (fieldRect.top > TARGET_TOP + TOP_TOLERANCE && windowCanScrollDown) {
                const distToDock = fieldRect.top - TARGET_TOP;
                if (canScrollInnerDown || isFromIframe) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (deltaY <= distToDock) {
                        window.scrollBy(0, deltaY);
                    } else {
                        window.scrollBy(0, distToDock);
                        const leftover = deltaY - distToDock;
                        if (canScrollInnerDown) {
                            scrollEl.scrollTop = Math.min(maxScrollTop, scrollEl.scrollTop + leftover);
                        } else {
                            window.scrollBy(0, leftover);
                        }
                    }
                }
                return;
            }

            if (fieldRect.top >= TARGET_TOP - TOP_TOLERANCE && canScrollInnerDown) {
                e.preventDefault();
                e.stopPropagation();
                scrollEl.scrollTop = Math.min(maxScrollTop, scrollEl.scrollTop + deltaY);
                return;
            }

            if (isFromIframe) {
                e.preventDefault();
                e.stopPropagation();
                window.scrollBy(0, deltaY);
            }
            return;
        }

        // 2. Cuộn LÊN
        const absDelta = Math.abs(deltaY);

        if (fieldRect.top < TARGET_TOP - TOP_TOLERANCE && windowCanScrollUp) {
            const distToDock = TARGET_TOP - fieldRect.top;
            if (canScrollInnerUp || isFromIframe) {
                e.preventDefault();
                e.stopPropagation();
                if (absDelta <= distToDock) {
                    window.scrollBy(0, -absDelta);
                } else {
                    window.scrollBy(0, -distToDock);
                    const leftover = absDelta - distToDock;
                    if (canScrollInnerUp) {
                        scrollEl.scrollTop = Math.max(0, scrollEl.scrollTop - leftover);
                    } else {
                        window.scrollBy(0, -leftover);
                    }
                }
            }
            return;
        }

        if (fieldRect.top <= TARGET_TOP + TOP_TOLERANCE && canScrollInnerUp) {
            e.preventDefault();
            e.stopPropagation();
            scrollEl.scrollTop = Math.max(0, scrollEl.scrollTop - absDelta);
            return;
        }

        if (isFromIframe) {
            e.preventDefault();
            e.stopPropagation();
            window.scrollBy(0, -absDelta);
        }
    };

    editorField?.addEventListener('mouseenter', () => {
        editorField.classList.add('is-hover-active');
    });

    editorField?.addEventListener('mouseleave', () => {
        editorField.classList.remove('is-hover-active');
    });

    editorField?.addEventListener('wheel', handleSmoothInnerWheel, { passive: false });

    dockToggleBtn?.addEventListener('click', () => {
        stickyEditorEnabled = !stickyEditorEnabled;
        editorField?.classList.toggle('is-sticky-enabled', stickyEditorEnabled);
        dockToggleBtn.classList.toggle('is-active', stickyEditorEnabled);
        dockToggleBtn.textContent = stickyEditorEnabled ? '📌 Ghim khung: Bật' : '↕ Mở cao 1000px';
    });

    jumpTopBtn?.addEventListener('click', () => {
        const topCard = document.getElementById('mayhenBlogMainCard');
        if (topCard) {
            const y = Math.max(0, window.scrollY + topCard.getBoundingClientRect().top - 84);
            window.scrollTo({ top: y, behavior: 'smooth' });
        }
    });

    jumpSeoBtn?.addEventListener('click', () => {
        const seoCard = document.getElementById('mayhenBlogSeoSection');
        if (seoCard) {
            const y = Math.max(0, window.scrollY + seoCard.getBoundingClientRect().top - 84);
            window.scrollTo({ top: y, behavior: 'smooth' });
        }
    });

    // =========================================================================
    // TINYMCE 8 INITIALIZATION (CLOUD APP_KEY_TINYMCE + AUTO LOCAL FALLBACK)
    // =========================================================================
    const uploadSingleTinyImage = async (blobInfo) => {
        const fd = new FormData();
        fd.append('file', blobInfo.blob(), blobInfo.filename() || 'blog-image.png');
        const prefix = (slugInput?.value || slugifyVi(titleInput?.value || '')).trim();
        if (prefix) {
            fd.append('seo_prefix', prefix);
        }

        const res = await fetch(uploadUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: fd,
        });
        if (!res.ok) {
            throw new Error('Không thể tải ảnh lên thư viện Blog.');
        }
        const data = await res.json();
        if (!data.location) {
            throw new Error('Phản hồi tải ảnh không hợp lệ.');
        }
        showToast('Đã tự động nén WebP & chèn ảnh vào bài viết.', 'success');
        return data.location;
    };

    const bootTinyMce = (isLocalFallback = false) => {
        if (typeof window.tinymce === 'undefined') {
            contentTextarea?.addEventListener('input', scheduleLiveAudit);
            updateSeoAndStats();
            return;
        }

        const isCloudMode = !isLocalFallback && form.dataset.tinymceMode === 'cloud';
        const tinyConfig = {
            selector: '#mayhenBlogContent',
            height: 640,
            min_height: 360,
            menubar: 'file edit view insert format tools table',
            branding: false,
            promotion: false,
            skin: 'oxide',
            content_css: 'default',
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap',
                'preview', 'anchor', 'searchreplace', 'visualblocks', 'code',
                'fullscreen', 'insertdatetime', 'media', 'table', 'wordcount', 'quickbars',
            ],
            toolbar: 'undo redo | blocks | bold italic underline strikethrough forecolor backcolor | alignleft aligncenter alignright | bullist numlist | blockquote table | link image mayhenBlogMedia | removeformat code fullscreen preview',
            quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote',
            quickbars_insert_toolbar: false,
            block_formats: 'Đoạn văn=p; Tiêu đề H2 (Mục lục)=h2; Tiêu đề H3 (Mục con)=h3; Tiêu đề H4=h4; Trích dẫn=blockquote',
            image_caption: true,
            image_advtab: true,
            automatic_uploads: true,
            paste_data_images: true,
            file_picker_types: 'image',
            relative_urls: false,
            remove_script_host: true,
            convert_urls: false,
            extended_valid_elements: 'figure[*],figcaption[*],div[*],table[*],caption[*],details[*],summary[*],img[*],blockquote[*],cite[*]',
            content_style: `
                html { overflow-y: auto; }
                body { font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, sans-serif; font-size: 16px; line-height: 1.82; color: #334155; padding: 16px 24px 48px; max-width: 880px; margin: 0 auto; background: #FFFFFF; min-height: calc(100vh - 280px); }
                h2 { font-family: Georgia, serif; font-size: 1.55em; color: #0F172A; margin: 1.6em 0 0.6em; padding-bottom: 6px; border-bottom: 1px solid #E2E8F0; }
                h3 { font-family: Georgia, serif; font-size: 1.24em; color: #1E293B; margin: 1.3em 0 0.5em; }
                p { margin: 0 0 14px; }
                strong, b { color: #0F172A; background: rgba(245, 158, 11, 0.12); padding: 0.08em 0.28em; border-radius: 4px; }
                a { color: #613B3E; text-decoration: underline; text-underline-offset: 3px; }
                figure { margin: 22px 0; text-align: center; }
                img { max-width: 100%; height: auto; border-radius: 8px; border: 1px solid #E2E8F0; }
                figcaption { font-size: 13px; color: #64748B; font-style: italic; margin-top: 6px; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px; }
                th, td { border: 1px solid #E2E8F0; padding: 9px 12px; text-align: left; }
                th { background: #F8FAFC; font-weight: 600; color: #0F172A; }
                caption { caption-side: bottom; text-align: right; font-size: 12.5px; color: #64748B; font-style: italic; padding-top: 6px; }
                blockquote { margin: 20px 0; padding: 14px 18px; background: #FDFBF8; border-left: 3px solid #C5A880; border-radius: 0 8px 8px 0; font-style: italic; color: #1E293B; }
                blockquote cite { display: block; font-style: normal; font-size: 13px; font-weight: 600; color: #64748B; margin-top: 6px; }
                .callout-note, .callout-tip, .callout-warning { margin: 18px 0; padding: 14px 18px; border-radius: 8px; border: 1px solid #E2E8F0; }
                .callout-note { background: #EFF6FF; border-color: #BFDBFE; color: #1E3A8A; }
                .callout-tip { background: #F0FDF4; border-color: #BBF7D0; color: #14532D; }
                .callout-warning { background: #FFFBEB; border-color: #FDE68A; color: #78350F; }
            `,
            images_upload_handler: (blobInfo) => uploadSingleTinyImage(blobInfo),
            file_picker_callback: (callback, _value, meta) => {
                if (meta.filetype === 'image') {
                    openMediaModal('tinymce_picker', callback);
                }
            },
            setup: (editor) => {
                editor.ui.registry.addButton('mayhenBlogMedia', {
                    text: '🖼 Thư viện ảnh',
                    tooltip: 'Mở Media Picker chèn ảnh chuẩn SEO từ thư viện Blog',
                    onAction: () => openMediaModal('editor'),
                });
                editor.on('init', () => {
                    scheduleLiveAudit();
                    window.mayhenAdminUnsaved?.registerTinyEditor(editor);

                    const iframeDoc = editor.getDoc();
                    if (iframeDoc) {
                        iframeDoc.addEventListener('mouseenter', () => {
                            editorField?.classList.add('is-hover-active');
                        });
                        iframeDoc.addEventListener('wheel', handleSmoothInnerWheel, { passive: false });
                        iframeDoc.addEventListener('keydown', (ev) => {
                            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 's') {
                                ev.preventDefault();
                                submitBlogForm('stay');
                            }
                            if (ev.key === 'F5' || ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'r')) {
                                if (window.mayhenAdminUnsaved && window.mayhenAdminUnsaved.isDirty()) {
                                    ev.preventDefault();
                                    window.mayhenAdminUnsaved.confirmLeave(() => {
                                        window.location.reload();
                                    }, 'Tải lại trang hiện tại (Reload)');
                                }
                            }
                        });
                    }
                });
                editor.on('focus', () => {
                    editorField?.classList.add('is-hover-active');
                });
                editor.on('blur', () => {
                    editorField?.classList.remove('is-hover-active');
                });
                editor.on('keyup change SetContent Undo Redo input', () => {
                    scheduleLiveAudit();
                    window.mayhenAdminUnsaved?.isDirty();
                });
            },
        };

        if (!isCloudMode) {
            tinyConfig.license_key = 'gpl';
        }

        window.tinymce.init(tinyConfig);
    };

    if (typeof window.tinymce !== 'undefined') {
        bootTinyMce(false);
    } else if (tinymceFallbackSrc) {
        const script = document.createElement('script');
        script.src = tinymceFallbackSrc;
        script.onload = () => {
            if (engineBadge) {
                engineBadge.textContent = 'TinyMCE Local (Dự phòng)';
            }
            bootTinyMce(true);
        };
        script.onerror = () => bootTinyMce(true);
        document.head.appendChild(script);
    } else {
        bootTinyMce(true);
    }

    updateSeoAndStats();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBlogEditorStudio);
} else {
    initBlogEditorStudio();
}
