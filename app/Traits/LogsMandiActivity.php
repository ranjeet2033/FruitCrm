<?php

namespace App\Traits;

use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

trait LogsMandiActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $options = LogOptions::defaults()
            ->useLogName(property_exists($this, 'activityLogName') ? $this->activityLogName : Str::snake(class_basename(static::class)))
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();

        if (property_exists($this, 'activityLogOnly') && is_array($this->activityLogOnly)) {
            return $options->logOnly($this->activityLogOnly);
        }

        $options->logFillable();

        if (property_exists($this, 'activityLogExcept') && is_array($this->activityLogExcept)) {
            $options->logExcept($this->activityLogExcept);
        }

        return $options;
    }
}
