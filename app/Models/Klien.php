<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Klien extends Model
{
    protected $table = 'klien';

    protected $fillable = ['nama', 'nomor_whatsapp'];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'klien_id');
    }
}