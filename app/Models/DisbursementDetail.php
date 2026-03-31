<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class DisbursementDetail
 * 
 * @property int $id
 * @property int $disbursement_id
 * @property int|null $store_id
 * @property int|null $delivery_man_id
 * @property float $disbursement_amount
 * @property int $payment_method
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class DisbursementDetail extends Model
{
	protected $table = 'disbursement_details';

	protected $casts = [
		'disbursement_id' => 'int',
		'store_id' => 'int',
		'delivery_man_id' => 'int',
		'disbursement_amount' => 'float',
		'payment_method' => 'int'
	];

	protected $fillable = [
		'disbursement_id',
		'store_id',
		'delivery_man_id',
		'disbursement_amount',
		'payment_method',
		'status'
	];
}
