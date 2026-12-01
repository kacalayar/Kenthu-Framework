<?php

declare(strict_types=1);

namespace Tests;

final class WelcomeFeatureTest extends FeatureTestCase
{
    public function testHomeAndHealthProbes(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Kenthu Framework');

        $this->get('/health')
            ->assertStatus(200)
            ->assertJsonContains(['status' => 'ok']);

        // Global CsrfMiddleware blocks web POST without token, but skips /api/*
        $this->post('/submit')->assertStatus(419);
        $this->post('/api/unknown')->assertStatus(404);
    }
}
