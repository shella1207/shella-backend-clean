<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CollectionGroup
 * 
 * @property int $id
 * @property string $name
 * @property string $idsCategory
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class CollectionGroup extends Model
{
	protected $table = 'collection_groups';

	protected $fillable = [
		'name',
		'idsCategory'
	];
}
