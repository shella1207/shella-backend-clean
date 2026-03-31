<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class AydhaUser
 * 
 * @property int $id
 * @property int $user_id
 * @property string $f_name
 * @property string $s_name
 * @property string $t_name
 * @property string $l_name
 * @property string $birth_date
 * @property string $nationality
 * @property string $status
 * @property string $count_family_members
 * @property string $type_of_verification
 * @property string $number_of_verification
 * @property string $startDate_of_verification
 * @property string $endDate_of_verification
 * @property string $phone_number
 * @property string $whatsApp_number
 * @property string $type_of_house
 * @property string $status_of_house
 * @property string|null $price_of_rent
 * @property string $location_of_home
 * @property float|null $latitude_home
 * @property float|null $longitude_home
 * @property string $type_of_work
 * @property string $title_of_work
 * @property string $years_of_work
 * @property string $salary_of_work
 * @property string|null $installment
 * @property string|null $another_works
 * @property string $email
 * @property string $location_of_work
 * @property float|null $latitude_work
 * @property float|null $longitude_work
 * @property string $photo_of_verification
 * @property string $photo_of_work
 * @property string $photo_of_home
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class AydhaUser extends Model
{
	protected $table = 'aydha_users';

	protected $casts = [
		'user_id' => 'int',
		'latitude_home' => 'float',
		'longitude_home' => 'float',
		'latitude_work' => 'float',
		'longitude_work' => 'float'
	];

	protected $fillable = [
		'user_id',
		'f_name',
		's_name',
		't_name',
		'l_name',
		'birth_date',
		'nationality',
		'status',
		'count_family_members',
		'type_of_verification',
		'number_of_verification',
		'startDate_of_verification',
		'endDate_of_verification',
		'phone_number',
		'whatsApp_number',
		'type_of_house',
		'status_of_house',
		'price_of_rent',
		'location_of_home',
		'latitude_home',
		'longitude_home',
		'type_of_work',
		'title_of_work',
		'years_of_work',
		'salary_of_work',
		'installment',
		'another_works',
		'email',
		'location_of_work',
		'latitude_work',
		'longitude_work',
		'photo_of_verification',
		'photo_of_work',
		'photo_of_home'
	];
}
