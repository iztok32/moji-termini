<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Oprema vira: ključi iz kataloga (App\Support\Amenities) ali lastno besedilo
        Schema::table('resources', function (Blueprint $table) {
            $table->json('amenities')->nullable()->after('properties');
        });

        Schema::create('resource_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            // Poti na disku public: pomanjšana slika in sličica (WebP)
            $table->string('path');
            $table->string('thumb_path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['resource_id', 'display_order']);
        });

        // Opis vira je odslej HTML: dosedanje navadno besedilo pretvori v odstavke
        DB::table('resources')->whereNotNull('description')->orderBy('id')
            ->each(function (object $row) {
                DB::table('resources')->where('id', $row->id)
                    ->update(['description' => RichText::fromPlain($row->description)]);
            });
    }

    public function down(): void
    {
        DB::table('resources')->whereNotNull('description')->orderBy('id')
            ->each(function (object $row) {
                DB::table('resources')->where('id', $row->id)
                    ->update(['description' => RichText::toPlain($row->description)]);
            });

        Schema::dropIfExists('resource_photos');

        Schema::table('resources', function (Blueprint $table) {
            $table->dropColumn('amenities');
        });
    }
};
