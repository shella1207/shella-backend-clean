<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CampaignStore
 * 
 * @property int $campaign_id
 * @property int $store_id
 * @property string|null $campaign_status
 *
 * @package App\Models
 */
class CampaignStore extends Model
{
	protected $table = 'campaign_store';
	public $incrementing = false;
	public $timestamps = false;

	protected $casts = [
		'campaign_id' => 'int',
		'store_id' => 'int'
	];

	protected $fillable = [
		'campaign_id',
		'store_id',
		'campaign_status'
	];
}
