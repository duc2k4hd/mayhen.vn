/**
 * Mây Hẹn – The Art of Palmistry ("Dấu Ấn Bàn Tay")
 * Main Pure Vanilla ES Module Controller
 * - Lightweight, 2D Palm Atlas only (zero WebGL/3D overhead, zero JSON export, zero internal tech codes shown to users)
 * - Supports /xem-chi-tay (upload, camera, full-screen locked ritual, demo, history)
 *   and /xem-chi-tay/ket-qua/{uuid} (dedicated luxury full-page dossier)
 */

import { PalmistryAtlas2D } from './palmistry-atlas-2d.js';

const ROMAN_NUMERALS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV', 'XVI', 'XVII'];

const PALM_DRAFT_STORAGE_KEY = 'mayhen_palmistry_draft_v1';
const PALM_DRAFT_DB_NAME = 'mayhen_palmistry_draft_db';
const PALM_DRAFT_STORE_NAME = 'drafts';
const PALM_DRAFT_RECORD_KEY = 'current_draft';
const PALM_DRAFT_TTL_MS = 2 * 60 * 60 * 1000;

const RITUAL_QUOTES = [
    '“Lòng bàn tay không định đoạt sẵn số phận — đó là tấm gương phản chiếu nhịp sống, thói quen và cách bạn chọn bước đi mỗi ngày.”',
    '“Cổ thư Á Đông nhắc ta nhìn đời sống bằng sự cân bằng giữa tình cảm chân thành, tư duy sáng rõ và sức bền từ thói quen hằng ngày.”',
    '“Một bài đọc bàn tay tử tế luôn chỉ rõ đường nét thực sự nhìn thấy trên tay bạn thay vì đoán mò hay nói điều gây hoang mang.”',
    '“Từng đường chỉ trên lòng bàn tay bạn đang được đối chiếu cẩn thận để viết nên bài luận giải chi tiết, gần gũi và dễ hiểu nhất.”',
];

const RITUAL_STAGE_LABELS = [
    'Đang làm sạch ảnh và kiểm tra độ sáng, độ nét...',
    'Đang nhận diện bàn tay và các đường chỉ chính trên ảnh...',
    'Đang bám theo rãnh nếp tay thật để vẽ bản đồ chính xác...',
    'Đang viết bài luận giải chi tiết, dễ hiểu từng chương...',
    'Đang rà soát chất lượng nội dung và mở trang kết quả của bạn...',
];

function createEl(tag, className = '', text = null) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== null) el.textContent = String(text);
    return el;
}

function formatSeconds(sec) {
    const s = Math.max(0, Math.floor(sec));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const r = s % 60;
    if (h > 0) {
        return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
    }
    return `${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
}

class PalmistryApp {
    constructor(root) {
        this.root = root;
        this.mode = root.dataset.mode || 'landing';
        this.csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        this.endpoints = {
            entitlement: root.dataset.entitlementUrl || '/api/palmistry/entitlement',
            store: root.dataset.storeUrl || '/api/palmistry/analyses',
            history: root.dataset.historyUrl || '/api/palmistry/history',
            login: root.dataset.loginUrl || '/dang-nhap',
        };
        this.demoData = this.parseJsonScript('mayhenPalmistryDemoJson');
        this.initialReportData = this.parseJsonScript('mayhenPalmistryInitialReportJson');

        this.entitlement = null;
        this.cooldownTimer = null;
        this.pollTimer = null;
        this.ritualStepTimer = null;
        this.ritualQuoteTimer = null;
        this.selectedFile = null;
        this.userProfile = { gender: null, dominant_hand: null };
        this.cameraStream = null;
        this.cameraMeterTimer = null;
        this.currentReport = null;
        this.isAnalyzing = false;

        this.atlas2d = new PalmistryAtlas2D({
            viewportEl: root.querySelector('#palmAtlasViewport'),
            stageEl: root.querySelector('#palmAtlasStage'),
            imgEl: root.querySelector('#palmAtlasImg'),
            svgEl: root.querySelector('#palmAtlasSvg'),
            legendEl: root.querySelector('#palmAtlasLegend'),
            calloutEl: root.querySelector('#palmAtlasCallout'),
            onSelectFeature: (feat) => this.handleFeatureSelected(feat.feature_id, feat.section_key),
        });

        this.bindViewerControls();
        this.bindResultActions();

        if (this.mode === 'result' && this.initialReportData) {
            this.renderReport(this.initialReportData);
        } else {
            this.bindTabs();
            this.bindProfileSelector();
            this.bindUploadAndCamera();
            this.restoreDraftState().finally(() => {
                this.loadEntitlement();
            });
            if (this.demoData) {
                this.renderReport(this.demoData);
            }
        }

        window.addEventListener('pagehide', () => {
            this.stopCamera();
            this.closeFullRitual();
        });
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) this.stopCamera();
        });
        document.addEventListener(
            'keydown',
            (e) => {
                if (this.isAnalyzing) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            },
            true
        );
    }

    parseJsonScript(id) {
        const el = document.getElementById(id);
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || '{}');
        } catch {
            return null;
        }
    }

    bindResultActions() {
        this.root.querySelector('#palmPrintBtn')?.addEventListener('click', () => window.print());
    }

    isProfileComplete() {
        return Boolean(this.userProfile.gender && this.userProfile.dominant_hand);
    }

    openDraftDb() {
        return new Promise((resolve, reject) => {
            if (typeof window.indexedDB === 'undefined') {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            const req = window.indexedDB.open(PALM_DRAFT_DB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(PALM_DRAFT_STORE_NAME)) {
                    db.createObjectStore(PALM_DRAFT_STORE_NAME);
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error || new Error('IndexedDB open failed'));
        });
    }

    saveDraftProfile() {
        try {
            const payload = {
                gender: this.userProfile.gender || null,
                dominant_hand: this.userProfile.dominant_hand || null,
                savedAt: Date.now(),
            };
            window.localStorage.setItem(PALM_DRAFT_STORAGE_KEY, JSON.stringify(payload));
        } catch {
            // Ignore storage errors (private mode / quota)
        }
    }

    async saveDraftFile(file) {
        if (!file) return;
        try {
            const db = await this.openDraftDb();
            await new Promise((resolve, reject) => {
                const tx = db.transaction(PALM_DRAFT_STORE_NAME, 'readwrite');
                tx.objectStore(PALM_DRAFT_STORE_NAME).put(
                    {
                        file,
                        fileName: file.name || 'palm-photo.jpg',
                        fileType: file.type || 'image/jpeg',
                        savedAt: Date.now(),
                    },
                    PALM_DRAFT_RECORD_KEY
                );
                tx.oncomplete = () => resolve();
                tx.onerror = () => reject(tx.error);
            });
            db.close();
        } catch {
            // Ignore IndexedDB errors gracefully
        }
    }

    async clearDraftFile() {
        try {
            const db = await this.openDraftDb();
            await new Promise((resolve, reject) => {
                const tx = db.transaction(PALM_DRAFT_STORE_NAME, 'readwrite');
                tx.objectStore(PALM_DRAFT_STORE_NAME).delete(PALM_DRAFT_RECORD_KEY);
                tx.oncomplete = () => resolve();
                tx.onerror = () => reject(tx.error);
            });
            db.close();
        } catch {
            // Ignore IndexedDB errors
        }
    }

    async clearDraftState() {
        try {
            window.localStorage.removeItem(PALM_DRAFT_STORAGE_KEY);
        } catch {
            // Ignore storage errors
        }
        await this.clearDraftFile();
    }

    async restoreDraftState() {
        try {
            const raw = window.localStorage.getItem(PALM_DRAFT_STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object' && Date.now() - Number(parsed.savedAt || 0) < PALM_DRAFT_TTL_MS) {
                    const container = this.root.querySelector('#palmProfileSelector');
                    ['gender', 'dominant_hand'].forEach((field) => {
                        const val = parsed[field];
                        if (!val || !container) return;
                        const btn = container.querySelector(`[data-palm-field="${field}"][data-palm-value="${val}"]`);
                        if (!btn) return;
                        this.userProfile[field] = val;
                        container.querySelectorAll(`[data-palm-field="${field}"]`).forEach((b) => {
                            const selected = b === btn;
                            b.classList.toggle('is-selected', selected);
                            b.setAttribute('aria-pressed', selected ? 'true' : 'false');
                        });
                    });
                    this.updateProfileHint();
                } else {
                    window.localStorage.removeItem(PALM_DRAFT_STORAGE_KEY);
                }
            }
        } catch {
            // Ignore malformed draft
        }

        try {
            const db = await this.openDraftDb();
            const record = await new Promise((resolve, reject) => {
                const tx = db.transaction(PALM_DRAFT_STORE_NAME, 'readonly');
                const req = tx.objectStore(PALM_DRAFT_STORE_NAME).get(PALM_DRAFT_RECORD_KEY);
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => reject(req.error);
            });
            db.close();

            if (record?.file && Date.now() - Number(record.savedAt || 0) < PALM_DRAFT_TTL_MS) {
                const restoredFile =
                    record.file instanceof File
                        ? record.file
                        : new File([record.file], record.fileName || 'palm-photo.jpg', {
                              type: record.fileType || record.file.type || 'image/jpeg',
                          });
                this.handleFileSelection(restoredFile, { skipSave: true });
            } else if (record) {
                await this.clearDraftFile();
            }
        } catch {
            // Ignore IndexedDB errors
        }
    }

    bindProfileSelector() {
        const container = this.root.querySelector('#palmProfileSelector');
        if (!container) return;

        container.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-palm-field]');
            if (!btn) return;
            const field = btn.dataset.palmField;
            const value = btn.dataset.palmValue;
            if (!field || !value) return;

            this.userProfile[field] = value;
            container.querySelectorAll(`[data-palm-field="${field}"]`).forEach((b) => {
                const selected = b === btn;
                b.classList.toggle('is-selected', selected);
                b.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });

            this.saveDraftProfile();
            this.updateProfileHint();
            this.clearAlert();
            this.renderEntitlementBar();
        });
    }

    updateProfileHint() {
        const hint = this.root.querySelector('#palmProfileHint');
        if (!hint) return;

        const { gender, dominant_hand: dom } = this.userProfile;
        if (!gender || !dom) {
            hint.classList.remove('is-ready');
            const missing = [];
            if (!gender) missing.push('Giới tính');
            if (!dom) missing.push('Tay thuận');
            hint.textContent = `Bạn còn thiếu: ${missing.join(', ')}. Vui lòng chọn đủ cả 2 mục trước khi phân tích.`;
            return;
        }

        const genderVi = gender === 'female' ? 'Nữ' : 'Nam';
        const domVi = dom === 'left' ? 'Thuận tay trái' : 'Thuận tay phải';
        const easternPrimaryHand = gender === 'female' ? 'tay phải' : 'tay trái';

        hint.classList.add('is-ready');
        hint.textContent = `Đã chọn: ${genderVi} · ${domVi}. AI sẽ tự nhận diện bàn tay trái/phải từ ảnh chụp (với ${genderVi} giới, ${easternPrimaryHand} là Tay Tiên thiên theo Nam tả nữ hữu).`;
    }

    bindTabs() {
        const tabs = Array.from(this.root.querySelectorAll('[data-palm-tab]'));
        const panels = Array.from(this.root.querySelectorAll('[data-palm-panel]'));

        this.switchTab = (tabName) => {
            tabs.forEach((btn) => btn.classList.toggle('is-active', btn.dataset.palmTab === tabName));
            panels.forEach((panel) => panel.classList.toggle('is-active', panel.dataset.palmPanel === tabName));
            if (tabName === 'history') {
                this.loadHistory();
            }
            if (tabName !== 'analyze') {
                this.stopCamera();
            }
        };

        tabs.forEach((btn) => {
            btn.addEventListener('click', () => this.switchTab(btn.dataset.palmTab));
        });

        this.root.querySelector('#palmHeroCameraBtn')?.addEventListener('click', () => {
            this.switchTab('analyze');
            this.root.querySelector('#palmWorkspace')?.scrollIntoView({ behavior: 'smooth' });
            this.startCamera();
        });

        this.root.querySelector('#palmHeroUploadBtn')?.addEventListener('click', () => {
            this.switchTab('analyze');
            this.root.querySelector('#palmWorkspace')?.scrollIntoView({ behavior: 'smooth' });
            this.root.querySelector('#palmFileInput')?.click();
        });

        this.root.querySelector('#palmHeroDemoBtn')?.addEventListener('click', () => {
            this.switchTab('report');
            if (this.demoData) this.renderReport(this.demoData);
            this.root.querySelector('#palmWorkspace')?.scrollIntoView({ behavior: 'smooth' });
        });
    }

    async loadEntitlement() {
        try {
            const res = await fetch(this.endpoints.entitlement, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            if (!res.ok && (json?.error?.account_banned || json?.error?.code === 'ACCOUNT_SUSPENDED')) {
                this.handleAccountSuspended(json.error);
                return;
            }
            if (json?.success && json.data) {
                this.entitlement = json.data;
                this.renderEntitlementBar();
            }
        } catch {
            // Silent fallback
        }
    }

    handleAccountSuspended(errorPayload) {
        clearInterval(this.cooldownTimer);
        this.stopCamera();
        this.setUploadLocked(true);
        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Tài khoản đang tạm ngừng';
        }
        const msg =
            errorPayload?.message ||
            'Tài khoản của bạn hiện đang tạm ngừng truy cập để đảm bảo chất lượng dịch vụ. Vui lòng liên hệ quản trị viên hoặc gửi email tới support@mayhen.vn để được hỗ trợ.';
        this.showAlert(msg);

        const redirectUrl = errorPayload?.redirect_url || '/dang-nhap';
        window.setTimeout(() => {
            window.location.assign(redirectUrl);
        }, 3800);
    }

    setUploadLocked(locked) {
        const dropzone = this.root.querySelector('#palmDropzone');
        const fileInput = this.root.querySelector('#palmFileInput');
        const openCamBtn = this.root.querySelector('#palmOpenCameraBtn');
        if (dropzone) {
            dropzone.classList.toggle('is-locked', locked);
            dropzone.setAttribute('aria-disabled', locked ? 'true' : 'false');
        }
        if (fileInput) fileInput.disabled = locked;
        if (openCamBtn) openCamBtn.disabled = locked;
        if (locked) this.stopCamera();
    }

    isUploadLocked() {
        return Number(this.entitlement?.cooldown_remaining_seconds || 0) > 0;
    }

    renderEntitlementBar() {
        const bar = this.root.querySelector('#palmEntitlementBar');
        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');
        if (!bar || !this.entitlement) return;

        while (bar.firstChild) bar.removeChild(bar.firstChild);
        const e = this.entitlement;
        const waitSec = Number(e.cooldown_remaining_seconds || 0);

        bar.appendChild(createEl('span', 'mayhen_palmistry_plan_badge', `Gói ${e.plan_label}`));

        if (e.kill_switch) {
            bar.appendChild(createEl('span', '', 'Chức năng phân tích ảnh đang tạm bảo trì. Bạn vẫn xem được thư viện kiến thức và bản mẫu.'));
        } else if (!e.authenticated) {
            bar.appendChild(createEl('span', '', 'Bạn đang ở chế độ Khách. Đăng nhập gói Premium, Plus hoặc Pro để phân tích ảnh cá nhân.'));
        } else if (e.plan_slug === 'free' || e.limit <= 0) {
            bar.appendChild(createEl('span', '', 'Tài khoản Free xem miễn phí thư viện và bản mẫu. Nâng cấp Premium, Plus hoặc Pro để phân tích ảnh riêng.'));
        } else {
            const periodText = e.period_type === 'plan_period' ? 'toàn kỳ gói' : 'hôm nay';
            bar.appendChild(createEl('span', '', `Còn ${e.remaining}/${e.limit} lượt (${periodText})`));
            if (waitSec > 0) {
                const cdSpan = createEl('span', '', `Vui lòng chờ: ${formatSeconds(waitSec)}`);
                cdSpan.id = 'palmCooldownText';
                bar.appendChild(cdSpan);
                this.startCooldownTicker(waitSec);
            } else {
                clearInterval(this.cooldownTimer);
            }
        }

        this.setUploadLocked(waitSec > 0);

        if (submitBtn) {
            if (!e.authenticated) {
                submitBtn.dataset.action = 'login';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Đăng nhập để phân tích';
            } else if (waitSec > 0) {
                submitBtn.dataset.action = 'analyze';
                submitBtn.disabled = true;
                submitBtn.textContent = `Vui lòng chờ ${formatSeconds(waitSec)}`;
            } else {
                submitBtn.dataset.action = 'analyze';
                submitBtn.textContent = 'Bắt đầu phân tích chuyên sâu';
                submitBtn.disabled = !e.can_analyze || !this.selectedFile || !this.isProfileComplete();
            }
        }
    }

    startCooldownTicker(seconds) {
        clearInterval(this.cooldownTimer);
        let rem = seconds;
        this.cooldownTimer = setInterval(() => {
            rem -= 1;
            const el = this.root.querySelector('#palmCooldownText');
            const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');
            if (rem <= 0) {
                clearInterval(this.cooldownTimer);
                if (this.entitlement) this.entitlement.cooldown_remaining_seconds = 0;
                this.loadEntitlement();
                return;
            }
            const formatted = formatSeconds(rem);
            if (el) el.textContent = `Vui lòng chờ: ${formatted}`;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = `Vui lòng chờ ${formatted}`;
            }
        }, 1000);
    }

    bindUploadAndCamera() {
        const dropzone = this.root.querySelector('#palmDropzone');
        const fileInput = this.root.querySelector('#palmFileInput');
        const openCamBtn = this.root.querySelector('#palmOpenCameraBtn');
        const closeCamBtn = this.root.querySelector('#palmCloseCameraBtn');
        const snapBtn = this.root.querySelector('#palmCapturePhotoBtn');
        const clearBtn = this.root.querySelector('#palmClearFileBtn');
        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');

        dropzone?.addEventListener('click', () => {
            if (this.isUploadLocked()) return;
            fileInput?.click();
        });
        dropzone?.addEventListener('keydown', (e) => {
            if (this.isUploadLocked()) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput?.click();
            }
        });
        dropzone?.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (this.isUploadLocked()) return;
            dropzone.classList.add('is-dragover');
        });
        dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
        dropzone?.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            if (this.isUploadLocked()) return;
            const files = e.dataTransfer?.files;
            if (!files || files.length === 0) return;
            if (files.length > 1) {
                this.showAlert('Mỗi lượt chỉ chấp nhận đúng một ảnh bàn tay.');
                return;
            }
            this.handleFileSelection(files[0]);
        });

        fileInput?.addEventListener('change', () => {
            if (!fileInput.files || fileInput.files.length === 0) return;
            if (fileInput.files.length > 1) {
                this.showAlert('Mỗi lượt chỉ chấp nhận đúng một ảnh bàn tay.');
                fileInput.value = '';
                return;
            }
            this.handleFileSelection(fileInput.files[0]);
        });

        openCamBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            this.startCamera();
        });
        closeCamBtn?.addEventListener('click', () => this.stopCamera());
        snapBtn?.addEventListener('click', () => this.captureFromCamera());

        clearBtn?.addEventListener('click', () => {
            this.selectedFile = null;
            if (fileInput) fileInput.value = '';
            this.root.querySelector('#palmPreviewWrap')?.classList.remove('is-visible');
            this.clearAlert();
            this.clearDraftFile();
            this.renderEntitlementBar();
        });

        submitBtn?.addEventListener('click', () => this.submitAnalysis());
    }

    handleFileSelection(file, options = {}) {
        this.clearAlert();
        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowed.includes(file.type)) {
            this.showAlert('Chỉ hỗ trợ ảnh tĩnh định dạng JPEG, PNG hoặc WebP.');
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            this.showAlert('Ảnh vượt quá dung lượng tối đa 10 MB.');
            return;
        }

        const readerUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            const minEdge = Math.min(img.naturalWidth, img.naturalHeight);
            const badges = this.root.querySelector('#palmPrecheckBadges');
            const previewWrap = this.root.querySelector('#palmPreviewWrap');
            const previewImg = this.root.querySelector('#palmPreviewImg');

            if (previewImg) previewImg.src = readerUrl;
            previewWrap?.classList.add('is-visible');

            if (badges) {
                while (badges.firstChild) badges.removeChild(badges.firstChild);
                const resOk = minEdge >= 720;
                badges.appendChild(
                    createEl('span', `mayhen_palmistry_precheck_badge ${resOk ? '' : 'is-warn'}`, `Độ phân giải: ${img.naturalWidth}×${img.naturalHeight}px`)
                );

                const metrics = this.runClientPrecheck(img);
                badges.appendChild(
                    createEl('span', `mayhen_palmistry_precheck_badge ${metrics.lightOk ? '' : 'is-warn'}`, metrics.lightOk ? 'Ánh sáng đạt sơ bộ' : 'Cảnh báo ánh sáng yếu/gắt')
                );
                badges.appendChild(
                    createEl('span', `mayhen_palmistry_precheck_badge ${metrics.sharpOk ? '' : 'is-warn'}`, metrics.sharpOk ? 'Độ nét đạt sơ bộ' : 'Ảnh có dấu hiệu hơi mờ')
                );
            }

            if (minEdge < 720) {
                this.selectedFile = null;
                this.clearDraftFile();
                this.showAlert('Ảnh có cạnh ngắn dưới 720px, chưa đủ rõ các đường chỉ tay. Vui lòng chụp lại gần hơn.');
            } else {
                this.selectedFile = file;
                if (!options.skipSave) {
                    this.saveDraftFile(file);
                }
            }
            this.renderEntitlementBar();
        };
        img.onerror = () => {
            URL.revokeObjectURL(readerUrl);
            this.showAlert('Không thể đọc tệp ảnh này. Vui lòng chọn ảnh khác.');
        };
        img.src = readerUrl;
    }

    runClientPrecheck(img) {
        const c = document.createElement('canvas');
        const w = 160;
        const h = Math.max(80, Math.round((img.naturalHeight / Math.max(1, img.naturalWidth)) * w));
        c.width = w;
        c.height = h;
        const ctx = c.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);
        const data = ctx.getImageData(Math.round(w * 0.2), Math.round(h * 0.2), Math.round(w * 0.6), Math.round(h * 0.6)).data;

        let sum = 0;
        let grad = 0;
        const count = data.length / 4;
        for (let i = 0; i < data.length; i += 4) {
            const l = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
            sum += l;
            if (i >= 4) {
                const prev = 0.299 * data[i - 4] + 0.587 * data[i - 3] + 0.114 * data[i - 2];
                grad += Math.abs(l - prev);
            }
        }
        const mean = sum / Math.max(1, count);
        const meanGrad = grad / Math.max(1, count);
        return {
            lightOk: mean >= 48 && mean <= 222,
            sharpOk: meanGrad >= 3.2,
        };
    }

    async startCamera() {
        this.clearAlert();
        if (!navigator.mediaDevices?.getUserMedia) {
            this.showAlert('Trình duyệt không hỗ trợ mở camera trực tiếp. Vui lòng dùng nút Chọn ảnh từ thiết bị.');
            return;
        }
        try {
            this.cameraStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1440 }, height: { ideal: 1920 } },
                audio: false,
            });
            const video = this.root.querySelector('#palmCameraVideo');
            const box = this.root.querySelector('#palmCameraBox');
            if (video) {
                video.srcObject = this.cameraStream;
                await video.play();
            }
            box?.classList.add('is-visible');
            this.startCameraMeter();
        } catch {
            this.showAlert('Không thể truy cập camera (chưa cấp quyền hoặc thiếu thiết bị). Bạn vẫn có thể tải ảnh có sẵn.');
        }
    }

    startCameraMeter() {
        clearInterval(this.cameraMeterTimer);
        const video = this.root.querySelector('#palmCameraVideo');
        const meter = this.root.querySelector('#palmCameraMeter');
        const c = document.createElement('canvas');
        c.width = 96;
        c.height = 96;
        const ctx = c.getContext('2d');

        this.cameraMeterTimer = setInterval(() => {
            if (!video || video.readyState < 2 || !meter) return;
            ctx.drawImage(video, 0, 0, 96, 96);
            const data = ctx.getImageData(24, 24, 48, 48).data;
            let sum = 0;
            for (let i = 0; i < data.length; i += 4) {
                sum += 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
            }
            const luma = sum / (data.length / 4);
            if (luma < 52) meter.textContent = 'Ánh sáng hơi tối — hãy đưa tay ra nơi sáng đều hơn.';
            else if (luma > 220) meter.textContent = 'Ánh sáng hơi gắt — tránh ánh đèn chiếu thẳng vào tay.';
            else meter.textContent = 'Ánh sáng ổn định — giữ yên lòng bàn tay và bấm Chụp ảnh.';
        }, 550);
    }

    stopCamera() {
        clearInterval(this.cameraMeterTimer);
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach((t) => t.stop());
            this.cameraStream = null;
        }
        const video = this.root.querySelector('#palmCameraVideo');
        if (video) video.srcObject = null;
        this.root.querySelector('#palmCameraBox')?.classList.remove('is-visible');
    }

    captureFromCamera() {
        const video = this.root.querySelector('#palmCameraVideo');
        if (!video || video.videoWidth < 100) return;

        const c = document.createElement('canvas');
        c.width = video.videoWidth;
        c.height = video.videoHeight;
        c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);

        c.toBlob(
            (blob) => {
                if (!blob) return;
                const file = new File([blob], `ban-tay-${Date.now()}.jpg`, { type: 'image/jpeg' });
                this.stopCamera();
                this.handleFileSelection(file);
            },
            'image/jpeg',
            0.92
        );
    }

    // ---------- FULL-SCREEN LOCKED RITUAL CHAMBER (Pure Lightweight CSS/SVG) ----------
    openFullRitual() {
        const overlay = this.root.querySelector('#palmFullRitualOverlay');
        if (!overlay) return;

        this.isAnalyzing = true;
        document.documentElement.classList.add('mayhen_palmistry_scroll_lock');
        document.body.classList.add('mayhen_palmistry_scroll_lock');
        overlay.classList.add('is-active');
        overlay.setAttribute('aria-hidden', 'false');

        let currentStep = 0;
        this.updateRitualStep(0);
        clearInterval(this.ritualStepTimer);
        this.ritualStepTimer = setInterval(() => {
            if (currentStep < 4) {
                currentStep += 1;
                this.updateRitualStep(currentStep);
            }
        }, 12000);

        let qIdx = 0;
        const quoteEl = this.root.querySelector('#palmRitualQuote');
        clearInterval(this.ritualQuoteTimer);
        this.ritualQuoteTimer = setInterval(() => {
            qIdx = (qIdx + 1) % RITUAL_QUOTES.length;
            if (quoteEl) quoteEl.textContent = RITUAL_QUOTES[qIdx];
        }, 6500);
    }

    updateRitualStep(stepIdx, customStatusText = null) {
        const statusEl = this.root.querySelector('#palmRitualStatus');
        const list = this.root.querySelectorAll('#palmRitualSteps li');
        list.forEach((li, idx) => {
            li.classList.toggle('is-done', idx < stepIdx);
            li.classList.toggle('is-active', idx === stepIdx);
        });
        if (statusEl) {
            statusEl.textContent = customStatusText || RITUAL_STAGE_LABELS[stepIdx] || RITUAL_STAGE_LABELS[0];
        }
    }

    closeFullRitual() {
        this.isAnalyzing = false;
        clearInterval(this.ritualStepTimer);
        clearInterval(this.ritualQuoteTimer);
        document.documentElement.classList.remove('mayhen_palmistry_scroll_lock');
        document.body.classList.remove('mayhen_palmistry_scroll_lock');
        const overlay = this.root.querySelector('#palmFullRitualOverlay');
        if (overlay) {
            overlay.classList.remove('is-active');
            overlay.setAttribute('aria-hidden', 'true');
        }
    }

    async submitAnalysis() {
        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');
        if (this.isAnalyzing) return;

        if ((this.entitlement && !this.entitlement.authenticated) || submitBtn?.dataset.action === 'login') {
            this.saveDraftProfile();
            if (this.selectedFile) {
                await this.saveDraftFile(this.selectedFile);
            }
            const returnUrl = `${window.location.pathname}${window.location.search}#palmWorkspace`;
            const loginUrl = new URL(this.endpoints.login, window.location.origin);
            loginUrl.searchParams.set('redirect', returnUrl);
            window.location.assign(loginUrl.toString());
            return;
        }

        if (!this.isProfileComplete()) {
            this.showAlert('Vui lòng chọn đủ Giới tính (Nam/Nữ) và Tay thuận trước khi phân tích.');
            return;
        }
        if (!this.selectedFile) {
            this.showAlert('Vui lòng chọn hoặc chụp một ảnh lòng bàn tay.');
            return;
        }
        this.clearAlert();

        if (submitBtn) submitBtn.disabled = true;

        this.openFullRitual();

        const formData = new FormData();
        formData.append('image', this.selectedFile);
        formData.append('gender', this.userProfile.gender);
        formData.append('dominant_hand', this.userProfile.dominant_hand);
        const idempKey = `palm_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
        formData.append('idempotency_key', idempKey);

        try {
            const res = await fetch(this.endpoints.store, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                    'X-Idempotency-Key': idempKey,
                },
                body: formData,
            });

            const rawText = await res.text();
            let json = null;
            try {
                json = rawText ? JSON.parse(rawText) : null;
            } catch {
                json = null;
            }

            if (!res.ok || !json?.success) {
                if (!json && [502, 504, 524].includes(res.status)) {
                    await this.loadEntitlement();
                    if (this.entitlement?.active_request_uuid) {
                        this.startPolling(this.entitlement.active_request_uuid);
                        return;
                    }
                }

                this.closeFullRitual();
                if (json?.error?.account_banned || json?.error?.code === 'ACCOUNT_SUSPENDED') {
                    this.handleAccountSuspended(json.error);
                    return;
                }
                if (json?.error?.entitlement) {
                    this.entitlement = json.error.entitlement;
                    this.renderEntitlementBar();
                } else {
                    this.loadEntitlement();
                }

                let errorMsg = json?.error?.message || json?.message;
                if (!errorMsg) {
                    if (res.status === 419) {
                        errorMsg = 'Phiên làm việc đã hết hạn (HTTP 419). Vui lòng tải lại trang rồi thử lại.';
                    } else if (res.status === 413) {
                        errorMsg = 'Ảnh tải lên vượt quá giới hạn dung lượng máy chủ (HTTP 413). Vui lòng chọn ảnh nhẹ hơn.';
                    } else if ([502, 504, 524].includes(res.status)) {
                        errorMsg = `Máy chủ xử lý quá thời gian chờ HTTP (${res.status}). Vui lòng kiểm tra mục Lịch sử sau ít phút.`;
                    } else if (!res.ok) {
                        errorMsg = `Máy chủ trả về lỗi HTTP ${res.status}. Vui lòng thử lại hoặc kiểm tra Nhật ký AI trong Admin.`;
                    } else {
                        errorMsg = 'Chưa thể phân tích ảnh lúc này. Vui lòng thử lại.';
                    }
                }
                this.showAlert(errorMsg);
                return;
            }

            const data = json.data;
            if (data.status === 'COMPLETED' && data.result_page_url) {
                await this.clearDraftState();
                this.updateRitualStep(4, 'Đã hoàn tất! Đang mở trang hồ sơ luận giải của bạn...');
                window.location.assign(data.result_page_url);
                return;
            }

            if (data.status === 'COMPLETED' && data.report_url) {
                await this.clearDraftState();
                this.closeFullRitual();
                await this.openReportByUrl(data.report_url);
                this.loadEntitlement();
            } else if (data.request_id) {
                this.startPolling(data.request_id);
            }
        } catch (err) {
            await this.loadEntitlement();
            if (this.entitlement?.active_request_uuid) {
                this.startPolling(this.entitlement.active_request_uuid);
                return;
            }
            this.closeFullRitual();
            const reason = err?.message ? ` (${err.message})` : '';
            this.showAlert(`Không thể kết nối máy chủ${reason}. Vui lòng kiểm tra mục Lịch sử hoặc thử lại.`);
        }
    }

    startPolling(uuid) {
        clearInterval(this.pollTimer);
        let consecutiveErrors = 0;
        const poll = async () => {
            try {
                const res = await fetch(`/api/palmistry/analyses/${encodeURIComponent(uuid)}/status`, {
                    headers: { Accept: 'application/json' },
                });
                const rawText = await res.text();
                let json = null;
                try {
                    json = rawText ? JSON.parse(rawText) : null;
                } catch {
                    json = null;
                }

                if (!res.ok || !json?.success || !json.data) {
                    consecutiveErrors += 1;
                    if (consecutiveErrors >= 8) {
                        clearInterval(this.pollTimer);
                        this.closeFullRitual();
                        this.showAlert(json?.error?.message || `Không thể cập nhật tiến trình phân tích (HTTP ${res.status}). Vui lòng kiểm tra mục Lịch sử.`);
                        this.loadEntitlement();
                    }
                    return;
                }

                consecutiveErrors = 0;
                const st = json.data;
                if (st.message) {
                    const statusEl = this.root.querySelector('#palmRitualStatus');
                    if (statusEl) statusEl.textContent = st.message;
                }

                if (st.status === 'COMPLETED') {
                    clearInterval(this.pollTimer);
                    await this.clearDraftState();
                    if (st.result_page_url) {
                        window.location.assign(st.result_page_url);
                        return;
                    }
                    this.closeFullRitual();
                    if (st.report_url) await this.openReportByUrl(st.report_url);
                    this.loadEntitlement();
                } else if (['REJECTED', 'FAILED', 'CANCELLED', 'EXPIRED'].includes(st.status)) {
                    clearInterval(this.pollTimer);
                    this.closeFullRitual();
                    this.showAlert(st.message || 'Không thể hoàn thành phân tích.');
                    this.loadEntitlement();
                }
            } catch {
                // Keep polling safely
            }
        };

        poll();
        this.pollTimer = setInterval(poll, 2500);
    }

    async openReportByUrl(url) {
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            if (!res.ok || !json?.success) {
                this.showAlert(json?.error?.message || 'Không thể mở báo cáo.');
                return;
            }
            this.renderReport(json.data);
            if (this.switchTab) this.switchTab('report');
        } catch {
            this.showAlert('Không thể tải dữ liệu báo cáo lúc này.');
        }
    }

    bindViewerControls() {
        this.root.querySelector('#palmZoomInBtn')?.addEventListener('click', () => {
            this.atlas2d.setZoom(this.atlas2d.scale + 0.25);
        });
        this.root.querySelector('#palmZoomOutBtn')?.addEventListener('click', () => {
            this.atlas2d.setZoom(this.atlas2d.scale - 0.25);
        });
        this.root.querySelector('#palmResetViewBtn')?.addEventListener('click', () => {
            this.atlas2d.resetView();
        });

        const compareBtn = this.root.querySelector('#palmCompareOverlayBtn');
        compareBtn?.addEventListener('click', () => {
            const next = !this.atlas2d.showOverlay;
            this.atlas2d.toggleOverlay(next);
            compareBtn.textContent = next ? 'Ẩn nét vẽ' : 'Hiện nét vẽ';
        });
    }

    renderReport(payload) {
        if (!payload) return;
        this.currentReport = payload;

        const titleEl = this.root.querySelector('#palmReportTitle');
        const metaEl = this.root.querySelector('#palmReportMeta');
        const summaryEl = this.root.querySelector('#palmReportSummary');
        const factsEl = this.root.querySelector('#palmFixedFactsList');
        const tocEl = this.root.querySelector('#palmReportToc');
        const chaptersEl = this.root.querySelector('#palmReportChapters');
        const topicsEl = this.root.querySelector('#palmReflectionTopics');

        const handednessVi = payload.handedness === 'RIGHT' ? 'Bàn tay phải' : payload.handedness === 'LEFT' ? 'Bàn tay trái' : 'Bàn tay cá nhân';
        if (titleEl && this.mode !== 'result') {
            titleEl.textContent = payload.is_demo ? 'Sổ Luận Giải Bàn Tay (Bản Mẫu Minh Họa)' : 'Sổ Luận Giải Dấu Ấn Bàn Tay Cá Nhân';
        }
        if (metaEl) {
            metaEl.textContent = `${payload.created_at || ''} · ${handednessVi}`;
        }

        this.atlas2d.render(payload.overlay, payload.image_url, Boolean(payload.is_demo));

        const report = payload.display?.report || {};
        if (summaryEl) summaryEl.textContent = report.summary || '';

        if (factsEl) {
            while (factsEl.firstChild) factsEl.removeChild(factsEl.firstChild);
            (payload.display?.fixed_facts || []).forEach((fact) => {
                // Strip any legacy internal code like (F001) or English enum if opening an old saved report
                const cleanFact = String(fact)
                    .replace(/\s*\(F\d+\)/g, '')
                    .replace(/\bquan sát mức CLEAR\b/gi, 'hiện rõ nét trên ảnh')
                    .replace(/\bquan sát mức PARTIAL\b/gi, 'hiện rõ một phần trên ảnh');
                factsEl.appendChild(createEl('li', '', cleanFact));
            });
        }

        const rulesIndex = payload.display?.approved_rules_index || {};

        if (tocEl) while (tocEl.firstChild) tocEl.removeChild(tocEl.firstChild);
        if (chaptersEl) while (chaptersEl.firstChild) chaptersEl.removeChild(chaptersEl.firstChild);

        (report.sections || []).forEach((sec, idx) => {
            const secId = `palm-sec-${sec.section_key}`;
            const roman = ROMAN_NUMERALS[idx] || String(idx + 1);
            const titleText = `${roman}. ${sec.title_vi || sec.section_key}`;

            if (tocEl) {
                const li = document.createElement('li');
                const btn = createEl('button', 'mayhen_palmistry_toc_btn', titleText);
                btn.type = 'button';
                btn.dataset.tocSection = sec.section_key;
                btn.addEventListener('click', () => {
                    this.highlightSection(sec.section_key, true);
                    if (Array.isArray(sec.feature_ids) && sec.feature_ids[0]) {
                        this.atlas2d.selectFeature(sec.feature_ids[0], false);
                    }
                });
                li.appendChild(btn);
                tocEl.appendChild(li);
            }

            if (chaptersEl) {
                const card = createEl('article', 'mayhen_palmistry_chapter');
                card.id = secId;
                card.dataset.sectionKey = sec.section_key;

                const head = createEl('div', 'mayhen_palmistry_chapter_head');
                head.appendChild(createEl('h3', 'mayhen_palmistry_chapter_title', titleText));

                const statusLabel = sec.status === 'SUPPORTED' ? 'Nhìn rõ trên ảnh' : sec.status === 'PARTIAL' ? 'Nhìn rõ một phần' : 'Chưa rõ trên ảnh';
                const statusClass = sec.status === 'SUPPORTED' ? '' : sec.status === 'PARTIAL' ? 'is-partial' : 'is-insufficient';
                head.appendChild(createEl('span', `mayhen_palmistry_status_pill ${statusClass}`, statusLabel));
                card.appendChild(head);

                if (sec.observation) {
                    const obsBox = createEl('p', 'mayhen_palmistry_observation_box');
                    obsBox.appendChild(createEl('strong', '', 'Nhìn thấy trên tay bạn: '));
                    obsBox.appendChild(document.createTextNode(String(sec.observation).replace(/\s*\(F\d+\)/g, '')));
                    card.appendChild(obsBox);
                }

                (sec.interpretation || []).forEach((p) => {
                    card.appendChild(createEl('p', 'mayhen_palmistry_chapter_para', String(p).replace(/\s*\(F\d+\)/g, '')));
                });

                if (Array.isArray(sec.limitations) && sec.limitations.length > 0) {
                    const limBox = createEl('p', 'mayhen_palmistry_chapter_limits');
                    limBox.appendChild(createEl('strong', '', 'Lưu ý nhỏ: '));
                    limBox.appendChild(document.createTextNode(sec.limitations.join(' ')));
                    card.appendChild(limBox);
                }

                // Only show clean readable book references (ZERO Feature ID / Rule ID jargon!)
                const bookRefs = [];
                (sec.rule_ids || []).forEach((rid) => {
                    const ruleObj = rulesIndex[rid];
                    if (ruleObj?.source_title) {
                        const label = `${ruleObj.source_title}${ruleObj.source_author ? ` — ${ruleObj.source_author}` : ''}`;
                        if (!bookRefs.includes(label)) bookRefs.push(label);
                    }
                });

                if (bookRefs.length > 0) {
                    const evBtn = createEl('button', 'mayhen_palmistry_evidence_toggle', 'Xem sách tham khảo');
                    evBtn.type = 'button';
                    const evBox = createEl('div', 'mayhen_palmistry_evidence_box');
                    bookRefs.forEach((ref) => {
                        evBox.appendChild(createEl('p', '', `• ${ref}`));
                    });
                    evBtn.addEventListener('click', () => {
                        const open = evBox.classList.toggle('is-open');
                        evBtn.textContent = open ? 'Ẩn sách tham khảo' : 'Xem sách tham khảo';
                    });
                    card.appendChild(evBtn);
                    card.appendChild(evBox);
                }

                chaptersEl.appendChild(card);
            }
        });

        if (topicsEl) {
            while (topicsEl.firstChild) topicsEl.removeChild(topicsEl.firstChild);
            (report.reflection_topics || []).forEach((t) => {
                topicsEl.appendChild(createEl('li', '', t));
            });
        }
    }

    handleFeatureSelected(featureId, sectionKey) {
        this.atlas2d.selectFeature(featureId, false);
        if (sectionKey) this.highlightSection(sectionKey, true);
    }

    highlightSection(sectionKey, scrollIntoView = false) {
        this.root.querySelectorAll('.mayhen_palmistry_chapter').forEach((card) => {
            const match = card.dataset.sectionKey === sectionKey;
            card.classList.toggle('is-highlighted', match);
            if (match && scrollIntoView) {
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
        this.root.querySelectorAll('.mayhen_palmistry_toc_btn').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.tocSection === sectionKey);
        });
    }

    async loadHistory() {
        const grid = this.root.querySelector('#palmHistoryGrid');
        if (!grid) return;
        while (grid.firstChild) grid.removeChild(grid.firstChild);

        if (!this.entitlement?.authenticated) {
            grid.appendChild(createEl('p', '', 'Vui lòng đăng nhập để xem lịch sử các hồ sơ phân tích bàn tay cá nhân của bạn.'));
            return;
        }

        grid.appendChild(createEl('p', '', 'Đang tải danh sách hồ sơ...'));

        try {
            const res = await fetch(this.endpoints.history, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            while (grid.firstChild) grid.removeChild(grid.firstChild);

            const rows = Array.isArray(json?.data) ? json.data : [];
            if (rows.length === 0) {
                grid.appendChild(createEl('p', '', 'Bạn chưa có hồ sơ phân tích chỉ tay nào. Hãy tải ảnh lòng bàn tay ở tab đầu tiên.'));
                return;
            }

            rows.forEach((row) => {
                const card = createEl('article', 'mayhen_palmistry_history_card');
                const head = createEl('div', 'mayhen_palmistry_history_head');

                if (row.thumbnail_url) {
                    const img = createEl('img', 'mayhen_palmistry_history_thumb');
                    img.src = row.thumbnail_url;
                    img.alt = 'Ảnh thu nhỏ bàn tay đã phân tích';
                    img.loading = 'lazy';
                    head.appendChild(img);
                }

                const meta = createEl('div');
                const handVi = row.handedness === 'RIGHT' ? 'Bàn tay phải' : row.handedness === 'LEFT' ? 'Bàn tay trái' : 'Hồ sơ bàn tay';
                meta.appendChild(createEl('strong', '', `${handVi} · ${row.created_at || ''}`));
                meta.appendChild(createEl('div', 'mayhen_palmistry_report_meta', row.has_report ? 'Đã hoàn thành' : `Trạng thái: ${row.status}`));
                head.appendChild(meta);
                card.appendChild(head);

                if (row.summary) {
                    card.appendChild(createEl('p', 'mayhen_palmistry_history_summary', String(row.summary).slice(0, 170)));
                } else if (row.error_message) {
                    card.appendChild(createEl('p', 'mayhen_palmistry_history_summary', row.error_message));
                }

                const actions = createEl('div', 'mayhen_palmistry_history_actions');
                if (row.has_report && row.result_page_url) {
                    const openLink = createEl('a', 'mayhen_palmistry_btn mayhen_palmistry_btn--primary', 'Mở bài luận đầy đủ');
                    openLink.href = row.result_page_url;
                    actions.appendChild(openLink);
                }

                card.appendChild(actions);
                grid.appendChild(card);
            });
        } catch {
            while (grid.firstChild) grid.removeChild(grid.firstChild);
            grid.appendChild(createEl('p', '', 'Không thể tải lịch sử lúc này.'));
        }
    }

    async deleteHistoryItem(uuid) {
        if (!window.confirm('Xóa vĩnh viễn ảnh và hồ sơ phân tích này? Lưu ý: thao tác xóa không hoàn lại lượt sử dụng đã tiêu thụ.')) {
            return;
        }
        try {
            const res = await fetch(`/api/palmistry/analyses/${encodeURIComponent(uuid)}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf },
            });
            if (res.ok) {
                this.loadHistory();
            }
        } catch {
            // Silent
        }
    }

    showAlert(message) {
        const el = this.root.querySelector('#palmErrorAlert');
        if (!el) return;
        el.textContent = String(message || 'Đã xảy ra lỗi.');
        el.classList.add('is-visible');
    }

    clearAlert() {
        const el = this.root.querySelector('#palmErrorAlert');
        if (!el) return;
        el.textContent = '';
        el.classList.remove('is-visible');
    }
}

function boot() {
    const root = document.getElementById('mayhenPalmistryApp');
    if (root) {
        new PalmistryApp(root);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
