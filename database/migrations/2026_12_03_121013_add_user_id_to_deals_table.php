<?php

/*
 * Adds an OWNER to deals (level 51 — policies).
 * Flow: `php artisan migrate` adds the column → a logged-in user creates a deal → user_id = their id
 *       → DealPolicy compares deal.user_id with the logged-in user before edit/delete.
 * Old sample deals keep user_id = null ("lab deals"), so levels 11–32 work exactly as before.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            // nullable: deals without an owner are allowed. nullOnDelete: deleting a user keeps their deals.
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
