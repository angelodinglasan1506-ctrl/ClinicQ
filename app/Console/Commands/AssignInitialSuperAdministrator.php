<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('clinicq:assign-super-admin {email}')]
#[Description('Bootstrap the first ClinicQ super administrator from an existing account.')]
class AssignInitialSuperAdministrator extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('No registered account was found for that email.');

            return self::FAILURE;
        }

        $bootstrapped = DB::transaction(function () use ($user): bool {
            $lock = User::query()
                ->select('id')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($lock === null || User::query()->where('role', UserRole::SuperAdministrator->value)->exists()) {
                return false;
            }

            $account = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $previousRole = $account->role;
            $account->role = UserRole::SuperAdministrator;
            $account->save();

            AuditLog::query()->create([
                'user_id' => $account->id,
                'action' => 'super_admin.bootstrapped',
                'subject_type' => User::class,
                'subject_id' => $account->id,
                'metadata' => [
                    'from' => $previousRole->value,
                    'to' => UserRole::SuperAdministrator->value,
                ],
            ]);

            return true;
        }, 3);

        if (! $bootstrapped) {
            $this->error('A super administrator already exists; bootstrap is only available once.');

            return self::FAILURE;
        }

        $this->info("Assigned {$user->email} as the first super administrator.");

        return self::SUCCESS;
    }
}
