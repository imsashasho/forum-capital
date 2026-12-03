class ModernChatUI {

    constructor() {
        this.root = document.getElementById('ai-chat');
        this.messages = document.getElementById('ai-chat-messages');
        this.input = document.getElementById('ai-chat-text');

        document
            .getElementById('ai-chat-toggle')
            .onclick = () => this.toggle();

        document
            .getElementById('ai-chat-close')
            .onclick = () => this.close();

        document
            .getElementById('ai-chat-restart')
            .onclick = () => this.onRestart?.();

        document
            .getElementById('ai-chat-send')
            .onclick = () => this.send();

        this.input.addEventListener('input', () =>
            this.autoResize()
        );

        this.input.addEventListener('keydown', e => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.send();
            }
        });

        this.messages.addEventListener('click', e => {
            const starterButton = e.target.closest('.js-ai-chat-starter');
            if (!starterButton || this.input.disabled) return;

            const question = (starterButton.getAttribute('data-question') || '').trim();
            if (!question) return;

            this.sendPreset(question);
        });

        this.root.addEventListener('click', e => {
            if (e.target.closest('[data-close-tooltip]')) {
                this.clearTooltip();
            }
        });

        this.onSend = null;
        this.onRestart = null;
        this._tooltipEl = null;

        // Voice input state
        this._recognition = null;
        this._micSendDelay = 1500;
        this._micSendTimer = null;
        this._micBaseText = '';
        this._micBtn = document.getElementById('ai-chat-mic');

        this._initVoiceInput();
    }

    _initVoiceInput() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

        if (!SpeechRecognition || !this._micBtn) {
            if (this._micBtn) this._micBtn.style.display = 'none';
            return;
        }

        this._recognition = new SpeechRecognition();
        this._recognition.lang = (window.aiAgentConfig && window.aiAgentConfig.voiceLang) || 'uk-UA';
        this._recognition.continuous = false;
        this._recognition.interimResults = true;

        this._recognition.onstart = () => {
            this._micBtn.classList.add('recording');
        };

        this._recognition.onresult = (e) => {
            let transcript = '';
            for (let i = e.resultIndex; i < e.results.length; i++) {
                transcript += e.results[i][0].transcript;
            }
            this.input.value = [this._micBaseText, transcript].filter(Boolean).join(' ');
            this.autoResize();
        };

        this._recognition.onend = () => {
            this._micBtn.classList.remove('recording');
            if (this.input.value.trim()) {
                this._micSendTimer = setTimeout(() => this.send(), this._micSendDelay);
            } else {
                this.input.focus();
            }
        };

        this._recognition.onerror = (e) => {
            this._micBtn.classList.remove('recording');
            if (e.error === 'not-allowed') {
                this.setTooltip(aiChatT('mic.denied', 'No access to microphone. Allow access in your browser settings.'));
            }
        };

        this._micBtn.addEventListener('click', () => {
            if (this._micBtn.classList.contains('recording')) {
                clearTimeout(this._micSendTimer);
                this._recognition.stop();
            } else {
                clearTimeout(this._micSendTimer);
                this._micBaseText = this.input.value.trim();
                this._recognition.start();
            }
        });
    }

    toggle() {
        const wasOpen = this.isOpen;
        this.root.classList.toggle('open');
        // Зупиняємо голосове розпізнавання при закритті чату
        if (wasOpen && window._wakeWordStop) window._wakeWordStop();
    }

    close() {
        this.root.classList.remove('open');
        // Зупиняємо голосове розпізнавання при закритті чату
        if (window._wakeWordStop) window._wakeWordStop();
    }

    get isOpen() {
        return this.root.classList.contains('open');
    }

    addMessage(text, role='bot') {
        const el = document.createElement('div');
        el.className = `msg ${role}`;
        el.innerHTML = text;

        this.messages.appendChild(el);
        this.scrollBottom();

        return el; // ← важливо
    }

    addMessageWithOptions(text, role='bot', options={}) {
        const el = document.createElement('div');
        const extraClass = options.className ? ` ${options.className}` : '';
        el.className = `msg ${role}${extraClass}`;

        if (options.allowHtml === false) {
            el.textContent = text;
        } else {
            el.innerHTML = text;
        }

        this.messages.appendChild(el);
        this.scrollBottom();

        return el;
    }

    addPendingMessage() {
        return this.addMessageWithOptions(
            '<span class="pending-dots"><span></span><span></span><span></span></span>',
            'bot',
            { className: 'pending' }
        );
    }

    setInputDisabled(disabled) {
        this.input.disabled = disabled;
        const sendButton = document.getElementById('ai-chat-send');
        if (sendButton) {
            sendButton.disabled = disabled;
        }
        if (this._micBtn) {
            this._micBtn.disabled = disabled;
            if (disabled && this._recognition) {
                this._recognition.stop();
            }
        }
    }

    loadHistory(history=[]) {
        this.messages.innerHTML = '';
        history.forEach(m => {
            const text = chat.isJSON(m.text)
                ? (JSON.parse(m.text).message || '')
                : m.text;

            if (m.role === 'bot') {
                // Same formatting as a live answer, so link/email/phone chips
                // survive a page reload instead of coming back as bare text.
                this.addMessage(formatLlmResponseInPrettyHTML(text), m.role);
            } else {
                this.addMessageWithOptions(text, m.role, { allowHtml: false });
            }
        });
    }

    send() {
        const text = this.input.value.trim();
        if (!text) return;

        this.sendPreset(text);
        this.input.value='';
        this.autoResize();
    }

    sendPreset(text) {
        // User input is never markup — render it as text so a stray "<" in the
        // question can't break (or inject into) the bubble.
        this.addMessageWithOptions(text, 'user', { allowHtml: false });
        this.onSend?.(text);
    }

    addStarterQuestions(questions=[]) {
        if (!questions.length) return;

        const buttonsHtml = questions
            .map(question => $getAiChatButton({
                class: 'js-ai-chat-starter',
                'data-question': question
            }, question))
            .join('');

        this.addMessageWithOptions(buttonsHtml, 'bot', { className: 'starter-questions' });
    }

    autoResize() {
        this.input.style.height='auto';
        this.input.style.height=
            this.input.scrollHeight+'px';
    }

    scrollBottom() {
        this.messages.scrollTop =
            this.messages.scrollHeight;
    }

    isJSON(str) {
        try {
            JSON.parse(str);
            return true;
        } catch (e) {
            return false;
        }
    }

    setTooltip(text) {
        if (!this._tooltipEl) {
            const el = document.createElement('div');
            el.className = 'ai-chat-tooltip';

            const icon = document.createElement('span');
            icon.className = 'ai-chat-tooltip__icon';
            icon.innerHTML = $tooltipIcon();

            const content = document.createElement('span');
            content.className = 'ai-chat-tooltip__text';

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'ai-chat-tooltip__close';
            closeBtn.setAttribute('aria-label', aiChatT('tooltip.dismiss', 'Dismiss tip'));
            closeBtn.setAttribute('data-close-tooltip', '');
            closeBtn.textContent = '✕';

            el.appendChild(icon);
            el.appendChild(content);
            el.appendChild(closeBtn);

            this._tooltipEl = el;
            this.messages.appendChild(el);
        } else {
            this.messages.appendChild(this._tooltipEl);
        }
        this._tooltipEl.querySelector('.ai-chat-tooltip__text').innerHTML = text;
        this.scrollBottom();
    }

    clearTooltip() {
        if (this._tooltipEl) {
            this._tooltipEl.remove();
            this._tooltipEl = null;
        }
    }
}

