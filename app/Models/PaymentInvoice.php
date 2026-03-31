<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class PaymentInvoice
 * 
 * @property int $id
 * @property int $order_id
 * @property int $client_id
 * @property int $InvoiceId
 * @property string $InvoiceStatus
 * @property string $InvoiceValue
 * @property string $Currency
 * @property string $InvoiceDisplayValue
 * @property int $TransactionId
 * @property string $TransactionStatus
 * @property string $PaymentGateway
 * @property int $PaymentId
 * @property string $CardNumber
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class PaymentInvoice extends Model
{
	protected $table = 'payment_invoices';

	protected $casts = [
		'order_id' => 'int',
		'client_id' => 'int',
		'InvoiceId' => 'int',
		'TransactionId' => 'int',
		'PaymentId' => 'int'
	];

	protected $fillable = [
		'order_id',
		'client_id',
		'InvoiceId',
		'InvoiceStatus',
		'InvoiceValue',
		'Currency',
		'InvoiceDisplayValue',
		'TransactionId',
		'TransactionStatus',
		'PaymentGateway',
		'PaymentId',
		'CardNumber'
	];
}
