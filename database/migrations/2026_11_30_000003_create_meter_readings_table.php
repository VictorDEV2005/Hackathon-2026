<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meter_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->decimal('value', 14, 3);
            $table->decimal('previous_value', 14, 3)->nullable();
            // Null en la primera lectura (línea base): no hay consumo calculable.
            $table->decimal('consumption', 14, 3)->nullable();
            $table->string('unit', 10);
            $table->string('source')->default('manual');
            $table->text('notes')->nullable();
            $table->string('evidence_path')->nullable();
            $table->boolean('is_baseline')->default(false);
            $table->timestamps();

            // Evita lecturas duplicadas del mismo medidor en el mismo instante.
            $table->unique(['meter_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
