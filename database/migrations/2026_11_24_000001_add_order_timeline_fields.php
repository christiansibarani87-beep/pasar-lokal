<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->string('dibatalkan_oleh', 20)->nullable(); // pembeli | penjual
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['diproses_pada', 'dikirim_pada', 'selesai_pada', 'dibatalkan_oleh']);
        });
    }
};
