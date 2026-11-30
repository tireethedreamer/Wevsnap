<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class CustomerLayoutTest extends TestCase
{
    private function renderHomeForRoute(string $routeName): string
    {
        // Render the frontend without invoking controllers or querying the database.
        $request = Request::create('/');
        $route = app('router')->getRoutes()->getByName($routeName);
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);

        return view('pelanggan.beranda')->render();
    }

    public function test_layout_renders_with_existing_named_routes_and_accessible_menu(): void
    {
        $html = $this->renderHomeForRoute('beranda');

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('name="viewport"', $html);
        $this->assertStringContainsString('id="konten-utama"', $html);
        $this->assertStringContainsString('aria-controls="menu-pelanggan"', $html);
        $this->assertStringContainsString('aria-labelledby="judul-menu-pelanggan"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);

        foreach (['beranda', 'paket.index', 'portofolio.index', 'cek-progres.form', 'booking.create'] as $name) {
            $this->assertStringContainsString('href="'.route($name).'"', $html);
        }

        $this->assertStringNotContainsString('figma.com/proto', $html);
        $this->assertStringNotContainsString('wa.me', $html);
        $this->assertStringNotContainsString('Emerald Moment', $html);
    }

    public function test_package_detail_keeps_package_navigation_active(): void
    {
        $html = $this->renderHomeForRoute('paket.show');
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $activeLinks = $xpath->query('//nav[not(ancestor::noscript)]/a[@aria-current="page"]');

        $this->assertSame(3, $activeLinks->length);
        foreach ($activeLinks as $link) {
            $this->assertSame(route('paket.index'), $link->getAttribute('href'));
        }
    }
}
