<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BulkSmsControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.advanta_sms.partner_id', '12345');
        config()->set('services.advanta_sms.api_key', 'advanta-key');
        config()->set('services.advanta_sms.shortcode', 'ACME');
        config()->set('services.advanta_sms.base_url', 'https://quicksms.advantasms.com/api/services');
    }

    public function test_the_dashboard_loads(): void
    {
        $response = $this->get(route('sms.dashboard'));

        $response
            ->assertOk()
            ->assertSeeText('Bulk SMS Console')
            ->assertSeeText('Advanta send form');
    }

    public function test_it_sends_a_single_recipient_message(): void
    {
        Http::fake([
            'https://quicksms.advantasms.com/api/services/sendsms/' => Http::response([
                'responses' => [
                    [
                        'respose-code' => 200,
                        'response-description' => 'Success',
                        'mobile' => '254712345678',
                        'messageid' => 8290842,
                        'networkid' => '1',
                    ],
                ],
            ]),
        ]);

        $response = $this->followingRedirects()->post(route('sms.send'), [
            'shortcode' => 'ACME',
            'recipients' => '254712345678',
            'message' => 'A test SMS',
            'scheduled_for' => '2026-06-01T08:30',
        ]);

        $response
            ->assertOk()
            ->assertSeeText('Delivery Summary')
            ->assertSeeText('Single recipient')
            ->assertSeeText('254712345678');

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'https://quicksms.advantasms.com/api/services/sendsms/'
                && $data['partnerID'] === '12345'
                && $data['apikey'] === 'advanta-key'
                && $data['shortcode'] === 'ACME'
                && $data['mobile'] === '254712345678'
                && $data['message'] === 'A test SMS'
                && $data['timeToSend'] === '2026-06-01 08:30';
        });
    }

    public function test_it_sends_a_bulk_message_for_multiple_recipients(): void
    {
        Http::fake([
            'https://quicksms.advantasms.com/api/services/sendbulk/' => Http::response([
                'responses' => [
                    [
                        'respose-code' => 200,
                        'response-description' => 'Success',
                        'mobile' => '0712345678',
                        'messageid' => 75085465,
                        'clientsmsid' => '1234',
                        'networkid' => '2',
                    ],
                    [
                        'respose-code' => 200,
                        'response-description' => 'Success',
                        'mobile' => '254711123456',
                        'messageid' => 75085466,
                        'clientsmsid' => '1235',
                        'networkid' => '1',
                    ],
                ],
            ]),
        ]);

        $response = $this->followingRedirects()->post(route('sms.send'), [
            'shortcode' => 'ACME',
            'recipients' => "0712345678\n254711123456",
            'message' => 'Bulk test SMS',
        ]);

        $response
            ->assertOk()
            ->assertSeeText('Bulk send')
            ->assertSeeText('0712345678')
            ->assertSeeText('254711123456');

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === 'https://quicksms.advantasms.com/api/services/sendbulk/'
                && $data['count'] === 2
                && count($data['smslist']) === 2
                && $data['smslist'][0]['partnerID'] === '12345'
                && $data['smslist'][0]['apikey'] === 'advanta-key'
                && $data['smslist'][0]['mobile'] === '0712345678'
                && $data['smslist'][1]['mobile'] === '254711123456'
                && $data['smslist'][0]['shortcode'] === 'ACME'
                && $data['smslist'][1]['message'] === 'Bulk test SMS';
        });
    }

    public function test_it_rejects_scheduled_bulk_messages(): void
    {
        $response = $this->post(route('sms.send'), [
            'shortcode' => 'ACME',
            'recipients' => "0712345678\n254711123456",
            'message' => 'Bulk test SMS',
            'scheduled_for' => '2026-06-01T08:30',
        ]);

        $response->assertSessionHasErrors('scheduled_for');
        Http::assertNothingSent();
    }
}
