<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('auth.title') }} — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Visual Hero Panel (Split-Screen CRM Style) --}}
        <div class="relative hidden lg:flex lg:col-span-6 xl:col-span-7 overflow-hidden bg-slate-950">
            <img src="{{ asset('images/mandi-auth-hero.jpg') }}"
                 alt="Fruit & Sabzi Mandi Wholesale Hub"
                 class="absolute inset-0 w-full h-full object-cover object-center opacity-85" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-emerald-950/65 to-slate-950/40"></div>

            <div class="relative z-10 flex flex-col justify-between p-10 xl:p-14 text-white w-full">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-500 text-white flex items-center justify-center font-extrabold text-xl shadow-lg shadow-emerald-950/40">
                        म
                    </div>
                    <div>
                        <div class="font-extrabold text-xl tracking-tight">{{ __('app.app_name') }}</div>
                        <div class="text-xs text-emerald-200/90 font-medium">Sabzi Mandi &amp; Fruit Adhti Management</div>
                    </div>
                </div>

                <div class="max-w-xl space-y-5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-xs font-semibold text-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        Hindi + English Bilingual Mandi ERP
                    </span>
                    <h2 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight">
                        Fast Auction Billing, Supplier Patti &amp; Complete Mandi Accounting
                    </h2>
                    <p class="text-sm xl:text-base text-slate-200/90 leading-relaxed">
                        Manage daily inward challans, quick sales, crate ledgers, ugrahi collections, and GST compliance from one unified workspace.
                    </p>
                    <div class="grid grid-cols-3 gap-3 pt-2">
                        <div class="rounded-xl bg-white/10 backdrop-blur-md border border-white/15 p-3">
                            <div class="text-xs font-bold text-emerald-300">Inward &amp; Sales</div>
                            <div class="text-[11px] text-slate-200 mt-0.5">Challan &amp; Boli POS</div>
                        </div>
                        <div class="rounded-xl bg-white/10 backdrop-blur-md border border-white/15 p-3">
                            <div class="text-xs font-bold text-emerald-300">Patti &amp; Ugrahi</div>
                            <div class="text-[11px] text-slate-200 mt-0.5">Auto Commission</div>
                        </div>
                        <div class="rounded-xl bg-white/10 backdrop-blur-md border border-white/15 p-3">
                            <div class="text-xs font-bold text-emerald-300">Crates &amp; Books</div>
                            <div class="text-[11px] text-slate-200 mt-0.5">Stock &amp; Trial Balance</div>
                        </div>
                    </div>
                </div>

                <div class="text-xs text-slate-300/80">
                    &copy; {{ date('Y') }} {{ __('app.app_name') }} &bull; Built for Mandi Owners &amp; Munims
                </div>
            </div>
        </div>

        {{-- Right Auth Form Panel --}}
        <div class="lg:col-span-6 xl:col-span-5 flex flex-col justify-between p-6 sm:p-10 lg:p-12 bg-white">
            {{-- Top Bar --}}
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5 lg:hidden">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-extrabold text-lg shadow">
                        म
                    </div>
                    <span class="font-extrabold text-lg text-slate-900">{{ __('app.app_name') }}</span>
                </div>
                <div class="hidden lg:block text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Secure Workspace Sign In
                </div>

                <div class="inline-flex rounded-xl border border-slate-200 overflow-hidden bg-slate-50 p-0.5">
                    <a href="{{ route('context.locale', ['locale' => 'en']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ app()->getLocale() === 'en' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        EN
                    </a>
                    <a href="{{ route('context.locale', ['locale' => 'hi']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ app()->getLocale() === 'hi' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        हिं
                    </a>
                    <a href="{{ route('context.locale', ['locale' => 'ur']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ app()->getLocale() === 'ur' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        اردو
                    </a>
                </div>
            </div>

            {{-- Form Container --}}
            <div class="w-full max-w-md mx-auto my-auto py-8 space-y-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ __('auth.title') }}</h1>
                    <p class="mt-1.5 text-sm sm:text-base text-slate-500">{{ __('auth.subtitle') }}</p>
                </div>

                @if(!empty($needsSetup))
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 flex items-center justify-between gap-3">
                        <span>{{ __('m01.first_run_banner') }}</span>
                        <a href="{{ route('setup.show') }}"
                           class="shrink-0 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                            {{ __('m01.launch_setup') }}
                        </a>
                    </div>
                @endif

                @if($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" autocomplete="off">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            {{ __('auth.email') }}
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="name@company.com"
                            autocomplete="username"
                            required
                            autofocus
                            class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition"
                        />
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            {{ __('auth.password') }}
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="••••••••"
                                autocomplete="current-password"
                                required
                                class="w-full min-h-[48px] pl-4 pr-12 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition"
                            />
                            <button type="button"
                                    onclick="const p = document.getElementById('password'); const show = p.type === 'password'; p.type = show ? 'text' : 'password'; this.querySelector('[data-eye]').classList.toggle('hidden', show); this.querySelector('[data-eye-off]').classList.toggle('hidden', !show);"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                                    aria-label="Toggle password visibility">
                                <svg data-eye class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <svg data-eye-off class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>{{ __('auth.remember') }}</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full min-h-[50px] px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base shadow-sm shadow-emerald-600/20 transition cursor-pointer"
                    >
                        {{ __('auth.sign_in') }}
                    </button>
                </form>

                {{-- Demo credentials hidden for private/internal ERP use
                @if(app()->environment('local'))
                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600 space-y-2">
                        <div class="font-bold text-slate-700 uppercase tracking-wide">{{ __('auth.demo_credentials') }} (Click to fill)</div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                    onclick="document.getElementById('email').value='owner@mandierp.local';document.getElementById('password').value='password';"
                                    class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-emerald-400 text-slate-700 font-semibold transition">
                                Owner
                            </button>
                            <button type="button"
                                    onclick="document.getElementById('email').value='munim@mandierp.local';document.getElementById('password').value='password';"
                                    class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-emerald-400 text-slate-700 font-semibold transition">
                                Munim
                            </button>
                            <button type="button"
                                    onclick="document.getElementById('email').value='gate@mandierp.local';document.getElementById('password').value='password';"
                                    class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-emerald-400 text-slate-700 font-semibold transition">
                                Gate Operator
                            </button>
                        </div>
                    </div>
                @endif
                --}}
            </div>

            {{-- Public registration disabled for private/internal ERP use
            <div class="text-center text-xs text-slate-400">
                Don't have an account?
                <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:underline">Create Account</a>
            </div>
            --}}
        </div>
    </div>
</body>
</html>
