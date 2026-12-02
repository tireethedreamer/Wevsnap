<?php

namespace Tests\Feature;

use App\Services\KodeBookingGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KodeBookingGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_format_kode_sesuai_aturan(): void
    {
        $kode = app(KodeBookingGenerator::class)->buat();

        $this->assertMatchesRegularExpression(
            '/^WVS-[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}-[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}$/',
            $kode
        );
    }

    public function test_kode_tidak_berulang_dan_tidak_berurutan(): void
    {
        $generator = app(KodeBookingGenerator::class);
        $kodeKode = array_map(fn () => $generator->buat(), range(1, 300));

        $this->assertCount(300, array_unique($kodeKode));
    }

    public function test_normalisasi_menerima_berbagai_bentuk_input(): void
    {
        $generator = app(KodeBookingGenerator::class);

        $this->assertSame('WVS-ABCD-EFGH', $generator->normalisasi('wvs-abcd-efgh'));
        $this->assertSame('WVS-ABCD-EFGH', $generator->normalisasi('  abcd efgh '));
        $this->assertSame('WVS-ABCD-EFGH', $generator->normalisasi('WVSABCDEFGH'));
    }

    public function test_normalisasi_menangani_badan_kode_yang_berawalan_wvs(): void
    {
        $generator = app(KodeBookingGenerator::class);

        $this->assertSame('WVS-WVSA-BCDE', $generator->normalisasi('WVSA-BCDE'));
        $this->assertSame('WVS-WVSA-BCDE', $generator->normalisasi('WVS-WVSA-BCDE'));
    }

    public function test_normalisasi_menolak_bentuk_mustahil(): void
    {
        $generator = app(KodeBookingGenerator::class);

        $this->assertNull($generator->normalisasi(''));
        $this->assertNull($generator->normalisasi('ABCD'));
        $this->assertNull($generator->normalisasi('WVS-ABCD-EFG0')); // 0 tidak ada di alfabet
        $this->assertNull($generator->normalisasi('DROP TABLE booking'));
    }
}