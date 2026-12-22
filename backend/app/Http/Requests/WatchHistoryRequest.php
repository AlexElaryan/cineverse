<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WatchHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'movie_id' => ['required_without:episode_id', 'nullable', 'uuid', 'exists:movies,id'],
            'episode_id' => ['required_without:movie_id', 'nullable', 'uuid', 'exists:episodes,id'],
            'position_seconds' => ['required', 'integer', 'min:0'],
            'duration_seconds' => ['nullable', 'integer', 'min:1'],
            'completed' => ['sometimes', 'boolean'],
        ];
    }
}
