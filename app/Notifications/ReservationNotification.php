<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Reservation $reservation,
        private readonly string $event,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        $mailer = config('mail.default');
        $mailerConfig = config("mail.mailers.{$mailer}", []);
        $transport = $mailerConfig['transport'] ?? $mailer;

        if (app()->environment('testing') || in_array($transport, ['log', 'array'], true)) {
            return $channels;
        }

        if ($transport === 'smtp' && ! filled($mailerConfig['host'] ?? null)) {
            return $channels;
        }

        if ($transport === 'ses' && ! filled(config('services.ses.key'))) {
            return $channels;
        }

        if ($transport === 'mailgun' && ! filled(config('services.mailgun.secret'))) {
            return $channels;
        }

        if ($transport === 'postmark' && ! filled(config('services.postmark.token'))) {
            return $channels;
        }

        return [...$channels, 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        $this->reservation->loadMissing(['book', 'member']);
        $forLibrarian = method_exists($notifiable, 'isLibrarian') && $notifiable->isLibrarian();
        $bookTitle = $this->reservation->book->title;
        $memberName = $this->reservation->member->name;
        $title = match ($this->event) {
            'created' => 'New reservation request',
            'ready' => 'Reservation can be approved',
            'approved' => 'Reservation approved',
            'rejected' => 'Reservation rejected',
            'expired' => 'Reservation expired',
            'queue-advanced' => 'A copy may be available',
            default => 'Reservation update',
        };
        $message = match ($this->event) {
            'created' => "{$memberName} requested {$bookTitle}.",
            'ready' => "A copy of {$bookTitle} is available for the next request.",
            'approved' => "Your request for {$bookTitle} was approved.",
            'rejected' => "Your request for {$bookTitle} was rejected.",
            'expired' => "Your pickup period for {$bookTitle} has expired.",
            'queue-advanced' => "You are next in line for {$bookTitle}; a librarian will review your request.",
            default => "There is an update for {$bookTitle}.",
        };

        return [
            'event' => $this->event,
            'title' => $title,
            'message' => $message,
            'book_title' => $bookTitle,
            'member_name' => $memberName,
            'status' => $this->reservation->status,
            'member_note' => $this->reservation->member_note,
            'librarian_note' => $this->reservation->librarian_note,
            'pickup_until' => $this->reservation->pickup_until?->toDateString(),
            'url' => $forLibrarian
                ? route('librarian.dashboard').'#reservation-'.$this->reservation->id
                : route('reservations.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->reservation->loadMissing(['book', 'member']);
        $forLibrarian = method_exists($notifiable, 'isLibrarian') && $notifiable->isLibrarian();
        $data = $this->toDatabase($notifiable);
        $mail = (new MailMessage)
            ->subject($data['title'])
            ->greeting("Hello {$notifiable->name},")
            ->line($data['message']);

        if ($forLibrarian) {
            $mail->line("Member: {$this->reservation->member->name}");
            if ($this->reservation->member_note) {
                $mail->line("Member note: {$this->reservation->member_note}");
            }
        } elseif ($this->reservation->librarian_note) {
            $mail->line("Librarian note: {$this->reservation->librarian_note}");
        }

        if ($this->reservation->pickup_until) {
            $mail->line('Pick up by '.$this->reservation->pickup_until->format('M j, Y').'.');
        }

        return $mail->action('View reservation', $data['url']);
    }
}
