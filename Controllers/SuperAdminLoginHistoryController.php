<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\LoginHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SuperAdminLoginHistoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(Permission::ViewLoginHistory->value);

        $filters = $request->validate([
            'event' => ['nullable', Rule::in(['login', 'failed_login', 'logout'])],
            'email' => ['nullable', 'email', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $loginHistory = LoginHistory::query()
            ->with('user')
            ->when(
                $filters['event'] ?? null,
                fn ($query, string $event) => $query->where('event', $event),
            )
            ->when(
                $filters['email'] ?? null,
                fn ($query, string $email) => $query->where('email', mb_strtolower($email)),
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

        return view('superadmin.login-history.index', [
            'loginHistory' => $loginHistory,
            'filters' => $filters,
        ]);
    }
}
