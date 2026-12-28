<?php

namespace App\Domain\Member\Queries;

use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Member\Models\Member;

class MemberBorrowingEligibilityQuery
{
    /**
     * @return array{eligible: bool, reason: ?string, message: ?string}
     */
    public function evaluate(Member $member): array
    {
        if (! $member->status->canBorrow()) {
            return [
                'eligible' => false,
                'reason' => 'status',
                'message' => sprintf(
                    'Your membership is currently %s. Contact library staff before borrowing.',
                    strtolower($member->status->label()),
                ),
            ];
        }

        if ($member->hasOverdueLoans()) {
            return [
                'eligible' => false,
                'reason' => 'overdue',
                'message' => 'Return your overdue books before borrowing another book.',
            ];
        }

        $limit = CirculationSetting::current()->max_outstanding_loans;

        if ($limit !== null && $member->loans()->whereNull('returned_at')->count() >= $limit) {
            return [
                'eligible' => false,
                'reason' => 'limit',
                'message' => "You have reached the limit of {$limit} outstanding loans. Pending returns count until staff confirms receipt.",
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
            'message' => null,
        ];
    }
}
