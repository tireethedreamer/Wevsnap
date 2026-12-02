<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class TeamWorkViewTest extends TestCase
{
    private function signIn(string $role): void
    {
        $this->actingAs((new User)->forceFill(['id' => 995, 'name' => 'Pengguna simulasi UI', 'role' => $role]));
    }

    private function task(): array
    {
        return ['id' => 701, 'pengguna_id' => 995, 'nama_tugas' => 'Tugas <simulasi>', 'nama_proyek' => 'Proyek simulasi', 'status_pekerjaan' => 'dikerjakan', 'persentase_progres' => 70];
    }

    public function test_owner_and_admin_render_the_same_crew_functions_and_empty_states(): void
    {
        foreach (['owner', 'admin'] as $role) {
            $this->signIn($role);
            $html = view('tim.crew.index')->render();
            $this->assertStringContainsString('Data anggota tim belum tersedia.', $html);
            $member = ['id' => 5, 'nama' => 'Anggota <simulasi>', 'role' => 'editor', 'aktif' => true];
            $html = view('tim.crew.show', compact('member'))->render();
            $this->assertStringContainsString('Anggota &lt;simulasi&gt;', $html);
            $this->assertStringContainsString('Kelola anggota', $html);
            $this->assertStringContainsString('Peran', $html);
            $this->assertStringNotContainsString('Jabatan', $html);
            $this->assertStringContainsString('Layanan penyimpanan belum tersedia.', $html);
            $this->assertStringContainsString('Foto belum tersedia', $html);
        }
    }

    public function test_guest_and_editor_do_not_render_crew_records(): void
    {
        foreach ([null, 'editor'] as $role) {
            if ($role) $this->signIn($role);
            foreach (['tim.crew.index', 'tim.crew.show'] as $view) {
                $html = view($view, ['members' => [['nama' => 'PRIVATE-UI']], 'member' => ['id' => 5, 'nama' => 'PRIVATE-UI']])->render();
                $this->assertStringNotContainsString('PRIVATE-UI', $html);
                $this->assertStringContainsString('Portal Tim belum tersedia', $html);
            }
        }
    }

    public function test_editor_views_require_matching_assignment_and_escape_task_content(): void
    {
        $this->signIn('editor'); $task = $this->task();
        foreach (['tim.tasks.show', 'tim.tasks.progress', 'tim.tasks.results'] as $view) {
            $html = view($view, compact('task'))->render();
            $this->assertStringContainsString('Tugas &lt;simulasi&gt;', $html);
            $task['pengguna_id'] = 996; $task['nama_proyek'] = 'PRIVATE-UI';
            $html = view($view, compact('task'))->render();
            $this->assertStringNotContainsString('PRIVATE-UI', $html);
            $task = $this->task();
        }
        $tugas = [$task, array_merge($task, ['pengguna_id' => 996, 'nama_proyek' => 'PRIVATE-UI'])];
        $html = view('tim.tasks.index', compact('tugas'))->render();
        $this->assertStringNotContainsString('PRIVATE-UI', $html);
        $this->assertStringContainsString('Proyek simulasi', $html);
    }

    public function test_missing_task_data_is_honest_and_percentage_has_no_assumed_storage_field(): void
    {
        $this->signIn('editor');
        foreach (['tim.tasks.index', 'tim.tasks.show', 'tim.tasks.progress', 'tim.tasks.results'] as $view) {
            $html = view($view)->render();
            $this->assertStringContainsString('belum', $html);
            $this->assertStringNotContainsString('<progress', $html);
        }
        $html = view('tim.tasks.progress', ['task' => $this->task()])->render();
        $this->assertStringContainsString('name="status_pekerjaan"', $html);
        $this->assertStringContainsString('name="catatan"', $html);
        $this->assertStringNotContainsString('name="persentase_progres"', $html);
        $this->assertStringContainsString('Layanan penyimpanan belum tersedia.', $html);
    }

    public function test_progress_contract_csrf_old_fields_and_errors_are_respected(): void
    {
        $this->signIn('editor');
        app('router')->post('/fixture-task/{task}/progress', fn () => abort(501))->name('fixture.work.progress');
        app('router')->getRoutes()->refreshNameLookups();
        app('request')->setLaravelSession(app('session')->driver());
        session()->flashInput(['status_pekerjaan' => 'dikerjakan', 'ui_percentage' => '45', 'catatan' => '<script>UI</script>']);
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['catatan' => 'Catatan <invalid>.']));
        $html = view('tim.tasks.progress', ['task' => $this->task(), 'progressContract' => ['route' => 'fixture.work.progress', 'parameters' => ['task' => 701], 'percentage_field' => 'ui_percentage'], 'errors' => $errors])->render();
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="ui_percentage"', $html);
        $this->assertStringContainsString('value="45"', $html);
        $this->assertStringContainsString('&lt;script&gt;UI&lt;/script&gt;', $html);
        $this->assertStringContainsString('Catatan &lt;invalid&gt;.', $html);
    }

    public function test_results_never_invent_media_or_render_unsafe_urls_or_a_file_upload(): void
    {
        $this->signIn('editor');
        $html = view('tim.tasks.results', ['task' => $this->task(), 'hasilPekerjaan' => [['nama' => 'Hasil <simulasi>', 'tautan_hasil' => 'javascript:alert(1)', 'preview_url' => 'data:image/png;base64,xxx', 'jenis_media' => 'image']]])->render();
        $this->assertStringContainsString('Hasil &lt;simulasi&gt;', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('data:image', $html);
        $this->assertStringNotContainsString('type="file"', $html);
        $this->assertStringContainsString('name="tautan_hasil"', $html);
        $this->assertStringContainsString('Penyerahan hasil belum tersedia.', $html);
        $this->assertStringContainsString('Pratinjau belum tersedia.', $html);
    }

    public function test_owner_admin_detail_reuses_editor_history_without_fabricated_logs(): void
    {
        $this->signIn('owner');
        $html = view('tim.projects.show', ['project' => ['nama_proyek' => 'Simulasi'], 'catatanEditor' => [['catatan' => 'Catatan simulasi dari Editor', 'editor' => 'Editor simulasi', 'waktu_pembaruan' => '2026-12-01 10:00']]])->render();
        $this->assertStringContainsString('Catatan simulasi dari Editor', $html);
        $this->assertStringContainsString('2026-12-01 10:00', $html);
        $this->assertStringContainsString('Riwayat progres belum tersedia.', $html);
    }
}
