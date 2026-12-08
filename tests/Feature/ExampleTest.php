<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Order Print via WhatsApp');

        Setting::current()->update([
            'admin_whatsapp' => '081234567890',
        ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('https://wa.me/6281234567890', false);
    }
}
