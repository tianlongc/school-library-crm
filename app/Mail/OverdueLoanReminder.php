<?php

namespace App\Mail;

use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Queries\LoanQuery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Tries(3)]
#[Backoff([60, 300])]
#[Timeout(60)]
class OverdueLoanReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public Loan $loan)
    {
        $this->afterCommit();
    }

    public function send(mixed $mailer): ?SentMessage
    {
        $loan = app(LoanQuery::class)->overdue()
            ->with(['member.user', 'book'])
            ->find($this->loan->id);

        if ($loan === null || blank($loan->member?->user?->email)) {
            return null;
        }

        $this->loan = $loan;
        $this->to = [];
        $this->to($loan->member->user);

        return parent::send($mailer);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Overdue reminder delivery failed; retry the failed queue job.', [
            'loan_id' => $this->loan->id,
            'exception' => $exception,
        ]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Overdue Loan Reminder',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.loans.overdue-reminder',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
