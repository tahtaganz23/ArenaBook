<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSparringRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isPlayer();
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', Rule::exists('bookings', 'id')],
            'team_name' => ['required', 'string', 'max:100'],
            'level' => ['required', 'string', Rule::in(['pemula', 'menengah', 'mahir'])],
            'players_needed' => ['required', 'integer', 'min:1', 'max:15'],
            'cost_share' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'team_name.required' => 'Nama tim Anda wajib diisi.',
            'level.in' => 'Level permainan tidak valid.',
            'players_needed.min' => 'Jumlah pemain per tim minimal 1.',
        ];
    }
}
