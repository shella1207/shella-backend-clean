<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Package
 * 
 * @property int $id
 * @property string $name
 * @property string|null $en_name
 * @property float $km
 * @property bool $active
 * @property float $price
 * @property Carbon|null $updated_at
 * @property Carbon $created_at
 *
 * @package App\Models
 */
class Package extends Model
{
	protected $table = 'packages';

	protected $casts = [
		'km' => 'float',
		'active' => 'bool',
		'price' => 'float'
	];

	protected $fillable = [
		'name',
		'en_name',
		'km',
		'active',
		'price'
	];
}
