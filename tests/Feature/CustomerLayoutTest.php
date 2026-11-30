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

    public function test_home_sections_render_ordered_booking_steps_and_existing_cta_routes(): void
    {
        $document = new \DOMDocument;
        @$document->loadHTML($this->renderHomeForRoute('beranda'));
        $xpath = new \DOMXPath($document);

        $this->assertSame(1, $xpath->query('//h1')->length);
        $heroLinks = $xpath->query('//section[@aria-labelledby="judul-beranda"]//a');
        $this->assertSame(2, $heroLinks->length);
        $this->assertSame(route('paket.index'), $heroLinks->item(0)->getAttribute('href'));
        $this->assertSame(route('portofolio.index'), $heroLinks->item(1)->getAttribute('href'));

        $steps = $xpath->query('//section[@aria-labelledby="judul-cara-booking"]/ol/li');
        $this->assertSame(5, $steps->length);
        foreach (['Pilih Paket', 'Isi Formulir', 'Konfirmasi', 'Pembayaran DP', 'Hari H'] as $index => $title) {
            $this->assertStringContainsString($title, $steps->item($index)->textContent);
        }

        $this->assertSame(0, $xpath->query('//section[@aria-labelledby="judul-cara-booking"]//form')->length);
    }
}
