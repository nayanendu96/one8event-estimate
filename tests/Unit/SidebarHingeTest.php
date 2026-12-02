<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SidebarHingeTest extends TestCase
{
    public function test_the_menu_hinge_stays_a_small_tab(): void
    {
        $css = file_get_contents(dirname(__DIR__, 2).'/public/css/admin.css');
        $layout = file_get_contents(dirname(__DIR__, 2).'/resources/views/layouts/admin.blade.php');

        $hinge = $this->rule($css, '.sideHinge');
        $dock = $this->rule($css, '.sideDock');

        $this->assertSame('16px', $this->declaration($hinge, 'width'));
        $this->assertSame('56px', $this->declaration($hinge, 'height'));
        $this->assertSame('16px', $this->declaration($dock, 'width'));
        $this->assertStringNotContainsString('clip-path', $css);
        $this->assertStringNotContainsString('sideWave', $layout);
    }

    private function rule(string $css, string $selector): string
    {
        $pattern = '/'.preg_quote($selector, '/').'\s*\{([^}]*)\}/';
        $this->assertSame(1, preg_match($pattern, $css, $matches), $selector.' rule was not found.');

        return $matches[1];
    }

    private function declaration(string $rule, string $property): string
    {
        $pattern = '/'.preg_quote($property, '/').'\s*:\s*([^;]+);/';
        $this->assertSame(1, preg_match($pattern, $rule, $matches), $property.' was not found.');

        return trim($matches[1]);
    }
}
