<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_halaman_utama_mengarah_ke_kasir(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/kasir');
    }
}
