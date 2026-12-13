<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wersja 1.1: historia blokad kont (RF-16). Zgodne z ERD – Część 2, rozdz. 5.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('blocked_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500);
            $table->timestamp('blocked_at');
            $table->foreignId('unblocked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('unblocked_at')->nullable();
            $table->index(['user_id', 'unblocked_at']);
        });

        // Co najwyżej jedna aktywna blokada na użytkownika (indeks częściowy – tylko PostgreSQL;
        // w SQLite regułę pilnuje AccountBlockService). ADR-02.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            Schema::getConnection()->statement(
                'CREATE UNIQUE INDEX account_blocks_one_active ON account_blocks (user_id) WHERE unblocked_at IS NULL'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_blocks');
    }
};
