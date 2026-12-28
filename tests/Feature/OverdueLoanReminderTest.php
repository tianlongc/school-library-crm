<?php

use App\Domain\Book\Models\Book;
use App\Domain\Loan\Actions\QueueOverdueLoanReminderAction;
use App\Domain\Loan\Models\Loan;
use App\Domain\Member\Models\Member;
use App\Domain\User\Models\User;
use App\Mail\OverdueLoanReminder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Mail\PendingMail;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\RawMessage;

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

        expect($action->execute($this->loan->id, automatic: true))->toBeTrue();

        $this->travel(1)->minutes();

        expect($action->execute($this->loan->id))->toBeTrue();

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

describe('reminder delivery refinements', function (): void {
    beforeEach(function (): void {
        $this->travelTo(now()->startOfSecond());
        $this->loan = Loan::factory()->create([
            'due_at' => now()->subDays(2),
        ]);
    });

    afterEach(function (): void {
        $this->travelBack();
    });

    it('does not deliver a queued reminder after the loan becomes ineligible', function (string $state): void {
        $mail = (new OverdueLoanReminder($this->loan))->to($this->loan->member->user);
        $job = serialize(new SendQueuedMailable($mail));

        $this->loan->forceFill(match ($state) {
            'returned' => ['returned_at' => now()],
            'return requested' => ['return_requested_at' => now()],
            'future due' => ['due_at' => now()->addDay()],
            'due now' => ['due_at' => now()],
        })->save();

        $manager = app('mail.manager');
        unserialize($job)->handle($manager);

        expect($manager->mailer('array')->getSymfonyTransport()->messages())->toHaveCount(0);
    })->with(['returned', 'return requested', 'future due', 'due now']);

    it('delivers to the current registered email instead of a stale queued address', function (): void {
        $mail = (new OverdueLoanReminder($this->loan))->to($this->loan->member->user);
        $job = serialize(new SendQueuedMailable($mail));
        $this->loan->member->user->update(['email' => 'new-address@example.test']);

        $manager = app('mail.manager');
        unserialize($job)->handle($manager);

        $messages = $manager->mailer('array')->getSymfonyTransport()->messages();
        expect($messages)->toHaveCount(1)
            ->and($messages->first()->getOriginalMessage()->getTo()[0]->getAddress())
            ->toBe('new-address@example.test');
    });

    it('blocks repeated manual requests until the per-loan cooldown expires', function (): void {
        Mail::fake();
        $action = app(QueueOverdueLoanReminderAction::class);
        expect($action->execute($this->loan->id))->toBeTrue();

        expect(fn () => $action->execute($this->loan->id))->toThrow(ValidationException::class);
        Mail::assertQueuedCount(1);

        $this->travel(60)->seconds();
        expect($action->execute($this->loan->id))->toBeTrue();
        expect(fn () => $action->execute($this->loan->id))->toThrow(ValidationException::class);
        Mail::assertQueuedCount(2);
    });

    it('applies the cooldown to a manual request immediately after an automatic reminder', function (): void {
        Mail::fake();
        $action = app(QueueOverdueLoanReminderAction::class);
        expect($action->execute($this->loan->id, automatic: true))->toBeTrue();

        expect(fn () => $action->execute($this->loan->id))->toThrow(ValidationException::class);
        Mail::assertQueuedCount(1);
    });

    it('allows only one claim when another request queues between the eligibility read and update', function (): void {
        Mail::fake();
        $action = app(QueueOverdueLoanReminderAction::class);
        $interleaved = false;

        DB::listen(function (QueryExecuted $query) use ($action, &$interleaved): void {
            $sql = str_replace(['"', '`'], '', $query->sql);

            if (! $interleaved && str_starts_with($sql, 'select * from loans ')) {
                $interleaved = true;
                $action->execute($this->loan->id);
            }
        });

        expect(fn () => $action->execute($this->loan->id))->toThrow(ValidationException::class);
        expect($interleaved)->toBeTrue();
        Mail::assertQueuedCount(1);
    });

    it('releases the cooldown when queue dispatch fails so staff can retry immediately', function (): void {
        $manager = app('mail.manager');
        $pending = Mockery::mock(PendingMail::class);
        $pending->shouldReceive('queue')->once()->andThrow(new RuntimeException('Queue unavailable.'));
        Mail::shouldReceive('to')->once()->andReturn($pending);

        $action = app(QueueOverdueLoanReminderAction::class);
        expect(fn () => $action->execute($this->loan->id))->toThrow(RuntimeException::class);
        expect($this->loan->fresh()->overdue_reminder_queued_at)->toBeNull()
            ->and($this->loan->fresh()->overdue_reminder_last_queued_at)->toBeNull();

        Mail::swap($manager);
        Mail::fake();
        expect($action->execute($this->loan->id))->toBeTrue();
        Mail::assertQueuedCount(1);
    });

    it('retries the serialized message after a transport failure without queueing another reminder', function (): void {
        $manager = app('mail.manager');
        $transport = new class extends ArrayTransport
        {
            public int $attempts = 0;

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                if (++$this->attempts === 1) {
                    throw new RuntimeException('Temporary mail failure.');
                }

                return parent::send($message, $envelope);
            }
        };
        $manager->mailer('array')->setSymfonyTransport($transport);
        Mail::fake();
        $action = app(QueueOverdueLoanReminderAction::class);
        $action->execute($this->loan->id, automatic: true);
        $payload = serialize(new SendQueuedMailable(Mail::queued(OverdueLoanReminder::class)->first()));

        expect(fn () => unserialize($payload)->handle($manager))->toThrow(RuntimeException::class);
        expect($action->execute($this->loan->id, automatic: true))->toBeFalse();
        unserialize($payload)->handle($manager);

        expect($transport->messages())->toHaveCount(1)
            ->and($transport->attempts)->toBe(2);
        Mail::assertQueuedCount(1);
    });

    it('keeps a failed queued message recoverable without scheduling another automatic copy', function (): void {
        $manager = app('mail.manager');
        Mail::fake();
        $action = app(QueueOverdueLoanReminderAction::class);
        $action->execute($this->loan->id, automatic: true);
        $mail = Mail::queued(OverdueLoanReminder::class)->first();
        $job = unserialize(serialize(new SendQueuedMailable($mail)));

        expect($job->tries)->toBe(3)
            ->and($job->backoff())->toBe([60, 300]);

        $job->failed(new RuntimeException('Mail transport unavailable.'));
        expect($this->loan->fresh()->overdue_reminder_queued_at)->not->toBeNull()
            ->and($action->execute($this->loan->id, automatic: true))->toBeFalse();

        $job->handle($manager);
        expect($manager->mailer('array')->getSymfonyTransport()->messages())->toHaveCount(1);
    });

    it('recovers a terminal worker failure through the standard failed-job retry command', function (): void {
        config([
            'queue.default' => 'database',
            'queue.failed.database' => 'sqlite',
        ]);
        $manager = app('mail.manager');
        $transport = new class extends ArrayTransport
        {
            public bool $unavailable = true;

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                if ($this->unavailable) {
                    throw new RuntimeException('Mail unavailable on final attempt.');
                }

                return parent::send($message, $envelope);
            }
        };
        $manager->mailer('array')->setSymfonyTransport($transport);
        Mail::fake();
        $action = app(QueueOverdueLoanReminderAction::class);
        $action->execute($this->loan->id, automatic: true);
        $mail = Mail::queued(OverdueLoanReminder::class)->first();
        Mail::swap($manager);

        // The test transaction never commits, so enqueue its captured message immediately.
        $manager->mailer('array')->queue($mail->beforeCommit());
        DB::table('jobs')->update(['attempts' => 2]);

        $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        expect($action->execute($this->loan->id, automatic: true))->toBeFalse();

        $transport->unavailable = false;
        $id = DB::table('failed_jobs')->value('uuid');
        $this->artisan('queue:retry', ['id' => [$id]])->assertSuccessful();
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0])->assertSuccessful();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        expect($transport->messages())->toHaveCount(1);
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
