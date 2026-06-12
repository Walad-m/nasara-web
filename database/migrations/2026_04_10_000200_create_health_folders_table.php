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
        Schema::create('health_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_profile_id')->constrained()->cascadeOnDelete();
            $table->json('allergies')->nullable();
            $table->json('chronic_conditions')->nullable();
            $table->string('pregnancy_status', 50)->nullable();
            $table->json('current_medications')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('patient_profile_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_folders');
    }
};
