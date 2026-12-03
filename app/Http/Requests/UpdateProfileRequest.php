<?php

namespace App\Http\Requests;

use App\Models\UserSportLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'favorite_sport_id' => ['nullable', 'integer', Rule::exists('sports', 'id')],
            'skill_levels' => ['nullable', 'array'],
            'skill_levels.*' => ['nullable', 'string', Rule::in(UserSportLevel::LEVELS)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap tidak boleh kosong.',
            'skill_levels.*.in' => 'Level permainan tidak valid.',
        ];
    }
}
