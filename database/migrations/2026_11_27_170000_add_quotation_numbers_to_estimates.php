<?php

use App\Services\EstimateBridge;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('estimates', 'financial_year')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->char('financial_year', 5)->nullable()->after('id');
            });
        }

        if (!Schema::hasColumn('estimates', 'quotation_seq')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->unsignedInteger('quotation_seq')->nullable()->after('financial_year');
            });
        }

        if (!Schema::hasColumn('estimates', 'quotation_number')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->string('quotation_number', 32)->nullable()->after('quotation_seq');
            });
        }

        if (!Schema::hasTable('quotation_counters')) {
            Schema::create('quotation_counters', function (Blueprint $table) {
                $table->char('financial_year', 5)->primary();
                $table->unsignedInteger('last_seq')->default(0);
            });
        }

        EstimateBridge::boot();
        $conn = estimate_db_connect();

        if (!$conn) {
            throw new RuntimeException('Database connection failed');
        }

        estimate_ensure_quotation_numbers($conn);
        $conn->close();
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_counters');

        Schema::table('estimates', function (Blueprint $table) {
            if (Schema::hasColumn('estimates', 'quotation_number')) {
                $table->dropUnique('estimates_quotation_number_unique');
                $table->dropColumn('quotation_number');
            }

            if (Schema::hasColumn('estimates', 'quotation_seq')) {
                $table->dropColumn('quotation_seq');
            }

            if (Schema::hasColumn('estimates', 'financial_year')) {
                $table->dropColumn('financial_year');
            }
        });
    }
};
