<?php

namespace App\Http\Requests\Admin;

use App\Models\Sparring;
use Illuminate\Foundation\Http\FormRequest;

class ModerateSparringRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sparring = $this->route('sparring');

        return $sparring instanceof Sparring && ($this->user()?->isAdmin() ?? false);
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
