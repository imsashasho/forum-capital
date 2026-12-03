<?php

namespace App\Modules\ThreeD\Support;

use App\Modules\ThreeD\Models\ThreeDSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DevbaseCrmService
{
    public function sendLead(array $payload, array $context = []): array
    {
        $settings = ThreeDSetting::current();

        if (! $settings->enabled) {
            throw new RuntimeException('3D module is disabled.');
        }

        if (! $settings->api_url || ! $settings->api_key || ! $settings->project_id) {
            throw new RuntimeException('3D settings are incomplete.');
        }

        $url = rtrim($settings->api_url, '/') . '/v1/crm/leadAdd';

        // Devbase's leadAdd API has no dedicated notes/tag field, so an
        // Escalation reason (see ThreeDAiAgentSetting::defaultSystemPrompt(),
        // "contact_request" rule) rides along in the one free-text field this
        // integration exposes.
        $reason = trim((string) ($payload['reason'] ?? ''));
        $titlePrefix = $reason !== '' ? '[' . $reason . '] ' : '';

        $body = [
            'data' => [
                'title' => (string) ($context['title'] ?? ($titlePrefix . config('app.url', 'app') . ' - ' . ($payload['name'] ?? '') . ' | ' . ($payload['phone'] ?? ''))),
                'name' => (string) ($payload['name'] ?? ''),
                'phone' => (string) ($payload['phone'] ?? ''),
                'email' => (string) ($payload['email'] ?? ''),
                'crm_lead_utm_page' => (string) ($context['referrer'] ?? $context['source'] ?? $payload['source'] ?? ''),
                'source' => (string) ($payload['source'] ?? $context['source'] ?? ''),
                'type' => (string) ($payload['form'] ?? $payload['form_name'] ?? 'site-form'),
                'utm_source' => (string) ($payload['tracking']['utm_source'] ?? ''),
                'utm_medium' => (string) ($payload['tracking']['utm_medium'] ?? ''),
                'utm_campaign' => (string) ($payload['tracking']['utm_campaign'] ?? ''),
                'utm_term' => (string) ($payload['tracking']['utm_term'] ?? ''),
                'utm_content' => (string) ($payload['tracking']['utm_content'] ?? ''),
                'utm_id' => (string) ($payload['tracking']['utm_id'] ?? ''),
                'project_id' => $settings->project_id,
                'manager_id' => $settings->manager_id,
            ],
        ];

        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->asJson()
                ->post($url, array_merge($body, [
                    'access_token' => app(ThreeDTokenService::class)->getAccessToken(),
                ]));
        } catch (ConnectionException $e) {
            throw new RuntimeException('3D CRM connection failed: ' . $e->getMessage(), previous: $e);
        } catch (Throwable $e) {
            throw new RuntimeException('3D CRM request failed: ' . $e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException("3D CRM request failed: {$response->status()} {$response->body()}");
        }

        $json = $response->json();

        return is_array($json) ? $json : ['raw' => $response->body()];
    }
}
