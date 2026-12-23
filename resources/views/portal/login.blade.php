<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('m24.portal_login') }} — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Visual Hero Panel --}}
        <div class="relative hidden lg:flex lg:col-span-6 xl:col-span-7 overflow-hidden bg-slate-950">
            <img src="{{ asset('images/mandi-auth-hero.jpg') }}"
                 alt="Fruit & Sabzi Mandi Portal"
                 class="absolute inset-0 w-full h-full object-cover object-center opacity-85" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-emerald-950/65 to-slate-950/40"></div>

            <div class="relative z-10 flex flex-col justify-between p-10 xl:p-14 text-white w-full">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-500 text-white flex items-center justify-center font-extrabold text-xl shadow-lg">
                        म
                    </div>
                    <div>
                        <div class="font-extrabold text-xl tracking-tight">{{ __('app.app_name') }}</div>
                        <div class="text-xs text-emerald-200/90 font-medium">Farmer &amp; Buyer Self-Service Portal</div>
                    </div>
                </div>

                <div class="max-w-xl space-y-4">
                    <h2 class="text-3xl xl:text-4xl font-extrabold leading-tight">
                        Track Your Patti, Bills &amp; Crate Balance Anytime
                    </h2>
                    <p class="text-sm xl:text-base text-slate-200/90">
                        Sign in with your registered mobile number and OTP to view live statements, auction settlements, and outstanding dues.
                    </p>
                </div>

                <div class="text-xs text-slate-300/80">
                    &copy; {{ date('Y') }} {{ __('app.app_name') }}
                </div>
            </div>
        </div>

        {{-- Right Portal Form Panel --}}
        <div class="lg:col-span-6 xl:col-span-5 flex flex-col justify-between p-6 sm:p-10 lg:p-12 bg-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5 lg:hidden">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-extrabold text-lg">म</div>
                    <span class="font-extrabold text-lg text-slate-900">{{ __('app.app_name') }}</span>
                </div>
                <div class="hidden lg:block text-xs font-semibold uppercase tracking-wider text-slate-400">
                    OTP Portal Access
                </div>
                <a href="{{ route('login') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                    &larr; Staff Login
                </a>
            </div>

            <div class="w-full max-w-md mx-auto my-auto py-8 space-y-6">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">{{ __('m24.portal_login') }}</h1>
                    <p class="mt-1 text-sm text-slate-500">Enter your registered mobile number to receive a 6-digit OTP.</p>
                </div>

                @if ($errors->any())
                    <div class="p-3.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 text-sm font-semibold">{{ $errors->first() }}</div>
                @endif
                @if (session('otp_sent'))
                    <div class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-sm font-semibold">{{ session('otp_sent') }}</div>
                @endif

                <form method="POST" action="{{ route('portal.otp.request') }}" class="space-y-3">
                    @csrf
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Mobile Number</label>
                    <input type="text" name="mobile" value="{{ old('mobile') }}" required
                           class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 text-base focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                           placeholder="98XXXXXXXX" />
                    <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm transition cursor-pointer">
                        Request OTP
                    </button>
                </form>

                <form method="POST" action="{{ route('portal.otp.verify') }}" class="space-y-3 border-t border-slate-200 pt-5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Registered Mobile</label>
                        <input type="text" name="mobile" value="{{ old('mobile') }}" required
                               class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 text-base focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                               placeholder="Mobile" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">6-Digit OTP</label>
                        <input type="text" name="otp_code" required
                               class="w-full min-h-[46px] px-4 py-2.5 rounded-xl border border-slate-300 text-base tracking-widest focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                               placeholder="000000" />
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition cursor-pointer">
                        Verify &amp; Open Portal
                    </button>
                </form>
            </div>

            <div class="text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} {{ __('app.app_name') }}
            </div>
        </div>
    </div>
</body>
</html>
