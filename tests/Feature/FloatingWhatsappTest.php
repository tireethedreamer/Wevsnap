<?php

namespace Tests\Feature;

use Tests\TestCase;

class FloatingWhatsappTest extends TestCase
{
    public function test_floating_contact_uses_configured_admin_number_in_international_format(): void
    {
        config(['wevsnap.whatsapp' => '0812 3456 7890']);
        $this->get('/portofolio')->assertOk()->assertSee('class="floating-whatsapp"', false)
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('Chat Admin Wevsnap melalui WhatsApp');
    }

    public function test_missing_or_invalid_number_never_produces_an_unsafe_or_placeholder_link(): void
    {
        foreach (['', 'javascript:alert(1)', '+62812/evil'] as $number) {
            config(['wevsnap.whatsapp' => $number]);
            $html = view('components.pelanggan.floating-whatsapp')->render();
            $this->assertStringContainsString('aria-disabled="true"', $html);
            $this->assertStringNotContainsString('href=', $html);
        }
    }
}
