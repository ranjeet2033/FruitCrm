<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mobile' => ['required', 'string'],
            'password' => ['required', 'string'],
            'company_code' => ['nullable', 'string', 'max:40'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'platform' => ['nullable', 'string', 'max:40'],
        ]);

        $query = User::query()->where(function ($q) use ($data): void {
            $q->where('mobile', $data['mobile'])
                ->orWhere('email', $data['mobile']);
        });

        if (! empty($data['company_code'])) {
            $companyId = Company::where('code', trim((string) $data['company_code']))->value('id');
            if (! $companyId) {
                return response()->json(['status' => 'error', 'message' => 'Invalid company code or credentials.'], 401);
            }
            $query->where('company_id', $companyId);
        }

        $candidates = $query->get();
        if ($candidates->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'Invalid credentials or inactive account.'], 401);
        }

        $matched = $candidates->filter(fn (User $u) => $u->is_active && Hash::check($data['password'], $u->password))->values();
        if ($matched->isEmpty()) {
            $hasInactive = $candidates->contains(fn (User $u) => ! $u->is_active);

            return response()->json([
                'status' => 'error',
                'message' => $hasInactive ? 'Invalid credentials or inactive account.' : 'Invalid credentials.',
            ], 401);
        }

        if ($matched->count() > 1) {
            return response()->json([
                'status' => 'error',
                'message' => 'Multiple accounts match this mobile number. Please provide company_code or email.',
            ], 422);
        }

        $user = $matched->first();

        $abilities = $this->abilitiesForUser($user);
        $deviceName = $data['device_name'] ?? 'Mandi PWA';
        $expMinutes = (int) config('sanctum.expiration', 43200);
        $expiresAt = $expMinutes > 0 ? now()->addMinutes($expMinutes) : null;
        $newToken = $user->createToken($deviceName, $abilities, $expiresAt);

        DeviceToken::create([
            'company_id' => $user->company_id ?? 1,
            'user_id' => $user->id,
            'token_id' => $newToken->accessToken->id,
            'device_name' => $deviceName,
            'platform' => $data['platform'] ?? 'android_pwa',
            'ip_address' => $request->ip(),
            'last_used_at' => now(),
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'ok',
            'token' => $newToken->plainTextToken,
            'abilities' => $abilities,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'mobile' => $user->mobile,
                'company_id' => $user->company_id,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token) {
            DeviceToken::where('token_id', $token->id)->update(['is_active' => false]);
            $token->delete();
        }

        return response()->json(['status' => 'ok']);
    }

    public function devices(Request $request): JsonResponse
    {
        $devices = DeviceToken::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return response()->json(['status' => 'ok', 'data' => $devices]);
    }

    public function revokeDevice(Request $request, int $id): JsonResponse
    {
        $device = DeviceToken::where('user_id', $request->user()->id)->findOrFail($id);
        $device->update(['is_active' => false]);
        if ($device->token_id) {
            $request->user()->tokens()->where('id', $device->token_id)->delete();
        }

        return response()->json(['status' => 'ok']);
    }

    public function registerPush(Request $request): JsonResponse
    {
        $data = $request->validate([
            'push_token' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $token = $request->user()?->currentAccessToken();
        DeviceToken::updateOrCreate(
            ['user_id' => $request->user()->id, 'token_id' => $token?->id],
            [
                'company_id' => $request->user()->company_id ?? 1,
                'device_name' => $data['device_name'] ?? 'Mandi PWA',
                'push_token' => $data['push_token'],
                'ip_address' => $request->ip(),
                'last_used_at' => now(),
                'is_active' => true,
            ]
        );

        return response()->json(['status' => 'ok']);
    }

    /**
     * @return list<string>
     */
    protected function abilitiesForUser(User $user): array
    {
        if ($user->hasAnyRole(['Super Admin', 'Owner'])) {
            return ['*'];
        }

        $abilities = [];
        if ($user->can('masters.view')) {
            $abilities[] = 'masters:read';
        }
        if ($user->can('dashboard.view')) {
            $abilities[] = 'dashboard:read';
        }
        if ($user->can('stock.view')) {
            $abilities[] = 'stock:read';
        }
        if ($user->can('patti.view')) {
            $abilities[] = 'patti:read';
        }
        if ($user->can('sales.create') || $user->can('sales.manage')) {
            $abilities[] = 'sales:create';
        }
        if ($user->can('challans.create') || $user->can('inward.create') || $user->can('inward.manage')) {
            $abilities[] = 'challans:create';
        }
        if ($user->can('receipts.create') || $user->can('collection.create') || $user->can('collection.manage')) {
            $abilities[] = 'receipts:create';
        }

        return array_values(array_unique($abilities));
    }
}
