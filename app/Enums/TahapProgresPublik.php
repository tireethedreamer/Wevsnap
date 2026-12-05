<?php

namespace App\Enums;

enum TahapProgresPublik: string
{
    case SesiFotoVideo = 'sesi_foto_video';
    case Editing = 'editing';

    public function label(): string
    {
        return match ($this) {
            self::SesiFotoVideo => 'Sesi foto/video',
            self::Editing => 'Editing',
        };
    }
}
