<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nama file: xxxx_xx_xx_add_payment_fields_to_transactions_table.php
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('metode_bayar', ['cash', 'transfer', 'ewallet'])->default('cash')->after('status');
            $table->enum('status_bayar', ['lunas', 'belum'])->default('lunas')->after('metode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['metode_bayar', 'status_bayar']);
        });
    }
};