<?php

namespace App\Http\Requests;

use App\Models\VideoAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStreamUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', VideoAsset::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'assetable_type' => ['required', Rule::in(['movie', 'episode'])],
            'assetable_id' => [
                'required',
                'uuid',
                Rule::exists($this->input('assetable_type') === 'episode' ? 'episodes' : 'movies', 'id'),
            ],
            'file_name' => ['required', 'string', 'max:255'],
            'file_type' => ['required', Rule::in([
                'video/mp4',
                'video/quicktime',
                'video/webm',
                'video/x-matroska',
                'video/x-msvideo',
                'video/x-m4v',
                'video/mpeg',
                'video/ogg',
            ])],
            'file_size' => [
                'required',
                'integer',
                'min:1',
                'max:'.config('services.cloudflare.stream.max_upload_bytes'),
            ],
        ];
    }
}
