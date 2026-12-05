<?php

namespace Tests\Feature;

use App\Enums\StatusBooking;
use App\Models\Booking;
use App\Models\Klien;
use App\Models\PaketLayanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamBookingInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_booking_appears_in_admin_inbox_and_dashboard_count(): void
    {
        $paket = $this->createPackage();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/booking', [
            'nama' => 'Pelanggan Uji Inbox',
            'nomor_whatsapp' => '081234567890',
            'jenis_acara' => 'Pernikahan',
            'paket_layanan_id' => $paket->id,
            'tanggal_diminta' => now('Asia/Jakarta')->addDays(14)->toDateString(),
            'lokasi' => 'Bandung',
            'catatan' => 'Catatan untuk admin',
        ])->assertRedirect(route('booking.terkirim'));

        $this->actingAs($admin)
            ->get(route('tim.bookings.index'))
            ->assertOk()
            ->assertSee('Pelanggan Uji Inbox')
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('href="'.route('tim.bookings.index').'"', false)
            ->assertSee(route('tim.bookings.show', Booking::firstOrFail()), false);

        $this->get(route('tim.dashboard'))
            ->assertOk()
            ->assertSee('data-stat="permintaan_baru"', false)
            ->assertSee('>1<', false);
    }

    public function test_inbox_only_lists_bookings_waiting_for_confirmation(): void
    {
        $paket = $this->createPackage();
        $pending = $this->createBooking($paket, 'Booking Menunggu', StatusBooking::MenungguKonfirmasi);
        $this->createBooking($paket, 'Booking Disetujui', StatusBooking::Disetujui);

        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->get(route('tim.bookings.index'))
            ->assertOk()
            ->assertSee($pending->klien->nama)
            ->assertDontSee('Booking Disetujui');
    }

    public function test_booking_detail_is_available_to_admin_and_shows_customer_contact(): void
    {
        $booking = $this->createBooking(
            $this->createPackage(),
            'Pelanggan Detail',
            StatusBooking::MenungguKonfirmasi
        );

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('tim.bookings.show', $booking))
            ->assertOk()
            ->assertViewIs('tim.bookings.show')
            ->assertSee('Pelanggan Detail')
            ->assertSee('Pernikahan')
            ->assertSee('6281234567890')
            ->assertSee('Bandung');
    }

    public function test_guests_and_editor_cannot_access_the_admin_booking_inbox(): void
    {
        $this->get(route('tim.bookings.index'))
            ->assertRedirect(route('tim.login'));

        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->get(route('tim.bookings.index'))
            ->assertForbidden();
    }

    private function createPackage(): PaketLayanan
    {
        return PaketLayanan::create([
            'nama_paket' => 'Paket Inbox Uji',
            'deskripsi' => '[DEMO] data uji',
            'harga' => 0,
            'durasi_jam' => 0,
            'aktif' => true,
        ]);
    }

    private function createBooking(
        PaketLayanan $paket,
        string $nama,
        StatusBooking $status
    ): Booking {
        $klien = Klien::create([
            'nama' => $nama,
            'nomor_whatsapp' => '6281234567890',
        ]);

        return Booking::create([
            'kode_booking' => 'WVS-'.str_pad((string) $klien->id, 4, '0', STR_PAD_LEFT).'-TEST',
            'klien_id' => $klien->id,
            'paket_layanan_id' => $paket->id,
            'tanggal_pengajuan' => now(),
            'jenis_acara' => 'Pernikahan',
            'tanggal_diminta' => now('Asia/Jakarta')->addDays(14)->toDateString(),
            'lokasi' => 'Bandung',
            'catatan' => 'Catatan untuk admin',
            'status_booking' => $status,
        ]);
    }
}
