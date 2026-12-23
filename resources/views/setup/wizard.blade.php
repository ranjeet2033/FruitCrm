<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('m01.setup_wizard_title') }} — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased py-8 px-4">
    <div class="max-w-5xl mx-auto space-y-6">
        {{-- Hero Top Banner --}}
        <div class="relative overflow-hidden rounded-3xl bg-slate-950 text-white shadow-lg">
            <img src="{{ asset('images/mandi-auth-hero.jpg') }}"
                 alt="Mandi ERP Setup"
                 class="absolute inset-0 w-full h-full object-cover object-center opacity-55" />
            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/95 via-emerald-950/80 to-slate-950/50"></div>

            <div class="relative z-10 p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-500 text-white flex items-center justify-center font-extrabold text-2xl shadow-lg">
                        म
                    </div>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ __('m01.setup_wizard_title') }}</h1>
                        <p class="text-sm text-emerald-100/90 mt-0.5">{{ __('m01.setup_wizard_subtitle') }}</p>
                    </div>
                </div>

                <div class="inline-flex rounded-xl border border-white/20 overflow-hidden bg-white/10 backdrop-blur-md p-0.5">
                    <a href="{{ route('context.locale', ['locale' => 'en']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ app()->getLocale() === 'en' ? 'bg-emerald-500 text-white' : 'text-white/80 hover:text-white' }}">
                        EN
                    </a>
                    <a href="{{ route('context.locale', ['locale' => 'hi']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ app()->getLocale() === 'hi' ? 'bg-emerald-500 text-white' : 'text-white/80 hover:text-white' }}">
                        हिं
                    </a>
                </div>
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700 space-y-1">
                @foreach($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('setup.store') }}" class="space-y-6" autocomplete="off">
            @csrf

            {{-- Step 1: Company Profile --}}
            <section class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">1 / 3</span>
                    <h2 class="text-xl font-bold text-slate-900">{{ __('m01.step_company') }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.company_name') }} *</label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}" required autofocus
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.company_name_hi') }}</label>
                        <input type="text" name="company_name_hi" value="{{ old('company_name_hi') }}"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.owner_name') }} *</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name') }}" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.company_code') }}</label>
                        <input type="text" name="company_code" value="{{ old('company_code') }}" placeholder="SGFC"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base uppercase focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.mobile') }}</label>
                        <input type="text" name="company_mobile" value="{{ old('company_mobile') }}"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.gstin') }}</label>
                        <input type="text" name="gstin" value="{{ old('gstin') }}"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base uppercase focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.mandi_licence_no') }}</label>
                        <input type="text" name="mandi_licence_no" value="{{ old('mandi_licence_no') }}"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.currency') }} *</label>
                        <input type="text" name="currency" value="{{ old('currency', 'INR') }}" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base uppercase focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.city') }}</label>
                        <input type="text" name="city" value="{{ old('city') }}"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.state') }}</label>
                        <input type="text" name="state" value="{{ old('state', 'Madhya Pradesh') }}"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.address') }}</label>
                        <textarea name="company_address" rows="2"
                                  class="w-full px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">{{ old('company_address') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Step 2: Branch & Financial Year --}}
            <section class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">2 / 3</span>
                    <h2 class="text-xl font-bold text-slate-900">{{ __('m01.step_branch_fy') }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.branch_name') }} *</label>
                        <input type="text" name="branch_name" value="{{ old('branch_name', 'Main Mandi Shop') }}" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.branch_code') }} *</label>
                        <input type="text" name="branch_code" value="{{ old('branch_code', 'MAIN') }}" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base uppercase focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.fy_name') }} *</label>
                        <input type="text" name="fy_name" value="{{ old('fy_name', '2026-27') }}" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-semibold mb-1">{{ __('m01.fy_start_date') }} *</label>
                            <input type="text" name="fy_start_date" value="{{ old('fy_start_date', '01-04-2026') }}" required placeholder="dd-mm-yyyy"
                                   class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base tabular-nums focus:border-emerald-600 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-1">{{ __('m01.fy_end_date') }} *</label>
                            <input type="text" name="fy_end_date" value="{{ old('fy_end_date', '31-03-2027') }}" required placeholder="dd-mm-yyyy"
                                   class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base tabular-nums focus:border-emerald-600 focus:outline-none">
                        </div>
                    </div>
                </div>
            </section>

            {{-- Step 3: Owner Account --}}
            <section class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">3 / 3</span>
                    <h2 class="text-xl font-bold text-slate-900">{{ __('m01.step_owner') }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('auth.email') }} *</label>
                        <input type="email" name="owner_email" value="{{ old('owner_email') }}" autocomplete="off" placeholder="owner@company.com" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m01.mobile') }}</label>
                        <input type="text" name="owner_mobile" value="{{ old('owner_mobile') }}"
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('auth.password') }} *</label>
                        <input type="password" name="owner_password" autocomplete="new-password" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('m02.confirm_password') }} *</label>
                        <input type="password" name="owner_password_confirmation" autocomplete="new-password" required
                               class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">{{ __('app.language') }} *</label>
                        <select name="owner_language"
                                class="w-full min-h-[46px] px-3.5 py-2 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none">
                            <option value="en" @selected(old('owner_language', app()->getLocale()) === 'en')>{{ __('app.english') }}</option>
                            <option value="hi" @selected(old('owner_language', app()->getLocale()) === 'hi')>{{ __('app.hindi') }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <div class="flex items-center justify-end gap-4">
                <a href="{{ route('login') }}"
                   class="min-h-[48px] inline-flex items-center px-5 py-2.5 rounded-xl border-2 border-slate-300 font-semibold text-slate-700 hover:bg-slate-200">
                    {{ __('auth.sign_in') }}
                </a>
                <button type="submit"
                        class="min-h-[50px] px-8 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base shadow-md cursor-pointer">
                    ✓ {{ __('m01.complete_setup') }}
                </button>
            </div>
        </form>
    </div>
</body>
</html>
