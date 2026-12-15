<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Berkas PDF yang diunggah langsung di blok Page Builder. Berkasnya ada di bucket privat; yang
     * dikirim ke peramban hanya `uuid` (tanpa path penyimpanan). Dibuka lewat rute unduh aplikasi
     * selama halaman yang memuatnya terbit.
     */
    public function up(): void
    {
        Schema::create('block_files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('path')->unique();
            // Nama untuk tampilan (judul kartu bila blok tidak diberi judul), bukan untuk path atau header.
            $table->string('name', 150);
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('block_files');
    }
};
