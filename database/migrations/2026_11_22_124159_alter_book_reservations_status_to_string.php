<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE book_reservations MODIFY status VARCHAR(20) NOT NULL DEFAULT 'active'");
            return;
        }

        Schema::table('book_reservations', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->change();
        });
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE book_reservations MODIFY status ENUM('active','fulfilled','cancelled','expired','claimed') NOT NULL DEFAULT 'active'");
            return;
        }

        Schema::table('book_reservations', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->change();
        });
    }
};
