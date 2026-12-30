<?php


namespace Tests\Feature\Upload;

use Tests\TestCase;
use Tests\WithUploads;

class UploadEndpointTest extends TestCase
{
    use WithUploads;

    public function hostileUploads(): array
    {
        return [
            'php' => ['shell.php', null],
            'php, upper case' => ['shell.PHP', null],
            'phtml' => ['shell.phtml', null],
            'phar' => ['shell.phar', null],
            'php5' => ['shell.php5', null],
            'htaccess as code' => ['x.php', '.htaccess'],
            'quotes in the code' => ['x.php', 'a") UNION SELECT 1 -- '],
            'quotes in the extension' => ['x.png") UNION SELECT 1 -- ', null],
            'backslash in the extension' => ['x.\\vict1\\y', null],
        ];
    }

    /**
     * @test
     * @dataProvider hostileUploads
     */
    public function nothing_sent_by_the_client_is_used_as_storage_path(string $filename, ?string $code)
    {
        $this->createUploader();

        $this->assertSame(201, $this->upload($filename, '<?php echo 1;', $code)->getStatusCode());

        $paths = $this->storedPaths();
        $this->assertCount(1, $paths);
        $this->assertMatchesRegularExpression('~^abcd1/[a-z0-9]{10}$~i', $paths[0]);
    }

    public function invalidCodes(): array
    {
        return [
            'empty, with an .htaccess file' => [''],
            'folder of another user' => ['../vict1/planted'],
            'backslash' => ['..\\vict1\\planted'],
            'control character' => ["a\nb"],
            'too long' => [str_repeat('a', 65)],
            'not a string' => [['a']],
        ];
    }

    /**
     * @test
     * @dataProvider invalidCodes
     */
    public function a_code_that_does_not_fit_in_the_url_is_refused($code)
    {
        $userId = $this->createUploader();

        $this->assertSame(400, $this->upload('x.htaccess', 'content', $code)->getStatusCode());

        $this->assertSame([], $this->storedPaths());
        $this->assertEquals(0, $this->diskQuota($userId));
    }

    /** @test */
    public function a_taken_code_is_refused_without_using_the_disk_quota()
    {
        $userId = $this->createUploader();
        $this->assertSame(201, $this->upload('a.txt', '12345', 'taken')->getStatusCode());

        $this->assertSame(409, $this->upload('b.txt', '12345', 'taken')->getStatusCode());

        $this->assertCount(1, $this->storedPaths());
        $this->assertEquals(5, $this->diskQuota($userId));
    }

    /** @test */
    public function a_custom_code_is_kept_in_the_url()
    {
        $this->createUploader();

        $response = $this->upload('notes.txt', 'the notes', 'My notes.v2');

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('http://localhost/abcd1/My notes.v2.txt', json_decode($response->getBody())->url);

        $raw = $this->get(route('public.raw', ['userCode' => 'abcd1', 'mediaCode' => 'My notes.v2.txt', 'ext' => 'txt']));
        $this->assertSame('the notes', (string) $raw->getBody());
    }

    /** @test */
    public function a_php_file_is_still_available_with_its_name()
    {
        $this->createUploader();

        $rawUrl = json_decode($this->upload('index.php', '<?php echo 1;')->getBody())->raw_url;

        $this->assertStringEndsWith('/raw.php', $rawUrl);
        $this->assertSame('<?php echo 1;', (string) $this->get($rawUrl)->getBody());
    }

    /** @test */
    public function a_harmless_extension_is_kept_in_the_storage()
    {
        $this->createUploader();

        $this->upload('archive.tar.gz', 'content', 'backup');

        $this->assertMatchesRegularExpression('~^abcd1/[a-z0-9]{10}\.gz$~i', $this->storedPaths()[0]);
    }

    private function diskQuota(int $userId)
    {
        return $this->database()->query('SELECT `current_disk_quota` FROM `users` WHERE `id` = ?', $userId)->fetch()->current_disk_quota;
    }
}
