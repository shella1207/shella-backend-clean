<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserVersionTracking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'platform',
        'app_version',
        'device_model',
        'os_version',
        'fcm_token',
        'last_seen',
        'version_updated_at',
        'update_required',
        'metadata'
    ];

    protected $casts = [
        'last_seen' => 'datetime',
        'version_updated_at' => 'datetime',
        'update_required' => 'boolean',
        'metadata' => 'array'
    ];

    /**
     * Get the user that owns the version tracking record
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for users requiring updates
     */
    public function scopeRequiresUpdate($query)
    {
        return $query->where('update_required', true);
    }

    /**
     * Scope for platform
     */
    public function scopePlatform($query, $platform)
    {
        return $query->where('platform', $platform);
    }

    /**
     * Scope for active users (seen in last 7 days)
     */
    public function scopeActive($query)
    {
        return $query->where('last_seen', '>=', now()->subDays(7));
    }

    /**
     * Get version statistics
     */
    public static function getVersionStats()
    {
        return [
            'total_users' => self::count(),
            'android_users' => self::platform('android')->count(),
            'ios_users' => self::platform('ios')->count(),
            'users_requiring_update' => self::requiresUpdate()->count(),
            'active_users' => self::active()->count(),
            'version_distribution' => self::selectRaw('app_version, platform, COUNT(*) as count')
                ->groupBy('app_version', 'platform')
                ->orderBy('count', 'desc')
                ->get()
        ];
    }
}
