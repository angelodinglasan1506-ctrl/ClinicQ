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
        Schema::create('patient_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('student_employee_id')->unique();
            $table->string('contact_number', 40);
            $table->string('department')->nullable();
            $table->string('year_level', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('employee_id')->nullable()->unique();
            $table->string('position');
            $table->string('department')->nullable();
            $table->timestamps();
        });

        Schema::create('clinic_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->unsignedSmallInteger('slot_duration_minutes')->default(30);
            $table->unsignedSmallInteger('capacity')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['day_of_week', 'is_active']);
        });

        Schema::create('clinic_closed_dates', function (Blueprint $table) {
            $table->id();
            $table->date('closed_on')->unique();
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('appointment_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('booked_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['starts_at', 'ends_at']);
            $table->index(['starts_at', 'is_active']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_slot_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('reason');
            $table->text('reason_details')->nullable();
            $table->string('status')->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['patient_profile_id', 'created_at']);
            $table->index(['patient_profile_id', 'appointment_slot_id', 'status']);
        });

        Schema::create('queue_counters', function (Blueprint $table) {
            $table->id();
            $table->date('service_date')->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('queue_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('patient_profile_id')->constrained()->restrictOnDelete();
            $table->date('queue_date');
            $table->unsignedInteger('queue_number');
            $table->string('status')->default('waiting')->index();
            $table->foreignId('served_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['queue_date', 'queue_number']);
            $table->index(['queue_date', 'status', 'queue_number']);
        });

        Schema::create('patient_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_profile_id')->unique()->constrained()->restrictOnDelete();
            $table->string('record_number')->unique();
            $table->text('allergies')->nullable();
            $table->text('medical_history')->nullable();
            $table->timestamps();
        });

        Schema::create('consultation_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('provider_id')->constrained('users')->restrictOnDelete();
            $table->text('chief_complaint');
            $table->text('diagnosis')->nullable();
            $table->text('treatment')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->text('follow_up_instructions')->nullable();
            $table->timestamp('encountered_at');
            $table->timestamps();
            $table->index(['patient_record_id', 'encountered_at']);
        });

        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_record_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('temperature_celsius', 4, 1)->nullable();
            $table->string('blood_pressure', 20)->nullable();
            $table->unsignedSmallInteger('pulse_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->unsignedTinyInteger('oxygen_saturation')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->string('unit', 40);
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->date('expires_on')->nullable();
            $table->string('supplier')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['name', 'category']);
            $table->index('expires_on');
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('type');
            $table->unsignedInteger('quantity');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['inventory_item_id', 'created_at']);
        });

        Schema::create('medical_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('verification_token')->unique();
            $table->string('type');
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('medical_documents');
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('vital_signs');
        Schema::dropIfExists('consultation_records');
        Schema::dropIfExists('patient_records');
        Schema::dropIfExists('queue_records');
        Schema::dropIfExists('queue_counters');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('appointment_slots');
        Schema::dropIfExists('clinic_closed_dates');
        Schema::dropIfExists('clinic_schedules');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('patient_profiles');
    }
};
