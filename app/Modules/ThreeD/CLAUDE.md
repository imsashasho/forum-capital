# ThreeD module — Laravel bridge to the Devbase CRM

This module is the **backend half** of the interactive apartment/villa viewer. The
**frontend half** lives in `resources/s3d` and has its own `CLAUDE.md` — read that
one for the JS app architecture. This file covers only the Laravel side: where the
data comes from, how it's cached, and the admin surface.

## What "Devbase" is

An external, third-party real-estate CRM (`https://*.devbase.pro`) that this project
does not own. It is the source of truth for the project's structure (SVG flyby
markup), the apartment/unit list, floor plans, PDF exports, genplan imagery, and
(optionally) lead ingestion. Everything in this module exists to authenticate
against it, fetch its data, reshape it into the exact JSON contract `resources/s3d`
expects, and cache that so the viewer isn't making a live CRM call on every page view.

## Data flow (read this before changing anything)

```
Frontend (resources/s3d)  →  routes/api.php (root)  →  ThreeDService  →  DevbaseClient  →  Devbase CRM
```

**There are two parallel route families hitting the same `ThreeDService`, and only
one of them is actually live:**

1. **Root `routes/api.php` → `App\Http\Controllers\Api\*`** — unauthenticated,
   thin pass-through controllers (`FlatsController`, `FlatsOldController`,
   `FlatController`, `FloorController`, `StructureController`, `PdfController`,
   `GalleryController`, `BrokerEventTriggerController`) under
   `/api/v1/{flats,flats-old,oldflats,flat/{id},floor,structure,pdf/{id},
   get-spinhouse-gallery,broker-event-trigger}`. **This is what the live frontend
   actually calls** — confirmed by grep: `app.model.js` calls `/api/v1/structure`
   and `/api/v1/flats`, `flatModel.js` calls `/api/v1/pdf/{id}`, `getFloor.js` calls
   `/api/v1/floor`. `FlatsOldController` is a **byte-for-byte duplicate** of
   `FlatsController` (only the class name differs) — it exists purely so old
   cached/bookmarked `/api/v1/flats-old` or `/api/v1/oldflats` callers keep working,
   not a different CRM version. `/api/v1/get-spinhouse-gallery` and the
   `/flats-old`/`/oldflats` aliases have **no confirmed caller** in this repo's own
   frontend (`resources/s3d/**`) — treat them as legacy/back-compat only.
2. **`app/Modules/ThreeD/routes/api.php` → `ThreeDApiController`** — a second,
   namespaced copy under `/api/v1/three-d/{structure,flats,refresh}`, gated by
   `EnsureThreeDEnabled`. `refresh` (admin-gated) is real and used by the settings
   page's cache-refresh action; `structure`/`flats` here have **no confirmed
   frontend caller either** — the live viewer uses family #1.

If you change what a flat/floor/structure payload contains, you only need to touch
`ThreeDService` once — both families go through it — but if you're adding a new
*route* for the viewer to call, add it next to family #1 (root `routes/api.php`),
since that's what's actually wired up to `resources/s3d`.

The frontend (`app.model.js`) also calls five endpoints that **do not exist in this
Laravel app at all**: `/api/v1/documentation`, `/exterior`, `/financial-terms`,
`/construction-progress`, `/construction-progress-list`, plus `sendError.js`'s
`/api/v1/bugtracker/report`. These are inherited from the sibling project this
frontend was vendored from; every call site wraps them in try/catch so the
corresponding UI sections just render empty rather than erroring — don't assume a
frontend "empty section" bug is in this module before checking whether the route
simply doesn't exist yet.

## Key files

- `Models/ThreeDSetting.php` — singleton settings row (table `three_d_settings`,
  `ThreeDSetting::current()` auto-creates one from `defaultAttributes()` if the
  table is empty — no `id=1` pinning, so multiple rows would be ambiguous).
  Fields exactly: `enabled`, `api_url`, `img_url`, `api_key`, `project_id`,
  `manager_id` — nothing else (no separate token/manager-info fields). Editable at
  `/admin` via `Filament/Pages/ThreeDSettingsPage.php`.
  **`defaultAttributes()` hardcodes fallback values for a demo "Spinhouse" Devbase
  project** (`THREED_API_URL`/`THREED_IMG_URL`/`THREED_API_KEY` env vars, but if
  unset it falls back to a real-looking API key literal baked into the source) —
  none of `THREED_*` are in `.env.example`, so a fresh clone silently talks to that
  demo project instead of failing loudly. Always check/set these explicitly for a
  real client.
- `Support/ThreeDTokenService.php` — obtains/caches the Devbase access token
  (`Cache` keys `three_d:access_token`/`_expires_at`). Assumes an artificial ~55-minute
  expiry regardless of what Devbase's auth response actually says (only checks that
  `access_token` is present). `forget()` clears the cache; called before every retry
  in `DevbaseClient` and explicitly by `ThreeDService::refreshKeys()`.
- `Support/DevbaseClient.php` — generic `get()/post()` against
  `{api_url}/v1/{endpoint}`. Wraps every request in a **versioned** cache key
  (`three_d:http:v{N}:{endpoint}:{md5(payload)}`, 600s TTL) — "refresh" bumps the
  version counter (`invalidateHttpCache`) rather than flushing the whole cache
  store. Auto-retries once with a freshly-fetched token if the response status is
  `400`, `401`, or `403` (yes, `400` too) and the endpoint isn't `authentication`;
  throws `RuntimeException` if that also fails.
- `Support/DevbaseCrmService.php` — **not** part of the viewer data path. Single
  method `sendLead()` posts a lead straight into Devbase's CRM
  (`{api_url}/v1/crm/leadAdd`), uncached, with its own token fetch (bypasses
  `DevbaseClient`'s retry-on-401 logic entirely). Its only real caller is
  `app/Modules/Leads/Support/LeadDeliveryService::sendToDevbase()`, and only when
  the site-wide `Setting::current()->lead_channel === 'devbase_crm'` (default
  channel is `'email'` — see "Leads → Devbase" below). Also invoked by
  `ThreeDSettingsPage::testCrmForm()` (admin "send test lead" action).
- `Support/ThreeDService.php` — the actual seam to the frontend, with its own
  service-level cache-version counter (`three_d:service:cache_version`,
  independent from `DevbaseClient`'s HTTP-level one):
  - `getStructure($refresh)` — fetches `markup3d`, syncs any inline SVG files it
    returns into `storage/app/public/devbase/svg3d/` **only if missing** (no
    content diffing — a changed SVG under an existing filename is never
    re-synced), returns `{structure, linksSvg}` (cached 12h).
  - `getFlats($refresh, $lang, $currency, $token)` — fetches `apartments`, remaps
    every raw Devbase field into the flat object shape (cached 10 min, keyed
    per `(lang, currency, md5(token))`). **Locale gotcha**: `'uk'` is remapped to
    `'ua'` before hitting Devbase (its locale codes differ from this app's).
    Heavy per-field remapping — **all of the following numeric ids are
    project-specific to whatever Devbase project this instance points at; if you
    add a new custom field, find its id in the Devbase CRM admin, don't guess from
    this list**:
    - `customProperties[8/9/10].value.value` → `title`/`subtitle`/`descriptionVilla`.
    - A property with `crm_properties_id === '59'` is written into **three**
      different output keys at once: `parking_spots`, `baths`, and `bathrooms` —
      i.e. in this project's current data, parking-space count and bathroom count
      are literally the same CRM field. Don't assume that generalizes to a
      different Devbase project without checking.
    - `custom_field_5`→`3d_tour`, `custom_field_10`→`status`, `custom_field_11`→
      `timer`, `custom_field_12`→`view_from_window`, `custom_field_13`→
      `action_price`, `custom_field_18`→`description` (wins over `descriptionVilla`
      if present), `custom_field_19`→`exterior_area`, `custom_field_img_1`→ a
      second flat-level photo (and flips `level` to `2` when present).
    - `img_gallery` is a **PHP `serialize()`d** string from Devbase (falls back to
      `json_decode` if that fails) — see `extractGallery()`. Its base path is
      hardcoded to building `"1"` regardless of the flat's actual `build`, and
      there's a hardcoded special-case that force-reorders any gallery URL
      containing `flat_livingroom` or a specific literal filename to the front —
      a one-off fix for one project's assets, left in shared code. Don't be
      surprised if a different project's galleries render in a different order
      than expected.
    - A handful of fields are **hardcoded placeholder constants regardless of real
      CRM data** — `adress` (always the same literal Miami address string),
      `discount`, `bedrooms`, `garages`, `pool`. If the frontend is showing the
      same address/bedroom-count for every apartment, this is why — check
      `getFlats()` before assuming it's a CRM data problem.
    - **If the frontend needs a new/different flat field, this is the only place
      to change it** — then update the property table in
      [resources/s3d/README.md](../../../resources/s3d/README.md) to match.
  - `getFloor($build, $section, $floor)` — fetches `floor` (`type_img: 'img_sec'`),
    returns flat ids + SVG coordinates + floor plan image (cached 1h). Builds its
    image URL directly against the **remote** `img_url` host, unlike `getFlats()`
    which rewrites images to local storage — an inconsistency between endpoints,
    not a bug in one or the other.
  - `getFlat($id)` — single apartment lookup, uncached.
  - `downloadPdfToLocal($id, ..., $forceRefresh)` — mirrors a Devbase-generated PDF
    to `storage/app/public/devbase/pdf/{id}.pdf`; the root `PdfController` always
    passes `$forceRefresh = true`, so in practice **every** `GET /api/v1/pdf/{id}`
    hit re-downloads and re-caches from Devbase — the "serve existing file" fast
    path inside this method is effectively dead for the live route.
  - `refreshAll()` / `refreshKeys()` — bump both cache-version counters;
    `refreshKeys()` additionally forces a fresh Devbase auth token. Exposed on the
    admin settings page and via `POST /api/v1/three-d/refresh`.
- `Http/Middleware/EnsureThreeDEnabled.php` — 404s (not 403) if the
  `three_d_settings` table doesn't exist, if `enabled` is false, **or if any
  exception at all is thrown while checking** (e.g. a DB outage) — a broad
  swallow-to-404. Wraps `/3d`, `/api/v1/three-d/*`, **and** `/api/v1/ai-agent/*`
  (see `app/Modules/ThreeD/routes/web.php`) — disabling the 3D module in admin also
  disables the AI concierge endpoints. Check this first for "why is `/3d` (or the
  AI chat) 404ing."
- `Support/ThreeDImageImportService.php` — bulk pre-warm job (admin-triggered only,
  runs synchronously with `set_time_limit(0)`, no queue): walks Devbase's `genplan`
  endpoint, then every building/floor/section combination, downloading floor
  images, per-apartment photos, and gallery images into local storage. Skips any
  path that already exists locally with **no re-check** — once a wrong/stale image
  is cached under a path, this job will never refresh it; delete the local file to
  force a re-download.
- `Support/GalleryLibraryService.php` + `Filament/Pages/ThreeDGalleryPage.php` +
  `Http/Controllers/ThreeDGalleryController.php` + `Models/ThreeDGalleryImage.php`
  — a separate, purely local media-library feature (table `three_d_gallery_images`,
  files under `devbase/gallery/`), **unrelated to the Devbase sync** — admins
  upload/reorder images directly. Note: the public
  `GET /api/v1/get-spinhouse-gallery` endpoint (`App\Http\Controllers\Api\GalleryController`)
  maps this service's output to `date`/`slug` keys that `GalleryLibraryService::all()`
  never actually returns (only `path, file_name, url, size, mime_type, is_active`)
  — those two response fields are always `null`. Combined with the endpoint having
  no confirmed frontend caller, don't invest in "fixing" this without checking
  whether anything external actually consumes it first.

## AI Concierge sub-feature

A chat widget layered onto the `/3d` page
(`resources/views/three-d/partials/ai-agent-widget.blade.php`, included from
`resources/views/three-d/index.blade.php` when `$aiAgentEnabled` — driven by
`ThreeDAiAgentSetting::current()->enabled`), gated by
`ThreeDAiAgentSetting::hasOperationalApiKey()`.

- Routes (`app/Modules/ThreeD/routes/web.php`, under `EnsureThreeDEnabled` +
  `throttle:api`): `GET /api/v1/ai-agent/history`, `POST /api/v1/ai-agent/chat`,
  `POST /api/v1/ai-agent/reset`, `POST /api/v1/ai-agent/feedback` →
  `ThreeDAiAgentController`. **`chat` additionally carries `throttle:ai-chat`**
  (defined in `RouteServiceProvider`): 12/min per session plus 30/min and
  240/hour per IP. Both keys, not just the session — a client that ignores
  cookies gets a fresh session id per request and would walk straight through a
  session-only limit. It answers 429 as JSON `{error:'rate_limited', message}`
  rather than Laravel's HTML error page, because the widget parses every
  response body. The other three endpoints are cheap and deliberately left on
  the shared `api` bucket, so throttling the paid one does not lock a visitor
  out of loading their own history. `reset()` just `session()->forget('ai_agent_chat_history')`
  — the widget's restart button (`#ai-chat-restart` in `ai-agent-widget.blade.php`,
  wired via `ModernChatUI.onRestart` in `chat-ui.js`) calls it then re-renders the
  welcome state client-side (`script.js`'s `showWelcomeState()`); the *next*
  `history()`/`chat()` call re-seeds the context turn via `ensureContextInHistory()`
  same as a brand-new session would.
- **Chat history is session-only, not DB-backed, despite a model existing.**
  `history()`/`chat()` both read/write `session()->get('ai_agent_chat_history')`
  (truncated to last 50 turns) — there is a `Models/ThreeDAiAgentChatMessage`
  model (table `three_d_ai_agent_chat_messages`) but **no migration ever creates
  that table**, and the model is referenced nowhere else in the codebase. If you
  need persistent chat history, you have to build that — it does not currently
  exist despite the model class being present.
- API key resolution (`ThreeDAiAgentSetting::resolvedApiKey()`): DB `api_key`
  column wins if set, else `config('services.anthropic.api_key', env('AI_AGENT_API_KEY', env('ANTHROPIC_API_KEY')))`.
  `config/services.php`'s `anthropic.api_key` entry (added
  [ai-chat-upgrade-plan](../../../ai-chat-upgrade-plan/06-roadmap-and-open-questions.md)
  Phase 0) bakes the env lookup in at `config:cache` time, so it now survives
  production caching — previously it silently went empty after
  `php artisan config:cache` because the fallback called `env()` directly from
  application code. `THREED_*`/`AI_AGENT_API_KEY` are now documented (empty) in
  `.env.example` too.
- `Support/ThreeDAiAgentService.php` calls the raw Anthropic Messages API
  (`https://api.anthropic.com/v1/messages`, `x-api-key` header, no SDK), using
  prompt caching (`cache_control: ephemeral`) on the context block, prior history,
  and the system prompt to keep a growing conversation cheap. Expects the model to
  return raw JSON `{"intent", "entities", "message"}` (system prompt enforces this
  in `ThreeDAiAgentSetting::defaultSystemPrompt()`). The call itself lives in
  `requestCompletion()`, which classifies the outcome as `ok` / `transport` /
  `format`; a `format` failure (the model broke the JSON-only contract) is
  **retried once at `temperature: 0`** before the visitor sees anything, while a
  `transport` failure is deliberately not retried — a 401/429 from Anthropic only
  gets worse on an immediate second call. It then translates the result into a legacy
  `{action, page, id, build, section, floor}` shape — **the frontend widget mostly
  ignores this legacy shape now** (routes directly off `intent_data.intent`, see
  `public/modules/ai-agent/script.js`'s `intentHandlers`), except for two
  special-cased checks (`favourites`, `floor-found`) that still read `res.page`/
  `res.action`. Removing this legacy mapping entirely was deliberately **not**
  done — see the "not done" note in
  [ai-chat-upgrade-plan/06-roadmap-and-open-questions.md](../../../ai-chat-upgrade-plan/06-roadmap-and-open-questions.md)
  (Phase 1): there's a suspicious second, undocumented `floor-found` trigger path
  keyed off `entities.id === 'floor-found'` that doesn't match any intent's
  documented entity schema, and which of the two paths is actually live needs
  testing against a real LLM before it's safe to delete either.
- `Support/ThreeDAiAgentContextBuilder.php` builds the per-request LLM context from:
  a static `sitemap` (from `ThreeDAiAgentSetting::sitemap_json`); a fixed allow-list
  of `settings.json` keys read from a **file, not the DB**, resolved in the same
  order the frontend resolves it (`loadProjectSettings()`): the runtime override
  `public/s3d/static/settings.json` first — that's what `index-app.js` fetches over
  HTTP as `{defaultModulePath}/static/settings.json` and uses to *replace* its
  config wholesale — then `resource_path('s3d/static/settings.json')` (the copy
  bundled into the Vite build) as the fallback, exactly like the frontend's
  try/catch + `isObject()` guard. **Both files exist and differ in this repo**
  (the override is the fresher one: extra `uk` translations, corrected
  `manager_info`), so reading only the bundled one used to feed the model
  contacts and tour titles no visitor ever sees. If the AI quotes a wrong phone
  number or a stale tour name, diff the two files before suspecting the CRM;
  live `filter_bounds` computed by
  calling `ThreeDService::getFlats()` and scanning current inventory for real
  min/max/distinct values; **`knowledge_base`** — active
  `Models/ThreeDAiAgentKnowledgeEntry` rows with a non-empty answer for the current
  locale (empty-answer and inactive entries are left out entirely, not sent as
  "no answer" — an absent topic and an empty one must look identical to the model);
  and **`supported_locales`** — `app_supported_locales()`, so the system prompt's
  language-detection rule no longer hardcodes which languages exist for this
  project. See "AI Knowledge Base" below.
- The widget's own JS/CSS is **not** part of the Vite build — plain static files
  (referenced through `versioned_asset()`, which appends `?v={filemtime}`; without
  it an edit to these files reaches returning visitors only after a hard refresh,
  which looks exactly like a failed deploy) served from `public/modules/ai-agent/` (`styles.css`, `chat-ui.js`, `script.js`,
  `wake-word.js`, `sphere-toggle.js`, `ui-helpers.js`) and `<script defer>`-included
  directly in the blade view, plus a CDN `three.min.js` for the sphere toggle icon.
  Edit those files directly on disk; there's no build step for them. `script.js`
  talks to the s3d viewer **only** through `window.S3DAiBridge` — see
  [resources/s3d/CLAUDE.md](../../resources/s3d/CLAUDE.md)'s "AI concierge widget"
  section and [resources/s3d/AI_CHAT_BRIDGE.md](../../resources/s3d/AI_CHAT_BRIDGE.md)
  for the contract; do not reach into `window.s3dSpinhouse` from this module again.
  **Its user-facing strings are not in this module either.** The widget's JS
  localizes through `aiChatT()` against the *viewer's* language bundle
  (`resources/s3d/static/language/{locale}.json`, keys under `aiChat.*` — that
  one does need a Vite rebuild); what the Blade partial renders (input
  placeholder, aria-labels, header subtitle) uses `lang/{locale}/three_d.php`.
  The assistant's **name** ("Spinhouse AI") is still hardcoded in the partial —
  making it admin-editable is an unbuilt idea, not an oversight.
- **Editing `defaultSystemPrompt()` does not change an existing install.**
  `defaultAttributes()` seeds the prompt text *into the DB row* at creation, and
  `ThreeDAiAgentService` only falls back to `defaultSystemPrompt()` when
  `system_prompt` is empty (`$settings->system_prompt ?: ...`). So any project
  whose settings row already exists keeps the old prompt. `/admin` → 3D → AI
  Agent has a **"Reset system prompt to default"** button for exactly this
  (`ThreeDAiAgentPage::resetSystemPrompt()`); clearing the field by hand works
  too. Shipping a prompt change therefore means shipping it *and* telling the
  operator to press that button. Deliberately not a migration: the field is
  admin-editable and overwriting it silently would destroy per-project tuning.
- The `interactive_virtual_tour` intent drives the `SmartoToursV3` panorama
  tours (§7.8/§8.7 of the default prompt). Everything it needs — which tours
  exist, which is open, what scenes it has — is client-side only, sent per
  message in `captureLocationContext()`'s `toursList`/`tour` keys; the backend
  context builder is not involved beyond `menu_tours_list` already being in its
  `settings.json` allow-list. See
  [resources/s3d/AI_CHAT_BRIDGE.md](../../resources/s3d/AI_CHAT_BRIDGE.md)'s
  "Virtual tours" section.
- Feedback (`feedback()`) posts a vote + session hash to an admin-configured
  external `analytics_url` (optional bearer `analytics_token`) — no-ops (returns
  success, stores nothing) if `analytics_url` is unset.
- `accent_color_1`/`accent_color_2`/`voice_lang` (admin-editable on
  `ThreeDAiAgentSetting`) are passed to the view as `$aiAgentConfig`
  (`ThreeDPageController::index()`) and actually take effect — this used to
  silently no-op (blade read an `$aiAgentConfig` variable the controller never
  passed), fixed in the same pass as the `config/services.php` fix above.

## AI Knowledge Base

Answers `ask_question` for facts the rest of the context can't provide — developer,
delivery date, HOA/fees, financing, investor questions, unit specs, reservation
policy. Lives entirely in this module, separate from `settings.json` (which is
viewer *config*, not project *facts* — see
[ai-chat-upgrade-plan/04-project-data-requirements.md](../../../ai-chat-upgrade-plan/04-project-data-requirements.md)
for why they're kept apart).

- `Models/ThreeDAiAgentKnowledgeEntry` (table `three_d_ai_agent_knowledge_entries`)
  + `Models/ThreeDAiAgentKnowledgeEntryTranslation`
  (`three_d_ai_agent_knowledge_entry_translations`) — same
  parent-table-plus-`{model}_translations` pattern as `News`/`Constructions`, not
  the JSON-on-singleton pattern `ThreeDSetting`/`ThreeDAiAgentSetting` use, because
  this is a growing list of individually-editable records, not fixed-shape config.
  Fields: `topic` (unique slug, matches what the system prompt expects the LLM to
  echo back in `entities.topic`), `category` (`Enums/AiKnowledgeCategory`),
  `always_escalate` (bool — answer is still given, but the model adds an invitation
  to confirm with a manager; defaults on for legally/financially sensitive topics),
  `is_active`, `sort_order`.
- Admin: `Filament/Resources/ThreeDAiAgentKnowledgeResource` (`/admin` → 3D → AI
  Knowledge Base) — per-locale tabs via the shared `TranslatableTabs`, translation
  persistence via the shared `ModelTranslationSyncService` +
  `PrimaryLocaleMirror::mirrorMissingLocales()` (same infra `NewsResource` uses,
  nothing bespoke).
- `database/seeders/ThreeDAiAgentKnowledgeSeeder.php` (registered in
  `DatabaseSeeder`) seeds the **topic taxonomy only** — 59 topics with real
  `question_examples` but a deliberately empty `answer` on every one. This
  operationalizes the content brief at
  [ai-chat-upgrade-plan/07-knowledge-base-draft.md](../../../ai-chat-upgrade-plan/07-knowledge-base-draft.md)
  into editable rows; a content owner fills in the actual `answer` text per
  project via the Filament resource. Never fill in `answer` with invented facts —
  see that file's §7.1 for why (this repo's own `settings.json` turned out to be
  inconsistent demo data spanning three unrelated fake addresses, which is why the
  seeder ships empty rather than "helpfully" pre-filled).

## Leads → Devbase (separate from the viewer)

`app/Modules/Leads` is a generic, site-wide lead-capture module (not ThreeD-specific
— `POST /api/v1/send-lead` / `/send-leads`, both aliasing
`LeadSubmissionController::store()`). Every submission is persisted to
`lead_submissions` regardless of outcome, then `LeadDeliveryService::submit()`
dispatches by the **global** `Setting::current()->lead_channel`:
`'email'` (default) / `'devbase_crm'` (→ `DevbaseCrmService::sendLead()`, see above)
/ `'custom_crm'` / `'g_plus'`. If you need leads from the `/3d` page's contact form
to reach the Devbase CRM specifically, this channel setting — not anything inside
`ThreeD` — is what controls it.

## Common tasks

- **"A field is missing/wrong on the flat page"** → check `ThreeDService::getFlats()`
  first; the raw Devbase payload is transformed heavily (numeric `custom_properties`
  extraction, hardcoded placeholder fields, image path rewriting) before it reaches
  the frontend.
- **"Data looks stale after a CRM change"** → admin page's "Refresh cache" (bumps
  `service_cache_version`/`http_cache_version`) or "Refresh keys" (also forces a new
  Devbase token) rather than clearing the whole Laravel cache. Note `getStructure`'s
  SVG sync and `ThreeDImageImportService`'s image mirroring both skip
  already-existing local files — a stale *file* (as opposed to stale cached JSON)
  needs manual deletion from `storage/app/public/devbase/...`, cache refresh alone
  won't re-fetch it.
- **"Connecting to a different Devbase project"** → change `project_id` (and
  `api_url`/`img_url`/`api_key` if it's a different Devbase instance entirely) on
  the admin settings page, then refresh cache/keys. Re-verify the numeric
  `custom_properties`/`custom_field_*` ids in `getFlats()` still mean the same thing
  for the new project — they are not guaranteed to match.
- **"/3d (or the AI chat) returns 404"** → check `three_d_settings` table exists
  (migrations run) and `enabled` is true — `EnsureThreeDEnabled` gates both.
- **"AI concierge chat doesn't respond / 503"** → check
  `ThreeDAiAgentSetting::hasOperationalApiKey()`'s two sources: the admin DB field,
  and `AI_AGENT_API_KEY`/`ANTHROPIC_API_KEY` env (remember: not set via
  `config/services.php`, so `config:cache` can silently break the env-var path in
  production).
