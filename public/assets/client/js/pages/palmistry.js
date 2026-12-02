/**
 * Mây Hẹn – The Art of Palmistry ("Dấu Ấn Bàn Tay")
 * Main Pure Vanilla ES Module Controller
 * Zero external libraries, zero innerHTML with AI content (100% safe textContent & DOM API),
 * lazy-loads 3D sculpture module only on user demand.
 */

import { PalmistryAtlas2D } from './palmistry-atlas-2d.js';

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
        this.csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        this.endpoints = {
            entitlement: root.dataset.entitlementUrl || '/api/palmistry/entitlement',
            store: root.dataset.storeUrl || '/api/palmistry/analyses',
            history: root.dataset.historyUrl || '/api/palmistry/history',
        };
        this.module3dUrl = root.dataset.module3dUrl || '';
        this.demoData = this.parseDemoPayload();

        this.entitlement = null;
        this.cooldownTimer = null;
        this.pollTimer = null;
        this.selectedFile = null;
        this.cameraStream = null;
        this.cameraMeterTimer = null;
        this.currentReport = null;
        this.hand3d = null;
        this.viewMode = '2d';

        this.atlas2d = new PalmistryAtlas2D({
            viewportEl: root.querySelector('#palmAtlasViewport'),
            stageEl: root.querySelector('#palmAtlasStage'),
            imgEl: root.querySelector('#palmAtlasImg'),
            svgEl: root.querySelector('#palmAtlasSvg'),
            legendEl: root.querySelector('#palmAtlasLegend'),
            calloutEl: root.querySelector('#palmAtlasCallout'),
            onSelectFeature: (feat) => this.handleFeatureSelected(feat.feature_id, feat.section_key, '2d'),
        });

        this.bindTabs();
        this.bindUploadAndCamera();
        this.bindViewerControls();
        this.loadEntitlement();
        this.renderReport(this.demoData);

        window.addEventListener('pagehide', () => this.stopCamera());
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) this.stopCamera();
        });
    }

    parseDemoPayload() {
        const el = document.getElementById('mayhenPalmistryDemoJson');
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || '{}');
        } catch {
            return null;
        }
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

        // Hero quick CTA buttons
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
            this.renderReport(this.demoData);
            this.root.querySelector('#palmWorkspace')?.scrollIntoView({ behavior: 'smooth' });
        });
    }

    async loadEntitlement() {
        try {
            const res = await fetch(this.endpoints.entitlement, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            if (!json?.success) return;
            this.entitlement = json.data;
            this.renderEntitlementBar();

            if (this.entitlement.active_request_uuid) {
                this.startPolling(this.entitlement.active_request_uuid);
            }
        } catch {
            /* graceful fallback */
        }
    }

    renderEntitlementBar() {
        const bar = this.root.querySelector('#palmEntitlementBar');
        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');
        if (!bar || !this.entitlement) return;

        while (bar.firstChild) bar.removeChild(bar.firstChild);

        const e = this.entitlement;
        bar.appendChild(createEl('span', 'mayhen_palmistry_plan_badge', `Gói ${e.plan_label}`));

        if (!e.authenticated || e.limit === 0) {
            bar.appendChild(
                createEl(
                    'span',
                    '',
                    'Bạn có thể xem kiến thức và bản demo 2D, 3D miễn phí. Phân tích ảnh cá nhân dành cho các gói Premium, Plus và Pro.'
                )
            );
            const upgradeLink = createEl('a', 'mayhen_palmistry_btn mayhen_palmistry_btn--secondary', e.authenticated ? 'Nâng cấp gói' : 'Đăng nhập / Nâng cấp');
            upgradeLink.href = e.authenticated ? '/bang-gia' : '/dang-nhap';
            upgradeLink.style.minHeight = '34px';
            upgradeLink.style.padding = '4px 12px';
            bar.appendChild(upgradeLink);
        } else {
            const periodLabel = e.period_type === 'plan_period' ? 'toàn kỳ gói' : 'hôm nay';
            bar.appendChild(createEl('span', '', `Lượt còn lại: ${e.remaining}/${e.limit} (${periodLabel})`));

            if (e.plan_expires_at) {
                const expDate = new Date(e.plan_expires_at);
                if (!Number.isNaN(expDate.getTime())) {
                    bar.appendChild(createEl('span', '', `Hạn gói: ${expDate.toLocaleDateString('vi-VN')}`));
                }
            }

            if (e.cooldown_remaining_seconds > 0) {
                const cdSpan = createEl('span', '', `Chờ lượt tiếp theo: ${formatSeconds(e.cooldown_remaining_seconds)}`);
                cdSpan.id = 'palmCooldownText';
                bar.appendChild(cdSpan);
                this.startCooldownTicker(e.cooldown_remaining_seconds);
            }
        }

        if (submitBtn) {
            const blocked = !e.can_analyze || !this.selectedFile;
            submitBtn.disabled = blocked;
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
        const probeImg = new Image();
        probeImg.onload = () => {
            const minEdge = Math.min(probeImg.naturalWidth, probeImg.naturalHeight);
            const badgesWrap = this.root.querySelector('#palmPrecheckBadges');
            const previewImg = this.root.querySelector('#palmPreviewImg');
            const previewWrap = this.root.querySelector('#palmPreviewWrap');

            if (previewImg) previewImg.src = readerUrl;
            previewWrap?.classList.add('is-visible');

            // Client-side preliminary luminance + sharpness check (UX only; backend always re-validates)
            const quickMetrics = this.runClientQuickCheck(probeImg);

            if (badgesWrap) {
                while (badgesWrap.firstChild) badgesWrap.removeChild(badgesWrap.firstChild);
                badgesWrap.appendChild(
                    createEl(
                        'span',
                        `mayhen_palmistry_badge ${minEdge >= 720 ? 'mayhen_palmistry_badge--ok' : 'mayhen_palmistry_badge--warn'}`,
                        `Độ phân giải: ${probeImg.naturalWidth}×${probeImg.naturalHeight}px`
                    )
                );
                badgesWrap.appendChild(
                    createEl(
                        'span',
                        `mayhen_palmistry_badge ${quickMetrics.lumaOk ? 'mayhen_palmistry_badge--ok' : 'mayhen_palmistry_badge--warn'}`,
                        quickMetrics.lumaLabel
                    )
                );
                badgesWrap.appendChild(
                    createEl(
                        'span',
                        `mayhen_palmistry_badge ${quickMetrics.sharpOk ? 'mayhen_palmistry_badge--ok' : 'mayhen_palmistry_badge--warn'}`,
                        quickMetrics.sharpLabel
                    )
                );
            }

            if (minEdge < 720) {
                this.showAlert('Ảnh chưa đủ độ phân giải tối thiểu (cạnh ngắn dưới 720px). Vui lòng chọn ảnh rõ hơn.');
                this.selectedFile = null;
            } else {
                this.selectedFile = file;
            }
            this.renderEntitlementBar();
        };
        probeImg.onerror = () => {
            URL.revokeObjectURL(readerUrl);
            this.showAlert('Không thể giải mã tệp ảnh này. Vui lòng chọn ảnh khác.');
        };
        probeImg.src = readerUrl;
    }

    runClientQuickCheck(img) {
        try {
            const c = document.createElement('canvas');
            const w = 160;
            const h = Math.max(90, Math.round((img.naturalHeight / Math.max(1, img.naturalWidth)) * w));
            c.width = w;
            c.height = h;
            const ctx = c.getContext('2d');
            ctx.drawImage(img, 0, 0, w, h);
            const data = ctx.getImageData(Math.floor(w * 0.2), Math.floor(h * 0.2), Math.floor(w * 0.6), Math.floor(h * 0.6)).data;
            let sum = 0;
            let diffSum = 0;
            const n = data.length / 4;
            for (let i = 0; i < data.length; i += 4) {
                const l = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                sum += l;
                if (i >= 4) {
                    const prev = 0.299 * data[i - 4] + 0.587 * data[i - 3] + 0.114 * data[i - 2];
                    diffSum += Math.abs(l - prev);
                }
            }
            const mean = sum / Math.max(1, n);
            const sharp = diffSum / Math.max(1, n);
            const lumaOk = mean >= 45 && mean <= 225;
            const sharpOk = sharp >= 4.0;
            return {
                lumaOk,
                sharpOk,
                lumaLabel: mean < 45 ? 'Ánh sáng hơi tối' : mean > 225 ? 'Ánh sáng hơi chói' : 'Ánh sáng đạt sơ bộ',
                sharpLabel: sharpOk ? 'Độ nét đạt sơ bộ' : 'Ảnh có dấu hiệu mờ',
            };
        } catch {
            return { lumaOk: true, sharpOk: true, lumaLabel: 'Ánh sáng: sẽ kiểm tra máy chủ', sharpLabel: 'Độ nét: sẽ kiểm tra máy chủ' };
        }
    }

    async startCamera() {
        const box = this.root.querySelector('#palmCameraBox');
        const video = this.root.querySelector('#palmCameraVideo');
        if (!box || !video || !navigator.mediaDevices?.getUserMedia) {
            this.showAlert('Trình duyệt hoặc thiết bị không hỗ trợ camera trực tiếp. Vui lòng chọn ảnh từ thư viện.');
            return;
        }

        this.clearAlert();
        try {
            this.cameraStream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 1600 } },
            });
            video.srcObject = this.cameraStream;
            await video.play();
            box.classList.add('is-open');

            const meterEl = this.root.querySelector('#palmCameraMeter');
            clearInterval(this.cameraMeterTimer);
            this.cameraMeterTimer = setInterval(() => {
                if (!video.videoWidth || !meterEl) return;
                const tmp = document.createElement('canvas');
                tmp.width = 96;
                tmp.height = 128;
                const c2d = tmp.getContext('2d');
                c2d.drawImage(video, 0, 0, 96, 128);
                const px = c2d.getImageData(20, 26, 56, 76).data;
                let s = 0;
                for (let i = 0; i < px.length; i += 4) {
                    s += 0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2];
                }
                const luma = s / (px.length / 4);
                meterEl.textContent = luma < 48 ? 'Ánh sáng thấp — hãy đưa tay ra nơi sáng hơn' : luma > 228 ? 'Ánh sáng chói — tránh đèn chiếu trực tiếp' : 'Ánh sáng ổn định — giữ yên tay trong khung rồi bấm Chụp';
            }, 600);
        } catch {
            this.showAlert('Không thể truy cập camera. Bạn vui lòng cấp quyền hoặc chọn ảnh từ thiết bị.');
        }
    }

    stopCamera() {
        clearInterval(this.cameraMeterTimer);
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach((t) => t.stop());
            this.cameraStream = null;
        }
        const video = this.root.querySelector('#palmCameraVideo');
        if (video) video.srcObject = null;
        this.root.querySelector('#palmCameraBox')?.classList.remove('is-open');
    }

    captureFromCamera() {
        const video = this.root.querySelector('#palmCameraVideo');
        if (!video || !video.videoWidth) return;

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        canvas.toBlob(
            (blob) => {
                if (!blob) return;
                const file = new File([blob], 'palm-capture.jpg', { type: 'image/jpeg' });
                this.stopCamera();
                this.handleFileSelection(file);
            },
            'image/jpeg',
            0.92
        );
    }

    async submitAnalysis() {
        if (!this.selectedFile) return;
        this.clearAlert();

        const ritual = this.root.querySelector('#palmRitualBox');
        const ritualStatus = this.root.querySelector('#palmRitualStatus');
        const submitBtn = this.root.querySelector('#palmAnalyzeSubmitBtn');

        if (submitBtn) submitBtn.disabled = true;
        ritual?.classList.add('is-active');
        if (ritualStatus) ritualStatus.textContent = 'Đang kiểm tra ảnh và xác định vùng lòng bàn tay...';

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
                ritual?.classList.remove('is-active');
                this.showAlert(json?.error?.message || 'Chưa thể phân tích ảnh lúc này. Vui lòng thử lại.');
                this.loadEntitlement();
                return;
            }

            const data = json.data;
            if (data.status === 'COMPLETED' && data.report_url) {
                ritual?.classList.remove('is-active');
                await this.openReportByUrl(data.report_url);
                this.loadEntitlement();
            } else if (data.request_id) {
                this.startPolling(data.request_id);
            }
        } catch {
            ritual?.classList.remove('is-active');
            this.showAlert('Kết nối tạm gián đoạn. Vui lòng thử lại sau ít phút.');
            this.loadEntitlement();
        }
    }

    startPolling(uuid) {
        clearInterval(this.pollTimer);
        const ritual = this.root.querySelector('#palmRitualBox');
        const ritualStatus = this.root.querySelector('#palmRitualStatus');
        ritual?.classList.add('is-active');

        const poll = async () => {
            try {
                const res = await fetch(`/api/palmistry/analyses/${encodeURIComponent(uuid)}/status`, {
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json();
                if (!json?.success) {
                    clearInterval(this.pollTimer);
                    ritual?.classList.remove('is-active');
                    return;
                }
                const st = json.data;
                if (ritualStatus && st.message) ritualStatus.textContent = st.message;

                if (st.status === 'COMPLETED' && st.report_url) {
                    clearInterval(this.pollTimer);
                    ritual?.classList.remove('is-active');
                    await this.openReportByUrl(st.report_url);
                    this.loadEntitlement();
                } else if (['REJECTED', 'FAILED', 'CANCELLED', 'EXPIRED'].includes(st.status)) {
                    clearInterval(this.pollTimer);
                    ritual?.classList.remove('is-active');
                    this.showAlert(st.message || 'Không thể hoàn thành phân tích.');
                    this.loadEntitlement();
                }
            } catch {
                /* keep polling safely */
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
            this.switchTab('report');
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

        mode2dBtn?.addEventListener('click', () => {
            this.viewMode = '2d';
            mode2dBtn.classList.add('is-active');
            mode3dBtn?.classList.remove('is-active');
            if (vp2d) vp2d.style.display = 'block';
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
            await this.ensure3DRenderer();
        });

        this.root.querySelector('#palmZoomInBtn')?.addEventListener('click', () => this.atlas2d.setZoom(this.atlas2d.scale + 0.3));
        this.root.querySelector('#palmZoomOutBtn')?.addEventListener('click', () => this.atlas2d.setZoom(this.atlas2d.scale - 0.3));
        this.root.querySelector('#palmResetViewBtn')?.addEventListener('click', () => this.atlas2d.resetView());

        const compareBtn = this.root.querySelector('#palmCompareOverlayBtn');
        compareBtn?.addEventListener('click', () => {
            const next = !this.atlas2d.showOverlay;
            this.atlas2d.toggleOverlay(next);
            compareBtn.classList.toggle('is-active', !next);
            compareBtn.textContent = next ? 'Ẩn nét vẽ' : 'Hiện nét vẽ';
        });

        this.root.querySelectorAll('[data-palm-material]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.root.querySelectorAll('[data-palm-material]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                this.hand3d?.setMaterial(btn.dataset.palmMaterial);
            });
        });

        this.root.querySelector('#palm3DResetBtn')?.addEventListener('click', () => this.hand3d?.resetCamera());
        this.root.querySelector('#palm3DFaceBtn')?.addEventListener('click', () => this.hand3d?.focusPalmFace());

        this.root.querySelector('#palmExportBtn')?.addEventListener('click', () => {
            if (!this.currentReport || this.currentReport.is_demo) return;
            const blob = new Blob([JSON.stringify(this.currentReport.display?.report || {}, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `mayhen-dau-an-ban-tay-${this.currentReport.uuid}.json`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        });
    }

    async ensure3DRenderer() {
        const canvas = this.root.querySelector('#palm3DCanvas');
        if (!canvas || !this.module3dUrl) return;
        try {
            if (!this.hand3d) {
                const mod = await import(this.module3dUrl);
                this.hand3d = new mod.PalmistryHand3DRenderer({
                    canvas,
                    onSelectFeature: (seg) => this.handleFeatureSelected(seg.feature_id, seg.section_key, '3d'),
                });
            }
            this.hand3d.loadConfig(this.currentReport?.mesh_config);
        } catch {
            this.showAlert('Thiết bị không hỗ trợ hiển thị 3D lúc này. Hệ thống đã chuyển về bản đồ 2D.');
            this.root.querySelector('#palmMode2DBtn')?.click();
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

        const handednessVi = payload.handedness === 'RIGHT' ? 'Tay phải' : payload.handedness === 'LEFT' ? 'Tay trái' : 'Chưa xác định phía tay';
        if (titleEl) titleEl.textContent = payload.is_demo ? 'Sổ Dấu Ấn Bàn Tay (Bản Mẫu Minh Họa)' : 'Sổ Dấu Ấn Bàn Tay Cá Nhân';
        if (metaEl) metaEl.textContent = `${payload.created_at || ''} · ${handednessVi}${payload.version ? ` · Phiên bản v${payload.version}` : ''}`;
        if (disclaimer3dEl) disclaimer3dEl.textContent = payload.mesh_config?.disclaimer_vi || 'Mô hình 3D mô phỏng từ một ảnh, không phải bản quét 3D chính xác.';

        if (exportBtn) {
            exportBtn.classList.toggle('is-visible', !payload.is_demo && Boolean(payload.can_export));
        }

        // Render 2D Atlas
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

        (report.sections || []).forEach((sec) => {
            const secId = `palm-sec-${sec.section_key}`;

            if (tocEl) {
                const li = document.createElement('li');
                const btn = createEl('button', 'mayhen_palmistry_toc_btn', sec.title_vi || sec.section_key);
                btn.type = 'button';
                btn.dataset.tocKey = sec.section_key;
                btn.addEventListener('click', () => {
                    const target = this.root.querySelector(`#${secId}`);
                    target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    if (Array.isArray(sec.feature_ids) && sec.feature_ids.length > 0) {
                        this.handleFeatureSelected(sec.feature_ids[0], sec.section_key, 'toc');
                    }
                });
                li.appendChild(btn);
                tocEl.appendChild(li);
            }

            if (chaptersEl) {
                const article = createEl('article', 'mayhen_palmistry_chapter');
                article.id = secId;
                article.dataset.sectionKey = sec.section_key;

                const head = createEl('div', 'mayhen_palmistry_chapter_head');
                head.appendChild(createEl('h3', 'mayhen_palmistry_chapter_title', sec.title_vi || sec.section_key));

                const evidenceBtn = createEl('button', 'mayhen_palmistry_mini_btn', 'Xem căn cứ');
                evidenceBtn.type = 'button';
                head.appendChild(evidenceBtn);
                article.appendChild(head);

                if (sec.observation) {
                    article.appendChild(createEl('p', 'mayhen_palmistry_chapter_obs', sec.observation));
                }

                (sec.interpretation || []).forEach((para) => {
                    article.appendChild(createEl('p', 'mayhen_palmistry_chapter_p', para));
                });

                if (Array.isArray(sec.limitations) && sec.limitations.length > 0) {
                    article.appendChild(createEl('p', 'mayhen_palmistry_chapter_lim', `Giới hạn: ${sec.limitations.join(' ')}`));
                }

                const evidenceBox = createEl('div', 'mayhen_palmistry_evidence_box');
                const fidsText = (sec.feature_ids || []).length > 0 ? sec.feature_ids.join(', ') : 'Không gắn đường riêng';
                const ridsText = (sec.rule_ids || []).length > 0 ? sec.rule_ids.join(', ') : 'Quy tắc tổng quan';
                evidenceBox.appendChild(createEl('p', '', `Mã đặc điểm quan sát: ${fidsText}`));
                evidenceBox.appendChild(createEl('p', '', `Quy tắc áp dụng: ${ridsText}`));

                const matchedSources = [];
                (sec.rule_ids || []).forEach((rk) => {
                    const ruleRec = rulesIndex[rk];
                    if (ruleRec && ruleRec.source_title) {
                        matchedSources.push(`${ruleRec.source_title} (${ruleRec.source_author || ''})`);
                    }
                });
                if (matchedSources.length === 0 && sourcesList.length > 0) {
                    matchedSources.push(`${sourcesList[0].title} (${sourcesList[0].author})`);
                }
                evidenceBox.appendChild(createEl('p', '', `Nguồn tham khảo biên tập: ${Array.from(new Set(matchedSources)).join('; ')}`));
                article.appendChild(evidenceBox);

                evidenceBtn.addEventListener('click', () => {
                    const isOpen = evidenceBox.classList.toggle('is-open');
                    evidenceBtn.classList.toggle('is-active', isOpen);
                    if (isOpen && Array.isArray(sec.feature_ids) && sec.feature_ids.length > 0) {
                        this.handleFeatureSelected(sec.feature_ids[0], sec.section_key, 'evidence');
                    }
                });

                chaptersEl.appendChild(article);
            }
        });

        if (topicsEl) {
            while (topicsEl.firstChild) topicsEl.removeChild(topicsEl.firstChild);
            (report.reflection_topics || []).forEach((t) => {
                topicsEl.appendChild(createEl('li', '', t));
            });
        }
    }

    handleFeatureSelected(featureId, sectionKey, origin) {
        if (origin !== '2d') {
            this.atlas2d.selectFeature(featureId, false);
        }
        if (origin !== '3d' && this.hand3d) {
            this.hand3d.selectFeature(featureId);
        }

        this.root.querySelectorAll('.mayhen_palmistry_chapter').forEach((ch) => {
            ch.classList.toggle('is-highlighted', ch.dataset.sectionKey === sectionKey);
        });
        this.root.querySelectorAll('.mayhen_palmistry_toc_btn').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.tocKey === sectionKey);
        });

        if (origin === '2d' || origin === '3d') {
            const target = this.root.querySelector(`#palm-sec-${sectionKey}`);
            target?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    async loadHistory() {
        const container = this.root.querySelector('#palmHistoryGrid');
        if (!container) return;
        while (container.firstChild) container.removeChild(container.firstChild);
        container.appendChild(createEl('p', '', 'Đang tải lịch sử phân tích...'));

        try {
            const res = await fetch(this.endpoints.history, { headers: { Accept: 'application/json' } });
            if (res.status === 401) {
                while (container.firstChild) container.removeChild(container.firstChild);
                container.appendChild(createEl('p', '', 'Vui lòng đăng nhập để xem lại các báo cáo Dấu Ấn Bàn Tay đã lưu.'));
                return;
            }
            const json = await res.json();
            const items = Array.isArray(json?.data) ? json.data : [];
            while (container.firstChild) container.removeChild(container.firstChild);

            if (items.length === 0) {
                container.appendChild(createEl('p', '', 'Bạn chưa có báo cáo phân tích bàn tay nào được lưu.'));
                return;
            }

            items.forEach((item) => {
                const card = createEl('article', 'mayhen_palmistry_history_card');
                if (item.thumbnail_url) {
                    const img = createEl('img', 'mayhen_palmistry_history_thumb');
                    img.src = item.thumbnail_url;
                    img.alt = 'Ảnh thu nhỏ lịch sử xem chỉ tay';
                    img.loading = 'lazy';
                    card.appendChild(img);
                }

                card.appendChild(createEl('strong', '', `${item.created_at || ''} · ${item.status}`));
                if (item.summary) {
                    card.appendChild(createEl('p', '', item.summary.slice(0, 140) + (item.summary.length > 140 ? '…' : '')));
                } else if (item.error_message) {
                    card.appendChild(createEl('p', '', item.error_message));
                }

                const actions = createEl('div', 'mayhen_palmistry_mini_controls');
                if (item.has_report) {
                    const viewBtn = createEl('button', 'mayhen_palmistry_btn mayhen_palmistry_btn--primary', 'Xem lại kết quả');
                    viewBtn.type = 'button';
                    viewBtn.style.minHeight = '36px';
                    viewBtn.style.padding = '6px 12px';
                    viewBtn.addEventListener('click', () => {
                        this.openReportByUrl(`/api/palmistry/analyses/${encodeURIComponent(item.uuid)}/report`);
                    });
                    actions.appendChild(viewBtn);
                }

                const delBtn = createEl('button', 'mayhen_palmistry_mini_btn', 'Xóa báo cáo');
                delBtn.type = 'button';
                delBtn.addEventListener('click', async () => {
                    const delRes = await fetch(`/api/palmistry/analyses/${encodeURIComponent(item.uuid)}`, {
                        method: 'DELETE',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    });
                    if (delRes.ok) {
                        this.loadHistory();
                    }
                });
                actions.appendChild(delBtn);

                card.appendChild(actions);
                container.appendChild(card);
            });
        } catch {
            while (container.firstChild) container.removeChild(container.firstChild);
            container.appendChild(createEl('p', '', 'Không thể tải lịch sử lúc này.'));
        }
    }

    showAlert(message) {
        const el = this.root.querySelector('#palmErrorAlert');
        if (!el) return;
        el.textContent = String(message || '');
        el.classList.add('is-visible');
    }

    clearAlert() {
        const el = this.root.querySelector('#palmErrorAlert');
        if (!el) return;
        el.textContent = '';
        el.classList.remove('is-visible');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('mayhenPalmistryApp');
    if (root) {
        new PalmistryApp(root);
    }
});
