<?php

namespace App\Http\Controllers;

use App\Exceptions\AdvantaSmsException;
use App\Http\Requests\SendBulkSmsRequest;
use App\Services\AdvantaSmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BulkSmsController extends Controller
{
    public function __construct(
        private readonly AdvantaSmsService $smsService,
    ) {
    }

    public function index(): View
    {
        return view('sms.dashboard', [
            'defaultShortcode' => (string) config('services.advanta_sms.shortcode'),
            'missingConfiguration' => $this->smsService->missingConfiguration(),
            'docsUrl' => 'https://www.advantasms.com/bulksms-api',
        ]);
    }

    public function store(SendBulkSmsRequest $request): RedirectResponse
    {
        try {
            $delivery = $this->smsService->send(
                recipients: $request->validated('recipient_list'),
                message: $request->validated('message'),
                shortcode: $request->validated('shortcode'),
                scheduledFor: $request->date('scheduled_for'),
            );
        } catch (AdvantaSmsException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['sms' => $exception->getMessage()]);
        }

        return to_route('sms.dashboard')
            ->withInput()
            ->with('delivery', $delivery);
    }
}
