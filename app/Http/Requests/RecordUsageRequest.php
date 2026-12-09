<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordUsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->customer !== null;
    }
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:191'],
            'units'           => ['required', 'integer', 'min:1'],
            'event_date'      => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'idempotency_key கட்டாயம் தேவை — retry safety-க்கு.',
        ];
    }
}