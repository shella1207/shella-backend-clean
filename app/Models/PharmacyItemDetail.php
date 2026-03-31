<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class PharmacyItemDetail
 * 
 * @property int $id
 * @property int|null $item_id
 * @property int|null $common_condition_id
 * @property bool $is_basic
 * @property int|null $temp_product_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_prescription_required
 *
 * @package App\Models
 */
class PharmacyItemDetail extends Model
{
	protected $table = 'pharmacy_item_details';

	protected $casts = [
		'item_id' => 'int',
		'common_condition_id' => 'int',
		'is_basic' => 'bool',
		'temp_product_id' => 'int',
		'is_prescription_required' => 'bool'
	];

	protected $fillable = [
		'item_id',
		'common_condition_id',
		'is_basic',
		'temp_product_id',
		'is_prescription_required'
	];
}
