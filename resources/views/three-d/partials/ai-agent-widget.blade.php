<div id="ai-chat">
    <button id="ai-chat-toggle" type="button" aria-label="{{ __('three_d.ai_chat.open') }}">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
            <path d="M10.0007 0.832577C15.0637 0.832577 19.168 4.93692 19.168 9.99988C19.168 11.8888 18.5952 13.6433 17.616 15.102L18.3346 18.3338L15.198 17.5492C13.7207 18.5682 11.9311 19.1672 10.0007 19.1672C4.93773 19.1672 0.833391 15.0628 0.833391 9.99988C0.833391 4.93692 4.93773 0.832577 10.0007 0.832577Z" fill="url(#paint0_linear_853_9010)"></path>
            <defs>
                <linearGradient id="paint0_linear_853_9010" x1="3.33356" y1="2.49936" x2="20.0014" y2="20.0006" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#fdfdfd"></stop>
                    <stop offset="1" stop-color="#2365f3"></stop>
                </linearGradient>
            </defs>
        </svg>
    </button>

    <div id="ai-chat-window">
        <div class="ai-chat-header">
            <div class="ai-chat-title">
                <div class="avatar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0b0b0d" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a7 7 0 0 1 7 7c0 5-7 11-7 11S5 14 5 9a7 7 0 0 1 7-7z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
                    <span class="sp-online-dot"></span>
                </div>
                <div class="ai-chat-title-text">
                    <strong>Spinhouse AI</strong>
                    <small>{{ __('three_d.ai_chat.subtitle') }}</small>
                </div>
            </div>

            <div class="ai-chat-header-actions">
                <button id="ai-chat-restart" type="button" title="{{ __('three_d.ai_chat.restart') }}" aria-label="{{ __('three_d.ai_chat.restart') }}"></button>
                <button id="ai-chat-close" type="button" aria-label="{{ __('three_d.ai_chat.close') }}"></button>
            </div>
        </div>

        <div id="ai-chat-messages"></div>

        <div class="ai-chat-input">
            <textarea id="ai-chat-text" placeholder="{{ __('three_d.ai_chat.input_placeholder') }}" rows="1"></textarea>

            <button id="ai-chat-mic" type="button" title="{{ __('three_d.ai_chat.voice_input') }}" aria-label="{{ __('three_d.ai_chat.voice_input') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="9" y="2" width="6" height="11" rx="3" stroke="#0b0b0d" stroke-width="2"/>
                    <path d="M5 10v2a7 7 0 0 0 14 0v-2" stroke="#0b0b0d" stroke-width="2" stroke-linecap="round"/>
                    <line x1="12" y1="19" x2="12" y2="22" stroke="#0b0b0d" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8" y1="22" x2="16" y2="22" stroke="#0b0b0d" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>

            <button id="ai-chat-send" type="button" aria-label="{{ __('three_d.ai_chat.send') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0b0b0d" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
            </button>
        </div>
    </div>
</div>