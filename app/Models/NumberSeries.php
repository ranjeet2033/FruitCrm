<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class NumberSeries extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'number_series';

    protected $fillable = [
        'company_id',
        'branch_id',
        'doc_type',
        'prefix',
        'next_no',
        'padding',
        'reset_yearly',
        'last_reset_fy_id',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'doc_type' => DocumentType::class,
            'next_no' => 'integer',
            'padding' => 'integer',
            'reset_yearly' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function lastResetFinancialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class, 'last_reset_fy_id');
    }

    public function formatNextPreview(): string
    {
        return $this->prefix . str_pad((string) max(1, (int) $this->next_no), max(1, (int) $this->padding), '0', STR_PAD_LEFT);
    }
}
