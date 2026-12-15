<?php

namespace Tests\Feature;

use Tests\TestCase;

class BaitulMakmurOrangeThemeTest extends TestCase
{
    public function test_baitul_makmur_stylesheet_uses_vibrant_logo_orange_palette(): void
    {
        $css = file_get_contents(public_path('css/baitul-makmur.css'));
        $this->assertNotFalse($css);

        $this->assertStringContainsString('--bmos-orange: #f58222;', $css);
        $this->assertStringContainsString('--bmos-terracotta: #e45527;', $css);
        $this->assertStringContainsString('#ed6926', $css);
        $this->assertStringContainsString('#fbbf24', $css);
        $this->assertStringContainsString('--bmos-font: "Nunito"', $css);
        $this->assertStringContainsString('--bmos-font-display: "Outfit"', $css);
        $this->assertStringContainsString('.fi-topbar-database-notifications-btn', $css);
        $this->assertStringNotContainsString('#343329', $css);
        $this->assertStringNotContainsString('#39352b', $css);
    }

    public function test_bmos_styles_component_loads_v5_stylesheet_and_aesthetic_fonts(): void
    {
        $blade = file_get_contents(resource_path('views/components/bmos-styles.blade.php'));
        $this->assertNotFalse($blade);
        $this->assertStringContainsString('baitul-makmur.css', $blade);
        $this->assertStringContainsString('?v=15', $blade);
        $this->assertStringContainsString('family=Nunito', $blade);
        $this->assertStringContainsString('family=Outfit', $blade);
    }
}
