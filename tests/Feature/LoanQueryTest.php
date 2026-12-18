<?php

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Enums\LoanStatus;
use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Models\LoanRenewal;
use App\Domain\Loan\Queries\LoanQuery;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Carbon\CarbonInterface;

beforeEach(function () {
    $this->loanQuery = app(LoanQuery::class);
});

describe('loan query', function () {
    it('persists the first reminder queue time as a nullable datetime', function (): void {
        $loan = Loan::factory()->create();

        expect($loan->fresh()->overdue_reminder_queued_at)->toBeNull();

        $queuedAt = now()->startOfSecond();

        $loan->forceFill([
            'overdue_reminder_queued_at' => $queuedAt,
        ])->save();

        $storedQueuedAt = $loan->fresh()->overdue_reminder_queued_at;

        expect($storedQueuedAt)
            ->toBeInstanceOf(CarbonInterface::class)
            ->and($storedQueuedAt->equalTo($queuedAt))
            ->toBeTrue();
    });

    it('returns ten loans per page by default', function () {
        Loan::factory()->count(13)->create();

        $loans = $this->loanQuery->paginate();

        expect($loans->perPage())
            ->toBe(10)
            ->and($loans->currentPage())
            ->toBe(1)
            ->and($loans->count())
            ->toBe(10)
            ->and($loans->total())
            ->toBe(13);
    });

    it('uses explicit page state without reading request query parameters', function () {
        Loan::factory()->count(13)->create();

        $loans = $this->loanQuery->paginate(
            page: 2,
            perPage: 5,
        );

        expect($loans->currentPage())
            ->toBe(2)
            ->and($loans->perPage())
            ->toBe(5)
            ->and($loans->count())
            ->toBe(5)
            ->and($loans->total())
            ->toBe(13);
    });

    it('sorts loans by due date', function () {
        $laterLoan = Loan::factory()->create([
            'due_at' => now()->addMonth(),
        ]);
        $earlierLoan = Loan::factory()->create([
            'due_at' => now()->addDay(),
        ]);

        $loans = $this->loanQuery->paginate(
            sort: 'due_at',
            direction: 'asc',
        );

        expect($loans->items()[0]->is($earlierLoan))
            ->toBeTrue()
            ->and($loans->items()[1]->is($laterLoan))
            ->toBeTrue();
    });

    it('returns the newest issued loans first', function () {
        $olderLoan = Loan::factory()->create([
            'issued_at' => now()->subDay(),
        ]);
        $newerLoan = Loan::factory()->create([
            'issued_at' => now(),
        ]);

        $loans = $this->loanQuery->paginate();

        expect($loans->items()[0]->is($newerLoan))
            ->toBeTrue()
            ->and($loans->items()[1]->is($olderLoan))
            ->toBeTrue();
    });

    it('searches by member number', function () {
        $member = Member::factory()->create([
            'member_number' => 'MEM-SEARCH-001',
        ]);
        $matchingLoan = Loan::factory()->for($member, 'member')->create();
        Loan::factory()->create();

        $loans = $this->loanQuery->paginate(search: 'SEARCH-001');

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($matchingLoan))
            ->toBeTrue();
    });

    it('searches by member name', function () {
        $user = User::factory()->create(['name' => 'Distinctive Borrower']);
        $member = Member::factory()->for($user)->create();
        $matchingLoan = Loan::factory()->for($member, 'member')->create();
        Loan::factory()->create();

        $loans = $this->loanQuery->paginate(search: 'Borrower');

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($matchingLoan))
            ->toBeTrue();
    });

    it('searches by book title', function () {
        $book = Book::factory()->create(['title' => 'The Searchable Voyage']);
        $matchingLoan = Loan::factory()->for($book, 'book')->create();
        Loan::factory()->create();

        $loans = $this->loanQuery->paginate(search: 'Searchable');

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($matchingLoan))
            ->toBeTrue();
    });

    it('searches by partial isbn', function () {
        $book = Book::factory()->create(['isbn' => '9781234567890']);
        $matchingLoan = Loan::factory()->for($book, 'book')->create();
        Loan::factory()->create();

        $loans = $this->loanQuery->paginate(search: '345678');

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($matchingLoan))
            ->toBeTrue();
    });

    it('filters active loans', function () {
        $activeLoan = Loan::factory()->create([
            'due_at' => now()->addWeek(),
            'returned_at' => null,
        ]);
        Loan::factory()->create([
            'due_at' => now()->subDay(),
            'returned_at' => null,
        ]);
        Loan::factory()->create([
            'due_at' => now()->addWeek(),
            'return_requested_at' => now(),
            'returned_at' => null,
        ]);

        $loans = $this->loanQuery->paginate(status: LoanStatus::Active->value);

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($activeLoan))
            ->toBeTrue();
    });

    it('filters overdue loans', function () {
        $overdueLoan = Loan::factory()->create([
            'due_at' => now()->subDay(),
            'returned_at' => null,
        ]);
        Loan::factory()->create([
            'due_at' => now()->addWeek(),
            'returned_at' => null,
        ]);
        Loan::factory()->create([
            'due_at' => now()->subDay(),
            'return_requested_at' => now(),
            'returned_at' => null,
        ]);

        $loans = $this->loanQuery->paginate(status: LoanStatus::Overdue->value);

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($overdueLoan))
            ->toBeTrue();
    });

    describe('overdue builder', function () {
        beforeEach(function (): void {
            $this->travelTo(now()->setTime(12, 0));
        });

        afterEach(function (): void {
            $this->travelBack();
        });

        it('returns only overdue loans eligible for reminders', function (): void {
            $eligibleLoan = Loan::factory()->create([
                'due_at' => now()->subDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ]);

            Loan::factory()->create([
                'due_at' => now()->addDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ]);

            Loan::factory()->create([
                'due_at' => now()->subDay(),
                'return_requested_at' => now()->subHour(),
                'returned_at' => null,
            ]);

            Loan::factory()->create([
                'due_at' => now()->subDay(),
                'return_requested_at' => null,
                'returned_at' => now()->subHour(),
            ]);

            $loans = $this->loanQuery->overdue()->get();

            expect($loans)
                ->toHaveCount(1)
                ->and($loans->first()->is($eligibleLoan))
                ->toBeTrue();
        });

        it('includes a loan due exactly at the cutover and excludes earlier due dates', function (): void {
            $cutover = now()->subDays(2);
            $loanBeforeCutover = Loan::factory()->create([
                'due_at' => $cutover->copy()->subDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ]);
            $loanAtCutover = Loan::factory()->create([
                'due_at' => $cutover,
                'return_requested_at' => null,
                'returned_at' => null,
            ]);
            $loanAfterCutover = Loan::factory()->create([
                'due_at' => $cutover->copy()->addDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ]);
            $notYetOverdueLoan = Loan::factory()->create([
                'due_at' => now()->addDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ]);

            $loanIds = $this->loanQuery
                ->overdue($cutover)
                ->get()
                ->modelKeys();

            expect($loanIds)
                ->toContain($loanAtCutover->getKey())
                ->toContain($loanAfterCutover->getKey())
                ->not->toContain($loanBeforeCutover->getKey())
                ->not->toContain($notYetOverdueLoan->getKey());
        });
    });

    it('filters returned loans', function () {
        $returnedLoan = Loan::factory()->create([
            'returned_at' => now()->subDay(),
        ]);
        Loan::factory()->create(['returned_at' => null]);

        $loans = $this->loanQuery->paginate(status: LoanStatus::Returned->value);

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($returnedLoan))
            ->toBeTrue();
    });

    it('filters return requested loans', function () {
        $requestedLoan = Loan::factory()->create([
            'return_requested_at' => now(),
            'returned_at' => null,
        ]);
        Loan::factory()->create([
            'return_requested_at' => null,
            'returned_at' => null,
        ]);

        $loans = $this->loanQuery->paginate(status: LoanStatus::ReturnRequested->value);

        expect($loans->total())
            ->toBe(1)
            ->and($loans->first()->is($requestedLoan))
            ->toBeTrue();
    });

    it('eager loads relationships required by the loan resource', function () {
        Loan::factory()->create();

        $loan = $this->loanQuery->paginate()->first();

        expect($loan->relationLoaded('member'))
            ->toBeTrue()
            ->and($loan->member->relationLoaded('user'))
            ->toBeTrue()
            ->and($loan->relationLoaded('book'))
            ->toBeTrue()
            ->and($loan->relationLoaded('issuedBy'))
            ->toBeTrue()
            ->and($loan->relationLoaded('returnedBy'))
            ->toBeTrue();
    });

    it('includes the renewal count required by the loan resource', function () {
        $loan = Loan::factory()->create();
        LoanRenewal::factory()->for($loan)->create();

        $queriedLoan = $this->loanQuery->paginate()->first();

        expect($queriedLoan->renewals_count)->toBe(1);
    });

    it('returns accurate status counts across workflow queues and search terms', function () {
        $targetMember = Member::factory()->create(['member_number' => 'RMB-COUNT-01']);

        Loan::factory()->for($targetMember, 'member')->create([
            'due_at' => now()->addDays(5),
            'return_requested_at' => null,
            'returned_at' => null,
        ]);
        Loan::factory()->for($targetMember, 'member')->create([
            'due_at' => now()->subDays(3),
            'return_requested_at' => null,
            'returned_at' => null,
        ]);
        Loan::factory()->create([
            'due_at' => now()->subDays(1),
            'return_requested_at' => now()->subHour(),
            'returned_at' => null,
        ]);
        Loan::factory()->create([
            'due_at' => now()->subDays(10),
            'return_requested_at' => null,
            'returned_at' => now()->subDays(2),
        ]);

        expect($this->loanQuery->getStatusCounts())->toBe([
            'all' => 4,
            'return_requested' => 1,
            'overdue' => 1,
            'active' => 1,
            'returned' => 1,
        ]);

        expect($this->loanQuery->getStatusCounts('RMB-COUNT-01'))->toBe([
            'all' => 2,
            'return_requested' => 0,
            'overdue' => 1,
            'active' => 1,
            'returned' => 0,
        ]);
    });
});
