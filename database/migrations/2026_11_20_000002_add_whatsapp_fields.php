<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp_phone', 20)->nullable()->after('email');
            $table->boolean('whatsapp_opt_in')->default(false)->after('whatsapp_phone');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('whatsapp_opt_in')->default(false)->after('nomor_hp');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('whatsapp_opt_in'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['whatsapp_phone', 'whatsapp_opt_in']));
    }
};
