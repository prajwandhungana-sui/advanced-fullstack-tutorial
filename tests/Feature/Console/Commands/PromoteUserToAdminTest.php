<?php

namespace Tests\Feature\Console\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoteUserToAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_grants_admin_access_to_an_existing_account(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:make-admin', ['email' => $user->email])
            ->expectsOutput("Administrator access granted to {$user->name}.")
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_it_fails_when_the_email_does_not_match_an_account(): void
    {
        $this->artisan('app:make-admin', ['email' => 'missing@example.com'])
            ->expectsOutput('No account found with that email address.')
            ->assertExitCode(1);
    }

    public function test_registration_creates_a_regular_user_account(): void
    {
        $this->post('/register', [
            'name' => 'New Member',
            'email' => 'member@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect('/tasks');

        $this->assertDatabaseHas('users', [
            'email' => 'member@example.com',
            'role' => 'user',
        ]);
    }

    public function test_admin_and_user_accounts_use_the_same_login_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Admins and users sign in here')
            ->assertSee('Sign in');

        $this->get('/register')
            ->assertOk()
            ->assertSee('New accounts start as User')
            ->assertDontSee('name="role"', false);
    }
}
