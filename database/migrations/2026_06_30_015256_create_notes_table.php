<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subject');
            $table->text('content')->nullable();
            $table->enum('priority', ['niski', 'sredni', 'wysoki'])
                  ->default('sredni');
            $table->date('due_date')->nullable();
            $table->enum('status', ['aktywna', 'zakonczona'])
                  ->default('aktywna');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
