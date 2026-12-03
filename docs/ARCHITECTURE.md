# Modular CMS Skeleton (Laravel 10 + Filament)

## Core principles
- Domain-first modular structure under `app/Modules`.
- Thin Filament resources/pages, logic extracted to services in `Shared`.
- 3 separated data types:
  - Dynamic content: DB + translation tables (`news_translations`, `construction_translations`).
  - Global settings: DB JSON multilingual fields (`settings.site_name`, `settings.site_description`).
  - Static template translations: filesystem `lang/{locale}/{group}.php`.

## Modules
- `Shared`: reusable services (`LangFileManager`, `MissingTranslationScanner`, `PageGeneratorService`, `PageRemovalService`, `ModelTranslationSyncService`), enums and media constants.
- `Users`: admin users + role-ready structure via Spatie Permission.
- `Settings`: singleton settings model and Filament page (`/admin/settings-page`).
- `Translations`: Filament page for static `lang` groups (`/admin/translations-page`).
- `Pages`: registry of system/custom pages with file generation/removal.
- `News`: multilingual CRUD with translation table and status workflow.
- `Constructions`: multilingual CRUD with translation table and status workflow.

## Multilingual strategy
- Supported locales: `uk` (primary) and `en`.
- Fallback locale: `uk`.
- Dynamic entities (`News`, `Construction`) use translation rows by locale.
- Global settings use JSON arrays keyed by locale.
- Static texts live in `lang/uk/*.php` and `lang/en/*.php`.

## Page generation flow
- On page create:
  - adds DB registry record,
  - creates `resources/views/pages/{slug}.blade.php`,
  - creates/ensures translation group files in `lang/uk|en/{group}.php`.
- On page removal:
  - removes DB record,
  - deletes page Blade view,
  - deletes translation group files.
- Non-deletable system pages are protected (`is_deletable = false`).

## Shared standards for new modules
1. Create module folder under `app/Modules/{Module}`.
2. Keep domain model(s), Filament Resource/Page, and Services/Actions in the module.
3. Use translation tables for dynamic multilingual content.
4. Reuse `Shared` services for SEO/media/page/translation-related tasks.
5. Register migration files in module `Database/Migrations` (auto-loaded by `ModulesServiceProvider`).

## Bootstrap
- `php artisan migrate:fresh --seed`
- Admin login:
  - email: `admin@example.com`
  - password: `password`

## Content
Site content (projects, construction progress, news, pages, contacts) is **not**
hand-written in seeders. It is edited in the admin panel, dumped to
`database/seeders/data/cms-content.json` via `php artisan cms:export`, committed
to git, and restored anywhere by `CmsContentSeeder`.

See [CONTENT-SEEDING.md](CONTENT-SEEDING.md) — full workflow, media transfer,
what is deliberately excluded from the dump, and the retired legacy seeders.
