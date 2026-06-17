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
        Schema::create('presensi', function (Blueprint $table) {
            $table->id('id_presensi');
            $table->unsignedBigInteger('id_pegawai');
            $table->date('tanggal');
            $table->enum('status_hadir', ['hadir', 'alpa']);
            $table->time('jam_masuk')->nullable()->comment('null jika alpa');
            $table->time('jam_keluar')->nullable()->comment('null jika alpa');
            $table->time('jam_masuk_normal')->default('09:00:00');
            $table->time('jam_keluar_normal')->default('17:00:00');
            $table->integer('terlambat_menit')->default(0);
            $table->integer('lembur_menit')->default(0);
            $table->timestamps();

            $table->foreign('id_pegawai')
                ->references('id_pegawai')->on('pegawai')
                ->onDelete('cascade');

            // Satu pegawai hanya punya satu baris presensi per tanggal
            $table->unique(['id_pegawai', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
