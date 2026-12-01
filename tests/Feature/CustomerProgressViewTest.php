<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PaketLayanan;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CustomerProgressViewTest extends TestCase
{
    public function test_public_form_uses_post_csrf_and_existing_navigation_without_database(): void
    {
        $this->get(route('cek-progres.form'))->assertOk()
            ->assertSee('name="kode_booking"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.route('cek-progres.cek').'"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('name="nomor_whatsapp"', false)
            ->assertSee('Cek progres setelah memasukkan data')
            ->assertSee('href="'.route('beranda').'"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_old_code_and_field_errors_are_escaped(): void
    {
        app('request')->setLaravelSession(app('session')->driver());
        session()->flashInput(['kode_booking' => '<script>simulasi</script>']);
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['kode_booking' => 'Kode <tidak valid>.']));
        $html = view('pelanggan.cek-progres.form', compact('errors'))->render();
        $this->assertStringContainsString('value="&lt;script&gt;simulasi&lt;/script&gt;"', $html);
        $this->assertStringContainsString('Kode &lt;tidak valid&gt;.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
    }

    public function test_result_shows_only_supplied_booking_fields_and_keeps_progress_separate(): void
    {
        $booking = new Booking(['kode_booking' => 'UI-SIMULASI', 'tanggal_diminta' => '2026-12-20', 'status_booking' => 'disetujui', 'lokasi' => 'ALAMAT-PRIVAT', 'catatan' => 'CATATAN-INTERNAL']);
        $booking->setRelation('paket', new PaketLayanan(['nama_paket' => 'Paket <simulasi>']));
        $html = view('pelanggan.cek-progres.form', compact('booking'))->render();
        $this->assertStringContainsString('data-progress-kind="found"', $html);
        $this->assertStringContainsString('Paket &lt;simulasi&gt;', $html);
        $this->assertStringContainsString('20 Desember 2026', $html);
        $this->assertStringContainsString('Disetujui', $html);
        $this->assertStringContainsString('Data progres pengerjaan belum tersedia.', $html);
        $this->assertStringNotContainsString('ALAMAT-PRIVAT', $html);
        $this->assertStringNotContainsString('CATATAN-INTERNAL', $html);
        $this->assertStringNotContainsString('customer-progress-stage-complete', $html);
        $this->assertStringNotContainsString('role="progressbar"', $html);
    }

    public function test_missing_relations_and_unknown_status_do_not_query_or_invent_values(): void
    {
        $booking = new Booking;
        $booking->setRawAttributes(['status_booking' => 'status_tak_dikenal']);
        $html = view('pelanggan.cek-progres.form', compact('booking'))->render();
        $this->assertStringContainsString('Data paket belum tersedia', $html);
        $this->assertStringContainsString('Tanggal belum tersedia', $html);
        $this->assertStringContainsString('Status belum tersedia', $html);
        $this->assertStringNotContainsString('status_tak_dikenal', $html);
    }

    public function test_timeline_requires_supplied_public_stages_and_never_assumes_completion(): void
    {
        $tahapan = [
            ['judul' => 'Tahap <simulasi>', 'status_pekerjaan' => 'selesai', 'keterangan' => '<script>uji</script>'],
            ['judul' => 'Tahap berikutnya', 'status_pekerjaan' => 'dikerjakan'],
            ['judul' => 'Tahap tanpa status'],
        ];
        $html = view('components.pelanggan.progress.timeline', compact('tahapan'))->render();
        $this->assertStringContainsString('Tahap &lt;simulasi&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;uji&lt;/script&gt;', $html);
        $this->assertStringContainsString('aria-current="step"', $html);
        $this->assertSame(1, substr_count($html, 'customer-progress-stage-complete'));
        $this->assertStringContainsString('Status belum tersedia', $html);
    }

    public function test_not_found_is_generic_and_current_post_returns_501(): void
    {
        $html = view('pelanggan.cek-progres.form', ['pencarianDilakukan' => true])->render();
        $this->assertStringContainsString('data-progress-kind="not-found"', $html);
        $this->assertStringContainsString('Kode booking tidak ditemukan atau belum dapat diverifikasi.', $html);
        $this->post(route('cek-progres.cek'), ['kode_booking' => 'UI-SIMULASI'])->assertStatus(501);
    }
}
