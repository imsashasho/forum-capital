<?php

namespace App\Modules\Leads\Support;

use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class LeadConnectorHqCrmService
{
    public function sendLead(array $payload, array $context = []): array
    {
        $settings = Setting::current();
        $source = trim((string) data_get($settings, 'leadconnectorhq_source', ''));
        $locationId = trim((string) data_get($settings, 'leadconnectorhq_location_id', ''));
        $token = trim((string) data_get($settings, 'leadconnectorhq_token', ''));

        if ($source === '' || $locationId === '' || $token === '') {
            throw new RuntimeException('LeadConnectorHQ settings are incomplete.');
        }

        $body = [
            'name' => trim((string) (data_get($payload, 'name') ?? '')),
            'phone' => trim((string) (data_get($payload, 'phone') ?? '')),
            'email' => trim((string) (data_get($payload, 'email') ?: data_get($payload, 'mail', ''))),
            'source' => $source,
            'locationId' => $locationId,
            'customFields' => [],
        ];

        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->asJson()
                ->withToken($token)
                ->withHeaders([
                    'Version' => '2021-07-28',
                ])
                ->post('https://services.leadconnectorhq.com/contacts/', $body);
        } catch (ConnectionException $e) {
            throw new RuntimeException('LeadConnectorHQ connection failed: ' . $e->getMessage(), previous: $e);
        } catch (Throwable $e) {
            throw new RuntimeException('LeadConnectorHQ request failed: ' . $e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException("LeadConnectorHQ request failed: {$response->status()} {$response->body()}");
        }

        $json = $response->json();

        return is_array($json) ? $json : ['raw' => $response->body()];
    }
}
