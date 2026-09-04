<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('active')->default(true)->after('role');
            $table->string('invite_token', 64)->nullable()->unique()->after('fcm_token');
            $table->timestamp('invite_expires_at')->nullable()->after('invite_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_invite_token_unique');
            $table->dropColumn([
                'active',
                'invite_token',
                'invite_expires_at',
            ]);
        });
    }
};
