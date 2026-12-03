---
name: s3d-build
description: Build, preview, and locally verify the s3d apartment-viewer Vite bundle inside this Laravel app. Use when asked to build/compile frontend assets, test a JS/SCSS change to the 3D module, or debug why changes to resources/s3d aren't showing up.
---

# Building & testing the s3d frontend in this app

This module was vendored from a sibling project — some inherited code calls API
routes that don't exist in this Laravel app (see
[resources/s3d/CLAUDE.md](../../../resources/s3d/CLAUDE.md)). This skill is the
commands and gotchas for building/testing it **as wired up in this repo**.

## Where the config actually lives

- **`vite.config.js` at the repo root** (not inside `resources/s3d`) — single Vite
  config for the whole app, via `laravel-vite-plugin`, with three entries:
  `resources/css/app.css`, `resources/js/app.js`, and
  `resources/s3d/s3d/scripts/index-app.js`.
- **One `package.json`, also at the repo root** — `npm run dev` / `npm run build`
  build *everything* (normal Laravel assets + the s3d bundle) in one pass; there's
  no way to build just the s3d entry in isolation.
- Aliases available inside s3d code: `@s3d` → `resources/s3d/s3d`, `@s3d2` →
  `resources/s3d/s3d2`, `@static` → `resources/s3d/static`.
- Output for the s3d entry specifically: JS → `public/build/assets/s3d/scripts/`,
  CSS → `public/build/assets/s3d/styles/s3d.min.css`, fonts →
  `public/build/assets/s3d/fonts/`. Base path baked in is `/s3d`
  (`import.meta.env.defaultModulePath`/`defaultStaticPath` in `vite.config.js`'s
  `define` block) — this is why runtime static assets (flyby frame images, extra
  fonts, mock JSON, **and the live `settings.json` override**) are placed directly
  under `public/s3d/...`, **outside** the Vite build, and must be copied/updated
  there manually rather than through `resources/s3d/static` or Vite.

## Commands

```bash
npm install        # once, or after touching package.json
npm run dev         # Vite dev server, HMR, port 5173 (see server.host/port in vite.config.js)
npm run build       # production build into public/build/...
```

With `npm run dev` running, Laravel's `@vite(...)` directive
(`resources/views/layouts/three-d.blade.php`) automatically serves from the dev
server instead of `public/build` (standard `laravel-vite-plugin` hot-file
behavior) — no extra config needed, just have your local server (OpenServer vhost /
`php artisan serve`) and `npm run dev` running at the same time.

## Verifying a change locally

1. Visit `/3d` on your local domain. This requires:
   - The `three_d_settings` table migrated and `enabled = true`
     (`EnsureThreeDEnabled` middleware 404s otherwise — see
     [app/Modules/ThreeD/CLAUDE.md](../../../app/Modules/ThreeD/CLAUDE.md)).
   - Working `THREED_API_URL`/`THREED_API_KEY`/`THREED_PROJECT_ID` env values (or a
     DB row) if you want *real* Devbase data — otherwise it silently falls back to
     a hardcoded demo Devbase project (see the ThreeD `CLAUDE.md`'s bootstrap note).
2. **`window.status` gotcha — this determines whether you see live API data or
   bundled mock JSON, and it's keyed off the hostname, not `APP_ENV`**:
   ```js
   // resources/s3d/s3d/scripts/index-app.js
   window.status = location.hostname.match(/localhost/) || document.documentElement.dataset.mode === 'local'
     ? 'local' : 'dev';
   ```
   and `resources/views/layouts/three-d.blade.php` sets `data-mode="local"` only
   when `request()->getHost() === 'localhost'` or the host is a raw IP — an
   OpenServer virtual host (any name other than literal `localhost`) does **not**
   match either condition, so `window.status` ends up `'dev'`.
   - With `window.status === 'local'` (i.e. you're actually browsing via
     `http://localhost:...` or a raw IP): flats/structure/floor **and**
     documentation/exterior/financial-terms/construction-progress all load from
     bundled mock JSON under `public/s3d/static/` (`grand-burge-flats.json`,
     `structureFlats.json`, `dataFloor.json`, `documentation-mock.json`,
     `exterior-mock.json`, `financial-terms-mock.json`,
     `construction-progress-mock(-list|-id).json`) — no live Devbase credentials
     needed, full mock experience.
   - With `window.status === 'dev'` (any custom local vhost, e.g. this OpenServer
     domain): flats/structure/floor hit the **real** `/api/v1/{flats,structure,
     floor}` endpoints (which do exist and work, given valid Devbase settings),
     but documentation/exterior/financial-terms/construction-progress hit
     `/api/v1/{documentation,exterior,financial-terms,construction-progress(-list)}`
     — **routes that don't exist in this Laravel app** — and those sections just
     silently render empty (caught, not thrown). Don't chase this as a bug in your
     change; it's a pre-existing gap from the vendored frontend. The corresponding
     `settings.json` flags (`hideDocumentation`, `hideExterior`,
     `hideFinancialTerms`, `hideConstructionProgress`) are already `true` in this
     project's config for exactly this reason — don't flip them on without first
     adding the backend routes.
3. Open devtools console: `window.s3dSpinhouse` is the live `AppModel` instance
   (set once `init()` finishes) — useful for poking at state (`.flatList`,
   `.fsm.state`, `.config`) without adding temporary `console.log`s.
   `window.S3DAiBridge` (set right after) is the separate, deliberately public
   contract the AI chat widget (`public/modules/ai-agent/*`) uses instead of
   `s3dSpinhouse` — if you're building/testing a change to
   `modules/aiChatBridge.js` specifically, poke it directly
   (`window.S3DAiBridge.goToFlyby({flyby:'1',side:'outside'})` etc.) rather than
   going through the chat widget's intent-handling layer. See
   [resources/s3d/AI_CHAT_BRIDGE.md](../../../resources/s3d/AI_CHAT_BRIDGE.md).
4. SCSS changes: entries are `resources/s3d/s3d/styles/main.scss` and
   `main_v2.scss` — both are imported unconditionally from `index-app.js`, so
   either file's changes require the same rebuild/HMR as JS.
5. New SVG icon: drop it in `resources/s3d/s3d/svg-sprite/`, referenced via the
   sprite (`vite-plugin-svg-icons`, symbol id `icon-{filename}`) — no manual sprite
   regeneration step, Vite handles it on build/HMR.

## Don't

- Don't edit files under `public/build/` directly — they're generated output,
  overwritten on the next build.
- Don't assume a change "isn't working" without first checking `window.status`
  (point 2 above) — a lot of apparent bugs are either "no Devbase credentials
  configured" (dev/prod status) or "that section's backend route doesn't exist"
  (also dev/prod status, for the documentation/exterior/financial-terms/
  construction-progress sections specifically).
- Don't add new static runtime assets (images, mock JSON, audio files) under
  `resources/s3d/static/` expecting them to be reachable at `/s3d/static/...` —
  that folder is only the **bundled build-time fallback**; the path actually
  served at runtime is `public/s3d/static/...` (a plain public file, outside Vite).
  Put runtime assets there instead, and keep `resources/s3d/static/` in sync only
  for the fallback case (fresh checkout with nothing copied into `public/` yet).
