<?php

namespace XBB\Actions\Resource;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use XBB\Events\Resource\ResourceContentUpdated;
use XBB\Exceptions\QuotaExceededException;
use XBB\Jobs\GenerateResourcePreview;
use XBB\Models\Properties\ResourceType;
use XBB\Models\Resource;
use XBB\Models\User;

class UpdatePasteContent
{
    /**
     * Replace the text of a paste in place. Its code, filename and extension stay
     * as they are, so every link already shared keeps working.
     */
    public function __invoke(Resource $resource, string $content, ?User $causer = null): Resource
    {
        if (! $resource->has_inline_content) {
            throw new InvalidArgumentException('Only the content of a paste can be edited.');
        }

        $fingerprint = sha1($content);

        if ($fingerprint === $resource->fingerprint) {
            return $resource;
        }

        $this->ensureWithinQuota($resource, strlen($content));

        $orphans = DB::transaction(function () use ($resource, $content, $fingerprint) {
            $previousFiles = array_filter([
                $resource->storage_path,
                $resource->has_preview ? $resource->preview_path : null,
            ]);
            $previousFingerprint = $resource->fingerprint;

            // Inherit the preview of identical content, exactly as a new upload does.
            $existing = Resource::query()->where('fingerprint', $fingerprint)->first();

            $resource->update([
                'data' => $content,
                'size' => strlen($content),
                'fingerprint' => $fingerprint,
                'preview_type' => $existing->preview_type ?? ResourceType::FUTURE,
                'preview_extension' => $existing?->preview_extension,
            ]);

            // Files are shared between duplicates: a file uploaded with the old content
            // may since have been deleted, leaving this paste as the last reference.
            return Resource::query()->where('fingerprint', $previousFingerprint)->exists() ? [] : $previousFiles;
        });

        Storage::delete($orphans);
        GenerateResourcePreview::dispatch($resource);

        event(new ResourceContentUpdated($resource, $causer));

        return $resource;
    }

    private function ensureWithinQuota(Resource $resource, int $newSize): void
    {
        $user = $resource->user;
        $growth = $newSize - (int) $resource->size;

        // Shrinking a paste is always allowed, even for a user who is over quota.
        if ($user->hasUnlimitedQuota() || $growth <= 0) {
            return;
        }

        $used = $user->storageUsed();

        if (($used + $growth) > $user->quota) {
            throw new QuotaExceededException($user->quota, $used, $growth);
        }
    }
}
