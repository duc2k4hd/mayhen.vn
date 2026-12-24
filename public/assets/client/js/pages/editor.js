/**
 * MAYHEN.VN — INVITATION LIVE EDITOR CONTROLLER V2
 * Single State Store, Autosave Engine, Undo/Redo & Zero-Loss Template Switcher
 * Strict: Pure Vanilla JavaScript (ES Modules), Zero external dependencies
 */
import { $, $$, on } from '../common/dom.js';
import {
    canvasToWebpDataUrl,
    compressImageFileToWebpDataUrl,
    resolveWebpQualityByBytes,
} from '../common/image-webp-compressor.js';
import { normalizeVietnameseName } from '../common/vietnamese-text.js';
import { EditorStore } from '../editor/store.js';
import { ActionTypes } from '../editor/actions.js';
import { TemplateSwitcher } from '../editor/template-switcher.js';
import { SectionDnDManager } from '../editor/dnd-section.js';
import { ThemeController } from '../editor/theme-controller.js';
import { applyWeddingDraft, mirrorWeddingInput } from '../editor/draft-recovery.js';
import { initStudioProductTour } from '../editor/product-tour.js';
import { initAiCopyModal } from '../editor/ai-copy-modal.js';
import { calcVietnameseLunar, isImageKey } from '../editor/lunar-calendar.js?v=20261224';
import {
    buildFieldLookupCandidates,
    createStudioPreviewBridge,
    escapeCssAttr,
    resolveFormKeyForSyncTarget,
} from '../editor/studio-preview-bridge.js';

const initEditor = async () => {
    const mainForm = $('#mayhen_editor_form');
    const previewIframe = $('#mayhen_editor_preview_iframe');
    const mobileIframe = $('#mayhen_editor_mobile_preview_iframe');
    const dockNames = $('[data-mayhen-preview="names"]');

    // UI Topbar Elements
    const savePill = $('#mayhen_save_pill');
    const saveText = savePill?.querySelector('.mayhen_editor_save_text');
    const btnUndo = $('#mayhen_btn_undo');
    const btnRedo = $('#mayhen_btn_redo');
    const btnDeviceMobile = $('#mayhen_btn_device_mobile');
    const btnDeviceDesktop = $('#mayhen_btn_device_desktop');
    const centerStage = $('#mayhen_editor_center_stage') || $('.mayhen_editor_center_stage');

    // ----------------------------------------------------
    // 0. Initialize Single State Store & Subsystems
    // ----------------------------------------------------
    const invitationId = window.__MAYHEN_INVITATION_ID || null;
    const templateId = window.__MAYHEN_TEMPLATE_ID || null;
    const templateSlug = window.__MAYHEN_TEMPLATE_SLUG || '';
    const initialRevision = window.__MAYHEN_REVISION_ID || 0;
    const customConfigInput = document.getElementById('invitation_custom_config');

    // Đọc các giá trị input hiện có trong DOM để khởi tạo State
    const initialWedding = {};
    const inputs = $$('[data-sync-key]');
    inputs.forEach(inp => {
        const key = inp.getAttribute('data-sync-key');
        if (key && key.startsWith('wedding.')) {
            const prop = key.replace('wedding.', '');
            initialWedding[prop] = inp.value;
        }
    });

    const store = new EditorStore({
        invitation_id: invitationId,
        template_id: templateId,
        template_slug: templateSlug,
        revision_id: initialRevision,
        wedding: initialWedding,
        custom_config: EditorStore.parseCustomConfig(customConfigInput?.value),
    });

    const hasRevisionConflict = mainForm?.dataset.revisionConflict === 'true';
    if (hasRevisionConflict) {
        store.autosaver.hasConflict = true;
        store.state.ui.isDirty = true;
        store.setSaveStatus('conflict', { message: 'Thiệp đã thay đổi ở phiên khác. Hãy giữ bản nháp và kiểm tra trước khi tiếp tục.' });
    }

    const hasProtectedLocalDraft = !hasRevisionConflict && store.autosaver.protectStaleLocalDraft(initialRevision);
    const hasProtectedTransferDraft = !hasRevisionConflict && !hasProtectedLocalDraft
        && store.autosaver.protectStaleTransferDraft(initialRevision, templateSlug);
    const hasProtectedDraft = hasProtectedLocalDraft || hasProtectedTransferDraft;
    if (hasProtectedDraft) {
        store.state.ui.isDirty = true;
        store.setSaveStatus('conflict', { message: 'Bản nháp trên máy không khớp với thiệp hiện tại.' });
        if (savePill) savePill.setAttribute('data-status', 'conflict');
        if (saveText) saveText.textContent = 'Xung đột phiên làm việc!';
        if (mainForm) mainForm.inert = true;

        const recovery = document.getElementById('mayhen_editor_recovery');
        const recoveryDescription = document.getElementById('mayhen_editor_recovery_description');
        const recoveryMessage = document.getElementById('mayhen_editor_recovery_message');
        const downloadButton = document.getElementById('mayhen_editor_recovery_download');
        const continueButton = document.getElementById('mayhen_editor_recovery_continue');
        if (recovery) recovery.hidden = false;
        if (hasProtectedTransferDraft && recoveryDescription) {
            recoveryDescription.textContent = 'Bản đang chuyển mẫu có thể chứa thay đổi chưa lưu. Hãy tải xuống nếu cần; khi tiếp tục, bản này chỉ được giữ trong tab hiện tại cho đến khi đóng tab.';
        }
        if (!invitationId && continueButton) continueButton.textContent = 'Bắt đầu lại';
        downloadButton?.addEventListener('click', () => {
            try {
                const raw = store.autosaver.protectedLocalDraft?.raw ?? store.autosaver.protectedTransferDraft?.raw;
                if (typeof raw !== 'string') throw new Error('Missing draft');
                const url = URL.createObjectURL(new Blob([raw], { type: 'application/json;charset=utf-8' }));
                const link = document.createElement('a');
                link.href = url;
                link.download = `mayhen-ban-nhap-${invitationId || 'moi'}.json`;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
                if (recoveryMessage) recoveryMessage.textContent = 'Đã yêu cầu tải bản nháp xuống thiết bị.';
            } catch (error) {
                if (recoveryMessage) recoveryMessage.textContent = 'Không thể tải bản nháp. Bản gốc vẫn được giữ trên trình duyệt.';
            }
        });
        continueButton?.addEventListener('click', () => {
            if (hasProtectedLocalDraft) {
                try {
                    if (sessionStorage.getItem('mayhen_transferred_draft') !== null) {
                        sessionStorage.setItem('mayhen_skip_transferred_draft', '1');
                        if (sessionStorage.getItem('mayhen_skip_transferred_draft') !== '1') throw new Error('Cannot preserve transfer');
                    }
                } catch (error) {
                    if (recoveryMessage) recoveryMessage.textContent = 'Không thể kiểm tra bản nháp đang chuyển mẫu. Hãy tải bản nháp xuống và thử lại.';
                    return;
                }
            }
            const preserved = hasProtectedLocalDraft
                ? store.autosaver.archiveProtectedLocalDraft()
                : store.autosaver.suppressProtectedTransferDraft();
            if (!preserved) {
                if (recoveryMessage) recoveryMessage.textContent = 'Không thể giữ bản nháp hoặc bản nháp đã thay đổi. Hãy tải xuống hoặc kiểm tra lại trước khi tiếp tục.';
                return;
            }
            store.state.ui.isDirty = false;
            window.location.reload();
        });
    }

    // Khởi tạo các phân hệ
    const templateSwitcher = new TemplateSwitcher(store, { previewIframe, mobileIframe });
    const dndManager = new SectionDnDManager(store, { previewIframe, mobileIframe });
    const themeController = new ThemeController(store, { previewIframe, mobileIframe });

    // Hàm kiểm tra và loại bỏ các URL ảnh rác từ bên ngoài (motdoi, ladicdn, 27biggroup...)
    const isBannedExternalUrl = (urlStr) => {
        if (typeof urlStr !== 'string') return false;
        const lower = urlStr.toLowerCase();
        return lower.includes('motdoi.com') ||
               lower.includes('ladicdn.com') ||
               lower.includes('27biggroup.com') ||
               lower.includes('unsplash.com') ||
               lower.includes('iili.io');
    };

    // Kiểm tra và phục hồi bản nháp (Ưu tiên bản nháp vừa chuyển mẫu transferred_draft)
    let draftWeddingData = null;
    let draftCustomConfig = null;
    let restoringTransfer = false;
    let restoredFieldKeys = new Set();
    let recoveryRaw = null;
    try {
        const transferredDraftRaw = sessionStorage.getItem('mayhen_transferred_draft');
        const skipTransferredDraft = sessionStorage.getItem('mayhen_skip_transferred_draft') === '1';
        if (!hasRevisionConflict && !hasProtectedDraft && !skipTransferredDraft && transferredDraftRaw
            && transferredDraftRaw === store.autosaver.validatedTransferDraft?.raw) {
            const parsed = JSON.parse(transferredDraftRaw);
            if (parsed && parsed.wedding) {
                draftWeddingData = parsed.wedding;
                draftCustomConfig = parsed.custom_config;
                recoveryRaw = transferredDraftRaw;
                restoringTransfer = true;
                store.autosaver.isRestoringTransfer = true;
            }
        }
    } catch (e) {}

    if (!hasRevisionConflict && !hasProtectedDraft && !draftWeddingData) {
        const localDraft = store.autosaver.getLocalDraft(invitationId, templateSlug);
        if (localDraft && localDraft.wedding) {
            // Chỉ nạp localDraft nếu đúng mẫu thiệp hiện tại hoặc đang chỉnh sửa thiệp đã lưu
            const isSameTemplate = localDraft.template_slug === templateSlug;
            const hasData = Object.keys(EditorStore.flattenWeddingFields(localDraft.wedding)).length > 0;
            if (hasData && (isSameTemplate || invitationId)) {
                draftWeddingData = localDraft.wedding;
                draftCustomConfig = localDraft.custom_config;
                recoveryRaw = JSON.stringify(localDraft);
                store.autosaver.isRestoringTransfer = true;
            }
        }
    }

    let transferRecoveryFailed = false;
    try {
        if (draftWeddingData) {
            const restored = applyWeddingDraft(mainForm, draftWeddingData, store.getState().wedding);
            restoredFieldKeys = restored.restoredKeys;
            if (draftCustomConfig && typeof draftCustomConfig === 'object' && !Array.isArray(draftCustomConfig)) {
                store.dispatch({ type: ActionTypes.UPDATE_CUSTOM_CONFIG, payload: draftCustomConfig });
                if (customConfigInput) customConfigInput.value = JSON.stringify(store.getState().custom_config);
            }
            store.dispatch({ type: ActionTypes.UPDATE_WEDDING, payload: restored.wedding });
            if (restoringTransfer) {
                transferRecoveryFailed = !store.autosaver.finishTransferRecovery();
            } else {
                store.autosaver.isRestoringTransfer = false;
                if (!store.autosaver.saveToLocalStorage(store.getState(), true)) throw new Error('Cannot preserve restored local draft');
                store.autosaver.schedule();
            }
        }
    } catch (error) {
        store.autosaver.failTransferRecovery();
        if (!restoringTransfer) store.autosaver.protectedLocalDraft = { key: store.autosaver.getDraftKey(store.getState()), raw: recoveryRaw };
        transferRecoveryFailed = true;
        console.warn('[Editor] Transfer recovery failed:', error);
    }

    if (transferRecoveryFailed) {
        store.state.ui.isDirty = true;
        store.setSaveStatus('conflict', { message: 'Không thể lưu bản nháp đã khôi phục trên thiết bị.' });
        if (savePill) savePill.setAttribute('data-status', 'conflict');
        if (saveText) saveText.textContent = 'Không thể khôi phục bản nháp!';
        if (mainForm) mainForm.inert = true;
        const recovery = document.getElementById('mayhen_editor_recovery');
        const description = document.getElementById('mayhen_editor_recovery_description');
        const message = document.getElementById('mayhen_editor_recovery_message');
        const download = document.getElementById('mayhen_editor_recovery_download');
        const retry = document.getElementById('mayhen_editor_recovery_continue');
        if (recovery) recovery.hidden = false;
        if (description) description.textContent = 'Không thể lưu bản nháp đã khôi phục trên thiết bị. Hãy tải bản nháp đã đọc xuống khi trang còn mở trước khi thử lại.';
        if (retry) {
            retry.textContent = 'Thử lại';
            retry.addEventListener('click', () => window.location.reload());
        }
        download?.addEventListener('click', () => {
            try {
                const url = URL.createObjectURL(new Blob([recoveryRaw], { type: 'application/json;charset=utf-8' }));
                const link = document.createElement('a');
                link.href = url;
                link.download = `mayhen-ban-nhap-${invitationId || 'moi'}.json`;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
                if (message) message.textContent = 'Đã yêu cầu tải bản nháp xuống thiết bị.';
            } catch (error) {
                if (message) message.textContent = 'Không thể tải bản nháp. Hãy giữ trang hiện tại và thử lại.';
            }
        });
    }

    // Subscribe Store để cập nhật UI Topbar (Autosave pill, Undo/Redo buttons)
    store.subscribe((state, action) => {
        // Cập nhật trạng thái nút Undo/Redo
        if (btnUndo) btnUndo.disabled = !state.ui.canUndo;
        if (btnRedo) btnRedo.disabled = !state.ui.canRedo;

        // Cập nhật Save Status Pill
        if (savePill && saveText) {
            const status = state.ui.saveStatus;
            savePill.setAttribute('data-status', status);

            switch (status) {
                case 'idle':
                    saveText.textContent = 'Đã sẵn sàng';
                    break;
                case 'pending':
                    saveText.textContent = 'Có thay đổi...';
                    break;
                case 'saving':
                    saveText.textContent = 'Đang lưu nháp...';
                    break;
                case 'saved':
                    saveText.textContent = 'Đã lưu nháp';
                    break;
                case 'local_only':
                    saveText.textContent = 'Đã lưu trình duyệt';
                    break;
                case 'conflict':
                    saveText.textContent = 'Xung đột phiên làm việc!';
                    break;
                case 'offline':
                    saveText.textContent = 'Đang lưu ngoại tuyến';
                    break;
                case 'storage_error':
                    saveText.textContent = 'Chưa lưu được trên thiết bị';
                    break;
                default:
                    saveText.textContent = 'Đã sẵn sàng';
            }
        }

        // Cập nhật chế độ thiết bị xem trước (Mobile / Desktop)
        if (state.ui && state.ui.previewDevice) {
            const isDesktop = state.ui.previewDevice === 'desktop';
            btnDeviceDesktop?.classList.toggle('active', isDesktop);
            btnDeviceMobile?.classList.toggle('active', !isDesktop);
            centerStage?.classList.toggle('is-desktop-mode', isDesktop);
        }

        // Luôn đồng bộ custom_config (bố cục, bảng màu, tem sáp) vào input hidden của form
        const customConfigInput = document.getElementById('invitation_custom_config');
        if (customConfigInput && state.custom_config) {
            customConfigInput.value = JSON.stringify(state.custom_config);
        }

        // Nếu là action Undo hoặc Redo, cập nhật ngược lại các input trên DOM
        if (action.type === ActionTypes.UNDO || action.type === ActionTypes.REDO) {
            const restored = applyWeddingDraft(mainForm, state.wedding, {}, document, { authoritative: true, templateSlug });
            restoredFieldKeys = restored.restoredKeys;
            syncAllFieldsToIframe(previewIframe, true);
            syncAllFieldsToIframe(mobileIframe, true);
            updateDockNames();
        }
    });

    // Bắt sự kiện Undo / Redo qua nút bấm Topbar
    if (btnUndo) {
        on(btnUndo, 'click', () => store.dispatch({ type: ActionTypes.UNDO }));
    }
    if (btnRedo) {
        on(btnRedo, 'click', () => store.dispatch({ type: ActionTypes.REDO }));
    }

    // Phím tắt bàn phím Ctrl+Z, Ctrl+Y
    window.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'z') {
            if (e.shiftKey) {
                e.preventDefault();
                store.dispatch({ type: ActionTypes.REDO });
            } else {
                e.preventDefault();
                store.dispatch({ type: ActionTypes.UNDO });
            }
        } else if ((e.ctrlKey || e.metaKey) && e.key === 'y') {
            e.preventDefault();
            store.dispatch({ type: ActionTypes.REDO });
        }
    });

    // Chuyển đổi chế độ xem Thiết bị Preview (Mobile / Desktop)
    if (btnDeviceMobile && btnDeviceDesktop) {
        on(btnDeviceMobile, 'click', () => {
            btnDeviceMobile.classList.add('active');
            btnDeviceDesktop.classList.remove('active');
            centerStage?.classList.remove('is-desktop-mode');
            store.dispatch({ type: ActionTypes.SET_PREVIEW_DEVICE, payload: { device: 'mobile' } });
        });

        on(btnDeviceDesktop, 'click', () => {
            btnDeviceDesktop.classList.add('active');
            btnDeviceMobile.classList.remove('active');
            centerStage?.classList.add('is-desktop-mode');
            store.dispatch({ type: ActionTypes.SET_PREVIEW_DEVICE, payload: { device: 'desktop' } });
        });
    }

    // ----------------------------------------------------
    // Chuyển đổi các Tab trên Left Tool Rail (Nội Dung, Bố Cục, Màu Sắc, Âm Nhạc)
    // ----------------------------------------------------
    const railItems = $$('.mayhen_editor_rail_item');
    const subpanels = $$('.mayhen_editor_subpanel');

    railItems.forEach(item => {
        on(item, 'click', () => {
            const tabName = item.getAttribute('data-rail-tab');
            if (!tabName || tabName === 'templates') return; // templates mở modal riêng

            railItems.forEach(ri => ri.classList.remove('active'));
            item.classList.add('active');

            subpanels.forEach(p => {
                if (p.getAttribute('data-panel-name') === tabName) {
                    p.style.display = tabName === 'content' ? 'flex' : 'block';
                } else {
                    p.style.display = 'none';
                }
            });

            store.dispatch({
                type: ActionTypes.SET_ACTIVE_TAB,
                payload: { tab: tabName }
            });
        });
    });

    // Mở kho nhạc từ Tab Âm Nhạc
    const openMusicModalBtn = $('#mayhen_open_music_modal_btn');
    if (openMusicModalBtn) {
        on(openMusicModalBtn, 'click', () => {
            const mModal = $('#mayhen_music_picker_modal');
            if (mModal) {
                mModal.classList.add('mayhen_editor_modal_open');
                document.body.style.overflow = 'hidden';
                const searchInp = $('#mayhen_music_search_input');
                if (searchInp) searchInp.dispatchEvent(new Event('input'));
            }
        });
    }

    // ----------------------------------------------------
    // 1. Realtime Iframe Communication Engine (Dual Channel: Direct Call + PostMessage)
    // ----------------------------------------------------
    let currentStep = 1;
    let lastScrolledKey = null;
    let scrollDebounceTimer = null;

    const getActiveIframes = () => {
        return [
            document.getElementById('mayhen_editor_preview_iframe'),
            document.getElementById('mayhen_editor_mobile_preview_iframe')
        ].filter(Boolean);
    };

    const previewBridge = createStudioPreviewBridge({ getIframes: getActiveIframes });
    const dispatchToIframes = (directFnName, directArgs, postPayload) => previewBridge.dispatch(directFnName, directArgs, postPayload);
    const sendSyncMessage = (key, value) => previewBridge.syncInput(key, value);
    const sendScrollToSection = (sectionId, step) => previewBridge.scrollToSection(sectionId, step);
    const sendScrollToTarget = (key, action = 'focus') => previewBridge.scrollToTarget(key, action, currentStep);

    // ----------------------------------------------------
    // 2. Dynamic Stepper Navigation
    // ----------------------------------------------------
    const stepTabs = $$('[data-mayhen-step]');
    const stepPanels = $$('[data-step-panel]');
    const totalSteps = stepPanels.length;
    const btnPrev = $('#mayhen_btn_prev');
    const btnNext = $('#mayhen_btn_next');

    const goToStep = (step, triggerScroll = true, resetFormScroll = true) => {
        if (step < 1 || step > totalSteps) return;
        currentStep = step;

        // Cập nhật tab navigation pills
        stepTabs.forEach(tab => {
            const s = parseInt(tab.getAttribute('data-mayhen-step'), 10);
            if (s === currentStep) {
                tab.classList.add('mayhen_editor_stepper_tab_active');
                tab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            } else {
                tab.classList.remove('mayhen_editor_stepper_tab_active');
            }
        });

        // Cập nhật step panels
        stepPanels.forEach(panel => {
            const p = parseInt(panel.getAttribute('data-step-panel'), 10);
            if (p === currentStep) {
                panel.classList.add('mayhen_editor_step_active');
            } else {
                panel.classList.remove('mayhen_editor_step_active');
            }
        });

        // Cập nhật trạng thái nút Quay lại
        if (btnPrev) {
            btnPrev.disabled = currentStep === 1;
        }

        // Cập nhật chỉ số bước hiện tại
        const stepCurrentEl = document.querySelector('.mayhen_step_current');
        if (stepCurrentEl) {
            stepCurrentEl.textContent = `Bước ${currentStep}`;
        }

        // Tự động cuộn Iframe preview đến đúng Section tương ứng (Cơ chế KÉP: Gọi Trực Tiếp + PostMessage)
        if (triggerScroll) {
            const activeTab = document.querySelector(`[data-mayhen-step="${currentStep}"]`);
            const sectionId = activeTab ? activeTab.getAttribute('data-section-id') : null;
            if (sectionId) {
                sendScrollToSection(sectionId, currentStep);
            }
        }

        // Cuộn mượt form về đầu khi chuyển bước thủ công
        if (resetFormScroll) {
            const formEl = $('#mayhen_editor_form');
            if (formEl) {
                formEl.scrollTo({ top: 0, behavior: 'smooth' });
            }
            const drawerPanel = $('#mayhen_drawer_panel');
            if (drawerPanel) {
                drawerPanel.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        if (btnNext) {
            if (currentStep === totalSteps) {
                btnNext.innerHTML = `<span>Xuất Bản Thiệp</span> <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>`;
            } else {
                btnNext.innerHTML = `<span>Tiếp Tục</span> <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>`;
            }
        }
    };

    stepTabs.forEach(tab => {
        on(tab, 'click', () => {
            const s = parseInt(tab.getAttribute('data-mayhen-step'), 10);
            goToStep(s, true);
        });
    });

    if (btnPrev) {
        on(btnPrev, 'click', () => {
            goToStep(currentStep - 1, true);
        });
    }

    if (btnNext) {
        on(btnNext, 'click', () => {
            if (currentStep < totalSteps) {
                goToStep(currentStep + 1, true);
            } else {
                submitFormWithPendingUploads();
            }
        });
    }

    // Khởi tạo trạng thái ban đầu cho Stepper (không ép scroll iframe trước khi handshake)
    goToStep(1, false);

    // Bộ chọn màu trang phục trực quan (Dresscode Swatch Picker)
    $$('[data-dresscode-picker]').forEach((picker) => {
        const hiddenInput = picker.querySelector('[data-dresscode-hidden]');
        const swatchesWrap = picker.querySelector('[data-dresscode-swatches]');
        if (!hiddenInput || !swatchesWrap) return;

        const normalizeHex = (c) => {
            const s = String(c || '').trim();
            if (/^#[0-9A-Fa-f]{6}$/.test(s)) return s.toUpperCase();
            if (/^#[0-9A-Fa-f]{3}$/.test(s)) {
                return ('#' + s[1] + s[1] + s[2] + s[2] + s[3] + s[3]).toUpperCase();
            }
            return null;
        };

        const parseColors = () => {
            const list = String(hiddenInput.value || '')
                .split(',')
                .map(normalizeHex)
                .filter(Boolean);
            return list.length ? list.slice(0, 6) : ['#9B2E33', '#D8A85C', '#F5EFE6', '#1E5631'];
        };

        const commitColors = (colors) => {
            const cleaned = colors.map(normalizeHex).filter(Boolean).slice(0, 6);
            if (!cleaned.length) return;
            hiddenInput.value = cleaned.join(',');
            const syncKey = hiddenInput.getAttribute('data-sync-key') || 'wedding.extra_data.dresscode_colors';
            sendSyncMessage(syncKey, hiddenInput.value);
            hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            renderSwatches();
        };

        const renderSwatches = () => {
            const colors = parseColors();
            swatchesWrap.innerHTML = '';

            colors.forEach((hex, idx) => {
                const chip = document.createElement('div');
                chip.className = 'mayhen_editor_dresscode_chip';
                chip.title = 'Chạm để đổi màu';

                const colorInput = document.createElement('input');
                colorInput.type = 'color';
                colorInput.className = 'mayhen_editor_dresscode_color_input';
                colorInput.value = hex;
                colorInput.setAttribute('aria-label', `Chọn màu trang phục ${idx + 1}`);
                colorInput.addEventListener('input', (e) => {
                    const next = parseColors();
                    next[idx] = e.target.value.toUpperCase();
                    hiddenInput.value = next.join(',');
                    const syncKey = hiddenInput.getAttribute('data-sync-key') || 'wedding.extra_data.dresscode_colors';
                    sendSyncMessage(syncKey, hiddenInput.value);
                    hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                });
                colorInput.addEventListener('change', () => {
                    hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
                chip.appendChild(colorInput);

                if (colors.length > 1) {
                    const rmBtn = document.createElement('button');
                    rmBtn.type = 'button';
                    rmBtn.className = 'mayhen_editor_dresscode_remove_btn';
                    rmBtn.textContent = '×';
                    rmBtn.title = 'Xóa màu này';
                    rmBtn.addEventListener('click', () => {
                        const next = parseColors().filter((_, i) => i !== idx);
                        commitColors(next);
                    });
                    chip.appendChild(rmBtn);
                }

                swatchesWrap.appendChild(chip);
            });

            if (colors.length < 6) {
                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'mayhen_editor_dresscode_add_btn';
                addBtn.textContent = '+ Thêm màu';
                addBtn.addEventListener('click', () => {
                    const next = [...parseColors(), '#C5A880'];
                    commitColors(next);
                });
                swatchesWrap.appendChild(addBtn);
            }
        };

        picker.querySelectorAll('[data-dresscode-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const raw = btn.getAttribute('data-dresscode-preset') || '';
                commitColors(raw.split(','));
            });
        });

        renderSwatches();
    });

    // Đồng bộ 2 chiều: Khi người dùng chạm chọn phần tử trong Preview -> tự động mở đúng Tab bước & cuộn mượt tới ô nhập liệu tương ứng bên trái
    let leftPanelHighlightTimer = null;
    const SECTION_ID_ALIASES = {
        hero: ['hero', 'basic'],
        story: ['story', 'love_story'],
        parents: ['parents', 'couple', 'groom_family', 'bride_family'],
        countdown_calendar: ['countdown_calendar', 'countdown', 'calendar'],
        events: ['events', 'wedding_event', 'maps'],
        timeline: ['timeline', 'schedule'],
        dresscode: ['dresscode', 'dress_code'],
        album: ['album', 'gallery'],
        gift: ['gift', 'wedding_gift', 'qr'],
        ending: ['ending', 'rsvp', 'thank_you'],
    };

    const findLeftPanelField = (syncKey, ownerKey) => {
        const formRoot = $('#mayhen_editor_form') || document;
        const candidates = buildFieldLookupCandidates(syncKey, ownerKey);

        for (const key of candidates) {
            const safe = escapeCssAttr(key);
            const exact = formRoot.querySelector(`[data-sync-key="${safe}"]`);
            if (exact) return exact;
        }

        if (syncKey) {
            const baseKey = syncKey.replace(/\.\d+$/, '');
            const safeBase = escapeCssAttr(baseKey);
            const suffixMatch = formRoot.querySelector(`[data-sync-key$=".${safeBase}"]`)
                || formRoot.querySelector(`[name$="[${safeBase}]"]`);
            if (suffixMatch) return suffixMatch;
        }

        return null;
    };

    const findStepForSection = (sectionId) => {
        if (!sectionId) return null;
        const norm = String(sectionId).toLowerCase().trim();
        const aliasGroup = [norm, ...(SECTION_ID_ALIASES[norm] || [])];

        for (const alias of aliasGroup) {
            const tab = document.querySelector(`[data-mayhen-step][data-section-id="${escapeCssAttr(alias)}"]`);
            if (tab) {
                const s = parseInt(tab.getAttribute('data-mayhen-step'), 10);
                if (!Number.isNaN(s)) return s;
            }
        }
        return null;
    };

    window.__MAYHEN_SYNC_LEFT_PANEL_TO_SELECTION = ({ syncKey = '', ownerKey = '', sectionId = '', isOverlay = false } = {}) => {
        // Trên mobile đang ở chế độ "Xem Thiệp", không tự bật sang tab Nhập liệu làm gián đoạn thao tác xem
        const isMobileViewport = window.matchMedia('(max-width: 1024px)').matches;
        if (isMobileViewport) return;

        if (isOverlay) {
            const decorRailBtn = $('[data-rail-tab="decor"]');
            if (decorRailBtn && !decorRailBtn.classList.contains('active')) {
                decorRailBtn.click();
            }
            return;
        }

        // 1. Đảm bảo thanh công cụ bên trái đang mở tab Nội Dung
        const contentRailBtn = $('[data-rail-tab="content"]');
        if (contentRailBtn && !contentRailBtn.classList.contains('active')) {
            contentRailBtn.click();
        }

        // 2. Tìm ô nhập liệu tương ứng với phần tử vừa chọn trên Preview
        const targetField = findLeftPanelField(syncKey, ownerKey);
        let targetStep = null;

        if (targetField) {
            const parentPanel = targetField.closest('[data-step-panel]');
            if (parentPanel) {
                const parsedStep = parseInt(parentPanel.getAttribute('data-step-panel'), 10);
                if (!Number.isNaN(parsedStep)) targetStep = parsedStep;
            }
        }

        if (!targetStep) {
            targetStep = findStepForSection(sectionId);
        }

        if (!targetStep) return;

        // 3. Chuyển tab bước bên trái (triggerScroll=false để không kéo lệch Preview đang xem)
        goToStep(targetStep, false, !targetField);

        // 4. Cuộn mượt bảng bên trái tới đúng trường tương ứng và đánh dấu nhẹ nhàng
        if (targetField) {
            const highlightBox = targetField.closest('.mayhen_client_form_group, .mayhen_editor_field_group, .mayhen_editor_upload_box, .mayhen_editor_gallery_card, .mayhen_editor_repeater_wrap') || targetField;

            requestAnimationFrame(() => {
                highlightBox.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });

                document.querySelectorAll('.mayhen_editor_field_synced_highlight').forEach((el) => {
                    el.classList.remove('mayhen_editor_field_synced_highlight');
                });
                highlightBox.classList.add('mayhen_editor_field_synced_highlight');
                clearTimeout(leftPanelHighlightTimer);
                leftPanelHighlightTimer = setTimeout(() => {
                    highlightBox.classList.remove('mayhen_editor_field_synced_highlight');
                }, 1800);
            });
        }
    };

    const updateDockNames = () => {
        if (!dockNames) return;
        const groomInp = document.querySelector('[data-sync-key="wedding.groom_name"]');
        const brideInp = document.querySelector('[data-sync-key="wedding.bride_name"]');
        const g = groomInp ? groomInp.value.trim() : 'Tràng Đức';
        const b = brideInp ? brideInp.value.trim() : 'Ngọc Phượng';
        dockNames.textContent = `${g || 'Chú Rể'} • ${b || 'Cô Dâu'}`;
    };

    // Tự động tính Âm lịch Việt Nam từ ô ngày Dương lịch
    const updateAutoLunarFromDateInput = (dateInput) => {
        if (!dateInput) return;
        const solarVal = dateInput.value;
        const lunarTargetId = dateInput.getAttribute('data-lunar-target');
        if (!lunarTargetId) return;

        const lunarInput = document.getElementById(lunarTargetId);
        const lunarTextEl = document.getElementById('text_' + lunarTargetId);

        if (!solarVal) return;
        const lunarCalculated = calcVietnameseLunar(solarVal);
        if (!lunarCalculated) return;

        if (lunarTextEl) {
            lunarTextEl.textContent = lunarCalculated;
        }
        if (lunarInput) {
            lunarInput.value = lunarCalculated;
            const lKey = lunarInput.getAttribute('data-sync-key');
            if (lKey) {
                store.dispatch({
                    type: ActionTypes.UPDATE_FIELD,
                    payload: { key: lKey, value: lunarCalculated }
                });
                sendSyncMessage(lKey, lunarCalculated);
                sendSyncMessage('wedding_lunar_date', lunarCalculated);
            }
        }
    };

    if (mainForm) {
        // Smart Scroll-on-Action: Khi người dùng focus hoặc click vào bất kỳ ô nhập liệu nào (Toàn cục, Capture Phase)
        const handleFieldInteraction = (e) => {
            const target = e.target.closest('input, textarea, select');
            if (!target) return;
            if (!mainForm.contains(target)) return;
            if (target.closest('#mayhen_v3_inspector, #mayhen_v3_decor_drawer_body')) return;
            // Bỏ qua input ẩn hoặc nút bấm
            if (target.type === 'file' || target.type === 'submit' || target.type === 'button' || target.type === 'hidden') return;
            const key = target.getAttribute('data-sync-key');
            if (key) {
                lastScrolledKey = key;
                sendScrollToTarget(key, e.type);
            }
        };

        document.addEventListener('focusin', handleFieldInteraction, true);
        document.addEventListener('click', (e) => {
            // Nếu click trực tiếp vào ô input/textarea/select
            if (e.target.matches('input:not([type="file"]):not([type="hidden"]), textarea, select')) {
                handleFieldInteraction(e);
            }
        }, true);

        const handleInputEvent = (e) => {
            const target = e.target;
            const key = target.getAttribute('data-sync-key');
            if (!key) return;

            // TUYỆT ĐỐI KHÔNG can thiệp hoặc gán đè target.value trong sự kiện input
            // để bảo vệ trọn vẹn bộ gõ tiếng Việt (Unikey/EVKey/Windows IME) không bị nuốt chữ hay nhảy con trỏ.
            const val = target.value;
            mirrorWeddingInput(mainForm, target);

            // Dispatch vào State Store
            store.dispatch({
                type: ActionTypes.UPDATE_FIELD,
                payload: { key, value: val }
            });

            // Xem trước ảnh nhỏ nếu là trường image
            if (target.id) {
                const thumb = document.getElementById('preview_thumb_' + target.id);
                if (thumb && val) {
                    if (val.startsWith('http://') || val.startsWith('https://') || val.startsWith('/') || val.startsWith('blob:') || val.startsWith('data:')) {
                        thumb.src = val;
                    } else if (templateSlug) {
                        thumb.src = `/mau-thiep/${templateSlug}/assets/${val}`;
                    }
                }
            }

            // Cập nhật tên đôi uyên ương trên mobile dock
            if (key === 'wedding.groom_name' || key === 'wedding.bride_name') {
                updateDockNames();
            }

            // Tự động tính toán ngày Âm lịch nếu là ô ngày dương lịch
            if (target && target.classList && target.classList.contains('mayhen_date_with_auto_lunar')) {
                updateAutoLunarFromDateInput(target);
            }

            // Smart Scroll-on-Action: Khi người dùng đang nhập họ tên hoặc dữ liệu, tự động cuộn
            lastScrolledKey = key;
            if (e.type === 'change' || (target && target.type === 'date')) {
                sendScrollToTarget(key, 'change');
            } else {
                clearTimeout(scrollDebounceTimer);
                scrollDebounceTimer = setTimeout(() => {
                    sendScrollToTarget(key, 'type');
                }, 180);
            }

            // Đồng bộ sang Iframe
            sendSyncMessage(key, val);
        };

        // Chuẩn hóa và làm sạch họ tên chỉ khi người dùng đã gõ xong và rời khỏi ô nhập liệu (blur)
        // Không can thiệp lúc đang gõ để tránh xung đột với bộ gõ tiếng Việt Unikey/EVKey
        const handleBlurSanitize = (e) => {
            const target = e.target;
            if (!target || !target.classList) return;

            if (target.classList.contains('mayhen_validate_human_name')) {
                let cleaned = target.value.replace(/[^\p{L}\s]/gu, ''); // Chỉ giữ chữ cái tiếng Việt/Latin và khoảng trắng
                cleaned = cleaned.replace(/\s{2,}/g, ' ').trim(); // Khử khoảng trắng kép và khoảng trắng thừa đầu cuối
                if (cleaned.length > 30) {
                    cleaned = cleaned.slice(0, 30);
                }
                const words = cleaned.split(/\s+/).filter(Boolean);
                if (words.length > 4) {
                    cleaned = words.slice(0, 4).join(' ');
                }
                if (target.value !== cleaned) {
                    target.value = cleaned;
                    const key = target.getAttribute('data-sync-key');
                    if (key) {
                        store.dispatch({
                            type: ActionTypes.UPDATE_FIELD,
                            payload: { key, value: cleaned }
                        });
                        sendSyncMessage(key, cleaned);
                        if (key === 'wedding.groom_name' || key === 'wedding.bride_name') {
                            updateDockNames();
                        }
                    }
                }
            }
        };

        on(mainForm, 'input', handleInputEvent);
        on(mainForm, 'change', handleInputEvent);
        mainForm.addEventListener('blur', handleBlurSanitize, true);

        // Smart Scroll-on-Action: Khi click vào nút chọn/tải ảnh cưới bất kỳ hoặc click vào thumbnail xem trước ảnh
        document.addEventListener('click', (e) => {
            const uploadTrigger = e.target.closest('label[for^="upload_"], .mayhen_editor_upload_btn, .mayhen_editor_file_uploader_wrapper, [data-upload-trigger]');
            if (uploadTrigger) {
                const forAttr = uploadTrigger.getAttribute('for');
                let targetInput = null;
                if (forAttr) {
                    const fileInp = document.getElementById(forAttr);
                    if (fileInp) {
                        const targetInputId = fileInp.getAttribute('data-target-input');
                        if (targetInputId) targetInput = document.getElementById(targetInputId);
                    }
                }
                if (!targetInput) {
                    const fieldBox = uploadTrigger.closest('.mayhen_editor_field_group, .mayhen_editor_field, .mayhen_editor_photo_slot, .mayhen_editor_gallery_item_box');
                    const uploaderInBox = fieldBox?.querySelector('.mayhen_editor_file_uploader');
                    if (uploaderInBox) {
                        const targetInputId = uploaderInBox.getAttribute('data-target-input');
                        if (targetInputId) targetInput = document.getElementById(targetInputId);
                    }
                }
                if (targetInput) {
                    const key = targetInput.getAttribute('data-sync-key') || targetInput.getAttribute('name') || targetInput.id;
                    if (key) {
                        lastScrolledKey = key;
                        sendScrollToTarget(key, 'upload');
                    }
                }
            }

            // Click trực tiếp vào ảnh preview thumbnail bên cột nhập liệu
            const thumbEl = e.target.closest('.mayhen_editor_image_field_preview, [id^="preview_thumb_"]');
            if (thumbEl && thumbEl.id && thumbEl.id.startsWith('preview_thumb_')) {
                const targetId = thumbEl.id.replace('preview_thumb_', '');
                const targetInput = document.getElementById(targetId);
                if (targetInput) {
                    const key = targetInput.getAttribute('data-sync-key') || targetInput.getAttribute('name') || targetInput.id;
                    if (key) {
                        lastScrolledKey = key;
                        sendScrollToTarget(key, 'thumb_click');
                    }
                }
            }
        });
    }

    const initialScrollDoneForIframe = new WeakSet();

    // Khi Iframe hoàn tất tải, gửi toàn bộ giá trị form, bảng màu và thứ tự bố cục sang iframe
    const syncAllFieldsToIframe = (iframeEl, authoritative = false) => {
        if (!iframeEl || !iframeEl.contentWindow) return;
        const inputs = $$('[data-sync-key]');
        inputs.forEach(inp => {
            const key = inp.getAttribute('data-sync-key');
            const val = inp.value;
            // Giữ nội dung mẫu mặc định, trừ trường rỗng đã được khôi phục có chủ đích từ bản nháp.
            if (key && val !== undefined && val !== null && (String(val).trim() !== '' || restoredFieldKeys.has(key))) {
                // Bảo vệ trường ảnh: CHỈ gửi sang iframe khi là ảnh do người dùng tải lên (data:image/... hoặc link upload cá nhân)
                // Các ảnh tĩnh mẫu thì iframe đã tự render sẵn ảnh mẫu đặc trưng của chính nó, không gửi đè tránh vỡ ảnh
                if (isImageKey(key) && typeof val === 'string') {
                    const isUserUpload = val.startsWith('data:image') || val.includes('/storage/') || val.includes('/uploads/');
                    if (!isUserUpload && !authoritative) {
                        return;
                    }
                }
                sendSyncMessage(key, val);
            }
        });

        const state = store.getState();
        const customConfig = state.custom_config || {};

        // Đồng bộ Bảng màu (Theme Palette)
        if ((customConfig.theme && customConfig.theme.palette_id) || authoritative) {
            dispatchToIframes(
                null,
                [],
                {
                    type: 'MAYHEN_CHANGE_THEME',
                    palette_id: customConfig.theme?.palette_id || '',
                    palette: customConfig.theme || {},
                }
            );
        }

        // Đồng bộ Con dấu sáp (Wax Seal)
        if (customConfig.wax_seal) {
            dispatchToIframes(
                null,
                [],
                {
                    type: 'MAYHEN_UPDATE_WAX_SEAL',
                    wax_seal: customConfig.wax_seal,
                }
            );
        }

        // Đồng bộ Thứ tự Bố cục (Section Order & Hidden)
        if (customConfig.sections_order || customConfig.sections_hidden) {
            dispatchToIframes(
                null,
                [],
                {
                    type: 'MAYHEN_REORDER_SECTIONS',
                    order: customConfig.sections_order || [],
                    sections_hidden: customConfig.sections_hidden || [],
                }
            );
        }

        // Chỉ cuộn đến section ở lần đồng bộ đầu tiên khi người dùng chưa tự cuộn màn xem trước và đang ở Bước > 1
        if (!authoritative && !initialScrollDoneForIframe.has(iframeEl)) {
            initialScrollDoneForIframe.add(iframeEl);
            const currentIframeScrollY = Number(iframeEl.contentWindow?.scrollY || 0);
            if (currentStep > 1 && currentIframeScrollY < 12) {
                const initialTab = document.querySelector(`[data-mayhen-step="${currentStep}"]`);
                const initialSectionId = initialTab ? initialTab.getAttribute('data-section-id') : null;
                if (initialSectionId) {
                    sendScrollToSection(initialSectionId, currentStep);
                }
            }
        }
    };

    const previewPoster = document.getElementById('mayhen_editor_preview_poster');
    const markPreviewReady = () => {
        if (previewPoster && !previewPoster.classList.contains('is-ready')) {
            previewPoster.classList.add('is-ready');
        }
    };

    // Bắt tay 2 chiều: Khi Template Iframe gửi tín hiệu MAYHEN_BRIDGE_READY cùng Origin, lập tức đồng bộ toàn bộ dữ liệu
    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        if (!event.data || typeof event.data !== 'object') return;
        if (event.data.type === 'MAYHEN_BRIDGE_READY') {
            markPreviewReady();
            if (previewIframe && event.source === previewIframe.contentWindow) {
                syncAllFieldsToIframe(previewIframe);
            } else if (mobileIframe && event.source === mobileIframe.contentWindow) {
                syncAllFieldsToIframe(mobileIframe);
            } else {
                syncAllFieldsToIframe(previewIframe);
                syncAllFieldsToIframe(mobileIframe);
            }
        }
    });

    if (previewIframe) {
        previewIframe.addEventListener('load', () => {
            markPreviewReady();
            syncAllFieldsToIframe(previewIframe);
        });
        // Nếu iframe đã hoàn tất tải trước khi JS khởi chạy
        try {
            if (previewIframe.contentDocument && previewIframe.contentDocument.readyState === 'complete') {
                markPreviewReady();
                syncAllFieldsToIframe(previewIframe);
            }
        } catch (e) {}
        window.setTimeout(markPreviewReady, 2200);
    }

    if (mobileIframe) {
        mobileIframe.addEventListener('load', () => {
            syncAllFieldsToIframe(mobileIframe);
        });
        try {
            if (mobileIframe.contentDocument && mobileIframe.contentDocument.readyState === 'complete') {
                syncAllFieldsToIframe(mobileIframe);
            }
        } catch (e) {}
    }

    // ----------------------------------------------------
    // 3. Asset Image Uploader (Upload trực tiếp vào assets của template)
    // ----------------------------------------------------
    const fileUploaders = $$('.mayhen_editor_file_uploader');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                      document.querySelector('input[name="_token"]')?.value || '';

    // ----------------------------------------------------
    // 3. Quản lý Ảnh: Tự động chuyển đổi 100% data:image, Kiểm tra tỷ lệ 3/4 & Cropper Canvas
    // Không lưu file vào server, không tải file vật lý, tốc độ siêu nhanh
    // ----------------------------------------------------
    let activeCropperTarget = null; // { input, thumb, status, file, img, scale, rotate, offsetX, offsetY }

    /**
     * Tự động nén và chuyển đổi file ảnh thành chuỗi data:image/webp;base64 tối ưu theo 5 mốc dung lượng
     */
    const compressImageToDataUrl = (file, maxWidth = 1200, maxHeight = 1600) => {
        return compressImageFileToWebpDataUrl(file, { maxWidth, maxHeight });
    };

    const cropperModal = $('#mayhen_cropper_modal');
    const cropperCanvas = $('#mayhen_cropper_canvas');
    const cropperStage = $('#mayhen_cropper_stage');
    const cropperOverlay = $('#mayhen_cropper_overlay');
    const cropperCloseBtn = $('#mayhen_cropper_close_btn');
    const cropperCancelBtn = $('#mayhen_cropper_btn_cancel');
    const cropperConfirmBtn = $('#mayhen_cropper_btn_confirm');
    const cropperZoomIn = $('#mayhen_cropper_zoom_in');
    const cropperZoomOut = $('#mayhen_cropper_zoom_out');
    const cropperRotateLeft = $('#mayhen_cropper_rotate_left');
    const cropperRotateRight = $('#mayhen_cropper_rotate_right');
    const cropperReset = $('#mayhen_cropper_reset');

    let cropperCtx = cropperCanvas ? cropperCanvas.getContext('2d') : null;
    let isDraggingStage = false;
    let startDragX = 0;
    let startDragY = 0;

    const getCropperDimensions = () => {
        const stageW = (cropperStage && cropperStage.clientWidth) ? cropperStage.clientWidth : 580;
        const stageH = (cropperStage && cropperStage.clientHeight) ? cropperStage.clientHeight : 380;
        const ratio = Math.max(0.35, Math.min(2.6, Number(activeCropperTarget?.aspectRatio) || 0.75));
        const maxBoxW = Math.min(stageW - 44, 460);
        const maxBoxH = Math.min(stageH - 40, 310);

        let cropBoxW = Math.round(maxBoxH * ratio);
        let cropBoxH = maxBoxH;
        if (cropBoxW > maxBoxW) {
            cropBoxW = maxBoxW;
            cropBoxH = Math.round(cropBoxW / ratio);
        }
        const cropBoxX = Math.round((stageW - cropBoxW) / 2);
        const cropBoxY = Math.round((stageH - cropBoxH) / 2);

        return { stageW, stageH, cropBoxW, cropBoxH, cropBoxX, cropBoxY, ratio };
    };

    const aspectBar = document.getElementById('mayhen_cropper_aspect_bar');
    if (aspectBar) {
        aspectBar.addEventListener('click', (e) => {
            const pill = e.target.closest('[data-crop-aspect]');
            if (!pill || !activeCropperTarget) return;
            const raw = pill.getAttribute('data-crop-aspect');
            activeCropperTarget.aspectRatio = raw === 'slot'
                ? (activeCropperTarget.slotAspectRatio || 0.75)
                : (Number(raw) || 0.75);
            aspectBar.querySelectorAll('[data-crop-aspect]').forEach((p) => p.classList.toggle('is-active', p === pill));
            renderCropper();
        });
    }

    const renderCropper = () => {
        if (!activeCropperTarget || !activeCropperTarget.img || !cropperCtx || !cropperCanvas) return;
        const img = activeCropperTarget.img;
        const { stageW, stageH, cropBoxW, cropBoxH, cropBoxX, cropBoxY } = getCropperDimensions();

        if (cropperCanvas.width !== stageW || cropperCanvas.height !== stageH) {
            cropperCanvas.width = stageW;
            cropperCanvas.height = stageH;
        }

        cropperCtx.clearRect(0, 0, stageW, stageH);
        cropperCtx.save();
        cropperCtx.translate(stageW / 2 + activeCropperTarget.offsetX, stageH / 2 + activeCropperTarget.offsetY);
        cropperCtx.rotate((activeCropperTarget.rotate * Math.PI) / 180);
        cropperCtx.scale(activeCropperTarget.scale, activeCropperTarget.scale);

        cropperCtx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
        cropperCtx.restore();

        // Kích thước khung 3:4 ở chính giữa
        if (cropperOverlay) {
            cropperOverlay.style.width = cropBoxW + 'px';
            cropperOverlay.style.height = cropBoxH + 'px';
            cropperOverlay.style.left = cropBoxX + 'px';
            cropperOverlay.style.top = cropBoxY + 'px';
        }
    };

    const openCropperModal = (imageSource, targetObj) => {
        const img = new Image();
        img.onload = () => {
            if (!store.isCurrentMedia(targetObj.mediaKey, targetObj.mediaToken)) return;
            activeCropperTarget = {
                ...targetObj,
                img: img,
                scale: 1,
                rotate: 0,
                offsetX: 0,
                offsetY: 0,
                confirmed: false,
            };

            if (cropperModal) {
                cropperModal.classList.add('mayhen_editor_modal_open');
                document.body.style.overflow = 'hidden';
            }

            requestAnimationFrame(() => {
                const { cropBoxW, cropBoxH } = getCropperDimensions();
                const minScaleW = cropBoxW / img.naturalWidth;
                const minScaleH = cropBoxH / img.naturalHeight;
                activeCropperTarget.scale = Math.max(minScaleW, minScaleH, 0.35);
                renderCropper();
            });
        };
        img.onerror = () => {
            store.finishMedia(targetObj.mediaKey, targetObj.mediaToken);
            URL.revokeObjectURL(imageSource);
        };
        img.src = imageSource;
    };

    const closeCropperModal = () => {
        if (cropperModal) cropperModal.classList.remove('mayhen_editor_modal_open');
        document.body.style.overflow = '';

        // Nếu người dùng đóng mà chưa xác nhận cắt ảnh, không cho phép lưu ảnh chưa chuẩn khung
        if (activeCropperTarget && !activeCropperTarget.confirmed) {
            if (activeCropperTarget.uploader) {
                activeCropperTarget.uploader.value = '';
            }
            if (activeCropperTarget.status) {
                activeCropperTarget.status.textContent = 'Đã hủy chọn ảnh';
                activeCropperTarget.status.style.color = 'var(--mayhen-color-text-muted)';
            }
            if (typeof activeCropperTarget.onCancelCrop === 'function') {
                activeCropperTarget.onCancelCrop();
            }
        }
        if (activeCropperTarget) {
            store.finishMedia(activeCropperTarget.mediaKey, activeCropperTarget.mediaToken);
            if (activeCropperTarget.objectUrl) {
                URL.revokeObjectURL(activeCropperTarget.objectUrl);
            }
        }
        activeCropperTarget = null;
    };

    if (cropperCloseBtn) on(cropperCloseBtn, 'click', closeCropperModal);
    if (cropperCancelBtn) on(cropperCancelBtn, 'click', closeCropperModal);

    if (cropperZoomIn) on(cropperZoomIn, 'click', () => {
        if (!activeCropperTarget) return;
        activeCropperTarget.scale = Math.min(4, activeCropperTarget.scale * 1.15);
        renderCropper();
    });

    if (cropperZoomOut) on(cropperZoomOut, 'click', () => {
        if (!activeCropperTarget) return;
        activeCropperTarget.scale = Math.max(0.1, activeCropperTarget.scale / 1.15);
        renderCropper();
    });

    if (cropperRotateLeft) on(cropperRotateLeft, 'click', () => {
        if (!activeCropperTarget) return;
        activeCropperTarget.rotate = (activeCropperTarget.rotate - 90) % 360;
        renderCropper();
    });

    if (cropperRotateRight) on(cropperRotateRight, 'click', () => {
        if (!activeCropperTarget) return;
        activeCropperTarget.rotate = (activeCropperTarget.rotate + 90) % 360;
        renderCropper();
    });

    if (cropperReset) on(cropperReset, 'click', () => {
        if (!activeCropperTarget || !activeCropperTarget.img) return;
        const { cropBoxW, cropBoxH } = getCropperDimensions();
        activeCropperTarget.scale = Math.max(cropBoxW / activeCropperTarget.img.naturalWidth, cropBoxH / activeCropperTarget.img.naturalHeight, 0.35);
        activeCropperTarget.rotate = 0;
        activeCropperTarget.offsetX = 0;
        activeCropperTarget.offsetY = 0;
        renderCropper();
    });

    // Kéo di chuyển ảnh trong khung cắt (hỗ trợ cả chuột và cảm ứng điện thoại, lăn chuột zoom)
    if (cropperStage) {
        const handleDragStart = (x, y) => {
            isDraggingStage = true;
            startDragX = x;
            startDragY = y;
        };

        const handleDragMove = (x, y) => {
            if (!isDraggingStage || !activeCropperTarget) return;
            const dx = x - startDragX;
            const dy = y - startDragY;
            startDragX = x;
            startDragY = y;

            activeCropperTarget.offsetX += dx;
            activeCropperTarget.offsetY += dy;
            renderCropper();
        };

        const handleDragEnd = () => {
            isDraggingStage = false;
        };

        // Chuột
        on(cropperStage, 'mousedown', (e) => handleDragStart(e.clientX, e.clientY));
        window.addEventListener('mousemove', (e) => handleDragMove(e.clientX, e.clientY));
        window.addEventListener('mouseup', handleDragEnd);

        // Cảm ứng điện thoại
        cropperStage.addEventListener('touchstart', (e) => {
            if (e.touches && e.touches.length === 1) {
                handleDragStart(e.touches[0].clientX, e.touches[0].clientY);
            }
        }, { passive: true });

        window.addEventListener('touchmove', (e) => {
            if (e.touches && e.touches.length === 1) {
                handleDragMove(e.touches[0].clientX, e.touches[0].clientY);
            }
        }, { passive: true });

        window.addEventListener('touchend', handleDragEnd);

        // Lăn chuột để phóng to / thu nhỏ
        cropperStage.addEventListener('wheel', (e) => {
            e.preventDefault();
            if (!activeCropperTarget) return;
            const delta = e.deltaY < 0 ? 1.08 : 0.92;
            activeCropperTarget.scale = Math.max(0.1, Math.min(4, activeCropperTarget.scale * delta));
            renderCropper();
        }, { passive: false });
    }

    // Xác nhận cắt ảnh theo đúng tỷ lệ khung đang chọn (hỗ trợ cả V3 Blob Upload và Form DataURL)
    if (cropperConfirmBtn) {
        on(cropperConfirmBtn, 'click', () => {
            if (!activeCropperTarget || !activeCropperTarget.img) return;
            if (activeCropperTarget.mediaKey && !store.isCurrentMedia(activeCropperTarget.mediaKey, activeCropperTarget.mediaToken)) return;
            try {

                const { cropBoxW, ratio } = getCropperDimensions();

                // Xuất ra canvas chất lượng cao theo đúng tỷ lệ khung đã chọn
                const outW = ratio >= 1 ? 1200 : 900;
                const outH = Math.max(200, Math.round(outW / ratio));
                const outCanvas = document.createElement('canvas');
                outCanvas.width = outW;
                outCanvas.height = outH;
                const outCtx = outCanvas.getContext('2d');
                outCtx.fillStyle = '#FFFFFF';
                outCtx.fillRect(0, 0, outW, outH);

                const scaleFactor = outW / cropBoxW;

                outCtx.save();
                outCtx.translate(outW / 2 + activeCropperTarget.offsetX * scaleFactor, outH / 2 + activeCropperTarget.offsetY * scaleFactor);
                outCtx.rotate((activeCropperTarget.rotate * Math.PI) / 180);
                outCtx.scale(activeCropperTarget.scale * scaleFactor, activeCropperTarget.scale * scaleFactor);
                outCtx.drawImage(activeCropperTarget.img, -activeCropperTarget.img.naturalWidth / 2, -activeCropperTarget.img.naturalHeight / 2);
                outCtx.restore();

                const sourceBytes = activeCropperTarget.file?.size || Math.round(outW * outH * 0.75);
                const webpQuality = resolveWebpQualityByBytes(sourceBytes);
                const dataUrl = canvasToWebpDataUrl(outCanvas, sourceBytes);
                const targetInput = activeCropperTarget.input;
                const targetThumb = activeCropperTarget.thumb;
                const statusEl = activeCropperTarget.status;
                const resolvedSyncKey = activeCropperTarget.syncKey || targetInput?.getAttribute('data-sync-key') || '';
                const onCroppedCb = activeCropperTarget.onCroppedBlob;

                // Luôn đồng bộ về input cột trái, thumbnail cột trái, EditorStore & Iframe (nếu có)
                if (targetThumb) targetThumb.src = dataUrl;
                if (targetInput) {
                    targetInput.value = dataUrl;
                    mirrorWeddingInput(mainForm, targetInput);
                }
                if (resolvedSyncKey) {
                    const formKey = resolveFormKeyForSyncTarget(resolvedSyncKey);
                    store.dispatch({ type: ActionTypes.UPDATE_FIELD, payload: { key: formKey, value: dataUrl } });
                    sendSyncMessage(resolvedSyncKey, dataUrl);
                    sendScrollToTarget(resolvedSyncKey, 'uploaded');
                }
                if (statusEl) {
                    statusEl.textContent = '✓ Tải ảnh thành công';
                    statusEl.style.color = '#10B981';
                }

                activeCropperTarget.confirmed = true;
                closeCropperModal();

                if (typeof onCroppedCb === 'function') {
                    outCanvas.toBlob((blob) => {
                        onCroppedCb(blob, dataUrl);
                    }, 'image/webp', webpQuality);
                }
            } catch (error) {
                console.error('Không thể cắt ảnh:', error);
                closeCropperModal();
            }
        });
    }

    /**
     * Xác định xem trường ảnh có phải ảnh chính bắt buộc cắt đúng tỷ lệ khung hay không.
     */
    const isMainPhotoSyncKey = (key = '') => {
        const clean = String(key || '').toLowerCase();
        return (
            clean.includes('cover_photo') ||
            clean.includes('hero_photo') ||
            clean.includes('groom_photo') ||
            clean.includes('bride_photo') ||
            clean.includes('avatar')
        );
    };

    /**
     * Luồng chọn, kiểm tra tỷ lệ, cắt khung & nén WebP (data:image/webp) ĐỒNG BỘ 100%
     * cho cả Cột Trái, Cột Phải (Inspector V3) và Thanh Nổi trên Điện Thoại.
     */
    const processWeddingImageSelection = (file, {
        syncKey = '',
        input = null,
        thumb = null,
        status = null,
        uploader = null,
        aspectRatio = 0.75,
        isMainPhoto = null,
        forceCrop = false,
        onSuccess = null,
        onCancel = null,
        onError = null,
    } = {}) => {
        if (!file) return;

        const formKey = syncKey ? resolveFormKeyForSyncTarget(syncKey) : '';
        const targetInput = input || (formKey ? document.querySelector(`[data-sync-key="${escapeCssAttr(formKey)}"]`) : null);
        const resolvedSyncKey = syncKey || targetInput?.getAttribute('data-sync-key') || '';
        const targetUploader = uploader || (targetInput?.id ? document.querySelector(`.mayhen_editor_file_uploader[data-target-input="${escapeCssAttr(targetInput.id)}"]`) : null);
        const targetThumb = thumb || (targetInput?.id ? document.getElementById(`preview_thumb_${targetInput.id}`) : null);
        const statusEl = status || (targetInput?.id ? document.getElementById(`status_${targetInput.id}`) : null);
        const expectedAspect = Math.max(0.35, Math.min(2.6, Number(aspectRatio) || 0.75));
        const strictMainPhoto = isMainPhoto !== null
            ? Boolean(isMainPhoto)
            : (targetUploader?.getAttribute('data-is-main-photo') === '1' || isMainPhotoSyncKey(resolvedSyncKey || formKey));

        const mediaKey = targetInput?.id || `v3_img_${resolvedSyncKey || Date.now()}`;
        const mediaToken = store.beginMedia(mediaKey);
        const isCurrent = () => store.isCurrentMedia(mediaKey, mediaToken);
        const finish = () => {
            store.finishMedia(mediaKey, mediaToken);
            URL.revokeObjectURL(objectUrl);
        };

        if (resolvedSyncKey) {
            sendScrollToTarget(resolvedSyncKey, 'upload');
        }

        if (statusEl) {
            statusEl.textContent = 'Đang xử lý ảnh...';
            statusEl.style.color = 'var(--mayhen-color-text-muted)';
        }

        const objectUrl = URL.createObjectURL(file);
        const tempImg = new Image();

        tempImg.onload = async () => {
            if (!isCurrent()) {
                finish();
                return;
            }

            const ratio = tempImg.naturalWidth / Math.max(1, tempImg.naturalHeight);
            const isAspectMatched = Math.abs(ratio - expectedAspect) <= 0.02;

            if (forceCrop || (strictMainPhoto && !isAspectMatched)) {
                if (statusEl) {
                    statusEl.textContent = 'Đang mở căn chỉnh...';
                    statusEl.style.color = '#9C7A4A';
                }
                if (aspectBar) {
                    aspectBar.querySelectorAll('[data-crop-aspect]').forEach((p, idx) => p.classList.toggle('is-active', idx === 0));
                }
                openCropperModal(objectUrl, {
                    input: targetInput,
                    thumb: targetThumb,
                    status: statusEl,
                    file: file,
                    uploader: targetUploader,
                    syncKey: resolvedSyncKey,
                    aspectRatio: expectedAspect,
                    slotAspectRatio: expectedAspect,
                    mediaKey,
                    mediaToken,
                    objectUrl,
                    onCroppedBlob: (blob, dataUrl) => {
                        if (typeof onSuccess === 'function') onSuccess(dataUrl, blob);
                    },
                    onCancelCrop: onCancel,
                });
                return;
            }

            try {
                if (statusEl) statusEl.textContent = 'Đang tối ưu ảnh WebP...';
                const dataUrl = await compressImageToDataUrl(file);
                if (!isCurrent()) return;

                if (targetThumb) targetThumb.src = dataUrl;
                if (targetInput) {
                    targetInput.value = dataUrl;
                    mirrorWeddingInput(mainForm, targetInput);
                }
                if (resolvedSyncKey) {
                    const keyForStore = resolveFormKeyForSyncTarget(resolvedSyncKey);
                    store.dispatch({ type: ActionTypes.UPDATE_FIELD, payload: { key: keyForStore, value: dataUrl } });
                    sendSyncMessage(resolvedSyncKey, dataUrl);
                    sendScrollToTarget(resolvedSyncKey, 'uploaded');
                }
                if (statusEl) {
                    statusEl.textContent = '✓ Tải ảnh thành công';
                    statusEl.style.color = '#10B981';
                }
                if (typeof onSuccess === 'function') onSuccess(dataUrl, null);
            } catch (err) {
                if (!isCurrent()) return;
                console.error('Lỗi chuyển ảnh sang data:image/webp:', err);
                if (statusEl) {
                    statusEl.textContent = 'Không thể tải ảnh này';
                    statusEl.style.color = '#EF4444';
                }
                if (typeof onError === 'function') onError(err);
            } finally {
                finish();
            }
        };

        tempImg.onerror = () => {
            finish();
            if (!isCurrent()) return;
            if (statusEl) {
                statusEl.textContent = 'Không thể đọc tệp ảnh';
                statusEl.style.color = '#EF4444';
            }
            if (typeof onError === 'function') onError(new Error('Không thể đọc tệp ảnh'));
        };

        tempImg.src = objectUrl;
    };

    // Sự kiện khi người dùng chọn file ảnh từ máy (cột trái dùng chung luồng với cột phải)
    fileUploaders.forEach(uploader => {
        on(uploader, 'change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;

            const targetInputId = uploader.getAttribute('data-target-input');
            const targetThumbId = uploader.getAttribute('data-target-thumb');
            const targetInput = document.getElementById(targetInputId);
            const targetThumb = document.getElementById(targetThumbId);
            const statusEl = document.getElementById('status_' + targetInputId);

            processWeddingImageSelection(file, {
                syncKey: targetInput?.getAttribute('data-sync-key') || '',
                input: targetInput,
                thumb: targetThumb,
                status: statusEl,
                uploader: uploader,
                isMainPhoto: uploader.getAttribute('data-is-main-photo') === '1',
                aspectRatio: 0.75,
            });
        });
    });

    // ----------------------------------------------------
    // 3.1 Tự động tạo mã VietQR Ngân Hàng An Toàn Tuyệt Đối
    // ----------------------------------------------------
    const qrRequestTokens = { groom_qr: 0, bride_qr: 0 };
    const qrUpdateTimers = new Map();
    const nameNormalizeTimers = new Map();

    /**
     * Chuyển mã nguồn SVG từ API VietQR thành Data URL an toàn trên mọi trình duyệt.
     * Khắc phục triệt để lỗi createImageBitmap không hỗ trợ SVG blob.
     */
    const renderSvgToDataUrl = (svgText) => {
        return new Promise((resolve) => {
            let fallbackDataUrl = '';
            try {
                fallbackDataUrl = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgText)));
            } catch (e) {
                fallbackDataUrl = 'data:image/svg+xml;utf8,' + encodeURIComponent(svgText);
            }

            const svgBlob = new Blob([svgText], { type: 'image/svg+xml;charset=utf-8' });
            const blobUrl = URL.createObjectURL(svgBlob);
            const img = new Image();

            img.onload = () => {
                try {
                    const canvas = document.createElement('canvas');
                    canvas.width = img.naturalWidth || 600;
                    canvas.height = img.naturalHeight || 600;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    const pngData = canvas.toDataURL('image/png');
                    URL.revokeObjectURL(blobUrl);
                    resolve(pngData);
                } catch (err) {
                    URL.revokeObjectURL(blobUrl);
                    resolve(fallbackDataUrl);
                }
            };

            img.onerror = () => {
                URL.revokeObjectURL(blobUrl);
                resolve(fallbackDataUrl);
            };

            img.src = blobUrl;
        });
    };

    const updateVietQr = async (side) => {
        const bankSelect = $(`.mayhen_vietqr_bank_select[data-qr-side="${side}"]`);
        const accInput = $(`.mayhen_vietqr_acc_input[data-qr-side="${side}"]`);
        const nameInput = $(`.mayhen_vietqr_name_input[data-qr-side="${side}"]`);

        if (!bankSelect || !accInput) return;

        const bankCode = bankSelect.value.trim();
        const accountNo = accInput.value.trim();
        const rawName = nameInput ? nameInput.value.trim() : '';
        const accountName = normalizeVietnameseName(rawName);

        const targetInputId = bankSelect.getAttribute('data-target-input');
        const targetInput = document.getElementById(targetInputId);
        const targetThumb = document.getElementById('preview_thumb_' + targetInputId);
        const statusEl = document.getElementById('status_' + targetInputId);
        const requestToken = ++qrRequestTokens[side];

        if (!bankCode || !accountNo) {
            if (statusEl) {
                statusEl.textContent = 'Vui lòng chọn ngân hàng và số tài khoản';
                statusEl.style.color = '#F59E0B';
            }
            return;
        }

        if (statusEl) {
            statusEl.textContent = 'Đang tạo mã VietQR...';
            statusEl.style.color = '#3B82F6';
        }

        let qrUrl = `https://img.vietqr.io/image/${bankCode}-${accountNo}-compact2.svg`;
        if (accountName) {
            qrUrl += `?accountName=${encodeURIComponent(accountName)}`;
        }

        try {
            const response = await fetch(qrUrl, { mode: 'cors' });
            if (!response.ok) throw new Error('Không thể tải mã VietQR');
            if (requestToken !== qrRequestTokens[side]) return;

            const svgText = await response.text();
            if (!svgText || !svgText.includes('<svg')) {
                throw new Error('Định dạng ảnh VietQR không hợp lệ');
            }

            const localQrData = await renderSvgToDataUrl(svgText);
            if (requestToken !== qrRequestTokens[side]) return;

            if (statusEl) {
                statusEl.textContent = '✓ Đã tạo mã VietQR thành công';
                statusEl.style.color = '#10B981';
            }

            if (targetThumb) targetThumb.src = localQrData;
            if (targetInput) {
                targetInput.value = localQrData;
                const syncKey = targetInput.getAttribute('data-sync-key');
                if (syncKey) {
                    store.dispatch({
                        type: ActionTypes.UPDATE_FIELD,
                        payload: { key: syncKey, value: localQrData }
                    });
                    sendSyncMessage(syncKey, localQrData);
                    sendScrollToTarget(syncKey, 'bank');
                }
            }
        } catch (error) {
            if (requestToken !== qrRequestTokens[side]) return;
            console.error('Không thể tạo ảnh QR cục bộ:', error);
            if (statusEl) {
                statusEl.textContent = 'Không tạo được QR. Kiểm tra ngân hàng và số tài khoản.';
                statusEl.style.color = '#EF4444';
            }
        }
    };

    const syncVietQrHiddenField = (el) => {
        const targetBankId = el.getAttribute('data-target-bank');
        const targetAccId = el.getAttribute('data-target-acc');
        const targetNameId = el.getAttribute('data-target-name');

        if (targetBankId && el.tagName === 'SELECT') {
            const targetEl = document.getElementById(targetBankId);
            if (targetEl) {
                const selVal = el.selectedIndex > 0 ? (el.options[el.selectedIndex].text.split(' - ')[0] || el.value) : '';
                targetEl.value = selVal;
                const syncKey = targetEl.getAttribute('data-sync-key');
                if (syncKey) {
                    store.dispatch({ type: ActionTypes.UPDATE_FIELD, payload: { key: syncKey, value: selVal } });
                    sendSyncMessage(syncKey, selVal);
                }
            }
        } else if (targetAccId) {
            const targetEl = document.getElementById(targetAccId);
            if (targetEl) {
                targetEl.value = el.value.trim();
                const syncKey = targetEl.getAttribute('data-sync-key');
                if (syncKey) {
                    store.dispatch({ type: ActionTypes.UPDATE_FIELD, payload: { key: syncKey, value: el.value.trim() } });
                    sendSyncMessage(syncKey, el.value.trim());
                }
            }
        } else if (targetNameId) {
            const targetEl = document.getElementById(targetNameId);
            if (targetEl) {
                const valNorm = normalizeVietnameseName(el.value);
                targetEl.value = valNorm;
                const syncKey = targetEl.getAttribute('data-sync-key');
                if (syncKey) {
                    store.dispatch({ type: ActionTypes.UPDATE_FIELD, payload: { key: syncKey, value: valNorm } });
                    sendSyncMessage(syncKey, valNorm);
                }
            }
        }
    };

    // Lắng nghe sự kiện cho Ngân hàng và Số tài khoản
    $$('.mayhen_vietqr_bank_select, .mayhen_vietqr_acc_input').forEach(el => {
        const updateQrAfterPause = () => {
            syncVietQrHiddenField(el);
            const side = el.getAttribute('data-qr-side');
            if (!side) return;
            window.clearTimeout(qrUpdateTimers.get(side));
            qrUpdateTimers.set(side, window.setTimeout(() => updateVietQr(side), 500));
        };
        if (el.tagName === 'SELECT') {
            on(el, 'change', updateQrAfterPause);
        } else {
            on(el, 'input', updateQrAfterPause);
            on(el, 'change', updateQrAfterPause);
        }
    });

    // Lắng nghe sự kiện cho Tên chủ tài khoản: chuẩn hóa tự động sau 5s nếu chưa không dấu viết hoa
    $$('.mayhen_vietqr_name_input').forEach(nameInput => {
        const side = nameInput.getAttribute('data-qr-side');

        const applyNameNormalization = (forceUpdateQr = true) => {
            const curVal = nameInput.value;
            if (!curVal) return;
            const normalized = normalizeVietnameseName(curVal);
            // Nếu chưa viết hoa không dấu thì mới tự động chuyển đổi
            if (curVal !== normalized) {
                nameInput.value = normalized;
                syncVietQrHiddenField(nameInput);
                if (forceUpdateQr && side) {
                    window.clearTimeout(qrUpdateTimers.get(side));
                    updateVietQr(side);
                }
            }
        };

        on(nameInput, 'input', () => {
            syncVietQrHiddenField(nameInput);
            if (!side) return;

            if (nameNormalizeTimers.has(side)) {
                window.clearTimeout(nameNormalizeTimers.get(side));
            }

            const curVal = nameInput.value;
            const normalized = normalizeVietnameseName(curVal);

            // Nếu đã không dấu và viết hoa rồi thì thôi, tạo VietQR sau 500ms
            if (curVal === normalized) {
                window.clearTimeout(qrUpdateTimers.get(side));
                qrUpdateTimers.set(side, window.setTimeout(() => updateVietQr(side), 500));
            } else {
                // Nếu chưa chuẩn hóa: tự chuẩn hóa khi nhập xong sau đúng 5s
                const timer = window.setTimeout(() => {
                    applyNameNormalization(true);
                }, 5000);
                nameNormalizeTimers.set(side, timer);
            }
        });

        // Khi blur khỏi ô tên: chuẩn hóa ngay lập tức
        on(nameInput, 'blur', () => {
            if (nameNormalizeTimers.has(side)) {
                window.clearTimeout(nameNormalizeTimers.get(side));
            }
            applyNameNormalization(true);
        });
    });

    $$('.mayhen_btn_gen_vietqr').forEach(btn => {
        on(btn, 'click', () => {
            const side = btn.getAttribute('data-qr-side');
            if (side) {
                const bankSelect = $(`.mayhen_vietqr_bank_select[data-qr-side="${side}"]`);
                const accInput = $(`.mayhen_vietqr_acc_input[data-qr-side="${side}"]`);
                const nameInput = $(`.mayhen_vietqr_name_input[data-qr-side="${side}"]`);

                if (nameInput) {
                    const curVal = nameInput.value;
                    const normalized = normalizeVietnameseName(curVal);
                    if (curVal !== normalized) {
                        nameInput.value = normalized;
                    }
                    syncVietQrHiddenField(nameInput);
                }
                if (bankSelect) syncVietQrHiddenField(bankSelect);
                if (accInput) syncVietQrHiddenField(accInput);

                window.clearTimeout(qrUpdateTimers.get(side));
                updateVietQr(side);
            }
        });
    });

    // Xử lý tải ảnh QR cá nhân có sẵn từ thiết bị
    $$('.mayhen_vietqr_file_input').forEach(fileInput => {
        on(fileInput, 'change', () => {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;

            const targetInputId = fileInput.getAttribute('data-target-input');
            const targetInput = document.getElementById(targetInputId);
            const targetThumb = document.getElementById('preview_thumb_' + targetInputId);
            const statusEl = document.getElementById('status_' + targetInputId);

            if (file.size > 10 * 1024 * 1024) {
                if (statusEl) {
                    statusEl.textContent = 'Tệp quá lớn, vui lòng chọn ảnh dưới 10MB';
                    statusEl.style.color = '#EF4444';
                }
                return;
            }

            const mediaToken = store.beginMedia(targetInputId);
            const isCurrent = () => store.isCurrentMedia(targetInputId, mediaToken);
            const finish = () => store.finishMedia(targetInputId, mediaToken);
            const fail = () => {
                if (isCurrent() && statusEl) statusEl.textContent = 'Không thể đọc tệp ảnh QR';
                finish();
            };
            const reader = new FileReader();
            reader.onerror = fail;
            reader.onabort = fail;
            reader.onload = (e) => {
                if (!isCurrent()) return;
                const img = new Image();
                img.onerror = fail;
                img.onload = () => {
                    if (!isCurrent()) return;
                    try {
                        const canvas = document.createElement('canvas');
                        const maxDim = 800;
                        let w = img.width;
                        let h = img.height;
                        if (w > maxDim || h > maxDim) {
                            if (w > h) {
                                h = Math.round((h * maxDim) / w);
                                w = maxDim;
                            } else {
                                w = Math.round((w * maxDim) / h);
                                h = maxDim;
                            }
                        }
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);
                        const base64Data = canvas.toDataURL('image/png', 0.92);

                        if (targetThumb) targetThumb.src = base64Data;
                        if (targetInput) {
                            targetInput.value = base64Data;
                            const syncKey = targetInput.getAttribute('data-sync-key');
                            if (syncKey) {
                                store.dispatch({
                                    type: ActionTypes.UPDATE_FIELD,
                                    payload: { key: syncKey, value: base64Data }
                                });
                                sendSyncMessage(syncKey, base64Data);
                            }
                        }
                        if (statusEl) {
                            statusEl.textContent = '✓ Đã tải ảnh QR từ thiết bị';
                            statusEl.style.color = '#10B981';
                        }
                    } catch (error) {
                        fail();
                    } finally {
                        finish();
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    });

    // ----------------------------------------------------
    // 3.2 Modal Chọn Nhạc Cưới Lãng Mạn Bản Quyền
    // ----------------------------------------------------
    const musicModal = $('#mayhen_music_picker_modal');
    const musicCloseBtn = $('#mayhen_music_close_btn');
    const musicSearchInput = $('#mayhen_music_search_input');
    const musicListContainer = $('#mayhen_music_list');
    const musicPreviewAudio = $('#mayhen_music_preview_audio');
    let musicSearchDebounce = null;
    let currentPlayingBtn = null;

    const openMusicModal = () => {
        if (musicModal) {
            musicModal.classList.add('mayhen_editor_modal_open');
            document.body.style.overflow = 'hidden';
            fetchMusics('');
        }
    };

    const closeMusicModal = () => {
        if (musicModal) musicModal.classList.remove('mayhen_editor_modal_open');
        document.body.style.overflow = '';
        if (musicPreviewAudio) {
            musicPreviewAudio.pause();
            if (currentPlayingBtn) currentPlayingBtn.classList.remove('mayhen_playing');
        }
    };

    const fetchMusics = async (query = '') => {
        if (!musicListContainer) return;
        musicListContainer.innerHTML = '<p style="text-align:center;padding:24px;color:var(--mayhen-color-text-muted);font-style:italic;">Đang tìm kiếm giai điệu...</p>';

        try {
            const res = await fetch(`/api/wedding-musics?q=${encodeURIComponent(query)}`);
            const json = await res.json();
            const list = json.data || [];

            if (list.length === 0) {
                musicListContainer.innerHTML = '<p style="text-align:center;padding:24px;color:var(--mayhen-color-text-muted);">Không tìm thấy bài hát nào phù hợp.</p>';
                return;
            }

            musicListContainer.innerHTML = '';
            list.forEach(song => {
                const item = document.createElement('div');
                item.className = 'mayhen_music_item';
                item.innerHTML = `
                    <div class="mayhen_music_info">
                        <button type="button" class="mayhen_music_play_btn" data-audio-url="${song.url}" title="Nghe thử">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        </button>
                        <div class="mayhen_music_meta">
                            <div class="mayhen_music_title">${song.title}</div>
                            <div class="mayhen_music_artist">Ca sĩ / Tác giả: <strong>${song.artist}</strong></div>
                        </div>
                    </div>
                    <button type="button" class="mayhen_music_select_btn" data-audio-url="${song.url}" data-audio-title="${song.title} - ${song.artist}">
                        Chọn bài này
                    </button>
                `;
                musicListContainer.appendChild(item);
            });

            // Gắn sự kiện nghe thử và chọn bài
            musicListContainer.querySelectorAll('.mayhen_music_play_btn').forEach(btn => {
                on(btn, 'click', () => {
                    const audioUrl = btn.getAttribute('data-audio-url');
                    if (musicPreviewAudio.src === audioUrl && !musicPreviewAudio.paused) {
                        musicPreviewAudio.pause();
                        btn.classList.remove('mayhen_playing');
                    } else {
                        if (currentPlayingBtn) currentPlayingBtn.classList.remove('mayhen_playing');
                        musicPreviewAudio.src = audioUrl;
                        musicPreviewAudio.play();
                        btn.classList.add('mayhen_playing');
                        currentPlayingBtn = btn;
                    }
                });
            });

            musicListContainer.querySelectorAll('.mayhen_music_select_btn').forEach(btn => {
                on(btn, 'click', () => {
                    const audioUrl = btn.getAttribute('data-audio-url');
                    const audioTitle = btn.getAttribute('data-audio-title') || btn.closest('.mayhen_music_item')?.querySelector('.mayhen_music_title')?.textContent || 'Bài hát cưới đã chọn';
                    let musicInput = document.getElementById('wedding_music_url') || $('[data-sync-key="wedding.music_url"]');
                    if (!musicInput) {
                        const form = document.getElementById('mayhen_editor_form');
                        if (form) {
                            musicInput = document.createElement('input');
                            musicInput.type = 'hidden';
                            musicInput.name = 'wedding[music_url]';
                            musicInput.id = 'wedding_music_url';
                            musicInput.setAttribute('data-sync-key', 'wedding.music_url');
                            form.appendChild(musicInput);
                        }
                    }
                    if (musicInput) {
                        musicInput.value = audioUrl;
                        mirrorWeddingInput(mainForm, musicInput);
                        store.dispatch({ type: ActionTypes.UPDATE_FIELD, payload: { key: 'wedding.music_url', value: audioUrl } });
                    }
                    sendSyncMessage('wedding.music_url', audioUrl);
                    sendSyncMessage('music_url', audioUrl);
                    const activeTitle = $('#mayhen_active_music_title');
                    if (activeTitle) {
                        activeTitle.textContent = audioTitle;
                    }
                    closeMusicModal();
                });
            });
        } catch {
            musicListContainer.innerHTML = '<p style="text-align:center;padding:24px;color:var(--mayhen-color-danger);">Không thể kết nối đến kho nhạc.</p>';
        }
    };

    if (musicCloseBtn) on(musicCloseBtn, 'click', closeMusicModal);
    if (musicSearchInput) {
        on(musicSearchInput, 'input', (e) => {
            clearTimeout(musicSearchDebounce);
            musicSearchDebounce = setTimeout(() => {
                fetchMusics(e.target.value.trim());
            }, 250);
        });
    }

    $$('[data-mayhen-action="open-music-modal"]').forEach(btn => {
        on(btn, 'click', openMusicModal);
    });

    // ----------------------------------------------------
    // 3.3 Submit Form: Toàn bộ ảnh đã được lưu trực tiếp dạng data:image, submit tức thì
    // ----------------------------------------------------
    const submitFormWithPendingUploads = async () => {
        if (store.pendingMedia.size) {
            window.alert('Ảnh đang được xử lý. Vui lòng đợi ảnh hoàn tất trước khi xuất bản.');
            return;
        }
        if (store.autosaver.hasConflict) {
            window.alert('Thiệp đang có xung đột phiên làm việc. Hãy giữ lại bản nháp và kiểm tra trước khi xuất bản.');
            return;
        }
        if (store.autosaver.isSaving) {
            window.alert('Thiệp đang được lưu. Vui lòng đợi lưu xong rồi thử lại.');
            return;
        }
        const submitBtns = $$('[data-mayhen-action="trigger-submit"]');
        submitBtns.forEach(btn => {
            btn.disabled = true;
            btn.innerHTML = '<span>Đang xuất bản thiệp cưới...</span>';
        });

        if (mainForm) {
            // Cập nhật custom_config (bố cục, bảng màu, tem sáp) mới nhất vào input form
            const customConfigInput = document.getElementById('invitation_custom_config');
            if (customConfigInput) {
                customConfigInput.value = JSON.stringify(store.getState().custom_config || {});
            }

            // Đảm bảo template_id gửi lên khớp với mẫu hiện tại trong store
            const currentTemplateId = store.getState().template_id;
            const templateInput = document.getElementById('template_id');
            if (templateInput && currentTemplateId) {
                templateInput.value = currentTemplateId;
            }

            const revisionInput = document.getElementById('invitation_revision_id');
            if (revisionInput) {
                revisionInput.value = String(store.getState().revision_id);
            }

            clearTimeout(store.autosaver.timer);
            store.autosaver.timer = null;
            store.autosaver.isNavigating = true;
            store.autosaver.saveToLocalStorage(store.getState());
            mainForm.submit();
        }
    };

    const submitTriggers = $$('[data-mayhen-action="trigger-submit"]');
    submitTriggers.forEach(btn => {
        on(btn, 'click', (e) => {
            e.preventDefault();
            submitFormWithPendingUploads();
        });
    });

    // ----------------------------------------------------
    // 4. Mobile Fullscreen Preview Modal
    // ----------------------------------------------------
    const previewModal = $('#mayhen_mobile_preview_modal');
    const openPreviewBtns = $$('[data-mayhen-action="open-preview-modal"]');
    const closePreviewBtns = $$('[data-mayhen-action="close-preview-modal"]');

    openPreviewBtns.forEach(btn => {
        on(btn, 'click', () => {
            if (previewModal) {
                previewModal.classList.add('mayhen_editor_modal_open');
                document.body.style.overflow = 'hidden';
                if (mobileIframe) {
                    const lazySrc = mobileIframe.getAttribute('data-src');
                    const currentSrc = mobileIframe.getAttribute('src');
                    if (lazySrc && (!currentSrc || currentSrc === 'about:blank')) {
                        mobileIframe.setAttribute('src', lazySrc);
                    } else {
                        syncAllFieldsToIframe(mobileIframe);
                    }
                }
            }
        });
    });

    closePreviewBtns.forEach(btn => {
        on(btn, 'click', () => {
            if (previewModal) {
                previewModal.classList.remove('mayhen_editor_modal_open');
                document.body.style.overflow = '';
            }
        });
    });

    if (previewModal) {
        on(previewModal, 'click', (e) => {
            if (e.target === previewModal) {
                previewModal.classList.remove('mayhen_editor_modal_open');
                document.body.style.overflow = '';
            }
        });
    }

    // ----------------------------------------------------
    // 5. Template Switcher Modal (Đổi Mẫu Nhanh + Tìm Kiếm Không Dấu + Lọc Danh Mục)
    // ----------------------------------------------------
    const templateModal = $('#mayhen_template_switcher_modal');
    const openTemplateBtns = $$('[data-mayhen-action="open-template-modal"]');
    const closeTemplateBtns = $$('[data-mayhen-action="close-template-modal"]');
    const tplSearchInput = $('#mayhen_tpl_search_input');
    const tplSearchClear = $('#mayhen_tpl_search_clear');
    const tplFilterChips = $$('.mayhen_editor_tpl_filter_chip');
    const tplCards = $$('#mayhen_tpl_switcher_grid .mayhen_editor_template_radio_card');
    const tplCountPill = $('#mayhen_tpl_count_pill');
    const tplEmptyState = $('#mayhen_tpl_empty_state');
    const tplResetFiltersBtn = $('#mayhen_tpl_reset_filters_btn');

    let activeTplFilter = 'all';

    const normalizeVi = (str) => String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .trim();

    const tplCardIndex = tplCards.map(card => ({
        el: card,
        category: String(card.getAttribute('data-template-category') || 'other'),
        tier: String(card.getAttribute('data-template-tier') || 'free'),
        searchKey: normalizeVi(card.getAttribute('data-template-search') || card.getAttribute('data-template-name') || ''),
    }));

    const applyTemplateSwitcherFilter = () => {
        const query = normalizeVi(tplSearchInput ? tplSearchInput.value : '');
        if (tplSearchClear) {
            tplSearchClear.hidden = query.length === 0;
        }

        let visibleCount = 0;
        tplCardIndex.forEach(item => {
            let matchFilter = true;
            if (activeTplFilter === 'tier:free') {
                matchFilter = item.tier === 'free';
            } else if (activeTplFilter.startsWith('cat:')) {
                matchFilter = item.category === activeTplFilter.slice(4);
            }

            const matchSearch = query === '' || item.searchKey.includes(query);
            const show = matchFilter && matchSearch;
            item.el.hidden = !show;
            if (show) visibleCount += 1;
        });

        if (tplCountPill) {
            tplCountPill.textContent = (query !== '' || activeTplFilter !== 'all')
                ? `${visibleCount} / ${tplCardIndex.length} mẫu`
                : `${tplCardIndex.length} mẫu`;
        }
        if (tplEmptyState) {
            tplEmptyState.hidden = visibleCount > 0;
        }
    };

    const closeTemplateSwitcher = () => {
        if (templateModal) {
            templateModal.classList.remove('mayhen_editor_modal_open');
            document.body.style.overflow = '';
        }
    };

    openTemplateBtns.forEach(btn => {
        on(btn, 'click', () => {
            if (templateModal) {
                templateModal.classList.add('mayhen_editor_modal_open');
                document.body.style.overflow = 'hidden';
                if (tplSearchInput && window.innerWidth >= 768) {
                    setTimeout(() => tplSearchInput.focus(), 80);
                }
            }
        });
    });

    closeTemplateBtns.forEach(btn => {
        on(btn, 'click', closeTemplateSwitcher);
    });

    if (templateModal) {
        on(templateModal, 'click', (e) => {
            if (e.target === templateModal) {
                closeTemplateSwitcher();
            }
        });
    }

    on(document, 'keydown', (e) => {
        if (e.key === 'Escape' && templateModal && templateModal.classList.contains('mayhen_editor_modal_open')) {
            closeTemplateSwitcher();
        }
    });

    if (tplSearchInput) {
        on(tplSearchInput, 'input', applyTemplateSwitcherFilter);
    }

    if (tplSearchClear) {
        on(tplSearchClear, 'click', () => {
            if (tplSearchInput) {
                tplSearchInput.value = '';
                tplSearchInput.focus();
            }
            applyTemplateSwitcherFilter();
        });
    }

    tplFilterChips.forEach(chip => {
        on(chip, 'click', () => {
            activeTplFilter = chip.getAttribute('data-tpl-filter') || 'all';
            tplFilterChips.forEach(c => {
                const isActive = c === chip;
                c.classList.toggle('is-active', isActive);
                c.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            applyTemplateSwitcherFilter();
        });
    });

    if (tplResetFiltersBtn) {
        on(tplResetFiltersBtn, 'click', () => {
            if (tplSearchInput) tplSearchInput.value = '';
            activeTplFilter = 'all';
            tplFilterChips.forEach(c => {
                const isAll = c.getAttribute('data-tpl-filter') === 'all';
                c.classList.toggle('is-active', isAll);
                c.setAttribute('aria-selected', isAll ? 'true' : 'false');
            });
            applyTemplateSwitcherFilter();
        });
    }

    // ----------------------------------------------------
    // 6. Mobile Bottom Navigation Drawer Handler
    // ----------------------------------------------------
    const mobileBottomBtns = $$('.mayhen_editor_mobile_bottom_btn');
    const drawerPanel = $('#mayhen_drawer_panel');
    const mobileCloseDrawerBtn = $('#mayhen_mobile_close_drawer_btn');

    mobileBottomBtns.forEach(btn => {
        on(btn, 'click', () => {
            const tabName = btn.getAttribute('data-mobile-tab');
            if (tabName === 'preview') {
                if (previewModal) {
                    previewModal.classList.add('mayhen_editor_modal_open');
                    document.body.style.overflow = 'hidden';
                    if (mobileIframe) syncAllFieldsToIframe(mobileIframe);
                }
                return;
            }

            mobileBottomBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            if (drawerPanel) {
                drawerPanel.classList.add('is-open');
            }

            subpanels.forEach(p => {
                if (p.getAttribute('data-panel-name') === tabName) {
                    p.style.display = tabName === 'content' ? 'flex' : 'block';
                } else {
                    p.style.display = 'none';
                }
            });

            // Đồng bộ tab tương ứng trên rail
            railItems.forEach(ri => {
                if (ri.getAttribute('data-rail-tab') === tabName) {
                    ri.classList.add('active');
                } else {
                    ri.classList.remove('active');
                }
            });
        });
    });

    if (mobileCloseDrawerBtn && drawerPanel) {
        on(mobileCloseDrawerBtn, 'click', () => {
            drawerPanel.classList.remove('is-open');
            mobileBottomBtns.forEach(b => b.classList.remove('active'));
        });
    }

    // ----------------------------------------------------
    // 7. Mobile Segmented Mode Switcher (Nhập Liệu ⇄ Xem Thiệp)
    // ----------------------------------------------------
    const modeBtns = $$('[data-editor-mode]');
    const setMobileMode = (mode) => {
        if (mode === 'preview') {
            document.body.classList.add('is-mobile-preview-active');
            syncAllFieldsToIframe(previewIframe);
            syncAllFieldsToIframe(mobileIframe);
        } else {
            document.body.classList.remove('is-mobile-preview-active');
        }

        modeBtns.forEach(btn => {
            if (btn.getAttribute('data-editor-mode') === mode) {
                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
            } else {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            }
        });
    };

    modeBtns.forEach(btn => {
        on(btn, 'click', () => {
            const mode = btn.getAttribute('data-editor-mode');
            if (mode) setMobileMode(mode);
        });
    });

    // Khởi chạy dock
    updateDockNames();

    // Khởi tạo Âm lịch tự động cho toàn bộ ô ngày dương lịch ngay khi mở trang
    const autoDateInputs = $$('.mayhen_date_with_auto_lunar');
    autoDateInputs.forEach(dInp => {
        updateAutoLunarFromDateInput(dInp);
        on(dInp, 'input', () => updateAutoLunarFromDateInput(dInp));
        on(dInp, 'change', () => updateAutoLunarFromDateInput(dInp));
    });

    // Bắt buộc chọn Ngày tháng năm và Thời gian 24h, cấm nhập tay (hỗ trợ cả các trường sinh động)
    document.addEventListener('keydown', (e) => {
        if (e.target && e.target.matches && e.target.matches('input[type="date"], input[type="time"], .mayhen_picker_must_select')) {
            if (e.key !== 'Tab' && e.key !== 'Enter' && e.key !== 'Escape') {
                e.preventDefault();
                return false;
            }
        }
    }, true);

    document.addEventListener('paste', (e) => {
        if (e.target && e.target.matches && e.target.matches('input[type="date"], input[type="time"], .mayhen_picker_must_select')) {
            e.preventDefault();
            return false;
        }
    }, true);

    document.addEventListener('click', (e) => {
        if (e.target && e.target.matches && e.target.matches('input[type="date"], input[type="time"], .mayhen_picker_must_select')) {
            try {
                if (typeof e.target.showPicker === 'function') {
                    e.target.showPicker();
                }
            } catch (err) {}
        }
    }, true);

    // ----------------------------------------------------
    // WEDDING AI COPYWRITING SUITE (Đề Án 84 — Mục 2.9 & 2.10 DOCX)
    // ----------------------------------------------------
    initAiCopyModal();

    // ----------------------------------------------------
    // CẢNH BÁO THÔNG TIN CHƯA THÊM / CHƯA SỬA (UNEDITED FIELDS CHECKLIST)
    // ----------------------------------------------------
    const btnQualityDoctor = $('#mayhen_btn_quality_doctor');
    const doctorScoreLabel = $('#mayhen_doctor_score_label');
    const qualityDoctorModal = $('#mayhen_quality_doctor_modal');
    const doctorCloseBtn = $('#mayhen_doctor_close_btn');
    const doctorCloseBottomBtn = $('#doctor-close-bottom-btn');
    const doctorModalScore = $('#doctor-modal-score');
    const doctorModalSummary = $('#doctor-modal-summary');
    const doctorModalBadge = $('#doctor-modal-badge');
    const doctorCheckList = $('#doctor-check-list');

    const isExistingInvitation = Boolean(invitationId);
    const initialFieldSnapshots = new Map();
    const userTouchedFieldKeys = new Set();

    function captureInitialFieldSnapshots() {
        const panels = $$('[data-step-panel]');
        panels.forEach((panel) => {
            panel.querySelectorAll('[data-sync-key]').forEach((el) => {
                const key = el.getAttribute('data-sync-key') || '';
                if (!key || initialFieldSnapshots.has(key)) return;
                initialFieldSnapshots.set(key, String(el.value || '').trim());
            });
        });
    }

    captureInitialFieldSnapshots();

    // Ghi nhận mọi thay đổi của khách (từ form trái, upload ảnh hoặc sửa trực tiếp trên Preview)
    let checklistDebounceTimer = null;
    const scheduleChecklistRefresh = () => {
        clearTimeout(checklistDebounceTimer);
        checklistDebounceTimer = setTimeout(() => {
            runQualityDiagnosis();
            if (qualityDoctorModal && qualityDoctorModal.classList.contains('mayhen_editor_modal_open')) {
                renderQualityDoctorModal();
            }
        }, 220);
    };

    if (mainForm) {
        mainForm.addEventListener('input', (e) => {
            const k = e.target?.getAttribute?.('data-sync-key');
            if (k) userTouchedFieldKeys.add(k);
            scheduleChecklistRefresh();
        });
        mainForm.addEventListener('change', (e) => {
            const k = e.target?.getAttribute?.('data-sync-key');
            if (k) userTouchedFieldKeys.add(k);
            scheduleChecklistRefresh();
        });
    }

    function getStepInfoForInput(input) {
        if (!input) return { step: 1, sectionId: null, stepTitle: 'Trang Bìa' };
        const panel = input.closest('[data-step-panel]');
        if (panel) {
            const stepNum = parseInt(panel.getAttribute('data-step-panel'), 10) || 1;
            const tabEl = document.querySelector(`[data-mayhen-step="${stepNum}"]`);
            const headingEl = panel.querySelector('.mayhen_editor_step_title, h3, h2');
            const stepTitle = (headingEl?.textContent || tabEl?.textContent || `Bước ${stepNum}`).trim();
            return {
                step: stepNum,
                sectionId: panel.getAttribute('data-section-id') || tabEl?.getAttribute('data-section-id') || null,
                stepTitle
            };
        }
        return { step: 1, sectionId: null, stepTitle: 'Trang Bìa' };
    }

    const VIETNAMESE_FIELD_LABELS = {
        ceremony_type: 'Loại hình lễ cưới',
        groom_name: 'Tên Chú rể',
        bride_name: 'Tên Cô dâu',
        wedding_date: 'Ngày cử hành hôn lễ',
        wedding_lunar_date: 'Ngày âm lịch',
        cover_photo_url: 'Ảnh bìa chính',
        slogan: 'Lời ngỏ mở màn',
        save_date_photo_url: 'Ảnh kỷ niệm',
        story_title: 'Tiêu đề chuyện tình yêu',
        story_subtitle: 'Tiêu đề phụ câu chuyện',
        couple_quote: 'Câu trích dẫn tình yêu',
        story_content: 'Nội dung chuyện tình yêu',
        groom_father: 'Họ tên Cha (Nhà Trai)',
        groom_mother: 'Họ tên Mẹ (Nhà Trai)',
        groom_parents_address: 'Địa chỉ Nhà Trai',
        bride_father: 'Họ tên Cha (Nhà Gái)',
        bride_mother: 'Họ tên Mẹ (Nhà Gái)',
        bride_parents_address: 'Địa chỉ Nhà Gái',
        groom_photo_url: 'Ảnh chân dung Chú rể',
        groom_bio: 'Giới thiệu Chú rể',
        bride_photo_url: 'Ảnh chân dung Cô dâu',
        bride_bio: 'Giới thiệu Cô dâu',
        event_target_time: 'Giờ đếm ngược hôn lễ',
        party_time: 'Giờ tổ chức tiệc cưới',
        party_venue: 'Tên nhà hàng / Sảnh tiệc',
        event_party_address: 'Địa chỉ tổ chức tiệc cưới',
        ceremony_time: 'Giờ Lễ Vu Quy',
        ceremony_address: 'Địa chỉ Lễ Vu Quy',
        ceremony_groom_time: 'Giờ Lễ Thành Hôn',
        ceremony_groom_address: 'Địa chỉ Lễ Thành Hôn',
        event_party_map_link: 'Liên kết bản đồ Google Maps',
        timeline: 'Lịch trình hôn lễ',
        dresscode_colors: 'Bảng màu trang phục',
        dresscode_note: 'Ghi chú trang phục',
        gallery: 'Album ảnh cưới',
        groom_bank_name: 'Ngân hàng Chú rể',
        groom_bank_account: 'Số tài khoản Chú rể',
        groom_account_name: 'Tên chủ tài khoản Chú rể',
        qr_groom_image: 'Mã QR Mừng cưới Chú rể',
        bride_bank_name: 'Ngân hàng Cô dâu',
        bride_bank_account: 'Số tài khoản Cô dâu',
        bride_account_name: 'Tên chủ tài khoản Cô dâu',
        qr_bride_image: 'Mã QR Mừng cưới Cô dâu',
        thank_you_title: 'Tiêu đề lời cảm ơn',
        thank_you_quote: 'Thông điệp tri ân cuối thiệp',
    };

    function resolveFieldLabel(el, syncKey) {
        // 1. Ưu tiên đọc chính xác thẻ <label> Tiếng Việt đang hiển thị trong form
        if (el.id) {
            const explicitLabel = document.querySelector(`label[for="${escapeCssAttr(el.id)}"]`);
            if (explicitLabel) {
                const clean = explicitLabel.textContent.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
                if (clean) return clean;
            }
        }
        const group = el.closest('.mayhen_client_form_group, .mayhen_editor_field_group, .mayhen_editor_upload_box, .mayhen_editor_gallery_card');
        if (group) {
            const lbl = group.querySelector('label.mayhen_client_form_label, label, .mayhen_editor_label, .mayhen_editor_field_label');
            if (lbl) {
                const clean = lbl.textContent.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
                if (clean) return clean;
            }
        }
        // 2. Fallback từ điển Tiếng Việt đầy đủ — tuyệt đối không hiện key tiếng Anh thô
        const shortKey = String(syncKey || '').split('.').pop() || '';
        if (VIETNAMESE_FIELD_LABELS[shortKey]) {
            return VIETNAMESE_FIELD_LABELS[shortKey];
        }
        return 'Thông tin trên thiệp';
    }

    function isTemplateDefaultAssetUrl(val) {
        return typeof val === 'string' && /^\/?mau-thiep\/[^/]+\/assets\//i.test(val.trim());
    }

    function runQualityDiagnosis() {
        const warnings = [];
        let totalFields = 0;
        let completedFields = 0;
        const seenKeys = new Set();

        const panels = $$('[data-step-panel]');
        panels.forEach((panel) => {
            const stepNum = parseInt(panel.getAttribute('data-step-panel'), 10) || 1;
            const tabEl = document.querySelector(`[data-mayhen-step="${stepNum}"]`);
            const sectionId = panel.getAttribute('data-section-id') || tabEl?.getAttribute('data-section-id') || '';
            const headingEl = panel.querySelector('.mayhen_editor_step_heading, .mayhen_editor_step_title, h2, h3');
            const stepTitle = (headingEl?.textContent || tabEl?.textContent || `Bước ${stepNum}`).replace(/\s+/g, ' ').trim();

            // Đếm gom Album ảnh cưới & Lịch trình thành 1 mục gọn thay vì liệt kê hàng chục ô lẻ
            let galleryDefaultCount = 0;
            let galleryFirstKey = '';
            let timelineUneditedCount = 0;
            let timelineFirstKey = '';

            const fields = panel.querySelectorAll('input[data-sync-key], textarea[data-sync-key], select[data-sync-key]');
            fields.forEach((el) => {
                const syncKey = el.getAttribute('data-sync-key') || '';
                if (!syncKey || seenKeys.has(syncKey)) return;
                if (syncKey.endsWith('.music_url') || syncKey === 'music_url' || syncKey.includes('lunar')) return;
                seenKeys.add(syncKey);

                const val = String(el.value || '').trim();
                const initialVal = initialFieldSnapshots.has(syncKey) ? initialFieldSnapshots.get(syncKey) : '';

                // Gom các ảnh trong Album (gallery.0..9)
                if (/gallery\.\d+$/i.test(syncKey)) {
                    totalFields++;
                    if (val === '' || (isTemplateDefaultAssetUrl(val) && !userTouchedFieldKeys.has(syncKey))) {
                        galleryDefaultCount++;
                        if (!galleryFirstKey) galleryFirstKey = syncKey;
                    } else {
                        completedFields++;
                    }
                    return;
                }

                // Gom các mốc lịch trình (timeline.0.time / title)
                if (/timeline\.\d+\./i.test(syncKey)) {
                    totalFields++;
                    const touched = userTouchedFieldKeys.has(syncKey) || (val !== initialVal);
                    if (val === '' || (!isExistingInvitation && !touched && val === initialVal)) {
                        timelineUneditedCount++;
                        if (!timelineFirstKey) timelineFirstKey = syncKey;
                    } else {
                        completedFields++;
                    }
                    return;
                }

                const isImageField = el.type === 'hidden' && (
                    syncKey.includes('photo') || syncKey.includes('image') || syncKey.includes('qr_')
                );
                if (el.type === 'hidden' && !isImageField) return;

                totalFields++;
                const label = resolveFieldLabel(el, syncKey);
                const touched = userTouchedFieldKeys.has(syncKey) || (val !== initialVal);

                let status = null;
                let desc = '';

                if (val === '') {
                    status = 'missing';
                    desc = isImageField
                        ? 'Chưa tải ảnh lên cho vị trí này.'
                        : 'Thông tin đang để trống, chưa được điền.';
                } else if (isImageField && isTemplateDefaultAssetUrl(val) && !userTouchedFieldKeys.has(syncKey)) {
                    status = 'default_image';
                    desc = 'Đang dùng ảnh mẫu mặc định — hãy thay bằng ảnh của hai bạn.';
                } else if (!isExistingInvitation && !touched && val === initialVal) {
                    status = 'unedited';
                    const previewVal = val.length > 48 ? `${val.slice(0, 48)}…` : val;
                    desc = `Đang giữ nội dung mẫu ("${previewVal}") — chưa chỉnh sửa.`;
                } else {
                    completedFields++;
                }

                if (status) {
                    warnings.push({
                        status,
                        step: stepNum,
                        stepTitle,
                        sectionId,
                        targetKey: syncKey,
                        shortKey: syncKey.split('.').pop() || syncKey,
                        title: label,
                        desc,
                    });
                }
            });

            if (galleryDefaultCount > 0) {
                warnings.push({
                    status: 'default_image',
                    step: stepNum,
                    stepTitle,
                    sectionId: sectionId || 'album',
                    targetKey: galleryFirstKey,
                    shortKey: 'gallery',
                    title: 'Album Ảnh Cưới',
                    desc: `Còn ${galleryDefaultCount} ảnh trong album đang dùng ảnh mẫu — hãy tải ảnh cưới của hai bạn lên.`,
                });
            }

            if (timelineUneditedCount > 0) {
                warnings.push({
                    status: 'unedited',
                    step: stepNum,
                    stepTitle,
                    sectionId: sectionId || 'timeline',
                    targetKey: timelineFirstKey,
                    shortKey: 'timeline',
                    title: 'Lịch Trình Hôn Lễ',
                    desc: 'Các mốc giờ lịch trình đang giữ nội dung mẫu — hãy kiểm tra và điều chỉnh theo lịch nhà bạn.',
                });
            }
        });

        const warningCount = warnings.length;

        // Cập nhật nhãn số lượng mục cần kiểm tra trên topbar
        if (doctorScoreLabel) {
            if (warningCount === 0) {
                doctorScoreLabel.innerText = 'Đủ thông tin';
                doctorScoreLabel.style.color = '#2E7D32';
            } else {
                doctorScoreLabel.innerText = `Còn ${warningCount} mục`;
                doctorScoreLabel.style.color = warningCount >= 5 ? '#C62828' : '#B45309';
            }
        }

        return { warningCount, totalFields, completedFields, warnings };
    }

    function escapeHtmlSafe(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderQualityDoctorModal() {
        const { warningCount, totalFields, completedFields, warnings } = runQualityDiagnosis();

        if (doctorModalScore) doctorModalScore.innerText = String(warningCount);

        if (doctorModalBadge && doctorModalSummary) {
            if (warningCount === 0) {
                doctorModalBadge.innerText = '✓ Sẵn sàng xuất bản';
                doctorModalBadge.style.background = '#E8F5E9';
                doctorModalBadge.style.color = '#2E7D32';
                doctorModalSummary.innerText = `Tuyệt vời! Bạn đã cập nhật toàn bộ ${totalFields}/${totalFields} thông tin trên thiệp.`;
            } else {
                doctorModalBadge.innerText = `Còn ${warningCount} mục chưa sửa`;
                doctorModalBadge.style.background = warningCount >= 5 ? '#FEF2F2' : '#FFF3E0';
                doctorModalBadge.style.color = warningCount >= 5 ? '#B91C1C' : '#B45309';
                doctorModalSummary.innerText = `Đã cá nhân hóa ${completedFields}/${totalFields} thông tin. Bấm vào từng mục để cuộn thẳng tới ô chỉnh sửa.`;
            }
        }

        if (doctorCheckList) {
            doctorCheckList.innerHTML = '';

            if (warningCount === 0) {
                const doneEl = document.createElement('div');
                doneEl.style.cssText = 'padding: 22px 16px; border-radius: 12px; background: #F0FDF4; border: 1px solid #BBF7D0; text-align: center; color: #166534; font-size: 13.5px; line-height: 1.55;';
                doneEl.innerHTML = '<strong>Tất cả thông tin trên thiệp đã được cập nhật đầy đủ!</strong><br>Bạn có thể yên tâm bấm <strong>Xuất Bản Thiệp</strong> ngay lúc này.';
                doctorCheckList.appendChild(doneEl);
                return;
            }

            // Nhóm cảnh báo theo từng bước (section) cho dễ nhìn
            const groups = new Map();
            warnings.forEach((item) => {
                const gk = `${item.step}::${item.stepTitle}`;
                if (!groups.has(gk)) groups.set(gk, { step: item.step, title: item.stepTitle, items: [] });
                groups.get(gk).items.push(item);
            });

            groups.forEach((group) => {
                const groupHeader = document.createElement('div');
                groupHeader.style.cssText = 'font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #9C7A4A; margin: 6px 0 2px 2px;';
                groupHeader.textContent = `${group.title} (${group.items.length})`;
                doctorCheckList.appendChild(groupHeader);

                group.items.forEach((item) => {
                    const isMissing = item.status === 'missing';
                    const el = document.createElement('div');
                    el.style.cssText = `display: flex; align-items: center; justify-content: space-between; padding: 11px 14px; border-radius: 10px; background: ${isMissing ? '#FEF2F2' : '#FFFBF5'}; border: 1px solid ${isMissing ? '#FECACA' : '#F3DFC1'}; gap: 10px; cursor: pointer; transition: border-color 0.2s ease, transform 0.15s ease;`;

                    const badgeText = isMissing ? 'Chưa thêm' : (item.status === 'default_image' ? 'Ảnh mẫu' : 'Chưa sửa');
                    const badgeBg = isMissing ? '#FEE2E2' : '#FEF3C7';
                    const badgeColor = isMissing ? '#B91C1C' : '#92400E';

                    el.innerHTML = `
                        <div style="display: flex; flex-direction: column; gap: 3px; min-width: 0; flex: 1;">
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <strong style="font-size: 13px; color: #1F1D1A;">${escapeHtmlSafe(item.title)}</strong>
                                <span style="font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: ${badgeBg}; color: ${badgeColor};">${badgeText}</span>
                            </div>
                            <span style="font-size: 12px; color: #57534E; line-height: 1.4;">${escapeHtmlSafe(item.desc)}</span>
                        </div>
                        <button type="button" class="btn-jump-step"
                            data-jump-step="${item.step}"
                            data-jump-section="${escapeHtmlSafe(item.sectionId)}"
                            data-jump-key="${escapeHtmlSafe(item.targetKey)}"
                            style="background: #FFFFFF; border: 1px solid #C5A880; color: #8C6A3D; font-size: 11.5px; font-weight: 600; padding: 6px 12px; border-radius: 8px; cursor: pointer; white-space: nowrap; flex-shrink: 0;">
                            Sửa ngay →
                        </button>
                    `;

                    const jumpToItem = () => {
                        const targetStep = item.step || 1;
                        const targetSectionId = item.sectionId || '';
                        const targetKey = item.targetKey || '';
                        const shortKey = item.shortKey || '';

                        closeDoctorModal();

                        // 1. Trên mobile, chuyển sang chế độ Nhập Liệu để thấy ngay ô cần sửa
                        const mobileFormBtn = $('.mayhen_editor_mode_btn[data-editor-mode="form"]');
                        if (mobileFormBtn && !mobileFormBtn.classList.contains('active')) {
                            mobileFormBtn.click();
                        }

                        // 2. Chuyển sang rail 'content' nếu đang ở tab khác
                        const contentRailBtn = $('[data-rail-tab="content"]');
                        if (contentRailBtn && !contentRailBtn.classList.contains('active')) {
                            contentRailBtn.click();
                        }

                        // 3. Chuyển đúng bước trên Sidebar Stepper (không reset scroll lên đầu form)
                        goToStep(targetStep, true, false);

                        // 4. Cuộn Preview Iframe đến đúng Section & phần tử
                        setTimeout(() => {
                            if (targetSectionId) {
                                sendScrollToSection(targetSectionId, targetStep);
                            }
                            if (shortKey) {
                                sendScrollToTarget(shortKey, 'focus');
                            }
                        }, 140);

                        // 5. Cuộn mượt bảng bên trái tới đúng ô nhập liệu & nháy highlight
                        setTimeout(() => {
                            const targetInput = findLeftPanelField(shortKey, targetKey);
                            if (targetInput) {
                                const highlightBox = targetInput.closest('.mayhen_client_form_group, .mayhen_editor_field_group, .mayhen_editor_upload_box, .mayhen_editor_gallery_card, .mayhen_editor_repeater_wrap') || targetInput;
                                highlightBox.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });

                                if (targetInput.type !== 'hidden' && typeof targetInput.focus === 'function') {
                                    targetInput.focus({ preventScroll: true });
                                }

                                document.querySelectorAll('.mayhen_editor_field_synced_highlight').forEach((node) => {
                                    node.classList.remove('mayhen_editor_field_synced_highlight');
                                });
                                highlightBox.classList.add('mayhen_editor_field_synced_highlight');
                                clearTimeout(leftPanelHighlightTimer);
                                leftPanelHighlightTimer = setTimeout(() => {
                                    highlightBox.classList.remove('mayhen_editor_field_synced_highlight');
                                }, 2000);
                            }
                        }, 200);
                    };

                    on(el, 'click', jumpToItem);
                    doctorCheckList.appendChild(el);
                });
            });
        }
    }

    const closeDoctorModal = () => {
        if (qualityDoctorModal) qualityDoctorModal.classList.remove('mayhen_editor_modal_open');
    };

    if (btnQualityDoctor && qualityDoctorModal) {
        on(btnQualityDoctor, 'click', () => {
            renderQualityDoctorModal();
            qualityDoctorModal.classList.add('mayhen_editor_modal_open');
        });

        if (doctorCloseBtn) on(doctorCloseBtn, 'click', closeDoctorModal);
        if (doctorCloseBottomBtn) on(doctorCloseBottomBtn, 'click', closeDoctorModal);
        on(qualityDoctorModal, 'click', (e) => {
            if (e.target === qualityDoctorModal) closeDoctorModal();
        });

        setTimeout(runQualityDiagnosis, 300);
    }

    // Đồng bộ ngay lập tức toàn bộ dữ liệu form sang iframes
    setTimeout(() => {
        syncAllFieldsToIframe(previewIframe);
        syncAllFieldsToIframe(mobileIframe);
    }, 150);

    // Khởi chạy Trình Điều Khiển Trực Quan Studio V3 (Direct Click-to-Edit, Typography, Image Focal/Crop, Overlays & Motion)
    const openDynamicCropper = (fileOrUrl, { aspectRatio = 0.75, syncKey = '', onCroppedBlob, onCancelCrop } = {}) => {
        const mediaKey = `v3_crop_${Date.now()}`;
        const mediaToken = store.beginMedia(mediaKey);
        const isBlobInput = fileOrUrl instanceof Blob;
        const srcUrl = isBlobInput ? URL.createObjectURL(fileOrUrl) : String(fileOrUrl);
        if (aspectBar) {
            aspectBar.querySelectorAll('[data-crop-aspect]').forEach((p, idx) => p.classList.toggle('is-active', idx === 0));
        }
        openCropperModal(srcUrl, {
            mediaKey,
            mediaToken,
            syncKey,
            file: isBlobInput ? fileOrUrl : null,
            objectUrl: isBlobInput ? srcUrl : '',
            aspectRatio,
            slotAspectRatio: aspectRatio,
            onCroppedBlob,
            onCancelCrop,
        });
    };

    const assetVersions = window.__MAYHEN_EDITOR_ASSET_VERSIONS || {};
    const studioV3ModuleUrl = assetVersions.studio_v3 || '../editor/v3/studio-v3-controller.js';
    const { initStudioV3Controller } = await import(studioV3ModuleUrl);

    initStudioV3Controller({
        store,
        mainForm,
        sendSyncMessage,
        sendScrollToSection,
        getActiveIframes,
        openDynamicCropper,
        selectAndProcessImage: processWeddingImageSelection,
        mirrorWeddingInput,
    });

    initStudioProductTour();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEditor);
} else {
    initEditor();
}
