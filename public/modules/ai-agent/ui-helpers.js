/**
 * One localized widget string.
 *
 * Resolves through the viewer's own i18n bundle (`S3DAiBridge.t`) rather than a
 * second dictionary living in this folder: the keys sit under `aiChat.*` in
 * `resources/s3d/static/language/*.json`, next to every other viewer string, so
 * whoever translates the project has one place to work in. `fallback` is the
 * English source text and is what renders when the bundle has no such key — or
 * when the bridge is not up at all, because the s3d app failing to boot must
 * not blank out every label in the chat.
 *
 * `{name}` placeholders are substituted here and are single-braced on purpose:
 * i18next's own interpolation syntax is `{{name}}`, and the fallback path has
 * no interpolation of any kind, so doing it here keeps both paths identical.
 */
function aiChatT(key, fallback = '', params = null) {
    const bridge = window.S3DAiBridge;
    const text = bridge && typeof bridge.t === 'function'
        ? bridge.t(`aiChat.${key}`, fallback)
        : fallback;

    if (!params) return text;

    return String(text).replace(/\{(\w+)\}/g, (placeholder, name) => (
        Object.prototype.hasOwnProperty.call(params, name) ? String(params[name]) : placeholder
    ));
}

const FEEDBACK_SVG = {
    like: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z"/><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>',
    dislike: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3H10z"/><path d="M17 2h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"/></svg>',
};

function createFeedbackBtn(type) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = `ai-chat-feedback__btn ai-chat-feedback__btn--${type}`;
    btn.setAttribute('aria-label', type === 'like'
        ? aiChatT('feedback.like', 'Helpful answer')
        : aiChatT('feedback.dislike', 'Unhelpful answer'));
    btn.innerHTML = FEEDBACK_SVG[type];
    return btn;
}

function createFeedbackForm() {
    const form = document.createElement('div');
    form.className = 'ai-chat-feedback-form';

    const label = document.createElement('span');
    label.className = 'ai-chat-feedback-form__label';
    label.textContent = aiChatT('feedback.dislikePrompt', "Sorry to hear that. What didn't you like? (optional)");

    const textarea = document.createElement('textarea');
    textarea.className = 'ai-chat-feedback-form__textarea';
    textarea.placeholder = aiChatT('feedback.placeholder', 'Tell us more...');
    textarea.rows = 2;
    textarea.maxLength = 2000;

    const actions = document.createElement('div');
    actions.className = 'ai-chat-feedback-form__actions';

    const skipBtn = document.createElement('button');
    skipBtn.type = 'button';
    skipBtn.className = 'ai-chat-feedback-form__btn ai-chat-feedback-form__btn--skip';
    skipBtn.textContent = aiChatT('feedback.skip', 'Skip');

    const submitBtn = document.createElement('button');
    submitBtn.type = 'button';
    submitBtn.className = 'ai-chat-feedback-form__btn ai-chat-feedback-form__btn--submit';
    submitBtn.textContent = aiChatT('feedback.send', 'Send');

    actions.appendChild(skipBtn);
    actions.appendChild(submitBtn);

    form.appendChild(label);
    form.appendChild(textarea);
    form.appendChild(actions);

    return { form, textarea, skipBtn, submitBtn };
}


const AI_CHAT_CHIP_SVG = {
    link: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>',
    mail: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>',
    phone: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
};

// Anything the LLM writes as plain text and the user would want to act on.
// Order matters: a URL is matched before an email/phone so that digits or an
// "@" inside a link never get torn out of it into their own chip.
const AI_CHAT_URL_SOURCE = '(?:https?:\\/\\/|www\\.)[^\\s<>"\']+';
const AI_CHAT_EMAIL_SOURCE = '[A-Za-z0-9._%+\\-]+@[A-Za-z0-9](?:[A-Za-z0-9\\-]*[A-Za-z0-9])?(?:\\.[A-Za-z0-9](?:[A-Za-z0-9\\-]*[A-Za-z0-9])?)*\\.[A-Za-z]{2,}';
// International (+38 050 123 45 67) or local (050 123 45 67 / (050) 123-45-67).
// Deliberately narrow: digit groups of 2-4 separated by a single space/dash, so
// prices and areas the agent also writes ("1 250 000", "45.5") can't match.
const AI_CHAT_PHONE_SOURCE = '\\+\\d{1,4}(?:[ \\-]?\\(?\\d{2,4}\\)?){2,5}|\\(?\\b0\\d{2}\\)?[ \\-]?\\d{3}[ \\-]?\\d{2}[ \\-]?\\d{2}\\b';

function escapeAiChatHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function trimAiChatUrlTail(url) {
    // Trailing sentence punctuation is almost never part of the URL, and a
    // closing bracket only is when the URL opened one itself.
    let value = url;
    let trailing = '';

    const countOf = (haystack, char) => haystack.split(char).length - 1;

    while (value.length > 1) {
        const last = value.slice(-1);
        const isPunctuation = '.,;:!?'.includes(last);
        const isUnopenedBracket = (last === ')' && countOf(value, ')') > countOf(value, '('))
            || (last === ']' && countOf(value, ']') > countOf(value, '['));

        if (!isPunctuation && !isUnopenedBracket) break;

        trailing = last + trailing;
        value = value.slice(0, -1);
    }

    return { value, trailing };
}

function $aiChatChipLink(href, label, type, { external = false } = {}) {
    const target = external ? ' target="_blank" rel="noopener noreferrer"' : '';
    return `<a class="ai-chat-link-button ai-chat-link-button--${type}" href="${escapeAiChatHtml(href)}"${target}>`
        + `${AI_CHAT_CHIP_SVG[type]}<span>${escapeAiChatHtml(label)}</span></a>`;
}

function $aiChatUrlChip(rawUrl) {
    const href = /^https?:\/\//i.test(rawUrl) ? rawUrl : `https://${rawUrl}`;

    let external = true;
    try {
        external = new URL(href, window.location.href).origin !== window.location.origin;
    } catch (err) {
        // Malformed URL: keep it external, the browser will deal with the href.
    }

    let label = rawUrl.replace(/^https?:\/\//i, '').replace(/\/$/, '');
    if (label.length > 42) label = `${label.slice(0, 41)}…`;

    return $aiChatChipLink(href, label, 'link', { external });
}

function $aiChatEmailChip(email) {
    return $aiChatChipLink(`mailto:${email}`, email, 'mail');
}

function $aiChatPhoneChip(phone) {
    const digits = phone.replace(/\D/g, '');
    const href = `tel:${phone.trim().startsWith('+') ? '+' : ''}${digits}`;

    return $aiChatChipLink(href, phone.trim(), 'phone');
}

/**
 * Turns the plain-text answer of the LLM into the HTML actually shown in the
 * bubble: links, emails and phone numbers become tappable chips, "**Label:**"
 * becomes bold, line breaks survive. Everything the model wrote is escaped —
 * it is not allowed to inject markup into the widget.
 */
function formatLlmResponseInPrettyHTML(rawText) {
    if (!rawText) return '';

    const text = String(rawText);
    const pattern = new RegExp(`(${AI_CHAT_URL_SOURCE})|(${AI_CHAT_EMAIL_SOURCE})|(${AI_CHAT_PHONE_SOURCE})`, 'g');

    let html = '';
    let lastIndex = 0;
    let match;

    while ((match = pattern.exec(text)) !== null) {
        const [full, url, email, phone] = match;

        html += escapeAiChatHtml(text.slice(lastIndex, match.index));
        lastIndex = match.index + full.length;

        if (url) {
            const { value, trailing } = trimAiChatUrlTail(url);
            html += $aiChatUrlChip(value) + escapeAiChatHtml(trailing);
            continue;
        }

        if (email) {
            html += $aiChatEmailChip(email);
            continue;
        }

        // Last guard against a number that merely looks like a phone: a real one
        // has between 9 and 15 digits, an apartment/floor/price does not.
        const digitCount = phone.replace(/\D/g, '').length;
        html += digitCount >= 9 && digitCount <= 15
            ? $aiChatPhoneChip(phone)
            : escapeAiChatHtml(full);
    }

    html += escapeAiChatHtml(text.slice(lastIndex));

    const replacers = [
        (value) => value.replace(/\*\*([^*]+:)\*\*/g, '<b data-click-to-paste-textbox>$1</b>'),
        (value) => value.replace(/\r?\n/g, '<br/>'),
        // (value) => value.replace(/•/g, '<br/>•'),
    ];

    return replacers.reduce((value, replacer) => replacer(value), html);
}

function $getAiChatButton(attributes = {}, text = '') {
    const { class: className = '', ...otherAttrs } = attributes;
    const attrsStr = Object.entries(otherAttrs).map(([key, value]) => `${key}="${value}"`).join(' ');
    const finalAttrs = attrsStr ? ` ${attrsStr}` : '';
    const button = `<button type="button" class="ai-chat-input-button${className ? ' ' + className : ''}"${finalAttrs}><span>${text}</span></button>`;
    return button;
}

/**
 * One apartment result card.
 *
 * `card` comes from `S3DAiBridge.getFlatCards()` already formatted and
 * localized — nothing here re-derives a price, a status or a unit. Every value
 * originates in the external CRM and lands in the bubble through innerHTML, so
 * all of it is escaped; `escapeAiChatHtml` covers `& < > "` but not `'`, which
 * is why every attribute below is double-quoted.
 */
function $aiChatFlatCard(card = {}, labels = {}) {
    const id = escapeAiChatHtml(card.id ?? '');
    const heading = card.number ? `№ ${card.number}` : (card.title || '');
    // Availability lives in the body, not overlaid on the thumbnail: CRM image
    // URLs do fail (they point at the CRM's own host), and dropping the media
    // block on error would take the status badge down with it.
    const $status = card.status
        ? `<span class="ai-chat-card__status">${escapeAiChatHtml(card.status)}</span>`
        : '';

    // A broken CRM image URL must not leave a torn placeholder in the bubble.
    const $media = card.image
        ? `<div class="ai-chat-card__media">
                <img src="${escapeAiChatHtml(card.image)}" alt="" loading="lazy" onerror="this.closest('.ai-chat-card__media').remove()">
           </div>`
        : '';

    const $specs = [card.areaLabel, card.floorLabel, card.roomsLabel]
        .filter(Boolean)
        .map((spec) => `<li>${escapeAiChatHtml(spec)}</li>`)
        .join('');

    const $actions = [
        $getAiChatButton(
            { class: 'ai-chat-card__action js-s3d-nav__btn', 'data-type': 'flat', 'data-id': id },
            escapeAiChatHtml(labels.view || 'View'),
        ),
        $getAiChatButton(
            { class: 'ai-chat-card__action js-s3d-add__favourite', 'data-id': id },
            escapeAiChatHtml(labels.compare || 'Compare'),
        ),
        // Same masterplan icon the infrastructure pins use, but driven by a
        // delegated handler on data-flat-id instead of a window function per
        // card — there can be several cards in one answer.
        card.canShowOnMasterplan
            ? $masterplanIcon({ class: 'js-ai-card-masterplan', 'data-id': id })
            : '',
    ].join('');

    return `
        <div class="ai-chat-card" data-flat-id="${id}">
            ${$media}
            <div class="ai-chat-card__body">
                ${heading || $status ? `<div class="ai-chat-card__top">
                    ${heading ? `<span class="ai-chat-card__heading">${escapeAiChatHtml(heading)}</span>` : ''}
                    ${$status}
                </div>` : ''}
                ${card.priceLabel ? `<div class="ai-chat-card__price">${escapeAiChatHtml(card.priceLabel)}</div>` : ''}
                ${$specs ? `<ul class="ai-chat-card__specs">${$specs}</ul>` : ''}
                <div class="ai-chat-card__actions">${$actions}</div>
            </div>
        </div>
    `;
}

function $aiChatFlatCards(cards = [], labels = {}) {
    if (!Array.isArray(cards) || cards.length === 0) return '';
    return `<div class="ai-chat-cards">${cards.map((card) => $aiChatFlatCard(card, labels)).join('')}</div>`;
}

/* Feather-style, same 14px stroke set as the link/mail/phone chips above. */
const AI_CHAT_SHARE_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>';

/**
 * "Send myself this link" — the one control in an answer that does nothing to
 * the viewer and asks the bot nothing.
 *
 * Carries no href: the URL is read from the bridge at click time, not baked in
 * here, so a link shared five messages later still points at what the visitor
 * is actually looking at rather than at a filter they have since changed.
 */
function $aiChatShareButton() {
    return $getAiChatButton(
        { class: 'js-ai-chat-share ai-chat-share' },
        `${AI_CHAT_SHARE_SVG}${escapeAiChatHtml(aiChatT('buttons.shareLink', 'Send myself the link'))}`,
    );
}

/**
 * The lead form the visitor fills in without leaving the conversation
 * (backlog C1).
 *
 * Replaces the button that used to hand them off to the viewer's modal — the
 * classic drop-off point, where someone who has just spent five minutes
 * talking suddenly lands in an ordinary form that covers the chat. Two fields
 * only, both of which the modal also requires; anything longer belongs in the
 * conversation that is already right above it.
 *
 * Prefilled from whatever the model managed to extract, so "call me on
 * 050 123 4567" arrives with the number already in place. Those values are
 * LLM output and are escaped like any other untrusted string.
 *
 * `submitLabel` carries Phase 4's escalation wording ("Book a private tour",
 * "Schedule a call") onto the submit button, which is where it now belongs —
 * it used to label the button that opened the modal.
 */
function $aiChatLeadForm({ name = '', phone = '', reason = '', submitLabel = '' } = {}) {
    const field = (key, type, fallbackLabel, fallbackPlaceholder, value) => `
        <label class="ai-chat-lead__field">
            <span class="ai-chat-lead__label">${escapeAiChatHtml(aiChatT(`leadForm.${key}`, fallbackLabel))}</span>
            <input class="ai-chat-lead__input" type="${type}" name="${key}" value="${escapeAiChatHtml(value || '')}"
                placeholder="${escapeAiChatHtml(aiChatT(`leadForm.${key}Placeholder`, fallbackPlaceholder))}"
                ${type === 'tel' ? 'inputmode="tel" autocomplete="tel"' : 'autocomplete="name"'} />
        </label>`;

    return `
        <form class="ai-chat-lead js-ai-chat-lead" novalidate data-reason="${escapeAiChatHtml(reason || '')}">
            ${field('name', 'text', 'Your name', 'Name', name)}
            ${field('phone', 'tel', 'Your phone', 'Phone', phone)}
            <button type="submit" class="ai-chat-input-button ai-chat-lead__submit">
                <span>${escapeAiChatHtml(submitLabel || aiChatT('leadForm.submit', 'Send'))}</span>
            </button>
            <p class="ai-chat-lead__note">${escapeAiChatHtml(aiChatT('leadForm.note', 'This does not obligate you to buy anything.'))}</p>
            <p class="ai-chat-lead__status" role="status" aria-live="polite"></p>
        </form>`;
}

/**
 * Copies text, in whichever of the two ways this browser actually allows.
 *
 * `navigator.clipboard` needs a secure context, and this viewer is routinely
 * opened over plain http on a staging box or a local build — exactly where
 * someone tests the share button — so the old select-and-execCommand path
 * stays as the fallback rather than letting the feature look broken there.
 *
 * @returns {Promise<boolean>} whether the text made it to the clipboard.
 */
async function copyAiChatText(text) {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (err) {
            // Denied permission or an insecure context — try the fallback.
        }
    }

    const helper = document.createElement('textarea');
    helper.value = text;
    helper.setAttribute('readonly', '');
    // Off-screen but still focusable: `display:none` would make select() a no-op.
    helper.style.position = 'fixed';
    helper.style.top = '-1000px';
    helper.style.opacity = '0';
    document.body.appendChild(helper);

    try {
        helper.select();
        return document.execCommand('copy');
    } catch (err) {
        return false;
    } finally {
        helper.remove();
    }
}

function $masterplanIcon(attributes = {}) {
    const { class: className = '', ...otherAttrs } = attributes;
    const attrsStr = Object.entries(otherAttrs).map(([key, value]) => `${key}="${value}"`).join(' ');
    const finalAttrs = attrsStr ? ` ${attrsStr}` : '';
    return `
    <div class="ai-chat-masterplan-icon ${className ? ' ' + className : ''}" ${finalAttrs}>
        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" height="24px" width="24px" viewBox="0 0 503.467 503.467">
            <g transform="translate(1 3)">
                <polygon style="fill:#AAB1BA;" points="3.267,18.333 3.267,52.467 20.333,52.467 481.133,52.467 498.2,52.467 498.2,18.333  "/>
                <path style="fill:#7EE1E6;" d="M481.133,52.467V342.6c0,18.773-15.36,34.133-34.133,34.133H54.467   c-18.773,0-34.133-15.36-34.133-34.133V52.467H481.133z"/>
                <path style="fill:#FFE079;" d="M361.667,137.8c18.773,0,34.133,15.36,34.133,34.133s-15.36,34.133-34.133,34.133   s-34.133-15.36-34.133-34.133S342.893,137.8,361.667,137.8"/>
                <path style="fill:#ECF4F7;" d="M122.733,274.333c9.387,0,17.067,7.68,17.067,17.067s-7.68,17.067-17.067,17.067   s-17.067-7.68-17.067-17.067S113.347,274.333,122.733,274.333"/>
            </g>
            <path style="fill:#51565F;" d="M311.467,503.467c-0.853,0-2.56,0-3.413-0.853L273.92,468.48c-0.853-0.853-0.853-1.707-0.853-3.413  s0-2.56,0.853-3.413c1.707-1.707,4.267-1.707,5.973,0l34.133,34.133c0.853,0.853,0.853,1.707,0.853,3.413  c0,1.707,0,2.56-0.853,3.413S312.32,503.467,311.467,503.467z M192,503.467c-0.853,0-2.56,0-3.413-0.853  c-1.707-1.707-1.707-4.267,0-5.973l58.88-58.88v-23.893c0-2.56,1.707-4.267,4.267-4.267c2.56,0,4.267,1.707,4.267,4.267v25.6  c0,0.853-0.853,2.56-0.853,3.413l-59.733,59.733C194.56,503.467,192.853,503.467,192,503.467z M448,384H55.467  c-21.333,0-38.4-17.067-38.4-38.4v-256c0-2.56,1.707-4.267,4.267-4.267S25.6,87.04,25.6,89.6v256  c0,16.213,13.653,29.867,29.867,29.867H448c16.213,0,29.867-13.653,29.867-29.867V55.467c0-2.56,1.707-4.267,4.267-4.267h12.8V25.6  H8.533v25.6H448c2.56,0,4.267,1.707,4.267,4.267c0,2.56-1.707,4.267-4.267,4.267H4.267C1.707,59.733,0,58.027,0,55.467V21.333  c0-2.56,1.707-4.267,4.267-4.267h243.2v-12.8c0-2.56,1.707-4.267,4.267-4.267C254.293,0,256,1.707,256,4.267v12.8h243.2  c2.56,0,4.267,1.707,4.267,4.267v34.133c0,2.56-1.707,4.267-4.267,4.267h-12.8V345.6C486.4,366.933,469.333,384,448,384z   M328.533,315.733c-0.853,0-2.56,0-3.413-0.853l-13.653-13.653l-13.653,13.653c-1.707,1.707-4.267,1.707-5.973,0  c-0.853-0.853-0.853-1.707-0.853-3.413s0-2.56,0.853-3.413l13.653-13.653l-13.653-13.653c-0.853-0.853-0.853-1.707-0.853-3.413  s0-2.56,0.853-3.413c1.707-1.707,4.267-1.707,5.973,0l13.653,13.653l13.653-13.653c1.707-1.707,4.267-1.707,5.973,0  c0.853,0.853,0.853,1.707,0.853,3.413s0,2.56-0.853,3.413L317.44,294.4l13.653,13.653c0.853,0.853,0.853,1.707,0.853,3.413  s0,2.56-0.853,3.413C330.24,315.733,329.387,315.733,328.533,315.733z M123.733,315.733c-11.947,0-21.333-9.387-21.333-21.333  c0-10.24,7.68-18.773,17.067-21.333c1.707-57.173,49.493-102.4,106.667-102.4h58.027l-26.453-26.453  c-1.707-1.707-1.707-4.267,0-5.973c1.707-1.707,4.267-1.707,5.973,0l34.133,34.133l0,0l0,0l0,0l0,0l0,0c0,0,0.853,0.853,0.853,1.707  c0,0.853,0,0.853,0,1.707l0,0l0,0l0,0l0,0l0,0l0,0l0,0l0,0l0,0c0,0.853,0,0.853,0,1.707c0,0.853-0.853,0.853-0.853,1.707l0,0l0,0  l0,0l0,0l0,0l-34.133,34.133c-1.707,1.707-4.267,1.707-5.973,0c-1.707-1.707-1.707-4.267,0-5.973l26.453-26.453h-58.027  c-52.907,0-96.427,41.813-98.133,94.72c9.387,1.707,17.067,10.24,17.067,20.48S135.68,315.733,123.733,315.733z M123.733,281.6  c-6.827,0-12.8,5.973-12.8,12.8s5.973,12.8,12.8,12.8c6.827,0,12.8-5.973,12.8-12.8S130.56,281.6,123.733,281.6z M362.667,213.333  c-21.333,0-38.4-17.067-38.4-38.4s17.067-38.4,38.4-38.4s38.4,17.067,38.4,38.4S384,213.333,362.667,213.333z M362.667,145.067  c-16.213,0-29.867,13.653-29.867,29.867s13.653,29.867,29.867,29.867s29.867-13.653,29.867-29.867S378.88,145.067,362.667,145.067z   M123.733,162.133c-0.853,0-2.56,0-3.413-0.853l-13.653-13.653L93.013,161.28c-1.707,1.707-4.267,1.707-5.973,0  c-0.853-0.853-0.853-1.707-0.853-3.413c0-1.706,0-2.56,0.853-3.413l13.653-13.653L87.04,127.147  c-0.853-0.853-0.853-1.707-0.853-3.413c0-1.707,0-2.56,0.853-3.413c1.707-1.707,4.267-1.707,5.973,0l13.653,13.653l13.653-13.653  c1.707-1.707,4.267-1.707,5.973,0c0.853,0.853,0.853,1.707,0.853,3.413c0,1.707,0,2.56-0.853,3.413L112.64,140.8l13.653,13.653  c0.853,0.853,0.853,1.707,0.853,3.413c0,1.707,0,2.56-0.853,3.413C125.44,162.133,124.587,162.133,123.733,162.133z"/>
        </svg>
    </div>
    `
}

function $tooltipIcon() {
    return `
        <svg xmlns="http://www.w3.org/2000/svg" width="32px" height="32px" viewBox="0 0 1024 1024" class="icon" version="1.1"><path d="M411.821 590.017v16.801c0-3.938-1.372-6.845-4.813-9.416-12.549-9.394-25.189-18.726-37.428-28.422-31.681-25.136-54.261-55.104-61.034-92.359-1.914-10.537-2.872-20.891-2.872-31.053v-16.801c0 10.16 0.958 20.517 2.872 31.054 6.773 37.256 29.354 67.225 61.034 92.357 12.238 9.698 24.879 19.03 37.428 28.423 3.441 2.573 4.813 5.476 4.813 9.416z" fill="#E7BA4A"/><path d="M411.821 590.017v16.801c0-3.938-1.372-6.845-4.813-9.416-12.549-9.394-25.189-18.726-37.428-28.422-31.681-25.136-54.261-55.104-61.034-92.359-1.914-10.537-2.872-20.891-2.872-31.053v-16.801c0 10.16 0.958 20.517 2.872 31.054 6.773 37.256 29.354 67.225 61.034 92.357 12.238 9.698 24.879 19.03 37.428 28.423 3.441 2.573 4.813 5.476 4.813 9.416" fill="#E7BA4A"/><path d="M718.325 432.268v16.801c0 49.485-24.574 91.829-71.955 127.182-9.898 7.378-19.737 14.804-29.698 22.113-3.33 2.446-4.586 5.272-4.586 9.061v-16.801c0-3.787 1.256-6.612 4.586-9.061 9.961-7.31 19.8-14.735 29.698-22.112 47.381-35.353 71.955-77.697 71.955-127.183z" fill="#E7BA4A"/><path d="M718.325 432.268v16.801c0 2.958-0.088 5.891-0.263 8.799v-16.8c0.175-2.909 0.263-5.842 0.263-8.8" fill="#E7BA4A"/><path d="M718.063 441.067v16.8c-1.879 31.138-13.784 59.351-35.26 84.679v-16.8c21.474-25.329 33.381-53.541 35.26-84.679M682.803 525.746v16.8c-10.06 11.867-22.221 23.102-36.433 33.703-9.898 7.379-19.737 14.805-29.698 22.114-0.889 0.652-1.63 1.331-2.239 2.052v-16.8c0.609-0.722 1.352-1.398 2.239-2.052 9.961-7.311 19.8-14.736 29.698-22.114 14.212-10.602 26.373-21.836 36.433-33.703M614.433 583.615v16.8c-1.479 1.746-2.18 3.718-2.319 6.072v-16.802c0.139-2.352 0.838-4.324 2.319-6.07M612.112 589.687v16.802c-0.021 0.306-0.027 0.616-0.027 0.937v-16.801c0-0.321 0.008-0.632 0.027-0.938" fill="#E7BA4A"/><path d="M578.139 594.405v16.8c0.005 3.288-1.577 3.333-7.57 3.333v-16.8c5.994 0 7.575-0.045 7.57-3.333z" fill="#E7BA4A"/><path d="M577.573 596.659v16.801a2.022 2.022 0 0 1-0.448 0.391v-16.802a1.92 1.92 0 0 0 0.448-0.39M577.125 597.049v16.801a2.5 2.5 0 0 1-0.526 0.258v-16.801c0.196-0.074 0.371-0.158 0.526-0.258M576.599 597.304v16.801a5.519 5.519 0 0 1-1.185 0.271v-16.801a5.443 5.443 0 0 0 1.185-0.271M575.414 597.577v16.8c-1.14 0.154-2.714 0.161-4.847 0.161v-16.8c2.132 0 3.704-0.007 4.847-0.161" fill="#E7BA4A"/><path d="M445.973 610.859v-16.801c0 2.808 2.107 3.673 6.032 3.73v16.8c-3.924-0.057-6.032-0.922-6.032-3.729z" fill="#E7BA4A"/><path d="M452.005 597.79v16.8c-3.925-0.059-6.032-0.924-6.032-3.729V594.06c0 2.806 2.108 3.671 6.032 3.73" fill="#E7BA4A"/><path d="M495.048 592.455v16.801c0.021 3.843-1.332 5.31-5.542 5.354v-16.8c4.211-0.045 5.561-1.511 5.542-5.355z" fill="#E7BA4A"/><path d="M495.048 592.455v16.801c0.001 0.307-0.005 0.595-0.021 0.868v-16.801c0.016-0.274 0.023-0.562 0.021-0.868M495.026 593.323v16.801c-0.079 1.326-0.375 2.317-0.973 3.025v-16.801c0.599-0.707 0.894-1.699 0.973-3.025" fill="#E7BA4A"/><path d="M494.054 596.35v16.801a3.201 3.201 0 0 1-0.727 0.634v-16.8c0.28-0.18 0.522-0.391 0.727-0.635" fill="#E7BA4A"/><path d="M493.328 596.983v16.8a4.148 4.148 0 0 1-0.793 0.388V597.37c0.293-0.107 0.558-0.234 0.793-0.387M492.534 597.37v16.801c-0.409 0.148-0.876 0.26-1.407 0.33v-16.8c0.531-0.071 0.998-0.18 1.407-0.331M491.127 597.703v16.8c-0.485 0.065-1.021 0.1-1.62 0.106v-16.801a12.878 12.878 0 0 0 1.62-0.105" fill="#E7BA4A"/><path d="M489.507 597.81v16.801a1235.93 1235.93 0 0 0-9.993-0.11c-2.651-0.017-5.305-0.027-7.957-0.027a1648.822 1648.822 0 0 0-19.549 0.118v-16.8c3.464-0.039 6.925-0.071 10.389-0.092 2.73-0.017 5.461-0.025 9.16-0.027 2.652 0 5.307 0.013 7.957 0.027 3.146 0.021 6.292 0.056 9.993 0.11z" fill="#E7BA4A"/><path d="M489.507 597.81v16.801a1235.93 1235.93 0 0 0-9.993-0.11c-2.651-0.017-5.305-0.027-7.957-0.027a1648.822 1648.822 0 0 0-19.549 0.118v-16.8c3.464-0.039 6.925-0.071 10.389-0.092 2.73-0.017 5.461-0.025 9.16-0.027 2.652 0 5.307 0.013 7.957 0.027 3.146 0.021 6.292 0.056 9.993 0.11" fill="#E7BA4A"/><path d="M568.534 597.741v16.8l-3.229-0.006c-1.794-0.004-3.589-0.009-5.383-0.015a2661.326 2661.326 0 0 0-9.408-0.025c-3.161 0-5.238 0.006-7.315 0.02-2.636 0.02-5.27 0.049-7.904 0.101v-16.8a613.1 613.1 0 0 1 7.904-0.101c2.076-0.014 4.155-0.02 7.315-0.02 1.255 0 2.508 0.001 3.764 0.006 1.881 0.004 3.762 0.011 5.644 0.018 1.794 0.005 3.587 0.012 5.383 0.016l3.229 0.006z" fill="#E7BA4A"/><path d="M568.534 597.741v16.8l-3.229-0.006c-1.794-0.004-3.589-0.009-5.383-0.015a2661.326 2661.326 0 0 0-9.408-0.025c-3.161 0-5.238 0.006-7.315 0.02-2.636 0.02-5.27 0.049-7.904 0.101v-16.8a613.1 613.1 0 0 1 7.904-0.101c2.076-0.014 4.155-0.02 7.315-0.02 1.255 0 2.508 0.001 3.764 0.006 1.881 0.004 3.762 0.011 5.644 0.018 1.794 0.005 3.587 0.012 5.383 0.016l3.229 0.006" fill="#E7BA4A"/><path d="M512.051 279.554c45.628 0.084 89.793 16.21 122.674 46.243a273.56 273.56 0 0 1 1.687 1.562c31.329 29.422 47.188 63.438 47.306 101.549 0.022 7.479-0.562 15.117-1.754 22.907-4.405 28.754-20.573 52.744-44.243 72.796-13.708 11.621-28.456 22.33-42.94 33.25-10.621 8.019-17.152 17.313-17.143 29.344a35.3 35.3 0 0 0 0.261 4.188c0.146 1.228 0.241 2.216 0.242 3.015 0.005 3.288-1.577 3.333-7.57 3.333l-2.033 0.003-3.229-0.006c-1.794-0.004-3.589-0.011-5.383-0.016l-5.644-0.018a944.518 944.518 0 0 0-3.764-0.006c-3.16 0-5.238 0.006-7.315 0.021-2.636 0.019-5.271 0.047-7.904 0.1-5.038-0.086-6.472-1.527-6.451-5.544 0.172-33.609 0.039-67.229 0.223-100.834 0.021-2.095 1.391-4.671 3.113-6.199 14.971-13.313 30.13-26.458 45.301-39.596 4.074-3.522 6.96-7.466 6.96-12.357 0-0.603-0.044-1.215-0.137-1.846-1.393-8.202-8.636-13.209-16.555-13.367-3.643 0.049-6.638 0.764-9.444 2.245-0.47 0.248-0.932 0.514-1.388 0.804-4.173 2.646-7.642 6.136-11.371 9.298-11.208 9.471-22.377 18.969-33.565 28.449-15.413-13.164-30.645-26.466-46.338-39.344-3.578-2.942-8.547-5.343-13.315-6.285-2.116-0.287-2.614-0.312-3.104-0.316-6.262 0.198-11.117 3.313-13.668 7.596-1.427 2.396-2.148 4.898-2.149 7.377-0.001 3.867 1.75 7.681 5.324 10.964 7.55 6.932 15.4 13.618 23.165 20.376 9.998 8.702 20.148 17.292 29.967 26.145 1.691 1.527 2.964 4.129 2.975 6.241 0.181 33.609 0.07 67.226 0.21 100.833 0.021 3.843-1.332 5.309-5.541 5.354a1172.281 1172.281 0 0 0-17.95-0.136c-3.698 0.001-6.431 0.011-9.159 0.027-3.464 0.021-6.927 0.052-10.392 0.092-4.35-0.064-6.468-1.123-5.957-4.716 0.351-2.146 0.501-4.02 0.499-5.827-0.015-14.725-10.189-25.1-22.946-34.622-14.254-10.644-28.689-21.212-41.854-32.824-28.188-24.869-41.703-54.226-41.761-87.038-0.011-6.81 0.558-13.769 1.692-20.867 8.68-54.253 41.934-94.112 98.622-117.926a174.99 174.99 0 0 1 3.687-1.501c21.956-8.676 45.113-12.887 68.059-12.921z" fill="#F9F4BE"/><path d="M535.298 597.817v16.8c-5.038-0.086-6.471-1.526-6.45-5.544v-16.8c-0.021 4.017 1.412 5.458 6.45 5.544z" fill="#E7BA4A"/><path d="M535.298 597.817v16.8c-5.038-0.086-6.471-1.526-6.45-5.544v-16.8c-0.021 4.017 1.412 5.458 6.45 5.544" fill="#E7BA4A"/><path d="M452.366 644.117c-1.833 0-3.138 0.033-4.067 0.204v-1.964-2.083-2.16-2.198-2.196-2.155-2.079-1.959c0.93-0.171 2.234-0.205 4.067-0.205v16.795z" fill="#E7BA4A"/><path d="M452.366 627.317v16.8c-1.59 0-2.782 0.023-3.675 0.143v-16.8c0.893-0.118 2.086-0.143 3.675-0.143M448.691 627.46v16.8c-0.436 0.06-0.799 0.141-1.104 0.249v-16.801a5.42 5.42 0 0 1 1.104-0.248" fill="#E7BA4A"/><path d="M446.483 645.386c-0.38 0.672-0.443 1.694-0.443 3.242v-16.8c0.001-2.862 0.217-3.922 2.237-4.303V627.525a0.05 0.05 0 0 0 0.021-0.005v16.794c-0.939 0.182-1.492 0.5-1.815 1.072v-1.959-2.076-2.157-2.195-2.195-2.155-2.077-1.962 14.817c0 0.588 0.149 1.39 0 1.959z" fill="#E7BA4A"/><path d="M448.691 627.46v16.8c-0.436 0.06-0.799 0.141-1.104 0.249v-16.801a5.42 5.42 0 0 1 1.104-0.248" fill="#E7BA4A"/><path d="M447.588 627.707v16.8c-0.188 0.07-0.354 0.147-0.5 0.242v-16.8c0.145-0.093 0.312-0.173 0.5-0.242M447.087 627.949v16.8a1.829 1.829 0 0 0-0.416 0.363v-16.801c0.117-0.138 0.254-0.258 0.416-0.362" fill="#E7BA4A"/><path d="M446.672 628.313v16.8c-0.387 0.465-0.542 1.14-0.599 2.121v-16.801c0.057-0.983 0.212-1.656 0.599-2.12M446.073 630.434v16.801c-0.024 0.413-0.033 0.88-0.033 1.407v-16.8c0-0.529 0.008-0.996 0.033-1.408" fill="#E7BA4A"/><path d="M452.363 627.316c0.565 0 1.181 0.002 1.85 0.007h2.411c6.156-0.003 12.317-0.006 18.472-0.006 12.317 0 24.628 0.006 36.946 0.006h57.659c8.347 0 8.215 0 8.354 7.463 0.007 0.25 0.011 0.499 0.009 0.748-0.022 7.692-2.821 14.311-9.422 19.723-5.392 4.436-11.69 6.81-19.132 6.81l-21.896 0.021c-7.136 0.007-14.268 0.014-21.399 0.014H505.283a8906.406 8906.406 0 0 1-30.788-0.052c-15.933-0.062-28.54-11.481-28.46-25.405l0.004-0.329 0.005-0.392c0.126-8.079-1.065-8.608 6.319-8.608z" fill="#F2EA90"/><path d="M549.51 662.065v16.801c-7.298 0.005-14.599 0.014-21.896 0.021-7.136 0.007-14.268 0.015-21.399 0.015h-0.498v-16.801h0.498c7.133 0 14.264-0.007 21.399-0.014 7.297-0.008 14.598-0.016 21.896-0.022z" fill="#E7BA4A"/><path d="M549.51 662.065v16.801c-7.298 0.005-14.599 0.014-21.896 0.021-7.136 0.007-14.268 0.015-21.399 0.015h-0.498v-16.801h0.498c7.133 0 14.264-0.007 21.399-0.014 7.297-0.008 14.598-0.016 21.896-0.022" fill="#E7BA4A"/><path d="M505.716 662.102v16.801h-0.433c-4.874 0-9.748-0.003-14.621-0.012-5.389-0.009-10.779-0.021-16.167-0.041-15.933-0.062-28.54-11.48-28.46-25.404v-16.801c-0.08 13.924 12.529 25.346 28.46 25.405a8906.406 8906.406 0 0 0 30.788 0.052h0.433z" fill="#E7BA4A"/><path d="M505.716 662.102v16.801h-0.433c-4.874 0-9.748-0.003-14.621-0.012-5.389-0.009-10.779-0.021-16.167-0.041-15.933-0.062-28.54-11.48-28.46-25.404v-16.801c-0.08 13.924 12.529 25.346 28.46 25.405a8906.406 8906.406 0 0 0 30.788 0.052h0.433" fill="#E7BA4A"/><path d="M713.26 392.009c16.351 67.141-7.127 122.851-66.89 167.442-9.898 7.378-19.737 14.805-29.698 22.112-3.396 2.495-4.636 5.388-4.584 9.287 0.232 16.282 0.928 32.614-0.084 48.853-1.823 29.636-25.611 50.588-59.762 51.819-12.646 0.449-25.327 0.671-38.006 0.671-14.946 0-29.892-0.305-44.803-0.89-32.961-1.292-57.587-24.896-57.708-53.548-0.062-15.817-0.161-31.627 0.091-47.436 0.07-4.096-1.279-7.081-4.809-9.718-12.549-9.393-25.189-18.725-37.428-28.422-31.681-25.135-54.261-55.102-61.034-92.358-9.324-51.349 4.022-98.381 40.521-139.681 36.561-41.387 85.479-64.329 145.484-69.356 2.107-0.175 4.133-1.108 6.199-1.694h22.398c2.066 0.585 4.094 1.519 6.198 1.694 91.4 7.514 165.014 63.568 183.915 141.225z m-31.299 59.807c1.193-7.791 1.777-15.43 1.754-22.907-0.115-38.111-15.978-72.129-47.305-101.551-0.563-0.525-1.12-1.043-1.688-1.562-32.879-30.034-77.045-46.159-122.028-46.243-23.596 0.032-46.742 4.244-68.704 12.914a185.191 185.191 0 0 0-3.686 1.499c-56.689 23.815-89.942 63.673-98.624 117.928-1.136 7.1-1.702 14.057-1.691 20.867 0.058 32.812 13.571 62.17 41.761 87.04 13.165 11.609 27.6 22.182 41.854 32.82 12.758 9.525 22.933 19.902 22.947 34.624a34.519 34.519 0 0 1-0.468 5.629c-0.542 3.794 1.575 4.852 5.258 4.915 4.133-0.038 7.597-0.071 11.062-0.092a1324.852 1324.852 0 0 1 17.117 0.001c3.146 0.021 6.291 0.058 9.436 0.107 4.765-0.044 6.117-1.51 6.097-5.352-0.141-33.607-0.03-67.225-0.212-100.833-0.01-2.112-1.28-4.714-2.974-6.241-9.816-8.852-19.97-17.44-29.97-26.144-7.762-6.759-15.614-13.446-23.164-20.378-3.574-3.281-5.327-7.095-5.324-10.962 0.001-2.479 0.725-4.981 2.147-7.377 2.553-4.281 7.41-7.396 13.026-7.586 1.133-0.006 1.632 0.019 2.131 0.068 6.384 1.181 11.353 3.582 14.934 6.524 15.693 12.876 30.924 26.18 46.338 39.344 11.187-9.479 22.356-18.979 33.565-28.449 3.729-3.159 7.196-6.651 11.37-9.298 0.456-0.29 0.919-0.557 1.387-0.803a19.405 19.405 0 0 1 8.729-2.248c8.637 0.159 15.879 5.167 17.212 12.988 0.148 1.011 0.195 1.627 0.195 2.227 0 4.891-2.886 8.836-6.961 12.357-15.17 13.139-30.331 26.283-45.3 39.596-1.721 1.528-3.095 4.105-3.114 6.198-0.184 33.608-0.051 67.227-0.222 100.834-0.021 4.018 1.412 5.459 5.574 5.545 3.511-0.052 6.146-0.081 8.78-0.099 2.075-0.015 4.153-0.021 6.23-0.021 2.339 0 3.59 0.003 4.847 0.006l5.641 0.018c1.795 0.005 3.589 0.012 5.384 0.018l2.155 0.001c1.752 0.003 2.429 0.001 3.107 0 5.995 0 7.577-0.045 7.571-3.333-0.002-0.797-0.096-1.787-0.242-3.013a35.352 35.352 0 0 1-0.261-4.188c-0.012-12.031 6.52-21.326 17.142-29.342 14.485-10.922 29.232-21.632 42.939-33.252 23.674-20.051 39.844-44.04 44.248-72.794M568.643 655.257c6.602-5.412 9.398-12.027 9.42-19.723 0.004-0.247 0-0.498-0.007-0.748-0.141-7.463-0.01-7.463-8.355-7.463h-57.657c-12.315 0-24.632-0.005-36.946-0.005-6.157 0-12.315 0.002-18.472 0.005h-2.411c-0.668-0.003-1.284-0.006-1.847-0.006-7.387 0-6.199 0.528-6.321 8.604l-0.005 0.395-0.005 0.327c-0.08 13.925 12.528 25.347 28.46 25.405 5.39 0.022 10.779 0.033 16.167 0.041 4.874 0.009 9.747 0.011 14.622 0.011h0.931c7.134 0 14.265-0.007 21.399-0.014 7.299-0.008 14.598-0.016 21.896-0.021 7.437 0 13.737-2.373 19.131-6.808" fill="#EFD350"/><path d="M612.537 620.409v16.8c0 6.438-0.134 12.872-0.533 19.291-1.823 29.637-25.611 50.59-59.762 51.82-12.646 0.45-25.327 0.67-38.006 0.67-14.946 0-29.892-0.305-44.803-0.89-32.961-1.292-57.587-24.896-57.708-53.547-0.031-8.026-0.072-16.053-0.072-24.076v-16.8c0 8.023 0.041 16.05 0.072 24.076 0.12 28.65 24.746 52.255 57.708 53.547 14.912 0.585 29.858 0.89 44.803 0.89 12.679 0 25.356-0.22 38.006-0.67 34.149-1.231 57.938-22.185 59.762-51.82 0.399-6.418 0.533-12.853 0.533-19.291z" fill="#E7BA4A"/><path d="M612.537 620.409v16.8c0 6.259-0.125 12.513-0.499 18.752v-16.8c0.374-6.238 0.499-12.493 0.499-18.752M612.037 639.161v16.8l-0.033 0.54c-0.732 11.958-5.046 22.502-12.172 30.907v-16.8c7.126-8.406 11.438-18.949 12.172-30.907l0.033-0.54M599.831 670.608v16.8c-3.437 4.055-7.526 7.61-12.187 10.589v-16.8c4.661-2.979 8.752-6.535 12.187-10.589" fill="#E7BA4A"/><path d="M587.646 681.195v16.8c-3.65 2.331-7.649 4.309-11.959 5.892v-16.8c4.309-1.583 8.308-3.561 11.959-5.892" fill="#E7BA4A"/><path d="M575.688 687.087v16.8c-4.727 1.736-9.823 3-15.236 3.735v-16.8c5.412-0.736 10.509-1.998 15.236-3.735M560.45 690.822v16.8a83.425 83.425 0 0 1-8.208 0.698c-12.646 0.45-25.327 0.67-38.006 0.67-14.946 0-29.892-0.305-44.803-0.89-32.961-1.292-57.587-24.896-57.708-53.547-0.031-8.026-0.072-16.053-0.072-24.076v-16.8c0 8.023 0.041 16.05 0.072 24.076 0.12 28.65 24.746 52.255 57.708 53.547 14.912 0.585 29.858 0.89 44.803 0.89 12.679 0 25.356-0.22 38.006-0.67a83.12 83.12 0 0 0 8.208-0.698" fill="#E7BA4A"/><path d="M614.405 724.054v16.802c0 1.104-0.12 2.257-0.364 3.448-1.259 6.155-6.157 10.38-13.314 11.461-0.736 0.113-1.481 0.28-2.219 0.28-32.056 0.015-64.124 0.068-96.185 0.068-25.557 0-51.101-0.034-76.656-0.147-9.875-0.043-16.197-6.415-16.197-14.379v-16.8c0 7.962 6.322 14.335 16.197 14.379 25.556 0.113 51.1 0.147 76.656 0.147 32.061 0 64.129-0.055 96.185-0.068 0.736 0 1.481-0.167 2.219-0.28 7.155-1.08 12.056-5.307 13.314-11.461 0.246-1.192 0.364-2.345 0.364-3.45z" fill="#E7BA4A"/><path d="M614.405 724.054v16.802c0 0.327-0.011 0.663-0.031 0.999v-16.801c0.022-0.338 0.031-0.672 0.031-1M614.374 725.054v16.801c-0.051 0.794-0.16 1.611-0.331 2.449-0.479 2.332-1.479 4.391-2.929 6.103v-16.8c1.448-1.714 2.45-3.771 2.929-6.103 0.171-0.839 0.28-1.656 0.331-2.45M611.114 733.604v16.801a14.143 14.143 0 0 1-3.188 2.771v-16.8a14.076 14.076 0 0 0 3.188-2.772" fill="#E7BA4A"/><path d="M607.928 736.375v16.8a16.89 16.89 0 0 1-3.22 1.585v-16.8a16.744 16.744 0 0 0 3.22-1.585M604.708 737.96v16.8a20.63 20.63 0 0 1-3.979 1.004c-0.425 0.065-0.853 0.147-1.278 0.205v-16.801c0.427-0.057 0.854-0.141 1.278-0.205a20.395 20.395 0 0 0 3.979-1.003M599.449 739.171v16.8a6.921 6.921 0 0 1-0.94 0.074c-32.054 0.015-64.124 0.068-96.185 0.068-25.556 0-51.101-0.034-76.655-0.147-9.875-0.043-16.197-6.415-16.197-14.379v-16.8c0 7.962 6.322 14.335 16.197 14.379 25.556 0.113 51.1 0.147 76.655 0.147 32.061 0 64.131-0.055 96.185-0.068 0.313-0.002 0.628-0.031 0.94-0.074" fill="#E7BA4A"/><path d="M560.361 709.575c11.692 0 23.385 0.019 35.071 0.075 13.318 0.063 20.746 7.411 18.609 17.854-1.26 6.153-6.158 10.378-13.315 11.46-0.735 0.113-1.48 0.28-2.219 0.28-32.054 0.015-64.124 0.068-96.185 0.068-25.556 0-51.101-0.034-76.655-0.147-11.582-0.051-18.275-8.808-15.615-18.628 1.766-6.469 7.712-10.642 16.45-10.789 8.414-0.13 16.827-0.151 25.244-0.151 2.425 0 4.85 0.001 7.275 0.005a2838.127 2838.127 0 0 0 11.671 0c4.601-0.009 9.201-0.012 13.801-0.012 9.197 0 18.396 0.012 27.59 0.012l7.509 0.003c6.045 0 12.088-0.008 18.134-0.015 7.544-0.008 15.09-0.015 22.635-0.015z" fill="#EFD350"/></svg>
    `
}