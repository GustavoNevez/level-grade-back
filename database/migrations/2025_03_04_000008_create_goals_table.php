<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['grade', 'attendance', 'custom']);
            $table->decimal('target_value', 8, 2);
            $table->enum('reward_type', ['money', 'gift', 'other']);
            $table->string('reward_value');
            $table->date('deadline')->nullable();
            $table->enum('status', ['active', 'achieved', 'expired', 'released'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
