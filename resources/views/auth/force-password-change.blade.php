<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('m02.force_password_title') }} — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex flex-col justify-center py-10 px-4">
    <div class="max-w-md w-full mx-auto space-y-6">
        <div class="rounded-2xl bg-white border border-slate-200 shadow-lg p-6 sm:p-8 space-y-5">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('m02.force_password_title') }}</h1>
                <p class="mt-1 text-base text-slate-600">{{ __('m02.force_password_subtitle') }}</p>
            </div>

            @if(session('warning'))
                <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">
                    {{ session('warning') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.force-change.update') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-800 mb-1.5">
                        {{ __('m02.new_password') }}
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autofocus
                        class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-800 mb-1.5">
                        {{ __('m02.confirm_password') }}
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        class="w-full min-h-[48px] px-4 py-2.5 rounded-xl border-2 border-slate-300 text-base focus:border-emerald-600 focus:outline-none"
                    />
                </div>

                <button
                    type="submit"
                    class="w-full min-h-[50px] px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base shadow-sm cursor-pointer"
                >
                    {{ __('m02.update_password_btn') }}
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center">
                @csrf
                <button type="submit" class="text-sm font-semibold text-slate-500 hover:text-rose-600">
                    {{ __('app.logout') }}
                </button>
            </form>
        </div>
    </div>
</body>
</html>
