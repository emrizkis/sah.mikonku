@extends('layouts.admin')

@section('title', 'Kelola Akun')
@section('heading', 'Kelola Akun Admin & Panitia')
@section('subheading', 'Buat akun baru, tetapkan role, dan batasi akses akun ke undangan tertentu jika diperlukan.')

@section('header-actions')
    <a href="{{ route('admin.users.create') }}"
       class="inline-flex items-center gap-1.5 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-xs sm:text-sm font-semibold px-4 py-2.5 shadow-sm transition">
        + Buat Akun Baru
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2 w-full sm:w-80">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau email akun..."
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sage-600 focus:outline-none">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-medium cursor-pointer flex-shrink-0">Cari</button>
            </form>
            <span class="text-xs text-slate-500">Total: <strong>{{ $users->total() }}</strong> akun</span>
        </div>

        {{-- Mobile Card List --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($users as $account)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-slate-900 truncate">{{ $account->name }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $account->email }}</p>
                        </div>
                        <span class="flex-shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-medium {{ $account->isSuperAdmin() ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-sage-50 text-sage-800 border border-sage-200' }}">
                            {{ $account->roleDisplayName() }}
                        </span>
                    </div>

                    <div class="text-xs text-slate-600">
                        @if ($account->isSuperAdmin() || ! $account->restrict_to_assigned_invitations)
                            <span class="px-2 py-0.5 rounded bg-slate-100">Akses: Semua Undangan</span>
                        @else
                            <span class="font-medium text-amber-700">Dibatasi ke:</span>
                            {{ $account->assignedInvitations->pluck('title')->join(', ') ?: 'Belum ada undangan dipilih' }}
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.users.edit', $account) }}"
                           class="flex-1 text-center py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">
                            Edit Akun
                        </a>
                        @if (auth()->id() !== $account->id)
                            <form method="POST" action="{{ route('admin.users.destroy', $account) }}"
                                  data-confirm-title="Hapus Akun?"
                                  data-confirm-message="Akun &quot;{{ $account->name }}&quot; ({{ $account->email }}) tidak akan bisa login lagi.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-4 py-2 rounded-xl border border-rose-200 text-xs font-medium text-rose-600 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Tidak ada akun ditemukan.</div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Nama &amp; Email</th>
                        <th class="px-5 py-3 text-left">Role</th>
                        <th class="px-5 py-3 text-left">Cakupan Undangan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $account)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">
                                    {{ $account->name }}
                                    @if (auth()->id() === $account->id)
                                        <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">Anda</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500">{{ $account->email }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $account->isSuperAdmin() ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-sage-50 text-sage-800 border border-sage-200' }}">
                                    {{ $account->roleDisplayName() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 max-w-xs">
                                @if ($account->isSuperAdmin() || ! $account->restrict_to_assigned_invitations)
                                    <span class="px-2 py-0.5 rounded bg-slate-100">Semua Undangan</span>
                                @else
                                    <span class="text-amber-700 font-medium">{{ $account->assignedInvitations->pluck('title')->join(', ') ?: 'Tidak ada undangan' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.edit', $account) }}"
                                       class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Edit
                                    </a>
                                    @if (auth()->id() !== $account->id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $account) }}"
                                  data-confirm-title="Hapus Akun?"
                                  data-confirm-message="Akun &quot;{{ $account->name }}&quot; ({{ $account->email }}) tidak akan bisa login lagi.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-slate-500">Tidak ada akun ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
