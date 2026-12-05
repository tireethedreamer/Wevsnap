<?php

namespace Tests\Feature;

use App\Enums\TahapProgresPublik;
use App\Models\Booking;
use App\Models\PaketLayanan;
use App\Models\Penugasan;
use App\Models\Proyek;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CekProgresControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_code_returns_only_public_booking_and_aggregated_progress(): void
    {
        $booking = $this->approvedBooking();
        $project = $booking->proyek()->create([
            'nama_proyek' => 'PRIVATE_PROJECT_NAME',
            'brief' => 'PRIVATE_PROJECT_BRIEF',
            'keluaran_video' => 'PRIVATE_PROJECT_OUTPUT',
            'status_proyek' => 'berjalan',
            'catatan' => 'PRIVATE_PROJECT_NOTE',
        ]);
        $editor = User::factory()->create(['name' => 'PRIVATE_EDITOR_NAME', 'email' => 'private-editor@example.test']);
        $finishedTask = $this->task($project, $editor, 'selesai', 100);
        $activeTask = $this->task($project, $editor, 'dikerjakan', 40);
        $finishedTask->hasil()->create([
            'tautan_hasil' => 'https://drive.google.test/private-finished',
            'status_pengiriman' => 'terkirim',
            'waktu_pencatatan' => now(),
        ]);
        $activeTask->hasil()->create([
            'tautan_hasil' => 'https://drive.google.test/private-ready',
            'status_pengiriman' => 'siap_dikirim',
            'waktu_pencatatan' => now(),
        ]);
        $finishedTask->hasil()->create([
            'tautan_hasil' => 'javascript:alert(1)',
            'status_pengiriman' => 'terkirim',
            'waktu_pencatatan' => now(),
        ]);
        $activeTask->progres()->create([
            'waktu_pembaruan' => now(),
            'status_baru' => 'dikerjakan',
            'persentase_progres' => 40,
            'catatan' => 'PRIVATE_PROGRESS_NOTE',
        ]);

        $response = $this->post(route('cek-progres.cek'), ['kode_booking' => 'wvs abcd efgh']);

        $response->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-progress-kind="found"', false)
            ->assertSee('Paket Progres Uji')
            ->assertSee('Pengerjaan proyek')
            ->assertSee('Rata-rata progres tugas: 70%.')
            ->assertSee('Penyerahan hasil')
            ->assertSee('Dikerjakan');
        $response->assertSee('href="https://drive.google.test/private-finished"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);
        $this->assertSame(2, substr_count((string) $response->getContent(), 'customer-progress-stage-current'));

        foreach ([
            'WVS-ABCD-EFGH',
            'PRIVATE_CLIENT_NAME',
            '6281234567890',
            'PRIVATE_EVENT',
            'PRIVATE_LOCATION',
            'PRIVATE_BOOKING_NOTE',
            'PRIVATE_PROJECT_NAME',
            'PRIVATE_PROJECT_BRIEF',
            'PRIVATE_PROJECT_OUTPUT',
            'PRIVATE_PROJECT_NOTE',
            'PRIVATE_TASK_NAME',
            'PRIVATE_TASK_DESCRIPTION',
            'PRIVATE_EDITOR_NAME',
            'PRIVATE_PROGRESS_NOTE',
            'https://drive.google.test/private-ready',
            'javascript:alert(1)',
        ] as $privateValue) {
            $response->assertDontSee($privateValue);
        }
    }

    public function test_booking_without_project_shows_booking_stage_and_remaining_stages_as_not_started(): void
    {
        $booking = $this->approvedBooking();

        $response = $this->post(route('cek-progres.cek'), ['kode_booking' => $booking->kode_booking]);

        $response
            ->assertOk()
            ->assertSee('Paket Progres Uji')
            ->assertSee('data-progress-kind="found"', false)
            ->assertSee('Booking diterima')
            ->assertSee('Sesi foto/video')
            ->assertSee('Editing')
            ->assertSee('Penyerahan hasil')
            ->assertSee('Belum ada penugasan pada tahap ini.')
            ->assertDontSee('PRIVATE_CLIENT_NAME')
            ->assertDontSee('6281234567890');
        $this->assertSame(1, substr_count((string) $response->getContent(), 'customer-progress-stage-complete'));
    }

    public function test_all_completed_tasks_and_delivered_results_show_completed_stages(): void
    {
        $booking = $this->approvedBooking();
        $project = $booking->proyek()->create([
            'nama_proyek' => 'PRIVATE_PROJECT_NAME',
            'status_proyek' => 'selesai',
        ]);
        $editor = User::factory()->create();
        $task = $this->task($project, $editor, 'selesai', 100, TahapProgresPublik::Editing);
        $task->hasil()->create([
            'tautan_hasil' => 'https://drive.google.test/private-delivered',
            'status_pengiriman' => 'terkirim',
            'waktu_pencatatan' => now(),
        ]);

        $response = $this->post(route('cek-progres.cek'), ['kode_booking' => $booking->kode_booking]);

        $response->assertOk()
            ->assertSee('Booking diterima')
            ->assertSee('Sesi foto/video')
            ->assertSee('Editing')
            ->assertSee('Penyerahan hasil');
        $this->assertSame(3, substr_count((string) $response->getContent(), 'customer-progress-stage-complete'));
    }

    public function test_unknown_and_malformed_codes_return_the_same_generic_not_found_page(): void
    {
        $unknown = $this->post(route('cek-progres.cek'), ['kode_booking' => 'WVS-AAAA-BBBB']);
        $malformed = $this->post(route('cek-progres.cek'), ['kode_booking' => 'tidak cocok']);

        $unknown->assertNotFound()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-progress-kind="not-found"', false)
            ->assertSee('Kode booking tidak ditemukan atau belum dapat diverifikasi.');
        $malformed->assertNotFound()
            ->assertSee('data-progress-kind="not-found"', false)
            ->assertSee('Kode booking tidak ditemukan atau belum dapat diverifikasi.');
    }

    public function test_missing_and_oversized_codes_return_validation_errors(): void
    {
        $this->postJson(route('cek-progres.cek'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kode_booking');

        $this->postJson(route('cek-progres.cek'), ['kode_booking' => str_repeat('A', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kode_booking');
    }

    public function test_public_lookup_is_limited_after_five_attempts_per_minute(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('cek-progres.cek'), ['kode_booking' => 'WVS-AAAA-BBBB'])
                ->assertNotFound();
        }

        $this->post(route('cek-progres.cek'), ['kode_booking' => 'WVS-AAAA-BBBB'])
            ->assertStatus(429);
    }

    private function approvedBooking(): Booking
    {
        $package = PaketLayanan::create([
            'nama_paket' => 'Paket Progres Uji',
            'deskripsi' => '[TEST] Paket',
            'harga' => '0.00',
            'durasi_jam' => 0,
            'aktif' => true,
        ]);
        $booking = app(BookingService::class)->ajukan([
            'nama' => 'PRIVATE_CLIENT_NAME',
            'nomor_whatsapp' => '6281234567890',
            'jenis_acara' => 'PRIVATE_EVENT',
            'paket_layanan_id' => $package->id,
            'tanggal_diminta' => now('Asia/Jakarta')->addDays(10)->toDateString(),
            'lokasi' => 'PRIVATE_LOCATION',
            'catatan' => 'PRIVATE_BOOKING_NOTE',
        ]);

        $booking->update([
            'kode_booking' => 'WVS-ABCD-EFGH',
            'status_booking' => 'disetujui',
        ]);

        return $booking->refresh();
    }

    private function task(
        Proyek $project,
        User $editor,
        string $status,
        int $percentage,
        ?TahapProgresPublik $phase = null,
    ): Penugasan {
        return $project->penugasan()->create([
            'pengguna_id' => $editor->id,
            'nama_tugas' => 'PRIVATE_TASK_NAME',
            'deskripsi' => 'PRIVATE_TASK_DESCRIPTION',
            'deadline' => now()->addDays(3),
            'status_pekerjaan' => $status,
            'persentase_progres' => $percentage,
            'tahap_publik' => $phase,
        ]);
    }
}
