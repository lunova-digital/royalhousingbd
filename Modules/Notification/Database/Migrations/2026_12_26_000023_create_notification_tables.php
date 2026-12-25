<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per event the admin has changed; an event with no row uses its default (see Support\Events).
        Schema::create('notification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event', 40)->unique();
            $table->boolean('email_enabled')->default(false);
            $table->boolean('inbox_enabled')->default(true);
            $table->string('recipients', 500)->nullable(); // comma-separated; empty = the site's contact email
            $table->timestamps();
        });

        // The admin inbox: kept whether or not the email for the event is on.
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('event', 40)->index();
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('url', 255)->nullable(); // an admin path such as /consultations
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });

        // Messages sent from the public contact form.
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('subject', 80)->nullable();
            $table->text('message');
            $table->string('locale', 5)->default('en');
            $table->string('source_url', 500)->nullable();
            $table->string('status', 20)->default('new')->index(); // new | handled
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
        Schema::dropIfExists('admin_notifications');
        Schema::dropIfExists('notification_rules');
    }
};
