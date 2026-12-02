<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PaketLayanan;
use App\Models\User;
use App\Services\BookingService;
use App\Services\KodeBookingGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApprovalCodeTest extends TestCase
{
    use RefreshDatabase;

    private function booking(): Booking
    {
        $paket = PaketLayanan::firstOrCreate(['nama_paket' => '[DEMO] Approval test'], ['harga' => 0, 'durasi_jam' => 0, 'aktif' => true]);

        return app(BookingService::class)->ajukan([
            'nama' => '[DEMO] Pelanggan', 'nomor_whatsapp' => '6281234567890', 'jenis_acara' => '[DEMO] Acara',
            'paket_layanan_id' => $paket->id, 'tanggal_diminta' => now()->addDays(10)->toDateString(), 'lokasi' => '[DEMO] Lokasi',
        ]);
    }

    private function schedule(int $days = 10): array
    {
        return ['tanggal_final' => now()->addDays($days)->toDateString(), 'waktu_mulai' => '09:00', 'waktu_selesai' => '12:00', 'konfirmasi_manual' => 1];
    }

    public function test_owner_and_admin_generate_different_codes_only_on_acceptance_and_can_copy_from_details(): void
    {
        $codes = [];
        foreach (['owner', 'admin'] as $index => $role) {
            $booking = $this->booking();
            $this->assertNull($booking->kode_booking);
            $this->actingAs(User::factory()->create(['role' => $role, 'aktif' => true]));
            $this->get('/tim/booking/'.$booking->id)->assertOk()->assertDontSee('id="admin-booking-code"', false);
            $response = $this->post('/tim/booking/'.$booking->id.'/terima', $this->schedule(10 + $index));
            $code = $booking->fresh()->kode_booking;
            $this->assertMatchesRegularExpression('/^WVS-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code);
            $response->assertOk()->assertSee('data-kode-booking="'.$code.'"', false);
            $this->get('/tim/booking/'.$booking->id)->assertOk()->assertSee($code)->assertSee('Salin kode booking')->assertSee('https://wa.me/6281234567890', false);
            $this->postJson('/tim/booking/'.$booking->id.'/terima', $this->schedule(10 + $index))->assertConflict();
            $this->assertSame($code, $booking->fresh()->kode_booking);
            $codes[] = $code;
        }
        $this->assertCount(2, array_unique($codes));
    }

    public function test_alternative_rejection_and_invalid_approval_never_generate_a_code(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'aktif' => true]));
        $booking = $this->booking();
        $this->postJson('/tim/booking/'.$booking->id.'/terima', [])->assertUnprocessable();
        $this->assertNull($booking->fresh()->kode_booking);
        $this->post('/tim/booking/'.$booking->id.'/alternatif', ['tanggal_alternatif' => now()->addDays(12)->toDateString()])->assertRedirect();
        $this->assertNull($booking->fresh()->kode_booking);
        $this->post('/tim/booking/'.$booking->id.'/tolak', ['alasan_penolakan' => 'Tidak dapat memenuhi permintaan'])->assertOk();
        $this->assertNull($booking->fresh()->kode_booking);
    }

    public function test_existing_codes_are_preserved_when_legacy_pending_booking_is_approved(): void
    {
        $booking = $this->booking();
        $booking->update(['kode_booking' => 'WVS-ABCD-EFGH']);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'aktif' => true]));
        $this->post('/tim/booking/'.$booking->id.'/terima', $this->schedule())->assertOk();
        $this->assertSame('WVS-ABCD-EFGH', $booking->fresh()->kode_booking);
    }

    public function test_code_generation_failure_rolls_back_schedule_and_approval(): void
    {
        $booking = $this->booking();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'aktif' => true]));
        $this->mock(KodeBookingGenerator::class)->shouldReceive('buat')->once()->andThrow(new \RuntimeException('Simulasi generator gagal'));
        $this->withoutExceptionHandling();
        try {
            $this->post('/tim/booking/'.$booking->id.'/terima', $this->schedule());
            $this->fail('Expected generator failure.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi generator gagal', $e->getMessage());
        }
        $this->assertDatabaseCount('jadwal', 0);
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'kode_booking' => null, 'status_booking' => 'menunggu_konfirmasi']);
    }

    public function test_duplicate_code_constraint_rolls_back_second_approval(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'aktif' => true]));
        $first = $this->booking();
        $this->post('/tim/booking/'.$first->id.'/terima', $this->schedule())->assertOk();
        $second = $this->booking();
        $this->mock(KodeBookingGenerator::class)->shouldReceive('buat')->once()->andReturn($first->fresh()->kode_booking);
        $this->postJson('/tim/booking/'.$second->id.'/terima', $this->schedule(11))->assertConflict();
        $this->assertDatabaseCount('jadwal', 1);
        $this->assertDatabaseHas('booking', ['id' => $second->id, 'kode_booking' => null, 'status_booking' => 'menunggu_konfirmasi']);
    }
}
