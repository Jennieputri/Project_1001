<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_and_logout(): void
    {
        User::factory()->create(['username' => 'instruktur']);

        $this->post('/admin/login', ['username' => 'instruktur', 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_editor_can_enter_but_cannot_manage_users(): void
    {
        User::factory()->create(['username' => 'penulis', 'role' => 'editor']);

        $this->post('/admin/login', ['username' => 'penulis', 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Kelola user');
    }

    public function test_repeated_failures_lock_the_username_even_with_correct_password(): void
    {
        User::factory()->create(['username' => 'instruktur']);

        foreach (range(1, 5) as $attempt)
        {
            $this->post('/admin/login', ['username' => 'instruktur', 'password' => 'salah']);
        }

        $this->post('/admin/login', ['username' => 'instruktur', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(16)->minutes();
        $this->post('/admin/login', ['username' => 'instruktur', 'password' => 'password'])->assertRedirect('/admin');
    }

    public function test_same_account_can_be_used_from_two_sessions(): void
    {
        $admin = User::factory()->create(['username' => 'instruktur']);

        $this->post('/admin/login', ['username' => 'instruktur', 'password' => 'password']);
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->post('/admin/login', ['username' => 'instruktur', 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_stolen_session_with_other_browser_is_dropped(): void
    {
        User::factory()->create(['username' => 'instruktur']);

        $this->withHeader('User-Agent', 'Browser A')->post('/admin/login', ['username' => 'instruktur', 'password' => 'password']);
        $this->app['auth']->forgetGuards();
        $this->withHeader('User-Agent', 'Browser B')->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_browser_update_keeps_the_session(): void
    {
        User::factory()->create(['username' => 'instruktur']);

        $this->withHeader('User-Agent', 'Mozilla/5.0 Chrome/140.0.1')->post('/admin/login', ['username' => 'instruktur', 'password' => 'password']);
        $this->app['auth']->forgetGuards();
        $this->withHeader('User-Agent', 'Mozilla/5.0 Chrome/141.0.0')->get('/admin')->assertOk();
    }

    public function test_session_expires_after_absolute_lifetime(): void
    {
        User::factory()->create(['username' => 'instruktur']);

        $this->post('/admin/login', ['username' => 'instruktur', 'password' => 'password']);
        $this->app['auth']->forgetGuards();
        $this->travel(25)->hours();
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
