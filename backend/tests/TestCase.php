<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Origin used for requests that should behave like the SPA (Sanctum stateful).
     */
    protected const SPA_ORIGIN = 'http://localhost';

    public function createApplication(): Application
    {
        /** @var Application $app */
        $app = parent::createApplication();

        // Tables for tests/Fixtures/Models, created together with the real schema.
        $app->make('migrator')->path(__DIR__.'/Fixtures/migrations');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost']]);
    }

    /**
     * Send the following requests as the SPA would, so Sanctum starts a session.
     */
    public function fromSpa(): static
    {
        return $this->withHeaders([
            'Origin' => self::SPA_ORIGIN,
            'Referer' => self::SPA_ORIGIN.'/',
        ]);
    }
}
