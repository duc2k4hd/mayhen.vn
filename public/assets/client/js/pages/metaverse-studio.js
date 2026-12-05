const root = document.querySelector('[data-mv-studio]');
if (root) {
    const csrf = root.dataset.csrf || '';
    const toastEl = root.querySelector('[data-mv-toast]');
    let toastTimer = null;

    const showToast = (msg) => {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.hidden = true;
        }, 3800);
    };

    const apiJson = async (url, method, body = null) => {
        const res = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: body ? JSON.stringify(body) : null,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            throw new Error(data.message || `Lỗi máy chủ (${res.status})`);
        }
        return data;
    };

    // Tab switching
    root.querySelectorAll('[data-mv-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.mvTab;
            root.querySelectorAll('[data-mv-tab]').forEach((b) => b.classList.toggle('is-active', b === btn));
            root.querySelectorAll('[data-mv-panel]').forEach((p) => p.classList.toggle('is-active', p.dataset.mvPanel === tab));
        });
    });

    // Copy public 3D link
    const copyBtn = root.querySelector('[data-mv-copy-link]');
    const shareInput = root.querySelector('[data-mv-share-link]');
    if (copyBtn && shareInput) {
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(shareInput.value);
                showToast('Đã sao chép đường dẫn Đám cưới 3D Online.');
            } catch {
                shareInput.select();
                showToast('Đã chọn link — hãy bấm Ctrl+C để sao chép.');
            }
        });
    }

    // Save independent overrides
    const settingsForm = root.querySelector('[data-mv-settings-form]');
    if (settingsForm && root.dataset.settingsUrl) {
        settingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(settingsForm);
            const payload = {
                event_title: fd.get('event_title'),
                groom_name: fd.get('groom_name'),
                bride_name: fd.get('bride_name'),
                wedding_date: fd.get('wedding_date') || undefined,
                venue_name: fd.get('venue_name'),
                wedding_video_url: fd.get('wedding_video_url') || null,
                allow_public_access: settingsForm.querySelector('[name="allow_public_access"]').checked,
                enable_paid_mc: settingsForm.querySelector('[name="enable_paid_mc"]').checked,
                enable_fireworks: settingsForm.querySelector('[name="enable_fireworks"]').checked,
            };
            try {
                const data = await apiJson(root.dataset.settingsUrl, 'PATCH', payload);
                showToast(data.message || 'Đã lưu cấu hình.');
                setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                showToast(err.message);
            }
        });
    }

    // Safe merge / force overwrite sync
    root.querySelectorAll('[data-mv-sync]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const mode = btn.dataset.mvSync;
            if (mode === 'force_overwrite' && !window.confirm('Ghi đè toàn bộ tùy chỉnh 3D hiện tại theo thiệp cưới gốc?')) {
                return;
            }
            try {
                const data = await apiJson(root.dataset.syncUrl, 'POST', { mode });
                showToast(data.message || 'Đã đồng bộ dữ liệu thành công.');
                setTimeout(() => window.location.reload(), 900);
            } catch (err) {
                showToast(err.message);
            }
        });
    });

    // Create access code
    const codeForm = root.querySelector('[data-mv-code-form]');
    const newCodeBox = root.querySelector('[data-mv-new-code-box]');
    if (codeForm && root.dataset.codesUrl) {
        codeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(codeForm);
            const payload = {
                code_type: fd.get('code_type'),
                label: fd.get('label') || null,
                max_uses: fd.get('max_uses') ? Number(fd.get('max_uses')) : null,
                guest_id: fd.get('guest_id') ? Number(fd.get('guest_id')) : null,
            };
            try {
                const data = await apiJson(root.dataset.codesUrl, 'POST', payload);
                if (newCodeBox && data.code) {
                    newCodeBox.hidden = false;
                    newCodeBox.textContent = `Mã mới (${data.code.type_label}): ${data.code.plain_code} — Hãy sao chép và gửi ngay, mã gốc chỉ hiện 1 lần!`;
                }
                showToast('Đã tạo mã tham gia mới.');
            } catch (err) {
                showToast(err.message);
            }
        });
    }

    // Revoke access code
    root.querySelectorAll('[data-mv-revoke-code]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!window.confirm('Thu hồi mã tham gia này?')) return;
            try {
                await apiJson(btn.dataset.mvRevokeCode, 'DELETE');
                showToast('Đã thu hồi mã tham gia.');
                setTimeout(() => window.location.reload(), 600);
            } catch (err) {
                showToast(err.message);
            }
        });
    });

    // Save 3D table mapping
    root.querySelectorAll('[data-mv-save-table]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = Number(btn.dataset.mvSaveTable);
            const row = root.querySelector(`[data-mv-table-row="${id}"]`);
            if (!row) return;
            const payload = {
                mapping_id: id,
                wedding_table_id: row.querySelector('[data-field="wedding_table_id"]').value ? Number(row.querySelector('[data-field="wedding_table_id"]').value) : null,
                display_name: row.querySelector('[data-field="display_name"]').value,
                table_type: row.querySelector('[data-field="table_type"]').value,
                access_rule: row.querySelector('[data-field="access_rule"]').value,
            };
            try {
                await apiJson(root.dataset.tablesUrl, 'POST', payload);
                showToast('Đã cập nhật liên kết bàn 3D.');
            } catch (err) {
                showToast(err.message);
            }
        });
    });

    // Timeline create / delete
    const timelineForm = root.querySelector('[data-mv-timeline-form]');
    if (timelineForm && root.dataset.timelineUrl) {
        timelineForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(timelineForm);
            const payload = {
                day_offset: Number(fd.get('day_offset')),
                start_time: fd.get('start_time'),
                end_time: fd.get('end_time'),
                title: fd.get('title'),
                activity_type: fd.get('activity_type'),
                lighting_preset: fd.get('lighting_preset'),
            };
            try {
                await apiJson(root.dataset.timelineUrl, 'POST', payload);
                showToast('Đã thêm mục lịch trình tự động.');
                setTimeout(() => window.location.reload(), 600);
            } catch (err) {
                showToast(err.message);
            }
        });
    }

    root.querySelectorAll('[data-mv-delete-timeline]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!window.confirm('Xóa hoạt động lịch trình này?')) return;
            try {
                await apiJson(btn.dataset.mvDeleteTimeline, 'DELETE');
                showToast('Đã xóa hoạt động lịch trình.');
                setTimeout(() => window.location.reload(), 500);
            } catch (err) {
                showToast(err.message);
            }
        });
    });

    // Stage announcement
    const annForm = root.querySelector('[data-mv-announcement-form]');
    if (annForm && root.dataset.announcementUrl) {
        annForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(annForm);
            const payload = {
                message: fd.get('message'),
                lighting_override: fd.get('lighting_override'),
                trigger_fireworks: annForm.querySelector('[name="trigger_fireworks"]').checked,
            };
            try {
                await apiJson(root.dataset.announcementUrl, 'POST', payload);
                showToast('Đã phát thông báo toàn sảnh tới tất cả khách online!');
                annForm.reset();
            } catch (err) {
                showToast(err.message);
            }
        });
    }

    // Participant moderation
    root.querySelectorAll('[data-mv-moderate]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const action = btn.dataset.action;
            const uuid = btn.dataset.mvModerate;
            try {
                await apiJson(root.dataset.moderationUrl, 'POST', { participant_uuid: uuid, action });
                showToast(`Đã cập nhật trạng thái (${action}) và ghi nhật ký kiểm toán.`);
                setTimeout(() => window.location.reload(), 600);
            } catch (err) {
                showToast(err.message);
            }
        });
    });

    // Phase 6: Mobile Camera Livestream Broadcaster (16:9 LED Frame Relay or External Stream URL)
    const liveVideo = root.querySelector('[data-mv-live-video]');
    const liveCanvas = root.querySelector('[data-mv-live-canvas]');
    const liveBadge = root.querySelector('[data-mv-live-badge]');
    const liveTelemetry = root.querySelector('[data-mv-live-telemetry]');
    const liveTitleInput = root.querySelector('[data-mv-live-title]');
    const liveUrlInput = root.querySelector('[data-mv-live-url]');
    const liveStartBtn = root.querySelector('[data-mv-live-start]');
    const liveFlipBtn = root.querySelector('[data-mv-live-flip]');
    const liveStopBtn = root.querySelector('[data-mv-live-stop]');

    let liveMediaStream = null;
    let liveFrameTimer = null;
    let liveAudioTimer = null;
    let liveAudioRecorder = null;
    let liveAudioMime = '';
    let liveHasMic = false;
    let liveFacingMode = 'environment';
    let liveFrameUploading = false;
    let liveSentFrames = 0;

    const pickSupportedLiveAudioMime = () => {
        if (typeof MediaRecorder !== 'function' || typeof MediaRecorder.isTypeSupported !== 'function') return '';
        const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'];
        return candidates.find((m) => MediaRecorder.isTypeSupported(m)) || '';
    };

    const stopLiveAudioRelay = () => {
        clearTimeout(liveAudioTimer);
        liveAudioTimer = null;
        if (liveAudioRecorder) {
            try {
                if (liveAudioRecorder.state !== 'inactive') liveAudioRecorder.stop();
            } catch {}
            liveAudioRecorder = null;
        }
    };

    const startLiveAudioCycle = () => {
        if (!liveMediaStream || !liveHasMic || !root.dataset.liveAudioUrl) return;
        const audioTracks = liveMediaStream.getAudioTracks().filter((t) => t.readyState === 'live');
        if (!audioTracks.length || typeof MediaRecorder !== 'function') return;

        const audioOnlyStream = new MediaStream(audioTracks);
        const opts = liveAudioMime ? { mimeType: liveAudioMime, audioBitsPerSecond: 32000 } : { audioBitsPerSecond: 32000 };
        let rec;
        try {
            rec = new MediaRecorder(audioOnlyStream, opts);
        } catch {
            return;
        }
        liveAudioRecorder = rec;
        const parts = [];
        rec.ondataavailable = (ev) => {
            if (ev.data && ev.data.size > 0) parts.push(ev.data);
        };
        rec.onstop = () => {
            if (parts.length && liveMediaStream) {
                const blob = new Blob(parts, { type: rec.mimeType || liveAudioMime || 'audio/webm' });
                if (blob.size >= 64 && blob.size <= 200000) {
                    const reader = new FileReader();
                    reader.onloadend = () => {
                        const uri = typeof reader.result === 'string' ? reader.result : '';
                        if (uri.startsWith('data:audio/')) {
                            apiJson(root.dataset.liveAudioUrl, 'POST', { audio_data_uri: uri }).catch(() => {});
                        }
                    };
                    reader.readAsDataURL(blob);
                }
            }
            if (liveMediaStream && liveFrameTimer) {
                startLiveAudioCycle();
            }
        };
        try {
            rec.start();
            liveAudioTimer = setTimeout(() => {
                if (rec.state === 'recording') {
                    try { rec.stop(); } catch {}
                }
            }, 1500);
        } catch {}
    };

    const stopLocalCamera = () => {
        clearInterval(liveFrameTimer);
        liveFrameTimer = null;
        stopLiveAudioRelay();
        liveHasMic = false;
        if (liveMediaStream) {
            liveMediaStream.getTracks().forEach((t) => t.stop());
            liveMediaStream = null;
        }
        if (liveVideo) liveVideo.srcObject = null;
    };

    const startCameraCapture = async () => {
        if (!navigator.mediaDevices?.getUserMedia || !liveVideo) {
            throw new Error('Trình duyệt không hỗ trợ truy cập Camera trực tiếp.');
        }
        stopLocalCamera();
        const videoConstraints = { facingMode: liveFacingMode, width: { ideal: 960 }, height: { ideal: 540 } };
        try {
            liveMediaStream = await navigator.mediaDevices.getUserMedia({
                video: videoConstraints,
                audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
            });
            liveHasMic = liveMediaStream.getAudioTracks().length > 0;
        } catch {
            // Fallback cleanly to video-only if device has no microphone or mic permission denied
            liveMediaStream = await navigator.mediaDevices.getUserMedia({
                video: videoConstraints,
                audio: false,
            });
            liveHasMic = false;
        }
        liveAudioMime = pickSupportedLiveAudioMime();
        liveVideo.srcObject = liveMediaStream;
        await liveVideo.play().catch(() => {});
    };

    const uploadOneCameraFrame = async () => {
        if (liveFrameUploading || !liveMediaStream || !liveVideo || !liveCanvas || liveVideo.readyState < 2) return;
        liveFrameUploading = true;
        try {
            const ctx = liveCanvas.getContext('2d');
            ctx.drawImage(liveVideo, 0, 0, liveCanvas.width, liveCanvas.height);
            const dataUri = liveCanvas.toDataURL('image/jpeg', 0.68);
            const res = await apiJson(root.dataset.liveFrameUrl, 'POST', { frame_data_uri: dataUri });
            liveSentFrames++;
            if (liveTelemetry) {
                const kb = Math.round((res.bytes || 0) / 1024);
                const audioTag = liveHasMic ? ' • 🔊 Có âm thanh Mic' : ' • 🔇 Chỉ hình';
                liveTelemetry.textContent = `● Đang chiếu lên 2 màn LED 3D — Khung #${res.frame_seq || liveSentFrames} (${kb} KB/frame${audioTag}).`;
            }
        } catch {
            // Transient frame skip; keep stream running
        } finally {
            liveFrameUploading = false;
        }
    };

    liveStartBtn?.addEventListener('click', async () => {
        const extUrl = (liveUrlInput?.value || '').trim();
        const title = (liveTitleInput?.value || '').trim() || 'Trực Tiếp Lễ Thành Hôn';
        const mode = extUrl ? 'external_url' : 'mobile_camera';

        try {
            if (mode === 'mobile_camera') {
                await startCameraCapture();
            }
            const data = await apiJson(root.dataset.liveStartUrl, 'POST', {
                mode,
                title,
                stream_url: extUrl || null,
            });
            if (liveBadge) {
                liveBadge.textContent = '● ĐANG PHÁT TRỰC TIẾP';
                liveBadge.classList.add('is-live');
            }
            showToast(data.message || 'Đã bật phát trực tiếp lên LED 3D!');

            if (mode === 'mobile_camera') {
                liveSentFrames = 0;
                await uploadOneCameraFrame();
                liveFrameTimer = setInterval(uploadOneCameraFrame, 650);
                if (liveHasMic) {
                    startLiveAudioCycle();
                }
            } else if (liveTelemetry) {
                liveTelemetry.textContent = `● Đang chiếu nguồn video & âm thanh ngoài lên 2 màn LED 3D: ${extUrl}`;
            }
        } catch (err) {
            stopLocalCamera();
            showToast(err.message || 'Không thể bắt đầu Livestream.');
        }
    });

    liveFlipBtn?.addEventListener('click', async () => {
        liveFacingMode = liveFacingMode === 'environment' ? 'user' : 'environment';
        if (liveMediaStream) {
            const wasStreaming = Boolean(liveFrameTimer);
            try {
                await startCameraCapture();
                if (wasStreaming) {
                    liveFrameTimer = setInterval(uploadOneCameraFrame, 650);
                    if (liveHasMic) startLiveAudioCycle();
                }
                showToast(liveFacingMode === 'environment' ? 'Đã chuyển Camera Sau.' : 'Đã chuyển Camera Trước.');
            } catch {
                showToast('Thiết bị không hỗ trợ đổi camera.');
            }
        } else {
            showToast(liveFacingMode === 'environment' ? 'Sẽ ưu tiên Camera Sau khi phát.' : 'Sẽ ưu tiên Camera Trước khi phát.');
        }
    });

    liveStopBtn?.addEventListener('click', async () => {
        stopLocalCamera();
        try {
            const data = await apiJson(root.dataset.liveStopUrl, 'POST');
            if (liveBadge) {
                liveBadge.textContent = 'CHƯA PHÁT';
                liveBadge.classList.remove('is-live');
            }
            if (liveTelemetry) {
                liveTelemetry.textContent = 'Đã dừng phát trực tiếp và khôi phục lịch trình sân khấu 3D.';
            }
            showToast(data.message || 'Đã dừng Livestream.');
        } catch (err) {
            showToast(err.message);
        }
    });

    // Phase 6: Emergency Host Kill Switch for Paid MC (< 200ms)
    root.querySelectorAll('[data-mv-terminate-mc]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const bookingId = btn.dataset.mvTerminateMc;
            if (!bookingId || !root.dataset.mcTerminateBase) return;
            if (!window.confirm('Ngắt mic MC khẩn cấp ngay lập tức? Hành động này sẽ được ghi vào nhật ký kiểm toán.')) return;
            try {
                const data = await apiJson(`${root.dataset.mcTerminateBase}/${bookingId}/terminate`, 'POST', {
                    reason: 'Chủ thiệp ngắt mic khẩn cấp từ Trung tâm điều hành.',
                });
                showToast(data.message || 'Đã ngắt mic MC khẩn cấp.');
                setTimeout(() => window.location.reload(), 600);
            } catch (err) {
                showToast(err.message);
            }
        });
    });

    window.addEventListener('beforeunload', stopLocalCamera);
}
