<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRbac();
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('form_login', false);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/u/dashboard')->assertRedirect('/login');
    }

    public function test_login_with_username_or_email(): void
    {
        $user = $this->makeUser('Operator', ['username' => 'john', 'email' => 'john@company.test', 'password' => 'secret123']);

        $this->ajax()->post('/login', ['username' => 'john', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.redirect', route('dashboard.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('log_aktivitas', ['user_id' => $user->id, 'action' => 'LOGIN']);

        $this->post('/logout');
        $this->assertGuest();

        $this->ajax()->post('/login', ['username' => 'john@company.test', 'password' => 'secret123'])->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->makeUser('Operator', ['username' => 'john', 'password' => 'secret123']);

        $this->ajax()->post('/login', ['username' => 'john', 'password' => 'wrong'])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
        $this->assertGuest();
    }

    public function test_login_requires_fields(): void
    {
        $this->ajax()->post('/login', [])->assertStatus(422)->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->makeUser('Operator', ['username' => 'john', 'password' => 'secret123', 'is_active' => false]);

        $this->ajax()->post('/login', ['username' => 'john', 'password' => 'secret123'])->assertStatus(403);
        $this->assertGuest();
    }

    public function test_locked_after_too_many_failed_attempts(): void
    {
        $this->makeUser('Operator', ['username' => 'john', 'password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->ajax()->post('/login', ['username' => 'john', 'password' => 'wrong'])->assertStatus(422);
        }

        // Password benar pun ditolak selama terkunci.
        $this->ajax()->post('/login', ['username' => 'john', 'password' => 'secret123'])
            ->assertStatus(429);
        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->makeUser('Operator');
        $this->actingAs($user)->get('/u/dashboard')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/u/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_authenticated_user_cannot_open_login_page(): void
    {
        $this->actingAs($this->makeUser('Operator'))->get('/login')->assertRedirect(route('dashboard.index'));
    }

    public function test_logout_is_logged(): void
    {
        $user = $this->makeUser('Operator');
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertTrue(LogAktivitas::where('user_id', $user->id)->where('action', 'LOGOUT')->exists());
        $this->assertGuest();
    }
}
