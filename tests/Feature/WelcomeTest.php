<?php

use App\Domain\Book\Models\Book;
use App\Domain\Category\Models\Category;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RimbunCatalogueSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('renders the guest welcome page with registration enabled', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('canRegister', true)
            ->where('auth.user', null)
        );
});

it('keeps the authenticated welcome action pointed at the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('auth.user.id', $user->id)
        );
});

it('returns empty featured books and zero catalogue stats when the catalogue is empty', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('featuredBooks', [])
            ->where('catalogueStats', [
                'total_books' => 0,
                'available_books' => 0,
                'total_categories' => 0,
            ])
        );
});

it('returns live featured books and catalogue stats with availability and earliest active due date', function () {
    $literature = Category::factory()->create(['name' => 'Kesusasteraan']);
    $science = Category::factory()->create(['name' => 'Sains']);

    $memberA = Member::factory()->create();
    $memberB = Member::factory()->create();

    $availableBook = Book::factory()->create([
        'title' => 'Hikayat Hang Tuah',
        'author' => 'Kassim Ahmad',
        'isbn' => '9789834901127',
        'category_id' => $literature->id,
        'total_copies' => 3,
    ]);

    Loan::factory()->create([
        'book_id' => $availableBook->id,
        'member_id' => $memberA->id,
        'due_at' => now()->addDays(6),
        'returned_at' => null,
    ]);

    Loan::factory()->create([
        'book_id' => $availableBook->id,
        'member_id' => $memberB->id,
        'due_at' => now()->subDays(2),
        'returned_at' => now()->subDay(),
    ]);

    $fullyLoanedBook = Book::factory()->create([
        'title' => 'Sains Tingkatan 4',
        'author' => 'Dr. Lim Wei Ming',
        'isbn' => '9789672851042',
        'category_id' => $science->id,
        'total_copies' => 2,
    ]);

    $earlierDueAt = now()->addDays(4)->startOfSecond();
    $laterDueAt = now()->addDays(10)->startOfSecond();

    Loan::factory()->create([
        'book_id' => $fullyLoanedBook->id,
        'member_id' => $memberA->id,
        'due_at' => $laterDueAt,
        'returned_at' => null,
    ]);

    Loan::factory()->create([
        'book_id' => $fullyLoanedBook->id,
        'member_id' => $memberB->id,
        'due_at' => $earlierDueAt,
        'returned_at' => null,
    ]);

    $deletedBook = Book::factory()->create([
        'title' => 'Archived Volume',
        'category_id' => $literature->id,
        'total_copies' => 5,
    ]);
    $deletedBook->delete();

    $this->get('/')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('catalogueStats', [
                'total_books' => 2,
                'available_books' => 1,
                'total_categories' => 2,
            ])
            ->has('featuredBooks', 2)
            ->where('featuredBooks.0', [
                'id' => $fullyLoanedBook->id,
                'title' => 'Sains Tingkatan 4',
                'author' => 'Dr. Lim Wei Ming',
                'isbn' => '9789672851042',
                'category_name' => 'Sains',
                'cover_url' => null,
                'total_copies' => 2,
                'available_copies' => 0,
                'next_due_at' => $earlierDueAt->toIso8601String(),
            ])
            ->where('featuredBooks.1', [
                'id' => $availableBook->id,
                'title' => 'Hikayat Hang Tuah',
                'author' => 'Kassim Ahmad',
                'isbn' => '9789834901127',
                'category_name' => 'Kesusasteraan',
                'cover_url' => null,
                'total_copies' => 3,
                'available_copies' => 2,
                'next_due_at' => null,
            ])
        );
});

it('caps featured books at four titles while counting the full catalogue', function () {
    $category = Category::factory()->create(['name' => 'Fiksyen']);
    Book::factory()->count(6)->create([
        'category_id' => $category->id,
        'total_copies' => 2,
    ]);

    $this->get('/')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('featuredBooks', 4)
            ->where('catalogueStats', [
                'total_books' => 6,
                'available_books' => 6,
                'total_categories' => 1,
            ])
        );
});

it('seeds the rimbun catalogue idempotently and exposes the showcase books on welcome', function () {
    $this->seed(RimbunCatalogueSeeder::class);
    $this->seed(RimbunCatalogueSeeder::class);

    expect(Category::query()->count())->toBe(4)
        ->and(Book::query()->count())->toBe(8)
        ->and(Loan::query()->whereNull('returned_at')->count())->toBe(1);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $sainsBook = Book::query()->where('title', 'Sains Tingkatan 4')->firstOrFail();

    expect(Loan::query()->where('book_id', $sainsBook->id)->whereNull('returned_at')->count())->toBe(1);

    $this->get('/')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('featuredBooks', 4)
            ->where('featuredBooks.0.title', 'Hikayat Hang Tuah')
            ->where('featuredBooks.0.category_name', 'Kesusasteraan')
            ->where('featuredBooks.0.total_copies', 3)
            ->where('featuredBooks.0.available_copies', 3)
            ->where('featuredBooks.0.next_due_at', null)
            ->where('featuredBooks.1.title', 'Sains Tingkatan 4')
            ->where('featuredBooks.1.category_name', 'Sains')
            ->where('featuredBooks.1.total_copies', 1)
            ->where('featuredBooks.1.available_copies', 0)
            ->where('featuredBooks.1.next_due_at', fn (?string $value): bool => is_string($value) && $value !== '')
            ->where('featuredBooks.2.title', 'Cerita dari Rimba')
            ->where('featuredBooks.2.category_name', 'Fiksyen')
            ->where('featuredBooks.2.total_copies', 5)
            ->where('featuredBooks.2.available_copies', 5)
            ->where('featuredBooks.3.title', 'Sejarah Malaysia Moden')
            ->where('featuredBooks.3.category_name', 'Sejarah')
            ->where('featuredBooks.3.total_copies', 2)
            ->where('featuredBooks.3.available_copies', 2)
            ->where('catalogueStats.total_categories', 4)
            ->where('catalogueStats.total_books', 13)
            ->where('catalogueStats.available_books', 12)
        );
});
