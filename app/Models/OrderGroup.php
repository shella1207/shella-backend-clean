<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OrderGroup
 * 
 * @property int $id
 * @property int $order_group_id
 * @property int|null $main_order_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class OrderGroup extends Model
{
	protected $table = 'order_groups';

	protected $casts = [
		'order_group_id' => 'int',
		'main_order_id' => 'int'
	];

	protected $fillable = [
		'order_group_id',
		'main_order_id'
	];
}
