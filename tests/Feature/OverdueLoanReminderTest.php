<?php

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Actions\QueueOverdueLoanReminderAction;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use App\Mail\OverdueLoanReminder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Mail;

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

describe('queue overdue loan reminder', function (): void {
    beforeEach(function (): void {
        $this->travelTo(now()->startOfSecond());

        $this->loan = Loan::factory()->create([
            'issued_at' => now()->subWeeks(3),
            'due_at' => now()->subDays(2),
            'return_requested_at' => null,
            'returned_at' => null,
        ]);

        Mail::fake();
    });

    afterEach(function (): void {
        $this->travelBack();
    });

    it('queues the correct loan to the registered account email and records the first queue time', function (): void {
        $queued = app(QueueOverdueLoanReminderAction::class)->execute($this->loan->id);
        $loan = $this->loan;

        expect($queued)->toBeTrue()
            ->and($loan->fresh()->overdue_reminder_queued_at?->equalTo(now()))
            ->toBeTrue();

        Mail::assertQueued(OverdueLoanReminder::class, function (OverdueLoanReminder $mail) use ($loan): bool {
            return $mail->loan->is($loan)
                && $mail->hasTo($loan->member->user->email);
        });
        Mail::assertQueuedCount(1);
        Mail::assertNothingSent();
    });

    it('rejects an ineligible loan without claiming a reminder', function (string $state): void {
        $attributes = match ($state) {
            'returned' => ['returned_at' => now()->subDay()],
            'return requested' => ['return_requested_at' => now()->subDay()],
            'future due' => ['due_at' => now()->addDay()],
            'due now' => ['due_at' => now()],
        };

        $this->loan->forceFill($attributes)->save();

        expect(app(QueueOverdueLoanReminderAction::class)->execute($this->loan->id))
            ->toBeFalse()
            ->and($this->loan->fresh()->overdue_reminder_queued_at)
            ->toBeNull();

        Mail::assertNothingOutgoing();
    })->with([
        'returned loan' => ['returned'],
        'pending return request' => ['return requested'],
        'future due date' => ['future due'],
        'due date equals now' => ['due now'],
    ]);

    it('returns false when the loan no longer exists', function (): void {
        $loanId = $this->loan->id;
        $this->loan->delete();

        expect(app(QueueOverdueLoanReminderAction::class)->execute($loanId))->toBeFalse();

        Mail::assertNothingOutgoing();
    });

    it('allows a later manual reminder without replacing the first queue time', function (): void {
        $action = app(QueueOverdueLoanReminderAction::class);
        $firstQueuedAt = now()->copy();

        expect($action->execute($this->loan->id))->toBeTrue();

        $this->travel(1)->minutes();

        expect($action->execute($this->loan->id))->toBeTrue()
            ->and($this->loan->fresh()->overdue_reminder_queued_at?->equalTo($firstQueuedAt))
            ->toBeTrue();

        Mail::assertQueued(OverdueLoanReminder::class, 2);
    });

    it('queues an automatic reminder only once', function (): void {
        $action = app(QueueOverdueLoanReminderAction::class);

        expect($action->execute($this->loan->id, automatic: true))->toBeTrue()
            ->and($action->execute($this->loan->id, automatic: true))->toBeFalse()
            ->and($this->loan->fresh()->overdue_reminder_queued_at)
            ->not->toBeNull();

        Mail::assertQueued(OverdueLoanReminder::class, 1);
    });

    it('suppresses an automatic reminder after a manual reminder', function (): void {
        $action = app(QueueOverdueLoanReminderAction::class);

        expect($action->execute($this->loan->id))->toBeTrue()
            ->and($action->execute($this->loan->id, automatic: true))->toBeFalse();

        Mail::assertQueued(OverdueLoanReminder::class, 1);
    });

    it('allows a manual reminder after an automatic reminder', function (): void {
        $action = app(QueueOverdueLoanReminderAction::class);

        expect($action->execute($this->loan->id, automatic: true))->toBeTrue()
            ->and($action->execute($this->loan->id))->toBeTrue();

        Mail::assertQueued(OverdueLoanReminder::class, 2);
    });

    it('rechecks the automatic cutover before claiming a reminder', function (): void {
        $queued = app(QueueOverdueLoanReminderAction::class)->execute(
            loanId: $this->loan->id,
            automatic: true,
            dueAtOrAfter: now()->subDay(),
        );

        expect($queued)->toBeFalse()
            ->and($this->loan->fresh()->overdue_reminder_queued_at)
            ->toBeNull();

        Mail::assertNothingOutgoing();
    });

    it('clears a new claim and rethrows when queue dispatch fails', function (): void {
        $pendingMail = Mockery::mock(PendingMail::class);
        $pendingMail->shouldReceive('queue')
            ->once()
            ->with(Mockery::type(OverdueLoanReminder::class))
            ->andThrow(new RuntimeException('Queue unavailable.'));

        Mail::shouldReceive('to')
            ->once()
            ->withArgs(fn (User $user): bool => $user->is($this->loan->member->user))
            ->andReturn($pendingMail);

        expect(fn () => app(QueueOverdueLoanReminderAction::class)->execute($this->loan->id))
            ->toThrow(RuntimeException::class, 'Queue unavailable.');

        expect($this->loan->fresh()->overdue_reminder_queued_at)->toBeNull();
    });

    it('preserves an existing claim when a later manual dispatch fails', function (): void {
        $firstQueuedAt = now()->subHour();
        $this->loan->forceFill(['overdue_reminder_queued_at' => $firstQueuedAt])->save();

        $pendingMail = Mockery::mock(PendingMail::class);
        $pendingMail->shouldReceive('queue')
            ->once()
            ->with(Mockery::type(OverdueLoanReminder::class))
            ->andThrow(new RuntimeException('Queue unavailable.'));

        Mail::shouldReceive('to')->once()->andReturn($pendingMail);

        expect(fn () => app(QueueOverdueLoanReminderAction::class)->execute($this->loan->id))
            ->toThrow(RuntimeException::class, 'Queue unavailable.');

        expect($this->loan->fresh()->overdue_reminder_queued_at?->equalTo($firstQueuedAt))
            ->toBeTrue();
    });
});

describe('overdue loan reminder content', function (): void {
    it('supports queued delivery after commit and carries the loan payload', function (): void {
        $loan = Loan::factory()->create();
        $mail = new OverdueLoanReminder($loan);

        expect($mail)->toBeInstanceOf(ShouldQueue::class)
            ->and($mail->afterCommit)->toBeTrue()
            ->and($mail->loan->is($loan))->toBeTrue();
    });

    it('renders the member book due date and dashboard link without claiming fines', function (): void {
        $user = User::factory()->create(['name' => 'Aisha Rahman']);
        $member = Member::factory()->for($user)->create();
        $book = Book::factory()->create(['title' => 'The Borrowed Atlas']);
        $loan = Loan::factory()->for($member)->for($book)->create([
            'issued_at' => '2026-10-01 12:00:00',
            'due_at' => '2026-10-18 12:00:00',
        ]);

        $mail = new OverdueLoanReminder($loan);

        $mail->assertSeeInHtml('Aisha Rahman');
        $mail->assertSeeInHtml('The Borrowed Atlas');
        $mail->assertSeeInHtml('18 Oct 2026');
        $mail->assertSeeInHtml(route('member.dashboard'));
        $mail->assertSeeInText('Aisha Rahman');
        $mail->assertSeeInText('The Borrowed Atlas');
        $mail->assertSeeInText('18 Oct 2026');
        $mail->assertDontSeeInText('fine');
        $mail->assertDontSeeInText('penalty');
    });
});
