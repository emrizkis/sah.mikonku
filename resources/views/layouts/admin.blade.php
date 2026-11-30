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
            @can('create', \App\Models\Invitation::class)
                <a href="{{ route('admin.invitations.create') }}"
                   class="inline-flex items-center gap-1 rounded-xl bg-sage-600 hover:bg-sage-700 px-3 py-2 text-xs font-semibold text-white flex-shrink-0">
                    + Baru
                </a>
            @endcan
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

                @can('viewAny', \App\Models\Invitation::class)
                    <a href="{{ route('admin.invitations.index') }}"
                       class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.invitations.*') && ! request()->routeIs('admin.invitations.create') ? 'bg-sage-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                        Kelola Undangan
                    </a>
                @endcan

                @can('create', \App\Models\Invitation::class)
                    <a href="{{ route('admin.invitations.create') }}"
                       class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.invitations.create') ? 'bg-sage-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4"/></svg>
                        Buat Undangan Baru
                    </a>
                @endcan

                @if (auth()->user()?->hasPermission(\App\Enums\Permission::ManageUsers) || auth()->user()?->hasPermission(\App\Enums\Permission::ManageRoles))
                    <div class="pt-4 mt-4 border-t border-slate-800">
                        <p class="px-3.5 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Manajemen Akses</p>

                        @if (auth()->user()?->hasPermission(\App\Enums\Permission::ManageUsers))
                            <a href="{{ route('admin.users.index') }}"
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-sage-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Kelola Akun
                            </a>
                        @endif

                        @if (auth()->user()?->hasPermission(\App\Enums\Permission::ManageRoles))
                            <a href="{{ route('admin.roles.index') }}"
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.roles.*') ? 'bg-sage-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                Kelola Role
                            </a>
                        @endif
                    </div>
                @endif
            </nav>

            <div class="p-4 border-t border-slate-800">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-white truncate">{{ auth()->user()?->name }}</p>
                        <p class="text-[11px] text-sage-100/80 truncate">{{ auth()->user()?->roleDisplayName() }}</p>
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
        <div class="flex items-center justify-around gap-1 max-w-md mx-auto">
            <a href="{{ route('admin.dashboard') }}"
               class="flex-1 flex flex-col items-center justify-center py-1.5 rounded-xl text-[11px] font-medium {{ request()->routeIs('admin.dashboard') ? 'text-sage-700 bg-sage-50' : 'text-slate-500' }}">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
                Home
            </a>
            @can('viewAny', \App\Models\Invitation::class)
                <a href="{{ route('admin.invitations.index') }}"
                   class="flex-1 flex flex-col items-center justify-center py-1.5 rounded-xl text-[11px] font-medium {{ request()->routeIs('admin.invitations.*') ? 'text-sage-700 bg-sage-50' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    Undangan
                </a>
            @endcan
            @if (auth()->user()?->hasPermission(\App\Enums\Permission::ManageUsers))
                <a href="{{ route('admin.users.index') }}"
                   class="flex-1 flex flex-col items-center justify-center py-1.5 rounded-xl text-[11px] font-medium {{ request()->routeIs('admin.users.*') ? 'text-sage-700 bg-sage-50' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Akun
                </a>
            @endif
            @if (auth()->user()?->hasPermission(\App\Enums\Permission::ManageRoles))
                <a href="{{ route('admin.roles.index') }}"
                   class="flex-1 flex flex-col items-center justify-center py-1.5 rounded-xl text-[11px] font-medium {{ request()->routeIs('admin.roles.*') ? 'text-sage-700 bg-sage-50' : 'text-slate-500' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    Role
                </a>
            @endif
        </div>
    </nav>

    {{-- Custom Modern Confirm Modal --}}
    <div id="confirm-modal"
         class="fixed inset-0 z-50 hidden items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirm-modal-title">
        <div id="confirm-modal-backdrop"
             onclick="closeConfirmModal()"
             class="fixed inset-0 bg-slate-950/55 backdrop-blur-[2px] opacity-0 transition-opacity duration-200"></div>

        <div id="confirm-modal-panel"
             class="relative z-10 w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl border border-slate-200/80 transform scale-95 opacity-0 transition-all duration-200">
            <div class="flex flex-col items-center text-center">
                <div class="h-12 w-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <h3 id="confirm-modal-title" class="text-base font-semibold text-slate-900">Konfirmasi Hapus</h3>
                <p id="confirm-modal-message" class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                    Apakah Anda yakin ingin menghapus data ini?
                </p>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-2.5">
                <button type="button"
                        onclick="closeConfirmModal()"
                        class="w-full py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        id="confirm-modal-submit"
                        onclick="confirmModalProceed()"
                        class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-sm font-semibold text-white shadow-sm transition cursor-pointer">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <div id="admin-toast" class="fixed bottom-20 lg:bottom-5 left-1/2 -translate-x-1/2 lg:left-auto lg:translate-x-0 lg:right-5 z-50 hidden rounded-xl bg-slate-900 px-4 py-2.5 text-xs sm:text-sm text-white shadow-lg max-w-[90vw] text-center"></div>

    <script>
        let pendingConfirmForm = null;

        function openConfirmModal(form) {
            pendingConfirmForm = form;
            const modal = document.getElementById('confirm-modal');
            const backdrop = document.getElementById('confirm-modal-backdrop');
            const panel = document.getElementById('confirm-modal-panel');

            document.getElementById('confirm-modal-title').textContent = form.dataset.confirmTitle || 'Konfirmasi Hapus';
            document.getElementById('confirm-modal-message').textContent = form.dataset.confirmMessage || 'Tindakan ini tidak dapat dibatalkan.';
            document.getElementById('confirm-modal-submit').textContent = form.dataset.confirmButton || 'Ya, Hapus';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');

            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                panel.classList.remove('opacity-0', 'scale-95');
                panel.classList.add('opacity-100', 'scale-100');
            });
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirm-modal');
            const backdrop = document.getElementById('confirm-modal-backdrop');
            const panel = document.getElementById('confirm-modal-panel');

            backdrop.classList.add('opacity-0');
            panel.classList.remove('opacity-100', 'scale-100');
            panel.classList.add('opacity-0', 'scale-95');

            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                pendingConfirmForm = null;
            }, 180);
        }

        function confirmModalProceed() {
            if (!pendingConfirmForm) return;
            const formToSubmit = pendingConfirmForm;
            formToSubmit.dataset.confirmed = 'true';
            pendingConfirmForm = null;
            formToSubmit.submit();
        }

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.dataset.confirmMessage && form.dataset.confirmed !== 'true') {
                event.preventDefault();
                openConfirmModal(form);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && pendingConfirmForm) {
                closeConfirmModal();
            }
        });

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
