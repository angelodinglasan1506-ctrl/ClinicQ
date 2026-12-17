<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('clinicq:assign-role {email} {role}')]
#[Description('Assign a registered account to a ClinicQ nurse or doctor role.')]
class AssignClinicRole extends Command
{
    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->argument('role'));

        if ($role === null || ! in_array($role, [UserRole::Nurse, UserRole::Doctor], true)) {
            $this->error('Choose one of: nurse, doctor.');

            return self::INVALID;
        }

        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No registered account was found for that email.');

            return self::FAILURE;
        }

        $assigned = DB::transaction(function () use ($user, $role): bool {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($user->role === UserRole::SuperAdministrator) {
                return false;
            }

            $previousRole = $user->role;
            $user->role = $role;
            $user->save();

            StaffProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                ['position' => str($role->value)->headline()],
            );

            AuditLog::query()->create([
                'action' => 'user.role_updated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'metadata' => [
                    'from' => $previousRole->value,
                    'to' => $role->value,
                    'source' => 'artisan',
                ],
            ]);

            return true;
        }, 3);

        if (! $assigned) {
            $this->error('Super administrator accounts can only be changed by another super administrator.');

            return self::FAILURE;
        }

        $this->info("Assigned {$user->email} to the {$role->value} role.");

        return self::SUCCESS;
    }
}
