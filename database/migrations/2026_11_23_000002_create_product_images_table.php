<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('path', 2048);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        // Foto tunggal lama (kolom products.gambar) dipindahkan menjadi foto sampul.
        $now = now();
        DB::table('products')->whereNotNull('gambar')->where('gambar', '!=', '')->orderBy('id')->each(function ($product) use ($now) {
            DB::table('product_images')->insert([
                'product_id' => $product->id,
                'path' => $product->gambar,
                'urutan' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
