<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SoftCredential
 * 
 * @property int $id
 * @property string|null $key
 * @property string|null $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class SoftCredential extends Model
{
	protected $table = 'soft_credentials';

	protected $fillable = [
		'key',
		'value'
	];
}
