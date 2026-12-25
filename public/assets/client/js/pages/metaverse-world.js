import { MayHenVirtualVenueViewer } from '/assets/virtual-venues/royal-crimson-marquee/v1/mayhen-webgl-glb-viewer.js?v=20261225-light3';
import { MayhenSpatialVoiceEngine } from '/assets/client/js/pages/metaverse-spatial-audio.js';

const root = document.querySelector('[data-mv-world]');
const bootstrapEl = document.getElementById('mayhen_mv_bootstrap');

if (root && bootstrapEl) {
    const config = JSON.parse(bootstrapEl.textContent || '{}');
    const csrf = root.dataset.csrf || '';
    const storageKey = `mayhen_mv_session_${config.event?.slug || 'default'}`;
    const tabParticipantKey = `mayhen_mv_tab_uuid_${config.event?.slug || 'default'}`;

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
    const moreMenuEl = root.querySelector('[data-mv-more-menu]');
    const moreToggleBtn = root.querySelector('[data-mv-toggle-more]');
    const camBtn = root.querySelector('[data-mv-toggle-cam]');
    const dndBtn = root.querySelector('[data-mv-toggle-dnd]');

    // Phase 6 & 7 elements (Livestream LED, VIP FX Banner, Paid MC, Shop & Memory Wishes)
    const livePillBtn = root.querySelector('[data-mv-live-pill]');
    const livePipEl = root.querySelector('[data-mv-live-pip]');
    const livePipTitleEl = root.querySelector('[data-mv-live-pip-title]');
    const livePipImgEl = root.querySelector('[data-mv-live-pip-img]');
    const livePipVideoEl = root.querySelector('[data-mv-live-pip-video]');
    const livePipYtEl = root.querySelector('[data-mv-live-pip-yt]');
    const mcLivePillEl = root.querySelector('[data-mv-mc-live-pill]');
    const mcCallBoxEl = root.querySelector('[data-mv-mc-call]');
    const mcCallTimerEl = root.querySelector('[data-mv-mc-call-timer]');
    const mcStartBtn = root.querySelector('[data-mv-mc-start-btn]');
    const fxBannerEl = root.querySelector('[data-mv-fx-banner]');
    const fxIconEl = root.querySelector('[data-mv-fx-icon]');
    const fxTitleEl = root.querySelector('[data-mv-fx-title]');
    const fxWishEl = root.querySelector('[data-mv-fx-wish]');
    const shopDrawerEl = root.querySelector('[data-mv-shop-drawer]');
    const giftListEl = root.querySelector('[data-mv-gift-list]');
    const giftWishInput = root.querySelector('[data-mv-gift-wish]');
    const giftQrBox = root.querySelector('[data-mv-gift-qr]');
    const giftQrImg = root.querySelector('[data-mv-gift-qr-img]');
    const giftQrMeta = root.querySelector('[data-mv-gift-qr-meta]');
    const mcInfoEl = root.querySelector('[data-mv-mc-info]');
    const mcQueueStatusEl = root.querySelector('[data-mv-mc-queue-status]');
    const mcMicBadgeEl = root.querySelector('[data-mv-mc-mic-badge]');
    const mcRulesCheck = root.querySelector('[data-mv-mc-rules]');
    const mcQrBox = root.querySelector('[data-mv-mc-qr]');
    const mcQrImg = root.querySelector('[data-mv-mc-qr-img]');
    const mcQrMeta = root.querySelector('[data-mv-mc-qr-meta]');
    const wishFormEl = root.querySelector('[data-mv-wish-form]');
    const wishInputEl = root.querySelector('[data-mv-wish-input]');
    const albumModalEl = root.querySelector('[data-mv-album-modal]');
    const albumImgEl = root.querySelector('[data-mv-album-img]');
    const albumCounterEl = root.querySelector('[data-mv-album-counter]');
    let albumPhotoIdx = 0;

    // Photobooth Live Capture, Flash, Preview/Save & NPC Story Dialog Elements
    const photoboothBarEl = root.querySelector('[data-mv-photobooth-bar]');
    const photoboothCountEl = root.querySelector('[data-mv-photobooth-count]');
    const photoFlashEl = root.querySelector('[data-mv-photo-flash]');
    const photoCountdownEl = root.querySelector('[data-mv-photo-countdown]');
    const photoModalEl = root.querySelector('[data-mv-photo-modal]');
    const photoPreviewImg = root.querySelector('[data-mv-photo-preview]');
    const photoPromptEl = root.querySelector('[data-mv-photo-prompt]');
    const npcDialogEl = root.querySelector('[data-mv-npc-dialog]');
    const npcAvatarEl = root.querySelector('[data-mv-npc-avatar]');
    const npcTitleEl = root.querySelector('[data-mv-npc-title]');
    const npcSubEl = root.querySelector('[data-mv-npc-sub]');
    const npcBodyEl = root.querySelector('[data-mv-npc-body]');
    const npcFooterEl = root.querySelector('[data-mv-npc-footer]');
    const rightLedLayerEl = root.querySelector('[data-mv-right-led-layer]');
    const rightLedQuadEl = root.querySelector('[data-mv-right-led-quad]');
    const rightLedBarEl = root.querySelector('[data-mv-right-led-bar]');
    const rightLedMuteBtn = root.querySelector('[data-mv-right-led-mute]');
    const rightLedExpandBtn = root.querySelector('[data-mv-right-led-expand]');
    const videoModalEl = root.querySelector('[data-mv-video-modal]');
    const videoModalStageEl = root.querySelector('[data-mv-video-modal-stage]');
    const djStageBarEl = root.querySelector('[data-mv-dj-stage-bar]');
    const djStageStatusEl = root.querySelector('[data-mv-dj-stage-status]');
    const djDanceBtn = root.querySelector('[data-mv-dj-dance-btn]');
    const djGoStageBtn = root.querySelector('[data-mv-dj-go-stage]');
    const djStopDanceBtn = root.querySelector('[data-mv-dj-stop-dance]');
    const djDeckDrawerEl = root.querySelector('[data-mv-dj-deck-drawer]');
    const djOpenDockBtn = root.querySelector('[data-mv-open-dj-deck]');
    const djOpenMenuBtn = root.querySelector('[data-mv-open-dj-deck-menu]');
    const djPermNoteEl = root.querySelector('[data-mv-dj-perm-note]');
    const djListHintEl = root.querySelector('[data-mv-dj-list-hint]');
    const djNowBadgeEl = root.querySelector('[data-mv-dj-now-badge]');
    const djTotalMetaEl = root.querySelector('[data-mv-dj-total-meta]');
    const djNowTitleEl = root.querySelector('[data-mv-dj-now-title]');
    const djNowArtistEl = root.querySelector('[data-mv-dj-now-artist]');
    const djUpdatedByEl = root.querySelector('[data-mv-dj-updated-by]');
    const djSpatialMetaEl = root.querySelector('[data-mv-dj-spatial-meta]');
    const djSeekEl = root.querySelector('[data-mv-dj-seek]');
    const djCurTimeEl = root.querySelector('[data-mv-dj-cur-time]');
    const djDurTimeEl = root.querySelector('[data-mv-dj-dur-time]');
    const djPrevBtn = root.querySelector('[data-mv-dj-prev]');
    const djPlayToggleBtn = root.querySelector('[data-mv-dj-play-toggle]');
    const djNextBtn = root.querySelector('[data-mv-dj-next]');
    const djVolEl = root.querySelector('[data-mv-dj-vol]');
    const djPlaylistEl = root.querySelector('[data-mv-dj-playlist]');
    const djYtHostEl = root.querySelector('[data-mv-dj-yt-host]');
    const audioChipBtn = root.querySelector('[data-mv-toggle-audio]');
    const mobAudioBtn = root.querySelector('[data-mv-mob-audio]');
    const mobScheduleBtn = root.querySelector('[data-mv-mob-schedule]');
    const mobSettingsBtn = root.querySelector('[data-mv-mob-settings-toggle]');
    const hudChipsEl = root.querySelector('[data-mv-hud-chips]');
    const mobOnlineEl = root.querySelector('[data-mv-mob-online]');
    const mobZoneSheetEl = root.querySelector('[data-mv-hud-zone-sheet]');
    let lastCapturedPhoto = null;
    let photoBusy = false;

    // Right Stage LED Screen Media Engine (YouTube Auto-Loop / Direct MP4 / Default / Livestream Priority Override)
    const parseWeddingVideoSource = (rawUrl) => {
        const clean = String(rawUrl || '').trim();
        if (!clean) return { type: 'default', url: '', youtubeId: null };
        try {
            const u = new URL(clean);
            const host = u.hostname.replace(/^www\./i, '').toLowerCase();
            let ytId = null;
            if (host === 'youtu.be') {
                ytId = u.pathname.replace(/^\/+/, '').split('/')[0] || null;
            } else if (host === 'youtube.com' || host === 'm.youtube.com' || host === 'youtube-nocookie.com') {
                if (u.pathname === '/watch') {
                    ytId = u.searchParams.get('v');
                } else {
                    const m = u.pathname.match(/^\/(embed|shorts|live|v)\/([A-Za-z0-9_-]{6,20})/);
                    if (m) ytId = m[2];
                }
            }
            if (ytId && /^[A-Za-z0-9_-]{6,20}$/.test(ytId)) {
                return { type: 'youtube', url: clean, youtubeId: ytId };
            }
            if (u.protocol === 'https:' || u.protocol === 'http:') {
                return { type: 'mp4', url: clean, youtubeId: null };
            }
        } catch {
            return { type: 'default', url: '', youtubeId: null };
        }
        return { type: 'default', url: '', youtubeId: null };
    };

    const rightLedMedia = parseWeddingVideoSource(config.profile?.wedding_video_url || '');
    let rightLedIframeEl = null;
    let rightLedMp4El = null;
    let rightLedMuted = true;
    let rightLedPausedForLive = false;
    let rightLedLastMatrix = '';

    const sendYoutubeCommand = (func, args = []) => {
        if (!rightLedIframeEl?.contentWindow) return;
        try {
            rightLedIframeEl.contentWindow.postMessage(JSON.stringify({ event: 'command', func, args }), '*');
        } catch {}
    };

    const updateRightLedMuteButton = () => {
        if (!rightLedMuteBtn) return;
        rightLedMuteBtn.textContent = rightLedMuted ? '🔇 Bật tiếng Video' : '🔊 Đang phát tiếng';
        rightLedMuteBtn.classList.toggle('is-active', !rightLedMuted);
    };

    const initRightLedMediaPlayer = () => {
        if (!viewer) return;
        if (rightLedMedia.type === 'default') {
            if (rightLedLayerEl) rightLedLayerEl.hidden = true;
            if (rightLedBarEl) rightLedBarEl.hidden = true;
            viewer.setRightLedVideoSource('default', null);
            return;
        }

        if (rightLedMedia.type === 'youtube' && rightLedMedia.youtubeId && rightLedQuadEl) {
            if (!rightLedIframeEl) {
                const vid = encodeURIComponent(rightLedMedia.youtubeId);
                const origin = encodeURIComponent(window.location.origin);
                const iframe = document.createElement('iframe');
                iframe.src = `https://www.youtube.com/embed/${vid}?autoplay=1&mute=1&loop=1&playlist=${vid}&controls=0&rel=0&playsinline=1&modestbranding=1&iv_load_policy=3&fs=0&disablekb=1&enablejsapi=1&origin=${origin}`;
                iframe.title = `Video cưới ${config.profile?.groom_name || ''} & ${config.profile?.bride_name || ''}`;
                iframe.allow = 'autoplay; encrypted-media; picture-in-picture';
                iframe.referrerPolicy = 'strict-origin-when-cross-origin';
                iframe.addEventListener('load', () => {
                    // Register YouTube IFrame postMessage listener so ENDED state (0) triggers bulletproof backup loop!
                    try {
                        iframe.contentWindow?.postMessage(JSON.stringify({ event: 'listening' }), '*');
                        if (rightLedPausedForLive) {
                            sendYoutubeCommand('pauseVideo');
                        } else {
                            sendYoutubeCommand('playVideo');
                        }
                    } catch {}
                });
                rightLedQuadEl.innerHTML = '';
                rightLedQuadEl.appendChild(iframe);
                rightLedIframeEl = iframe;
            }
            viewer.setRightLedVideoSource('youtube', null);
            updateRightLedMuteButton();
            return;
        }

        if (rightLedMedia.type === 'mp4' && rightLedMedia.url) {
            if (!rightLedMp4El) {
                const v = document.createElement('video');
                v.src = rightLedMedia.url;
                v.crossOrigin = 'anonymous';
                v.autoplay = true;
                v.loop = true;
                v.muted = true;
                v.playsInline = true;
                v.preload = 'auto';
                v.addEventListener('ended', () => {
                    v.currentTime = 0;
                    v.play().catch(() => {});
                });
                v.play().catch(() => {});
                rightLedMp4El = v;
            }
            viewer.setRightLedVideoSource('mp4', rightLedMp4El);
            updateRightLedMuteButton();
        }
    };

    // Bulletproof infinite-loop listener for YouTube ENDED (info === 0)
    window.addEventListener('message', (ev) => {
        if (!rightLedIframeEl || rightLedMedia.type !== 'youtube') return;
        if (typeof ev.origin === 'string' && !ev.origin.includes('youtube')) return;
        try {
            const payload = typeof ev.data === 'string' ? JSON.parse(ev.data) : ev.data;
            const state = payload?.event === 'onStateChange' ? payload.info : payload?.info?.playerState;
            if (state === 0 && !rightLedPausedForLive) {
                sendYoutubeCommand('seekTo', [0, true]);
                sendYoutubeCommand('playVideo');
            }
        } catch {}
    });

    const handleRightLedScreenProjection = (proj) => {
        if (!proj || rightLedMedia.type === 'default') {
            if (rightLedLayerEl && !rightLedLayerEl.hidden) rightLedLayerEl.hidden = true;
            if (rightLedBarEl && !rightLedBarEl.hidden) rightLedBarEl.hidden = true;
            return;
        }

        // Priority 1: Livestream (or VIP LED Shoutout) takes over BOTH screens -> pause & hide Right LED video!
        if (proj.liveOverride) {
            if (!rightLedPausedForLive) {
                rightLedPausedForLive = true;
                if (rightLedMedia.type === 'youtube') {
                    sendYoutubeCommand('mute');
                    sendYoutubeCommand('pauseVideo');
                } else if (rightLedMp4El) {
                    rightLedMp4El.pause();
                }
            }
            if (rightLedLayerEl && !rightLedLayerEl.hidden) rightLedLayerEl.hidden = true;
            if (rightLedBarEl && !rightLedBarEl.hidden) rightLedBarEl.hidden = true;
            return;
        }

        // Resume video automatically when Livestream ends!
        if (rightLedPausedForLive) {
            rightLedPausedForLive = false;
            if (rightLedMedia.type === 'youtube') {
                sendYoutubeCommand('playVideo');
                sendYoutubeCommand(rightLedMuted ? 'mute' : 'unMute');
            } else if (rightLedMp4El) {
                rightLedMp4El.muted = rightLedMuted;
                rightLedMp4El.play().catch(() => {});
            }
        }

        // Handle CORS-blocked MP4 fallback into 3D quad DOM smoothly if needed
        if (rightLedMedia.type === 'mp4' && proj.useDomOverlay && rightLedMp4El && rightLedQuadEl && rightLedMp4El.parentElement !== rightLedQuadEl) {
            rightLedQuadEl.innerHTML = '';
            rightLedQuadEl.appendChild(rightLedMp4El);
        }

        const showDom = Boolean(proj.visible && proj.useDomOverlay && proj.matrix3d && (!videoModalEl || videoModalEl.hidden));
        if (rightLedLayerEl && rightLedQuadEl) {
            rightLedLayerEl.hidden = !showDom;
            if (showDom && proj.matrix3d !== rightLedLastMatrix) {
                rightLedLastMatrix = proj.matrix3d;
                rightLedQuadEl.style.transform = proj.matrix3d;
            }
        }

        // Show sleek floating mute/expand pill cleanly ABOVE top edge of Right LED Screen (never covers player torso!)
        const barAnchor = proj.topCenter || proj.bottomCenter;
        const showBar = Boolean(proj.visible && barAnchor && (proj.dist_m || 99) < 18.5 && (proj.spanW || 0) > 110 && (!videoModalEl || videoModalEl.hidden));
        if (rightLedBarEl) {
            rightLedBarEl.hidden = !showBar;
            if (showBar) {
                rightLedBarEl.style.left = `${Math.round(barAnchor.x)}px`;
                rightLedBarEl.style.top = `${Math.round(barAnchor.y)}px`;
            }
        }
    };

    rightLedMuteBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        const turningOn = rightLedMuted;
        if (turningOn) {
            // Quy tắc chỉ 1 nguồn nhạc bật tại 1 thời điểm (nhạc bật sau cùng thắng) -> tắt toàn bộ DJ / Nhạc nền / Live khác!
            activateExclusiveAudio('right_led_video');
            rightLedMuted = false;
            if (rightLedMedia.type === 'youtube') {
                sendYoutubeCommand('unMute');
                sendYoutubeCommand('playVideo');
            } else if (rightLedMp4El) {
                rightLedMp4El.muted = false;
                rightLedMp4El.play().catch(() => {});
            }
            updateRightLedMuteButton();
            showWorldToast('🔊 Đang phát tiếng video cưới từ màn hình LED phải (đã tạm tắt các nhạc khác)!');
        } else {
            rightLedMuted = true;
            if (rightLedMedia.type === 'youtube') {
                sendYoutubeCommand('mute');
            } else if (rightLedMp4El) {
                rightLedMp4El.muted = true;
            }
            if (exclusiveAudioState.activeChannel === 'right_led_video') {
                exclusiveAudioState.activeChannel = 'none';
            }
            updateRightLedMuteButton();
            updateAudioChipLabel();
            showWorldToast('🔇 Đã tắt tiếng video màn hình LED phải.');
        }
    });

    const closeVideoModal = () => {
        if (!videoModalEl) return;
        videoModalEl.hidden = true;
        if (videoModalStageEl) videoModalStageEl.innerHTML = '';
        if (exclusiveAudioState.activeChannel === 'video_modal') {
            exclusiveAudioState.activeChannel = 'none';
        }
        if (rightLedMedia.type === 'youtube' && !rightLedPausedForLive) {
            sendYoutubeCommand('playVideo');
            sendYoutubeCommand(rightLedMuted ? 'mute' : 'unMute');
        } else if (rightLedMp4El && !rightLedPausedForLive) {
            rightLedMp4El.muted = rightLedMuted;
            rightLedMp4El.play().catch(() => {});
        }
        updateAudioChipLabel();
    };

    rightLedExpandBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        if (!videoModalEl || !videoModalStageEl || rightLedMedia.type === 'default') return;
        // Quy tắc 1 nguồn nhạc duy nhất: khi mở video phóng to có tiếng, tắt toàn bộ DJ / Nhạc nền khác!
        activateExclusiveAudio('video_modal');
        videoModalStageEl.innerHTML = '';
        if (rightLedMedia.type === 'youtube' && rightLedMedia.youtubeId) {
            sendYoutubeCommand('pauseVideo');
            const vid = encodeURIComponent(rightLedMedia.youtubeId);
            const iframe = document.createElement('iframe');
            iframe.src = `https://www.youtube.com/embed/${vid}?autoplay=1&loop=1&playlist=${vid}&rel=0&playsinline=1`;
            iframe.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            iframe.allowFullscreen = true;
            videoModalStageEl.appendChild(iframe);
        } else if (rightLedMedia.type === 'mp4' && rightLedMedia.url) {
            if (rightLedMp4El) rightLedMp4El.pause();
            const v = document.createElement('video');
            v.src = rightLedMedia.url;
            v.controls = true;
            v.autoplay = true;
            v.loop = true;
            v.playsInline = true;
            videoModalStageEl.appendChild(v);
        }
        videoModalEl.hidden = false;
    });

    root.querySelector('[data-mv-video-close]')?.addEventListener('click', closeVideoModal);
    videoModalEl?.addEventListener('click', (e) => {
        if (e.target === videoModalEl) closeVideoModal();
    });

    const realAlbumPhotos = (() => {
        const list = [];
        const add = (u) => {
            const s = String(u || '').trim();
            if (s && !list.includes(s)) list.push(s);
        };
        add(config.profile?.cover_photo_url);
        if (Array.isArray(config.profile?.gallery_photos)) {
            config.profile.gallery_photos.forEach(add);
        }
        add(config.profile?.groom_photo_url);
        add(config.profile?.bride_photo_url);
        return list;
    })();

    const openAlbumLightbox = (startIdx = 0) => {
        if (!albumModalEl || !albumImgEl || !realAlbumPhotos.length) return;
        albumPhotoIdx = ((Number(startIdx) || 0) % realAlbumPhotos.length + realAlbumPhotos.length) % realAlbumPhotos.length;
        albumImgEl.src = realAlbumPhotos[albumPhotoIdx];
        if (albumCounterEl) {
            albumCounterEl.textContent = `${albumPhotoIdx + 1} / ${realAlbumPhotos.length}`;
        }
        albumModalEl.hidden = false;
    };

    root.querySelector('[data-mv-album-close]')?.addEventListener('click', () => {
        if (albumModalEl) albumModalEl.hidden = true;
    });
    root.querySelector('[data-mv-album-prev]')?.addEventListener('click', () => openAlbumLightbox(albumPhotoIdx - 1));
    root.querySelector('[data-mv-album-next]')?.addEventListener('click', () => openAlbumLightbox(albumPhotoIdx + 1));
    albumModalEl?.addEventListener('click', (e) => {
        if (e.target === albumModalEl) albumModalEl.hidden = true;
    });

    const DJ_DANCE_STYLES = [
        { id: 'dance_01', label: 'Hip-Hop Groove', icon: '🕺' },
        { id: 'dance_02', label: 'Club Bounce', icon: '💃' },
        { id: 'dance_03', label: 'Rave Hands-Up', icon: '🔥' },
        { id: 'dance_04', label: 'Disco Fever', icon: '🪩' },
        { id: 'dance_05', label: 'Shuffle Beat', icon: '⚡' },
        { id: 'dance_06', label: 'Funky Wave', icon: '🎵' },
        { id: 'dance_07', label: 'Pop Freestyle', icon: '🎶' },
        { id: 'dance_08', label: 'House Step', icon: '🌟' },
        { id: 'dance_09', label: 'Latin Groove', icon: '💫' },
        { id: 'dance_10', label: 'Electro Vibe', icon: '🎧' },
        { id: 'dance_11', label: 'Party Swing', icon: '🎉' },
        { id: 'dance_12', label: 'Starlight Spin', icon: '✨' },
        { id: 'dance_13', label: 'Bass Drop', icon: '💥' },
        { id: 'dance_14', label: 'Neon Flow', icon: '🌈' },
        { id: 'dance_15', label: 'VIP Finale', icon: '🥂' },
    ];
    const DJ_DANCE_STYLE_MAP = new Map(DJ_DANCE_STYLES.map((s) => [s.id, s]));

    const EMOTE_ICONS = {
        wave: '👋',
        clap: '👏',
        handshake: '🤝',
        dance: '💃',
        ...Object.fromEntries(DJ_DANCE_STYLES.map((s) => [s.id, s.icon])),
        bow: '🙇',
        heart: '❤️',
        toast: '🥂',
        photo: '📸',
    };

    let activeDanceStyleId = null;
    let lastPickedDanceId = null;

    const pickRandomDanceStyle = () => {
        const pool = DJ_DANCE_STYLES.filter((s) => s.id !== lastPickedDanceId);
        let rand = Math.random();
        try {
            const arr = new Uint32Array(1);
            crypto.getRandomValues(arr);
            rand = arr[0] / 4294967296;
        } catch {}
        const chosen = pool[Math.floor(rand * pool.length)] || DJ_DANCE_STYLES[0];
        lastPickedDanceId = chosen.id;
        return chosen;
    };

    // Shared Live DJ Music Deck Engine (MP3/WAV/OGG + Multi-Hour YouTube Nonstop Sets, Synced Across ALL Guests!)
    const fmtClockSec = (rawSec) => {
        const s = Math.max(0, Math.floor(Number(rawSec) || 0));
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const r = s % 60;
        if (h > 0) return `${h}:${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
        return `${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
    };

    // Stage-Distance Spatial Audio Attenuation (0m on stage = 100% loudest -> ~34.4m farthest perimeter = 8% quietest)
    const STAGE_AUDIO_MAX_DIST_M = 34.4;
    const STAGE_AUDIO_MIN_GAIN = 0.08;
    const stageAudioState = {
        distanceM: 27.6,
        targetGain: 0.14,
        gain: 0.14,
        lastUpdatePerfMs: 0,
        lastSpatialUiText: '',
    };

    const computeStageDistanceInfo = (px, pz) => {
        const x = Number.isFinite(px) ? px : 0;
        const z = Number.isFinite(pz) ? pz : 23.4;
        // Union of Expanded Grand Stage ([-6.70..6.70] x [-11.45..-6.65]) and Catwalk ([-1.72..1.72] x [-6.65..-4.24])
        const dMain = Math.hypot(
            Math.max(-6.70 - x, 0, x - 6.70),
            Math.max(-11.45 - z, 0, z - (-6.65))
        );
        const dCatwalk = Math.hypot(
            Math.max(-1.72 - x, 0, x - 1.72),
            Math.max(-6.65 - z, 0, z - (-4.24))
        );
        const distM = Math.min(dMain, dCatwalk);
        const norm = Math.max(0, Math.min(1, distM / STAGE_AUDIO_MAX_DIST_M));
        const targetGain = STAGE_AUDIO_MIN_GAIN + (1.0 - STAGE_AUDIO_MIN_GAIN) * Math.pow(1.0 - norm, 1.65);
        return { distM, targetGain };
    };

    const liveAudioState = {
        active: false,
        mode: null,
        title: '',
        ytIframeEl: null,
        ytLoadedId: null,
        needsGestureUnlock: false,
        lastAudioSeq: 0,
        chunkQueue: [],
        activeChunkAudio: null,
        fetchingChunk: false,
    };

    const bgmAudioState = {
        track: config.initial_dj_deck?.wedding_bgm_track || null,
        soundEnabled: false,
        audioEl: null,
        loadedTrackId: null,
        ytIframeEl: null,
        ytLoadedId: null,
    };

    // Bộ trọng tài âm thanh độc quyền (Last-Activated Wins):
    // Chỉ cho phép ĐÚNG 1 nguồn nhạc duy nhất được bật tại mọi thời điểm ('livestream' | 'dj' | 'wedding_bgm' | 'right_led_video' | 'video_modal' | 'none').
    const exclusiveAudioState = {
        activeChannel: 'none',
    };

    const sendBgmYtCmd = (func, args = []) => {
        if (!bgmAudioState.ytIframeEl?.contentWindow) return;
        try {
            bgmAudioState.ytIframeEl.contentWindow.postMessage(JSON.stringify({ event: 'command', func, args }), '*');
        } catch {}
    };

    const stopWeddingBgmAudio = () => {
        if (bgmAudioState.audioEl) {
            try { bgmAudioState.audioEl.pause(); } catch {}
        }
        if (bgmAudioState.ytIframeEl) {
            try { bgmAudioState.ytIframeEl.remove(); } catch {}
            bgmAudioState.ytIframeEl = null;
            bgmAudioState.ytLoadedId = null;
        }
        if (viewer) {
            viewer.setExternalAudioActive(true);
            if (viewer.audioEnabled) {
                viewer.setAudioEnabled(false);
            }
        }
    };

    const applyWeddingBgmVolumeNow = () => {
        const audible = bgmAudioState.soundEnabled
            && exclusiveAudioState.activeChannel === 'wedding_bgm'
            && !djAudioState.isDjPartyActive
            && !liveAudioState.active;
        const eff = audible ? getEffectiveDjVolume() : 0;
        if (bgmAudioState.audioEl) {
            bgmAudioState.audioEl.volume = eff;
            bgmAudioState.audioEl.muted = !audible;
        }
        if (bgmAudioState.ytIframeEl) {
            if (!audible) {
                sendBgmYtCmd('mute');
            } else {
                sendBgmYtCmd('unMute');
                sendBgmYtCmd('setVolume', [Math.round(eff * 100)]);
            }
        }
    };

    const ensureWeddingBgmAudioEl = () => {
        if (bgmAudioState.audioEl) return bgmAudioState.audioEl;
        const a = document.createElement('audio');
        a.preload = 'metadata';
        a.loop = true;
        a.playsInline = true;
        bgmAudioState.audioEl = a;
        return a;
    };

    const syncWeddingBgmPlayback = () => {
        if (!bgmAudioState.soundEnabled || exclusiveAudioState.activeChannel !== 'wedding_bgm' || djAudioState.isDjPartyActive || liveAudioState.active) {
            stopWeddingBgmAudio();
            updateAudioChipLabel();
            return;
        }

        const track = bgmAudioState.track;
        if (!track) {
            // Không có bài wedding_bgm/both đang bật trong Admin -> phát nhạc nền mặc định của viewer
            if (bgmAudioState.audioEl) {
                try { bgmAudioState.audioEl.pause(); } catch {}
            }
            if (bgmAudioState.ytIframeEl) {
                try { bgmAudioState.ytIframeEl.remove(); } catch {}
                bgmAudioState.ytIframeEl = null;
                bgmAudioState.ytLoadedId = null;
            }
            if (viewer) {
                viewer.setExternalAudioActive(false);
                viewer.setAudioEnabled(true);
            }
            updateAudioChipLabel();
            return;
        }

        // Có bài nhạc nền Admin bật (bài bật cuối cùng!) -> tắt hẳn nhạc nền mặc định của viewer để chỉ phát 1 bài duy nhất!
        if (viewer) {
            viewer.setExternalAudioActive(true);
            if (viewer.audioEnabled) viewer.setAudioEnabled(false);
        }

        if (track.source_type === 'youtube' && track.youtube_id) {
            if (bgmAudioState.audioEl) {
                try { bgmAudioState.audioEl.pause(); } catch {}
            }
            if (bgmAudioState.ytLoadedId !== track.youtube_id && djYtHostEl) {
                if (bgmAudioState.ytIframeEl) {
                    try { bgmAudioState.ytIframeEl.remove(); } catch {}
                }
                const vid = encodeURIComponent(track.youtube_id);
                const origin = encodeURIComponent(window.location.origin);
                const iframe = document.createElement('iframe');
                iframe.src = `https://www.youtube.com/embed/${vid}?autoplay=1&loop=1&playlist=${vid}&controls=0&playsinline=1&rel=0&enablejsapi=1&origin=${origin}`;
                iframe.allow = 'autoplay; encrypted-media';
                iframe.referrerPolicy = 'strict-origin-when-cross-origin';
                iframe.addEventListener('load', () => {
                    applyWeddingBgmVolumeNow();
                    sendBgmYtCmd('playVideo');
                });
                djYtHostEl.appendChild(iframe);
                bgmAudioState.ytIframeEl = iframe;
                bgmAudioState.ytLoadedId = track.youtube_id;
            } else if (bgmAudioState.ytIframeEl) {
                sendBgmYtCmd('playVideo');
                applyWeddingBgmVolumeNow();
            }
            updateAudioChipLabel();
            return;
        }

        if (bgmAudioState.ytIframeEl) {
            try { bgmAudioState.ytIframeEl.remove(); } catch {}
            bgmAudioState.ytIframeEl = null;
            bgmAudioState.ytLoadedId = null;
        }
        const streamUrl = resolveDjTrackStreamUrl(track);
        if (!streamUrl) {
            updateAudioChipLabel();
            return;
        }
        const a = ensureWeddingBgmAudioEl();
        const tid = Number(track.id || 0);
        if (bgmAudioState.loadedTrackId !== tid) {
            bgmAudioState.loadedTrackId = tid;
            a.src = streamUrl;
            a.load();
        }
        applyWeddingBgmVolumeNow();
        a.play().catch(() => {});
        updateAudioChipLabel();
    };

    const muteRightLedAudioQuietly = () => {
        if (!rightLedMuted) {
            rightLedMuted = true;
            if (rightLedMedia.type === 'youtube') {
                sendYoutubeCommand('mute');
            } else if (rightLedMp4El) {
                rightLedMp4El.muted = true;
            }
            updateRightLedMuteButton();
        }
    };

    const activateExclusiveAudio = (channel) => {
        const target = (channel === 'dj' && !djAudioState.isDjPartyActive) ? 'none' : channel;
        exclusiveAudioState.activeChannel = target;
        djAudioState.duckFactor = 1.0;
        viewer?.setAudioDuckLevel(1.0);

        if (target !== 'dj') {
            stopDjHtmlAudio();
            stopDjYoutubeAudio();
            djAudioState.soundEnabled = false;
            djAudioState.autoPlayPendingUnlock = false;
        }
        if (target !== 'wedding_bgm') {
            bgmAudioState.soundEnabled = false;
            stopWeddingBgmAudio();
        }
        if (target !== 'right_led_video') {
            muteRightLedAudioQuietly();
        }
        if (target !== 'livestream' && liveAudioState.active) {
            applyLivestreamVolumeNow(true);
        }
    };

    const syncDjModeVisibility = (prevDjActive = null) => {
        const active = Boolean(djAudioState.isDjPartyActive);
        if (djOpenDockBtn) djOpenDockBtn.hidden = !active;
        if (djOpenMenuBtn) djOpenMenuBtn.hidden = !active;

        if (!active) {
            if (djDeckDrawerEl) djDeckDrawerEl.hidden = true;
            if (djStageBarEl) djStageBarEl.hidden = true;
            stopDjHtmlAudio();
            stopDjYoutubeAudio();
            djAudioState.soundEnabled = false;
            djAudioState.autoPlayPendingUnlock = false;
            djAudioState.didAutoPlayToast = false;
            if (exclusiveAudioState.activeChannel === 'dj') {
                exclusiveAudioState.activeChannel = 'none';
            }
            if (prevDjActive === true) {
                showWorldToast('⏰ Đã hết khung giờ Đêm Nhạc DJ — hệ thống đã tự động tắt và ẩn Bàn Nhạc DJ.');
            }
        }
        updateAudioChipLabel();
    };

    const djAudioState = {
        snapshot: config.initial_dj_deck || null,
        playlist: Array.isArray(config.initial_dj_deck?.playlist) ? config.initial_dj_deck.playlist : [],
        playlistVer: String(config.initial_dj_deck?.playlist_ver || ''),
        lastRevision: -1,
        lastTrackId: null,
        lastPlaylistSig: '',
        soundEnabled: false,
        userMutedManually: false,
        isDjPartyActive: Boolean(config.initial_choreography?.dj_mode),
        pausedForLivestream: false,
        autoPlayPendingUnlock: false,
        didAutoPlayToast: false,
        userVolume: 0.78,
        duckFactor: 1.0,
        scrubbing: false,
        audioEl: null,
        loadedTrackId: null,
        pendingSeekSec: null,
        lastSeekAppliedAtMs: 0,
        lastUserActionAtMs: 0,
        ytIframeEl: null,
        ytLoadedId: null,
        lastSyncAnchorLocalMs: Date.now(),
        lastSyncPosSec: 0,
    };

    const canControlDjDeck = () => {
        if (typeof djAudioState.snapshot?.can_control === 'boolean' && session) {
            return djAudioState.snapshot.can_control;
        }
        if (session) {
            return Boolean(
                session.can_control_dj_deck
                || session.is_vip
                || ['vip', 'host', 'cohost'].includes(String(session.role || ''))
            );
        }
        return Boolean(djAudioState.snapshot?.can_control);
    };

    const resolveDjTrackStreamUrl = (track) => {
        if (!track) return '';
        if (track.has_stream && config.endpoints?.dj_deck_stream_base && session?.access_token) {
            return `${config.endpoints.dj_deck_stream_base}/${encodeURIComponent(track.id)}?token=${encodeURIComponent(session.access_token)}`;
        }
        return track.url || '';
    };

    const sendDjYtCmd = (func, args = []) => {
        if (!djAudioState.ytIframeEl?.contentWindow) return;
        try {
            djAudioState.ytIframeEl.contentWindow.postMessage(JSON.stringify({ event: 'command', func, args }), '*');
        } catch {}
    };

    const sendLiveYtCmd = (func, args = []) => {
        if (!liveAudioState.ytIframeEl?.contentWindow) return;
        try {
            liveAudioState.ytIframeEl.contentWindow.postMessage(JSON.stringify({ event: 'command', func, args }), '*');
        } catch {}
    };

    const getEffectiveDjVolume = () => Math.max(0, Math.min(1, djAudioState.userVolume * djAudioState.duckFactor * stageAudioState.gain));

    const getEffectiveLiveVolume = () => Math.max(0, Math.min(1, djAudioState.userVolume * djAudioState.duckFactor * stageAudioState.gain));

    const applyLivestreamVolumeNow = (forceMute = false) => {
        if (!liveAudioState.active) return;
        const muted = forceMute || djAudioState.userMutedManually || exclusiveAudioState.activeChannel !== 'livestream';
        const eff = muted ? 0 : getEffectiveLiveVolume();
        if (livePipVideoEl && liveExternalUrlAttached) {
            livePipVideoEl.volume = eff;
            if (!liveAudioState.needsGestureUnlock) {
                livePipVideoEl.muted = muted;
            }
        }
        if (liveAudioState.ytIframeEl) {
            if (muted) {
                sendLiveYtCmd('mute');
            } else if (!liveAudioState.needsGestureUnlock) {
                sendLiveYtCmd('unMute');
                sendLiveYtCmd('setVolume', [Math.round(eff * 100)]);
            }
        }
        if (liveAudioState.activeChunkAudio) {
            liveAudioState.activeChunkAudio.volume = eff;
            liveAudioState.activeChunkAudio.muted = muted;
        }
    };

    const applyDjVolumeNow = () => {
        const audible = djAudioState.isDjPartyActive
            && djAudioState.soundEnabled
            && exclusiveAudioState.activeChannel === 'dj'
            && !djAudioState.pausedForLivestream
            && !liveAudioState.active;
        const eff = audible ? getEffectiveDjVolume() : 0;
        if (djAudioState.audioEl) {
            djAudioState.audioEl.volume = eff;
            djAudioState.audioEl.muted = !audible;
        }
        if (djAudioState.ytIframeEl) {
            if (!audible) {
                sendDjYtCmd('mute');
            } else {
                sendDjYtCmd('unMute');
                sendDjYtCmd('setVolume', [Math.round(eff * 100)]);
            }
        }
        if (bgmAudioState.soundEnabled) {
            applyWeddingBgmVolumeNow();
        }
        if (liveAudioState.active) {
            applyLivestreamVolumeNow();
        }
    };

    const updateSpatialMetaUi = () => {
        if (!djSpatialMetaEl) return;
        const pct = Math.round(stageAudioState.gain * 100);
        const txt = stageAudioState.distanceM < 0.25
            ? `📍 Trên sân khấu (lớn nhất) • Độ lớn vùng: ${pct}%`
            : `📍 Cách sân khấu ${stageAudioState.distanceM.toFixed(1)}m • Độ lớn vùng: ${pct}%`;
        if (txt !== stageAudioState.lastSpatialUiText) {
            stageAudioState.lastSpatialUiText = txt;
            djSpatialMetaEl.textContent = txt;
        }
    };

    const updateStageDistanceAudio = (px, pz, immediate = false) => {
        const nowPerf = performance.now();
        if (!immediate && nowPerf - stageAudioState.lastUpdatePerfMs < 55) return;
        stageAudioState.lastUpdatePerfMs = nowPerf;

        const { distM, targetGain } = computeStageDistanceInfo(px, pz);
        stageAudioState.distanceM = distM;
        stageAudioState.targetGain = targetGain;

        if (immediate || Math.abs(targetGain - stageAudioState.gain) < 0.002) {
            stageAudioState.gain = targetGain;
        } else {
            stageAudioState.gain += (targetGain - stageAudioState.gain) * 0.22;
        }

        applyDjVolumeNow();
        updateSpatialMetaUi();
    };

    const updateAudioChipLabel = () => {
        if (!audioChipBtn && !mobAudioBtn) return;
        let fullLabel = '🔇 Tắt nhạc';
        let shortIcon = '🔇';
        if (liveAudioState.active) {
            const livePlaying = exclusiveAudioState.activeChannel === 'livestream' && !djAudioState.userMutedManually;
            if (liveAudioState.needsGestureUnlock && livePlaying) {
                fullLabel = '🔴 Bật tiếng Live';
                shortIcon = '🔴';
            } else {
                fullLabel = livePlaying ? '🔴 Loa Live' : '🔇 Tắt Live';
                shortIcon = livePlaying ? '🔴' : '🔇';
            }
        } else if (djAudioState.isDjPartyActive && djAudioState.snapshot?.has_tracks) {
            if (djAudioState.autoPlayPendingUnlock && djAudioState.soundEnabled) {
                fullLabel = '🔇 Bấm bật DJ';
                shortIcon = '🔇';
            } else {
                const djAudible = djAudioState.soundEnabled && exclusiveAudioState.activeChannel === 'dj';
                fullLabel = djAudible ? '🔊 Đang phát DJ' : '🔇 Bật Nhạc DJ';
                shortIcon = djAudible ? '🔊' : '🔇';
            }
        } else {
            const bgmAudible = (bgmAudioState.soundEnabled && exclusiveAudioState.activeChannel === 'wedding_bgm')
                || Boolean(viewer?.audioEnabled && !viewer?.externalAudioActive);
            fullLabel = bgmAudible ? '🔊 Đang phát nhạc' : '🔇 Bật nhạc nền';
            shortIcon = bgmAudible ? '🔊' : '🔇';
        }
        if (audioChipBtn) audioChipBtn.textContent = fullLabel;
        if (mobAudioBtn) {
            mobAudioBtn.textContent = shortIcon;
            mobAudioBtn.title = fullLabel;
        }
    };

    let gestureUnlockBound = false;
    const handleDeferredAudioUnlock = () => {
        if (!gestureUnlockBound) return;
        gestureUnlockBound = false;
        window.removeEventListener('pointerdown', handleDeferredAudioUnlock, true);
        window.removeEventListener('keydown', handleDeferredAudioUnlock, true);
        window.removeEventListener('touchstart', handleDeferredAudioUnlock, true);

        if (liveAudioState.active && liveAudioState.needsGestureUnlock && !djAudioState.userMutedManually) {
            liveAudioState.needsGestureUnlock = false;
            if (livePipVideoEl && liveExternalUrlAttached) {
                livePipVideoEl.muted = false;
                livePipVideoEl.volume = getEffectiveLiveVolume();
                livePipVideoEl.play().catch(() => {});
            }
            if (liveAudioState.ytIframeEl) {
                sendLiveYtCmd('unMute');
                sendLiveYtCmd('setVolume', [Math.round(getEffectiveLiveVolume() * 100)]);
                sendLiveYtCmd('playVideo');
            }
            playNextLiveAudioChunk();
            updateAudioChipLabel();
            return;
        }

        if (djAudioState.autoPlayPendingUnlock && djAudioState.isDjPartyActive && djAudioState.soundEnabled && !djAudioState.userMutedManually && !liveAudioState.active) {
            djAudioState.autoPlayPendingUnlock = false;
            syncDjAudioPlayback({ forceSeek: true });
        }
    };

    const scheduleAudioGestureUnlock = () => {
        if (gestureUnlockBound) return;
        gestureUnlockBound = true;
        window.addEventListener('pointerdown', handleDeferredAudioUnlock, true);
        window.addEventListener('keydown', handleDeferredAudioUnlock, true);
        window.addEventListener('touchstart', handleDeferredAudioUnlock, true);
    };

    const primeAudioFromUserGesture = () => {
        try {
            const a = ensureDjAudioElement();
            if (!a.src && djAudioState.isDjPartyActive && djAudioState.snapshot?.has_tracks) {
                a.muted = true;
                a.play?.().catch(() => {});
            }
        } catch {}
    };

    const maybeAutoStartDjMusic = (isInitialEnter = false) => {
        if (liveAudioState.active || djAudioState.pausedForLivestream) return;
        if (djAudioState.userMutedManually) return;
        if (!djAudioState.isDjPartyActive) return;

        if (djAudioState.snapshot?.has_tracks) {
            if (!djAudioState.soundEnabled || exclusiveAudioState.activeChannel !== 'dj') {
                activateExclusiveAudio('dj');
                djAudioState.soundEnabled = true;
                syncDjAudioPlayback({ forceSeek: true });
                if (!djAudioState.didAutoPlayToast) {
                    djAudioState.didAutoPlayToast = true;
                    showWorldToast(isInitialEnter
                        ? '🎧 Đang giờ DJ — nhạc đã tự động phát (lớn nhất trên sân khấu, nhỏ dần khi ra xa)!'
                        : '🎧 Đã vào khung giờ DJ — nhạc đang tự động phát đồng bộ toàn sảnh!');
                }
            }
        }
    };

    const stopDjYoutubeAudio = () => {
        if (djYtHostEl) djYtHostEl.innerHTML = '';
        djAudioState.ytIframeEl = null;
        djAudioState.ytLoadedId = null;
    };

    const stopDjHtmlAudio = () => {
        if (djAudioState.audioEl) {
            try { djAudioState.audioEl.pause(); } catch {}
        }
    };

    const estimateLiveDeckPosSec = () => {
        const snap = djAudioState.snapshot;
        if (!snap || !snap.current_track) return 0;
        const dur = Math.max(15, Number(snap.current_track.duration_seconds || 210));
        const a = djAudioState.audioEl;
        // Khi trình duyệt đang phát đúng bài hiện tại, ưu tiên đồng hồ âm thanh thực tế để thanh tua chạy mượt 100%
        if (
            a
            && djAudioState.soundEnabled
            && djAudioState.loadedTrackId === Number(snap.track_id || 0)
            && a.readyState >= 2
            && !a.seeking
            && Number.isFinite(a.currentTime)
            && ((snap.is_playing && !a.paused) || (!snap.is_playing && a.paused && Math.abs(a.currentTime - djAudioState.lastSyncPosSec) < 3.5))
        ) {
            return Math.min(dur, Math.max(0, a.currentTime));
        }
        if (!snap.is_playing) return Math.min(dur, Math.max(0, djAudioState.lastSyncPosSec));
        const dt = Math.max(0, (Date.now() - djAudioState.lastSyncAnchorLocalMs) / 1000);
        return Math.min(dur, Math.max(0, djAudioState.lastSyncPosSec + dt));
    };

    const getSeekableEndSec = (a) => {
        if (!a || !a.seekable || a.seekable.length === 0) return 0;
        try {
            return Number(a.seekable.end(a.seekable.length - 1) || 0);
        } catch {
            return 0;
        }
    };

    const applySafeDjSeek = (a, rawTargetSec) => {
        if (!a || a.readyState < 1 || a.seeking) {
            djAudioState.pendingSeekSec = Math.max(0, Number(rawTargetSec || 0));
            return false;
        }
        const seekEnd = getSeekableEndSec(a);
        const mediaDur = Number.isFinite(a.duration) && a.duration > 1 ? a.duration : seekEnd;
        const maxBound = Math.max(0, (mediaDur > 1 ? mediaDur : seekEnd) - 0.5);
        // Nếu server/trình duyệt chưa báo vùng seekable hợp lệ cho vị trí mong muốn -> hoãn tới khi canplay, KHÔNG bao giờ ép nhảy về 0!
        if (rawTargetSec > 1.5 && seekEnd < Math.min(rawTargetSec, 5)) {
            djAudioState.pendingSeekSec = Math.max(0, Number(rawTargetSec || 0));
            return false;
        }
        const clamped = Math.max(0, Math.min(maxBound, Number(rawTargetSec || 0)));
        if (Math.abs((a.currentTime || 0) - clamped) < 0.65) {
            djAudioState.pendingSeekSec = null;
            return true;
        }
        djAudioState.lastSeekAppliedAtMs = Date.now();
        djAudioState.pendingSeekSec = null;
        try {
            a.currentTime = clamped;
            return true;
        } catch {
            return false;
        }
    };

    const ensureDjAudioElement = () => {
        if (djAudioState.audioEl) return djAudioState.audioEl;
        const a = document.createElement('audio');
        a.preload = 'metadata';
        a.playsInline = true;

        const handleReady = () => {
            const snap = djAudioState.snapshot;
            if (!snap || djAudioState.loadedTrackId !== Number(snap.track_id || 0)) return;
            if (djAudioState.pendingSeekSec !== null) {
                const liveTarget = snap.is_playing
                    ? Math.max(djAudioState.pendingSeekSec, djAudioState.lastSyncPosSec + Math.max(0, (Date.now() - djAudioState.lastSyncAnchorLocalMs) / 1000))
                    : djAudioState.pendingSeekSec;
                applySafeDjSeek(a, liveTarget);
            }
            applyDjVolumeNow();
            if (
                djAudioState.isDjPartyActive
                && djAudioState.soundEnabled
                && exclusiveAudioState.activeChannel === 'dj'
                && !djAudioState.pausedForLivestream
                && !liveAudioState.active
                && snap.is_playing
                && a.paused
            ) {
                const p = a.play();
                if (p && typeof p.catch === 'function') {
                    p.then(() => {
                        djAudioState.autoPlayPendingUnlock = false;
                        updateAudioChipLabel();
                    }).catch(() => {
                        djAudioState.autoPlayPendingUnlock = true;
                        scheduleAudioGestureUnlock();
                        updateAudioChipLabel();
                    });
                }
            }
        };

        a.addEventListener('loadedmetadata', handleReady);
        a.addEventListener('canplay', handleReady);
        a.addEventListener('ended', () => {
            if (!syncStopped) scheduleNextSync(100);
        });
        djAudioState.audioEl = a;
        return a;
    };

    const syncDjAudioPlayback = (opts = false) => {
        const forceSeek = typeof opts === 'boolean' ? opts : Boolean(opts?.forceSeek);
        const fromTogglePlay = typeof opts === 'object' && Boolean(opts?.fromTogglePlay);
        const snap = djAudioState.snapshot;
        const track = snap?.current_track || null;

        // Priority #0: Hết giờ DJ -> TẮT & KHÔNG BAO GIỜ phát nhạc DJ ngoài khung giờ DJ!
        if (!djAudioState.isDjPartyActive) {
            stopDjHtmlAudio();
            stopDjYoutubeAudio();
            djAudioState.soundEnabled = false;
            djAudioState.autoPlayPendingUnlock = false;
            if (exclusiveAudioState.activeChannel === 'dj') {
                exclusiveAudioState.activeChannel = 'none';
            }
            updateAudioChipLabel();
            return;
        }

        // Priority #1: Livestream ALWAYS owns the venue audio! Pause & mute DJ + Wedding BGM completely while Live!
        if (liveAudioState.active || djAudioState.pausedForLivestream) {
            stopDjHtmlAudio();
            stopDjYoutubeAudio();
            viewer?.setExternalAudioActive(true);
            updateAudioChipLabel();
            return;
        }

        if (!snap?.has_tracks || !track) {
            stopDjHtmlAudio();
            stopDjYoutubeAudio();
            if (!bgmAudioState.soundEnabled) {
                viewer?.setExternalAudioActive(false);
            }
            updateAudioChipLabel();
            return;
        }

        if (djAudioState.soundEnabled && exclusiveAudioState.activeChannel !== 'dj') {
            activateExclusiveAudio('dj');
            djAudioState.soundEnabled = true;
        }
        viewer?.setExternalAudioActive(true);
        const serverTargetPos = Math.max(
            0,
            snap.is_playing
                ? djAudioState.lastSyncPosSec + Math.max(0, (Date.now() - djAudioState.lastSyncAnchorLocalMs) / 1000)
                : djAudioState.lastSyncPosSec
        );
        const shouldPlay = Boolean(snap.is_playing) && djAudioState.soundEnabled;

        if (track.source_type === 'youtube' && track.youtube_id) {
            stopDjHtmlAudio();
            if (!djAudioState.soundEnabled) {
                stopDjYoutubeAudio();
                updateAudioChipLabel();
                return;
            }
            if (djAudioState.ytLoadedId !== track.youtube_id && djYtHostEl) {
                djYtHostEl.innerHTML = '';
                const vid = encodeURIComponent(track.youtube_id);
                const startSec = Math.max(0, Math.floor(serverTargetPos));
                const origin = encodeURIComponent(window.location.origin);
                const iframe = document.createElement('iframe');
                iframe.src = `https://www.youtube.com/embed/${vid}?autoplay=${shouldPlay ? 1 : 0}&start=${startSec}&controls=0&playsinline=1&rel=0&enablejsapi=1&origin=${origin}`;
                iframe.allow = 'autoplay; encrypted-media';
                iframe.referrerPolicy = 'strict-origin-when-cross-origin';
                iframe.addEventListener('load', () => {
                    applyDjVolumeNow();
                    sendDjYtCmd(shouldPlay ? 'playVideo' : 'pauseVideo');
                });
                djYtHostEl.appendChild(iframe);
                djAudioState.ytIframeEl = iframe;
                djAudioState.ytLoadedId = track.youtube_id;
            } else if (djAudioState.ytIframeEl) {
                if (forceSeek && !fromTogglePlay) {
                    sendDjYtCmd('seekTo', [Math.floor(serverTargetPos), true]);
                }
                sendDjYtCmd(shouldPlay ? 'playVideo' : 'pauseVideo');
                applyDjVolumeNow();
            }
            updateAudioChipLabel();
            return;
        }

        // Private Storage HTTP 206 Byte-Range Stream / Direct MP3 / M4A / MP4 / WAV / OGG Track
        stopDjYoutubeAudio();
        const streamUrl = resolveDjTrackStreamUrl(track);
        if (!streamUrl) {
            updateAudioChipLabel();
            return;
        }

        // Chỉ tải dữ liệu âm thanh lớn khi người dùng đã bật loa (tránh tải ngầm 69MB khi đang tắt tiếng)
        if (!djAudioState.soundEnabled && djAudioState.loadedTrackId !== Number(track.id)) {
            updateAudioChipLabel();
            return;
        }

        const a = ensureDjAudioElement();
        const trackIdNum = Number(track.id || 0);
        const trackChanged = djAudioState.loadedTrackId !== trackIdNum;

        if (trackChanged) {
            djAudioState.loadedTrackId = trackIdNum;
            djAudioState.pendingSeekSec = serverTargetPos > 1.2 ? serverTargetPos : null;
            djAudioState.lastSeekAppliedAtMs = Date.now();
            a.preload = 'auto';
            a.src = streamUrl;
            a.load();
        } else if (a.readyState >= 1 && !a.seeking) {
            const drift = Math.abs((a.currentTime || 0) - serverTargetPos);
            const cooldownElapsed = (Date.now() - djAudioState.lastSeekAppliedAtMs) > 4500;
            const hasFullRangeSeek = getSeekableEndSec(a) > 5;

            if (fromTogglePlay) {
                // TẠM DỪNG -> PHÁT TIẾP: Tuyệt đối KHÔNG gọi currentTime nếu đang ở đúng đoạn vừa dừng (chống giật lặp đoạn đầu 100%!)
                if (shouldPlay && drift > 5.0 && hasFullRangeSeek) {
                    applySafeDjSeek(a, serverTargetPos);
                }
            } else if (forceSeek) {
                // Tua tường minh (seek) hoặc vừa đổi bài từ máy khác
                applySafeDjSeek(a, serverTargetPos);
            } else if (shouldPlay && drift > 6.5 && cooldownElapsed && hasFullRangeSeek) {
                // Chỉ bù lệch nhẹ khi lệch quá 6.5 giây và máy chủ hỗ trợ Byte-Range đầy đủ
                applySafeDjSeek(a, serverTargetPos);
            }
        }

        applyDjVolumeNow();
        if (shouldPlay) {
            // Nếu đang chờ seek tới đoạn giữa bài mới load, đợi loadedmetadata seek xong rồi mới play (tránh lọt 0.1s đầu bài!)
            const waitingInitialSeek = djAudioState.pendingSeekSec !== null && a.readyState < 1;
            if (!waitingInitialSeek && a.paused) {
                const p = a.play();
                if (p && typeof p.catch === 'function') {
                    p.then(() => {
                        djAudioState.autoPlayPendingUnlock = false;
                        updateAudioChipLabel();
                    }).catch(() => {
                        djAudioState.autoPlayPendingUnlock = true;
                        scheduleAudioGestureUnlock();
                        updateAudioChipLabel();
                    });
                }
            }
        } else if (!a.paused) {
            a.pause();
        }
        updateAudioChipLabel();
    };

    const renderDjDeckUi = () => {
        const snap = djAudioState.snapshot;
        const track = snap?.current_track || null;
        const allowed = canControlDjDeck();

        if (djPermNoteEl) {
            djPermNoteEl.classList.toggle('is-vip', allowed);
            djPermNoteEl.textContent = allowed
                ? '👑 Quyền VIP / Chủ Tiệc — Bạn có thể đổi bài, tạm dừng và tua nhạc đồng bộ cho cả sảnh.'
                : '🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi bài & tua nhạc. Bạn vẫn nghe đồng bộ và tự chỉnh âm lượng cá nhân.';
        }
        if (djListHintEl) {
            djListHintEl.textContent = allowed
                ? 'Bấm bài bất kỳ để đổi nhạc cho cả sảnh'
                : 'Chỉ Mã VIP / Chủ tiệc được đổi bài';
        }
        if (djPrevBtn) djPrevBtn.disabled = !allowed;
        if (djPlayToggleBtn) djPlayToggleBtn.disabled = !allowed;
        if (djNextBtn) djNextBtn.disabled = !allowed;
        if (djSeekEl) djSeekEl.disabled = !allowed;

        if (djTotalMetaEl) {
            djTotalMetaEl.textContent = snap?.has_tracks
                ? `${snap.total_tracks || djAudioState.playlist.length} bài • ${snap.total_duration_formatted || '00:00'}`
                : 'Chưa có bài nhạc';
        }
        if (djNowBadgeEl) {
            djNowBadgeEl.textContent = liveAudioState.active
                ? '🔴 NHƯỜNG ÂM THANH CHO LIVESTREAM'
                : (snap?.is_playing ? '● ĐANG PHÁT ĐỒNG BỘ' : '⏸ ĐANG TẠM DỪNG');
        }
        if (djNowTitleEl) {
            djNowTitleEl.textContent = track ? track.title : 'Admin chưa thêm nhạc vào danh sách';
        }
        if (djNowArtistEl) {
            djNowArtistEl.textContent = track
                ? `${track.artist || 'DJ Mây Hẹn'} • ${track.category_label || 'DJ'} • ${track.bpm || 124} BPM`
                : 'Vào Admin -> Nhạc DJ & Sảnh 3D để thêm danh sách nhạc';
        }
        if (djUpdatedByEl) {
            djUpdatedByEl.textContent = snap?.updated_by_name
                ? `Điều khiển gần nhất: ${snap.updated_by_name}`
                : '';
        }
        if (djPlayToggleBtn) {
            djPlayToggleBtn.textContent = snap?.is_playing ? '⏸ Tạm dừng' : '▶ Phát tiếp';
        }

        const dur = Math.max(15, Number(track?.duration_seconds || 210));
        const livePos = estimateLiveDeckPosSec();
        if (djSeekEl && !djAudioState.scrubbing) {
            djSeekEl.max = String(dur);
            djSeekEl.value = String(Math.floor(livePos));
        }
        if (djCurTimeEl && !djAudioState.scrubbing) {
            djCurTimeEl.textContent = fmtClockSec(livePos);
        }
        if (djDurTimeEl) {
            djDurTimeEl.textContent = fmtClockSec(dur);
        }

        if (djPlaylistEl) {
            const sig = `${allowed ? 1 : 0}|${track?.id || 0}|${djAudioState.playlist.map((t) => `${t.id}:${t.title}:${t.duration_seconds}:${t.format || ''}`).join(',')}`;
            if (sig !== djAudioState.lastPlaylistSig) {
                djAudioState.lastPlaylistSig = sig;
                djPlaylistEl.innerHTML = '';
                if (!djAudioState.playlist.length) {
                    const empty = document.createElement('p');
                    empty.className = 'mayhen_mv_shop_note';
                    empty.textContent = 'Chưa có bài nhạc nào. Admin có thể tải lên danh sách nhạc trong trang quản trị.';
                    djPlaylistEl.appendChild(empty);
                } else {
                    djAudioState.playlist.forEach((item, idx) => {
                        const isCur = track && Number(track.id) === Number(item.id);
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = `mayhen_mv_dj_track_item${isCur ? ' is-playing' : ''}${allowed ? '' : ' is-locked'}`;
                        btn.setAttribute('aria-disabled', allowed ? 'false' : 'true');

                        const info = document.createElement('div');
                        info.className = 'mayhen_mv_dj_track_info';
                        const strong = document.createElement('strong');
                        strong.textContent = `${isCur ? '▶ ' : `${idx + 1}. `}${item.title}`;
                        const small = document.createElement('small');
                        const srcTag = item.source_type === 'youtube' ? 'YouTube' : (item.format || 'Audio');
                        small.textContent = `${item.artist || 'DJ Mây Hẹn'} • ${srcTag}`;
                        info.append(strong, small);

                        const durSpan = document.createElement('span');
                        durSpan.className = 'mayhen_mv_dj_track_dur';
                        durSpan.textContent = item.duration_formatted || fmtClockSec(item.duration_seconds);

                        btn.append(info, durSpan);
                        btn.addEventListener('click', () => {
                            if (!djAudioState.isDjPartyActive) {
                                syncDjModeVisibility(false);
                                showWorldToast('⏰ Đã hết khung giờ Đêm Nhạc DJ.');
                                return;
                            }
                            if (!canControlDjDeck()) {
                                showWorldToast('🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi bài & tua nhạc!');
                                return;
                            }
                            activateExclusiveAudio('dj');
                            djAudioState.soundEnabled = true;
                            sendDjDeckAction('select', { track_id: item.id, position_sec: 0 });
                        });
                        djPlaylistEl.appendChild(btn);
                    });
                }
            }
        }
    };

    const applyDjDeckSnapshot = (snap, fromUserAction = false) => {
        if (!snap || typeof snap !== 'object') return;
        const incomingRev = Number(snap.revision || 0);
        // Bỏ qua các gói /sync đến trễ mang revision cũ hơn thao tác vừa thực hiện (tránh nhảy giật ngược!)
        if (!fromUserAction && djAudioState.lastRevision > 0 && incomingRev < djAudioState.lastRevision) {
            return;
        }

        const prevRev = djAudioState.lastRevision;
        const prevTrackId = djAudioState.lastTrackId;
        djAudioState.snapshot = snap;
        if (typeof snap.playlist_ver === 'string' && snap.playlist_ver !== '') {
            djAudioState.playlistVer = snap.playlist_ver;
        }
        if (Array.isArray(snap.playlist)) {
            djAudioState.playlist = snap.playlist;
        }
        if ('wedding_bgm_track' in snap) {
            const prevBgmId = Number(bgmAudioState.track?.id || 0);
            const nextBgm = snap.wedding_bgm_track || null;
            const nextBgmId = Number(nextBgm?.id || 0);
            bgmAudioState.track = nextBgm;
            if (bgmAudioState.soundEnabled && !djAudioState.isDjPartyActive && !liveAudioState.active && prevBgmId !== nextBgmId) {
                syncWeddingBgmPlayback();
            }
        }
        if (typeof snap.dj_mode_active === 'boolean' && snap.dj_mode_active !== djAudioState.isDjPartyActive) {
            const prevDj = djAudioState.isDjPartyActive;
            djAudioState.isDjPartyActive = snap.dj_mode_active;
            syncDjModeVisibility(prevDj);
        }

        const revChanged = prevRev >= 0 && incomingRev !== prevRev;
        const trackChanged = Number(snap.track_id || 0) !== prevTrackId;
        const lastAction = String(snap.last_action || '');
        const isPlayToggleOnly = revChanged && !trackChanged && lastAction === 'toggle_play';
        const isExplicitSeek = revChanged && !isPlayToggleOnly && ['seek', 'select', 'next', 'prev'].includes(lastAction);

        if (fromUserAction || revChanged || trackChanged || (Date.now() - djAudioState.lastUserActionAtMs) > 2500) {
            djAudioState.lastSyncPosSec = Number(snap.position_sec || 0);
            djAudioState.lastSyncAnchorLocalMs = Date.now();
        }

        djAudioState.lastRevision = incomingRev;
        djAudioState.lastTrackId = Number(snap.track_id || 0);

        if (!fromUserAction && prevRev > 0 && revChanged && snap.updated_by_name && snap.updated_by_name !== session?.display_name && snap.current_track) {
            showWorldToast(`🎧 ${snap.updated_by_name} vừa chỉnh bàn nhạc: "${snap.current_track.title}" (${fmtClockSec(snap.position_sec)})`);
        }

        renderDjDeckUi();
        syncDjAudioPlayback({
            forceSeek: trackChanged || isExplicitSeek,
            fromTogglePlay: isPlayToggleOnly,
        });
    };

    const sendDjDeckAction = async (action, extra = {}) => {
        if (!djAudioState.isDjPartyActive) {
            syncDjModeVisibility(false);
            showWorldToast('⏰ Đã hết khung giờ Đêm Nhạc DJ — bàn nhạc DJ đã tự động tắt và ẩn.');
            return;
        }
        if (!canControlDjDeck()) {
            showWorldToast('🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi nhạc, tạm dừng và tua nhạc!');
            return;
        }
        if (!config.endpoints?.dj_deck_control || !session?.access_token) return;
        djAudioState.lastUserActionAtMs = Date.now();
        try {
            const res = await fetch(config.endpoints.dj_deck_control, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ action, ...extra }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showWorldToast(data.message || 'Không thể điều khiển bàn nhạc lúc này.');
                return;
            }
            if (data.dj_deck) {
                applyDjDeckSnapshot(data.dj_deck, true);
            }
            if (data.message) showWorldToast(data.message);
        } catch {
            showWorldToast('Lỗi kết nối khi điều khiển bàn nhạc DJ.');
        }
    };

    setInterval(() => {
        if (!djAudioState.snapshot?.has_tracks || !djAudioState.snapshot?.is_playing) return;
        if (djDeckDrawerEl && !djDeckDrawerEl.hidden && !djAudioState.scrubbing) {
            const livePos = estimateLiveDeckPosSec();
            if (djSeekEl) djSeekEl.value = String(Math.floor(livePos));
            if (djCurTimeEl) djCurTimeEl.textContent = fmtClockSec(livePos);
        }
    }, 500);

    const openDjDeckDrawer = () => {
        if (!djDeckDrawerEl) return;
        if (!djAudioState.isDjPartyActive) {
            syncDjModeVisibility(false);
            showWorldToast('⏰ Hiện không phải khung giờ Đêm Nhạc DJ — Bàn Nhạc DJ sẽ tự mở lại khi tới giờ DJ.');
            return;
        }
        setMoreMenuOpen(false);
        if (emoteBarEl) emoteBarEl.hidden = true;
        djDeckDrawerEl.hidden = false;
        if (!liveAudioState.active && (!djAudioState.soundEnabled || exclusiveAudioState.activeChannel !== 'dj') && djAudioState.snapshot?.has_tracks) {
            djAudioState.userMutedManually = false;
            activateExclusiveAudio('dj');
            djAudioState.soundEnabled = true;
            syncDjAudioPlayback({ forceSeek: true });
        }
        updateSpatialMetaUi();
        renderDjDeckUi();
    };

    root.querySelector('[data-mv-open-dj-deck]')?.addEventListener('click', () => {
        if (djDeckDrawerEl && !djDeckDrawerEl.hidden) djDeckDrawerEl.hidden = true;
        else openDjDeckDrawer();
    });
    root.querySelector('[data-mv-open-dj-deck-menu]')?.addEventListener('click', () => {
        setMoreMenuOpen(false);
        openDjDeckDrawer();
    });
    root.querySelector('[data-mv-dj-stage-open-deck]')?.addEventListener('click', openDjDeckDrawer);
    root.querySelector('[data-mv-close-dj-deck]')?.addEventListener('click', () => {
        if (djDeckDrawerEl) djDeckDrawerEl.hidden = true;
    });
    djPrevBtn?.addEventListener('click', () => {
        if (!djAudioState.isDjPartyActive) {
            syncDjModeVisibility(false);
            return;
        }
        if (!canControlDjDeck()) {
            showWorldToast('🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi bài & tua nhạc!');
            return;
        }
        activateExclusiveAudio('dj');
        djAudioState.soundEnabled = true;
        sendDjDeckAction('prev');
    });
    djNextBtn?.addEventListener('click', () => {
        if (!djAudioState.isDjPartyActive) {
            syncDjModeVisibility(false);
            return;
        }
        if (!canControlDjDeck()) {
            showWorldToast('🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi bài & tua nhạc!');
            return;
        }
        activateExclusiveAudio('dj');
        djAudioState.soundEnabled = true;
        sendDjDeckAction('next');
    });
    djPlayToggleBtn?.addEventListener('click', () => {
        if (!djAudioState.isDjPartyActive) {
            syncDjModeVisibility(false);
            return;
        }
        if (!canControlDjDeck()) {
            showWorldToast('🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền tạm dừng / phát tiếp nhạc DJ!');
            return;
        }
        activateExclusiveAudio('dj');
        djAudioState.soundEnabled = true;
        const curAudiblePos = estimateLiveDeckPosSec();
        sendDjDeckAction('toggle_play', { position_sec: Math.round(curAudiblePos * 10) / 10 });
    });
    djSeekEl?.addEventListener('input', () => {
        if (!djAudioState.isDjPartyActive || !canControlDjDeck()) return;
        djAudioState.scrubbing = true;
        if (djCurTimeEl) djCurTimeEl.textContent = fmtClockSec(djSeekEl.value);
    });
    djSeekEl?.addEventListener('change', () => {
        djAudioState.scrubbing = false;
        if (!djAudioState.isDjPartyActive) {
            syncDjModeVisibility(false);
            return;
        }
        if (!canControlDjDeck()) {
            showWorldToast('🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền tua nhạc DJ!');
            return;
        }
        activateExclusiveAudio('dj');
        djAudioState.soundEnabled = true;
        sendDjDeckAction('seek', { position_sec: Number(djSeekEl.value || 0) });
    });
    djVolEl?.addEventListener('input', () => {
        djAudioState.userVolume = Math.max(0, Math.min(1, Number(djVolEl.value || 78) / 100));
        if (djAudioState.userVolume > 0.01) {
            djAudioState.userMutedManually = false;
            if (!liveAudioState.active && djAudioState.isDjPartyActive && (!djAudioState.soundEnabled || exclusiveAudioState.activeChannel !== 'dj')) {
                activateExclusiveAudio('dj');
                djAudioState.soundEnabled = true;
                syncDjAudioPlayback({ forceSeek: true });
                return;
            }
        }
        applyDjVolumeNow();
        updateAudioChipLabel();
    });

    let session = null;
    let viewer = null;
    let latestChoreography = config.initial_choreography || null;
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
    let lastBoundaryToastMs = 0;
    let lastSpatialAudioUpdateMs = 0;
    let localEmoteTimer = null;
    const nameplateNodes = new Map();

    // Phase 6 & 7 realtime state
    let lastLiveFrameSeq = 0;
    let liveExternalUrlAttached = null;
    let callingMcBooking = null;
    let mcMicVerified = false;
    let fxHideTimer = null;
    const seenFxIds = new Set();

    // Lobby 3D Avatar Lookbook Gender Filter
    const avatarFilterBtns = root.querySelectorAll('[data-mv-avatar-filter]');
    const avatarItems = root.querySelectorAll('.mayhen_mv_avatar_item[data-avatar-gender]');
    avatarFilterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.mvAvatarFilter || 'all';
            avatarFilterBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
            avatarItems.forEach((item) => {
                const g = item.dataset.avatarGender || 'female';
                item.hidden = filter !== 'all' && g !== filter;
            });
        });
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

        if (callingMcBooking && mcCallTimerEl && mcCallBoxEl && !mcCallBoxEl.hidden) {
            const callDeadline = (callingMcBooking.called_at_ms || 0) + 60000;
            const remMc = Math.max(0, Math.ceil((callDeadline - serverNowMs()) / 1000));
            mcCallTimerEl.textContent = `${remMc}s`;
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
        ...(session?.access_token ? {
            'Authorization': `Bearer ${session.access_token}`,
            'X-Metaverse-Token': session.access_token,
        } : {}),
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
            djAudioState.duckFactor = Number.isFinite(factor) ? factor : 1.0;
            applyDjVolumeNow();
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

    const openShopTab = (tabName = 'gifts') => {
        if (!shopDrawerEl) return;
        shopDrawerEl.hidden = false;
        root.querySelectorAll('[data-mv-shop-tab]').forEach((b) => b.classList.toggle('is-active', b.dataset.mvShopTab === tabName));
        root.querySelectorAll('[data-mv-shop-pane]').forEach((p) => p.classList.toggle('is-active', p.dataset.mvShopPane === tabName));
    };

    const closeNpcDialog = () => {
        if (npcDialogEl) npcDialogEl.hidden = true;
    };

    const openNpcDialog = ({ avatarUrl, title, subtitle, paragraphs = [], quote = '', listItems = [], buttons = [] }) => {
        if (!npcDialogEl) return;
        if (npcAvatarEl) {
            npcAvatarEl.src = avatarUrl || '/assets/virtual-venues/avatars/portraits/role_photographer_pro.webp';
            npcAvatarEl.alt = title || 'Nhân vật lễ cưới';
        }
        if (npcTitleEl) npcTitleEl.textContent = title || 'Nhân Vật Lễ Cưới';
        if (npcSubEl) npcSubEl.textContent = subtitle || '';
        if (npcBodyEl) {
            npcBodyEl.innerHTML = '';
            paragraphs.forEach((txt) => {
                const p = document.createElement('p');
                p.textContent = txt;
                npcBodyEl.appendChild(p);
            });
            if (quote) {
                const q = document.createElement('blockquote');
                q.className = 'mayhen_mv_npc_quote';
                q.textContent = `“${quote}”`;
                npcBodyEl.appendChild(q);
            }
            if (listItems.length) {
                const ul = document.createElement('ul');
                ul.className = 'mayhen_mv_npc_list';
                listItems.forEach((line) => {
                    const li = document.createElement('li');
                    li.textContent = line;
                    ul.appendChild(li);
                });
                npcBodyEl.appendChild(ul);
            }
        }
        if (npcFooterEl) {
            npcFooterEl.innerHTML = '';
            buttons.forEach((cfg) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `mayhen_mv_btn ${cfg.primary ? 'mayhen_mv_btn--primary' : (cfg.gold ? 'mayhen_mv_btn--gold' : 'mayhen_mv_btn--ghost')}`;
                btn.textContent = cfg.label;
                btn.addEventListener('click', () => {
                    closeNpcDialog();
                    cfg.onClick?.();
                });
                npcFooterEl.appendChild(btn);
            });
            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'mayhen_mv_btn mayhen_mv_btn--ghost';
            closeBtn.textContent = 'Đóng';
            closeBtn.addEventListener('click', closeNpcDialog);
            npcFooterEl.appendChild(closeBtn);
        }
        npcDialogEl.hidden = false;
    };

    const triggerCameraFlash = () => {
        if (!photoFlashEl) return;
        photoFlashEl.hidden = false;
        photoFlashEl.classList.add('is-flashing');
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                photoFlashEl.classList.remove('is-flashing');
                setTimeout(() => {
                    photoFlashEl.hidden = true;
                }, 360);
            });
        });
    };

    const runPhotoboothSnap = async (withCountdown = false) => {
        if (!viewer || photoBusy) return;
        photoBusy = true;
        try {
            if (withCountdown && photoCountdownEl) {
                for (const num of ['3', '2', '1']) {
                    photoCountdownEl.textContent = num;
                    photoCountdownEl.hidden = false;
                    await new Promise((r) => setTimeout(r, 850));
                }
                photoCountdownEl.hidden = true;
            }
            triggerCameraFlash();
            const result = await viewer.capturePhotoboothPhoto({ watermark: true });
            lastCapturedPhoto = result;
            if (photoPreviewImg) {
                photoPreviewImg.src = result.dataUrl;
            }
            if (photoPromptEl) {
                const countTxt = result.peopleCount > 1
                    ? `Đã chụp trọn khung hình ${result.peopleCount} khách mời trước ống kính Photobooth! `
                    : (result.peopleCount === 1
                        ? 'Đã chụp thành công bức ảnh kỷ niệm của bạn tại Photobooth 3D! '
                        : 'Đã ghi lại khoảnh khắc trực tiếp từ ống kính Photobooth 3D! ');
                photoPromptEl.textContent = `${countTxt}Bạn có muốn lưu bức ảnh này về máy tính hoặc điện thoại không?`;
            }
            if (photoModalEl) photoModalEl.hidden = false;
        } catch {
            showWorldToast('Không thể chụp ảnh lúc này — vui lòng thử lại sau giây lát.');
        } finally {
            if (photoCountdownEl) photoCountdownEl.hidden = true;
            photoBusy = false;
        }
    };

    const formatVietnamClock = (epochMs) => {
        try {
            const parts = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Ho_Chi_Minh',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
            }).formatToParts(new Date(epochMs));
            const get = (t) => parts.find((p) => p.type === t)?.value || '00';
            return `${get('hour')}:${get('minute')} • ${get('day')}/${get('month')}/${get('year')} (GMT+7)`;
        } catch {
            return '';
        }
    };

    const formatVietnamFilenameStamp = (epochMs) => {
        try {
            const parts = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Ho_Chi_Minh',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            }).formatToParts(new Date(epochMs));
            const get = (t) => parts.find((p) => p.type === t)?.value || '00';
            return `${get('year')}${get('month')}${get('day')}_${get('hour')}${get('minute')}${get('second')}`;
        } catch {
            return String(Math.floor(epochMs / 1000));
        }
    };

    const saveCapturedPhotoToDevice = async () => {
        if (!lastCapturedPhoto?.dataUrl) return;
        const slug = String(config.event?.slug || 'mayhen').replace(/[^a-z0-9-_]/gi, '').slice(0, 32) || 'mayhen';
        const stamp = formatVietnamFilenameStamp(serverNowMs());
        const filename = `anh-cuoi-${slug}-${stamp}.png`;

        try {
            const resp = await fetch(lastCapturedPhoto.dataUrl);
            const blob = await resp.blob();
            const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
            if (isMobile && typeof navigator.share === 'function' && typeof File === 'function') {
                const file = new File([blob], filename, { type: 'image/png' });
                if (!navigator.canShare || navigator.canShare({ files: [file] })) {
                    try {
                        await navigator.share({
                            files: [file],
                            title: `Ảnh kỷ niệm đám cưới ${config.profile?.groom_name || ''} & ${config.profile?.bride_name || ''}`,
                        });
                        showWorldToast('💾 Đã mở hộp thoại lưu/chia sẻ ảnh về điện thoại!');
                        if (photoModalEl) photoModalEl.hidden = true;
                        return;
                    } catch (shareErr) {
                        if (shareErr?.name === 'AbortError') return;
                    }
                }
            }
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 4000);
            showWorldToast(`💾 Đã lưu ảnh "${filename}" về thiết bị của bạn!`);
            if (photoModalEl) photoModalEl.hidden = true;
        } catch {
            showWorldToast('Không thể tải ảnh tự động — bạn có thể nhấn giữ vào ảnh để lưu.');
        }
    };

    root.querySelector('[data-mv-pb-snap]')?.addEventListener('click', () => runPhotoboothSnap(false));
    root.querySelector('[data-mv-pb-timer]')?.addEventListener('click', () => runPhotoboothSnap(true));
    root.querySelector('[data-mv-pb-pose]')?.addEventListener('click', () => {
        viewer?.moveToPhotoboothPoseSpot();
        cameraMode = 'tpv';
        if (camBtn) camBtn.textContent = '🧍 TPV';
        showWorldToast('🧍 Đã đứng vào vị trí đẹp trước bục Song Hỷ — hãy bấm Chụp Ngay hoặc gọi thêm bạn bè vào cùng khung hình!');
    });
    root.querySelector('[data-mv-photo-save]')?.addEventListener('click', () => saveCapturedPhotoToDevice());
    root.querySelector('[data-mv-photo-retake]')?.addEventListener('click', () => {
        if (photoModalEl) photoModalEl.hidden = true;
        runPhotoboothSnap(true);
    });
    root.querySelector('[data-mv-photo-discard]')?.addEventListener('click', () => {
        if (photoModalEl) photoModalEl.hidden = true;
    });
    root.querySelector('[data-mv-photo-close]')?.addEventListener('click', () => {
        if (photoModalEl) photoModalEl.hidden = true;
    });
    photoModalEl?.addEventListener('click', (e) => {
        if (e.target === photoModalEl) photoModalEl.hidden = true;
    });
    root.querySelector('[data-mv-npc-close]')?.addEventListener('click', closeNpcDialog);
    npcDialogEl?.addEventListener('click', (e) => {
        if (e.target === npcDialogEl) closeNpcDialog();
    });

    const handleNpcAction = (actionId, item) => {
        const prof = config.profile || {};
        const groomName = prof.groom_name || 'Chú Rể';
        const brideName = prof.bride_name || 'Cô Dâu';
        const coupleTitle = `${groomName} & ${brideName}`;

        switch (actionId) {
            case 'photo_snap':
                runPhotoboothSnap(false);
                return;
            case 'photo_pose':
                viewer?.moveToPhotoboothPoseSpot();
                cameraMode = 'tpv';
                if (camBtn) camBtn.textContent = '🧍 TPV';
                showWorldToast('🧍 Đã đứng vào đúng vị trí Photobooth — bấm "📸 Chụp Ảnh" để nhiếp ảnh gia bấm máy nhé!');
                return;
            case 'photo_story':
                openNpcDialog({
                    avatarUrl: '/assets/virtual-venues/avatars/portraits/role_photographer_pro.webp',
                    title: 'Nhiếp Ảnh Gia Studio Mây Hẹn',
                    subtitle: 'Góc Photobooth Song Hỷ • Tiền Sảnh Hoàng Gia',
                    paragraphs: [
                        `Xin chào! Tôi phụ trách ghi lại những khung hình kỷ niệm đẹp nhất trong ngày trọng đại của ${coupleTitle}.`,
                        'Bạn có thể rủ thêm người thân, bạn bè cùng bước lên bục Song Hỷ trước ống kính — mọi người đứng trước máy ảnh đều sẽ xuất hiện trọn vẹn trong bức ảnh kỷ niệm!',
                    ],
                    listItems: [
                        '📸 Chụp Ngay: Ống kính DSLR 3D bấm tách 1 phát, cho xem trước và hỏi lưu ảnh về máy tính / điện thoại.',
                        '⏱️ Hẹn 3 giây: Đếm ngược 3–2–1 để cả nhóm kịp tạo dáng hoặc thả biểu cảm (❤️, 👋, 🥂).',
                        '🖼️ Album Cưới HD: Xem trọn bộ ảnh cưới thật của Cô Dâu & Chú Rể.',
                    ],
                    buttons: [
                        { label: '📸 Chụp Ảnh Ngay', primary: true, onClick: () => runPhotoboothSnap(false) },
                        { label: '🖼️ Xem Album Cưới', gold: true, onClick: () => openAlbumLightbox(0) },
                    ],
                });
                return;
            case 'open_wish':
                openShopTab('wish');
                showWorldToast('💌 Mở Sổ Lưu Bút — lời chúc của bạn sẽ bay nổi trong đại sảnh 3D!');
                return;
            case 'open_gifts':
                openShopTab('gifts');
                return;
            case 'open_mc':
                openShopTab('mc');
                return;
            case 'open_tables': {
                const drawer = root.querySelector('[data-mv-tables-drawer]');
                if (drawer) {
                    drawer.hidden = false;
                    renderTablesDrawer(true);
                }
                return;
            }
            case 'open_schedule':
                root.querySelector('[data-mv-hud-phase]')?.click();
                return;
            case 'find_seat':
                root.querySelector('[data-mv-find-seat]')?.click();
                return;
            case 'toggle_music':
                root.querySelector('[data-mv-toggle-audio]')?.click();
                return;
            case 'reception_story':
                openNpcDialog({
                    avatarUrl: '/assets/virtual-venues/avatars/portraits/role_receptionist_aodai.webp',
                    title: 'Lễ Tân Quầy Check-In & Lưu Bút',
                    subtitle: 'Đón Tiếp Quan Khách • Tiền Sảnh Rạp Đỏ',
                    paragraphs: [
                        `Kính chào quý khách đến chung vui cùng lễ thành hôn của ${coupleTitle}!`,
                        'Tại quầy lễ tân, quý khách có thể gửi lời chúc lưu bút miễn phí (được lưu giữ vĩnh viễn tại Phòng Kỷ Niệm) hoặc gửi tặng hiệu ứng quà 3D rực rỡ ngay trong đại sảnh.',
                    ],
                    listItems: [
                        '💌 Ký Sổ Lưu Bút: Lời chúc hiển thị trực tiếp và lưu tại Phòng Kỷ Niệm.',
                        '🎁 Tặng Quà 3D: Mưa cánh hồng, pháo hoa hoàng gia, lời chúc màn hình LED.',
                        '📸 Góc Photobooth đối diện bên phải luôn có Nhiếp Ảnh Gia chờ chụp hình miễn phí.',
                    ],
                    buttons: [
                        { label: '💌 Ký Sổ Lưu Bút', primary: true, onClick: () => openShopTab('wish') },
                        { label: '🎁 Gửi Quà 3D', gold: true, onClick: () => openShopTab('gifts') },
                    ],
                });
                return;
            case 'mc_story': {
                const activeCh = config.initial_choreography?.active_chapter;
                openNpcDialog({
                    avatarUrl: '/assets/virtual-venues/avatars/portraits/role_mc_host.webp',
                    title: 'MC Lễ Đường Hoàng Gia',
                    subtitle: 'Điều Phối Nghi Thức Cưới & Chương Trình 72 Giờ',
                    paragraphs: [
                        `Nhiệt liệt chào mừng quý quan khách đã hội tụ về Cung Điện Tiệc Cưới Hoàng Gia để chúc phúc cho ${coupleTitle}!`,
                        activeCh
                            ? `Nghi thức hiện tại: ${activeCh.title} (${activeCh.time_range}).`
                            : 'Suốt 72 giờ mở cửa, lễ cưới diễn ra liên tục đầy đủ nghi thức: Đón dâu, Trao nhẫn, Cắt bánh, Rót rượu Champagne, Đại tiệc và Đêm nhạc DJ sôi động!',
                    ],
                    quote: prof.love_quote || 'Trăm năm tình viên mãn, bạc đầu nghĩa phu thê.',
                    buttons: [
                        { label: '🎙️ Đăng Ký Làm MC', primary: true, onClick: () => openShopTab('mc') },
                        { label: '📅 Xem Lịch Trình 72h', gold: true, onClick: () => root.querySelector('[data-mv-hud-phase]')?.click() },
                    ],
                });
                return;
            }
            case 'couple_bless':
                viewer?.triggerCelebrationBurst();
                showWorldToast(`💐 ${coupleTitle} hạnh phúc gửi lời cảm ơn chân thành tới lời chúc phúc của bạn!`);
                return;
            case 'couple_story':
                openNpcDialog({
                    avatarUrl: item?.participant_uuid === 'royal_stage_groom'
                        ? '/assets/virtual-venues/avatars/portraits/role_groom_royal.webp'
                        : '/assets/virtual-venues/avatars/portraits/role_bride_royal.webp',
                    title: `Câu Chuyện Tình Yêu — ${coupleTitle}`,
                    subtitle: `${prof.ceremony_type || 'Lễ Thành Hôn'} • ${prof.wedding_date_text || 'Ngày Trọng Đại'}`,
                    paragraphs: [
                        `Cảm ơn bạn đã dành thời gian quý báu đến tham dự ngày vui trọng đại của chúng mình tại ${prof.venue_name || 'Cung Điện Tiệc Cưới Hoàng Gia'}.`,
                    ],
                    quote: prof.love_quote || 'Từ khoảnh khắc gặp nhau cho đến giây phút nắm tay bước lên lễ đường, mỗi ngày bên nhau đều là một món quà tuyệt vời.',
                    buttons: [
                        { label: '💐 Bắn Pháo Hoa Chúc Phúc', primary: true, onClick: () => viewer?.triggerCelebrationBurst() },
                        { label: '💌 Viết Lời Chúc', gold: true, onClick: () => openShopTab('wish') },
                    ],
                });
                return;
            case 'parent_greet':
                viewer?.triggerCelebrationBurst();
                showWorldToast(`🙏 Song thân hai họ trân trọng cảm ơn lời chúc sức khỏe và sự hiện diện quý báu của bạn!`);
                return;
            case 'parent_thanks': {
                const isGroom = String(item?.participant_uuid || '').includes('groom');
                const parentAvatar = item?.participant_uuid
                    ? `/assets/virtual-venues/avatars/portraits/${item.participant_uuid}.webp`
                    : '/assets/virtual-venues/avatars/portraits/parent_groom_father.webp';
                openNpcDialog({
                    avatarUrl: parentAvatar,
                    title: isGroom ? 'Lời Cảm Ơn Từ Gia Đình Nhà Trai' : 'Lời Cảm Ơn Từ Gia Đình Nhà Gái',
                    subtitle: isGroom ? (prof.groom_parents || 'Song Thân Chú Rể') : (prof.bride_parents || 'Song Thân Cô Dâu'),
                    paragraphs: [
                        prof.thank_you_message || `Thay mặt hai bên gia đình, chúng tôi xin trân trọng cảm ơn quý quan khách, họ hàng và bạn bè đã đến chung vui và chúc phúc cho hai cháu ${coupleTitle}.`,
                        'Kính chúc quý vị luôn mạnh khỏe, bình an và có một buổi tiệc thật ấm cúng, trọn vẹn niềm vui!',
                    ],
                    buttons: [
                        { label: '🙏 Gửi Lời Chúc Gia Đình', primary: true, onClick: () => openShopTab('wish') },
                    ],
                });
                return;
            }
            case 'waiter_menu':
                openNpcDialog({
                    avatarUrl: '/assets/virtual-venues/avatars/portraits/staff_waiter_male.webp',
                    title: 'Thực Đơn Đại Tiệc Hoàng Gia 5 Sao',
                    subtitle: 'Đội Ngũ Phục Vụ Bàn Tiệc • 16 Bàn Đại Sảnh',
                    paragraphs: [
                        'Xin kính chào quý khách! Đội ngũ phục vụ luôn sẵn sàng dọn món nóng hổi và rót rượu vang chúc mừng tại 16 bàn tiệc.',
                    ],
                    listItems: [
                        '🥗 Khai Vị: Súp Bào Ngư Hải Sâm & Gỏi Ngó Sen Tôm Thịt Hoàng Gia',
                        '🦞 Món Chính 1: Tôm Hùm Nướng Bơ Tỏi Phô Mai Pháp',
                        '🥩 Món Chính 2: Bò Wagyu Sốt Tiêu Đen Kèm Bánh Mì Bơ Tỏi',
                        '🍲 Món Chính 3: Cá Song Hấp Xì Dầu Hồng Kông & Lẩu Nấm Đông Trùng',
                        '🍮 Tráng Miệng: Chè Yến Hạt Sen Long Nhãn & Rượu Champagne Thượng Hạng',
                    ],
                    buttons: [
                        { label: '🪑 Chọn Ghế Ngồi Tiệc', primary: true, onClick: () => handleNpcAction('open_tables') },
                    ],
                });
                return;
            case 'dj_open_deck':
                openDjDeckDrawer();
                return;
            case 'dj_random_dance':
                triggerRandomDance();
                return;
            case 'dj_fireworks':
                viewer?.triggerCelebrationBurst();
                showWorldToast(`🔥 DJ Đêm Tiệc: "Đưa tay lên nào mọi người ơi! Chúc mừng ${coupleTitle}!"`);
                return;
            case 'dj_story':
                openNpcDialog({
                    avatarUrl: '/assets/virtual-venues/avatars/portraits/role_dj_artist.webp',
                    title: 'DJ Đêm Nhạc Gala Hoàng Gia',
                    subtitle: 'After-Party • Sân Khấu Mở Rộng • 15 Điệu Nhảy & Bàn Nhạc Chung',
                    paragraphs: [
                        `Sẵn sàng bùng nổ cùng đêm tiệc cưới của ${coupleTitle}! Bước lên sân khấu mở rộng và bấm "💃 Nhảy Ngẫu Nhiên" — mỗi người sẽ được chọn ngẫu nhiên 1 trong 15 điệu nhảy chuyên nghiệp!`,
                        'Đặc biệt: Khách có Mã VIP hoặc Chủ tiệc có thể mở "🎧 Bàn Nhạc DJ" để đổi bài trong danh sách nhạc hoặc tua đến đoạn cao trào!',
                    ],
                    buttons: [
                        { label: '💃 Lên Sân Khấu Nhảy Ngay', primary: true, onClick: () => { viewer?.walkOntoDjStage(); triggerRandomDance(); } },
                        { label: '🎧 Mở Bàn Nhạc (Đổi Bài / Tua)', gold: true, onClick: () => openDjDeckDrawer() },
                        { label: '🔥 Bắn Pháo Hoa Sân Khấu', onClick: () => viewer?.triggerCelebrationBurst() },
                    ],
                });
                return;
            default:
                break;
        }
    };

    // 4. Floating Projected 3D Peer Nameplates, Photobooth Bar, On-Stage DJ Dance Bar & Proximity Overhead NPC Actions
    const triggerRandomDance = async () => {
        const style = pickRandomDanceStyle();
        activeDanceStyleId = style.id;
        if (viewer) {
            if (cameraMode !== 'tpv') {
                cameraMode = 'tpv';
                viewer.setCameraMode('tpv');
                if (camBtn) camBtn.textContent = '🧍 TPV';
            }
            viewer.setLocalAvatarMeta({ emote: style.id });
            clearTimeout(localEmoteTimer);
            localEmoteTimer = setTimeout(() => {
                if (activeDanceStyleId === style.id) {
                    activeDanceStyleId = null;
                    viewer?.setLocalAvatarMeta({ emote: null });
                }
            }, 90000);
        }
        const styleIdx = DJ_DANCE_STYLES.findIndex((s) => s.id === style.id) + 1;
        showWorldToast(`${style.icon} Đang nhảy: ${style.label} (${styleIdx}/${DJ_DANCE_STYLES.length}) — bấm "Đổi Điệu" để đổi kiểu!`);

        if (config.endpoints?.emote && session?.access_token) {
            try {
                await fetch(config.endpoints.emote, {
                    method: 'POST',
                    headers: authHeaders(),
                    body: JSON.stringify({ emote: style.id }),
                });
            } catch {}
        }
    };

    const stopLocalDance = async (syncServer = true) => {
        activeDanceStyleId = null;
        clearTimeout(localEmoteTimer);
        viewer?.setLocalAvatarMeta({ emote: null });
        if (syncServer && config.endpoints?.emote && session?.access_token) {
            try {
                await fetch(config.endpoints.emote, {
                    method: 'POST',
                    headers: authHeaders(),
                    body: JSON.stringify({ emote: 'stop_dance' }),
                });
            } catch {}
        }
    };

    djDanceBtn?.addEventListener('click', () => triggerRandomDance());
    djStopDanceBtn?.addEventListener('click', () => {
        stopLocalDance(true);
        showWorldToast('⏹ Đã dừng điệu nhảy.');
    });
    djGoStageBtn?.addEventListener('click', () => {
        viewer?.walkOntoDjStage();
        if (viewer) {
            const c = viewer.getCameraTransform();
            updateStageDistanceAudio(c.x, c.z, true);
        }
        cameraMode = 'tpv';
        if (camBtn) camBtn.textContent = '🧍 TPV';
        showWorldToast('🪜 Đã bước lên Sân Khấu DJ — bấm "💃 Nhảy" để quẩy ngay!');
    });

    const updateFloatingNameplates = (labels, photoboothStatus = null, djStageStatus = null) => {
        if (viewer) {
            const cam = viewer.getCameraTransform();
            updateStageDistanceAudio(cam.x, cam.z, false);
            if (spatialVoice.activeGroupId) {
                const nowPerf = performance.now();
                if (nowPerf - lastSpatialAudioUpdateMs > 65) {
                    lastSpatialAudioUpdateMs = nowPerf;
                    spatialVoice.updateSpatialPositions(cam, Array.from(activePeersMap.values()));
                }
            }
        }
        // Update contextual Photobooth Pose Bar (ONLY visible when player is physically inside Photobooth frame!)
        const pbVisible = Boolean(photoboothStatus?.localInFrame) && (!photoModalEl || photoModalEl.hidden);
        if (photoboothBarEl && photoboothStatus) {
            photoboothBarEl.hidden = !pbVisible;
            if (pbVisible && photoboothCountEl) {
                const cnt = Number(photoboothStatus.totalInFrame || 1);
                const nextTxt = `📸 Khung hình: ${cnt} người`;
                if (photoboothCountEl.textContent !== nextTxt) photoboothCountEl.textContent = nextTxt;
            }
        }
        // Update contextual On-Stage DJ Dance Bar during DJ Party (compact single-row pill!)
        if (djStageBarEl && djStageStatus) {
            const showDjBar = Boolean(djStageStatus.djMode && (djStageStatus.onStage || djStageStatus.nearStage))
                && !pbVisible
                && (!photoModalEl || photoModalEl.hidden);
            djStageBarEl.hidden = !showDjBar;
            if (showDjBar) {
                const curDance = djStageStatus.activeDance || activeDanceStyleId;
                const styleMeta = curDance ? DJ_DANCE_STYLE_MAP.get(curDance) : null;
                if (djStageStatusEl) {
                    const txt = styleMeta
                        ? `${styleMeta.icon} ${styleMeta.label}`
                        : (djStageStatus.onStage ? '🎧 Sân khấu DJ' : '🎧 Quẩy DJ');
                    if (djStageStatusEl.textContent !== txt) djStageStatusEl.textContent = txt;
                }
                if (djDanceBtn) {
                    djDanceBtn.hidden = !djStageStatus.onStage && !curDance;
                    const btnTxt = curDance ? '🎲 Đổi điệu' : '💃 Nhảy';
                    if (djDanceBtn.textContent !== btnTxt) djDanceBtn.textContent = btnTxt;
                }
                if (djGoStageBtn) {
                    djGoStageBtn.hidden = Boolean(djStageStatus.onStage);
                }
                if (djStopDanceBtn) {
                    djStopDanceBtn.hidden = !curDance;
                }
            }
        }
        if (!nameplatesEl) return;

        const seen = new Set();
        for (const item of labels || []) {
            const uuid = item.participant_uuid;
            if (!uuid) continue;
            seen.add(uuid);

            let nodeObj = nameplateNodes.get(uuid);
            if (!nodeObj) {
                const anchor = document.createElement('div');
                anchor.className = 'mayhen_mv_nameplate_anchor';

                const actionsStrip = document.createElement('div');
                actionsStrip.className = 'mayhen_mv_npc_actions';
                actionsStrip.hidden = true;

                const badge = document.createElement('button');
                badge.type = 'button';
                badge.className = 'mayhen_mv_nameplate';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'mayhen_mv_nameplate_name';
                const distSpan = document.createElement('span');
                distSpan.className = 'mayhen_mv_nameplate_dist';
                const emoteSpan = document.createElement('span');
                emoteSpan.className = 'mayhen_mv_nameplate_emote';
                badge.append(nameSpan, distSpan, emoteSpan);

                badge.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const cur = nodeObj.lastItem;
                    if (cur?.role === 'npc') {
                        const firstAct = Array.isArray(cur.actions) && cur.actions[0] ? cur.actions[0].id : null;
                        if (firstAct) {
                            handleNpcAction(firstAct, cur);
                        } else if (cur.npc_kind === 'photographer') {
                            handleNpcAction('photo_story', cur);
                        } else if (cur.npc_kind === 'receptionist') {
                            handleNpcAction('reception_story', cur);
                        } else if (cur.npc_kind === 'usher') {
                            handleNpcAction('find_seat', cur);
                        } else if (cur.npc_kind === 'mc') {
                            handleNpcAction('mc_story', cur);
                        } else if (cur.npc_kind === 'couple') {
                            handleNpcAction('couple_story', cur);
                        } else if (cur.npc_kind === 'parent') {
                            handleNpcAction('parent_thanks', cur);
                        } else if (cur.npc_kind === 'waiter') {
                            handleNpcAction('waiter_menu', cur);
                        } else if (cur.npc_kind === 'dj') {
                            handleNpcAction('dj_story', cur);
                        }
                        return;
                    }
                    const peer = activePeersMap.get(uuid);
                    if (peer) openPeerMenu(peer);
                });

                anchor.append(actionsStrip, badge);
                nameplatesEl.appendChild(anchor);
                nodeObj = { anchor, actionsStrip, badge, nameSpan, distSpan, emoteSpan, actionSig: '', lastItem: item, lastX: -99999, lastY: -99999 };
                nameplateNodes.set(uuid, nodeObj);
            }

            nodeObj.lastItem = item;
            nodeObj.badge.classList.toggle('mayhen_mv_nameplate--vip', Boolean(item.is_vip));
            const prefix = item.is_vip && item.role !== 'npc' ? '👑 ' : '';
            const nextName = `${prefix}${item.display_name || 'Khách mời'}`;
            if (nodeObj.nameSpan.textContent !== nextName) nodeObj.nameSpan.textContent = nextName;
            const nextDist = `${Number(item.dist_m || 0).toFixed(1)}m`;
            if (nodeObj.distSpan.textContent !== nextDist) nodeObj.distSpan.textContent = nextDist;
            const nextEmote = item.emote && EMOTE_ICONS[item.emote] ? EMOTE_ICONS[item.emote] : '';
            if (nodeObj.emoteSpan.textContent !== nextEmote) nodeObj.emoteSpan.textContent = nextEmote;

            // Render sleek overhead action buttons ONLY when player walks close to this NPC!
            const acts = Array.isArray(item.actions) ? item.actions : [];
            const nextSig = acts.map((a) => `${a.id}:${a.label}`).join('|');
            if (nextSig !== nodeObj.actionSig) {
                nodeObj.actionSig = nextSig;
                nodeObj.actionsStrip.innerHTML = '';
                if (acts.length > 0) {
                    for (const act of acts) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = `mayhen_mv_npc_act_btn${act.primary ? ' mayhen_mv_npc_act_btn--primary' : ''}`;
                        btn.textContent = act.label;
                        btn.addEventListener('click', (ev) => {
                            ev.stopPropagation();
                            handleNpcAction(act.id, nodeObj.lastItem);
                        });
                        nodeObj.actionsStrip.appendChild(btn);
                    }
                    nodeObj.actionsStrip.hidden = false;
                } else {
                    nodeObj.actionsStrip.hidden = true;
                }
            }

            const sx = Math.round(item.screenX);
            const sy = Math.round(item.screenY);
            if (sx !== nodeObj.lastX || sy !== nodeObj.lastY) {
                nodeObj.lastX = sx;
                nodeObj.lastY = sy;
                nodeObj.anchor.style.transform = `translate3d(${sx}px, ${sy}px, 0) translate(-50%, -100%)`;
            }
            if (nodeObj.anchor.hidden) nodeObj.anchor.hidden = false;
        }

        for (const [uuid, nodeObj] of nameplateNodes.entries()) {
            if (!seen.has(uuid)) {
                nodeObj.anchor.remove();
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

    // 5. Smart Default Quality Tier: Medium for everyone, auto-drop to Low ONLY on genuinely very weak hardware (High/Ultra always freely selectable!)
    const detectVeryWeakHardware = () => {
        const mem = Number(navigator.deviceMemory || 0);
        const cores = Number(navigator.hardwareConcurrency || 0);
        if (mem > 0 && mem <= 2) return true;
        if (cores > 0 && cores <= 2) return true;
        const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        if (isMobile && mem > 0 && mem <= 3 && cores > 0 && cores <= 4) return true;
        try {
            const probeCanvas = document.createElement('canvas');
            const glProbe = probeCanvas.getContext('webgl2') || probeCanvas.getContext('webgl');
            if (glProbe) {
                const dbg = glProbe.getExtension('WEBGL_debug_renderer_info');
                const renderer = dbg ? String(glProbe.getParameter(dbg.UNMASKED_RENDERER_WEBGL) || '') : '';
                if (/swiftshader|llvmpipe|software|microsoft basic render|adreno\s*\(tm\)\s*[34]\d\d|mali-4\d\d|mali-t720|powervr\s*sgx/i.test(renderer)) {
                    return true;
                }
            }
        } catch {}
        return false;
    };

    const resolveEffectiveQuality = (pref) => {
        if (pref && pref !== 'auto') return pref;
        return detectVeryWeakHardware() ? 'low' : 'medium';
    };

    let lastTablesRenderSig = '';
    const renderTablesDrawer = (force = false) => {
        const drawerEl = root.querySelector('[data-mv-tables-drawer]');
        const listEl = root.querySelector('[data-mv-tables-list]');
        if (!listEl) return;
        // Skip expensive 128-button DOM rebuild while running if drawer is hidden & occupancy unchanged
        const occSig = Array.from(occupiedSeatMap.entries())
            .sort((a, b) => a[0] - b[0])
            .map(([id, o]) => `${id}:${o.participant_uuid || ''}`)
            .join('|');
        if (!force && drawerEl && drawerEl.hidden) {
            return;
        }
        if (!force && occSig === lastTablesRenderSig && listEl.childElementCount > 0) {
            return;
        }
        lastTablesRenderSig = occSig;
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

    let consecutiveAuthFails = 0;
    let overloadStreak = 0;
    let quietTicks = 0;

    const persistTabSession = (nextSession) => {
        if (!nextSession) return;
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(nextSession));
            if (nextSession.participant_uuid) {
                sessionStorage.setItem(tabParticipantKey, String(nextSession.participant_uuid));
            }
        } catch {}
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
            const prevSpawn = session?.spawn_position || null;
            session = refData.session;
            if (!session.spawn_position && prevSpawn) {
                session.spawn_position = prevSpawn;
            }
            persistTabSession(session);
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

        const fallbackSpawn = session?.spawn_position || { x: 0, y: 0, z: 25.4, yaw: 0 };
        const st = viewer ? viewer.getPlayerState() : {
            x: Number(fallbackSpawn.x) || 0,
            y: Number(fallbackSpawn.y) || 0,
            z: Number(fallbackSpawn.z) || 25.4,
            yaw: Number(fallbackSpawn.yaw) || 0,
            zone: 'plaza_gate',
            anim: 'idle',
        };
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
                    dj_playlist_ver: djAudioState.playlistVer || undefined,
                }),
            });

            if (res.status === 401) {
                const refreshed = await refreshAccessToken();
                if (refreshed) {
                    consecutiveAuthFails = 0;
                    nextDelay = 350;
                } else {
                    consecutiveAuthFails += 1;
                    if (consecutiveAuthFails >= 2) {
                        syncStopped = true;
                        spatialVoice.disconnectAll();
                        showWorldToast('Phiên kết nối đã hết hạn — vui lòng tải lại trang để vào lại lễ đường 3D.');
                        return;
                    }
                    nextDelay = 1000;
                }
            } else if (res.status === 403) {
                const errData = await res.json().catch(() => ({}));
                if (errData.code === 'EVENT_EXPIRED') {
                    syncStopped = true;
                    spatialVoice.disconnectAll();
                    showWorldToast(errData.message || 'Sự kiện đám cưới online đã kết thúc.');
                    return;
                }
            } else if (res.status === 429 || res.status >= 500) {
                // Máy chủ đang quá tải: giãn nhịp gấp đôi sau mỗi lần để nó kịp hồi, thay vì cùng nhau hỏi dồn.
                overloadStreak = Math.min(overloadStreak + 1, 4);
                const retryAfterMs = (Number(res.headers.get('Retry-After')) || 0) * 1000;
                nextDelay = Math.min(20000, Math.max(retryAfterMs, 1500 * 2 ** overloadStreak)) * (0.7 + Math.random() * 0.6);
            } else if (res.ok) {
                consecutiveAuthFails = 0;
                overloadStreak = 0;
                const data = await res.json();

                // Authoritative Server Reconciliation (anti-cheat / wall / restricted stage)
                if (data.spatial?.reconciled && data.spatial?.self && viewer) {
                    viewer.reconcileServerPosition(data.spatial.self.x, data.spatial.self.y, data.spatial.self.z);
                    if (data.spatial.reconcile_reason === 'STAGE_RESTRICTED_ZONE') {
                        showWorldToast('Khu vực Sân khấu chỉ dành cho Cô Dâu, Chú Rể và Ban tổ chức.');
                    }
                }

                // Online counter & AOI filtered peers
                const onlineCount = data.spatial?.online_count || 1;
                const onlineEl = root.querySelector('[data-mv-hud-online]');
                if (onlineEl) onlineEl.textContent = `${onlineCount} đang online`;
                if (mobOnlineEl) mobOnlineEl.textContent = `● ${onlineCount}`;

                const peers = Array.isArray(data.spatial?.peers) ? data.spatial.peers : [];
                activePeersMap = new Map(peers.map((p) => [p.participant_uuid, p]));
                if (viewer) {
                    viewer.setRemotePeers(peers);
                }

                // Timeline lighting & Host announcements
                const phaseEl = root.querySelector('[data-mv-hud-phase]');
                const v2dPhase = root.querySelector('[data-mv-viewer2d-phase]');
                if (data.active_timeline) {
                    latestActiveTimeline = data.active_timeline;
                    const timeTag = data.active_timeline.time_range ? ` (${data.active_timeline.time_range})` : '';
                    if (phaseEl) phaseEl.textContent = `📅 ${data.active_timeline.title}${timeTag}`;
                    if (v2dPhase) v2dPhase.textContent = data.active_timeline.title;
                    if (viewer && data.active_timeline.lighting_preset) {
                        viewer.applyTimelineLighting(data.active_timeline.lighting_preset);
                    }
                    renderScheduleDrawer(data.active_timeline);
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

                // Phase 6 & 7: Livestream LED 3D, Choreography, Paid MC Queue, VIP 3D FX & Live Shared DJ Deck
                if (data.choreography) {
                    const wasDj = djAudioState.isDjPartyActive;
                    djAudioState.isDjPartyActive = Boolean(data.choreography.dj_mode);
                    syncDjModeVisibility(wasDj);
                    latestChoreography = data.choreography;
                    if (viewer) {
                        viewer.applyChoreographyState(data.choreography);
                    }
                    if (!wasDj && djAudioState.isDjPartyActive) {
                        maybeAutoStartDjMusic(false);
                    }
                }
                syncLivestreamState(data.livestream || null);
                if (data.dj_deck) {
                    applyDjDeckSnapshot(data.dj_deck, false);
                }
                if (djAudioState.isDjPartyActive && !liveAudioState.active) {
                    maybeAutoStartDjMusic(false);
                }
                syncMcQueueState(data.mc_queue || null);
                syncFxEvents(data.fx_events || []);

                const isStill = (anim) => anim === 'idle' || anim === 'sit';
                const isQuiet = isStill(st.anim) && peers.every((peer) => isStill(peer.anim) && !peer.emote);
                quietTicks = isQuiet ? quietTicks + 1 : 0;
                const highActivity = !isStill(st.anim)
                    || Boolean(activeVoiceGroup)
                    || Boolean(activeTextGroup)
                    || Boolean(activeConsentReq)
                    || (data.livestream?.status === 'live' && data.livestream.mode !== 'external_url') // chỉ camera trực tiếp mới lấy khung hình theo nhịp này
                    || (data.social?.outgoing_requests?.length || 0) > 0;
                // Adaptive polling + randomized jitter prevents thundering-herd spikes across 1,000-5,000+ concurrent guests!
                if (document.hidden) {
                    nextDelay = 5200 + Math.floor(Math.random() * 600);
                } else if (highActivity) {
                    nextDelay = 850 + Math.floor(Math.random() * 180);
                } else if (quietTicks >= 3) {
                    // Mình đứng yên và không ai quanh đây di chuyển: không có gì mới để hỏi dồn.
                    nextDelay = 3000 + Math.floor(Math.random() * 600);
                } else if (onlineCount > 1) {
                    nextDelay = 1400 + Math.floor(Math.random() * 250);
                } else {
                    nextDelay = 2100 + Math.floor(Math.random() * 350);
                }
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
        consecutiveAuthFails = 0;
        persistTabSession(session);
        spatialVoice.initIdentity(session.participant_uuid);

        if (micStream) {
            micStream.getTracks().forEach((t) => t.stop());
            micStream = null;
        }

        if (lobbyEl) lobbyEl.hidden = true;
        if (stageEl) stageEl.hidden = false;

        // Start presence & peer sync immediately so guests appear online & receive peer list while GLB downloads!
        syncStopped = false;
        runSyncTick();

        const quality = session.preferred_quality || 'auto';
        const qSelect = root.querySelector('[data-mv-quality-select]');
        if (qSelect) qSelect.value = quality;

        if (quality === 'viewer') {
            if (viewer2dEl) viewer2dEl.hidden = false;
            if (loaderEl) loaderEl.hidden = true;
        } else {
            await init3DViewer(quality, assignedSeat);
            if (viewer && activePeersMap.size > 0) {
                viewer.setRemotePeers(Array.from(activePeersMap.values()));
            }
        }

        renderTablesDrawer();
        renderGiftCatalog();
        syncDjModeVisibility(null);
        scheduleNextSync(120);
        // Auto-start DJ music immediately if entering during DJ party hours (unless Livestream is active)
        maybeAutoStartDjMusic(true);
    };

    // Phase 6 & 7 Handlers: Livestream LED & Live Audio Receiver (External MP4/HLS, YouTube Live & Mobile Camera+Mic)
    const stopLiveMobileAudioQueue = () => {
        if (liveAudioState.activeChunkAudio) {
            try { liveAudioState.activeChunkAudio.pause(); } catch {}
            liveAudioState.activeChunkAudio = null;
        }
        while (liveAudioState.chunkQueue.length) {
            const item = liveAudioState.chunkQueue.shift();
            if (item?.url) {
                try { URL.revokeObjectURL(item.url); } catch {}
            }
        }
        liveAudioState.lastAudioSeq = 0;
        liveAudioState.fetchingChunk = false;
    };

    const playNextLiveAudioChunk = () => {
        if (!liveAudioState.active || liveAudioState.activeChunkAudio || !liveAudioState.chunkQueue.length) return;
        const nextItem = liveAudioState.chunkQueue.shift();
        if (!nextItem?.url) return;

        const a = new Audio(nextItem.url);
        a.playsInline = true;
        a.muted = djAudioState.userMutedManually;
        a.volume = djAudioState.userMutedManually ? 0 : getEffectiveLiveVolume();
        liveAudioState.activeChunkAudio = a;

        const cleanupAndAdvance = () => {
            if (liveAudioState.activeChunkAudio === a) {
                liveAudioState.activeChunkAudio = null;
            }
            try { URL.revokeObjectURL(nextItem.url); } catch {}
            playNextLiveAudioChunk();
        };
        a.addEventListener('ended', cleanupAndAdvance, { once: true });
        a.addEventListener('error', cleanupAndAdvance, { once: true });

        const p = a.play();
        if (p && typeof p.catch === 'function') {
            p.then(() => {
                liveAudioState.needsGestureUnlock = false;
                updateAudioChipLabel();
            }).catch(() => {
                liveAudioState.needsGestureUnlock = true;
                scheduleAudioGestureUnlock();
                updateAudioChipLabel();
                cleanupAndAdvance();
            });
        }
    };

    const fetchAndQueueLiveAudioChunk = async (seq) => {
        if (!liveAudioState.active || !config.endpoints?.livestream_audio || liveAudioState.fetchingChunk) return;
        liveAudioState.fetchingChunk = true;
        try {
            const url = `${config.endpoints.livestream_audio}?seq=${encodeURIComponent(seq)}&t=${Date.now()}`;
            const res = await fetch(url, { cache: 'no-store', headers: authHeaders() });
            if (res.status === 200) {
                const blob = await res.blob();
                if (blob && blob.size >= 64) {
                    // Keep queue fresh (at most 2 queued chunks so audio stays near-realtime)
                    while (liveAudioState.chunkQueue.length >= 2) {
                        const stale = liveAudioState.chunkQueue.shift();
                        if (stale?.url) {
                            try { URL.revokeObjectURL(stale.url); } catch {}
                        }
                    }
                    liveAudioState.chunkQueue.push({ seq, url: URL.createObjectURL(blob) });
                    playNextLiveAudioChunk();
                }
            }
        } catch {
            // Transient chunk drop — keep live feed running cleanly
        } finally {
            liveAudioState.fetchingChunk = false;
        }
    };

    const stopLiveYoutubePlayer = () => {
        if (livePipYtEl) {
            livePipYtEl.innerHTML = '';
            livePipYtEl.hidden = true;
        }
        liveAudioState.ytIframeEl = null;
        liveAudioState.ytLoadedId = null;
    };

    const syncLivestreamState = (live) => {
        const isLive = Boolean(live && live.status === 'live');
        if (!isLive) {
            const wasLive = liveAudioState.active;
            liveAudioState.active = false;
            liveAudioState.mode = null;
            liveAudioState.title = '';
            liveAudioState.needsGestureUnlock = false;
            djAudioState.pausedForLivestream = false;

            if (livePillBtn) livePillBtn.hidden = true;
            if (livePipEl) livePipEl.hidden = true;
            if (livePipVideoEl && liveExternalUrlAttached) {
                livePipVideoEl.pause?.();
                livePipVideoEl.removeAttribute('src');
                livePipVideoEl.hidden = true;
                liveExternalUrlAttached = null;
            }
            stopLiveYoutubePlayer();
            stopLiveMobileAudioQueue();
            if (viewer && viewer.liveStreamActive) {
                viewer.setLiveCameraFrameSource(null);
                viewer.attachLiveVideoElement(null);
                viewer.setLiveStreamActive(false);
            }
            lastLiveFrameSeq = 0;

            // Restore DJ (ONLY during DJ hours!) or silence cleanly when Livestream finishes
            if (wasLive) {
                if (exclusiveAudioState.activeChannel === 'livestream') {
                    exclusiveAudioState.activeChannel = 'none';
                }
                if (djAudioState.isDjPartyActive && djAudioState.snapshot?.has_tracks && !djAudioState.userMutedManually) {
                    activateExclusiveAudio('dj');
                    djAudioState.soundEnabled = true;
                    syncDjAudioPlayback({ forceSeek: true });
                } else {
                    stopDjHtmlAudio();
                    stopDjYoutubeAudio();
                    djAudioState.soundEnabled = false;
                    viewer?.setExternalAudioActive(false);
                }
                renderDjDeckUi();
                updateAudioChipLabel();
            }
            return;
        }

        const enteringLive = !liveAudioState.active;
        liveAudioState.active = true;
        liveAudioState.mode = live.mode || 'mobile_camera';
        liveAudioState.title = live.title || 'Trực Tiếp Sân Khấu';

        // Pause & mute DJ Deck + Wedding BGM + Right LED video immediately so 100% of audio comes directly from Livestream!
        if (!djAudioState.pausedForLivestream) {
            djAudioState.pausedForLivestream = true;
            activateExclusiveAudio('livestream');
            viewer?.setExternalAudioActive(true);
            renderDjDeckUi();
            if (enteringLive) {
                showWorldToast(`🔴 Đang phát Livestream: ${liveAudioState.title} — âm thanh phát trực tiếp từ Livestream!`);
            }
        }

        if (livePillBtn) {
            livePillBtn.hidden = false;
            livePillBtn.textContent = liveAudioState.needsGestureUnlock && !djAudioState.userMutedManually
                ? `🔴 TRỰC TIẾP: ${liveAudioState.title} — Bấm bật tiếng`
                : `🔴 TRỰC TIẾP: ${liveAudioState.title} — Xem cận cảnh`;
        }
        if (livePipTitleEl) {
            livePipTitleEl.textContent = `🔴 ${liveAudioState.title}`;
        }
        if (viewer && !viewer.liveStreamActive) {
            viewer.setLiveStreamActive(true);
        }

        if (live.mode === 'external_url' && live.stream_url) {
            const parsedLive = parseWeddingVideoSource(live.stream_url);
            if (parsedLive.type === 'youtube' && parsedLive.youtubeId && livePipYtEl) {
                if (livePipVideoEl && liveExternalUrlAttached) {
                    livePipVideoEl.pause?.();
                    livePipVideoEl.removeAttribute('src');
                    livePipVideoEl.hidden = true;
                    liveExternalUrlAttached = null;
                }
                if (livePipImgEl) livePipImgEl.hidden = true;
                if (liveAudioState.ytLoadedId !== parsedLive.youtubeId) {
                    liveAudioState.ytLoadedId = parsedLive.youtubeId;
                    const vid = encodeURIComponent(parsedLive.youtubeId);
                    const origin = encodeURIComponent(window.location.origin);
                    const startMuted = djAudioState.userMutedManually ? 1 : 0;
                    const iframe = document.createElement('iframe');
                    iframe.src = `https://www.youtube.com/embed/${vid}?autoplay=1&mute=${startMuted}&controls=1&playsinline=1&rel=0&enablejsapi=1&origin=${origin}`;
                    iframe.title = liveAudioState.title;
                    iframe.allow = 'autoplay; encrypted-media; picture-in-picture';
                    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
                    iframe.addEventListener('load', () => {
                        applyLivestreamVolumeNow();
                        sendLiveYtCmd('playVideo');
                    });
                    livePipYtEl.innerHTML = '';
                    livePipYtEl.appendChild(iframe);
                    livePipYtEl.hidden = false;
                    liveAudioState.ytIframeEl = iframe;
                }
                applyLivestreamVolumeNow();
            } else if (livePipVideoEl) {
                stopLiveYoutubePlayer();
                if (liveExternalUrlAttached !== live.stream_url) {
                    liveExternalUrlAttached = live.stream_url;
                    livePipVideoEl.crossOrigin = 'anonymous';
                    livePipVideoEl.src = live.stream_url;
                    livePipVideoEl.muted = djAudioState.userMutedManually;
                    livePipVideoEl.volume = djAudioState.userMutedManually ? 0 : getEffectiveLiveVolume();
                    livePipVideoEl.hidden = false;
                    if (livePipImgEl) livePipImgEl.hidden = true;
                    const playPromise = livePipVideoEl.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.then(() => {
                            liveAudioState.needsGestureUnlock = false;
                            updateAudioChipLabel();
                        }).catch(() => {
                            // Autoplay with audio blocked -> start video muted so 3D LED renders immediately, unlock audio on first tap!
                            liveAudioState.needsGestureUnlock = !djAudioState.userMutedManually;
                            livePipVideoEl.muted = true;
                            livePipVideoEl.play().catch(() => {});
                            scheduleAudioGestureUnlock();
                            updateAudioChipLabel();
                        });
                    }
                    viewer?.attachLiveVideoElement(livePipVideoEl, liveAudioState.title);
                } else {
                    applyLivestreamVolumeNow();
                }
            }
        } else if (live.mode === 'mobile_camera') {
            stopLiveYoutubePlayer();
            if (Number(live.frame_seq || 0) > lastLiveFrameSeq && config.endpoints?.livestream_frame) {
                lastLiveFrameSeq = Number(live.frame_seq);
                const frameUrl = `${config.endpoints.livestream_frame}?seq=${lastLiveFrameSeq}&t=${Date.now()}`;
                // Tải bằng fetch để gửi được mã phiên: sự kiện riêng tư chặn yêu cầu không có mã.
                fetch(frameUrl, { cache: 'no-store', headers: authHeaders() })
                    .then((res) => (res.status === 200 ? res.blob() : null))
                    .then((blob) => {
                        if (!blob) return;
                        const img = new Image();
                        const objectUrl = URL.createObjectURL(blob);
                        img.onload = () => {
                            viewer?.setLiveCameraFrameSource(img, liveAudioState.title);
                            if (livePipImgEl) {
                                if (livePipImgEl.src.startsWith('blob:')) URL.revokeObjectURL(livePipImgEl.src);
                                livePipImgEl.src = objectUrl;
                                livePipImgEl.hidden = false;
                            } else {
                                URL.revokeObjectURL(objectUrl);
                            }
                            if (livePipVideoEl) livePipVideoEl.hidden = true;
                        };
                        img.onerror = () => URL.revokeObjectURL(objectUrl);
                        img.src = objectUrl;
                    })
                    .catch(() => {});
            }
            const nextAudioSeq = Number(live.audio_seq || 0);
            if (nextAudioSeq > liveAudioState.lastAudioSeq) {
                liveAudioState.lastAudioSeq = nextAudioSeq;
                fetchAndQueueLiveAudioChunk(nextAudioSeq);
            }
        }
        updateAudioChipLabel();
    };

    const syncMcQueueState = (mcQueue) => {
        if (!mcQueue) return;
        if (mcQueueStatusEl) {
            const qCount = Number(mcQueue.queued_count || 0);
            mcQueueStatusEl.textContent = mcQueue.active_mc
                ? `Đang phát biểu: ${mcQueue.active_mc.display_name} • ${qCount} người đang xếp hàng.`
                : `Hàng đợi hiện tại: ${qCount} người đang chờ.`;
        }
        if (mcLivePillEl) {
            if (mcQueue.active_mc) {
                mcLivePillEl.textContent = `🎤 MC Trực Tiếp: ${mcQueue.active_mc.display_name}`;
                mcLivePillEl.hidden = false;
            } else {
                mcLivePillEl.hidden = true;
            }
        }
        const calling = mcQueue.calling_mc;
        if (calling && calling.participant_uuid === session?.participant_uuid) {
            callingMcBooking = calling;
            if (mcCallBoxEl) mcCallBoxEl.hidden = false;
        } else {
            callingMcBooking = null;
            if (mcCallBoxEl) mcCallBoxEl.hidden = true;
        }
    };

    const syncFxEvents = (fxEvents) => {
        if (!Array.isArray(fxEvents) || !fxEvents.length) return;
        for (const fx of fxEvents) {
            if (!fx || !fx.id || seenFxIds.has(fx.id)) continue;
            seenFxIds.add(fx.id);

            if (fx.gift_type === 'led_shoutout') {
                viewer?.showLedShoutout(fx.sender_name, fx.wish_message, fx.duration_seconds || 60);
                viewer?.triggerEffectBurst('champagne_tower_toast');
            } else if (fx.gift_type !== 'memory_wish_toast') {
                viewer?.triggerEffectBurst(fx.gift_type);
            }

            if (fxBannerEl && fxIconEl && fxTitleEl && fxWishEl) {
                fxIconEl.textContent = fx.icon || '✨';
                fxTitleEl.textContent = `${fx.sender_name || 'Khách quý'} • ${fx.label || 'Chúc phúc 3D'}`;
                fxWishEl.textContent = fx.wish_message || 'Chúc đôi uyên ương trăm năm hạnh phúc!';
                fxBannerEl.hidden = false;
                clearTimeout(fxHideTimer);
                fxHideTimer = setTimeout(() => {
                    fxBannerEl.hidden = true;
                }, 9000);
            }
        }
    };

    const renderGiftCatalog = () => {
        if (mcInfoEl && config.paid_mc) {
            const p = Number(config.paid_mc.price_vnd || 199000).toLocaleString('vi-VN');
            const mins = Math.max(1, Math.round(Number(config.paid_mc.duration_seconds || 180) / 60));
            mcInfoEl.textContent = config.paid_mc.enabled
                ? `Đăng ký lên sân khấu làm MC trực tiếp (${p}đ / ${mins} phút) qua VietQR tự động.`
                : 'Chủ thiệp hiện chưa bật dịch vụ đăng ký làm MC trực tiếp cho sự kiện này.';
        }
        if (!giftListEl) return;
        giftListEl.innerHTML = '';
        (config.gift_catalog || []).forEach((item) => {
            const card = document.createElement('div');
            card.className = 'mayhen_mv_gift_card';

            const top = document.createElement('div');
            top.className = 'mayhen_mv_gift_card_top';
            const labelEl = document.createElement('strong');
            labelEl.textContent = `${item.icon || '✨'} ${item.label || item.type}`;
            const priceEl = document.createElement('span');
            priceEl.textContent = `${Number(item.price_vnd || 0).toLocaleString('vi-VN')}đ`;
            top.append(labelEl, priceEl);

            const desc = document.createElement('p');
            desc.textContent = item.description || '';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mayhen_mv_btn mayhen_mv_btn--gold';
            btn.textContent = 'Tạo Mã VietQR Tặng Ngay';
            btn.addEventListener('click', () => handleCheckoutGift(item.type));

            card.append(top, desc, btn);
            giftListEl.appendChild(card);
        });
    };

    const makeIdemKey = (prefix) => `${prefix}_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;

    const handleCheckoutGift = async (giftType) => {
        if (!config.endpoints?.gift_checkout) return;
        try {
            const res = await fetch(config.endpoints.gift_checkout, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({
                    gift_type: giftType,
                    wish_message: giftWishInput?.value?.trim() || null,
                    idempotency_key: makeIdemKey('gf'),
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showWorldToast(data.message || 'Không thể tạo mã thanh toán quà 3D.');
                return;
            }
            if (giftQrBox && giftQrImg && giftQrMeta && data.qr) {
                giftQrImg.src = data.qr.vietqr_url;
                giftQrMeta.textContent = `Nội dung CK: ${data.order.order_code} • Số tiền: ${Number(data.order.amount_vnd).toLocaleString('vi-VN')}đ (${data.qr.bank_info.bank_name} - ${data.qr.bank_info.account_number})`;
                giftQrBox.hidden = false;
            }
            showWorldToast(`Đã tạo mã VietQR ${data.order.order_code} — hiệu ứng 3D tự động kích hoạt ngay sau khi chuyển khoản!`);
        } catch {
            showWorldToast('Lỗi kết nối khi tạo mã thanh toán VietQR.');
        }
    };

    livePillBtn?.addEventListener('click', () => {
        if (liveAudioState.active && liveAudioState.needsGestureUnlock) {
            handleDeferredAudioUnlock();
        }
        if (livePipEl) livePipEl.hidden = !livePipEl.hidden;
    });
    root.querySelector('[data-mv-live-pip-close]')?.addEventListener('click', () => {
        if (livePipEl) livePipEl.hidden = true;
    });

    root.querySelector('[data-mv-open-shop]')?.addEventListener('click', () => {
        setMoreMenuOpen(false);
        if (emoteBarEl) emoteBarEl.hidden = true;
        if (shopDrawerEl) shopDrawerEl.hidden = !shopDrawerEl.hidden;
    });
    root.querySelector('[data-mv-close-shop]')?.addEventListener('click', () => {
        if (shopDrawerEl) shopDrawerEl.hidden = true;
    });

    root.querySelectorAll('[data-mv-shop-tab]').forEach((tabBtn) => {
        tabBtn.addEventListener('click', () => {
            const target = tabBtn.dataset.mvShopTab;
            root.querySelectorAll('[data-mv-shop-tab]').forEach((b) => b.classList.toggle('is-active', b === tabBtn));
            root.querySelectorAll('[data-mv-shop-pane]').forEach((p) => p.classList.toggle('is-active', p.dataset.mvShopPane === target));
        });
    });

    root.querySelector('[data-mv-mc-verify-mic]')?.addEventListener('click', async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            stream.getTracks().forEach((t) => t.stop());
            mcMicVerified = true;
            if (mcMicBadgeEl) mcMicBadgeEl.textContent = '✅ Mic Sẵn Sàng';
            showWorldToast('Microphone đã sẵn sàng cho sân khấu MC!');
        } catch {
            mcMicVerified = false;
            if (mcMicBadgeEl) mcMicBadgeEl.textContent = '❌ Chưa có Mic';
            showWorldToast('Không thể truy cập Microphone — vui lòng cấp quyền trên trình duyệt.');
        }
    });

    root.querySelector('[data-mv-mc-checkout-btn]')?.addEventListener('click', async () => {
        if (!config.endpoints?.mc_checkout) return;
        try {
            const res = await fetch(config.endpoints.mc_checkout, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({
                    mic_verified: mcMicVerified,
                    rules_accepted: Boolean(mcRulesCheck?.checked),
                    idempotency_key: makeIdemKey('mc'),
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showWorldToast(data.message || 'Không thể đăng ký lượt MC.');
                return;
            }
            if (mcQrBox && mcQrImg && mcQrMeta && data.qr) {
                mcQrImg.src = data.qr.vietqr_url;
                mcQrMeta.textContent = `Nội dung CK: ${data.booking.order_code} • Số tiền: ${Number(data.booking.amount_vnd).toLocaleString('vi-VN')}đ (${data.qr.bank_info.bank_name} - ${data.qr.bank_info.account_number})`;
                mcQrBox.hidden = false;
            }
            showWorldToast(`Đã tạo đơn đăng ký MC ${data.booking.order_code} — hệ thống tự xếp hàng ngay sau khi nhận chuyển khoản!`);
        } catch {
            showWorldToast('Lỗi kết nối khi đăng ký làm MC.');
        }
    });

    mcStartBtn?.addEventListener('click', async () => {
        if (!callingMcBooking?.id || !config.endpoints?.mc_start) return;
        try {
            const res = await fetch(config.endpoints.mc_start, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ booking_id: callingMcBooking.id }),
            });
            const data = await res.json();
            showWorldToast(data.message || (res.ok ? 'Bạn đã lên sân khấu MC!' : 'Không thể bắt đầu lượt MC.'));
            if (res.ok && mcCallBoxEl) mcCallBoxEl.hidden = true;
            scheduleNextSync(150);
        } catch {
            showWorldToast('Lỗi kết nối khi lên sân khấu MC.');
        }
    });

    wishFormEl?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!wishInputEl || !config.endpoints?.memory_wish) return;
        const msg = wishInputEl.value.trim();
        if (!msg) return;
        try {
            const res = await fetch(config.endpoints.memory_wish, {
                method: 'POST',
                headers: authHeaders(),
                body: JSON.stringify({ message: msg }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showWorldToast(data.message || 'Không thể gửi lời chúc.');
                return;
            }
            wishInputEl.value = '';
            showWorldToast(data.message);
            scheduleNextSync(120);
        } catch {
            showWorldToast('Lỗi kết nối khi gửi lời chúc.');
        }
    });

    const applyQuality = (choice) => {
        viewer.setQualityTier(resolveEffectiveQuality(choice));
        viewer.setAdaptiveResolution(choice === 'auto');
    };

    /** Điện thoại thiếu bộ nhớ có thể lấy lại GPU của trang. Dựng lại sảnh ngay tại chỗ khách đang đứng. */
    const rebuildViewer = () => {
        const lost = viewer;
        lost.destroy();
        viewer = null;
        const choice = root.querySelector('[data-mv-quality-select]')?.value;
        init3DViewer(choice && choice !== 'viewer' ? choice : 'auto', null, lost).then(() => {
            if (choice === 'viewer' && viewer2dEl) viewer2dEl.hidden = false;
        });
    };

    const init3DViewer = async (quality, assignedSeat = null, lostViewer = null) => {
        if (viewer2dEl) viewer2dEl.hidden = true;
        if (viewer) {
            applyQuality(quality);
            return;
        }
        if (loaderEl) loaderEl.hidden = false;

        let current = null;
        try {
            current = viewer = new MayHenVirtualVenueViewer(canvasEl, {
                glbUrl: config.venue?.glb_url,
                colliderUrl: config.venue?.colliders_url,
                audioUrl: config.venue?.bgm_url,
                minimapCanvas: minimapEl,
                initialSpawn: session?.spawn_position || null,
                eventOpensAtMs: config.initial_choreography?.opens_at_ms || Date.parse(config.event?.opens_at_utc || ''),
                worldSeed: config.initial_choreography?.world_seed || Number(config.event?.id || 20261205),
                coupleTitle: `${(config.profile?.ceremony_type || 'LỄ THÀNH HÔN').toUpperCase()} — ${(config.profile?.groom_name || 'CHÚ RỂ').toUpperCase()} & ${(config.profile?.bride_name || 'CÔ DÂU').toUpperCase()}`,
                weddingProfile: Object.assign({}, config.profile || {}, {
                    invitation_url: config.profile?.invitation_url || config.endpoints?.invitation_url || window.location.href,
                }),
                onStatus: (msg) => {
                    if (loaderTextEl) loaderTextEl.textContent = msg;
                },
                onContextLost: () => {
                    if (loaderTextEl) loaderTextEl.textContent = 'Máy vừa tạm ngắt đồ họa 3D — đang mở lại...';
                    if (loaderEl) loaderEl.hidden = false;
                },
                onContextRestored: rebuildViewer,
                onZoneChange: (z) => {
                    const zoneEl = root.querySelector('[data-mv-hud-zone]');
                    if (zoneEl) zoneEl.textContent = z.label;
                    if (mobZoneSheetEl) mobZoneSheetEl.textContent = `📍 ${z.label}`;
                },
                onBoundaryHit: (label) => {
                    const nowMs = Date.now();
                    if (nowMs - lastBoundaryToastMs < 2600) return;
                    lastBoundaryToastMs = nowMs;
                    showWorldToast(`Chạm ranh giới: ${label}`);
                },
                onMetrics: (m) => {
                    const fpsEl = root.querySelector('[data-mv-hud-fps]');
                    if (fpsEl) fpsEl.textContent = `${Math.round(m.fps || 0)} FPS`;
                },
                onRenderPeerLabels: (labels, pbStatus, djStageStatus) => updateFloatingNameplates(labels, pbStatus, djStageStatus),
                onUpdateRightLedScreen: (proj) => handleRightLedScreenProjection(proj),
                onLocalDanceStopped: () => {
                    activeDanceStyleId = null;
                    clearTimeout(localEmoteTimer);
                },
                onCoupleActivity: (msg) => showWorldToast(msg),
                onSelectHotspot: (hs) => {
                    if (hs?.type === 'peer' && hs.peer) {
                        openPeerMenu(hs.peer);
                    } else if (hs?.type === 'table' && hs.tableNum) {
                        const drawer = root.querySelector('[data-mv-tables-drawer]');
                        if (drawer) {
                            drawer.hidden = false;
                            renderTablesDrawer(true);
                        }
                        showWorldToast(`Đã chọn Bàn Tiệc số ${hs.tableNum} — Hãy chọn ghế trống để ngồi!`);
                    } else if (hs?.type === 'album') {
                        openAlbumLightbox(hs.photoIdx || 0);
                    } else if (hs?.type === 'qr') {
                        if (shopDrawerEl) shopDrawerEl.hidden = false;
                        showWorldToast('💌 Mở Quầy Lưu Bút & Mừng Cưới 3D — hãy gửi lời chúc tốt đẹp đến đôi uyên ương!');
                    } else if (hs?.type === 'stage') {
                        viewer?.triggerCelebrationBurst();
                        showWorldToast(`🎆 Chúc phúc ${config.profile?.groom_name || 'Chú Rể'} & ${config.profile?.bride_name || 'Cô Dâu'} trăm năm hạnh phúc!`);
                    }
                },
            });

            applyQuality(quality);
            if (lostViewer) {
                viewer.adoptState(lostViewer);
            } else if (session) {
                viewer.setLocalAvatarMeta({
                    display_name: session.display_name,
                    avatar_id: session.avatar_id || 'lady_tweed_cream_maxi',
                    outfit: session.avatar_config?.outfit || (session.is_vip ? '#8b1e31' : '#1e293b'),
                    is_vip: Boolean(session.is_vip),
                    emote: null,
                });
            }
            await current.loadGLB();
            if (viewer !== current) return; // đã có lượt dựng lại thay thế
            const initCam = viewer.getCameraTransform();
            updateStageDistanceAudio(initCam.x, initCam.z, true);
            initRightLedMediaPlayer();
            if (latestChoreography) {
                djAudioState.isDjPartyActive = Boolean(latestChoreography.dj_mode);
                viewer.applyChoreographyState(latestChoreography);
            } else if (config.active_timeline?.lighting_preset) {
                viewer.applyTimelineLighting(config.active_timeline.lighting_preset);
            }
            if (lostViewer) {
                viewer.setRemotePeers(Array.from(activePeersMap.values()));
                if (loaderEl) loaderEl.hidden = true;
                return;
            }
            syncDjModeVisibility(null);
            if (config.initial_livestream) {
                syncLivestreamState(config.initial_livestream);
            }
            if (config.initial_dj_deck) {
                applyDjDeckSnapshot(config.initial_dj_deck, false);
            }
            // Start DJ music immediately inside initial entry if entering during DJ party hours & no Livestream active!
            maybeAutoStartDjMusic(true);
            if (assignedSeat?.seat_coords) {
                viewer.highlightTargetBeacon(assignedSeat.seat_coords.x, assignedSeat.seat_coords.z, assignedSeat.table_name);
                showWorldToast(`Bàn chỉ định của bạn: ${assignedSeat.table_name} (Ghế ${assignedSeat.seat_index}) — đã đánh dấu xanh trên bản đồ!`);
            }
            if (loaderEl) loaderEl.hidden = true;
        } catch {
            // Mất đồ họa giữa lúc đang dựng: giữ màn chờ, sự kiện khôi phục sẽ dựng lại.
            if (current && (viewer !== current || current.contextLost)) return;
            viewer?.destroy();
            viewer = null;
            if (loaderEl) loaderEl.hidden = true;
            if (viewer2dEl) viewer2dEl.hidden = false;
            showWorldToast('Thiết bị không hỗ trợ WebGL2 — đã tự động chuyển sang Chế độ Xem 2D mượt mà.');
        }
    };

    // 8. Lobby Form Submission
    const joinForm = root.querySelector('[data-mv-join-form]');
    const joinErrEl = root.querySelector('[data-mv-join-error]');
    const joinBtnEl = root.querySelector('[data-mv-join-btn]');
    if (joinForm) {
        // Khách còn đang điền tên và chọn nhân vật thì tải sẵn sảnh cưới, bấm vào là gần như có ngay.
        const prefetchVenue = () => {
            const quality = joinForm.querySelector('[name="preferred_quality"]')?.value;
            if (quality !== 'viewer' && !navigator.connection?.saveData) {
                MayHenVirtualVenueViewer.prefetch(config.venue?.glb_url);
            }
        };
        if (window.requestIdleCallback) window.requestIdleCallback(prefetchVenue, { timeout: 3000 });
        else setTimeout(prefetchVenue, 1500);

        joinForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (joinBtnEl?.disabled) return;
            // Prime HTML5 audio element inside genuine user gesture so DJ/Livestream audio auto-plays cleanly!
            primeAudioFromUserGesture();
            if (joinErrEl) joinErrEl.hidden = true;
            if (joinBtnEl) {
                joinBtnEl.disabled = true;
                joinBtnEl.dataset.origLabel = joinBtnEl.textContent || '';
                joinBtnEl.textContent = 'Đang mở cổng lễ đường...';
            }
            let savedTabUuid = null;
            try {
                savedTabUuid = sessionStorage.getItem(tabParticipantKey) || null;
            } catch {}
            const fd = new FormData(joinForm);
            const payload = {
                display_name: fd.get('display_name'),
                access_code: fd.get('access_code') || null,
                guest_token: config.prefill?.guest_token || null,
                client_participant_uuid: savedTabUuid,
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
                    if (joinBtnEl) {
                        joinBtnEl.disabled = false;
                        joinBtnEl.textContent = joinBtnEl.dataset.origLabel || 'Bước Vào Lễ Đường 3D';
                    }
                    return;
                }
                await enterWorld(data.session, data.assigned_seat);
            } catch {
                if (joinErrEl) {
                    joinErrEl.textContent = 'Không thể kết nối máy chủ. Vui lòng thử lại.';
                    joinErrEl.hidden = false;
                }
                if (joinBtnEl) {
                    joinBtnEl.disabled = false;
                    joinBtnEl.textContent = joinBtnEl.dataset.origLabel || 'Bước Vào Lễ Đường 3D';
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
            showWorldToast(`Đã đổi chất lượng đồ họa sang ${val === 'auto' ? 'TỰ ĐỘNG' : val.toUpperCase()} không cần tải lại trang.`);
        }
    });

    // Android cho phép khóa hướng ngang khi đang toàn màn hình; iOS không hỗ trợ nên khách tự xoay máy.
    root.querySelector('[data-mv-force-landscape]')?.addEventListener('click', async () => {
        try {
            await document.documentElement.requestFullscreen();
            await window.screen.orientation.lock('landscape');
        } catch {
            showWorldToast('Máy này không tự xoay được. Bạn hãy xoay ngang điện thoại.');
        }
    });

    root.querySelector('[data-mv-switch-3d]')?.addEventListener('click', async () => {
        const qSelect = root.querySelector('[data-mv-quality-select]');
        if (qSelect) qSelect.value = 'auto';
        await init3DViewer('auto');
    });

    const sprintBtn = root.querySelector('[data-mv-toggle-sprint]');
    let sprintToggled = false;
    const updateSprintChip = () => {
        if (!sprintBtn) return;
        sprintBtn.textContent = sprintToggled ? '🏃 Chạy nhanh' : '🚶 Đi bộ';
        sprintBtn.classList.toggle('is-active', sprintToggled);
    };

    sprintBtn?.addEventListener('click', () => {
        sprintToggled = !sprintToggled;
        viewer?.setSprint(sprintToggled);
        updateSprintChip();
        showWorldToast(sprintToggled ? '🏃 Đã bật chế độ Chạy nhanh (hoặc giữ Shift / nhấp đúp W).' : '🚶 Đã chuyển về tốc độ Đi bộ thanh lịch.');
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

    audioChipBtn?.addEventListener('click', () => {
        if (liveAudioState.active) {
            if (liveAudioState.needsGestureUnlock) {
                djAudioState.userMutedManually = false;
                activateExclusiveAudio('livestream');
                handleDeferredAudioUnlock();
                showWorldToast('🔴 Đã bật âm thanh trực tiếp từ Livestream!');
                return;
            }
            const nextMute = !(djAudioState.userMutedManually || exclusiveAudioState.activeChannel !== 'livestream');
            djAudioState.userMutedManually = nextMute;
            if (nextMute) {
                activateExclusiveAudio('none');
            } else {
                activateExclusiveAudio('livestream');
            }
            applyLivestreamVolumeNow();
            updateAudioChipLabel();
            showWorldToast(nextMute ? '🔇 Đã tắt tiếng Livestream.' : '🔴 Đang phát âm thanh trực tiếp từ Livestream.');
            return;
        }
        if (djAudioState.isDjPartyActive && djAudioState.snapshot?.has_tracks) {
            if (djAudioState.autoPlayPendingUnlock && djAudioState.soundEnabled) {
                djAudioState.userMutedManually = false;
                djAudioState.autoPlayPendingUnlock = false;
                activateExclusiveAudio('dj');
                djAudioState.soundEnabled = true;
                syncDjAudioPlayback({ forceSeek: true });
                showWorldToast(`🔊 Đang phát nhạc DJ: ${djAudioState.snapshot?.current_track?.title || 'Playlist DJ'}`);
                return;
            }
            const nextPlay = !(djAudioState.soundEnabled && exclusiveAudioState.activeChannel === 'dj');
            djAudioState.userMutedManually = !nextPlay;
            if (nextPlay) {
                activateExclusiveAudio('dj');
                djAudioState.soundEnabled = true;
                syncDjAudioPlayback({ forceSeek: true });
                showWorldToast(`🔊 Đang phát nhạc DJ: ${djAudioState.snapshot?.current_track?.title || 'Playlist DJ'}`);
            } else {
                activateExclusiveAudio('none');
                syncDjAudioPlayback({ forceSeek: false });
                showWorldToast('🔇 Đã tắt tiếng nhạc DJ.');
            }
            return;
        }
        // Ngoài khung giờ DJ -> chỉ điều khiển Nhạc Nền Lễ Cưới (bài wedding_bgm / both bật sau cùng hoặc nhạc nền mặc định)
        const bgmCurrentlyOn = (bgmAudioState.soundEnabled && exclusiveAudioState.activeChannel === 'wedding_bgm')
            || Boolean(viewer?.audioEnabled && !viewer?.externalAudioActive);
        const nextBgm = !bgmCurrentlyOn;
        djAudioState.userMutedManually = !nextBgm;
        if (nextBgm) {
            activateExclusiveAudio('wedding_bgm');
            bgmAudioState.soundEnabled = true;
            syncWeddingBgmPlayback();
            const bgmTitle = bgmAudioState.track?.title || 'Nhạc nền lễ cưới';
            showWorldToast(`🔊 Đang phát nhạc nền: ${bgmTitle}`);
        } else {
            activateExclusiveAudio('none');
            updateAudioChipLabel();
            showWorldToast('🔇 Đã tắt nhạc nền lễ cưới.');
        }
    });

    // Mobile Top Bar quick icon buttons + collapsible ⚙️ settings sheet
    const setMobileHudSheetOpen = (open) => {
        if (!hudChipsEl) return;
        hudChipsEl.classList.toggle('is-mobile-open', open);
        if (mobSettingsBtn) {
            mobSettingsBtn.classList.toggle('is-active', open);
            mobSettingsBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (open) {
            setMoreMenuOpen(false);
            if (emoteBarEl) emoteBarEl.hidden = true;
        }
    };

    mobSettingsBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        setMobileHudSheetOpen(!hudChipsEl?.classList.contains('is-mobile-open'));
    });

    mobAudioBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        audioChipBtn?.click();
    });

    mobScheduleBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        setMobileHudSheetOpen(false);
        root.querySelector('[data-mv-hud-phase]')?.click();
    });

    // Bottom Dock Popovers ("⋯ Thêm" & "✨ Biểu cảm" mutually exclusive, click-outside closes cleanly)
    const setMoreMenuOpen = (open) => {
        if (!moreMenuEl) return;
        moreMenuEl.hidden = !open;
        if (moreToggleBtn) {
            moreToggleBtn.classList.toggle('is-active', open);
            moreToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (open) {
            if (emoteBarEl) emoteBarEl.hidden = true;
            setMobileHudSheetOpen(false);
        }
    };

    moreToggleBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        setMoreMenuOpen(Boolean(moreMenuEl?.hidden));
    });

    // Emotes
    root.querySelector('[data-mv-toggle-emotes]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        if (!emoteBarEl) return;
        const willOpen = emoteBarEl.hidden;
        emoteBarEl.hidden = !willOpen;
        if (willOpen) {
            setMoreMenuOpen(false);
            setMobileHudSheetOpen(false);
        }
    });

    document.addEventListener('click', (e) => {
        if (moreMenuEl && !moreMenuEl.hidden && !moreMenuEl.contains(e.target) && !e.target.closest?.('[data-mv-toggle-more]')) {
            setMoreMenuOpen(false);
        }
        if (emoteBarEl && !emoteBarEl.hidden && !emoteBarEl.contains(e.target) && !e.target.closest?.('[data-mv-toggle-emotes]')) {
            emoteBarEl.hidden = true;
        }
        if (hudChipsEl?.classList.contains('is-mobile-open') && !hudChipsEl.contains(e.target) && !e.target.closest?.('[data-mv-mob-settings-toggle]')) {
            setMobileHudSheetOpen(false);
        }
    });

    const EMOTE_DURATIONS_MS = {
        wave: 6100,
        clap: 5000,
        handshake: 4100,
        dance: 6400,
        bow: 4850,
        heart: 3750,
        toast: 3700,
        photo: 3850,
    };

    root.querySelectorAll('[data-mv-emote]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const rawEmote = btn.dataset.mvEmote;
            if (!rawEmote || !config.endpoints?.emote) return;
            if (rawEmote === 'dance') {
                if (emoteBarEl) emoteBarEl.hidden = true;
                await triggerRandomDance();
                return;
            }
            const emote = rawEmote;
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
                    activeDanceStyleId = null;
                    viewer.setLocalAvatarMeta({ emote });
                    clearTimeout(localEmoteTimer);
                    const durMs = EMOTE_DURATIONS_MS[emote] || 4200;
                    localEmoteTimer = setTimeout(() => viewer?.setLocalAvatarMeta({ emote: null }), durMs);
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

    // Silent right-click & F12/DevTools shortcut guard — active ONLY while inside the 3D wedding world (zero notifications)
    const isInsideWeddingWorld = () => Boolean(stageEl && !stageEl.hidden);

    document.addEventListener('contextmenu', (e) => {
        if (!isInsideWeddingWorld()) return;
        e.preventDefault();
    }, true);

    window.addEventListener('keydown', (e) => {
        if (!isInsideWeddingWorld()) return;
        const key = String(e.key || '').toLowerCase();
        const isF12 = e.key === 'F12' || e.code === 'F12' || e.keyCode === 123;
        const isDevToolsCombo = (e.ctrlKey || e.metaKey) && e.shiftKey && ['i', 'j', 'c'].includes(key);
        const isViewSource = (e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && key === 'u';
        const isMacDevTools = e.metaKey && e.altKey && ['i', 'j', 'c', 'u'].includes(key);
        if (isF12 || isDevToolsCombo || isViewSource || isMacDevTools) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);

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
    const handleFindMySeat = async () => {
        setMoreMenuOpen(false);
        try {
            const res = await fetch(config.endpoints.my_seat, { headers: authHeaders() });
            const data = await res.json();
            if (data.assigned_seat) {
                const s = data.assigned_seat;
                if (viewer) viewer.highlightTargetBeacon(s.seat_coords.x, s.seat_coords.z, s.table_name);
                showWorldToast(`Bàn của bạn: ${s.table_name} — Ghế ${s.seat_index}. Đã đánh dấu trên bản đồ!`);
            } else {
                const drawer = root.querySelector('[data-mv-tables-drawer]');
                if (drawer) {
                    drawer.hidden = false;
                    renderTablesDrawer(true);
                }
                showWorldToast('Bạn là khách tự do — hãy chọn bất kỳ ghế trống nào trong Sơ Đồ 16 Bàn.');
            }
        } catch {
            showWorldToast('Không thể tra cứu bàn lúc này.');
        }
    };

    root.querySelector('[data-mv-find-seat]')?.addEventListener('click', handleFindMySeat);
    root.querySelector('[data-mv-find-seat-drawer]')?.addEventListener('click', handleFindMySeat);

    root.querySelector('[data-mv-open-tables]')?.addEventListener('click', () => {
        setMoreMenuOpen(false);
        const drawer = root.querySelector('[data-mv-tables-drawer]');
        if (drawer) {
            drawer.hidden = !drawer.hidden;
            if (!drawer.hidden) renderTablesDrawer(true);
        }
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
        setMoreMenuOpen(false);
        if (!viewer) return;
        viewer.setCinematicTour(!viewer.cinematicTourActive);
    });

    root.querySelector('[data-mv-fireworks]')?.addEventListener('click', () => {
        setMoreMenuOpen(false);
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

    const mobSprintBtn = root.querySelector('[data-mv-mob-sprint]');
    if (mobSprintBtn) {
        const stopMobSprint = () => viewer?.setSprint(sprintToggled);
        mobSprintBtn.addEventListener('pointerdown', () => viewer?.setSprint(true));
        mobSprintBtn.addEventListener('pointerup', stopMobSprint);
        mobSprintBtn.addEventListener('pointercancel', stopMobSprint);
        mobSprintBtn.addEventListener('pointerleave', stopMobSprint);
    }
    root.querySelector('[data-mv-mob-jump]')?.addEventListener('click', () => viewer?.jump());

    // 72-Hour Synchronized Wedding Schedule Drawer (100% Asia/Ho_Chi_Minh Vietnam Time!)
    const scheduleDrawerEl = root.querySelector('[data-mv-schedule-drawer]');
    const scheduleListEl = root.querySelector('[data-mv-schedule-list]');
    const scheduleClockEl = root.querySelector('[data-mv-schedule-clock]');
    let latestActiveTimeline = config.active_timeline || null;
    let lastScheduleSig = '';
    const renderScheduleDrawer = (activeTimeline = null, force = false) => {
        if (scheduleClockEl) {
            const vnNow = formatVietnamClock(serverNowMs());
            if (vnNow) scheduleClockEl.textContent = vnNow;
        }
        if (!scheduleListEl) return;
        const rows = Array.isArray(config.timeline_program) ? config.timeline_program : [];
        const actId = activeTimeline?.id ?? null;
        const actDay = activeTimeline?.day_offset ?? null;
        const actRange = activeTimeline?.time_range ?? '';
        const actTitle = activeTimeline?.title ?? '';
        const sig = `${actId || ''}|${actDay ?? ''}|${actRange}|${actTitle}|${rows.length}`;
        if (!force && sig === lastScheduleSig && scheduleListEl.childElementCount > 0) return;
        lastScheduleSig = sig;
        scheduleListEl.innerHTML = '';

        let lastDayKey = null;
        rows.forEach((row) => {
            const dayKey = `${row.day_offset}:${row.date_label}`;
            if (dayKey !== lastDayKey) {
                lastDayKey = dayKey;
                const h = document.createElement('div');
                h.className = 'mayhen_mv_schedule_day_head';
                h.textContent = `${row.day_label} • ${row.date_label}`;
                scheduleListEl.appendChild(h);
            }
            let isLive = Boolean(row.is_active);
            if (activeTimeline) {
                if (actId !== null && row.id !== null && row.id !== undefined) {
                    isLive = Number(row.id) === Number(actId);
                } else if (actDay !== null && actRange) {
                    isLive = Number(row.day_offset) === Number(actDay) && `${row.start} – ${row.end}` === actRange;
                } else if (actTitle) {
                    isLive = row.title === actTitle && (actDay === null || Number(row.day_offset) === Number(actDay));
                }
            }
            const item = document.createElement('div');
            item.className = `mayhen_mv_schedule_item${isLive ? ' is-live' : (row.is_past ? ' is-past' : '')}`;
            const top = document.createElement('div');
            top.className = 'mayhen_mv_schedule_item_top';
            const timeSpan = document.createElement('span');
            timeSpan.textContent = `${row.dj_mode ? '🎧 ' : ''}${row.start} – ${row.end} (GMT+7)`;
            top.appendChild(timeSpan);
            if (isLive) {
                const badge = document.createElement('span');
                badge.className = 'mayhen_mv_schedule_live_badge';
                badge.textContent = 'ĐANG DIỄN RA';
                top.appendChild(badge);
            }
            const titleEl = document.createElement('strong');
            titleEl.textContent = row.title;
            item.append(top, titleEl);
            scheduleListEl.appendChild(item);
        });
    };

    root.querySelector('[data-mv-hud-phase]')?.addEventListener('click', () => {
        if (!scheduleDrawerEl) return;
        scheduleDrawerEl.hidden = !scheduleDrawerEl.hidden;
        if (!scheduleDrawerEl.hidden) {
            renderScheduleDrawer(latestActiveTimeline || config.active_timeline, true);
            const liveItem = scheduleDrawerEl.querySelector('.is-live');
            liveItem?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    });
    root.querySelector('[data-mv-close-schedule]')?.addEventListener('click', () => {
        if (scheduleDrawerEl) scheduleDrawerEl.hidden = true;
    });

    // Instant Tab/Browser Close Cleanup (so Account B immediately sees Account C vanish!)
    let leaveDispatched = false;
    const dispatchInstantLeave = () => {
        if (leaveDispatched) return;
        leaveDispatched = true;
        syncStopped = true;
        clearTimeout(syncTimer);
        spatialVoice.disconnectAll();

        if (!session?.access_token || !config.endpoints?.leave) return;
        try {
            if (typeof navigator.sendBeacon === 'function') {
                const fd = new FormData();
                fd.append('_token', csrf);
                fd.append('token', session.access_token);
                fd.append('reason', 'tab_close');
                navigator.sendBeacon(config.endpoints.leave, fd);
                return;
            }
        } catch {}
        try {
            fetch(config.endpoints.leave, {
                method: 'POST',
                headers: authHeaders(),
                keepalive: true,
                body: JSON.stringify({ reason: 'tab_close' }),
            }).catch(() => {});
        } catch {}
    };

    window.addEventListener('pagehide', dispatchInstantLeave);
    window.addEventListener('beforeunload', dispatchInstantLeave);
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            leaveDispatched = false;
            syncStopped = false;
            scheduleNextSync(200);
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && session?.access_token && !syncStopped) {
            scheduleNextSync(150);
        }
    });
}
