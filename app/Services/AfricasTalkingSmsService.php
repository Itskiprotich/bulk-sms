<?php

namespace App\Services;

use App\Exceptions\AfricasTalkingSmsException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class AfricasTalkingSmsService
{
    public function missingConfiguration(): array
    {
        return collect([
            'AFRICASTALKING_USERNAME' => config('services.africastalking.username'),
            'AFRICASTALKING_API_KEY' => config('services.africastalking.api_key'),
            'AFRICASTALKING_SENDER_ID' => config('services.africastalking.sender_id'),
        ])
            ->filter(fn (mixed $value): bool => blank($value))
            ->keys()
            ->values()
            ->all();
    }

    public function baseUrl(): string
    {
        $configuredBaseUrl = config('services.africastalking.base_url');

        if (filled($configuredBaseUrl)) {
            return rtrim((string) $configuredBaseUrl, '/');
        }

        return config('services.africastalking.username') === 'sandbox'
            ? 'https://api.sandbox.africastalking.com/version1'
            : 'https://api.africastalking.com/version1';
    }

    public function send(array $recipients, string $message, bool $enqueue = false): array
    {
        $this->ensureConfigured();

        $payload = [
            'username' => config('services.africastalking.username'),
            'to' => implode(',', $recipients),
            'message' => $message,
            'from' => config('services.africastalking.sender_id'),
        ];

        if ($enqueue) {
            $payload['enqueue'] = 1;
        }

        $response = $this->post('messaging', $payload);

        return $this->summarizeResponse($recipients, $message, $enqueue, $response);
    }

    private function post(string $endpoint, array $payload): array
    {
        try {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->withHeaders([
                    'apikey' => (string) config('services.africastalking.api_key'),
                ])
                ->asForm()
                ->timeout((int) config('services.africastalking.timeout', 15))
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new AfricasTalkingSmsException(
                'Could not reach Africa\'s Talking. Confirm your internet connection and API credentials.',
                previous: $exception,
            );
        } catch (Throwable $exception) {
            throw new AfricasTalkingSmsException(
                'Africa\'s Talking could not process the request right now.',
                previous: $exception,
            );
        }

        if (! $response->successful()) {
            $description = $response->json('SMSMessageData.Message')
                ?? $response->json('message')
                ?? $response->body()
                ?? 'Unexpected empty response.';

            throw new AfricasTalkingSmsException(
                sprintf('Africa\'s Talking returned HTTP %d: %s', $response->status(), trim((string) $description)),
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new AfricasTalkingSmsException('Africa\'s Talking returned a response that could not be parsed.');
        }

        return $data;
    }

    private function summarizeResponse(array $recipients, string $message, bool $enqueue, array $response): array
    {
        $normalizedResponses = collect(data_get($response, 'SMSMessageData.Recipients', []))
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(fn (array $item): array => $this->normalizeResponseItem($item))
            ->values();

        return [
            'mode' => count($recipients) > 1 ? 'Bulk send' : 'Single recipient',
            'endpoint' => 'messaging',
            'recipient_count' => count($recipients),
            'message_preview' => mb_strimwidth($message, 0, 160, '...'),
            'sender_id' => (string) config('services.africastalking.sender_id'),
            'enqueue' => $enqueue,
            'provider_message' => (string) data_get($response, 'SMSMessageData.Message', ''),
            'success_count' => $normalizedResponses->where('successful', true)->count(),
            'failure_count' => $normalizedResponses->where('successful', false)->count(),
            'recipients' => $recipients,
            'responses' => $normalizedResponses->all(),
            'raw_response' => $response,
        ];
    }

    private function normalizeResponseItem(array $item): array
    {
        $statusCode = is_numeric($item['statusCode'] ?? null) ? (int) $item['statusCode'] : null;
        $status = (string) ($item['status'] ?? 'Unknown');

        return [
            'status_code' => $statusCode,
            'status' => $status,
            'number' => (string) ($item['number'] ?? ''),
            'message_id' => $item['messageId'] ?? null,
            'cost' => $item['cost'] ?? null,
            'successful' => $this->wasSuccessful($statusCode, $status),
        ];
    }

    private function wasSuccessful(?int $statusCode, string $status): bool
    {
        if ($statusCode !== null) {
            return $statusCode >= 100 && $statusCode < 200;
        }

        return Str::contains(Str::lower($status), ['success', 'sent', 'queued', 'submitted']);
    }

    private function ensureConfigured(): void
    {
        $missing = $this->missingConfiguration();

        if ($missing !== []) {
            throw new AfricasTalkingSmsException(
                sprintf('Set %s in your .env file before sending messages.', implode(', ', $missing)),
            );
        }
    }
}
