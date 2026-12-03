<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(
            ['name' => 'API Personas: consultar', 'guard_name' => 'web'],
            ['created_at' => now(), 'updated_at' => now()]
        );
        app()['cache']->forget('spatie.permission.cache');
    }

    public function down(): void
    {
        DB::table('permissions')
            ->where('name', 'API Personas: consultar')
            ->where('guard_name', 'web')
            ->delete();
        app()['cache']->forget('spatie.permission.cache');
    }
};
