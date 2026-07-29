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

test('the form asks for the email once, with no confirmation field', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('name="email"', false)
        ->assertDontSee('name="email_confirmation"', false)
        // The echo-back was removed too: on a form this long it added a line of
        // chrome for a case the bounce notice already recovers from.
        ->assertDontSee('We will send your verification link to');
});

test('the typo suggester hook is still present', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('id="email-suggestion"', false)
        ->assertSee('email-typo-check.js', false);
});

test('the suggestion starts hidden and the stylesheet honours that', function () {
    // The markup half.
    $this->get('/register')
        ->assertOk()
        ->assertSee('id="email-suggestion" class="email-suggestion" hidden', false);

    // The CSS half. `hidden` is only display:none in the UA stylesheet, so the
    // author `display: block` on .email-suggestion overrode it and a bare
    // "Did you mean ?" rendered under an empty field. No PHP test can see a
    // stylesheet render, so assert the paired rule exists.
    $css = file_get_contents(public_path('assets/css/auth-register.css'));

    expect($css)->toContain('.email-suggestion[hidden]');
});
