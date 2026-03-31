<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Report
 * 
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string $status
 * @property string|null $way
 * @property string|null $replay
 * @property string|null $files
 * @property Carbon|null $remember
 * @property Carbon|null $connectDate
 * @property int $admin_id
 * @property int $store_id
 * @property int|null $task_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class Report extends Model
{
	protected $table = 'reports';

	protected $casts = [
		'remember' => 'datetime',
		'connectDate' => 'datetime',
		'admin_id' => 'int',
		'store_id' => 'int',
		'task_id' => 'int'
	];

	protected $fillable = [
		'title',
		'description',
		'status',
		'way',
		'replay',
		'files',
		'remember',
		'connectDate',
		'admin_id',
		'store_id',
		'task_id'
	];
}
