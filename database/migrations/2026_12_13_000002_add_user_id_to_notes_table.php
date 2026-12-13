<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wersja 1.1: właściciel notatki (RF-04, RNF-03).
 *
 * Kolumna dopuszcza NULL wyłącznie po to, aby migracja przeszła na bazie z danymi
 * z wersji 1.0 (notatki bez właściciela). Aplikacja zawsze ustawia user_id,
 * a notatki bez właściciela nie są widoczne dla nikogo – patrz komenda
 * notes:assign-owner (Część 3, rozdz. 6 – migracja danych).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')
                ->constrained()->cascadeOnDelete();
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'subject']);
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['user_id', 'subject']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
