<?php

use App\Domain\Loan\Models\Loan;
use App\Domain\User\Models\User;
use App\Exports\OverdueLoansExport;
use App\Mail\OverdueLoanReminder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->travelTo(Carbon::parse('2026-09-22 12:00:00'));
});

afterEach(function (): void {
    $this->travelBack();
});

function overdueReportUser(string $role = 'librarian'): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('redirects guests from the overdue report', function (): void {
    $this->get(route('staff.reports.overdue'))
        ->assertRedirect(route('login'));
});

it('forbids members from the overdue report', function (): void {
    $member = overdueReportUser('member');

    $this->actingAs($member)
        ->get(route('staff.reports.overdue'))
        ->assertForbidden();
});

it('renders the overdue report for staff', function (): void {
    $staff = overdueReportUser();

    $this->actingAs($staff)
        ->get(route('staff.reports.overdue'))
        ->assertSuccessful()
        ->assertInertia(
            fn (Assert $page): Assert => $page
                ->component('Staff/Reports/Overdue'),
        );
});

it('returns filtered overdue report rows', function (): void {
    $staff = overdueReportUser();

    $loan = Loan::factory()->create([
        'due_at' => now()->subDays(2),
        'return_requested_at' => null,
        'returned_at' => null,
    ]);

    $this->actingAs($staff)
        ->postJson(route('staff.reports.overdue.query'), [
            'search' => $loan->member->member_number,
        ])
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $loan->id)
        ->assertJsonPath('data.0.overdue_days', 2)
        ->assertJsonPath('filters.search', $loan->member->member_number);
});

it('downloads the filtered overdue report', function (): void {
    Excel::fake();

    $staff = overdueReportUser();

    $this->actingAs($staff)
        ->get(route('staff.reports.overdue.export'))
        ->assertSuccessful();

    Excel::assertDownloaded(
        'overdue-loans-2026-09-22.xlsx',
        fn (OverdueLoansExport $export): bool => true,
    );
});

describe('staff overdue reminder endpoint', function (): void {
    beforeEach(function (): void {
        $this->reminderLoan = Loan::factory()->create([
            'issued_at' => now()->subWeeks(3),
            'due_at' => now()->subDays(2),
            'return_requested_at' => null,
            'returned_at' => null,
        ]);

        Mail::fake();
    });

    it('lets authorized staff queue a manual reminder', function (string $role): void {
        $staff = overdueReportUser($role);
        $loan = $this->reminderLoan;

        $this->actingAs($staff)
            ->postJson(route('staff.reports.overdue.reminder', $loan))
            ->assertAccepted()
            ->assertJsonPath('message', 'Reminder email queued for delivery.');

        expect($loan->fresh()->overdue_reminder_queued_at)->not->toBeNull();

        Mail::assertQueued(OverdueLoanReminder::class, function (OverdueLoanReminder $mail) use ($loan): bool {
            return $mail->loan->is($loan)
                && $mail->hasTo($loan->member->user->email);
        });
        Mail::assertQueuedCount(1);
    })->with(['librarian', 'admin']);

    it('rejects unauthenticated reminder requests', function (): void {
        $this->postJson(route('staff.reports.overdue.reminder', $this->reminderLoan))
            ->assertUnauthorized();

        expect($this->reminderLoan->fresh()->overdue_reminder_queued_at)->toBeNull();

        Mail::assertNothingOutgoing();
    });

    it('forbids members from sending staff reminders', function (): void {
        $this->actingAs(overdueReportUser('member'))
            ->postJson(route('staff.reports.overdue.reminder', $this->reminderLoan))
            ->assertForbidden();

        expect($this->reminderLoan->fresh()->overdue_reminder_queued_at)->toBeNull();

        Mail::assertNothingOutgoing();
    });

    it('requires the send permission even when the user can access staff reports', function (): void {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(['workspace.access', 'reports.view']);

        $this->actingAs($viewer)
            ->postJson(route('staff.reports.overdue.reminder', $this->reminderLoan))
            ->assertForbidden();

        expect($this->reminderLoan->fresh()->overdue_reminder_queued_at)->toBeNull();

        Mail::assertNothingOutgoing();
    });

    it('returns not found for a deleted loan', function (): void {
        $loanId = $this->reminderLoan->id;
        $this->reminderLoan->delete();

        $this->actingAs(overdueReportUser())
            ->postJson(route('staff.reports.overdue.reminder', $loanId))
            ->assertNotFound();

        Mail::assertNothingOutgoing();
    });

    it('returns a conflict if the loan is no longer eligible', function (string $state): void {
        $attributes = match ($state) {
            'returned' => ['returned_at' => now()->subDay()],
            'return requested' => ['return_requested_at' => now()->subDay()],
            'future due' => ['due_at' => now()->addDay()],
            'due now' => ['due_at' => now()],
        };

        $this->reminderLoan->forceFill($attributes)->save();

        $this->actingAs(overdueReportUser())
            ->postJson(route('staff.reports.overdue.reminder', $this->reminderLoan))
            ->assertConflict()
            ->assertJsonPath('message', 'This loan is no longer eligible for an overdue reminder.');

        expect($this->reminderLoan->fresh()->overdue_reminder_queued_at)->toBeNull();

        Mail::assertNothingOutgoing();
    })->with([
        'returned loan' => ['returned'],
        'pending return request' => ['return requested'],
        'future due date' => ['future due'],
        'due date equals now' => ['due now'],
    ]);

    it('ignores a client supplied recipient email', function (): void {
        $loan = $this->reminderLoan;
        $forgedEmail = 'someone-else@example.com';

        $this->actingAs(overdueReportUser())
            ->postJson(route('staff.reports.overdue.reminder', $loan), [
                'email' => $forgedEmail,
            ])
            ->assertAccepted();

        Mail::assertQueued(OverdueLoanReminder::class, function (OverdueLoanReminder $mail) use ($loan, $forgedEmail): bool {
            return $mail->loan->is($loan)
                && $mail->hasTo($loan->member->user->email)
                && ! $mail->hasTo($forgedEmail);
        });
        Mail::assertQueuedCount(1);
    });

    it('allows an explicit manual resend without changing the first queue time', function (): void {
        $this->actingAs(overdueReportUser());
        $url = route('staff.reports.overdue.reminder', $this->reminderLoan);

        $this->postJson($url)->assertAccepted();
        $firstQueuedAt = $this->reminderLoan->fresh()->overdue_reminder_queued_at;

        $this->travel(1)->minutes();

        $this->postJson($url)->assertAccepted();

        expect($this->reminderLoan->fresh()->overdue_reminder_queued_at?->equalTo($firstQueuedAt))
            ->toBeTrue();

        Mail::assertQueued(OverdueLoanReminder::class, 2);
    });

    it('blocks another staff member from immediately reminding the same loan', function (): void {
        $url = route('staff.reports.overdue.reminder', $this->reminderLoan);
        $this->actingAs(overdueReportUser())->postJson($url)->assertAccepted();

        $this->actingAs(overdueReportUser('admin'))->postJson($url)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reminder')
            ->assertJsonPath('message', 'Please wait 60 seconds before sending another reminder for this loan.');

        Mail::assertQueuedCount(1);
    });

    it('shares the reminder permission with authorized staff pages', function (string $role): void {
        $this->actingAs(overdueReportUser($role))
            ->get(route('staff.reports.overdue'))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page): Assert => $page
                    ->component('Staff/Reports/Overdue')
                    ->where('auth.can.sendOverdueReminders', true),
            );
    })->with(['librarian', 'admin']);

    it('shares a false reminder permission with report viewers who cannot send', function (): void {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(['workspace.access', 'reports.view']);

        $this->actingAs($viewer)
            ->get(route('staff.reports.overdue'))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page): Assert => $page
                    ->component('Staff/Reports/Overdue')
                    ->where('auth.can.sendOverdueReminders', false),
            );
    });
});

describe('overdue report reminder data', function (): void {
    it('includes the nullable first reminder time in the initial page without exposing the borrower email', function (bool $hasReminder): void {
        $queuedAt = $hasReminder ? now()->subHour() : null;
        $loan = Loan::factory()->create([
            'issued_at' => now()->subWeeks(3),
            'due_at' => now()->subDays(2),
            'return_requested_at' => null,
            'returned_at' => null,
            'overdue_reminder_queued_at' => $queuedAt,
        ]);

        $this->actingAs(overdueReportUser())
            ->get(route('staff.reports.overdue'))
            ->assertSuccessful()
            ->assertInertia(
                fn (Assert $page): Assert => $page
                    ->component('Staff/Reports/Overdue')
                    ->where('loans.data.0.id', $loan->id)
                    ->where('loans.data.0.overdue_reminder_queued_at', $queuedAt?->toIso8601String())
                    ->missing('loans.data.0.email')
                    ->missing('loans.data.0.member.email')
                    ->missing('loans.data.0.member.user'),
            );
    })->with([
        'no reminder queued' => [false],
        'reminder already queued' => [true],
    ]);

    it('includes the nullable first reminder time in refreshed rows without exposing the borrower email', function (bool $hasReminder): void {
        $queuedAt = $hasReminder ? now()->subHour() : null;
        $loan = Loan::factory()->create([
            'issued_at' => now()->subWeeks(3),
            'due_at' => now()->subDays(2),
            'return_requested_at' => null,
            'returned_at' => null,
            'overdue_reminder_queued_at' => $queuedAt,
        ]);

        $this->actingAs(overdueReportUser())
            ->postJson(route('staff.reports.overdue.query'))
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['overdue_reminder_queued_at']]])
            ->assertJsonPath('data.0.id', $loan->id)
            ->assertJsonPath('data.0.overdue_reminder_queued_at', $queuedAt?->toIso8601String())
            ->assertJsonMissingPath('data.0.email')
            ->assertJsonMissingPath('data.0.member.email')
            ->assertJsonMissingPath('data.0.member.user');
    })->with([
        'no reminder queued' => [false],
        'reminder already queued' => [true],
    ]);

    it('shows the new reminder time when the report is refreshed after a successful send', function (): void {
        Mail::fake();

        $loan = Loan::factory()->create([
            'issued_at' => now()->subWeeks(3),
            'due_at' => now()->subDays(2),
            'return_requested_at' => null,
            'returned_at' => null,
        ]);

        $this->actingAs(overdueReportUser())
            ->postJson(route('staff.reports.overdue.reminder', $loan))
            ->assertAccepted();

        $this->postJson(route('staff.reports.overdue.query'))
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', $loan->id)
            ->assertJsonPath('data.0.overdue_reminder_queued_at', now()->toIso8601String());

        Mail::assertQueued(OverdueLoanReminder::class, 1);
    });
});
