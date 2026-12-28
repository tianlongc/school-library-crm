<?php

namespace App\Console\Commands;

use App\Domain\Loan\Actions\QueueOverdueLoanReminderAction;
use App\Domain\Loan\Queries\LoanQuery;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

#[Signature('loans:queue-overdue-reminders')]
#[Description('Queue first reminders for eligible overdue loans after the configured cutover')]
class QueueOverdueLoanReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(LoanQuery $loanQuery, QueueOverdueLoanReminderAction $action): int
    {
        $configuredStartAt = config(
            'loans.automatic_overdue_reminders_start_at',
        );

        if (
            $configuredStartAt === null
            || (
                is_string($configuredStartAt)
                && trim($configuredStartAt) === ''
            )
        ) {
            $this->info(
                'Automatic overdue reminders are disabled: no cutover is configured.',
            );

            return self::SUCCESS;
        }

        if (! is_string($configuredStartAt)) {
            $this->error(
                'The automatic overdue reminder cutover must be a date string.',
            );

            return self::FAILURE;
        }

        $timezone = config('app.timezone', 'UTC');

        try {
            $cutoverAt = CarbonImmutable::parse(
                trim($configuredStartAt),
                $timezone,
            )->setTimezone($timezone);
        } catch (InvalidFormatException) {
            $this->error(
                'The automatic overdue reminder cutover is not a valid date.',
            );

            return self::FAILURE;
        }

        $queued = 0;
        $skipped = 0;

        $loanQuery->overdue($cutoverAt)
            ->select('loans.id')
            ->whereNull('overdue_reminder_queued_at')
            ->chunkById(
                100,
                function (Collection $loans) use (
                    $action,
                    $cutoverAt,
                    &$queued,
                    &$skipped,
                ): void {
                    foreach ($loans as $loan) {
                        $wasQueued = $action->execute(
                            loanId: (int) $loan->getKey(),
                            automatic: true,
                            dueAtOrAfter: $cutoverAt,
                        );

                        if ($wasQueued) {
                            $queued++;
                        } else {
                            $skipped++;
                        }
                    }
                },
            );

        $this->info(
            "Queued {$queued} overdue reminder(s); skipped {$skipped} candidate(s).",
        );

        return self::SUCCESS;
    }
}
