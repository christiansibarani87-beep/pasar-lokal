<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('cerita')->nullable();                      // cerita di balik karya
            $table->string('bahan')->nullable();                     // bahan utama
            $table->string('sertifikasi')->nullable();               // PIRT/BPOM/Halal/IG, dst.
            $table->unsignedSmallInteger('preorder_days')->nullable(); // null = siap kirim
            $table->boolean('is_featured')->default(false);          // pilihan kurasi admin
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('cerita_pengrajin')->nullable();            // profil/cerita pengrajin
            $table->string('legalitas_usaha')->nullable();           // NIB / IUMK / PIRT, dst.
            $table->timestamp('verified_at')->nullable();            // penjual terverifikasi admin
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('order_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // pembeli pengaju
            $table->string('jenis', 20);                  // retur | barang_rusak | tidak_sesuai | tidak_diterima | lainnya
            $table->text('deskripsi');
            $table->string('status', 20)->default('Diajukan'); // Diajukan | Diproses | Disetujui | Ditolak
            $table->text('catatan_admin')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_complaints');
        Schema::dropIfExists('wishlists');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['cerita_pengrajin', 'legalitas_usaha', 'verified_at']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['cerita', 'bahan', 'sertifikasi', 'preorder_days', 'is_featured']));
    }
};
