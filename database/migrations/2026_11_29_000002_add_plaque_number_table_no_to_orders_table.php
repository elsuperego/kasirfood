<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('plaque_number')->nullable()->after('table_number');
            $table->unsignedInteger('table_no')->nullable()->after('plaque_number');
            $table->index(['plaque_number', 'status'], 'orders_plaque_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_plaque_status_idx');
            $table->dropColumn(['plaque_number', 'table_no']);
        });
    }
};
