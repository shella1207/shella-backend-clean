<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @property int parent_id
 * @property array name
 * @property array lang
 * @property int position
 */
class CategoryAddRequest extends FormRequest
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
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|max:100',
            'name.0' => 'required',
            'image' => 'required_if:position,==,0',
            // 'p_margin'=> 'required|min:0|max:100',
            // 'store_id' => 'nullable|exists:stores,id'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => translate('messages.Name is required!'),
            'image.required_if' => translate('messages.Image is required!'),
            'name.0.required' => translate('default_name_is_required'),
            'store_id.exists' => translate('messages.invalid_store_selected'),
        ];
    }
}
