<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetting;
use Illuminate\Http\JsonResponse;

class PublicSettingsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $allowed = [
            'website_name',
            'website_description',
            'logo',
            'default_language',
            'supported_languages',
            'social_links',
            'seo_default_title',
            'seo_default_description',
            'homepage_featured_movie_id',
            'homepage_featured_series_id',
            'homepage_sections',
        ];

        $settings = WebsiteSetting::query()
            ->whereIn('key', $allowed)
            ->get()
            ->mapWithKeys(function (WebsiteSetting $setting): array {
                $value = match ($setting->type) {
                    'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
                    'json' => json_decode($setting->value ?? 'null', true),
                    default => $setting->value,
                };

                return [$setting->key => $value];
            });

        return response()->json([
            'data' => $settings,
            'message' => 'Public settings loaded',
        ]);
    }
}
