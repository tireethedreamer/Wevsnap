<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use Illuminate\Http\Request;
use Tests\TestCase;

class CustomerLayoutTest extends TestCase
{
    private function renderHomeForRoute(string $routeName, array $pakets = []): string
    {
        // Render the frontend without invoking controllers or querying the database.
        $request = Request::create('/');
        $route = app('router')->getRoutes()->getByName($routeName);
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);

        return view('pelanggan.beranda', ['pakets' => collect($pakets)])->render();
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

    public function test_missing_packages_show_an_honest_empty_state_without_fake_prices(): void
    {
        $html = $this->renderHomeForRoute('beranda');

        $this->assertStringContainsString('Informasi paket belum tersedia.', $html);
        $this->assertStringNotContainsString('Rp300.000', $html);
        $this->assertStringNotContainsString('Standby 6 jam', $html);
    }

    public function test_package_cards_use_supplied_data_escape_content_and_hide_inactive_packages(): void
    {
        $emerald = new PaketLayanan(['nama_paket' => 'Emerald Moment', 'harga' => '1234567.89', 'durasi_jam' => 7, 'deskripsi' => '<script>alert(1)</script>', 'aktif' => true]);
        $emerald->id = 901;
        $sapphire = new PaketLayanan(['nama_paket' => 'Sapphire Moment', 'harga' => '0.00', 'durasi_jam' => 0, 'deskripsi' => '[DEMO] Belum dikonfirmasi mitra.', 'aktif' => true]);
        $sapphire->id = 902;
        $inactive = new PaketLayanan(['nama_paket' => 'Paket nonaktif pengujian', 'aktif' => false]);
        $inactive->id = 903;
        $html = $this->renderHomeForRoute('beranda', [$emerald, $inactive, $sapphire]);

        $this->assertStringContainsString('Rp1.234.567,89', $html);
        $this->assertStringContainsString('Durasi 7 jam', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('Harga belum dikonfirmasi', $html);
        $this->assertStringContainsString('Data demo · bukan penawaran resmi', $html);
        $this->assertStringNotContainsString('Paket nonaktif pengujian', $html);
        $this->assertStringNotContainsString('Rp0', $html);
        $this->assertStringContainsString(route('paket.show', ['paket' => 901]), $html);
        $this->assertLessThan(strpos($html, 'Emerald Moment'), strpos($html, 'Sapphire Moment'));
    }

    public function test_gallery_and_testimonials_have_accessible_scroll_regions_and_illustration_labels(): void
    {
        $document = new \DOMDocument;
        @$document->loadHTML($this->renderHomeForRoute('beranda'));
        $xpath = new \DOMXPath($document);

        foreach (['galeri-karya', 'testimoni-ilustratif'] as $id) {
            $this->assertSame(1, $xpath->query('//*[@id="'.$id.'"][@role="region"][@tabindex="0"]')->length);
            $this->assertSame(10, $xpath->query('//*[@id="'.$id.'"]/ul/li')->length);
        }
        $labels = $xpath->query('//*[@id="testimoni-ilustratif"]//p[@class="testimonial-label"]');
        $this->assertSame(10, $labels->length);
        foreach ($labels as $label) {
            $this->assertStringContainsString('Ilustrasi · bukan ulasan asli', $label->textContent);
        }
        $this->assertSame(1, $xpath->query('//section[@aria-label="Ajukan booking Wevsnap"]//a[@href="'.route('cek-progres.form').'"]')->length);
    }

    public function test_gallery_preserves_one_ordered_image_caption_mapping_without_breakpoint_sources(): void
    {
        $document = new \DOMDocument;
        @$document->loadHTML($this->renderHomeForRoute('beranda'));
        $xpath = new \DOMXPath($document);
        $cards = $xpath->query('//*[@id="galeri-karya"]/ul/li');
        $expected = [
            ['Wedding Story', 'a79bc'], ['Prewedding', '56fcc'],
            ['Behind the Scenes', '275e0'], ['Tim Dokumentasi', 'f6e51'],
            ['On Location', '6e2f2'], ['Wedding Highlights', '6de9a'],
            ['Momen Pilihan', 'a79bc'], ['Persiapan Acara', '275e0'],
            ['Tim Kreatif', '6e2f2'], ['Dokumentasi', '6de9a'],
        ];

        $this->assertSame(10, $cards->length);
        $this->assertSame(0, $xpath->query('//*[@id="galeri-karya"]//source')->length);
        foreach ($expected as $index => [$caption, $asset]) {
            $images = $xpath->query('.//img', $cards->item($index));
            $this->assertSame(1, $images->length);
            $this->assertStringEndsWith('/gallery/'.$asset.'.png', $images->item(0)->getAttribute('src'));
            $this->assertStringContainsString($caption, $xpath->query('.//figcaption', $cards->item($index))->item(0)->textContent);
            $this->assertSame('Dokumentasi Wevsnap — '.$caption, $images->item(0)->getAttribute('alt'));
        }
    }
}
