<?php

namespace App\Http\Controllers\Member;

use App\Domain\Book\Models\Book;
use App\Domain\Book\Queries\BookQuery;
use App\Domain\Loan\Actions\BorrowBookAction;
use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Http\Resources\LoanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MemberBookController extends Controller
{
    public function index(Request $request, BookQuery $bookQuery): Response
    {
        $member = $request->user()->member()->with(['user.roles'])->first();

        abort_if($member === null, 403);

        Gate::authorize('browseCatalogue', $member);

        $search = (string) $request->string('search')->trim();

        return Inertia::render('Member/Books/Index', [
            'books' => BookResource::collection(
                $bookQuery->getMemberCatalog(
                    member: $member,
                    search: $search,
                ),
            ),
            'filters' => [
                'search' => $search,
            ],
            'borrowingEligibility' => $this->borrowingEligibility($member),
            'circulationSettings' => CirculationSetting::current()->values(),
        ]);
    }

    public function borrow(Book $book, Request $request, BorrowBookAction $action): JsonResponse
    {
        Gate::authorize('borrow', Loan::class);

        $loan = $action->execute(
            book: $book,
            borrower: $request->user(),
        );

        $loan->load(['member.user', 'book', 'issuedBy', 'returnedBy']);

        return response()->json([
            'message' => 'Book borrowed successfully.',
            'loan' => LoanResource::make($loan)->resolve($request),
        ], 201);
    }

    /**
     * @return array{eligible: bool, message: string|null}
     */
    private function borrowingEligibility(Member $member): array
    {
        if (! $member->status->canBorrow()) {
            return [
                'eligible' => false,
                'message' => sprintf(
                    'Your membership is currently %s. Contact library staff before borrowing.',
                    strtolower($member->status->label()),
                ),
            ];
        }

        if ($member->hasOverdueLoans()) {
            return [
                'eligible' => false,
                'message' => 'Return your overdue books before borrowing another book.',
            ];
        }

        $limit = CirculationSetting::current()->max_outstanding_loans;
        if ($limit !== null && $member->loans()->whereNull('returned_at')->count() >= $limit) {
            return [
                'eligible' => false,
                'message' => "You have reached the limit of {$limit} outstanding loans. Pending returns count until staff confirms receipt.",
            ];
        }

        return [
            'eligible' => true,
            'message' => null,
        ];
    }
}
