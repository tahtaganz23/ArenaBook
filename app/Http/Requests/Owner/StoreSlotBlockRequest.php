<?php

namespace App\Http\Requests\Owner;

use App\Models\Court;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Support\Carbon;

class StoreSlotBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $court = Court::query()->find($this->input('court_id'));

        return $court instanceof Court && ($this->user()?->can('manage', $court) ?? false);
    }

    public function rules(): array
    {
        return [
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'regex:/^(?:[01]\d|2[0-3]):00$/'],
            'end_time' => ['required', 'regex:/^(?:(?:[01]\d|2[0-3]):00|24:00)$/'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('date') || $validator->errors()->has('start_time') || $validator->errors()->has('end_time')) {
                    return;
                }

                if ($this->input('end_time') <= $this->input('start_time')) {
                    $validator->errors()->add('end_time', 'Jam selesai harus setelah jam mulai.');
                }

                if (Carbon::parse($this->input('date'))->isToday() && $this->input('start_time') <= now()->format('H:i')) {
                    $validator->errors()->add('start_time', 'Slot yang sudah dimulai tidak dapat diblokir.');
                }
            },
        ];
    }
}
