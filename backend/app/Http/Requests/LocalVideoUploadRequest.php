<?php

namespace App\Http\Requests;

use App\Models\VideoAsset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocalVideoUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', VideoAsset::class) ?? false;
    }

    public function rules(): array
    {
        $mimeTypes = config('services.video_stream.local_allowed_mime_types', []);
        $maximumKilobytes = max(
            1,
            intdiv((int) config('services.video_stream.local_max_upload_bytes', 21474836480) + 1023, 1024),
        );

        return [
            'name' => ['required', 'string', 'max:255'],
            'assetable_type' => ['required', Rule::in(['movie', 'episode'])],
            'assetable_id' => [
                'required',
                'uuid',
                Rule::exists($this->input('assetable_type') === 'episode' ? 'episodes' : 'movies', 'id'),
            ],
            'file' => [
                'required',
                'file',
                'mimetypes:'.implode(',', $mimeTypes),
                'max:'.$maximumKilobytes,
            ],
        ];
    }
}
