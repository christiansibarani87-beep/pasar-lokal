<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('preorder_days')->nullable();          // salinan lama pengerjaan saat dipesan
            $table->string('voucher_kode', 40)->nullable();
            $table->decimal('diskon', 12, 2)->default(0);                       // potongan harga barang (total_harga sudah NET)
            $table->decimal('diskon_ongkir', 12, 2)->default(0);                // subsidi ongkir (ongkir sudah NET)
            $table->unsignedBigInteger('custom_request_id')->nullable()->index();
        });

        Schema::table('order_complaints', function (Blueprint $table) {
            $table->json('foto')->nullable();                                   // bukti foto (maks. 3)
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['buyer_id', 'seller_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
        });

        Schema::create('custom_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->text('deskripsi');
            $table->unsignedInteger('jumlah')->default(1);
            $table->decimal('budget', 12, 2)->nullable();
            $table->string('status', 20)->default('Diminta');   // Diminta | Ditawar | Disetujui | Ditolak | Dibatalkan | Dipesan
            $table->decimal('harga_satuan', 12, 2)->nullable();
            $table->unsignedSmallInteger('hari_pengerjaan')->nullable();
            $table->text('catatan_penjual')->nullable();
            $table->timestamp('expires_at')->nullable();        // masa berlaku penawaran
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
            $table->index(['buyer_id', 'status']);
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('kode', 40)->unique();
            $table->string('tipe', 10);                         // persen | nominal | ongkir
            $table->decimal('nilai', 12, 2);
            $table->decimal('min_belanja', 12, 2)->default(0);
            $table->decimal('maks_potongan', 12, 2)->nullable(); // batas untuk tipe persen
            $table->unsignedInteger('kuota')->nullable();       // null = tanpa batas
            $table->unsignedInteger('dipakai')->default(0);
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('berakhir_at')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('voucher_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->timestamps();
            $table->unique(['voucher_id', 'user_id']);          // 1 pembeli, 1 kali pakai per voucher
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_redemptions');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('custom_requests');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::table('order_complaints', fn (Blueprint $t) => $t->dropColumn('foto'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['preorder_days', 'voucher_kode', 'diskon', 'diskon_ongkir', 'custom_request_id']));
    }
};
