<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200)
        ->assertSee('placeholder="e.g. juan.delacruz@deped.gov.ph"', false)
        ->assertSee('name="civil_status"', false)
        ->assertSee('Select Civil Status')
        // The static hint is replaced by a live checklist whose rows mirror
        // Rules\Password in RegisteredUserController.
        ->assertSee('data-password-checklist', false)
        ->assertSee('At least 8 characters')
        ->assertSee('Upper and lower case letter')
        ->assertSee('At least one number')
        ->assertSee('At least one symbol')
        ->assertSee('Both passwords match');
});

test('new users can register', function () {
    config()->set('services.turnstile.enabled', false);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'position' => 'Teacher I',
        'date_employed' => '2025-01-01',
        'sex' => 'Male',
        'date_of_birth' => '1990-01-01',
        'place_of_birth' => 'Naga City',
        'employee_number' => 'TEST-001',
        'personnel' => 'Teaching',
        'station' => 'Test School',
        'civil_status' => 'Single',
        'email' => 'test@example.com',
        'email_confirmation' => 'test@example.com',
        'phone' => '09123456789',
        'password' => 'SecurePass1!',
        'password_confirmation' => 'SecurePass1!',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/user/dashboard/warning');
    $this->assertDatabaseHas('employee_profiles', [
        'employee_number' => 'TEST-001',
        'personnel_type_id' => 1,
    ]);
});

test('registration rejects unsupported civil status and weak passwords', function () {
    config()->set('services.turnstile.enabled', false);

    $this->from('/register')->post('/register', [
        'name' => 'Test User',
        'position' => 'Teacher I',
        'date_employed' => '2025-01-01',
        'sex' => 'Male',
        'date_of_birth' => '1990-01-01',
        'place_of_birth' => 'Naga City',
        'employee_number' => 'TEST-002',
        'personnel' => 'Teaching',
        'station' => 'Test School',
        'civil_status' => 'Other',
        'email' => 'test-two@example.com',
        'email_confirmation' => 'test-two@example.com',
        'phone' => '09123456789',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect('/register')
        ->assertSessionHasErrors(['civil_status', 'password']);
});
