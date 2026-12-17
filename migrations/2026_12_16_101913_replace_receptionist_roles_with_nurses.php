<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $receptionistIds = DB::table('users')
            ->where('role', 'receptionist')
            ->pluck('id');

        DB::table('users')
            ->whereIn('id', $receptionistIds)
            ->update(['role' => 'nurse']);

        DB::table('staff_profiles')
            ->whereIn('user_id', $receptionistIds)
            ->update(['position' => 'Nurse']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This data conversion cannot be safely reversed without demoting newer nurse accounts.
    }
};
