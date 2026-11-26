<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_page_returns_a_successful_response(): void
    {
        $this->get('/')->assertOk();
    }
}
