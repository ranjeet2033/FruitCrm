<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InterBranchTransfer extends Model
{
    use BelongsToCompany, HasAuditFields, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'inter_branch_transfer';

    protected $fillable = [
        'company_id',
        'branch_id',
        'transfer_no',
        'date',
        'from_branch_id',
        'to_branch_id',
        'lot_id',
        'item_id',
        'qty',
        'weight',
        'settlement_amount',
        'status',
        'voucher_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'qty' => 'decimal:3',
            'weight' => 'decimal:3',
            'settlement_amount' => 'decimal:2',
        ];
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
