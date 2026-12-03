<?php

namespace App\Http\Requests\Owner;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOperatingHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        $venue = $this->route('venue');

        return $venue instanceof Venue && ($this->user()?->can('manage', $venue) ?? false);
    }

    public function rules(): array
    {
        return [
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'hours.*.open_time' => ['required', 'regex:/^(?:[01]\d|2[0-3]):00$/'],
            'hours.*.close_time' => ['required', 'regex:/^(?:(?:[01]\d|2[0-3]):00|24:00)$/'],
            'hours.*.is_closed' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->input('hours', []) as $index => $hours) {
                    if (
                        ! ($hours['is_closed'] ?? false)
                        && isset($hours['open_time'], $hours['close_time'])
                        && $hours['close_time'] <= $hours['open_time']
                    ) {
                        $validator->errors()->add("hours.{$index}.close_time", 'Jam tutup harus setelah jam buka.');
                    }
                }
            },
        ];
    }
}
