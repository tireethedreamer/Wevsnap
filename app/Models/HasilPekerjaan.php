<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilPekerjaan extends Model
{
    protected $table = 'hasil_pekerjaan';

    protected $fillable = ['penugasan_id', 'tautan_hasil', 'status_pengiriman', 'waktu_pencatatan'];

    protected function casts(): array
    {
        return ['waktu_pencatatan' => 'datetime'];
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }
}
