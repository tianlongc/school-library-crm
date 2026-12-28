<?php

namespace App\Domain\Loan\Actions;

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Models\LoanRenewal;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RenewLoanAction
{
    public function execute(Loan $loan, User $renewedBy): Loan
    {
        return DB::transaction(function () use ($loan, $renewedBy): Loan {
            $lockedLoan = Loan::query()
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $member = Member::query()
                ->whereKey($lockedLoan->member_id)
                ->lockForUpdate()
                ->firstOrFail();

            $book = Book::withTrashed()
                ->whereKey($lockedLoan->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            $settings = CirculationSetting::current();
            $this->ensureRenewable($lockedLoan, $member, $book, $settings->max_renewals);

            $previousDueAt = $lockedLoan->due_at->copy();
            $newDueAt = $previousDueAt->copy()->addDays($settings->renewal_period_days)->endOfDay();

            $lockedLoan->renewals()->create([
                'renewed_by_user_id' => $renewedBy->id,
                'previous_due_at' => $previousDueAt,
                'new_due_at' => $newDueAt,
            ]);

            $lockedLoan->forceFill([
                'due_at' => $newDueAt,
            ])->save();

            return $lockedLoan->refresh();
        });
    }

    private function ensureRenewable(Loan $loan, Member $member, Book $book, int $maxRenewals): void
    {
        if ($loan->returned_at !== null) {
            throw ValidationException::withMessages([
                'loan' => 'Returned loans cannot be renewed.',
            ]);
        }

        if ($loan->return_requested_at !== null) {
            throw ValidationException::withMessages([
                'loan' => 'A loan with a pending return request cannot be renewed.',
            ]);
        }

        if ($loan->due_at->isPast()) {
            throw ValidationException::withMessages([
                'loan' => 'Overdue loans cannot be renewed.',
            ]);
        }

        if (! $member->status->canBorrow()) {
            throw ValidationException::withMessages([
                'member' => 'This member is not eligible to renew loans.',
            ]);
        }

        $hasOtherOverdueLoan = Loan::query()
            ->where('member_id', $member->id)
            ->whereKeyNot($loan->id)
            ->whereNull('returned_at')
            ->where('due_at', '<', now())
            ->exists();

        if ($hasOtherOverdueLoan) {
            throw ValidationException::withMessages([
                'member' => 'This member has another overdue loan.',
            ]);
        }

        if ($book->trashed()) {
            throw ValidationException::withMessages([
                'book' => 'Archived books cannot be renewed.',
            ]);
        }

        $renewalCount = LoanRenewal::query()
            ->where('loan_id', $loan->id)
            ->count();

        if ($renewalCount >= $maxRenewals) {
            throw ValidationException::withMessages([
                'loan' => match ($maxRenewals) {
                    0 => 'Renewals are currently disabled.',
                    1 => 'This loan has already been renewed.',
                    default => 'This loan has reached the renewal limit.',
                },
            ]);
        }
    }
}
