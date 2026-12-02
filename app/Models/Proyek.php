<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proyek extends Model
{
    protected $table = 'proyek';

    protected $fillable = ['booking_id', 'nama_proyek', 'brief', 'keluaran_video', 'status_proyek', 'catatan'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'proyek_id');
    }
}
