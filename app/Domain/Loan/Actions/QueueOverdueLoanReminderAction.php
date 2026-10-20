<?php

namespace App\Domain\Loan\Actions;

use App\Domain\Loan\Queries\LoanQuery;
use App\Mail\OverdueLoanReminder;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;
use Throwable;

class QueueOverdueLoanReminderAction
{
    public function __construct(private LoanQuery $loanQuery) {}

    public function execute(int $loanId, bool $automatic = false, ?CarbonInterface $dueAtOrAfter = null): bool
    {
        $eligibleLoans = $this->loanQuery->overdue($dueAtOrAfter);
        $loan = $eligibleLoans
            ->with(['member.user', 'book'])
            ->whereKey($loanId)
            ->first();

        if ($loan === null || blank($loan->member->user->email)) {
            return false;
        }

        $queuedAt = now();
        $claimed = $this->loanQuery->overdue($dueAtOrAfter)
            ->whereKey($loanId)
            ->whereNull('overdue_reminder_queued_at')
            ->update(['overdue_reminder_queued_at' => $queuedAt]);

        if ($automatic && $claimed !== 1) {
            return false;
        }

        if ($claimed !== 1 && ! $this->loanQuery->overdue($dueAtOrAfter)
            ->whereKey($loanId)
            ->exists()) {
            return false;
        }

        try {
            Mail::to($loan->member->user)
                ->queue(new OverdueLoanReminder($loan));
        } catch (Throwable $exception) {
            if ($claimed === 1) {
                $this->loanQuery->overdue($dueAtOrAfter)
                    ->whereKey($loanId)
                    ->where('overdue_reminder_queued_at', $queuedAt)
                    ->update(['overdue_reminder_queued_at' => null]);
            }

            throw $exception;
        }

        return true;
    }
}
