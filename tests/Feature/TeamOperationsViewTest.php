<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class TeamOperationsViewTest extends TestCase
{
    private function signIn(string $role = 'admin'): void
    {
        $this->actingAs((new User)->forceFill(['id' => 992, 'name' => 'Simulasi UI', 'role' => $role]));
    }

    public function test_missing_backend_data_renders_honest_empty_states_for_both_operational_roles(): void
    {
        foreach (['owner', 'admin'] as $role) {
            $this->signIn($role);
            foreach (['bookings.index' => 'Data booking masuk belum tersedia.', 'bookings.show' => 'Detail booking belum tersedia.', 'calendar.index' => 'Data jadwal belum tersedia.', 'projects.index' => 'Data proyek belum tersedia.', 'projects.show' => 'Detail proyek belum tersedia.'] as $view => $message) {
                $html = view('tim.'.$view)->render();
                $this->assertStringContainsString($message, $html);
                $this->assertStringNotContainsString('figma.com/api', $html);
                $this->assertStringNotContainsString('Lihat Kalender Tim', $html);
            }
        }
    }

    public function test_guest_and_editor_do_not_render_operational_records(): void
    {
        foreach ([null, 'editor'] as $role) {
            if ($role) $this->signIn($role);
            foreach (['bookings.index', 'bookings.show', 'projects.index', 'projects.show'] as $view) {
                $html = view('tim.'.$view, ['bookings' => [['nama_pelanggan' => 'PRIVATE-RECORD']], 'booking' => ['nama_pelanggan' => 'PRIVATE-RECORD'], 'proyek' => [['nama_proyek' => 'PRIVATE-RECORD']], 'project' => ['nama_proyek' => 'PRIVATE-RECORD']])->render();
                $this->assertStringNotContainsString('PRIVATE-RECORD', $html);
                $this->assertStringContainsString('Portal Tim belum tersedia', $html);
            }
        }
    }

    public function test_booking_cards_are_fifo_and_conflicts_are_never_inferred_from_matching_dates(): void
    {
        $this->signIn();
        $bookings = [
            ['nama_pelanggan' => 'LATER', 'tanggal_pengajuan' => '2026-12-02', 'tanggal_diminta' => '2026-12-20'],
            ['nama_pelanggan' => 'EARLIER', 'tanggal_pengajuan' => '2026-12-01', 'tanggal_diminta' => '2026-12-20', 'bentrok' => true],
        ];
        $html = view('tim.bookings.index', compact('bookings'))->render();
        $this->assertLessThan(strpos($html, 'LATER'), strpos($html, 'EARLIER'));
        $this->assertSame(1, substr_count($html, 'ops-card-conflict'));
        $this->assertStringContainsString('Pemeriksaan bentrok belum tersedia.', $html);
        $this->assertStringNotContainsString('ops-clear', $html);
    }

    public function test_decision_form_preserves_current_status_and_uses_only_supplied_post_route(): void
    {
        $this->signIn();
        app('router')->post('/fixture/booking/{booking}/reject', fn () => abort(501))->name('fixture.ops.reject');
        app('router')->getRoutes()->refreshNameLookups();
        $booking = ['id' => 801, 'nama_pelanggan' => '<script>UI</script>', 'status_booking' => 'menunggu_konfirmasi', 'bentrok' => true];
        $html = view('tim.bookings.show', ['booking' => $booking, 'decisionContract' => ['reject_route' => 'fixture.ops.reject', 'parameters' => ['booking' => 801]]])->render();
        $this->assertStringContainsString('&lt;script&gt;UI&lt;/script&gt;', $html);
        $this->assertStringContainsString('data-booking-status="menunggu_konfirmasi"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="alasan_penolakan"', $html);
        $this->assertStringNotContainsString('name="status_booking"', $html);
        $this->assertStringContainsString('WhatsApp ditangani manual', $html);
    }

    public function test_entire_project_card_links_to_existing_detail_and_only_valid_percentage_is_rendered(): void
    {
        $this->signIn('owner');
        app('router')->get('/fixture/project/{project}', fn () => abort(501))->name('fixture.ops.project');
        app('router')->getRoutes()->refreshNameLookups();
        $proyek = [['id' => 301, 'nama_proyek' => 'Simulasi', 'deadline' => '2026-12-10', 'persentase_progres' => 70, 'detail_params' => ['project' => 301]], ['nama_proyek' => 'Tanpa progres', 'persentase_progres' => 150]];
        $html = view('tim.projects.index', ['proyek' => $proyek, 'operationRoutes' => ['project-show' => 'fixture.ops.project']])->render();
        $this->assertStringContainsString('href="'.route('fixture.ops.project', 301).'"', $html);
        $this->assertSame(1, substr_count($html, '<progress'));
        $this->assertStringContainsString('70%', $html);
        $this->assertStringContainsString('Progres belum tersedia.', $html);
        $this->assertStringNotContainsString('Lihat Detail Proyek', $html);
    }

    public function test_detail_history_is_escaped_and_empty_history_never_creates_log_entries(): void
    {
        $this->signIn();
        $project = ['nama_proyek' => 'Proyek simulasi', 'persentase_progres' => 0];
        $html = view('tim.projects.show', compact('project'))->render();
        $this->assertStringContainsString('Riwayat progres belum tersedia.', $html);
        $this->assertStringContainsString('Catatan Editor belum tersedia.', $html);
        $this->assertStringContainsString('value="0"', $html);
        $html = view('tim.projects.show', ['project' => $project, 'riwayatProgres' => [['catatan' => '<script>UI</script>', 'waktu_pembaruan' => '2026-12-01 12:00']], 'catatanEditor' => [['catatan' => 'Catatan simulasi', 'editor' => 'Editor simulasi', 'waktu_pembaruan' => '2026-12-01 13:00']]])->render();
        $this->assertStringContainsString('&lt;script&gt;UI&lt;/script&gt;', $html);
        $this->assertStringContainsString('2026-12-01 13:00', $html);
    }
}
