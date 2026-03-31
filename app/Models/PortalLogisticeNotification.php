<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * PortalLogisticeNotification Model
 * 
 * User notifications and task management system
 */
class PortalLogisticeNotification extends Model
{
    use HasFactory;

    protected $table = 'portal_logistice_notifications';

    // Notification types
    const TYPE_UPLOAD_RECEIPT = 'upload_receipt';
    const TYPE_COMPLETE_PROFILE = 'complete_profile';
    const TYPE_UPLOAD_DOC = 'upload_doc';
    const TYPE_CREATE_RENTAL = 'create_rental';
    const TYPE_CONTRACT_PENDING = 'contract_pending';
    const TYPE_CONTRACT_APPROVED = 'contract_approved';
    const TYPE_CONTRACT_DENIED = 'contract_denied';
    const TYPE_DOCUMENT_APPROVED = 'document_approved';
    const TYPE_DOCUMENT_REJECTED = 'document_rejected';
    const TYPE_PAYMENT_RECEIVED = 'payment_received';
    const TYPE_PAYMENT_OVERDUE = 'payment_overdue';
    const TYPE_DATA_MISMATCH = 'data_mismatch';
    const TYPE_NATIONAL_ID_MISMATCH = 'national_id_mismatch';

    // Priority constants
    const PRIORITY_URGENT = 'urgent';
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_LOW = 'low';

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'user_id',
        'national_id',
        'type',
        'title',
        'title_en',
        'description',
        'description_en',
        'priority',
        'deadline',
        'status',
        'action_url',
        'related_contract_id',
        'read_at',
        'completed_at',
        'dismissed_at',
    ];

    protected $casts = [
        'deadline' => 'datetime',
        'read_at' => 'datetime',
        'completed_at' => 'datetime',
        'dismissed_at' => 'datetime',
    ];

    /**
     * Get the user that owns this notification
     */
    public function user()
    {
        return $this->belongsTo(PortalLogisticeUser::class, 'user_id', 'id');
    }

    /**
     * Get the related contract (if applicable)
     */
    public function relatedContract()
    {
        return $this->belongsTo(PortalLogistice::class, 'related_contract_id', 'id');
    }

    /**
     * Check if notification is read
     */
    public function isRead()
    {
        return $this->read_at !== null;
    }

    /**
     * Check if notification is overdue
     */
    public function isOverdue()
    {
        if (!$this->deadline) {
            return false;
        }
        
        return $this->deadline->isPast() && $this->status === self::STATUS_PENDING;
    }

    /**
     * Get hours remaining until deadline
     */
    public function getHoursRemainingAttribute()
    {
        if (!$this->deadline) {
            return null;
        }
        
        return max(0, now()->diffInHours($this->deadline, false));
    }
}
