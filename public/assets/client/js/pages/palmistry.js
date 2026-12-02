/**
 * Mây Hẹn – The Art of Palmistry ("Dấu Ấn Bàn Tay")
 * Main Pure Vanilla ES Module Controller
 * - Supports both /xem-chi-tay (upload, camera, full-screen locked 3D ritual, demo, history)
 *   and /xem-chi-tay/ket-qua/{uuid} (dedicated luxury full-page dossier)
 * - Zero external libraries, zero innerHTML with AI content (100% safe DOM API & textContent)
 */

import { PalmistryAtlas2D } from './palmistry-atlas-2d.js';

const ROMAN_NUMERALS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV', 'XVI', 'XVII'];

const RITUAL_QUOTES = [
    '“Lòng bàn tay không định đoạt sẵn số phận — đó là tấm gương phản chiếu nhịp sống, thói quen và cách bạn chọn bước đi mỗi ngày.”',
    '“Tam Tài Văn trong cổ thư Á Đông nhắc ta nhìn đời sống bằng sự cân bằng giữa Thiên (cảm xúc), Nhân (tư duy) và Địa (nội lực bền bỉ).”',
    '“Trong nghệ thuật xem chỉ tay chuẩn mực, trung thực về những vùng chưa đủ dữ liệu luôn quan trọng hơn mọi lời phán đoán hoa mỹ.”',
    '“Mọi đường chỉ tay đang được đối chiếu song song giữa bản đồ giải phẫu 2D, trường phái Cheiro/Benham và cổ thư Á Đông đã kiểm duyệt.”',
];

const RITUAL_STAGE_LABELS = [
    'Đang chuẩn hóa ảnh sạch và tách 100% metadata EXIF/GPS...',
    'AI Vision đang quét cấu trúc giải phẫu và các đường chỉ chính...',
    'Thuật toán CV đang bám rãnh nếp tay thật và khóa Canonical Data...',
    'Đang đối chiếu thư tịch Đông – Tây và biên soạn sổ luận giải chuyên sâu...',
    'Đang kiểm duyệt 15 lớp bảo mật và hoàn thiện hồ sơ độc bản của bạn...',
];

function createEl(tag, className = '', text = null) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== null) el.textContent = String(text);
    return el;
}

function formatSeconds(sec) {
    const s = Math.max(0, Math.floor(sec));
    const m = Math.floor(s / 60);
    const r = s % 60;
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
        };
        this.module3dUrl = root.dataset.module3dUrl || '';
        this.demoData = this.parseJsonScript('mayhenPalmistryDemoJson');
        this.initialReportData = this.parseJsonScript('mayhenPalmistryInitialReportJson');

        this.entitlement = null;
        this.cooldownTimer = null;
        this.pollTimer = null;
        this.ritualStepTimer = null;
        this.ritualQuoteTimer = null;
        this.ritual3d = null;
        this.selectedFile = null;
        this.cameraStream = null;
        this.cameraMeterTimer = null;
        this.currentReport = null;
        this.hand3d = null;
        this.viewMode = '2d';
        this.isAnalyzing = false;

        this.atlas2d = new PalmistryAtlas2D({
            viewportEl: root.querySelector('#palmAtlasViewport'),
            stageEl: root.querySelector('#palmAtlasStage'),
            imgEl: root.querySelector('#palmAtlasImg'),
            svgEl: root.querySelector('#palmAtlasSvg'),
            legendEl: root.querySelector('#palmAtlasLegend'),
            calloutEl: root.querySelector('#palmAtlasCallout'),
            onSelectFeature: (feat) => this.handleFeatureSelected(feat.feature_id, feat.section_key, '2d'),
        });

        this.bindViewerControls();
        this.bindResultActions();

        if (this.mode === 'result' && this.initialReportData) {
            this.renderReport(this.initialReportData);
        } else {
            this.bindTabs();
            this.bindUploadAndCamera();
            this.loadEntitlement();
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
        document.addEventListener('keydown', (e) => {
            if (this.isAnalyzing) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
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
        this.root.querySelector('#palmExportBtn')?.addEventListener('click', () => this.exportCurrentReport());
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
            if (json?.success && json.data) {
                this.entitlement = json.data;
                this.renderEntitlementBar();
            }
        } catch {
            // Silent fallback
        }
    }

    renderEntitlementBar() {
        const bar = this.root.querySelector('#palmEntitlementBar');
        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');
        if (!bar || !this.entitlement) return;

        while (bar.firstChild) bar.removeChild(bar.firstChild);
        const e = this.entitlement;

        bar.appendChild(createEl('span', 'mayhen_palmistry_plan_badge', `Gói ${e.plan_label}`));

        if (e.kill_switch) {
            bar.appendChild(createEl('span', '', 'Chức năng phân tích ảnh đang tạm bảo trì. Bạn vẫn xem được kiến thức và bản demo.'));
        } else if (!e.authenticated) {
            bar.appendChild(createEl('span', '', 'Bạn đang ở chế độ Khách. Đăng nhập gói Premium, Plus hoặc Pro để phân tích ảnh cá nhân.'));
        } else if (e.plan_slug === 'free' || e.limit <= 0) {
            bar.appendChild(createEl('span', '', 'Tài khoản Free xem miễn phí thư viện và bản demo 2D/3D. Nâng cấp Premium, Plus hoặc Pro để phân tích ảnh riêng.'));
        } else {
            const periodText = e.period_type === 'plan_period' ? 'toàn kỳ gói' : 'hôm nay';
            bar.appendChild(createEl('span', '', `Còn ${e.remaining}/${e.limit} lượt (${periodText})`));
            if (e.cooldown_remaining_seconds > 0) {
                const cdSpan = createEl('span', '', `Chờ lượt tiếp theo: ${formatSeconds(e.cooldown_remaining_seconds)}`);
                cdSpan.id = 'palmCooldownText';
                bar.appendChild(cdSpan);
                this.startCooldownTicker(e.cooldown_remaining_seconds);
            }
        }

        if (submitBtn) {
            submitBtn.disabled = !e.can_analyze || !this.selectedFile;
        }
    }

    startCooldownTicker(seconds) {
        clearInterval(this.cooldownTimer);
        let rem = seconds;
        this.cooldownTimer = setInterval(() => {
            rem -= 1;
            const el = this.root.querySelector('#palmCooldownText');
            if (rem <= 0) {
                clearInterval(this.cooldownTimer);
                this.loadEntitlement();
                return;
            }
            if (el) el.textContent = `Chờ lượt tiếp theo: ${formatSeconds(rem)}`;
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

        dropzone?.addEventListener('click', () => fileInput?.click());
        dropzone?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput?.click();
            }
        });
        dropzone?.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('is-dragover');
        });
        dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
        dropzone?.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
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
            this.renderEntitlementBar();
        });

        submitBtn?.addEventListener('click', () => this.submitAnalysis());
    }

    handleFileSelection(file) {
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
                const resBadge = createEl('span', `mayhen_palmistry_precheck_badge ${resOk ? '' : 'is-warn'}`, `Độ phân giải: ${img.naturalWidth}×${img.naturalHeight}px`);
                badges.appendChild(resBadge);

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
                this.showAlert('Ảnh có cạnh ngắn dưới 720px, chưa đủ chi tiết nếp chỉ tay. Vui lòng chụp lại gần hơn.');
            } else {
                this.selectedFile = file;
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

    // ---------- FULL-SCREEN LOCKED 3D RITUAL CHAMBER ----------
    async openFullRitual() {
        const overlay = this.root.querySelector('#palmFullRitualOverlay');
        if (!overlay) return;

        this.isAnalyzing = true;
        document.documentElement.classList.add('mayhen_palmistry_scroll_lock');
        document.body.classList.add('mayhen_palmistry_scroll_lock');
        overlay.classList.add('is-active');
        overlay.setAttribute('aria-hidden', 'false');

        // Start live rotating WebGL 3D Hologram Hand inside the full-screen ritual chamber
        const canvas = this.root.querySelector('#palmRitual3DCanvas');
        if (canvas && this.module3dUrl && !this.ritual3d) {
            try {
                const mod = await import(this.module3dUrl);
                this.ritual3d = new mod.PalmistryHand3D(canvas, {
                    ritualMode: true,
                    meshConfig: this.demoData?.mesh_config || { handedness: 'RIGHT', projected_lines: [] },
                });
            } catch {
                // Keep CSS 3D astrolabe rings spinning gracefully
            }
        }

        // Progressive visual ritual timeline synced with real pipeline phases
        let currentStep = 0;
        this.updateRitualStep(0);
        clearInterval(this.ritualStepTimer);
        this.ritualStepTimer = setInterval(() => {
            if (currentStep < 4) {
                currentStep += 1;
                this.updateRitualStep(currentStep);
            }
        }, 12000);

        // Rotate curated palmistry quotes every 6.5s so wait feels rich & engaging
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
        if (this.ritual3d) {
            this.ritual3d.destroy();
            this.ritual3d = null;
        }
        document.documentElement.classList.remove('mayhen_palmistry_scroll_lock');
        document.body.classList.remove('mayhen_palmistry_scroll_lock');
        const overlay = this.root.querySelector('#palmFullRitualOverlay');
        if (overlay) {
            overlay.classList.remove('is-active');
            overlay.setAttribute('aria-hidden', 'true');
        }
    }

    async submitAnalysis() {
        if (!this.selectedFile || this.isAnalyzing) return;
        this.clearAlert();

        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');
        if (submitBtn) submitBtn.disabled = true;

        await this.openFullRitual();

        const formData = new FormData();
        formData.append('image', this.selectedFile);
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

            const json = await res.json();
            if (!res.ok || !json?.success) {
                this.closeFullRitual();
                this.showAlert(json?.error?.message || 'Chưa thể phân tích ảnh lúc này. Vui lòng thử lại.');
                this.loadEntitlement();
                return;
            }

            const data = json.data;
            if (data.status === 'COMPLETED' && data.result_page_url) {
                this.updateRitualStep(4, 'Hồ sơ đã hoàn tất! Đang mở trang Dấu Ấn Bàn Tay của bạn...');
                window.location.assign(data.result_page_url);
                return;
            }

            if (data.status === 'COMPLETED' && data.report_url) {
                this.closeFullRitual();
                await this.openReportByUrl(data.report_url);
                this.loadEntitlement();
            } else if (data.request_id) {
                this.startPolling(data.request_id);
            }
        } catch {
            this.closeFullRitual();
            this.showAlert('Mất kết nối tạm thời với máy chủ. Vui lòng kiểm tra mục Lịch sử hoặc thử lại.');
            this.loadEntitlement();
        }
    }

    startPolling(uuid) {
        clearInterval(this.pollTimer);
        const poll = async () => {
            try {
                const res = await fetch(`/api/palmistry/analyses/${encodeURIComponent(uuid)}/status`, {
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json();
                if (!json?.success || !json.data) return;

                const st = json.data;
                if (st.message) {
                    const statusEl = this.root.querySelector('#palmRitualStatus');
                    if (statusEl) statusEl.textContent = st.message;
                }

                if (st.status === 'COMPLETED') {
                    clearInterval(this.pollTimer);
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
                // Continue polling safely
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
        const mode2dBtn = this.root.querySelector('#palmMode2DBtn');
        const mode3dBtn = this.root.querySelector('#palmMode3DBtn');
        const vp2d = this.root.querySelector('#palmAtlasViewport');
        const vp3d = this.root.querySelector('#palm3DViewport');
        const bar3d = this.root.querySelector('#palm3DBar');
        const autoBtn = this.root.querySelector('#palm3DAutoBtn');

        mode2dBtn?.addEventListener('click', () => {
            this.viewMode = '2d';
            mode2dBtn.classList.add('is-active');
            mode3dBtn?.classList.remove('is-active');
            if (vp2d) vp2d.style.display = 'flex';
            vp3d?.classList.remove('is-active');
            bar3d?.classList.remove('is-active');
        });

        mode3dBtn?.addEventListener('click', async () => {
            if (!this.currentReport?.mesh_config?.is_mappable) {
                this.showAlert('Chưa đủ dữ liệu ánh xạ 3D cho báo cáo này. Vui lòng quan sát trên bản đồ 2D.');
                return;
            }
            this.viewMode = '3d';
            mode3dBtn.classList.add('is-active');
            mode2dBtn?.classList.remove('is-active');
            if (vp2d) vp2d.style.display = 'none';
            vp3d?.classList.add('is-active');
            bar3d?.classList.add('is-active');
            await this.ensure3DLoaded();
        });

        this.root.querySelector('#palmZoomInBtn')?.addEventListener('click', () => {
            if (this.viewMode === '2d') this.atlas2d.setZoom(this.atlas2d.scale + 0.25);
        });
        this.root.querySelector('#palmZoomOutBtn')?.addEventListener('click', () => {
            if (this.viewMode === '2d') this.atlas2d.setZoom(this.atlas2d.scale - 0.25);
        });
        this.root.querySelector('#palmResetViewBtn')?.addEventListener('click', () => {
            if (this.viewMode === '2d') this.atlas2d.resetView();
            else this.hand3d?.resetView();
        });

        const compareBtn = this.root.querySelector('#palmCompareOverlayBtn');
        compareBtn?.addEventListener('click', () => {
            const next = !this.atlas2d.showOverlay;
            this.atlas2d.toggleOverlay(next);
            compareBtn.textContent = next ? 'Ẩn nét vẽ' : 'Hiện nét vẽ';
        });

        this.root.querySelectorAll('[data-palm-material]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.root.querySelectorAll('[data-palm-material]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                this.hand3d?.setMaterial(btn.dataset.palmMaterial);
            });
        });

        autoBtn?.addEventListener('click', () => {
            if (!this.hand3d) return;
            const next = !this.hand3d.autoRotate;
            this.hand3d.setAutoRotate(next);
            autoBtn.classList.toggle('is-active', next);
        });

        this.root.querySelector('#palm3DResetBtn')?.addEventListener('click', () => this.hand3d?.resetView());
        this.root.querySelector('#palm3DFaceBtn')?.addEventListener('click', () => this.hand3d?.focusPalmFront());
    }

    async ensure3DLoaded() {
        const canvas = this.root.querySelector('#palm3DCanvas');
        if (!canvas) return;
        if (!this.hand3d) {
            try {
                const mod = await import(this.module3dUrl);
                this.hand3d = new mod.PalmistryHand3D(canvas, {
                    meshConfig: this.currentReport?.mesh_config,
                    onSelectFeature: (feat) => this.handleFeatureSelected(feat.feature_id, feat.section_key, '3d'),
                });
                if (!this.hand3d.supported) {
                    this.showAlert('Trình duyệt hiện không bật WebGL 3D. Vui lòng quan sát trên bản đồ 2D.');
                }
            } catch {
                this.showAlert('Không thể khởi tạo mô hình 3D trên thiết bị này. Vui lòng dùng bản đồ 2D.');
                return;
            }
        } else if (this.currentReport?.mesh_config) {
            this.hand3d.loadConfig(this.currentReport.mesh_config);
        }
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
        const disclaimer3dEl = this.root.querySelector('#palm3DDisclaimer');
        const exportBtn = this.root.querySelector('#palmExportBtn');

        const handednessVi = payload.handedness === 'RIGHT' ? 'Bàn tay phải' : payload.handedness === 'LEFT' ? 'Bàn tay trái' : 'Chưa xác định phía tay';
        if (titleEl && this.mode !== 'result') {
            titleEl.textContent = payload.is_demo ? 'Sổ Dấu Ấn Bàn Tay (Bản Mẫu Minh Họa)' : 'Sổ Luận Giải Dấu Ấn Bàn Tay Cá Nhân';
        }
        if (metaEl) {
            metaEl.textContent = `${payload.created_at || ''} · ${handednessVi}${payload.version ? ` · Phiên bản v${payload.version}` : ''}`;
        }
        if (disclaimer3dEl) {
            disclaimer3dEl.textContent = payload.mesh_config?.disclaimer_vi || 'Mô hình tượng 3D mô phỏng từ một ảnh 2D, không phải bản quét 3D vật lý.';
        }

        if (exportBtn) {
            exportBtn.classList.toggle('is-visible', !payload.is_demo && Boolean(payload.can_export));
        }

        this.atlas2d.render(payload.overlay, payload.image_url, Boolean(payload.is_demo));
        if (this.hand3d && this.viewMode === '3d') {
            this.hand3d.loadConfig(payload.mesh_config);
        }

        const report = payload.display?.report || {};
        if (summaryEl) summaryEl.textContent = report.summary || '';

        if (factsEl) {
            while (factsEl.firstChild) factsEl.removeChild(factsEl.firstChild);
            (payload.display?.fixed_facts || []).forEach((fact) => {
                factsEl.appendChild(createEl('li', '', fact));
            });
        }

        const sourcesList = payload.display?.sources || [];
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
                        this.hand3d?.selectFeature(sec.feature_ids[0]);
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

                const statusLabel = sec.status === 'SUPPORTED' ? 'Đủ căn cứ hình ảnh' : sec.status === 'PARTIAL' ? 'Quan sát một phần' : 'Chưa đủ dữ liệu';
                const statusClass = sec.status === 'SUPPORTED' ? '' : sec.status === 'PARTIAL' ? 'is-partial' : 'is-insufficient';
                head.appendChild(createEl('span', `mayhen_palmistry_status_pill ${statusClass}`, statusLabel));
                card.appendChild(head);

                if (sec.observation) {
                    const obsBox = createEl('p', 'mayhen_palmistry_observation_box');
                    obsBox.appendChild(createEl('strong', '', 'Quan sát hình thái (Lớp A): '));
                    obsBox.appendChild(document.createTextNode(String(sec.observation)));
                    card.appendChild(obsBox);
                }

                (sec.interpretation || []).forEach((p) => {
                    card.appendChild(createEl('p', 'mayhen_palmistry_chapter_para', p));
                });

                if (Array.isArray(sec.limitations) && sec.limitations.length > 0) {
                    const limBox = createEl('p', 'mayhen_palmistry_chapter_limits');
                    limBox.appendChild(createEl('strong', '', 'Giới hạn & Lưu ý học thuật: '));
                    limBox.appendChild(document.createTextNode(sec.limitations.join(' ')));
                    card.appendChild(limBox);
                }

                // Evidence drawer ("Xem căn cứ")
                const evBtn = createEl('button', 'mayhen_palmistry_evidence_toggle', 'Xem căn cứ & Nguồn kiểm duyệt');
                evBtn.type = 'button';
                const evBox = createEl('div', 'mayhen_palmistry_evidence_box');

                const fids = Array.isArray(sec.feature_ids) && sec.feature_ids.length ? sec.feature_ids.join(', ') : 'Không gắn đường riêng';
                const rids = Array.isArray(sec.rule_ids) && sec.rule_ids.length ? sec.rule_ids.join(', ') : 'Quy tắc tổng quan';
                evBox.appendChild(createEl('p', '', `Mã đặc điểm hình học (Feature ID): ${fids}`));
                evBox.appendChild(createEl('p', '', `Mã quy tắc đối chiếu (Rule ID): ${rids}`));

                (sec.rule_ids || []).forEach((rid) => {
                    const ruleObj = rulesIndex[rid];
                    if (ruleObj?.source_title) {
                        evBox.appendChild(createEl('p', '', `Thư tịch đối chiếu: ${ruleObj.source_title} — ${ruleObj.source_author || ''} (${ruleObj.source_key || ''})`));
                    }
                });

                if (sourcesList.length > 0 && (!sec.rule_ids || sec.rule_ids.length === 0)) {
                    evBox.appendChild(createEl('p', '', `Nguồn kiểm duyệt áp dụng: ${sourcesList.map((s) => s.source_key).join(', ')}`));
                }

                evBtn.addEventListener('click', () => {
                    const open = evBox.classList.toggle('is-open');
                    evBtn.textContent = open ? 'Ẩn căn cứ' : 'Xem căn cứ & Nguồn kiểm duyệt';
                });

                card.appendChild(evBtn);
                card.appendChild(evBox);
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

    handleFeatureSelected(featureId, sectionKey, source) {
        if (source !== '2d') this.atlas2d.selectFeature(featureId, false);
        if (source !== '3d') this.hand3d?.selectFeature(featureId);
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

    exportCurrentReport() {
        if (!this.currentReport || this.currentReport.is_demo) return;
        const blob = new Blob([JSON.stringify(this.currentReport, null, 2)], { type: 'application/json;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `mayhen-dau-an-ban-tay-${this.currentReport.uuid || 'report'}.json`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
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
                meta.appendChild(createEl('div', 'mayhen_palmistry_report_meta', row.has_report ? `Hoàn thành · Phiên bản v${row.version}` : `Trạng thái: ${row.status}`));
                head.appendChild(meta);
                card.appendChild(head);

                if (row.summary) {
                    card.appendChild(createEl('p', 'mayhen_palmistry_history_summary', String(row.summary).slice(0, 170)));
                } else if (row.error_message) {
                    card.appendChild(createEl('p', 'mayhen_palmistry_history_summary', row.error_message));
                }

                const actions = createEl('div', 'mayhen_palmistry_history_actions');
                if (row.has_report && row.result_page_url) {
                    const openLink = createEl('a', 'mayhen_palmistry_btn mayhen_palmistry_btn--primary', 'Mở hồ sơ đầy đủ');
                    openLink.href = row.result_page_url;
                    actions.appendChild(openLink);
                }

                const delBtn = createEl('button', 'mayhen_palmistry_btn mayhen_palmistry_btn--ghost', 'Xóa');
                delBtn.type = 'button';
                delBtn.addEventListener('click', () => this.deleteHistoryItem(row.uuid));
                actions.appendChild(delBtn);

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
