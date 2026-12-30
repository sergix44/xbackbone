<?php


namespace Tests;

use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\UploadedFile;
use League\Flysystem\Filesystem;
use Psr\Http\Message\ResponseInterface;

trait WithUploads
{
    /**
     * @before
     * @after
     */
    public function cleanStorage()
    {
        if (is_dir(BASE_DIR.'storage/test')) {
            cleanDirectory(BASE_DIR.'storage/test', true);
        }
    }

    public function storage(): Filesystem
    {
        return $this->app->getContainer()->get('storage');
    }

    /**
     * @return string[]
     */
    public function storedPaths(): array
    {
        return array_column(array_filter($this->storage()->listContents('/', true), function ($file) {
            return $file['type'] === 'file';
        }), 'path');
    }

    public function createUploader(array $attributes = []): int
    {
        return (int) $this->createUser(array_replace([
            'is_admin' => 0,
            'user_code' => 'abcd1',
            'token' => 'token_uploader',
        ], $attributes));
    }

    public function actingAs(int $userId): void
    {
        $user = $this->database()->query('SELECT `id`, `username`, `is_admin` FROM `users` WHERE `id` = ?', $userId)->fetch();

        $this->app->getContainer()->get('session')
            ->set('logged', true)
            ->set('user_id', $user->id)
            ->set('username', $user->username)
            ->set('admin', $user->is_admin);
    }

    /**
     * Store a file as if it was uploaded, without any validation.
     */
    public function createMedia(int $userId, string $code, string $filename, string $content, string $storagePath = null): int
    {
        $storagePath = $storagePath ?? "abcd1/$code.".pathinfo($filename, PATHINFO_EXTENSION);

        $this->storage()->put($storagePath, $content);
        $this->database()->query(
            'INSERT INTO `uploads`(`user_id`, `code`, `filename`, `storage_path`, `published`) VALUES (?, ?, ?, ?, 1)',
            [$userId, $code, $filename, $storagePath]
        );

        return (int) $this->database()->getPdo()->lastInsertId();
    }

    /**
     * @param  string  $filename
     * @param  string  $content
     * @param  mixed  $code
     * @return ResponseInterface
     */
    public function upload(string $filename, string $content = 'content', $code = null): ResponseInterface
    {
        $path = tempnam(sys_get_temp_dir(), 'xbb');
        file_put_contents($path, $content);

        $request = (new ServerRequest('POST', route('upload'), [], null, '1.1', ['CONTENT_LENGTH' => strlen($content)]))
            ->withParsedBody(['token' => 'token_uploader'] + ($code !== null ? ['code' => $code] : []))
            ->withUploadedFiles(['upload' => new UploadedFile($path, strlen($content), UPLOAD_ERR_OK, $filename)]);

        try {
            $response = $this->app->handle($request);
            $response->getBody()->rewind();

            return $response;
        } finally {
            unlink($path);
        }
    }
}
