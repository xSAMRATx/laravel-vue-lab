<?php

/*
 * Creates "level_progress": one row per level you marked as done.
 * Flow: "Mark done" button → POST /api/progress/{level} → ProgressController → LevelProgress row here.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_progress', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('level')->unique(); // unique = a level can only be "done" once
            $table->timestamps();                             // created_at = when you finished it
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_progress');
    }
};
