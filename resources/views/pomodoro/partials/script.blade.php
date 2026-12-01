<script>
function amowavePomodoro(config) {
    return {
        csrf: config.csrf,
        isAuthenticated: Boolean(config.isAuthenticated),
        amoMood: config.initialMood || 'calm',
        sessionId: config.sessionId,
        sessionType: config.sessionType || 'focus',
        remainingSeconds: config.remainingSeconds,
        isRunning: config.isRunning,
        selectedTaskId: config.selectedTaskId,
        selectedPlaylistId: config.selectedPlaylistId,
        completedFocusToday: config.completedFocusToday,
        autoStartBreaks: config.autoStartBreaks,
        autoStartPomodoros: config.autoStartPomodoros,
        durations: config.durations,
        playlists: config.playlists || [],
        coachMessages: config.coachMessages || [],
        routes: config.routes,

        timerInterval: null,
        settingsOpen: false,
        coachTab: 'daily_coach',
        coachPrompt: '',
        breakdownTitle: '',
        breakdownDesc: '',
        breakdownParentId: null,
        coachLoading: false,

        init() {
            if (this.isRunning) {
                this.startTicking();
            }
        },

        get formattedTime() {
            const mins = Math.floor(Math.max(0, this.remainingSeconds) / 60);
            const secs = Math.max(0, this.remainingSeconds) % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        },

        get statusCaption() {
            if (this.isRunning) {
                return this.sessionType === 'focus'
                    ? 'Amo sedang menemanimu fokus...'
                    : 'Waktunya tarik napas dan beristirahat.';
            }
            const label = {
                focus: 'Siap masuk gelombang fokus',
                short_break: 'Istirahat singkat untuk menyegarkan pikiran',
                long_break: 'Istirahat panjang setelah siklus fokus',
            };
            return label[this.sessionType] || 'Siap memulai';
        },

        get activePlaylist() {
            return this.playlists.find(p => p.id === this.selectedPlaylistId) || null;
        },

        selectPlaylist(id) {
            this.selectedPlaylistId = id;
        },

        switchMode(type) {
            if (this.isRunning) return;
            this.sessionType = type;
            this.remainingSeconds = (this.durations[type] || 25) * 60;
            this.amoMood = type === 'focus' ? 'calm' : 'rest';
        },

        startTicking() {
            clearInterval(this.timerInterval);
            this.timerInterval = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(this.timerInterval);
                    this.completeTimer(true);
                }
            }, 1000);
        },

        async startTimer() {
            if (!this.isAuthenticated) {
                this.isRunning = true;
                this.amoMood = this.sessionType === 'focus' ? 'locked-in' : 'rest';
                this.startTicking();
                return;
            }

            const res = await fetch(this.routes.startSession, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                },
                body: JSON.stringify({
                    session_type: this.sessionType,
                    focus_task_id: this.selectedTaskId,
                    youtube_playlist_id: this.selectedPlaylistId,
                }),
            });

            if (!res.ok) return;
            const data = await res.json();
            this.sessionId = data.session.id;
            this.remainingSeconds = data.session.planned_seconds;
            this.isRunning = true;
            this.amoMood = data.amo_mood || (this.sessionType === 'focus' ? 'locked-in' : 'rest');
            this.startTicking();
        },

        async completeTimer(autoTriggered = false) {
            clearInterval(this.timerInterval);

            if (!this.isAuthenticated || !this.sessionId) {
                this.isRunning = false;
                this.sessionId = null;
                if (this.sessionType === 'focus') {
                    this.completedFocusToday++;
                    this.amoMood = 'celebrate';
                    this.sessionType = 'short_break';
                } else {
                    this.amoMood = 'calm';
                    this.sessionType = 'focus';
                }
                this.remainingSeconds = (this.durations[this.sessionType] || 25) * 60;
                return;
            }

            const url = this.routes.completeSessionTemplate.replace('__ID__', this.sessionId);
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                },
                body: JSON.stringify({}),
            });

            this.isRunning = false;
            this.sessionId = null;

            if (!res.ok) return;
            const data = await res.json();
            this.completedFocusToday = data.completed_focus_today ?? this.completedFocusToday;
            this.amoMood = data.amo_mood || 'celebrate';

            const nextType = data.recommended_next_type || 'focus';
            this.sessionType = nextType;
            this.remainingSeconds = (this.durations[nextType] || 25) * 60;

            if (autoTriggered) {
                if (nextType !== 'focus' && this.autoStartBreaks) {
                    this.startTimer();
                } else if (nextType === 'focus' && this.autoStartPomodoros) {
                    this.startTimer();
                }
            }
        },

        async cancelTimer() {
            clearInterval(this.timerInterval);

            if (!this.isAuthenticated || !this.sessionId) {
                this.isRunning = false;
                this.sessionId = null;
                this.remainingSeconds = (this.durations[this.sessionType] || 25) * 60;
                this.amoMood = this.sessionType === 'focus' ? 'calm' : 'rest';
                return;
            }

            const url = this.routes.cancelSessionTemplate.replace('__ID__', this.sessionId);
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                },
                body: JSON.stringify({}),
            });

            this.isRunning = false;
            this.sessionId = null;
            this.remainingSeconds = (this.durations[this.sessionType] || 25) * 60;
            if (res.ok) {
                const data = await res.json();
                this.amoMood = data.amo_mood || 'calm';
            }
        },

        prefillBreakdown(title, taskId) {
            this.coachTab = 'task_breakdown';
            this.breakdownTitle = title;
            this.breakdownParentId = taskId;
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
                        focus_task_id: this.selectedTaskId,
                    }),
                });
                const data = await res.json();
                if (res.ok && data.message) {
                    this.coachMessages.push(data.message);
                } else {
                    this.coachMessages.push({
                        id: 'err-' + Date.now(),
                        role: 'assistant',
                        content: data.message || 'Maaf, Amo sedang kesulitan terhubung.',
                    });
                }
            } finally {
                this.coachLoading = false;
            }
        },

        async requestBreakdown() {
            if (!this.isAuthenticated) {
                window.location.href = this.routes.login;
                return;
            }
            if (!this.breakdownTitle.trim() || this.coachLoading) return;
            this.coachLoading = true;
            const title = this.breakdownTitle.trim();
            const desc = this.breakdownDesc.trim() || null;
            const parentId = this.breakdownParentId;

            this.coachMessages.push({
                id: 'temp-b-' + Date.now(),
                role: 'user',
                content: `Pecah tugas: ${title}`,
            });

            try {
                const res = await fetch(this.routes.coachBreakdown, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({
                        task_title: title,
                        description: desc,
                        focus_task_id: parentId,
                    }),
                });
                const data = await res.json();
                if (res.ok && data.message) {
                    data.message._source_title = title;
                    data.message._source_parent_id = parentId;
                    this.coachMessages.push(data.message);
                    this.breakdownTitle = '';
                    this.breakdownDesc = '';
                    this.breakdownParentId = null;
                } else {
                    this.coachMessages.push({
                        id: 'err-b-' + Date.now(),
                        role: 'assistant',
                        content: data.message || 'Gagal memecah tugas.',
                    });
                }
            } finally {
                this.coachLoading = false;
            }
        },

        async importSubtasks(msg) {
            const subtasks = msg.structured_payload?.subtasks || [];
            if (!subtasks.length) return;

            const res = await fetch(this.routes.subtasksBatch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                },
                body: JSON.stringify({
                    parent_id: msg._source_parent_id || msg.focus_task_id || null,
                    parent_title: (!msg._source_parent_id && !msg.focus_task_id) ? (msg._source_title || 'Tugas dari Amo') : null,
                    subtasks: subtasks,
                }),
            });

            if (res.ok) {
                window.location.reload();
            }
        },
    };
}
</script>