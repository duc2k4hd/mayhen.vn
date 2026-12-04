/**
 * Mayhen Wedding Metaverse — 3D HRTF Spatial Audio & WebRTC Proximity Voice Engine
 * - Pure Vanilla ES Module (Zero external libraries, Zero CDN).
 * - Uses WebAudio PannerNode (HRTF left/right stereo panning + 0-3-6-10m distance attenuation).
 * - Smooth Audio Ducking for background wedding music when Voice Chat is active.
 * - Push-to-Talk (V key / hold button), Mute, Noise Suppression, Echo Cancellation.
 * - Zero default recording; WebRTC signaling strictly gated by server-verified Voice Group membership.
 */
export class MayhenSpatialVoiceEngine {
    constructor(options = {}) {
        this.sendSignal = options.sendSignal || (async () => {});
        this.onDuckChange = options.onDuckChange || (() => {});
        this.onStatus = options.onStatus || (() => {});

        this.audioCtx = null;
        this.masterCompressor = null;
        this.localStream = null;
        this.muted = true; // Mặc định TẮT mic vì quyền riêng tư
        this.pushToTalk = false;
        this.activeGroupId = null;
        this.selfUuid = null;

        /** @type {Map<string, { pc: RTCPeerConnection, panner: PannerNode|null, gain: GainNode|null, audioEl: HTMLAudioElement|null }>} */
        this.peers = new Map();
    }

    initIdentity(selfUuid) {
        this.selfUuid = selfUuid;
    }

    _ensureAudioContext() {
        if (!this.audioCtx) {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return null;
            this.audioCtx = new AudioCtx();
            this.masterCompressor = this.audioCtx.createDynamicsCompressor();
            this.masterCompressor.threshold.value = -14;
            this.masterCompressor.knee.value = 18;
            this.masterCompressor.ratio.value = 6;
            this.masterCompressor.connect(this.audioCtx.destination);
        }
        if (this.audioCtx.state === 'suspended') {
            this.audioCtx.resume().catch(() => {});
        }
        return this.audioCtx;
    }

    async ensureLocalMic() {
        if (this.localStream) return this.localStream;
        if (!navigator.mediaDevices?.getUserMedia) {
            throw new Error('MIC_UNSUPPORTED');
        }
        this.localStream = await navigator.mediaDevices.getUserMedia({
            audio: {
                echoCancellation: true,
                noiseSuppression: true,
                autoGainControl: true,
            },
            video: false,
        });
        this._applyMuteState();
        return this.localStream;
    }

    setMuted(muted) {
        this.muted = Boolean(muted);
        this._applyMuteState();
    }

    setPushToTalkMode(enabled) {
        this.pushToTalk = Boolean(enabled);
        if (this.pushToTalk) {
            this.muted = true;
            this._applyMuteState();
        }
    }

    setPushToTalkPressed(pressed) {
        if (!this.pushToTalk) return;
        this.muted = !pressed;
        this._applyMuteState();
    }

    _applyMuteState() {
        if (!this.localStream) return;
        this.localStream.getAudioTracks().forEach((t) => {
            t.enabled = !this.muted;
        });
    }

    /**
     * Đồng bộ danh sách thành viên nhóm Voice đã được 100% đồng ý từ server.
     */
    async syncVoiceGroup(voiceGroup) {
        if (!voiceGroup || !voiceGroup.id || !Array.isArray(voiceGroup.members) || voiceGroup.members.length < 2) {
            if (this.activeGroupId !== null) {
                this.disconnectAll();
            }
            return;
        }

        this.activeGroupId = voiceGroup.id;
        this._ensureAudioContext();
        this.onDuckChange(0.38); // Duck background music smoothly (-8 dB)

        const targetUuids = new Set(voiceGroup.members.filter((u) => u && u !== this.selfUuid));

        // Đóng kết nối với người đã rời nhóm
        for (const uuid of Array.from(this.peers.keys())) {
            if (!targetUuids.has(uuid)) {
                this._closePeer(uuid);
            }
        }

        try {
            await this.ensureLocalMic();
        } catch {
            this.onStatus('Chưa cấp quyền Microphone — bạn vẫn có thể nghe người trong nhóm.');
        }

        // Thiết lập kết nối WebRTC với các thành viên mới trong nhóm (quy ước lexicographical initiator tránh glare)
        for (const remoteUuid of targetUuids) {
            if (!this.peers.has(remoteUuid)) {
                const isInitiator = String(this.selfUuid) < String(remoteUuid);
                await this._createPeerConnection(remoteUuid, isInitiator);
            }
        }
    }

    async handleIncomingSignals(signals) {
        if (!Array.isArray(signals) || !signals.length || !this.activeGroupId) return;
        for (const sig of signals) {
            const from = sig.from_uuid;
            if (!from || from === this.selfUuid) continue;
            if (sig.type === 'hangup') {
                this._closePeer(from);
                continue;
            }
            let entry = this.peers.get(from);
            if (!entry) {
                entry = await this._createPeerConnection(from, false);
            }
            if (!entry) continue;

            try {
                if (sig.type === 'offer' && sig.payload?.sdp) {
                    await entry.pc.setRemoteDescription(new RTCSessionDescription(sig.payload));
                    const answer = await entry.pc.createAnswer();
                    await entry.pc.setLocalDescription(answer);
                    await this.sendSignal(from, 'answer', { type: answer.type, sdp: answer.sdp });
                } else if (sig.type === 'answer' && sig.payload?.sdp) {
                    if (entry.pc.signalingState === 'have-local-offer') {
                        await entry.pc.setRemoteDescription(new RTCSessionDescription(sig.payload));
                    }
                } else if (sig.type === 'ice' && sig.payload?.candidate) {
                    await entry.pc.addIceCandidate(new RTCIceCandidate(sig.payload));
                }
            } catch {
                // Ignore transient signaling races
            }
        }
    }

    /**
     * Cập nhật vị trí tai nghe (Camera) và tọa độ từng người nói để định hướng 3D HRTF Trái/Phải & suy hao 0-3-6-10m.
     */
    updateSpatialPositions(camTransform, peerPositions) {
        const ctx = this.audioCtx;
        if (!ctx || !this.peers.size) return;
        const t = ctx.currentTime;

        const listener = ctx.listener;
        const fx = -Math.sin(camTransform.yaw);
        const fz = -Math.cos(camTransform.yaw);

        if (listener.positionX) {
            listener.positionX.setTargetAtTime(camTransform.x, t, 0.05);
            listener.positionY.setTargetAtTime(camTransform.y, t, 0.05);
            listener.positionZ.setTargetAtTime(camTransform.z, t, 0.05);
            listener.forwardX.setTargetAtTime(fx, t, 0.05);
            listener.forwardY.setTargetAtTime(0, t, 0.05);
            listener.forwardZ.setTargetAtTime(fz, t, 0.05);
            listener.upX.setTargetAtTime(0, t, 0.05);
            listener.upY.setTargetAtTime(1, t, 0.05);
            listener.upZ.setTargetAtTime(0, t, 0.05);
        }

        const map = new Map((peerPositions || []).map((p) => [p.participant_uuid, p]));
        for (const [uuid, entry] of this.peers.entries()) {
            const p = map.get(uuid);
            if (!p || !entry.panner || !entry.gain) continue;

            if (entry.panner.positionX) {
                entry.panner.positionX.setTargetAtTime(Number(p.x) || 0, t, 0.06);
                entry.panner.positionY.setTargetAtTime((Number(p.y) || 0) + 1.55, t, 0.06);
                entry.panner.positionZ.setTargetAtTime(Number(p.z) || 0, t, 0.06);
            }

            // Distance attenuation chuẩn mục 14: 0-3m rõ 100%, 3-6m giảm dần, 6-10m nhỏ, >11.5m tắt tiếng
            const dist = Math.hypot((Number(p.x) || 0) - camTransform.x, (Number(p.z) || 0) - camTransform.z);
            let gainVal = 1.0;
            if (dist <= 3.0) gainVal = 1.0;
            else if (dist <= 6.0) gainVal = 1.0 - ((dist - 3.0) / 3.0) * 0.52;
            else if (dist <= 10.5) gainVal = 0.48 - ((dist - 6.0) / 4.5) * 0.36;
            else gainVal = 0.0;

            entry.gain.gain.setTargetAtTime(Math.max(0.0, gainVal), t, 0.08);
        }
    }

    disconnectAll() {
        for (const uuid of Array.from(this.peers.keys())) {
            this._closePeer(uuid);
        }
        this.activeGroupId = null;
        this.onDuckChange(1.0); // Khôi phục âm lượng nhạc nền mượt mà
    }

    async _createPeerConnection(remoteUuid, isInitiator) {
        if (typeof RTCPeerConnection === 'undefined') return null;
        const pc = new RTCPeerConnection({
            iceServers: [{ urls: 'stun:stun.l.google.com:19302' }],
        });

        const entry = { pc, panner: null, gain: null, audioEl: null };
        this.peers.set(remoteUuid, entry);

        if (this.localStream) {
            this.localStream.getAudioTracks().forEach((track) => pc.addTrack(track, this.localStream));
        }

        pc.onicecandidate = (e) => {
            if (e.candidate) {
                this.sendSignal(remoteUuid, 'ice', e.candidate.toJSON()).catch(() => {});
            }
        };

        pc.ontrack = (e) => {
            const stream = e.streams[0];
            if (!stream) return;
            const ctx = this._ensureAudioContext();
            if (ctx && this.masterCompressor) {
                // Chrome requires an attached muted Audio element for remote WebRTC stream playback into WebAudio
                const el = new Audio();
                el.srcObject = stream;
                el.muted = true;
                el.play().catch(() => {});
                entry.audioEl = el;

                const src = ctx.createMediaStreamSource(stream);
                const panner = ctx.createPanner();
                panner.panningModel = 'HRTF';
                panner.distanceModel = 'linear';
                panner.refDistance = 3.0;
                panner.maxDistance = 11.5;
                panner.rolloffFactor = 1.0;

                const gain = ctx.createGain();
                gain.gain.value = 1.0;

                src.connect(panner);
                panner.connect(gain);
                gain.connect(this.masterCompressor);
                entry.panner = panner;
                entry.gain = gain;
            }
        };

        if (isInitiator) {
            const offer = await pc.createOffer({ offerToReceiveAudio: true });
            await pc.setLocalDescription(offer);
            await this.sendSignal(remoteUuid, 'offer', { type: offer.type, sdp: offer.sdp });
        }

        return entry;
    }

    _closePeer(uuid) {
        const entry = this.peers.get(uuid);
        if (!entry) return;
        try { entry.pc.close(); } catch {}
        try { entry.panner?.disconnect(); } catch {}
        try { entry.gain?.disconnect(); } catch {}
        if (entry.audioEl) {
            entry.audioEl.srcObject = null;
        }
        this.peers.delete(uuid);
    }
}
