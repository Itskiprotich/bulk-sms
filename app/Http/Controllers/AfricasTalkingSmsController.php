<?php

namespace App\Http\Controllers;

use App\Exceptions\AfricasTalkingSmsException;
use App\Http\Requests\SendAfricasTalkingSmsRequest;
use App\Services\AfricasTalkingSmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AfricasTalkingSmsController extends Controller
{
    public function __construct(
        private readonly AfricasTalkingSmsService $smsService,
    ) {
    }

    public function index(): View
    {
        return view('sms.africastalking', [
            'senderId' => (string) config('services.africastalking.sender_id'),
            'missingConfiguration' => $this->smsService->missingConfiguration(),
            'docsUrl' => 'https://developers.africastalking.com/docs/sms/sending/bulk',
            'baseUrl' => $this->smsService->baseUrl(),
        ]);
    }

    public function store(SendAfricasTalkingSmsRequest $request): RedirectResponse
    {
        try {
            $delivery = $this->smsService->send(
                recipients: $request->validated('recipient_list'),
                message: $request->validated('message'),
                enqueue: $request->boolean('enqueue'),
            );
        } catch (AfricasTalkingSmsException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors(['sms' => $exception->getMessage()]);
        }

        return to_route('africastalking.dashboard')
            ->withInput()
            ->with('delivery', $delivery);
    }
}
