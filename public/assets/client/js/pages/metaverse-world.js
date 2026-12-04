import { MayHenVirtualVenueViewer } from '/assets/virtual-venues/royal-crimson-marquee/v1/mayhen-webgl-glb-viewer.js';
import { MayhenSpatialVoiceEngine } from '/assets/client/js/pages/metaverse-spatial-audio.js';

const root = document.querySelector('[data-mv-world]');
const bootstrapEl = document.getElementById('mayhen_mv_bootstrap');

if (root && bootstrapEl) {
    const config = JSON.parse(bootstrapEl.textContent || '{}');
    const csrf = root.dataset.csrf || '';
    const storageKey = `mayhen_mv_session_${config.event?.slug || 'default'}`;

    const lobbyEl = root.querySelector('[data-mv-lobby]');
    const stageEl = root.querySelector('[data-mv-stage]');
    const canvasEl = root.querySelector('[data-mv-canvas]');
    const minimapEl = root.querySelector('[data-mv-minimap]');
    const loaderEl = root.querySelector('[data-mv-loader]');
    const loaderTextEl = root.querySelector('[data-mv-loader-text]');
    const viewer2dEl = root.querySelector('[data-mv-viewer2d]');
    const worldToastEl = root.querySelector('[data-mv-world-toast]');
    const annEl = root.querySelector('[data-mv-announcement]');
    const nameplatesEl = root.querySelector('[data-mv-nameplates]');

    const voiceBarEl = root.querySelector('[data-mv-voice-bar]');
    const voiceStatusEl = root.querySelector('[data-mv-voice-status]');
    const micToggleBtn = root.querySelector('[data-mv-mic-toggle]');
    const pttModeBtn = root.querySelector('[data-mv-ptt-mode]');
    const pttHoldBtn = root.querySelector('[data-mv-ptt-hold]');
    const leaveVoiceBtn = root.querySelector('[data-mv-leave-voice]');

    const consentBoxEl = root.querySelector('[data-mv-consent-box]');
    const consentChannelEl = root.querySelector('[data-mv-consent-channel]');
    const consentTimerEl = root.querySelector('[data-mv-consent-timer]');
    const consentTextEl = root.querySelector('[data-mv-consent-text]');
    const consentApproveBtn = root.querySelector('[data-mv-consent-approve]');
    const consentRejectBtn = root.querySelector('[data-mv-consent-reject]');

    const peerMenuEl = root.querySelector('[data-mv-peer-menu]');
    const peerNameEl = root.querySelector('[data-mv-peer-name]');
    const peerMetaEl = root.querySelector('[data-mv-peer-meta]');

    const chatDrawerEl = root.querySelector('[data-mv-chat-drawer]');
    const chatTitleEl = root.querySelector('[data-mv-chat-title]');
    const chatMessagesEl = root.querySelector('[data-mv-chat-messages]');
    const chatFormEl = root.querySelector('[data-mv-chat-form]');
    const chatInputEl = root.querySelector('[data-mv-chat-input]');
    const openChatBtn = root.querySelector('[data-mv-open-chat]');
    const emoteBarEl = root.querySelector('[data-mv-emote-bar]');
    const camBtn = root.querySelector('[data-mv-toggle-cam]');
    const dndBtn = root.querySelector('[data-mv-toggle-dnd]');

    const EMOTE_ICONS = {
        wave: '👋',
        clap: '👏',
        handshake: '🤝',
        dance: '💃',
        bow: '🙇',
        heart: '❤️',
        toast: '🥂',
        photo: '📸',
    };

    let session = null;
    let viewer = null;
    let syncTimer = null;
    let syncInFlight = false;
    let syncStopped = false;
    let toastTimer = null;
    let occupiedSeatMap = new Map();
    let activeSeatId = null;

    // Phase 4 & 5 realtime state
    let inputSeq = 0;
    let cameraMode = 'fpv';
    let dndEnabled = false;
    let activePeersMap = new Map();
    let selectedPeerUuid = null;
    let activeVoiceGroup = null;
    let activeTextGroup = null;
    let chatMinimized = false;
    let lastTextGroupId = null;
    let lastRenderedMsgSig = '';
    let activeConsentReq = null;
    let lastWarningShownAt = 0;
    let lastSpatialAudioUpdateMs = 0;
    let localEmoteTimer = null;
    const nameplateNodes = new Map();

    // Paint avatar swatch dots without inline HTML styles
    root.querySelectorAll('.mayhen_mv_avatar_dot[data-color]').forEach((dot) => {
        dot.style.backgroundColor = dot.dataset.color || '#8a6434';
    });

    const showWorldToast = (msg) => {
        if (!worldToastEl || !msg) return;
        worldToastEl.textContent = msg;
        worldToastEl.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            worldToastEl.hidden = true;
        }, 3800);
    };

    // 1. Server-Synced Countdown Clock (never relies on raw client clock)
    const serverOffsetMs = Date.parse(config.event?.server_now_utc || '') - Date.now();
    const serverNowMs = () => Date.now() + (Number.isFinite(serverOffsetMs) ? serverOffsetMs : 0);

    const countdownLabel = root.querySelector('[data-mv-countdown-label]');
    const countdownDigits = root.querySelector('[data-mv-countdown-digits]');

    const tickCountdown = () => {
        if (activeConsentReq && consentTimerEl && consentBoxEl && !consentBoxEl.hidden) {
            const remSec = Math.max(0, Math.ceil(((activeConsentReq.expires_at_ms || 0) - serverNowMs()) / 1000));
            consentTimerEl.textContent = `${remSec}s`;
            if (remSec <= 0) {
                consentBoxEl.hidden = true;
                activeConsentReq = null;
            }
        }

        if (!countdownDigits || !countdownLabel) return;
        const nowServer = serverNowMs();
        const opensMs = Date.parse(config.event?.opens_at_utc || '');
        const closesMs = Date.parse(config.event?.closes_at_utc || '');
        let targetMs = closesMs;

        if (nowServer < opensMs) {
            countdownLabel.textContent = 'Mở cửa tự động sau (giờ máy chủ):';
            targetMs = opensMs;
        } else if (nowServer < closesMs) {
            countdownLabel.textContent = 'Thời gian còn lại trong khung 72 giờ:';
            targetMs = closesMs;
        } else {
            countdownLabel.textContent = 'Trạng thái sự kiện:';
            countdownDigits.textContent = 'ĐÃ KẾT THÚC';
            return;
        }

        const diff = Math.max(0, Math.floor((targetMs - nowServer) / 1000));
        const hrs = String(Math.floor(diff / 3600)).padStart(2, '0');
        const mins = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
        const secs = String(diff % 60).padStart(2, '0');
        countdownDigits.textContent = `${hrs}:${mins}:${secs}`;
    };
    tickCountdown();
    setInterval(tickCountdown, 1000);

    // 2. Real Microphone Tester in Lobby
    const micBtn = root.querySelector('[data-mv-test-mic]');
    const micBar = root.querySelector('[data-mv-mic-bar]');
    let micStream = null;
    if (micBtn && micBar) {
        micBtn.addEventListener('click', async () => {
            if (micStream) {
                micStream.getTracks().forEach((t) => t.stop());
                micStream = null;
                micBtn.textContent = 'Thử Mic';
                micBar.style.width = '0%';
                return;
            }
            try {
                micStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
                micBtn.textContent = 'Dừng Mic';
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                const ctx = new AudioCtx();
                const src = ctx.createMediaStreamSource(micStream);
                const analyser = ctx.createAnalyser();
                analyser.fftSize = 256;
                src.connect(analyser);
                const buf = new Uint8Array(analyser.frequencyBinCount);
                const meterLoop = () => {
                    if (!micStream) return;
                    analyser.getByteFrequencyData(buf);
                    const avg = buf.reduce((s, v) => s + v, 0) / buf.length;
                    micBar.style.width = `${Math.min(100, Math.round(avg * 1.8))}%`;
                    requestAnimationFrame(meterLoop);
                };
                meterLoop();
            } catch {
                micBtn.textContent = 'Chưa cấp quyền Mic';
            }
        });
    }

    const authHeaders = () => ({
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        ...(session?.access_token ? { 'Authorization': `Bearer ${session.access_token}` } : {}),
    });

    // 3. 3D HRTF Spatial Audio & Zero-Eavesdrop WebRTC Voice Engine
    const spatialVoice = new MayhenSpatialVoiceEngine({
        sendSignal: async (recipientUuid, type, payload) => {
            if (!session?.access_token || !config.endpoints?.voice_signal) return;
            await fetch(config.endpoints.voice_signal, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ recipient_uuid: recipientUuid, type, payload }),
            }).catch(() => {});
        },
        onDuckChange: (factor) => {
            viewer?.setAudioDuckLevel(factor);
        },
        onStatus: (msg) => showWorldToast(msg),
    });

    const updateVoiceUi = () => {
        if (!voiceBarEl) return;
        const inVoice = Boolean(activeVoiceGroup && activeVoiceGroup.id);
        voiceBarEl.hidden = !inVoice;
        if (!inVoice) return;

        const count = Array.isArray(activeVoiceGroup.members) ? activeVoiceGroup.members.length : 2;
        if (voiceStatusEl) {
            voiceStatusEl.textContent = `🎙️ Đàm thoại 3D (${count} người)`;
        }
        if (micToggleBtn) {
            micToggleBtn.textContent = spatialVoice.muted ? '🔇 Mic: Tắt' : '🎙️ Mic: Bật';
            micToggleBtn.classList.toggle('is-active', !spatialVoice.muted);
        }
        if (pttModeBtn) {
            pttModeBtn.textContent = spatialVoice.pushToTalk ? 'PTT: Bật' : 'PTT: Tắt';
            pttModeBtn.classList.toggle('is-active', spatialVoice.pushToTalk);
        }
        if (pttHoldBtn) {
            pttHoldBtn.hidden = !spatialVoice.pushToTalk;
        }
    };

    const updateDndUi = () => {
        if (!dndBtn) return;
        dndBtn.textContent = dndEnabled ? '🔕 Đang DND' : '🔔 Nhận mời';
        dndBtn.classList.toggle('is-dnd', dndEnabled);
    };

    // 4. Floating Projected 3D Peer Nameplates (Pooled DOM nodes, zero innerHTML XSS)
    const updateFloatingNameplates = (labels) => {
        if (viewer && spatialVoice.activeGroupId) {
            const nowPerf = performance.now();
            if (nowPerf - lastSpatialAudioUpdateMs > 65) {
                lastSpatialAudioUpdateMs = nowPerf;
                spatialVoice.updateSpatialPositions(viewer.getCameraTransform(), Array.from(activePeersMap.values()));
            }
        }
        if (!nameplatesEl) return;

        const seen = new Set();
        for (const item of labels || []) {
            const uuid = item.participant_uuid;
            if (!uuid) continue;
            seen.add(uuid);

            let el = nameplateNodes.get(uuid);
            if (!el) {
                el = document.createElement('button');
                el.type = 'button';
                el.className = 'mayhen_mv_nameplate';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'mayhen_mv_nameplate_name';
                const distSpan = document.createElement('span');
                distSpan.className = 'mayhen_mv_nameplate_dist';
                const emoteSpan = document.createElement('span');
                emoteSpan.className = 'mayhen_mv_nameplate_emote';
                el.append(nameSpan, distSpan, emoteSpan);
                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const peer = activePeersMap.get(uuid);
                    if (peer) openPeerMenu(peer);
                });
                nameplatesEl.appendChild(el);
                nameplateNodes.set(uuid, el);
            }

            el.classList.toggle('mayhen_mv_nameplate--vip', Boolean(item.is_vip));
            const nameSpan = el.children[0];
            const distSpan = el.children[1];
            const emoteSpan = el.children[2];
            const prefix = item.is_vip ? '👑 ' : '';
            const nextName = `${prefix}${item.display_name || 'Khách mời'}`;
            if (nameSpan.textContent !== nextName) nameSpan.textContent = nextName;
            const nextDist = `${Number(item.dist_m || 0).toFixed(1)}m`;
            if (distSpan.textContent !== nextDist) distSpan.textContent = nextDist;
            const nextEmote = item.emote && EMOTE_ICONS[item.emote] ? EMOTE_ICONS[item.emote] : '';
            if (emoteSpan.textContent !== nextEmote) emoteSpan.textContent = nextEmote;

            el.style.left = `${Math.round(item.screenX)}px`;
            el.style.top = `${Math.round(item.screenY)}px`;
            el.hidden = false;
        }

        for (const [uuid, el] of nameplateNodes.entries()) {
            if (!seen.has(uuid)) {
                el.remove();
                nameplateNodes.delete(uuid);
            }
        }
    };

    const openPeerMenu = (peer) => {
        if (!peerMenuEl || !peer) return;
        selectedPeerUuid = peer.participant_uuid;
        if (peerNameEl) {
            peerNameEl.textContent = `${peer.is_vip ? '👑 ' : ''}${peer.display_name || 'Khách mời'}`;
        }
        if (peerMetaEl) {
            const roleLabel = peer.role === 'host' ? 'Chủ thiệp' : (peer.is_vip ? 'Khách VIP' : 'Khách mời');
            const dist = typeof peer.dist_m === 'number' ? `${peer.dist_m.toFixed(1)}m` : 'gần bạn';
            peerMetaEl.textContent = `${roleLabel} • Cách bạn ${dist}`;
        }
        peerMenuEl.hidden = false;
    };

    const closePeerMenu = () => {
        selectedPeerUuid = null;
        if (peerMenuEl) peerMenuEl.hidden = true;
    };

    const renderConsentPrompt = (incomingRequests) => {
        if (!consentBoxEl) return;
        const first = Array.isArray(incomingRequests) && incomingRequests.length > 0 ? incomingRequests[0] : null;
        if (!first) {
            activeConsentReq = null;
            consentBoxEl.hidden = true;
            return;
        }
        activeConsentReq = first;
        const isVoice = first.channel === 'voice';
        const isGroupJoin = Boolean(first.target_group_id);
        if (consentChannelEl) {
            consentChannelEl.textContent = isVoice ? '🎙️ Yêu cầu Nói Chuyện (Voice)' : '💬 Yêu cầu Nhắn Tin (Chat)';
        }
        if (consentTextEl) {
            const actionLabel = isVoice ? 'trò chuyện giọng nói 3D' : 'mở phiên nhắn tin gần';
            const groupSuffix = isGroupJoin ? ' (xin gia nhập nhóm — cần 100% thành viên đồng ý)' : '';
            consentTextEl.textContent = `${first.requester_name || 'Một khách mời'} muốn ${actionLabel} với bạn${groupSuffix}.`;
        }
        if (consentTimerEl) {
            const remSec = Math.max(0, Math.ceil(((first.expires_at_ms || 0) - serverNowMs()) / 1000));
            consentTimerEl.textContent = `${remSec}s`;
        }
        consentBoxEl.hidden = false;
    };

    const renderTextGroupChat = (textGroup) => {
        activeTextGroup = textGroup && textGroup.id ? textGroup : null;
        if (!activeTextGroup) {
            lastTextGroupId = null;
            lastRenderedMsgSig = '';
            chatMinimized = false;
            if (chatDrawerEl) chatDrawerEl.hidden = true;
            if (openChatBtn) openChatBtn.hidden = true;
            return;
        }

        if (openChatBtn) openChatBtn.hidden = false;
        if (lastTextGroupId !== activeTextGroup.id) {
            lastTextGroupId = activeTextGroup.id;
            chatMinimized = false;
        }
        if (chatDrawerEl) chatDrawerEl.hidden = chatMinimized;

        const memberCount = Array.isArray(activeTextGroup.members) ? activeTextGroup.members.length : 2;
        if (chatTitleEl) {
            chatTitleEl.textContent = `💬 Nhóm Chat Gần (${memberCount} người)`;
        }

        const msgs = Array.isArray(activeTextGroup.messages) ? activeTextGroup.messages : [];
        const sig = `${activeTextGroup.id}:${msgs.length}:${msgs[msgs.length - 1]?.id || ''}`;
        if (sig === lastRenderedMsgSig || !chatMessagesEl) return;
        lastRenderedMsgSig = sig;

        chatMessagesEl.innerHTML = '';
        if (msgs.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'mayhen_mv_chat_msg';
            empty.textContent = 'Phiên nhắn tin riêng tư đã mở. Các bạn chỉ có thể nhắn khi đứng trong phạm vi gần.';
            chatMessagesEl.appendChild(empty);
        } else {
            for (const m of msgs) {
                const bubble = document.createElement('div');
                const isSelf = m.sender_uuid === session?.participant_uuid;
                bubble.className = `mayhen_mv_chat_msg${isSelf ? ' mayhen_mv_chat_msg--self' : ''}`;
                const author = document.createElement('strong');
                author.textContent = isSelf ? 'Bạn' : (m.sender_name || 'Khách mời');
                const body = document.createElement('span');
                body.textContent = m.text || '';
                bubble.append(author, body);
                chatMessagesEl.appendChild(bubble);
            }
            chatMessagesEl.scrollTop = chatMessagesEl.scrollHeight;
        }
    };

    // 5. Auto-detect optimal graphics tier when 'auto'
    const resolveEffectiveQuality = (pref) => {
        if (pref && pref !== 'auto') return pref;
        const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        const mem = navigator.deviceMemory || 4;
        if (isMobile) return mem <= 3 ? 'low' : 'medium';
        return mem >= 8 ? 'high' : 'medium';
    };

    const renderTablesDrawer = () => {
        const listEl = root.querySelector('[data-mv-tables-list]');
        if (!listEl) return;
        listEl.innerHTML = '';

        (config.tables || []).forEach((tbl) => {
            const card = document.createElement('div');
            card.className = 'mayhen_mv_table_card';
            const head = document.createElement('div');
            head.className = 'mayhen_mv_table_card_head';
            const titleStrong = document.createElement('strong');
            titleStrong.textContent = tbl.display_name || '';
            const typeSpan = document.createElement('span');
            typeSpan.textContent = String(tbl.table_type || 'standard').toUpperCase();
            head.append(titleStrong, typeSpan);
            card.appendChild(head);

            const row = document.createElement('div');
            row.className = 'mayhen_mv_seats_row';
            (tbl.seats || []).forEach((seat) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'mayhen_mv_seat_btn';
                const occ = occupiedSeatMap.get(seat.id);
                if (occ) {
                    const isMine = occ.participant_uuid === session?.participant_uuid;
                    btn.classList.add(isMine ? 'is-mine' : 'is-occupied');
                    btn.title = isMine ? 'Ghế của bạn' : `Đang ngồi: ${occ.display_name}`;
                }
                btn.textContent = `G${seat.seat_index}`;
                btn.addEventListener('click', () => handleOccupySeat(seat));
                row.appendChild(btn);
            });
            card.appendChild(row);
            listEl.appendChild(card);
        });
    };

    const handleOccupySeat = async (seat) => {
        try {
            const res = await fetch(`${config.endpoints.occupy_seat_base}/${seat.id}/occupy`, {
                method: 'POST',
                headers: authHeaders(),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showWorldToast(data.message || 'Không thể ngồi ghế này.');
                return;
            }
            activeSeatId = seat.id;
            const s = data.seat;
            if (viewer && s) {
                viewer.sitAtExactSeat(s.world_x, s.world_y, s.world_z, s.facing_yaw);
                viewer.highlightTargetBeacon(s.world_x, s.world_z, s.table_name);
            }
            const standBtn = root.querySelector('[data-mv-stand-up]');
            if (standBtn) standBtn.hidden = false;
            showWorldToast(data.message);
            scheduleNextSync(120);
        } catch {
            showWorldToast('Lỗi kết nối khi chọn ghế.');
        }
    };

    // 6. Unified Phase 4 & 5 Authoritative Sync Loop (Hosting & Redis Dual-Compatible)
    const scheduleNextSync = (delayMs) => {
        if (syncStopped) return;
        clearTimeout(syncTimer);
        syncTimer = setTimeout(runSyncTick, delayMs);
    };

    const refreshAccessToken = async () => {
        if (!session?.refresh_token) return false;
        const ref = await fetch(config.endpoints.refresh, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ refresh_token: session.refresh_token }),
        });
        if (!ref.ok) return false;
        const refData = await ref.json();
        if (refData.session) {
            session = refData.session;
            localStorage.setItem(storageKey, JSON.stringify(session));
            return true;
        }
        return false;
    };

    const runSyncTick = async () => {
        if (syncStopped || !session?.access_token) return;
        if (syncInFlight) {
            scheduleNextSync(400);
            return;
        }
        syncInFlight = true;

        const st = viewer ? viewer.getPlayerState() : { x: 0, y: 0, z: 23.4, yaw: 0, zone: 'plaza_gate', anim: 'idle' };
        let nextDelay = 1500;

        try {
            const res = await fetch(config.endpoints.sync, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({
                    x: st.x,
                    y: st.y,
                    z: st.z,
                    yaw: st.yaw,
                    anim: st.anim,
                    seq: ++inputSeq,
                    is_seated: activeSeatId !== null,
                    seat_id: activeSeatId,
                }),
            });

            if (res.status === 401) {
                await refreshAccessToken();
                nextDelay = 500;
            } else if (res.status === 403) {
                const errData = await res.json().catch(() => ({}));
                if (errData.code === 'EVENT_EXPIRED') {
                    syncStopped = true;
                    spatialVoice.disconnectAll();
                    showWorldToast(errData.message || 'Sự kiện đám cưới online đã kết thúc.');
                    return;
                }
            } else if (res.ok) {
                const data = await res.json();

                // Authoritative Server Reconciliation (anti-cheat / wall / restricted stage)
                if (data.spatial?.reconciled && data.spatial?.self && viewer) {
                    viewer.reconcileServerPosition(data.spatial.self.x, data.spatial.self.y, data.spatial.self.z);
                    if (data.spatial.reconcile_reason === 'STAGE_RESTRICTED_ZONE') {
                        showWorldToast('Khu vực Sân khấu chỉ dành cho Cô Dâu, Chú Rể và Ban tổ chức.');
                    }
                }

                // Online counter & AOI filtered peers
                const onlineEl = root.querySelector('[data-mv-hud-online]');
                if (onlineEl) onlineEl.textContent = `${data.spatial?.online_count || 1} đang online`;

                const peers = Array.isArray(data.spatial?.peers) ? data.spatial.peers : [];
                activePeersMap = new Map(peers.map((p) => [p.participant_uuid, p]));
                if (viewer) {
                    viewer.setRemotePeers(peers);
                }

                // Timeline lighting & Host announcements
                const phaseEl = root.querySelector('[data-mv-hud-phase]');
                const v2dPhase = root.querySelector('[data-mv-viewer2d-phase]');
                if (data.active_timeline) {
                    if (phaseEl) phaseEl.textContent = `Lịch trình: ${data.active_timeline.title}`;
                    if (v2dPhase) v2dPhase.textContent = data.active_timeline.title;
                    if (viewer && data.active_timeline.lighting_preset) {
                        viewer.applyTimelineLighting(data.active_timeline.lighting_preset);
                    }
                }

                if (data.announcement && data.announcement.message && annEl) {
                    annEl.textContent = `📢 ${data.announcement.message}`;
                    annEl.hidden = false;
                    if (viewer && data.announcement.trigger_fireworks) {
                        viewer.triggerCelebrationBurst();
                    }
                }

                // Banquet seats live occupancy
                occupiedSeatMap = new Map();
                (data.occupied_seats || []).forEach((s) => occupiedSeatMap.set(Number(s.seat_id), s));
                renderTablesDrawer();

                // Social State: DND, Hysteresis Warnings, Voice Group, Text Group, Consent Prompts
                if (data.social) {
                    dndEnabled = Boolean(data.social.dnd_invites);
                    updateDndUi();

                    if (Array.isArray(data.social.warnings) && data.social.warnings.length > 0) {
                        const nowMs = Date.now();
                        if (nowMs - lastWarningShownAt > 3000) {
                            lastWarningShownAt = nowMs;
                            showWorldToast(data.social.warnings[0]);
                        }
                    }

                    activeVoiceGroup = data.social.voice_group || null;
                    updateVoiceUi();
                    await spatialVoice.syncVoiceGroup(activeVoiceGroup);

                    if (Array.isArray(data.voice_signals) && data.voice_signals.length > 0) {
                        await spatialVoice.handleIncomingSignals(data.voice_signals);
                    }

                    renderTextGroupChat(data.social.text_group || null);
                    renderConsentPrompt(data.social.incoming_requests || []);
                }

                const highActivity = st.anim !== 'idle'
                    || Boolean(activeVoiceGroup)
                    || Boolean(activeTextGroup)
                    || Boolean(activeConsentReq)
                    || (data.social?.outgoing_requests?.length || 0) > 0;
                nextDelay = highActivity ? 700 : 1600;
            }
        } catch {
            nextDelay = 2000;
        } finally {
            syncInFlight = false;
            scheduleNextSync(nextDelay);
        }
    };

    // 7. Mount Live 3D World (with Ultra-Low 2D Viewer toggle)
    const enterWorld = async (joinedSession, assignedSeat) => {
        session = joinedSession;
        localStorage.setItem(storageKey, JSON.stringify(session));
        spatialVoice.initIdentity(session.participant_uuid);

        if (micStream) {
            micStream.getTracks().forEach((t) => t.stop());
            micStream = null;
        }

        if (lobbyEl) lobbyEl.hidden = true;
        if (stageEl) stageEl.hidden = false;

        const quality = resolveEffectiveQuality(session.preferred_quality);
        const qSelect = root.querySelector('[data-mv-quality-select]');
        if (qSelect) qSelect.value = quality;

        if (quality === 'viewer') {
            if (viewer2dEl) viewer2dEl.hidden = false;
            if (loaderEl) loaderEl.hidden = true;
        } else {
            await init3DViewer(quality, assignedSeat);
        }

        renderTablesDrawer();
        syncStopped = false;
        await runSyncTick();
    };

    const init3DViewer = async (quality, assignedSeat = null) => {
        if (viewer2dEl) viewer2dEl.hidden = true;
        if (viewer) {
            viewer.setQualityTier(quality);
            return;
        }
        if (loaderEl) loaderEl.hidden = false;

        try {
            viewer = new MayHenVirtualVenueViewer(canvasEl, {
                glbUrl: config.venue?.glb_url,
                colliderUrl: config.venue?.colliders_url,
                audioUrl: config.venue?.bgm_url,
                minimapCanvas: minimapEl,
                coupleTitle: `${(config.profile?.groom_name || 'CHÚ RỂ').toUpperCase()} & ${(config.profile?.bride_name || 'CÔ DÂU').toUpperCase()}`,
                onStatus: (msg) => {
                    if (loaderTextEl) loaderTextEl.textContent = msg;
                },
                onZoneChange: (z) => {
                    const zoneEl = root.querySelector('[data-mv-hud-zone]');
                    if (zoneEl) zoneEl.textContent = z.label;
                },
                onBoundaryHit: (label) => showWorldToast(`Chạm ranh giới: ${label}`),
                onMetrics: (m) => {
                    const fpsEl = root.querySelector('[data-mv-hud-fps]');
                    if (fpsEl) fpsEl.textContent = `${Math.round(m.fps || 0)} FPS`;
                },
                onRenderPeerLabels: (labels) => updateFloatingNameplates(labels),
                onSelectHotspot: (hs) => {
                    if (hs?.type === 'peer' && hs.peer) {
                        openPeerMenu(hs.peer);
                    } else if (hs?.type === 'table' && hs.tableNum) {
                        const drawer = root.querySelector('[data-mv-tables-drawer]');
                        if (drawer) drawer.hidden = false;
                        showWorldToast(`Đã chọn Bàn Tiệc số ${hs.tableNum} — Hãy chọn ghế trống để ngồi!`);
                    }
                },
            });

            viewer.setQualityTier(quality);
            if (session) {
                viewer.setLocalAvatarMeta({
                    display_name: session.display_name,
                    outfit: session.avatar_config?.outfit || (session.is_vip ? '#8b1e31' : '#1e293b'),
                    is_vip: Boolean(session.is_vip),
                    emote: null,
                });
            }
            await viewer.loadGLB();
            if (config.active_timeline?.lighting_preset) {
                viewer.applyTimelineLighting(config.active_timeline.lighting_preset);
            }
            if (assignedSeat?.seat_coords) {
                viewer.highlightTargetBeacon(assignedSeat.seat_coords.x, assignedSeat.seat_coords.z, assignedSeat.table_name);
                showWorldToast(`Bàn chỉ định của bạn: ${assignedSeat.table_name} (Ghế ${assignedSeat.seat_index}) — đã đánh dấu xanh trên bản đồ!`);
            }
            if (loaderEl) loaderEl.hidden = true;
        } catch {
            if (loaderEl) loaderEl.hidden = true;
            if (viewer2dEl) viewer2dEl.hidden = false;
            showWorldToast('Thiết bị không hỗ trợ WebGL2 — đã tự động chuyển sang Chế độ Xem 2D mượt mà.');
        }
    };

    // 8. Lobby Form Submission
    const joinForm = root.querySelector('[data-mv-join-form]');
    const joinErrEl = root.querySelector('[data-mv-join-error]');
    if (joinForm) {
        joinForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (joinErrEl) joinErrEl.hidden = true;
            const fd = new FormData(joinForm);
            const payload = {
                display_name: fd.get('display_name'),
                access_code: fd.get('access_code') || null,
                guest_token: config.prefill?.guest_token || null,
                avatar_id: fd.get('avatar_id'),
                preferred_quality: fd.get('preferred_quality'),
                terms_accepted: joinForm.querySelector('[name="terms_accepted"]').checked,
            };
            try {
                const res = await fetch(config.endpoints.join, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    if (joinErrEl) {
                        joinErrEl.textContent = data.message || 'Không thể tham gia sự kiện.';
                        joinErrEl.hidden = false;
                    }
                    return;
                }
                await enterWorld(data.session, data.assigned_seat);
            } catch {
                if (joinErrEl) {
                    joinErrEl.textContent = 'Không thể kết nối máy chủ. Vui lòng thử lại.';
                    joinErrEl.hidden = false;
                }
            }
        });
    }

    // 9. HUD Controls (Quality, Camera FPV/TPV, DND, Audio, Emotes, Voice, Consent, Peer Menu, Chat)
    root.querySelector('[data-mv-quality-select]')?.addEventListener('change', async (e) => {
        const val = e.target.value;
        if (val === 'viewer') {
            if (viewer2dEl) viewer2dEl.hidden = false;
            showWorldToast('Đã chuyển sang Chế độ Xem 2D siêu nhẹ (giữ nguyên phiên kết nối).');
        } else {
            await init3DViewer(val);
            showWorldToast(`Đã đổi chất lượng đồ họa sang ${val.toUpperCase()} không cần tải lại trang.`);
        }
    });

    root.querySelector('[data-mv-switch-3d]')?.addEventListener('click', async () => {
        const qSelect = root.querySelector('[data-mv-quality-select]');
        if (qSelect) qSelect.value = 'medium';
        await init3DViewer('medium');
    });

    camBtn?.addEventListener('click', () => {
        cameraMode = cameraMode === 'fpv' ? 'tpv' : 'fpv';
        viewer?.setCameraMode(cameraMode);
        camBtn.textContent = cameraMode === 'tpv' ? '🧍 TPV' : '👁️ FPV';
        showWorldToast(cameraMode === 'tpv' ? 'Góc nhìn thứ ba (TPV) — nhìn thấy nhân vật của bạn.' : 'Góc nhìn thứ nhất (FPV) — nhập vai trực tiếp.');
    });

    dndBtn?.addEventListener('click', async () => {
        const next = !dndEnabled;
        try {
            const res = await fetch(config.endpoints.social_dnd, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ enabled: next }),
            });
            if (res.ok) {
                dndEnabled = next;
                updateDndUi();
                showWorldToast(next ? 'Đã bật Không làm phiền — ẩn mọi lời mời trò chuyện mới.' : 'Đã mở lại chế độ nhận lời mời trò chuyện.');
            }
        } catch {
            showWorldToast('Không thể cập nhật trạng thái Không làm phiền.');
        }
    });

    root.querySelector('[data-mv-toggle-audio]')?.addEventListener('click', (e) => {
        if (!viewer) return;
        const next = !viewer.audioEnabled;
        viewer.setAudioEnabled(next);
        e.currentTarget.textContent = next ? '🔊 Đang phát' : '🔇 Tắt nhạc';
    });

    // Emotes
    root.querySelector('[data-mv-toggle-emotes]')?.addEventListener('click', () => {
        if (emoteBarEl) emoteBarEl.hidden = !emoteBarEl.hidden;
    });

    root.querySelectorAll('[data-mv-emote]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const emote = btn.dataset.mvEmote;
            if (!emote || !config.endpoints?.emote) return;
            try {
                const res = await fetch(config.endpoints.emote, {
                    method: 'POST',
                    headers: authHeaders(),
                    body: JSON.stringify({ emote }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    showWorldToast(data.message || 'Vui lòng chờ 1 giây giữa mỗi biểu cảm.');
                    return;
                }
                if (viewer) {
                    viewer.setLocalAvatarMeta({ emote });
                    clearTimeout(localEmoteTimer);
                    localEmoteTimer = setTimeout(() => viewer?.setLocalAvatarMeta({ emote: null }), 4000);
                }
                showWorldToast(`${EMOTE_ICONS[emote] || '✨'} Đã thực hiện biểu cảm!`);
                if (emoteBarEl) emoteBarEl.hidden = true;
            } catch {
                showWorldToast('Không thể gửi biểu cảm lúc này.');
            }
        });
    });

    // Peer Interaction Popover Actions (Separate Voice vs Text consent!)
    root.querySelector('[data-mv-peer-close]')?.addEventListener('click', closePeerMenu);

    const sendConversationInvite = async (channel) => {
        if (!selectedPeerUuid) return;
        const targetUuid = selectedPeerUuid;
        closePeerMenu();
        try {
            const res = await fetch(config.endpoints.social_request, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ target_uuid: targetUuid, channel }),
            });
            const data = await res.json();
            showWorldToast(data.message || (res.ok ? 'Đã gửi yêu cầu trò chuyện.' : 'Không thể gửi yêu cầu.'));
            if (res.ok) scheduleNextSync(200);
        } catch {
            showWorldToast('Lỗi kết nối khi gửi lời mời.');
        }
    };

    root.querySelector('[data-mv-peer-invite-voice]')?.addEventListener('click', () => sendConversationInvite('voice'));
    root.querySelector('[data-mv-peer-invite-chat]')?.addEventListener('click', () => sendConversationInvite('text'));

    root.querySelector('[data-mv-peer-block]')?.addEventListener('click', async () => {
        if (!selectedPeerUuid) return;
        const targetUuid = selectedPeerUuid;
        closePeerMenu();
        try {
            const res = await fetch(config.endpoints.social_block, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ target_uuid: targetUuid }),
            });
            const data = await res.json();
            showWorldToast(data.message || 'Đã chặn người dùng này.');
            scheduleNextSync(150);
        } catch {
            showWorldToast('Không thể chặn người dùng lúc này.');
        }
    });

    root.querySelector('[data-mv-peer-report]')?.addEventListener('click', async () => {
        if (!selectedPeerUuid) return;
        const targetUuid = selectedPeerUuid;
        closePeerMenu();
        try {
            const res = await fetch(config.endpoints.social_report, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({
                    target_uuid: targetUuid,
                    category: 'harassment',
                    detail: 'Báo cáo hành vi không phù hợp trong không gian đám cưới 3D.',
                }),
            });
            const data = await res.json();
            showWorldToast(data.message || 'Đã gửi báo cáo tới Chủ thiệp.');
        } catch {
            showWorldToast('Không thể gửi báo cáo lúc này.');
        }
    });

    // Consent Approve / Reject
    const submitConsentDecision = async (decision) => {
        if (!activeConsentReq?.id) return;
        const reqId = activeConsentReq.id;
        if (consentBoxEl) consentBoxEl.hidden = true;
        activeConsentReq = null;
        try {
            const res = await fetch(config.endpoints.social_decide, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ request_id: reqId, decision }),
            });
            const data = await res.json();
            showWorldToast(data.message || (decision === 'approve' ? 'Đã đồng ý.' : 'Đã từ chối.'));
            scheduleNextSync(150);
        } catch {
            showWorldToast('Lỗi khi xử lý phản hồi đồng thuận.');
        }
    };

    consentApproveBtn?.addEventListener('click', () => submitConsentDecision('approve'));
    consentRejectBtn?.addEventListener('click', () => submitConsentDecision('reject'));

    // Voice Controls & Push-to-Talk (V hotkey)
    micToggleBtn?.addEventListener('click', async () => {
        if (spatialVoice.pushToTalk) {
            spatialVoice.setPushToTalkMode(false);
        }
        try {
            if (spatialVoice.muted) await spatialVoice.ensureLocalMic();
            spatialVoice.setMuted(!spatialVoice.muted);
        } catch {
            showWorldToast('Trình duyệt chưa cấp quyền Microphone.');
        }
        updateVoiceUi();
    });

    pttModeBtn?.addEventListener('click', () => {
        spatialVoice.setPushToTalkMode(!spatialVoice.pushToTalk);
        updateVoiceUi();
        showWorldToast(spatialVoice.pushToTalk ? 'Đã bật Push-to-Talk — giữ phím V để nói.' : 'Đã tắt Push-to-Talk.');
    });

    const setPttActive = (pressed) => {
        if (!spatialVoice.pushToTalk || !activeVoiceGroup) return;
        spatialVoice.setPushToTalkPressed(pressed);
        pttHoldBtn?.classList.toggle('is-speaking', pressed);
        updateVoiceUi();
    };

    pttHoldBtn?.addEventListener('pointerdown', () => setPttActive(true));
    pttHoldBtn?.addEventListener('pointerup', () => setPttActive(false));
    pttHoldBtn?.addEventListener('pointercancel', () => setPttActive(false));

    window.addEventListener('keydown', (e) => {
        if (e.code === 'KeyV' && !e.repeat && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            setPttActive(true);
        }
    });
    window.addEventListener('keyup', (e) => {
        if (e.code === 'KeyV') setPttActive(false);
    });

    leaveVoiceBtn?.addEventListener('click', async () => {
        spatialVoice.disconnectAll();
        activeVoiceGroup = null;
        updateVoiceUi();
        await fetch(config.endpoints.social_leave, {
            method: 'POST',
            headers: authHeaders(),
            body: JSON.stringify({ channel: 'voice' }),
        }).catch(() => {});
        showWorldToast('Bạn đã rời khỏi nhóm đàm thoại Voice.');
    });

    // Proximity Group Text Chat
    chatFormEl?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeTextGroup?.id || !chatInputEl) return;
        const text = chatInputEl.value.trim();
        if (!text) return;
        chatInputEl.value = '';
        try {
            const res = await fetch(config.endpoints.social_chat, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ group_id: activeTextGroup.id, message: text }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showWorldToast(data.message || 'Không thể gửi tin nhắn.');
                return;
            }
            scheduleNextSync(100);
        } catch {
            showWorldToast('Lỗi kết nối khi gửi tin nhắn.');
        }
    });

    root.querySelector('[data-mv-leave-chat]')?.addEventListener('click', async () => {
        await fetch(config.endpoints.social_leave, {
            method: 'POST',
            headers: authHeaders(),
            body: JSON.stringify({ channel: 'text' }),
        }).catch(() => {});
        renderTextGroupChat(null);
        showWorldToast('Bạn đã rời nhóm chat gần.');
    });

    root.querySelector('[data-mv-close-chat]')?.addEventListener('click', () => {
        chatMinimized = true;
        if (chatDrawerEl) chatDrawerEl.hidden = true;
    });

    openChatBtn?.addEventListener('click', () => {
        chatMinimized = !chatMinimized;
        if (chatDrawerEl) chatDrawerEl.hidden = chatMinimized;
    });

    // Seating, Tour, Fireworks
    root.querySelector('[data-mv-find-seat]')?.addEventListener('click', async () => {
        try {
            const res = await fetch(config.endpoints.my_seat, { headers: authHeaders() });
            const data = await res.json();
            if (data.assigned_seat) {
                const s = data.assigned_seat;
                if (viewer) viewer.highlightTargetBeacon(s.seat_coords.x, s.seat_coords.z, s.table_name);
                showWorldToast(`Bàn của bạn: ${s.table_name} — Ghế ${s.seat_index}. Đã đánh dấu trên bản đồ!`);
            } else {
                const drawer = root.querySelector('[data-mv-tables-drawer]');
                if (drawer) drawer.hidden = false;
                showWorldToast('Bạn là khách tự do — hãy chọn bất kỳ ghế trống nào trong Sơ Đồ 16 Bàn.');
            }
        } catch {
            showWorldToast('Không thể tra cứu bàn lúc này.');
        }
    });

    root.querySelector('[data-mv-open-tables]')?.addEventListener('click', () => {
        const drawer = root.querySelector('[data-mv-tables-drawer]');
        if (drawer) drawer.hidden = !drawer.hidden;
    });

    root.querySelector('[data-mv-close-drawer]')?.addEventListener('click', () => {
        const drawer = root.querySelector('[data-mv-tables-drawer]');
        if (drawer) drawer.hidden = true;
    });

    root.querySelector('[data-mv-stand-up]')?.addEventListener('click', async (e) => {
        if (viewer) viewer.standUp();
        e.currentTarget.hidden = true;
        activeSeatId = null;
        await fetch(config.endpoints.release_seat, { method: 'POST', headers: authHeaders() }).catch(() => {});
        showWorldToast('Bạn đã đứng dậy khỏi ghế.');
        scheduleNextSync(150);
    });

    root.querySelector('[data-mv-tour]')?.addEventListener('click', () => {
        if (!viewer) return;
        viewer.setCinematicTour(!viewer.cinematicTourActive);
    });

    root.querySelector('[data-mv-fireworks]')?.addEventListener('click', () => {
        if (!viewer) return;
        viewer.triggerCelebrationBurst();
        showWorldToast('🎆 Đã kích hoạt pháo hoa chúc mừng đôi uyên ương!');
    });

    // Mobile Analog Joystick
    const joy = root.querySelector('[data-mv-joystick]');
    const knob = root.querySelector('[data-mv-joystick-knob]');
    if (joy && knob) {
        let activePointer = null;
        const maxR = 34;
        const updateJoy = (clientX, clientY) => {
            const rect = joy.getBoundingClientRect();
            const cx = rect.left + rect.width / 2;
            const cy = rect.top + rect.height / 2;
            let dx = clientX - cx;
            let dy = clientY - cy;
            const d = Math.hypot(dx, dy);
            if (d > maxR) {
                dx = (dx / d) * maxR;
                dy = (dy / d) * maxR;
            }
            knob.style.transform = `translate(calc(-50% + ${dx}px), calc(-50% + ${dy}px))`;
            if (viewer) viewer.setVirtualJoystick(dx / maxR, -dy / maxR);
        };
        joy.addEventListener('pointerdown', (e) => {
            activePointer = e.pointerId;
            joy.setPointerCapture?.(e.pointerId);
            updateJoy(e.clientX, e.clientY);
        });
        joy.addEventListener('pointermove', (e) => {
            if (e.pointerId !== activePointer) return;
            updateJoy(e.clientX, e.clientY);
        });
        const endJoy = () => {
            activePointer = null;
            knob.style.transform = 'translate(-50%, -50%)';
            if (viewer) viewer.setVirtualJoystick(0, 0);
        };
        joy.addEventListener('pointerup', endJoy);
        joy.addEventListener('pointercancel', endJoy);
    }

    root.querySelector('[data-mv-mob-sprint]')?.addEventListener('pointerdown', () => viewer?.setSprint(true));
    root.querySelector('[data-mv-mob-sprint]')?.addEventListener('pointerup', () => viewer?.setSprint(false));
    root.querySelector('[data-mv-mob-jump]')?.addEventListener('click', () => viewer?.jump());

    window.addEventListener('beforeunload', () => {
        syncStopped = true;
        clearTimeout(syncTimer);
        spatialVoice.disconnectAll();
    });
}
