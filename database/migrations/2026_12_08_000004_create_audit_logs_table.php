<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Revizijski dnevnik: kdo je kdaj kaj spremenil (vloge, pravice, članstva, podjetja, superadmini)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Podjetje, ki ga dogodek zadeva (null = dogodek platforme)
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            // Kdo je spremembo naredil; ime se ohrani tudi po izbrisu uporabnika
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('action', 64);
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            // Opis v slovenščini ob nastanku – kasnejša preimenovanja ga ne spremenijo
            $table->text('description');
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['company_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
