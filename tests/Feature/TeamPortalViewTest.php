<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class TeamPortalViewTest extends TestCase
{
    private function userFor(string $role): User
    {
        return (new User)->forceFill(['id' => 991, 'name' => 'Pengguna simulasi UI', 'role' => $role]);
    }

    public function test_unconfigured_login_view_has_no_fake_endpoint_credential_or_privilege_selection(): void
    {
        $html = view('tim.login')->render();
        $this->assertStringContainsString('Layanan login tim belum tersedia.', $html);
        $this->assertStringContainsString('type="email"', $html);
        $this->assertStringContainsString('autocomplete="current-password"', $html);
        $this->assertStringNotContainsString('name="role"', $html);
        $this->assertStringNotContainsString('name="password"', $html);
        $this->assertStringNotContainsString('figma.com/proto', $html);
        $this->assertStringContainsString(route('beranda'), $html);
    }

    public function test_backend_login_contract_old_identifier_and_errors_render_without_old_password(): void
    {
        app('router')->post('/fixture-login', fn () => abort(501))->name('fixture.login');
        app('router')->getRoutes()->refreshNameLookups();
        app('request')->setLaravelSession(app('session')->driver());
        session()->flashInput(['username' => '<script>ui</script>', 'password' => 'NEVER-RENDER-THIS']);
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['username' => 'Akun <invalid>']));
        $html = view('tim.login', ['authContract' => ['login_route' => 'fixture.login', 'identifier' => 'username'], 'errors' => $errors])->render();
        $this->assertStringContainsString('name="username"', $html);
        $this->assertStringContainsString('name="password"', $html);
        $this->assertStringContainsString('value="&lt;script&gt;ui&lt;/script&gt;"', $html);
        $this->assertStringContainsString('Akun &lt;invalid&gt;', $html);
        $this->assertStringNotContainsString('NEVER-RENDER-THIS', $html);
    }

    public function test_guest_and_wrong_role_do_not_render_supplied_dashboard_records(): void
    {
        foreach (['owner', 'admin', 'editor'] as $role) {
            $html = view('tim.dashboard.'.$role, ['proyek' => [['nama_proyek' => 'PRIVATE-RECORD']]])->render();
            $this->assertStringContainsString('Portal Tim belum tersedia', $html);
            $this->assertStringNotContainsString('PRIVATE-RECORD', $html);
        }
        $this->actingAs($this->userFor('editor'));
        $html = view('tim.dashboard.owner', ['proyek' => [['nama_proyek' => 'PRIVATE-RECORD']]])->render();
        $this->assertStringNotContainsString('PRIVATE-RECORD', $html);
    }

    public function test_owner_and_admin_share_the_operational_menu_and_backend_is_still_required(): void
    {
        $ui = require resource_path('data/team.php');
        $this->assertEqualsCanonicalizing($ui['order']['owner'], $ui['order']['admin']);
        foreach (['owner', 'admin'] as $actualRole) {
            $this->actingAs($this->userFor($actualRole));
            foreach (['owner', 'admin'] as $dashboard) {
                $html = view('tim.dashboard.'.$dashboard)->render();
                $this->assertStringContainsString('Dashboard '.ucfirst($dashboard), $html);
                $this->assertStringContainsString('Peran:', $html);
                $this->assertStringNotContainsString('Jabatan', $html);
                $this->assertStringContainsString('Data proyek belum tersedia.', $html);
                $this->assertStringNotContainsString('class="team-new-booking"', $html);
                $this->assertStringNotContainsString('figma.com/api', $html);
            }
        }
    }

    public function test_editor_renders_assigned_data_only_and_no_management_menu(): void
    {
        $this->actingAs($this->userFor('editor'));
        $html = view('tim.dashboard.editor', ['proyek' => [['nama_proyek' => '<script>ui</script>', 'status_proyek' => 'berjalan']], 'tugas' => [['nama_tugas' => 'Tugas simulasi', 'deadline' => '20 Desember 2026', 'status_pekerjaan' => 'dikerjakan']]])->render();
        $this->assertStringContainsString('&lt;script&gt;ui&lt;/script&gt;', $html);
        $this->assertStringContainsString('Tugas simulasi', $html);
        $this->assertStringContainsString('20 Desember 2026', $html);
        $this->assertStringNotContainsString('Permintaan Booking', $html);
        $this->assertStringNotContainsString('Manajemen Kru', $html);
        $this->assertStringNotContainsString('<progress', $html);
    }

    public function test_new_booking_indicator_requires_a_positive_backend_count(): void
    {
        foreach ([null, 0, -1, 'unknown', 2] as $value) {
            $html = view('components.tim.stats', ['peran' => 'owner', 'stats' => ['booking_baru' => $value]])->render();
            $this->assertSame($value === 2, str_contains($html, 'class="team-new-booking"'));
        }
    }

    public function test_logout_only_uses_a_configured_post_route_with_csrf(): void
    {
        app('router')->post('/fixture-logout', fn () => abort(501))->name('fixture.logout');
        app('router')->getRoutes()->refreshNameLookups();
        $html = view('components.tim.logout', ['routeName' => 'fixture.logout'])->render();
        $this->assertStringContainsString('method="POST"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $html = view('components.tim.logout')->render();
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringContainsString('Sesi belum diakhiri.', $html);
    }
}
