<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_grants', function (Blueprint $table) {
            $table->id();
            $table->string('role', 32);
            $table->string('ability', 64);
            $table->boolean('allowed');
            $table->timestamps();
            $table->unique(['role', 'ability']);
        });

        $now = now();
        $rows = [];

        foreach (config('access.modules', []) as $moduleKey => $module) {
            foreach ($module['abilities'] as $abilityKey => $ability) {
                foreach (config('access.roles', []) as $role => $label) {
                    $rows[] = [
                        'role' => $role,
                        'ability' => $moduleKey.'.'.$abilityKey,
                        'allowed' => (bool) ($ability['roles'][$role] ?? false),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if ($rows !== []) {
            DB::table('access_grants')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('access_grants');
    }
};
