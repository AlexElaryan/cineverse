<?php

namespace App\Http\Requests;

use App\Models\VideoAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RetryStreamUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', VideoAsset::class) ?? false;
    }

    public function rules(): array
    {
        return [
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
