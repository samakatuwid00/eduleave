<?php

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function bouncedUser(string $email = 'typo@gmial.com'): User
{
    return User::factory()->create([
        'email' => $email,
        'email_verified_at' => null,
        'email_bounced_at' => now(),
        'email_bounce_code' => '5.1.1',
    ]);
}

test('a bounced user is told the address was undeliverable and offered a correction', function () {
    $user = bouncedUser();

    $this->actingAs($user)
        ->get('/verify-email')
        ->assertOk()
        ->assertSee('could not deliver mail', false)
        ->assertSee('typo@gmial.com')
        ->assertSee(route('verification.email.correct'), false)
        // The resend control must be gone, not merely inert — it does nothing
        // while the bounce is recorded.
        ->assertDontSee('resend-verification-button', false);
});

test('a user without a bounce sees the normal screen unchanged', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($user)
        ->get('/verify-email')
        ->assertOk()
        ->assertSee('resend-verification-button', false)
        ->assertDontSee('could not deliver mail', false);
});

test('correcting the address clears the bounce and sends a new verification', function () {
    Notification::fake();
    $user = bouncedUser();

    $this->actingAs($user)
        ->patch('/email/bounced', ['email' => 'correct@gmail.com'])
        ->assertRedirect(route('verification.notice'));

    $user->refresh();
    expect($user->email)->toBe('correct@gmail.com')
        ->and($user->email_bounced_at)->toBeNull()
        ->and($user->email_bounce_code)->toBeNull();

    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

test('the same bounced address is rejected rather than silently re-sent', function () {
    Notification::fake();
    $user = bouncedUser('typo@gmial.com');

    $this->actingAs($user)
        ->patch('/email/bounced', ['email' => 'typo@gmial.com'])
        ->assertSessionHasErrors('email');

    expect($user->refresh()->email_bounced_at)->not->toBeNull();
    Notification::assertNothingSent();
});

test('an address belonging to another account is rejected', function () {
    User::factory()->create(['email' => 'taken@gmail.com']);
    $user = bouncedUser();

    $this->actingAs($user)
        ->patch('/email/bounced', ['email' => 'taken@gmail.com'])
        ->assertSessionHasErrors('email');

    expect($user->refresh()->email)->toBe('typo@gmial.com');
});

test('a user whose address never bounced cannot use the correction endpoint', function () {
    Notification::fake();
    $user = User::factory()->create([
        'email' => 'fine@gmail.com',
        'email_verified_at' => null,
    ]);

    $this->actingAs($user)
        ->patch('/email/bounced', ['email' => 'somethingelse@gmail.com'])
        ->assertRedirect(route('verification.notice'));

    // The endpoint must not double as a general change-email route.
    expect($user->refresh()->email)->toBe('fine@gmail.com');
    Notification::assertNothingSent();
});

test('the correction endpoint requires authentication', function () {
    $this->patch('/email/bounced', ['email' => 'anyone@gmail.com'])
        ->assertRedirect(route('login'));
});
