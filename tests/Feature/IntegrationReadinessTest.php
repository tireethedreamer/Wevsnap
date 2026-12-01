<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegrationReadinessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['session.driver' => 'array', 'cache.default' => 'array']);
        // These HTTP checks must remain database-free, including on failure paths.
        DB::shouldReceive('connection')->never();
    }

    public function test_public_read_routes_render_and_receipt_without_server_code_redirects(): void
    {
        $this->get(route('portofolio.index'))->assertOk()->assertSee('id="portofolio-karya"', false);
        $this->get(route('cek-progres.form'))->assertOk()->assertSee('name="kode_booking"', false);
        $this->get(route('booking.terkirim'))->assertRedirect(route('booking.create'));
    }

    public function test_booking_and_lookup_registered_posts_really_return_501_even_for_empty_input(): void
    {
        // Laravel disables CSRF in feature tests. This checks controller behavior,
        // not production CSRF or completed server-side validation.
        foreach (['booking.store', 'cek-progres.cek'] as $name) {
            $this->postJson(route($name), [])->assertStatus(501);
            $this->post(route($name), [])->assertStatus(501);
        }
    }

    public function test_http_methods_and_public_middleware_match_the_actual_contract(): void
    {
        $routes = app('router')->getRoutes();
        foreach (['booking.store', 'cek-progres.cek'] as $name) {
            $route = $routes->getByName($name);
            $this->assertSame(['POST'], $route->methods());
            $this->assertContains('web', $route->gatherMiddleware());
            $this->putJson(route($name), [])->assertStatus(405);
        }
    }
}
