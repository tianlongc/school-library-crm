<?php

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Actions\BorrowBookAction;
use App\Domain\Loan\Actions\IssueLoanAction;
use App\Domain\Loan\Actions\RenewLoanAction;
use App\Domain\Loan\Actions\ReturnLoanAction;
use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    $this->travelTo(now()->startOfSecond());
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->member = Member::factory()->create();
    $this->member->user->assignRole('member');
    $this->staff = User::factory()->create();
    $this->staff->assignRole('librarian');
});

it('rejects a fourth outstanding loan through both issuance paths', function (string $path): void {
    Loan::factory()->count(3)->for($this->member)->create(['due_at' => now()->addWeek()]);
    $book = Book::factory()->create();
    $operation = fn () => $path === 'member'
        ? app(BorrowBookAction::class)->execute($book, $this->member->user)
        : app(IssueLoanAction::class)->execute([
            'member_number' => $this->member->member_number, 'isbn' => $book->isbn,
            'due_at' => now()->addWeek(),
        ], $this->staff);
    expect($operation)->toThrow(ValidationException::class);
    $this->assertDatabaseCount('loans', 3);
})->with(['staff', 'member']);

it('counts pending returns until staff confirms physical receipt', function (): void {
    Loan::factory()->count(2)->for($this->member)->create(['due_at' => now()->addWeek()]);
    $pending = Loan::factory()->for($this->member)->create([
        'due_at' => now()->addWeek(), 'return_requested_at' => now(),
    ]);
    $book = Book::factory()->create();
    expect(fn () => app(BorrowBookAction::class)->execute($book, $this->member->user))
        ->toThrow(ValidationException::class);
    app(ReturnLoanAction::class)->execute($pending, $this->staff);
    expect(app(BorrowBookAction::class)->execute($book, $this->member->user))->toBeInstanceOf(Loan::class);
});

it('uses the latest borrowing cap and permits an unlimited cap', function (): void {
    Loan::factory()->count(3)->for($this->member)->create(['due_at' => now()->addWeek()]);
    CirculationSetting::current()->forceFill(['max_outstanding_loans' => 4])->save();
    app(BorrowBookAction::class)->execute(Book::factory()->create(), $this->member->user);
    CirculationSetting::current()->forceFill(['max_outstanding_loans' => null])->save();
    app(BorrowBookAction::class)->execute(Book::factory()->create(), $this->member->user);
    expect($this->member->loans()->whereNull('returned_at')->count())->toBe(5);
});

it('uses the configured loan period for member borrowing', function (): void {
    CirculationSetting::current()->forceFill(['loan_period_days' => 21])->save();
    $loan = app(BorrowBookAction::class)->execute(Book::factory()->create(), $this->member->user);
    expect($loan->due_at->toDateTimeString())->toBe(now()->addDays(21)->endOfDay()->toDateTimeString());
});

it('keeps the staff selected future due date', function (): void {
    CirculationSetting::current()->forceFill(['loan_period_days' => 7])->save();
    $book = Book::factory()->create();
    $dueAt = now()->addDays(20)->endOfDay();
    $loan = app(IssueLoanAction::class)->execute([
        'member_number' => $this->member->member_number, 'isbn' => $book->isbn, 'due_at' => $dueAt,
    ], $this->staff);
    expect($loan->due_at->toDateTimeString())->toBe($dueAt->toDateTimeString());
});

it('allows configured repeated renewals and records every previous deadline', function (): void {
    CirculationSetting::current()->forceFill(['max_renewals' => 2, 'renewal_period_days' => 7])->save();
    $loan = Loan::factory()->for($this->member)->create(['due_at' => now()->addWeek()->endOfDay()]);
    $firstDueAt = $loan->due_at->copy();
    app(RenewLoanAction::class)->execute($loan, $this->staff);
    app(RenewLoanAction::class)->execute($loan, $this->staff);
    expect($loan->fresh()->due_at->toDateTimeString())->toBe($firstDueAt->copy()->addDays(14)->toDateTimeString())
        ->and($loan->renewals()->count())->toBe(2)
        ->and($loan->renewals()->latest('id')->first()->previous_due_at->toDateTimeString())
        ->toBe($firstDueAt->copy()->addDays(7)->toDateTimeString());
    expect(fn () => app(RenewLoanAction::class)->execute($loan, $this->staff))->toThrow(ValidationException::class);
});

it('disables renewals when the limit is zero and preserves the current deadline', function (): void {
    CirculationSetting::current()->forceFill(['max_renewals' => 0])->save();
    $loan = Loan::factory()->for($this->member)->create(['due_at' => now()->addWeek()]);
    $dueAt = $loan->due_at->toDateTimeString();
    expect(fn () => app(RenewLoanAction::class)->execute($loan, $this->staff))->toThrow(ValidationException::class);
    expect($loan->fresh()->due_at->toDateTimeString())->toBe($dueAt);
    $this->assertDatabaseCount('loan_renewals', 0);
});

it('still rejects renewal of a pending return when multiple renewals are permitted', function (): void {
    CirculationSetting::current()->forceFill(['max_renewals' => 3])->save();
    $loan = Loan::factory()->for($this->member)->create([
        'due_at' => now()->addWeek(), 'return_requested_at' => now(),
    ]);
    expect(fn () => app(RenewLoanAction::class)->execute($loan, $this->staff))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('loan_renewals', 0);
});

it('shows the borrowing cap in member eligibility and refreshed catalogue props', function (): void {
    Loan::factory()->count(3)->for($this->member)->create(['due_at' => now()->addWeek()]);
    $this->actingAs($this->member->user)->get(route('member.books.index'))->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('circulationSettings.max_outstanding_loans', 3)
            ->where('borrowingEligibility.eligible', false)
            ->where('borrowingEligibility.message', 'You have reached the limit of 3 outstanding loans. Pending returns count until staff confirms receipt.'));
});

it('provides current renewal rules with each staff ledger refresh', function (): void {
    CirculationSetting::current()->forceFill(['max_renewals' => 2, 'renewal_period_days' => 7])->save();
    $this->actingAs($this->staff)->get(route('staff.loans.index'))->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->where('loans.meta.circulation_settings.max_renewals', 2));
    $this->actingAs($this->staff)->postJson(route('staff.loans.query'))
        ->assertSuccessful()->assertJsonPath('meta.circulation_settings.max_renewals', 2)
        ->assertJsonPath('meta.circulation_settings.renewal_period_days', 7);
});

it('preserves renewal history when rollback to the old unique constraint is unsafe', function (): void {
    CirculationSetting::current()->forceFill(['max_renewals' => 2])->save();
    $loan = Loan::factory()->for($this->member)->create(['due_at' => now()->addWeek()]);
    app(RenewLoanAction::class)->execute($loan, $this->staff);
    app(RenewLoanAction::class)->execute($loan, $this->staff);
    $migration = require database_path('migrations/2026_10_21_084718_allow_multiple_renewals_per_loan.php');
    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'Preserve the history');
    expect($loan->renewals()->count())->toBe(2);
});

it('can reverse and reapply the renewal index migration without deleting existing history', function (): void {
    $loan = Loan::factory()->for($this->member)->create(['due_at' => now()->addWeek()]);
    app(RenewLoanAction::class)->execute($loan, $this->staff);
    $migration = require database_path('migrations/2026_10_21_084718_allow_multiple_renewals_per_loan.php');
    $migration->down();
    $migration->up();
    expect($loan->renewals()->count())->toBe(1);
});

it('prefills the staff issuance form using the configured loan period', function (): void {
    CirculationSetting::current()->forceFill(['loan_period_days' => 21])->save();
    $this->actingAs($this->staff)->get(route('staff.loans.create'))->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->where('defaultDueDate', now()->addDays(21)->toDateString()));
});
