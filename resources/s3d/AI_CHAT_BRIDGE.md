# `AiChatBridge` — the AI chat's contract with the s3d viewer

`resources/s3d/s3d/scripts/modules/aiChatBridge.js`, instantiated once in
`index-app.js` as `window.S3DAiBridge` right after `window.s3dSpinhouse = app`.
This is the **only** thing `public/modules/ai-agent/script.js` (the AI chat
widget — a separate, non-Vite static bundle) is allowed to call on the s3d
side. See [CLAUDE.md](CLAUDE.md)'s "AI concierge widget" section for why this
boundary exists, and
[ai-chat-upgrade-plan/03-decoupling-architecture.md](../../ai-chat-upgrade-plan/03-decoupling-architecture.md)
for the full rationale/history.

**Rule**: a new AI-chat capability gets a new method here first, then gets
called from `script.js`. Never add a new `window.s3dSpinhouse.*` reference to
the AI chat widget.

## Navigation

| Method | What it does |
| --- | --- |
| `goToFlyby({ flyby, side='outside', controlPoint?, markedFlat? })` | Navigate to a flyby/side, optionally jump to a `controlPoint` and mark a flat. |
| `goToGenplan()` | Navigate to the genplan view. |
| `goToFloor({ build, section, floor })` | Navigate to a floor plan page. |
| `goToFlat(id)` | Navigate to an apartment's page. |
| `goToPlanningsList()` | Navigate to the apartment grid/list. |
| `goToFavourites()` | Navigate to favourites/compare. |
| `goToDefault()` | Navigate to the project's default landing state. |
| `highlightFlats(state=true)` | Toggle SVG highlight for the currently-filtered flats on the flyby. |
| `setHighlightMode(type)` | `'flat' \| 'floor'` — what `highlightFlats` highlights. |
| `showFlatOnMasterplan(flatId)` | `goToFlyby` to the flat's first configured flyby + `highlightFlats(true)`, in one call. Returns `false` if the flat has no configured flyby. |
| `getCurrentFlybyState()` | `{flyby, side}` of whatever's on screen, or `null` if not on a flyby. |

## Flyby view control

| Method | What it does |
| --- | --- |
| `rotateFlyby(direction='next')` | One step to the next/prev controlPoint — clicks the same nav arrow a visitor would, so it inherits `isRotating$`/`invert_arrows` handling for free. |
| `switchFlybySide(side)` | Switch outside/inside for the current flyby, only if that side is configured. Returns `false` otherwise. |
| `spinFlyby({intervalMs=2500})` | Auto-steps through every controlPoint of the current flyby once. **`intervalMs` is an untested fixed estimate** — verify/tune per project in a real browser; a too-short interval silently skips a step rather than glitching. Cancels any spin already in progress first, so two `spin` requests in a row restart rather than stack two intervals. |
| `stopSpin()` | Cancels an in-progress `spinFlyby()`, if any. Also called automatically on the next real (`isTrusted`) click anywhere on the page, so a visitor manually navigating away mid-spin doesn't leave it running underneath. Safe to call unconditionally. |
| `goToFlybyForFlatIds(flatIds)` | Picks where to land for a set of matched flats and highlights them there: stays on the current flyby if already on one → genplan if the flats span multiple buildings and a genplan is configured → otherwise the building with the most matches. Returns `{flyby, side, shownCount, totalCount}` (`flyby`/`side` are `null` when it lands on genplan). |

## Filter

| Method | What it does |
| --- | --- |
| `applyFilter(entities, {merge=false})` | Applies filter-shaped entities. `merge:false` resets first; `merge:true` layers on top (and clears stale checkbox state before re-setting it). Returns `{floorButtonData}` — non-null when `entities.floor` names a single floor that resolves to a real floor page. |
| `resetFilter()` | Clears the filter. |
| `setFilterValue(key, value)` / `runFilterFlatStart()` | Low-level primitives for call sites that need to reproduce a specific call order rather than `applyFilter`'s value-then-run sequence. |

## Reading data

Plain, serializable values only — never an RxJS subject or internal model
instance.

| Method | Returns |
| --- | --- |
| `getFlybysList()` | `[{type, flyby?, side?, title}]` |
| `getInfrastructurePoints()` | Pins currently placed on a flyby (id/flyby/side/controlPoint) |
| `getFlat(id?)` | One flat, or the whole flat list if `id` is omitted |
| `getFlatCards(ids, {limit=4})` | Card-ready data for the chat's result cards: `[{id, number, title, image, status, priceLabel, areaLabel, floorLabel, roomsLabel, canShowOnMasterplan}]`. **Returns formatted, already-localized labels**, unlike every other getter here — see below. |
| `t(key, fallback?)` | One string from the viewer's own i18n bundle (`static/language/*.json`); `fallback` (or the key) when it is missing. |
| `getFloorList()` | All floors |
| `getFilteredFlatIds()` | Ids matching the currently-applied filter |
| `getPinsInfo()` | Raw `pinsInfo` config |
| `getProjectMapLocation()` / `getMenuBrochureLink()` | Single config string values |
| `getManagerContact()` | `{tel, email}` from `manager_info` — for the error bubble that appears when the assistant itself is down, which is exactly when a phone number matters. |
| `hasCurrentFlat()` | Whether a flat page is currently mounted |
| `getCurrentFlatUiFlags()` | `{hasBrandsList, hasMaterialsList}` for the open flat |
| `getCurrentPageContext()` | The full snapshot sent with every chat message: `{pageType, flatId?, build?, section?, floor?, flyby?, side?, markedFlat?, filter?, matchedCount, favouritesCount?}`. Each key is derived from the page type that owns it rather than read off `fsm.settings` wholesale — that object merges URL params and can carry a leftover `flyby`/`side` from a previous view. Rides **outside** the cached prompt block, so keep anything added here small. |
| `getFilterState()` | Filter criteria the visitor has actually narrowed, read live off the panel's own widgets. A range at its full min/max and an unticked group are omitted — sending them would read to the model as an applied criterion. Same shape `applyFilter()` accepts. |
| `getShareableUrl()` | Absolute URL reproducing the current view, the applied filter and the saved flats — for the chat's “send myself the link” button and as the `url` on a lead. The address bar is already accurate (the filter rewrites `fil_*` on every change, `FavouritesModel` rewrites `favourites`); what it is not is presentable, because `History.createUrl()` builds the query by concatenation and so always emits a leading `?&`, and leaves an empty `favourites=` behind once the last saved flat is removed. Round-tripping through `URL` drops both. Read it at click/submit time, not at render time. |

## Virtual tours (SmartoToursV3)

360° panorama tours, from two places: the flat page mounts its own
`3d_tour_v3` inline, and `settings.json`'s `menu_tours_list` entries open in a
`.vr-popup` over whatever is on screen. Both register with
`s3d2/scripts/modules/AudioAssistant/SmartoToursV3/tourRegistry.js`, so
everything here addresses "the tour on screen" without caring which it is.

| Method | What it does |
| --- | --- |
| `getToursList()` | `[{source: 'flat'\|'config', title, url, flatId?}]` — the current flat's own tour first, then `menu_tours_list`. Filtered by `isSmartoTourV3Url()`: a url that isn't the tour CMS's JSON endpoint opens as an opaque iframe the chat cannot drive, and listing it would let the chat promise scene navigation it can't deliver. |
| `getTourState()` | `{source, title, url, flatId, canClose, currentScene, scenes}` of the mounted tour, or `null`. `scenes` is `[{id, title, level, levelTitle}]`. |
| `openTour({title?, url?, scene?})` | Opens a tour resolved by title (or exact url). The flat's own tour is already inline on its page, so that one is scrolled to rather than stacked in a second popup. `scene` waits for the mount before switching. Returns `false` if nothing matches. |
| `closeTour()` | Closes the mounted tour if it can be closed — a popup can, the flat page's inline tour cannot. |
| `goToTourScene({scene})` | `Promise<bool>` — switches to a scene by id or title. Async because a panorama that hasn't finished downloading is **waited for**: `SmartoToursV3.changeScene()` refuses one that isn't in `LOADED_SCENES` yet and shows a "still loading" toast, which is fine for a hotspot click and useless for a chat command. |
| `stepTourScene(direction='next')` | `Promise<bool>` — one step through the scene list in the tour's own order. |
| `whenTourMounted({timeoutMs, replacing})` | `Promise<{instance, meta}\|null>`. `replacing` matters when the flat page already has a tour mounted and a popup one is opened over it. |
| `scrollToTour()` | Scrolls the flat page's inline tour into view. |

A programmatic scene change also has to stop the tour's auto-rotation
itself. `startAutoRotation()` only ever cancelled on a `pointerdown` inside
the tour container, and every visitor-driven change involves one — they click
a hotspot or a nav button — so nothing outside had to think about it. Driven
from here there is no such pointerdown, so `changeScene()` now stops it
explicitly and `startAutoRotation()` is idempotent; without both, the old
scene's rAF loop fought the yaw tween and ran forever whenever the new scene's
`autoplay_speed` was `0`.

Scene matching (`SmartoToursV3.findScene`) is title-first, then id, then a
3-character-minimum partial in both directions, then level title. That order and
those guards come from the live data: titles are hand-typed and arrive with
inconsistent spacing (`"Lounge  I"`), ids are short internal slugs (`lob`,
`lg1`, `yrd`) whose casing is inconsistent inside a single tour (`lobby01` next
to `Lobby02`), and one shipped tour has two scenes under the same title.
Matching is case- and whitespace-insensitive, but the scene's **exact** id is
what reaches `changeScene()` — it resolves the panorama through a
case-sensitive CSS id selector.

Scene titles come from the external tour CMS, are single-language per tour url
(`/en/wp-json/...`), and exist **only** client-side — the backend context
never sees them. That's why they ride in `captureLocationContext()`'s `tour`
key per message, the same way `flybysList` does, and why the system prompt
makes the model copy them verbatim rather than invent room names.

## Off-flyby actions

| Method | What it does |
| --- | --- |
| `prefillContactForm({name?, phone?, email?, reason?})` | Fills `[name="..."]` inputs on the contact form; does not open it. `reason` (one of the Escalation tags — `book_tour`/`schedule_call`/`send_documents`/`vip_list` — or omitted for a plain contact request) is routed through `AppModel.setContactFormReason()` as a hidden `reason` field, not appended directly to the DOM — see the comment on `AppModel.aiChatContactReason` for why. |
| `openGallery()` | Clicks the flat gallery trigger. |
| `scrollToSection(section)` | `'location' \| 'brands' \| 'materials'` — scrolls to the matching page section. |
| `hasShowFlatInFlybyButton()` / `clickShowFlatInFlyby()` | Existence check + click for the "show on masterplan" trigger on a flat page. |

## What's deliberately *not* here

- Free-angle camera control, lighting changes — this viewer is a finite
  image-sequence flyby, not a live 3D scene. See
  [ai-chat-upgrade-plan/02-command-coverage-matrix.md](../../ai-chat-upgrade-plan/02-command-coverage-matrix.md).
- Camera/zoom control, finish-variant (texture) switching and the floor-plan
  overlay **inside** a tour: `SmartoToursV3` has the primitives
  (`startAutoRotation`/`setCameraYaw`/`initZoomSlider`,
  `tour_v2_premises_textures`, `handleFlatPlanImage`) but no bridge method
  wraps them yet — scene navigation was the agreed first slice.
