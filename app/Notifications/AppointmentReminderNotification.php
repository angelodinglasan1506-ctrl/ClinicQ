<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentReminderNotification extends Notification
{
    use Queueable;

    public function __construct(public Appointment $appointment) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('ClinicQ appointment reminder')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('This is a reminder of your confirmed appointment at the DWCC clinic.')
            ->line($this->appointment->appointmentSlot->starts_at->format('l, F j, Y \a\t g:i A'))
            ->action('View your appointments', route('appointments.index'))
            ->line('Please contact the clinic if you can no longer attend.');
    }

    /**
     * @return array{appointment_id: int, appointment_slot_id: int, message: string, url: string}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'appointment_slot_id' => $this->appointment->appointment_slot_id,
            'message' => 'Reminder: you have a confirmed clinic appointment tomorrow.',
            'url' => route('appointments.index'),
        ];
    }
}
