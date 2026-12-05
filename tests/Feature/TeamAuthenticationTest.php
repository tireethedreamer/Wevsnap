<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoTeamUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_connected_to_the_real_authentication_routes(): void
    {
        $this->get(route('tim.login'))
            ->assertOk()
            ->assertSee('action="'.route('tim.login.store').'"', false)
            ->assertDontSee('Layanan login tim belum tersedia.');
    }

    public function test_valid_credentials_open_the_dashboard_for_the_stored_role(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@wevsnap.test',
            'password' => 'demo-password',
            'role' => 'admin',
        ]);

        $this->post(route('tim.login.store'), [
            'email' => $user->email,
            'password' => 'demo-password',
        ])->assertRedirect(route('tim.dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('tim.dashboard'))
            ->assertOk()
            ->assertViewIs('tim.dashboard.admin');
    }

    public function test_login_role_input_cannot_override_the_account_role(): void
    {
        $user = User::factory()->create([
            'email' => 'editor@wevsnap.test',
            'password' => 'demo-password',
            'role' => 'editor',
        ]);

        $this->post(route('tim.login.store'), [
            'email' => $user->email,
            'password' => 'demo-password',
            'role' => 'owner',
        ])->assertRedirect(route('tim.dashboard'));

        $this->get(route('tim.dashboard'))
            ->assertOk()
            ->assertViewIs('tim.dashboard.editor');
    }

    public function test_account_with_an_unrecognized_role_cannot_open_a_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'guest']);

        $this->actingAs($user)
            ->get(route('tim.dashboard'))
            ->assertForbidden();
    }

    public function test_invalid_credentials_return_a_generic_error_without_authenticating(): void
    {
        $this->postJson(route('tim.login.store'), [
            'email' => 'missing@wevsnap.test',
            'password' => 'wrong-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);

        $this->assertGuest();
    }

    public function test_inactive_team_accounts_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@wevsnap.test',
            'password' => 'demo-password',
            'role' => 'admin',
            'aktif' => false,
        ]);

        $this->post(route('tim.login.store'), [
            'email' => $user->email,
            'password' => 'demo-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_team_login_and_authenticated_user_can_log_out(): void
    {
        $this->get(route('tim.dashboard'))
            ->assertRedirect(route('tim.login'));

        $user = User::factory()->create(['role' => 'owner']);

        $this->actingAs($user)
            ->post(route('tim.logout'))
            ->assertRedirect(route('tim.login'));

        $this->assertGuest();
    }

    public function test_team_login_is_rate_limited_by_email_and_ip(): void
    {
        $credentials = [
            'email' => 'unknown@wevsnap.test',
            'password' => 'incorrect-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('tim.login.store'), $credentials)
                ->assertSessionHasErrors('email');
        }

        $this->postJson(route('tim.login.store'), $credentials)
            ->assertTooManyRequests();
    }

    public function test_demo_seeder_creates_only_local_accounts_with_the_configured_password(): void
    {
        config(['team.demo_password' => 'private-demo-password']);

        $this->seed(DemoTeamUsersSeeder::class);

        $this->assertDatabaseCount('users', 3);

        foreach ([
            'owner@wevsnap.test' => 'owner',
            'admin@wevsnap.test' => 'admin',
            'editor@wevsnap.test' => 'editor',
        ] as $email => $role) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->assertSame($role, $user->role);
            $this->assertTrue($user->aktif);
            $this->assertTrue(Hash::check('private-demo-password', $user->password));
        }
    }
}
