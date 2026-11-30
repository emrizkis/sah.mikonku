@extends('layouts.admin')

@section('title', 'Daftar Tamu — ' . $invitation->title)
@section('heading', 'Daftar Tamu: ' . $invitation->couple_display_name)
@section('subheading', 'Generate link undangan personal (?to=Nama) dan kirim langsung ke WhatsApp.')

@section('header-actions')
    @can('update', $invitation)
        <a href="{{ route('admin.invitations.edit', $invitation) }}"
           class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50">
            ← Kembali ke Config
        </a>
    @else
        <a href="{{ route('admin.invitations.index') }}"
           class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50">
            ← Daftar Undangan
        </a>
    @endcan
@endsection

@section('content')
    @can('manageGuests', $invitation)
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 mb-6">
        {{-- Add Single Guest --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
            <h2 class="font-semibold text-sm text-slate-900 mb-3">Tambah Satu Tamu</h2>
            <form method="POST" action="{{ route('admin.invitations.guests.store', $invitation) }}" class="space-y-3">
                @csrf
                <input type="text" name="name" required placeholder="Nama Tamu (mis. Bapak Budi & Keluarga)"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                <input type="tel" name="phone" placeholder="No. WA opsional (mis. 628123456789)"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                <input type="text" name="group_label" placeholder="Grup opsional (Keluarga, Kantor, Kampus)"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                <button type="submit" class="w-full rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-sm font-medium py-2.5 transition cursor-pointer">
                    + Tambah Tamu
                </button>
            </form>
        </div>

        {{-- Bulk Import --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
            <h2 class="font-semibold text-sm text-slate-900 mb-1">Impor Banyak Tamu Sekaligus</h2>
            <p class="text-xs text-slate-500 mb-3">Satu tamu per baris. Format opsional dengan WA: <code>Nama Tamu | 628123456789</code></p>
            <form method="POST" action="{{ route('admin.invitations.guests.bulk', $invitation) }}" class="space-y-3">
                @csrf
                <textarea name="raw_names" rows="4" required
                          placeholder="Bapak Andi Wijaya | 6281211112222&#10;Ibu Dewi Lestari&#10;Alumni Fisika IPB 53"
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none"></textarea>
                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="group_label" placeholder="Label grup untuk batch ini (opsional)"
                           class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium cursor-pointer">
                        Impor Daftar Tamu
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    {{-- WhatsApp Message Preview --}}
    <details class="mb-6 bg-white rounded-2xl border border-slate-200 overflow-hidden group">
        <summary class="px-4 sm:px-5 py-3.5 cursor-pointer flex items-center justify-between text-sm font-semibold text-slate-800 hover:bg-slate-50 select-none">
            <span>👁 Preview Format Pesan WhatsApp (Otomatis dari Jadwal Acara &amp; Lokasi)</span>
            <span class="text-xs text-slate-400 font-normal">Klik untuk lihat / tutup</span>
        </summary>
        <div class="px-4 sm:px-5 pb-4 pt-2 border-t border-slate-100 bg-[#efeae2]">
            <div class="max-w-md w-full bg-white rounded-2xl shadow-sm p-3.5 text-xs sm:text-sm text-slate-800 whitespace-pre-line wrap-anywhere overflow-hidden leading-relaxed border border-slate-200/80">{{ $sampleWaMessage }}</div>
            <p class="text-[11px] text-slate-500 mt-2.5">
                Preview kartu foto di atas pesan WhatsApp otomatis muncul saat domain sudah live HTTPS (<code>{{ config('wedding.domains.invitation') }}</code>).
                @can('update', $invitation)
                    Ingin ubah kata-kata? Atur di <a href="{{ route('admin.invitations.edit', $invitation) }}#sec-rsvp" class="text-sage-700 font-semibold underline">Config Undangan → Template WhatsApp</a>.
                @endcan
            </p>
        </div>
    </details>

    {{-- Guests List --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.invitations.guests.index', $invitation) }}" class="flex gap-2 w-full sm:w-80">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama tamu atau grup..."
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sage-600 focus:outline-none">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-medium cursor-pointer flex-shrink-0">Cari</button>
            </form>
            <span class="text-xs text-slate-500">Total: <strong>{{ $guests->total() }}</strong> tamu</span>
        </div>

        {{-- Mobile Card View (1-tap WhatsApp & Copy on Phone!) --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($guests as $guest)
                @php
                    $guestLink = $urls->publicUrl($invitation, $guest->name, useRootIfPrimary: true, includeCacheBuster: true);
                    $waMessage = $urls->whatsappMessage($invitation, $guest->name, useRootIfPrimary: true);
                    $waLink = $urls->whatsappShareUrl($invitation, $guest->name, $guest->phone, useRootIfPrimary: true);
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-slate-900">{{ $guest->name }}</p>
                            <div class="flex items-center gap-1.5 flex-wrap mt-1 text-xs text-slate-500">
                                @if ($guest->group_label)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $guest->group_label }}</span>
                                @endif
                                @if ($guest->phone)
                                    <span>{{ $guest->phone }}</span>
                                @endif
                            </div>
                        </div>
                        @can('manageGuests', $invitation)
                            <form method="POST" action="{{ route('admin.invitations.guests.toggle', [$invitation, $guest]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-2.5 py-1 rounded-full text-[11px] font-medium cursor-pointer {{ $guest->is_sent ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $guest->is_sent ? '✓ Terkirim' : 'Belum' }}
                                </button>
                            </form>
                        @endcan
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer"
                           class="col-span-2 text-center py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                            Kirim ke WhatsApp ↗
                        </a>
                        <button type="button"
                                onclick="adminCopy({{ \Illuminate\Support\Js::from($waMessage) }}, 'Teks undangan WhatsApp disalin!')"
                                class="py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 cursor-pointer">
                            Salin Teks WA
                        </button>
                        <div class="flex gap-1.5">
                            <button type="button"
                                    onclick="adminCopy({{ \Illuminate\Support\Js::from($guestLink) }}, 'Link undangan disalin!')"
                                    class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 cursor-pointer">
                                Salin Link
                            </button>
                            @can('manageGuests', $invitation)
                                <form method="POST" action="{{ route('admin.invitations.guests.destroy', [$invitation, $guest]) }}"
                                      data-confirm-title="Hapus Tamu?"
                                      data-confirm-message="Tamu &quot;{{ $guest->name }}&quot; akan dihapus dari daftar undangan ini.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-2 rounded-xl border border-rose-200 text-xs text-rose-600 cursor-pointer">✕</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">Belum ada tamu terdaftar.</div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3 text-left">Nama Tamu</th>
                        <th class="px-5 py-3 text-left">Grup / WA</th>
                        <th class="px-5 py-3 text-center">Status Kirim</th>
                        <th class="px-5 py-3 text-right">Bagikan Link</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($guests as $guest)
                        @php
                            $guestLink = $urls->publicUrl($invitation, $guest->name, useRootIfPrimary: true, includeCacheBuster: true);
                            $waMessage = $urls->whatsappMessage($invitation, $guest->name, useRootIfPrimary: true);
                            $waLink = $urls->whatsappShareUrl($invitation, $guest->name, $guest->phone, useRootIfPrimary: true);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-medium text-slate-900">{{ $guest->name }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">
                                @if ($guest->group_label)
                                    <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 mr-1">{{ $guest->group_label }}</span>
                                @endif
                                {{ $guest->phone ?: '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @can('manageGuests', $invitation)
                                    <form method="POST" action="{{ route('admin.invitations.guests.toggle', [$invitation, $guest]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer {{ $guest->is_sent ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $guest->is_sent ? '✓ Sudah Dikirim' : 'Belum Dikirim' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $guest->is_sent ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $guest->is_sent ? '✓ Sudah Dikirim' : 'Belum Dikirim' }}
                                    </span>
                                @endcan
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            onclick="adminCopy({{ \Illuminate\Support\Js::from($waMessage) }}, 'Teks WA untuk {{ e($guest->name) }} disalin!')"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                        Salin Teks WA
                                    </button>
                                    <button type="button"
                                            onclick="adminCopy({{ \Illuminate\Support\Js::from($guestLink) }}, 'Link undangan disalin!')"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                        Salin Link
                                    </button>
                                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer"
                                       class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-medium">
                                        WhatsApp ↗
                                    </a>
                                    @can('manageGuests', $invitation)
                                        <form method="POST" action="{{ route('admin.invitations.guests.destroy', [$invitation, $guest]) }}"
                                      data-confirm-title="Hapus Tamu?"
                                      data-confirm-message="Tamu &quot;{{ $guest->name }}&quot; akan dihapus dari daftar undangan ini.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1.5 rounded-lg text-xs text-rose-600 hover:bg-rose-50 cursor-pointer">✕</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada tamu terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($guests->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $guests->links() }}</div>
        @endif
    </div>
@endsection
