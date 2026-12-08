<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->boolean('is_global')->default(false)->after('note');
            $table->string('sheet_phone_key', 32)->nullable()->unique()->after('is_global');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique(['sheet_phone_key']);
            $table->dropColumn(['is_global', 'sheet_phone_key']);
        });
    }
};
