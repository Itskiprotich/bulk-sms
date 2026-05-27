<?php

namespace App\Http\Requests;

use App\Services\AdvantaSmsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SendBulkSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shortcode' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string'],
            'recipients' => ['required', 'string'],
            'recipient_list' => ['required', 'array', 'min:1', 'max:'.AdvantaSmsService::BULK_LIMIT],
            'recipient_list.*' => ['required', 'distinct:strict', 'regex:/^\d{10,15}$/'],
            'scheduled_for' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function attributes(): array
    {
        return [
            'recipient_list' => 'recipients',
            'recipient_list.*' => 'recipient',
            'scheduled_for' => 'scheduled time',
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_list.max' => 'Advanta allows up to 20 recipients per bulk request.',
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
            'shortcode' => trim($this->string('shortcode')->toString()),
            'message' => trim($this->string('message')->toString()),
            'recipient_list' => $recipientList,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $recipientCount = count($this->input('recipient_list', []));

            if ($recipientCount > 1 && filled($this->input('scheduled_for'))) {
                $validator->errors()->add(
                    'scheduled_for',
                    'Scheduling is available only for single-recipient sends.',
                );
            }
        });
    }
}
