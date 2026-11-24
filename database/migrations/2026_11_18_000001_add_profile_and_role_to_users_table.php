<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('name');
            $table->string('role', 20)->default('pengguna')->index()->after('email');
            $table->string('status', 20)->default('active')->index()->after('role');
            $table->string('avatar_path')->nullable()->after('status');
            $table->string('phone', 30)->nullable()->after('avatar_path');
            $table->text('address')->nullable()->after('phone');
            $table->timestamp('last_login_at')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role', 'status', 'avatar_path', 'phone', 'address', 'last_login_at']);
        });
    }
};
