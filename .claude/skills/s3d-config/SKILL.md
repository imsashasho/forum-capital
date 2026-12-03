---
name: s3d-config
description: Change the 3D apartment viewer's behavior (flybys, filter fields, infoboxes, currency, contacts, payment calculator, audio guide, translations, analytics) via settings.json without touching JS logic. Use when asked to configure/adjust the s3d module rather than change its code.
---

# Configuring the s3d viewer via `settings.json`

Most requests about the 3D viewer ("add a flyby", "add a filter", "change the
manager's phone number", "hide prices", "add a language") are **config changes**,
not code changes. [resources/s3d/README.md](../../../resources/s3d/README.md) is
the reference for every key present in this project's config (with real examples)
— this skill tells you *which file to edit* and *how to verify it took effect*.

## Which file actually wins at runtime

There are **two** settings files, and they are not interchangeable:

1. `resources/s3d/static/settings.json` — the bundled default, compiled into the
   JS bundle at build time (imported as `@static/settings.json`, aliased in
   `vite.config.js`). This is a **fallback only**.
2. `public/s3d/static/settings.json` — fetched at runtime via
   `axios.get(`${window.defaultModulePath}/static/settings.json`)` in
   `resources/s3d/s3d/scripts/index-app.js`'s `init()`, where
   `window.defaultModulePath` is baked to `/s3d`. **If this file exists and parses
   as an object, it completely replaces the bundled config** (not merged —
   replaced) and becomes `window.externalS3dSettings` (also read by
   `s3d2/scripts/getConfig.js`).

   **Do not confuse this with `public/project-s3d-settings.json`** — some sibling
   projects built from the same template use that root-level path instead; **this
   repo's live override file is `public/s3d/static/settings.json`**. Check which
   one actually exists on disk before editing if you're ever unsure which project
   you're in.

`resources/s3d/static/settings.json` is what a fresh checkout falls back to
before anything is copied into `public/`; `public/s3d/static/settings.json` is
the live one actually being served. **Edit `public/s3d/static/settings.json`
for real changes**, and keep `resources/s3d/static/settings.json` roughly in
sync so a fresh dev setup without the public copy still looks sane. If in
doubt which one is in effect, check `window.externalS3dSettings` in the
browser console on the `/3d` page — if it's set (non-`undefined`), the public
file won.

**As of this writing, `public/s3d/static/settings.json`'s content is
demo/fixture data, not a real client's config** — confirmed while building the
AI-agent knowledge base
([ai-chat-upgrade-plan/07-knowledge-base-draft.md](../../../ai-chat-upgrade-plan/07-knowledge-base-draft.md)
§7.1): it mixes lorem-ipsum text, a Palm Beach Shores intro-landing address, a
`flat_description_2` share-link pointing at a real third-party listing on
`dorapuig.com` (Fisher Island, Miami), `manager_info`/`g_contacts` with
literal placeholder values (`+1888888888`, `email@cloude.com`) *and* a
separate Vinnytsia address+email, and a Google Maps embed pointing at yet a
third place (Fisher Island again). Don't treat any single value in the live
file as "probably real, just tweak it" — check the actual project's content
before editing, and expect to replace whole blocks rather than adjust them.

Both files are plain JSON — no build step needed after editing
`public/s3d/static/settings.json` (it's fetched at request time); editing
`resources/s3d/static/settings.json` **does** require a rebuild (`npm run build`)
since it's bundled — see the `s3d-build` skill.

## How to make a change safely

1. Find the relevant section in [resources/s3d/README.md](../../../resources/s3d/README.md)
   (currency/languages, flyby config shape, filter ranges/checkboxes, `pinsInfo`,
   FAQ, manager info, contacts, payment calculator, audio assistant, unit statuses,
   etc.), and confirm the key you're changing actually exists in the *live* file
   (`public/s3d/static/settings.json`) — don't assume the shape from the README
   alone, this project's config may have grown/diverged since it was written.
2. Edit the **same key** in both settings files if it's a durable change (public
   override for immediate effect, bundled static as the new fallback default) — or
   just the public one for a quick/temporary tweak.
3. Validate the JSON (it's hand-edited, easy to break with a trailing comma — this
   is not JSON5; this file already has several human-readable `"{key}_faq"`
   sibling keys used as inline comments, which is fine and intentional — see
   [resources/s3d/README.md](../../../resources/s3d/README.md)'s note on that
   convention, don't mistake them for real config or delete them as "unused"). A
   broken file here means `axios.get` still "succeeds" with invalid-shaped data or
   the request fails silently and the bundled fallback is used instead — check the
   browser console for parse errors.
4. Reload `/3d` (as `http://localhost` if you want the mock-data path — see the
   `s3d-build` skill's `window.status` gotcha — or your normal local domain for the
   live-API path) and verify:
   - New/changed flybys: confirm `imageUrl`/`sd_imageUrl` folders actually exist
     under `public/s3d/images/flyby/...` (or wherever the path points) — a missing
     image folder fails silently as blank frames, not an error popup.
   - New filter fields: confirm the referenced flat property
     (`paramaterByWhatWillBeFilter` — yes, that's the real, misspelled key name)
     actually exists on the flat objects returned by `/api/v1/flats` — cross-check
     against [resources/s3d/README.md](../../../resources/s3d/README.md)'s
     apartment-object field list and
     [app/Modules/ThreeD/CLAUDE.md](../../../app/Modules/ThreeD/CLAUDE.md) /
     `ThreeDService::getFlats()` if it's a custom/CRM-sourced field.
   - i18n-keyed text (FAQ, manager info per-locale, filter titles that end in
     `_i18n`): confirm the key exists in
     `resources/s3d/static/language/{locale}.json` for every locale the site
     supports (currently `en`, `es`, `he`, `pt`, `uk`, `uz`, `zh` are all
     registered in `static/language/index.js`, though `languages` in
     `settings.json` controls which are actually offered in the UI switcher).

## Common recipes (see resources/s3d/README.md section names)

- **Add a flyby**: add a `flyby.{n}.{outside|inside}` block with `imageUrl`,
  `numberSlide`, `controlPoint`, `activeSlide`. Also check
  `assotiated_flat_builds_with_flybys` and `flyby_finish_dates` if the new flyby
  should show flat counts / completion date labels on the genplan.
- **Add/adjust a filter field**: add to `filter.checkboxes` (checkbox) or
  `filter.ranges` (range slider) — `name`/`paramaterByWhatWillBeFilter` must match
  a real key on the flat object (see the property table in
  [resources/s3d/README.md](../../../resources/s3d/README.md)).
- **Change currency / add a currency switcher**: `currency_label`/`currency_value`
  (+ `currency_list` for a switcher — currently empty in this project) — the
  currency code flows through to `/api/v1/flats?currency=...` →
  `ThreeDService::getFlats()` (supports `UAH`/`USD`/`EUR`/`GEL` symbols out of the
  box; other codes fall back to showing the raw code as the symbol).
- **Manager card / contacts / social links**: `manager_info`, `g_contacts`,
  `social_media_links` — per-locale text uses `{en, uk, ...}` objects; an empty
  string in `social_media_links`/`manager_info.socials` hides that icon.
- **Infrastructure pins**: `pinsInfo.{key}` — `key` must match the polygon's
  `filter_type`/id in the SVG markup that Devbase provides (see
  `ThreeDService::getStructure()`), not something you invent freely.
- **Hide prices globally**: `show_prices: false` (documented as taking priority
  over any other price-related setting).
- **Landing (intro) page copy/imagery**: `intro.landing.*` — every section of the
  React landing (`view_type: "landing"`) is driven from there: `hero`, `intro`,
  `stats`, `residences`, `features`, `designQuote`, `amenities`, `explore`,
  `location`, `team`, `register`, `stickyCta`, `footer` + the `presentation` /
  `factSheet` / `disclaimer` / `map` modals. Any text can be a plain string or a
  `{en, uk, …}` object (locale set is free-form), strings support the
  `{unitsCount}`/`{minPrice}`/`{minBedrooms}`/`{maxBedrooms}`/`{projectName}`/`{year}`
  tokens, and `imagesBase` prefixes bare image filenames. Card arrays merge by
  index and take their length from the config. **Button/placeholder/validation copy
  of the forms is intentionally *not* here** — it lives in
  `static/language/{locale}.json` under `intro.*`. Full key reference:
  [resources/s3d/README.md](../../../resources/s3d/README.md) → `intro.landing`;
  a filled-in 4-language sample to copy from:
  `resources/s3d/examples/intro-landing.example.json` (never loaded at runtime).
  `defaultData_v3.js` holds placeholder fallbacks only — **don't add project
  content there**, it's the thing this config replaced.
- **Payment calculator defaults/add-ons**: `paymentCalculator.{addons,incentives,
  closingCosts,ownershipCosts,mortgage,timeline,contacts}` — see the dedicated
  section in [resources/s3d/README.md](../../../resources/s3d/README.md). This is
  a different feature from `flat.payment_list` (a static milestone timeline shown
  on the flat page) — don't conflate the two when asked to "change the payment
  info."
- **Audio assistant**: `audioAssistant.needToInitialize` +
  `audioAssistant.files.{genplan_N | flyby_N_side_N_keyframe | pagename}` → mp3 URL
  (files live under `public/s3d/static/...`, same as the settings override — not
  through Vite).
- **Turn on documentation/exterior/financial-terms/construction-progress
  sections**: their `hide*` flags are `true` in this project specifically because
  the backend routes those sections call don't exist yet in this Laravel app (see
  the `s3d-build` skill) — flipping the flag alone won't make real data appear,
  only reveal an empty/erroring section on non-`localhost` hosts.
- **Add a UI language**: add the locale's JSON to
  `resources/s3d/static/language/` + register it in `static/language/index.js`,
  then add it to `languages` in `settings.json`. This is a code change (new file),
  not just config — pair it with the `s3d-build` skill if the bundled language
  list needs rebuilding.

## Don't

- Don't assume editing only `resources/s3d/static/settings.json` changes
  production behavior — check `public/s3d/static/settings.json` first, that's the
  one actually live.
- Don't invent new top-level settings keys without checking whether the JS
  actually reads them (`grep -r "config\." resources/s3d/s3d/scripts
  resources/s3d/s3d2/scripts`) — unused keys silently do nothing.
- Don't delete a `"{key}_faq"` sibling key as dead data — it's an intentional
  inline-documentation convention in this file, not leftover cruft.
