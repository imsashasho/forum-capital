const chat = new ModernChatUI();
window.aiChat = chat; // for debug and access in other scripts
const AI_AGENT_API_BASE = '/api/v1/ai-agent';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

// wake-word.js підключено окремо через wp_enqueue_script у frontend.php

// The answer is already fully downloaded by the time it starts typing, so the
// animation must not turn into a second wait on top of the LLM round-trip.
// Hence a total budget for the whole message (long answers type in bigger
// chunks instead of length × per-char delay) rather than a fixed per-character
// speed.
const TYPING_BUDGET_MS = 1500;
const TYPING_TICK_MS = 16;

// Anything a click should still reach on its own while the text is typing —
// the skip-on-click handler must not swallow these.
const TYPING_SKIP_IGNORE = 'button, a, [onclick], input, textarea, select, label, .ai-chat-masterplan-icon, [data-click-to-paste-textbox]';

function prefersReducedMotion() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches === true;
}

// How many result cards fit in a chat bubble before it turns into a wall — the
// rest stay behind the "all N apartments" button.
const AI_CHAT_CARD_LIMIT = 3;

// Card action labels reuse the viewer's own existing keys rather than new
// aiChat.* ones — the flat page already says "View"/"Compare" for these exact
// actions, and two keys for one word would drift apart.
function aiChatCardLabels() {
    const bridge = window.S3DAiBridge;
    if (!bridge || typeof bridge.t !== 'function') return {};
    return {
        view: bridge.t('Flat.buttons.view', 'View'),
        compare: bridge.t('Flat.buttons.compare', 'Compare'),
    };
}

/**
 * Follow-up chips offered after an answer.
 *
 * Keyed by intent, because "what can I ask next" depends entirely on where the
 * conversation just landed. Every chip is a question the bot can actually act
 * on — deliberately nothing about monthly payments (no calculator intent yet,
 * backlog C6) or availability (this project's filter has no such field,
 * backlog B6): suggesting a question we know will be declined is worse than
 * suggesting nothing.
 *
 * `contact_request` gets none on purpose — the visitor is already at the
 * finish line, and chips there would just be noise next to the form.
 */
const AI_CHAT_FOLLOWUPS = {
    search_apartment: [
        ['followups.cheaper', 'Show cheaper options'],
        ['followups.higherFloor', 'Higher floor'],
        ['followups.resetFilters', 'Reset the filters'],
    ],
    select_apartment: [
        ['followups.showOnMasterplan', 'Show it on the masterplan'],
        ['followups.whatsNearby', "What's nearby?"],
    ],
    selected_apartment_amenities: [
        ['followups.whatsNearby', "What's nearby?"],
        ['followups.contactManager', 'Contact the manager'],
    ],
    show_infrastructure: [
        ['followups.aboutComplex', 'Tell me about this complex'],
        ['followups.contactManager', 'Contact the manager'],
    ],
    interactive_flyby_masterplan: [
        ['followups.anotherAngle', 'Show another angle'],
        ['followups.aboutComplex', 'Tell me about this complex'],
    ],
    interactive_virtual_tour: [
        ['followups.nextRoom', 'Next room'],
        ['followups.closeTour', 'Close the tour'],
    ],
    open_page: [
        ['followups.aboutComplex', 'Tell me about this complex'],
    ],
    unknown: [
        ['followups.aboutComplex', 'Tell me about this complex'],
        ['followups.contactManager', 'Contact the manager'],
    ],
};

function $aiChatFollowups(intent, entities = {}) {
    let chips = AI_CHAT_FOLLOWUPS[intent];

    // An unanswered question is the one moment a manager is worth offering
    // regardless of topic — the model already decided so by setting need_contact.
    if (intent === 'ask_question') {
        chips = entities.need_contact
            ? [['followups.contactManager', 'Contact the manager'], ['followups.sendDocuments', 'Send me the documents']]
            : [['followups.aboutComplex', 'Tell me about this complex'], ['followups.whatsNearby', "What's nearby?"]];
    }

    // "Close the tour" is only honest while a tour is open and closable — the
    // flat page's inline tour cannot be closed at all.
    if (intent === 'interactive_virtual_tour') {
        const tour = window.S3DAiBridge?.getTourState?.();
        if (!tour?.canClose) {
            chips = chips.filter(([key]) => key !== 'followups.closeTour');
        }
    }

    if (!Array.isArray(chips) || chips.length === 0) return '';

    const buttons = chips
        .map(([key, fallback]) => {
            const label = aiChatT(key, fallback);
            return $getAiChatButton({
                class: 'js-ai-chat-starter ai-chat-followup',
                'data-question': escapeAiChatHtml(label),
            }, escapeAiChatHtml(label));
        })
        .join('');

    return `<div class="ai-chat-followups">${buttons}</div>`;
}

function renderTypingMessage(el, htmlText, extraHtml, onComplete) {
    const combinedHtml = [htmlText, extraHtml].filter(Boolean).join('<br/>');

    const renderFinalMarkup = () => {
        el.innerHTML = combinedHtml;
        chat.scrollBottom();
        onComplete?.();
    };

    if (!htmlText || prefersReducedMotion()) {
        renderFinalMarkup();
        return;
    }

    // htmlText is always HTML (formatLlmResponseInPrettyHTML escapes the answer
    // and injects chips/bold), so type out its text content and swap in the real
    // markup at the end — typing the source would leak tags and entities.
    const temp = document.createElement('div');
    temp.innerHTML = htmlText;
    const plainText = temp.textContent || '';

    if (!plainText) {
        renderFinalMarkup();
        return;
    }

    const textSpan = document.createElement('span');
    const caret = document.createElement('span');
    caret.className = 'typing-caret';

    el.innerHTML = '';
    el.appendChild(textSpan);
    el.appendChild(caret);

    // Action buttons go in immediately, already in their final position: the
    // intent handler has ALREADY driven the viewer by this point (goToFlyby,
    // applyFilter…), so withholding "Show on masterplan" until the text
    // finished typing only hid a control for something that had happened
    // seconds ago. Appended as loose nodes rather than inside a wrapper so the
    // structure matches combinedHtml — the final swap below is then invisible.
    if (extraHtml) {
        const holder = document.createElement('div');
        holder.innerHTML = `<br/>${extraHtml}`;
        while (holder.firstChild) {
            el.appendChild(holder.firstChild);
        }
    }

    let typingTimer = 0;
    let finished = false;

    const finish = () => {
        if (finished) return;
        finished = true;
        window.clearTimeout(typingTimer);
        el.removeEventListener('click', skipTyping);

        // Rebuilding the whole bubble is fine for buttons and chips, which hold
        // no state. A lead form (backlog C1) does: `el.innerHTML = ...` a second
        // into the animation would throw away whatever the visitor had already
        // typed, and their focus with it. When one is mounted, finish by
        // swapping the typed plain text for the real markup in place and
        // dropping the caret — the extra nodes went in already, untouched, so
        // the resulting structure is the same one `combinedHtml` describes.
        if (el.querySelector('.js-ai-chat-lead')) {
            const holder = document.createElement('div');
            holder.innerHTML = htmlText;
            textSpan.replaceWith(...holder.childNodes);
            caret.remove();
            chat.scrollBottom();
            onComplete?.();
            return;
        }

        renderFinalMarkup();
    };

    // Clicking the bubble jumps to the finished message — for anyone who reads
    // faster than it types.
    function skipTyping(event) {
        if (event.target?.closest?.(TYPING_SKIP_IGNORE)) return;
        finish();
    }

    el.addEventListener('click', skipTyping);

    const maxTicks = Math.max(1, Math.round(TYPING_BUDGET_MS / TYPING_TICK_MS));
    const charsPerTick = Math.max(1, Math.ceil(plainText.length / maxTicks));

    let index = 0;
    const tick = () => {
        index = Math.min(index + charsPerTick, plainText.length);
        textSpan.textContent = plainText.slice(0, index);
        chat.scrollBottom();

        if (index >= plainText.length) {
            finish();
            return;
        }

        typingTimer = window.setTimeout(tick, TYPING_TICK_MS);
    };

    tick();
}

function showWelcomeState() {
    chat.loadHistory([{ role: 'bot', text: aiChatT('welcome', 'Hello, how can I help you?') }]);
    chat.addStarterQuestions([
        aiChatT('starters.budget', 'Find by budget'),
        aiChatT('starters.twoBedroom', '2-bedroom apartments'),
        aiChatT('starters.aboutComplex', 'Tell me about this complex'),
        aiChatT('starters.contactManager', 'Contact manager'),
    ]);
}

async function loadHistory() {
    try {
        const res = await fetch(`${AI_AGENT_API_BASE}/history`, {
            headers: {
                'X-CSRF-TOKEN': getCsrfToken()
            }
        });
        const data = await res.json();
        const history = (data.history || []).filter(m => m.role !== 'context');
        if (history.length > 0) {
            chat.loadHistory(history.map(m => ({
                role: m.role === 'assistant' ? 'bot' : m.role,
                text: m.text
            })));
            // aiAgentHandleResponseAction for last bot message to render buttons if needed
            const lastBotMessage = history.reverse().find(m => m.role === 'assistant');
            if (lastBotMessage) {
                try {
                    const parsed = JSON.parse(lastBotMessage.text);
                    const buttonHtml = aiAgentHandleResponseAction({
                        intent_data: parsed,
                        message: parsed.message
                    }, chat, { returnHTML: true });
                    chat.messages.querySelector('.msg.bot:last-child').innerHTML = buttonHtml;
                } catch (err) {
                    console.warn('AI sales agent: could not parse last bot message intent.', err);
                }
            }
        } else {
            showWelcomeState();
        }
    } catch (e) {
        console.error('AI sales agent: Error loading history:', e);
        showWelcomeState();
    }
}
window.addEventListener('s3dSpinhouseLoaded', () => {
    loadHistory();
});

async function resetChatSession() {
    const res = await fetch(`${AI_AGENT_API_BASE}/reset`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': getCsrfToken()
        }
    });
    return await res.json();
}

chat.onRestart = async () => {
    chat.clearTooltip();
    chat.setInputDisabled(true);
    try {
        await resetChatSession();
    } catch (e) {
        console.error('AI sales agent: Error resetting conversation:', e);
    }
    showWelcomeState();
    chat.setInputDisabled(false);
};

window.addEventListener('updateFsm', (evt) => {
    const type = evt.detail.type;
    if (!chat.isOpen) return;
    const id = evt.detail.id || '';
    const flatData = window.S3DAiBridge.getFlat(id);

    switch (type) {
        case 'flat':
            aiChat.setTooltip(`
                ${aiChatT('tooltip.enteredFlat', 'You entered apartment {number}', { number: flatData ? flatData.number : '' })}<br/>
                ${$getAiChatButton({ class: 'js-ai-chat-starter', 'data-question': aiChatT('questions.flatOverview', 'Overview of apartment {number}', { number: flatData ? flatData.number : '' }), 'data-id': id, 'data-close-tooltip': '' }, aiChatT('tooltip.explore', 'Explore'))}
            `, 'bot');
            break;
        case 'plannings':
                aiChat.setTooltip(`
                    ${aiChatT('tooltip.viewingList', 'You are viewing the list of apartments')}<br/>
                    ${$getAiChatButton({ class: 'js-ai-chat-starter', 'data-question': aiChatT('questions.complexOverview', 'Overview of apartments in this complex'), 'data-close-tooltip': '' }, aiChatT('tooltip.explore', 'Explore'))}
                `, 'bot');
            break;
        default:
            chat.clearTooltip();
            break;
    }
    
})

async function sendMessage(message, locationContext) {
  const res = await fetch(`${AI_AGENT_API_BASE}/chat`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      // Without this Laravel renders its HTML error page for a throttled or
      // failed request, and the parse below would throw instead of letting the
      // caller tell the visitor what actually happened.
      'Accept': 'application/json',
      'X-CSRF-TOKEN': getCsrfToken()
    },
    body: JSON.stringify({ message, locationContext })
  });

  // The status is what makes the failure legible (429 vs 503 vs 403); the body
  // may legitimately be unparseable on an error, and that must not throw.
  let data = {};
  try {
    data = await res.json();
  } catch (err) {
    data = {};
  }

  return { ...data, httpStatus: res.status };
}

/**
 * Turns a failed reply into something worth reading.
 *
 * All of these used to collapse into one "Sorry, an error occurred": throttled,
 * assistant switched off, API key missing, upstream timeout, model returning
 * junk. For the visitor the difference is "wait a moment" versus "this is not
 * coming back, here is a phone number", so the two are told apart here.
 */
function aiChatErrorText(res = {}) {
    const status = res.httpStatus;

    if (status === 429) {
        return aiChatT('errors.rateLimited', res.message
            || 'You are sending messages a little too fast — give me a minute and try again.');
    }

    // 403 = the assistant is switched off in admin, 503 = no API key / module
    // not installed. Both mean "not coming back on its own during this visit".
    if (status === 403 || status === 503) {
        const manager = window.S3DAiBridge?.getManagerContact?.() || {};
        const contact = manager.tel || manager.email;
        return contact
            ? aiChatT('errors.unavailableWithContact',
                'The assistant is unavailable right now. You can reach our manager at {contact}.',
                { contact })
            : aiChatT('errors.unavailable',
                'Sorry, I am temporarily unavailable. Please try again later.');
    }

    // The backend already retried a malformed answer once (see
    // ThreeDAiAgentService::callLlm) — reaching here means both samples broke
    // the contract, so ask the visitor to rephrase rather than just retry.
    if (res.error === 'Model returned invalid format' || res.error === 'Invalid response structure') {
        return aiChatT('errors.badAnswer',
            'I got confused answering that. Could you rephrase it?');
    }

    return res.message || aiChatT('errors.generic', 'Sorry, an error occurred. Please try again.');
}

chat.onSend = async message => {

    const pendingEl = chat.addPendingMessage();
    chat.setInputDisabled(true);

    // Capture comprehensive location context
    const locationContext = captureLocationContext();

    // Reuses the same pending bubble instead of adding a separate message,
    // so there's no flash of two bot bubbles before the pending one is removed.
    const showError = (text) => {
        pendingEl.classList.remove('pending');
        pendingEl.textContent = text;

        const retryBtn = document.createElement('button');
        retryBtn.type = 'button';
        retryBtn.className = 'ai-chat-input-button';
        retryBtn.innerHTML = `<span>${escapeAiChatHtml(aiChatT('errors.retry', 'Try again'))}</span>`;
        // Real event listener (not a data-attribute) so the raw user message
        // never has to be serialized into HTML and can't break out of an attribute.
        retryBtn.addEventListener('click', () => chat.sendPreset(message));

        pendingEl.appendChild(document.createElement('br'));
        pendingEl.appendChild(retryBtn);
    };

    sendMessage(message, locationContext)
        .then(res => {
            // Also catches a non-2xx that carried no `error` field at all —
            // previously that fell through and rendered an empty bubble.
            if (res.error || res.httpStatus >= 400) {
                showError(aiChatErrorText(res));
                return;
            }
            const pageType = locationContext.pageType || '';
            const reason = res.intent_data?.entities?.reason || '';
            aiAgentHandleResponseAction(res, chat, {
                pendingEl,
                onTypingComplete: () => addFeedbackButtons(pendingEl, message, res.message || '', res.intent_data?.intent || '', pageType, reason),
            });
        })
        .catch((err) => {
            // fetch() only rejects on a transport failure — the request never
            // reached the server, which is a different thing to tell the
            // visitor than a server that answered with an error.
            showError(aiChatT('errors.network',
                'Connection lost. Check your internet and try again.'));
            console.error('Error sending message:', err);
        })
        .finally(() => {
            chat.setInputDisabled(false);
        });
};


// "Show on masterplan" on a result card. Delegated rather than an onclick per
// card: an answer can carry several cards, and the pins' window-function
// pattern would leak one global per apartment shown.
document.body.addEventListener('click', e => {
    const target = e.target.closest('.js-ai-card-masterplan');
    if (!target) return;
    const id = target.getAttribute('data-id');
    if (id) window.S3DAiBridge.showFlatOnMasterplan(id);
});

/**
 * The in-bubble lead form (backlog C1).
 *
 * Posts straight to the same `/api/v1/send-lead` the viewer's modal uses —
 * `Leads` is not part of s3d, so this deliberately does not go through the
 * bridge. Everything sent is a field `LeadSubmissionController` actually keeps:
 * `name`/`phone` are validated, `reason` and `url` ride the FORWARDED_FIELDS
 * whitelist, and `source` is what tells the manager this came from the
 * assistant rather than from a page form.
 *
 * `url` is the shareable link rather than `location.pathname` — it reproduces
 * the filter and the saved flats too, so the manager opens exactly what the
 * buyer was looking at when they asked to be called.
 */
document.body.addEventListener('submit', async (e) => {
    const form = e.target.closest('.js-ai-chat-lead');
    if (!form) return;
    e.preventDefault();

    const status = form.querySelector('.ai-chat-lead__status');
    const submit = form.querySelector('.ai-chat-lead__submit');
    const nameInput = form.querySelector('[name="name"]');
    const phoneInput = form.querySelector('[name="phone"]');
    const name = (nameInput?.value || '').trim();
    const phone = (phoneInput?.value || '').trim();

    const fail = (message, field) => {
        status.textContent = message;
        status.classList.add('is-error');
        field?.focus();
    };

    status.classList.remove('is-error');

    if (name.length < 2) {
        fail(aiChatT('leadForm.nameRequired', 'Please tell me your name'), nameInput);
        return;
    }
    // Digits only, so "+38 (050) 123-45-67" and "0501234567" both pass while a
    // stray word does not. The server has the last word on the format.
    if ((phone.match(/\d/g) || []).length < 6) {
        fail(aiChatT('leadForm.phoneRequired', 'Please enter a phone number we can reach you on'), phoneInput);
        return;
    }

    const idleLabel = submit.querySelector('span').textContent;
    submit.disabled = true;
    submit.querySelector('span').textContent = aiChatT('leadForm.sending', 'Sending…');
    status.textContent = '';

    const body = new URLSearchParams({
        form: 'ai-chat',
        source: 'ai-chat',
        // Same value the viewer's own form appends, so chat leads do not look
        // like a different kind of record downstream.
        action: 'app',
        name,
        phone,
        url: window.S3DAiBridge?.getShareableUrl?.() || window.location.href,
    });
    const reason = form.dataset.reason;
    if (reason) body.set('reason', reason);

    try {
        const res = await fetch('/api/v1/send-lead', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body,
        });

        let data = null;
        try {
            data = await res.json();
        } catch (err) {
            // A non-JSON body (an HTML error page, a proxy notice) is a failure
            // whatever the status line says.
        }

        // The endpoint answers 200 with `error: 1` when delivery to the CRM
        // failed, so the status code alone is not the answer.
        if (!res.ok || !data || data.error !== 0) {
            fail(res.status === 429
                ? aiChatT('leadForm.rateLimited', 'Too many attempts. Please try again in a minute.')
                : aiChatT('leadForm.error', 'Could not send that. Please try again.'));
            submit.disabled = false;
            submit.querySelector('span').textContent = idleLabel;
            return;
        }

        // Replaced rather than merely disabled: leaving a filled-in form on
        // screen invites a second identical lead.
        const done = document.createElement('div');
        done.className = 'ai-chat-lead-done';
        done.textContent = aiChatT('leadForm.success', 'Thank you! Our manager will get in touch shortly.');
        form.replaceWith(done);
        chat.scrollBottom();
    } catch (err) {
        console.error('AI sales agent: lead submit failed.', err);
        fail(aiChatT('leadForm.network', 'Connection lost. Check your internet and try again.'));
        submit.disabled = false;
        submit.querySelector('span').textContent = idleLabel;
    }
});

/**
 * "Send myself the link" — backlog C5.
 *
 * The URL is read here, at click time, rather than being baked into the button
 * when the answer was rendered: the viewer keeps its state current in the
 * address bar, so reading late always yields a link that works, while a frozen
 * one would quietly point at a filter the visitor has since changed.
 *
 * Web Share is tried first because on a phone this feature *is* the native
 * share sheet — "send it to my husband" means Telegram/WhatsApp/Messages, not
 * a clipboard the visitor then has to paste somewhere. Desktop browsers
 * largely do not implement it and fall through to copying.
 */
document.body.addEventListener('click', async e => {
    const target = e.target.closest('.js-ai-chat-share');
    if (!target) return;

    const url = window.S3DAiBridge?.getShareableUrl?.() || window.location.href;
    const label = target.querySelector('span') || target;
    // Expando rather than dataset: the idle label carries the inline share
    // icon, and stuffing SVG markup into a data-attribute (and a timer id
    // into a string) is a round-trip this does not need.
    if (target._aiShareIdleHtml === undefined) target._aiShareIdleHtml = label.innerHTML;

    const flash = (text) => {
        label.textContent = text;
        clearTimeout(target._aiShareFlashTimer);
        target._aiShareFlashTimer = setTimeout(() => {
            label.innerHTML = target._aiShareIdleHtml;
        }, 2500);
    };

    if (typeof navigator.share === 'function') {
        try {
            await navigator.share({ url });
            return;
        } catch (err) {
            // AbortError means the visitor opened the sheet and dismissed it —
            // they made a choice, so silently copying instead would be wrong.
            // Any other error means sharing is not really available here.
            if (err && err.name === 'AbortError') return;
        }
    }

    flash(await copyAiChatText(url)
        ? aiChatT('status.linkCopied', 'Link copied')
        : aiChatT('status.linkCopyFailed', 'Could not copy the link'));
});

document.body.addEventListener('click', e => {
    const target = e.target.closest('[data-click-to-paste-textbox]');
    if (!target) return;
    const text = target.textContent || '';
    const input = chat.input;
    if (!input) return;
    input.value = `${input.value} ${text}`;
});

/**
 * Keeps the chat reachable while a virtual tour is on screen.
 *
 * Two separate things hide it: a tour opened from the menu renders in
 * `.vr-popup` (z-index 1000) over `#ai-chat` (999), and the tour's own
 * fullscreen button puts its container into native fullscreen, where nothing
 * outside that element is painted at all. The raise is scoped to "a tour popup
 * is open" rather than made permanent — the chat must not start covering
 * unrelated modals — and for fullscreen the widget is moved inside the
 * fullscreen element for as long as it lasts.
 */
(function keepChatUsableOverTours() {
    const getChatRoot = () => document.getElementById('ai-chat');

    window.addEventListener('tour-opened', () => {
        getChatRoot()?.classList.add('ai-chat--over-tour');
    });

    window.addEventListener('tour-closed', () => {
        getChatRoot()?.classList.remove('ai-chat--over-tour');
    });

    // `#ai-chat` lives inside the page's content wrapper, not directly under
    // <body>, so put it back exactly where it was rather than appending it to
    // the body and quietly changing the page structure.
    let homeParent = null;
    let homeNextSibling = null;

    document.addEventListener('fullscreenchange', () => {
        const chatRoot = getChatRoot();
        if (!chatRoot) return;

        const fullscreenEl = document.fullscreenElement;
        if (fullscreenEl && !fullscreenEl.contains(chatRoot)) {
            homeParent = chatRoot.parentNode;
            homeNextSibling = chatRoot.nextSibling;
            fullscreenEl.appendChild(chatRoot);
        } else if (!fullscreenEl && homeParent) {
            homeParent.insertBefore(chatRoot, homeNextSibling);
            homeParent = null;
            homeNextSibling = null;
        }
    });
})();

/**
 * Capture comprehensive location context about current page
 * @returns {object} Location context object
 */
function captureLocationContext() {
    const context = {
        pathname: window.location.pathname,
        search: window.location.search,
        timestamp: new Date().toISOString()
    };

    // The whole snapshot goes through, not just the page type: the filter the
    // visitor set by hand, the building/floor they are standing in, the flyby on
    // screen and how many flats currently match. Without it the model answers
    // "show me cheaper ones" against its own memory of filters it set itself,
    // which says nothing about what the visitor did through the panel.
    const pageContext = window.S3DAiBridge ? window.S3DAiBridge.getCurrentPageContext() : null;
    if (pageContext) {
        Object.assign(context, pageContext);
    }

    if (pageContext && pageContext.pageType === 'flat') {
        const contextFlatInfo = window.S3DAiBridge.getFlat(pageContext.flatId);
        const ignoredKeys = ['discount', 'project_image_detailed', 'project_image', 'subtitle','option','flatSvgLink', 'flybyImageHref', 'img_big', 'img_small', 'sorts', 'img'];
        if (contextFlatInfo) {
            context.flat = Object.entries(contextFlatInfo).reduce((acc, [key, value]) => {
                if (ignoredKeys.includes(key)) {
                    return acc;
                }
                if (typeof value === 'string' || typeof value === 'number') {
                    acc[key] = value;
                }
                return acc;
            }, {});
        }
    }
    
    // Sent so interactive_flyby_masterplan can target a specific flyby/genplan
    // by its title (entities.flyby_title) instead of the model having to
    // reconstruct flyby/side ids itself — see the handler below.
    if (window.S3DAiBridge && typeof window.S3DAiBridge.getFlybysList === 'function') {
        context.flybysList = window.S3DAiBridge.getFlybysList();
    }

    // Virtual tours. Scene titles live only in the tour JSON the frontend
    // fetches at open time — the backend context never sees them — so this is
    // the only place the model can learn what rooms a tour actually has.
    // Urls are deliberately left out: the model names a tour by title and the
    // bridge resolves it, exactly like flybysList/flyby_title above.
    if (window.S3DAiBridge && typeof window.S3DAiBridge.getToursList === 'function') {
        const toursList = window.S3DAiBridge.getToursList();
        if (toursList.length) {
            context.toursList = toursList.map(({ source, title }) => ({ source, title }));
        }

        const tourState = window.S3DAiBridge.getTourState();
        if (tourState) {
            context.tour = {
                source: tourState.source,
                title: tourState.title,
                canClose: tourState.canClose,
                currentScene: tourState.currentScene,
                scenes: tourState.scenes,
            };
        }
    }

    // Fallback: extract page type from URL parameters
    if (!context.pageType) {
        const urlParams = new URLSearchParams(window.location.search);
        const typeParam = urlParams.get('type');
        if (typeParam) {
            context.pageType = typeParam;
        }
    }
    
    return context;
}

function aiAgentHandleResponseAction(res, chat, options = {}) {

    const returnHTML = options.returnHTML || false;
    const url = res.page || '';
    const type = res.action;
    const id = res.id;
    let extraHtml = '';
    const lang = document.documentElement.lang || 'en';

    const intent = res?.intent_data?.intent || 'unknown';
    const entities = res?.intent_data?.entities || {};

    const intentHandlers = {
        ask_question({ entities, lang }) {
            const topicHandlers = {
                infrastructure: () => {
                    const pins = window.S3DAiBridge.getPinsInfo();
                    const pinsOnFlyby = window.S3DAiBridge.getInfrastructurePoints();
                    return Object.entries(pins).map(([key, pin]) => {
                        const title = pin.title[lang] || pin.title['en'] || key;
                        const link = pin.iframe ? pin.iframe : pin.img;
                        const isOnFlyby = pinsOnFlyby.find(p => p.pinId === key);
                        let output = [];
                        if (pin.type === 'text') return '';
                        output.push($getAiChatButton({ 'data-href': link, class: 'js-s3d-flat__3d-tour' }, aiChatT('buttons.exploreNamed', 'Explore {title}', { title })));

                        if (isOnFlyby) {
                            const functionName = `click_tour_${key}`;
                            window[functionName] = () => {
                                window.S3DAiBridge.goToFlyby({ flyby: isOnFlyby.flyby, side: isOnFlyby.side, markedFlat: 0, controlPoint: isOnFlyby.controlPoint });
                            }
                            const onclick = `window['${functionName}']()`;
                            output.push($masterplanIcon({ onclick }));
                        }
                        return output.join('');
                    }).join('<br/>');
                },
                location: () => $getAiChatButton({ 'data-href': window.S3DAiBridge.getProjectMapLocation(), class: 'js-s3d-flat__3d-tour' }, aiChatT('buttons.viewLocationOnMap', 'View location on map')),
                documents: () => window.S3DAiBridge.getMenuBrochureLink()
                    ? $getAiChatButton({ 'data-href': window.S3DAiBridge.getMenuBrochureLink(), class: 'js-s3d-flat__3d-tour' }, aiChatT('buttons.viewBrochure', 'View brochure'))
                    : '',
                construction_timings: () => '',
            };
            topicHandlers.amenities = topicHandlers.infrastructure;
            let html = (topicHandlers[entities.topic] || (() => ''))();
            if (entities.need_contact) {
                html += $getAiChatButton({ 'data-open-form': '' }, aiChatT('buttons.contactUs', 'Contact us'));
            }
            return html;
        },

        interactive_flyby_masterplan({ entities, lang }) {
            const action = entities.action || 'show';
            const flybyList = window.S3DAiBridge.getFlybysList();
            // rotate_next/rotate_prev/spin only make sense while actually looking at
            // a flyby/genplan view — checked live here (not the locationContext
            // snapshot from when the message was sent), since the user could have
            // navigated away while the request was in flight.
            const onFlybyView = ['flyby', 'genplan'].includes(window.S3DAiBridge.getCurrentPageContext().pageType);

            // Discrete step to the next/prev controlPoint of whatever flyby is on
            // screen — see ai-chat-upgrade-plan/05-flyby-interactivity-spec.md §5.2.
            // Off that view there is nothing to rotate — fall through to the
            // default "show" behavior below instead of silently doing nothing.
            if ((action === 'rotate_next' || action === 'rotate_prev') && onFlybyView) {
                window.S3DAiBridge.rotateFlyby(action === 'rotate_prev' ? 'prev' : 'next');
                return '';
            }

            // Auto-plays through every controlPoint of the current flyby once.
            if (action === 'spin' && onFlybyView) {
                window.S3DAiBridge.spinFlyby();
                return '';
            }

            // Switches outside/inside for the current flyby, if that side exists.
            if (action === 'switch_side' && entities.side) {
                window.S3DAiBridge.switchFlybySide(entities.side);
                return '';
            }

            // Jumps to a named amenity/landmark's spot on the flyby, if it's one of
            // the configured infrastructure pins and it's actually placed on a flyby.
            if (action === 'go_to_point' && entities.point_ref) {
                const pins = window.S3DAiBridge.getPinsInfo();
                const pinsOnFlyby = window.S3DAiBridge.getInfrastructurePoints();
                const needle = entities.point_ref.toLowerCase();
                const pinEntry = Object.entries(pins).find(([key, pin]) => {
                    const title = (pin.title?.[lang] || pin.title?.en || key || '').toLowerCase();
                    return title.includes(needle) || key.toLowerCase() === needle;
                });
                const isOnFlyby = pinEntry && pinsOnFlyby.find(p => p.pinId === pinEntry[0]);
                if (isOnFlyby) {
                    window.S3DAiBridge.goToFlyby({ flyby: isOnFlyby.flyby, side: isOnFlyby.side, markedFlat: 0, controlPoint: isOnFlyby.controlPoint });
                    return '';
                }
                // No match — fall through to the default "show" behavior below.
            }

            // Model named a specific flyby/genplan from Current Page Context.flybysList
            // by its title alone — resolved here against the live list rather than
            // trusting the model to reconstruct flyby/side ids itself.
            if (entities.flyby_title && Array.isArray(flybyList)) {
                const needle = entities.flyby_title.toString().trim().toLowerCase();
                const target = flybyList.find(f => f.title && f.title.toString().toLowerCase() === needle)
                    || flybyList.find(f => f.title && f.title.toString().toLowerCase().includes(needle));

                if (target) {
                    if (target.type === 'genplan') {
                        window.S3DAiBridge.goToGenplan();
                    } else {
                        window.S3DAiBridge.goToFlyby({ flyby: target.flyby, side: target.side });
                    }
                    return $getAiChatButton({ class: 'js-s3d-nav__btn w-100', 'data-type': target.type === 'genplan' ? 'genplan' : 'flyby', 'data-flyby': target.flyby, 'data-side': target.side }, aiChatT('buttons.exploreNamed', 'Explore {title}', { title: target.title }));
                }
                // No match — fall through to the default "show" behavior below.
            }

            // action === 'show' (default), or an unmatched rotate/spin/flyby_title
            // request falling through — unchanged from before entities.action existed.
            let html = '';
            if (Array.isArray(flybyList) && flybyList.length > 0) {
                html += flybyList.map(({ type, flyby, side, title }) =>
                    $getAiChatButton({ class: `js-s3d-nav__btn w-100`, 'data-type': type == 'genplan' ? 'genplan' : 'flyby', 'data-flyby': flyby, 'data-side': side }, aiChatT('buttons.exploreNamed', 'Explore {title}', { title }))
                ).join('');
                if (flybyList[1]) {
                    window.S3DAiBridge.goToFlyby({ flyby: flybyList[0].flyby, side: flybyList[0].side });
                }
            }
            html += $getAiChatButton({ class: 'js-s3d__button-left', 'data-type': 'prev' }, aiChatT('buttons.moveLeft', 'Move left'));
            html += $getAiChatButton({ class: 'js-s3d__button-right', 'data-type': 'next' }, aiChatT('buttons.moveRight', 'Move right'));
            return html;
        },

        selected_apartment_amenities({ entities, lang }) {
            if (!window.S3DAiBridge.hasCurrentFlat()) return '';
            const flatUiFlags = window.S3DAiBridge.getCurrentFlatUiFlags();
            let html = $getAiChatButton({ onclick: "window.S3DAiBridge.scrollToSection('location')" }, aiChatT('buttons.location', 'Location'));
            html += $getAiChatButton({ onclick: "window.S3DAiBridge.openGallery()" }, aiChatT('buttons.gallery', 'Gallery'));
            if (flatUiFlags.hasBrandsList) {
                html += $getAiChatButton({ onclick: "window.S3DAiBridge.scrollToSection('brands')" }, aiChatT('buttons.brands', 'Brands list'));
            }
            if (flatUiFlags.hasMaterialsList) {
                html += $getAiChatButton({ onclick: "window.S3DAiBridge.scrollToSection('materials')" }, aiChatT('buttons.materials', 'Features & Materials'));
            }
            if (window.S3DAiBridge.hasShowFlatInFlybyButton()) {
                html += $getAiChatButton({ onclick: "window.S3DAiBridge.clickShowFlatInFlyby()" }, aiChatT('buttons.showOnMasterplan', 'Show on masterplan'));
            }
            return html;
        },

        search_apartment({ entities, lang }) {
            let html = '';
            if (typeof entities === 'object') {
                // clear_filters === false means the AI is refining the existing search (merge);
                // anything else (true/undefined, e.g. responses from an older prompt) resets everything first.
                const { clear_filters, ...searchEntities } = entities;
                const isNewSearch = clear_filters !== false;

                const { floorButtonData } = window.S3DAiBridge.applyFilter(searchEntities, { merge: !isNewSearch });
                if (floorButtonData) {
                    html += $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'floor', 'data-build': floorButtonData.build, 'data-section': floorButtonData.section, 'data-floor': floorButtonData.floor }, aiChatT('buttons.exploreFloorPlan', 'Explore floor plan'));
                }

                // Flyby (with matching flats highlighted) is now the primary landing spot for a
                // search — see ai-chat-upgrade-plan/05-flyby-interactivity-spec.md §5.1 — the
                // grid list is offered as a secondary button instead of the other way around.
                window.S3DAiBridge.setHighlightMode('flat');
                const matchedIds = window.S3DAiBridge.getFilteredFlatIds();
                const landing = window.S3DAiBridge.goToFlybyForFlatIds(matchedIds);

                if (landing.totalCount === 0) {
                    window.S3DAiBridge.goToPlanningsList();
                } else if (landing.shownCount < landing.totalCount) {
                    html += `${escapeAiChatHtml(aiChatT('status.showingSome', 'Showing {shown} of {total} matching apartments here.', { shown: landing.shownCount, total: landing.totalCount }))}<br/>`;
                }

                // The chat already knows exactly which flats matched, so show a
                // few of them instead of only offering a button that takes the
                // visitor out of the conversation to go look. The full list stays
                // one tap away below.
                html += $aiChatFlatCards(
                    window.S3DAiBridge.getFlatCards(matchedIds, { limit: AI_CHAT_CARD_LIMIT }),
                    aiChatCardLabels(),
                );

                html += $getAiChatButton(
                    { class: 'js-s3d-nav__btn', 'data-type': 'plannings' },
                    landing.totalCount > AI_CHAT_CARD_LIMIT
                        ? aiChatT('buttons.allApartments', 'All {count} apartments', { count: landing.totalCount })
                        : aiChatT('buttons.exploreApartments', 'Explore apartments'),
                );

                // A narrowed-down search is the one result worth carrying out of
                // the session — the filter rides in the URL, so the link
                // reproduces it. Pointless when nothing matched.
                if (landing.totalCount > 0) html += $aiChatShareButton();
            } else {
                html = $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'plannings' }, aiChatT('buttons.exploreApartmentsList', 'Explore apartments list'));
            }
            return html;
        },

        open_page({ entities, lang }) {
            if (entities.page === 'plannings' || entities.page === 'flats-found') {
                window.S3DAiBridge.goToPlanningsList();
                return $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'plannings' }, aiChatT('buttons.apartmentsList', 'Apartments list'))
                    + $getAiChatButton({ onclick: "window.S3DAiBridge.goToFlyby({flyby: '1', side: 'outside'}); window.S3DAiBridge.highlightFlats(true);" }, aiChatT('buttons.masterplan', 'Masterplan'));
            }
            if (entities.page === 'floor-found') {
                const floor = window.S3DAiBridge.getFloorList()[0];
                return $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'floor', 'data-build': floor.build, 'data-section': floor.section, 'data-floor': floor.floor }, aiChatT('buttons.visitFloor', 'Visit floor'))
                    + $getAiChatButton({ onclick: "window.S3DAiBridge.setHighlightMode('floor'); window.S3DAiBridge.goToFlyby({flyby: '1', side: 'outside'}); window.S3DAiBridge.highlightFlats(true);" }, aiChatT('buttons.showFloorsOnMasterplan', 'Show floors on masterplan'));
            }
            if (/main|home|index|masterplan/.test(entities.page)) {
                const now = new Date().getTime();
                const tempFunctionName = `temp_function_${now}`;
                window[tempFunctionName] = () => {
                    window.S3DAiBridge.goToDefault();
                }
                window.S3DAiBridge.goToFlyby({flyby: '1', side: 'outside'});
                return $getAiChatButton({ onclick: `window.${tempFunctionName}();` }, aiChatT('buttons.viewMainPage', 'View main page'));
            }
            return '';
        },

        select_apartment({ entities, lang }) {
            let html = '';

            if (entities.compare || (entities.action && /compare/.test(entities.action) && entities.id)) {
                html += $getAiChatButton({ class: 'js-s3d-add__favourite', 'data-id': entities.id }, aiChatT('buttons.addToCompare', 'Add flat to compare'));
            }
            if (entities.id && !entities.target_apartment) {
                const flat = window.S3DAiBridge.getFlat(entities.id);
                if (flat) {
                    const hasSpecifiedFlyby = Array.isArray(flat.specifiedFlybys) && flat.specifiedFlybys.length > 0;
                    if (hasSpecifiedFlyby) {
                        html += $getAiChatButton({ onclick: `window.S3DAiBridge.showFlatOnMasterplan('${flat.id}')` }, aiChatT('buttons.showOnMasterplan', 'Show on masterplan'));
                        window.S3DAiBridge.showFlatOnMasterplan(flat.id);
                    }

                    html += $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'flat', 'data-id': entities.id }, aiChatT('buttons.exploreApartments', 'Explore apartments'));
                }
            }
            if (entities.target_apartment) {
                // Meta/control keys never identify a flat — matching on them (or matching if
                // just ANY one key matches) could pick the wrong apartment, e.g. the same
                // "number" that exists in a different building. Require every remaining key to match.
                const NON_MATCH_KEYS = ['target_apartment', 'id', 'clear_filters', 'action', 'compare'];
                const matchEntries = Object.entries(entities).filter(([key]) => !NON_MATCH_KEYS.includes(key));
                const flats = Object.values(window.S3DAiBridge.getFlat());
                const flat = matchEntries.length
                    ? flats.find(f => matchEntries.every(([key, value]) => f[key] != null && f[key] == value))
                    : undefined;

                if (flat) {
                    const hasSpecifiedFlyby = Array.isArray(flat.specifiedFlybys) && flat.specifiedFlybys.length > 0;
                    if (hasSpecifiedFlyby) {
                        html += $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'flat', 'data-id': flat.id }, aiChatT('buttons.exploreApartment', 'Explore apartment'));
                        html += $getAiChatButton({ onclick: `window.S3DAiBridge.showFlatOnMasterplan('${flat.id}')` }, aiChatT('buttons.showOnMasterplan', 'Show on masterplan'));
                        window.S3DAiBridge.goToFlat(flat.id);
                    } else {
                        html += $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'plannings' }, aiChatT('buttons.exploreApartmentsList', 'Explore apartments list'));
                        window.S3DAiBridge.goToFlat(flat.id);
                    }
                } else {
                    html += $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'plannings' }, aiChatT('buttons.exploreApartmentsList', 'Explore apartments list'));
                }
            }

            // One apartment is the other half of C5: for a buyer, "send this to
            // my husband" is at least as common as sharing a whole selection.
            // Only offered once a flat was actually resolved — an empty `html`
            // means the model named something that does not exist here, and a
            // link to the page the visitor happens to be on is not an answer.
            if (html) html += $aiChatShareButton();

            return html;
        },

        show_infrastructure({ entities, lang }) {
            if (entities.view_type === 'map') {
                const locationLink = window.S3DAiBridge.getProjectMapLocation();
                return locationLink
                    ? $getAiChatButton({ 'data-href': locationLink, class: 'js-s3d-flat__3d-tour' }, aiChatT('buttons.viewLocationOnMap', 'View location on map'))
                    : '';
            }
            if (entities.view_type === 'virtual_tour' || entities.type === 'virtual_tour' || entities.view_type === 'list') {
                const pins = window.S3DAiBridge.getPinsInfo();
                const pinsOnFlyby = window.S3DAiBridge.getInfrastructurePoints();
                return Object.entries(pins).map(([key, pin]) => {
                    const title = pin.title[lang] || pin.title['en'] || key;
                    const link = pin.iframe ? pin.iframe : pin.img;
                    if (pin.type === 'text') return '';
                    let output = [];
                    output.push($getAiChatButton({ 'data-href': link, class: 'js-s3d-flat__3d-tour' }, aiChatT('buttons.exploreNamed', 'Explore {title}', { title })));
                    const isOnFlyby = pinsOnFlyby.find(p => p.pinId == key);
                    if (isOnFlyby) {
                        const functionName = `click_tour_${key}`;
                        window[functionName] = () => {
                            window.S3DAiBridge.goToFlyby({ flyby: isOnFlyby.flyby, side: isOnFlyby.side, markedFlat: '0', controlPoint: isOnFlyby.keyframe });
                        }
                        const onclick = `window['${functionName}']()`;
                        output.push($masterplanIcon({ onclick }));
                    }
                    return output.join('');
                }).join('<br/>');
            }
            return '';
        },

        interactive_virtual_tour({ entities, lang }) {
            const bridge = window.S3DAiBridge;
            const action = entities.action || 'open';
            const state = bridge.getTourState();

            // Scene titles come from an external tour CMS and may contain
            // quotes, so they go through a window function instead of being
            // interpolated into an onclick string — same pattern the
            // infrastructure pins use above.
            const $sceneButtons = (tourState) => (tourState?.scenes || [])
                .filter((scene) => scene.title && scene.id !== tourState.currentScene?.id)
                .slice(0, 6)
                .map((scene) => {
                    const functionName = `ai_tour_scene_${String(scene.id).replace(/[^a-zA-Z0-9_]/g, '')}`;
                    window[functionName] = () => bridge.goToTourScene({ scene: scene.id });
                    return $getAiChatButton({ onclick: `window['${functionName}']()` }, scene.title);
                })
                .join('');

            // `data-href` + this class is the same trigger the burger menu's
            // tour list uses, so the popup opens through the app's own handler
            // rather than a second code path.
            const $tourButtons = () => bridge.getToursList()
                .map((tour) => $getAiChatButton({ 'data-href': tour.url, class: 'js-s3d-flat__3d-tour' }, tour.title ? aiChatT('buttons.openNamedTour', 'Open {title}', { title: tour.title }) : aiChatT('buttons.openTour', 'Open tour')))
                .join('');

            if (action === 'close') {
                bridge.closeTour();
                return '';
            }

            if (action === 'next_scene' || action === 'prev_scene') {
                // Nothing to step through off a tour — offer to open one instead.
                if (!state) return $tourButtons();
                bridge.stepTourScene(action === 'prev_scene' ? 'prev' : 'next');
                return $sceneButtons(state);
            }

            if (action === 'go_to_scene' && entities.scene_ref) {
                if (state) {
                    bridge.goToTourScene({ scene: entities.scene_ref });
                    return $sceneButtons(state);
                }
                // No tour mounted: open the one the model named and land on the
                // requested scene once it has finished mounting.
                if (bridge.openTour({ title: entities.tour_title, scene: entities.scene_ref })) return '';
                return $tourButtons();
            }

            // action === 'open' (default).
            if (entities.tour_title) {
                if (bridge.openTour({ title: entities.tour_title, scene: entities.scene_ref })) return '';
                return $tourButtons();
            }
            // Nothing named: show what the mounted tour offers, or which tours exist.
            return state ? $sceneButtons(state) : $tourButtons();
        },

        contact_request({ entities, lang }) {
            // Still prefills the viewer's own modal: the visitor can open it
            // from the burger menu at any time, and this is also what carries
            // the escalation reason into AppModel's hidden fields for that path.
            window.S3DAiBridge.prefillContactForm(entities);

            // Escalation tags (file: ai-chat-upgrade-plan/06, Phase 4) — same
            // lead flow, just friendlier wording + a reason tag riding along in
            // the submission for CRM routing. The wording now labels the form's
            // own submit button instead of a button that opened the modal.
            const REASON_BUTTON_LABELS = {
                book_tour: aiChatT('buttons.bookTour', 'Book a private tour'),
                schedule_call: aiChatT('buttons.scheduleCall', 'Schedule a call'),
                send_documents: aiChatT('buttons.sendDocuments', 'Send me documents'),
                vip_list: aiChatT('buttons.vipList', 'Join VIP list'),
            };

            // The form goes in the bubble rather than behind a button (backlog
            // C1): the modal covers the conversation the visitor just had, and
            // that hand-off is where they were being lost.
            return $aiChatLeadForm({
                name: entities.name,
                phone: entities.phone,
                reason: entities.reason,
                submitLabel: REASON_BUTTON_LABELS[entities.reason] || '',
            });
        },
    };

    const handler = intentHandlers[intent];
    if (handler) {
        extraHtml = handler({ entities, lang });
    }

    if (/favourites/.test(url) && type == 'navigate') {
        extraHtml = $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'favourites' }, aiChatT('buttons.apartmentsList', 'Apartments list'));
    } else if (/floor-found/.test(url)) {
        const floor = window.S3DAiBridge.getFloorList().find(f => f.floor == entities.floor);
        if (floor) {
            const date = new Date().getTime();
            window[`ai_agent_function_${date}`] = () => {
                // NB: filterFlatStart() intentionally runs before setFilterValue() here,
                // matching this call site's pre-existing (likely unintentional) order —
                // preserved as-is during the AiChatBridge migration, not "fixed" here.
                window.S3DAiBridge.setHighlightMode('floor');
                window.S3DAiBridge.highlightFlats(true);
                window.S3DAiBridge.runFilterFlatStart();
                window.S3DAiBridge.setFilterValue('floor', { min: entities.floor, max: entities.floor });
                window.S3DAiBridge.goToFlyby({ flyby: '1', side: 'outside' });
            }
            extraHtml = $getAiChatButton({ class: 'js-s3d-nav__btn', 'data-type': 'floor', 'data-build': floor.build, 'data-section': floor.section, 'data-floor': floor.floor }, aiChatT('buttons.visitFloorPage', 'Visit floor page'));
            extraHtml += $getAiChatButton({ onclick: `window.ai_agent_function_${date}();` }, aiChatT('buttons.showFloorOnMasterplan', 'Show floor on masterplan'));
        }
    }

    // Follow-ups go last, after whatever action buttons this intent produced,
    // so the primary action stays the closest thing to the answer text.
    extraHtml += $aiChatFollowups(intent, entities);

    const messageFormatted = formatLlmResponseInPrettyHTML(res.message);
    if (returnHTML) return messageFormatted + extraHtml;

    const pendingEl = options.pendingEl || chat.addPendingMessage();
    pendingEl.classList.remove('pending');
    renderTypingMessage(pendingEl, messageFormatted, extraHtml, options.onTypingComplete);
    return pendingEl;
}

async function sendFeedback(vote, userMessage, botMessage, intent, pageType, comment = '', reason = '') {
    try {
        await fetch(`${AI_AGENT_API_BASE}/feedback`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify({ vote, user_message: userMessage, bot_message: botMessage, intent, page_type: pageType, comment, reason }),
        });
    } catch (err) {
        console.error('AI Agent feedback error:', err);
    }
}

function addFeedbackButtons(msgEl, userMessage, botMessage, intent, pageType, reason = '') {
    if (!msgEl) return;

    const wrapper = document.createElement('div');
    wrapper.className = 'ai-chat-feedback';

    const likeBtn    = createFeedbackBtn('like');
    const dislikeBtn = createFeedbackBtn('dislike');

    function lockButtons(activeBtn, inactiveBtn) {
        likeBtn.disabled    = true;
        dislikeBtn.disabled = true;
        activeBtn.classList.add('ai-chat-feedback__btn--active');
        inactiveBtn.classList.add('ai-chat-feedback__btn--inactive');
    }

    likeBtn.addEventListener('click', () => {
        lockButtons(likeBtn, dislikeBtn);
        sendFeedback(1, userMessage, botMessage, intent, pageType, '', reason);
    });

    dislikeBtn.addEventListener('click', () => {
        lockButtons(dislikeBtn, likeBtn);
        openDislikeForm();
    });

    function openDislikeForm() {
        const { form, textarea, skipBtn, submitBtn } = createFeedbackForm();

        function finish(comment) {
            skipBtn.disabled = true;
            submitBtn.disabled = true;
            form.remove();
            sendFeedback(-1, userMessage, botMessage, intent, pageType, comment, reason);
        }

        skipBtn.addEventListener('click', () => finish(''));
        submitBtn.addEventListener('click', () => finish(textarea.value.trim()));
        textarea.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && (e.metaKey || e.ctrlKey)) {
                e.preventDefault();
                finish(textarea.value.trim());
            }
        });

        wrapper.after(form);
        textarea.focus();
        chat.scrollBottom();
    }

    const disclaimer = document.createElement('span');
    disclaimer.className = 'ai-chat-feedback__disclaimer';
    disclaimer.textContent = aiChatT('disclaimer', 'AI can make mistakes.');

    wrapper.appendChild(disclaimer);
    wrapper.appendChild(likeBtn);
    wrapper.appendChild(dislikeBtn);
    msgEl.after(wrapper);
}

