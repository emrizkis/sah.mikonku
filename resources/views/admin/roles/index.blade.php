@extends('layouts.admin')

@section('title', 'Kelola Role')
@section('heading', 'Role & Hak Akses')
@section('subheading', 'Generate role kustom dengan hak akses granular (mis. Panitia Tamu, Editor, Moderator RSVP).')

@section('header-actions')
    <a href="{{ route('admin.roles.create') }}"
       class="inline-flex items-center gap-1.5 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-xs sm:text-sm font-semibold px-4 py-2.5 shadow-sm transition">
        + Generate Role Baru
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
        @foreach ($roles as $role)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="font-semibold text-base text-slate-900">{{ $role->name }}</h2>
                                @if ($role->is_system)
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Sistem
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">slug: <code>{{ $role->slug }}</code> &middot; {{ $role->users_count }} akun</p>
                        </div>
                    </div>

                    @if ($role->description)
                        <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed">{{ $role->description }}</p>
                    @endif

                    <div class="mt-3.5 flex flex-wrap gap-1.5">
                        @if ($role->isSuperAdmin())
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium">
                                Semua Hak Akses Aktif (Full Control)
                            </span>
                        @else
                            @forelse ($role->permissions ?? [] as $permValue)
                                @php $permEnum = \App\Enums\Permission::tryFrom($permValue); @endphp
                                @if ($permEnum)
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-medium">
                                        {{ $permEnum->label() }}
                                    </span>
                                @endif
                            @empty
                                <span class="text-xs text-slate-400 italic">Belum ada hak akses dipilih.</span>
                            @endforelse
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                    <a href="{{ route('admin.roles.edit', $role) }}"
                       class="flex-1 text-center py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Edit Hak Akses
                    </a>
                    @if (! $role->is_system)
                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                              data-confirm-title="Hapus Role?"
                              data-confirm-message="Role &quot;{{ $role->name }}&quot; akan dihapus permanen.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 rounded-xl border border-rose-200 text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endsection
