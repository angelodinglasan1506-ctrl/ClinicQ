<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ViewClinicAppointments)
            || $user->hasPermission(Permission::ViewOwnAppointments);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return ($user->hasPermission(Permission::ViewOwnAppointments)
                && ($user->patientProfile?->is($appointment->patientProfile) ?? false))
            || $user->hasPermission(Permission::ViewClinicAppointments);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::BookAppointments);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->cancel($user, $appointment);
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $this->cancel($user, $appointment);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->hasPermission(Permission::CancelOwnAppointments)
            && ($user->patientProfile?->is($appointment->patientProfile) ?? false)
            && in_array($appointment->status, ['pending', 'confirmed'], true)
            && $appointment->appointmentSlot->starts_at->isFuture();
    }

    public function review(User $user, Appointment $appointment): bool
    {
        return $user->hasPermission(Permission::ReviewAppointments)
            && $appointment->status === 'pending';
    }

    public function reject(User $user, Appointment $appointment): bool
    {
        return $user->hasPermission(Permission::RejectAppointments)
            && $appointment->status === 'pending';
    }

    public function requestRejection(User $user, Appointment $appointment): bool
    {
        return $user->hasPermission(Permission::RequestAppointmentRejection)
            && $appointment->status === 'pending'
            && $appointment->rejection_request_status !== 'pending';
    }

    public function checkIn(User $user, Appointment $appointment): bool
    {
        return $user->hasPermission(Permission::CheckInPatients)
            && $appointment->status === 'confirmed'
            && $appointment->appointmentSlot->starts_at->isToday();
    }
}
