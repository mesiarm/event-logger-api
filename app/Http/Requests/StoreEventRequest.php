<?php

namespace App\Http\Requests;

use App\Rules\ValidJsonPayload;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authentication and ability checks are handled by route middleware.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_.:-]+$/'],
            'payload' => ['required', 'array', new ValidJsonPayload],
        ];
    }
}
