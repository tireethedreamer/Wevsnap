<?php

namespace App\Http\Requests;

use Illuminate\Support\Arr;

class UpdateClientRequest extends StoreBookingRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() === true;
    }

    public function rules(): array
    {
        return Arr::only(parent::rules(), ['nama', 'nomor_whatsapp']);
    }
}
