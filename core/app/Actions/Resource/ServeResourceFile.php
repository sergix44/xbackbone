<?php

namespace XBB\Actions\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XBB\Models\Resource;

class ServeResourceFile
{
    /**
     * Stream the stored file, or only the part named in the Range header. Browsers
     * ask for parts to seek in a video, and Safari does not play one without them.
     *
     * The type is the one detected at upload: S3 does not know it, and FTP and SFTP
     * would download the whole file to find out.
     */
    public function __invoke(Request $request, Resource $resource): Response|StreamedResponse
    {
        $response = Storage::response($resource->storage_path, $resource->filename, ['Content-Type' => $resource->mime]);
        $response->headers->set('Accept-Ranges', 'bytes');

        $size = (int) $response->headers->get('Content-Length');
        $range = $this->requestedRange($request, $size);
        [$first, $last] = $range ?? [0, $size - 1];
        $length = $last - $first + 1;

        if ($range !== null) {
            if ($first > $last) {
                return response('', 416, ['Accept-Ranges' => 'bytes', 'Content-Range' => "bytes */$size"]);
            }

            $response->setStatusCode(206);
            $response->headers->set('Content-Range', "bytes $first-$last/$size");
            $response->headers->set('Content-Length', (string) $length);
        }

        return $response->setCallback(function () use ($resource, $first, $length) {
            $stream = Storage::readStream($resource->storage_path);
            $output = fopen('php://output', 'wb');

            // Relative to the current position, so it also works on a stream that cannot go back.
            fseek($stream, $first, SEEK_CUR);

            // In pieces, because PHP may keep what is written at once in its output buffer.
            while ($length > 0 && $sent = stream_copy_to_stream($stream, $output, min($length, 1024 * 1024))) {
                $length -= $sent;
            }

            fclose($stream);
        });
    }

    /**
     * The first and the last byte to send, or null for the whole file. When the file
     * has no byte in the requested range, the first one comes after the last one.
     *
     * @return array{int, int}|null
     */
    private function requestedRange(Request $request, int $size): ?array
    {
        // Files are sent without an ETag or a date, so an If-Range condition never matches.
        // Several ranges at once are optional in HTTP, and players don't ask for them.
        if ($size === 0
            || ! $request->isMethod('GET')
            || $request->headers->has('If-Range')
            || ! preg_match('/^bytes=(\d*)-(\d*)$/i', (string) $request->headers->get('Range'), $matches)) {
            return null;
        }

        [, $first, $last] = $matches;

        // "-500" stands for the last 500 bytes.
        if ($first === '') {
            return $last === '' ? null : [max(0, $size - (int) $last), $size - 1];
        }

        if ($last !== '' && (int) $last < (int) $first) {
            return null;
        }

        return [(int) $first, $last === '' ? $size - 1 : min((int) $last, $size - 1)];
    }
}
