<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('business_shortname', 64)->unique();
            $table->string('gstin', 15)->nullable();
            $table->string('state', 80)->nullable();
            $table->text('gst_address')->nullable();
            $table->text('current_address')->nullable();
            $table->timestamps();
        });

        Schema::create('party_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('party_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 32)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_contacts');
        Schema::dropIfExists('parties');
    }
};
