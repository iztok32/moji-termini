<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('plan');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Izjeme od paketa za posamezno podjetje (ureja superadmin)
        Schema::create('company_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('module');
            $table->boolean('enabled');
            $table->timestamps();

            $table->unique(['company_id', 'module']);
        });

        // Aktivno podjetje uporabnika; ohrani se med napravami
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('current_company_id')->nullable()->after('is_superadmin')
                ->constrained('companies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_company_id');
        });

        Schema::dropIfExists('company_modules');
        Schema::dropIfExists('companies');
    }
};
