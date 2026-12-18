<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExpenseSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<array{name: string, total: string, count: int}>  $categories
     * @param  list<array{date: string, title: string, category: string, amount: string}>  $lines
     */
    public function __construct(
        public string $heading,
        public string $rangeLabel,
        public string $total,
        public int $count,
        public array $categories,
        public array $lines,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->heading,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.expense-summary',
        );
    }
}
