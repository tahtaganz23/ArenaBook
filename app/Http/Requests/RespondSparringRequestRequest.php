<?php

namespace App\Http\Requests;

use App\Models\SparringRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondSparringRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sparringRequest = $this->route('sparringRequest');

        return $sparringRequest instanceof SparringRequest
            && $this->user()?->can('respondRequest', $sparringRequest->sparring);
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['accepted', 'rejected'])],
        ];
    }
}
