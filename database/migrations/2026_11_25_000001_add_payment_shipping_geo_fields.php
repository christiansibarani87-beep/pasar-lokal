<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('berat_gram')->default(500); // berat per satuan, dipakai menghitung ongkir
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('kode_pos', 10)->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            // Tujuan pengiriman
            $table->string('kode_pos', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('jarak_km', 8, 2)->nullable();
            // Ongkir
            $table->decimal('ongkir', 12, 2)->default(0);
            $table->string('kurir', 30)->nullable();       // kode kurir, mis. jne
            $table->string('layanan', 40)->nullable();     // kode layanan, mis. reg
            $table->string('kurir_label')->nullable();     // "JNE - Reguler"
            $table->string('estimasi', 60)->nullable();    // "2 - 3 hari"
            // Pembayaran
            $table->string('payment_status', 20)->default('unpaid'); // unpaid|pending|paid|failed|expired|refund_pending
            $table->string('payment_method', 40)->nullable();
            $table->string('payment_reference', 80)->nullable()->unique();
            $table->text('payment_url')->nullable();
            $table->timestamp('payment_expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            // Pengiriman
            $table->string('resi', 100)->nullable();
            $table->string('shipping_ref', 100)->nullable()->index(); // ID order di Biteship
            $table->string('shipping_status', 40)->nullable();
        });

        // Catatan webhook yang sudah diproses -> penanganan idempoten.
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('event_key', 190);
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['payment_reference']);
            $table->dropIndex(['shipping_ref']);
            $table->dropColumn([
                'kode_pos', 'latitude', 'longitude', 'jarak_km', 'ongkir', 'kurir', 'layanan', 'kurir_label', 'estimasi',
                'payment_status', 'payment_method', 'payment_reference', 'payment_url', 'payment_expires_at', 'paid_at',
                'resi', 'shipping_ref', 'shipping_status',
            ]);
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['latitude', 'longitude', 'kode_pos']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('berat_gram'));
    }
};
