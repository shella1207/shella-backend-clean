<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * PortalLogisticeDocument Model
 * 
 * Stores uploaded documents (IBAN, National Address, Receipts) with approval tracking
 */
class PortalLogisticeDocument extends Model
{
    use HasFactory;

    protected $table = 'portal_logistice_documents';

    // Document types
    const TYPE_IBAN_DOC = 'iban_doc';
    const TYPE_NATIONAL_ADDRESS_DOC = 'national_address_doc';
    const TYPE_RECEIPT = 'receipt';

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'national_id',
        'contract_id',
        'type',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'file_hash',
        'status',
        'uploaded_at',
        'reviewed_at',
        'reviewer_id',
        'rejection_reason',
        'extracted_data',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'file_size' => 'integer',
        'extracted_data' => 'array',
    ];

    /**
     * Get the user that owns this document
     */
    public function user()
    {
        return $this->belongsTo(PortalLogisticeUser::class, 'user_id', 'id');
    }

    /**
     * Get the contract this document belongs to (if receipt)
     */
    public function contract()
    {
        return $this->belongsTo(PortalLogistice::class, 'contract_id', 'id');
    }

    /**
     * Get file URL
     */
    public function getFileUrlAttribute()
    {
        if (!$this->file_path) {
            return null;
        }
        
        // If file_path already contains full URL, return as is
        if (strpos($this->file_path, 'http') === 0) {
            return $this->file_path;
        }
        
        // Otherwise, generate public URL
        return asset('storage/' . ltrim($this->file_path, '/'));
    }
}
