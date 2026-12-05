<?php

namespace App\Models;

use App\Enums\StatusBooking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $table = 'booking';

    protected $fillable = [
        'kode_booking', 'klien_id', 'paket_layanan_id', 'tanggal_pengajuan',
        'jenis_acara', 'tanggal_diminta', 'tanggal_alternatif', 'lokasi',
        'catatan', 'alasan_penolakan', 'status_booking',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_diminta' => 'date',
            'tanggal_alternatif' => 'date',
            'status_booking' => StatusBooking::class,
        ];
    }

    public function klien(): BelongsTo
    {
        return $this->belongsTo(Klien::class, 'klien_id');
    }

    public function jadwal(): HasOne
    {
        return $this->hasOne(Jadwal::class, 'booking_id');
    }

    public function proyek(): HasOne
    {
        return $this->hasOne(Proyek::class, 'booking_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketLayanan::class, 'paket_layanan_id');
    }
}
