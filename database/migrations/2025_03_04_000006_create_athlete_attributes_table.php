<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('athlete_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('speed')->default(0);
            $table->unsignedInteger('technique')->default(0);
            $table->unsignedInteger('tactical')->default(0);
            $table->unsignedInteger('discipline')->default(0);
            $table->decimal('academic_score', 4, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('athlete_attributes');
    }
};
