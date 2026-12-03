# s3d viewer — `settings.json` reference

Practical reference for the keys actually present in **this project's**
`settings.json`, with real examples from the live file. For *how the code reads
this file* (which copy wins at runtime, build vs. no-build), see
[CLAUDE.md](CLAUDE.md) and the `s3d-config` skill — this file is just "what does
each key mean and what's a valid value."

**Which file to read/edit**: there are two copies on disk —
`resources/s3d/static/settings.json` (bundled default, requires a rebuild to take
effect) and `public/s3d/static/settings.json` (fetched at runtime, wins over the
bundled one if present — **this is the live one for local/staging/production**).
Keep both roughly in sync; see the `s3d-config` skill for the full workflow.

**Inline documentation convention**: this file uses a homegrown pattern where a
`"{key}_faq"` sibling key holds a human-readable note about valid values for
`{key}` (e.g. `"viewType_faq": "viewType може бути двох видів: flat або villa"`,
`"verticalAlig_faq": "top || center || bottom"`). These `_faq` keys are not read by
any code — they're just comments smuggled into JSON. Leave them (or add new ones)
when a key's valid values aren't obvious; don't treat them as dead data to prune.

## Global/display flags (top level)

- `SLIDER_MOBILE_FINGER_SWIPE` (bool) — global default for finger-swipe rotation on
  mobile; overridable per-flyby (see below).
- `currency_label` (e.g. `"$"`) / `currency_value` (e.g. `"USD"`) — symbol and code
  shown for prices. `currency_list` (array, currently empty here) would drive a
  currency switcher if populated — the code flows the selected value through to
  `/api/v1/flats?currency=...` → `ThreeDService::getFlats()`.
- `languages` (slash-or-plain string, e.g. `"en"`) — which locale JSONs are offered
  in the UI language switcher; must match files under `static/language/`.
- `show_prices` (bool) — hides all price display when `false`; documented in the
  Laravel-side `CLAUDE.md` as taking priority over other price-related settings.
- `show_phoneNumber` (string) — a phone number literal shown in the header/contacts.
- `hideConstructionProgress` / `hideDocumentation` / `hideExterior` /
  `hideFinancialTerms` (bools) — toggle UI sections whose backing endpoints
  (`/api/v1/construction-progress(-list)`, `/documentation`, `/exterior`,
  `/financial-terms`) don't currently exist in this Laravel app (see
  [CLAUDE.md](CLAUDE.md)) — keep these `true` unless those routes are implemented.
- `hide_s3dFlybySideChooser` (bool) — hides the outside/inside flyby-side switch.
- `show_smarto_logo` (bool) — toggles a vendor logo/watermark.

## `header` / branding / links

- `header.logo`, `slider_scale_container_logo`, `menu_top_img` — image paths (served
  from `public/s3d/images/...`, **not** through the Vite pipeline — see the
  `s3d-build` skill for why static assets live under `public/s3d/`).
- `menu_brochure_link` — PDF path (e.g. `/s3d/docs/topnotch-residences-brochure.pdf`).
- `menu_video_link`, `video_view` — video file/URL used by the menu and video-screen
  templates.
- `menu_tours_list` — array of `{title: {locale: string}, url}` entries for the
  360°-tour menu (URLs point at an external `apartment-tours...` service in the
  current data — a per-project tour provider, not something this codebase hosts).
- `menu_tour_link` — a single fallback tour URL.

## `intro`

Standalone landing/intro screen shown before the flyby loads (`view_type: "landing"`
or `"single"` — see its own `_faq` key). `bg_url`/`video_url`/`backgrounds.{day,
sunset,night}` are the background imagery of the **`"single"`** variant. Delete this
whole object if the project doesn't want an intro screen before the flyby (per its
own `faq` note).

### `intro.landing` — content of the landing variant

When `view_type` is `"landing"`, the page rendered is the React landing under
`s3d/scripts/modules/intro/components_v3/`, and **all of its copy/imagery comes from
`intro.landing`**. `defaultData_v3.js` only supplies placeholder fallbacks: if
`intro.landing` (or any key inside it) is missing, that piece falls back to the
placeholder instead of breaking. **Don't put project content in
`defaultData_v3.js`** — it exists only so the page survives an empty config.

A fully filled-in example (4 languages, the archived "123 Ocean" demo content that
used to be hardcoded in `defaultData_v3.js`) lives at
[examples/intro-landing.example.json](examples/intro-landing.example.json) — it is
never loaded at runtime, it's there to copy from.

Section keys map 1:1 to the page sections, top to bottom: `urgency`, `nav`, `hero`,
`intro`, `stats`, `residences`, `features`, `designQuote`, `amenities`, `explore`,
`location`, `team`, `register`, `stickyCta`, `footer`, plus the modals
(`presentation`, `factSheet`, `disclaimer`, `map`).

**Localisation** — any text may be either a plain string or a per-locale object,
the same convention as `manager_info`/`pinsInfo`/`menu_tours_list`:

```json
"ctaLabel": { "en": "Schedule a Presentation", "uk": "Записатись на презентацію" }
```

The locale set is **not hardcoded** — whatever keys you put there are used. Lookup
order is `<html lang>` → its base language (`pt-BR` → `pt`) → `en` → first key
present. Arrays of strings localise as `{"en": [...], "uk": [...]}`; arrays of
objects stay plain arrays with localised fields inside.

**Tokens** — usable inside any string: `{unitsCount}`, `{minPrice}`,
`{minBedrooms}`, `{maxBedrooms}` (computed from `/api/v1/flats`), `{projectName}`
(the `project_name` i18n key) and `{year}`.

**`imagesBase`** — prefix for image fields (`imageSrc`, `heroImageSrc`, `logoSrc`,
`src`, `videoSrc`, `logo`, `img`). A bare filename gets the prefix; an absolute path
(`/…`), a URL or a `data:` URI is left alone.

**Arrays** merge element-wise by index, and their **length comes from the config** —
drop a card from the array to remove it, append one to add it. You only need to
repeat the fields you're changing; the rest come from the same-index default.

Form chrome (button labels, placeholders, validation messages) deliberately lives in
`static/language/{locale}.json` under the `intro.*` namespace, **not** here — those
are identical across projects, so keep them out of per-project config.

## `flyby`

Keyed by numeric flyby id → `outside`/`inside` variant. Each variant is one
image-sequence "rotation": `imageUrl`/`sd_imageUrl` (frame folder, relative to
`public/s3d/images/flyby/...` unless it's a bare filename convention like
`server-flybys/`), `numberSlide.{min,max}` (frame range), `controlPoint` (array of
frame indices that are notable "stops"), `activeSlide` (starting frame),
`rotateSpeedDefault`/`rotateSpeed` (per-range ms-per-frame overrides),
`frameWithNorthDirection` + `startDegCompass` (compass alignment),
`show_flat_polygons_tooltip(_key)` (hover tooltip + which flat field it shows, e.g.
`"area"`), `verticalAlign`/`horizontalAlign` (viewport anchoring — see the `_faq`
sibling keys for valid values), `SLIDER_MOBILE_FINGER_SWIPE`/`DISABLE_MOBILE_ZOOM`
(per-flyby overrides of the global defaults), `enableParalax`/`enableClouds`
(atmospheric effects, both `false` in current data), `video_keyframes` (empty here).

- `assotiated_flat_builds_with_flybys` — maps a `"{build}-{outside|inside}"` key to
  which flyby number(s) show flat-count/status overlays for that build on the
  genplan.
- `flyby_finish_dates` — array (empty here) that would drive "estimated completion"
  labels per flyby if populated.

## `infoBoxes`

`infoBoxes.general_flyby_button_titles` maps a `"{flyby}_{side}"` key to a button
label ("house", "villa", "queue" per its own `_faq` note) shown in the flyby
infobox.

## `flat` (apartment page)

- `viewType` (`"flat"` in current data) — see [CLAUDE.md](CLAUDE.md)'s "Known dead
  code" section: the `"villa"` alternative exists in settings/code but its render
  path is broken/unreachable as currently wired, so don't set this to `"villa"`
  without first fixing `FlatModel`'s `Villa()` call signature.
- `labelsToShowInInfoBlock` — ordered array of `{key, postfix_key, label}` driving
  the apartment info block; `key`/`postfix_key` must be real fields on the flat
  object (see the property table below), `label` is an i18n key.
- `faq_questions` — array of `{question: {locale}, answer: {locale}}` (HTML allowed
  in `answer`) for the flat-page FAQ accordion.
- `brands_list` — array of `{brand, category, description, logoUrl, logoAlt}` for
  the "featured brands" section.
- `payment_list` — array of `{title, description, percent, payment, period}`
  (each a per-locale object) describing a payment/construction milestone timeline
  shown on the flat page (distinct from `paymentCalculator` below, which is an
  interactive calculator, not a static timeline).
- `materials_list` — array of `{image, gallery[], title, subtitle, tags[], description[], videoLink}` (per-locale) for the "materials & finishes" showcase.
- `amenities` — array of `{title, subtitle, image, text}` for the amenities section.
- `contact_block_variant` — a string switch (`"1"` here) selecting which contact
  block layout renders — check `flatPage/flat.js` for what other values do before
  changing it blind.

## `flat_description_2`

Share-link config: `items.{facebook,twitter,mail}` are pre-built share URLs (mail
is a `mailto:` link). These are static, pre-formatted URLs in the current data, not
templated from the actual current page — update per-project if the canonical
property URL changes.

## `floor`

`polygonValueToRender1`/`polygonValueToRender2` pick which flat field (and,
prefixed `i18n--`, which i18n key for a unit suffix) is drawn on each floor-plan
polygon. `flatPropertiesToShowInFloor` is an ordered array of
`{prefix, key, postfix, type, size}` — `prefix`/`postfix` can themselves be i18n/
settings key names (e.g. `"currency_label"`) rather than literal text; `key` must
be a real flat field.

## `filter`

- `viewType` (`"card"` here) — filter UI style switch.
- `subtitle` — per-locale helper text under the filter header.
- `ranges` — array of `{title_i18n, title_postfix_i18n, title_prefix_i18n, name, type: "range"}`. `name` must match a real numeric flat field (`area`, `floor`, `_price` in current data) — the actual min/max bounds are computed live from loaded flat data, not configured here.
- `checkboxes` — array of `{title, type: "checkbox", needTranslation, translationNS, paramaterByWhatWillBeFilter}` (note the upstream typo `paramaterByWhatWillBeFilter` — that's the real key name, not a documentation error). Must match a real flat field (`rooms`, `bathrooms`, `type` in current data).

## `favourites` / `plannings`

Just `{id, generalWrapId}` — these are FSM-state markers, not much configuration
lives here; most of favourites'/plannings' behavior is in JS, not `settings.json`.

## `panorama_view` / `pinsInfo`

- `panorama_view.{locale}` — external 360° tour URL for the `PanoramaScreen`
  template.
- `pinsInfo.{key}` — infrastructure/amenity map pins. `key` must match the SVG
  polygon's `filter_type`/id from the Devbase-supplied structure markup (see
  `ThreeDService::getStructure()`), not something invented freely. Each pin:
  `type` (`"iframe"`/`"image"`/`"text"` — auto-detected rendering target per its
  own `FAQ` note: image → `<img>`, anything else → `<iframe>`; `"text"` types
  render text directly at the polygon's coordinates and expect a **2-point**
  polygon), `position`, `title`/`description` (per-locale), `iframe` (URL),
  `img` (poster/fallback image), `filter_type`, optionally `images_for_slider`
  (array, for a pin that opens a small gallery instead of one image).

## `audioAssistant`

`needToInitialize` (bool) gates the whole audio-guide feature; `files` maps a
per-page/keyframe key (`"flyby_{n}_{side}_{keyframe}"` or a bare page name like
`"plannings"`) to an mp3 URL. Keys must match what `AudioAssistant.js` actually
looks up at runtime (flyby/side/keyframe or FSM state name) — an unmatched key is
just silently never played.

## `manager_info` / `g_contacts` / `g_contact_advantaged_list` / `social_media_links`

- `manager_info` — sales-manager card: `tel`, `email`, `name`/`position` (per-
  locale), `img`/`img_2`, `socials.{telegram,viber,whatsapp,youtube,twitter,tiktok,
  facebook,instagram}` (empty-string or `"#"` entries hide that icon — see the
  `social_media_links_faq` note elsewhere in the file, same convention applies
  here).
- `g_contacts` — office/company contact block: `global_number`, `email`,
  `construction_department`/`sales_department` (`google_maps_link` + per-locale
  `text`), `working_hours.{weekdays,weekends}` (per-locale strings).
- `g_contact_advantaged_list` — array of per-locale strings, a short "why contact
  us" bullet list.
- `social_media_links` — simple `{platform: url}` map; **empty string hides the
  icon** (documented inline via `social_media_links_faq`).

## `form` / `map` / `project_google_map_location` / `markers`

- `form.logo`, `form.prefered_countries` (array of ISO country codes, phone-input
  default country priority).
- `map` — a Mapbox-driven site map: `mapbox_access_token`, `default_coordinates`
  (`[lng, lat]`), `default_zoom`, `markers[]` (`{type, coordinates, title,
  description, images[]}`).
- `project_google_map_location` — a full Google Maps embed (`iframe src`) URL, used
  wherever the project location needs an embedded map instead of the Mapbox one.
- `markers` — a flat array of SVG filenames (`commercial.svg`, `parking.svg`,
  etc.) — the icon set available for infrastructure pins, resolved against the
  SVG sprite (`svg-sprite/`, see [CLAUDE.md](CLAUDE.md)).

## `unit_statuses`

Maps a numeric CRM status code (as a string key) to `{label, color, background}`
(the latter two are CSS custom-property references, e.g.
`var(--color-semantic-success)`, so they follow whatever theme is loaded rather
than hardcoded hex). These codes are **CRM-specific** — cross-check against
whatever `status`/`custom_field_10` values the connected Devbase project actually
sends (see `ThreeDService::getFlats()`) before assuming a given number means what
it did on a different project.

## `paymentCalculator`

Interactive mortgage/cost calculator config (rendered by `s3d/scripts/modules/flat/
paymentCalculator/paymentCalculator.js` — this is an `s3d`-side feature, not
`s3d2`, despite the `s3d2_paymentCalculator` SCSS partial name):
- `addons[]` / `incentives[]` — `{id, name, desc, price|percent, checked, icon}` —
  optional add-ons/discounts the buyer can toggle; `icon` is a raw inline `<svg>`
  string.
- `closingCosts` — `{docStampsPercent, titleInsurancePercent,
  hoaCapitalContribution, recordingFees}`.
- `ownershipCosts` — `{propertyTaxPercent, hoaFeesAnnual, insuranceAnnual}`.
- `mortgage` — default + min/max for `downPaymentPercent`, `interestRate`,
  `loanTerm` (the calculator's sliders).
- `timeline` — `{reservationDeposit, contractPercent, groundbreakingPercent,
  topOffPercent, closingPercent}` — a payment-schedule breakdown, separate from
  `flat.payment_list`'s static display version above.
- `contacts.phone` — phone number shown inside the calculator's contact CTA.

## Apartment ("flat") object — fields the frontend actually reads

This is the **output** shape of `GET /api/v1/flats` / `GET /api/v1/flat/{id}`
after `ThreeDService::getFlats()`/`getFlat()` transform the raw Devbase payload —
not something you configure in `settings.json`, but every `settings.json` key above
that references a flat "field name" (`labelsToShowInInfoBlock`, `filter.ranges`/
`checkboxes`, `floor.flatPropertiesToShowInFloor`) must match one of these:

`id`, `build`, `build_name`, `section`, `sec_name`, `sec_id`, `floor`, `rooms`,
`_rooms`, `type`, `_type`, `number`, `sale`, `img`, `img_big`, `img_small`,
`images`, `compas`, `visible`, `area`, `_area`, `exterior_area`, `life_room`,
`price`, `_price`, `price_m2`, `_price_m2`, `currency`, `currencySymbol`, `lang`,
`level`, `type_object`, `properties`, `customProperties`, `option`, `sorts`,
`action_price`, `status`, `timer`, `view_from_window`, `full_type`, `gallery`,
`price_history` (always `null` currently), `flat_levels_photo`, `title`,
`subtitle`, `description`, `3d_tour`/`3d_tour_v3`, `project_image`/
`project_image_detailed` (always `null` currently), `parking_spots`, `baths`,
`bathrooms` (note: `parking_spots`/`baths`/`bathrooms` currently all trace back to
**the same** CRM property, id `59` — see [CLAUDE.md](../../app/Modules/ThreeD/CLAUDE.md)),
`price_show_confirmed`, `user`, `adress` (**hardcoded placeholder, same string for
every flat**), `discount`/`bedrooms`/`garages`/`pool` (**also hardcoded
placeholders** — `10`/`3`/`4`/`5` for every flat, not real per-unit data).

If a `settings.json` key references a field not in this list, it silently does
nothing on the frontend — cross-check with
`grep -r "config\." resources/s3d/s3d/scripts resources/s3d/s3d2/scripts` before
inventing a new top-level key, and check `ThreeDService::getFlats()` (Laravel side)
before assuming a new *flat property* is available — it has to be added there
first.

## Triggers used for analytics

`dispatchTrigger()` (`s3d/scripts/modules/helpers/triggers.js`) fires these as
plain `window` `CustomEvent`s — hook a GTM/analytics listener onto whichever of
these matter: `updateFsm`, `visit-page`, `visit-flyby-page`, `flats-loaded`,
`load-svg-structure`, `module-error`, `s3dSpinhouseLoaded`. Add new user-facing
analytics events the same way rather than inventing a separate mechanism.
