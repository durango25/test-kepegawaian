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
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id('id_pegawai');
            $table->string('nama', 150);
            $table->enum('gelar', ['SMA', 'D3', 'S1', 'S2']);
            $table->unsignedBigInteger('id_jabatan');
            $table->timestamps();

            $table->foreign('id_jabatan')
                ->references('id_jabatan')->on('jabatan')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
