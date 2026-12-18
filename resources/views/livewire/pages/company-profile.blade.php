<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('m01.company_profile') }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('m01.company_basic_info') }}</p>
    </div>

    <form wire:submit.prevent="save" class="space-y-5">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('m01.company_basic_info') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.company_name') }} *</label><input type="text" wire:model="name" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />@error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror</div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.company_name_hi') }}</label><input type="text" wire:model="name_hi" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.owner_name') }}</label><input type="text" wire:model="owner_name" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.mobile') }}</label><input type="text" wire:model="mobile" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('auth.email') }}</label><input type="email" wire:model="email" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.gstin') }}</label><input type="text" wire:model="gstin" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.pan') }}</label><input type="text" wire:model="pan" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.mandi_licence_no') }}</label><input type="text" wire:model="mandi_licence_no" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.mandi_licence_expiry') }}</label><input type="date" wire:model="mandi_licence_expiry" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('m01.address_details') }} & {{ __('m01.bank_and_rates') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="sm:col-span-2 lg:col-span-4"><label class="block text-xs font-bold mb-1">{{ __('m01.address') }}</label><input type="text" wire:model="address" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.city') }}</label><input type="text" wire:model="city" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.state') }}</label><input type="text" wire:model="state" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.pincode') }}</label><input type="text" wire:model="pincode" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.currency') }}</label><input type="text" wire:model="currency" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.bank_name') }}</label><input type="text" wire:model="bank_name" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.bank_account_no') }}</label><input type="text" wire:model="bank_account_no" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.bank_ifsc') }}</label><input type="text" wire:model="bank_ifsc" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
                <div><label class="block text-xs font-bold mb-1">{{ __('m01.bank_branch') }}</label><input type="text" wire:model="bank_branch" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" /></div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs space-y-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('m01.branding_uploads') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold mb-1">{{ __('m01.logo') }}</label>
                    <input type="file" wire:model="logoUpload" accept="image/*" class="w-full text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">{{ __('m01.signature') }}</label>
                    <input type="file" wire:model="signatureUpload" accept="image/*" class="w-full text-sm" />
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs">
                    {{ __('app.save') }}
                </button>
            </div>
        </div>
    </form>
</div>
