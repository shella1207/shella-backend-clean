<?php

namespace Modules\QidhaWallet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWalletPersonalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
    

        return [
            'first_name' => 'required|string|max:255',
            'grandfather_name' => 'required|string|max:255',
            'father_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'birth_date' => 'required|date',
            'national_id' => 'required|string|max:255',
            'marital_status' => 'required|in:single,married,absolute',
            'number_of_family_members' => 'required|integer|min:1',
            'identity_card_number' => 'required|numeric|unique:wallet_personal_infos,identity_card_number',
            'end_date' => 'required|date',
            'mobile' => 'required|string|max:20|unique:wallet_personal_infos,mobile',
            'house_type' => 'required|in:apartment,villa,castle,ground_floor',
            'city' => 'required|string|max:255',
            'neighborhood' => 'required|string|max:255',
            'name_of_employer' => 'required|string|max:255',
            'total_salary' => 'required|numeric',
            'Installments' => 'required|in:yes,no',

        ];
    }
}
