<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class AddonSetting
 * 
 * @property string $id
 * @property string|null $key_name
 * @property string|null $live_values
 * @property string|null $test_values
 * @property string|null $settings_type
 * @property string $mode
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $additional_data
 *
 * @package App\Models
 */
class AddonSetting extends Model
{
	protected $table = 'addon_settings';
	public $incrementing = false;

	protected $casts = [
		'is_active' => 'bool'
	];

	protected $fillable = [
		'key_name',
		'live_values',
		'test_values',
		'settings_type',
		'mode',
		'is_active',
		'additional_data'
	];
}
