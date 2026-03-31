<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class EcommerceItemDetail
 * 
 * @property int $id
 * @property int|null $item_id
 * @property int|null $brand_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $temp_product_id
 *
 * @package App\Models
 */
class EcommerceItemDetail extends Model
{
	protected $table = 'ecommerce_item_details';

	protected $casts = [
		'item_id' => 'int',
		'brand_id' => 'int',
		'temp_product_id' => 'int'
	];

	protected $fillable = [
		'item_id',
		'brand_id',
		'temp_product_id'
	];
}
