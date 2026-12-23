<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\ProductLicence;
use App\Models\User;
use App\Support\TenantContext;

class LicenceService extends BaseService
{
    public function generateOfflineToken(string $licenceKey, int $companyId, string $expiresAt): string
    {
        return hash_hmac('sha256', "{$licenceKey}|{$companyId}|{$expiresAt}", config('app.key', 'mandi-erp'));
    }

    public function verifyLicence(ProductLicence $licence): array
    {
        if (! $licence->is_active) {
            return ['valid' => false, 'status' => 'inactive', 'message' => 'Licence is inactive.'];
        }

        if ($licence->expires_at) {
            $graceEnd = $licence->expires_at->copy()->addDays($licence->grace_days);
            if (now()->gt($graceEnd)) {
                return ['valid' => false, 'status' => 'expired', 'message' => 'Licence expired beyond grace period.'];
            }
            if (now()->gt($licence->expires_at)) {
                return ['valid' => true, 'status' => 'grace', 'message' => 'Licence in grace period. Please renew.'];
            }
        }

        $activeUsers = User::where('company_id', $licence->company_id)->where('is_active', true)->count();
        if ($activeUsers > $licence->max_users) {
            return ['valid' => false, 'status' => 'user_limit', 'message' => "Active users ({$activeUsers}) exceed limit ({$licence->max_users})."];
        }

        $activeDevices = DeviceToken::where('company_id', $licence->company_id)->where('is_active', true)->count();
        if ($activeDevices > $licence->max_devices) {
            return ['valid' => false, 'status' => 'device_limit', 'message' => "Active devices ({$activeDevices}) exceed limit ({$licence->max_devices})."];
        }

        return ['valid' => true, 'status' => 'active', 'message' => 'Licence active.'];
    }

    public function activate(string $licenceKey, int $maxUsers = 10, int $maxDevices = 10, ?string $expiresAt = null, ?int $companyId = null): ProductLicence
    {
        $cid = $companyId ?? TenantContext::companyId();
        $exp = $expiresAt ?? now()->addYear()->toDateString();

        return ProductLicence::withoutGlobalScope('company')->updateOrCreate(
            ['company_id' => $cid, 'licence_key' => $licenceKey],
            [
                'offline_token' => $this->generateOfflineToken($licenceKey, $cid, $exp),
                'max_users' => $maxUsers,
                'max_devices' => $maxDevices,
                'expires_at' => $exp,
                'grace_days' => 7,
                'is_active' => true,
            ]
        );
    }
}
