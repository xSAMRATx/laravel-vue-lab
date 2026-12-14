<?php

/*
 * Module 9 (levels 67–73): airlines, tags and how deals connect to them.
 * Flow: `php artisan migrate` runs this once → Airline/Tag models read the new tables.
 * deals.airline_id is nullable, so every old deal survives; RelationshipLabSeeder fills it in.
 * deals.sort_order is the drag-to-reorder position from level 72 (0 = not ordered yet).
 * deal_tag is the "pivot" table for many-to-many (level 70); is_featured is data ON the link itself.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airlines', function (Blueprint $table) {
            $table->id();
            $table->string('name');              // e.g. "Biman Bangladesh"
            $table->string('country')->nullable();
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');              // e.g. "Beach"
            $table->string('slug')->unique();    // e.g. "beach" — stable key for URLs/tests
            $table->timestamps();
        });

        Schema::table('deals', function (Blueprint $table) {
            // nullable: a deal may have no airline yet. nullOnDelete: deleting an airline keeps its deals.
            $table->foreignId('airline_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0); // level 72: 1, 2, 3… in display order
        });

        // The pivot: one row per deal↔tag link. Deleting a deal or a tag deletes its links.
        Schema::create('deal_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_featured')->default(false); // pivot data: THIS tag is featured on THIS deal
            $table->timestamps();
            $table->unique(['deal_id', 'tag_id']); // the same tag cannot be attached twice
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_tag');
        Schema::table('deals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('airline_id');
            $table->dropColumn('sort_order');
        });
        Schema::dropIfExists('tags');
        Schema::dropIfExists('airlines');
    }
};
