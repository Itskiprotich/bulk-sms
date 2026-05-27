<?php

namespace App\Services;

use App\Exceptions\AdvantaSmsException;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class AdvantaSmsService
{
    public const BULK_LIMIT = 20;

    public function missingConfiguration(): array
    {
        return collect([
            'ADVANTA_SMS_PARTNER_ID' => config('services.advanta_sms.partner_id'),
            'ADVANTA_SMS_API_KEY' => config('services.advanta_sms.api_key'),
        ])
            ->filter(fn (mixed $value): bool => blank($value))
            ->keys()
            ->values()
            ->all();
    }

    public function send(array $recipients, string $message, string $shortcode, ?CarbonInterface $scheduledFor = null): array
    {
        $this->ensureConfigured();

        if (blank($shortcode)) {
            throw new AdvantaSmsException('Provide a sender ID or shortcode before sending a message.');
        }

        return count($recipients) === 1
            ? $this->sendSingle($recipients[0], $message, $shortcode, $scheduledFor)
            : $this->sendBulk($recipients, $message, $shortcode);
    }

    private function sendSingle(string $recipient, string $message, string $shortcode, ?CarbonInterface $scheduledFor): array
    {
        $payload = [
            'apikey' => config('services.advanta_sms.api_key'),
            'partnerID' => config('services.advanta_sms.partner_id'),
            'message' => $message,
            'shortcode' => $shortcode,
            'mobile' => $recipient,
        ];

        if ($scheduledFor !== null) {
            $payload['timeToSend'] = $scheduledFor->format('Y-m-d H:i');
        }

        $response = $this->post('sendsms/', $payload);

        return $this->summarizeResponse(
            endpoint: 'sendsms/',
            mode: 'Single recipient',
            recipients: [$recipient],
            message: $message,
            shortcode: $shortcode,
            scheduledFor: $payload['timeToSend'] ?? null,
            response: $response,
        );
    }

    private function sendBulk(array $recipients, string $message, string $shortcode): array
    {
        $payload = [
            'count' => count($recipients),
            'smslist' => array_map(
                fn (string $recipient, int $index): array => [
                    'partnerID' => config('services.advanta_sms.partner_id'),
                    'apikey' => config('services.advanta_sms.api_key'),
                    'pass_type' => 'plain',
                    'clientsmsid' => $this->makeClientSmsId($index),
                    'mobile' => $recipient,
                    'message' => $message,
                    'shortcode' => $shortcode,
                ],
                $recipients,
                array_keys($recipients),
            ),
        ];

        $response = $this->post('sendbulk/', $payload);

        return $this->summarizeResponse(
            endpoint: 'sendbulk/',
            mode: 'Bulk send',
            recipients: $recipients,
            message: $message,
            shortcode: $shortcode,
            scheduledFor: null,
            response: $response,
        );
    }

    private function post(string $endpoint, array $payload): array
    {
        try {
            $response = Http::baseUrl(rtrim((string) config('services.advanta_sms.base_url'), '/'))
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('services.advanta_sms.timeout', 15))
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new AdvantaSmsException(
                'Could not reach Advanta SMS. Confirm your internet connection and API base URL.',
                previous: $exception,
            );
        } catch (Throwable $exception) {
            throw new AdvantaSmsException(
                'Advanta SMS could not process the request right now.',
                previous: $exception,
            );
        }

        if (! $response->successful()) {
            $description = $response->json('message')
                ?? $response->json('error')
                ?? $response->body()
                ?? 'Unexpected empty response.';

            throw new AdvantaSmsException(
                sprintf('Advanta SMS returned HTTP %d: %s', $response->status(), trim((string) $description)),
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new AdvantaSmsException('Advanta SMS returned a response that could not be parsed.');
        }

        return $data;
    }

    private function summarizeResponse(
        string $endpoint,
        string $mode,
        array $recipients,
        string $message,
        string $shortcode,
        ?string $scheduledFor,
        array $response,
    ): array {
        $responses = collect($response['responses'] ?? [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(fn (array $item): array => $this->normalizeResponseItem($item))
            ->values();

        return [
            'mode' => $mode,
            'endpoint' => $endpoint,
            'recipient_count' => count($recipients),
            'message_preview' => mb_strimwidth($message, 0, 160, '...'),
            'shortcode' => $shortcode,
            'scheduled_for' => $scheduledFor,
            'success_count' => $responses->where('code', 200)->count(),
            'failure_count' => $responses->where('code', '!=', 200)->count(),
            'recipients' => $recipients,
            'responses' => $responses->all(),
            'raw_response' => $response,
        ];
    }

    private function normalizeResponseItem(array $item): array
    {
        return [
            'code' => (int) ($item['respose-code'] ?? $item['response-code'] ?? 0),
            'description' => (string) ($item['response-description'] ?? 'Unknown response'),
            'mobile' => (string) ($item['mobile'] ?? ''),
            'message_id' => $item['messageid'] ?? null,
            'client_sms_id' => $item['clientsmsid'] ?? null,
            'network_id' => $item['networkid'] ?? null,
        ];
    }

    private function ensureConfigured(): void
    {
        $missing = $this->missingConfiguration();

        if ($missing !== []) {
            throw new AdvantaSmsException(
                sprintf('Set %s in your .env file before sending messages.', implode(', ', $missing)),
            );
        }
    }

    private function makeClientSmsId(int $index): string
    {
        return now()->utc()->format('ymdHis').str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
    }
}
