<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('m24.portal_login') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-lg max-w-md w-full p-6 space-y-5">
        <h1 class="text-xl font-bold text-slate-900">{{ __('m24.portal_login') }}</h1>

        @if ($errors->any())
            <div class="p-3 rounded-lg bg-rose-50 text-rose-800 text-sm">{{ $errors->first() }}</div>
        @endif
        @if (session('otp_sent'))
            <div class="p-3 rounded-lg bg-emerald-50 text-emerald-800 text-sm">{{ session('otp_sent') }}</div>
        @endif

        <form method="POST" action="{{ route('portal.otp.request') }}" class="space-y-3">
            @csrf
            <label class="block text-sm font-semibold">Mobile Number</label>
            <input type="text" name="mobile" required class="w-full rounded-xl border-slate-300 text-base" placeholder="98XXXXXXXX" />
            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-800 text-white font-bold">Request OTP</button>
        </form>

        <form method="POST" action="{{ route('portal.otp.verify') }}" class="space-y-3 border-t pt-4">
            @csrf
            <input type="text" name="mobile" required class="w-full rounded-xl border-slate-300 text-base" placeholder="Mobile" />
            <input type="text" name="otp_code" required class="w-full rounded-xl border-slate-300 text-base" placeholder="6-digit OTP" />
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white font-bold">Verify &amp; Open Portal</button>
        </form>
    </div>
</body>
</html>
