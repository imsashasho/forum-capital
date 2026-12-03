---
name: new-module
description: Scaffold a new domain module under app/Modules following this project's modular CMS conventions (translation tables, Filament resource, media collections, page/translation sync). Use when asked to add a new content type/entity to the CMS (e.g. "Projects", "Team members", "FAQ").
---

# Scaffolding a new `app/Modules/{Name}` module

Full rationale is in [docs/ARCHITECTURE.md](../../../docs/ARCHITECTURE.md) — this
skill is the actionable checklist version of it, using the `News` module
(`app/Modules/News`) as the concrete reference implementation to copy from.

## Before starting: decide the content type

This codebase distinguishes three kinds of data — pick the right one, don't mix:

1. **Dynamic multilingual entity** (list of records, each translated) → translation
   table pattern below. Use for anything that's a list of things (News,
   Constructions, and — most likely — whatever new module you're adding).
2. **Global settings** → a singleton model with JSON columns keyed by locale
   (see `app/Modules/Settings`, and `ThreeDSetting`/`ThreeDAiAgentSetting` for
   non-multilingual singletons). Use only if there's exactly one row, ever.
3. **Static template copy** → `lang/{locale}/{group}.php` files via
   `Shared/Support/Translations/LangFileManager`. Use for fixed UI strings, not
   admin-editable content.

Most new "content type" requests are #1. The rest of this skill assumes that.

## Steps (mirror `app/Modules/News`)

1. **Directory skeleton**:
   ```
   app/Modules/{Name}/
     Database/Migrations/
     Filament/Resources/{Name}Resource.php
     Filament/Resources/{Name}Resource/Pages/{Create,Edit,List}{Name}.php
     Http/Controllers/{Name}PublicController.php   (if it needs a public-facing page)
     Models/{Name}.php
     Models/{Name}Translation.php
     Support/                                        (only if it needs non-trivial services)
     routes/ (web.php / api.php, if needed — see how ThreeD or Constructions wire theirs in)
   ```
   Migrations here are **auto-discovered** — no manual registration needed (see
   `ModulesServiceProvider`).

2. **Migration** — parent table + `{name}_translations` table, e.g.
   (copy `app/Modules/News/Database/Migrations/2026_05_04_150300_create_news_tables.php`):
   ```php
   Schema::create('{names}', function (Blueprint $table) {
       $table->id();
       $table->string('slug')->unique();
       $table->string('status', 30)->default('draft');
       $table->timestamp('published_at')->nullable();
       $table->unsignedInteger('position')->default(0);
       $table->timestamps();
   });

   Schema::create('{name}_translations', function (Blueprint $table) {
       $table->id();
       $table->foreignId('{name}_id')->constrained('{names}')->cascadeOnDelete();
       $table->string('locale', 10);
       $table->string('title');
       // ...domain-specific translated fields...
       $table->string('seo_title')->nullable();
       $table->text('seo_description')->nullable();
       $table->string('canonical')->nullable();
       $table->string('robots', 40)->nullable();
       $table->unique(['{name}_id', 'locale']);
   });
   ```
   Non-translated/structural fields (slug, status, position, media, relations) go
   on the parent table; anything locale-dependent (title, body, SEO copy) goes on
   `_translations`.

3. **Models** — parent model gets `translations()` (`hasMany`) and a `translation(?locale)`
   helper that falls back primary → fallback locale → first (copy `News::translation()`
   verbatim, it's the house pattern). If the entity needs images, implement
   `HasMedia`/`InteractsWithMedia` and register collections through
   `Shared/Support/Media/MediaCollectionConfigurator` + add new collection constants
   to `Shared/Support/Media/MediaCollections` rather than hand-rolling media logic.

4. **Filament resource** — keep it thin: form schema + table columns only, no
   business logic. Reuse rather than reinvent:
   - `Shared/Support/Filament/TranslatableTabs` — per-locale tabs in the form.
   - `Shared/Support/Forms/TranslatableContentSchema` + `PrimaryLocaleMirror` — for
     the "mirror primary locale into empty translations" behavior.
   - `Shared/Support/Seo/SeoFormFields` / `SeoTranslationFields` — standard SEO
     field group.
   - `Shared/Support/Routing/SlugGenerator` / `LocalizedSlugResolver` /
     `AdminPreviewUrl` — slug generation and locale-aware public URL preview.
   - `Shared/Support/Export/SpreadsheetExporter` — if the resource needs CSV/XLSX
     export (see `News/Support/NewsExportService.php` for the pattern + the
     `admin/tools/exports/*` routes in `routes/web.php`).
   - Any logic beyond form/table wiring belongs in a `Support/` service class in
     the new module, called from the resource — not inlined in the resource class.

5. **Public controller/routes** (only if the content needs a public page) — follow
   `News/Http/Controllers/NewsPublicController.php` and how `routes/web.php`
   registers both a localized and bare route pair (check `app_supported_locales()`/
   `public_locale_in_url()` usage nearby for how this project decides whether the
   locale appears in the URL).

6. **Translations for static labels** (field labels, admin nav group, etc.) go in
   `lang/{locale}/admin.php` and similar groups — use
   `Shared/Support/Translations/LangFileManager` /
   `MissingTranslationScanner` (surfaced on the Translations admin page) to check
   nothing's missing after adding the module, rather than grepping by hand.

7. **Run it**: `php artisan migrate`, register the resource's nav group/sort to
   taste, then sanity-check in `/admin`.

## Don't

- Don't put translated fields on the parent table "for convenience" — it breaks
  the fallback-locale logic every other module relies on.
- Don't duplicate SEO fields per-module; use `Shared/Support/Seo/*`.
- Don't hand-write page-generation/removal logic — if the module produces
  standalone site pages (like `Pages` does), reuse
  `Shared/Support/Pages/PageGeneratorService` / `PageRemovalService`.
