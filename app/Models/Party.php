<?php

namespace App\Models;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\RiskRating;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Party extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'party';

    /**
     * @var list<string>
     */
    protected array $activityLogExcept = ['aadhaar'];

    /**
     * @var list<string>
     */
    protected $hidden = ['aadhaar'];

    protected $fillable = [
        'company_id',
        'branch_id',
        'type',
        'code',
        'name',
        'name_hindi',
        'shop_name',
        'mobile',
        'alt_mobile',
        'whatsapp_no',
        'address',
        'village_city',
        'state',
        'area_id',
        'gstin',
        'pan',
        'aadhaar',
        'aadhaar_last4',
        'kisan_id',
        'photo',
        'opening_balance',
        'dr_cr',
        'credit_limit',
        'credit_days',
        'collection_cycle_days',
        'default_salesman_id',
        'default_commission_percent',
        'bank_name',
        'bank_account_no',
        'bank_ifsc',
        'bank_branch',
        'notes',
        'risk_rating',
        'ledger_id',
        'merged_into_party_id',
        'is_active',
        'is_blocked',
        'blocked_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => PartyType::class,
            'dr_cr' => DrCr::class,
            'risk_rating' => RiskRating::class,
            'aadhaar' => 'encrypted',
            'opening_balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'credit_days' => 'integer',
            'collection_cycle_days' => 'integer',
            'default_commission_percent' => 'decimal:2',
            'is_active' => 'boolean',
            'is_blocked' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $party): void {
            if ($party->isDirty('aadhaar')) {
                $digits = preg_replace('/\D/', '', (string) $party->aadhaar);
                if ($digits === '') {
                    $party->aadhaar = null;
                    $party->aadhaar_last4 = null;
                } else {
                    $party->aadhaar = $digits;
                    $party->aadhaar_last4 = substr($digits, -4);
                }
            }
        });
    }

    public function getMaskedAadhaarAttribute(): ?string
    {
        return $this->aadhaar_last4 ? 'XXXX-XXXX-' . $this->aadhaar_last4 : null;
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function defaultSalesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class, 'default_salesman_id');
    }

    public function ledgerPlaceholder(): HasOne
    {
        return $this->hasOne(LedgerPlaceholder::class);
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_party_id');
    }

    public function scopeQuickSearch(Builder $query, string $term): Builder
    {
        $like = '%' . trim($term) . '%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('name', 'like', $like)
                ->orWhere('name_hindi', 'like', $like)
                ->orWhere('shop_name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('mobile', 'like', $like)
                ->orWhere('alt_mobile', 'like', $like)
                ->orWhere('whatsapp_no', 'like', $like);
        });
    }

    public function localizedName(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return $loc === 'hi' && ! empty($this->name_hindi) ? $this->name_hindi : $this->name;
    }
}
