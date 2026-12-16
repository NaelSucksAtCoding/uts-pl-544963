<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * API hanya boleh dipanggil dari browser di origin yang diizinkan, bukan dari situs mana pun.
 */
class CorsTest extends TestCase
{
    public function test_origin_frontend_yang_diizinkan_mendapat_header_cors(): void
    {
        config(['cors.allowed_origins' => ['http://localhost:5173']]);

        $this->getJson('/api/bookings', ['Origin' => 'http://localhost:5173'])
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }

    public function test_situs_lain_tidak_mendapat_header_cors(): void
    {
        config(['cors.allowed_origins' => ['http://localhost:5173']]);

        $izin = $this->getJson('/api/bookings', ['Origin' => 'https://situs-jahat.test'])
            ->headers->get('Access-Control-Allow-Origin');

        // Browser hanya mengizinkan kalau header ini sama dengan origin pemanggil atau "*".
        $this->assertNotContains($izin, ['https://situs-jahat.test', '*']);
    }

    public function test_bawaan_tidak_memakai_bintang(): void
    {
        $this->assertNotContains('*', config('cors.allowed_origins'));
    }
}
