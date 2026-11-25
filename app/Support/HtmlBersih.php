<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class HtmlBersih
{
    private const int MAX_INPUT_LENGTH = 200_000;

    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * Membersihkan HTML dari input pengurus memakai allowlist elemen dan skema tautan aman.
     */
    public static function dari(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return self::sanitizer()->sanitize($html);
    }

    /**
     * Menentukan apakah HTML tidak memiliki teks terbaca sesudah dibersihkan.
     */
    public static function kosong(?string $html): bool
    {
        $bersih = self::dari($html);
        if ($bersih === '') {
            return true;
        }

        $teks = html_entity_decode(strip_tags($bersih), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $tanpaSpasi = preg_replace('/[\p{Z}\s]+/u', '', $teks);

        return ($tanpaSpasi ?? '') === '';
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer !== null) {
            return self::$sanitizer;
        }

        $konfig = (new HtmlSanitizerConfig)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks(false)
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank')
            ->withMaxInputLength(self::MAX_INPUT_LENGTH);

        return self::$sanitizer = new HtmlSanitizer($konfig);
    }
}
