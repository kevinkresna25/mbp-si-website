<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_beranda_shows_masjid_name(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Masjid Bukit Palma');
        $response->assertSee('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197');
        $response->assertSee('lang="id"', false);
        $response->assertSee('<title>Masjid Bukit Palma</title>', false);
    }

    public function test_profil_shows_facts(): void
    {
        $response = $this->get('/profil');

        $response->assertOk();
        $response->assertSee('2008');
        $response->assertSee('720');
        $response->assertSee('350');
        $response->assertSee('Hibah dari Citraland');
        $response->assertSee('<title>Profil — Masjid Bukit Palma</title>', false);
    }

    public function test_navigation_uses_wire_navigate(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('href="'.route('profil').'"', false);
        $response->assertSee('wire:navigate', false);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('profil'), '/').'")(?=[^>]*wire:navigate)[^>]*>/',
            $response->getContent(),
        );
    }

    public function test_active_navigation_link_marks_current_page(): void
    {
        $beranda = $this->get('/');
        $beranda->assertOk();
        $this->assertSame(1, substr_count($beranda->getContent(), 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('beranda'), '/').'")(?=[^>]*aria-current="page")[^>]*>/',
            $beranda->getContent(),
        );

        $profil = $this->get('/profil');
        $profil->assertOk();
        $this->assertSame(1, substr_count($profil->getContent(), 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('profil'), '/').'")(?=[^>]*aria-current="page")[^>]*>/',
            $profil->getContent(),
        );
    }
}
