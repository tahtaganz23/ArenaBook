<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === User::ROLE_PLAYER;
    }

    public function rules(): array
    {
        return [
            'court_id' => ['required', 'integer', Rule::exists('courts', 'id')],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hours' => ['required', 'array', 'min:1', 'max:12'],
            'hours.*' => ['required', 'integer', 'min:0', 'max:23'],
        ];
    }

    public function messages(): array
    {
        return [
            'court_id.required' => 'Pilih lapangan terlebih dahulu.',
            'date.required' => 'Tanggal main wajib dipilih.',
            'date.after_or_equal' => 'Tanggal main tidak boleh di masa lalu.',
            'hours.required' => 'Pilih minimal 1 slot jam yang tersedia.',
            'hours.min' => 'Pilih minimal 1 slot jam yang tersedia.',
        ];
    }
}
