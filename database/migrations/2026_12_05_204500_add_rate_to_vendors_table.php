<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->decimal('rate_price', 12, 2)->nullable()->after('credit_days');
            $table->string('rate_unit', 32)->nullable()->after('rate_price');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['rate_price', 'rate_unit']);
        });
    }
};
