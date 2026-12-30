<?php

namespace App\Http\Requests\User\ZakatFitrah;

use Illuminate\Foundation\Http\FormRequest;

class ReturnPelaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['catatan_verifikasi' => 'required|string|max:500'];
    }
}
