<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — {{ __('ui_polish.err_403_title') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-lg max-w-md w-full p-6 text-center space-y-4">
        <div class="text-5xl font-extrabold text-amber-600">403</div>
        <h1 class="text-xl font-bold text-slate-900">{{ __('ui_polish.err_403_title') }}</h1>
        <p class="text-slate-600">{{ __('ui_polish.err_403_desc') }}</p>
        <a href="{{ url('/dashboard') }}" class="inline-block px-6 py-3 rounded-xl bg-emerald-600 text-white font-bold">
            {{ __('ui_polish.back_to_dashboard') }}
        </a>
    </div>
</body>
</html>
