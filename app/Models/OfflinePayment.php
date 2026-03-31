<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OfflinePayment
 * 
 * @property int $id
 * @property int $order_id
 * @property string|null $payment_info
 * @property string $status
 * @property string|null $note
 * @property string|null $customer_note
 * @property string|null $method_fields
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class OfflinePayment extends Model
{
	protected $table = 'offline_payments';

	protected $casts = [
		'order_id' => 'int'
	];

	protected $fillable = [
		'order_id',
		'payment_info',
		'status',
		'note',
		'customer_note',
		'method_fields'
	];
}
