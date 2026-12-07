(() => {
    const root = document.querySelector('[data-tmusic-root]');
    if (!root) return;

    const removeAccents = (str) => String(str || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/gi, 'd')
        .toLowerCase();

    const formatBytes = (bytes) => {
        const b = Number(bytes) || 0;
        if (b >= 1073741824) return `${(b / 1073741824).toFixed(2)} GB`;
        if (b >= 1048576) return `${(b / 1048576).toFixed(1)} MB`;
        if (b >= 1024) return `${(b / 1024).toFixed(1)} KB`;
        return `${b} B`;
    };

    // 1. Tab switching
    const tabBtns = Array.from(root.querySelectorAll('[data-tmusic-tab]'));
    const panes = Array.from(root.querySelectorAll('[data-tmusic-pane]'));

    const activateTab = (tabName) => {
        tabBtns.forEach((b) => b.classList.toggle('is-active', b.dataset.tmusicTab === tabName));
        panes.forEach((p) => p.classList.toggle('is-active', p.dataset.tmusicPane === tabName));
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabName);
            window.history.replaceState({}, '', url.toString());
        } catch {}
    };

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.tmusicTab || 'library'));
    });

    // 2. Inline Audio Preview Bar
    const playerEl = root.querySelector('[data-tmusic-player]');
    const playerTitleEl = root.querySelector('[data-tmusic-player-title]');
    const playerSubEl = root.querySelector('[data-tmusic-player-sub]');
    const playerAudioEl = root.querySelector('[data-tmusic-player-audio]');
    const playerCloseBtn = root.querySelector('[data-tmusic-player-close]');

    root.addEventListener('click', (e) => {
        const previewBtn = e.target.closest('[data-tmusic-preview-url]');
        if (!previewBtn || !playerEl || !playerAudioEl) return;
        const url = previewBtn.dataset.tmusicPreviewUrl || '';
        if (!url) return;
        if (playerTitleEl) playerTitleEl.textContent = `🎧 ${previewBtn.dataset.tmusicPreviewTitle || 'Nghe thử'}`;
        if (playerSubEl) playerSubEl.textContent = previewBtn.dataset.tmusicPreviewSub || '';
        playerEl.hidden = false;
        playerAudioEl.src = url;
        playerAudioEl.play().catch(() => {});
    });

    playerCloseBtn?.addEventListener('click', () => {
        if (playerAudioEl) {
            playerAudioEl.pause();
            playerAudioEl.removeAttribute('src');
        }
        if (playerEl) playerEl.hidden = true;
    });

    // 3. Upload & ZIP file preview summary
    const uploadFilesInput = root.querySelector('[data-tmusic-upload-files]');
    const uploadPreviewEl = root.querySelector('[data-tmusic-upload-preview]');
    uploadFilesInput?.addEventListener('change', () => {
        const files = Array.from(uploadFilesInput.files || []);
        if (!uploadPreviewEl) return;
        uploadPreviewEl.innerHTML = '';
        if (!files.length) {
            uploadPreviewEl.hidden = true;
            return;
        }
        uploadPreviewEl.hidden = false;
        const total = files.reduce((s, f) => s + (f.size || 0), 0);
        const head = document.createElement('strong');
        head.textContent = `Đã chọn ${files.length} tệp nhạc (${formatBytes(total)}):`;
        uploadPreviewEl.appendChild(head);
        files.slice(0, 8).forEach((f) => {
            const line = document.createElement('div');
            line.textContent = `🎵 ${f.name} (${formatBytes(f.size)})`;
            uploadPreviewEl.appendChild(line);
        });
        if (files.length > 8) {
            const more = document.createElement('div');
            more.textContent = `... và ${files.length - 8} tệp khác`;
            uploadPreviewEl.appendChild(more);
        }
    });

    const zipFileInput = root.querySelector('[data-tmusic-zip-file]');
    const zipPreviewEl = root.querySelector('[data-tmusic-zip-preview]');
    zipFileInput?.addEventListener('change', () => {
        const file = zipFileInput.files?.[0];
        if (!zipPreviewEl) return;
        if (!file) {
            zipPreviewEl.hidden = true;
            zipPreviewEl.textContent = '';
            return;
        }
        zipPreviewEl.hidden = false;
        zipPreviewEl.textContent = `📦 Tệp ZIP sẵn sàng nhập: ${file.name} (${formatBytes(file.size)})`;
    });

    // 4. Export scope toggle (All vs Single Artist)
    const exportScopeSelect = root.querySelector('[data-tmusic-export-scope]');
    const exportArtistWrap = root.querySelector('[data-tmusic-export-artist-wrap]');
    const syncExportScope = () => {
        if (!exportScopeSelect || !exportArtistWrap) return;
        exportArtistWrap.hidden = exportScopeSelect.value !== 'artist';
    };
    exportScopeSelect?.addEventListener('change', syncExportScope);
    syncExportScope();

    // 5. Library instant filter (search + artist chips)
    const trackSearchInput = root.querySelector('[data-tmusic-search]');
    const artistChips = Array.from(root.querySelectorAll('[data-tmusic-filter-artist]'));
    const trackRows = Array.from(root.querySelectorAll('[data-tmusic-track-row]'));
    const visibleCountEl = root.querySelector('[data-tmusic-visible-count]');
    let currentArtistFilter = '';

    const applyTrackFilters = () => {
        const kw = removeAccents(trackSearchInput?.value || '').trim();
        let shown = 0;
        trackRows.forEach((row) => {
            const rowArtist = row.dataset.artist || '';
            const rowSearch = removeAccents(row.dataset.search || row.textContent || '');
            const okArtist = currentArtistFilter === '' || rowArtist === currentArtistFilter;
            const okSearch = kw === '' || rowSearch.includes(kw);
            const visible = okArtist && okSearch;
            row.hidden = !visible;
            if (visible) shown += 1;
        });
        if (visibleCountEl) visibleCountEl.textContent = String(shown);
    };

    trackSearchInput?.addEventListener('input', applyTrackFilters);
    artistChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            currentArtistFilter = chip.dataset.tmusicFilterArtist || '';
            artistChips.forEach((c) => c.classList.toggle('is-active', c === chip));
            applyTrackFilters();
        });
    });

    // 6. Track checkboxes + Bulk Export Selected ZIP & Bulk Delete
    const checkAllTracks = root.querySelector('[data-tmusic-check-all]');
    const bulkBar = root.querySelector('[data-tmusic-bulk-bar]');
    const selectedCountEl = root.querySelector('[data-tmusic-selected-count]');
    const bulkExportInputs = root.querySelector('[data-tmusic-bulk-export-inputs]');
    const bulkDeleteInputs = root.querySelector('[data-tmusic-bulk-delete-inputs]');
    const bulkDeleteForm = root.querySelector('[data-tmusic-bulk-delete-form]');

    const getTrackCheckboxes = () => Array.from(root.querySelectorAll('[data-tmusic-track-check]'));

    const syncTrackSelection = () => {
        const selectedIds = getTrackCheckboxes()
            .filter((cb) => cb.checked)
            .map((cb) => cb.value);

        if (selectedCountEl) selectedCountEl.textContent = String(selectedIds.length);
        if (bulkBar) bulkBar.hidden = selectedIds.length === 0;

        [bulkExportInputs, bulkDeleteInputs].forEach((container) => {
            if (!container) return;
            container.innerHTML = '';
            selectedIds.forEach((id) => {
                const hid = document.createElement('input');
                hid.type = 'hidden';
                hid.name = 'track_ids[]';
                hid.value = id;
                container.appendChild(hid);
            });
        });
    };

    checkAllTracks?.addEventListener('change', () => {
        const checked = Boolean(checkAllTracks.checked);
        trackRows.forEach((row) => {
            if (row.hidden) return;
            const cb = row.querySelector('[data-tmusic-track-check]');
            if (cb) cb.checked = checked;
        });
        syncTrackSelection();
    });

    getTrackCheckboxes().forEach((cb) => cb.addEventListener('change', syncTrackSelection));

    bulkDeleteForm?.addEventListener('submit', (e) => {
        const count = getTrackCheckboxes().filter((cb) => cb.checked).length;
        if (!count || !window.confirm(`Bạn chắc chắn muốn xóa ${count} bài hát đã chọn khỏi kho nhạc?`)) {
            e.preventDefault();
        }
    });

    // Confirm guard for single-delete forms (no inline onsubmit)
    root.querySelectorAll('form[data-tmusic-confirm]').forEach((f) => {
        f.addEventListener('submit', (e) => {
            const msg = f.dataset.tmusicConfirm || 'Xác nhận thao tác này?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // 7. Tab 2: Template Music Selection & Filter
    const tplSearchInput = root.querySelector('[data-tmusic-tpl-search]');
    const tplRows = Array.from(root.querySelectorAll('[data-tmusic-tpl-row]'));
    const tplCheckAll = root.querySelector('[data-tmusic-tpl-check-all]');
    const tplCountEl = root.querySelector('[data-tmusic-tpl-selected-count]');
    const assignModeSelect = root.querySelector('[data-tmusic-assign-mode]');
    const assignUrlField = root.querySelector('[data-tmusic-assign-url-field]');
    const bulkAssignForm = root.querySelector('[data-tmusic-bulk-assign-form]');

    const getTplCheckboxes = () => Array.from(root.querySelectorAll('[data-tmusic-tpl-check]'));

    const syncTplCount = () => {
        const count = getTplCheckboxes().filter((cb) => cb.checked).length;
        if (tplCountEl) tplCountEl.textContent = String(count);
    };

    tplSearchInput?.addEventListener('input', () => {
        const kw = removeAccents(tplSearchInput.value || '').trim();
        tplRows.forEach((row) => {
            const txt = removeAccents(row.dataset.tplSearch || row.textContent || '');
            row.hidden = kw !== '' && !txt.includes(kw);
        });
    });

    tplCheckAll?.addEventListener('change', () => {
        const checked = Boolean(tplCheckAll.checked);
        tplRows.forEach((row) => {
            if (row.hidden) return;
            const cb = row.querySelector('[data-tmusic-tpl-check]');
            if (cb) cb.checked = checked;
        });
        syncTplCount();
    });

    root.querySelector('[data-tmusic-tpl-select-all]')?.addEventListener('click', () => {
        tplRows.forEach((row) => {
            if (row.hidden) return;
            const cb = row.querySelector('[data-tmusic-tpl-check]');
            if (cb) cb.checked = true;
        });
        syncTplCount();
    });

    root.querySelector('[data-tmusic-tpl-clear-all]')?.addEventListener('click', () => {
        getTplCheckboxes().forEach((cb) => { cb.checked = false; });
        if (tplCheckAll) tplCheckAll.checked = false;
        syncTplCount();
    });

    getTplCheckboxes().forEach((cb) => cb.addEventListener('change', syncTplCount));

    const syncBulkAssignMode = () => {
        if (!assignModeSelect || !assignUrlField) return;
        assignUrlField.hidden = assignModeSelect.value === 'reset_builtin';
    };
    assignModeSelect?.addEventListener('change', syncBulkAssignMode);
    syncBulkAssignMode();

    bulkAssignForm?.addEventListener('submit', (e) => {
        const checkedCount = getTplCheckboxes().filter((cb) => cb.checked).length;
        if (checkedCount === 0) {
            e.preventDefault();
            window.alert('Vui lòng tick chọn ít nhất 1 mẫu thiệp cưới để áp dụng nhạc.');
        }
    });

    // 8. Modals (Edit Track, Rename Artist, Assign Track -> Templates, Single Template Assign)
    const modals = Array.from(document.querySelectorAll('.mayhen_admin_tmusic_modal'));
    const closeAllModals = () => modals.forEach((m) => { m.hidden = true; });

    modals.forEach((m) => {
        m.addEventListener('click', (e) => {
            if (e.target === m) closeAllModals();
        });
        m.querySelectorAll('[data-tmusic-modal-close]').forEach((btn) => {
            btn.addEventListener('click', closeAllModals);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllModals();
    });

    // Modal 1: Edit Track
    const editModal = document.querySelector('[data-tmusic-edit-modal]');
    const editForm = document.querySelector('[data-tmusic-edit-form]');
    const editScopeSelect = editForm?.querySelector('[data-tmusic-edit-scope]');
    const editArtistWrap = editForm?.querySelector('[data-tmusic-edit-artist-wrap]');

    const syncEditScope = () => {
        if (!editScopeSelect || !editArtistWrap) return;
        editArtistWrap.hidden = editScopeSelect.value !== 'singer';
    };
    editScopeSelect?.addEventListener('change', syncEditScope);

    root.querySelectorAll('[data-tmusic-open-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!editModal || !editForm) return;
            editForm.action = btn.dataset.updateUrl || '';
            const titleIn = editForm.querySelector('[name="title"]');
            const artistIn = editForm.querySelector('[name="artist"]');
            if (titleIn) titleIn.value = btn.dataset.title || '';
            if (artistIn) artistIn.value = btn.dataset.artist || '';
            if (editScopeSelect) {
                editScopeSelect.value = btn.dataset.scope || 'singer';
                if (typeof window.refreshAdminSlimSelect === 'function') {
                    window.refreshAdminSlimSelect(editScopeSelect);
                }
            }
            syncEditScope();
            editModal.hidden = false;
        });
    });

    // Modal 2: Rename Artist
    const artistModal = document.querySelector('[data-tmusic-artist-modal]');
    root.querySelector('[data-tmusic-open-rename-artist]')?.addEventListener('click', () => {
        if (artistModal) artistModal.hidden = false;
    });

    // Modal 3: Assign 1 Track to Multiple Templates
    const assignTrackModal = document.querySelector('[data-tmusic-assign-track-modal]');
    const assignTrackLabel = assignTrackModal?.querySelector('[data-tmusic-assign-track-label]');
    const assignTrackUrl = assignTrackModal?.querySelector('[data-tmusic-assign-track-url]');

    root.querySelectorAll('[data-tmusic-open-assign-track]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!assignTrackModal) return;
            if (assignTrackLabel) assignTrackLabel.textContent = btn.dataset.trackLabel || '';
            if (assignTrackUrl) assignTrackUrl.value = btn.dataset.trackUrl || '';
            assignTrackModal.querySelectorAll('input[type="checkbox"]').forEach((cb) => { cb.checked = false; });
            assignTrackModal.hidden = false;
        });
    });

    // Modal 4: Change Music for 1 Specific Template
    const singleTplModal = document.querySelector('[data-tmusic-single-tpl-modal]');
    const singleTplName = singleTplModal?.querySelector('[data-tmusic-single-tpl-name]');
    const singleTplId = singleTplModal?.querySelector('[data-tmusic-single-tpl-id]');
    const singleMode = singleTplModal?.querySelector('[data-tmusic-single-mode]');
    const singleUrlWrap = singleTplModal?.querySelector('[data-tmusic-single-url-wrap]');
    const singleUrlSelect = singleTplModal?.querySelector('[data-tmusic-single-url-select]');

    const syncSingleMode = () => {
        if (!singleMode || !singleUrlWrap) return;
        singleUrlWrap.hidden = singleMode.value === 'reset_builtin';
    };
    singleMode?.addEventListener('change', syncSingleMode);

    root.querySelectorAll('[data-tmusic-open-single-tpl-assign]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!singleTplModal) return;
            if (singleTplName) singleTplName.textContent = btn.dataset.tplName || '';
            if (singleTplId) singleTplId.value = btn.dataset.tplId || '';
            if (singleMode) {
                singleMode.value = 'url';
                if (typeof window.refreshAdminSlimSelect === 'function') {
                    window.refreshAdminSlimSelect(singleMode);
                }
            }
            if (singleUrlSelect) {
                singleUrlSelect.value = btn.dataset.currentUrl || '';
                if (typeof window.refreshAdminSlimSelect === 'function') {
                    window.refreshAdminSlimSelect(singleUrlSelect);
                }
            }
            syncSingleMode();
            singleTplModal.hidden = false;
        });
    });
})();
