<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('auth.title') }} — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex flex-col justify-center py-10 px-4">
    <div class="max-w-md w-full mx-auto space-y-6">
        {{-- Top Language Switch --}}
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-extrabold text-lg shadow">
                    म
                </div>
                <span class="font-extrabold text-xl text-slate-900">{{ __('app.app_name') }}</span>
            </div>

            <div class="inline-flex rounded-xl border-2 border-slate-300 overflow-hidden bg-white">
                <a href="{{ route('context.locale', ['locale' => 'en']) }}"
                   class="px-3 py-1.5 text-sm font-bold {{ app()->getLocale() === 'en' ? 'bg-emerald-600 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                    EN
                </a>
                <a href="{{ route('context.locale', ['locale' => 'hi']) }}"
                   class="px-3 py-1.5 text-sm font-bold {{ app()->getLocale() === 'hi' ? 'bg-emerald-600 text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                    हिं
                </a>
            </div>
        </div>

        {{-- Card --}}
        <div class="rounded-2xl bg-white border border-slate-200 shadow-lg p-6 sm:p-8 space-y-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('auth.title') }}</h1>
                <p class="mt-1 text-base text-slate-600">{{ __('auth.subtitle') }}</p>
            </div>

            @if(!empty($needsSetup))
                <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900 flex items-center justify-between gap-3">
                    <span>{{ __('m01.first_run_banner') }}</span>
                    <a href="{{ route('setup.show') }}"
                       class="shrink-0 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                        {{ __('m01.launch_setup') }}
                    </a>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-800 mb-1.5">
                        {{ __('auth.email') }}
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', 'owner@mandierp.local') }}"
                        required
                        autofocus
                        class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-slate-300 text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                    />
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-800 mb-1.5">
                        {{ __('auth.password') }}
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-slate-300 text-base text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                    />
                </div>

                <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-700 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>{{ __('auth.remember') }}</span>
                </label>

                <button
                    type="submit"
                    class="w-full min-h-[50px] px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base shadow-sm transition cursor-pointer"
                >
                    {{ __('auth.sign_in') }}
                </button>
            </form>

            @if(app()->environment('local'))
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs text-slate-600 space-y-1">
                    <div class="font-bold text-slate-700 uppercase tracking-wide">{{ __('auth.demo_credentials') }}</div>
                    <div><strong>Owner:</strong> owner@mandierp.local / password</div>
                    <div><strong>Munim:</strong> munim@mandierp.local / password</div>
                    <div><strong>Gate Operator:</strong> gate@mandierp.local / password</div>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
