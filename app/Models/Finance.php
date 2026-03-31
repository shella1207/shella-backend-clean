<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Finance extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name', 'father_name', 'grand_father_name', 'last_name',
        'birth_date', 'nationality', 'marital_status', 'family_members',
        'id_type', 'id_number', 'id_expiry', 'phone_number', 'whatsapp_number',
        'email', 'city', 'district', 'home_type', 'home_ownership',
        'full_address', 'company_name', 'year_of_work', 'total_salary',
        'detailed_job_description', 'sources_of_income', 'installments',
        'home_location', 'work_location'
    ];
}
