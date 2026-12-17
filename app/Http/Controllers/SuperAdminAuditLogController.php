<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SuperAdminAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(Permission::ViewSystemAuditLogs->value);

        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $auditLogs = AuditLog::query()
            ->with('user')
            ->when(
                $filters['action'] ?? null,
                fn ($query, string $action) => $query->where('action', $action),
            )
            ->when(
                $filters['from'] ?? null,
                fn ($query, string $from) => $query->whereDate('created_at', '>=', $from),
            )
            ->when(
                $filters['to'] ?? null,
                fn ($query, string $to) => $query->whereDate('created_at', '<=', $to),
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('superadmin.audit.index', [
            'auditLogs' => $auditLogs,
            'filters' => $filters,
        ]);
    }
}
