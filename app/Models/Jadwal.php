<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = ['booking_id', 'tanggal_final', 'waktu_mulai', 'waktu_selesai', 'lokasi', 'status_jadwal'];

    protected function casts(): array
    {
        return ['tanggal_final' => 'date'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
