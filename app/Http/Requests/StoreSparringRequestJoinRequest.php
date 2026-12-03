<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreSparringRequestJoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === User::ROLE_PLAYER;
    }

    public function rules(): array
    {
        return [
            'team_name' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'team_name.required' => 'Nama tim Anda wajib diisi.',
            'message.required' => 'Pesan singkat untuk kapten lawan wajib diisi.',
        ];
    }
}
