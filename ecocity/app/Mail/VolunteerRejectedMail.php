<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Письмо об отклонении заявки волонтёра с указанием причины.
 */
class VolunteerRejectedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly int $applicationId,
        public readonly string $reason,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: результат рассмотрения заявки №'.$this->applicationId);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.volunteer-rejected');
    }
}
