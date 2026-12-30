<?php


namespace Tests\Feature\Media;

use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;
use Tests\WithUploads;

class RawMediaTest extends TestCase
{
    use WithUploads;

    private const SCRIPT = '<script xmlns="http://www.w3.org/1999/xhtml">alert(1)</script>';

    public function rawRoutes(): array
    {
        return [
            'public' => ['public'],
            'admin' => ['admin'],
            'link opened by a bot' => ['bot'],
        ];
    }

    /**
     * @test
     * @dataProvider rawRoutes
     */
    public function an_upload_cannot_run_scripts(string $route)
    {
        $html = $this->open($route, 'page.html', '<html><body>'.self::SCRIPT.'</body></html>');
        $this->assertSame('text/plain', $html->getHeaderLine('Content-Type'));
        $this->assertIsolated($html);

        $svg = $this->open($route, 'image.svg', '<svg xmlns="http://www.w3.org/2000/svg">'.self::SCRIPT.'</svg>');
        $this->assertSame('text/plain', $svg->getHeaderLine('Content-Type'));
        $this->assertIsolated($svg);

        $this->assertIsolated($this->open($route, 'page.xhtml', '<?xml version="1.0"?><html xmlns="http://www.w3.org/1999/xhtml">'.self::SCRIPT.'</html>'));
        $this->assertIsolated($this->open($route, 'data.bin', "\x00\x01\x02"));
    }

    /**
     * @test
     * @dataProvider rawRoutes
     */
    public function images_and_pdfs_are_shown_as_they_are(string $route)
    {
        $png = $this->open($route, 'image.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        $this->assertSame('image/png', $png->getHeaderLine('Content-Type'));
        $this->assertSame('nosniff', $png->getHeaderLine('X-Content-Type-Options'));
        $this->assertFalse($png->hasHeader('Content-Security-Policy'));

        $pdf = $this->open($route, 'file.pdf', "%PDF-1.4\n%%EOF");
        $this->assertSame('application/pdf', $pdf->getHeaderLine('Content-Type'));
        $this->assertFalse($pdf->hasHeader('Content-Security-Policy'));
    }

    private function open(string $route, string $filename, string $content): ResponseInterface
    {
        $adminId = $this->database()->query('SELECT `id` FROM `users`')->fetch()->id ?? $this->createUploader(['is_admin' => 1]);
        $code = str_replace('.', '', $filename);
        $id = $this->createMedia((int) $adminId, $code, $filename, $content);

        switch ($route) {
            case 'admin':
                $this->actingAs((int) $adminId);

                return $this->get(route('upload.raw', ['id' => $id]));
            case 'bot':
                return $this->get(route('public', ['userCode' => 'abcd1', 'mediaCode' => $code]), [], [], ['User-Agent' => 'curl/8.0']);
            default:
                return $this->get(route('public.raw', ['userCode' => 'abcd1', 'mediaCode' => $code]));
        }
    }

    private function assertIsolated(ResponseInterface $response): void
    {
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('sandbox', $response->getHeaderLine('Content-Security-Policy'));
        $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
    }
}
