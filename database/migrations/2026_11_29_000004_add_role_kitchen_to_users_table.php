<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah role dapur ke users table
        Schema::table('users', function (Blueprint $table) {
            // Role sudah varchar, tinggal tambah value baru
        });
    }

    public function down(): void
    {
        // Tidak ada perubahan struktur
    }
};
