<?php

namespace XBB\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XBB\Actions\Resource\DeleteResource;
use XBB\Actions\Resource\GetResourcePreview;
use XBB\Actions\Resource\RecordResourceDownload;
use XBB\Actions\Resource\ServeResourceFile;
use XBB\Models\Properties\ResourceType;
use XBB\Models\Resource;
use XBB\Support\Markdown;

class ResourceController extends Controller
{
    public function raw(Request $request, Resource $resource, RecordResourceDownload $recordResourceDownload, ServeResourceFile $serveResourceFile): Response|StreamedResponse|RedirectResponse
    {
        if ($resource->type === ResourceType::LINK) {
            // For a link there is no file to serve: following it is a redirect,
            // which counts as a download.
            $recordResourceDownload($resource);

            return redirect()->away($resource->data);
        }

        if ($resource->has_inline_content) {
            return response($resource->data, 200, [
                'Content-Type' => $resource->mime ?: 'text/plain',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $serveResourceFile($request, $resource, $this->fileHeaders($resource));
    }

    public function thumbnail(Request $request, Resource $resource, GetResourcePreview $getResourcePreview)
    {
        if ($resource->preview_is_pending && $request->has('probe')) {
            abort(425);
        }

        return $getResourcePreview($resource, $request->input('w'), $request->input('h'), $request->input('q')) ?? abort(404);
    }

    public function download(Resource $resource, RecordResourceDownload $recordResourceDownload): Response|StreamedResponse|RedirectResponse
    {
        $recordResourceDownload($resource);

        if ($resource->type === ResourceType::LINK) {
            return redirect()->away($resource->data);
        }

        if ($resource->has_inline_content) {
            return response($resource->data, 200, [
                'Content-Type' => $resource->mime ?: 'text/plain',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Disposition' => 'attachment; filename="'.addslashes($resource->filename ?? $resource->code).'"',
            ]);
        }

        return Storage::response($resource->storage_path, $resource->filename, $this->fileHeaders($resource), 'attachment');
    }

    /**
     * The storage detects the type of a file from its bytes, which cannot tell
     * Markdown from plain text.
     *
     * @return array<string, string>
     */
    private function fileHeaders(Resource $resource): array
    {
        return $resource->mime === Markdown::MIME ? ['Content-Type' => Markdown::MIME] : [];
    }

    /**
     * Delete a resource through a permanent signed URL, as used by ShareX's
     * "DeletionURL". The route's `signed` middleware validates the signature, so
     * possession of the URL is the authorization — no ownership check is needed.
     */
    public function delete(Resource $resource, DeleteResource $deleteResource): RedirectResponse
    {
        $deleteResource($resource, auth()->user());

        return redirect()->route('dashboard');
    }
}
