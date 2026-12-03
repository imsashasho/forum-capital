<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDAiAgentKnowledgeEntry;
use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use Illuminate\Support\Facades\Schema;

class ThreeDAiAgentContextBuilder
{
    public function __construct(
        private readonly ThreeDService $threeDService
    ) {
    }

    public function build(ThreeDAiAgentSetting $settings): string
    {
        $siteMap = $this->decodeJsonArray($settings->sitemap_json);

        $projectSettings = $this->loadProjectSettings();
        $project = $this->extractProjectSubset($projectSettings);

        $locale = app()->getLocale();
        $currency = strtoupper((string) ($projectSettings['currency_value'] ?? 'EUR'));
        $flats = $this->threeDService->getFlats(false, $locale, $currency, null);

        $filterConfig = is_array($projectSettings['filter'] ?? null)
            ? $projectSettings['filter']
            : [];

        $filterBounds = $this->buildFilterBounds($filterConfig, $this->flattenFlats($flats));

        $context = [
            'filter_bounds' => $filterBounds,
            'sitemap' => $siteMap,
            'project' => $project,
            'knowledge_base' => $this->buildKnowledgeBase($locale),
            // Regenerated per session from live config rather than baked into the
            // system prompt, so it stays correct if this project's active locales
            // ever change — see ai-chat-upgrade-plan/04-project-data-requirements.md §4.4.
            'supported_locales' => app_supported_locales(),
        ];

        return "Context:\n" . json_encode($context, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Active knowledge base entries with a real answer for this locale (falling
     * back the same way ThreeDAiAgentKnowledgeEntry::translation() does — exact
     * locale, then the primary locale, then whatever's there). Entries with no
     * answer in any locale are left out entirely: an absent topic and an empty
     * one must look identical to the model, so it applies the same
     * "Unsupported/Unknown Topic Requests" rule to both — see
     * ai-chat-upgrade-plan/04-project-data-requirements.md §4.2.
     *
     * @return array<int, array{topic: string, category: string, answer: string, always_escalate: bool}>
     */
    private function buildKnowledgeBase(string $locale): array
    {
        if (! Schema::hasTable('three_d_ai_agent_knowledge_entries')) {
            return [];
        }

        $entries = ThreeDAiAgentKnowledgeEntry::query()
            ->where('is_active', true)
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        $knowledgeBase = [];

        foreach ($entries as $entry) {
            $translation = $entry->translation($locale);
            $answer = trim((string) ($translation->answer ?? ''));

            if ($answer === '') {
                continue;
            }

            $knowledgeBase[] = [
                'topic' => $entry->topic,
                'category' => $entry->category,
                'answer' => $answer,
                'always_escalate' => (bool) $entry->always_escalate,
            ];
        }

        return $knowledgeBase;
    }

    private function decodeJsonArray(?string $json): array
    {
        if (! $json) {
            return [];
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * The viewer config, resolved in the same order the frontend resolves it.
     *
     * `index-app.js`'s `init()` starts from the settings.json bundled into the
     * Vite build, then fetches `{defaultModulePath}/static/settings.json` over
     * HTTP and, if that returns an object, **replaces** the whole config with it
     * (it is not a merge). `defaultModulePath` is defined as `/s3d` in
     * `vite.config.js`, so that override is `public/s3d/static/settings.json`.
     *
     * Both files exist and differ in this repo, so reading only the bundled copy
     * meant the model described a different project than the visitor was looking
     * at, silently and with no error — most sharply `manager_info`, where the
     * bundled copy still holds a phone/email that appears nowhere on the site
     * and §17 of the system prompt lets the model quote it. Anything invalid or
     * missing falls through to the bundled file, matching the frontend's
     * try/catch + `isObject()` guard.
     */
    private function loadProjectSettings(): array
    {
        $paths = [
            public_path('s3d/static/settings.json'),
            resource_path('s3d/static/settings.json'),
        ];

        foreach ($paths as $path) {
            if (! is_file($path)) {
                continue;
            }

            $decoded = json_decode((string) file_get_contents($path), true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    private function extractProjectSubset(array $settings): array
    {
        $keys = [
            'filter',
            'flat',
            'flyby',
            'flat_description_2',
            'g_contact_advantaged_list',
            'g_contacts',
            'manager_info',
            'menu_brochure_link',
            'menu_tours_list',
            'pinsInfo',
            'project_google_map_location',
            'show_phoneNumber',
            'social_media_links',
            'project_description',
        ];

        $subset = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $settings)) {
                $subset[$key] = $settings[$key];
            }
        }

        return $subset;
    }

    private function flattenFlats(array $flats): array
    {
        if (isset($flats['data']) && is_array($flats['data'])) {
            return $flats['data'];
        }

        if (isset($flats['items']) && is_array($flats['items'])) {
            return $flats['items'];
        }

        if (array_is_list($flats)) {
            return $flats;
        }

        return [];
    }

    private function buildFilterBounds(array $filterConfig, array $apartments): array
    {
        $bounds = [];

        if (! empty($filterConfig['ranges']) && is_array($filterConfig['ranges'])) {
            $rangeBounds = [];

            foreach ($filterConfig['ranges'] as $range) {
                $field = (string) ($range['name'] ?? '');
                if ($field === '') {
                    continue;
                }

                $min = null;
                $max = null;

                foreach ($apartments as $apt) {
                    $value = isset($apt[$field]) ? (float) $apt[$field] : null;
                    if ($value === null || $value === 0.0) {
                        continue;
                    }

                    if ($min === null || $value < $min) {
                        $min = $value;
                    }

                    if ($max === null || $value > $max) {
                        $max = $value;
                    }
                }

                $rangeBounds[$field] = [
                    'min' => $min,
                    'max' => $max,
                ];
            }

            $bounds['ranges'] = $rangeBounds;
        }

        if (! empty($filterConfig['checkboxes']) && is_array($filterConfig['checkboxes'])) {
            $checkboxBounds = [];

            foreach ($filterConfig['checkboxes'] as $checkbox) {
                $field = (string) ($checkbox['paramaterByWhatWillBeFilter'] ?? '');
                if ($field === '') {
                    continue;
                }

                $uniqueValues = [];

                foreach ($apartments as $apt) {
                    if (! array_key_exists($field, $apt)) {
                        continue;
                    }

                    $value = $apt[$field];
                    if (is_array($value)) {
                        foreach ($value as $arrayValue) {
                            if ($arrayValue !== null && $arrayValue !== '' && $arrayValue !== '—') {
                                $uniqueValues[(string) $arrayValue] = true;
                            }
                        }
                        continue;
                    }

                    if ($value !== null && $value !== '' && $value !== '—') {
                        $uniqueValues[(string) $value] = true;
                    }
                }

                $values = array_keys($uniqueValues);
                sort($values, SORT_NATURAL);

                $checkboxBounds[$field] = $values;
            }

            $bounds['checkboxes'] = $checkboxBounds;
        }

        return $bounds;
    }
}
