<?php

namespace App\Http\Requests\Owner;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $booking = $this->route('booking');
        $booking?->loadMissing('court.venue');

        return $booking instanceof Booking
            && $this->user()?->isOwner()
            && $booking->court?->venue?->owner_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['verified', 'rejected'])],
            'note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ];
    }
}
