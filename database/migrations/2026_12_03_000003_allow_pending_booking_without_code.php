<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            $table->string('kode_booking', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('booking')->whereNull('kode_booking')->exists()) {
            throw new RuntimeException('Rollback tidak dapat dilakukan selama ada booking tanpa kode. Jangan membuat kode atau menghapus pengajuan secara otomatis.');
        }
        Schema::table('booking', function (Blueprint $table) {
            $table->string('kode_booking', 20)->nullable(false)->change();
        });
    }
};
