<?php

namespace App\Http\Requests\Admin;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVenueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $venue = $this->route('venue');

        return $venue instanceof Venue && ($this->user()?->can('review', $venue) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([Venue::STATUS_APPROVED, Venue::STATUS_REJECTED])],
        ];
    }
}
