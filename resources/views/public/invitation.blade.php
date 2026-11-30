<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $invitation->title }}</title>

    {{-- Open Graph & Twitter Meta Tags untuk Preview WhatsApp (Large Card) --}}
    <meta name="description" content="{{ $invitation->og_description ?: 'Klik untuk melihat detail undangan dan memberikan doa restu.' }}">
    <meta property="og:site_name" content="{{ $invitation->title }}">
    <meta property="og:title" content="{{ $invitation->og_title ?: $invitation->title }}">
    <meta property="og:description" content="{{ $invitation->og_description ?: 'Klik untuk melihat detail undangan dan memberikan doa restu.' }}">
    @if ($ogImageUrl)
        <meta property="og:image" content="{{ $ogImageUrl }}">
        @if (\Illuminate\Support\Str::startsWith($ogImageUrl, 'https://'))
            <meta property="og:image:secure_url" content="{{ $ogImageUrl }}">
        @endif
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $invitation->og_title ?: $invitation->title }}">
    @endif
    <meta property="og:url" content="{{ request()->fullUrl() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $invitation->og_title ?: $invitation->title }}">
    <meta name="twitter:description" content="{{ $invitation->og_description ?: 'Klik untuk melihat detail undangan dan memberikan doa restu.' }}">
    @if ($ogImageUrl)
        <meta name="twitter:image" content="{{ $ogImageUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;1,400&family=Lora:ital,wght@0,400;0,600;1,400&family=Amiri:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: {{ $primaryColor }};
            --accent: {{ $accentColor }};
            --bg-page: {{ $backgroundColor }};
            --text-dark: #333333;
            --text-light: #ffffff;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Lora', serif;
            background-color: var(--bg-page);
            color: var(--text-dark);
            -webkit-font-smoothing: antialiased;
        }

        .arabic-text {
            font-family: 'Amiri', serif;
            font-size: 1.8rem;
            color: #374b5c;
            line-height: 2.2;
            direction: rtl;
            margin-bottom: 15px;
        }
        .arabic-bismillah {
            font-family: 'Amiri', serif;
            font-size: 2.2rem;
            color: #374b5c;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        /* Animated Background */
        .bg-container {
            position: fixed; top: 0; left: 0; width: 100%; height: 100vh;
            z-index: -1; overflow: hidden;
            background-color: #111;
        }
        .bg-image {
            width: 100%; height: 100%;
            opacity: 0.6;
            @if ($backgroundImageUrl)
                background-image: url('{{ e($backgroundImageUrl) }}');
            @else
                background: linear-gradient(135deg, var(--primary), #1f2937);
            @endif
            background-size: cover;
            background-position: center;
            animation: zoomPan 20s infinite alternate ease-in-out;
        }
        @keyframes zoomPan {
            0% { transform: scale(1) translate(0, 0); }
            100% { transform: scale(1.15) translate(-10px, 10px); }
        }

        .app-container {
            max-width: 480px; margin: 0 auto; min-height: 100vh;
            position: relative; overflow-x: hidden;
            background: transparent;
        }

        /* Cover Section */
        .cover {
            position: fixed; top: 0; left: 0; width: 100%; height: 100vh;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            text-align: center; z-index: 100;
            background: inherit;
            transition: transform 1.2s cubic-bezier(0.77, 0, 0.175, 1);
        }
        .cover::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5); z-index: -1;
        }
        .cover-content { z-index: 1; padding: 20px; width: 100%; max-width: 440px; }

        .fade-up-text {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeUpAnim 1.2s cubic-bezier(0.25, 1, 0.5, 1) forwards;
        }
        .delay-1 { animation-delay: 0.3s; }
        .delay-2 { animation-delay: 0.6s; }
        .delay-3 { animation-delay: 0.9s; }
        @keyframes fadeUpAnim { to { opacity: 1; transform: translateY(0); } }

        .cover h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.2rem; color: var(--accent);
            margin: 15px 0; line-height: 1.1;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        .cover p { color: var(--text-light); font-size: 1.1rem; letter-spacing: 2px; }
        .guest-box {
            margin-top: 30px; padding: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }
        .guest-name {
            font-size: 1.6rem; font-weight: bold; color: var(--text-light);
            font-family: 'Playfair Display', serif; margin: 8px 0; word-break: break-word;
        }

        .btn-primary {
            background: var(--primary); color: white; border: none; padding: 15px 35px;
            border-radius: 30px; font-size: 1rem; font-family: 'Lora', serif; cursor: pointer;
            margin-top: 25px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease; border: 1px solid rgba(255, 255, 255, 0.2);
            animation: breathe 2s infinite alternate;
        }
        .btn-primary:disabled { opacity: 0.65; cursor: not-allowed; animation: none; }
        @keyframes breathe { from { transform: scale(1); } to { transform: scale(1.05); } }

        /* Content Sections (Glassmorphism) */
        .content-wrap { padding: 40px 20px 100px 20px; display: none; }
        .section-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 20px; padding: 35px 25px; margin-bottom: 30px;
            text-align: center; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .stx {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.8s cubic-bezier(0.25, 1, 0.5, 1), transform 0.8s cubic-bezier(0.25, 1, 0.5, 1);
        }
        .stx.active { opacity: 1; transform: translateY(0); }

        h2.section-title { font-family: 'Playfair Display', serif; font-size: 1.6rem; color: var(--primary); margin-bottom: 20px; }
        .gold-divider { width: 50px; height: 2px; background: var(--accent); margin: 0 auto 20px auto; }

        .couple-avatar {
            width: 112px; height: 112px; border-radius: 9999px;
            object-fit: cover; border: 3px solid var(--accent);
            margin: 0 auto 12px auto; display: block;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
        }
        .profile-name { font-family: 'Playfair Display', serif; font-size: 1.25rem; color: var(--text-dark); margin: 12px 0 6px 0; }
        .ampersand { font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--accent); margin: 10px 0; }

        /* Countdown */
        .countdown { display: flex; justify-content: center; gap: 12px; margin: 25px 0; }
        .cd-box {
            background: var(--primary); color: white; width: 65px; height: 75px;
            border-radius: 12px; display: flex; flex-direction: column;
            justify-content: center; align-items: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
        }
        .cd-num { font-size: 1.8rem; font-weight: bold; font-family: 'Playfair Display', serif; }
        .cd-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; }

        /* Details */
        .event-details { border-bottom: 1px dashed #ccc; padding-bottom: 20px; margin-bottom: 20px; }
        .event-details:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .event-title { font-size: 1.3rem; font-weight: bold; color: var(--primary); letter-spacing: 2px; margin-bottom: 10px; }

        /* Modal Popup Gift */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100vh;
            background: rgba(0, 0, 0, 0.6); z-index: 2000;
            display: flex; justify-content: center; align-items: center;
            opacity: 0; pointer-events: none; transition: opacity 0.3s ease;
        }
        .modal-overlay.active { opacity: 1; pointer-events: auto; }
        .modal-content {
            background: #fdfbf7; width: 90%; max-width: 400px;
            max-height: 85vh; overflow-y: auto;
            border-radius: 15px; padding: 30px 20px; position: relative;
            transform: translateY(30px); transition: transform 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); text-align: center;
        }
        .modal-overlay.active .modal-content { transform: translateY(0); }
        .modal-close {
            position: absolute; top: 15px; right: 15px;
            font-size: 1.8rem; font-weight: bold; color: #888;
            cursor: pointer; line-height: 1; background: none; border: none;
        }
        .modal-title { font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--text-dark); margin-bottom: 20px; letter-spacing: 2px; }

        .bank-card {
            background: white; border-radius: 12px; padding: 48px 20px 25px 20px;
            margin-bottom: 15px; text-align: center;
            display: flex; flex-direction: column; align-items: center;
            position: relative; border: 1px solid #eee; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }
        .bank-card:last-child { margin-bottom: 0; }
        .btn-copy {
            position: absolute; right: 15px; top: 15px; background: #374151;
            color: white; border: none; padding: 8px 12px; border-radius: 8px;
            font-size: 0.75rem; cursor: pointer; transition: 0.2s;
        }
        .btn-copy:hover { background: var(--accent); }

        /* Form RSVP & Live Comments */
        .rsvp-form { text-align: left; margin-top: 20px; margin-bottom: 25px; }
        .form-label { display: block; font-size: 0.9rem; margin-bottom: 5px; color: var(--text-dark); }
        .form-input {
            width: 100%; padding: 15px; margin-bottom: 15px;
            border: 1px solid rgba(93, 109, 83, 0.3); border-radius: 10px;
            font-family: 'Lora', serif; font-size: 0.95rem;
            background: rgba(255, 255, 255, 0.9);
            outline: none; transition: border 0.3s; color: var(--text-dark);
        }
        .form-input:focus { border-color: var(--primary); }

        .wishes-count-wrapper { text-align: left; margin-bottom: 15px; }
        .wishes-count {
            background: #f59e0b; color: white; padding: 6px 14px;
            border-radius: 20px; font-size: 0.85rem; font-weight: bold;
            display: inline-block; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .wishes-list { text-align: left; max-height: 350px; overflow-y: auto; padding-right: 5px; }
        .wishes-list:not(:empty) { border-top: 1px dashed rgba(93, 109, 83, 0.3); padding-top: 20px; }
        .wishes-list::-webkit-scrollbar { width: 4px; }
        .wishes-list::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 4px; }

        .wish-item {
            background: rgba(255, 255, 255, 0.78); padding: 15px;
            border-radius: 12px; margin-bottom: 12px;
            border-left: 4px solid var(--primary);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            animation: fadeInWish 0.5s ease-out;
        }
        @keyframes fadeInWish { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .wish-name { font-weight: bold; color: var(--text-dark); font-size: 1rem; }
        .wish-badge { font-size: 0.7rem; padding: 3px 8px; border-radius: 12px; margin-left: 8px; color: white; vertical-align: middle; }
        .badge-hadir { background-color: var(--primary); }
        .badge-tidak { background-color: #c96a6a; }
        .badge-ragu { background-color: var(--accent); }
        .wish-time { display: block; font-size: 0.75rem; color: #888; margin-top: 3px; margin-bottom: 8px; }
        .wish-text { font-size: 0.95rem; line-height: 1.5; color: var(--text-dark); white-space: pre-line; }

        /* Music Player */
        .music-disc {
            position: fixed; bottom: 30px; right: 30px; width: 50px; height: 50px;
            background: var(--primary); border-radius: 50%; display: none;
            justify-content: center; align-items: center;
            color: white; font-size: 20px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            z-index: 1000; cursor: pointer; border: 2px solid var(--accent);
            animation: rotate 4s linear infinite;
        }
        .music-disc.paused { animation: none; opacity: 0.75; }
        @keyframes rotate { 100% { transform: rotate(360deg); } }

        /* Toast notification */
        .toast {
            position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%) translateY(20px);
            background: #1f2937; color: #fff; padding: 12px 20px; border-radius: 999px;
            font-size: 0.875rem; z-index: 3000; opacity: 0; pointer-events: none;
            transition: opacity 0.25s ease, transform 0.25s ease;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
            max-width: 90%; text-align: center;
        }
        .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
    </style>
</head>
<body>

    <div class="bg-container"><div class="bg-image"></div></div>

    <div class="app-container">

        @if ($musicUrl)
            <audio id="bg-music" loop preload="none">
                <source src="{{ $musicUrl }}" type="audio/mpeg">
            </audio>
        @endif

        {{-- COVER SECTION --}}
        <div class="cover" id="cover">
            <div class="cover-content">
                <p class="fade-up-text">{{ $invitation->cover_subtitle }}</p>
                <h1 class="fade-up-text delay-1">
                    {{ $invitation->groom_short_name }}<br>&amp;<br>{{ $invitation->bride_short_name }}
                </h1>

                <div class="guest-box fade-up-text delay-2">
                    <p style="font-size: 0.9rem;">Kepada Yth. Bapak/Ibu/Saudara/i</p>
                    <div class="guest-name" id="guest-name-display">{{ $guestName }}</div>
                    <p style="font-size: 0.8rem; opacity: 0.8; margin-top: 5px; letter-spacing: 0;">Mohon maaf jika ada kesalahan penulisan nama/gelar</p>
                </div>

                <div class="fade-up-text delay-3">
                    <button type="button" class="btn-primary" onclick="openInvitation()">
                        {{ $invitation->cover_button_text }}
                    </button>
                </div>
            </div>
        </div>

        @if ($musicUrl)
            <button type="button" class="music-disc" id="music-toggle" onclick="toggleMusic()" aria-label="Toggle Musik">🎵</button>
        @endif

        <div class="content-wrap" id="main-content">

            {{-- SECTION QUOTE / AYAT --}}
            @if ($invitation->quote_arabic || $invitation->quote_translation)
                <div class="section-card">
                    @if ($invitation->quote_arabic)
                        <div class="stx">
                            <p class="arabic-text">{{ $invitation->quote_arabic }}</p>
                        </div>
                    @endif
                    @if ($invitation->quote_translation)
                        <div class="stx">
                            <p style="line-height: 1.8; color: #555;">{{ $invitation->quote_translation }}</p>
                        </div>
                    @endif
                    @if ($invitation->quote_source)
                        <div class="stx">
                            <p style="font-weight: bold; color: #374b5c; font-size: 1.2rem; margin-top: 20px;">{{ $invitation->quote_source }}</p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- SECTION PROFIL MEMPELAI --}}
            <div class="section-card">
                @if ($invitation->bismillah_arabic)
                    <div class="stx">
                        <p class="arabic-bismillah">{{ $invitation->bismillah_arabic }}</p>
                    </div>
                @endif

                @if ($invitation->opening_greeting)
                    <div class="stx">
                        <p style="font-size: 1.1rem; color: #374b5c; font-weight: bold; line-height: 1.6;">{!! nl2br(e($invitation->opening_greeting)) !!}</p>
                    </div>
                @endif

                @if ($invitation->opening_text)
                    <div class="stx" style="margin-top: 20px;">
                        <p style="line-height: 1.6; color: #555;">{!! nl2br(e($invitation->opening_text)) !!}</p>
                    </div>
                @endif

                <div class="stx" style="margin-top: 36px;">
                    @if ($groomPhotoUrl)
                        <img src="{{ $groomPhotoUrl }}" alt="{{ $invitation->groom_full_name }}" class="couple-avatar" loading="lazy" decoding="async">
                    @endif
                    <h3 class="profile-name">{{ $invitation->groom_full_name }}</h3>
                    @if ($invitation->groom_parent_info)
                        <p style="font-size: 0.9rem; color: #666; line-height: 1.5;">{!! nl2br(e($invitation->groom_parent_info)) !!}</p>
                    @endif
                </div>

                <div class="ampersand stx">&amp;</div>

                <div class="stx">
                    @if ($bridePhotoUrl)
                        <img src="{{ $bridePhotoUrl }}" alt="{{ $invitation->bride_full_name }}" class="couple-avatar" loading="lazy" decoding="async">
                    @endif
                    <h3 class="profile-name">{{ $invitation->bride_full_name }}</h3>
                    @if ($invitation->bride_parent_info)
                        <p style="font-size: 0.9rem; color: #666; line-height: 1.5;">{!! nl2br(e($invitation->bride_parent_info)) !!}</p>
                    @endif
                </div>
            </div>

            {{-- SECTION TURUT MENGUNDANG --}}
            @if ($invitation->coHosts->isNotEmpty())
                <div class="section-card">
                    <h2 class="section-title stx">Turut Mengundang</h2>
                    <div class="gold-divider stx"></div>

                    <div class="stx" style="text-align: center; color: var(--text-dark);">
                        @foreach ($invitation->coHosts as $host)
                            <div style="margin-bottom: {{ $loop->last ? '0' : '20px' }};">
                                <strong style="color: #222; font-family: 'Playfair Display', serif; font-size: 0.82rem; display: block; line-height: 1.4;">
                                    {{ $host->name }}
                                </strong>
                                @if ($host->role_title)
                                    <span style="font-size: 0.72rem; color: #666; display: block; margin-top: 3px; line-height: 1.4; padding: 0 10px;">
                                        {{ $host->role_title }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- SECTION SAVE THE DATE & LOKASI --}}
            <div class="section-card">
                <h2 class="section-title stx">Save The Date</h2>

                @if ($invitation->countdown_target_at)
                    <div class="countdown stx" id="countdown" data-target="{{ $invitation->countdown_target_at->toIso8601String() }}">
                        <div class="cd-box"><span class="cd-num" id="days">00</span><span class="cd-label">Hari</span></div>
                        <div class="cd-box"><span class="cd-num" id="hours">00</span><span class="cd-label">Jam</span></div>
                        <div class="cd-box"><span class="cd-num" id="mins">00</span><span class="cd-label">Menit</span></div>
                        <div class="cd-box"><span class="cd-num" id="secs">00</span><span class="cd-label">Detik</span></div>
                    </div>
                @endif

                @foreach ($invitation->events as $event)
                    <div class="event-details stx" style="margin-top: 20px;">
                        <div class="event-title">{{ $event->title }}</div>
                        @if ($event->event_date_label)
                            <p style="font-weight: bold; color: var(--text-dark); margin-bottom: 5px;">{{ $event->event_date_label }}</p>
                        @endif
                        @if ($event->time_label)
                            <p style="margin-bottom: 5px;">🕘 {{ $event->time_label }}</p>
                        @endif
                        @if ($event->location_label)
                            <p style="font-size: 0.9rem; color: #555;">📍 Lokasi: {{ $event->location_label }}</p>
                        @endif
                    </div>
                @endforeach

                @if ($invitation->venue_name || $invitation->venue_address || $invitation->maps_embed_url || $invitation->maps_url)
                    <div class="location-wrapper stx" style="margin-top: 30px; text-align: center;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="#555" style="margin-bottom: 10px;">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                        </svg>
                        @if ($invitation->venue_name)
                            <h3 style="font-family: 'Playfair Display', serif; font-size: 1.5rem; color: #374b5c; margin: 0 0 10px 0; text-transform: uppercase; letter-spacing: 1px;">
                                {{ $invitation->venue_name }}
                            </h3>
                        @endif
                        @if ($invitation->venue_address)
                            <p style="font-size: 0.9rem; color: #555; line-height: 1.5; margin-bottom: 20px; padding: 0 10px;">
                                {{ $invitation->venue_address }}
                            </p>
                        @endif

                        @if ($invitation->maps_embed_url)
                            <div style="position: relative; width: 100%; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); margin-bottom: 20px;">
                                @if ($invitation->maps_url)
                                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener noreferrer" style="position: absolute; top: 10px; left: 10px; background: white; color: #1a73e8; padding: 8px 12px; font-size: 0.85rem; font-weight: bold; font-family: Arial, sans-serif; text-decoration: none; border-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.2); z-index: 10; display: flex; align-items: center; gap: 5px;">
                                        Buka di Maps
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                    </a>
                                @endif
                                <iframe src="{{ $invitation->maps_embed_url }}" width="100%" height="280" style="border:0; pointer-events: none;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" sandbox="allow-scripts allow-same-origin"></iframe>
                            </div>
                        @endif

                        @if ($invitation->maps_url)
                            <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener noreferrer" class="btn-primary" style="background: #374151; padding: 12px 25px; font-size: 0.95rem; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; font-family: Arial, sans-serif; letter-spacing: 0.5px;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="white" style="margin-right: 8px;">
                                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                                </svg>
                                Google Maps
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- SECTION WEDDING GIFT --}}
            @if ($invitation->gift_enabled && $invitation->bankAccounts->isNotEmpty())
                <div class="section-card">
                    <h2 class="section-title stx">{{ $invitation->gift_title ?: 'Wedding Gift' }}</h2>
                    <div class="gold-divider stx"></div>
                    @if ($invitation->gift_description)
                        <p class="stx" style="font-size: 0.9rem; line-height: 1.6; color: #555; margin-bottom: 10px;">
                            {{ $invitation->gift_description }}
                        </p>
                    @endif
                    <div class="stx">
                        <button type="button" class="btn-primary" onclick="openGiftModal()" style="background: #374151; padding: 12px 28px; font-size: 0.95rem;">
                            🎁 Kirim Hadiah
                        </button>
                    </div>
                </div>
            @endif

            {{-- SECTION RSVP & UCAPAN --}}
            @if ($invitation->rsvp_enabled)
                <div class="section-card">
                    <h2 class="section-title stx" style="font-size: 2rem;">RSVP</h2>
                    @if ($invitation->rsvp_description)
                        <p class="stx" style="font-size: 0.9rem;">{{ $invitation->rsvp_description }}</p>
                    @endif

                    <form id="form-rsvp" class="rsvp-form stx" onsubmit="submitWish(event)">
                        {{-- Honeypot field (hidden from real users, traps automated spam bots) --}}
                        <div style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden;" aria-hidden="true">
                            <label for="input-website">Website</label>
                            <input type="text" id="input-website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <label for="input-name" class="form-label">Nama Tamu:</label>
                        <input type="text" id="input-name" class="form-input" placeholder="Nama Anda" value="{{ $prefillGuestName }}" required autocomplete="off" maxlength="120">

                        <label for="input-attendance" class="form-label">Konfirmasi Kehadiran:</label>
                        <select id="input-attendance" class="form-input" required>
                            <option value="" disabled selected>Pilih Kehadiran</option>
                            @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                <option value="{{ $status->value }}">{{ $status->optionLabel() }}</option>
                            @endforeach
                        </select>

                        <label for="input-wish" class="form-label">Ucapan &amp; Doa:</label>
                        <textarea id="input-wish" class="form-input" rows="3" placeholder="Tulis ucapan &amp; doa..." required maxlength="1000"></textarea>

                        <button type="submit" class="btn-primary" style="width: 100%; margin-top: 5px; background: #374151;">💬 Konfirmasi Kehadiran</button>
                    </form>

                    <h2 class="section-title stx" style="margin-top: 30px; font-size: 1.2rem;">Ucapan dan Doa Para Tamu</h2>

                    <div class="wishes-count-wrapper stx" id="wishes-count-wrapper" style="display: none;">
                        <div class="wishes-count" id="wishes-count-text">Jumlah: 0 Ucapan</div>
                    </div>

                    <div id="wishes-container" class="wishes-list stx"></div>
                </div>
            @endif

            {{-- SECTION CLOSING --}}
            <div class="section-card">
                <h2 class="section-title stx">{{ $invitation->closing_title ?: 'Terima Kasih' }}</h2>
                @if ($invitation->closing_text)
                    <p class="stx" style="font-size: 0.95rem; margin-bottom: 20px; line-height: 1.6;">{{ $invitation->closing_text }}</p>
                @endif
                @if ($invitation->closing_greeting)
                    <p class="stx">{{ $invitation->closing_greeting }}</p>
                @endif
                <p class="stx" style="margin-top: 30px;">{{ $invitation->closing_signature_label ?: 'Kami yang berbahagia,' }}</p>
                <h3 class="profile-name stx" style="margin-top: 10px;">{{ $invitation->couple_display_name }}</h3>
            </div>
        </div>
    </div>

    {{-- MODAL TRANSFER BANK --}}
    @if ($invitation->gift_enabled && $invitation->bankAccounts->isNotEmpty())
        <div class="modal-overlay" id="gift-modal" onclick="if(event.target === this) closeGiftModal()">
            <div class="modal-content">
                <button type="button" class="modal-close" onclick="closeGiftModal()" aria-label="Tutup">&times;</button>
                <h2 class="modal-title">TRANSFER BANK</h2>

                @foreach ($invitation->bankAccounts as $account)
                    @php $logoUrl = $media->url($account->logo_path); @endphp
                    <div class="bank-card">
                        <button type="button" class="btn-copy" onclick="copyText({{ \Illuminate\Support\Js::from($account->account_number) }})">Salin Rekening</button>
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo {{ $account->bank_name }}" loading="lazy" decoding="async" style="max-width: 150px; max-height: 44px; width: auto; height: auto; margin-bottom: 12px;">
                        @else
                            <div style="font-weight: bold; color: var(--primary); font-size: 1.05rem; margin-bottom: 10px; letter-spacing: 1px;">{{ $account->bank_name }}</div>
                        @endif
                        <p style="font-size: 1.2rem; font-weight: bold; margin-bottom: 5px; color: var(--text-dark); letter-spacing: 0.5px;">{{ $account->account_number }}</p>
                        <p style="font-size: 0.95rem; color: #555;">A/n {{ $account->account_holder }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="toast" id="toast"></div>

    <script>
        const RSVP_ENDPOINT = @json(route('invitation.rsvps.index', ['slug' => $invitation->slug]));
        const RSVP_SUBMIT_ENDPOINT = @json(route('invitation.rsvps.store', ['slug' => $invitation->slug]));
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const AUTOPLAY_MUSIC = @json((bool) $invitation->music_autoplay);

        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.classList.add('show');
            clearTimeout(window.__toastTimer);
            window.__toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
        }

        window.addEventListener('DOMContentLoaded', function () {
            if (document.getElementById('wishes-container')) {
                loadWishes();
            }
            initCountdown();
        });

        function openInvitation() {
            const cover = document.getElementById('cover');
            const content = document.getElementById('main-content');
            const musicToggle = document.getElementById('music-toggle');
            const audio = document.getElementById('bg-music');

            cover.style.transform = 'translateY(-100vh)';
            content.style.display = 'block';

            if (musicToggle) {
                musicToggle.style.display = 'flex';
            }

            if (audio && AUTOPLAY_MUSIC) {
                audio.load();
                const playPromise = audio.play();
                if (playPromise !== undefined) {
                    playPromise.then(() => {
                        musicToggle?.classList.remove('paused');
                    }).catch(() => {
                        musicToggle?.classList.add('paused');
                    });
                }
            } else if (musicToggle) {
                musicToggle.classList.add('paused');
            }

            setTimeout(initScroll, 200);
        }

        function toggleMusic() {
            const audio = document.getElementById('bg-music');
            const btn = document.getElementById('music-toggle');
            if (!audio || !btn) return;

            if (audio.paused) {
                audio.play();
                btn.classList.remove('paused');
            } else {
                audio.pause();
                btn.classList.add('paused');
            }
        }

        function openGiftModal() {
            document.getElementById('gift-modal')?.classList.add('active');
        }

        function closeGiftModal() {
            document.getElementById('gift-modal')?.classList.remove('active');
        }

        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text)
                    .then(() => showToast('No. Rekening ' + text + ' berhasil disalin!'))
                    .catch(() => fallbackCopy(text));
                return;
            }
            fallbackCopy(text);
        }

        function fallbackCopy(text) {
            const tempInput = document.createElement('textarea');
            tempInput.value = text;
            tempInput.style.position = 'fixed';
            tempInput.style.opacity = '0';
            document.body.appendChild(tempInput);
            tempInput.select();
            try {
                document.execCommand('copy');
                showToast('No. Rekening ' + text + ' berhasil disalin!');
            } catch (err) {
                showToast('Gagal menyalin rekening.');
            }
            document.body.removeChild(tempInput);
        }

        async function submitWish(event) {
            event.preventDefault();
            const form = event.target;
            const btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.textContent = 'Mengirim...';

            try {
                const response = await fetch(RSVP_SUBMIT_ENDPOINT, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        website: document.getElementById('input-website')?.value || '',
                        name: document.getElementById('input-name').value,
                        attendance: document.getElementById('input-attendance').value,
                        wishText: document.getElementById('input-wish').value,
                    }),
                });

                const payload = await response.json();
                if (!response.ok) {
                    const firstError = payload.errors ? Object.values(payload.errors)[0][0] : (payload.message || 'Gagal mengirim ucapan.');
                    showToast(firstError);
                    return;
                }

                form.reset();
                showToast(payload.message || 'Terima kasih atas doa dan konfirmasi kehadiran Anda!');
                await loadWishes();
            } catch (error) {
                showToast('Gagal mengirim ucapan, silakan coba lagi.');
            } finally {
                btn.disabled = false;
                btn.textContent = '💬 Konfirmasi Kehadiran';
            }
        }

        async function loadWishes() {
            const container = document.getElementById('wishes-container');
            const countWrapper = document.getElementById('wishes-count-wrapper');
            const countText = document.getElementById('wishes-count-text');
            if (!container) return;

            container.innerHTML = '<p style="text-align:center; font-size:0.85rem; color:#777;">Memuat ucapan...</p>';

            try {
                const response = await fetch(RSVP_ENDPOINT, { headers: { 'Accept': 'application/json' } });
                const payload = await response.json();
                const wishes = Array.isArray(payload.data) ? payload.data : [];

                container.innerHTML = '';
                if (wishes.length > 0) {
                    countWrapper.style.display = 'block';
                    countText.textContent = 'Jumlah: ' + wishes.length + ' Ucapan';
                    wishes.forEach(wish => container.appendChild(buildWishElement(wish)));
                } else {
                    countWrapper.style.display = 'none';
                }
            } catch (error) {
                container.innerHTML = '';
            }
        }

        function buildWishElement(wish) {
            const el = document.createElement('div');
            el.className = 'wish-item';

            const nameEl = document.createElement('span');
            nameEl.className = 'wish-name';
            nameEl.textContent = wish.name;

            const badgeEl = document.createElement('span');
            badgeEl.className = 'wish-badge ' + (wish.badge_class || 'badge-hadir');
            badgeEl.textContent = wish.attendance_label || wish.attendance;

            const timeEl = document.createElement('span');
            timeEl.className = 'wish-time';
            timeEl.textContent = wish.time_human || 'Baru saja';

            const textEl = document.createElement('p');
            textEl.className = 'wish-text';
            textEl.textContent = wish.wishText;

            el.appendChild(nameEl);
            el.appendChild(badgeEl);
            el.appendChild(timeEl);
            el.appendChild(textEl);

            return el;
        }

        function initScroll() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                    } else {
                        entry.target.classList.remove('active');
                    }
                });
            }, { threshold: 0.05 });

            document.querySelectorAll('.stx').forEach(el => observer.observe(el));
        }

        function initCountdown() {
            const wrapper = document.getElementById('countdown');
            if (!wrapper) return;
            const targetTime = new Date(wrapper.dataset.target).getTime();
            if (Number.isNaN(targetTime)) return;

            const tick = () => {
                const diff = targetTime - Date.now();
                if (diff <= 0) {
                    document.getElementById('days').textContent = '00';
                    document.getElementById('hours').textContent = '00';
                    document.getElementById('mins').textContent = '00';
                    document.getElementById('secs').textContent = '00';
                    return false;
                }
                document.getElementById('days').textContent = String(Math.floor(diff / 86400000)).padStart(2, '0');
                document.getElementById('hours').textContent = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
                document.getElementById('mins').textContent = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                document.getElementById('secs').textContent = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                return true;
            };

            if (tick()) {
                const timer = setInterval(() => {
                    if (!tick()) clearInterval(timer);
                }, 1000);
            }
        }
    </script>
</body>
</html>
