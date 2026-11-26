<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_page_redirects_to_a_localized_url(): void
    {
        $this->withHeader('Accept-Language', 'es')->get('/')->assertRedirect('/es');
    }
}
