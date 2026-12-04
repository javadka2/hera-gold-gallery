<?php

namespace Tests\Unit;

use App\Services\HomeService;
use ReflectionMethod;
use Tests\TestCase;

class HomeServiceLabelTest extends TestCase
{
    public function test_management_dashboard_formats_english_month_and_day_labels(): void
    {
        $originalLocale = app()->getLocale();
        app()->setLocale('en');

        try {
            $service = app(HomeService::class);
            $month = new ReflectionMethod(HomeService::class, 'localizedMonthLabel');
            $day = new ReflectionMethod(HomeService::class, 'localizedDayLabel');

            $this->assertSame('Jun', $month->invoke($service, '2026-06'));
            $this->assertSame('Wed', $day->invoke($service, '2026-06-10'));
        } finally {
            app()->setLocale($originalLocale);
        }
    }
}
