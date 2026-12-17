<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('consultation_records', function (Blueprint $table): void {
            $table->text('nursing_assessment')->nullable()->after('chief_complaint');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consultation_records', function (Blueprint $table): void {
            $table->dropColumn('nursing_assessment');
        });
    }
};
