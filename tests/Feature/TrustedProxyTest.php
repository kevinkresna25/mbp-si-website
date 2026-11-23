<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    private const FORWARDED = [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'masjid.thelol.me',
        'X-Forwarded-Port' => '443',
    ];

    public function test_forwarded_headers_from_docker_network_are_trusted(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
            ->withHeaders(self::FORWARDED)
            ->get('/profil')
            ->assertOk()
            ->assertSee('href="https://masjid.thelol.me/profil"', false);
    }

    public function test_forwarded_headers_from_public_address_are_ignored(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->withHeaders(self::FORWARDED)
            ->get('/profil')
            ->assertOk()
            ->assertDontSee('https://masjid.thelol.me', false);
    }
}
