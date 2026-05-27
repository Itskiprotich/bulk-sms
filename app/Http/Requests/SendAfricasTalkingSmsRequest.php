<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendAfricasTalkingSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string'],
            'recipients' => ['required', 'string'],
            'recipient_list' => ['required', 'array', 'min:1'],
            'recipient_list.*' => ['required', 'distinct:strict', 'regex:/^\d{10,15}$/'],
            'enqueue' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'recipient_list' => 'recipients',
            'recipient_list.*' => 'recipient',
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_list.*.regex' => 'Each recipient must be a valid phone number with 10 to 15 digits.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $rawRecipients = $this->string('recipients')->toString();

        $recipientList = collect(preg_split('/[\r\n,;]+/', $rawRecipients) ?: [])
            ->map(fn (string $value): string => preg_replace('/\D+/', '', trim($value)) ?? '')
            ->filter()
            ->values()
            ->all();

        $this->merge([
            'message' => trim($this->string('message')->toString()),
            'recipient_list' => $recipientList,
            'enqueue' => $this->boolean('enqueue'),
        ]);
    }
}
