<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AfricasTalkingSmsControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.africastalking.username', 'my-app');
        config()->set('services.africastalking.api_key', 'at-key');
        config()->set('services.africastalking.sender_id', 'ACME');
    }

    public function test_the_africas_talking_dashboard_loads(): void
    {
        $response = $this->get(route('africastalking.dashboard'));

        $response
            ->assertOk()
            ->assertSeeText("Africa's Talking")
            ->assertSeeText('ACME');
    }

    public function test_it_sends_messages_through_the_messaging_endpoint(): void
    {
        Http::fake([
            'https://api.africastalking.com/version1/messaging' => Http::response([
                'SMSMessageData' => [
                    'Message' => 'Sent to 2/2 Total Cost: KES 0.8000',
                    'Recipients' => [
                        [
                            'number' => '254712345678',
                            'status' => 'Success',
                            'statusCode' => 101,
                            'cost' => 'KES 0.4000',
                            'messageId' => 'ATPid_Sample1',
                        ],
                        [
                            'number' => '254711123456',
                            'status' => 'Success',
                            'statusCode' => 101,
                            'cost' => 'KES 0.4000',
                            'messageId' => 'ATPid_Sample2',
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->followingRedirects()->post(route('africastalking.send'), [
            'recipients' => "254712345678\n254711123456",
            'message' => 'Africa talking bulk SMS',
            'enqueue' => '1',
        ]);

        $response
            ->assertOk()
            ->assertSeeText('Sent to 2/2 Total Cost: KES 0.8000')
            ->assertSeeText('254712345678')
            ->assertSeeText('254711123456');

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();
            $headers = $request->headers();

            return $request->url() === 'https://api.africastalking.com/version1/messaging'
                && (($headers['apikey'][0] ?? null) === 'at-key')
                && $data['username'] === 'my-app'
                && $data['from'] === 'ACME'
                && $data['to'] === '254712345678,254711123456'
                && $data['message'] === 'Africa talking bulk SMS'
                && (string) ($data['enqueue'] ?? '') === '1';
        });
    }

    public function test_sandbox_username_uses_the_sandbox_base_url(): void
    {
        config()->set('services.africastalking.username', 'sandbox');

        Http::fake([
            'https://api.sandbox.africastalking.com/version1/messaging' => Http::response([
                'SMSMessageData' => [
                    'Message' => 'Sent to 1/1 Total Cost: KES 0.0000',
                    'Recipients' => [
                        [
                            'number' => '254712345678',
                            'status' => 'Success',
                            'statusCode' => 101,
                            'cost' => 'KES 0.0000',
                            'messageId' => 'ATPid_Sandbox',
                        ],
                    ],
                ],
            ]),
        ]);

        $this->post(route('africastalking.send'), [
            'recipients' => '254712345678',
            'message' => 'Sandbox message',
        ]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.africastalking.com/version1/messaging');
    }
}
