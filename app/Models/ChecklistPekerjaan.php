<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistPekerjaan extends Model
{
    protected $table = 'checklist_pekerjaan';

    protected $fillable = ['penugasan_id', 'uraian', 'selesai'];

    protected function casts(): array
    {
        return ['selesai' => 'boolean'];
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }
}
