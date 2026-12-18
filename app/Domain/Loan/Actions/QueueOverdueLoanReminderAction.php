<?php

namespace App\Domain\Loan\Actions;

use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Queries\LoanQuery;
use App\Mail\OverdueLoanReminder;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class QueueOverdueLoanReminderAction
{
    private const CooldownSeconds = 60;

    public function __construct(private LoanQuery $loanQuery) {}

    public function execute(int $loanId, bool $automatic = false, ?CarbonInterface $dueAtOrAfter = null): bool
    {
        $eligibleLoans = $this->loanQuery->overdue($dueAtOrAfter);
        $loan = $eligibleLoans
            ->with(['member.user', 'book'])
            ->whereKey($loanId)
            ->first();

        if ($loan === null || blank($loan->member?->user?->email)) {
            return false;
        }

        if ($automatic && $loan->overdue_reminder_queued_at !== null) {
            return false;
        }

        $queuedAt = now()->startOfSecond();
        $lastQueuedAt = $loan->overdue_reminder_last_queued_at ?? $loan->overdue_reminder_queued_at;

        if ($lastQueuedAt?->gt($queuedAt->copy()->subSeconds(self::CooldownSeconds))) {
            throw ValidationException::withMessages([
                'reminder' => 'Please wait 60 seconds before sending another reminder for this loan.',
            ]);
        }

        $claimed = $this->loanQuery->overdue($dueAtOrAfter)
            ->whereKey($loanId)
            ->where('overdue_reminder_last_queued_at', $loan->overdue_reminder_last_queued_at)
            ->when($automatic, fn (Builder $query): Builder => $query->whereNull('overdue_reminder_queued_at'))
            ->update([
                'overdue_reminder_queued_at' => $loan->overdue_reminder_queued_at ?? $queuedAt,
                'overdue_reminder_last_queued_at' => $queuedAt,
            ]);

        if ($automatic && $claimed !== 1) {
            return false;
        }

        if ($claimed !== 1) {
            if (! $this->loanQuery->overdue($dueAtOrAfter)->whereKey($loanId)->exists()) {
                return false;
            }

            throw ValidationException::withMessages([
                'reminder' => 'Please wait 60 seconds before sending another reminder for this loan.',
            ]);
        }

        try {
            Mail::to($loan->member->user)
                ->queue(new OverdueLoanReminder($loan));
        } catch (Throwable $exception) {
            Loan::query()
                ->whereKey($loanId)
                ->where('overdue_reminder_last_queued_at', $queuedAt)
                ->update([
                    'overdue_reminder_queued_at' => $loan->overdue_reminder_queued_at,
                    'overdue_reminder_last_queued_at' => $loan->overdue_reminder_last_queued_at,
                ]);

            throw $exception;
        }

        return true;
    }
}
