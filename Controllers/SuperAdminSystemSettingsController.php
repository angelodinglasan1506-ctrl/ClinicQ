<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\SuperAdmin\UpdateSystemSettingsRequest;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SuperAdminSystemSettingsController extends Controller
{
    private const SETTING_KEYS = [
        'registration_enabled',
        'appointment_booking_enabled',
    ];

    public function index(): View
    {
        Gate::authorize(Permission::ManageSystemSettings->value);

        return view('superadmin.settings.index', [
            'registrationEnabled' => SystemSetting::isEnabled('registration_enabled'),
            'appointmentBookingEnabled' => SystemSetting::isEnabled('appointment_booking_enabled'),
        ]);
    }

    public function update(UpdateSystemSettingsRequest $request): RedirectResponse
    {
        $request->validated();

        DB::transaction(function () use ($request): void {
            foreach (self::SETTING_KEYS as $key) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $request->boolean($key) ? 'true' : 'false'],
                );
            }

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'system.settings_updated',
                'subject_type' => SystemSetting::class,
                'subject_id' => null,
                'metadata' => ['keys' => self::SETTING_KEYS],
            ]);
        }, 3);

        return back()->with('status', 'System settings saved.');
    }
}
