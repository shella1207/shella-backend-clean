<?php

namespace Modules\QidhaWallet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWalletIncomeSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_of_income' => 'required|in:government,private_sector,freelance_work,retired',
            'monthly_amount' => 'required|numeric|min:0',
            'salary_day' => 'required|numeric|min:1',
            'attachments' => 'required|array|max:5',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,pdf|max:2048',
        ];
    }
}
