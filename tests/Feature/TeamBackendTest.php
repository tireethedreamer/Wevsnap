<?php

namespace Tests\Feature;

use App\Enums\TahapProgresPublik;
use App\Models\Booking;
use App\Models\HasilPekerjaan;
use App\Models\Jadwal;
use App\Models\PaketLayanan;
use App\Models\Penugasan;
use App\Models\Proyek;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamBackendTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin', bool $active = true): User
    {
        return User::factory()->create(['role' => $role, 'aktif' => $active]);
    }

    private function booking(): Booking
    {
        $paket = PaketLayanan::firstOrCreate(['nama_paket' => '[DEMO] Team Test'], ['harga' => 0, 'durasi_jam' => 0, 'aktif' => true]);

        return app(BookingService::class)->ajukan([
            'nama' => '[DEMO] Pelanggan', 'nomor_whatsapp' => '6281234567890', 'jenis_acara' => '[DEMO] Acara',
            'paket_layanan_id' => $paket->id, 'tanggal_diminta' => now('Asia/Jakarta')->addDays(5)->toDateString(), 'lokasi' => '[DEMO] Lokasi',
        ]);
    }

    private function scheduleData(): array
    {
        return ['tanggal_final' => now('Asia/Jakarta')->addDays(5)->toDateString(), 'waktu_mulai' => '09:00', 'waktu_selesai' => '12:00', 'konfirmasi_manual' => '1'];
    }

    private function project(): Proyek
    {
        $booking = $this->booking();
        $booking->update(['status_booking' => 'disetujui']);
        $booking->jadwal()->create($this->scheduleData() + ['lokasi' => '[DEMO] Lokasi']);

        return $booking->proyek()->create(['nama_proyek' => '[DEMO] Proyek', 'brief' => 'Brief tersimpan', 'status_proyek' => 'berjalan']);
    }

    private function task(User $editor, ?Proyek $project = null): Penugasan
    {
        return ($project ?? $this->project())->penugasan()->create([
            'nama_tugas' => '[DEMO] Tugas', 'pengguna_id' => $editor->id,
            'deadline' => now('Asia/Jakarta')->addDays(7), 'status_pekerjaan' => 'belum_dikerjakan', 'persentase_progres' => 0,
        ]);
    }

    public function test_login_uses_database_role_ignores_browser_role_and_logout_invalidates_session(): void
    {
        $editor = $this->user('editor');
        $this->get('/tim/login')->assertOk()->assertSee('name="email"', false);
        $this->post('/tim/login', ['email' => $editor->email, 'password' => 'password', 'role' => 'owner'])->assertRedirect('/tim');
        $this->assertAuthenticatedAs($editor);
        $this->get('/tim')->assertOk()->assertSee('Dashboard Editor');
        $this->get('/tim/booking')->assertForbidden();
        $this->post('/tim/logout')->assertRedirect('/tim/login');
        $this->assertGuest();
        $this->get('/tim')->assertRedirect('/tim/login');
    }

    public function test_invalid_and_inactive_accounts_cannot_login_and_failed_attempts_are_limited(): void
    {
        $user = $this->user('owner', false);
        $this->postJson('/tim/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
        $this->assertGuest();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/tim/login', ['email' => 'missing@example.test', 'password' => 'invalid'])->assertUnprocessable();
        }
        $this->postJson('/tim/login', ['email' => 'missing@example.test', 'password' => 'invalid'])->assertStatus(429);
    }

    public function test_internal_routes_require_authentication_and_recheck_account_activation(): void
    {
        foreach (['/tim', '/tim/booking', '/tim/proyek', '/tim/kru', '/tim/tugas', '/tim/kalender', '/tim/pelanggan'] as $url) {
            $this->get($url)->assertRedirect('/tim/login');
        }
        $user = $this->user('admin');
        $this->actingAs($user);
        $user->update(['aktif' => false]);
        $this->get('/tim')->assertForbidden();
        $this->assertGuest();
    }

    public function test_owner_and_admin_can_read_operational_pages_with_real_records(): void
    {
        $editor = $this->user('editor');
        $task = $this->task($editor);
        foreach (['owner', 'admin'] as $role) {
            $this->actingAs($this->user($role));
            foreach (['/tim', '/tim/booking', '/tim/booking/semua', '/tim/booking/tambah', '/tim/booking/'.$task->proyek->booking_id, '/tim/kalender', '/tim/proyek', '/tim/proyek/tambah', '/tim/proyek/'.$task->proyek_id, '/tim/proyek/'.$task->proyek_id.'/ubah', '/tim/kru', '/tim/kru/tambah', '/tim/kru/'.$editor->id, '/tim/laporan', '/tim/arsip', '/tim/pelanggan'] as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_schedule_acceptance_requires_manual_confirmation_and_detects_stale_conflicts(): void
    {
        $this->actingAs($this->user());
        $booking = $this->booking();
        $data = $this->scheduleData();
        $this->postJson('/tim/booking/'.$booking->id.'/terima', array_diff_key($data, ['konfirmasi_manual' => true]))->assertUnprocessable();
        $this->post('/tim/booking/'.$booking->id.'/terima', $data)->assertOk()->assertSee('data-status-booking="disetujui"', false);
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status_booking' => 'disetujui']);
        $this->assertDatabaseCount('jadwal', 1);
        $other = $this->booking();
        $this->postJson('/tim/booking/'.$other->id.'/terima', $data)->assertConflict();
        $this->postJson('/tim/booking/'.$booking->id.'/tolak', ['alasan_penolakan' => 'Berubah'])->assertConflict();
        $this->assertDatabaseCount('jadwal', 1);
        $this->assertDatabaseHas('booking', ['id' => $other->id, 'status_booking' => 'menunggu_konfirmasi']);
    }

    public function test_alternative_does_not_approve_and_rejection_needs_reason_even_without_conflict(): void
    {
        $this->actingAs($this->user('owner'));
        $booking = $this->booking();
        $this->post('/tim/booking/'.$booking->id.'/alternatif', ['tanggal_alternatif' => now('Asia/Jakarta')->addDays(6)->toDateString()])->assertRedirect();
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status_booking' => 'menunggu_konfirmasi']);
        $this->assertDatabaseCount('jadwal', 0);
        $this->postJson('/tim/booking/'.$booking->id.'/tolak', [])->assertUnprocessable();
        $this->post('/tim/booking/'.$booking->id.'/tolak', ['alasan_penolakan' => 'Kebutuhan di luar layanan'])->assertOk();
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status_booking' => 'ditolak', 'alasan_penolakan' => 'Kebutuhan di luar layanan']);
    }

    public function test_project_requires_approved_scheduled_booking_and_cannot_be_duplicated(): void
    {
        $this->actingAs($this->user());
        $booking = $this->booking();
        $data = ['booking_id' => $booking->id, 'nama_proyek' => '[DEMO] Proyek Baru', 'status_proyek' => 'belum_dimulai'];
        $this->postJson('/tim/proyek', $data)->assertConflict();
        $this->post('/tim/booking/'.$booking->id.'/terima', $this->scheduleData())->assertOk();
        $this->post('/tim/proyek', $data)->assertRedirect();
        $this->postJson('/tim/proyek', $data)->assertConflict();
        $project = Proyek::firstOrFail();
        $this->postJson('/tim/proyek/'.$project->id, ['nama_proyek' => $project->nama_proyek, 'status_proyek' => 'selesai'])->assertUnprocessable();
        $this->assertDatabaseCount('proyek', 1);
    }

    public function test_assignments_require_active_editor_and_create_persistent_checklist(): void
    {
        $project = $this->project();
        $editor = $this->user('editor');
        $this->actingAs($this->user());
        $data = ['pengguna_id' => $editor->id, 'tahap_publik' => TahapProgresPublik::Editing->value, 'nama_tugas' => '[DEMO] Editing', 'deadline' => now('Asia/Jakarta')->addDays(8)->format('Y-m-d\TH:i'), 'checklist' => "Cek audio\nCek warna"];
        $this->post('/tim/proyek/'.$project->id.'/penugasan', $data)->assertRedirect();
        $this->assertDatabaseCount('checklist_pekerjaan', 2);
        $editor->update(['aktif' => false]);
        $this->postJson('/tim/proyek/'.$project->id.'/penugasan', $data)->assertUnprocessable();
        $this->assertDatabaseCount('penugasan', 1);
    }

    public function test_editor_updates_flow_through_public_booking_progress_and_manual_delivery(): void
    {
        $owner = $this->user('owner');
        $booking = $this->booking();
        $this->actingAs($owner)
            ->post('/tim/booking/'.$booking->id.'/terima', $this->scheduleData())
            ->assertOk();
        $this->post('/tim/proyek', [
            'booking_id' => $booking->id,
            'nama_proyek' => '[DEMO] Proyek progres pelanggan',
            'status_proyek' => 'berjalan',
        ])->assertRedirect();
        $project = Proyek::where('booking_id', $booking->id)->firstOrFail();
        $this->get('/tim/proyek/'.$project->id)
            ->assertOk()
            ->assertSee('name="tahap_publik"', false)
            ->assertSee('Sesi foto/video');
        $editor = $this->user('editor');
        $assignment = [
            'pengguna_id' => $editor->id,
            'nama_tugas' => '[DEMO] Sesi dokumentasi internal',
            'deadline' => now('Asia/Jakarta')->addDays(8)->format('Y-m-d\TH:i'),
            'checklist' => '',
        ];

        $this->postJson('/tim/proyek/'.$project->id.'/penugasan', $assignment + [
            'tahap_publik' => 'tahap_tidak_valid',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('tahap_publik');

        $this->post('/tim/proyek/'.$project->id.'/penugasan', $assignment + [
            'tahap_publik' => TahapProgresPublik::SesiFotoVideo->value,
        ])->assertRedirect();
        $this->post('/tim/proyek/'.$project->id.'/penugasan', $assignment + [
            'tahap_publik' => TahapProgresPublik::Editing->value,
            'nama_tugas' => '[DEMO] Editing internal',
        ])->assertRedirect();
        $tasks = Penugasan::where('proyek_id', $project->id)->orderBy('id')->get();
        $this->assertCount(2, $tasks);
        $this->actingAs($editor)->get('/tim/tugas/'.$tasks[0]->id)
            ->assertOk()
            ->assertSee('Tahap progres pelanggan')
            ->assertSee('Sesi foto/video');

        $this->post('/tim/tugas/'.$tasks[0]->id.'/progres', [
            'status_pekerjaan' => 'dikerjakan',
            'persentase_progres' => 55,
            'catatan' => 'PRIVATE_EDITOR_NOTE',
        ])->assertOk();
        $this->post(route('cek-progres.cek'), ['kode_booking' => $booking->refresh()->kode_booking])
            ->assertOk()
            ->assertSee('Sesi foto/video')
            ->assertSee('Editing')
            ->assertSee('Progres tahap: 55%.')
            ->assertSee('Dikerjakan')
            ->assertDontSee('[DEMO] Sesi dokumentasi internal')
            ->assertDontSee('[DEMO] Editing internal')
            ->assertDontSee($editor->name)
            ->assertDontSee('PRIVATE_EDITOR_NOTE');

        foreach ($tasks as $task) {
            $this->post('/tim/tugas/'.$task->id.'/progres', [
                'status_pekerjaan' => 'selesai',
                'persentase_progres' => 100,
            ])->assertOk();
        }
        $this->post('/tim/tugas/'.$tasks[1]->id.'/hasil', [
            'tautan_hasil' => 'https://drive.google.test/private-demo-result',
            'izin_diperiksa' => 1,
        ])->assertOk();
        $result = HasilPekerjaan::where('penugasan_id', $tasks[1]->id)->firstOrFail();
        $this->actingAs($owner)->post('/tim/hasil/'.$result->id.'/terkirim', [
            'konfirmasi_manual' => 1,
        ])->assertRedirect();

        $this->post(route('cek-progres.cek'), ['kode_booking' => $booking->kode_booking])
            ->assertOk()
            ->assertSee('Booking diterima')
            ->assertSee('Sesi foto/video')
            ->assertSee('Editing')
            ->assertSee('Penyerahan hasil');
        $this->assertSame(4, substr_count(
            (string) $this->post(route('cek-progres.cek'), ['kode_booking' => $booking->kode_booking])->getContent(),
            'customer-progress-stage-complete',
        ));
    }

    public function test_editor_cannot_read_or_mutate_another_editors_assignment(): void
    {
        $editor = $this->user('editor');
        $task = $this->task($this->user('editor'));
        $check = $task->checklist()->create(['uraian' => 'Rahasia penugasan lain']);
        $this->actingAs($editor);
        $this->get('/tim/tugas')->assertOk()->assertDontSee('[DEMO] Tugas');
        $this->get('/tim')->assertOk()->assertDontSee('[DEMO] Proyek');
        foreach (['', '/progres', '/hasil'] as $suffix) {
            $this->get('/tim/tugas/'.$task->id.$suffix)->assertNotFound();
        }
        $this->postJson('/tim/tugas/'.$task->id.'/progres', ['status_pekerjaan' => 'dikerjakan', 'persentase_progres' => 50])->assertNotFound();
        $this->postJson('/tim/tugas/'.$task->id.'/hasil', ['tautan_hasil' => 'https://example.test/video', 'izin_diperiksa' => 1])->assertNotFound();
        $this->postJson('/tim/tugas/'.$task->id.'/checklist/'.$check->id, ['selesai' => 1])->assertNotFound();
        $this->postJson('/tim/proyek', [])->assertForbidden();
        $this->postJson('/tim/kru', [])->assertForbidden();
        $this->assertDatabaseCount('progres_pekerjaan', 0);
        $this->assertDatabaseCount('hasil_pekerjaan', 0);
    }

    public function test_editor_can_complete_checklist_record_progress_and_submit_result_for_manual_delivery(): void
    {
        $editor = $this->user('editor');
        $task = $this->task($editor);
        $check = $task->checklist()->create(['uraian' => 'Cek audio']);
        $this->actingAs($editor);
        foreach (['', '/progres', '/hasil'] as $suffix) {
            $this->get('/tim/tugas/'.$task->id.$suffix)->assertOk();
        }
        $this->postJson('/tim/tugas/'.$task->id.'/progres', ['status_pekerjaan' => 'selesai', 'persentase_progres' => 50])->assertUnprocessable();
        $this->postJson('/tim/tugas/'.$task->id.'/progres', ['status_pekerjaan' => 'selesai', 'persentase_progres' => 100])->assertUnprocessable();
        $this->post('/tim/tugas/'.$task->id.'/checklist/'.$check->id, ['selesai' => 1])->assertRedirect();
        $this->post('/tim/tugas/'.$task->id.'/progres', ['status_pekerjaan' => 'selesai', 'persentase_progres' => 100, 'catatan' => '<script>catatan uji</script>'])->assertOk()->assertSee('data-percentage="100"', false);
        $this->assertDatabaseHas('progres_pekerjaan', ['penugasan_id' => $task->id, 'status_baru' => 'selesai', 'persentase_progres' => 100]);
        $this->get('/tim/tugas/'.$task->id.'/progres')->assertDontSee('<script>catatan uji</script>', false)->assertSee('&lt;script&gt;catatan uji&lt;/script&gt;', false);
        $this->post('/tim/tugas/'.$task->id.'/hasil', ['tautan_hasil' => 'https://drive.google.com/file/d/demo/view', 'izin_diperiksa' => 1, 'status_pengiriman' => 'terkirim'])->assertOk();
        $result = HasilPekerjaan::firstOrFail();
        $this->assertSame('siap_dikirim', $result->status_pengiriman);
        $this->postJson('/tim/hasil/'.$result->id.'/terkirim', ['konfirmasi_manual' => 1])->assertForbidden();
        $this->actingAs($this->user());
        $this->postJson('/tim/hasil/'.$result->id.'/terkirim', [])->assertUnprocessable();
        $this->post('/tim/hasil/'.$result->id.'/terkirim', ['konfirmasi_manual' => 1])->assertRedirect();
        $this->assertDatabaseHas('hasil_pekerjaan', ['id' => $result->id, 'status_pengiriman' => 'terkirim']);
        $this->post('/tim/proyek/'.$task->proyek_id, ['nama_proyek' => '[DEMO] Proyek', 'status_proyek' => 'selesai'])->assertRedirect();
        $this->actingAs($editor);
        $this->postJson('/tim/tugas/'.$task->id.'/progres', ['status_pekerjaan' => 'dikerjakan', 'persentase_progres' => 50])->assertConflict();
    }

    public function test_unsafe_result_urls_and_missing_access_confirmation_are_rejected(): void
    {
        $editor = $this->user('editor');
        $task = $this->task($editor);
        $this->actingAs($editor);
        foreach (['javascript:alert(1)', 'http://example.test/video', 'https://user:password@example.test/file'] as $link) {
            $this->postJson('/tim/tugas/'.$task->id.'/hasil', ['tautan_hasil' => $link, 'izin_diperiksa' => 1])->assertUnprocessable();
        }
        $this->postJson('/tim/tugas/'.$task->id.'/hasil', ['tautan_hasil' => 'https://example.test/video'])->assertUnprocessable();
        $this->assertDatabaseCount('hasil_pekerjaan', 0);
    }

    public function test_admin_cannot_promote_themselves_or_modify_an_owner_and_passwords_are_hashed(): void
    {
        $admin = $this->user();
        $owner = $this->user('owner');
        $this->actingAs($admin);
        $this->postJson('/tim/kru/'.$owner->id, ['name' => 'Retas', 'role' => 'editor', 'aktif' => 1])->assertForbidden();
        $this->postJson('/tim/kru/'.$admin->id, ['name' => $admin->name, 'role' => 'owner', 'aktif' => 1])->assertUnprocessable();
        $this->postJson('/tim/kru', ['name' => 'Retas', 'role' => 'owner', 'aktif' => 1, 'email' => 'retas@example.test', 'password' => 'Aman123456789', 'password_confirmation' => 'Aman123456789'])->assertUnprocessable();
        $this->post('/tim/kru', ['name' => '[DEMO] Editor Baru', 'role' => 'editor', 'aktif' => 1, 'email' => 'new@example.test', 'password' => 'Aman123456789', 'password_confirmation' => 'Aman123456789'])->assertRedirect();
        $member = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('Aman123456789', $member->password));
        $this->assertNotSame('Aman123456789', $member->password);
    }

    public function test_owner_can_manage_members_but_cannot_disable_or_demote_themselves(): void
    {
        $owner = $this->user('owner');
        $member = $this->user();
        $this->actingAs($owner);
        $this->postJson('/tim/kru/'.$owner->id, ['name' => $owner->name, 'role' => 'editor', 'aktif' => 1])->assertUnprocessable();
        $this->postJson('/tim/kru/'.$owner->id, ['name' => $owner->name, 'role' => 'owner', 'aktif' => 0])->assertUnprocessable();
        $this->post('/tim/kru/'.$member->id, ['name' => '[DEMO] Nonaktif', 'role' => 'admin', 'aktif' => 0])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $member->id, 'aktif' => false]);
    }

    public function test_client_updates_are_validated_normalized_and_hidden_from_editor(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->user());
        $this->postJson('/tim/pelanggan/'.$booking->klien_id, ['nama' => str_repeat('A', 101), 'nomor_whatsapp' => 'bad'])->assertUnprocessable();
        $this->post('/tim/pelanggan/'.$booking->klien_id, ['nama' => '[DEMO] Kontak dikonfirmasi', 'nomor_whatsapp' => '081234567890'])->assertRedirect('/tim/pelanggan');
        $this->assertDatabaseHas('klien', ['id' => $booking->klien_id, 'nomor_whatsapp' => '6281234567890']);
        $this->actingAs($this->user('editor'));
        $this->get('/tim/pelanggan')->assertForbidden();
    }

    public function test_schedule_unique_constraint_prevents_two_final_bookings_on_same_date(): void
    {
        $first = $this->project();
        $other = $this->booking();
        $this->expectException(UniqueConstraintViolationException::class);
        Jadwal::create(['booking_id' => $other->id, 'tanggal_final' => $first->booking->jadwal->tanggal_final, 'waktu_mulai' => '13:00', 'waktu_selesai' => '16:00', 'lokasi' => '[DEMO]']);
    }

    public function test_dashboard_receives_editor_tasks_and_admin_calendar_from_database(): void
    {
        $editor = $this->user('editor');
        $task = $this->task($editor);
        $this->actingAs($editor)->get('/tim')->assertOk()
            ->assertViewHas('tugas', fn ($tasks) => count($tasks) === 1 && $tasks[0]['id'] === $task->id);
        $this->actingAs($this->user())->get('/tim')->assertOk()
            ->assertViewHas('jadwal', fn ($events) => count($events) === 1 && $events[0]['tanggal_final'] === $this->scheduleData()['tanggal_final']);
    }

    public function test_internal_posts_have_csrf_protection_outside_testing_bypass(): void
    {
        $this->actingAs($this->user());
        $this->app->instance('env', 'local');
        $this->post('/tim/proyek', [])->assertStatus(419);
    }
}
