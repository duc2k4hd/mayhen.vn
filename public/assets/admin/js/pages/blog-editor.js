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

    // Focus writing mode toggle (đồng bộ lại kích thước sticky toolbar của TinyMCE sau khi đổi cột)
    const focusToggleBtn = document.getElementById('mayhenBlogFocusToggleBtn');
    const syncStickyToolbarGeometry = () => {
        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
            window.dispatchEvent(new Event('scroll'));
        }, 280);
    };
    focusToggleBtn?.addEventListener('click', () => {
        const active = wrap?.classList.toggle('is-focus-mode');
        focusToggleBtn.classList.toggle('is-active', Boolean(active));
        focusToggleBtn.textContent = active ? '◧ Hiện cột phải' : '⛶ Tập trung viết';
        syncStickyToolbarGeometry();
    });
    document.querySelector('.mayhen_admin_sidebar_toggle')?.addEventListener('click', syncStickyToolbarGeometry);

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
    // QUICK INSERT SNIPPETS, INTERNAL LINK MODAL & CLEAN HTML (GỌI TỪ STICKY TOOLBAR)
    // =========================================================================
    const quickSnippets = {
        'callout-note': `<div class="callout-note"><p><strong>Tóm tắt nhanh:</strong> Nhập câu trả lời trực diện 2–3 dòng cho người đọc bận rộn và chuẩn AI Search...</p></div><p></p>`,
        'callout-tip': `<div class="callout-tip"><p><strong>Mẹo thực tế từ Mây Hẹn:</strong> Chia sẻ bí quyết áp dụng ngay hoặc gợi ý trải nghiệm <a href="/tao-thiep">tạo thiệp cưới online miễn phí</a>.</p></div><p></p>`,
        'callout-warning': `<div class="callout-warning"><p><strong>Lưu ý quan trọng cần tránh:</strong></p><ul><li><strong>Sai lầm 1:</strong> Mô tả ngắn gọn và cách khắc phục...</li><li><strong>Sai lầm 2:</strong> Mô tả ngắn gọn và cách khắc phục...</li></ul></div><p></p>`,
        'table': `<table><caption>Bảng so sánh chi tiết</caption><thead><tr><th>Tiêu chí đánh giá</th><th>Phương án 1</th><th>Phương án 2</th></tr></thead><tbody><tr><td><strong>Thời gian thực hiện</strong></td><td>Nhanh (5–10 phút)</td><td>Cần chuẩn bị trước</td></tr><tr><td><strong>Chi phí dự kiến</strong></td><td>Miễn phí / Tiết kiệm</td><td>Theo số lượng</td></tr><tr><td><strong>Phù hợp với</strong></td><td>Cặp đôi hiện đại</td><td>Tiệc truyền thống</td></tr></tbody></table><p></p>`,
        'blockquote': `<blockquote><p><strong>Mẫu lời mời gợi ý:</strong><br>Sự hiện diện của Quý khách là niềm vinh hạnh lớn của hai bên gia đình. Kính mong Quý khách vui lòng phản hồi trước ngày [Ngày/Tháng/Năm].</p><cite>— Gợi ý mẫu câu chuẩn lễ nghi Mây Hẹn</cite></blockquote><p></p>`,
        'faq': `<h2>Giải đáp các câu hỏi thường gặp (FAQ)</h2><h3>Câu hỏi thường gặp số 1?</h3><p>Trả lời trực diện, dễ hiểu trong 2–3 câu ngắn gọn.</p><h3>Câu hỏi thường gặp số 2?</h3><p>Trả lời trực diện, dễ hiểu trong 2–3 câu ngắn gọn.</p><h3>Câu hỏi thường gặp số 3?</h3><p>Trả lời trực diện, dễ hiểu trong 2–3 câu ngắn gọn.</p><p></p>`,
    };

    const insertQuickSnippet = (key) => {
        if (key && quickSnippets[key]) {
            insertEditorHtml(quickSnippets[key]);
            showToast('Đã chèn khối mẫu vào trình soạn thảo.', 'success');
        }
    };

    // Internal link modal (mở ngay giữa màn hình ở bất kỳ vị trí cuộn nào)
    const linkModal = document.getElementById('mayhenBlogLinkModal');
    const linkSearchInput = document.getElementById('mayhenBlogQuickLinkSearch');
    const linkList = document.getElementById('mayhenBlogQuickLinkList');
    const closeLinkModal = () => linkModal?.classList.add('mayhen_admin_blog_hidden');
    const openLinkModal = () => {
        if (linkSearchInput) {
            linkSearchInput.value = '';
            linkList?.querySelectorAll('.mayhen_admin_blog_link_item').forEach((item) => {
                item.classList.remove('mayhen_admin_blog_hidden');
            });
        }
        linkModal?.classList.remove('mayhen_admin_blog_hidden');
        setTimeout(() => linkSearchInput?.focus(), 40);
    };

    document.querySelectorAll('[data-close-link-modal]').forEach((el) => el.addEventListener('click', closeLinkModal));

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
        closeLinkModal();
        showToast(`Đã chèn link nội bộ ${url}`, 'success');
    });

    // Clean HTML helper
    const stripBrowserExtensionJunk = (raw) => String(raw || '')
        .replace(/\s+(?:bis_size|bis_skin_checked|bis_id|bis_register|data-mh-img-active)="[^"]*"/gi, '')
        .replace(/\s+(?:bis_size|bis_skin_checked|bis_id|bis_register|data-mh-img-active)='[^']*'/gi, '');

    const cleanEditorHtml = () => {
        let html = stripBrowserExtensionJunk(getEditorHtml());
        html = html
            .replace(/<p>(\s|&nbsp;|<br\s*\/?>)*<\/p>/gi, '')
            .replace(/\sstyle="[^"]*"/gi, '')
            .replace(/(["'])(?:\.\.\/)+((?:assets|storage)\/[^"']+)\1/gi, '$1/$2$1')
            .replace(new RegExp(`(["'])https?:\\/\\/(?:localhost|127\\.0\\.0\\.1|mayhen\\.vn|www\\.mayhen\\.vn)(?::\\d+)?(\\/(?:assets|storage)\\/[^"']+)\\1`, 'gi'), '$1$2$1');
        setEditorHtml(html.trim());
        showToast('Đã dọn thẻ rỗng, style thừa, thuộc tính tiện ích trình duyệt và chuẩn hóa đường dẫn ảnh.', 'success');
    };

    // =========================================================================
    // PASTE HTML MODAL & LIVE PREVIEW MODAL
    // =========================================================================
    const htmlModal = document.getElementById('mayhenBlogHtmlModal');
    const htmlPasteInput = document.getElementById('mayhenBlogHtmlPasteInput');
    const closeHtmlModal = () => htmlModal?.classList.add('mayhen_admin_blog_hidden');
    const openHtmlModal = () => {
        if (htmlPasteInput) {
            htmlPasteInput.value = '';
        }
        htmlModal?.classList.remove('mayhen_admin_blog_hidden');
        setTimeout(() => htmlPasteInput?.focus(), 40);
    };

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
        mode: 'editor', // 'editor' | 'cover' | 'tinymce_picker' | 'replace_image'
        tinymceCallback: null,
        replaceTargetImg: null,
        items: [],
        selectedUrls: [],
        activeItem: null,
        customMeta: new Map(), // url => { alt, caption, autoSynced }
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
            } else if (mediaState.mode === 'replace_image') {
                mediaConfirmBtn.textContent = 'Thay thế ảnh đang chọn';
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
        const suggestedAlt = (item.suggested_alt || item.name.replace(/\.[^.]+$/, '')).trim();
        const savedMeta = mediaState.customMeta.get(item.url);
        const resolvedAlt = savedMeta ? savedMeta.alt : suggestedAlt;
        const resolvedCap = savedMeta ? savedMeta.caption : suggestedAlt;
        const resolvedSync = savedMeta ? (savedMeta.autoSynced ? '1' : '0') : '1';

        if (inspectorAlt && document.activeElement !== inspectorAlt) {
            inspectorAlt.value = resolvedAlt;
        }
        if (inspectorCaption && document.activeElement !== inspectorCaption) {
            inspectorCaption.value = resolvedCap;
            inspectorCaption.dataset.autoSynced = resolvedSync;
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
        const isEditorMode = mediaState.mode === 'editor' || mediaState.mode === 'replace_image';
        inspectorCaptionGroup?.classList.toggle('mayhen_admin_blog_hidden', !isEditorMode);
        inspectorFigureGroup?.classList.toggle('mayhen_admin_blog_hidden', mediaState.mode !== 'editor');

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

            // Update folder option counts (chỉ refresh SlimSelect khi nhãn thực sự thay đổi, không kích hoạt lại fetch)
            if (data.counts && mediaFolderSelect) {
                const labels = {
                    blog: `Thư viện Blog (/images/blog) — ${data.counts.blog ?? 0}`,
                    all: `Tất cả thư viện — ${data.counts.all ?? 0}`,
                    news: `Thư viện Tin tức (/images/news) — ${data.counts.news ?? 0}`,
                    legacy_covers: `Ảnh bìa cũ (/storage/blog_covers) — ${data.counts.legacy_covers ?? 0}`,
                };
                let labelsChanged = false;
                Array.from(mediaFolderSelect.options).forEach((opt) => {
                    if (labels[opt.value] && opt.textContent !== labels[opt.value]) {
                        opt.textContent = labels[opt.value];
                        labelsChanged = true;
                    }
                });
                if (labelsChanged && typeof window.refreshAdminSlimSelect === 'function') {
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
        // Mặc định luôn tự động bật <figcaption> và điền sẵn nội dung từ ALT chuẩn SEO (không tự thêm <p></p> thừa bên dưới)
        const captionText = (customCaption || alt).trim();
        return `<figure class="image">${imgTag}<figcaption>${escapeHtml(captionText)}</figcaption></figure>`;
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

        if (mediaState.mode === 'replace_image' && mediaState.replaceTargetImg) {
            const chosen = pickedItems[0];
            const ed = getEditorInstance();
            const targetImg = mediaState.replaceTargetImg;
            const customAlt = (inspectorAlt?.value || '').trim();
            const customCap = (inspectorCaption?.value || '').trim();

            if (ed && targetImg && targetImg.isConnected) {
                ed.undoManager.transact(() => {
                    targetImg.setAttribute('src', chosen.url);
                    targetImg.removeAttribute('data-mce-src');
                    if (chosen.width) {
                        targetImg.setAttribute('width', String(chosen.width));
                    } else {
                        targetImg.removeAttribute('width');
                    }
                    if (chosen.height) {
                        targetImg.setAttribute('height', String(chosen.height));
                    } else {
                        targetImg.removeAttribute('height');
                    }
                    const finalAlt = customAlt || chosen.suggested_alt || chosen.name.replace(/\.[^.]+$/, '');
                    targetImg.setAttribute('alt', finalAlt);

                    const fig = targetImg.closest('figure');
                    if (fig) {
                        let capEl = fig.querySelector('figcaption');
                        if (!capEl) {
                            capEl = ed.getDoc().createElement('figcaption');
                            capEl.setAttribute('contenteditable', 'true');
                            fig.appendChild(capEl);
                        }
                        capEl.textContent = customCap || finalAlt;
                    }
                });
                ed.nodeChanged();
                try {
                    ed.execCommand('mceAutoResize');
                } catch {
                    // ignore
                }
                scheduleLiveAudit();
                window.mayhenAdminUnsaved?.isDirty();
            }

            mediaState.replaceTargetImg = null;
            closeMediaModal();
            showToast(`Đã thay thế ảnh sang ${chosen.name}`, 'success');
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

        // Default: 'editor' (chèn 1 hoặc nhiều ảnh vào TinyMCE — giữ trọn ALT & Chú thích, không tự chèn dòng trống thừa)
        const wrapFigure = inspectorWrapFigure ? inspectorWrapFigure.checked : true;
        let html = '';
        pickedItems.forEach((item) => {
            const isActive = mediaState.activeItem && item.url === mediaState.activeItem.url;
            const savedMeta = mediaState.customMeta.get(item.url);
            const altVal = isActive
                ? (inspectorAlt?.value ?? savedMeta?.alt ?? item.suggested_alt ?? '')
                : (savedMeta?.alt ?? item.suggested_alt ?? '');
            const capVal = isActive
                ? (inspectorCaption?.value ?? savedMeta?.caption ?? altVal).trim()
                : (savedMeta?.caption ?? altVal).trim();
            html += buildImageHtmlForEditor(item, altVal, capVal, wrapFigure);
        });

        insertEditorHtml(html);

        // Nếu TinyMCE tự sinh một thẻ <p> rỗng chen giữa ảnh vừa chèn và khối nội dung sẵn có phía dưới thì dọn sạch ngay
        const ed = getEditorInstance();
        if (ed && wrapFigure) {
            const curNode = ed.selection.getNode();
            const curP = curNode && curNode.tagName === 'P' ? curNode : curNode?.closest?.('p');
            if (curP && curP.previousElementSibling?.tagName === 'FIGURE' && curP.nextElementSibling) {
                const isBlankP = (curP.textContent || '').replace(/\u00a0|\u200b/g, '').trim() === ''
                    && !curP.querySelector('img, figure, table, iframe, video');
                if (isBlankP) {
                    const insertedFig = curP.previousElementSibling;
                    curP.remove();
                    ed.selection.select(insertedFig);
                    ed.nodeChanged();
                    ed.save();
                }
            }
        }

        closeMediaModal();
        showToast(pickedItems.length > 1 ? `Đã chèn ${pickedItems.length} ảnh vào bài viết.` : `Đã chèn ảnh ${pickedItems[0].name} vào bài viết.`, 'success');
    };

    const openMediaModal = (mode = 'editor', tinymceCb = null, replaceImgEl = null) => {
        mediaState.mode = mode;
        mediaState.tinymceCallback = tinymceCb;
        mediaState.replaceTargetImg = replaceImgEl || null;
        mediaState.selectedUrls = [];
        mediaState.customMeta.clear();
        mediaState.multiSelect = false;
        mediaMultiBtn?.classList.remove('is-active');
        mediaMultiBtn?.classList.toggle('mayhen_admin_blog_hidden', mode !== 'editor');

        if (mediaModalTitle) {
            if (mode === 'cover') {
                mediaModalTitle.textContent = 'Chọn Ảnh Đại Diện (Cover) Cho Bài Viết';
            } else if (mode === 'replace_image') {
                mediaModalTitle.textContent = 'Thay Thế Hình Ảnh Trong Bài Viết';
            } else {
                mediaModalTitle.textContent = 'Chọn Ảnh Chèn Vào Nội Dung Bài Viết';
            }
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
        mediaState.replaceTargetImg = null;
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
    mediaFolderSelect?.addEventListener('change', () => {
        if (mediaFolderSelect.dataset.slimRefreshing === '1') {
            return;
        }
        fetchMediaLibrary();
    });
    mediaSortSelect?.addEventListener('change', () => {
        if (mediaSortSelect.dataset.slimRefreshing === '1') {
            return;
        }
        fetchMediaLibrary();
    });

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

    // Đồng bộ tự động ô Chú thích theo ô ALT & lưu nháp theo từng ảnh để không bao giờ bị mất khi thao tác trong Media Picker
    const persistActiveInspectorMeta = () => {
        if (!mediaState.activeItem) {
            return;
        }
        mediaState.customMeta.set(mediaState.activeItem.url, {
            alt: inspectorAlt ? inspectorAlt.value : '',
            caption: inspectorCaption ? inspectorCaption.value : '',
            autoSynced: inspectorCaption?.dataset.autoSynced === '1',
        });
    };

    inspectorAlt?.addEventListener('input', () => {
        if (inspectorCaption && inspectorCaption.dataset.autoSynced === '1') {
            inspectorCaption.value = inspectorAlt.value;
        }
        persistActiveInspectorMeta();
    });
    inspectorCaption?.addEventListener('input', () => {
        inspectorCaption.dataset.autoSynced = '0';
        persistActiveInspectorMeta();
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
                if (mediaState.customMeta.has(data.old_url)) {
                    mediaState.customMeta.set(data.new_url, mediaState.customMeta.get(data.old_url));
                    mediaState.customMeta.delete(data.old_url);
                }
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
            } else if (linkModal && !linkModal.classList.contains('mayhen_admin_blog_hidden')) {
                closeLinkModal();
            }
        }
    });

    // =========================================================================
    // NÚT NHẢY NHANH LÊN TIÊU ĐỀ / XUỐNG KHỐI SEO (CUỘN TRANG 100% TỰ NHIÊN)
    // =========================================================================
    const jumpTopBtn = document.getElementById('mayhenBlogJumpTopBtn');
    const jumpSeoBtn = document.getElementById('mayhenBlogJumpSeoBtn');

    jumpTopBtn?.addEventListener('click', () => {
        const topCard = document.getElementById('mayhenBlogMainCard');
        if (topCard) {
            const y = Math.max(0, window.scrollY + topCard.getBoundingClientRect().top - 80);
            window.scrollTo({ top: y, behavior: 'smooth' });
        }
    });

    jumpSeoBtn?.addEventListener('click', () => {
        const seoCard = document.getElementById('mayhenBlogSeoSection');
        if (seoCard) {
            const y = Math.max(0, window.scrollY + seoCard.getBoundingClientRect().top - 80);
            window.scrollTo({ top: y, behavior: 'smooth' });
        }
    });

    // =========================================================================
    // TINYMCE 8 INITIALIZATION (AUTORESIZE MIN 1000PX + NATIVE STICKY TOOLBAR)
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
            min_height: 1000,
            autoresize_bottom_margin: 48,
            autoresize_overflow_padding: 16,
            menubar: false,
            branding: false,
            promotion: false,
            skin: 'oxide',
            content_css: 'default',
            toolbar_sticky: true,
            toolbar_sticky_offset: 64,
            toolbar_mode: 'wrap',
            plugins: [
                'advlist', 'autolink', 'autoresize', 'lists', 'link', 'image', 'charmap',
                'preview', 'anchor', 'searchreplace', 'visualblocks', 'code',
                'fullscreen', 'insertdatetime', 'media', 'table', 'wordcount', 'quickbars',
            ],
            toolbar: [
                'undo redo | blocks | bold italic underline strikethrough forecolor backcolor | alignleft aligncenter alignright | bullist numlist | blockquote table hr | link image searchreplace | removeformat code fullscreen',
                'mayhenBlogMedia | mayhenCalloutNote mayhenCalloutTip mayhenCalloutWarn mayhenTableTemplate mayhenQuoteTemplate mayhenFaqTemplate | mayhenInternalLink mayhenPasteHtml mayhenCleanHtml',
            ],
            quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote',
            quickbars_insert_toolbar: false,
            quickbars_image_toolbar: false,
            block_formats: 'Đoạn văn=p; Tiêu đề H2 (Mục lục)=h2; Tiêu đề H3 (Mục con)=h3; Tiêu đề H4=h4; Trích dẫn=blockquote',
            image_caption: true,
            image_advtab: true,
            object_resizing: true,
            automatic_uploads: true,
            paste_data_images: true,
            file_picker_types: 'image',
            relative_urls: false,
            remove_script_host: true,
            convert_urls: false,
            entity_encoding: 'raw',
            extended_valid_elements: 'figure[*],figcaption[*],div[*],table[*],caption[*],details[*],summary[*],img[*],blockquote[*],cite[*]',
            content_style: `
                *, *::before, *::after { box-sizing: border-box; }
                html { max-width: 100%; overflow-x: hidden; }
                body { position: relative; width: 100%; max-width: 100%; margin: 0; padding: 16px 22px 44px; font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, sans-serif; font-size: 16px; line-height: 1.82; color: #334155; background: #FFFFFF; overflow-x: hidden; overflow-wrap: break-word; word-wrap: break-word; }
                h1, h2, h3, h4, p, ul, ol, li, div, blockquote, a { max-width: 100%; overflow-wrap: break-word; }
                h2 { font-family: Georgia, serif; font-size: 1.55em; color: #0F172A; margin: 1.6em 0 0.6em; padding-bottom: 6px; border-bottom: 1px solid #E2E8F0; }
                h3 { font-family: Georgia, serif; font-size: 1.24em; color: #1E293B; margin: 1.3em 0 0.5em; }
                p { margin: 0 0 14px; }
                strong, b { color: #0F172A; background: rgba(245, 158, 11, 0.12); padding: 0.08em 0.28em; border-radius: 4px; }
                a { color: #613B3E; text-decoration: underline; text-underline-offset: 3px; }
                figure, figure.image { position: relative; display: block; width: fit-content; max-width: 100% !important; margin: 22px auto; padding: 0; text-align: center; border-radius: 6px; transition: outline-color 0.15s ease; }
                figure.image.align-left { margin-left: 0; margin-right: auto; }
                figure.image.align-center { margin-left: auto; margin-right: auto; }
                figure.image.align-right { margin-left: auto; margin-right: 0; }
                figure img, figure.image img { display: block; max-width: 100% !important; height: auto; margin: 0 auto; border-radius: 4px; border: 1px solid #E2E8F0; }
                figure.image[data-mce-selected], figure.image[data-mh-img-active="1"], img[data-mce-selected], img[data-mh-img-active="1"] { outline: 2.5px solid #2563EB !important; outline-offset: 1px; }
                img, iframe, video, embed, object, svg { max-width: 100% !important; height: auto; }
                img { border-radius: 6px; border: 1px solid #E2E8F0; }
                figcaption { display: block; width: 100%; max-width: 100%; font-size: 13.5px; color: #334155; background: #F7F8FA; padding: 9px 14px; text-align: center; border: 1px solid #E2E8F0; border-top: none; border-radius: 0 0 6px 6px; min-height: 22px; line-height: 1.5; cursor: text; outline: none; white-space: normal; overflow-wrap: break-word; word-break: break-word; }
                figcaption:focus { background: #FFFFFF; box-shadow: inset 0 0 0 1.5px #93C5FD; }
                figcaption:empty::before { content: 'Nhập chú thích ảnh...'; color: #94A3B8; font-style: italic; pointer-events: none; }
                .mh-img-enter-btn { position: absolute; z-index: 50; width: 22px; height: 22px; border-radius: 999px; border: 2px solid #FFFFFF; background: #2563EB; color: #FFFFFF; font-size: 12px; font-weight: 700; line-height: 1; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35); padding: 0; transition: transform 0.12s ease, background 0.12s ease; user-select: none; }
                .mh-img-enter-btn:hover { background: #1D4ED8; transform: scale(1.12); }
                table { width: 100% !important; max-width: 100% !important; table-layout: fixed; border-collapse: collapse; margin: 20px 0; font-size: 14px; }
                th, td { border: 1px solid #E2E8F0; padding: 9px 12px; text-align: left; overflow-wrap: break-word; word-break: break-word; }
                th { background: #F8FAFC; font-weight: 600; color: #0F172A; }
                caption { caption-side: bottom; text-align: right; font-size: 12.5px; color: #64748B; font-style: italic; padding-top: 6px; }
                pre { max-width: 100%; overflow-x: auto; white-space: pre-wrap; word-break: break-word; background: #F8FAFC; padding: 12px 14px; border-radius: 8px; border: 1px solid #E2E8F0; font-size: 13.5px; }
                blockquote { margin: 20px 0; padding: 14px 18px; background: #FDFBF8; border-left: 3px solid #C5A880; border-radius: 0 8px 8px 0; font-style: italic; color: #1E293B; }
                blockquote cite { display: block; font-style: normal; font-size: 13px; font-weight: 600; color: #64748B; margin-top: 6px; }
                .callout-note, .callout-tip, .callout-warning { margin: 18px 0; padding: 14px 18px; border-radius: 8px; border: 1px solid #E2E8F0; max-width: 100%; }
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
                // =============================================================
                // ICON SVG SẮC NÉT CHO THANH NỔI CHỈNH SỬA ẢNH (KIỂU CKEDITOR 5)
                // Dùng inline style fill:none để tránh CSS .tox-tbtn svg { fill } tô đen khung
                // =============================================================
                editor.ui.registry.addIcon('mh-img-caption', '<svg width="20" height="20" viewBox="0 0 24 24" style="fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;"><rect x="3" y="4" width="18" height="12" rx="2" style="fill:none;stroke:currentColor;"/><line x1="6" y1="20" x2="18" y2="20" style="fill:none;stroke:currentColor;"/></svg>');
                editor.ui.registry.addIcon('mh-img-alt', '<svg width="20" height="20" viewBox="0 0 24 24" style="fill:none;"><rect x="2.5" y="3" width="19" height="18" rx="2.5" style="fill:none;stroke:currentColor;stroke-width:1.7;"/><path d="M6.5 11L9.2 8.3L11.3 10.4L14.5 7.2L17.5 10.2" style="fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;"/><rect x="4.5" y="12.5" width="15" height="6.5" rx="1.2" style="fill:currentColor;stroke:none;"/><text x="12" y="17.6" text-anchor="middle" font-size="6.1" font-weight="700" font-family="Arial, sans-serif" style="fill:#FFFFFF;stroke:none;">ALT</text></svg>');
                editor.ui.registry.addIcon('mh-img-replace', '<svg width="20" height="20" viewBox="0 0 24 24" style="fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;"><rect x="3" y="3" width="13" height="13" rx="2" style="fill:none;stroke:currentColor;"/><circle cx="7.5" cy="7.5" r="1.2" style="fill:currentColor;stroke:none;"/><path d="M16 11l-3-3-6 6" style="fill:none;stroke:currentColor;"/><path d="M21 15v4a2 2 0 0 1-2 2h-4" style="fill:none;stroke:currentColor;"/><path d="M21 19l-5-5" style="fill:none;stroke:currentColor;"/></svg>');
                editor.ui.registry.addIcon('mh-img-delete', '<svg width="20" height="20" viewBox="0 0 24 24" style="fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;"><polyline points="3 6 5 6 21 6" style="fill:none;stroke:currentColor;"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" style="fill:none;stroke:currentColor;"/><line x1="10" y1="11" x2="10" y2="17" style="fill:none;stroke:currentColor;"/><line x1="14" y1="11" x2="14" y2="17" style="fill:none;stroke:currentColor;"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" style="fill:none;stroke:currentColor;"/></svg>');

                // Helper tìm ngữ cảnh ảnh đang chọn (hỗ trợ cả IMG trần, FIGURE.image, FIGURE cũ & FIGCAPTION đang gõ)
                const resolveImageContext = (startNode = null) => {
                    const node = startNode || editor.selection.getNode();
                    if (!node || node.nodeType !== 1) return null;
                    if (node.closest('[data-mce-bogus="all"]')) return null;

                    let figure = node.tagName === 'FIGURE' ? node : node.closest('figure');
                    let img = null;

                    if (figure) {
                        img = figure.querySelector('img');
                        if (!img) {
                            figure = null;
                        }
                    }
                    if (!img && node.tagName === 'IMG') {
                        img = node;
                    }
                    if (!img) return null;
                    if (img.classList.contains('mce-pagebreak') || img.hasAttribute('data-mce-object')) return null;

                    const figcaption = figure ? figure.querySelector('figcaption') : null;
                    return {
                        img,
                        figure,
                        figcaption,
                        wrapper: figure || img,
                    };
                };

                const normalizeImageFigures = () => {
                    const body = editor.getBody();
                    if (!body) return;
                    body.querySelectorAll('figure').forEach((fig) => {
                        if (!fig.querySelector('img')) return;
                        if (!fig.classList.contains('image')) {
                            fig.classList.add('image');
                        }
                        if (fig.getAttribute('contenteditable') !== 'false') {
                            fig.setAttribute('contenteditable', 'false');
                        }
                        const cap = fig.querySelector('figcaption');
                        if (cap && cap.getAttribute('contenteditable') !== 'true') {
                            cap.setAttribute('contenteditable', 'true');
                        }
                    });
                };

                const ensureFigureAroundImg = (img) => {
                    let fig = img.closest('figure');
                    const doc = editor.getDoc();
                    if (!fig && doc) {
                        fig = doc.createElement('figure');
                        fig.className = 'image';
                        fig.setAttribute('contenteditable', 'false');

                        const parentP = img.parentNode && img.parentNode.tagName === 'P' ? img.parentNode : null;
                        const onlyChildInP = parentP
                            && parentP.childNodes.length === 1
                            && parentP.firstChild === img;

                        if (onlyChildInP && parentP.parentNode) {
                            parentP.parentNode.insertBefore(fig, parentP);
                            fig.appendChild(img);
                            parentP.remove();
                        } else if (img.parentNode) {
                            img.parentNode.insertBefore(fig, img);
                            fig.appendChild(img);
                        }
                    } else if (fig) {
                        fig.classList.add('image');
                        fig.setAttribute('contenteditable', 'false');
                    }
                    return fig;
                };

                const insertParagraphRelativeToImage = (position) => {
                    const ctx = resolveImageContext();
                    const doc = editor.getDoc();
                    if (!ctx || !doc) return;

                    editor.undoManager.transact(() => {
                        const anchorBlock = ctx.figure
                            || (ctx.img.parentNode && ctx.img.parentNode.tagName === 'P' ? ctx.img.parentNode : ctx.img);
                        if (!anchorBlock || !anchorBlock.parentNode) return;

                        const p = doc.createElement('p');
                        p.innerHTML = '<br data-mce-bogus="1">';

                        if (position === 'before') {
                            anchorBlock.parentNode.insertBefore(p, anchorBlock);
                        } else {
                            anchorBlock.parentNode.insertBefore(p, anchorBlock.nextSibling);
                        }

                        editor.selection.setCursorLocation(p, 0);
                        editor.focus();
                    });

                    try {
                        editor.execCommand('mceAutoResize');
                    } catch {
                        // ignore
                    }
                    syncImageCornerHandles();
                };

                // Hai nút tròn xanh ↵ ở góc trên-trái và dưới-phải khung ảnh (dùng data-mce-bogus="all" nên 100% không lưu vào DB)
                let handleBox = null;
                let topEnterBtn = null;
                let bottomEnterBtn = null;
                let activeVisualEl = null;

                const clearActiveImageVisual = () => {
                    if (activeVisualEl && activeVisualEl.isConnected) {
                        activeVisualEl.removeAttribute('data-mh-img-active');
                    }
                    activeVisualEl = null;
                    if (handleBox) {
                        handleBox.style.display = 'none';
                    }
                };

                const ensureImageCornerHandles = () => {
                    const doc = editor.getDoc();
                    const body = editor.getBody();
                    if (!doc || !body) return false;

                    if (handleBox && handleBox.isConnected) {
                        return true;
                    }

                    handleBox = doc.createElement('div');
                    handleBox.id = 'mayhenImgCornerHandles';
                    handleBox.setAttribute('data-mce-bogus', 'all');
                    handleBox.setAttribute('contenteditable', 'false');
                    handleBox.style.cssText = 'position:absolute;inset:0;pointer-events:none;z-index:45;display:none;';

                    topEnterBtn = doc.createElement('button');
                    topEnterBtn.type = 'button';
                    topEnterBtn.className = 'mh-img-enter-btn';
                    topEnterBtn.setAttribute('data-mce-bogus', 'all');
                    topEnterBtn.setAttribute('title', 'Chèn đoạn văn phía trên ảnh');
                    topEnterBtn.setAttribute('aria-label', 'Chèn đoạn văn phía trên ảnh');
                    topEnterBtn.style.pointerEvents = 'auto';
                    topEnterBtn.textContent = '↵';

                    bottomEnterBtn = doc.createElement('button');
                    bottomEnterBtn.type = 'button';
                    bottomEnterBtn.className = 'mh-img-enter-btn';
                    bottomEnterBtn.setAttribute('data-mce-bogus', 'all');
                    bottomEnterBtn.setAttribute('title', 'Chèn đoạn văn phía dưới ảnh');
                    bottomEnterBtn.setAttribute('aria-label', 'Chèn đoạn văn phía dưới ảnh');
                    bottomEnterBtn.style.pointerEvents = 'auto';
                    bottomEnterBtn.textContent = '↵';

                    topEnterBtn.addEventListener('mousedown', (ev) => {
                        ev.preventDefault();
                        ev.stopPropagation();
                        insertParagraphRelativeToImage('before');
                    });

                    bottomEnterBtn.addEventListener('mousedown', (ev) => {
                        ev.preventDefault();
                        ev.stopPropagation();
                        insertParagraphRelativeToImage('after');
                    });

                    handleBox.appendChild(topEnterBtn);
                    handleBox.appendChild(bottomEnterBtn);
                    body.appendChild(handleBox);
                    return true;
                };

                const syncImageCornerHandles = () => {
                    const ctx = resolveImageContext();
                    const body = editor.getBody();
                    if (!ctx || !body || !ensureImageCornerHandles()) {
                        clearActiveImageVisual();
                        return;
                    }

                    if (activeVisualEl && activeVisualEl !== ctx.wrapper && activeVisualEl.isConnected) {
                        activeVisualEl.removeAttribute('data-mh-img-active');
                    }
                    activeVisualEl = ctx.wrapper;
                    activeVisualEl.setAttribute('data-mh-img-active', '1');

                    const bodyRect = body.getBoundingClientRect();
                    const targetRect = ctx.wrapper.getBoundingClientRect();
                    if (targetRect.width < 20 || targetRect.height < 20) {
                        handleBox.style.display = 'none';
                        return;
                    }

                    const relTop = targetRect.top - bodyRect.top;
                    const relLeft = targetRect.left - bodyRect.left;
                    const relRight = targetRect.right - bodyRect.left;
                    const relBottom = targetRect.bottom - bodyRect.top;

                    const maxBtnLeft = Math.max(4, body.clientWidth - 28);
                    topEnterBtn.style.left = `${Math.min(maxBtnLeft, Math.max(4, relLeft + 10))}px`;
                    topEnterBtn.style.top = `${Math.max(2, relTop - 11)}px`;

                    bottomEnterBtn.style.left = `${Math.min(maxBtnLeft, Math.max(4, relRight - 32))}px`;
                    bottomEnterBtn.style.top = `${Math.max(2, relBottom - 11)}px`;

                    handleBox.style.display = 'block';
                };

                // Nút trên thanh nổi sửa ảnh (Bật/tắt chú thích, Sửa ALT + Caption, Đổi ảnh, Xóa ảnh)
                editor.ui.registry.addToggleButton('mayhenImgCaption', {
                    icon: 'mh-img-caption',
                    tooltip: 'Bật / tắt chú thích dưới ảnh (Caption)',
                    onSetup: (api) => {
                        const updateState = () => {
                            const ctx = resolveImageContext();
                            api.setActive(Boolean(ctx && ctx.figcaption));
                        };
                        updateState();
                        editor.on('NodeChange SelectionChange', updateState);
                        return () => editor.off('NodeChange SelectionChange', updateState);
                    },
                    onAction: () => {
                        const ctx = resolveImageContext();
                        const doc = editor.getDoc();
                        if (!ctx || !doc) return;

                        editor.undoManager.transact(() => {
                            if (ctx.figcaption) {
                                ctx.figcaption.remove();
                                if (ctx.figure) {
                                    editor.selection.select(ctx.figure);
                                } else {
                                    editor.selection.select(ctx.img);
                                }
                                showToast('Đã ẩn chú thích dưới ảnh.', 'success');
                            } else {
                                const fig = ensureFigureAroundImg(ctx.img);
                                if (!fig) return;
                                const cap = doc.createElement('figcaption');
                                cap.setAttribute('contenteditable', 'true');
                                const imgAlt = (ctx.img.getAttribute('alt') || '').trim();
                                if (imgAlt) {
                                    cap.textContent = imgAlt;
                                }
                                fig.appendChild(cap);
                                if (imgAlt && cap.firstChild) {
                                    editor.selection.setCursorLocation(cap.firstChild, imgAlt.length);
                                } else {
                                    editor.selection.setCursorLocation(cap, 0);
                                }
                                editor.focus();
                                showToast(imgAlt ? 'Đã bật chú thích và tự điền sẵn từ ALT ảnh.' : 'Đã bật ô chú thích — hãy gõ trực tiếp bên dưới ảnh.', 'success');
                            }
                        });

                        editor.nodeChanged();
                        try {
                            editor.execCommand('mceAutoResize');
                        } catch {
                            // ignore
                        }
                        syncImageCornerHandles();
                        scheduleLiveAudit();
                    },
                });

                editor.ui.registry.addButton('mayhenImgAlt', {
                    icon: 'mh-img-alt',
                    tooltip: 'Chỉnh sửa văn bản thay thế (ALT SEO) & Chú thích ảnh',
                    onAction: () => {
                        const ctx = resolveImageContext();
                        if (!ctx) return;

                        const currentAlt = ctx.img.getAttribute('alt') || '';
                        const currentTitle = ctx.img.getAttribute('title') || '';
                        const currentCaption = ctx.figcaption ? (ctx.figcaption.textContent || '').trim() : '';

                        editor.windowManager.open({
                            title: 'Chỉnh Sửa ALT (SEO) & Chú Thích Ảnh',
                            body: {
                                type: 'panel',
                                items: [
                                    {
                                        type: 'input',
                                        name: 'alt',
                                        label: 'Văn bản thay thế (Thuộc tính ALT — Chuẩn SEO Google Images)',
                                        placeholder: 'Mô tả ngắn gọn, tự nhiên nội dung hình ảnh có chứa từ khóa...',
                                    },
                                    {
                                        type: 'input',
                                        name: 'caption',
                                        label: 'Chú thích hiển thị dưới ảnh (Figcaption — để trống để ẩn)',
                                        placeholder: 'Ví dụ: Mẫu thiệp cưới online tích hợp RSVP hiện đại tại Mây Hẹn',
                                    },
                                    {
                                        type: 'input',
                                        name: 'title',
                                        label: 'Tiêu đề ảnh (Title tooltip — tùy chọn)',
                                        placeholder: 'Hiển thị khi rê chuột vào ảnh...',
                                    },
                                ],
                            },
                            initialData: {
                                alt: currentAlt,
                                caption: currentCaption,
                                title: currentTitle,
                            },
                            buttons: [
                                { type: 'cancel', text: 'Hủy' },
                                { type: 'submit', text: 'Lưu thay đổi', buttonType: 'primary' },
                            ],
                            onSubmit: (dialogApi) => {
                                const vals = dialogApi.getData();
                                const newAlt = String(vals.alt || '').trim();
                                const newCap = String(vals.caption || '').trim();
                                const newTitle = String(vals.title || '').trim();
                                const doc = editor.getDoc();

                                editor.undoManager.transact(() => {
                                    ctx.img.setAttribute('alt', newAlt);
                                    if (newTitle) {
                                        ctx.img.setAttribute('title', newTitle);
                                    } else {
                                        ctx.img.removeAttribute('title');
                                    }

                                    if (newCap !== '') {
                                        const fig = ensureFigureAroundImg(ctx.img);
                                        if (fig && doc) {
                                            let capEl = fig.querySelector('figcaption');
                                            if (!capEl) {
                                                capEl = doc.createElement('figcaption');
                                                capEl.setAttribute('contenteditable', 'true');
                                                fig.appendChild(capEl);
                                            }
                                            capEl.textContent = newCap;
                                        }
                                    } else if (ctx.figcaption) {
                                        ctx.figcaption.remove();
                                    }
                                });

                                dialogApi.close();
                                editor.nodeChanged();
                                try {
                                    editor.execCommand('mceAutoResize');
                                } catch {
                                    // ignore
                                }
                                syncImageCornerHandles();
                                scheduleLiveAudit();
                                window.mayhenAdminUnsaved?.isDirty();
                                showToast('Đã cập nhật ALT & chú thích hình ảnh.', 'success');
                            },
                        });
                    },
                });

                editor.ui.registry.addButton('mayhenImgReplace', {
                    icon: 'mh-img-replace',
                    tooltip: 'Thay ảnh khác từ Thư viện Media',
                    onAction: () => {
                        const ctx = resolveImageContext();
                        if (!ctx) return;
                        openMediaModal('replace_image', null, ctx.img);
                    },
                });

                const removeImageKeepCursorInPlace = (ctx, showNotice = false) => {
                    const doc = editor.getDoc();
                    if (!ctx || !doc) return;

                    editor.undoManager.transact(() => {
                        const targetToRemove = ctx.figure || ctx.img;
                        const parent = targetToRemove.parentNode;
                        if (!parent) return;

                        if (!ctx.figure && parent.tagName === 'P' && parent.childNodes.length === 1) {
                            parent.innerHTML = '<br data-mce-bogus="1">';
                            editor.selection.setCursorLocation(parent, 0);
                        } else {
                            const placeholderP = doc.createElement('p');
                            placeholderP.innerHTML = '<br data-mce-bogus="1">';
                            parent.insertBefore(placeholderP, targetToRemove);
                            targetToRemove.remove();
                            editor.selection.setCursorLocation(placeholderP, 0);
                        }
                        editor.focus();
                    });

                    clearActiveImageVisual();
                    editor.nodeChanged();
                    try {
                        editor.execCommand('mceAutoResize');
                    } catch {
                        // ignore
                    }
                    scheduleLiveAudit();
                    window.mayhenAdminUnsaved?.isDirty();
                    if (showNotice) {
                        showToast('Đã xóa ảnh — con trỏ vẫn giữ ngay tại vị trí cũ.', 'success');
                    }
                };

                editor.ui.registry.addButton('mayhenImgDelete', {
                    icon: 'mh-img-delete',
                    tooltip: 'Xóa ảnh này khỏi bài viết (giữ nguyên vị trí con trỏ)',
                    onAction: () => {
                        const ctx = resolveImageContext();
                        if (!ctx) return;
                        removeImageKeepCursorInPlace(ctx, true);
                    },
                });

                editor.ui.registry.addContextToolbar('mayhenImageToolbar', {
                    predicate: (node) => Boolean(resolveImageContext(node)),
                    items: 'mayhenImgCaption mayhenImgAlt | alignleft aligncenter alignright | mayhenImgReplace image | mayhenImgDelete',
                    position: 'node',
                    scope: 'node',
                });

                // =============================================================
                // NÚT CHÈN NHANH MÂY HẸN TRÊN STICKY TOOLBAR HÀNG 2
                // =============================================================
                editor.ui.registry.addButton('mayhenBlogMedia', {
                    text: '🖼 Thư viện ảnh',
                    tooltip: 'Mở Media Picker chèn ảnh chuẩn SEO từ thư viện Blog',
                    onAction: () => openMediaModal('editor'),
                });
                editor.ui.registry.addButton('mayhenCalloutNote', {
                    text: '📌 Tóm tắt',
                    tooltip: 'Chèn hộp tóm tắt nhanh (.callout-note)',
                    onAction: () => insertQuickSnippet('callout-note'),
                });
                editor.ui.registry.addButton('mayhenCalloutTip', {
                    text: '💡 Mẹo hay',
                    tooltip: 'Chèn hộp mẹo hay / CTA (.callout-tip)',
                    onAction: () => insertQuickSnippet('callout-tip'),
                });
                editor.ui.registry.addButton('mayhenCalloutWarn', {
                    text: '⚠️ Lưu ý',
                    tooltip: 'Chèn hộp lưu ý cần tránh (.callout-warning)',
                    onAction: () => insertQuickSnippet('callout-warning'),
                });
                editor.ui.registry.addButton('mayhenTableTemplate', {
                    text: '📊 Bảng',
                    tooltip: 'Chèn khung bảng so sánh chuẩn SEO',
                    onAction: () => insertQuickSnippet('table'),
                });
                editor.ui.registry.addButton('mayhenQuoteTemplate', {
                    text: '💬 Trích dẫn',
                    tooltip: 'Chèn mẫu câu / trích dẫn',
                    onAction: () => insertQuickSnippet('blockquote'),
                });
                editor.ui.registry.addButton('mayhenFaqTemplate', {
                    text: '❓ FAQ',
                    tooltip: 'Chèn khối câu hỏi thường gặp FAQ chuẩn GEO',
                    onAction: () => insertQuickSnippet('faq'),
                });
                editor.ui.registry.addButton('mayhenInternalLink', {
                    text: '🔗 Link nội bộ',
                    tooltip: 'Mở danh sách liên kết nội bộ Mây Hẹn',
                    onAction: () => openLinkModal(),
                });
                editor.ui.registry.addButton('mayhenPasteHtml', {
                    text: '</> HTML',
                    tooltip: 'Dán nhanh đoạn mã HTML chuẩn vào bài viết',
                    onAction: () => openHtmlModal(),
                });
                editor.ui.registry.addButton('mayhenCleanHtml', {
                    text: '🧹 Dọn mã',
                    tooltip: 'Dọn thẻ rỗng, style thừa và chuẩn hóa đường dẫn ảnh',
                    onAction: () => cleanEditorHtml(),
                });

                editor.on('init', () => {
                    normalizeImageFigures();
                    scheduleLiveAudit();
                    window.mayhenAdminUnsaved?.registerTinyEditor(editor);

                    const iframeDoc = editor.getDoc();
                    if (iframeDoc) {
                        // Tự mở rộng khung ngay khi bất kỳ ảnh nào tải xong để tuyệt đối không xuất hiện thanh cuộn lồng
                        iframeDoc.addEventListener('load', () => {
                            try {
                                editor.execCommand('mceAutoResize');
                            } catch {
                                // Bỏ qua nếu editor chưa sẵn sàng
                            }
                            syncImageCornerHandles();
                        }, true);

                        // Chặn phím Backspace / Delete ở pha capture khi đang chọn đúng ảnh / figure để giữ nguyên con trỏ tại chỗ cũ
                        iframeDoc.addEventListener('keydown', (ev) => {
                            if (ev.key !== 'Backspace' && ev.key !== 'Delete') {
                                return;
                            }
                            const selNode = editor.selection.getNode();
                            if (!selNode || selNode.nodeType !== 1) {
                                return;
                            }
                            if (selNode.closest && selNode.closest('figcaption')) {
                                return;
                            }
                            if (selNode.tagName !== 'FIGURE' && selNode.tagName !== 'IMG') {
                                return;
                            }
                            const rng = editor.selection.getRng();
                            if (rng && (rng.startContainer !== rng.endContainer || Math.abs(rng.endOffset - rng.startOffset) > 1)) {
                                return;
                            }
                            const ctx = resolveImageContext(selNode);
                            if (!ctx) {
                                return;
                            }
                            ev.preventDefault();
                            ev.stopImmediatePropagation();
                            removeImageKeepCursorInPlace(ctx, false);
                        }, true);

                        iframeDoc.addEventListener('keydown', (ev) => {
                            // Nhấn Enter khi đang gõ trong figcaption -> tự thoát xuống tạo đoạn mới ngay dưới ảnh (giống CKEditor 5)
                            if (ev.key === 'Enter' && !ev.shiftKey) {
                                const node = editor.selection.getNode();
                                if (node && node.closest && node.closest('figcaption')) {
                                    ev.preventDefault();
                                    insertParagraphRelativeToImage('after');
                                    return;
                                }
                            }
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

                // Giữ sạch 100% HTML khi xuất nội dung lưu database (loại bỏ thuộc tính nội bộ editor & rác từ extension như Bitdefender bis_size)
                editor.on('GetContent', (ev) => {
                    if (typeof ev.content === 'string') {
                        ev.content = stripBrowserExtensionJunk(ev.content);
                    }
                });

                editor.on('SetContent', () => {
                    normalizeImageFigures();
                    setTimeout(syncImageCornerHandles, 60);
                });

                editor.on('NodeChange SelectionChange ObjectResized ResizeEditor click', () => {
                    syncImageCornerHandles();
                });

                editor.on('blur', () => {
                    clearActiveImageVisual();
                });

                editor.on('keyup change SetContent Undo Redo input', () => {
                    if (activeVisualEl) {
                        syncImageCornerHandles();
                    }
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
