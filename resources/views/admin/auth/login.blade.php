<!DOCTYPE html>
<html lang="id" class="h-full bg-sage-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Admin — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex items-center justify-center p-4 font-sans text-slate-800 antialiased">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-sage-600 text-white text-2xl font-bold shadow-md mb-3">
                S
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Sah Mikonku Admin</h1>
            <p class="text-sm text-slate-500 mt-1">Panel konfigurasi undangan pernikahan ({{ config('wedding.domains.admin') }})</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
            @if ($errors->any())
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email Admin</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="admin@mikonku.com"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:ring-2 focus:ring-sage-600/20 focus:outline-none">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Kata Sandi</label>
                    <input type="password" id="password" name="password" required
                           placeholder="••••••••"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:ring-2 focus:ring-sage-600/20 focus:outline-none">
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-sage-600 focus:ring-sage-600">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-sage-600 hover:bg-sage-700 text-white font-medium py-2.5 px-4 text-sm shadow-sm transition cursor-pointer">
                    Masuk ke Admin Panel
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">
            Domain undangan publik: <span class="font-medium text-slate-600">{{ config('wedding.domains.invitation') }}</span>
        </p>
    </div>
</body>
</html>
