<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use Illuminate\Http\Request;
use Tests\TestCase;

class CustomerPagesTest extends TestCase
{
    private function package(string $name = 'Emerald Moment', int $id = 901, array $attributes = []): PaketLayanan
    {
        $paket = new PaketLayanan(array_merge([
            'nama_paket' => $name,
            'harga' => '1234567.89',
            'durasi_jam' => 7,
            'deskripsi' => "Rincian pertama dari data pengujian.\nRincian kedua dari data pengujian.",
            'aktif' => true,
        ], $attributes));
        $paket->id = $id;

        return $paket;
    }

    private function renderPage(string $view, string $routeName, array $data = []): string
    {
        $request = Request::create('/');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName($routeName));
        $this->app->instance('request', $request);

        return view($view, $data)->render();
    }

    public function test_catalog_reuses_cards_with_supplied_values_and_hides_inactive_packages(): void
    {
        $html = $this->renderPage('pelanggan.paket.index', 'paket.index', ['pakets' => collect([
            $this->package(),
            $this->package('Diamond Moment', 902),
            $this->package('Sapphire Moment', 903),
            $this->package('Tidak aktif', 904, ['aktif' => false]),
        ])]);

        $this->assertSame(3, substr_count($html, 'package-card-catalog'));
        $this->assertStringContainsString('Rp1.234.567,89', $html);
        $this->assertStringContainsString('Durasi 7 jam', $html);
        $this->assertStringNotContainsString('Tidak aktif', $html);
        $this->assertStringContainsString(route('paket.show', ['paket' => 901]), $html);
        $this->assertLessThan(strpos($html, 'EMERALD MOMENT'), strpos($html, 'SAPPHIRE MOMENT'));
        $this->assertStringNotContainsString('wa.me', $html);
    }

    public function test_empty_catalog_does_not_create_fallback_packages(): void
    {
        $html = $this->renderPage('pelanggan.paket.index', 'paket.index');

        $this->assertStringContainsString('Informasi paket belum tersedia.', $html);
        $this->assertStringNotContainsString('package-card-catalog', $html);
        $this->assertStringNotContainsString('Rp300.000', $html);
    }

    public function test_one_detail_template_renders_all_packages_with_the_matching_booking_query(): void
    {
        foreach (['Emerald Moment', 'Sapphire Moment', 'Diamond Moment'] as $index => $name) {
            $id = 901 + $index;
            $html = $this->renderPage('pelanggan.paket.show', 'paket.show', ['paket' => $this->package($name, $id)]);

            $this->assertStringContainsString($name, $html);
            $this->assertStringContainsString(route('booking.create', ['paket' => $id]), $html);
            $this->assertStringContainsString('Rp1.234.567,89', $html);
            $this->assertStringContainsString('Rincian pertama dari data pengujian.', $html);
            $this->assertStringContainsString('Rincian kedua dari data pengujian.', $html);
            $this->assertStringContainsString('Durasi 7 jam', $html);
            $this->assertStringNotContainsString('wa.me', $html);
        }
    }

    public function test_detail_escapes_backend_content_and_handles_missing_fields_and_demo_values(): void
    {
        $html = $this->renderPage('pelanggan.paket.show', 'paket.show', ['paket' => $this->package(attributes: ['deskripsi' => '<script>alert(1)</script>'])]);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);

        foreach ([null, '[DEMO] Rincian ilustrasi.'] as $description) {
            $html = $this->renderPage('pelanggan.paket.show', 'paket.show', ['paket' => $this->package(attributes: ['harga' => null, 'durasi_jam' => null, 'deskripsi' => $description])]);
            $this->assertStringContainsString('Harga belum dikonfirmasi', $html);
            $this->assertStringContainsString('Rincian fasilitas belum tersedia.', $html);
            $this->assertStringNotContainsString('Standby 8 jam', $html);
            $this->assertStringNotContainsString('Rp0', $html);
        }
    }

    public function test_missing_or_inactive_detail_does_not_offer_booking_for_that_package(): void
    {
        foreach ([null, $this->package(attributes: ['aktif' => false])] as $paket) {
            $html = $this->renderPage('pelanggan.paket.show', 'paket.show', compact('paket'));
            $this->assertStringContainsString('Informasi paket belum tersedia.', $html);
            $this->assertStringNotContainsString('class="detail-booking-link"', $html);
            $this->assertStringNotContainsString('paket=901', $html);
        }
    }

    public function test_portfolio_reuses_gallery_mapping_with_correct_navigation(): void
    {
        $html = $this->renderPage('pelanggan.portofolio', 'portofolio.index');
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $cards = $xpath->query('//*[@id="portofolio-karya"]/ul/li');

        $this->assertSame(10, $cards->length);
        $this->assertSame(4, $xpath->query('//*[@id="portofolio-karya"]/ul/li[contains(@class,"portfolio-extra")]')->length);
        foreach (require resource_path('data/gallery.php') as $index => [$caption, $asset]) {
            $this->assertStringContainsString($caption, $cards->item($index)->textContent);
            $this->assertStringEndsWith('/'.$asset.'.png', $xpath->query('.//img', $cards->item($index))->item(0)->getAttribute('src'));
        }
        $this->assertStringContainsString(route('booking.create'), $html);
        $this->assertStringContainsString('https://www.instagram.com/wevsnap/', $html);
        $this->assertSame(3, $xpath->query('//nav[not(ancestor::noscript)]/a[@aria-current="page"][@href="'.route('portofolio.index').'"]')->length);
    }

    public function test_portfolio_http_route_renders_without_database_setup(): void
    {
        config(['session.driver' => 'array', 'cache.default' => 'array']);

        $this->get(route('portofolio.index'))
            ->assertOk()
            ->assertSee('id="portofolio-karya"', false);
    }
}
