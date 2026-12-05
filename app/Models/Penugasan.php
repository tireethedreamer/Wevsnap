<?php

namespace App\Models;

use App\Enums\TahapProgresPublik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penugasan extends Model
{
    protected $table = 'penugasan';

    protected $fillable = ['proyek_id', 'pengguna_id', 'nama_tugas', 'deskripsi', 'deadline', 'status_pekerjaan', 'persentase_progres', 'tahap_publik'];

    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'persentase_progres' => 'integer',
            'tahap_publik' => TahapProgresPublik::class,
        ];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(ChecklistPekerjaan::class, 'penugasan_id');
    }

    public function progres(): HasMany
    {
        return $this->hasMany(ProgresPekerjaan::class, 'penugasan_id');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(HasilPekerjaan::class, 'penugasan_id');
    }
}
