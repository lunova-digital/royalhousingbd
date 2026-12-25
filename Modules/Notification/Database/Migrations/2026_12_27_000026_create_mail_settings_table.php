<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The email server the admin enters in the panel (one row). Kept out of `settings`: that table
        // feeds public pages, and the password here is stored encrypted with the app key.
        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('host', 190)->nullable();
            $table->unsignedSmallInteger('port')->default(587);
            $table->string('encryption', 10)->default('tls'); // tls (STARTTLS) | ssl (implicit TLS) | none
            $table->string('username', 190)->nullable();
            $table->text('password')->nullable();             // encrypted
            $table->string('from_address', 190)->nullable();
            $table->string('from_name', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
