<?php

namespace Tests\Feature;

use Database\Seeders\PaketLayananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaketLayananSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_paket_demo(): void
    {
        $this->seed(PaketLayananSeeder::class);

        $this->assertDatabaseCount('paket_layanan', 3);
        $this->assertDatabaseHas('paket_layanan', [
            'nama_paket' => 'Emerald Moment',
            'aktif' => true,
        ]);
    }
}
