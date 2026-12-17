<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\Auth\UpdatePatientProfileRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PatientProfileController extends Controller
{
    public function edit(Request $request): View
    {
        Gate::authorize(Permission::ManageOwnProfile->value);

        return view('profile.edit', [
            'patientProfile' => $request->user()->patientProfile()->firstOrFail(),
        ]);
    }

    public function update(UpdatePatientProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $patientProfile = $user->patientProfile()->firstOrFail();

        DB::transaction(function () use ($validated, $user, $patientProfile): void {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);
            $patientProfile->update([
                'student_employee_id' => $validated['student_employee_id'],
                'contact_number' => $validated['contact_number'],
                'department' => $validated['department'] ?? null,
                'year_level' => $validated['year_level'] ?? null,
            ]);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'patient.profile_updated',
                'subject_type' => $user::class,
                'subject_id' => $user->id,
                'metadata' => [],
            ]);
        }, 3);

        return redirect()->route('profile.edit')->with('status', 'Your profile was updated.');
    }
}
