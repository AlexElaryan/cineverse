<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'movie_id' => ['required_without:series_id', 'nullable', 'uuid', 'exists:movies,id'],
            'series_id' => ['required_without:movie_id', 'nullable', 'uuid', 'exists:series,id'],
            'rating' => ['required', 'numeric', 'between:1,10'],
            'body' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
