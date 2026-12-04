<?php

/*
 * Creates the "trips" table — the bigger, read-only sample list for module 7 (levels 56–61).
 * Flow: `php artisan migrate` runs this once → `php artisan db:seed --class=ListLabSeeder` fills 60 trips
 *       → TripController / QueryBuilderTripController / ScoutTripController read them.
 * Why a new table and not more deals? 60 extra deals would flood the small CRUD lists in levels 11–32.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('title');                     // e.g. "Dhaka → Bangkok"
            $table->string('city')->index();             // the destination, used by the city filter
            $table->string('airline');
            $table->unsignedInteger('price')->index();   // whole Taka. index = fast price filter and sort
            $table->unsignedTinyInteger('nights');
            $table->boolean('active')->default(true);
            $table->date('departs_on')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
