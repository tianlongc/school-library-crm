<?php

namespace App\Http\Controllers;

use App\Domain\Book\Models\Book;
use App\Domain\Book\Queries\BookQuery;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(BookQuery $bookQuery): Response
    {
        $featuredBooks = $bookQuery->getWelcomeShowcase()
            ->map(function (Book $book): array {
                $totalCopies = (int) $book->total_copies;
                $activeLoansCount = (int) $book->active_loans_count;
                $availableCopies = max(0, $totalCopies - $activeLoansCount);

                return [
                    'id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author,
                    'isbn' => $book->isbn,
                    'category_name' => $book->category?->name,
                    'cover_url' => $book->getFirstMediaUrl('cover') ?: null,
                    'total_copies' => $totalCopies,
                    'available_copies' => $availableCopies,
                    'next_due_at' => $availableCopies === 0
                        ? $book->earliest_active_due_at?->toIso8601String()
                        : null,
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
            'featuredBooks' => $featuredBooks,
            'catalogueStats' => $bookQuery->getCatalogueStats(),
        ]);
    }
}
