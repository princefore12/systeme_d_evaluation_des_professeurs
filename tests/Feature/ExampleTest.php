<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_redirects_to_anonymous_evaluer_page(): void
    {
        $this->get('/')->assertRedirect(route('evaluer.index'));
        $this->get('/evaluer')->assertOk();
    }
}
