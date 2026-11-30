<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type')->default('cumulative');
            $table->string('unit')->default('m3');
            $table->string('status')->default('active');
            $table->string('capture_method')->default('manual');
            $table->timestamps();
            $table->index(['facility_id', 'facility_area_id']);
        });

        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meter_id')->constrained()->cascadeOnDelete();
            $table->timestamp('recorded_at');
            $table->decimal('reading_value', 12, 2);
            $table->decimal('consumption_value', 12, 2);
            $table->string('unit')->default('m3');
            $table->string('source')->default('manual');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['meter_id', 'recorded_at']);
        });

        Schema::create('consumption_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('period_month', 7);
            $table->decimal('target_volume_m3', 12, 2);
            $table->timestamps();
            $table->index(['organization_id', 'facility_id', 'period_month']);
        });

        Schema::create('water_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('rate_per_m3', 10, 2);
            $table->string('currency', 3)->default('MXN');
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'facility_id', 'valid_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_rates');
        Schema::dropIfExists('consumption_targets');
        Schema::dropIfExists('meter_readings');
        Schema::dropIfExists('meters');
    }
};