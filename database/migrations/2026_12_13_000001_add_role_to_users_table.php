<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wersja 1.1: role użytkowników (RF-01, RF-16) i ustawienie przypomnień (RF-13 – kolumna
 * przygotowana pod wersję 2.0, nieużywana jeszcze przez interfejs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['student', 'admin'])->default('student')->after('password');
            $table->boolean('reminders_enabled')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'reminders_enabled']);
        });
    }
};
