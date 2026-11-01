<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An announcement can also be the offer pop-up shown on a visitor's first visit: a 16:9 image, a title, details and a button. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticker_items', function (Blueprint $table) {
            $table->boolean('popup')->default(false)->after('active');
            $table->string('image')->default('')->after('popup');
            $table->string('title', 120)->default('')->after('image');
            $table->text('details')->nullable()->after('title');
            $table->string('button_text', 60)->default('')->after('details');
        });
    }

    public function down(): void
    {
        Schema::table('ticker_items', function (Blueprint $table) {
            $table->dropColumn(['popup', 'image', 'title', 'details', 'button_text']);
        });
    }
};
