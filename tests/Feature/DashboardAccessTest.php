<?php

use App\Domain\Book\Models\Book;
use App\Domain\Category\Models\Category;
use App\Domain\Cms\Models\CmsPage;
use App\Domain\Community\Models\CommunityPost;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('redirects guests from protected role dashboards', function (string $routeName) {
    $this->get(route($routeName))
        ->assertRedirect(route('login'));
})->with([
    'member dashboard' => 'member.dashboard',
    'staff dashboard' => 'staff.dashboard',
    'admin dashboard' => 'admin.dashboard',
]);

it('redirects each role from the generic dashboard to its home', function (string $role, string $dashboardRoute) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(route('dashboard', ['source' => 'navigation']))
        ->assertRedirect(route($dashboardRoute, ['source' => 'navigation']));
})->with([
    'member' => ['member', 'member.dashboard'],
    'librarian' => ['librarian', 'staff.dashboard'],
    'administrator' => ['admin', 'staff.dashboard'],
]);

it('forbids members from the staff dashboard', function () {
    $member = User::factory()->create();
    $member->assignRole('member');

    $this->actingAs($member)
        ->get(route('staff.dashboard'))
        ->assertForbidden();
});

it('renders the member dashboard only for users with member access', function () {
    $member = User::factory()->create();
    $memberProfile = Member::factory()->for($member)->create([
        'member_number' => 'LIB-2026-0042',
    ]);
    $member->assignRole('member');

    $this->actingAs($member)
        ->get(route('member.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Dashboard')
            ->where('member.member_number', $memberProfile->member_number)
            ->where('member.status', $memberProfile->status->value)
        );

    $librarian = User::factory()->create();
    $librarian->assignRole('librarian');

    $this->actingAs($librarian)
        ->get(route('member.dashboard'))
        ->assertForbidden();
});

it('shows only the signed in members current loans', function () {
    $user = User::factory()->create();
    $member = Member::factory()->for($user)->create();
    $user->assignRole('member');

    $currentLoan = Loan::factory()->for($member, 'member')->create([
        'due_at' => now()->addWeek(),
        'returned_at' => null,
    ]);
    Loan::factory()->for($member, 'member')->create([
        'returned_at' => now()->subDay(),
    ]);
    Loan::factory()->create(['returned_at' => null]);

    $this->actingAs($user)
        ->get(route('member.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Dashboard')
            ->has('currentLoans', 1)
            ->where('currentLoans.0.id', $currentLoan->id)
            ->where('currentLoans.0.status', 'active')
            ->where('currentLoans.0.returned_at', null)
        );
});

it('shows members only the published student portal content', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    Member::factory()->for($user)->create();
    $user->assignRole('member');

    $featuredBook = Book::factory()->create();
    $cover = $featuredBook
        ->addMedia(UploadedFile::fake()->image('featured-book.jpg'))
        ->toMediaCollection('cover');
    $draftBook = Book::factory()->create();
    $publishedContent = [
        'schema_version' => 1,
        'blocks' => [
            [
                'id' => 'published-announcement',
                'type' => 'announcement',
                'is_visible' => true,
                'data' => [
                    'heading' => 'Announcement',
                    'body' => 'Welcome to the library.',
                ],
            ],
            [
                'id' => 'published-books',
                'type' => 'book_collection',
                'is_visible' => true,
                'data' => [
                    'heading' => 'Featured books',
                    'body' => 'Chosen for students this week.',
                    'book_ids' => [$featuredBook->id],
                ],
            ],
            [
                'id' => 'hidden-copy',
                'type' => 'rich_text',
                'is_visible' => false,
                'data' => [
                    'heading' => 'Hidden copy',
                    'body' => 'This block should not render.',
                ],
            ],
        ],
    ];

    CmsPage::query()->where('key', 'student_portal_homepage')->firstOrFail()->update([
        'draft_content' => [
            'schema_version' => 1,
            'blocks' => [[
                'id' => 'draft-books',
                'type' => 'book_collection',
                'is_visible' => true,
                'data' => [
                    'heading' => 'Draft books',
                    'body' => 'Not published yet.',
                    'book_ids' => [$draftBook->id],
                ],
            ]],
        ],
        'published_content' => $publishedContent,
        'published_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('member.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Dashboard')
            ->where('cmsContent', $publishedContent)
            ->has('homepageBooks', 1)
            ->where('homepageBooks.0.id', $featuredBook->id)
            ->where('homepageBooks.0.cover_url', $cover->getUrl())
        );
});

it('provides every selected homepage book for carousel rendering', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    Member::factory()->for($user)->create();
    $user->assignRole('member');

    $books = Book::factory()->count(4)->create();
    $covers = $books->map(function (Book $book, int $index): string {
        return $book
            ->addMedia(UploadedFile::fake()->image("carousel-book-{$index}.jpg"))
            ->toMediaCollection('cover')
            ->getUrl();
    });

    $publishedContent = [
        'schema_version' => 1,
        'blocks' => [[
            'id' => 'carousel-books',
            'type' => 'book_collection',
            'is_visible' => true,
            'data' => [
                'heading' => 'Browse the collection',
                'body' => 'Explore the latest recommendations.',
                'book_ids' => $books->pluck('id')->all(),
            ],
        ]],
    ];

    CmsPage::query()->where('key', 'student_portal_homepage')->firstOrFail()->update([
        'published_content' => $publishedContent,
        'published_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('member.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Dashboard')
            ->has('homepageBooks', 4)
            ->where('homepageBooks.0.id', $books[0]->id)
            ->where('homepageBooks.0.cover_url', $covers[0])
            ->where('homepageBooks.3.id', $books[3]->id)
            ->where('homepageBooks.3.cover_url', $covers[3])
        );
});

it('provides borrowing eligibility, categories, featured books, and community highlights on the member homepage', function () {
    $user = User::factory()->create();
    $member = Member::factory()->for($user)->create();
    $user->assignRole('member');

    $category = Category::factory()->create(['name' => 'Fiksyen']);
    $book = Book::factory()->create([
        'title' => 'Cerita dari Rimba',
        'category_id' => $category->id,
    ]);

    Loan::factory()->for($member, 'member')->for($book, 'book')->create([
        'due_at' => now()->subDay(),
        'returned_at' => null,
    ]);

    $post = CommunityPost::factory()->create([
        'book_id' => $book->id,
        'body' => 'Great adventure novel for Form 3 readers.',
    ]);

    $this->actingAs($user)
        ->get(route('member.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Member/Dashboard')
            ->where('borrowingEligibility.eligible', false)
            ->where('borrowingEligibility.reason', 'overdue')
            ->where('categories.0.id', $category->id)
            ->where('categories.0.books_count', 1)
            ->where('featuredBooks.0.id', $book->id)
            ->where('communityHighlights.0.id', $post->id)
            ->where('trendingBooks.0.id', $book->id)
        );
});

it('renders the staff dashboard for authorized staff', function (string $role) {
    $staff = User::factory()->create();
    $staff->assignRole($role);

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Staff/Dashboard')
        );
})->with([
    'librarian' => 'librarian',
    'admin' => 'admin',
]);

it('shows exclusive overdue and return request counts on the staff dashboard', function () {
    $staff = User::factory()->create();
    $staff->assignRole('librarian');

    Loan::factory()->create([
        'due_at' => now()->subDay(),
        'return_requested_at' => null,
        'returned_at' => null,
    ]);
    Loan::factory()->create([
        'due_at' => now()->subDay(),
        'return_requested_at' => now(),
        'returned_at' => null,
    ]);
    Loan::factory()->create([
        'due_at' => now()->addDay(),
        'return_requested_at' => now(),
        'returned_at' => null,
    ]);
    Loan::factory()->create([
        'due_at' => now()->subDay(),
        'return_requested_at' => now(),
        'returned_at' => now(),
    ]);

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Staff/Dashboard')
            ->where('attention.overdue', 1)
            ->where('attention.return_requested', 2)
            ->where('overview.overdue', 1)
            ->where('overview.return_requested', 2)
            ->has('actionableLoans.overdue', 1)
            ->has('actionableLoans.return_requested', 2)
        );
});

it('provides circulation overview, actionable queues, recent activity, and library overview on the staff dashboard', function () {
    $staff = User::factory()->create(['name' => 'Desk Librarian']);
    $staff->assignRole('librarian');

    $activeBook = Book::factory()->create(['title' => 'Sains Tingkatan 4', 'total_copies' => 4]);
    $overdueBook = Book::factory()->create(['title' => 'Hikayat Hang Tuah', 'total_copies' => 2]);

    $activeMember = Member::factory()->create(['status' => 'active']);
    Member::factory()->create(['status' => 'suspended']);

    Loan::factory()->for($activeMember, 'member')->for($activeBook, 'book')->create([
        'issued_by_user_id' => $staff->id,
        'issued_at' => now()->subHours(2),
        'due_at' => now()->addHours(2),
        'return_requested_at' => null,
        'returned_at' => null,
    ]);

    Loan::factory()->for($activeMember, 'member')->for($overdueBook, 'book')->create([
        'issued_by_user_id' => $staff->id,
        'issued_at' => now()->subDays(10),
        'due_at' => now()->subDays(2),
        'return_requested_at' => null,
        'returned_at' => null,
    ]);

    Loan::factory()->for($activeMember, 'member')->for($activeBook, 'book')->create([
        'issued_by_user_id' => $staff->id,
        'returned_by_user_id' => $staff->id,
        'issued_at' => now()->subDays(5),
        'due_at' => now()->addDays(2),
        'return_requested_at' => now()->subDay(),
        'returned_at' => now()->subMinutes(15),
    ]);

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Staff/Dashboard')
            ->where('overview.active', 1)
            ->where('overview.due_today', 1)
            ->where('overview.overdue', 1)
            ->where('overview.return_requested', 0)
            ->where('actionableLoans.overdue.0.book.title', 'Hikayat Hang Tuah')
            ->where('recentActivity.0.type', 'returned')
            ->where('recentActivity.0.book_title', 'Sains Tingkatan 4')
            ->where('libraryOverview.total_titles', 2)
            ->where('libraryOverview.total_copies', 6)
            ->where('libraryOverview.available_copies', 4)
            ->where('libraryOverview.total_members', 2)
            ->where('libraryOverview.active_members', 1)
            ->where('libraryOverview.restricted_members', 1)
        );
});

it('renders user management only for administrators', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
        );

    $librarian = User::factory()->create();
    $librarian->assignRole('librarian');

    $this->actingAs($librarian)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

it('shares the navigation capabilities used by account settings', function (
    string $role,
    bool $viewAdminDashboard,
    bool $accessStaffWorkspace,
    bool $viewMemberDashboard,
    bool $viewLoans,
    bool $issueLoans,
    bool $returnLoans,
    bool $renewLoans,
    bool $viewCms,
    bool $borrowBooks,
) {
    $user = User::factory()->create();
    $user->assignRole($role);

    if ($role === 'member') {
        Member::factory()->for($user)->create();
    }

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Edit')
            ->where('auth.can.viewAdminDashboard', $viewAdminDashboard)
            ->where('auth.can.accessStaffWorkspace', $accessStaffWorkspace)
            ->where('auth.can.viewMemberDashboard', $viewMemberDashboard)
            ->where('auth.can.viewLoans', $viewLoans)
            ->where('auth.can.issueLoans', $issueLoans)
            ->where('auth.can.returnLoans', $returnLoans)
            ->where('auth.can.renewLoans', $renewLoans)
            ->where('auth.can.viewCms', $viewCms)
            ->where('auth.can.borrowBooks', $borrowBooks)
        );
})->with([
    'member' => ['member', false, false, true, false, false, false, false, false, true],
    'librarian' => ['librarian', false, true, false, true, true, true, true, false, false],
    'administrator' => ['admin', true, true, false, true, true, true, true, true, false],
]);
