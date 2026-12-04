<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('login page loads for guests', function (): void {
    $this->get('/login')->assertOk()->assertSee('Login');
});

test('login with demonstration credentials works', function (): void {
    // Mirrors the seeded demonstration login documented in the README.
    User::factory()->create([
        'name' => 'Administrator',
        'email' => 'admin@mis.demo',
        'password' => Hash::make('password'),
        'role' => 'admin',
    ]);

    $response = $this->post('/login', [
        'email' => 'admin@mis.demo',
        'password' => 'password',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs(User::where('email', 'admin@mis.demo')->firstOrFail());
    $this->get('/dashboard')->assertOk();
});

test('login with a wrong password fails', function (): void {
    User::factory()->create([
        'name' => 'Administrator',
        'email' => 'admin@mis.demo',
        'password' => Hash::make('password'),
        'role' => 'admin',
    ]);

    $response = $this->post('/login', [
        'email' => 'admin@mis.demo',
        'password' => 'incorrect-password',
    ]);

    $response->assertSessionHasErrors();
    $this->assertGuest();
});

test('logout works', function (): void {
    $user = actingAsRole('admin');

    $this->assertAuthenticatedAs($user);

    $response = $this->post('/logout');

    $response->assertRedirect('/login');
    $this->assertGuest();
});

test('guests cannot reach protected pages', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/members')->assertRedirect('/login');
    $this->get('/loans')->assertRedirect('/login');
    $this->get('/reports/outstanding')->assertRedirect('/login');
});
