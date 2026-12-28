<?php

use App\Domain\Loan\Actions\QueueOverdueLoanReminderAction;
use App\Domain\Loan\Models\Loan;
use App\Mail\OverdueLoanReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    config([
        'app.timezone' => 'UTC',
        'loans.automatic_overdue_reminders_start_at' => '2026-10-18T12:00:00+00:00',
    ]);

    $this->travelTo(CarbonImmutable::parse('2026-10-20 12:00:00', 'UTC'));

    Mail::fake();
});

afterEach(function (): void {
    $this->travelBack();
});

/** @param array<string, mixed> $attributes */
function automaticReminderLoan(array $attributes = []): Loan
{
    return Loan::factory()->create([
        'issued_at' => '2026-10-01 12:00:00',
        'due_at' => '2026-10-19 12:00:00',
        'return_requested_at' => null,
        'returned_at' => null,
        ...$attributes,
    ]);
}

it('does not send automatic reminders without a configured cutover', function (?string $cutover): void {
    config(['loans.automatic_overdue_reminders_start_at' => $cutover]);
    $loan = automaticReminderLoan();

    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();

    expect($loan->fresh()->overdue_reminder_queued_at)->toBeNull();

    Mail::assertNothingOutgoing();
})->with([
    'unset cutover' => [null],
    'empty cutover' => [''],
    'whitespace cutover' => ['   '],
]);

it('fails without queueing mail when the configured cutover is invalid', function (): void {
    config(['loans.automatic_overdue_reminders_start_at' => 'not-a-valid-date']);
    $loan = automaticReminderLoan();

    $this->artisan('loans:queue-overdue-reminders')->assertFailed();

    expect($loan->fresh()->overdue_reminder_queued_at)->toBeNull();

    Mail::assertNothingOutgoing();
});

it('queues only unclaimed eligible loans due on or after the cutover', function (): void {
    $atCutover = automaticReminderLoan(['due_at' => '2026-10-18 12:00:00']);
    $afterCutover = automaticReminderLoan();
    $beforeCutover = automaticReminderLoan(['due_at' => '2026-10-18 11:59:59']);
    $returned = automaticReminderLoan(['returned_at' => '2026-10-20 10:00:00']);
    $returnRequested = automaticReminderLoan(['return_requested_at' => '2026-10-20 10:00:00']);
    $futureDue = automaticReminderLoan(['due_at' => '2026-10-21 12:00:00']);
    $dueNow = automaticReminderLoan(['due_at' => '2026-10-20 12:00:00']);
    $alreadyQueued = automaticReminderLoan([
        'overdue_reminder_queued_at' => '2026-10-20 10:00:00',
    ]);

    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();

    Mail::assertQueued(OverdueLoanReminder::class, fn (OverdueLoanReminder $mail): bool => $mail->loan->is($atCutover));
    Mail::assertQueued(OverdueLoanReminder::class, fn (OverdueLoanReminder $mail): bool => $mail->loan->is($afterCutover));
    Mail::assertQueuedCount(2);

    foreach ([$beforeCutover, $returned, $returnRequested, $futureDue, $dueNow] as $loan) {
        expect($loan->fresh()->overdue_reminder_queued_at)->toBeNull();
    }

    expect($alreadyQueued->fresh()->overdue_reminder_queued_at?->format('Y-m-d H:i:s'))
        ->toBe('2026-10-20 10:00:00');
});

it('does not queue a second reminder when the command runs again', function (): void {
    $loan = automaticReminderLoan();

    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();
    $firstQueuedAt = $loan->fresh()->overdue_reminder_queued_at;

    $this->travel(1)->hours();
    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();

    expect($loan->fresh()->overdue_reminder_queued_at?->equalTo($firstQueuedAt))->toBeTrue();

    Mail::assertQueued(OverdueLoanReminder::class, 1);
});

it('skips a loan already reminded manually', function (): void {
    $loan = automaticReminderLoan();

    expect(app(QueueOverdueLoanReminderAction::class)->execute($loan->id))->toBeTrue();

    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();

    Mail::assertQueued(OverdueLoanReminder::class, 1);
});

it('keeps old overdue loans available for manual reminders', function (): void {
    $loan = automaticReminderLoan(['due_at' => '2026-10-17 12:00:00']);

    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();

    Mail::assertNothingOutgoing();

    expect(app(QueueOverdueLoanReminderAction::class)->execute($loan->id))->toBeTrue();

    Mail::assertQueued(OverdueLoanReminder::class, 1);
});

it('normalizes a cutover with a timezone offset to the application timezone', function (): void {
    config(['loans.automatic_overdue_reminders_start_at' => '2026-10-19T20:00:00+08:00']);

    $beforeCutover = automaticReminderLoan(['due_at' => '2026-10-19 11:00:00']);
    $afterCutover = automaticReminderLoan(['due_at' => '2026-10-19 13:00:00']);

    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();

    Mail::assertQueued(OverdueLoanReminder::class, fn (OverdueLoanReminder $mail): bool => $mail->loan->is($afterCutover));
    Mail::assertQueuedCount(1);

    expect($beforeCutover->fresh()->overdue_reminder_queued_at)->toBeNull();
});

it('processes later batches while earlier loans are being marked as queued', function (): void {
    Loan::factory()->count(101)->create([
        'issued_at' => '2026-10-01 12:00:00',
        'due_at' => '2026-10-19 12:00:00',
        'return_requested_at' => null,
        'returned_at' => null,
    ]);

    $this->artisan('loans:queue-overdue-reminders')->assertSuccessful();

    Mail::assertQueued(OverdueLoanReminder::class, 101);

    expect(Loan::query()->whereNotNull('overdue_reminder_queued_at')->count())->toBe(101);
});

it('schedules the automatic command once at nine in Kuala Lumpur without overlapping', function (): void {
    $this->artisan('schedule:list')->assertSuccessful();

    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains($event->command ?? '', 'loans:queue-overdue-reminders'))
        ->values();

    expect($events)->toHaveCount(1);

    $event = $events->first();

    $this->travelTo(CarbonImmutable::parse('2026-10-20 01:00:00', 'UTC'));

    expect($event->isDue(app()))->toBeTrue()
        ->and($event->withoutOverlapping)->toBeTrue();

    $this->travel(1)->minutes();

    expect($event->isDue(app()))->toBeFalse();
});
