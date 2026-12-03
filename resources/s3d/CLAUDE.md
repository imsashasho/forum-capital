# s3d — interactive apartment/villa viewer (frontend)

This is the product: a full-screen, image-sequence-based "flyby" viewer (rotate
around a 3D-rendered building using pre-rendered frames) that lets a visitor drill
down from a general plan → a specific building/flyby → a floor → a single
apartment, with a filter, favourites, contact form, payment calculator, PDF export,
and an optional AI concierge along the way.

**There is a settings reference at [resources/s3d/README.md](README.md)** —
documents the `settings.json` keys actually present in this project's config, with
real examples. **Read that file for "how do I configure X" questions.** This
`CLAUDE.md` instead explains *how the code is put together*, which the README
doesn't cover.

## Origin story (matters for reading the code)

This module was originally built as a **WordPress theme** asset bundle — remnants
are still visible in the live `settings.json` data itself (`images-wp/...` and
`wp-content/themes/3d/...` paths embedded in demo `intro`/`pinsInfo` values) and in
naming (`window.s3dSpinhouse`, `Support/DevbaseCrmService` name, "Spinhouse"-branded
default credentials on the Laravel side). In *this* repo specifically, `git log --
resources/s3d` shows the directory was vendor-imported wholesale from a sibling repo
(`JustM8/3d-laravel`, see the `"fix after designers edits transfer from 3d-laravel"`
commit) and has only had a handful of local patches since (an SCSS tweak, a mobile
unit-page fix). Consequences:
- The frontend calls plain `/api/v1/...` endpoints (Laravel's `routes/api.php` +
  `App\Http\Controllers\Api\*`), already adapted — see
  [app/Modules/ThreeD/CLAUDE.md](../../app/Modules/ThreeD/CLAUDE.md) for that side.
- Several pieces of code call endpoints that don't exist in this Laravel app at all
  (`/api/v1/documentation`, `/exterior`, `/financial-terms`,
  `/construction-progress(-list)`, `/bugtracker/report`) — inherited from wherever
  this was vendored from, all silently caught, not bugs to "fix" blindly.
- Because this is a lightly-patched vendor import rather than code written for this
  app, expect dead/half-wired code (see "Known dead code" below) — don't assume
  every imported/defined-but-unused symbol is a mistake worth cleaning up; check
  whether the sibling project it came from actually uses it before touching it.

## Two eras in one bundle: `s3d/` vs `s3d2/`

- `s3d/` — the original app: the FSM engine, per-page Model/View/Controller
  modules, template-string renderers. Most business logic (filter, favourites,
  flat/floor state, history/URL sync) lives here.
- `s3d2/` — a newer, partially-integrated component/design-system layer:
  header, flyby chrome, audio assistant, panorama/video screens, a reservation
  popup flow (currently dark, see below), payment calculator support. **Not a
  separate build** — `s3d/scripts/index-app.js` imports from both trees side by
  side; for any given piece of UI, check `s3d2` first since it's often the one
  actually mounted, with an `s3d`/non-prefixed equivalent kept around unused.
- Aliases in `vite.config.js`: `@s3d` → `resources/s3d/s3d`, `@s3d2` →
  `resources/s3d/s3d2`, `@static` → `resources/s3d/static`.

## Runtime bootstrap (`s3d/scripts/index-app.js`)

Single entry point, loaded via `@vite('resources/s3d/s3d/scripts/index-app.js')`.
On `DOMContentLoaded`:

1. Device/browser detection → CSS classes on `<html>`.
2. **Config load — this is the part most requests about "the viewer" actually
   touch, so get it right**: `import defaultConfig from '@static/settings.json'`
   (bundled at build time from `resources/s3d/static/settings.json`), then at
   runtime `axios.get(`${window.defaultModulePath}/static/settings.json`)` where
   `defaultModulePath = '/s3d'` — i.e. it fetches the **public, non-Vite-built**
   copy at `public/s3d/static/settings.json`. If that responds with an object, it
   **replaces** the bundled config entirely and becomes `window.externalS3dSettings`
   (read by both `s3d` and `s3d2` — `s3d2/scripts/getConfig.js` checks the same
   global). **This is a different mechanism from some sibling projects on this
   template, which use a root-level `public/project-s3d-settings.json` — in this
   repo the live override file is `public/s3d/static/settings.json`, not that
   path.** See the `s3d-config` skill and [README.md](README.md) for the practical
   "which file do I edit" answer.
3. `i18next` initialized from `@static/language/index.js`, keyed off `<html lang>`.
4. DOM scaffold injected (`Controller`, `Plannings`, `Favourites`, `Filter`, loader,
   `s3d2_menu`, `header_2`) via `insertAdjacentHTML` — no virtual DOM, templates are
   literal template-literal strings re-rendered wholesale on state change.
   **`header.js`/`menu.js` (the "v1" header) are imported but never actually
   rendered** (render call commented out / never invoked) — only `s3d2_menu` +
   `header_2` (from `s3d2/scripts/templates/header/header_2.js`) are live. If you
   need "the header", edit `header_2.js`, not `header.js`.
5. `AppModel` → `AppView` → `AppController` instantiated, `app.init()` awaited,
   `window.s3dSpinhouse = app` (debugging hook — still this name, not renamed) and
   an `s3dSpinhouseLoaded` DOM event fires.
6. A dev-only "Flat/Villa" toggle button (`#toggleButton`, flips
   `Config.flat.viewType` + reloads) is injected unconditionally, but its own
   injected `<style>` sets `display: none` with **no override anywhere in the
   SCSS** — it's permanently invisible, not just "debug scaffolding that might show
   up," unless someone removes the inline style via devtools. Moot anyway: current
   `settings.json` never sets `viewType: "villa"`, and the villa render path looks
   broken regardless (see "Known dead code").
7. `window.s3dAdditionalServices` (interior/area-lot demo data for
   `flatPage/flat.js`'s amenities section) is populated only when
   `/localhost/.test(location.href)` — a dev-only fixture, not a bug if it's absent
   in staging/production.

## Core architecture: Model / View / Controller + FSM

`s3d/scripts/modules/app/{app.model,app.view,app.controller}.js` is the app root.
**`AppModel` (extends a small `EventEmitter`) is the real center of gravity** — it
owns all shared state and nearly all business logic; `AppView`/`AppController` are
thin DOM-event-delegation glue.

- **State streams (RxJS `BehaviorSubject`s, declared in the constructor)**:
  `typeSelectedFlyby$`, `highlightFlybySvgElements$`, `currentFilteredFlatIds$`,
  `currentFilteredFlatIdsAviableStatus$`, `currentFilteredFloorsData$`,
  `hoverData$`, `floorList$`, `favouritesIds$`, `currentPage$`, plus mobile-menu
  state subjects. Feature modules subscribe to these rather than being handed data
  once. `flatList` itself is a plain object, not a stream.
- **`flatList`** — the full apartment dataset, built from `requestGetFlats()`
  (`GET /api/v1/flats` when `window.status` is `'local'`/`'dev'`... in practice
  `window.status` is only ever `'local'` or `'dev'` in this app, see below; falls
  back to a bundled mock JSON or a `mockFlats` constant on empty response). This is
  the in-memory source of truth for every apartment's fields — see the property
  table in `README.md`.
- **The FSM (`modules/fsm.js` + `modules/fsmConfig.js`) is the page router.**
  Actual states (keys of `fsm.js`'s `transitions`): `intro`, `genplan`, `flyby`,
  `plannings`, `flat`, `floor`, `favourites`. Each transition lazily instantiates
  its Model/View/Controller trio the first time it's entered and caches the
  instance on the fsm object itself.
  - `fsmConfig.js` is a **pure lookup table**, not FSM logic — per-state
    desktop/mobile UI-chrome booleans (`filterShow`, `controllerInfoBox`,
    `controllerCompass`, `controllerMenu`, `controllerTabs`, `controllerHelper`,
    `controllerInfrastructure`, `controllerChoose`, `controllerThemeChoose`,
    `preloaderMini`, plus a `wrap` string picking the active DOM block). To change
    "why is the filter button showing on the floor page", edit this table.
  - `fsm.js`'s `dispatch(settings, self, payload, i18n, sliderData, cb)` is the
    actual dispatcher — it runs the matched transition function **bound to
    `self`** (the `AppModel` instance), so methods like `this.changeViewBlock`,
    `this.preloader`, `this.compass` used inside a transition are AppModel methods,
    not FSM methods.
  - **`AppModel.updateFsm(data, nextHistory, sliderData, cb)` is the single entry
    point for all page navigation.** Resolves target state, merges URL params via
    the custom `History` module, fires `'updateFsm'`/`'visit-page'`/
    `'visit-flyby-page'` triggers, closes all open modals, builds a ~40-field
    `config` object (every stream, `history`, `getFlat`, `modalManager`,
    `g_notify`/`g_subscribe_events`, contact/social config, …) and finally calls
    `this.fsm.dispatch(settings, this, config, this.i18n, sliderData, cb)`. If you
    need "everything the current page's controller has access to," this `config`
    object is the complete list.
- **`modalManager` (`s3d/scripts/managers/modalManager.js`)** — a small shared modal/overlay
  registry (`push`, `getModals`, `open`, `closeAll`), imported once into `AppModel`
  and reused by the filter drawer, favourites, mobile menus, contact form, etc.
- **`history.js`** — a hand-rolled `History` class on plain `URLSearchParams` +
  `pushState`/`replaceState` — **not** a router library. It's constructed with a
  reference to `AppModel.updateFsm` and replays browser back/forward via
  `window.onpopstate`.
- **Feature sub-apps**, each its own Model/View/Controller under `modules/{name}/`:
  `filter/`, `flat/` (includes `flat/paymentCalculator/` — see below), `floor/`,
  `favourites/`, `slider/` (the flyby image-sequence player, GSAP/Draggable-driven).

## Data flow from click to pixels

1. User interacts with an SVG polygon / nav button → `AppModel.selectSlideHandler()`
   → `updateFsm()`. `getDataFlybys()` (`GET /api/v1/structure`) supplies the SVG
   structure (polygon id → flat id mapping per flyby/side/keyframe), generated
   server-side from Devbase's `markup3d` via `ThreeDService::getStructure()` — not
   authored by hand here.
2. `slider/` renders the flyby: numbered frame images (`imageUrl` +
   `controlPoint`/`numberSlide` from `settings.json`) scrubbed via GSAP/Draggable,
   SVG polygons overlaid per keyframe for hit-testing/highlighting.
3. Floor/flat drill-down calls `GET /api/v1/floor` (`modules/getFloor.js`) for the
   floor plan image + coordinates, and reads apartment fields straight out of the
   already-loaded `flatList`.
4. `infoBox.js` + `templates/infoBoxes/*` render hover/click popovers — content
   driven by `settings.json`'s `pinsInfo` for infrastructure pins, or the flat
   object for units.

## `s3d2/` layer — what's actually live vs. wired-but-dark

- **`AudioAssistant`** (`modules/AudioAssistant/AudioAssistant.js` +
  `SmartoTours(V3)`) — real and live: an "audio guide" sphere UI, lazy-`import('three')`
  only when needed, persists on/off to `localStorage`. Driven by `settings.json`'s
  `audioAssistant.needToInitialize` + `audioAssistant.files` map.
- **`ReservationBlock`** (`s3d2ReservationBlock`) — fully implemented and imported
  by `flatPage/flat.js`, but its render call is **commented out** there — the whole
  reservation-popup UI (estimate/help/price-dynamics popups) is currently dark on
  the live flat page even though nothing needs deleting to "finish" it; it just
  needs its call site un-commented (plus verifying it still matches the current
  `flat.js` markup) if a reservation flow is wanted.
- **`paymentCalculator`** (`modules/flat/paymentCalculator/paymentCalculator.js`,
  **`s3d/`-side, not `s3d2/`**) — real and live, rendered from `flatPage/flat.js`
  and styled via `main.scss`. Driven by `settings.json`'s `paymentCalculator` block
  (addons, incentives, closing/ownership costs, mortgage defaults, timeline). This
  is a different feature from `ReservationBlock` above — don't conflate them.
- **`PanoramaScreen` / `VideoScreen`** — small, live template renderers gated on
  `config.panorama_view[lang]` / `config.video_view` presence, called from
  `flatPage/flat.js`.
- **`header_2.js`** is the live header (see bootstrap §4). It imports both
  non-prefixed and `s3d2_`-prefixed component variants but **only calls the
  `s3d2_`-prefixed ones** — this "both imported, only the `s3d2_` one used" pattern
  recurs in `templates/common/*` (e.g. `ButtonWithoutIcon.js` vs
  `s3d2_ButtonWithoutIcon.js`). It's not a consistent rule though: the **desktop**
  `templates/FlybyController.js` (non-prefixed) is the one actually live; only its
  *mobile* counterpart is the `s3d2_`-prefixed one
  (`s3d2_MobileFlybyController.js` — plain `MobileFlybyController.js` is fully
  dead). Check call sites in `index-app.js`/`flat.js` per-component rather than
  assuming a naming convention.

## Known dead code (don't "clean up" without checking first — see origin story)

- `s3d/scripts/libs/libs.js` and `s3d/scripts/gulp-modules/libs.js` — both empty
  files, nothing imports `gulp-modules` at all; `scripts/libs`'s only reference
  anywhere is a **stylesheet** `@use` (`s3d2/styles/libs.scss`), not JS. Real
  third-party libs (`gsap`, `jquery`, `lodash`, etc.) are imported as npm packages,
  not from here.
- `s3d2/scripts/api/api.js` — empty file, zero imports.
- `modules/templates/flatPage/villa/*` — a whole alternate "villa" render path
  (`villa.js` etc.), but `FlatModel`'s `htmlMapping.villa` calls `Villa(...)` with a
  single destructured-object argument while `villa.js`'s `Villa` function expects
  **positional** arguments — calling it as currently wired would bind `i18n` to the
  whole object and leave every other param `undefined`. Since `settings.json` never
  sets `viewType: "villa"` in this project, this path is unreachable in practice;
  many of `villa/`'s sub-components are still directly imported and used by the
  *default* `flat.js` template regardless (which itself renders villa-styled
  markup, e.g. `s3d-villa` classes) — so don't assume the whole `villa/` folder is
  unused, only the standalone `Villa()` render path via the toggle is.
- `main_v2.scss`'s `components/sovereign/*` partials (hero, stats-bar,
  all-residences, amenities-section, demo-video, neighborhood, developer-section,
  construction-feed, intl-buyer-hub, lifestyle-matcher) — no blade view or JS
  anywhere references a "sovereign" class; orphaned marketing-landing styles with
  no corresponding markup in this app.
- `modules/history.js`'s `Object.fromEntries` polyfill and a couple of
  `status === "prod"` branches in `app.model.js` are effectively unreachable —
  `window.status` (`index-app.js`) is only ever computed as `'local'` or `'dev'` in
  this app.

## Directory map (what lives where)

```
s3d/
  scripts/
    index-app.js                 entry: bootstrap, config load, DOM scaffold, AppModel wiring
    modules/
      app/                        app.model.js / app.view.js / app.controller.js — app root
      aiChatBridge.js              public contract for public/modules/ai-agent/*
                                   (the AI chat widget) — see AI_CHAT_BRIDGE.md
      fsm.js, fsmConfig.js        page state machine + per-state UI-chrome visibility table
      history.js                  URL <-> FSM state sync (custom, not a router lib)
      filter/, flat/ (incl. paymentCalculator/), floor/,
      favourites/, slider/        per-feature Model/View/Controller triplets
      infoBox.js, infoBox-hover-active.js   hover/click popover system
      errors/index.js             AppError/AppNetworkError/AppUrlError/AppContentError/
                                   AppFloorContentError/NetworkError hierarchy + CustomError factory
      catchers/index.js           Catcher(handlers) — matches thrown error to handler by instanceof
      errorPopup.js, sendError.js user-facing error popups + telemetry beacon
      helpers/triggers.js         dispatchTrigger() — the analytics CustomEvent emitter
      templates/                  pure render-to-HTML-string functions, grouped by page:
        flatPage/                 apartment page (flat.js is what's actually rendered;
                                   flatPage/villa/ is unreachable via the toggle, see above)
        floorPage/, planningsPage/, infoBoxes/, filter/, header/ (header.js/menu.js unused —
        controller/, loaders/     see bootstrap), controller/, loaders/
      intro/                      standalone React (JSX) marketing landing page —
                                   NOT part of the FSM viewer
    managers/modalManager.js      shared modal/overlay stack
    features/                    dragScroll.js, share.js, hideElementsOnPages.js,
                                   showElementsOnPage.js — small DOM utilities
    libs/, gulp-modules/         dead legacy build tooling, not used by Vite (see above)
  svg-sprite/                   source icons for the inline SVG sprite (vite-plugin-svg-icons)
  styles/                       SCSS; entries main.scss + main_v2.scss (both loaded together,
                                 both live here even though main_v2.scss mostly @uses s3d2/styles);
                                 theme vars in styles/assets/vars.scss (legacy "v1" palette,
                                 gradually superseded by s3d2 design tokens);
                                 components/sovereign/* (hero, stats-bar, all-residences, etc.)
                                 is orphaned — no blade view or JS references a "sovereign" class

s3d2/
  scripts/
    api/api.js                   empty/dead
    constants.js, getConfig.js   small constants + the window.externalS3dSettings-or-bundled
                                   config resolver (mirrors index-app.js's own logic)
    helpers/helpers_s3d2.js      isDesktop/isMobile/isInIframe/numberWithCommas/showOn etc.,
                                   used by both s3d and s3d2 templates
    features/flat/priceHistoryGraphic.js, features/html-zoom.js
    modules/
      AudioAssistant/             live (see above)
      PanoramaScreen/, VideoScreen/  live (see above)
      ReservationBlock/           wired, currently dark — render call commented out in flat.js
    templates/                   v2 component library: header_2 (live), FlybyController
                                   (desktop, live) / s3d2_MobileFlybyController (mobile, live —
                                   plain MobileFlybyController.js, also here, is dead),
                                   common/ (many old+s3d2_-prefixed pairs, check call sites),
                                   components/, flat/, floor/, flyby/, form/
  styles/                        globals/ (theme_vars.scss, s3d2_theme_vars_brand/_light.scss, …),
                                 templates/ (per-component SCSS), libs.scss

static/
  settings.json                 bundled default config (build-time fallback only —
                                 see the s3d-config skill for the real, live file)
  language/{en,es,he,pt,uk,uz,zh}.json + index.js   i18next resource bundles, all 7 registered
```

## Analytics & errors

- `dispatchTrigger(name, detail)` (`modules/helpers/triggers.js`) fires plain
  `window` `CustomEvent`s (`'updateFsm'`, `'visit-page'`, `'visit-flyby-page'`,
  `'flats-loaded'`, `'load-svg-structure'`, `'module-error'`, `'s3dSpinhouseLoaded'`,
  etc.) — add new user-facing actions this way so downstream analytics keeps
  working.
- `modules/errors/index.js` defines the error hierarchy: `AppError extends Error`;
  `AppContentError`/`AppNetworkError`/`AppFloorContentError`/`AppUrlError` all
  `extends AppError`; `NetworkError` is a **sibling** of `AppError`, not a subclass
  of it. `modules/catchers/index.js`'s `Catcher(handlers)` matches a thrown
  instance to a handler by `instanceof` and calls its callback, rethrowing if
  unmatched — this is what `index-app.js`'s top-level `init()` try/catch uses to
  map each error type to a translated `errorPopup` message plus a `sendError`
  telemetry beacon. Throw the specific subclass that matches the failure so the
  user gets the right message/redirect behavior.

## AI concierge widget (frontend half)

Static, non-Vite-built files under `public/modules/ai-agent/` (`script.js`,
`chat-ui.js`, `wake-word.js`, `sphere-toggle.js`, `ui-helpers.js`, `styles.css`),
included directly from `resources/views/three-d/index.blade.php` (plus a CDN
`three.min.js`). See
[app/Modules/ThreeD/CLAUDE.md](../../app/Modules/ThreeD/CLAUDE.md)'s "AI Concierge"
section for the backend contract. Edit these files directly on disk — there's no
build step for them.

**The widget has no i18n of its own** — every label it renders goes through
`ui-helpers.js`'s `aiChatT(key, fallback, params)`, which resolves
`aiChat.<key>` out of *this* app's language bundle
(`static/language/{locale}.json`) via `S3DAiBridge.t()`. So a new chat string
means a new `aiChat.*` key in `en.json`/`uk.json` (and a rebuild — the bundles
are Vite imports, there is no runtime override for them, unlike
`settings.json`). The `fallback` argument is the English source text and is what
renders for a locale with no `aiChat` block (`es/he/pt/uz/zh` currently) or when
the s3d app failed to boot. Placeholders are **single**-braced (`{count}`) and
substituted in `aiChatT`, because i18next's own `{{name}}` interpolation would
consume them first and the fallback path has none. What Blade renders (input
placeholder, aria-labels, the header subtitle) is separate and lives in
`lang/{locale}/three_d.php` instead.

**`window.S3DAiBridge` is the only thing this widget is allowed to touch on the
s3d side — never `window.s3dSpinhouse` directly.** `modules/aiChatBridge.js`
(instantiated in `index-app.js` right after `window.s3dSpinhouse = app`, so it's
part of this app's normal Vite bundle, not the static widget) is a small,
deliberately public class wrapping `AppModel`/`FilterModel`/the DOM selectors that
are otherwise s3d-internal — navigation (`goToFlyby`, `goToFloor`, `goToFlat`,
`goToPlanningsList`, `showFlatOnMasterplan`, `goToFlybyForFlatIds` — the
multi-building "which flyby has the most matching flats" logic), flyby view
control (`rotateFlyby`, `switchFlybySide`, `spinFlyby`), filter
(`applyFilter`/`resetFilter`), read-only data getters, and a few off-flyby DOM
actions (`prefillContactForm`, `openGallery`, `scrollToSection`). Full method list
and the reasoning behind this boundary:
[resources/s3d/AI_CHAT_BRIDGE.md](AI_CHAT_BRIDGE.md) and
[ai-chat-upgrade-plan/03-decoupling-architecture.md](../../ai-chat-upgrade-plan/03-decoupling-architecture.md).
`window.s3dSpinhouse` itself is untouched by this — it's still the same debug hook
described above, just no longer the AI chat's contract. **Rule for any new AI-chat
capability**: add a method to `AiChatBridge` first, then call it from
`public/modules/ai-agent/script.js` — never add a new direct `window.s3dSpinhouse.*`
reference to that file.

The chat can also follow and drive a **virtual tour** (`SmartoToursV3`) — see
[AI_CHAT_BRIDGE.md](AI_CHAT_BRIDGE.md)'s "Virtual tours" section. The seam is
`s3d2/scripts/modules/AudioAssistant/SmartoToursV3/tourRegistry.js`: the tour
registers itself in `init()` and unregisters in `destroy()`, so the two mount
sites (`FlatModel.initSmartoToursV3()`, `Popup_SmartoToursV3`) only pass a
`config.meta` describing what they opened, and a third mount site would be
covered for free. Before it, both kept their instance in a local `const` and a
running tour was unreachable from anywhere else.

`spinFlyby`'s step interval is a fixed estimate (not tied to each flyby's actual
per-step animation duration, which lives inside the `SliderModel` instance the
bridge deliberately doesn't reach into) — verify/tune it in a real browser per
project if you touch it, it hasn't been checked against a live flyby.

## Build in this app (differs from generic/WordPress deployment instructions)

See the `s3d-build` skill for the actual commands. In short: `vite.config.js` lives
at the **repo root**, wired through `laravel-vite-plugin` alongside the normal
Laravel entries, `base: '/s3d'` + custom `rollupOptions.output` land assets under
`public/build/assets/s3d/...`. Static runtime assets (flyby frame images, fonts,
mock JSON, **and the live `settings.json` override**) live directly under
`public/s3d/...`, outside the Vite pipeline.

## Common tasks — where to look

| Task | Where |
| --- | --- |
| Any `settings.json`-driven behavior (flybys, filter fields, infoboxes, currency, contacts, payment calculator, audio guide…) | [README.md](README.md) + `s3d-config` skill |
| Change what UI chrome shows on a given page/state | `modules/fsmConfig.js` |
| Change page-navigation/routing logic itself | `modules/app/app.model.js` (`updateFsm`), `modules/fsm.js` |
| Add/modify an apartment field | `resources/s3d/README.md` property table **and** `ThreeDService::getFlats()` in the Laravel module — both must agree |
| Add a new analytics event | `dispatchTrigger()`, document it alongside the others in `helpers/triggers.js` call sites |
| Tell a driveable `SmartoToursV3` tour url from an opaque iframe one | `helpers/helpers.js`'s `isSmartoTourV3Url()` — used by `app.model.js`'s click handler, the flat page template and `aiChatBridge`; don't re-inline the regex |
| Reach the virtual tour that's currently on screen | `s3d2/.../SmartoToursV3/tourRegistry.js`'s `getActiveTour()` — never a module-level global; both mount sites keep the instance private |
| Add a new AI-chat capability (new intent needs to control the viewer) | `modules/aiChatBridge.js` — add the method there first, then call it from `public/modules/ai-agent/script.js`; see AI_CHAT_BRIDGE.md |
| Change the flat page layout | `modules/templates/flatPage/flat.js` (the villa variant is unreachable, see above) |
| Change header/nav | `s3d2/scripts/templates/header/header_2.js` |
| Add a UI translation string | `static/language/{locale}.json`, referenced via `i18n.t('...')` |
| Turn the reservation popup flow back on | un-comment the `s3d2ReservationBlock(...)` call in `modules/templates/flatPage/flat.js` |
| Payment calculator behavior/defaults | `modules/flat/paymentCalculator/paymentCalculator.js` + `settings.json`'s `paymentCalculator` block |
| 360°/audio tour embeds | `s3d2/scripts/modules/AudioAssistant/SmartoTours*.js` |
| Marketing "intro" landing page (separate from the viewer) | `modules/intro/` — **content is config, not code**: `settings.json` → `intro.landing` (see README.md); `components_v3/defaultData_v3.js` is placeholders only, `components_v3/introConfig.js` does the locale/merge/token resolution |
