<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Task
 * 
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string $status
 * @property string $priority
 * @property string $due_date
 * @property int $assigned_by
 * @property int $assigned_to
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class Task extends Model
{
	protected $table = 'tasks';

	protected $casts = [
		'assigned_by' => 'int',
		'assigned_to' => 'int'
	];

	protected $fillable = [
		'title',
		'description',
		'status',
		'priority',
		'due_date',
		'assigned_by',
		'assigned_to'
	];
}
