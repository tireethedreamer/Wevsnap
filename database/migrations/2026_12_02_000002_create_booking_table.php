<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 20)->unique();
            $table->foreignId('klien_id')->constrained('klien')->restrictOnDelete();
            $table->foreignId('paket_layanan_id')->constrained('paket_layanan')->restrictOnDelete();
            $table->dateTime('tanggal_pengajuan');
            $table->string('jenis_acara', 100);
            $table->date('tanggal_diminta')->index();
            $table->date('tanggal_alternatif')->nullable();
            $table->string('lokasi', 255);
            $table->text('catatan')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->string('status_booking', 30)->default('menunggu_konfirmasi')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking');
    }
};