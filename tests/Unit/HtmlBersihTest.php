<?php

namespace Tests\Unit;

use App\Support\HtmlBersih;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlBersihTest extends TestCase
{
    public function test_elemen_yang_diizinkan_dipertahankan_dan_tautan_diberi_atribut_keamanan(): void
    {
        $masukan = '<h2>Judul</h2>'
            .'<h3>Subjudul</h3>'
            .'<p>Paragraf <strong>tebal</strong>, <b>b</b>, <em>miring</em>, <i>i</i>, <u>u</u>, <s>s</s>.<br>Baris baru.</p>'
            .'<ul><li>Satu</li></ul>'
            .'<ol><li>Dua</li></ol>'
            .'<blockquote><p>Kutipan</p></blockquote>'
            .'<p>'
            .'<a href="https://example.com/info" target="_self" rel="opener" class="btn">HTTPS</a> '
            .'<a href="http://example.com/berita">HTTP</a> '
            .'<a href="mailto:takmir@example.test">Email</a> '
            .'<a href="tel:+628123456789">Tel</a>'
            .'</p>';

        $hasil = HtmlBersih::dari($masukan);

        $this->assertStringContainsString('<h2>Judul</h2>', $hasil);
        $this->assertStringContainsString('<h3>Subjudul</h3>', $hasil);
        $this->assertStringContainsString('<strong>tebal</strong>', $hasil);
        $this->assertStringContainsString('<b>b</b>', $hasil);
        $this->assertStringContainsString('<em>miring</em>', $hasil);
        $this->assertStringContainsString('<i>i</i>', $hasil);
        $this->assertStringContainsString('<u>u</u>', $hasil);
        $this->assertStringContainsString('<s>s</s>', $hasil);
        $this->assertStringContainsString('<br />', $hasil);
        $this->assertStringContainsString('<ul><li>Satu</li></ul>', $hasil);
        $this->assertStringContainsString('<ol><li>Dua</li></ol>', $hasil);
        $this->assertStringContainsString('<blockquote><p>Kutipan</p></blockquote>', $hasil);

        $this->assertStringContainsString('href="https://example.com/info"', $hasil);
        $this->assertStringContainsString('href="http://example.com/berita"', $hasil);
        $this->assertStringContainsString('href="mailto:takmir&#64;example.test"', $hasil);
        $this->assertStringContainsString('href="tel:&#43;628123456789"', $hasil);
        $this->assertStringNotContainsString('class="btn"', $hasil);
        $this->assertStringNotContainsString('target="_self"', $hasil);
        $this->assertStringNotContainsString('rel="opener"', $hasil);
        $this->assertSame(4, substr_count($hasil, 'rel="noopener noreferrer"'));
        $this->assertSame(4, substr_count($hasil, 'target="_blank"'));
    }

    public function test_xss_elemen_lain_atribut_lain_dan_tautan_relatif_dibuang(): void
    {
        $masukan = '<p onclick="alert(1)" onerror="alert(2)" style="color:red" class="x" id="y" data-x="1">Aman</p>'
            .'<script>alert(1)</script>'
            .'<iframe src="https://evil.test"></iframe>'
            .'<img src="https://evil.test/x.png" onerror="alert(3)" />'
            .'<svg onload="alert(4)"><script>alert(5)</script></svg>'
            .'<style>body{display:none}</style>'
            .'<h1>Judul Besar</h1>'
            .'<div>Blok</div>'
            .'<span>Rentang</span>'
            .'<a href="javascript:alert(6)">JS</a>'
            .'<a href="JAVASCRIPT:alert(7)">JS Kapital</a>'
            .'<a href="data:text/html,xss">Data</a>'
            .'<a href="/profil">Relatif Slash</a>'
            .'<a href="kabar">Relatif Kata</a>'
            .'<a href="//evil.test/jalan">Protocol Relative</a>';

        $hasil = HtmlBersih::dari($masukan);

        $this->assertStringContainsString('<p>Aman</p>', $hasil);
        $this->assertStringNotContainsString('<script', $hasil);
        $this->assertStringNotContainsString('alert(', $hasil);
        $this->assertStringNotContainsString('onerror', $hasil);
        $this->assertStringNotContainsString('onclick', $hasil);
        $this->assertStringNotContainsString('onload', $hasil);
        $this->assertStringNotContainsString('javascript:', strtolower($hasil));
        $this->assertStringNotContainsString('data:', strtolower($hasil));
        $this->assertStringNotContainsString('<iframe', $hasil);
        $this->assertStringNotContainsString('<img', $hasil);
        $this->assertStringNotContainsString('<svg', $hasil);
        $this->assertStringNotContainsString('<style', $hasil);
        $this->assertStringNotContainsString('style=', $hasil);
        $this->assertStringNotContainsString('class=', $hasil);
        $this->assertStringNotContainsString('id=', $hasil);
        $this->assertStringNotContainsString('data-x=', $hasil);
        $this->assertStringNotContainsString('<h1>', $hasil);
        $this->assertStringNotContainsString('<div>', $hasil);
        $this->assertStringNotContainsString('<span>', $hasil);
        $this->assertStringNotContainsString('href=', $hasil);
    }

    public function test_null_dan_batas_max_input_length_200000(): void
    {
        $this->assertSame('', HtmlBersih::dari(null));
        $this->assertSame('', HtmlBersih::dari(''));

        // Lebih panjang dari bawaan Symfony (20.000), masih di bawah 200.000: tetap utuh.
        $teksPanjang = str_repeat('a', 50_000);
        $hasilPanjang = HtmlBersih::dari('<p>'.$teksPanjang.'</p>');
        $this->assertSame('<p>'.$teksPanjang.'</p>', $hasilPanjang);

        // Di atas 200.000 karakter dipotong hingga 200.000 sebelum sanitasi.
        $terlaluPanjang = '<p>'.str_repeat('b', 205_000).'</p>';
        $hasilDipotong = HtmlBersih::dari($terlaluPanjang);
        $this->assertLessThanOrEqual(200_010, strlen($hasilDipotong));
        $this->assertGreaterThan(190_000, strlen($hasilDipotong));
    }

    #[DataProvider('kosongProvider')]
    public function test_kosong(?string $html, bool $expected): void
    {
        $this->assertSame($expected, HtmlBersih::kosong($html));
    }

    /**
     * @return array<string, array{?string, bool}>
     */
    public static function kosongProvider(): array
    {
        return [
            'null' => [null, true],
            'string kosong' => ['', true],
            'spasi saja' => ['   ', true],
            'paragraf kosong' => ['<p></p>', true],
            'paragraf br' => ['<p><br></p>', true],
            'paragraf nbsp entitas' => ['<p>&nbsp;</p>', true],
            'paragraf nbsp unicode' => ["<p>\u{00A0}</p>", true],
            'daftar kosong' => ['<ul><li> </li></ul>', true],
            'hanya script' => ['<script>alert(1)</script>', true],
            'hanya iframe' => ['<iframe src="https://evil.test"></iframe>', true],
            'paragraf teks' => ['<p>Assalamualaikum</p>', false],
            'angka nol' => ['<p>0</p>', false],
            'judul saja' => ['<h2>Pengumuman</h2>', false],
            'teks polos' => ['Kajian rutin pekan ini libur.', false],
        ];
    }
}
