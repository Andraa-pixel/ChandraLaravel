<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaksis', function (Blueprint $table) {
        $table->integer('id_transaksi')->primary();
        $table->date('tanggal');
        $table->integer('total_harga')->default();
    });

        Schema::create('detail_transaksis', function (Blueprint $table) {
        $table->integer('id_detail')->primary();
        $table->integer('id_transaksi')->index();
        $table->integer('id_produk')->index();
        $table->integer('jumlah');
        $table->integer('harga_satuan');
        $table->integer('subtotal');
    });    

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksis');
        Schema::dropIfExists('detail_transaksis');
    }
};
