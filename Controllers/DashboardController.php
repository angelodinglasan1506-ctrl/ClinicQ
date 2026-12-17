<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\LoginHistory;
use App\Models\QueueRecord;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $role = $user->role;

        if ($role === UserRole::Patient) {
            $patientProfile = $user->patientProfile()->firstOrFail();

            $upcomingAppointments = $patientProfile->appointments()
                ->with(['appointmentSlot', 'queueRecord'])
                ->whereHas('appointmentSlot', fn ($query) => $query->where('starts_at', '>=', now()))
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->orderBy('created_at')
                ->limit(5)
                ->get();

            $recentVisits = $patientProfile->patientRecord?->consultations()
                ->select(['id', 'patient_record_id', 'encountered_at', 'chief_complaint'])
                ->latest('encountered_at')
                ->limit(5)
                ->get() ?? collect();

            return view('dashboard.patient', [
                'patientProfile' => $patientProfile,
                'upcomingAppointments' => $upcomingAppointments,
                'recentVisits' => $recentVisits,
                'notifications' => $user->notifications()->latest()->limit(5)->get(),
            ]);
        }

        if ($role === UserRole::SuperAdministrator) {
            return view('dashboard.super-admin', [
                'totalUsers' => User::query()->count(),
                'roleCounts' => User::query()
                    ->selectRaw('role, COUNT(*) as aggregate')
                    ->groupBy('role')
                    ->pluck('aggregate', 'role'),
                'successfulLoginsToday' => LoginHistory::query()
                    ->where('event', 'login')
                    ->whereDate('created_at', today())
                    ->count(),
                'failedLoginsToday' => LoginHistory::query()
                    ->where('event', 'failed_login')
                    ->whereDate('created_at', today())
                    ->count(),
                'recentAuditLogs' => AuditLog::query()
                    ->with('user')
                    ->latest('created_at')
                    ->latest('id')
                    ->limit(8)
                    ->get(),
                'recentLoginHistory' => LoginHistory::query()
                    ->with('user')
                    ->latest('created_at')
                    ->latest('id')
                    ->limit(8)
                    ->get(),
            ]);
        }

        $queueQuery = QueueRecord::query()
            ->with('patientProfile.user');

        if ($role === UserRole::Nurse || $role === UserRole::Doctor) {
            $queueQuery->with('appointment.appointmentSlot');
        } else {
            $queueQuery->with([
                'appointment' => fn ($query) => $query
                    ->select(['id', 'patient_profile_id', 'appointment_slot_id', 'reference', 'reason', 'status'])
                    ->with('appointmentSlot'),
            ]);
        }

        $todayQueue = $queueQuery
            ->whereDate('queue_date', today())
            ->orderBy('queue_number')
            ->get();

        $appointmentsQuery = Appointment::query()
            ->with(['patientProfile.user', 'appointmentSlot', 'queueRecord']);

        $todayAppointments = $appointmentsQuery
            ->whereHas('appointmentSlot', fn ($query) => $query->whereDate('starts_at', today()))
            ->orderBy('created_at')
            ->get();

        $staffDashboardData = [
            'todayQueue' => $todayQueue,
            'todayAppointments' => $todayAppointments,
            'lowStockItems' => InventoryItem::query()
                ->whereColumn('quantity', '<=', 'minimum_stock')
                ->orderBy('quantity')
                ->limit(5)
                ->get(),
        ];

        if ($role === UserRole::Doctor) {
            $staffDashboardData['stats'] = [
                'patients' => User::query()->where('role', UserRole::Patient->value)->count(),
                'appointments' => $todayAppointments->count(),
                'waiting' => $todayQueue->whereIn('status', ['waiting', 'called'])->count(),
                'completed' => $todayQueue->where('status', 'completed')->count(),
                'lowStock' => InventoryItem::query()->whereColumn('quantity', '<=', 'minimum_stock')->count(),
            ];

            return view('dashboard.doctor', $staffDashboardData);
        }

        return view('dashboard.nurse', $staffDashboardData);
    }
}
