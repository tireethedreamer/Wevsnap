<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketLayanan extends Model
{
    protected $table = 'paket_layanan';

    protected $fillable = ['nama_paket', 'deskripsi', 'harga', 'durasi_jam', 'aktif'];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'paket_layanan_id');
    }
}