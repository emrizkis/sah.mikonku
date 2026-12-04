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
            <div class="flex items-center justify-between gap-2 mb-3">
                <h2 class="font-semibold text-sm text-slate-900">Tambah Satu Tamu</h2>
                <button type="button" onclick="pickSingleContact()"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sage-50 border border-sage-200 text-sage-800 hover:bg-sage-600 hover:text-white text-xs font-semibold transition cursor-pointer">
                    📱 Ambil dari Kontak
                </button>
            </div>
            <input type="file" id="single-vcf-input" accept=".vcf,text/vcard,text/x-vcard" class="hidden" onchange="handleSingleVcfFile(event)">
            <form method="POST" action="{{ route('admin.invitations.guests.store', $invitation) }}" class="space-y-3">
                @csrf
                <input type="text" id="guest-single-name" name="name" required placeholder="Nama Tamu (mis. Bapak Budi & Keluarga)"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                <input type="tel" id="guest-single-phone" name="phone" placeholder="No. WA opsional (08xxx / 628xxx)"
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
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-1">
                <h2 class="font-semibold text-sm text-slate-900">Impor Banyak Tamu Sekaligus</h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <button type="button" onclick="pickMultipleContacts()"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sage-50 border border-sage-200 text-sage-800 hover:bg-sage-600 hover:text-white text-xs font-semibold transition cursor-pointer">
                        📱 Ambil Banyak dari Kontak
                    </button>
                    <label for="bulk-vcf-input"
                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 hover:bg-slate-200 text-xs font-medium transition cursor-pointer">
                        📂 Impor .vcf
                    </label>
                    <input type="file" id="bulk-vcf-input" accept=".vcf,text/vcard,text/x-vcard" multiple class="hidden" onchange="handleBulkVcfFiles(event)">
                </div>
            </div>
            <p class="text-xs text-slate-500 mb-3">Satu tamu per baris. Format opsional: <code>Nama Tamu | 08123456789</code> atau <code>Nama Tamu | 08123456789 | Grup</code>.</p>
            <form method="POST" action="{{ route('admin.invitations.guests.bulk', $invitation) }}" class="space-y-3">
                @csrf
                <textarea id="guest-bulk-names" name="raw_names" rows="4" required
                          oninput="updateBulkPreview()"
                          placeholder="Andi Wijaya | 081211112222&#10;Dewi Lestari&#10;Alumni Fisika IPB 53"
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none"></textarea>

                {{-- Optional Bulk Fields: Prefix, Suffix, and Group --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label for="bulk-prefix" class="block text-[11px] font-medium text-slate-600 mb-1">Sapaan / Prefix (Opsional)</label>
                        <input type="text" id="bulk-prefix" name="name_prefix" oninput="updateBulkPreview()"
                               placeholder="mis. Bapak / Ibu / Kak"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            @foreach (['Bapak', 'Ibu', 'Bapak/Ibu', 'Mas', 'Mbak'] as $chip)
                                <button type="button" onclick="setBulkField('bulk-prefix', {{ \Illuminate\Support\Js::from($chip) }})"
                                        class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-sage-100 text-[10px] font-medium text-slate-600 hover:text-sage-800 cursor-pointer">
                                    {{ $chip }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="bulk-suffix" class="block text-[11px] font-medium text-slate-600 mb-1">Akhiran / Suffix (Opsional)</label>
                        <input type="text" id="bulk-suffix" name="name_suffix" oninput="updateBulkPreview()"
                               placeholder="mis. & Keluarga / & Partner"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            @foreach (['& Keluarga', '& Partner', '& Istri', '& Suami'] as $chip)
                                <button type="button" onclick="setBulkField('bulk-suffix', {{ \Illuminate\Support\Js::from($chip) }})"
                                        class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-sage-100 text-[10px] font-medium text-slate-600 hover:text-sage-800 cursor-pointer">
                                    {{ $chip }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="bulk-group" class="block text-[11px] font-medium text-slate-600 mb-1">Grup Opsional (Massal)</label>
                        <input type="text" id="bulk-group" name="group_label" oninput="updateBulkPreview()"
                               placeholder="mis. Keluarga / Kantor / Kampus"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            @foreach (['Keluarga', 'Kantor', 'Kampus', 'Tetangga'] as $chip)
                                <button type="button" onclick="setBulkField('bulk-group', {{ \Illuminate\Support\Js::from($chip) }})"
                                        class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-sage-100 text-[10px] font-medium text-slate-600 hover:text-sage-800 cursor-pointer">
                                    {{ $chip }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-1">
                    <p id="bulk-preview-text" class="text-xs text-slate-500 hidden">
                        Contoh hasil: <strong id="bulk-preview-name" class="text-slate-800"></strong>
                        <span id="bulk-preview-group" class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 hidden"></span>
                    </p>
                    <button type="submit" class="sm:ml-auto px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium cursor-pointer">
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
        <div class="p-4 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.invitations.guests.index', $invitation) }}" class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama tamu atau grup..."
                       class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sage-600 focus:outline-none">
                <select name="created_by" onchange="this.form.submit()"
                        class="w-full sm:w-52 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-sage-600 focus:outline-none">
                    <option value="">Semua Penginput</option>
                    @foreach ($creators as $creator)
                        <option value="{{ $creator->ulid }}" @selected($creatorFilter === $creator->ulid)>
                            Input: {{ $creator->name }}
                        </option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 sm:flex-none px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-medium cursor-pointer">Cari</button>
                    @if ($search !== '' || $creatorFilter !== '')
                        <a href="{{ route('admin.invitations.guests.index', $invitation) }}"
                           class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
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
                                @if ($guest->creator)
                                    <span class="px-2 py-0.5 rounded bg-sage-50 text-sage-800">Input: {{ $guest->creator->name }}</span>
                                @endif
                            </div>
                        </div>
                        @php
                            $toggleUrl = route('admin.invitations.guests.toggle', [$invitation, $guest]);
                        @endphp
                        @can('manageGuests', $invitation)
                            <form method="POST" action="{{ $toggleUrl }}" onsubmit="toggleGuestSentAsync(event, this)">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        data-sent-btn="{{ $guest->ulid }}"
                                        data-is-sent="{{ $guest->is_sent ? '1' : '0' }}"
                                        data-label-sent="✓ Terkirim"
                                        data-label-unsent="Belum"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-medium cursor-pointer transition {{ $guest->is_sent ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $guest->is_sent ? '✓ Terkirim' : 'Belum' }}
                                </button>
                            </form>
                        @endcan
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer"
                           @can('manageGuests', $invitation)
                               onclick="return handleGuestShareAction(event, { mode: 'wa', guestUlid: {{ \Illuminate\Support\Js::from($guest->ulid) }}, guestName: {{ \Illuminate\Support\Js::from($guest->name) }}, toggleUrl: {{ \Illuminate\Support\Js::from($toggleUrl) }}, waUrl: {{ \Illuminate\Support\Js::from($waLink) }} })"
                           @endcan
                           class="col-span-2 text-center py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                            Kirim ke WhatsApp ↗
                        </a>
                        <button type="button"
                                onclick="handleGuestShareAction(event, { mode: 'copy_wa', guestUlid: {{ \Illuminate\Support\Js::from($guest->ulid) }}, guestName: {{ \Illuminate\Support\Js::from($guest->name) }}, toggleUrl: {{ \Illuminate\Support\Js::from($toggleUrl) }}, copyText: {{ \Illuminate\Support\Js::from($waMessage) }}, copyLabel: 'Teks undangan WhatsApp disalin!', canMark: {{ auth()->user()->can('manageGuests', $invitation) ? 'true' : 'false' }} })"
                                class="py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 cursor-pointer">
                            Salin Teks WA
                        </button>
                        <div class="flex gap-1.5">
                            <button type="button"
                                    onclick="handleGuestShareAction(event, { mode: 'copy_link', guestUlid: {{ \Illuminate\Support\Js::from($guest->ulid) }}, guestName: {{ \Illuminate\Support\Js::from($guest->name) }}, toggleUrl: {{ \Illuminate\Support\Js::from($toggleUrl) }}, copyText: {{ \Illuminate\Support\Js::from($guestLink) }}, copyLabel: 'Link undangan disalin!', canMark: {{ auth()->user()->can('manageGuests', $invitation) ? 'true' : 'false' }} })"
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
                        <th class="px-5 py-3 text-left">Diinput Oleh</th>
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
                            <td class="px-5 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                @if ($guest->creator)
                                    <span class="inline-block px-2 py-0.5 rounded bg-sage-50 text-sage-800 font-medium">{{ $guest->creator->name }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            @php $toggleUrl = route('admin.invitations.guests.toggle', [$invitation, $guest]); @endphp
                            <td class="px-5 py-3.5 text-center">
                                @can('manageGuests', $invitation)
                                    <form method="POST" action="{{ $toggleUrl }}" onsubmit="toggleGuestSentAsync(event, this)">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                data-sent-btn="{{ $guest->ulid }}"
                                                data-is-sent="{{ $guest->is_sent ? '1' : '0' }}"
                                                data-label-sent="✓ Sudah Dikirim"
                                                data-label-unsent="Belum Dikirim"
                                                class="px-2.5 py-0.5 rounded-full text-xs font-medium cursor-pointer transition {{ $guest->is_sent ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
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
                                            onclick="handleGuestShareAction(event, { mode: 'copy_wa', guestUlid: {{ \Illuminate\Support\Js::from($guest->ulid) }}, guestName: {{ \Illuminate\Support\Js::from($guest->name) }}, toggleUrl: {{ \Illuminate\Support\Js::from($toggleUrl) }}, copyText: {{ \Illuminate\Support\Js::from($waMessage) }}, copyLabel: 'Teks WA disalin!', canMark: {{ auth()->user()->can('manageGuests', $invitation) ? 'true' : 'false' }} })"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                        Salin Teks WA
                                    </button>
                                    <button type="button"
                                            onclick="handleGuestShareAction(event, { mode: 'copy_link', guestUlid: {{ \Illuminate\Support\Js::from($guest->ulid) }}, guestName: {{ \Illuminate\Support\Js::from($guest->name) }}, toggleUrl: {{ \Illuminate\Support\Js::from($toggleUrl) }}, copyText: {{ \Illuminate\Support\Js::from($guestLink) }}, copyLabel: 'Link undangan disalin!', canMark: {{ auth()->user()->can('manageGuests', $invitation) ? 'true' : 'false' }} })"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer">
                                        Salin Link
                                    </button>
                                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer"
                                       @can('manageGuests', $invitation)
                                           onclick="return handleGuestShareAction(event, { mode: 'wa', guestUlid: {{ \Illuminate\Support\Js::from($guest->ulid) }}, guestName: {{ \Illuminate\Support\Js::from($guest->name) }}, toggleUrl: {{ \Illuminate\Support\Js::from($toggleUrl) }}, waUrl: {{ \Illuminate\Support\Js::from($waLink) }} })"
                                       @endcan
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
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada tamu terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($guests->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $guests->links() }}</div>
        @endif
    </div>

    {{-- Share & Optional Mark-as-Sent Confirmation Modal --}}
    <div id="share-sent-modal"
         class="fixed inset-0 z-50 hidden items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="share-sent-title">
        <div id="share-sent-backdrop"
             onclick="closeShareSentModal()"
             class="fixed inset-0 bg-slate-950/55 backdrop-blur-[2px] opacity-0 transition-opacity duration-200"></div>

        <div id="share-sent-panel"
             class="relative z-10 w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl border border-slate-200/80 transform scale-95 opacity-0 transition-all duration-200">
            <div class="flex flex-col items-center text-center">
                <div class="h-12 w-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mb-3.5 text-xl">
                    ✉️
                </div>
                <h3 id="share-sent-title" class="text-base font-semibold text-slate-900">Bagikan Undangan</h3>
                <p id="share-sent-guest" class="text-sm font-medium text-sage-700 mt-1"></p>
            </div>

            <label class="mt-4 flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 text-left cursor-pointer select-none">
                <input type="checkbox" id="share-sent-checkbox"
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600">
                <span class="text-xs sm:text-sm text-slate-700 leading-snug">
                    <strong class="block text-slate-900">Tandai sebagai "Sudah Dikirim"</strong>
                    Centang jika ingin menandai tamu ini sudah dikirim (otomatis tanpa reload).
                </span>
            </label>

            <div class="mt-5 grid grid-cols-2 gap-2.5">
                <button type="button"
                        onclick="closeShareSentModal()"
                        class="w-full py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        id="share-sent-proceed"
                        onclick="proceedShareSentModal()"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-sm font-semibold text-white shadow-sm transition cursor-pointer">
                    Lanjutkan
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let pendingShareAction = null;

    function applySentButtonState(guestUlid, isSent) {
        document.querySelectorAll(`button[data-sent-btn="${guestUlid}"]`).forEach(el => {
            el.dataset.isSent = isSent ? '1' : '0';
            el.textContent = isSent ? el.dataset.labelSent : el.dataset.labelUnsent;
            el.classList.toggle('bg-emerald-100', isSent);
            el.classList.toggle('text-emerald-800', isSent);
            el.classList.toggle('bg-slate-100', !isSent);
            el.classList.toggle('text-slate-600', !isSent);
        });
    }

    async function sendGuestSentRequest(guestUlid, url, explicitIsSent = null, showToast = true) {
        const allButtons = document.querySelectorAll(`button[data-sent-btn="${guestUlid}"]`);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        allButtons.forEach(el => {
            el.disabled = true;
            el.classList.add('opacity-60');
        });

        try {
            const headers = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            };
            const options = { method: 'PATCH', headers, keepalive: true };

            if (explicitIsSent !== null) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify({ is_sent: explicitIsSent });
            }

            const response = await fetch(url, options);
            const payload = await response.json();
            if (!response.ok) {
                if (showToast) showGuestToast(payload.message || 'Gagal memperbarui status kirim.');
                return;
            }

            const isSent = Boolean(payload?.data?.is_sent);
            applySentButtonState(guestUlid, isSent);

            if (showToast) {
                showGuestToast(payload.message || 'Status kirim diperbarui.');
            }
        } catch (error) {
            if (showToast) showGuestToast('Koneksi bermasalah, silakan coba lagi.');
        } finally {
            allButtons.forEach(el => {
                el.disabled = false;
                el.classList.remove('opacity-60');
            });
        }
    }

    async function toggleGuestSentAsync(event, form) {
        event.preventDefault();
        const btn = form.querySelector('button[data-sent-btn]');
        if (!btn || btn.disabled) return;
        await sendGuestSentRequest(btn.dataset.sentBtn, form.action, null, true);
    }

    function executeShareAction(action) {
        if (action.mode === 'wa') {
            window.open(action.waUrl, '_blank', 'noopener,noreferrer');
        } else {
            adminCopy(action.copyText, action.copyLabel);
        }
    }

    function handleGuestShareAction(event, action) {
        const canMark = action.canMark !== false;
        const btn = document.querySelector(`button[data-sent-btn="${action.guestUlid}"]`);
        const alreadySent = !btn || btn.dataset.isSent === '1';

        if (!canMark || alreadySent) {
            if (action.mode === 'wa') {
                return true; // let browser follow <a> natively
            }
            executeShareAction(action);
            return false;
        }

        event.preventDefault();
        openShareSentModal(action);
        return false;
    }

    function openShareSentModal(action) {
        pendingShareAction = action;
        const modal = document.getElementById('share-sent-modal');
        const backdrop = document.getElementById('share-sent-backdrop');
        const panel = document.getElementById('share-sent-panel');
        const titleEl = document.getElementById('share-sent-title');
        const guestEl = document.getElementById('share-sent-guest');
        const proceedBtn = document.getElementById('share-sent-proceed');
        const checkbox = document.getElementById('share-sent-checkbox');

        const titleMap = {
            wa: 'Kirim Undangan via WhatsApp',
            copy_wa: 'Salin Teks Undangan WA',
            copy_link: 'Salin Link Undangan',
        };
        const btnMap = {
            wa: 'Buka WhatsApp ↗',
            copy_wa: 'Salin Teks',
            copy_link: 'Salin Link',
        };

        titleEl.textContent = titleMap[action.mode] || 'Bagikan Undangan';
        guestEl.textContent = action.guestName;
        proceedBtn.textContent = btnMap[action.mode] || 'Lanjutkan';
        checkbox.checked = false;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            panel.classList.remove('opacity-0', 'scale-95');
            panel.classList.add('opacity-100', 'scale-100');
        });
    }

    function closeShareSentModal() {
        const modal = document.getElementById('share-sent-modal');
        const backdrop = document.getElementById('share-sent-backdrop');
        const panel = document.getElementById('share-sent-panel');

        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            pendingShareAction = null;
        }, 180);
    }

    function proceedShareSentModal() {
        if (!pendingShareAction) return;
        const action = pendingShareAction;
        const shouldMarkSent = Boolean(document.getElementById('share-sent-checkbox')?.checked);

        closeShareSentModal();
        executeShareAction(action);

        if (shouldMarkSent) {
            sendGuestSentRequest(action.guestUlid, action.toggleUrl, true, action.mode === 'wa');
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && pendingShareAction) {
            closeShareSentModal();
        }
    });

    function showGuestToast(message) {
        const toast = document.getElementById('admin-toast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.remove('hidden');
        clearTimeout(window.__adminToast);
        window.__adminToast = setTimeout(() => toast.classList.add('hidden'), 3500);
    }

    function normalizeIndoPhone(raw) {
        if (!raw) return '';
        const digits = String(raw).replace(/[^0-9]/g, '');
        if (!digits) return '';
        return digits.startsWith('0') ? '62' + digits.slice(1) : digits;
    }

    function hasContactPickerSupport() {
        return ('contacts' in navigator) && ('ContactsManager' in window);
    }

    async function pickSingleContact() {
        if (!hasContactPickerSupport()) {
            showGuestToast('Browser ini belum mendukung Contact Picker langsung (hanya Android Chrome/Edge). Pilih file kontak .vcf sebagai gantinya.');
            document.getElementById('single-vcf-input')?.click();
            return;
        }

        try {
            const contacts = await navigator.contacts.select(['name', 'tel'], { multiple: false });
            if (!contacts || contacts.length === 0) return;

            const contact = contacts[0];
            const name = (contact.name && contact.name[0]) ? contact.name[0].trim() : '';
            const phone = (contact.tel && contact.tel[0]) ? normalizeIndoPhone(contact.tel[0]) : '';

            if (name) document.getElementById('guest-single-name').value = name;
            if (phone) document.getElementById('guest-single-phone').value = phone;
            showGuestToast('Kontak berhasil dimasukkan ke form!');
        } catch (error) {
            if (error?.name !== 'AbortError') {
                showGuestToast('Gagal membaca kontak HP.');
            }
        }
    }

    async function pickMultipleContacts() {
        if (!hasContactPickerSupport()) {
            showGuestToast('Browser ini belum mendukung Contact Picker langsung (hanya Android Chrome/Edge). Pilih file kontak .vcf sebagai gantinya.');
            document.getElementById('bulk-vcf-input')?.click();
            return;
        }

        try {
            const contacts = await navigator.contacts.select(['name', 'tel'], { multiple: true });
            if (!contacts || contacts.length === 0) return;

            const entries = contacts
                .map(c => ({
                    name: (c.name && c.name[0]) ? c.name[0].trim() : '',
                    phone: (c.tel && c.tel[0]) ? normalizeIndoPhone(c.tel[0]) : '',
                }))
                .filter(c => c.name !== '');

            appendContactsToBulkTextarea(entries);
        } catch (error) {
            if (error?.name !== 'AbortError') {
                showGuestToast('Gagal membaca kontak HP.');
            }
        }
    }

    function appendContactsToBulkTextarea(entries) {
        if (!entries.length) {
            showGuestToast('Tidak ada nama kontak valid yang ditemukan.');
            return;
        }
        const textarea = document.getElementById('guest-bulk-names');
        const lines = entries.map(c => c.phone ? `${c.name} | ${c.phone}` : c.name);
        const existing = textarea.value.trim();
        textarea.value = existing ? existing + '\n' + lines.join('\n') : lines.join('\n');
        textarea.focus();
        updateBulkPreview();
        showGuestToast(`${entries.length} kontak ditambahkan! Cek nama lalu klik "Impor Daftar Tamu".`);
    }

    function setBulkField(inputId, value) {
        const el = document.getElementById(inputId);
        if (!el) return;
        el.value = el.value.trim() === value ? '' : value;
        updateBulkPreview();
    }

    function updateBulkPreview() {
        const raw = (document.getElementById('guest-bulk-names')?.value || '').trim();
        const prefix = (document.getElementById('bulk-prefix')?.value || '').trim();
        const suffix = (document.getElementById('bulk-suffix')?.value || '').trim();
        const group = (document.getElementById('bulk-group')?.value || '').trim();

        const wrap = document.getElementById('bulk-preview-text');
        const nameEl = document.getElementById('bulk-preview-name');
        const groupEl = document.getElementById('bulk-preview-group');
        if (!wrap || !nameEl || !groupEl) return;

        const firstLine = raw.split(/\r?\n/).map(l => l.trim()).find(Boolean);
        if (!firstLine && !prefix && !suffix && !group) {
            wrap.classList.add('hidden');
            return;
        }

        const parts = (firstLine || 'Andi Wijaya').split('|').map(p => p.trim());
        let sample = parts[0] || 'Andi Wijaya';
        if (prefix && !sample.toLowerCase().startsWith(prefix.toLowerCase() + ' ')) {
            sample = `${prefix} ${sample}`;
        }
        if (suffix && !sample.toLowerCase().endsWith(' ' + suffix.toLowerCase())) {
            sample = `${sample} ${suffix}`;
        }

        const resolvedGroup = (parts[2] && parts[2] !== '') ? parts[2] : group;
        nameEl.textContent = `"${sample}"`;
        if (resolvedGroup) {
            groupEl.textContent = `Grup: ${resolvedGroup}`;
            groupEl.classList.remove('hidden');
        } else {
            groupEl.classList.add('hidden');
        }
        wrap.classList.remove('hidden');
    }

    function decodeQuotedPrintable(input) {
        const unfolded = input.replace(/=\r?\n/g, '');
        const bytes = [];
        for (let i = 0; i < unfolded.length; i++) {
            if (unfolded[i] === '=' && /^[0-9A-Fa-f]{2}$/.test(unfolded.slice(i + 1, i + 3))) {
                bytes.push(parseInt(unfolded.slice(i + 1, i + 3), 16));
                i += 2;
            } else {
                bytes.push(unfolded.charCodeAt(i));
            }
        }
        try {
            return new TextDecoder('utf-8').decode(new Uint8Array(bytes));
        } catch (e) {
            return unfolded;
        }
    }

    function parseVcfText(text) {
        // Unfold RFC 6350 folded lines
        const normalized = text.replace(/\r\n/g, '\n').replace(/\n[ \t]/g, '');
        const cards = normalized.split(/BEGIN:VCARD/i).slice(1);
        const results = [];

        cards.forEach(card => {
            let name = '';
            let phone = '';
            const lines = card.split('\n');

            for (const line of lines) {
                const colonIdx = line.indexOf(':');
                if (colonIdx === -1) continue;

                const key = line.slice(0, colonIdx).toUpperCase();
                let val = line.slice(colonIdx + 1).trim();

                if (key.startsWith('FN') && !name) {
                    if (key.includes('QUOTED-PRINTABLE')) {
                        val = decodeQuotedPrintable(val);
                    }
                    name = val.replace(/\\,/g, ',').replace(/\\;/g, ';').trim();
                } else if (key.startsWith('TEL') && !phone) {
                    phone = normalizeIndoPhone(val);
                }
            }

            if (name) {
                results.push({ name, phone });
            }
        });

        return results;
    }

    async function handleSingleVcfFile(event) {
        const file = event.target.files?.[0];
        event.target.value = '';
        if (!file) return;

        const contacts = parseVcfText(await file.text());
        if (!contacts.length) {
            showGuestToast('Tidak ada kontak valid di dalam file .vcf.');
            return;
        }
        document.getElementById('guest-single-name').value = contacts[0].name;
        if (contacts[0].phone) {
            document.getElementById('guest-single-phone').value = contacts[0].phone;
        }
        showGuestToast(`Kontak "${contacts[0].name}" berhasil dimuat!`);
    }

    async function handleBulkVcfFiles(event) {
        const files = Array.from(event.target.files || []);
        event.target.value = '';
        if (!files.length) return;

        const allContacts = [];
        for (const file of files) {
            allContacts.push(...parseVcfText(await file.text()));
        }
        appendContactsToBulkTextarea(allContacts);
    }
</script>
@endpush
