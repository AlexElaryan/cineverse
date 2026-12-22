<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\VideoAsset;
use App\Services\CloudflareWebhookVerifier;
use App\Services\VideoAssetStatusUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use JsonException;

class CloudflareStreamWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        CloudflareWebhookVerifier $verifier,
        VideoAssetStatusUpdater $statusUpdater,
    ): JsonResponse {
        $rawBody = $request->getContent();

        if (! $verifier->verify($rawBody, $request->header('Webhook-Signature'))) {
            return response()->json(['message' => 'Invalid webhook signature'], 401);
        }

        try {
            $payload = json_decode($rawBody, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['message' => 'Invalid webhook payload'], 400);
        }

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid webhook payload'], 400);
        }

        $validation = Validator::make($payload, [
            'uid' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{8,128}$/'],
            'status' => ['required', 'array'],
            'status.state' => ['required', 'string', 'max:30'],
            'status.pctComplete' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'readyToStream' => ['nullable', 'boolean'],
            'duration' => ['nullable', 'numeric', 'min:0'],
            'modified' => ['nullable', 'date'],
        ]);

        if ($validation->fails()) {
            return response()->json(['message' => 'Invalid webhook payload'], 422);
        }

        $asset = VideoAsset::query()
            ->where('provider', 'cloudflare_stream')
            ->where('provider_asset_id', $payload['uid'])
            ->first();

        if ($asset) {
            $statusUpdater->apply($asset, $payload);
        }

        return response()->json(['message' => 'Webhook processed']);
    }
}
