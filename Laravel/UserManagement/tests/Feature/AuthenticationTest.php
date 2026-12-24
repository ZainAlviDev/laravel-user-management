<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_redirect_and_sign_out(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->seed();
        $this->post('/login', ['email' => 'ali@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'ALI@example.test', 'password' => 'RosterDemo!27'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Ali')->assertViewHas('actions', [
            'View' => true, 'Create' => false, 'Update' => false, 'Delete' => true,
        ]);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
    }

    public function test_existing_accounts_and_permissions_survive_reseeding(): void
    {
        $this->seed();
        $ali = User::where('email', 'ali@example.test')->firstOrFail();
        $ali->permissionOverrides()->detach();
        $hash = $ali->password;
        $this->seed();
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('permissions', 22);
        $this->assertDatabaseCount('user_permission', 0);
        $this->assertSame($hash, $ali->refresh()->password);
    }
}
