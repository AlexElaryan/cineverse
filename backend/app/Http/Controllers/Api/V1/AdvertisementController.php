<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdEvent;
use App\Models\AdPlacement;
use App\Models\Advertisement;
use App\Support\PublicMediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdvertisementController extends Controller
{
    public function placement(Request $request, string $placement): JsonResponse
    {
        $placementModel = AdPlacement::query()
            ->where('slug', $placement)
            ->where('is_active', true)
            ->first();

        if (! $placementModel) {
            return response()->json(['data' => []]);
        }
        if ($placementModel->provider !== 'direct') {
            return response()->json(['data' => []]);
        }

        $locale = strtolower(trim((string) $request->query('locale', 'en')));
        $now = now();
        $advertisements = $placementModel->advertisements()
            ->where('is_active', true)
            ->where(function ($query) use ($now): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByDesc('priority')
            ->get()
            ->filter(function (Advertisement $advertisement) use ($locale): bool {
                $targets = $advertisement->locale_targets;
                if (! is_array($targets) || $targets === []) {
                    return true;
                }

                $targets = array_map(fn ($item): string => strtolower((string) $item), $targets);

                return in_array($locale, $targets, true);
            })
            ->filter(fn (Advertisement $advertisement): bool => $advertisement->impression_limit === null
                || $advertisement->impressions_count < $advertisement->impression_limit)
            ->values();

        $selected = $advertisements->isEmpty()
            ? []
            : $this->rotate($advertisements);

        return response()->json([
            'data' => collect($selected)->map(fn (Advertisement $advertisement): array => [
                'id' => $advertisement->id,
                'title' => $advertisement->title,
                'image_url' => PublicMediaUrl::resolve($advertisement->image_url),
                'provider' => $placementModel->provider,
                'vast_url' => $placementModel->provider === 'ima' ? $advertisement->vast_url : null,
            ]),
        ]);
    }

    public function impression(Request $request, Advertisement $advertisement): JsonResponse
    {
        abort_unless($this->isCampaignActive($advertisement), 404);
        $validated = $request->validate([
            'event_id' => ['required', 'uuid'],
            'consent' => ['required', 'in:all'],
        ]);

        DB::transaction(function () use ($advertisement, $validated, $request): void {
            $lockedAdvertisement = Advertisement::query()
                ->with('placement')
                ->lockForUpdate()
                ->findOrFail($advertisement->id);
            if (! $this->isCampaignActive($lockedAdvertisement)
                || AdEvent::query()->where('event_id', $validated['event_id'])->exists()) {
                return;
            }

            AdEvent::query()->create([
                'event_id' => $validated['event_id'],
                'advertisement_id' => $lockedAdvertisement->id,
                'ad_placement_id' => $lockedAdvertisement->ad_placement_id,
                'user_id' => $request->user()?->id,
                'event_type' => 'impression',
                'session_id' => $request->hasSession() ? $request->session()->getId() : null,
                'ip_hash' => hash('sha256', $request->ip() ?? ''),
                'user_agent_hash' => hash('sha256', (string) $request->userAgent()),
                'occurred_at' => now(),
            ]);

            $lockedAdvertisement->increment('impressions_count');
        });

        return response()->json(['data' => null, 'message' => 'Impression recorded']);
    }

    public function click(Request $request, Advertisement $advertisement): RedirectResponse
    {
        abort_unless($this->isCampaignActive($advertisement), 404);
        $destination = $advertisement->destination_url;
        abort_unless(is_string($destination) && filter_var($destination, FILTER_VALIDATE_URL), 404);
        $parts = parse_url($destination);
        abort_unless(in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true), 404);
        abort_unless(! isset($parts['user']) && ! isset($parts['pass']), 404);

        $eventId = (string) $request->query('event_id', (string) Str::uuid());
        if (
            $request->query('consent') === 'all'
            && preg_match('/^[0-9a-f-]{36}$/i', $eventId)
        ) {
            DB::transaction(function () use ($advertisement, $request, $eventId): void {
                if (! AdEvent::query()->where('event_id', $eventId)->exists()) {
                    AdEvent::query()->create([
                        'event_id' => $eventId,
                        'advertisement_id' => $advertisement->id,
                        'ad_placement_id' => $advertisement->ad_placement_id,
                        'user_id' => $request->user()?->id,
                        'event_type' => 'click',
                        'session_id' => $request->hasSession() ? $request->session()->getId() : null,
                        'ip_hash' => hash('sha256', $request->ip() ?? ''),
                        'user_agent_hash' => hash('sha256', (string) $request->userAgent()),
                        'occurred_at' => now(),
                    ]);
                }
            });
        }

        return redirect()->away($destination);
    }

    private function rotate($advertisements): array
    {
        if ($advertisements->count() === 1) {
            return [$advertisements->first()];
        }

        $weighted = $advertisements
            ->map(fn (Advertisement $advertisement): array => [
                'advertisement' => $advertisement,
                'weight' => max(1, $advertisement->priority + 1),
            ]);

        $total = $weighted->sum('weight');
        $pick = random_int(1, (int) $total);
        $running = 0;
        foreach ($weighted as $item) {
            $running += $item['weight'];
            if ($pick <= $running) {
                return [$item['advertisement']];
            }
        }

        return [$advertisements->first()];
    }

    private function isCampaignActive(Advertisement $advertisement): bool
    {
        $now = now();

        return $advertisement->is_active
            && $advertisement->placement?->is_active
            && ($advertisement->starts_at === null || $advertisement->starts_at <= $now)
            && ($advertisement->ends_at === null || $advertisement->ends_at >= $now)
            && ($advertisement->impression_limit === null
                || $advertisement->impressions_count < $advertisement->impression_limit);
    }
}
