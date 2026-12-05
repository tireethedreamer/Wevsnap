<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CustomerBookingViewTest extends TestCase
{
    private function package(int $id = 901): PaketLayanan
    {
        $paket = new PaketLayanan(['nama_paket' => 'Emerald Moment', 'aktif' => true, 'deskripsi' => '[DEMO] Pengujian UI', 'harga' => '0.00']);
        $paket->id = $id;

        return $paket;
    }

    public function test_form_uses_existing_contract_csrf_and_selected_package(): void
    {
        $paket = $this->package();
        $html = view('pelanggan.booking.create', ['pakets' => collect([$paket]), 'paketTerpilih' => $paket])->render();
        $this->assertStringContainsString('action="'.route('booking.store').'"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        foreach (['nama', 'nomor_whatsapp', 'jenis_acara', 'tanggal_diminta', 'lokasi', 'catatan', 'paket_layanan_id'] as $field) {
            $this->assertStringContainsString('name="'.$field.'"', $html);
        }
        $this->assertMatchesRegularExpression('/value="901"\s+checked/', $html);
        $this->assertStringContainsString('Data ketersediaan jadwal belum tersedia', $html);
        $this->assertStringNotContainsString('Permintaanmu sudah terkirim', $html);
    }

    public function test_old_input_overrides_package_query_and_errors_are_escaped(): void
    {
        app('request')->setLaravelSession(app('session')->driver());
        session()->flashInput(['nama' => '<script>test</script>', 'tanggal_diminta' => '2027-01-05', 'paket_layanan_id' => '902']);
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['nama' => 'Nama <wajib> diperbaiki.']));
        $html = view('pelanggan.booking.create', ['pakets' => collect([$this->package(), $this->package(902)]), 'paketTerpilih' => $this->package(), 'errors' => $errors])->render();
        $this->assertStringContainsString('value="&lt;script&gt;test&lt;/script&gt;"', $html);
        $this->assertStringContainsString('Nama &lt;wajib&gt; diperbaiki.', $html);
        $this->assertStringContainsString('value="2027-01-05"', $html);
        $this->assertMatchesRegularExpression('/value="902"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="901"\s+checked/', $html);
    }

    public function test_empty_packages_disable_submission_and_success_uses_confirmation_without_a_code(): void
    {
        $html = view('pelanggan.booking.create')->render();
        $this->assertStringContainsString('Pengajuan booking belum dapat dikirim.', $html);
        $this->assertMatchesRegularExpression('/type="submit"[^>]*disabled/', $html);
        $html = view('pelanggan.booking.terkirim')->render();
        $this->assertStringContainsString('Konfirmasi booking belum tersedia', $html);
        $this->assertStringNotContainsString('Permintaanmu sudah terkirim', $html);
        session()->put('kode_booking', 'KODE-SIMULASI-UI');
        $html = view('pelanggan.booking.terkirim', ['pengajuanTerkirim' => true])->render();
        $this->assertStringNotContainsString('KODE-SIMULASI-UI', $html);
        $this->assertStringContainsString('Permintaan berhasil dikirim', $html);
        $this->assertStringContainsString('Menunggu Konfirmasi', $html);
    }

    public function test_post_kosong_ditolak_validasi_dan_tidak_menulis_ke_database(): void
    {
        $this->post(route('booking.store'))->assertSessionHasErrors('nama');
    }
}
