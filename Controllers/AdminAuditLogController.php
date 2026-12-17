<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdminAuditLogController extends Controller
{
    private const ACTIONS = [
        'appointment.booked',
        'appointment.cancelled',
        'appointment.checked_in',
        'appointment.confirmed',
        'appointment.rejected',
        'appointment.rejection_requested',
        'appointment.rescheduled',
        'clinic.operational_report_exported',
        'clinic.operational_report_viewed',
        'clinic.schedule_created',
        'clinic.slot_created',
        'clinic.slot_disabled',
        'clinic.closed_date_added',
        'clinic.closed_date_removed',
        'clinic.user_activated',
        'clinic.user_created',
        'clinic.user_deactivated',
        'clinic.user_updated',
        'inventory.item_archived',
        'inventory.item_created',
        'inventory.item_updated',
        'inventory.stock_moved',
        'queue.called',
        'queue.no_show',
        'queue.recalled',
        'queue.skipped',
        'queue.started',
        'queue.walk_in_registered',
    ];

    public function index(Request $request): View
    {
        Gate::authorize(Permission::ViewClinicAuditLogs->value);

        $filters = $request->validate([
            'action' => ['nullable', 'string', Rule::in(self::ACTIONS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $auditLogs = AuditLog::query()
            ->whereIn('action', self::ACTIONS)
            ->with('user')
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('clinic.audit.index', [
            'auditLogs' => $auditLogs,
            'filters' => $filters,
            'actions' => self::ACTIONS,
        ]);
    }
}
