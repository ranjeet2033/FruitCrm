<?php

namespace App\Models;

use App\Enums\PrintDocType;
use App\Enums\PrintPaperSize;
use App\Traits\BelongsToCompany;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PrintFormat extends Model
{
    use BelongsToCompany, HasAuditFields, HasFactory, LogsMandiActivity, SoftDeletes;

    protected string $activityLogName = 'print_format';

    protected $fillable = [
        'company_id',
        'branch_id',
        'doc_type',
        'preset_name',
        'paper_size',
        'language',
        'font_size',
        'logo_position',
        'header_text',
        'footer_text',
        'copies_count',
        'show_duplicate_watermark',
        'visible_fields',
        'is_default',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'doc_type' => PrintDocType::class,
            'paper_size' => PrintPaperSize::class,
            'font_size' => 'integer',
            'copies_count' => 'integer',
            'show_duplicate_watermark' => 'boolean',
            'visible_fields' => 'array',
            'is_default' => 'boolean',
        ];
    }
}
