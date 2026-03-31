<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Request
 * 
 * @property int $id
 * @property int $order_id
 * @property int $delivery_man_id
 * @property float $price
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class Request extends Model
{
	protected $table = 'requests';

	protected $casts = [
		'order_id' => 'int',
		'delivery_man_id' => 'int',
		'price' => 'float'
	];

	protected $fillable = [
		'order_id',
		'delivery_man_id',
		'price'
	];
}
