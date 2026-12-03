<?php

namespace App\Modules\Shared\Support\Pages;

use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Models\Page;
use App\Modules\Shared\Support\Translations\LangFileManager;
use Illuminate\Support\Facades\File;

class PageGeneratorService
{
    public function __construct(private readonly LangFileManager $langFileManager)
    {
    }

    /**
     * Scaffold a blank Blade template for a page that doesn't have one yet.
     *
     * Never overwrites an existing file: pages like home/about/projects/news carry
     * hand-built templates, and there is no version control safety net in this repo
     * to recover them from if this silently clobbered real work.
     *
     * @return bool true if a new stub file was written, false if one already existed.
     */
    public function generate(Page $page): bool
    {
        $viewRelativePath = 'pages/' . $page->slug . '.blade.php';
        $viewAbsolutePath = resource_path('views/' . $viewRelativePath);
        $directory = dirname($viewAbsolutePath);

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $alreadyExists = File::exists($viewAbsolutePath);

        if (! $alreadyExists) {
            File::put($viewAbsolutePath, $this->stubContent($page->slug));
        }

        $this->langFileManager->ensureGroup($page->translation_group, [
            'hero_text' => '',
        ]);

        $page->forceFill(['view_path' => $viewRelativePath])->save();

        return ! $alreadyExists;
    }

    protected function stubContent(string $slug): string
    {
        $textKey = "{$slug}.hero_text";

        return <<<BLADE
@extends('layouts.app')

@php
    \$currentLocale = app()->getLocale();
    \$pageSlug = \$page->slug;
    \$pageTitle = \$page->getSeoTitleForLocale(\$currentLocale)
        ?: (\$page->getTitleForLocale(\$currentLocale) ?? config('app.name'));
    \$pageHeading = \$page->getTitleForLocale(\$currentLocale) ?: \$pageTitle;
    \$pageDescription = \$page->getSeoDescriptionForLocale(\$currentLocale) ?? '';
    \$pageCanonical = \$page->getCanonicalForLocale(\$currentLocale) ?? '';
    \$pageRobots = \$page->getRobotsForLocale(\$currentLocale) ?? '';
    \$renderMode = \App\Modules\Pages\Enums\PageRenderMode::fromNullable(\$page->render_mode)->value;
    \$customFields = \$customFields ?? [];
    \$pageBlocks = \$pageBlocks ?? [];
    \$pageBlocksByKey = \$pageBlocksByKey ?? collect();
    \$renderedBlocks = \$renderedBlocks ?? [];
@endphp

@if (is_file(public_path('assets/styles/' . \$pageSlug . '.css')))
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/styles/' . \$pageSlug . '.css') }}">
    @endpush
@endif

@if (is_file(public_path('assets/scripts/' . \$pageSlug . '.js')))
    @push('scripts')
        <script type="module" src="{{ asset('assets/scripts/' . \$pageSlug . '.js') }}"></script>
    @endpush
@endif

@section('title', \$pageTitle)
@section('meta_description', \$pageDescription)
@section('meta_canonical', \$pageCanonical)
@section('meta_robots', \$pageRobots)
@section('body_class', 'id-page-{$slug}')

@section('content')
    @if (\$renderMode === \App\Modules\Pages\Enums\PageRenderMode::Builder->value)
        <section class="container" style="padding: 24px 0 48px;">
            @foreach (\$renderedBlocks as \$blockHtml)
                {!! \$blockHtml !!}
            @endforeach
        </section>
    @elseif (\$renderMode === \App\Modules\Pages\Enums\PageRenderMode::Template->value)
        <main class="page page--template">
            <section class="container page__content">
                <h1>{{ \$pageHeading }}</h1>
                <p>{{ _t('{$textKey}') }}</p>

                {{-- Placeholder for pure template layout content --}}
                <div class="page__body">
                    {{-- Put page markup here without header/footer --}}
                </div>
            </section>
        </main>
    @else
        <main class="page page--hybrid">
            <section class="container page__content">
                <h1>{{ \$pageHeading }}</h1>
                <p>{{ _t('{$textKey}') }}</p>
            </section>

            {{-- Hybrid mode can read block data safely --}}
            @php
                \$hero = data_get(\$customFields, 'hero', []);
                \$heroRepeater = data_get(\$customFields, 'hero_repeater', []);
                \$gallery = data_get(\$customFields, 'gallery', []);
                \$housesType = data_get(\$customFields, 'houses_type', []);
            @endphp

            {{-- Example: render only when data exists --}}
            @if (! empty(\$renderedBlocks))
                <section class="container page__blocks">
                    @foreach (\$renderedBlocks as \$blockHtml)
                        {!! \$blockHtml !!}
                    @endforeach
                </section>
            @endif
        </main>
    @endif
@endsection

BLADE;
    }
}
