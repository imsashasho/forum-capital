// =============================================================
// WAKE WORD MODULE
// Постійне голосове слухання з wake word detection.
// Залежить від window.aiChat (script.js має завантажитись першим).
// =============================================================
(function initWakeWordModule() {

    // ─── КОНФІГ — змінюй за потребою ─────────────────────────
    /**
     * Масив тригерних фраз. Додай свої слова або фрази:
     * наприклад: 'хей асистент', 'hey assistant', 'окей боте'
     */
    const WAKE_WORDS = [
        'Vexos',
        'hey vexos',
        'hey, vexos',
        'hi vexos',
        'hey'
    ];

    /** Мінімальна кількість слів у запиті (менше — ігнорується) */
    const MIN_WORDS = 3;

    /** Скільки мс тримати "awake" режим без запиту перед скиданням */
    const AWAKE_TIMEOUT_MS = 10_000;
    // ──────────────────────────────────────────────────────────

    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

    if (!SpeechRecognition) {
        console.warn('[WakeWord] Web Speech API не підтримується цим браузером.');
        return;
    }

    const chat = window.aiChat;

    if (!chat || !chat._micBtn) {
        console.warn('[WakeWord] window.aiChat або #ai-chat-mic не знайдено — модуль не ініціалізовано.');
        return;
    }

    // Вимикаємо старий одноразовий recognition з _initVoiceInput
    if (chat._recognition) {
        try { chat._recognition.abort(); } catch (_) {}
        chat._recognition = null;
    }

    // Клонуємо кнопку щоб прибрати старі click-обробники з _initVoiceInput
    const oldBtn = chat._micBtn;
    const btn    = oldBtn.cloneNode(true);
    oldBtn.parentNode.replaceChild(btn, oldBtn);
    chat._micBtn = btn; // оновлюємо посилання в об'єкті chat

    // ─── Стани модуля ─────────────────────────────────────────
    const S = { OFF: 'off', LISTENING: 'listening', AWAKE: 'awake' };
    let state          = S.OFF;
    let recognition    = null;
    let awakeTimer     = null;
    let pendingRestart = false; // true = треба відновити після відповіді бота

    // ─── CSS-стан кнопки ──────────────────────────────────────
    function setState(s) {
        state = s;
        btn.classList.remove('recording', 'listening', 'awake');
        if (s === S.LISTENING) btn.classList.add('listening');
        else if (s === S.AWAKE) btn.classList.add('awake');
    }

    // ─── Таймер awake-режиму ──────────────────────────────────
    function startAwakeTimer() {
        clearTimeout(awakeTimer);
        awakeTimer = setTimeout(() => {
            if (state === S.AWAKE) setState(S.LISTENING); // тиша 10 с → назад у LISTENING
        }, AWAKE_TIMEOUT_MS);
    }

    function cancelAwakeTimer() {
        clearTimeout(awakeTimer);
        awakeTimer = null;
    }

    // ─── Утиліти ──────────────────────────────────────────────
    function countWords(s) {
        return s.trim().split(/\s+/).filter(Boolean).length;
    }

    /** Шукає wake word у transcript. Повертає { found, rest } */
    function matchWakeWord(transcript) {
        const lower = transcript.toLowerCase();
        for (const ww of WAKE_WORDS) {
            const idx = lower.indexOf(ww.toLowerCase());
            if (idx !== -1) {
                return { found: true, rest: transcript.slice(idx + ww.length).trim() };
            }
        }
        return { found: false, rest: '' };
    }

    // ─── Побудова SpeechRecognition ───────────────────────────
    function buildRecognition() {
        const r = new SpeechRecognition();
        // Мова — береться з конфігу плагіна або fallback uk-UA
        r.lang            = (window.aiAgentConfig && window.aiAgentConfig.voiceLang) || 'uk-UA';
        r.continuous      = false;  // перезапускається вручну в onend
        r.interimResults  = false;

        r.onresult = (e) => {
            if (state === S.OFF) return;

            const transcript = Array.from(e.results)
                .map(res => res[0].transcript)
                .join(' ')
                .trim();

            if (!transcript) return;

            if (state === S.AWAKE) {
                // Wake word вже спійманий — будь-яка фраза є запитом
                cancelAwakeTimer();
                const { found, rest } = matchWakeWord(transcript);
                // Якщо сказали wake word знову — беремо текст після нього, інакше весь transcript
                const query = (found && rest) ? rest : (!found ? transcript : '');
                if (query && countWords(query) >= MIN_WORDS) {
                    chat.sendPreset(query); // використовуємо вбудований метод відправки
                } else {
                    setState(S.LISTENING); // занадто коротко → повертаємось у LISTENING
                }
                return;
            }

            // state === LISTENING — чекаємо wake word
            const { found, rest } = matchWakeWord(transcript);
            if (!found) return; // wake word не виявлено — ігноруємо фразу

            if (rest && countWords(rest) >= MIN_WORDS) {
                // Wake word + запит в одній фразі → одразу відправляємо
                chat.sendPreset(rest);
            } else {
                // Wake word без запиту → режим awake (чекаємо запит)
                setState(S.AWAKE);
                startAwakeTimer();
            }
        };

        r.onend = () => {
            if (state === S.OFF) return;

            // Якщо зупинено через зміну вкладки — не перезапускаємо,
            // відновлення відбудеться у visibilitychange
            if (pausedByVisibility) return;

            // Якщо бот зараз відповідає — не перезапускаємо, відновимо пізніше
            if (chat.input && chat.input.disabled) {
                pendingRestart = true;
                return;
            }

            // Авто-перезапуск постійного слухання
            try { r.start(); } catch (_) {}
        };

        r.onerror = (e) => {
            if (e.error === 'not-allowed') {
                cancelAwakeTimer();
                setState(S.OFF);
                pendingRestart = false;
                // Використовуємо вбудований tooltip для повідомлення
                chat.setTooltip('Доступ до мікрофона заборонено. Дозвольте доступ у налаштуваннях браузера.');
                return;
            }
            // Очікувані не-критичні помилки — мовчки ігноруємо
            if (e.error === 'aborted' || e.error === 'no-speech') return;
            console.warn('[WakeWord] SpeechRecognition помилка:', e.error);
        };

        return r;
    }

    // ─── Запуск / зупинка ─────────────────────────────────────
    function startListening() {
        cancelAwakeTimer();
        pendingRestart = false;
        setState(S.LISTENING);
        recognition = buildRecognition();
        try {
            recognition.start();
        } catch (err) {
            console.warn('[WakeWord] Не вдалося запустити розпізнавання:', err);
            setState(S.OFF);
            recognition = null;
        }
    }

    function stopListening() {
        cancelAwakeTimer();
        setState(S.OFF);
        pendingRestart = false;
        if (recognition) {
            try { recognition.abort(); } catch (_) {}
            recognition = null;
        }
    }

    // ─── Публічний хук: викликається з script.js при закритті чату ───
    // window._wakeWordStop доступний до того як chat.close() спрацює
    window._wakeWordStop = stopListening;

    // ─── Клік на кнопку мікрофона ─────────────────────────────
    btn.addEventListener('click', () => {
        if (state !== S.OFF) {
            stopListening();
        } else {
            startListening();
        }
    });

    // ─── Page Visibility API: зупинка при зміні вкладки ──────
    // Додано: recognition призупиняється коли вкладка невидима,
    // і автоматично відновлюється коли користувач повертається.
    let pausedByVisibility = false;

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            // Вкладка прихована → зупиняємо recognition
            if (state !== S.OFF && recognition) {
                pausedByVisibility = true;
                try { recognition.abort(); } catch (_) {}
                // onend спрацює, але pendingRestart не чіпаємо — маємо власний прапор
            }
        } else {
            // Вкладка знову активна → відновлюємо якщо зупинили ми
            if (pausedByVisibility && state !== S.OFF) {
                pausedByVisibility = false;
                if (recognition) {
                    try { recognition.start(); } catch (_) {}
                }
            }
        }
    });
    // ──────────────────────────────────────────────────────────

    // ─── Патч setInputDisabled: пауза під час відповіді бота ──
    // Перехоплюємо виклики щоб призупиняти/відновлювати recognition
    const _origSetInputDisabled = chat.setInputDisabled.bind(chat);
    chat.setInputDisabled = function (disabled) {
        _origSetInputDisabled(disabled);

        if (disabled && state !== S.OFF && recognition) {
            // Бот починає відповідати → зупиняємо recognition
            // onend спрацює і виставить pendingRestart = true
            try { recognition.abort(); } catch (_) {}
        }

        if (!disabled && pendingRestart && state !== S.OFF) {
            // Бот завершив відповідь → відновлюємо слухання
            pendingRestart = false;
            if (state === S.AWAKE) {
                // Awake скидається після отримання відповіді бота
                setState(S.LISTENING);
            }
            if (recognition) {
                try { recognition.start(); } catch (_) {}
            }
        }
    };

})();
