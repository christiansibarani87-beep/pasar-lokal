<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('store_province_code', 20)->nullable();
            $table->string('store_regency_code', 20)->nullable();
            $table->string('store_district_code', 20)->nullable();
            $table->string('store_village_code', 24)->nullable();
            $table->string('store_province')->nullable();
            $table->string('store_regency')->nullable();
            $table->string('store_district')->nullable();
            $table->string('store_village')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('province_code', 20)->nullable();
            $table->string('regency_code', 20)->nullable();
            $table->string('district_code', 20)->nullable();
            $table->string('village_code', 24)->nullable();
            $table->string('province_name')->nullable();
            $table->string('regency_name')->nullable();
            $table->string('district_name')->nullable();
            $table->string('village_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn([
            'province_code', 'regency_code', 'district_code', 'village_code',
            'province_name', 'regency_name', 'district_name', 'village_name',
        ]));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'store_province_code', 'store_regency_code', 'store_district_code', 'store_village_code',
            'store_province', 'store_regency', 'store_district', 'store_village',
        ]));
    }
};
