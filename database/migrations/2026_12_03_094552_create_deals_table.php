<?php

/*
 * Creates the "deals" table — the sample data every CRUD level (module 2) works with.
 * Flow: `php artisan migrate` runs this once → table exists → App\Models\Deal reads/writes it.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->string('title');                     // e.g. "Dhaka → Bangkok return"
            $table->unsignedInteger('price');            // whole Taka, no decimals
            $table->boolean('active')->default(true);   // hidden deals stay in the DB but are marked inactive
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
