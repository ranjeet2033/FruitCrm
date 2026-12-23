<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Register — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Visual Hero Panel --}}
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
                        Create Your Mandi Workspace Account
                    </h2>
                    <p class="text-sm xl:text-base text-slate-200/90 leading-relaxed">
                        Get instant access to inward challans, quick auction sales, crate tracking, and daily mandi registers.
                    </p>
                </div>

                <div class="text-xs text-slate-300/80">
                    &copy; {{ date('Y') }} {{ __('app.app_name') }} &bull; Built for Mandi Owners &amp; Munims
                </div>
            </div>
        </div>

        {{-- Right Register Form Panel --}}
        <div class="lg:col-span-6 xl:col-span-5 flex flex-col justify-between p-6 sm:p-10 lg:p-12 bg-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5 lg:hidden">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-extrabold text-lg shadow">
                        म
                    </div>
                    <span class="font-extrabold text-lg text-slate-900">{{ __('app.app_name') }}</span>
                </div>
                <div class="hidden lg:block text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Create Account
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
                </div>
            </div>

            <div class="w-full max-w-md mx-auto my-auto py-6 space-y-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Create Account</h1>
                    <p class="mt-1 text-sm text-slate-500">Fill in your details to register.</p>
                </div>

                @if($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 space-y-1">
                        @foreach($errors->all() as $error)
                            <div>• {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="space-y-4" autocomplete="off">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Full Name *</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Ramesh Kumar" required autofocus
                               class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20" />
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('auth.email') }} *</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="name@company.com" autocomplete="off" required
                               class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="mobile" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Mobile</label>
                            <input id="mobile" name="mobile" type="text" value="{{ old('mobile') }}" placeholder="98XXXXXXXX"
                                   class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20" />
                        </div>
                        <div>
                            <label for="language" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('app.language') }} *</label>
                            <select id="language" name="language"
                                    class="w-full min-h-[46px] px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                                <option value="en" @selected(old('language', app()->getLocale()) === 'en')>{{ __('app.english') }}</option>
                                <option value="hi" @selected(old('language', app()->getLocale()) === 'hi')>{{ __('app.hindi') }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="reg_password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('auth.password') }} *</label>
                        <div class="relative">
                            <input id="reg_password" name="password" type="password" placeholder="Min 6 characters" autocomplete="new-password" required
                                   class="w-full min-h-[46px] pl-4 pr-12 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20" />
                            <button type="button"
                                    onclick="const p = document.getElementById('reg_password'); const show = p.type === 'password'; p.type = show ? 'text' : 'password'; this.querySelector('[data-eye]').classList.toggle('hidden', show); this.querySelector('[data-eye-off]').classList.toggle('hidden', !show);"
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

                    <div>
                        <label for="reg_password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('m02.confirm_password') }} *</label>
                        <div class="relative">
                            <input id="reg_password_confirmation" name="password_confirmation" type="password" placeholder="Re-enter password" autocomplete="new-password" required
                                   class="w-full min-h-[46px] pl-4 pr-12 py-2.5 rounded-xl border border-slate-300 bg-white text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20" />
                            <button type="button"
                                    onclick="const p = document.getElementById('reg_password_confirmation'); const show = p.type === 'password'; p.type = show ? 'text' : 'password'; this.querySelector('[data-eye]').classList.toggle('hidden', show); this.querySelector('[data-eye-off]').classList.toggle('hidden', !show);"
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

                    <button type="submit"
                            class="w-full min-h-[50px] px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base shadow-sm shadow-emerald-600/20 transition cursor-pointer">
                        Create Account
                    </button>
                </form>
            </div>

            <div class="text-center text-xs text-slate-400">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">{{ __('auth.sign_in') }}</a>
            </div>
        </div>
    </div>
</body>
</html>
