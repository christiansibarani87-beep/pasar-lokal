<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('varian')->nullable();            // label varian saat dipesan (tetap aman jika varian dihapus)
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn(['varian', 'alasan_batal', 'dibatalkan_pada']);
        });
    }
};
