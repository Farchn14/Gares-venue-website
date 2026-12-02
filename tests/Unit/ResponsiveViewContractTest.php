<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ResponsiveViewContractTest extends TestCase
{
    public function test_detail_lapangan_uses_two_row_schedule_widget_with_equal_filters(): void
    {
        $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/penyewa/detail-lapangan.blade.php');

        $this->assertStringContainsString('id="booking-schedule-widget"', $view);
        $this->assertStringContainsString('grid-cols-2 gap-3', $view);
        $this->assertStringContainsString('Filter Cabor', $view);
        $this->assertStringContainsString('date-strip-scroll', $view);
    }

    public function test_schedule_widget_returns_to_one_row_at_the_md_breakpoint(): void
    {
        $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/penyewa/detail-lapangan.blade.php');

        $this->assertStringContainsString('hidden md:inline-flex', $view);
        $this->assertStringContainsString('md:order-5', $view);
        $this->assertStringContainsString('md:hidden', $view);
        $this->assertStringContainsString('max-width: 767px', $view);
    }

    public function test_shared_styles_protect_mobile_viewports_and_lazy_images(): void
    {
        $styles = file_get_contents(dirname(__DIR__, 2).'/resources/css/app.css');
        $pesanan = file_get_contents(dirname(__DIR__, 2).'/resources/views/penyewa/pesanan.blade.php');

        $this->assertStringContainsString('.app-shell', $styles);
        $this->assertStringContainsString('overflow-x: hidden', $styles);
        $this->assertStringContainsString('loading="lazy" decoding="async"', $pesanan);
    }
}
