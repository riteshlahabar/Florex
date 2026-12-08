<?php

declare(strict_types=1);

namespace Tests\Feature;

use Florex\Admin\Http\Middleware\EnsureAdminCan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_response_carries_the_baseline_security_headers(): void
    {
        foreach (['/login', '/api/v1/app/version', '/admin/login'] as $path) {
            $this->get($path)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function test_hsts_is_sent_only_over_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_the_web_otp_steps_are_rate_limited(): void
    {
        // Sending is faked: this test is about the limiter, not the mailbox.
        Mail::fake();

        for ($i = 0; $i < 8; $i++) {
            $this->post(route('login.store'), ['email' => "caller{$i}@example.com"]);
        }

        $this->post(route('login.store'), ['email' => 'caller9@example.com'])->assertStatus(429);
    }

    public function test_admin_ability_checks_rerun_on_livewire_updates(): void
    {
        $this->assertContains(EnsureAdminCan::class, Livewire::getPersistentMiddleware());
    }
}
