@extends('layouts.admin')

@section('title', 'Data RSVP — ' . $invitation->title)
@section('heading', 'RSVP & Ucapan: ' . $invitation->couple_display_name)
@section('subheading', 'Moderasi ucapan tamu dan ekspor rekap kehadiran ke file Excel (.xlsx).')

@section('header-actions')
    @can('update', $invitation)
        <a href="{{ route('admin.invitations.edit', $invitation) }}"
           class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50">
            ← Config
        </a>
    @endcan
    @can('exportRsvps', $invitation)
        <a href="{{ route('admin.invitations.rsvps.export', $invitation) }}"
           class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-medium shadow-sm transition">
            ⬇ Export Excel (.xlsx)
        </a>
    @endcan
@endsection

@section('content')
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <p class="text-[11px] text-slate-500 uppercase">Total Ucapan</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $summary->total }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4">
            <p class="text-[11px] text-emerald-700 uppercase">Hadir</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $summary->hadir }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200 p-4">
            <p class="text-[11px] text-rose-700 uppercase">Tidak Hadir</p>
            <p class="text-2xl font-bold text-rose-700 mt-1">{{ $summary->tidak }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4">
            <p class="text-[11px] text-amber-700 uppercase">Masih Ragu</p>
            <p class="text-2xl font-bold text-amber-700 mt-1">{{ $summary->ragu }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-3.5 sm:p-4 border-b border-slate-200 overflow-x-auto">
            <div class="flex items-center gap-2 min-w-max">
                <a href="{{ route('admin.invitations.rsvps.index', $invitation) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-medium {{ $attendanceFilter === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Semua
                </a>
                @foreach ($statuses as $status)
                    <a href="{{ route('admin.invitations.rsvps.index', [$invitation, 'attendance' => $status->value]) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-medium {{ $attendanceFilter === $status->value ? 'bg-sage-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $status->label() }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Mobile Card View --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($rsvps as $rsvp)
                <div class="p-4 space-y-2.5 {{ $rsvp->is_visible ? '' : 'bg-slate-50 opacity-70' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-slate-900">{{ $rsvp->guest_name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $rsvp->created_at?->format('d M Y, H:i') }}</p>
                        </div>
                        <span class="flex-shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-medium {{ $rsvp->attendance->value === 'hadir' ? 'bg-emerald-100 text-emerald-800' : ($rsvp->attendance->value === 'tidak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                            {{ $rsvp->attendance->label() }}
                        </span>
                    </div>

                    <p class="text-sm text-slate-700 leading-relaxed">{{ $rsvp->wish_text }}</p>

                    <div class="flex items-center gap-2 pt-1">
                        <form method="POST" action="{{ route('admin.invitations.rsvps.toggle', [$invitation, $rsvp]) }}" class="flex-1">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 cursor-pointer">
                                {{ $rsvp->is_visible ? 'Sembunyikan' : 'Tampilkan Kembali' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.invitations.rsvps.destroy', [$invitation, $rsvp]) }}"
                              data-confirm-title="Hapus Ucapan RSVP?"
                              data-confirm-message="Ucapan dari &quot;{{ $rsvp->guest_name }}&quot; akan dihapus permanen.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 rounded-xl border border-rose-200 text-xs font-medium text-rose-600 cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Belum ada data RSVP.</div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Nama Tamu</th>
                        <th class="px-5 py-3 text-left">Kehadiran</th>
                        <th class="px-5 py-3 text-left">Ucapan &amp; Doa</th>
                        <th class="px-5 py-3 text-left">Waktu</th>
                        <th class="px-5 py-3 text-right">Moderasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rsvps as $rsvp)
                        <tr class="{{ $rsvp->is_visible ? '' : 'bg-slate-50/80 opacity-60' }}">
                            <td class="px-5 py-4 font-medium text-slate-900 whitespace-nowrap">
                                {{ $rsvp->guest_name }}
                                @if (! $rsvp->is_visible)
                                    <span class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600">Disembunyikan</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $rsvp->attendance->value === 'hadir' ? 'bg-emerald-100 text-emerald-800' : ($rsvp->attendance->value === 'tidak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $rsvp->attendance->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-700 max-w-md">{{ $rsvp->wish_text }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500 whitespace-nowrap">
                                {{ $rsvp->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <form method="POST" action="{{ route('admin.invitations.rsvps.toggle', [$invitation, $rsvp]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs text-slate-700 hover:bg-slate-100 cursor-pointer">
                                            {{ $rsvp->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.invitations.rsvps.destroy', [$invitation, $rsvp]) }}"
                              data-confirm-title="Hapus Ucapan RSVP?"
                              data-confirm-message="Ucapan dari &quot;{{ $rsvp->guest_name }}&quot; akan dihapus permanen.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-xs text-rose-600 hover:bg-rose-50 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada data RSVP.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rsvps->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $rsvps->links() }}</div>
        @endif
    </div>
@endsection
