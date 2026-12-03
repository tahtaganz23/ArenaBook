<?php

namespace App\Http\Requests;

use App\Models\Sparring;
use Illuminate\Foundation\Http\FormRequest;

class CloseSparringRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sparring = $this->route('sparring');

        return $sparring instanceof Sparring
            && $this->user()?->can('close', $sparring);
    }

    public function rules(): array
    {
        return [
            'match_score' => ['required', 'string', 'max:50'],
            'sportsmanship_rating' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'match_score.required' => 'Skor akhir pertandingan wajib diisi.',
            'sportsmanship_rating.min' => 'Rating sportivitas minimal 1.',
            'sportsmanship_rating.max' => 'Rating sportivitas maksimal 5.',
        ];
    }
}
