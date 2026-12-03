(function () {
    'use strict';

    if (window.__threeDAnalyticsTrackerLoaded) return;
    window.__threeDAnalyticsTrackerLoaded = true;

    // Поважаємо приватність користувача
    if (navigator.doNotTrack === '1' || window.doNotTrack === '1') return;

    var script = document.currentScript || document.querySelector('script[data-3d-analytics-tracker]');

    var eventEndpoint = (script && script.dataset.eventEndpoint) || '/api/v1/analytics/event';
    var csrfTokenTag = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfTokenTag ? csrfTokenTag.getAttribute('content') : '';

    var SESSION_KEY = 'analytics_3d_session_id';
    var UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utmgclid', 'clientId'];

    var startedAt = Date.now();

    function getCookie(name) {
        var m = document.cookie.match('(^|;)\\s*' + name + '=([^;]+)');
        return m ? decodeURIComponent(m.pop()) : '';
    }

    function setCookie(name, value) {
        var d = new Date();
        d.setTime(d.getTime() + 30 * 24 * 60 * 60 * 1000);
        document.cookie = name + '=' + encodeURIComponent(value) + ';expires=' + d.toUTCString() + ';path=/;SameSite=Lax';
    }

    function randomSessionId() {
        if (window.crypto && window.crypto.randomUUID) return window.crypto.randomUUID();
        return 's-' + Math.random().toString(16).slice(2) + Date.now().toString(16);
    }

    function getSessionId() {
        var sid = localStorage.getItem(SESSION_KEY) || getCookie(SESSION_KEY);
        if (!sid) {
            sid = randomSessionId();
            localStorage.setItem(SESSION_KEY, sid);
            setCookie(SESSION_KEY, sid);
        }
        return sid;
    }

    function captureUtmFromQuery() {
        var params = new URLSearchParams(window.location.search);
        UTM_KEYS.forEach(function (key) {
            var value = params.get(key);
            if (!value) return;
            localStorage.setItem(key, value);
            setCookie(key, value);
        });
    }

    function collectUtm() {
        var out = {};
        UTM_KEYS.forEach(function (key) {
            var value = localStorage.getItem(key) || getCookie(key) || '';
            if (value) out[key] = value;
        });
        return out;
    }

    function sendJson(url, body, useBeacon) {
        var json = JSON.stringify(body);
        if (useBeacon && navigator.sendBeacon) {
            var blob = new Blob([json], { type: 'application/json' });
            navigator.sendBeacon(url, blob);
            return;
        }
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: json
        }).catch(function () {});
    }

    function trackEvent(eventName, options) {
        var opts = options || {};
        var utms = collectUtm();
        var payload = {
            event: eventName,
            event_name: eventName,
            object_type: opts.object_type || null,
            object_id: opts.object_id || null,
            session_id: getSessionId(),
            page_url: window.location.href,
            referrer: document.referrer || '',
            locale: document.documentElement.lang || '',
            utm_source: utms.utm_source || null,
            utm_medium: utms.utm_medium || null,
            utm_campaign: utms.utm_campaign || null,
            utm_term: utms.utm_term || null,
            utm_content: utms.utm_content || null,
            duration_ms: Date.now() - startedAt,
            payload: opts.payload || {},
            occurred_at: new Date().toISOString()
        };

        sendJson(eventEndpoint, payload, !!opts.useBeacon);
    }

    function handleClick(event) {
        var target = event.target;
        if (!target || !target.closest) return;

        // Клік на квартиру в списку або на генплані
        var flatTarget = target.closest('.js-s3d-card[data-id], [data-type="flat"][data-id], polygon[data-id]');
        if (flatTarget) {
            trackEvent('flat_click', {
                object_type: 'flat',
                object_id: Number(flatTarget.dataset.id) || null
            });
            return;
        }

        // Клік на завантаження PDF
        if (target.closest('[data-download-pdf], [data-pdf], .js-download-pdf')) {
            trackEvent('pdf_click');
        }
    }

    function handleSubmit(event) {
        var form = event.target;
        if (!form) return;

        if (form.matches('[data-home-contact], [data-form-contact], form') &&
            (form.querySelector('input[name="phone"]') || form.querySelector('input[name="tel"]'))) {
            trackEvent('form_submit', {
                payload: { has_email: !!form.querySelector('input[name="email"]') }
            });
        }
    }

    function handleUpdateFsm(event) {
        var detail = (event && event.detail) || {};
        var type = detail.type || '';

        if (type === 'flat') {
            trackEvent('visit_flat', {
                object_type: 'flat',
                object_id: Number(detail.id) || null,
                payload: detail
            });
        } else if (type === 'floor') {
            trackEvent('visit_floor', {
                object_type: 'floor',
                payload: detail
            });
        } else if (['flyby', 'genplan', 'intro'].indexOf(type) !== -1) {
            trackEvent('visit_flyby', {
                object_type: 'flyby',
                payload: detail
            });
        }
        // Загальний update_fsm видалено, щоб не дублювати visit_flat/floor
    }

    function init() {
        captureUtmFromQuery();

        // Лишаємо тільки початковий вхід. Віртуальні перегляди (virtual_page_view)
        // тепер замінюються на більш точні visit_flat/visit_floor з S3D
        trackEvent('page_view');

        window.addEventListener('click', handleClick, true);
        window.addEventListener('submit', handleSubmit, true);

        // Тільки важливі кастомні івенти
        window.addEventListener('updateFsm', handleUpdateFsm);
        window.addEventListener('successFormSend', function(e) {
            trackEvent('form_success', { payload: (e && e.detail) || {} });
        });
    }

    init();
})();
