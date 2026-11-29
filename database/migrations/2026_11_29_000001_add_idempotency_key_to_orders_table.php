<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Kunci idempotensi per transaksi kiosk: satu "niat bayar" = satu key.
            // Unique index jadi pelindung race: dua request sama-key berbarengan
            // hanya satu yang lolos, sisanya kena UniqueConstraintViolation.
            $table->string('idempotency_key', 64)->nullable()->after('payment_url')->unique();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
