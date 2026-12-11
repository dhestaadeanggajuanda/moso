<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pustaka media: daftar gambar publik yang pernah diunggah lewat aplikasi, supaya bisa
     * dipilih ulang tanpa mengunggah lagi. Berkasnya sendiri ada di bucket publik.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            // Folder di bucket ("articles", "agendas", ...): jenis penggunaan saat diunggah.
            $table->string('folder', 60)->index();
            // Nama untuk tampilan; null pada berkas lama yang diimpor tanpa nama aslinya.
            $table->string('name')->nullable();
            $table->string('alt')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
