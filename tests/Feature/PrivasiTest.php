<?php

namespace Tests\Feature;

use App\Filament\Pages\Dasbor\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PrivasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_kebijakan_privasi_menampilkan_teks_heading_h2_dan_tautan(): void
    {
        $this->assertSame(url('/privacy'), route('privasi'));
        $this->assertTrue(Route::has('privasi'));
        $this->assertTrue(Route::has('kontak'));
        $this->assertTrue(Route::has(Akun::getRouteName()));

        $response = $this->get(route('privasi'));

        $response->assertOk()
            ->assertSee('<title>Kebijakan Privasi — Masjid Bukit Palma</title>', false)
            ->assertSee('Kebijakan Privasi')
            ->assertSee('Berlaku sejak 25 November 2026');

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<h1\b[^>]*>\s*Kebijakan Privasi\s*<\/h1>/', $html);

        $daftarBagian = [
            'Data yang kami simpan',
            'Untuk apa',
            'Siapa yang bisa melihat',
            'Berapa lama',
            'Cookie',
            'Album foto',
            'Hak Anda',
        ];

        foreach ($daftarBagian as $judul) {
            $this->assertMatchesRegularExpression(
                '/<h2\b[^>]*>.*?'.preg_quote($judul, '/').'\s*<\/h2>/s',
                $html,
                "Judul bagian '{$judul}' harus berupa <h2>.",
            );
        }

        // Isi teks persis seperti rencana.
        $response
            ->assertSee('Saat Anda masuk dengan Google: nama, alamat email, tanda pengenal akun Google, dan foto profil.')
            ->assertSee('Dari Data Diri: nama, nomor WhatsApp, jenis kelamin, dan alamat; pengurus dapat mencatat data jamaah yang sama dari catatan masjid.')
            ->assertSee('Bila Anda mengirim Konfirmasi Donasi: nominal, tanggal, bukti transfer, dan catatan.')
            ->assertSee('Untuk menjaga keamanan sesi masuk, server mencatat alamat IP dan jenis peramban.')
            ->assertSee('Mengenali dan menghubungi jamaah, mencocokkan donasi, membalas pesan, dan menyusun laporan masjid. Laporan keuangan yang tampil untuk umum tidak memuat nama donatur.')
            ->assertSee('Hanya pengurus yang diberi tugas terkait. Kami tidak menjual atau membagikan data Anda kepada pihak lain. Website ini berjalan di layanan hosting, dan masuk memakai layanan Google.')
            ->assertSee('Pesan kontak dihapus otomatis sesudah 1 tahun. Data Diri disimpan selama Anda tercatat sebagai jamaah. Catatan keuangan, termasuk bukti donasi, disimpan sebagai arsip masjid.')
            ->assertSee('Kami hanya memakai cookie yang diperlukan agar Anda tetap masuk dan formulir aman, tanpa iklan dan pelacak. Pilihan tampilan terang atau gelap disimpan di peramban Anda.')
            ->assertSee('Tautan album di Galeri membuka Google Photos atau Google Drive, yang punya kebijakan privasi sendiri.');

        $mainCocok = [];
        $this->assertSame(1, preg_match('/<main\b[^>]*>(.*?)<\/main>/s', $html, $mainCocok));
        $mainHtml = $mainCocok[1];
        $teksMain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($mainHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        $this->assertStringContainsString('Bila Anda mengirim pesan lewat halaman Kontak: nama, kontak, dan isi pesan.', $teksMain);
        $this->assertStringContainsString('Bila ada foto Anda yang ingin diturunkan, sampaikan lewat halaman Kontak.', $teksMain);
        $this->assertStringContainsString('Anda bisa melihat dan mengubah Data Diri di halaman Akun Saya. Untuk meminta data dihapus, hubungi kami lewat halaman Kontak.', $teksMain);

        // Tautan halaman Kontak (3 kali) dan Akun Saya (1 kali) di dalam isi halaman.
        $this->assertSame(
            3,
            preg_match_all(
                '/<a\b(?=[^>]*href="'.preg_quote(route('kontak'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*halaman Kontak\s*<\/a>/',
                $mainHtml,
            ),
        );
        $this->assertSame(
            1,
            preg_match_all(
                '/<a\b(?=[^>]*href="'.preg_quote(Akun::getUrl(), '/').'")(?![^>]*wire:navigate)[^>]*>\s*Akun Saya\s*<\/a>/',
                $mainHtml,
            ),
        );
    }

    public function test_tautan_struktur_dan_privasi_tampil_di_kaki_halaman(): void
    {
        foreach ([route('beranda'), route('profil'), route('struktur'), route('privasi')] as $url) {
            $response = $this->get($url);
            $response->assertOk();

            $cocok = [];
            $this->assertSame(1, preg_match('/<footer\b[^>]*>(.*?)<\/footer>/s', $response->getContent(), $cocok));
            $footer = $cocok[1];

            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote(route('struktur'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Struktur Organisasi\s*<\/a>/',
                $footer,
            );
            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote(route('privasi'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Kebijakan Privasi\s*<\/a>/',
                $footer,
            );
        }
    }
}
