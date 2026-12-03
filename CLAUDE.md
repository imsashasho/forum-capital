# S-admin — project instructions

Laravel 10 + Filament CMS. Two things live in this repo side by side:

1. A generic domain-first modular CMS (`app/Modules/{Users,Settings,Translations,
   Pages,News,Constructions,Contacts,Leads}`) — pages, news, static-page copy,
   lead capture, all editable at `/admin`.
2. An interactive 3D apartment/villa "flyby" viewer (`ThreeD` module + `resources/s3d`)
   mounted at `/3d`. **Unlike some sibling projects built from the same template,
   the homepage here is NOT a redirect into the 3D module** — `/` is served by the
   generic `Pages` module (`PageViewController::show`, resolving a `Page` by slug,
   possibly through the block-builder renderer). Whether `/3d` is linked from the
   homepage is a content/admin decision, not a routing one.

Two areas have their own deep-dive `CLAUDE.md` that Claude auto-loads when working
there — **read this file for orientation, then jump to those**:

- [app/Modules/ThreeD/CLAUDE.md](app/Modules/ThreeD/CLAUDE.md) — Laravel side of the
  3D module: the Devbase CRM bridge, caching, Filament admin, AI concierge.
- [resources/s3d/CLAUDE.md](resources/s3d/CLAUDE.md) — the s3d frontend itself
  (vanilla JS FSM app + `s3d2` component layer). This is the biggest and most
  intricate part of the codebase.

## Stack

- Laravel 10, PHP, Filament (admin panel at `/admin`).
- Spatie Permission (roles); media handling conventions under `Shared/Support/Media`.
- MySQL/whatever `.env` points to; queue/cache via config defaults.
- Frontend build: Vite (`vite.config.js` at repo root) via `laravel-vite-plugin`,
  producing both the normal Laravel asset bundle (`resources/js`, `resources/css`)
  and the s3d module bundle (`resources/s3d/...` → `public/build/assets/s3d/...`).
- No test suite of substance yet (`tests/` is the Laravel skeleton default).

## Domain-first module structure (`app/Modules`)

Full rules live in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — read it before
adding a module. Short version:

- Each business domain is `app/Modules/{Name}/` with its own `Models`, `Filament`
  (Resources/Pages), `Http/Controllers`, `Database/Migrations`, `Support` (services),
  `routes/`. Migrations in a module's `Database/Migrations` are auto-loaded.
- `app/Modules/Shared` holds cross-module services: `LangFileManager`,
  `MissingTranslationScanner`, `PageGeneratorService`, `PageRemovalService`,
  `ModelTranslationSyncService`, plus SEO/media/sitemap/routing helpers under
  `Support/{Seo,Media,Sitemap,Routing,Forms,Filament,Export}`. Reuse these instead
  of re-inventing per-module.
- Three distinct kinds of "content" — don't mix the strategies:
  1. Dynamic DB content with translations → `{model}_translations` tables
     (`News`, `Construction`).
  2. Global settings → JSON columns keyed by locale on a singleton settings model
     (`Settings` module; `ThreeDSetting`/`ThreeDAiAgentSetting` are non-multilingual
     singletons of the same shape).
  3. Static template copy → `lang/{locale}/{group}.php` files, managed via the
     Translations Filament page.
- Supported locales: check `app_supported_locales()` /`app_primary_locale()`
  (`app/Modules/Shared/Support/helpers.php`) for what's actually active — don't
  assume `uk`/`en` without checking, other repos on this template differ.
- Use the `new-module` skill (`.claude/skills/new-module/SKILL.md`) when scaffolding
  a new domain module — it encodes the 5-step convention from `ARCHITECTURE.md`.

Existing modules: `Users`, `Settings`, `Translations`, `Pages`, `News`,
`Constructions`, `Contacts`, `Leads`, `ThreeD`.

## The 3D module in one paragraph

`ThreeD` (Laravel) fetches project/apartment/floor data from an external CRM
("Devbase") through `ThreeDService`/`DevbaseClient`, reshapes it into the flat/floor
JSON contract the frontend expects, and caches it. A separate `DevbaseCrmService`
(unrelated to the client-facing data fetch) posts *leads* into the same CRM, but only
when this site's `Leads` module is configured to use that channel — see
[app/Modules/ThreeD/CLAUDE.md](app/Modules/ThreeD/CLAUDE.md). `resources/s3d`
(frontend) is a standalone-feeling JS app — a vanilla-JS FSM viewer (`s3d/`) plus a
newer, partially-integrated component layer (`s3d2/`) rendered side by side — mounted
as a normal Vite entry at the `/3d` route. It renders flyby/genplan imagery,
per-apartment pages, a filter/favourites system, a payment calculator, and an
optional AI concierge chat widget, all driven by one big `settings.json` config. See
the two linked `CLAUDE.md` files for the real detail — this paragraph is not enough
to work from directly.

## Bootstrap

```bash
composer install
npm install
cp .env.example .env   # then fill in DB + THREED_*/AI_AGENT_API_KEY keys
php artisan key:generate
php artisan migrate:fresh --seed
npm run dev            # or: npm run build
```

Admin login: `admin@example.com` / `password` (seeded by `AdminUserSeeder`).
Admin panel: `/admin`. 3D module: `/3d` (gated by `ThreeDSetting.enabled` — 404s if
the settings row is missing/disabled, see the middleware in the ThreeD `CLAUDE.md`).

**Note on `THREED_*`/`AI_AGENT_API_KEY` env vars**: none of these appear in
`.env.example`, and `ThreeDSetting::defaultAttributes()` silently falls back to a
hardcoded demo Devbase project (URL + a real-looking API key literal, checked into
`app/Modules/ThreeD/Models/ThreeDSetting.php`) if the env vars/DB row aren't set. A
fresh checkout will therefore boot against that demo project rather than failing
loudly — don't mistake "it works out of the box" for "it's configured for this
client."

## Site content lives in the admin + `cms-content.json` — hard rules

Full guide: [docs/CONTENT-SEEDING.md](docs/CONTENT-SEEDING.md). Non-negotiable points:

- **Everything that is content must be editable in Filament AND survive reseeding.**
  If a value is shown on the site, it must be either a Filament field (persisted to the
  DB → `cms:export` → `cms-content.json` → `CmsContentSeeder`) or a static `lang/*` string.
  Never leave a content fix as a one-off tinker/SQL edit or a hardcoded blade literal — it
  will silently vanish. Adding a new field means: migration + `$fillable`/`$casts` +
  Filament form field + lang keys + blade. `cms:export`/`CmsContentSeeder` pick up plain
  columns generically; page-block fields must also be added to the whitelist in
  `PageBlockTransformService::normalizeData()` and `PageBlockEditorService`.
- **`docker-compose.yml` defaults `FRESH_MIGRATIONS=1`** → every container (re)start runs
  `migrate:fresh`. `docker/entrypoint.sh` now runs `cms:export` first as a safety net, but
  do NOT rely on it: after any DB edit made by hand (tinker/SQL), run
  `docker compose exec -T app php artisan cms:export` immediately.
- **Before any restart/recreate/`down`/deploy, run `php artisan cms:status`.** It compares the
  live DB content with the dump (not just timestamps) and names the projects/sections that
  would be lost. Exit code 1 = unsaved changes.
- `entrypoint.sh` is baked into the image (`COPY` in the Dockerfile), not bind-mounted:
  after editing it you must `docker compose build app` — `--force-recreate` alone keeps the
  old script. (`./` itself IS bind-mounted, so the dump file and PHP code are live.)
- Secrets (`SETTINGS_SECRET_KEYS` in `ExportCmsContent`) are deliberately NOT exported —
  e.g. `google_maps_api_key` is empty on dev, so the map shows "не вдалося завантажити"
  locally; that is expected, not a bug.
- Never test destructive flows (`migrate:fresh`, `down -v`, recreate) with an unexported
  edit in the DB unless that is exactly what the test is for — and undo test data
  (coordinates, fake text) and re-export before finishing.

## Skills available in this project

- `/new-module` — scaffold a new `app/Modules/{Name}` domain module.
- `/s3d-config` — change s3d viewer behavior via `settings.json` (flybys, filter,
  infoboxes, contacts, i18n…) without touching JS logic.
- `/s3d-build` — build/preview the s3d Vite bundle and verify it locally.
