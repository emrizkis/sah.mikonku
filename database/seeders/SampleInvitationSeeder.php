<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\InvitationStatus;
use App\Models\Invitation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class SampleInvitationSeeder extends Seeder
{
    public function run(): void
    {
        $musicPath = null;
        $sourceAudio = base_path('docs/lagu.mp3');
        if (file_exists($sourceAudio)) {
            $targetPath = 'audio/rizki-aurelia.mp3';
            if (! Storage::disk('public')->exists($targetPath)) {
                Storage::disk('public')->put($targetPath, (string) file_get_contents($sourceAudio));
            }
            $musicPath = $targetPath;
        }

        $invitation = Invitation::query()->updateOrCreate(
            ['slug' => 'rizki-aurelia'],
            [
                'title' => 'Undangan Pernikahan Rizki & Aurelia',
                'status' => InvitationStatus::Published,
                'is_primary' => true,
                'og_title' => 'The Wedding of Rizki & Aurelia',
                'og_description' => 'Sabtu, 12 Desember 2026. Klik untuk melihat detail undangan dan memberikan doa restu.',
                'og_image_path' => 'https://i.pinimg.com/736x/a2/52/ba/a252ba3353d45723ebcd5b5430b00a42.jpg',
                'primary_color' => '#5d6d53',
                'accent_color' => '#d4af37',
                'background_color' => '#e9ece6',
                'background_image_path' => 'https://i.pinimg.com/736x/a2/52/ba/a252ba3353d45723ebcd5b5430b00a42.jpg',
                'music_path' => $musicPath,
                'music_autoplay' => true,
                'cover_subtitle' => 'THE WEDDING OF',
                'cover_button_text' => 'Buka Undangan',
                'quote_arabic' => 'وَمِنْ اٰيٰتِهٖٓ اَنْ خَلَقَ لَكُمْ مِّنْ اَنْفُسِكُمْ اَزْوَاجًا لِّتَسْكُنُوْٓا اِلَيْهَا وَجَعَلَ بَيْنَكُمْ مَّوَدَّةً وَّرَحْمَةًۗ اِنَّ فِيْ ذٰلِكَ لَاٰيٰتٍ لِّقَوْمٍ يَّتَفَكَّرُوْنَ',
                'quote_translation' => '"Dan di antara tanda-tanda (kebesaran)-Nya ialah Dia menciptakan pasangan-pasangan untukmu dari jenismu sendiri, agar kamu cenderung dan merasa tenteram kepadanya, dan Dia menjadikan di antaramu rasa kasih dan sayang. Sungguh, pada yang demikian itu benar-benar terdapat tanda-tanda (kebesaran Allah) bagi kaum yang berpikir."',
                'quote_source' => 'Q.S. Ar - Rum 21',
                'bismillah_arabic' => 'بِسْمِ ٱللّٰهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ',
                'opening_greeting' => "Assalamu'alaikum\nWarahmatullahi Wabarakatuh.",
                'opening_text' => "Dengan memohon\nrahmat dan ridha Allah SWT,\nkami mengundang Bapak/Ibu/Saudara/i\nuntuk berkenan menghadiri acara\npernikahan kami:",
                'groom_short_name' => 'Rizki',
                'groom_full_name' => 'Muhamad Rizki Septiawan',
                'groom_parent_info' => "Putra Pertama dari\nBapak Junaedi & Ibu Ririn Susanti",
                'bride_short_name' => 'Aurelia',
                'bride_full_name' => 'Aurelia Veronika',
                'bride_parent_info' => "Putri Pertama dari\nBapak Ardiansah & Ibu Via Veronika",
                'countdown_target_at' => '2026-12-09 10:00:00',
                'venue_name' => 'PONDOK YAPANZA',
                'venue_address' => 'Jl. Abdul Fatah, Cinangneng, Kec. Tenjolaya, Kabupaten Bogor, Jawa Barat 16620',
                'maps_url' => 'https://maps.app.goo.gl/WYD9mwWp517BSm466',
                'maps_embed_url' => 'https://maps.google.com/maps?q=Pondok%20Yapanza,%20Tenjolaya,%20Bogor&t=&z=15&ie=UTF8&iwloc=&output=embed',
                'gift_enabled' => true,
                'gift_title' => 'Wedding Gift',
                'gift_description' => 'Doa restu Anda merupakan karunia yang sangat berarti bagi kami. Namun jika memberi adalah ungkapan tanda kasih, Anda dapat memberi kado secara cashless.',
                'rsvp_enabled' => true,
                'rsvp_description' => 'Mohon bantu kami mempersiapkan segalanya lebih baik dengan mengisi form kehadiran di bawah ini:',
                'closing_title' => 'Terima Kasih',
                'closing_text' => "Merupakan suatu kebahagiaan dan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan do'a restu.",
                'closing_greeting' => "Wassalamu'alaikum Warahmatullahi Wabarakatuh",
                'closing_signature_label' => 'Kami yang berbahagia,',
            ]
        );

        if ($invitation->events()->count() === 0) {
            $invitation->events()->createMany([
                [
                    'title' => 'AKAD NIKAH',
                    'event_date_label' => 'Rabu, 09 Desember 2026',
                    'time_label' => '10:00 WIB - Selesai',
                    'location_label' => 'KUA Tenjolaya',
                    'sort_order' => 1,
                ],
                [
                    'title' => 'RESEPSI',
                    'event_date_label' => 'Sabtu, 12 Desember 2026',
                    'time_label' => '09:00 - 14:00 WIB',
                    'location_label' => null,
                    'sort_order' => 2,
                ],
            ]);
        }

        if ($invitation->coHosts()->count() === 0) {
            $invitation->coHosts()->createMany([
                [
                    'name' => 'Yudi Suseno, Bc.I.P., S.Pd., M.Si.',
                    'role_title' => 'Direktur Perawatan, Kesehatan dan Rehabilitas Direktorat Jenderal Pemasyarakatan Kementrian IMIPAS RI',
                    'sort_order' => 1,
                ],
                [
                    'name' => 'R. Budiman Priatna Kusumah, A.Md.I.P., S.H., M.H.',
                    'role_title' => 'Kepala Lapas Kelas II A Bogor',
                    'sort_order' => 2,
                ],
                [
                    'name' => 'Keluarga Besar Lapas Kelas II A Bogor',
                    'role_title' => null,
                    'sort_order' => 3,
                ],
                [
                    'name' => 'Alumni Fisika IPB 53',
                    'role_title' => null,
                    'sort_order' => 4,
                ],
                [
                    'name' => 'Moh. Suhandi',
                    'role_title' => 'Kepala Desa Cinangneng',
                    'sort_order' => 5,
                ],
                [
                    'name' => 'Syarifudin',
                    'role_title' => 'Ketua RT 019 Kp. Cikalancing',
                    'sort_order' => 6,
                ],
                [
                    'name' => 'Dede Tabyani',
                    'role_title' => 'Tokoh Agama',
                    'sort_order' => 7,
                ],
                [
                    'name' => 'M. Asep Sopian Sidik',
                    'role_title' => 'Tokoh Agama',
                    'sort_order' => 8,
                ],
            ]);
        }

        if ($invitation->bankAccounts()->count() === 0) {
            $invitation->bankAccounts()->createMany([
                [
                    'bank_name' => 'BCA',
                    'account_number' => '1640915184',
                    'account_holder' => 'Aurelia Veronika',
                    'logo_path' => 'https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg',
                    'sort_order' => 1,
                ],
                [
                    'bank_name' => 'BCA',
                    'account_number' => '5530831878',
                    'account_holder' => 'Muhamad Rizki Septiawan',
                    'logo_path' => 'https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg',
                    'sort_order' => 2,
                ],
                [
                    'bank_name' => 'BCA Syariah',
                    'account_number' => '8880003283',
                    'account_holder' => 'Muhamad Rizki Septiawan',
                    'logo_path' => 'https://commons.wikimedia.org/wiki/Special:FilePath/BCA_Syariah.svg',
                    'sort_order' => 3,
                ],
            ]);
        }

        if ($invitation->guests()->count() === 0) {
            $invitation->guests()->createMany([
                ['name' => 'Bapak Budi Santoso & Keluarga', 'phone' => '6281234567890', 'group_label' => 'Keluarga', 'is_sent' => true],
                ['name' => 'Siti Rahmawati', 'phone' => '6285678901234', 'group_label' => 'Alumni Fisika IPB 53', 'is_sent' => false],
                ['name' => 'Rekan-rekan Lapas Kelas II A Bogor', 'phone' => null, 'group_label' => 'Kantor', 'is_sent' => false],
            ]);
        }

        if ($invitation->rsvps()->count() === 0) {
            $invitation->rsvps()->createMany([
                [
                    'guest_name' => 'Bapak Budi Santoso',
                    'attendance' => AttendanceStatus::Hadir,
                    'wish_text' => 'Barakallahu lakuma wa baraka alaikuma wa jamaa bainakuma fi khair. Semoga menjadi keluarga sakinah mawaddah warahmah.',
                    'is_visible' => true,
                ],
                [
                    'guest_name' => 'Siti Rahmawati',
                    'attendance' => AttendanceStatus::Hadir,
                    'wish_text' => 'Selamat menempuh hidup baru Rizki & Aurelia! Semoga lancar sampai hari H dan langgeng selalu.',
                    'is_visible' => true,
                ],
            ]);
        }
    }
}
