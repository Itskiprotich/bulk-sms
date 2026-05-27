<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Bulk SMS | Africa's Talking</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body>
        @php
            $delivery = session('delivery');
            $responses = $delivery['responses'] ?? [];
        @endphp

        <main class="relative mx-auto flex min-h-screen w-full max-w-7xl flex-col gap-8 px-6 py-8 lg:px-8 lg:py-12">
            <nav class="flex flex-wrap items-center gap-3">
                <a
                    @class([
                        'secondary-chip',
                        'is-active' => request()->routeIs('sms.*'),
                    ])
                    href="{{ route('sms.dashboard') }}"
                >
                    Advanta QuickSMS
                </a>
                <a
                    @class([
                        'secondary-chip',
                        'is-active' => request()->routeIs('africastalking.*'),
                    ])
                    href="{{ route('africastalking.dashboard') }}"
                >
                    Africa&apos;s Talking
                </a>
            </nav>

            <div class="grid items-start gap-8 lg:grid-cols-[1.05fr_0.95fr]">
                <section class="space-y-6">
                    <div class="glass-panel overflow-hidden p-8 lg:p-10">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-teal-500 via-sky-400 to-orange-400"></div>

                        <div class="relative space-y-6">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="secondary-chip">Africa&apos;s Talking</span>
                                <span class="secondary-chip" data-send-mode>Single recipient</span>
                            </div>

                            <div class="space-y-4">
                                <p class="text-sm font-semibold uppercase tracking-[0.25em] text-slate-500">Bulk SMS Console</p>
                                <h1 class="max-w-3xl text-4xl font-semibold tracking-tight text-slate-950 sm:text-5xl">
                                    Send one-off and bulk messages through Africa&rsquo;s Talking with the sender ID stored in
                                    your environment.
                                </h1>
                                <p class="max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
                                    This screen targets the documented <code>/version1/messaging</code> API and submits the
                                    provider&rsquo;s expected <code>username</code>, <code>to</code>, <code>message</code>,
                                    <code>from</code>, and optional <code>enqueue</code> fields.
                                </p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3">
                                <article class="metric-card">
                                    <p class="metric-number">1</p>
                                    <p class="metric-label">messaging endpoint for single and bulk sends</p>
                                </article>
                                <article class="metric-card">
                                    <p class="metric-number">FORM</p>
                                    <p class="metric-label">payload is submitted as form data, matching the official SDK</p>
                                </article>
                                <article class="metric-card">
                                    <p class="metric-number">ENV</p>
                                    <p class="metric-label">sender ID is read from <code>AFRICASTALKING_SENDER_ID</code></p>
                                </article>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <article class="glass-panel p-6">
                            <p class="panel-kicker">API Rules</p>
                            <ul class="space-y-3 text-sm leading-6 text-slate-600">
                                <li>Enter one number per line, or separate recipients with commas or semicolons.</li>
                                <li>The app posts recipients as a comma-separated <code>to</code> value to the messaging endpoint.</li>
                                <li>Enable <code>enqueue</code> when you want Africa&rsquo;s Talking to accept the batch
                                    without waiting for telco acknowledgement.</li>
                            </ul>
                        </article>

                        <article class="glass-panel p-6">
                            <p class="panel-kicker">Configuration</p>

                            @if ($missingConfiguration !== [])
                                <div class="status-panel status-panel-warning mt-4">
                                    <p class="font-semibold text-slate-950">Missing environment values</p>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">
                                        Set {{ implode(', ', $missingConfiguration) }} in your <code>.env</code> file before
                                        sending messages.
                                    </p>
                                </div>
                            @else
                                <div class="status-panel status-panel-success mt-4">
                                    <p class="font-semibold text-slate-950">Africa&rsquo;s Talking credentials detected</p>
                                    <p class="mt-2 text-sm leading-6 text-slate-700">
                                        The configured sender ID is <strong>{{ $senderId }}</strong>.
                                    </p>
                                </div>
                            @endif

                            <div class="mt-5 flex flex-wrap items-center gap-3">
                                <a class="secondary-chip" href="{{ $docsUrl }}" target="_blank" rel="noreferrer">
                                    Open official bulk guide
                                </a>
                                <span class="text-sm text-slate-500">Base URL: <code>{{ $baseUrl }}</code></span>
                            </div>
                        </article>
                    </div>
                </section>

                <section class="glass-panel p-7 sm:p-8">
                    <div class="space-y-2">
                        <p class="panel-kicker">Compose Message</p>
                        <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Africa&apos;s Talking send form</h2>
                        <p class="text-sm leading-6 text-slate-600">
                            The same messaging endpoint handles one recipient or a list of recipients.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div class="status-panel status-panel-danger mt-6">
                            <p class="font-semibold text-slate-950">Something needs attention</p>
                            <ul class="mt-3 space-y-2 text-sm leading-6 text-slate-700">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form class="mt-6 space-y-5" method="POST" action="{{ route('africastalking.send') }}">
                        @csrf

                        <div>
                            <span class="field-label">Configured sender ID</span>
                            <div class="field-input flex items-center justify-between gap-3" aria-disabled="true">
                                <span>{{ $senderId ?: 'Set AFRICASTALKING_SENDER_ID in .env' }}</span>
                                <span class="secondary-chip">from .env</span>
                            </div>
                        </div>

                        <div>
                            <label class="field-label" for="recipients">Recipients</label>
                            <textarea
                                class="field-textarea"
                                id="recipients"
                                name="recipients"
                                rows="6"
                                placeholder="254712345678&#10;254712345679"
                                data-recipient-input
                                data-single-hint="Africa's Talking uses the same messaging endpoint for single-recipient sends."
                                data-bulk-hint="Enable enqueue if you want the API to accept a large batch without waiting for telco acknowledgement."
                                required
                            >{{ old('recipients') }}</textarea>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
                                <span data-recipient-count>No recipients yet</span>
                                <span>The app submits recipients as a comma-separated <code>to</code> payload.</span>
                            </div>
                        </div>

                        <div>
                            <label class="field-label" for="message">Message</label>
                            <textarea
                                class="field-textarea"
                                id="message"
                                name="message"
                                rows="6"
                                placeholder="Type the SMS content you want sent."
                                required
                            >{{ old('message') }}</textarea>
                        </div>

                        <div>
                            <label class="field-label" for="enqueue">Delivery mode</label>
                            <label class="mt-3 flex items-start gap-3 rounded-[1.1rem] border border-slate-200 bg-white/70 px-4 py-4 text-sm text-slate-600">
                                <input
                                    class="mt-1 h-4 w-4 rounded border-slate-300 text-orange-600 focus:ring-orange-400"
                                    id="enqueue"
                                    name="enqueue"
                                    type="checkbox"
                                    value="1"
                                    @checked(old('enqueue'))
                                >
                                <span>
                                    Enable <strong>enqueue</strong> to let Africa&rsquo;s Talking accept the batch without
                                    waiting for telco acknowledgement.
                                </span>
                            </label>
                            <p class="mt-3 text-sm leading-6 text-slate-500" data-schedule-hint>
                                Africa&apos;s Talking uses the same messaging endpoint for single-recipient sends.
                            </p>
                        </div>

                        <button class="primary-button w-full" type="submit">Send with Africa&apos;s Talking</button>
                    </form>
                </section>
            </div>

            @if ($delivery)
                <section class="glass-panel p-7 sm:p-8">
                    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p class="panel-kicker">Delivery Summary</p>
                            <h2 class="text-2xl font-semibold tracking-tight text-slate-950">
                                {{ $delivery['mode'] }} response from <code>{{ $delivery['endpoint'] }}</code>
                            </h2>
                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                {{ $delivery['success_count'] }} successful, {{ $delivery['failure_count'] }} failed,
                                {{ $delivery['recipient_count'] }} total recipient{{ $delivery['recipient_count'] === 1 ? '' : 's' }}.
                            </p>
                            @if ($delivery['provider_message'])
                                <p class="mt-2 text-sm leading-6 text-slate-600">
                                    {{ $delivery['provider_message'] }}
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <span class="secondary-chip">Sender ID: {{ $delivery['sender_id'] }}</span>
                            <span class="secondary-chip">Enqueue: {{ $delivery['enqueue'] ? 'enabled' : 'disabled' }}</span>
                        </div>
                    </div>

                    <div class="mt-6 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="result-table min-w-full">
                                <thead>
                                    <tr>
                                        <th>Recipient</th>
                                        <th>Status Code</th>
                                        <th>Status</th>
                                        <th>Cost</th>
                                        <th>Message ID</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($responses as $response)
                                        <tr>
                                            <td>{{ $response['number'] ?: 'Unavailable' }}</td>
                                            <td>
                                                <span @class([
                                                    'inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                                                    'bg-emerald-100 text-emerald-800' => $response['successful'],
                                                    'bg-rose-100 text-rose-800' => ! $response['successful'],
                                                ])>
                                                    {{ $response['status_code'] ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>{{ $response['status'] }}</td>
                                            <td>{{ $response['cost'] ?? 'Unavailable' }}</td>
                                            <td>{{ $response['message_id'] ?? 'Unavailable' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-6 text-center text-sm text-slate-500">
                                                Africa&apos;s Talking returned no per-recipient response entries.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-6">
                        <p class="field-label">Raw provider response</p>
                        <pre class="response-json">{{ json_encode($delivery['raw_response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                </section>
            @endif
        </main>
    </body>
</html>
