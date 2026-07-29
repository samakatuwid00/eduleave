<?php

use App\Support\BounceCode;

/*
| Codes below are taken from real delivery-status reports produced by Hostinger
| against test.eduleave.com on 2026-07-29 — not invented. The 5.7.1 case is the
| one that matters: before this classification existed it suppressed the address,
| which is what would silently cut off valid users the moment a provider began
| throttling us on reputation.
*/

test('an unknown mailbox suppresses the address', function () {
    // 550 5.1.1 <no-such-user@card.eduleave.com>: Recipient address rejected
    expect(BounceCode::classify('5.1.1'))->toBe(BounceCode::SUPPRESS);
});

test('a relay policy rejection does not suppress the address', function () {
    // 554 5.7.1 <no-such-user@test.eduleave.com>: Relay access denied
    expect(BounceCode::classify('5.7.1'))->toBe(BounceCode::POLICY);
});

test('permanent codes that are not invalid-address codes are graded policy', function (string $code) {
    expect(BounceCode::classify($code))->toBe(BounceCode::POLICY);
})->with([
    '5.7.26',  // DMARC / auth failure
    '5.7.509', // sender reputation
    '5.2.2',   // mailbox full, usually recovers
    '5.4.4',   // routing / DNS
    '5.1.7',   // bad SENDER address — says nothing about the recipient
]);

test('transient codes are graded soft', function (string $code) {
    expect(BounceCode::classify($code))->toBe(BounceCode::SOFT);
})->with(['4.2.2', '4.4.1', '4.7.1']);

test('a missing code is treated as soft rather than suppressing', function () {
    expect(BounceCode::classify(null))->toBe(BounceCode::SOFT);
});

test('every configured suppress code classifies as suppress', function () {
    foreach (config('mail.bounce_suppress_codes') as $code) {
        expect(BounceCode::classify($code))->toBe(BounceCode::SUPPRESS);
    }
});

test('emptying the config suppresses nothing', function () {
    config()->set('mail.bounce_suppress_codes', []);

    expect(BounceCode::classify('5.1.1'))->toBe(BounceCode::POLICY);
});
