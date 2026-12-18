<?php

namespace App\Http\Controllers\Member;

use App\Domain\Book\Models\Book;
use App\Domain\Book\Queries\BookQuery;
use App\Domain\Category\Models\Category;
use App\Domain\Category\Queries\CategoryQuery;
use App\Domain\Cms\Documents\CmsPageDocument;
use App\Domain\Cms\Queries\CmsPageQuery;
use App\Domain\Community\Queries\CommunityFeedQuery;
use App\Domain\Community\Queries\TrendingCommunityBooksQuery;
use App\Domain\Member\Queries\MemberBorrowingEligibilityQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Http\Resources\CommunityPostResource;
use App\Http\Resources\LoanResource;
use App\Http\Resources\MemberResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MemberDashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(
        Request $request,
        CmsPageQuery $cmsPageQuery,
        BookQuery $bookQuery,
        CategoryQuery $categoryQuery,
        CommunityFeedQuery $communityFeedQuery,
        TrendingCommunityBooksQuery $trendingCommunityBooksQuery,
        MemberBorrowingEligibilityQuery $eligibilityQuery,
    ): Response {
        $member = $request->user()->member()->with(['user.roles'])->first();

        abort_if($member === null, 403);

        Gate::authorize('viewDashboard', $member);

        $currentLoans = $member->loans()
            ->with(['member.user', 'book.media', 'book.category:id,name', 'issuedBy', 'returnedBy'])
            ->whereNull('returned_at')
            ->orderBy('due_at')
            ->get();

        $cmsPage = $cmsPageQuery->getStudentPortalHomepage();
        $cmsContent = CmsPageDocument::withMediaUrls($cmsPage, $cmsPage->published_content);
        $homepageBooks = $bookQuery->getCmsBooks(
            CmsPageDocument::visibleBookIds($cmsContent),
        );

        $featuredBooks = $bookQuery->getWelcomeShowcase(4);
        $categories = $categoryQuery->getPopularWithBookCounts(8)
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'books_count' => (int) ($category->books_count ?? 0),
            ])
            ->values()
            ->all();

        $communityHighlights = CommunityPostResource::collection(
            $communityFeedQuery->cursorPaginate(
                viewer: $request->user(),
                perPage: 3,
            )->items(),
        )->resolve($request);

        $trendingBooks = $trendingCommunityBooksQuery->getTrendingBooks()
            ->map(fn (Book $book): array => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'cover_url' => $book->getFirstMediaUrl('cover') ?: null,
                'category_name' => $book->category?->name,
                'discussionsCount' => (int) $book->discussions_count,
            ])
            ->values()
            ->all();

        return Inertia::render('Member/Dashboard', [
            'member' => MemberResource::make($member)->resolve($request),
            'borrowingEligibility' => $eligibilityQuery->evaluate($member),
            'currentLoans' => LoanResource::collection($currentLoans)->resolve($request),
            'cmsContent' => $cmsContent,
            'homepageBooks' => BookResource::collection($homepageBooks)->resolve($request),
            'featuredBooks' => BookResource::collection($featuredBooks)->resolve($request),
            'categories' => $categories,
            'communityHighlights' => $communityHighlights,
            'trendingBooks' => $trendingBooks,
        ]);
    }
}
