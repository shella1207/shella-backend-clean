<?php

namespace App\Http\Requests\Api\V1\Analytics;

use Illuminate\Foundation\Http\FormRequest;

class MostPurchasedRequest extends FormRequest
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
            'limit' => 'integer|min:1|max:100',
            'period' => 'required|string|in:week,month,3m,6m,year,all',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'limit.integer' => 'Limit must be a number',
            'limit.min' => 'Limit must be at least 1',
            'limit.max' => 'Limit cannot exceed 100',
            'period.required' => 'Period is required',
            'period.in' => 'Period must be one of: week, month, 3m, 6m, year, all',
        ];
    }

    /**
     * Get the validated data with defaults.
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);
        
        // Set default limit if not provided
        if (!isset($validated['limit'])) {
            $validated['limit'] = 10;
        }
        
        return $validated;
    }
}
