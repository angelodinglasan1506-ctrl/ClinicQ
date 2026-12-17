<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterPatientRequest;
use App\Models\PatientProfile;
use App\Models\PatientRecord;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\LoginHistoryRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        abort_unless(SystemSetting::isEnabled('registration_enabled'), 403, 'Public registration is currently disabled.');

        return view('auth.register');
    }

    public function store(RegisterPatientRequest $request, LoginHistoryRecorder $loginHistoryRecorder): RedirectResponse
    {
        abort_unless(SystemSetting::isEnabled('registration_enabled'), 403, 'Public registration is currently disabled.');

        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->role = UserRole::Patient;
            $user->save();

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

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $loginHistoryRecorder->record($request, 'login', $user->email, $user);

        return redirect()->intended(route('dashboard'));
    }
}
