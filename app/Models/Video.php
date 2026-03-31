<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Video
 * 
 * @property int $id
 * @property string $link
 * @property int|null $store_id
 * @property int|null $category_id
 * @property int|null $module_id
 * @property bool $is_active
 * @property bool $is_popUp
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class Video extends Model
{
	protected $table = 'videos';

	protected $casts = [
		'store_id' => 'int',
		'category_id' => 'int',
		'module_id' => 'int',
		'is_active' => 'bool',
		'is_popUp' => 'bool'
	];

	protected $fillable = [
		'link',
		'store_id',
		'category_id',
		'module_id',
		'is_active',
		'is_popUp'
	];
}
