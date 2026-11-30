<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }} Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-800 antialiased overflow-x-hidden">
    <div class="min-h-full flex flex-col lg:flex-row">

        {{-- Mobile Sticky Top Bar --}}
        <div class="lg:hidden sticky top-0 z-30 bg-slate-900 text-white px-4 py-3 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="openMobileSidebar()" aria-label="Buka menu"
                        class="inline-flex items-center justify-center h-10 w-10 rounded-xl bg-slate-800 hover:bg-slate-700 text-white cursor-pointer flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="min-w-0">
                    <div class="font-semibold text-sm leading-tight truncate">Sah Mikonku</div>
                    <div class="text-[11px] text-slate-400 truncate">@yield('title', 'Dashboard')</div>
                </a>
            </div>
            <a href="{{ route('admin.invitations.create') }}"
               class="inline-flex items-center gap-1 rounded-xl bg-sage-600 hover:bg-sage-700 px-3 py-2 text-xs font-semibold text-white flex-shrink-0">
                + Baru
            </a>
        </div>

        {{-- Mobile Backdrop Overlay --}}
        <div id="sidebar-backdrop" onclick="closeMobileSidebar()"
             class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-[1px] hidden lg:hidden"></div>

        {{-- Sidebar (Desktop Fixed + Mobile Off-Canvas Drawer) --}}
        <aside id="admin-sidebar"
               class="fixed inset-y-0 left-0 z-50 w-72 max-w-[82vw] bg-slate-900 text-slate-100 flex flex-col transform -translate-x-full transition-transform duration-200 ease-out lg:static lg:translate-x-0 lg:w-64 lg:flex-shrink-0">
            <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    <div class="h-9 w-9 rounded-xl bg-sage-600 flex items-center justify-center font-bold text-white shadow-sm">
                        S
                    </div>
                    <div>
                        <div class="font-semibold text-white leading-tight">Sah Mikonku</div>
                        <div class="text-xs text-slate-400">{{ config('wedding.domains.admin') }}</div>
                    </div>
                </a>
                <button type="button" onclick="closeMobileSidebar()" aria-label="Tutup menu"
                        class="lg:hidden inline-flex items-center justify-center h-9 w-9 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white cursor-pointer">
                    ✕
                </button>
            </div>

            <nav class="p-4 space-y-1.5 flex-1 overflow-y-auto">
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-sage-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
                    Dashboard
                </a>

                <a href="{{ route('admin.invitations.index') }}"
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.invitations.*') && ! request()->routeIs('admin.invitations.create') ? 'bg-sage-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    Kelola Undangan
                </a>

                <a href="{{ route('admin.invitations.create') }}"
                   class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.invitations.create') ? 'bg-sage-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4"/></svg>
                    Buat Undangan Baru
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-white truncate">{{ auth()->user()?->name }}</p>
                        <p class="text-xs text-slate-400 truncate">{{ auth()->user()?->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-2 text-xs font-medium rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="flex-1 flex flex-col min-w-0 pb-24 lg:pb-0">
            <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-semibold text-slate-900 truncate">@yield('heading', 'Dashboard')</h1>
                    @hasSection('subheading')
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">@yield('subheading')</p>
                    @endif
                </div>
                @hasSection('header-actions')
                    <div class="flex items-center gap-2 flex-wrap">
                        @yield('header-actions')
                    </div>
                @endif
            </header>

            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
                @if (session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold mb-1">Terdapat kesalahan input:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation Bar --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 px-2 py-1.5 shadow-[0_-4px_16px_rgba(0,0,0,0.06)]">
        <div class="grid grid-cols-3 gap-1 max-w-md mx-auto">
            <a href="{{ route('admin.dashboard') }}"
               class="flex flex-col items-center justify-center py-1.5 rounded-xl text-[11px] font-medium {{ request()->routeIs('admin.dashboard') ? 'text-sage-700 bg-sage-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
                Dashboard
            </a>
            <a href="{{ route('admin.invitations.index') }}"
               class="flex flex-col items-center justify-center py-1.5 rounded-xl text-[11px] font-medium {{ request()->routeIs('admin.invitations.*') && ! request()->routeIs('admin.invitations.create') ? 'text-sage-700 bg-sage-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                Undangan
            </a>
            <a href="{{ route('admin.invitations.create') }}"
               class="flex flex-col items-center justify-center py-1.5 rounded-xl text-[11px] font-medium {{ request()->routeIs('admin.invitations.create') ? 'text-sage-700 bg-sage-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 4v16m8-8H4"/></svg>
                Buat Baru
            </a>
        </div>
    </nav>

    <div id="admin-toast" class="fixed bottom-20 lg:bottom-5 left-1/2 -translate-x-1/2 lg:left-auto lg:translate-x-0 lg:right-5 z-50 hidden rounded-xl bg-slate-900 px-4 py-2.5 text-xs sm:text-sm text-white shadow-lg max-w-[90vw] text-center"></div>

    <script>
        function openMobileSidebar() {
            document.getElementById('admin-sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-backdrop').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeMobileSidebar() {
            document.getElementById('admin-sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-backdrop').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function adminCopy(text, label) {
            const done = () => {
                const toast = document.getElementById('admin-toast');
                toast.textContent = label || 'Link berhasil disalin!';
                toast.classList.remove('hidden');
                clearTimeout(window.__adminToast);
                window.__adminToast = setTimeout(() => toast.classList.add('hidden'), 2600);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
                return;
            }
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
            done();
        }
    </script>
    @stack('scripts')
</body>
</html>
