<?php

namespace App\Domain\Loan\Actions;

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Loan\Models\Loan;
use App\Domain\User\Models\User;
use Illuminate\Validation\ValidationException;

class BorrowBookAction
{
    public function __construct(private IssueLoanAction $issueLoanAction) {}

    public function execute(Book $book, User $borrower): Loan
    {
        $member = $borrower->member;

        if ($member === null) {
            throw ValidationException::withMessages([
                'member' => 'A member profile is required to borrow books.',
            ]);
        }

        return $this->issueLoanAction->execute(
            attributes: [
                'member_number' => $member->member_number,
                'isbn' => $book->isbn,
                'due_at' => now()
                    ->addDays(CirculationSetting::current()->loan_period_days)
                    ->endOfDay(),
            ],
            issuedBy: $borrower,
        );
    }
}
