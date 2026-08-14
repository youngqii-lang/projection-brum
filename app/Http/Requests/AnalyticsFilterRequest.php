<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnalyticsFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'metric' => ['sometimes', 'string', Rule::in([
                'revenue', 'transactions', 'downloader', 'conversion', 'user_baru', 'repeat_order',
            ])],
            'granularity' => ['sometimes', 'string', Rule::in(['daily', 'weekly', 'monthly'])],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'platform' => ['sometimes', 'array'],
            'platform.*' => ['string'],
        ];
    }
}