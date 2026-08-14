<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel master daftar aplikasi/platform.
     * Contoh isi: CEREBRUM, JADIASN, JADIBUMN, JADIPOLISI, dst
     * (sesuai legend chart di dashboard).
     */
    public function up(): void
    {
        Schema::create('apps', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();   // CEREBRUM, JADIASN, dst
            $table->string('name');              // Nama tampilan
            $table->string('color', 7)->nullable(); // hex warna untuk chart, misal #7C6FF0
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apps');
    }
};