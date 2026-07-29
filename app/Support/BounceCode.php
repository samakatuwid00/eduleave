<?php

namespace App\Support;

/**
 * Classifies an SMTP enhanced status code (RFC 3463) from a delivery-status report.
 *
 * A 5.x.x code means "permanent", but permanent is not the same as "this mailbox
 * does not exist", and only the latter justifies suppressing an address.
 *
 * Both cases below were captured from real Hostinger reports on 2026-07-29:
 *
 *   550 5.1.1 <no-such-user@card.eduleave.com>: Recipient address rejected
 *       -> the mailbox is genuinely gone. Suppress.
 *
 *   554 5.7.1 <no-such-user@test.eduleave.com>: Relay access denied
 *       -> the relay refused on policy grounds. The mailbox was never tested.
 *          Suppressing here would silently cut off a valid user, and 5.7.x is
 *          exactly what a provider returns when it starts throttling a sender on
 *          reputation — so the whole point is to see it WITHOUT acting on it.
 */
final class BounceCode
{
    public const SUPPRESS = 'suppress';

    public const POLICY = 'policy';

    public const SOFT = 'soft';

    public static function classify(?string $code): string
    {
        if ($code === null || ! str_starts_with($code, '5')) {
            // 4.x.x is transient — full mailbox, greylisting, a server that is
            // down right now. Retrying is the correct response, not suppression.
            return self::SOFT;
        }

        return in_array($code, self::suppressCodes(), true)
            ? self::SUPPRESS
            : self::POLICY;
    }

    /**
     * @return list<string>
     */
    private static function suppressCodes(): array
    {
        return array_values(array_filter(array_map(
            'trim',
            (array) config('mail.bounce_suppress_codes', [])
        )));
    }
}
