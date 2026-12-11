<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'status',
        'organization',
        'phone',
        'sport',
        'logo_path',
        'sales_rep',
        'sales_rep_id',
        'partner_category',
        'commission_rate',
        'referral_slug',
        'is_tax_exempt',
        'payment_mode',
        'sales_rep_assigned_at',
        'deposit_amount',
        'deposit_apply_to',
        'deposit_applied',
        'deposit_applied_at',
        'deposit_applied_batch_id',
        'deposit_notes',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_tax_exempt' => 'boolean',
            'commission_rate' => 'decimal:2',
            'sales_rep_assigned_at' => 'datetime',
            'deposit_amount' => 'decimal:2',
            'deposit_applied' => 'boolean',
            'deposit_applied_at' => 'datetime',
        ];
    }

    public function isOnlinePayment(): bool
    {
        return ($this->payment_mode ?? 'in_house') === 'online';
    }

    public function isCheckPayment(): bool
    {
        return ($this->payment_mode ?? 'in_house') === 'check';
    }

    public function isInHousePayment(): bool
    {
        return ($this->payment_mode ?? 'in_house') === 'in_house';
    }

    public function getEffectivePaymentMode(?TeamStore $store = null): string
    {
        if ($store && !$store->is_archived && !empty($store->payment_mode)) {
            return $store->payment_mode;
        }
        return $this->payment_mode ?: 'in_house';
    }

    public function canApplyDepositTo(string $orderType): bool
    {
        if ($this->deposit_applied || (float) $this->deposit_amount <= 0) {
            return false;
        }
        $scope = $this->deposit_apply_to ?: 'both';
        if ($scope === 'both') {
            return true;
        }
        return $scope === $orderType;
    }

    public function getAvailableDepositFor(string $orderType, ?TeamStore $store = null): float
    {
        if ($store && $store->canApplyDepositTo($orderType)) {
            return round((float) $store->deposit_amount, 2);
        }
        if ($this->canApplyDepositTo($orderType)) {
            return round((float) $this->deposit_amount, 2);
        }
        return 0.00;
    }

    public function markDepositApplied(string $batchId, ?TeamStore $store = null): void
    {
        $now = now();
        if ($store && !$store->deposit_applied && (float) $store->deposit_amount > 0) {
            $store->update([
                'deposit_applied'          => true,
                'deposit_applied_at'       => $now,
                'deposit_applied_batch_id' => $batchId,
            ]);
        }
        if (!$this->deposit_applied && (float) $this->deposit_amount > 0) {
            $this->update([
                'deposit_applied'          => true,
                'deposit_applied_at'       => $now,
                'deposit_applied_batch_id' => $batchId,
            ]);
        }
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSalesRep(): bool
    {
        return in_array($this->role, ['sales_rep', 'partner', 'agent', 'sales_partner', 'rep'])
            || (!empty($this->partner_category) && $this->role !== 'coach');
    }

    public function getEffectiveCommissionRate(): float
    {
        return (float) ($this->commission_rate ?? 50.00);
    }

    public function getProfileImageUrlAttribute(): ?string
    {
        if (!$this->logo_path) {
            return null;
        }
        if (\Illuminate\Support\Str::startsWith($this->logo_path, ['http://', 'https://'])) {
            return $this->logo_path;
        }
        if (\Illuminate\Support\Str::startsWith($this->logo_path, '/storage/')) {
            return asset($this->logo_path);
        }
        return asset('storage/' . $this->logo_path);
    }

    public function getPartnerCategoryLabelAttribute(): string
    {
        return match ($this->partner_category) {
            'independent_sales' => 'Independent Sales Agent',
            'authorized_business' => 'Authorized Business Partner',
            'established_business' => 'Establish Business Partner',
            default => $this->partner_category ? ucwords(str_replace('_', ' ', $this->partner_category)) : 'Sales Partner',
        };
    }

    public function getReferralUrlAttribute(): string
    {
        $slug = $this->referral_slug ?: $this->id;
        return url('/register?rep=' . $slug);
    }

    public function getNameAttribute()
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function isCoach(): bool
    {
        return $this->role === 'coach';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function teamStore()
    {
        return $this->hasOne(TeamStore::class);
    }

    // Designs assigned to this coach by admin
    public function designCatalog()
    {
        return $this->belongsToMany(DesignCatalog::class, 'design_catalog_user', 'user_id', 'design_catalog_id');
    }

    public function parentOrders()
    {
        return $this->hasMany(ParentOrder::class);
    }

    // Admins can have multiple stores
    public function teamStores()
    {
        return $this->hasMany(TeamStore::class);
    }

    // Coach assigned to a Sales Rep
    public function assignedSalesRep()
    {
        return $this->belongsTo(User::class, 'sales_rep_id');
    }

    public function salesRep()
    {
        return $this->belongsTo(User::class, 'sales_rep_id');
    }

    // Sales Rep has many assigned Coaches/Clients
    public function assignedClients()
    {
        return $this->hasMany(User::class, 'sales_rep_id');
    }

    // Sales Rep stores
    public function salesRepTeamStores()
    {
        return $this->hasMany(TeamStore::class, 'sales_rep_id');
    }

    // Sales Rep orders
    public function salesRepOrders()
    {
        return $this->hasMany(ParentOrder::class, 'sales_rep_id');
    }
}
