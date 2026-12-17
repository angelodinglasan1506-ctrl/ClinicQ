<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentReminderNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('clinicq:send-appointment-reminders')]
#[Description('Notify patients of confirmed appointments scheduled for tomorrow.')]
class SendAppointmentReminders extends Command
{
    public function handle(): int
    {
        $appointments = Appointment::query()
            ->with(['patientProfile.user', 'appointmentSlot'])
            ->where('status', 'confirmed')
            ->whereHas('appointmentSlot', fn ($query) => $query->whereDate('starts_at', today()->addDay()))
            ->get();
        $remindersSent = 0;

        foreach ($appointments as $appointment) {
            $user = $appointment->patientProfile->user;
            $alreadyReminded = $user->notifications()
                ->where('type', AppointmentReminderNotification::class)
                ->where('data->appointment_id', $appointment->id)
                ->where('data->appointment_slot_id', $appointment->appointment_slot_id)
                ->exists();

            if ($alreadyReminded) {
                continue;
            }

            $user->notify(new AppointmentReminderNotification($appointment));
            $remindersSent++;
        }

        $this->info("Sent {$remindersSent} appointment reminder(s).");

        return self::SUCCESS;
    }
}
