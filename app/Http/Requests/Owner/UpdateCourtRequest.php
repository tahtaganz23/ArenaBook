<?php

namespace App\Http\Requests\Owner;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCourtRequest extends FormRequest
{
    public function authorize(): bool
    {
        $court = $this->route('court');
        $venue = $this->route('venue');

        return $court instanceof Court
            && $venue instanceof Venue
            && $court->venue_id === $venue->id
            && ($this->user()?->can('manage', $court) ?? false);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'floor_type' => ['nullable', 'string', 'max:60'],
            'price_per_hour' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'peak_price' => ['nullable', 'integer', 'min:10000', 'max:10000000'],
            'peak_start_time' => ['nullable', 'date_format:H:i'],
            'peak_end_time' => ['nullable', 'date_format:H:i', 'after:peak_start_time'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('peak_price') && (! $this->filled('peak_start_time') || ! $this->filled('peak_end_time'))) {
                    $validator->errors()->add('peak_price', 'Jam mulai dan selesai tarif sibuk wajib diisi.');
                }

                if ($this->filled('peak_start_time') && ! $this->filled('peak_price')) {
                    $validator->errors()->add('peak_price', 'Tarif sibuk wajib diisi jika jam sibuk dikonfigurasi.');
                }
            },
        ];
    }
}
