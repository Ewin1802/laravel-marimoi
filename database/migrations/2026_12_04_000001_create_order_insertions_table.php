<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit untuk transaksi yang DISISIPKAN belakangan lewat admin
 * (mis. kasir lupa menginput transaksi bulan lalu).
 *
 * Tabel BARU & berdiri sendiri: tabel orders / order_items tidak diubah.
 * Mencatat siapa yang menyisipkan, kapan, alasannya, serta apakah stok
 * dan stamp ikut disesuaikan — supaya bisa dijelaskan saat pemeriksaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_insertions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->unique()
                ->constrained('orders')->cascadeOnDelete();

            $table->foreignId('user_id')->nullable()
                ->constrained('users')->nullOnDelete();

            // Alasan (wajib diisi): mis. "kasir lupa input, pembeli minta struk"
            $table->text('reason');

            // Waktu transaksi yang tercatat pada order saat disisipkan
            $table->string('transaction_time', 32);

            $table->boolean('stock_deducted')->default(false);
            $table->boolean('stamp_awarded')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_insertions');
    }
};
