<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
| The confirm-email field was removed deliberately. It taxed every applicant with
| a second entry to prevent a failure that is now recoverable: domain typos are
| caught by the suggester, and a wrong local part surfaces as a bounce the user is
| told about and can correct on the verify-email screen.
|
| These tests pin that decision, so re-adding a `confirmed` rule without revisiting
| the reasoning fails loudly rather than silently reintroducing the friction.
*/

test('registration succeeds without any email confirmation field', function () {
    config()->set('services.turnstile.enabled', false);

    $this->post('/register', [
        'name' => 'Echo User',
        'position' => 'Teacher I',
        'date_employed' => '2025-01-01',
        'sex' => 'Male',
        'date_of_birth' => '1990-01-01',
        'place_of_birth' => 'Naga City',
        'employee_number' => 'TEST-950',
        'personnel' => 'Teaching',
        'station' => 'Test School',
        'civil_status' => 'Single',
        'email' => 'echo@example.com',
        'phone' => '09123456789',
        'password' => 'SecurePass1!',
        'password_confirmation' => 'SecurePass1!',
    ])->assertRedirect();

    $this->assertDatabaseHas('users', ['email' => 'echo@example.com']);
});

test('the form offers the echo-back and no confirm-email input', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('id="email-echo"', false)
        ->assertSee('data-email-echo', false)
        ->assertSee('We will send your verification link to')
        ->assertDontSee('name="email_confirmation"', false);
});

test('the typo suggester hook is still present', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('id="email-suggestion"', false)
        ->assertSee('email-typo-check.js', false);
});
