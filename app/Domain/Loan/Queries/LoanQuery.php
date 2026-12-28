<?php

namespace App\Domain\Loan\Queries;

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Enums\LoanStatus;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use App\Shared\Queries\TableQuery;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Override;

class LoanQuery extends TableQuery
{
    public function paginate(
        string $search = '',
        LoanStatus|string|null $status = null,
        int $page = 1,
        int $perPage = 10,
        string $sort = 'issued_at',
        string $direction = 'desc',
    ): LengthAwarePaginator {
        $status = is_string($status) ? LoanStatus::tryFrom($status) : $status;
        $query = $this->applySearch(
            Loan::query()->with([
                'member.user',
                'book',
                'issuedBy',
                'returnedBy',
            ]),
            $search,
        )
            ->when(
                $status === LoanStatus::Active,
                fn (Builder $query) => $query
                    ->whereNull('returned_at')
                    ->whereNull('return_requested_at')
                    ->where('due_at', '>=', now())
            )
            ->when(
                $status === LoanStatus::Overdue,
                fn (Builder $query): Builder => $this->applyOverdueConstraints($query),
            )
            ->when(
                $status === LoanStatus::Returned,
                fn (Builder $query) => $query->whereNotNull('returned_at'),
            )
            ->when(
                $status === LoanStatus::ReturnRequested,
                fn (Builder $query) => $query
                    ->whereNull('returned_at')
                    ->whereNotNull('return_requested_at'),
            )
            ->withCount('renewals');

        return $this->paginateTable(
            query: $query,
            page: $page,
            perPage: $perPage,
            sort: $sort,
            direction: $direction,
        );
    }

    /**
     * Return live workflow queue counts matching the current search term.
     *
     * @return array{all: int, return_requested: int, overdue: int, active: int, returned: int}
     */
    public function getStatusCounts(string $search = ''): array
    {
        $now = now()->toDateTimeString();

        $row = $this->applySearch(Loan::query(), $search)
            ->toBase()
            ->selectRaw('COUNT(*) as all_count')
            ->selectRaw('SUM(CASE WHEN returned_at IS NULL AND return_requested_at IS NOT NULL THEN 1 ELSE 0 END) as return_requested_count')
            ->selectRaw('SUM(CASE WHEN returned_at IS NULL AND return_requested_at IS NULL AND due_at < ? THEN 1 ELSE 0 END) as overdue_count', [$now])
            ->selectRaw('SUM(CASE WHEN returned_at IS NULL AND return_requested_at IS NULL AND due_at >= ? THEN 1 ELSE 0 END) as active_count', [$now])
            ->selectRaw('SUM(CASE WHEN returned_at IS NOT NULL THEN 1 ELSE 0 END) as returned_count')
            ->first();

        return [
            'all' => (int) ($row->all_count ?? 0),
            'return_requested' => (int) ($row->return_requested_count ?? 0),
            'overdue' => (int) ($row->overdue_count ?? 0),
            'active' => (int) ($row->active_count ?? 0),
            'returned' => (int) ($row->returned_count ?? 0),
        ];
    }

    private function applySearch(Builder $query, string $search): Builder
    {
        return $query->when($search !== '', function (Builder $query) use ($search) {
            $query->where(function (Builder $query) use ($search) {
                $query
                    ->whereHas('member', function (Builder $query) use ($search) {
                        $query->where('member_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('member.user', function (Builder $query) use ($search) {
                        $query->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('book', function (Builder $query) use ($search) {
                        $query->where(function (Builder $query) use ($search) {
                            $query
                                ->where('title', 'like', "%{$search}%")
                                ->orWhere('isbn', 'like', "%{$search}%");
                        });
                    });
            });
        });
    }

    #[Override]
    protected function applySorting(Builder $query, string $sort, string $direction): Builder
    {
        $sortQuery = match ($sort) {
            'member_name' => User::query()
                ->select('users.name')
                ->join('members', 'members.user_id', '=', 'users.id')
                ->whereColumn('members.id', 'loans.member_id')
                ->limit(1),
            'member_number' => Member::query()
                ->select('member_number')
                ->whereColumn('members.id', 'loans.member_id'),
            'book_title' => Book::query()
                ->select('title')
                ->whereColumn('books.id', 'loans.book_id'),
            'isbn' => Book::query()
                ->select('isbn')
                ->whereColumn('books.id', 'loans.book_id'),
            default => null,
        };

        if ($sortQuery !== null) {
            return $query->orderBy($sortQuery, $direction);
        }

        $sortColumn = in_array(
            $sort,
            ['issued_at', 'due_at', 'returned_at'],
            true,
        ) ? $sort : 'issued_at';

        return $query->orderBy("loans.{$sortColumn}", $direction);
    }

    #[Override]
    protected function tieBreaker(): string
    {
        return 'loans.id';
    }

    public function overdue(?CarbonInterface $dueAtOrAfter = null): Builder
    {
        return $this->applyOverdueConstraints(
            query: Loan::query(),
            dueAtOrAfter: $dueAtOrAfter,
        );
    }

    private function applyOverdueConstraints(Builder $query, ?CarbonInterface $dueAtOrAfter = null): Builder
    {
        return $query
            ->whereNull('returned_at')
            ->whereNull('return_requested_at')
            ->where('due_at', '<', now())
            ->when(
                $dueAtOrAfter !== null,
                fn (Builder $query): Builder => $query->where(
                    'due_at',
                    '>=',
                    $dueAtOrAfter,
                ),
            );
    }
}
