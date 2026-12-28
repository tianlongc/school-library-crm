<?php

namespace App\Http\Requests\Loan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCirculationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('circulation.settings.update') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'loan_period_days' => ['required', 'integer', 'between:1,365'],
            'renewal_period_days' => ['required', 'integer', 'between:1,365'],
            'max_renewals' => ['required', 'integer', 'between:0,20'],
            'max_outstanding_loans' => ['present', 'nullable', 'integer', 'between:1,1000'],
            'expected_version' => ['required', 'integer', 'min:0'],
        ];
    }
}
