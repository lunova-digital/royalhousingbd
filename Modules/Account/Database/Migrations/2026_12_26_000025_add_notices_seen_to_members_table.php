<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // When this member last opened the header bell; guests keep theirs in the browser.
        Schema::table('members', function (Blueprint $table) {
            $table->timestamp('notices_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('notices_seen_at');
        });
    }
};
