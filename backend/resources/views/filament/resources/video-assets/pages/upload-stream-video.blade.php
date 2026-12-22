<x-filament-panels::page>
    <div
        id="stream-upload"
        data-api-base="{{ url('/api/v1/admin/video-assets') }}"
        data-csrf-token="{{ csrf_token() }}"
        data-video-driver="{{ config('services.video_stream.driver', 'local') }}"
        class="space-y-6"
    >
        <x-filament::section>
            <x-slot name="heading">
                {{ config('services.video_stream.driver', 'local') === 'cloudflare' ? 'Upload a video to Cloudflare Stream' : 'Upload a video to private local storage' }}
            </x-slot>
            <x-slot name="description">
                {{ config('services.video_stream.driver', 'local') === 'cloudflare'
                    ? 'Video bytes are uploaded directly to Cloudflare over resumable TUS. The API token and video files are never stored in Cineverse.'
                    : 'Video files are stored privately on this Laravel server and delivered only for published, authorized playback.' }}
            </x-slot>

            <form id="stream-upload-form" class="space-y-5">
                <div class="grid gap-5 md:grid-cols-2">
                    <label class="space-y-2">
                        <span class="text-sm font-medium">Video title</span>
                        <input id="stream-name" required maxlength="255" class="fi-input w-full rounded-lg border-gray-300 shadow-sm" />
                    </label>
                    <label class="space-y-2">
                        <span class="text-sm font-medium">Attach to</span>
                        <select id="stream-content-type" class="fi-input w-full rounded-lg border-gray-300 shadow-sm">
                            <option value="movie">Movie</option>
                            <option value="episode">Episode</option>
                        </select>
                    </label>
                </div>

                <label class="block space-y-2">
                    <span class="text-sm font-medium">Find content</span>
                    <input id="stream-content-search" type="search" autocomplete="off" placeholder="Search movies or episodes" class="fi-input w-full rounded-lg border-gray-300 shadow-sm" />
                </label>
                <label class="block space-y-2">
                    <span class="text-sm font-medium">Content assignment</span>
                    <select id="stream-content-id" required class="fi-input w-full rounded-lg border-gray-300 shadow-sm">
                        <option value="">Search to select a movie or episode</option>
                    </select>
                </label>

                <label class="block space-y-2">
                    <span class="text-sm font-medium">Video file</span>
                    <input id="stream-file" type="file" accept="video/*" required class="fi-input w-full" />
                </label>

                <div class="flex flex-wrap gap-3">
                    <x-filament::button id="stream-upload-submit" type="submit" icon="heroicon-o-arrow-up-tray">
                        Start upload
                    </x-filament::button>
                    <x-filament::button id="stream-upload-pause" type="button" color="gray" disabled>
                        Pause
                    </x-filament::button>
                </div>

                <div id="stream-upload-progress-wrap" class="hidden space-y-2" role="status" aria-live="polite">
                    <div class="flex justify-between text-sm">
                        <span id="stream-upload-status">Preparing upload</span>
                        <span id="stream-upload-percent">0%</span>
                    </div>
                    <progress id="stream-upload-progress" max="100" value="0" class="h-2 w-full"></progress>
                </div>
                <p id="stream-upload-error" class="hidden text-sm text-danger-600" role="alert"></p>
            </form>
        </x-filament::section>

        @if ($uploadSessions->isNotEmpty())
            <x-filament::section>
                <x-slot name="heading">Existing upload sessions</x-slot>
                <div class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($uploadSessions as $asset)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-medium">{{ $asset->name ?? $asset->provider_asset_id }}</p>
                                <p class="text-sm text-gray-500">
                                    {{ $asset->assetable?->title ?? $asset->assetable?->name ?? 'Unassigned content' }}
                                    · {{ ucfirst($asset->status) }}
                                </p>
                            </div>
                            <x-filament::button
                                type="button"
                                color="gray"
                                size="sm"
                                data-resume-asset="{{ $asset->id }}"
                                data-resume-status="{{ $asset->status }}"
                            >
                                {{ $asset->status === 'error' ? 'Retry with a new file' : 'Resume with the same file' }}
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    </div>

    @vite('resources/js/video-upload.js')
</x-filament-panels::page>
