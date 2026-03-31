<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Subscription
 * 
 * @property int $id
 * @property int $package_id
 * @property int $user_id
 * @property string|null $status
 * @property float $price
 * @property string|null $payment_method
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class Subscription extends Model
{
	protected $table = 'subscriptions';

	protected $casts = [
		'package_id' => 'int',
		'user_id' => 'int',
		'price' => 'float'
	];

	protected $fillable = [
		'package_id',
		'user_id',
		'status',
		'price',
		'payment_method'
	];
}
