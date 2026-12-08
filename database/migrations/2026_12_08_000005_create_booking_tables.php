<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipi rezervacij (docs/zasnova/tipi-rezervacij.md): tip ponudbe določa način rezervacije,
 * viri so tisto, kar se rezervira (frizer, konj, soba, igrišče). Vsi časi so lokalni čas podjetja.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tip ponudbe (npr. "Frizerski salon", "Jahanje", "Najem avtomobilov") z načinom in pravili
        Schema::create('resource_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug', 100);
            $table->text('description')->nullable();
            $table->string('icon', 40)->default('calendar');
            $table->string('color', 20)->nullable();

            // timeslot | service | nightly | hourly (App\Enums\BookingMode)
            $table->string('booking_mode', 20);
            // Poimenovanje vira (npr. "Konj", "Frizer", "Soba")
            $table->string('resource_label', 100)->nullable();
            // customer | auto | staff (App\Enums\ResourceSelection)
            $table->string('resource_selection', 20)->default('customer');

            $table->boolean('allow_guests')->default(false);
            $table->boolean('requires_approval')->default(false);

            // Okno za rezervacije: najmanj X minut in največ Y dni vnaprej
            $table->unsignedInteger('min_advance_minutes')->default(0);
            $table->unsignedInteger('max_advance_days')->default(90);
            // Stranka lahko odpove najkasneje X ur pred začetkom (null = kadarkoli pred začetkom)
            $table->unsignedInteger('cancellation_hours')->nullable()->default(24);

            // Storitve in urni najem: razmik med možnimi začetki ter omejitve trajanja
            $table->unsignedSmallInteger('slot_interval_minutes')->default(30);
            $table->unsignedInteger('min_duration_minutes')->nullable();
            $table->unsignedInteger('max_duration_minutes')->nullable();

            // Dnevi/nočitve: enota, prihod/odhod in omejitve dolžine
            $table->string('nightly_unit', 10)->default('night'); // night | day
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->unsignedSmallInteger('min_units')->default(1);
            $table->unsignedSmallInteger('max_units')->nullable();

            // Koliko mest (oseb) lahko zasede ena rezervacija
            $table->unsignedSmallInteger('max_quantity_per_booking')->default(1);

            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'slug']);
        });

        // Vir, ki ga je mogoče rezervirati: frizer, konj, avto, hiška, soba, igrišče …
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_type_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('color', 20)->nullable();
            // Koliko rezervacij lahko vir hkrati sprejme (običajno 1)
            $table->unsignedSmallInteger('capacity')->default(1);
            // Največ oseb na rezervacijo (sobe, hiške, avtomobili)
            $table->unsignedSmallInteger('max_guests')->nullable();
            // Cena na enoto (noč/dan/uro) pri nočitvah in urnem najemu
            $table->decimal('price', 10, 2)->nullable();
            // Zaposleni, ki je ta vir (npr. frizer)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Lastnosti za prikaz strankam: [{"label": "Letnik", "value": "2015"}]
            $table->json('properties')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['resource_type_id', 'is_active']);
        });

        // Storitev s trajanjem (način "service"): npr. striženje 30 min, barvanje 90 min
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_type_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_minutes');
            // Čas za pripravo/čiščenje po storitvi, ko vir še ni prost
            $table->unsignedInteger('buffer_minutes')->default(0);
            $table->decimal('price', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // Izvajalci storitve; brez zapisov = vsi viri tipa
        Schema::create('resource_service', function (Blueprint $table) {
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['resource_id', 'service_id']);
        });

        // Ponavljajoč se termin s kapaciteto (način "timeslot"): npr. torek in četrtek 17–18, 6 mest
        Schema::create('timeslots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_type_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            // ISO dnevi v tednu (1 = ponedeljek … 7 = nedelja)
            $table->json('weekdays');
            $table->time('start_time');
            $table->time('end_time');
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            // null = brez omejitve
            $table->unsignedInteger('capacity')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // Viri, ki so na voljo v terminu (npr. konji); brez zapisov = vsi viri tipa
        Schema::create('resource_timeslot', function (Blueprint $table) {
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->foreignId('timeslot_id')->constrained()->cascadeOnDelete();
            $table->primary(['resource_id', 'timeslot_id']);
        });

        // Zaposleni, ki vodijo termin (npr. učitelji)
        Schema::create('timeslot_user', function (Blueprint $table) {
            $table->foreignId('timeslot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['timeslot_id', 'user_id']);
        });

        /*
         * Delovni čas za storitve in urni najem. resource_id = null je privzeti delovni čas tipa;
         * vir z lastnimi zapisi uporablja samo svoje. Več zapisov za isti dan = več intervalov.
         */
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 1 = ponedeljek … 7 = nedelja
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index(['resource_type_id', 'resource_id', 'weekday']);
        });

        /*
         * Zaprtja in odsotnosti (prazniki, dopust, servis avta …). Obseg: resource_id → vir;
         * resource_type_id → cel tip; oboje null → celotno podjetje.
         */
        Schema::create('closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_type_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->nullable()->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'starts_at', 'ends_at']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            // Kratka oznaka za stranko (npr. "R7K3QXA"), prikazana v e-pošti
            $table->string('reference', 12)->unique();
            // Skrivni žeton za povezavo, s katero gost brez računa upravlja rezervacijo
            $table->string('access_token', 64);

            $table->foreignId('resource_type_id')->constrained();
            $table->foreignId('resource_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('timeslot_id')->nullable()->constrained()->nullOnDelete();

            // Uporabnik z računom ali gost; podatki o stranki so vedno shranjeni na rezervaciji
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone', 40)->nullable();

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            // Do kdaj je vir zaseden (ends_at + čas za pripravo pri storitvah)
            $table->dateTime('blocks_until');
            $table->unsignedSmallInteger('quantity')->default(1);

            // pending | confirmed | cancelled | rejected | completed | no_show
            $table->string('status', 20)->default('confirmed');
            $table->decimal('total_price', 10, 2)->nullable();

            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();

            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'starts_at']);
            $table->index(['resource_id', 'starts_at', 'blocks_until']);
            $table->index(['timeslot_id', 'starts_at']);
        });

        // Zgodovina rezervacije (nastanek, spremembe statusa, dodelitev vira)
        Schema::create('booking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 30);
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_events');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('closures');
        Schema::dropIfExists('working_hours');
        Schema::dropIfExists('timeslot_user');
        Schema::dropIfExists('resource_timeslot');
        Schema::dropIfExists('timeslots');
        Schema::dropIfExists('resource_service');
        Schema::dropIfExists('services');
        Schema::dropIfExists('resources');
        Schema::dropIfExists('resource_types');
    }
};
