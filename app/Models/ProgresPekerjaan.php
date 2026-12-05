<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgresPekerjaan extends Model
{
    protected $table = 'progres_pekerjaan';

    protected $fillable = ['penugasan_id', 'waktu_pembaruan', 'status_baru', 'persentase_progres', 'catatan'];

    protected function casts(): array
    {
        return ['waktu_pembaruan' => 'datetime', 'persentase_progres' => 'integer'];
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }
}
