<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable()->after('name');
            $table->text('address')->nullable()->after('phone');
            $table->string('photo_path')->nullable()->after('address');
            $table->boolean('is_active')->default(true)->after('photo_path');
            $table->boolean('has_login')->default(false)->after('is_active');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->string('role', 16)->nullable()->change();
        });

        DB::table('users')->update([
            'has_login' => true,
            'is_active' => true,
        ]);

        Schema::create('user_driver_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('licence_number', 32);
            $table->date('licence_expiry');
            $table->string('licence_image_path');
            $table->string('vehicle_number', 20)->nullable();
            $table->string('vehicle_type', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('user_labour_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('aadhaar_number', 12);
            $table->string('aadhaar_front_path');
            $table->string('aadhaar_back_path');
            $table->string('bank_name');
            $table->string('account_name');
            $table->string('account_number', 20);
            $table->string('ifsc', 11);
            $table->string('branch');
            $table->string('passbook_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_labour_profiles');
        Schema::dropIfExists('user_driver_profiles');

        DB::table('users')->whereNull('username')->update([
            'username' => DB::raw("CONCAT('user', id)"),
        ]);
        DB::table('users')->whereNull('password')->update([
            'password' => 'x',
        ]);
        DB::table('users')->whereNull('role')->update([
            'role' => 'manager',
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
            $table->string('role', 16)->nullable(false)->change();
            $table->dropColumn(['phone', 'address', 'photo_path', 'is_active', 'has_login']);
        });
    }
};
