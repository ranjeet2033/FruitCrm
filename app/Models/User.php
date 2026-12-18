<?php

namespace App\Models;

use App\Enums\UserLocale;
use App\Traits\HasAuditFields;
use App\Traits\LogsMandiActivity;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasAuditFields, HasFactory, HasRoles, LogsMandiActivity, Notifiable, SoftDeletes;

    protected string $activityLogName = 'user';

    /**
     * @var list<string>
     */
    protected array $activityLogOnly = [
        'company_id',
        'default_branch_id',
        'branch_id',
        'name',
        'email',
        'locale',
        'language',
        'mobile',
        'is_active',
        'must_change_password',
        'session_timeout_minutes',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'default_branch_id',
        'branch_id',
        'name',
        'email',
        'locale',
        'language',
        'mobile',
        'is_active',
        'must_change_password',
        'password_changed_at',
        'last_login_at',
        'last_login_ip',
        'session_timeout_minutes',
        'password',
        'created_by',
        'updated_by',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locale' => UserLocale::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'session_timeout_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->isDirty('branch_id') && ! $user->isDirty('default_branch_id')) {
                $user->default_branch_id = $user->branch_id;
            } elseif ($user->isDirty('default_branch_id') && ! $user->isDirty('branch_id')) {
                $user->branch_id = $user->default_branch_id;
            } elseif ($user->branch_id === null && $user->default_branch_id !== null) {
                $user->branch_id = $user->default_branch_id;
            } elseif ($user->default_branch_id === null && $user->branch_id !== null) {
                $user->default_branch_id = $user->branch_id;
            }

            if ($user->isDirty('language') && ! $user->isDirty('locale')) {
                $user->locale = $user->language;
            } elseif ($user->isDirty('locale')) {
                $loc = $user->locale instanceof UserLocale ? $user->locale->value : (string) $user->locale;
                $user->language = $loc;
            } elseif (empty($user->language)) {
                $loc = $user->locale instanceof UserLocale ? $user->locale->value : (string) ($user->locale ?? 'en');
                $user->language = $loc;
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ($this->hasAnyRole(['Super Admin', 'Owner']) || $this->can('admin.access'));
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function defaultBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'default_branch_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function assignedAreas(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'area_user', 'user_id', 'area_id')->withTimestamps();
    }

    public function assignedBranches(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_user', 'user_id', 'branch_id')->withTimestamps();
    }

    public function preferredLocale(): string
    {
        $locale = $this->locale instanceof UserLocale
            ? $this->locale->value
            : (string) ($this->language ?: $this->locale ?: 'en');

        return in_array($locale, ['en', 'hi'], true) ? $locale : 'en';
    }
}
