<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Paketi podjetij v bazi (prej enum App\Enums\Plan + 'plans' v config/modules.php):
 * cena, ugodnosti, moduli in omejitve se urejajo v Platformi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // stalni ključ, ne spreminja se
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('price_monthly')->default(0); // v centih
            $table->unsignedInteger('price_yearly')->nullable(); // v centih; null = brez letnega plačila
            $table->json('features'); // ugodnosti za cenik
            $table->json('modules'); // ključi modulov iz config/modules.php
            $table->unsignedInteger('max_members')->nullable(); // null = neomejeno
            $table->unsignedInteger('max_offers')->nullable();
            $table->boolean('is_active')->default(true); // lahko se dodeli podjetjem
            $table->boolean('is_public')->default(false); // prikazan v javnem ceniku
            $table->boolean('is_featured')->default(false); // poudarjen kot priporočen
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Dosedanji paketi z enakimi moduli kot v kodi; ceno in ugodnosti nastavi superadmin
        $base = ['bookings', 'customers', 'services', 'schedule', 'members', 'roles', 'settings', 'audit', 'billing'];
        $plans = [
            ['key' => 'basic', 'name' => 'Osnovni', 'modules' => $base],
            ['key' => 'pro', 'name' => 'Pro', 'modules' => [...$base, 'website']],
            ['key' => 'business', 'name' => 'Poslovni', 'modules' => [...$base, 'website']],
        ];

        foreach ($plans as $i => $plan) {
            DB::table('plans')->insert([
                'key' => $plan['key'],
                'name' => $plan['name'],
                'features' => '[]',
                'modules' => json_encode($plan['modules']),
                'sort_order' => ($i + 1) * 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('slug')->constrained()->restrictOnDelete();
        });

        // Neznan paket (ne bi smel obstajati) dobi osnovnega
        foreach (DB::table('plans')->get(['id', 'key']) as $plan) {
            DB::table('companies')->where('plan', $plan->key)->update(['plan_id' => $plan->id]);
        }
        DB::table('companies')->whereNull('plan_id')
            ->update(['plan_id' => DB::table('plans')->where('key', 'basic')->value('id')]);

        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable(false)->change();
            $table->dropColumn('plan');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('plan')->default('basic')->after('slug');
        });

        foreach (DB::table('plans')->get(['id', 'key']) as $plan) {
            DB::table('companies')->where('plan_id', $plan->id)->update(['plan' => $plan->key]);
        }

        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
        });

        Schema::dropIfExists('plans');
    }
};
