@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan undangan pernikahan, RSVP tamu, dan akses cepat konfigurasi.')

@section('header-actions')
    @can('create', \App\Models\Invitation::class)
        <a href="{{ route('admin.invitations.create') }}"
           class="hidden sm:inline-flex items-center gap-2 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-sm font-medium px-4 py-2.5 shadow-sm transition">
            + Buat Undangan Baru
        </a>
    @endcan
@endsection

@section('content')
    {{-- KPI Stats (2 columns on phone, 5 on desktop) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 mb-6 sm:mb-8">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
            <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Total Undangan</p>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5">{{ $stats['total_invitations'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
            <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Dipublikasikan</p>
            <p class="text-2xl sm:text-3xl font-bold text-emerald-600 mt-1.5">{{ $stats['published_invitations'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
            <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Total RSVP</p>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5">{{ $stats['total_rsvps'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
            <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Konfirmasi Hadir</p>
            <p class="text-2xl sm:text-3xl font-bold text-sage-600 mt-1.5">{{ $stats['total_hadir'] }}</p>
        </div>
        <div class="col-span-2 sm:col-span-1 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
            <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Daftar Tamu</p>
            <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5">{{ $stats['total_guests'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
        {{-- Invitations Quick List --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-semibold text-slate-900 text-sm sm:text-base">Undangan Terbaru</h2>
                <a href="{{ route('admin.invitations.index') }}" class="text-xs sm:text-sm text-sage-600 hover:text-sage-700 font-medium">Lihat Semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($invitations as $item)
                    @php $publicLink = $urls->publicUrl($item); @endphp
                    <div class="p-4 sm:p-5 flex flex-col gap-3.5 hover:bg-slate-50/60 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-slate-900 text-sm sm:text-base">{{ $item->title }}</span>
                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium {{ $item->status->badgeClasses() }}">
                                    {{ $item->status->label() }}
                                </span>
                                @if ($item->is_primary)
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-medium text-indigo-700">
                                        Utama (/)
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-1 truncate">
                                {{ $publicLink }} &middot; {{ $item->rsvps_count }} RSVP &middot; {{ $item->guests_count }} Tamu
                            </p>
                        </div>

                        {{-- Thumb-friendly action grid on mobile, compact flex on desktop --}}
                        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                            <a href="{{ $publicLink }}" target="_blank" rel="noopener noreferrer"
                               class="text-center px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                Preview ↗
                            </a>
                            @can('viewGuests', $item)
                                <a href="{{ route('admin.invitations.guests.index', $item) }}"
                                   class="text-center px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Daftar Tamu
                                </a>
                            @endcan
                            @can('viewRsvps', $item)
                                <a href="{{ route('admin.invitations.rsvps.index', $item) }}"
                                   class="text-center px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Data RSVP
                                </a>
                            @endcan
                            @can('update', $item)
                                <a href="{{ route('admin.invitations.edit', $item) }}"
                                   class="text-center px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-lg bg-sage-600 text-xs font-medium text-white hover:bg-sage-700">
                                    Edit / Upload
                                </a>
                            @endcan
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        Belum ada undangan. Klik "Buat Baru" untuk memulai.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Recent RSVP Feed --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-4 sm:px-6 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-900 text-sm sm:text-base">Ucapan &amp; RSVP Terbaru</h2>
            </div>
            <div class="divide-y divide-slate-100 max-h-[480px] overflow-y-auto">
                @forelse ($recentRsvps as $rsvp)
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-sm text-slate-900 truncate">{{ $rsvp->guest_name }}</span>
                            <span class="flex-shrink-0 text-[11px] font-medium px-2 py-0.5 rounded-full {{ $rsvp->attendance->value === 'hadir' ? 'bg-emerald-100 text-emerald-800' : ($rsvp->attendance->value === 'tidak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ $rsvp->attendance->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $rsvp->invitation?->couple_display_name }} &middot; {{ $rsvp->created_at?->locale('id')->diffForHumans() }}
                        </p>
                        <p class="text-sm text-slate-700 mt-1.5 line-clamp-3">{{ $rsvp->wish_text }}</p>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">Belum ada ucapan yang masuk.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
