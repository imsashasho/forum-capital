<?php

namespace App\Modules\Leads\Support;

use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class CustomCrmService
{
    public function sendLead(array $payload, array $context = []): array
    {
        $settings = Setting::current();
        $subdomain = trim((string) data_get($settings, 'custom_crm_subdomain', ''));
        $token = trim((string) data_get($settings, 'custom_crm_token', ''));
        $pipelineId = (int) data_get($settings, 'custom_crm_pipeline_id', 0);

        if ($subdomain === '' || $token === '' || $pipelineId <= 0) {
            throw new RuntimeException('Custom CRM settings are incomplete.');
        }

        $url = "https://{$subdomain}.kommo.com/api/v4/leads/complex";
        $name = trim((string) ($payload['name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $email = trim((string) (data_get($payload, 'email') ?: data_get($payload, 'mail') ?: ''));
        $comment = trim((string) (data_get($payload, 'comment') ?: data_get($payload, 'message') ?: ''));
        $reason = trim((string) data_get($payload, 'reason', ''));
        $source = trim((string) ($context['source'] ?? data_get($payload, 'source', '')));
        $urlContext = trim((string) (
            $context['url']
            ?? data_get($payload, 'url')
            ?? data_get($payload, 'referrer')
            ?? data_get($payload, 'referer')
            ?? ''
        ));

        $body = [
            [
                'name' => 'Заявка з сайту: ' . ($name !== '' ? $name : ($phone !== '' ? $phone : 'Нова заявка')),
                'pipeline_id' => $pipelineId,
                '_embedded' => [
                    'contacts' => [
                        [
                            'first_name' => $name,
                            'custom_fields_values' => [
                                [
                                    'field_code' => 'PHONE',
                                    'values' => [[
                                        'value' => $phone,
                                        'enum_code' => 'WORK',
                                    ]],
                                ],
                                [
                                    'field_code' => 'EMAIL',
                                    'values' => [[
                                        'value' => $email,
                                        'enum_code' => 'WORK',
                                    ]],
                                ],
                            ],
                        ],
                    ],
                    'notes' => [
                        [
                            'entity_type' => 'leads',
                            'note_type' => 'common',
                            'params' => [
                                'text' => implode("\n", array_filter([
                                    'Comment: ' . $comment,
                                    'Reason: ' . $reason,
                                    'Source: ' . $source,
                                    'URL: ' . $urlContext,
                                    'Lead ID: ' . (string) ($context['lead_id'] ?? ''),
                                ], fn (string $line): bool => trim($line) !== '')),
                            ],
                        ],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->asJson()
                ->withToken($token)
                ->post($url, $body);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Custom CRM connection failed: ' . $e->getMessage(), previous: $e);
        } catch (Throwable $e) {
            throw new RuntimeException('Custom CRM request failed: ' . $e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException("Custom CRM request failed: {$response->status()} {$response->body()}");
        }

        $json = $response->json();

        return is_array($json) ? $json : ['raw' => $response->body()];
    }
}
