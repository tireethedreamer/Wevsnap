<?php

namespace Tests\Feature;

use App\Enums\StatusBooking;
use App\Models\Booking;
use App\Models\PaketLayanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSubmitTest extends TestCase
{
    use RefreshDatabase;

    private function paket(bool $aktif = true): PaketLayanan
    {
        return PaketLayanan::create([
            'nama_paket' => 'Paket Uji '.uniqid(),
            'deskripsi' => '[DEMO] data uji',
            'harga' => 0,
            'durasi_jam' => 0,
            'aktif' => $aktif,
        ]);
    }

    private function dataValid(PaketLayanan $paket, array $override = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso',
            'nomor_whatsapp' => '081234567890',
            'jenis_acara' => 'Pernikahan',
            'paket_layanan_id' => $paket->id,
            'tanggal_diminta' => now('Asia/Jakarta')->addDays(14)->toDateString(),
            'lokasi' => 'Bandung',
            'catatan' => 'Mulai pukul 09.00',
        ], $override);
    }

    public function test_booking_valid_tersimpan_dengan_status_awal_dan_kode_unik(): void
    {
        $paket = $this->paket();

        $response = $this->post('/booking', $this->dataValid($paket));

        $response->assertRedirect(route('booking.terkirim'));
        $this->assertDatabaseCount('klien', 1);
        $this->assertDatabaseCount('booking', 1);

        $booking = Booking::with('klien')->firstOrFail();
        $this->assertSame(StatusBooking::MenungguKonfirmasi, $booking->status_booking);
        $this->assertSame($paket->id, $booking->paket_layanan_id);
        $this->assertSame('6281234567890', $booking->klien->nomor_whatsapp);
        $this->assertNull($booking->kode_booking);
        $response->assertSessionMissing('kode_booking')->assertSessionHas('booking_submitted', true);
    }

    public function test_nama_dan_jenis_acara_100_karakter_tetap_tersimpan(): void
    {
        $paket = $this->paket();
        $nama = str_repeat('A', 100);
        $jenisAcara = str_repeat('B', 100);

        $this->post('/booking', $this->dataValid($paket, [
            'nama' => $nama,
            'jenis_acara' => $jenisAcara,
        ]))->assertRedirect(route('booking.terkirim'));

        $this->assertDatabaseHas('klien', ['nama' => $nama]);
        $this->assertDatabaseHas('booking', ['jenis_acara' => $jenisAcara]);
    }

    public function test_nama_dan_jenis_acara_melebihi_kolom_ditolak_tanpa_menyimpan_data(): void
    {
        $paket = $this->paket();

        foreach (['nama', 'jenis_acara'] as $field) {
            $data = $this->dataValid($paket, [$field => str_repeat('A', 101)]);

            $this->post('/booking', $data)->assertSessionHasErrors($field);
            $this->postJson('/booking', $data)
                ->assertStatus(422)
                ->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseCount('klien', 0);
        $this->assertDatabaseCount('booking', 0);
    }

    public function test_dua_pengajuan_menunggu_konfirmasi_belum_memiliki_kode(): void
    {
        $paket = $this->paket();

        $this->post('/booking', $this->dataValid($paket));
        $this->post('/booking', $this->dataValid($paket, ['jenis_acara' => 'Wisuda']));

        $this->assertDatabaseCount('booking', 2);
        $this->assertSame(2, Booking::whereNull('kode_booking')->count());
    }

    public function test_nomor_whatsapp_dinormalisasi_dari_format_internasional(): void
    {
        $paket = $this->paket();

        $this->post('/booking', $this->dataValid($paket, ['nomor_whatsapp' => '+62 812-3456-7890']));

        $this->assertDatabaseHas('klien', ['nomor_whatsapp' => '6281234567890']);
    }

    public function test_catatan_boleh_kosong(): void
    {
        $paket = $this->paket();

        $this->post('/booking', $this->dataValid($paket, ['catatan' => '']))
            ->assertRedirect(route('booking.terkirim'));

        $this->assertNull(Booking::firstOrFail()->catatan);
    }

    public function test_data_kosong_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        $this->post('/booking', [])->assertSessionHasErrors([
            'nama', 'nomor_whatsapp', 'jenis_acara', 'paket_layanan_id', 'tanggal_diminta', 'lokasi',
        ]);

        $this->assertDatabaseCount('klien', 0);
        $this->assertDatabaseCount('booking', 0);
    }

    public function test_request_json_yang_gagal_validasi_mengembalikan_422(): void
    {
        $this->postJson('/booking', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama', 'nomor_whatsapp', 'paket_layanan_id', 'tanggal_diminta']);
    }

    public function test_paket_nonaktif_ditolak(): void
    {
        $paket = $this->paket(aktif: false);

        $this->post('/booking', $this->dataValid($paket))->assertSessionHasErrors('paket_layanan_id');

        $this->assertDatabaseCount('booking', 0);
    }

    public function test_paket_yang_tidak_ada_ditolak(): void
    {
        $paket = $this->paket();

        $this->post('/booking', $this->dataValid($paket, ['paket_layanan_id' => 99999]))
            ->assertSessionHasErrors('paket_layanan_id');
    }

    public function test_tanggal_yang_sudah_lewat_ditolak(): void
    {
        $paket = $this->paket();

        $this->post('/booking', $this->dataValid($paket, [
            'tanggal_diminta' => now('Asia/Jakarta')->subDay()->toDateString(),
        ]))->assertSessionHasErrors('tanggal_diminta');
    }

    public function test_nomor_whatsapp_tidak_valid_ditolak(): void
    {
        $paket = $this->paket();

        foreach (['12345', 'abc081234567890', '0212345678'] as $nomor) {
            $this->post('/booking', $this->dataValid($paket, ['nomor_whatsapp' => $nomor]))
                ->assertSessionHasErrors('nomor_whatsapp');
        }

        $this->assertDatabaseCount('booking', 0);
    }

    public function test_status_dan_kode_dari_input_pengguna_diabaikan(): void
    {
        $paket = $this->paket();

        $this->post('/booking', $this->dataValid($paket, [
            'status_booking' => 'disetujui',
            'kode_booking' => 'RETAS',
        ]));

        $booking = Booking::firstOrFail();
        $this->assertSame(StatusBooking::MenungguKonfirmasi, $booking->status_booking);
        $this->assertNotSame('RETAS', $booking->kode_booking);
    }

    public function test_terkirim_tanpa_kode_diarahkan_ke_form(): void
    {
        $this->get('/booking/terkirim')->assertRedirect(route('booking.create'));
    }

    public function test_ajax_berhasil_menampilkan_konfirmasi_tanpa_kode_dan_tanpa_redirect(): void
    {
        $this->postJson('/booking', $this->dataValid($this->paket()))
            ->assertCreated()->assertExactJson(['pengajuan_tersimpan' => true])
            ->assertSessionMissing('kode_booking');
        $this->assertNull(Booking::firstOrFail()->kode_booking);
    }

    public function test_konfirmasi_non_javascript_tidak_membocorkan_kode_dari_sesi_lama(): void
    {
        $this->withSession(['booking_submitted' => true, 'kode_booking' => 'WVS-TEST-0001'])
            ->get('/booking/terkirim')
            ->assertOk()
            ->assertSee('Permintaan berhasil dikirim')
            ->assertDontSee('WVS-TEST-0001')
            ->assertSessionMissing('booking_submitted');
        $this->get('/booking/terkirim')->assertRedirect(route('booking.create'));
    }
}
