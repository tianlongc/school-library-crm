<?php

namespace App\Domain\Loan\Queries;

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Models\LoanRenewal;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Models\Member;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class StaffDashboardQuery
{
    /**
     * @return array{
     *     attention: array{overdue: int, return_requested: int},
     *     overview: array{active: int, due_today: int, overdue: int, return_requested: int},
     *     actionableLoans: array{
     *         return_requested: list<array<string, mixed>>,
     *         overdue: list<array<string, mixed>>
     *     },
     *     recentActivity: list<array{
     *         id: string,
     *         type: string,
     *         occurred_at: string,
     *         book_title: string,
     *         member_name: string,
     *         member_number: string,
     *         actor_name: string
     *     }>,
     *     libraryOverview: array{
     *         total_titles: int,
     *         total_copies: int,
     *         available_copies: int,
     *         total_members: int,
     *         active_members: int,
     *         restricted_members: int
     *     }
     * }
     */
    public function get(): array
    {
        $now = now();
        $nowString = $now->toDateTimeString();
        $endOfTodayString = $now->copy()->endOfDay()->toDateTimeString();

        $loanCounts = Loan::query()
            ->toBase()
            ->selectRaw(
                'SUM(CASE WHEN returned_at IS NULL AND return_requested_at IS NULL AND due_at >= ? THEN 1 ELSE 0 END) as active_count',
                [$nowString],
            )
            ->selectRaw(
                'SUM(CASE WHEN returned_at IS NULL AND return_requested_at IS NULL AND due_at >= ? AND due_at <= ? THEN 1 ELSE 0 END) as due_today_count',
                [$nowString, $endOfTodayString],
            )
            ->selectRaw(
                'SUM(CASE WHEN returned_at IS NULL AND return_requested_at IS NULL AND due_at < ? THEN 1 ELSE 0 END) as overdue_count',
                [$nowString],
            )
            ->selectRaw(
                'SUM(CASE WHEN returned_at IS NULL AND return_requested_at IS NOT NULL THEN 1 ELSE 0 END) as return_requested_count',
                [],
            )
            ->first();

        $activeCount = (int) ($loanCounts->active_count ?? 0);
        $dueTodayCount = (int) ($loanCounts->due_today_count ?? 0);
        $overdueCount = (int) ($loanCounts->overdue_count ?? 0);
        $returnRequestedCount = (int) ($loanCounts->return_requested_count ?? 0);

        return [
            'attention' => [
                'overdue' => $overdueCount,
                'return_requested' => $returnRequestedCount,
            ],
            'overview' => [
                'active' => $activeCount,
                'due_today' => $dueTodayCount,
                'overdue' => $overdueCount,
                'return_requested' => $returnRequestedCount,
            ],
            'actionableLoans' => [
                'return_requested' => $this->getReturnRequestedLoans(),
                'overdue' => $this->getOverdueLoans($now),
            ],
            'recentActivity' => $this->getRecentActivity(),
            'libraryOverview' => $this->getLibraryOverview(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getReturnRequestedLoans(int $limit = 8): array
    {
        return Loan::query()
            ->with(['member.user', 'book', 'issuedBy'])
            ->whereNull('returned_at')
            ->whereNotNull('return_requested_at')
            ->orderBy('return_requested_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Loan $loan): array => $this->formatActionableLoan($loan, 'return_requested'))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getOverdueLoans(CarbonInterface $now, int $limit = 8): array
    {
        return Loan::query()
            ->with(['member.user', 'book', 'issuedBy'])
            ->whereNull('returned_at')
            ->whereNull('return_requested_at')
            ->where('due_at', '<', $now)
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Loan $loan): array => $this->formatActionableLoan($loan, 'overdue'))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatActionableLoan(Loan $loan, string $status): array
    {
        $isOverdue = $loan->returned_at === null && $loan->due_at->isPast();

        return [
            'id' => $loan->id,
            'status' => $status,
            'is_overdue' => $isOverdue,
            'issued_at' => $loan->issued_at->toIso8601String(),
            'due_at' => $loan->due_at->toIso8601String(),
            'return_requested_at' => $loan->return_requested_at?->toIso8601String(),
            'overdue_reminder_last_queued_at' => $loan->overdue_reminder_last_queued_at?->toIso8601String(),
            'member' => [
                'id' => $loan->member->id,
                'name' => $loan->member->user->name,
                'member_number' => $loan->member->member_number,
            ],
            'book' => [
                'id' => $loan->book->id,
                'title' => $loan->book->title,
                'isbn' => $loan->book->isbn,
            ],
        ];
    }

    /**
     * @return list<array{
     *     id: string,
     *     type: string,
     *     occurred_at: string,
     *     book_title: string,
     *     member_name: string,
     *     member_number: string,
     *     actor_name: string
     * }>
     */
    private function getRecentActivity(int $limit = 8): array
    {
        $issued = Loan::query()
            ->with(['member.user', 'book', 'issuedBy'])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Loan $loan): array => [
                'id' => "issued-{$loan->id}",
                'type' => 'issued',
                'occurred_at' => $loan->issued_at->toIso8601String(),
                'timestamp' => $loan->issued_at->getTimestamp(),
                'book_title' => $loan->book->title,
                'member_name' => $loan->member->user->name,
                'member_number' => $loan->member->member_number,
                'actor_name' => $loan->issuedBy?->name ?? 'Self-checkout',
            ]);

        $returned = Loan::query()
            ->with(['member.user', 'book', 'returnedBy'])
            ->whereNotNull('returned_at')
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Loan $loan): array => [
                'id' => "returned-{$loan->id}",
                'type' => 'returned',
                'occurred_at' => $loan->returned_at->toIso8601String(),
                'timestamp' => $loan->returned_at->getTimestamp(),
                'book_title' => $loan->book->title,
                'member_name' => $loan->member->user->name,
                'member_number' => $loan->member->member_number,
                'actor_name' => $loan->returnedBy?->name ?? 'Staff',
            ]);

        $renewed = LoanRenewal::query()
            ->with(['loan.member.user', 'loan.book', 'renewedBy'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->filter(fn (LoanRenewal $renewal): bool => $renewal->loan !== null)
            ->map(fn (LoanRenewal $renewal): array => [
                'id' => "renewed-{$renewal->id}",
                'type' => 'renewed',
                'occurred_at' => $renewal->created_at->toIso8601String(),
                'timestamp' => $renewal->created_at->getTimestamp(),
                'book_title' => $renewal->loan->book->title,
                'member_name' => $renewal->loan->member->user->name,
                'member_number' => $renewal->loan->member->member_number,
                'actor_name' => $renewal->renewedBy?->name ?? 'Staff',
            ]);

        /** @var Collection<int, array<string, mixed>> $merged */
        $merged = collect()
            ->merge($issued)
            ->merge($returned)
            ->merge($renewed)
            ->sortByDesc('timestamp')
            ->take($limit)
            ->values()
            ->map(function (array $item): array {
                unset($item['timestamp']);

                return $item;
            });

        return $merged->all();
    }

    /**
     * @return array{
     *     total_titles: int,
     *     total_copies: int,
     *     available_copies: int,
     *     total_members: int,
     *     active_members: int,
     *     restricted_members: int
     * }
     */
    private function getLibraryOverview(): array
    {
        $bookTotals = Book::query()
            ->toBase()
            ->whereNull('deleted_at')
            ->selectRaw('COUNT(*) as total_titles, COALESCE(SUM(total_copies), 0) as total_copies')
            ->first();

        $totalTitles = (int) ($bookTotals->total_titles ?? 0);
        $totalCopies = (int) ($bookTotals->total_copies ?? 0);

        $checkedOutCopies = Loan::query()
            ->whereNull('returned_at')
            ->whereHas('book')
            ->count();

        $memberTotals = Member::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total_members')
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active_members',
                [MemberStatus::Active->value],
            )
            ->first();

        $totalMembers = (int) ($memberTotals->total_members ?? 0);
        $activeMembers = (int) ($memberTotals->active_members ?? 0);

        return [
            'total_titles' => $totalTitles,
            'total_copies' => $totalCopies,
            'available_copies' => max(0, $totalCopies - $checkedOutCopies),
            'total_members' => $totalMembers,
            'active_members' => $activeMembers,
            'restricted_members' => max(0, $totalMembers - $activeMembers),
        ];
    }
}
