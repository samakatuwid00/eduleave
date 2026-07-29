<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/**
 * Lets a user whose address was rejected as undeliverable correct it themselves.
 *
 * Without this the account is a dead end: ImportMailBounces sets
 * email_bounced_at, User::sendEmailVerificationNotification() then returns early,
 * and the person waits for mail that will never be sent with no way to fix it.
 */
class BouncedEmailController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Only a bounced address is correctable here. Anyone else already has a
        // working resend button, and this route must not become a general
        // change-email endpoint that skips the usual confirmation.
        if (! $user->hasBouncedEmail()) {
            return redirect()->route('verification.notice');
        }

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                config('mail.validate_email_dns') ? 'email:rfc,dns' : 'email:rfc',
                'max:255',
                // Ignores this user's own row so the "already taken" message is
                // reserved for a genuine clash with someone else's account.
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
        ], [
            'email.unique' => __('That email address is already registered to another account.'),
        ]);

        if (mb_strtolower($validated['email']) === mb_strtolower($user->email)) {
            return back()->withErrors([
                'email' => __('That is the same address that was rejected. Please enter a different one.'),
            ]);
        }

        // The bounce flags must be cleared before sending: the notification
        // short-circuits while email_bounced_at is set.
        $user->forceFill([
            'email' => $validated['email'],
            'email_bounced_at' => null,
            'email_bounce_code' => null,
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();
        RateLimiter::hit($user->verificationEmailCooldownKey(), 60);

        return redirect()->route('verification.notice')
            ->with('status', 'verification-link-sent');
    }
}
