<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Письмо участникам команд с действующей регистрацией об отмене мероприятия (через очередь).
 */
class EventCancelledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $eventTitle,
        public readonly string $eventDate,
        public readonly string $reason,
        public readonly string $eventUrl,
    ) {
        // Письмо уходит только после фиксации транзакции отмены
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: мероприятие «'.$this->eventTitle.'» отменено');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.event-cancelled');
    }
}
