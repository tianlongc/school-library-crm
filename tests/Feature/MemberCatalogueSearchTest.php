<?php

use App\Domain\Book\Models\Book;
use App\Domain\Category\Models\Category;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('preserves member catalogue search across pagination', function () {
    $user = User::factory()->create();
    Member::factory()->for($user)->create();
    $user->assignRole('member');

    Book::factory()->count(13)->create([
        'title' => 'Debounced Search Result',
    ]);

    $this->actingAs($user)
        ->get(route('member.books.index', ['search' => 'Debounced']))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Books/Index')
            ->has('books.data', 12)
            ->where('books.meta.total', 13)
            ->where('filters.search', 'Debounced')
            ->where(
                'books.links.next',
                fn (?string $url) => $url !== null
                    && str_contains($url, 'search=Debounced'),
            )
        );
});

it('filters and sorts the member catalogue by category, availability, and title', function () {
    $user = User::factory()->create();
    Member::factory()->for($user)->create();
    $user->assignRole('member');

    $science = Category::factory()->create(['name' => 'Science']);
    $history = Category::factory()->create(['name' => 'History']);

    $betaScience = Book::factory()->create([
        'title' => 'Beta Physics',
        'category_id' => $science->id,
        'total_copies' => 2,
    ]);
    $alphaScience = Book::factory()->create([
        'title' => 'Alpha Biology',
        'category_id' => $science->id,
        'total_copies' => 1,
    ]);
    $unavailableScience = Book::factory()->create([
        'title' => 'Checked Out Chemistry',
        'category_id' => $science->id,
        'total_copies' => 1,
    ]);
    Loan::factory()->for($unavailableScience)->create(['returned_at' => null]);

    Book::factory()->create([
        'title' => 'Malaysian History',
        'category_id' => $history->id,
        'total_copies' => 2,
    ]);

    $this->actingAs($user)
        ->get(route('member.books.index', [
            'category_id' => $science->id,
            'availability' => 'available',
            'sort' => 'title',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Books/Index')
            ->has('books.data', 2)
            ->where('books.data.0.id', $alphaScience->id)
            ->where('books.data.1.id', $betaScience->id)
            ->where('filters.category_id', $science->id)
            ->where('filters.availability', 'available')
            ->where('filters.sort', 'title')
            ->has('categoryOptions', 2)
        );
});
