<?php

namespace App\Http\Controllers\Member;

use App\Domain\Book\Models\Book;
use App\Domain\Book\Queries\BookQuery;
use App\Domain\Category\Models\Category;
use App\Domain\Category\Queries\CategoryQuery;
use App\Domain\Loan\Actions\BorrowBookAction;
use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Queries\MemberBorrowingEligibilityQuery;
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
    public function index(
        Request $request,
        BookQuery $bookQuery,
        CategoryQuery $categoryQuery,
        MemberBorrowingEligibilityQuery $eligibilityQuery,
    ): Response {
        $member = $request->user()->member()->with(['user.roles'])->first();

        abort_if($member === null, 403);

        Gate::authorize('browseCatalogue', $member);

        $search = (string) $request->string('search')->trim();
        $categoryId = $request->filled('category_id') && is_numeric($request->input('category_id'))
            ? (int) $request->input('category_id')
            : null;
        $availability = in_array($request->input('availability'), ['all', 'available'], true)
            ? (string) $request->input('availability')
            : 'all';
        $sort = in_array($request->input('sort'), ['newest', 'title', 'author'], true)
            ? (string) $request->input('sort')
            : 'newest';

        return Inertia::render('Member/Books/Index', [
            'books' => BookResource::collection(
                $bookQuery->getMemberCatalog(
                    member: $member,
                    search: $search,
                    categoryId: $categoryId,
                    availability: $availability,
                    sort: $sort,
                ),
            ),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'availability' => $availability,
                'sort' => $sort,
            ],
            'categoryOptions' => $categoryQuery->getOptions()
                ->map(fn (Category $category): array => [
                    'value' => $category->id,
                    'label' => $category->name,
                ])
                ->values()
                ->all(),
            'borrowingEligibility' => $eligibilityQuery->evaluate($member),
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

        $loan->load(['member.user', 'book.media', 'book.category:id,name', 'issuedBy', 'returnedBy']);

        return response()->json([
            'message' => 'Book borrowed successfully.',
            'loan' => LoanResource::make($loan)->resolve($request),
        ], 201);
    }
}
