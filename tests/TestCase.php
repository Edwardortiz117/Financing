<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas no dependen de que exista public/build (npm run build).
        $this->withoutVite();

        // Las pruebas nunca llaman a Gemini de verdad ni usan la clave del .env real.
        config(['services.gemini.key' => null]);
        Http::preventStrayRequests();
    }
}
