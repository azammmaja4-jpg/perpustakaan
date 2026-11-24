<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->timestamp('due_reminder_sent_at')->nullable()->after('notes');
            $table->timestamp('overdue_notified_at')->nullable()->after('due_reminder_sent_at');
        });

        Schema::table('fine_payments', function (Blueprint $table) {
            $table->string('gateway', 30)->nullable()->after('method');
            $table->string('reference', 64)->nullable()->unique()->after('gateway');
            $table->json('payload')->nullable()->after('reference');
        });
    }

    public function down(): void
    {
        Schema::table('fine_payments', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropColumn(['gateway', 'reference', 'payload']);
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['due_reminder_sent_at', 'overdue_notified_at']);
        });
    }
};
