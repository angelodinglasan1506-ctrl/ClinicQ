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
        $administratorIds = DB::table('users')
            ->where('role', 'administrator')
            ->pluck('id');

        DB::table('users')
            ->whereIn('id', $administratorIds)
            ->update(['role' => 'doctor']);

        DB::table('staff_profiles')
            ->whereIn('user_id', $administratorIds)
            ->update(['position' => 'Doctor']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The original doctor and administrator accounts cannot be distinguished after consolidation.
    }
};
