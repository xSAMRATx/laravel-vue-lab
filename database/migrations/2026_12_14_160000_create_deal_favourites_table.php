<?php

/*
 * Level 100 (final project): creates the "deal_favourites" table — the wishlist.
 * One row = "this deal is saved", plus an optional note ("book before Eid").
 * deal_id is unique: a deal can be favourited once, not ten times.
 * cascadeOnDelete: deleting a deal deletes its favourite row too, so the
 * wishlist can never point at a deal that no longer exists.
 * Flow: php artisan migrate runs this once → App\Models\DealFavourite reads/writes it.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deal_favourites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('note')->nullable(); // why you saved it, optional
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_favourites');
    }
};
