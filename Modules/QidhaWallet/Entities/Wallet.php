<?php

namespace Modules\QidhaWallet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Wallet extends Model 
{
    use HasFactory  ;


    protected $fillable = [
        'user_id', 'coupon_id','credit_limit','salary_day', 'minimum_due','status','used_balance' ,'signature_status','signature_path', 'signature_date', 'available_balance','usage_percentage_limit','usage_percentage_limit_by_monthly','auto_lock_day','unlock_until_date',
    ];

    protected $appends = ['lock_day','minimum_due_limit','purchase_limit','used_percentage','total_avilable_balance'];
   
    

   

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function personalInfo()
    {
        return $this->hasOne(WalletPersonalInfo::class);
    }

    public function incomeSource()
    {
        return $this->hasOne(WalletIncomeSource::class);
    }

    public function completedBy()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'completed_by');
    }

     public function coupon()
    {
        return $this->belongsTo(\App\Models\Coupon::class, 'coupon_id');
    }
        public function transactions()
    {
        return $this->hasMany(WalletTransactionQidha::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'Pending');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'Rejected');
    }

    public function scopeLocked($query)
    {
        return $query->where('status', 'Locked');
    }

    // Additional scopes for analytics
    public function scopeWithTransactions($query)
    {
        return $query->with('transactions');
    }

    public function scopeWithUser($query)
    {
        return $query->with('user');
    }

    public function scopeWithIncomeSource($query)
    {
        return $query->with('incomeSource');
    }

    public function getLockDayAttribute()
    {
        // Use salary_day from incomeSource instead of auto_lock_day
        $lockDay = $this->incomeSource?->salary_day ?? $this->auto_lock_day ?? 2;
        return Carbon::parse($this->created_at)->addDays($lockDay)->format('Y-m-d');
    }

    
    

    public function getPurchaseLimitAttribute(): float
    {
        //حد الشراء للفاتورة الواحدة 
        $available_balance = $this->available_balance ;
        $total_balance = $available_balance + $this->used_balance;
        
        // If no balance available, use credit limit
        if ($total_balance == 0) {
            $remaining_credit = $this->credit_limit - $this->used_balance;
            $per_invoice_limit = $remaining_credit * ($this->usage_percentage_limit / 100);
        } else {
            $per_invoice_limit = $total_balance * ($this->usage_percentage_limit / 100);
        }

        return round($per_invoice_limit, 2);
    }

    



    
    public function getUsedPercentageAttribute(): float
    {
        // aziz: prevent division by zero when total balance is 0 💀
        // checking denominator directly instead of just used_balance 🔥
        if (($this->available_balance + $this->used_balance) == 0) {
            return 0;
        }

        return round(($this->used_balance / ($this->available_balance + $this->used_balance) ) * 100, 2);
    }

    public function getTotalAvilableBalanceAttribute()
    {
        return $this->available_balance + $this->used_balance ; 
        
    }

    public function getMinimumDueLimitAttribute()
    {
        if ($this->used_balance == 0) {
            return 0;
        }

        // Handle NULL minimum_due - use default 10% if not set
        $minimumDue = $this->minimum_due ?? 10;
        
        return round(($this->used_balance / 100) * $minimumDue, 2);
        
    }


    protected static function booted()
    {
        static::creating(function ($wallet) {
            $wallet->serial_number = self::generateSerialNumber();
        });
    }

    private static function generateSerialNumber(): string
    {
        return \DB::transaction(function () {
            $datePart = now()->format('Ymd');

            // نحجز آخر سجل بالقفل
            $lastWallet = self::whereDate('created_at', now()->toDateString())
                ->lockForUpdate()
                ->orderByDesc('serial_number')
                ->first();

            $lastNumber = 0;

            if ($lastWallet && preg_match('/\d{8}(\d{4})$/', $lastWallet->serial_number, $matches)) {
                $lastNumber = (int)$matches[1];
            }

            $increment = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            return $datePart . $increment;
        });
    }


}
