<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'branch';

    protected $fillable = [
        'company_id',
        'name',
        'name_hi',
        'code',
        'phone',
        'address',
        'is_main',
        'is_default',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $branch): void {
            if ($branch->isDirty('is_default') && ! $branch->isDirty('is_main')) {
                $branch->is_main = $branch->is_default;
            } elseif ($branch->isDirty('is_main') && ! $branch->isDirty('is_default')) {
                $branch->is_default = $branch->is_main;
            } elseif ($branch->is_default && ! $branch->is_main) {
                $branch->is_main = true;
            } elseif ($branch->is_main && ! $branch->is_default) {
                $branch->is_default = true;
            }
        });
    }

    public function localizedName(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return $loc === 'hi' && ! empty($this->name_hi) ? $this->name_hi : $this->name;
    }
}
