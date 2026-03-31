<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * DevAccount Model
 * 
 * This model handles developer accounts for the developer dashboard.
 * Uses the existing devaccount table with roles: frontend, backend, cto
 */
class DevAccount extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The table associated with the model.
     */
    protected $table = 'devaccount';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'first_name',
        'last_name',
        'role',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the full name of the developer
     */
    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    /**
     * Check if the developer is a CTO
     */
    public function isCto()
    {
        return $this->role === 'cto';
    }

    /**
     * Check if the developer is a backend developer
     */
    public function isBackend()
    {
        return $this->role === 'backend';
    }

    /**
     * Check if the developer is a frontend developer
     */
    public function isFrontend()
    {
        return $this->role === 'frontend';
    }

    /**
     * Check if the developer has access to a specific feature
     */
    public function hasAccess($feature)
    {
        // CTO has access to everything
        if ($this->isCto()) {
            return true;
        }

        // Role-based access control
        $accessMap = [
            'database' => ['backend', 'cto'],
            'api' => ['backend', 'cto'],
            'performance' => ['backend', 'cto'],
            'cache' => ['backend', 'cto'],
            'queue' => ['backend', 'cto'],
            'security' => ['backend', 'cto'],
            'tools' => ['backend', 'cto'],
            'versions' => ['cto'],
            'settings' => ['cto'],
            'business' => ['frontend', 'backend', 'cto'],
            'health' => ['frontend', 'backend', 'cto'],
        ];

        return in_array($this->role, $accessMap[$feature] ?? []);
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin()
    {
        $this->update(['last_login_at' => now()]);
    }

    /**
     * Get role display name
     */
    public function getRoleDisplayNameAttribute()
    {
        return match($this->role) {
            'cto' => 'Chief Technology Officer',
            'backend' => 'Backend Developer',
            'frontend' => 'Frontend Developer',
            default => ucfirst($this->role)
        };
    }
}

