<?php

namespace App\Http\Requests;

use App\Models\Movie;
use App\Models\Series;
use Illuminate\Foundation\Http\FormRequest;

class WatchlistRequest extends FormRequest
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
        ];
    }

    public function watchable(): Movie|Series
    {
        return $this->validated('movie_id')
            ? Movie::query()->where('id', $this->validated('movie_id'))->where('is_published', true)->firstOrFail()
            : Series::query()->where('id', $this->validated('series_id'))->where('is_published', true)->firstOrFail();
    }
}
