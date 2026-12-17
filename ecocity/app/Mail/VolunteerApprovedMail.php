<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Письмо об одобрении заявки с временным паролем.
 * Отправляется через очередь; полезная нагрузка задания шифруется (ShouldBeEncrypted),
 * поэтому пароль не хранится в открытом виде даже в таблице jobs.
 */
class VolunteerApprovedMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $temporaryPassword,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: ваша заявка волонтёра одобрена');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.volunteer-approved');
    }
}
