<?php

namespace App\Modules\Leads\Support;

use App\Modules\Leads\Models\LeadSubmission;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Throwable;
use App\Modules\ThreeD\Support\DevbaseCrmService;

class LeadDeliveryService
{
    public function __construct(
        private readonly DevbaseCrmService $devbaseCrmService,
        private readonly CustomCrmService $customCrmService,
        private readonly GPlusCrmService $gPlusCrmService,
        private readonly LeadConnectorHqCrmService $leadConnectorHqCrmService
    ) {
    }

    public function submit(array $payload): LeadSubmission
    {
        $settings = Setting::current();
        $channel = $this->normalizeChannel((string) data_get($settings, 'lead_channel', 'email'));
        $source = $this->normalizeSource((string) data_get($payload, 'source', 'site'));

        $recipients = collect((array) data_get($settings, 'lead_emails', []))
            ->map(fn ($value) => strtolower(trim((string) $value)))
            ->filter(fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();

        $submission = LeadSubmission::query()->create([
            'form_name' => $this->truncate((string) data_get($payload, 'form', 'site-form'), 120),
            'source' => $source,
            'name' => $this->nullableTrim(data_get($payload, 'name')),
            'phone' => $this->truncate((string) $this->nullableTrim(data_get($payload, 'phone')), 60),
            'email' => $this->nullableTrim(data_get($payload, 'email')),
            'channel' => $channel,
            'destination' => $this->buildDestination($channel, $recipients, $source),
            'payload' => $payload,
            'is_sent' => false,
        ]);

        try {
            if ($channel === 'email') {
                $this->sendEmail($submission, $recipients);
            } elseif ($channel === 'devbase_crm') {
                $this->sendToDevbase($submission, $payload, $source);
            } elseif ($channel === 'custom_crm') {
                $this->sendToCustomCrm($submission, $payload, $source);
            } elseif ($channel === 'g_plus') {
                $this->sendToGPlus($submission, $payload, $source);
            } elseif ($channel === 'leadconnectorhq') {
                $this->sendToLeadConnectorHq($submission, $payload, $source);
            } else {
                throw new \RuntimeException("Unsupported lead channel: {$channel}");
            }
        } catch (Throwable $e) {
            $submission->update([
                'is_sent' => false,
                'error_text' => $this->truncate($e->getMessage(), 5000),
            ]);
        }

        return $submission->fresh();
    }

    protected function sendEmail(LeadSubmission $submission, array $recipients): void
    {
        if ($recipients === []) {
            $submission->update(['error_text' => 'No recipient emails configured.']);
            return;
        }

        $subject = 'New lead #' . $submission->id . ' (' . ($submission->form_name ?: 'site-form') . ')';

        $lines = [
            'Lead #' . $submission->id,
            'Form: ' . ($submission->form_name ?: '-'),
            'Name: ' . ($submission->name ?: '-'),
            'Phone: ' . ($submission->phone ?: '-'),
            'Email: ' . ($submission->email ?: '-'),
            '',
            'Payload:',
            json_encode($submission->payload ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '{}',
        ];

        try {
            Mail::send('emails.lead', ['submission' => $submission], function ($message) use ($recipients, $subject): void {
                $message->to($recipients)->subject($subject);
            });

            $submission->update([
                'is_sent' => true,
                'sent_at' => now(),
                'error_text' => null,
            ]);
        } catch (Throwable $e) {
            $submission->update([
                'is_sent' => false,
                'error_text' => $this->truncate($e->getMessage(), 5000),
            ]);
        }
    }

    protected function sendToDevbase(LeadSubmission $submission, array $payload, string $source): void
    {
        $response = $this->devbaseCrmService->sendLead($payload, [
            'source' => $source,
            'lead_id' => $submission->id,
            'url' => data_get($payload, 'url')
                ?: data_get($payload, 'referrer')
                ?: data_get($payload, 'referer'),
        ]);

        $submission->update([
            'is_sent' => true,
            'sent_at' => now(),
            'error_text' => null,
            'destination' => array_merge((array) $submission->destination, [
                'response' => $response,
            ]),
        ]);
    }

    protected function sendToCustomCrm(LeadSubmission $submission, array $payload, string $source): void
    {
        $response = $this->customCrmService->sendLead($payload, [
            'source' => $source,
            'lead_id' => $submission->id,
            'url' => data_get($payload, 'url')
                ?: data_get($payload, 'referrer')
                ?: data_get($payload, 'referer'),
        ]);

        $submission->update([
            'is_sent' => true,
            'sent_at' => now(),
            'error_text' => null,
            'destination' => array_merge((array) $submission->destination, [
                'response' => $response,
            ]),
        ]);
    }

    protected function sendToGPlus(LeadSubmission $submission, array $payload, string $source): void
    {
        $response = $this->gPlusCrmService->sendLead($payload, [
            'source' => $source,
            'lead_id' => $submission->id,
            'url' => data_get($payload, 'url')
                ?: data_get($payload, 'referrer')
                ?: data_get($payload, 'referer'),
            'ip' => data_get($payload, 'ip'),
            'lang' => data_get($payload, 'lang'),
        ]);

        $submission->update([
            'is_sent' => true,
            'sent_at' => now(),
            'error_text' => null,
            'destination' => array_merge((array) $submission->destination, [
                'response' => $response,
            ]),
        ]);
    }

    protected function sendToLeadConnectorHq(LeadSubmission $submission, array $payload, string $source): void
    {
        $response = $this->leadConnectorHqCrmService->sendLead($payload, [
            'source' => $source,
            'lead_id' => $submission->id,
            'url' => data_get($payload, 'url')
                ?: data_get($payload, 'referrer')
                ?: data_get($payload, 'referer'),
        ]);

        $submission->update([
            'is_sent' => true,
            'sent_at' => now(),
            'error_text' => null,
            'destination' => array_merge((array) $submission->destination, [
                'response' => $response,
            ]),
        ]);
    }

    protected function normalizeChannel(string $channel): string
    {
        return in_array($channel, ['email', 'devbase_crm', 'custom_crm', 'g_plus', 'leadconnectorhq'], true) ? $channel : 'email';
    }

    protected function normalizeSource(string $source): string
    {
        $source = trim($source);

        return $source !== '' ? $source : 'site';
    }

    protected function buildDestination(string $channel, array $recipients, string $source): array
    {
        return match ($channel) {
            'devbase_crm' => [
                'channel' => $channel,
                'source' => $source,
            ],
            'custom_crm' => [
                'channel' => $channel,
                'source' => $source,
            ],
            'g_plus' => [
                'channel' => $channel,
                'source' => $source,
            ],
            'leadconnectorhq' => [
                'channel' => $channel,
                'source' => $source,
            ],
            default => [
                'channel' => $channel,
                'emails' => $recipients,
                'source' => $source,
            ],
        };
    }

    protected function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    protected function truncate(string $value, int $max): string
    {
        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) : $value;
    }
}
