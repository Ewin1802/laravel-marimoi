<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan "pajak dipungut instansi".
 *
 * Dipakai ketika pembeli (mis. dinas) membayar sesuai bill, tetapi
 * sebagian yang merupakan pajak langsung diambil dan disetorkan oleh
 * instansi itu sendiri ke kas daerah (RKUD) melalui PPTK.
 *
 * Tabel BERDIRI SENDIRI: tidak mengubah orders / order_items.
 * order_id hanya kolom biasa (tanpa foreign key) agar migrasi aman.
 * Satu order maksimal satu catatan (unique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_withholdings', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('order_id')->unique();

            $table->string('agency_name');          // nama dinas / instansi
            $table->string('pptk_name');            // PPTK yang menandatangani
            $table->unsignedBigInteger('amount');   // pajak yang dipungut & disetor instansi
            $table->date('deposit_date');           // tanggal setor ke RKUD
            $table->string('reference')->nullable(); // NTPN / no. SP2D / no. bukti
            $table->text('notes')->nullable();
            $table->string('proof_path');           // bukti setor / berita acara (disk public)

            $table->foreignId('user_id')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index('deposit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_withholdings');
    }
};
