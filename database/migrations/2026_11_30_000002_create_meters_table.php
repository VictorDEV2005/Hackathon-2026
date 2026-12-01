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
            $table->string('code')->unique();
            $table->string('name');
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('cumulative');
            $table->string('unit', 10)->default('m3');
            $table->string('capture_method')->default('manual');
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meters');
    }
};
