<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Car and Solar were the first sample services; only Lift and Generator stay on the site. Hidden, not deleted, so the admin can still bring them back. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('services')->whereIn('slug', ['car', 'solar'])->update(['active' => false]);
    }

    public function down(): void {}
};
