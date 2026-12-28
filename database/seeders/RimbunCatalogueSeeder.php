<?php

namespace Database\Seeders;

use App\Domain\Book\Models\Book;
use App\Domain\Category\Models\Category;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RimbunCatalogueSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const CATEGORIES = [
        'Kesusasteraan',
        'Sains',
        'Fiksyen',
        'Sejarah',
    ];

    /**
     * Additional books are seeded before the four featured showcase titles so the
     * showcase titles hold the highest IDs and appear in 1-2-3-4 display order.
     *
     * @var list<array{
     *     title: string,
     *     author: string,
     *     isbn: string,
     *     category: string,
     *     total_copies: int,
     *     description: string,
     *     cover_plate?: string,
     *     seed_active_loan?: bool
     * }>
     */
    private const BOOK_DEFINITIONS = [
        [
            'title' => 'Antologi Puisi Sekolah Menengah',
            'author' => 'Usman Awang',
            'isbn' => '9789834912048',
            'category' => 'Kesusasteraan',
            'total_copies' => 4,
            'description' => 'Himpunan puisi pilihan sasterawan negara untuk bacaan dan kajian pelajar sekolah menengah.',
        ],
        [
            'title' => 'Asas Kimia dan Eksperimen Makmal',
            'author' => 'Dr. Nurul Huda Ismail',
            'isbn' => '9789672851097',
            'category' => 'Sains',
            'total_copies' => 3,
            'description' => 'Panduan praktikal keselamatan makmal dan asas kimia organik serta tak organik untuk Tingkatan 4 dan 5.',
        ],
        [
            'title' => 'Misteri Rumah Api Melaka',
            'author' => 'Faisal Tehrani',
            'isbn' => '9789674118235',
            'category' => 'Fiksyen',
            'total_copies' => 3,
            'description' => 'Novel remaja berlatarbelakangkan pesisir Selat Melaka tentang persahabatan dan sejarah maritim.',
        ],
        [
            'title' => 'Warisan Kesultanan Melayu',
            'author' => 'Prof. Khoo Kay Kim',
            'isbn' => '9789836294173',
            'category' => 'Sejarah',
            'total_copies' => 2,
            'description' => 'Pengenalan mendalam tentang pentadbiran, perdagangan, dan budaya kerajaan-kerajaan Melayu silam.',
        ],
        [
            'title' => 'Sejarah Malaysia Moden',
            'author' => 'Zainal Abidin Abdul Wahid',
            'isbn' => '9789834908423',
            'category' => 'Sejarah',
            'total_copies' => 2,
            'description' => 'Tinjauan komprehensif perjalanan negara dari era kemerdekaan hingga pembentukan Malaysia moden.',
            'cover_plate' => 'book-cover-4.png',
        ],
        [
            'title' => 'Cerita dari Rimba',
            'author' => 'A. Samad Said',
            'isbn' => '9789674115098',
            'category' => 'Fiksyen',
            'total_copies' => 5,
            'description' => 'Kisah pengembaraan alam semula jadi di hutan hujan tropika yang memupuk minat membaca dan cinta alam.',
            'cover_plate' => 'book-cover-3.png',
        ],
        [
            'title' => 'Sains Tingkatan 4',
            'author' => 'Dr. Lim Wei Ming',
            'isbn' => '9789672851042',
            'category' => 'Sains',
            'total_copies' => 1,
            'description' => 'Buku rujukan teras Sains Tingkatan 4 merangkumi biologi sel, tenaga, bahan kimia, dan inovasi sains.',
            'cover_plate' => 'book-cover-2.png',
            'seed_active_loan' => true,
        ],
        [
            'title' => 'Hikayat Hang Tuah',
            'author' => 'Kassim Ahmad',
            'isbn' => '9789834901127',
            'category' => 'Kesusasteraan',
            'total_copies' => 3,
            'description' => 'Karya agung kesusasteraan Melayu klasik yang mengisahkan kesetiaan, kebijaksanaan, dan keberanian di bumi Melaka.',
            'cover_plate' => 'book-cover-1.png',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = collect(self::CATEGORIES)
            ->mapWithKeys(fn (string $name): array => [
                $name => Category::query()->firstOrCreate(['name' => $name]),
            ]);

        $borrower = $this->findOrCreateShowcaseMember();

        foreach (self::BOOK_DEFINITIONS as $definition) {
            $book = Book::query()->updateOrCreate(
                ['isbn' => $definition['isbn']],
                [
                    'title' => $definition['title'],
                    'author' => $definition['author'],
                    'description' => $definition['description'],
                    'total_copies' => $definition['total_copies'],
                    'category_id' => $categories[$definition['category']]->id,
                ],
            );

            if (isset($definition['cover_plate'])) {
                $this->attachCoverPlateIfAvailable($book, $definition['cover_plate']);
            }

            if ($definition['seed_active_loan'] ?? false) {
                $this->ensureActiveLoan($book, $borrower);
            }
        }
    }

    private function findOrCreateShowcaseMember(): Member
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'nur.aisyah@rimbun.edu.my'],
            [
                'name' => 'Nur Aisyah binti Zulkifli',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        if (Role::query()->where('name', 'member')->where('guard_name', 'web')->exists()) {
            $user->assignRole('member');
        }

        return Member::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['member_number' => 'RMB0001'],
        );
    }

    private function attachCoverPlateIfAvailable(Book $book, string $filename): void
    {
        $platePath = public_path('images/rimbun/plates/'.$filename);

        if (! is_file($platePath) || $book->hasMedia('cover')) {
            return;
        }

        $book->addMedia($platePath)
            ->preservingOriginal()
            ->toMediaCollection('cover');
    }

    private function ensureActiveLoan(Book $book, Member $member): void
    {
        $hasActiveLoan = Loan::query()
            ->where('book_id', $book->id)
            ->whereNull('returned_at')
            ->exists();

        if ($hasActiveLoan) {
            return;
        }

        Loan::query()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'issued_by_user_id' => null,
            'returned_by_user_id' => null,
            'issued_at' => now()->subDays(3),
            'due_at' => now()->addDays(11),
            'return_requested_at' => null,
            'returned_at' => null,
        ]);
    }
}
