<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // View memakai @vite/@fonts; test tidak bergantung pada hasil npm run build.
        $this->withoutVite();
    }
}
