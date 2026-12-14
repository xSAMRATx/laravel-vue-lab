<?php

/*
 * Migration (level 77): notifications - where database notifications live.
 * This is exactly what `php artisan notifications:table` publishes; it is
 * committed here so `php artisan migrate` is the only step after pulling.
 * One row = one notification for one user (notifiable), read_at = null = unread.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');                  // the notification class name
            $table->morphs('notifiable');            // who it belongs to (here: a User)
            $table->text('data');                    // JSON from the notification's toArray()
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
