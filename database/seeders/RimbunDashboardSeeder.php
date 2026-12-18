<?php

namespace Database\Seeders;

use App\Domain\Book\Models\Book;
use App\Domain\Category\Models\Category;
use App\Domain\Cms\Documents\CmsPageDocument;
use App\Domain\Cms\Models\CmsPage;
use App\Domain\Community\Enums\CommunityPostStatus;
use App\Domain\Community\Models\CommunityPost;
use App\Domain\Community\Models\CommunityPostComment;
use App\Domain\Community\Models\CommunityPostLike;
use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Models\LoanRenewal;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RimbunDashboardSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const EXTRA_CATEGORIES = [
        'Matematik',
        'Biografi',
        'Bahasa Inggeris',
        'Teknologi',
    ];

    /**
     * @var list<array{
     *     title: string,
     *     author: string,
     *     isbn: string,
     *     category: string,
     *     total_copies: int,
     *     description: string
     * }>
     */
    private const EXTRA_BOOKS = [
        [
            'title' => 'Matematik Tambahan Tingkatan 5',
            'author' => 'Dr. Hafizuddin Mansor',
            'isbn' => '9789672852100',
            'category' => 'Matematik',
            'total_copies' => 4,
            'description' => 'Latihan bertopik kalkulus, vektor, dan kebarangkalian bersama panduan penyelesaian langkah demi langkah untuk persediaan SPM.',
        ],
        [
            'title' => 'Jejak Langkah Zaaba',
            'author' => 'Prof. Emeritus Abdullah Hassan',
            'isbn' => '9789834921045',
            'category' => 'Biografi',
            'total_copies' => 3,
            'description' => 'Riwayat hidup dan pemikiran Pendeta Zaaba dalam memartabatkan bahasa Melayu serta pendidikan tanah air.',
        ],
        [
            'title' => 'Short Stories from the Peninsula',
            'author' => 'Shih-Li Kow & Friends',
            'isbn' => '9789674119027',
            'category' => 'Bahasa Inggeris',
            'total_copies' => 4,
            'description' => 'A curated anthology of contemporary Malaysian English short fiction exploring school life, heritage towns, and family memories.',
        ],
        [
            'title' => 'Asas Pengaturcaraan Python untuk Pelajar',
            'author' => 'Ir. Lee Kian Seng',
            'isbn' => '9789672853343',
            'category' => 'Teknologi',
            'total_copies' => 3,
            'description' => 'Pengenalan algoritma, struktur data asas, dan projek mini Python yang direka khas untuk kelab komputer sekolah menengah.',
        ],
        [
            'title' => 'Bunga Rampai Sastera Nusantara',
            'author' => 'Siti Zainon Ismail',
            'isbn' => '9789834918828',
            'category' => 'Kesusasteraan',
            'total_copies' => 3,
            'description' => 'Kumpulan esei budaya, pantun klasik, dan ulasan karya sastera serantau untuk pembaca remaja.',
        ],
        [
            'title' => 'Biologi Hutan Hujan Tropika',
            'author' => 'Dr. Siti Mariam Nor',
            'isbn' => '9789672854418',
            'category' => 'Sains',
            'total_copies' => 3,
            'description' => 'Mengenali lapisan kanopi, flora endemik, dan ekosistem pemuliharaan di Semenanjung Malaysia dan Borneo.',
        ],
        [
            'title' => 'Catatan Remaja di Kuala Lumpur',
            'author' => 'Nadia Khan',
            'isbn' => '9789674119553',
            'category' => 'Fiksyen',
            'total_copies' => 4,
            'description' => 'Kisah persahabatan empat pelajar tingkatan empat yang menguruskan kelab buku di perpustakaan sekolah mereka.',
        ],
        [
            'title' => 'Sejarah Seni Bina Warisan Malaysia',
            'author' => 'Ar. Mohamad Tajuddin',
            'isbn' => '9789836298805',
            'category' => 'Sejarah',
            'total_copies' => 2,
            'description' => 'Kajian bergambar rumah tradisional Melayu, rumah kedai warisan, dan bangunan bersejarah di seluruh negara.',
        ],
    ];

    /**
     * @var array<string, array{name: string, email: string, member_number: string, status: MemberStatus}>
     */
    private const STUDENTS = [
        'aisyah' => [
            'name' => 'Nur Aisyah binti Zulkifli',
            'email' => 'nur.aisyah@rimbun.edu.my',
            'member_number' => 'RMB0001',
            'status' => MemberStatus::Active,
        ],
        'irfan' => [
            'name' => 'Muhammad Irfan bin Hakim',
            'email' => 'irfan.hakim@rimbun.edu.my',
            'member_number' => 'RMB0002',
            'status' => MemberStatus::Active,
        ],
        'meiling' => [
            'name' => 'Tan Mei Ling',
            'email' => 'meiling.tan@rimbun.edu.my',
            'member_number' => 'RMB0003',
            'status' => MemberStatus::Active,
        ],
        'kavitha' => [
            'name' => 'Kavitha a/p Subramaniam',
            'email' => 'kavitha.s@rimbun.edu.my',
            'member_number' => 'RMB0004',
            'status' => MemberStatus::Active,
        ],
        'danish' => [
            'name' => 'Ahmad Danish bin Roslan',
            'email' => 'danish.roslan@rimbun.edu.my',
            'member_number' => 'RMB0005',
            'status' => MemberStatus::Active,
        ],
        'chloe' => [
            'name' => 'Chloe Chong Jia Xin',
            'email' => 'chloe.chong@rimbun.edu.my',
            'member_number' => 'RMB0006',
            'status' => MemberStatus::Suspended,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CmsPageSeeder::class,
            RimbunCatalogueSeeder::class,
        ]);

        $librarian = $this->findOrCreateLibrarian();
        $books = $this->seedAdditionalBooks();
        $students = $this->seedStudents();

        $this->seedCirculationScenarios($librarian, $students, $books);
        $this->seedRecentCommunityActivity($students, $books);
        $this->seedHomepageCmsContent($librarian, $books);

        $this->command?->info('Rimbun staff and student dashboard demo data seeded.');
    }

    private function findOrCreateLibrarian(): User
    {
        $existing = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['librarian', 'admin']))
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $librarian = User::query()->firstOrCreate(
            ['email' => 'farah.librarian@rimbun.edu.my'],
            [
                'name' => 'Puan Farah Nabila',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        if (Role::query()->where('name', 'librarian')->where('guard_name', 'web')->exists()) {
            $librarian->assignRole('librarian');
        }

        return $librarian;
    }

    /**
     * @return array<string, Book>
     */
    private function seedAdditionalBooks(): array
    {
        foreach (self::EXTRA_CATEGORIES as $name) {
            Category::query()->firstOrCreate(['name' => $name]);
        }

        $categories = Category::query()->pluck('id', 'name');

        foreach (self::EXTRA_BOOKS as $definition) {
            Book::query()->updateOrCreate(
                ['isbn' => $definition['isbn']],
                [
                    'title' => $definition['title'],
                    'author' => $definition['author'],
                    'description' => $definition['description'],
                    'total_copies' => $definition['total_copies'],
                    'category_id' => $categories[$definition['category']] ?? null,
                ],
            );
        }

        return Book::query()
            ->whereIn('isbn', [
                '9789834901127', // Hikayat Hang Tuah
                '9789672851042', // Sains Tingkatan 4
                '9789674115098', // Cerita dari Rimba
                '9789834908423', // Sejarah Malaysia Moden
                '9789834912048', // Antologi Puisi Sekolah Menengah
                '9789672851097', // Asas Kimia dan Eksperimen Makmal
                '9789674118235', // Misteri Rumah Api Melaka
                '9789836294173', // Warisan Kesultanan Melayu
                '9789672852100', // Matematik Tambahan Tingkatan 5
                '9789834921045', // Jejak Langkah Zaaba
                '9789674119027', // Short Stories from the Peninsula
                '9789672853343', // Asas Pengaturcaraan Python untuk Pelajar
                '9789672854418', // Biologi Hutan Hujan Tropika
                '9789674119553', // Catatan Remaja di Kuala Lumpur
            ])
            ->get()
            ->keyBy('isbn')
            ->all();
    }

    /**
     * @return array<string, array{user: User, member: Member}>
     */
    private function seedStudents(): array
    {
        $hasMemberRole = Role::query()
            ->where('name', 'member')
            ->where('guard_name', 'web')
            ->exists();

        $results = [];

        foreach (self::STUDENTS as $key => $definition) {
            $user = User::query()->firstOrCreate(
                ['email' => $definition['email']],
                [
                    'name' => $definition['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );

            if ($hasMemberRole) {
                $user->assignRole('member');
            }

            $member = Member::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'member_number' => $definition['member_number'],
                    'status' => $definition['status'],
                ],
            );

            $results[$key] = [
                'user' => $user,
                'member' => $member,
            ];
        }

        return $results;
    }

    /**
     * @param  array<string, array{user: User, member: Member}>  $students
     * @param  array<string, Book>  $books
     */
    private function seedCirculationScenarios(User $librarian, array $students, array $books): void
    {
        $now = now();

        // Active loans (on time, due in 5-12 days)
        $this->ensureLoan(
            member: $students['aisyah']['member'],
            book: $books['9789674115098'], // Cerita dari Rimba
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(2)->subHours(3),
                'due_at' => $now->copy()->addDays(12)->endOfDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        $renewedLoan = $this->ensureLoan(
            member: $students['irfan']['member'],
            book: $books['9789834901127'], // Hikayat Hang Tuah
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(12),
                'due_at' => $now->copy()->addDays(9)->endOfDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        $this->ensureRenewal(
            loan: $renewedLoan,
            renewedBy: $librarian,
            previousDueAt: $now->copy()->addDays(2)->endOfDay(),
            newDueAt: $now->copy()->addDays(9)->endOfDay(),
            createdAt: $now->copy()->subHours(2),
        );

        $this->ensureLoan(
            member: $students['meiling']['member'],
            book: $books['9789672853343'], // Asas Pengaturcaraan Python
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subHours(4),
                'due_at' => $now->copy()->addDays(14)->endOfDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        $secondRenewedLoan = $this->ensureLoan(
            member: $students['kavitha']['member'],
            book: $books['9789674119027'], // Short Stories from the Peninsula
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(10),
                'due_at' => $now->copy()->addDays(11)->endOfDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        $this->ensureRenewal(
            loan: $secondRenewedLoan,
            renewedBy: $librarian,
            previousDueAt: $now->copy()->addDays(4)->endOfDay(),
            newDueAt: $now->copy()->addDays(11)->endOfDay(),
            createdAt: $now->copy()->subHours(5),
        );

        // Loans due today (shows in Staff Dashboard "Due today" metric)
        $dueTodayTimestamp = $now->copy()->endOfDay()->subMinutes(5);

        $this->ensureLoan(
            member: $students['irfan']['member'],
            book: $books['9789672852100'], // Matematik Tambahan Tingkatan 5
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(14),
                'due_at' => $dueTodayTimestamp,
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        $this->ensureLoan(
            member: $students['kavitha']['member'],
            book: $books['9789672854418'], // Biologi Hutan Hujan Tropika
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(14)->addHours(1),
                'due_at' => $dueTodayTimestamp,
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        $this->ensureLoan(
            member: $students['danish']['member'],
            book: $books['9789674119553'], // Catatan Remaja di Kuala Lumpur
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(14)->addHours(2),
                'due_at' => $dueTodayTimestamp,
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        // Pending return requests (shows in Staff Dashboard "Return requests" inline queue)
        $this->ensureLoan(
            member: $students['aisyah']['member'],
            book: $books['9789834908423'], // Sejarah Malaysia Moden
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(9),
                'due_at' => $now->copy()->addDays(5)->endOfDay(),
                'return_requested_at' => $now->copy()->subHours(3),
                'returned_at' => null,
            ],
        );

        $this->ensureLoan(
            member: $students['meiling']['member'],
            book: $books['9789674118235'], // Misteri Rumah Api Melaka
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(16),
                'due_at' => $now->copy()->subDays(2)->endOfDay(),
                'return_requested_at' => $now->copy()->subHours(6),
                'returned_at' => null,
            ],
        );

        $this->ensureLoan(
            member: $students['danish']['member'],
            book: $books['9789672851097'], // Asas Kimia dan Eksperimen Makmal
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(11),
                'due_at' => $now->copy()->addDays(3)->endOfDay(),
                'return_requested_at' => $now->copy()->subHours(1),
                'returned_at' => null,
            ],
        );

        // Recent overdue loans (real Rimbun titles)
        $this->ensureLoan(
            member: $students['chloe']['member'],
            book: $books['9789836294173'], // Warisan Kesultanan Melayu
            attributes: [
                'issued_by_user_id' => $librarian->id,
                'issued_at' => $now->copy()->subDays(19),
                'due_at' => $now->copy()->subDays(5)->endOfDay(),
                'return_requested_at' => null,
                'returned_at' => null,
            ],
        );

        // Recent completed returns (populates "Recent circulation activity" ledger)
        $this->ensureCompletedReturn(
            member: $students['aisyah']['member'],
            book: $books['9789834912048'], // Antologi Puisi Sekolah Menengah
            librarian: $librarian,
            issuedAt: $now->copy()->subDays(10),
            dueAt: $now->copy()->addDays(4)->endOfDay(),
            returnedAt: $now->copy()->subMinutes(40),
        );

        $this->ensureCompletedReturn(
            member: $students['irfan']['member'],
            book: $books['9789834921045'], // Jejak Langkah Zaaba
            librarian: $librarian,
            issuedAt: $now->copy()->subDays(8),
            dueAt: $now->copy()->addDays(6)->endOfDay(),
            returnedAt: $now->copy()->subHours(3)->subMinutes(15),
        );

        $this->ensureCompletedReturn(
            member: $students['kavitha']['member'],
            book: $books['9789674115098'], // Cerita dari Rimba
            librarian: $librarian,
            issuedAt: $now->copy()->subDays(12),
            dueAt: $now->copy()->addDays(2)->endOfDay(),
            returnedAt: $now->copy()->subHours(7),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureLoan(Member $member, Book $book, array $attributes): Loan
    {
        $existing = Loan::query()
            ->where('member_id', $member->id)
            ->where('book_id', $book->id)
            ->whereNull('returned_at')
            ->first();

        if ($existing !== null) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return Loan::query()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'returned_by_user_id' => null,
            ...$attributes,
        ]);
    }

    private function ensureCompletedReturn(
        Member $member,
        Book $book,
        User $librarian,
        mixed $issuedAt,
        mixed $dueAt,
        mixed $returnedAt,
    ): void {
        $existing = Loan::query()
            ->where('member_id', $member->id)
            ->where('book_id', $book->id)
            ->whereNotNull('returned_at')
            ->latest('id')
            ->first();

        if ($existing !== null) {
            $existing->update([
                'returned_at' => $returnedAt,
                'returned_by_user_id' => $librarian->id,
            ]);

            return;
        }

        Loan::query()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'issued_by_user_id' => $librarian->id,
            'returned_by_user_id' => $librarian->id,
            'issued_at' => $issuedAt,
            'due_at' => $dueAt,
            'return_requested_at' => $returnedAt->copy()->subHours(2),
            'returned_at' => $returnedAt,
        ]);
    }

    private function ensureRenewal(
        Loan $loan,
        User $renewedBy,
        mixed $previousDueAt,
        mixed $newDueAt,
        mixed $createdAt,
    ): void {
        $renewal = LoanRenewal::query()->firstOrNew([
            'loan_id' => $loan->id,
        ]);

        $renewal->fill([
            'renewed_by_user_id' => $renewedBy->id,
            'previous_due_at' => $previousDueAt,
            'new_due_at' => $newDueAt,
        ]);
        $renewal->created_at = $createdAt;
        $renewal->updated_at = $createdAt;
        $renewal->save();
    }

    /**
     * @param  array<string, array{user: User, member: Member}>  $students
     * @param  array<string, Book>  $books
     */
    private function seedRecentCommunityActivity(array $students, array $books): void
    {
        $now = now();
        $posts = [
            [
                'author' => 'aisyah',
                'isbn' => '9789674115098', // Cerita dari Rimba
                'body' => 'Just finished Cerita dari Rimba for our literature circle. The rainforest descriptions feel so vivid and peaceful, especially the chapters near the river crossing.',
                'hours_ago' => 3,
                'comments' => [
                    ['author' => 'irfan', 'body' => 'Adding this to my holiday reading list right after exams.'],
                    ['author' => 'kavitha', 'body' => 'Chapter four was my favourite part as well.'],
                ],
                'likers' => ['irfan', 'meiling', 'kavitha'],
            ],
            [
                'author' => 'irfan',
                'isbn' => '9789834901127', // Hikayat Hang Tuah
                'body' => 'Reading Hikayat Hang Tuah alongside our Sejarah revision makes the Melaka Sultanate chapter much easier to remember. Highly recommend borrowing a copy before next week.',
                'hours_ago' => 9,
                'comments' => [
                    ['author' => 'danish', 'body' => 'Thanks for the tip, I will check if there is a copy on the shelf tomorrow.'],
                ],
                'likers' => ['aisyah', 'danish'],
            ],
            [
                'author' => 'meiling',
                'isbn' => '9789674115098', // Cerita dari Rimba (2nd post -> #1 trending)
                'body' => 'Anyone else in Form 4 reading Cerita dari Rimba this week? Would love to swap notes on the main character themes before Friday.',
                'hours_ago' => 18,
                'comments' => [
                    ['author' => 'aisyah', 'body' => 'Count me in! Let us meet at the reading corner during recess.'],
                ],
                'likers' => ['aisyah', 'kavitha'],
            ],
            [
                'author' => 'kavitha',
                'isbn' => '9789672851042', // Sains Tingkatan 4
                'body' => 'The chapter summaries and lab safety diagrams in Sains Tingkatan 4 saved me so much revision time for the biology quiz.',
                'hours_ago' => 30,
                'comments' => [
                    ['author' => 'meiling', 'body' => 'The cell division diagrams in chapter two are super clear.'],
                ],
                'likers' => ['aisyah', 'irfan', 'meiling', 'danish'],
            ],
            [
                'author' => 'danish',
                'isbn' => '9789834908423', // Sejarah Malaysia Moden
                'body' => 'Looking for primary-source essays on independence era history. Sejarah Malaysia Moden gave me a great starting timeline for my presentation.',
                'hours_ago' => 46,
                'comments' => [],
                'likers' => ['irfan'],
            ],
            [
                'author' => 'aisyah',
                'isbn' => '9789834901127', // Hikayat Hang Tuah (2nd post -> trending)
                'body' => 'Our Malay literature teacher shared three classic passages from Hikayat Hang Tuah today. Worth reading even if you only have twenty minutes after school.',
                'hours_ago' => 64,
                'comments' => [],
                'likers' => ['meiling', 'kavitha'],
            ],
        ];

        foreach ($posts as $definition) {
            $book = $books[$definition['isbn']] ?? null;
            $authorUser = $students[$definition['author']]['user'];
            $timestamp = $now->copy()->subHours($definition['hours_ago']);

            $post = CommunityPost::query()->firstOrNew([
                'user_id' => $authorUser->id,
                'body' => $definition['body'],
            ]);
            $post->book_id = $book?->id;
            $post->status = CommunityPostStatus::Published;
            $post->created_at = $timestamp;
            $post->updated_at = $timestamp;
            $post->save();

            foreach ($definition['comments'] as $commentIndex => $commentDef) {
                $commentAuthor = $students[$commentDef['author']]['user'];
                $comment = CommunityPostComment::query()->firstOrNew([
                    'community_post_id' => $post->id,
                    'user_id' => $commentAuthor->id,
                    'body' => $commentDef['body'],
                ]);
                $commentTime = $timestamp->copy()->addMinutes(20 * ($commentIndex + 1));
                $comment->created_at = $commentTime;
                $comment->updated_at = $commentTime;
                $comment->save();
            }

            foreach ($definition['likers'] as $likerKey) {
                CommunityPostLike::query()->firstOrCreate([
                    'community_post_id' => $post->id,
                    'user_id' => $students[$likerKey]['user']->id,
                ]);
            }
        }
    }

    /**
     * @param  array<string, Book>  $books
     */
    private function seedHomepageCmsContent(User $librarian, array $books): void
    {
        $featuredIds = collect([
            '9789834901127', // Hikayat Hang Tuah
            '9789674115098', // Cerita dari Rimba
            '9789672851042', // Sains Tingkatan 4
            '9789834908423', // Sejarah Malaysia Moden
            '9789674118235', // Misteri Rumah Api Melaka
            '9789672851097', // Asas Kimia dan Eksperimen Makmal
        ])
            ->map(fn (string $isbn): ?int => $books[$isbn]->id ?? null)
            ->filter()
            ->values()
            ->all();

        $content = [
            'schema_version' => CmsPageDocument::SchemaVersion,
            'blocks' => [
                [
                    'id' => 'rimbun-term-announcement',
                    'type' => 'announcement',
                    'is_visible' => true,
                    'data' => [
                        'heading' => 'Term 2 opening hours and holiday borrowing',
                        'body' => '<p>The Rimbun reading room is open <strong>Monday to Friday, 7:30 am to 4:30 pm</strong>. Students may request returns online before dropping books at the circulation desk.</p>',
                        'body_format' => 'html',
                    ],
                ],
                [
                    'id' => 'rimbun-librarian-picks',
                    'type' => 'book_collection',
                    'is_visible' => true,
                    'data' => [
                        'heading' => 'Librarian picks for this term',
                        'body' => 'Malaysian literature, science references, and adventure fiction selected by your school librarians.',
                        'book_ids' => $featuredIds,
                    ],
                ],
                [
                    'id' => 'rimbun-borrowing-guide',
                    'type' => 'rich_text',
                    'is_visible' => true,
                    'data' => [
                        'heading' => 'Borrowing and reading room guide',
                        'body' => '<ul><li><p><strong>14-day loan period</strong> for standard school catalogue titles.</p></li><li><p><strong>Return on time</strong> so classmates can borrow popular reference books without waiting.</p></li><li><p><strong>Bring books to the desk</strong> after tapping Request return so staff can confirm receipt.</p></li></ul>',
                        'body_format' => 'html',
                    ],
                ],
                [
                    'id' => 'rimbun-catalogue-cta',
                    'type' => 'call_to_action',
                    'is_visible' => true,
                    'data' => [
                        'heading' => 'Looking for revision notes or weekend fiction?',
                        'body' => 'Filter the live catalogue by subject and copy availability to find your next book.',
                        'label' => 'Explore the catalogue',
                        'target' => 'catalogue',
                    ],
                ],
            ],
        ];

        $page = CmsPage::query()->firstOrCreate(
            ['key' => CmsPageDocument::StudentPortalHomepage],
            [
                'title' => 'Student portal homepage',
                'draft_content' => $content,
                'published_content' => $content,
                'published_at' => now(),
            ],
        );

        $page->update([
            'draft_content' => $content,
            'published_content' => $content,
            'published_at' => now(),
            'updated_by_user_id' => $librarian->id,
        ]);
    }
}
