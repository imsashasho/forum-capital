<?php

namespace App\Modules\Leads\Support;

use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GPlusCrmService
{
    public function sendLead(array $payload, array $context = []): array
    {
        $settings = Setting::current();
        $partnerId = (int) data_get($settings, 'g_plus_partner_id', 0);
        $token = trim((string) data_get($settings, 'g_plus_token', ''));
        $buildingId = (int) data_get($settings, 'g_plus_building_id', 0);
        $advId = trim((string) data_get($settings, 'g_plus_adv_id', ''));

        if ($partnerId <= 0 || $token === '' || $buildingId <= 0) {
            throw new RuntimeException('G Plus settings are incomplete.');
        }

        $body = array_filter([
            'action' => 'partner-custom-form',
            'token' => $token,
            'partner_id' => $partnerId,
            'ip' => trim((string) ($context['ip'] ?? data_get($payload, 'ip', ''))),
            'name' => trim((string) (data_get($payload, 'name') ?? '')),
            'phone' => trim((string) (data_get($payload, 'phone') ?? '')),
            'email' => trim((string) (data_get($payload, 'email') ?? data_get($payload, 'mail', ''))),
            'building_id' => $buildingId,
            'lang' => $this->normalizeLang((string) ($context['lang'] ?? data_get($payload, 'lang', app()->getLocale()))),
            'note' => $this->buildNote($payload, $context),
            'adv_id' => $advId !== '' ? $advId : null,
            'utm_source' => data_get($payload, 'tracking.utm_source'),
            'utm_medium' => data_get($payload, 'tracking.utm_medium'),
            'utm_campaign' => data_get($payload, 'tracking.utm_campaign'),
            'utm_term' => data_get($payload, 'tracking.utm_term'),
            'utm_content' => data_get($payload, 'tracking.utm_content'),
            'utm_id' => data_get($payload, 'tracking.utm_id'),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->asForm()
                ->post('https://crm.g-plus.app/api/actions', $body);
        } catch (ConnectionException $e) {
            throw new RuntimeException('G Plus connection failed: ' . $e->getMessage(), previous: $e);
        } catch (Throwable $e) {
            throw new RuntimeException('G Plus request failed: ' . $e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException("G Plus request failed: {$response->status()} {$response->body()}");
        }

        $json = $response->json();

        return is_array($json) ? $json : ['raw' => $response->body()];
    }

    protected function buildNote(array $payload, array $context = []): string
    {
        $lines = array_filter([
            'Form: ' . (string) (data_get($payload, 'form') ?: data_get($payload, 'form_name') ?: 'site-form'),
            'Reason: ' . (string) data_get($payload, 'reason', ''),
            'Source: ' . (string) ($context['source'] ?? data_get($payload, 'source', 'site')),
            'Lead ID: ' . (string) ($context['lead_id'] ?? ''),
            'Comment: ' . (string) (data_get($payload, 'comment') ?: data_get($payload, 'message') ?: ''),
            'URL: ' . (string) ($context['url'] ?? data_get($payload, 'url', '')),
        ], static fn (string $line): bool => trim($line) !== '');

        return implode("\n", $lines);
    }

    protected function normalizeLang(string $lang): string
    {
        $lang = strtolower(trim($lang));

        return match ($lang) {
            'uk' => 'ua',
            'ua' => 'ua',
            default => $lang !== '' ? substr($lang, 0, 2) : 'ua',
        };
    }
}
