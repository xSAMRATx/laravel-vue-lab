<?php

/*
 * Migration (levels 74-75): job_runs - one row per demo report job, so Vue can
 * poll its status. Laravel's own "jobs" table (the queue itself) already exists
 * from the first migration; this table is only the lab's status board.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_runs', function (Blueprint $table) {
            $table->id();
            $table->string('name');                                  // e.g. GenerateDealReport
            $table->string('status')->default('pending');            // pending / processing / done / failed
            $table->unsignedTinyInteger('progress')->default(0);     // 0-100, updated by the job (level 75)
            $table->string('message')->nullable();                   // human note: waiting / working / result
            $table->json('result')->nullable();                      // the report numbers when done
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_runs');
    }
};
