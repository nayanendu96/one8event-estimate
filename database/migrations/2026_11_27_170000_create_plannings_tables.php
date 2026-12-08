<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plannings', function (Blueprint $table) {
            $table->id();
            $table->string('estimate_id', 32)->unique();
            $table->string('company_name')->nullable();
            $table->date('event_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('planning_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planning_id')->constrained()->cascadeOnDelete();
            $table->string('row_id', 64);
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('category_name')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->text('item_name')->nullable();
            $table->text('description')->nullable();
            $table->string('size')->nullable();
            $table->string('unit', 64)->nullable();
            $table->string('qty', 64)->nullable();
            $table->decimal('client_rate', 15, 2)->nullable();
            $table->decimal('b2v_rate', 15, 2)->nullable();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('agreed_rate', 15, 2)->nullable();
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('gst_amount', 15, 2)->default(0);
            $table->boolean('removed')->default(false);
            $table->timestamps();
            $table->unique(['planning_id', 'row_id']);
        });

        Schema::create('planning_manpower', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planning_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16);
            $table->decimal('days', 8, 2)->nullable();
            $table->decimal('rate', 15, 2)->nullable();
            $table->timestamps();
            $table->unique(['planning_id', 'user_id', 'role']);
        });

        Schema::create('planning_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planning_id')->constrained()->cascadeOnDelete();
            $table->string('party_type', 16);
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('paid_on');
            $table->string('mode', 16);
            $table->string('reference')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_advances');
        Schema::dropIfExists('planning_manpower');
        Schema::dropIfExists('planning_lines');
        Schema::dropIfExists('plannings');
    }
};
