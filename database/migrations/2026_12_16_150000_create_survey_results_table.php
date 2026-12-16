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
        Schema::create('survey_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('period', 16);
            $table->string('title');
            $table->date('published_on')->nullable();
            // IKM skala 0-100 dengan dua desimal; mutu (A-D) dihitung dari nilai ini, tidak disimpan.
            $table->decimal('ikm', 5, 2)->nullable();
            $table->json('highlights')->nullable();
            // Infografis: gambar dari pustaka media (bucket publik) beserta teks alternatifnya.
            $table->string('image_path')->nullable();
            $table->string('image_alt')->nullable();
            // Laporan lengkap: disimpan di disk s3_private; diunduh lewat route aplikasi (temporaryUrl).
            $table->string('file_path_s3')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->boolean('is_published')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('survey_results');
    }
};
