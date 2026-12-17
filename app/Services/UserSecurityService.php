<?php

namespace App\Services;

use App\Enums\LoginEventType;
use App\Models\LoginHistory;
use App\Models\User;
use App\Support\Setting;
use Illuminate\Support\Facades\Hash;

class UserSecurityService extends BaseService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $roles
     */
    public function createUser(array $data, array $roles = []): User
    {
        return $this->transaction(function () use ($data, $roles): User {
            $user = User::create($data);

            if ($roles !== []) {
                $user->syncRoles($roles);
            }

            return $user;
        });
    }

    public function resetPassword(User $user, string $newPassword, bool $forceChangeOnNextLogin = true): User
    {
        return $this->transaction(function () use ($user, $newPassword, $forceChangeOnNextLogin): User {
            $user->forceFill([
                'password' => Hash::make($newPassword),
                'must_change_password' => $forceChangeOnNextLogin,
            ])->save();

            $this->logActivity($user, 'Password reset by administrator', [
                'attributes' => ['must_change_password' => $forceChangeOnNextLogin],
            ], 'password_reset');

            return $user;
        });
    }

    public function toggleActive(User $user): User
    {
        return $this->transaction(function () use ($user): User {
            $user->update(['is_active' => ! $user->is_active]);

            return $user;
        });
    }

    public function changeOwnPassword(User $user, string $newPassword): User
    {
        return $this->transaction(function () use ($user, $newPassword): User {
            $user->forceFill([
                'password' => Hash::make($newPassword),
                'must_change_password' => false,
                'password_changed_at' => now(),
            ])->save();

            $this->logActivity($user, 'User changed password', [
                'attributes' => ['must_change_password' => false],
            ], 'password_changed');

            return $user;
        });
    }

    public function recordLoginSuccess(User $user, ?string $ip = null, ?string $userAgent = null): LoginHistory
    {
        return $this->transaction(function () use ($user, $ip, $userAgent): LoginHistory {
            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $ip,
            ])->saveQuietly();

            return LoginHistory::withoutGlobalScope('company')->create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id ?? $user->default_branch_id,
                'user_id' => $user->id,
                'email' => $user->email,
                'event' => LoginEventType::LOGIN,
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                'is_successful' => true,
                'logged_in_at' => now(),
            ]);
        });
    }

    public function recordLoginFailure(string $email, string $reason, ?string $ip = null, ?string $userAgent = null): LoginHistory
    {
        $matchedUser = User::query()->where('email', $email)->first();

        return $this->transaction(function () use ($matchedUser, $email, $reason, $ip, $userAgent): LoginHistory {
            return LoginHistory::withoutGlobalScope('company')->create([
                'company_id' => $matchedUser?->company_id,
                'branch_id' => $matchedUser?->branch_id ?? $matchedUser?->default_branch_id,
                'user_id' => $matchedUser?->id,
                'email' => $email,
                'event' => LoginEventType::FAILED,
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                'is_successful' => false,
                'failure_reason' => mb_substr($reason, 0, 255),
                'logged_in_at' => now(),
            ]);
        });
    }

    public function recordLogout(
        ?User $user,
        LoginEventType $event = LoginEventType::LOGOUT,
        ?string $ip = null,
        ?string $userAgent = null
    ): void {
        if (! $user) {
            return;
        }

        $this->transaction(function () use ($user, $event, $ip, $userAgent): void {
            LoginHistory::withoutGlobalScope('company')->create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id ?? $user->default_branch_id,
                'user_id' => $user->id,
                'email' => $user->email,
                'event' => $event,
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                'is_successful' => true,
                'logged_in_at' => now(),
                'logged_out_at' => now(),
            ]);
        });
    }

    public function effectiveSessionTimeoutMinutes(?User $user): int
    {
        if ($user && $user->session_timeout_minutes && $user->session_timeout_minutes > 0) {
            return (int) $user->session_timeout_minutes;
        }

        $configured = Setting::get(
            'security.session_timeout_minutes',
            (int) config('session.lifetime', 120),
            $user?->company_id,
            $user?->branch_id ?? $user?->default_branch_id
        );

        return max(1, (int) $configured);
    }
}
