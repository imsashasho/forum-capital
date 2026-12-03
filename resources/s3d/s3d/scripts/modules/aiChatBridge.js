import Popup_SmartoToursV3 from './popup/Popup_SmartoToursV3';
import { getActiveTour, onActiveTourChange } from '../../../s3d2/scripts/modules/AudioAssistant/SmartoToursV3/tourRegistry';
import { SMARTO_TOURS_V3_CONTAINER_SELECTOR } from '../../../s3d2/scripts/modules/AudioAssistant/smartoToursSelectors';
import { isSmartoTourV3Url } from './helpers/helpers';
import { numberWithCommas } from '../../../s3d2/scripts/helpers/helpers_s3d2';

/**
 * The only object the AI chat widget (public/modules/ai-agent/*.js, a plain
 * non-Vite static bundle) is allowed to touch on the s3d side. Everything
 * here is a thin, stable wrapper around AppModel/FilterModel/DOM selectors
 * that are otherwise internal to s3d.
 *
 * Rationale and full method-by-method mapping to what the chat used to call
 * directly on `window.s3dSpinhouse`: see
 * ai-chat-upgrade-plan/03-decoupling-architecture.md. Rule going forward: a
 * new chat capability gets a new method here first — public/modules/ai-agent
 * must never reach into `window.s3dSpinhouse`/AppModel internals directly.
 *
 * `window.s3dSpinhouse` itself is unaffected by this class and keeps existing
 * purely as the pre-existing debug hook (resources/s3d/CLAUDE.md) — it is
 * just no longer the AI chat's contract.
 */
class AiChatBridge {
    constructor(app) {
        this.app = app;
        this._spinTimer = null;

        // Cancels an in-flight spinFlyby() on the next real click anywhere on the
        // page — e.g. the visitor manually navigating away mid-spin. isTrusted
        // filters out the spin's own synthetic rotateFlyby() clicks, which also
        // bubble to document, so the spin doesn't cancel itself.
        document.addEventListener('click', (e) => {
            if (!e.isTrusted) return;
            this.stopSpin();
        });
    }

    // --- Navigation ------------------------------------------------------

    goToFlyby({ flyby, side = 'outside', controlPoint, markedFlat } = {}) {
        const payload = { type: 'flyby', flyby, side };
        if (controlPoint !== undefined) payload.controlPoint = controlPoint;
        if (markedFlat !== undefined) payload.markedFlat = markedFlat;
        this.app.updateFsm(payload, true, payload);
    }

    goToGenplan() {
        this.app.updateFsm({ type: 'genplan' });
    }

    goToFloor({ build, section, floor }) {
        this.app.updateFsm({ type: 'floor', build, section, floor });
    }

    goToFlat(id) {
        this.app.updateFsm({ type: 'flat', id });
    }

    goToPlanningsList() {
        this.app.updateFsm({ type: 'plannings' });
    }

    goToFavourites() {
        this.app.updateFsm({ type: 'favourites' });
    }

    goToDefault() {
        this.app.updateFsm({ ...this.app.getParamDefault() });
    }

    highlightFlats(state = true) {
        this.app.highlightFlybySvgElements$.next(!!state);
    }

    setHighlightMode(type) {
        this.app.typeSelectedFlyby$.next(type);
    }

    /**
     * goToFlyby(flat's first specifiedFlyby) + highlightFlats(true) in one
     * call — the "show this apartment on the masterplan" action used from
     * several intents. Returns false (no-op) if the flat has no configured
     * flyby to jump to.
     */
    showFlatOnMasterplan(flatId) {
        const flat = this.app.getFlat(flatId);
        const specifiedFlyby = Array.isArray(flat?.specifiedFlybys) ? flat.specifiedFlybys[0] : null;
        if (!specifiedFlyby) return false;

        this.goToFlyby({
            flyby: specifiedFlyby.flyby,
            side: specifiedFlyby.side,
            controlPoint: specifiedFlyby.controlPoint,
            markedFlat: flatId,
        });
        this.highlightFlats(true);
        return true;
    }

    /** `{flyby, side}` of whichever flyby view is currently on screen, or null. */
    getCurrentFlybyState() {
        const settings = this.app.fsm.settings || {};
        if (settings.type !== 'flyby') return null;
        return { flyby: settings.flyby, side: settings.side };
    }

    /**
     * Steps to the next/prev controlPoint of the currently-mounted flyby by
     * clicking the same nav arrow a visitor would
     * (sliderView.js's global click listener already knows which SliderModel
     * is live and handles invert_arrows/isRotating$ guarding — a no-op if a
     * rotation is already in progress). Deliberately not reaching into the
     * SliderModel instance directly: it's cached under a dynamic
     * `flyby_{n}_{side}` key on the fsm object, not a stable public property.
     */
    rotateFlyby(direction = 'next') {
        const selector = direction === 'prev' ? '.js-s3d__button-left' : '.js-s3d__button-right';
        document.querySelector(selector)?.click();
    }

    /**
     * Switches outside/inside for the currently-mounted flyby, if the other
     * side is actually configured for it. Returns false (no-op) otherwise —
     * callers should tell the user no such view exists rather than stay silent.
     */
    switchFlybySide(side) {
        const current = this.getCurrentFlybyState();
        if (!current || current.side === side) return false;
        const hasSide = !!this.app.config?.flyby?.[current.flyby]?.[side];
        if (!hasSide) return false;
        this.goToFlyby({ flyby: current.flyby, side });
        return true;
    }

    /**
     * "Spin" — steps through every controlPoint of the current flyby once,
     * reusing the same animated next-step transition as rotateFlyby('next').
     * `intervalMs` is a fixed estimate, not tied to each step's actual
     * animation duration (that lives inside the SliderModel instance we
     * deliberately don't reach into) — a too-short interval just silently
     * skips a step (checkDirectionRotate no-ops while mid-rotation) rather
     * than glitching, but tune this per project if steps visibly lag/overlap.
     * Self-terminates after one full loop. Returns false if there's nothing
     * to spin through (not on a flyby, or fewer than 2 controlPoints).
     *
     * Cancels any spin already in progress first — without this, two "spin"
     * requests in a row (e.g. the visitor asking twice) would stack two
     * intervals and double the rotation speed instead of just restarting it.
     */
    spinFlyby({ intervalMs = 2500 } = {}) {
        this.stopSpin();

        const current = this.getCurrentFlybyState();
        if (!current) return false;

        const flybyConfig = this.app.config?.flyby?.[current.flyby]?.[current.side];
        const steps = Array.isArray(flybyConfig?.controlPoint) ? flybyConfig.controlPoint.length : 0;
        if (steps < 2) return false;

        let done = 0;
        this._spinTimer = setInterval(() => {
            this.rotateFlyby('next');
            done += 1;
            if (done >= steps) this.stopSpin();
        }, intervalMs);

        return true;
    }

    /** Cancels an in-progress spinFlyby(), if any. Safe to call unconditionally. */
    stopSpin() {
        if (!this._spinTimer) return;
        clearInterval(this._spinTimer);
        this._spinTimer = null;
    }

    /**
     * Chooses where to land for a set of matched flat ids and highlights
     * them there — see ai-chat-upgrade-plan/05-flyby-interactivity-spec.md
     * §5.1: stay on the current flyby if already viewing one; otherwise the
     * genplan if the flats span multiple buildings and a genplan is
     * configured; otherwise the single building they're all in, or whichever
     * building has the most matches. Returns
     * `{ flyby, side, shownCount, totalCount }` (flyby/side null when landing
     * on genplan, since nothing there is "one building") so callers can tell
     * the user "showing N of M".
     */
    goToFlybyForFlatIds(flatIds) {
        const flats = flatIds.map((id) => this.app.getFlat(id)).filter(Boolean);
        const totalCount = flats.length;
        if (totalCount === 0) return { flyby: null, side: null, shownCount: 0, totalCount: 0 };

        const buildingKeyOf = (flat) => {
            const specifiedFlyby = Array.isArray(flat.specifiedFlybys) ? flat.specifiedFlybys[0] : null;
            return specifiedFlyby ? `${specifiedFlyby.flyby}:${specifiedFlyby.side}` : null;
        };

        const current = this.getCurrentFlybyState();
        if (current) {
            const key = `${current.flyby}:${current.side}`;
            const shownCount = flats.filter((f) => buildingKeyOf(f) === key).length;
            this.highlightFlats(true);
            return { flyby: current.flyby, side: current.side, shownCount, totalCount };
        }

        const countByBuilding = {};
        flats.forEach((f) => {
            const key = buildingKeyOf(f);
            if (!key) return;
            countByBuilding[key] = (countByBuilding[key] || 0) + 1;
        });
        const buildingKeys = Object.keys(countByBuilding);

        if (buildingKeys.length > 1 && !!this.app.config?.genplan) {
            this.app.updateFsm({ type: 'genplan' });
            this.highlightFlats(true);
            return { flyby: null, side: null, shownCount: totalCount, totalCount };
        }

        const bestKey = buildingKeys.sort((a, b) => countByBuilding[b] - countByBuilding[a])[0];
        if (!bestKey) return { flyby: null, side: null, shownCount: 0, totalCount };

        const [flyby, side] = bestKey.split(':');
        this.goToFlyby({ flyby, side });
        this.highlightFlats(true);
        return { flyby, side, shownCount: countByBuilding[bestKey], totalCount };
    }

    // --- Filter ------------------------------------------------------------

    /**
     * Applies `entities` (an intent's filter-shaped fields) to the live
     * filter. `merge: false` (default) resets everything first; `merge: true`
     * layers on top of whatever is already selected — including clearing a
     * stale checkbox key before re-setting it, since re-sending a checkbox
     * filter only adds checked options, it never unchecks stale ones.
     *
     * Returns `{ floorButtonData }` — non-null when `entities.floor` names a
     * single floor (`from === to`) that resolves to a real floor page, for
     * callers that want to offer an "explore this floor" button.
     */
    applyFilter(entities = {}, { merge = false } = {}) {
        if (!merge) {
            this.app.filter.resetFilter();
        }

        const applyValue = (filterKey, filterValue) => {
            if (merge) {
                const fieldConfig = this.app.filter.configProject?.[filterKey];
                if (fieldConfig?.type === 'checkbox' && typeof fieldConfig.elem?.forEach === 'function') {
                    fieldConfig.elem.forEach((el) => { el.checked = false; });
                }
            }
            this.app.filter.changeFilterProgramatically(filterKey, filterValue);
        };

        let floorButtonData = null;

        Object.entries(entities).forEach(([key, value]) => {
            const val = value;
            if (Array.isArray(val)) {
                val.forEach((v, i) => { val[i] = v.toString().toLowerCase(); });
            }

            if (key === 'floor' && val && val.from == val.to) {
                const floorData = this.app.floorList$.value.find((f) => f.floor == val.from);
                if (floorData) {
                    floorButtonData = { build: floorData.build, section: floorData.section, floor: val.floor ?? val.from };
                }
            }

            if (key === 'filter' && typeof val === 'object') {
                Object.entries(val).forEach(([filterKey, filterValue]) => applyValue(filterKey, filterValue));
            } else {
                applyValue(key, val);
            }
        });

        this.app.filter.filterFlatStart();

        return { floorButtonData };
    }

    resetFilter() {
        this.app.filter.resetFilter();
    }

    /**
     * Low-level primitives, for call sites that need to reproduce a specific
     * call order rather than the value-then-run sequence `applyFilter` uses
     * (e.g. matching a pre-existing call order in the AI chat widget).
     */
    setFilterValue(key, value) {
        this.app.filter.changeFilterProgramatically(key, value);
    }

    runFilterFlatStart() {
        this.app.filter.filterFlatStart();
    }

    // --- Reading data (plain, serializable values only) ---------------------

    getFlybysList() {
        return this.app.getFlybysList();
    }

    getInfrastructurePoints() {
        return this.app.getInfrastructurePolygonsList();
    }

    getFlat(id) {
        return this.app.getFlat(id);
    }

    /**
     * One string from the viewer's own i18n bundle (`static/language/*.json`).
     *
     * The chat widget is a non-Vite static bundle and has no i18n of its own —
     * every label it renders is currently hardcoded English. This is the seam
     * that lets it stop being so, starting with the flat cards' buttons.
     * Returns `fallback` (or the key) if the bundle has no such string.
     */
    t(key, fallback = '') {
        const value = this.app.i18n?.t?.(key);
        // i18next echoes the key back when the string is missing.
        return !value || value === key ? (fallback || key) : value;
    }

    /**
     * Card-ready data for a set of flats, for the AI chat's result cards.
     *
     * Returns **formatted, already-localized label strings** rather than raw
     * values, which is a deliberate exception to the "thin wrapper" habit of
     * the getters around it. Presenting a flat is not one rule but five, and
     * all five already live in `templates/card/card.js`: the project-wide
     * `show_prices` switch, the "inquire for pricing" fallback on a missing or
     * zero price, currency symbol before vs. after the number, thousands
     * separators, and the `unit_statuses` lookup for availability. The chat
     * widget is a non-Vite static bundle with no access to `i18n` or to the
     * viewer config, so the alternative is re-implementing all five there and
     * watching them drift. Everything returned is still a plain serializable
     * string/number/boolean, per this class's contract.
     *
     * @returns {Array<{id, number, title, image, status, priceLabel, areaLabel,
     *   floorLabel, roomsLabel, canShowOnMasterplan}>}
     */
    getFlatCards(ids = [], { limit = 4 } = {}) {
        const i18n = this.app.i18n;
        const showPrices = !!this.app.config.show_prices;
        // The raw i18n value carries a leading space (" $t(currency_label)"),
        // which reads as a double gap in a chat bubble — the app's own card
        // interpolates it as-is, here it is trimmed.
        const currency = (i18n.t('Flat.information.priceText') || '').trim();
        const areaUnit = (i18n.t('Flat.information.area_unit') || '').trim();

        const formatPrice = (price) => {
            if (!showPrices) return '';
            if (!price || price === '0') return i18n.t('inquire_for_pricing');
            const amount = numberWithCommas(price);
            // Same branch as templates/card/card.js: a symbol goes in front,
            // a word-like currency after the number.
            return currency === '$' ? `${currency}${amount}` : `${amount} ${currency}`;
        };

        return (Array.isArray(ids) ? ids : [])
            .slice(0, limit)
            .map((id) => this.app.getFlat(id))
            .filter(Boolean)
            .map((flat) => {
                const rooms = flat._rooms ?? flat.rooms;
                // i18next echoes the key back when it is missing, so only ask
                // for a status this project actually defines.
                const hasStatus = flat.sale != null
                    && !!(this.app.unit_statuses || {})[flat.sale];

                return {
                    id: flat.id,
                    number: flat.number ?? '',
                    title: flat.title ?? '',
                    image: flat.img_small || flat.img_big || '',
                    status: hasStatus ? i18n.t(`unit_statuses.${flat.sale}`) : '',
                    priceLabel: formatPrice(flat.price),
                    areaLabel: flat.area
                        ? `${i18n.t('Flat.information.area')}: ${numberWithCommas(flat.area)} ${areaUnit}`.trim()
                        : '',
                    floorLabel: flat.floor != null && flat.floor !== ''
                        ? `${i18n.t('Flat.information.floor')}: ${flat.floor}`
                        : '',
                    roomsLabel: rooms != null && rooms !== ''
                        ? `${i18n.t('Flat.information.rooms')}: ${rooms}`
                        : '',
                    canShowOnMasterplan: Array.isArray(flat.specifiedFlybys)
                        && flat.specifiedFlybys.length > 0,
                };
            });
    }

    getFloorList() {
        return this.app.floorList$.value;
    }

    /** Ids of flats matching the currently-applied filter (after `applyFilter`/`resetFilter`). */
    getFilteredFlatIds() {
        return this.app.currentFilteredFlatIds$.value;
    }

    getPinsInfo() {
        return this.app.config.pinsInfo || {};
    }

    getProjectMapLocation() {
        return this.app.config.project_google_map_location || '';
    }

    getMenuBrochureLink() {
        return this.app.config.menu_brochure_link || '';
    }

    /**
     * The project's sales contact, for the cases where the assistant itself
     * cannot help — it being down is exactly when a phone number matters most.
     * `{tel, email}`; either may be empty. Names/photos are left out: this is
     * for a one-line fallback in an error bubble, not a contact card.
     */
    getManagerContact() {
        const manager = this.app.config?.manager_info || {};
        return {
            tel: manager.tel || '',
            email: manager.email || '',
        };
    }

    /** Whether a flat page is currently mounted (FlatModel instantiated). */
    hasCurrentFlat() {
        return !!this.app.flat;
    }

    /** `{hasBrandsList, hasMaterialsList}` for the currently open flat page, if any. */
    getCurrentFlatUiFlags() {
        const flat = this.app.flat;
        return {
            hasBrandsList: !!(flat && flat.brands_list),
            hasMaterialsList: !!(flat && flat.materials_list),
        };
    }

    /**
     * What the visitor is looking at **and what they have already done by hand**.
     *
     * Used to be `{pageType, flatId?}` only, which left two holes. The model
     * could not see a filter the visitor set through the panel, so §9.2's
     * merge-vs-reset decision was made against the model's own memory — empty
     * for any filter it did not set itself. And the system prompt's Page Context
     * Rules resolved "this one"/"this building"/"same floor" against
     * `markedFlat`/`build`/`floor`, keys the frontend never actually sent.
     *
     * This rides in every message **outside** the cached prompt block, so it is
     * deliberately small: ids, numbers and applied filter values only — no
     * titles, no descriptions, and no filter still sitting at its full range.
     * Each key is derived from the page type that actually owns it rather than
     * read blindly off `fsm.settings`, which merges URL params and can carry a
     * leftover `flyby`/`side` from a previous view.
     */
    getCurrentPageContext() {
        const settings = this.app.fsm?.settings || {};
        const pageType = settings.type;
        const context = { pageType };

        if (pageType === 'flat') {
            context.flatId = settings.id;
            // The flat record is authoritative for where the apartment sits;
            // fsm.settings for a flat page only carries its id.
            const flat = this.app.getFlat(settings.id);
            if (flat) {
                if (flat.build != null) context.build = flat.build;
                if (flat.section != null) context.section = flat.section;
                if (flat.floor != null) context.floor = flat.floor;
            }
        }

        if (pageType === 'floor') {
            if (settings.build != null) context.build = settings.build;
            if (settings.section != null) context.section = settings.section;
            if (settings.floor != null) context.floor = settings.floor;
        }

        const flybyState = this.getCurrentFlybyState();
        if (flybyState) {
            context.flyby = flybyState.flyby;
            context.side = flybyState.side;
        }

        // The flat highlighted on the flyby — "this one". It is a URL param,
        // not part of the FSM payload.
        const markedFlat = this.app.history?.history?.markedFlat;
        if (markedFlat) context.markedFlat = markedFlat;

        const filter = this.getFilterState();
        if (Object.keys(filter).length) context.filter = filter;

        context.matchedCount = (this.app.currentFilteredFlatIds$?.value || []).length;

        const favourites = this.app.favouritesIds$?.value;
        if (Array.isArray(favourites) && favourites.length) {
            context.favouritesCount = favourites.length;
        }

        return context;
    }

    /**
     * The filter criteria the visitor has actually narrowed, read live off the
     * filter panel's own widgets.
     *
     * Only *applied* ones: a range still spanning its full min/max and a
     * checkbox group with nothing ticked mean "not filtered", and sending them
     * would read to the model as a criterion the visitor chose. Shape matches
     * what `applyFilter()` accepts, so a value read here can be sent straight
     * back.
     */
    getFilterState() {
        const config = this.app.filter?.configProject;
        if (!config) return {};

        const state = {};

        Object.entries(config).forEach(([key, param]) => {
            if (param?.type === 'range') {
                const range = param.elem?.result;
                if (!range) return;
                if (range.from > range.min || range.to < range.max) {
                    state[key] = { from: range.from, to: range.to };
                }
                return;
            }

            if (param?.type === 'checkbox' || param?.type === 'option') {
                const checked = [];
                param.elem?.forEach?.((el) => {
                    if (el.checked) checked.push(el.dataset[key]);
                });
                if (checked.length) state[key] = checked;
                return;
            }

            if (param?.type === 'text') {
                const value = (param.elem?.value || '').trim();
                if (value) state[key] = value;
            }
        });

        return state;
    }

    /**
     * An absolute URL that reproduces what the visitor is looking at right now:
     * the current view, the filter they have applied and the flats they saved.
     *
     * The address bar is already accurate — `filterFlatStart()` rewrites the
     * `fil_*` params on every filter change, `FavouritesModel.init()`'s
     * subscription rewrites `favourites` on every save, and
     * `cleanSearchParamsOnPageChange` has dropped whatever does not belong to
     * this page type. What it is not is presentable: `History.createUrl()`
     * builds the query by string concatenation, so every URL the viewer
     * produces opens with a stray `?&`, and clearing the saved flats leaves an
     * empty `favourites=` behind. Harmless in an address bar, but this string
     * is about to be pasted into a messenger by a person.
     *
     * So the URL is round-tripped through `URL` (which normalises both away)
     * and `favourites` is re-read from live state rather than trusted — cheap,
     * and this method is reachable from any page, including ones where the
     * favourites module never mounted.
     */
    getShareableUrl() {
        let url;
        try {
            url = new URL(window.location.href);
        } catch (err) {
            return window.location.href;
        }

        const favourites = this.app.favouritesIds$?.value;
        if (Array.isArray(favourites) && favourites.length) {
            url.searchParams.set('favourites', favourites.join(','));
        } else {
            // The viewer leaves an empty `favourites=` behind once the last
            // saved flat is removed; a shared link should not carry it.
            url.searchParams.delete('favourites');
        }

        return url.toString();
    }

    // --- Off-flyby actions ---------------------------------------------------

    prefillContactForm({ name, phone, email, reason } = {}) {
        if (name) {
            document.querySelectorAll('[name="name"]').forEach((input) => { input.value = name; });
        }
        if (phone) {
            document.querySelectorAll('[name="phone"]').forEach((input) => { input.value = phone; });
        }
        if (email) {
            document.querySelectorAll('[name="email"]').forEach((input) => { input.value = email; });
        }
        // Routed through AppModel (not a raw DOM append) because the contact
        // form's hidden fields are fully rebuilt by AppModel on every page
        // navigation (initForm()'s updateFsm listener) — a hidden input added
        // directly here would get wiped out by the very next click.
        if (typeof this.app.setContactFormReason === 'function') {
            this.app.setContactFormReason(reason || null);
        }
    }

    openGallery() {
        document.querySelector('[data-flat-gallery-fancybox]')?.click();
    }

    scrollToSection(section) {
        const selectors = {
            location: '#map-root',
            brands: '#brands-grid',
            materials: '.materials',
        };
        const selector = selectors[section];
        if (!selector) return;
        document.querySelector(selector)?.scrollIntoView({ behavior: 'smooth' });
    }

    hasShowFlatInFlybyButton() {
        return !!document.querySelector('[data-show-flat-in-flyby]');
    }

    clickShowFlatInFlyby() {
        document.querySelector('[data-show-flat-in-flyby]')?.click();
    }

    // --- Virtual tours (SmartoToursV3) ---------------------------------------
    // Two mount sites exist: the flat page renders its own `3d_tour_v3` inline,
    // and `menu_tours_list` entries open in a `.vr-popup` over whatever is on
    // screen. Both register with `tourRegistry`, so everything below addresses
    // "the tour on screen" without caring which one it is.

    /**
     * Tours this project has configured and the chat is allowed to open, most
     * specific first: the current flat's own tour, then `menu_tours_list`,
     * then infrastructure pins.
     *
     * Deduplicated twice. By url, because a pin and a menu entry routinely
     * point at the same tour. Then by title, because a project can ship two
     * entries under one name that differ only by a deep-linked scene — the
     * chat picks a tour *by name*, so two identically-named entries are not a
     * choice it can make, and once inside, scene navigation covers the
     * difference anyway.
     *
     * @returns {Array<{source: 'flat'|'config'|'pin', title: string, url: string, flatId?: string}>}
     */
    getToursList() {
        const lang = this.app.i18n?.language || 'en';
        const tours = [];

        const context = this.getCurrentPageContext();
        const flat = context.pageType === 'flat' ? this.app.getFlat(context.flatId) : null;
        if (flat && isSmartoTourV3Url(flat['3d_tour_v3'])) {
            tours.push({
                source: 'flat',
                // Needs a name the model and the visitor can both refer to;
                // `title` is a per-project custom Devbase field and is often
                // empty, so fall back to the unit number.
                title: `${flat.title || (flat.number ? `Apartment ${flat.number}` : 'Apartment tour')}`,
                url: flat['3d_tour_v3'],
                flatId: `${flat.id}`,
            });
        }

        const configured = Array.isArray(this.app.config.menu_tours_list) ? this.app.config.menu_tours_list : [];
        configured.forEach((tour) => {
            // Only driveable tours are listed. A url that isn't the tour CMS's
            // JSON endpoint opens as an opaque iframe popup, and offering it
            // here would let the chat promise scene navigation it cannot do.
            if (!tour || !isSmartoTourV3Url(tour.url)) return;
            tours.push({
                source: 'config',
                title: this.resolveTourTitle(tour.title, lang),
                url: tour.url,
            });
        });

        Object.entries(this.getPinsInfo()).forEach(([key, pin]) => {
            if (!pin || !isSmartoTourV3Url(pin.iframe)) return;
            tours.push({
                source: 'pin',
                title: this.resolveTourTitle(pin.title, lang) || key,
                url: pin.iframe,
            });
        });

        const seenUrls = new Set();
        const seenTitles = new Set();

        return tours.filter((tour) => {
            const titleKey = tour.title.trim().replace(/\s+/g, ' ').toLowerCase();
            if (seenUrls.has(tour.url) || (titleKey && seenTitles.has(titleKey))) return false;
            seenUrls.add(tour.url);
            if (titleKey) seenTitles.add(titleKey);
            return true;
        });
    }

    /**
     * `menu_tours_list[].title` / `pinsInfo[].title` are per-locale objects,
     * but a hand-edited `settings.json` may hold a bare string, or only
     * locales this project no longer uses — any name beats rendering an
     * unlabelled button.
     */
    resolveTourTitle(title, lang) {
        if (typeof title === 'string') return title;
        if (!title || typeof title !== 'object') return '';
        return `${title[lang] || title.en || Object.values(title).find(Boolean) || ''}`;
    }

    /**
     * Live state of the tour currently on screen, or null when none is
     * mounted. `scenes` is what the visitor sees in the tour's own nav menu —
     * titles come from the external tour CMS, so callers must match against
     * these rather than invent room names.
     */
    getTourState() {
        const active = getActiveTour();
        if (!active) return null;

        const { instance, meta } = active;
        return {
            source: meta.source || null,
            title: meta.title || '',
            url: meta.url || '',
            flatId: meta.flatId ?? null,
            canClose: typeof meta.close === 'function',
            currentScene: instance.getCurrentScene(),
            // `levelTitle` is only ever set from a project's curated
            // `customFloorTitles`; omitted when absent so the common case
            // doesn't ship a column of nulls to the model.
            scenes: instance.getScenes().map(({ id, title, level, levelTitle }) => (
                levelTitle ? { id, title, level, levelTitle } : { id, title, level }
            )),
        };
    }

    /**
     * Opens a configured tour, resolved from `getToursList()` by title (or by
     * an exact url). The flat's own tour is already mounted inline on its
     * page, so that one is scrolled to rather than stacked a second time in a
     * popup. Returns false when nothing matches — say so, don't stay silent.
     */
    openTour({ title, url, scene } = {}) {
        const tours = this.getToursList();
        const needle = title ? `${title}`.trim().toLowerCase() : '';
        const target = (url && tours.find((tour) => tour.url === url))
            || (needle && (
                tours.find((tour) => tour.title.toLowerCase() === needle)
                || tours.find((tour) => tour.title.toLowerCase().includes(needle))
            ))
            || (url ? { source: 'config', title: `${title || ''}`, url } : null)
            // Nothing named and only one tour exists — "show me the tour" can
            // only mean that one.
            || (!title && !url && tours.length === 1 ? tours[0] : null);

        if (!target) return false;

        const context = this.getCurrentPageContext();
        const isMountedInline = target.source === 'flat'
            && context.pageType === 'flat'
            && `${context.flatId}` === `${target.flatId}`;

        if (isMountedInline) {
            this.scrollToTour();
            if (scene) this.goToTourScene({ scene });
            return true;
        }

        const previous = getActiveTour();
        new Popup_SmartoToursV3(target.url, target.title, '', this.app.i18n).render();

        // A popup tour has to fetch its JSON and boot A-Frame before it can be
        // driven, so "open the pool tour and show me the sauna" waits for the
        // mount it just triggered rather than firing into nothing.
        if (scene) {
            this.whenTourMounted({ replacing: previous?.instance })
                .then((active) => active && active.instance.goToScene(scene));
        }

        return true;
    }

    /**
     * Resolves with `{instance, meta}` once a tour other than `replacing` is
     * mounted, or null on timeout. `replacing` matters because the flat page
     * can already have its own tour mounted when a popup one is opened over
     * it — without it this would resolve instantly with the wrong tour.
     */
    whenTourMounted({ timeoutMs = 15000, replacing = null } = {}) {
        const current = getActiveTour();
        if (current && current.instance !== replacing) return Promise.resolve(current);

        return new Promise((resolve) => {
            let timer = null;
            const unsubscribe = onActiveTourChange((next) => {
                if (!next || next.instance === replacing) return;
                window.clearTimeout(timer);
                unsubscribe();
                resolve(next);
            });
            timer = window.setTimeout(() => {
                unsubscribe();
                resolve(null);
            }, timeoutMs);
        });
    }

    /** Scrolls the flat page's inline tour into view. */
    scrollToTour() {
        const $tour = document.querySelector(SMARTO_TOURS_V3_CONTAINER_SELECTOR);
        if (!$tour) return false;
        $tour.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return true;
    }

    /**
     * Closes the tour on screen, if it's one that can be closed — a popup can,
     * the flat page's inline tour is part of the page and cannot.
     */
    closeTour() {
        const active = getActiveTour();
        if (!active || typeof active.meta.close !== 'function') return false;
        return active.meta.close() !== false;
    }

    /**
     * Switches the mounted tour to a named scene. Async because a panorama
     * that hasn't finished downloading is waited for rather than rejected
     * (see `SmartoToursV3.goToScene`). Resolves false if no tour is mounted or
     * nothing matches `scene`.
     */
    goToTourScene({ scene } = {}) {
        const active = getActiveTour();
        if (!active) return Promise.resolve(false);
        return active.instance.goToScene(scene);
    }

    /** One step through the mounted tour's scene list. */
    stepTourScene(direction = 'next') {
        const active = getActiveTour();
        if (!active) return Promise.resolve(false);
        return active.instance.stepScene(direction);
    }
}

export default AiChatBridge;
