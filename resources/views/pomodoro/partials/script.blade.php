<script>
function amowavePomodoro(config) {
    return {
        csrf: config.csrf,
        isAuthenticated: Boolean(config.isAuthenticated),
        amoMood: config.initialMood || 'calm',
        sessionId: config.sessionId,
        sessionType: config.sessionType || 'focus',
        remainingSeconds: config.remainingSeconds,
        isRunning: Boolean(config.isRunning),
        isPaused: false,
        selectedPlaylistId: config.selectedPlaylistId,
        completedFocusToday: config.completedFocusToday,
        autoStartBreaks: Boolean(config.autoStartBreaks),
        autoStartPomodoros: Boolean(config.autoStartPomodoros),
        durations: config.durations,
        playlists: config.playlists || [],
        coachMessages: config.coachMessages || [],
        routes: config.routes,
        pendingSwitchMode: null,

        // Confirmation & loading states
        coachClearing: false,
        confirmClearChat: false,
        confirmClearTimeout: null,
        confirmClearSessions: false,
        confirmClearSessionsTimeout: null,

        // Soundscape & bell notification states
        editingPlaylist: null,
        playlistError: false,
        playlistSaving: false,
        playlistServerError: '',
        playlistTitle: '',
        playlistUrl: '',
        isSoundscapePlaying: false,
        bellSound: localStorage.getItem('amowave_bell_sound') || 'zen_chime',

        // Preferences states
        preferencesSaving: false,
        preferencesError: '',
        preferencesSavedToast: false,

        // UI & Coach states
        timerInterval: null,
        timerSwitching: false,
        settingsOpen: false,
        coachPrompt: '',
        coachLoading: false,
        theme: localStorage.getItem('amowave_theme') || 'pure',
        bgPhoto: JSON.parse(localStorage.getItem('amowave_bg_photo') || 'null'),
        hudDark: localStorage.getItem('amowave_hud_dark') === 'true',
        bgVeil: localStorage.getItem('amowave_bg_veil') || 'soft',
        whiteText: localStorage.getItem('amowave_white_text') === 'true',
        wallpaperPickerOpen: false,
        wallpapersLoading: false,
        wallpaperPage: 1,
        japanPhotos: [],
        activeDrawer: null,
        amoBubbleVisible: true,
        amoBubbleIndex: 0,
        amoBubbles: [
            "Hii~ I'm Amo! Ready to ride a super cozy focus wave today? ♪",
            "Hehe, tap me anytime if you want a cheer or a tiny study tip~!",
            "Yayy, even a teeny-tiny focus session counts! Let's do our best~!",
        ],

        init() {
            if (this.isRunning) {
                this.startTicking();
            }

            setTimeout(() => {
                if (this.activeDrawer !== 'coach') {
                    this.amoBubbleVisible = false;
                }
            }, 6500);

            window.addEventListener('message', (event) => {
                if (!event.origin.includes('youtube.com')) return;
                try {
                    const data = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
                    if (data?.event === 'onError' || (data?.info && [2, 100, 101, 150].includes(data.info.errorCode))) {
                        this.playlistError = true;
                    }
                } catch (_) {}
            });
        },

        // ================= COMPUTED GETTERS =================

        get formattedTime() {
            const mins = Math.floor(Math.max(0, this.remainingSeconds) / 60);
            const secs = Math.max(0, this.remainingSeconds) % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        },

        get statusCaption() {
            if (this.isRunning) {
                return this.sessionType === 'focus'
                    ? 'Amo is cheering your focus wave~!'
                    : 'Comfy break time~ stretch a little!';
            }
            if (this.isPaused) {
                return 'Paused~ take a breather whenever you need!';
            }
            const labels = {
                focus: 'Ready for a calm focus splash~',
                short_break: 'Short break time~ recharge your sparkles!',
                long_break: 'Big cozy break~ you earned it!',
            };
            return labels[this.sessionType] || 'Ready whenever you are~!';
        },

        get amoBubbleText() {
            if (this.amoMood === 'locked-in') {
                return "Shhh~ Amo is locking in with you! Ganbatte~!";
            }
            if (this.amoMood === 'rest') {
                return "Phew~ time to take a deep breath and sip some water, okay? ♡";
            }
            if (this.amoMood === 'celebrate') {
                return "Yaaay!! We did it! You're so awesome, yay~!";
            }
            return this.amoBubbles[this.amoBubbleIndex % this.amoBubbles.length];
        },

        get activePlaylist() {
            return this.playlists.find(p => p.id === this.selectedPlaylistId) || null;
        },

        // ================= TIMER CONTROLS =================

        switchMode(type) {
            if (this.sessionType === type && !this.isRunning && !this.isPaused) {
                return;
            }

            // Cegat perpindahan dari mode mana pun (Focus, Short Break, Long Break) jika timer sedang aktif
            if ((this.isRunning || this.isPaused) && type !== this.sessionType) {
                this.pendingSwitchMode = type;
                return;
            }

            this.executeModeSwitch(type);
        },

        async confirmModeSwitch() {
            if (!this.pendingSwitchMode) {
                return;
            }

            const targetMode = this.pendingSwitchMode;
            this.pendingSwitchMode = null;

            const activeId = this.sessionId;
            this.executeModeSwitch(targetMode);

            // Batalkan sesi di backend secara Optimistic UI
            if (activeId && this.isAuthenticated) {
                try {
                    const url = this.routes.cancelSessionTemplate.replace('__ID__', activeId);
                    await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf,
                        },
                    });
                } catch (e) {
                    console.error('Failed to cancel previous session:', e);
                }
            }
        },

        cancelModeSwitch() {
            this.pendingSwitchMode = null;
        },

        executeModeSwitch(type) {
            if (this.timerInterval) {
                clearInterval(this.timerInterval);
                this.timerInterval = null;
            }

            this.isRunning = false;
            this.isPaused = false;
            this.sessionId = null;

            this.timerSwitching = true;
            setTimeout(() => {
                this.sessionType = type;
                this.remainingSeconds = (this.durations[type] || 25) * 60;
                this.amoMood = type === 'focus' ? 'calm' : 'rest';
                if (typeof this.updateDocumentTitle === 'function') {
                    this.updateDocumentTitle();
                }
                this.timerSwitching = false;
            }, 150);
        },

        startTicking() {
            clearInterval(this.timerInterval);
            this.timerInterval = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(this.timerInterval);
                    this.playBellNotification();
                    this.completeTimer(true);
                }
            }, 1000);
        },

        async startTimer() {
            // 1. Start UI timer immediately (0ms perceived latency)
            const targetSeconds = (this.durations[this.sessionType] || 25) * 60;
            this.remainingSeconds = targetSeconds;
            this.isPaused = false;
            this.isRunning = true;
            this.amoMood = this.sessionType === 'focus' ? 'locked-in' : 'rest';
            this.startTicking();

            if (!this.isAuthenticated) return;

            // 2. Sync session creation with Laravel in the background
            try {
                const res = await fetch(this.routes.startSession, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({
                        session_type: this.sessionType,
                        youtube_playlist_id: this.selectedPlaylistId,
                    }),
                });

                if (!res.ok) {
                    clearInterval(this.timerInterval);
                    this.isRunning = false;
                    this.amoMood = this.sessionType === 'focus' ? 'calm' : 'rest';
                    return;
                }

                const data = await res.json();
                this.sessionId = data.session.id;
                if (data.amo_mood) {
                    this.amoMood = data.amo_mood;
                }
            } catch (_) {
                clearInterval(this.timerInterval);
                this.isRunning = false;
            }
        },

        pauseTimer() {
            if (!this.isRunning) return;
            clearInterval(this.timerInterval);
            this.isRunning = false;
            this.isPaused = true;
            this.amoMood = 'calm';
        },

        resumeTimer() {
            if (this.isRunning || !this.isPaused) return;
            this.isRunning = true;
            this.isPaused = false;
            this.amoMood = this.sessionType === 'focus' ? 'locked-in' : 'rest';
            this.startTicking();
        },

        async completeTimer(autoTriggered = false) {
            clearInterval(this.timerInterval);

            const activeSessionId = this.sessionId;
            const prevType = this.sessionType;
            const prevCompleted = this.completedFocusToday;

            // 1. Update UI immediately (0ms perceived latency)
            this.isRunning = false;
            this.isPaused = false;
            this.sessionId = null;

            const optimisticNextType = prevType === 'focus' ? 'short_break' : 'focus';
            if (prevType === 'focus') {
                this.completedFocusToday++;
                this.amoMood = 'celebrate';
            } else {
                this.amoMood = 'calm';
            }
            this.sessionType = optimisticNextType;
            this.remainingSeconds = (this.durations[optimisticNextType] || 25) * 60;

            if (!this.isAuthenticated || !activeSessionId) {
                if (autoTriggered) {
                    if (optimisticNextType !== 'focus' && this.autoStartBreaks) this.startTimer();
                    else if (optimisticNextType === 'focus' && this.autoStartPomodoros) this.startTimer();
                }
                return;
            }

            // 2. Sync completion with Laravel in the background
            try {
                const url = this.routes.completeSessionTemplate.replace('__ID__', activeSessionId);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({}),
                });

                if (!res.ok) {
                    this.completedFocusToday = prevCompleted;
                    return;
                }

                const data = await res.json();
                this.completedFocusToday = data.completed_focus_today ?? this.completedFocusToday;
                if (data.amo_mood) this.amoMood = data.amo_mood;

                const serverNextType = data.recommended_next_type || optimisticNextType;
                if (!this.isRunning && serverNextType !== this.sessionType) {
                    this.sessionType = serverNextType;
                    this.remainingSeconds = (this.durations[serverNextType] || 25) * 60;
                }

                if (autoTriggered) {
                    if (serverNextType !== 'focus' && this.autoStartBreaks) {
                        this.startTimer();
                    } else if (serverNextType === 'focus' && this.autoStartPomodoros) {
                        this.startTimer();
                    }
                }
            } catch (_) {
                this.completedFocusToday = prevCompleted;
            }
        },

        async cancelTimer() {
            clearInterval(this.timerInterval);

            const activeSessionId = this.sessionId;

            // 1. Reset UI immediately with smooth clock transition
            this.isRunning = false;
            this.isPaused = false;
            this.sessionId = null;

            this.timerSwitching = true;
            setTimeout(() => {
                this.remainingSeconds = (this.durations[this.sessionType] || 25) * 60;
                this.amoMood = this.sessionType === 'focus' ? 'calm' : 'rest';
                this.timerSwitching = false;
            }, 150);

            if (!this.isAuthenticated || !activeSessionId) return;

            // 2. Sync cancellation in the background
            try {
                const url = this.routes.cancelSessionTemplate.replace('__ID__', activeSessionId);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({}),
                });

                if (res.ok) {
                    const data = await res.json();
                    if (!this.isRunning && !this.isPaused && data.amo_mood) {
                        this.amoMood = data.amo_mood;
                    }
                }
            } catch (_) {}
        },

        async clearTodaySessions() {
            if (this.completedFocusToday <= 0) return;

            if (!this.confirmClearSessions) {
                this.confirmClearSessions = true;
                clearTimeout(this.confirmClearSessionsTimeout);
                this.confirmClearSessionsTimeout = setTimeout(() => {
                    this.confirmClearSessions = false;
                }, 3000);
                return;
            }

            clearTimeout(this.confirmClearSessionsTimeout);
            this.confirmClearSessions = false;
            const prevCount = this.completedFocusToday;
            this.completedFocusToday = 0;

            if (!this.isAuthenticated) return;

            try {
                const res = await fetch(this.routes.clearTodaySessions, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                });

                if (!res.ok) {
                    this.completedFocusToday = prevCount;
                }
            } catch (_) {
                this.completedFocusToday = prevCount;
            }
        },

        // ================= SOUNDSCAPE & PLAYLISTS =================

        async savePlaylist() {
            if (this.playlistSaving) return;
            this.playlistSaving = true;
            this.playlistServerError = '';
            this.playlistError = false;

            const isEdit = Boolean(this.editingPlaylist);
            const url = isEdit
                ? `/playlists/${this.editingPlaylist.id}`
                : '{{ route('playlists.store') }}';

            try {
                const res = await fetch(url, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({
                        title: this.playlistTitle,
                        youtube_url: this.playlistUrl,
                    }),
                });

                const data = await res.json();

                if (!res.ok) {
                    this.playlistServerError = data.errors?.youtube_url?.[0]
                        || data.message
                        || 'Failed to save playlist.';
                    return;
                }

                if (isEdit) {
                    const idx = this.playlists.findIndex(p => p.id === data.playlist.id);
                    if (idx !== -1) this.playlists.splice(idx, 1, data.playlist);
                } else {
                    this.playlists.unshift(data.playlist);
                    this.selectedPlaylistId = data.playlist.id;
                }

                this.editingPlaylist = null;
                this.playlistTitle = '';
                this.playlistUrl = '';
            } catch (_) {
                this.playlistServerError = 'Network error occurred. Please try again.';
            } finally {
                this.playlistSaving = false;
            }
        },

        sendYoutubeCommand(func) {
            const iframe = this.$refs.ytPlayer;
            if (!iframe || !iframe.contentWindow) return;
            iframe.contentWindow.postMessage(
                JSON.stringify({ event: 'command', func: func, args: [] }),
                '*'
            );
        },

        togglePlaySoundscape() {
            if (!this.activePlaylist) return;
            if (this.isSoundscapePlaying) {
                this.sendYoutubeCommand('pauseVideo');
                this.isSoundscapePlaying = false;
            } else {
                this.sendYoutubeCommand('playVideo');
                this.isSoundscapePlaying = true;
            }
        },

        prevPlaylist() {
            if (!this.playlists.length) return;
            const idx = this.playlists.findIndex(p => p.id === this.selectedPlaylistId);
            const prevIdx = idx <= 0 ? this.playlists.length - 1 : idx - 1;
            this.selectedPlaylistId = this.playlists[prevIdx].id;
            this.playlistError = false;
            this.isSoundscapePlaying = true;
        },

        nextPlaylist() {
            if (!this.playlists.length) return;
            const idx = this.playlists.findIndex(p => p.id === this.selectedPlaylistId);
            const nextIdx = (idx === -1 || idx >= this.playlists.length - 1) ? 0 : idx + 1;
            this.selectedPlaylistId = this.playlists[nextIdx].id;
            this.playlistError = false;
            this.isSoundscapePlaying = true;
        },

        async toggleFavoritePlaylist(pl) {
            const prev = pl.is_favorite;
            pl.is_favorite = !prev;

            try {
                const res = await fetch(`/playlists/${pl.id}/favorite`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                });

                if (!res.ok) {
                    pl.is_favorite = prev;
                }
            } catch (_) {
                pl.is_favorite = prev;
            }
        },

        async deletePlaylist(pl) {
            if (!confirm(`Delete "${pl.title}"?`)) return;

            const backup = [...this.playlists];
            this.playlists = this.playlists.filter(item => item.id !== pl.id);

            if (this.selectedPlaylistId === pl.id) {
                this.selectedPlaylistId = this.playlists[0]?.id ?? null;
                this.playlistError = false;
            }

            if (this.editingPlaylist?.id === pl.id) {
                this.editingPlaylist = null;
                this.playlistTitle = '';
                this.playlistUrl = '';
            }

            try {
                const res = await fetch(`/playlists/${pl.id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                });

                if (!res.ok) {
                    this.playlists = backup;
                }
            } catch (_) {
                this.playlists = backup;
            }
        },

        // ================= BELL & PREFERENCES =================

        setBellSound(soundKey) {
            this.bellSound = soundKey;
            localStorage.setItem('amowave_bell_sound', soundKey);
            this.playBellNotification(soundKey);
        },

        playBellNotification(preset = null) {
            const type = preset || this.bellSound || 'zen_chime';
            if (type === 'none') return;

            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;

            const ctx = new AudioCtx();
            const now = ctx.currentTime;

            const playTone = (freq, startTime, duration, wave = 'sine', peakGain = 0.25) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = wave;
                osc.frequency.setValueAtTime(freq, startTime);

                gain.gain.setValueAtTime(0.0001, startTime);
                gain.gain.exponentialRampToValueAtTime(peakGain, startTime + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, startTime + duration);

                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(startTime);
                osc.stop(startTime + duration + 0.05);
            };

            if (type === 'zen_chime') {
                playTone(523.25, now, 1.8, 'sine', 0.22);
                playTone(783.99, now + 0.12, 2.0, 'sine', 0.14);
            } else if (type === 'soft_bell') {
                playTone(659.25, now, 1.2, 'triangle', 0.2);
                playTone(987.77, now + 0.18, 1.5, 'sine', 0.18);
            } else if (type === 'water_drop') {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(420, now);
                osc.frequency.exponentialRampToValueAtTime(1150, now + 0.16);

                gain.gain.setValueAtTime(0.0001, now);
                gain.gain.exponentialRampToValueAtTime(0.28, now + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.35);

                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now);
                osc.stop(now + 0.4);
            } else if (type === 'digital_pulse') {
                playTone(880, now, 0.18, 'sine', 0.18);
                playTone(880, now + 0.24, 0.22, 'sine', 0.22);
            }
        },

        async savePreferences(event) {
            if (this.preferencesSaving) return;
            this.preferencesSaving = true;
            this.preferencesError = '';

            const form = event.target.closest('form');
            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());

            form.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                payload[cb.name] = cb.checked ? 1 : 0;
            });

            try {
                const res = await fetch(this.routes.updateSettings, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();

                if (!res.ok) {
                    const firstValidationError = data.errors ? Object.values(data.errors)[0][0] : null;
                    this.preferencesError = firstValidationError || data.message || 'Failed to save preferences.';
                    return;
                }

                const prefs = data.preferences || {};
                if (prefs.focus_duration) this.durations.focus = Number(prefs.focus_duration);
                if (prefs.short_break_duration) this.durations.short_break = Number(prefs.short_break_duration);
                if (prefs.long_break_duration) this.durations.long_break = Number(prefs.long_break_duration);
                this.autoStartBreaks = Boolean(prefs.auto_start_breaks);
                this.autoStartPomodoros = Boolean(prefs.auto_start_pomodoros);
                if (prefs.amo_mood) this.amoMood = prefs.amo_mood;

                if (!this.isRunning && !this.isPaused) {
                    this.remainingSeconds = (this.durations[this.sessionType] || 25) * 60;
                }

                this.settingsOpen = false;
                this.preferencesSavedToast = true;
                setTimeout(() => { this.preferencesSavedToast = false; }, 2500);
            } catch (_) {
                this.preferencesError = 'Network error occurred. Please try again.';
            } finally {
                this.preferencesSaving = false;
            }
        },

        // ================= AMO AI COACH =================

        handleAmoClick() {
            this.amoBubbleIndex++;
            this.amoBubbleVisible = true;
            this.activeDrawer = (this.activeDrawer === 'coach') ? null : 'coach';
            if (this.activeDrawer === 'coach') {
                this.scrollCoachToBottom();
            }
        },

        scrollCoachToBottom() {
            this.$nextTick(() => {
                if (this.$refs.coachFeed) {
                    this.$refs.coachFeed.scrollTop = this.$refs.coachFeed.scrollHeight;
                }
            });
        },

        formatCoachMessage(text) {
            if (!text) return '';

            const escaped = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            return escaped
                .replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold text-slate-900">$1</strong>')
                .replace(/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/g, '<em class="italic">$1</em>')
                .replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-slate-200/70 font-mono text-[11px] text-slate-800">$1</code>')
                .replace(/^\s*[-*]\s+/gm, '• ');
        },

        async sendCoachMessage() {
            if (!this.isAuthenticated) {
                window.location.href = this.routes.login;
                return;
            }
            if (!this.coachPrompt.trim() || this.coachLoading) return;
            this.coachLoading = true;
            const text = this.coachPrompt.trim();
            this.coachPrompt = '';

            this.coachMessages.push({
                id: 'temp-' + Date.now(),
                role: 'user',
                content: text,
            });
            this.scrollCoachToBottom();

            try {
                const res = await fetch(this.routes.coachChat, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({
                        message: text,
                    }),
                });
                const data = await res.json();
                if (res.ok && data.message) {
                    this.coachMessages.push(data.message);
                } else {
                    this.coachMessages.push({
                        id: 'err-' + Date.now(),
                        role: 'assistant',
                        content: data.message || "Ehehe, Amo tripped on a tiny wave~ couldn't connect right now!",
                    });
                }
            } finally {
                this.coachLoading = false;
                this.scrollCoachToBottom();
            }
        },

        async clearCoachChat() {
            if (!this.isAuthenticated || this.coachClearing || !this.coachMessages.length) return;

            if (!this.confirmClearChat) {
                this.confirmClearChat = true;
                clearTimeout(this.confirmClearTimeout);
                this.confirmClearTimeout = setTimeout(() => {
                    this.confirmClearChat = false;
                }, 3000);
                return;
            }

            clearTimeout(this.confirmClearTimeout);
            this.confirmClearChat = false;
            this.coachClearing = true;

            try {
                const res = await fetch(this.routes.coachClear, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                });

                if (res.ok) {
                    this.coachMessages = [];
                    this.amoMood = 'calm';
                }
            } finally {
                this.coachClearing = false;
            }
        },

        // ================= BACKGROUND & JAPAN WALLPAPERS =================

        selectOriginalTheme(themeName) {
            this.theme = themeName;
            this.bgPhoto = null;
            this.hudDark = false;
            localStorage.setItem('amowave_theme', themeName);
            localStorage.removeItem('amowave_bg_photo');
            localStorage.setItem('amowave_hud_dark', 'false');
        },

        setHudDark(isDark) {
            this.hudDark = Boolean(isDark);
            localStorage.setItem('amowave_hud_dark', String(this.hudDark));
        },

        selectJapanPhoto(photo) {
            this.bgPhoto = photo;
            localStorage.setItem('amowave_bg_photo', JSON.stringify(photo));
        },

        async toggleWallpaperPicker() {
            this.wallpaperPickerOpen = !this.wallpaperPickerOpen;
            if (this.wallpaperPickerOpen && !this.japanPhotos.length) {
                await this.fetchJapanWallpapers(false);
            }
        },

        async fetchJapanWallpapers(shuffle = false) {
            if (this.wallpapersLoading) return;
            this.wallpapersLoading = true;

            if (shuffle) {
                this.wallpaperPage = (this.wallpaperPage % 8) + 1;
            }

            try {
                const url = `${this.routes.japanWallpapers}?page=${this.wallpaperPage}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.japanPhotos = data.photos || [];
                    // Auto-apply a fresh random photo when user clicks Generate
                    if (shuffle && this.japanPhotos.length) {
                        const randomItem = this.japanPhotos[Math.floor(Math.random() * this.japanPhotos.length)];
                        this.selectJapanPhoto(randomItem);
                    }
                }
            } catch (_) {
                // Keep existing list on network hiccup
            } finally {
                this.wallpapersLoading = false;
            }
        },
    };
}
</script>