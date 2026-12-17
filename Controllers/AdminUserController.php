<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\SetAccountActivationRequest;
use App\Http\Requests\Admin\StoreClinicUserRequest;
use App\Http\Requests\Admin\UpdateClinicAccountRequest;
use App\Enums\UserRole;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\PatientProfile;
use App\Models\PatientRecord;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $canManageSystemAccounts = $request->user()->hasRole(UserRole::SuperAdministrator);
        $usersQuery = User::query();

        if (! $canManageSystemAccounts) {
            $usersQuery->whereIn('role', [
                UserRole::Patient->value,
                UserRole::Nurse->value,
                UserRole::Doctor->value,
            ]);
        }

        return view('clinic.users.index', [
            'users' => $usersQuery->orderBy('name')->orderBy('id')->paginate(25),
            'roles' => $canManageSystemAccounts
                ? UserRole::cases()
                : [UserRole::Patient, UserRole::Nurse, UserRole::Doctor],
            'canManageSystemAccounts' => $canManageSystemAccounts,
        ]);
    }

    public function store(StoreClinicUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);

        $user = DB::transaction(function () use ($request, $validated, $role): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->role = $role;
            $user->is_active = true;
            $user->save();

            if ($role === UserRole::Patient) {
                $patientProfile = PatientProfile::query()->create([
                    'user_id' => $user->id,
                    'student_employee_id' => $validated['student_employee_id'],
                    'contact_number' => $validated['contact_number'],
                    'department' => $validated['department'] ?? null,
                    'year_level' => $validated['year_level'] ?? null,
                ]);
                PatientRecord::query()->create([
                    'patient_profile_id' => $patientProfile->id,
                    'record_number' => 'DWCC-'.Str::upper(Str::random(12)),
                ]);
            } elseif ($role->isClinicStaff()) {
                $user->staffProfile()->create([
                    'employee_id' => $validated['employee_id'],
                    'position' => $validated['position'] ?? str($role->value)->headline(),
                    'department' => $validated['department'] ?? null,
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'clinic.user_created',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'metadata' => ['role' => $role->value],
            ]);

            return $user;
        });

        return $this->accountRedirect($request, "{$user->name}'s account was created.");
    }

    public function update(UpdateClinicAccountRequest $request, User $user): RedirectResponse
    {
        $user->update($request->validated());

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'clinic.user_updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => [],
        ]);

        return $this->accountRedirect($request, 'Account details updated.');
    }

    public function setActive(SetAccountActivationRequest $request, User $user): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($request, $user, $isActive): void {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $activeSuperAdministrators = User::query()
                ->where('role', UserRole::SuperAdministrator->value)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if (! $isActive
                && $user->is_active
                && $user->role === UserRole::SuperAdministrator
                && $activeSuperAdministrators->count() <= 1) {
                throw ValidationException::withMessages([
                    'is_active' => 'The last active super administrator cannot be deactivated.',
                ]);
            }

            $user->is_active = $isActive;
            $user->save();

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => $isActive ? 'clinic.user_activated' : 'clinic.user_deactivated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'metadata' => [],
            ]);
        }, 3);

        return $this->accountRedirect($request, $isActive ? 'Account activated.' : 'Account deactivated.');
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'role' => 'You cannot change your own role.',
            ]);
        }

        $newRole = UserRole::from($request->validated('role'));

        DB::transaction(function () use ($request, $user, $newRole): void {
            $activeSuperAdministrators = User::query()
                ->where('role', UserRole::SuperAdministrator->value)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($user->role === UserRole::SuperAdministrator
                && $user->is_active
                && $newRole !== UserRole::SuperAdministrator
                && $activeSuperAdministrators->count() <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'The last active super administrator account cannot be demoted.',
                ]);
            }

            if ($newRole === UserRole::Patient && $user->patientProfile()->doesntExist()) {
                throw ValidationException::withMessages([
                    'role' => 'Create a patient profile before assigning the patient role.',
                ]);
            }

            $previousRole = $user->role;
            $user->role = $newRole;
            $user->save();

            if ($newRole->isClinicStaff()) {
                $user->staffProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    ['position' => str($newRole->value)->headline()],
                );
            } else {
                $user->staffProfile()->delete();
            }

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'user.role_updated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'metadata' => [
                    'from' => $previousRole->value,
                    'to' => $newRole->value,
                ],
            ]);
        }, 3);

        return $this->accountRedirect($request, 'Account role updated.');
    }

    private function accountRedirect(Request $request, string $message): RedirectResponse
    {
        $route = $request->user()->hasRole(UserRole::SuperAdministrator)
            ? 'superadmin.users.index'
            : 'clinic.users.index';

        return redirect()->route($route)->with('status', $message);
    }
}
