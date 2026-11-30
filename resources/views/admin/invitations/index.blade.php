@extends('layouts.admin')

@section('title', 'Kelola Undangan')
@section('heading', 'Kelola Undangan')
@section('subheading', 'Atur semua undangan pernikahan, upload media, dan tentukan undangan utama di root domain.')

@section('header-actions')
    @can('create', \App\Models\Invitation::class)
        <a href="{{ route('admin.invitations.create') }}"
           class="hidden sm:inline-flex items-center gap-2 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-sm font-medium px-4 py-2.5 shadow-sm transition">
            + Buat Undangan Baru
        </a>
    @endcan
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.invitations.index') }}" class="flex items-center gap-2 w-full sm:w-96">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul, slug, atau mempelai..."
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-700 cursor-pointer flex-shrink-0">
                    Cari
                </button>
            </form>
            <div class="text-xs text-slate-500">
                Total: <strong class="text-slate-800">{{ $invitations->total() }}</strong> undangan
            </div>
        </div>

        {{-- Mobile Card List --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($invitations as $item)
                @php $publicLink = $urls->publicUrl($item); @endphp
                <div class="p-4 space-y-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-semibold text-slate-900 text-sm">{{ $item->title }}</span>
                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium {{ $item->status->badgeClasses() }}">
                                {{ $item->status->label() }}
                            </span>
                            @if ($item->is_primary)
                                <span class="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                    Utama (/)
                                </span>
                            @endif
                        </div>
                        <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-slate-500 bg-slate-50 rounded-lg px-2.5 py-1.5">
                            <a href="{{ $publicLink }}" target="_blank" rel="noopener noreferrer" class="truncate underline decoration-dotted">
                                {{ $publicLink }}
                            </a>
                            <button type="button" onclick="adminCopy({{ \Illuminate\Support\Js::from($publicLink) }}, 'Link undangan disalin!')"
                                    class="text-sage-700 font-semibold flex-shrink-0 cursor-pointer">
                                Salin
                            </button>
                        </div>
                        <div class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                            <span class="px-2 py-0.5 rounded bg-slate-100">{{ $item->rsvps_count }} RSVP</span>
                            <span class="px-2 py-0.5 rounded bg-slate-100">{{ $item->guests_count }} Tamu</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        @can('update', $item)
                            <a href="{{ route('admin.invitations.edit', $item) }}"
                               class="col-span-2 text-center py-2.5 rounded-xl bg-sage-600 text-white hover:bg-sage-700 text-xs font-semibold">
                                Edit / Upload Media
                            </a>
                        @endcan
                        @can('viewGuests', $item)
                            <a href="{{ route('admin.invitations.guests.index', $item) }}"
                               class="text-center py-2 rounded-xl text-xs font-semibold {{ auth()->user()->can('update', $item) ? 'border border-slate-200 text-slate-700' : 'col-span-2 bg-sage-600 text-white hover:bg-sage-700 py-2.5' }}">
                                Daftar Tamu
                            </a>
                        @endcan
                        @can('viewRsvps', $item)
                            <a href="{{ route('admin.invitations.rsvps.index', $item) }}"
                               class="text-center py-2 rounded-xl border border-slate-200 text-slate-700 text-xs font-medium">
                                Data RSVP
                            </a>
                        @endcan
                        @can('setPrimary', $item)
                            @if (! $item->is_primary)
                                <form method="POST" action="{{ route('admin.invitations.primary', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="w-full py-2 rounded-xl border border-indigo-200 text-indigo-700 text-xs font-medium cursor-pointer">
                                        Set Utama
                                    </button>
                                </form>
                            @endif
                        @endcan
                        @can('delete', $item)
                            <form method="POST" action="{{ route('admin.invitations.destroy', $item) }}"
                                  data-confirm-title="Hapus Undangan?"
                                  data-confirm-message="Undangan &quot;{{ $item->title }}&quot; akan dihapus dan tidak lagi dapat diakses publik.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full py-2 rounded-xl border border-rose-200 text-rose-600 text-xs font-medium cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    Tidak ada undangan yang ditemukan.
                </div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Undangan &amp; URL</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-center font-semibold">Statistik</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invitations as $item)
                        @php $publicLink = $urls->publicUrl($item); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900 flex items-center gap-2">
                                    {{ $item->title }}
                                    @if ($item->is_primary)
                                        <span class="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                            Utama (/)
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 mt-1 flex items-center gap-2">
                                    <a href="{{ $publicLink }}" target="_blank" rel="noopener noreferrer" class="hover:text-sage-600 underline decoration-dotted">
                                        {{ $publicLink }}
                                    </a>
                                    <button type="button" onclick="adminCopy({{ \Illuminate\Support\Js::from($publicLink) }}, 'Link undangan disalin!')"
                                            class="text-slate-400 hover:text-slate-700 cursor-pointer" title="Salin URL">
                                        📋
                                    </button>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $item->status->badgeClasses() }}">
                                    {{ $item->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center text-xs text-slate-600">
                                <span class="inline-block px-2 py-1 rounded bg-slate-100">{{ $item->rsvps_count }} RSVP</span>
                                <span class="inline-block px-2 py-1 rounded bg-slate-100 ml-1">{{ $item->guests_count }} Tamu</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2 flex-wrap">
                                    @can('setPrimary', $item)
                                        @if (! $item->is_primary)
                                            <form method="POST" action="{{ route('admin.invitations.primary', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-indigo-200 text-indigo-700 hover:bg-indigo-50 text-xs font-medium cursor-pointer">
                                                    Set Utama
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('viewGuests', $item)
                                        <a href="{{ route('admin.invitations.guests.index', $item) }}"
                                           class="px-3 py-1.5 rounded-lg text-xs font-medium {{ auth()->user()->can('update', $item) ? 'border border-slate-200 text-slate-700 hover:bg-slate-100' : 'bg-sage-600 text-white hover:bg-sage-700' }}">
                                            {{ auth()->user()->can('update', $item) ? 'Tamu' : 'Kelola Tamu' }}
                                        </a>
                                    @endcan
                                    @can('viewRsvps', $item)
                                        <a href="{{ route('admin.invitations.rsvps.index', $item) }}"
                                           class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                                            RSVP
                                        </a>
                                    @endcan
                                    @can('update', $item)
                                        <a href="{{ route('admin.invitations.edit', $item) }}"
                                           class="px-3 py-1.5 rounded-lg bg-sage-600 text-white hover:bg-sage-700 text-xs font-medium">
                                            Edit / Upload
                                        </a>
                                    @endcan
                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('admin.invitations.destroy', $item) }}"
                                              data-confirm-title="Hapus Undangan?"
                                              data-confirm-message="Undangan &quot;{{ $item->title }}&quot; akan dihapus dan tidak lagi dapat diakses publik.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-slate-500">
                                Tidak ada undangan yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($invitations->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $invitations->links() }}
            </div>
        @endif
    </div>
@endsection
