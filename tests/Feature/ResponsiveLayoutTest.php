<?php

namespace Tests\Feature;

use Tests\TestCase;

class ResponsiveLayoutTest extends TestCase
{
    public function test_header_landing_punya_tombol_dan_panel_navigasi_mobile(): void
    {
        $this->withoutVite();
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('aria-controls="landing-mobile-nav"', false);
        $response->assertSee('aria-expanded="false"', false);
        $response->assertSee('id="landing-mobile-nav"', false);
        $response->assertSee("toggleMobileNav('landing-mobile-nav'", false);
    }
}
