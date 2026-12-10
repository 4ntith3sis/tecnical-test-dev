<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $database = config('database.connections.'.config('database.default').'.database');
        if (app()->environment() !== 'testing' || $database !== 'deskora_test') {
            throw new \RuntimeException('Refusing to run tests unless APP_ENV=testing and the active database is deskora_test.');
        }
    }
}
