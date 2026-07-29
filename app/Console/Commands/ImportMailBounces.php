<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\BounceCode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webklex\IMAP\Facades\Client;

/**
 * Reads non-delivery reports (NDRs) out of the sending mailbox and suppresses
 * the addresses that permanently failed.
 *
 * Why this exists: SMTP hands off asynchronously. When a user registers with a
 * mistyped address the queued verification mail is accepted by Hostinger, then
 * rejected by the recipient's server minutes later. The app never learns this —
 * the bounce arrives as an email. Left unread, every dead address keeps counting
 * against the shared sending IP, which is what gets the account flagged.
 *
 * Only permanent failures (5.x.x) suppress. Soft failures (4.x.x — full mailbox,
 * greylisting, temporary outage) are transient and must NOT suppress.
 */
class ImportMailBounces extends Command
{
    protected $signature = 'mail:import-bounces
                            {--limit=200 : Maximum messages to examine in one run}
                            {--dry-run : Report what would be suppressed without writing}';

    protected $description = 'Read delivery-status reports from the sending mailbox and suppress hard-bounced addresses';

    public function handle(): int
    {
        if (blank(config('imap.accounts.default.username'))) {
            $this->warn('IMAP is not configured; nothing to do.');

            return self::SUCCESS;
        }

        // Checked before the try/catch below, which catches Throwable and would
        // otherwise report a missing package as "could not connect" — sending
        // whoever reads the scheduler log off to check mailbox credentials while
        // bounces silently never import.
        if (! class_exists(Client::class)) {
            $this->error('webklex/laravel-imap is not installed. Run: composer require webklex/laravel-imap');
            Log::error('Bounce import cannot run: webklex/laravel-imap is missing');

            return self::FAILURE;
        }

        try {
            $client = Client::account('default');
            $client->connect();
        } catch (Throwable $e) {
            // A mailbox we cannot reach is an ops problem, not a failed run —
            // exiting non-zero every 15 minutes would just bury the scheduler log.
            Log::warning('Bounce import could not connect to the mailbox', ['error' => $e->getMessage()]);
            $this->error('Could not connect: '.$e->getMessage());

            return self::SUCCESS;
        }

        $processedFolder = config('imap.accounts.default.folders.processed', 'INBOX.Bounces');
        $dryRun = (bool) $this->option('dry-run');

        $examined = $suppressed = $policy = $soft = 0;

        $messages = $client->getFolderByPath('INBOX')
            ->messages()
            ->unseen()
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($messages as $message) {
            $examined++;

            try {
                $raw = $message->getRawBody();
            } catch (Throwable $e) {
                Log::warning('Unreadable message skipped during bounce import', ['error' => $e->getMessage()]);

                continue;
            }

            [$code, $address] = $this->parseDeliveryStatus($raw);

            if ($code === null || $address === null) {
                continue;   // not an NDR — leave it unread for a human
            }

            $verdict = BounceCode::classify($code);

            if ($verdict === BounceCode::SOFT) {
                $soft++;
                if (! $dryRun) {
                    $message->setFlag('Seen');
                }

                continue;
            }

            if ($verdict === BounceCode::POLICY) {
                // Permanent, but not an invalid address — do NOT suppress. A rising
                // count here is the early warning that our sending reputation is
                // degrading, so it has to be visible without acting on it.
                $policy++;
                Log::warning('Policy rejection during bounce import', ['code' => $code]);

                if (! $dryRun) {
                    $message->setFlag('Seen');
                    $this->fileAway($message, $processedFolder);
                }

                continue;
            }

            // Both branches must apply the same filter, or --dry-run reports
            // addresses that were already suppressed on an earlier run.
            $pending = User::where('email', $address)->whereNull('email_bounced_at');

            $affected = $dryRun
                ? $pending->count()
                : $pending->update([
                    'email_bounced_at' => now(),
                    'email_bounce_code' => $code,
                ]);

            if ($affected > 0) {
                $suppressed++;
                $this->line(($dryRun ? '[dry-run] ' : '')."suppressed {$address} ({$code})");
                // Address is not logged — the code plus the console line above is
                // enough to audit a run without putting PII in the log file.
                Log::info('Suppressed hard-bounced address', ['code' => $code]);
            }

            if (! $dryRun) {
                $message->setFlag('Seen');
                $this->fileAway($message, $processedFolder);
            }
        }

        $this->info("Examined {$examined}, suppressed {$suppressed}, policy-rejected {$policy}, soft bounces ignored {$soft}.");

        return self::SUCCESS;
    }

    /**
     * Move a processed NDR out of the inbox.
     *
     * The hierarchy delimiter is server-specific and Hostinger does not document
     * theirs, so try the configured path and then the other common separator
     * before giving up. Failing to file it away is cosmetic — the message is
     * already flagged Seen and will not be examined again.
     */
    private function fileAway(object $message, string $folder): void
    {
        $candidates = array_unique([
            $folder,
            str_contains($folder, '.') ? str_replace('.', '/', $folder) : str_replace('/', '.', $folder),
        ]);

        foreach ($candidates as $candidate) {
            try {
                $message->move($candidate);

                return;
            } catch (Throwable $e) {
                continue;
            }
        }

        Log::debug('Could not file NDR away; left it read in INBOX', ['tried' => $candidates]);
    }

    /**
     * Pull the status code and failed recipient out of an RFC 3464 report.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function parseDeliveryStatus(string $raw): array
    {
        $code = null;
        $address = null;

        if (preg_match('/^Status:\s*([45]\.\d{1,3}\.\d{1,3})/mi', $raw, $m)) {
            $code = $m[1];
        }

        if (preg_match('/^(?:Final|Original)-Recipient:\s*[^;]*;\s*(.+)$/mi', $raw, $m)) {
            $address = strtolower(trim($m[1], " \t\r\n<>"));
        }

        // Some servers omit the structured report and only bounce in prose.
        if ($code === null && preg_match('/\b(5\.\d{1,3}\.\d{1,3})\b/', $raw, $m)) {
            $code = $m[1];
        }

        return [$code, filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null];
    }
}
