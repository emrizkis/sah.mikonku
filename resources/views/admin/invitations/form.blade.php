@extends('layouts.admin')

@section('title', $isEdit ? 'Konfigurasi Undangan' : 'Buat Undangan Baru')
@section('heading', $isEdit ? 'Konfigurasi: ' . $invitation->title : 'Buat Undangan Pernikahan Baru')
@section('subheading', $isEdit ? 'Edit teks, warna tema, upload gambar/audio MP3, jadwal acara, turut mengundang, dan rekening hadiah.' : 'Isi detail undangan baru untuk dipublikasikan ke ' . config('wedding.domains.invitation'))

@section('header-actions')
    @if ($isEdit)
        <a href="{{ $urls->publicUrl($invitation) }}" target="_blank" rel="noopener noreferrer"
           class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50">
            Preview ↗
        </a>
        <a href="{{ route('admin.invitations.guests.index', $invitation) }}"
           class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50">
            Tamu
        </a>
        <a href="{{ route('admin.invitations.rsvps.index', $invitation) }}"
           class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50">
            RSVP
        </a>
    @endif
@endsection

@php
    $eventsList = old('events', $invitation->events->map(fn ($e) => [
        'title' => $e->title,
        'event_date_label' => $e->event_date_label,
        'time_label' => $e->time_label,
        'location_label' => $e->location_label,
    ])->toArray());
    if (empty($eventsList)) {
        $eventsList = [
            ['title' => 'AKAD NIKAH', 'event_date_label' => '', 'time_label' => '', 'location_label' => ''],
            ['title' => 'RESEPSI', 'event_date_label' => '', 'time_label' => '', 'location_label' => ''],
        ];
    }

    $coHostsList = old('co_hosts', $invitation->coHosts->map(fn ($h) => [
        'name' => $h->name,
        'role_title' => $h->role_title,
    ])->toArray());

    $bankList = old('bank_accounts', $invitation->bankAccounts->map(fn ($b) => [
        'bank_name' => $b->bank_name,
        'account_number' => $b->account_number,
        'account_holder' => $b->account_holder,
        'logo_path' => $b->logo_path,
    ])->toArray());
@endphp

@section('content')
    {{-- Horizontal Quick-Jump Pills (great for phone navigation across long config) --}}
    <div class="mb-5 -mx-4 px-4 sm:mx-0 sm:px-0 overflow-x-auto">
        <div class="flex items-center gap-2 min-w-max pb-1">
            @foreach ([
                ['#sec-identitas', '1. Identitas'],
                ['#sec-media', '2. Tema & Upload'],
                ['#sec-cover', '3. Cover & Ayat'],
                ['#sec-mempelai', '4. Mempelai'],
                ['#sec-acara', '5. Acara & Maps'],
                ['#sec-cohost', '6. Turut Mengundang'],
                ['#sec-gift', '7. Hadiah'],
                ['#sec-rsvp', '8. RSVP & Penutup'],
            ] as [$href, $label])
                <a href="{{ $href }}" class="px-3 py-1.5 rounded-full bg-white border border-slate-200 text-xs font-medium text-slate-700 hover:border-sage-600 hover:text-sage-700 whitespace-nowrap shadow-2xs">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <form method="POST"
          action="{{ $isEdit ? route('admin.invitations.update', $invitation) : route('admin.invitations.store') }}"
          enctype="multipart/form-data"
          class="space-y-5 sm:space-y-6">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- Section 1: Identitas & Domain --}}
        <section id="sec-identitas" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900 pb-3 border-b border-slate-100 mb-5">1. Identitas &amp; Publikasi Domain</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Undangan *</label>
                    <input type="text" name="title" value="{{ old('title', $invitation->title) }}" required
                           placeholder="Undangan Pernikahan Rizki & Aurelia"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Slug URL *</label>
                    <div class="flex rounded-xl border border-slate-300 overflow-hidden focus-within:border-sage-600">
                        <span class="bg-slate-50 px-3 py-2.5 text-xs text-slate-500 border-r border-slate-200 flex items-center">
                            {{ config('wedding.domains.invitation') }}/
                        </span>
                        <input type="text" name="slug" value="{{ old('slug', $invitation->slug) }}" required
                               placeholder="rizki-aurelia"
                               class="w-full px-3 py-2.5 text-sm focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Publikasi *</label>
                    <select name="status" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $invitation->status?->value) === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if (auth()->user()?->hasPermission(\App\Enums\Permission::SetPrimaryInvitation))
                    <div class="flex items-center pt-6">
                        <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $invitation->is_primary))
                                   class="rounded border-slate-300 text-sage-600 focus:ring-sage-600">
                            <span>Jadikan undangan utama di root domain (<strong>{{ config('wedding.domains.invitation') }}/</strong>)</span>
                        </label>
                    </div>
                @endif
            </div>
        </section>

        {{-- Section 2: Tema & Upload Media --}}
        <section id="sec-media" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900 pb-3 border-b border-slate-100 mb-5">2. Tema Warna, Upload Media &amp; Preview WhatsApp (OG)</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Warna Utama (Sage / Primary)</label>
                    <input type="color" name="primary_color" value="{{ old('primary_color', $invitation->primary_color ?? '#5d6d53') }}"
                           class="h-11 w-full rounded-xl border border-slate-300 p-1 cursor-pointer">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Warna Aksen (Gold / Accent)</label>
                    <input type="color" name="accent_color" value="{{ old('accent_color', $invitation->accent_color ?? '#d4af37') }}"
                           class="h-11 w-full rounded-xl border border-slate-300 p-1 cursor-pointer">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Warna Latar Halaman</label>
                    <input type="color" name="background_color" value="{{ old('background_color', $invitation->background_color ?? '#e9ece6') }}"
                           class="h-11 w-full rounded-xl border border-slate-300 p-1 cursor-pointer">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Background Image Upload --}}
                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/60">
                    <label class="block text-sm font-semibold text-slate-800 mb-2">Gambar Latar (Background Animated)</label>
                    @if ($bgUrl = $media->url($invitation->background_image_path))
                        <img src="{{ $bgUrl }}" alt="Background preview" class="h-32 w-full object-cover rounded-lg mb-3 border border-slate-200">
                        <label class="inline-flex items-center gap-2 text-xs text-rose-600 mb-3 cursor-pointer">
                            <input type="checkbox" name="remove_background_image" value="1" class="rounded border-rose-300">
                            Hapus gambar latar saat disimpan
                        </label>
                    @endif
                    <input type="file" name="background_image" accept="image/jpeg,image/png,image/webp"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-sage-600 file:text-white hover:file:bg-sage-700">
                    <p class="text-xs text-slate-400 mt-1.5">Atau gunakan URL gambar eksternal (opsional):</p>
                    <input type="url" name="background_image_path_url" value="{{ old('background_image_path_url') }}"
                           placeholder="https://..."
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sage-600 focus:outline-none">
                </div>

                {{-- Music Audio Upload --}}
                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/60">
                    <label class="block text-sm font-semibold text-slate-800 mb-2">Musik Latar (MP3 / Audio, maks 15 MB)</label>
                    @if ($audioUrl = $media->url($invitation->music_path))
                        <audio controls class="w-full mb-3 h-10">
                            <source src="{{ $audioUrl }}" type="audio/mpeg">
                        </audio>
                        <label class="inline-flex items-center gap-2 text-xs text-rose-600 mb-3 cursor-pointer">
                            <input type="checkbox" name="remove_music_file" value="1" class="rounded border-rose-300">
                            Hapus musik latar saat disimpan
                        </label>
                    @endif
                    <input type="file" name="music_file" accept="audio/mpeg,audio/mp3,audio/ogg,audio/wav,audio/mp4"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-sage-600 file:text-white hover:file:bg-sage-700">
                    <label class="mt-3 inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="music_autoplay" value="1" @checked(old('music_autoplay', $invitation->music_autoplay))
                               class="rounded border-slate-300 text-sage-600">
                        Putar musik otomatis saat tombol "Buka Undangan" diklik
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-6 pt-5 border-t border-slate-100">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">OG Title (Preview WhatsApp)</label>
                    <input type="text" name="og_title" value="{{ old('og_title', $invitation->og_title) }}"
                           placeholder="The Wedding of Rizki & Aurelia"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">OG Description (Preview WhatsApp)</label>
                    <input type="text" name="og_description" value="{{ old('og_description', $invitation->og_description) }}"
                           placeholder="Sabtu, 12 Desember 2026. Klik untuk membuka undangan."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Upload Gambar Preview WhatsApp</label>
                    <input type="file" name="og_image" accept="image/jpeg,image/png,image/webp"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-800 file:text-white">
                    @if ($invitation->og_image_path)
                        <p class="text-[11px] text-slate-400 mt-1 truncate">Aktif: {{ $invitation->og_image_path }}</p>
                    @endif
                </div>
            </div>
        </section>

        {{-- Section 3: Cover & Ayat / Quote --}}
        <section id="sec-cover" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900 pb-3 border-b border-slate-100 mb-5">3. Cover &amp; Kutipan Ayat / Quote</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Subjudul Cover *</label>
                    <input type="text" name="cover_subtitle" value="{{ old('cover_subtitle', $invitation->cover_subtitle) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Teks Tombol Cover *</label>
                    <input type="text" name="cover_button_text" value="{{ old('cover_button_text', $invitation->cover_button_text) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Teks Arab Ayat (Opsional)</label>
                    <textarea name="quote_arabic" rows="2" dir="rtl"
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-sage-600 focus:outline-none">{{ old('quote_arabic', $invitation->quote_arabic) }}</textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Terjemahan / Kutipan</label>
                        <textarea name="quote_translation" rows="3"
                                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">{{ old('quote_translation', $invitation->quote_translation) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Sumber Ayat / Quote</label>
                        <input type="text" name="quote_source" value="{{ old('quote_source', $invitation->quote_source) }}"
                               placeholder="Q.S. Ar - Rum 21"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 4: Profil Mempelai --}}
        <section id="sec-mempelai" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900 pb-3 border-b border-slate-100 mb-5">4. Salam Pembuka &amp; Profil Mempelai</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Bismillah (Arab)</label>
                    <input type="text" name="bismillah_arabic" dir="rtl" value="{{ old('bismillah_arabic', $invitation->bismillah_arabic) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Salam Pembuka</label>
                    <textarea name="opening_greeting" rows="2"
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sage-600 focus:outline-none">{{ old('opening_greeting', $invitation->opening_greeting) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Kalimat Pengantar Undangan</label>
                    <textarea name="opening_text" rows="2"
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sage-600 focus:outline-none">{{ old('opening_text', $invitation->opening_text) }}</textarea>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Mempelai Pria --}}
                <div class="rounded-xl border border-slate-200 p-4 space-y-3.5">
                    <h3 class="font-semibold text-sm text-sage-700">Mempelai Pria</h3>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Panggilan (untuk Cover) *</label>
                        <input type="text" name="groom_short_name" value="{{ old('groom_short_name', $invitation->groom_short_name) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lengkap *</label>
                        <input type="text" name="groom_full_name" value="{{ old('groom_full_name', $invitation->groom_full_name) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan Orang Tua</label>
                        <textarea name="groom_parent_info" rows="2"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">{{ old('groom_parent_info', $invitation->groom_parent_info) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Foto Mempelai Pria (Opsional)</label>
                        @if ($groomUrl = $media->url($invitation->groom_photo_path))
                            <div class="flex items-center gap-3 mb-2">
                                <img src="{{ $groomUrl }}" alt="Groom" class="h-12 w-12 rounded-full object-cover border">
                                <label class="text-xs text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="remove_groom_photo" value="1"> Hapus foto
                                </label>
                            </div>
                        @endif
                        <input type="file" name="groom_photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-slate-600">
                    </div>
                </div>

                {{-- Mempelai Wanita --}}
                <div class="rounded-xl border border-slate-200 p-4 space-y-3.5">
                    <h3 class="font-semibold text-sm text-sage-700">Mempelai Wanita</h3>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Panggilan (untuk Cover) *</label>
                        <input type="text" name="bride_short_name" value="{{ old('bride_short_name', $invitation->bride_short_name) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lengkap *</label>
                        <input type="text" name="bride_full_name" value="{{ old('bride_full_name', $invitation->bride_full_name) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan Orang Tua</label>
                        <textarea name="bride_parent_info" rows="2"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sage-600 focus:outline-none">{{ old('bride_parent_info', $invitation->bride_parent_info) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Foto Mempelai Wanita (Opsional)</label>
                        @if ($brideUrl = $media->url($invitation->bride_photo_path))
                            <div class="flex items-center gap-3 mb-2">
                                <img src="{{ $brideUrl }}" alt="Bride" class="h-12 w-12 rounded-full object-cover border">
                                <label class="text-xs text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="remove_bride_photo" value="1"> Hapus foto
                                </label>
                            </div>
                        @endif
                        <input type="file" name="bride_photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-slate-600">
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 5: Jadwal Acara & Lokasi --}}
        <section id="sec-acara" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-5">
                <h2 class="text-base font-semibold text-slate-900">5. Save The Date, Rangkaian Acara &amp; Lokasi Maps</h2>
                <button type="button" onclick="addEventRow()" class="px-3 py-1.5 rounded-lg bg-sage-100 text-sage-800 text-xs font-semibold hover:bg-sage-600 hover:text-white transition cursor-pointer">
                    + Tambah Acara
                </button>
            </div>

            <div class="mb-5 max-w-sm">
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Target Waktu Countdown</label>
                <input type="datetime-local" name="countdown_target_at"
                       value="{{ old('countdown_target_at', $invitation->countdown_target_at?->format('Y-m-d\TH:i')) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
            </div>

            <div id="events-container" class="space-y-3 mb-6">
                @foreach ($eventsList as $idx => $event)
                    <div class="event-row grid grid-cols-1 md:grid-cols-4 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 relative">
                        <input type="text" name="events[{{ $idx }}][title]" value="{{ $event['title'] ?? '' }}" placeholder="Nama Acara (mis. AKAD NIKAH)"
                               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <input type="text" name="events[{{ $idx }}][event_date_label]" value="{{ $event['event_date_label'] ?? '' }}" placeholder="Hari & Tanggal (mis. Rabu, 09 Desember 2026)"
                               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <input type="text" name="events[{{ $idx }}][time_label]" value="{{ $event['time_label'] ?? '' }}" placeholder="Jam (mis. 10:00 WIB - Selesai)"
                               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <div class="flex gap-2">
                            <input type="text" name="events[{{ $idx }}][location_label]" value="{{ $event['location_label'] ?? '' }}" placeholder="Lokasi (opsional)"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <button type="button" onclick="this.closest('.event-row').remove()" class="px-2.5 text-rose-500 hover:bg-rose-50 rounded-lg cursor-pointer" title="Hapus">✕</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-4 border-t border-slate-100">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lokasi / Gedung Utama</label>
                    <input type="text" name="venue_name" value="{{ old('venue_name', $invitation->venue_name) }}" placeholder="PONDOK YAPANZA"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Link Google Maps (Tombol Navigasi)</label>
                    <input type="url" name="maps_url" value="{{ old('maps_url', $invitation->maps_url) }}" placeholder="https://maps.app.goo.gl/..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Alamat Lengkap</label>
                    <textarea name="venue_address" rows="2"
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sage-600 focus:outline-none">{{ old('venue_address', $invitation->venue_address) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">URL Embed Iframe Google Maps</label>
                    <input type="url" name="maps_embed_url" value="{{ old('maps_embed_url', $invitation->maps_embed_url) }}"
                           placeholder="https://maps.google.com/maps?q=...&output=embed"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sage-600 focus:outline-none">
                </div>
            </div>
        </section>

        {{-- Section 6: Turut Mengundang --}}
        <section id="sec-cohost" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-5">
                <h2 class="text-base font-semibold text-slate-900">6. Daftar Turut Mengundang</h2>
                <button type="button" onclick="addCoHostRow()" class="px-3 py-1.5 rounded-lg bg-sage-100 text-sage-800 text-xs font-semibold hover:bg-sage-600 hover:text-white transition cursor-pointer">
                    + Tambah Nama
                </button>
            </div>
            <div id="cohosts-container" class="space-y-3">
                @foreach ($coHostsList as $idx => $host)
                    <div class="cohost-row grid grid-cols-1 md:grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                        <input type="text" name="co_hosts[{{ $idx }}][name]" value="{{ $host['name'] ?? '' }}" placeholder="Nama / Instansi"
                               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <div class="flex gap-2">
                            <input type="text" name="co_hosts[{{ $idx }}][role_title]" value="{{ $host['role_title'] ?? '' }}" placeholder="Jabatan / Keterangan (opsional)"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <button type="button" onclick="this.closest('.cohost-row').remove()" class="px-2.5 text-rose-500 hover:bg-rose-50 rounded-lg cursor-pointer">✕</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Section 7: Wedding Gift / Rekening Bank --}}
        <section id="sec-gift" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-5">
                <div class="flex items-center gap-3">
                    <h2 class="text-base font-semibold text-slate-900">7. Wedding Gift &amp; Rekening Transfer</h2>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="gift_enabled" value="1" @checked(old('gift_enabled', $invitation->gift_enabled)) class="rounded border-slate-300 text-sage-600">
                        Aktifkan bagian ini
                    </label>
                </div>
                <button type="button" onclick="addBankRow()" class="px-3 py-1.5 rounded-lg bg-sage-100 text-sage-800 text-xs font-semibold hover:bg-sage-600 hover:text-white transition cursor-pointer">
                    + Tambah Rekening
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Bagian Hadiah</label>
                    <input type="text" name="gift_title" value="{{ old('gift_title', $invitation->gift_title) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi Hadiah</label>
                    <input type="text" name="gift_description" value="{{ old('gift_description', $invitation->gift_description) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div id="banks-container" class="space-y-3">
                @foreach ($bankList as $idx => $bank)
                    <div class="bank-row p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input type="text" name="bank_accounts[{{ $idx }}][bank_name]" value="{{ $bank['bank_name'] ?? '' }}" placeholder="Nama Bank (BCA, Mandiri, BSI...)"
                                   class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <input type="text" name="bank_accounts[{{ $idx }}][account_number]" value="{{ $bank['account_number'] ?? '' }}" placeholder="No. Rekening"
                                   class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <div class="flex gap-2">
                                <input type="text" name="bank_accounts[{{ $idx }}][account_holder]" value="{{ $bank['account_holder'] ?? '' }}" placeholder="Atas Nama"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <button type="button" onclick="this.closest('.bank-row').remove()" class="px-2.5 text-rose-500 hover:bg-rose-50 rounded-lg cursor-pointer">✕</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                            <input type="text" name="bank_accounts[{{ $idx }}][logo_path]" value="{{ $bank['logo_path'] ?? '' }}" placeholder="URL Logo Bank atau path tersimpan"
                                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="file" name="bank_accounts[{{ $idx }}][logo_file]" accept="image/jpeg,image/png,image/webp"
                                   class="text-xs text-slate-600">
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Section 8: RSVP & Penutup --}}
        <section id="sec-rsvp" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900 pb-3 border-b border-slate-100 mb-5">8. Pengaturan RSVP &amp; Ucapan Penutup</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 mb-2 cursor-pointer">
                        <input type="checkbox" name="rsvp_enabled" value="1" @checked(old('rsvp_enabled', $invitation->rsvp_enabled)) class="rounded border-slate-300 text-sage-600">
                        Aktifkan Form RSVP &amp; Ucapan Live
                    </label>
                    <textarea name="rsvp_description" rows="2" placeholder="Deskripsi form RSVP..."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('rsvp_description', $invitation->rsvp_description) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul Penutup</label>
                    <input type="text" name="closing_title" value="{{ old('closing_title', $invitation->closing_title) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm mb-3">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Label Tanda Tangan</label>
                    <input type="text" name="closing_signature_label" value="{{ old('closing_signature_label', $invitation->closing_signature_label) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Teks Penutup</label>
                    <textarea name="closing_text" rows="2"
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('closing_text', $invitation->closing_text) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Salam Penutup</label>
                    <input type="text" name="closing_greeting" value="{{ old('closing_greeting', $invitation->closing_greeting) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="md:col-span-2 pt-3 border-t border-slate-100">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Template Pesan WhatsApp Kustom (Opsional)</label>
                    <p class="text-xs text-slate-500 mb-2">
                        Biarkan kosong untuk memakai format otomatis (lengkap dengan nama tamu bold, salam pembuka &amp; penutup undangan, jadwal 📅⏰📍 acara, dan link undangan).
                        Placeholder yang tersedia: <code>{guest_name}</code>, <code>{couple_name}</code>, <code>{opening_greeting}</code>, <code>{closing_greeting}</code>, <code>{events}</code>, <code>{link}</code>, <code>{venue}</code>.
                    </p>
                    <textarea name="whatsapp_template" rows="6"
                              placeholder="Kosongkan untuk menggunakan template WhatsApp otomatis..."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">{{ old('whatsapp_template', $invitation->whatsapp_template) }}</textarea>
                </div>
            </div>
        </section>

        {{-- Submit Bar (floats neatly above mobile bottom nav) --}}
        <div class="sticky bottom-20 lg:bottom-4 z-20 bg-white/95 backdrop-blur border border-slate-200 rounded-2xl p-3.5 sm:p-4 shadow-lg flex items-center justify-between gap-3">
            <a href="{{ route('admin.invitations.index') }}" class="text-xs sm:text-sm text-slate-600 hover:text-slate-900 font-medium">
                ← Kembali
            </a>
            <button type="submit" class="px-5 sm:px-6 py-2.5 rounded-xl bg-sage-600 hover:bg-sage-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Buat & Publikasikan' }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    let eventIdx = {{ count($eventsList) }};
    let coHostIdx = {{ count($coHostsList) }};
    let bankIdx = {{ count($bankList) }};

    function addEventRow() {
        const container = document.getElementById('events-container');
        const html = `
            <div class="event-row grid grid-cols-1 md:grid-cols-4 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <input type="text" name="events[${eventIdx}][title]" placeholder="Nama Acara" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="text" name="events[${eventIdx}][event_date_label]" placeholder="Hari & Tanggal" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="text" name="events[${eventIdx}][time_label]" placeholder="Jam Acara" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <div class="flex gap-2">
                    <input type="text" name="events[${eventIdx}][location_label]" placeholder="Lokasi (opsional)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <button type="button" onclick="this.closest('.event-row').remove()" class="px-2.5 text-rose-500 hover:bg-rose-50 rounded-lg cursor-pointer">✕</button>
                </div>
            </div>`;
        container.insertAdjacentHTML('beforeend', html);
        eventIdx++;
    }

    function addCoHostRow() {
        const container = document.getElementById('cohosts-container');
        const html = `
            <div class="cohost-row grid grid-cols-1 md:grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <input type="text" name="co_hosts[${coHostIdx}][name]" placeholder="Nama / Instansi" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <div class="flex gap-2">
                    <input type="text" name="co_hosts[${coHostIdx}][role_title]" placeholder="Jabatan / Keterangan (opsional)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <button type="button" onclick="this.closest('.cohost-row').remove()" class="px-2.5 text-rose-500 hover:bg-rose-50 rounded-lg cursor-pointer">✕</button>
                </div>
            </div>`;
        container.insertAdjacentHTML('beforeend', html);
        coHostIdx++;
    }

    function addBankRow() {
        const container = document.getElementById('banks-container');
        const html = `
            <div class="bank-row p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" name="bank_accounts[${bankIdx}][bank_name]" placeholder="Nama Bank (BCA, Mandiri, BSI...)" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <input type="text" name="bank_accounts[${bankIdx}][account_number]" placeholder="No. Rekening" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <div class="flex gap-2">
                        <input type="text" name="bank_accounts[${bankIdx}][account_holder]" placeholder="Atas Nama" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <button type="button" onclick="this.closest('.bank-row').remove()" class="px-2.5 text-rose-500 hover:bg-rose-50 rounded-lg cursor-pointer">✕</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-center">
                    <input type="text" name="bank_accounts[${bankIdx}][logo_path]" placeholder="URL Logo Bank (opsional)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                    <input type="file" name="bank_accounts[${bankIdx}][logo_file]" accept="image/jpeg,image/png,image/webp" class="text-xs text-slate-600">
                </div>
            </div>`;
        container.insertAdjacentHTML('beforeend', html);
        bankIdx++;
    }
</script>
@endpush
