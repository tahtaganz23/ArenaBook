<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        $booking = $this->route('booking');

        return $booking instanceof Booking
            && $this->user()?->can('uploadPayment', $booking);
    }

    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'proof.required' => 'Pilih file bukti transfer (JPG/PNG, maks 2 MB) terlebih dahulu.',
            'proof.image' => 'Format file harus JPG atau PNG.',
            'proof.mimes' => 'Format file harus JPG atau PNG.',
            'proof.max' => 'Ukuran file maksimal 2 MB sesuai ketentuan.',
        ];
    }
}
