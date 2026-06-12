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
        Schema::create('safety_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_request_id')->constrained()->cascadeOnDelete();
            $table->string('severity', 20);
            $table->string('code', 120);
            $table->text('message');
            $table->json('supporting_data')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('ignored_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['severity', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('safety_alerts');
    }
};
