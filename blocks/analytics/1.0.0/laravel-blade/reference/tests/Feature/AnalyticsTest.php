<?php

namespace Tests\Feature;

use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    public function test_preview_omits_tracking_and_verification_even_with_values(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['analytics.metrika' => '12345', 'analytics.google' => 'G-EXAMPLE',
            'analytics.yandex_verification' => 'ya-example', 'analytics.google_verification' => 'google-example']);
        $this->withoutVite()->get('/')->assertOk()->assertDontSee('mc.yandex.ru')->assertDontSee('googletagmanager.com')
            ->assertDontSee('yandex-verification')->assertDontSee('google-site-verification');
    }

    public function test_production_renders_configured_tracking_and_verification(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['analytics.metrika' => '12345', 'analytics.google' => 'G-EXAMPLE',
            'analytics.yandex_verification' => 'ya-example', 'analytics.google_verification' => 'google-example']);
        $this->withoutVite()->get('/')->assertOk()->assertSee('mc.yandex.ru')->assertSee('G-EXAMPLE')
            ->assertSee('ya-example')->assertSee('google-example')->assertSee('analytics cookies');
        config(['analytics.notice' => false]);
        $this->get('/')->assertOk()->assertDontSee('analytics cookies')->assertSee('ya-example');
    }
}
