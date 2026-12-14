<?php

/*
 * DealReportMail (level 76) - a Mailable: one class = one kind of email.
 * Flow: POST /api/mail/demo -> Mail::to($email)->queue(new DealReportMail(...))
 *       -> because this class implements ShouldQueue, sending becomes a queued
 *          job (level 74!) and the request answers immediately.
 * Locally MAIL_MAILER=log, so the "sent" mail is written to storage/logs/laravel.log
 * instead of leaving your PC. No real SMTP is ever needed for this lab.
 */

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DealReportMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // Public properties are automatically available in the Blade view below.
    public function __construct(
        public string $dealTitle,
        public int $dealPrice,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your deal report: '.$this->dealTitle);
    }

    public function content(): Content
    {
        // Markdown mail: resources/views/emails/deal-report.blade.php, styled by
        // Laravel's built-in mail theme. ->view() with plain Blade works too.
        return new Content(markdown: 'emails.deal-report');
    }
}
