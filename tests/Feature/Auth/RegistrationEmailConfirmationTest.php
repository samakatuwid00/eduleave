<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test User',
        'position' => 'Teacher I',
        'date_employed' => '2025-01-01',
        'sex' => 'Male',
        'date_of_birth' => '1990-01-01',
        'place_of_birth' => 'Naga City',
        'employee_number' => 'TEST-900',
        'personnel' => 'Teaching',
        'station' => 'Test School',
        'civil_status' => 'Single',
        'email' => 'confirmed@example.com',
        'email_confirmation' => 'confirmed@example.com',
        'phone' => '09123456789',
        'password' => 'SecurePass1!',
        'password_confirmation' => 'SecurePass1!',
    ], $overrides);
}

beforeEach(fn () => config()->set('services.turnstile.enabled', false));

test('a mismatched confirmation address is rejected', function () {
    $this->post('/register', registrationPayload([
        'email_confirmation' => 'different@example.com',
    ]))->assertSessionHasErrors('email');

    $this->assertDatabaseMissing('users', ['email' => 'confirmed@example.com']);
});

test('a missing confirmation address is rejected', function () {
    $payload = registrationPayload();
    unset($payload['email_confirmation']);

    $this->post('/register', $payload)->assertSessionHasErrors('email');

    $this->assertDatabaseMissing('users', ['email' => 'confirmed@example.com']);
});

test('a matching confirmation address registers normally', function () {
    $this->post('/register', registrationPayload())->assertRedirect();

    $this->assertDatabaseHas('users', ['email' => 'confirmed@example.com']);
});

test('the registration form renders both email fields and the suggestion hook', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('name="email"', false)
        ->assertSee('name="email_confirmation"', false)
        ->assertSee('id="email-suggestion"', false)
        ->assertSee('email-typo-check.js', false);
});
