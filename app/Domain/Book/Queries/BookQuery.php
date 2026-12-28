<?php

namespace App\Domain\Book\Queries;

use App\Domain\Book\Models\Book;
use App\Domain\Category\Models\Category;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Shared\Queries\TableQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Override;

class BookQuery extends TableQuery
{
    /**
     * @var array<string, string>
     */
    private const SORT_COLUMNS = [
        'title' => 'books.title',
        'author' => 'books.author',
        'isbn' => 'books.isbn',
        'created_at' => 'books.created_at',
    ];

    protected function buildQuery(string $search): Builder
    {
        return Book::query()
            ->when(
                $search !== '',
                function (Builder $query) use ($search): void {
                    $query->where(
                        function (Builder $query) use ($search): void {
                            $query->where('title', 'like', "%{$search}%")
                                ->orWhere('author', 'like', "%{$search}%")
                                ->orWhere('isbn', 'like', "%{$search}%");
                        },
                    );
                },
            )
            ->with(['category:id,name', 'media']);
    }

    public function getBookList(
        string $search = '',
        int $page = 1,
        int $perPage = 10,
        string $sort = 'created_at',
        string $direction = 'desc',
    ): LengthAwarePaginator {
        return $this->paginateTable(
            query: $this->buildQuery($search)->withCount([
                'loans as active_loans_count' => fn (Builder $query) => $query
                    ->whereNull('returned_at'),
            ]),
            page: $page,
            perPage: $perPage,
            sort: $sort,
            direction: $direction,
        );
    }

    #[Override]
    protected function applySorting(Builder $query, string $sort, string $direction): Builder
    {
        $sortColumn = self::SORT_COLUMNS[$sort] ?? self::SORT_COLUMNS['created_at'];

        return $query->orderBy($sortColumn, $direction);
    }

    #[Override]
    protected function tieBreaker(): string
    {
        return 'books.id';
    }

    public function loadAvailability(Book $book): Book
    {
        return $book->loadCount([
            'loans as active_loans_count' => fn (Builder $query) => $query
                ->whereNull('returned_at'),
        ]);
    }

    public function getMemberCatalog(
        Member $member,
        string $search = '',
        ?int $categoryId = null,
        string $availability = 'all',
        string $sort = 'newest',
    ): LengthAwarePaginator {
        $query = $this->buildQuery($search)
            ->when(
                $categoryId !== null,
                fn (Builder $builder) => $builder->where('books.category_id', $categoryId),
            )
            ->when(
                $availability === 'available',
                fn (Builder $builder) => $builder->whereRaw(
                    'books.total_copies > (select count(*) from loans where loans.book_id = books.id and loans.returned_at is null)',
                ),
            )
            ->withCount([
                'loans as active_loans_count' => fn (Builder $builder) => $builder
                    ->whereNull('returned_at'),
                'loans as member_active_loans_count' => fn (Builder $builder) => $builder
                    ->whereBelongsTo($member)
                    ->whereNull('returned_at'),
            ]);

        match ($sort) {
            'title' => $query->orderBy('books.title')->orderBy('books.id'),
            'author' => $query->orderBy('books.author')->orderBy('books.title')->orderBy('books.id'),
            default => $query->orderByDesc('books.created_at')->orderByDesc('books.id'),
        };

        return $query
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * Return the small book payload needed by the CMS selector.
     *
     * @return Collection<int, Book>
     */
    public function getCmsOptions(): Collection
    {
        return Book::query()
            ->select(['id', 'title', 'author', 'category_id'])
            ->with(['media', 'category:id,name'])
            ->orderBy('title')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<int>  $bookIds
     * @return Collection<int, Book>
     */
    public function getCmsBooks(array $bookIds): Collection
    {
        if ($bookIds === []) {
            return new Collection;
        }

        return Book::query()
            ->whereKey($bookIds)
            ->with(['media', 'category:id,name'])
            ->withCount([
                'loans as active_loans_count' => fn (Builder $query) => $query
                    ->whereNull('returned_at'),
            ])
            ->get();
    }

    /**
     * Return featured non-deleted books for the public Welcome catalogue showcase.
     *
     * @return Collection<int, Book>
     */
    public function getWelcomeShowcase(int $limit = 4): Collection
    {
        return Book::query()
            ->with(['category:id,name', 'media'])
            ->withExists([
                'media as has_cover_media' => fn (Builder $query) => $query
                    ->where('collection_name', 'cover'),
            ])
            ->withCount([
                'loans as active_loans_count' => fn (Builder $query) => $query
                    ->whereNull('returned_at'),
            ])
            ->withMin([
                'loans as earliest_active_due_at' => fn (Builder $query) => $query
                    ->whereNull('returned_at'),
            ], 'due_at')
            ->withCasts([
                'earliest_active_due_at' => 'datetime',
            ])
            ->orderByDesc('has_cover_media')
            ->orderByRaw('CASE WHEN books.category_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByDesc('books.created_at')
            ->orderByDesc('books.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Return aggregate catalogue metrics for the public Welcome page.
     *
     * @return array{total_books: int, available_books: int, total_categories: int}
     */
    public function getCatalogueStats(): array
    {
        $activeLoansByBook = Loan::query()
            ->select('book_id')
            ->selectRaw('COUNT(*) as active_loans_count')
            ->whereNull('returned_at')
            ->groupBy('book_id');

        $stats = Book::query()
            ->leftJoinSub($activeLoansByBook, 'active_loans', 'active_loans.book_id', '=', 'books.id')
            ->toBase()
            ->selectRaw('COUNT(books.id) as total_books')
            ->selectRaw('COALESCE(SUM(CASE WHEN books.total_copies > COALESCE(active_loans.active_loans_count, 0) THEN 1 ELSE 0 END), 0) as available_books')
            ->first();

        return [
            'total_books' => (int) ($stats->total_books ?? 0),
            'available_books' => (int) ($stats->available_books ?? 0),
            'total_categories' => Category::query()->count(),
        ];
    }
}
