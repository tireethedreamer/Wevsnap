<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('booking')->restrictOnDelete();
            // Conservative capacity until the team defines parallel crews/events.
            $table->date('tanggal_final')->unique();
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->string('lokasi', 255);
            $table->string('status_jadwal', 30)->default('terkonfirmasi');
            $table->timestamps();
        });
        Schema::create('proyek', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('booking')->restrictOnDelete();
            $table->string('nama_proyek');
            $table->text('brief')->nullable();
            $table->text('keluaran_video')->nullable();
            $table->string('status_proyek', 30)->default('belum_dimulai');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
        Schema::create('penugasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyek')->restrictOnDelete();
            $table->foreignId('pengguna_id')->constrained('users')->restrictOnDelete();
            $table->string('nama_tugas');
            $table->text('deskripsi')->nullable();
            $table->dateTime('deadline')->index();
            $table->string('status_pekerjaan', 30)->default('belum_dikerjakan');
            $table->unsignedTinyInteger('persentase_progres')->default(0);
            $table->timestamps();
        });
        Schema::create('checklist_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan')->restrictOnDelete();
            $table->string('uraian');
            $table->boolean('selesai')->default(false);
            $table->timestamps();
        });
        Schema::create('progres_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan')->restrictOnDelete();
            $table->dateTime('waktu_pembaruan');
            $table->string('status_baru', 30);
            $table->unsignedTinyInteger('persentase_progres');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
        Schema::create('hasil_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan')->restrictOnDelete();
            $table->string('tautan_hasil', 2048);
            $table->string('status_pengiriman', 30)->default('siap_dikirim');
            $table->dateTime('waktu_pencatatan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['hasil_pekerjaan', 'progres_pekerjaan', 'checklist_pekerjaan', 'penugasan', 'proyek', 'jadwal'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
