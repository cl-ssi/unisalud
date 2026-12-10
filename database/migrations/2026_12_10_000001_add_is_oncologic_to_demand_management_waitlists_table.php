<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual "Oncológico" check, set by staff. Separate from the `oncologic` text
 * column, which only the old import template fills.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demand_management_waitlists', function (Blueprint $table) {
            $table->boolean('is_oncologic')->default(false)->after('ges');
        });
    }

    public function down(): void
    {
        Schema::table('demand_management_waitlists', function (Blueprint $table) {
            $table->dropColumn('is_oncologic');
        });
    }
};
