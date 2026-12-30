<?php

namespace XBB\Actions\Admin;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
use XBB\Support\Updater;

class CheckForUpdate
{
    private const RELEASES_KEY = 'xbb-released-versions';

    public function __construct(private readonly Updater $updater) {}

    /**
     * Resolve the current version and the latest release on Packagist. Pre-releases
     * are only offered to an installation that is not on a stable release itself.
     *
     * @return array{current: string, latest: ?string, updateAvailable: bool}
     */
    public function __invoke(bool $force = false): array
    {
        $current = $this->updater->currentVersion();

        $latest = collect($this->releasedVersions($force))
            ->unless(
                $this->updater->isPreRelease($current),
                fn ($versions) => $versions->reject(fn (string $version) => $this->updater->isPreRelease($version)),
            )
            ->sort(fn (string $a, string $b) => version_compare($a, $b))
            ->last();

        $updateAvailable = $latest !== null
            && ($this->updater->isDevVersion($current) || version_compare($latest, $current, '>'));

        return [
            'current' => $current,
            'latest' => $latest,
            'updateAvailable' => $updateAvailable,
        ];
    }

    /**
     * Cached lookup of every released version. Failures are never cached so a
     * transient Packagist outage does not pin an empty result for the whole TTL.
     *
     * @return list<string>
     */
    private function releasedVersions(bool $force): array
    {
        if ($force) {
            Cache::forget(self::RELEASES_KEY);
        }

        $cached = Cache::get(self::RELEASES_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        $versions = $this->fetchReleasedVersions();

        if ($versions !== []) {
            Cache::put(self::RELEASES_KEY, $versions, config('updater.cache_ttl'));
        }

        return $versions;
    }

    /**
     * @return list<string>
     */
    private function fetchReleasedVersions(): array
    {
        $package = config('updater.package');

        try {
            $response = Http::timeout(10)->get(config('updater.packagist_url'));
        } catch (Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        return collect($response->json('packages.'.$package, []))
            ->pluck('version')
            ->filter(fn ($version) => is_string($version))
            ->map(fn (string $version) => ltrim($version, 'vV'))
            ->reject(fn (string $version) => $version === '' || $this->updater->isDevVersion($version))
            ->values()
            ->all();
    }
}
