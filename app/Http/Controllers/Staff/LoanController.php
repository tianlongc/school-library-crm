<?php

namespace App\Http\Controllers\Staff;

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Actions\IssueLoanAction;
use App\Domain\Loan\Actions\RenewLoanAction;
use App\Domain\Loan\Actions\RequestLoanReturnAction;
use App\Domain\Loan\Actions\ReturnLoanAction;
use App\Domain\Loan\Enums\LoanStatus;
use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Queries\LoanQuery;
use App\Domain\Member\Models\Member;
use App\Http\Controllers\Controller;
use App\Http\Requests\Loan\IssueLoanRequest;
use App\Http\Requests\Loan\LoanIndexRequest;
use App\Http\Requests\Loan\PreviewLoanRequest;
use App\Http\Resources\LoanResource;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function attention(LoanIndexRequest $request, LoanQuery $loanQuery, string $status): Response
    {
        abort_unless(LoanStatus::tryFrom($status) !== null, 404);

        return $this->index($request, $loanQuery);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(LoanIndexRequest $request, LoanQuery $loanQuery): Response
    {
        Gate::authorize('viewAny', Loan::class);

        return Inertia::render('Staff/Loans/Index', [
            'loans' => fn () => LoanResource::collection(
                $this->loanList($request, $loanQuery)
            )->additional([
                'meta' => [
                    'circulation_settings' => CirculationSetting::current()->values(),
                    'status_counts' => $loanQuery->getStatusCounts($request->search()),
                ],
            ]),
            'filters' => $request->filters(),
        ]);
    }

    public function query(LoanIndexRequest $request, LoanQuery $loanQuery): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Loan::class);

        return LoanResource::collection(
            $this->loanList($request, $loanQuery)
        )->additional([
            'filters' => $request->filters(),
            'meta' => [
                'circulation_settings' => CirculationSetting::current()->values(),
                'status_counts' => $loanQuery->getStatusCounts($request->search()),
            ],
        ]);
    }

    private function loanList(LoanIndexRequest $request, LoanQuery $loanQuery): LengthAwarePaginator
    {
        return $loanQuery->paginate(
            search: $request->search(),
            status: $request->status(),
            page: $request->page(),
            perPage: $request->perPage(),
            sort: $request->sort(),
            direction: $request->direction(),
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', Loan::class);

        return Inertia::render('Staff/Loans/Create', [
            'defaultDueDate' => now()->addDays(CirculationSetting::current()->loan_period_days)->toDateString(),
        ]);
    }

    public function preview(PreviewLoanRequest $request): JsonResponse
    {
        $attributes = $request->validated();

        $member = Member::query()
            ->with('user')
            ->where('member_number', $attributes['member_number'])
            ->first();

        if ($member === null) {
            throw ValidationException::withMessages([
                'member_number' => 'Member not found.',
            ]);
        }

        $book = Book::query()
            ->where('isbn', $attributes['isbn'])
            ->first();

        if ($book === null) {
            throw ValidationException::withMessages([
                'isbn' => 'Book not found.',
            ]);
        }

        $activeLoans = Loan::query()
            ->where('book_id', $book->id)
            ->whereNull('returned_at')
            ->count();

        return response()->json([
            'member' => [
                'name' => $member->user->name,
                'member_number' => $member->member_number,
            ],
            'book' => [
                'title' => $book->title,
                'isbn' => $book->isbn,
                'available_copies' => max(0, $book->total_copies - $activeLoans),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(IssueLoanRequest $request, IssueLoanAction $action): JsonResponse
    {
        Gate::authorize('create', Loan::class);

        $attributes = $request->validated();
        $attributes['due_at'] = CarbonImmutable::parse(
            $attributes['due_at'],
        )->endOfDay();

        $loan = $action->execute(
            attributes: $attributes,
            issuedBy: $request->user(),
        );

        $loan->load(['member.user', 'book', 'issuedBy', 'returnedBy']);

        return response()->json([
            'message' => 'Loan created successfully',
            'loan' => LoanResource::make($loan)->resolve($request),
        ], 201);
    }

    public function returnLoan(Loan $loan, Request $request, ReturnLoanAction $action): JsonResponse
    {
        Gate::authorize('returnLoan', $loan);

        $returnedLoan = $action->execute(
            loan: $loan,
            returnedBy: $request->user(),
        );

        $returnedLoan->load(['member.user', 'book', 'issuedBy', 'returnedBy']);

        return response()->json([
            'message' => 'Book received and loan completed.',
            'loan' => LoanResource::make($returnedLoan)->resolve($request),
        ]);
    }

    public function requestReturn(Loan $loan, Request $request, RequestLoanReturnAction $action): JsonResponse
    {
        Gate::authorize('requestReturn', $loan);

        $requestedLoan = $action->execute($loan);

        $requestedLoan->load(['member.user', 'book', 'issuedBy', 'returnedBy']);

        return response()->json([
            'message' => 'Return request submitted. Staff must confirm the book was received.',
            'loan' => LoanResource::make($requestedLoan)->resolve($request),
        ]);
    }

    public function renew(Request $request, Loan $loan, RenewLoanAction $action): JsonResponse
    {
        Gate::authorize('renew', $loan);

        $renewedLoan = $action->execute(
            loan: $loan,
            renewedBy: $request->user(),
        );

        $renewedLoan->load([
            'member.user',
            'book',
            'issuedBy',
            'returnedBy',
        ])->loadCount('renewals');

        return response()->json([
            'message' => 'Loan renewed successfully.',
            'loan' => LoanResource::make($renewedLoan)->resolve($request),
        ]);
    }
}
