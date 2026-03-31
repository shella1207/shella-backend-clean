<?php

namespace App\Http\Requests\Api\V1\Analytics;

use Illuminate\Foundation\Http\FormRequest;

class SpendingTrendsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'period' => 'required|string|in:week,weekly,month,monthly,daily',
            'range' => 'sometimes|integer|min:1|max:52',
        ];
    }
    
    /**
     * Get validated data with defaults
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'range' => $this->input('range', 12), // Default to 12 periods
        ]);
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'period.required' => 'Period is required',
            'period.in' => 'Period must be one of: weekly, monthly, daily',
            'range.required' => 'Range is required',
            'range.integer' => 'Range must be a number',
            'range.min' => 'Range must be at least 1',
            'range.max' => 'Range cannot exceed 52',
        ];
    }
}
