<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('estimate_category', 'sort_order')) {
            Schema::table('estimate_category', function (Blueprint $table) {
                $table->unsignedInteger('sort_order')->default(0);
            });

            DB::statement('UPDATE estimate_category SET sort_order = id');
        }

        if (!Schema::hasColumn('estimate_item', 'category_id')) {
            Schema::table('estimate_item', function (Blueprint $table) {
                $table->unsignedInteger('category_id')->nullable();
                $table->index('category_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('estimate_item', 'category_id')) {
            Schema::table('estimate_item', function (Blueprint $table) {
                $table->dropIndex(['category_id']);
                $table->dropColumn('category_id');
            });
        }

        if (Schema::hasColumn('estimate_category', 'sort_order')) {
            Schema::table('estimate_category', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
