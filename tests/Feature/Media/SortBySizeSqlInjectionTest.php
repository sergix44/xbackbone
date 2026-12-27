<?php


namespace Tests\Feature\Media;

use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\UploadedFile;
use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;

class SortBySizeSqlInjectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanRuntimeStorage();
    }

    protected function tearDown(): void
    {
        $this->cleanRuntimeStorage();
        parent::tearDown();
    }

    private function cleanRuntimeStorage(): void
    {
        foreach ([BASE_DIR.'storage/test', BASE_DIR.'resources/cache/fs'] as $directory) {
            if (is_dir($directory)) {
                cleanDirectory($directory);
            }
        }
    }

    private function login(string $username, string $password): void
    {
        $response = $this->post(route('login'), ['username' => $username, 'password' => $password]);
        $this->assertSame(302, $response->getStatusCode());
    }

    private function upload(string $token, string $filename, string $content = 'payload', ?string $code = null): ResponseInterface
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xbb');
        file_put_contents($tmpFile, $content);

        $uploaded = new UploadedFile($tmpFile, strlen($content), UPLOAD_ERR_OK, $filename, 'application/octet-stream');

        $body = ['token' => $token];
        if ($code !== null) {
            $body['code'] = $code;
        }

        $request = (new ServerRequest('POST', route('upload'), [], null, '1.1', [
            'CONTENT_LENGTH' => strlen($content),
        ]))
            ->withParsedBody($body)
            ->withUploadedFiles(ServerRequest::normalizeFiles(['upload' => $uploaded]));

        $response = $this->app->handle($request);
        $response->getBody()->rewind();

        @unlink($tmpFile);

        return $response;
    }

    private function createAttacker(): int
    {
        return (int) $this->createUser([
            'email' => 'attacker@example.com',
            'username' => 'attacker',
            'password' => password_hash('attacker-pass', PASSWORD_DEFAULT),
            'is_admin' => 0,
            'user_code' => 'attk1',
            'token' => 'token_attacker',
        ]);
    }

    /** @test */
    public function sorting_by_size_does_not_execute_sql_injected_through_stored_file_paths()
    {
        $victimId = (int) $this->createUser([
            'email' => 'victim@example.com',
            'username' => 'victim',
            'password' => password_hash('victim-pass', PASSWORD_DEFAULT),
            'is_admin' => 1,
            'user_code' => 'vict1',
            'token' => 'token_victim',
        ]);
        $attackerId = $this->createAttacker();

        $this->login('attacker', 'attacker-pass');

        // A regular upload, so the dashboard stays renderable.
        $response = $this->upload('token_attacker', 'hello.txt', 'hello world');
        $this->assertSame(201, $response->getStatusCode());
        $normalUploadId = (int) $this->database()->getPdo()->lastInsertId();

        // A file name whose extension carries a UNION SELECT payload. The stored
        // storage path ends up inside the sort-by-size queries, unescaped.
        $injectedExtension = 'x") UNION SELECT 999,'.$attackerId.',\'x\','
            .'(SELECT `password` FROM `users` WHERE `id` = '.$victimId.'),'
            .'(SELECT `storage_path` FROM `uploads` WHERE `id` = '.$normalUploadId.'),'
            .'1,CURRENT_TIMESTAMP,\'attk1\',\'attacker\' -- ';
        $response = $this->upload('token_attacker', 'evil.'.$injectedExtension, 'x');
        $this->assertSame(201, $response->getStatusCode());

        $victimPasswordHash = $this->database()
            ->query('SELECT `password` FROM `users` WHERE `id` = ?', [$victimId])
            ->fetch()->password;

        // Tag the regular upload so the tag-filtered sort query is exercised too.
        $tagResponse = $this->post(route('tag.add'), ['tag' => 'tagged', 'mediaId' => $normalUploadId]);
        $this->assertSame(200, $tagResponse->getStatusCode());
        $tagId = json_decode((string) $tagResponse->getBody(), true)['tagId'];

        // The vulnerable queries leave the injected file path unmatched, which
        // emits an "Undefined array key" warning while rendering the dashboard.
        set_error_handler(static function (int $severity): bool {
            return in_array($severity, [E_WARNING, E_NOTICE], true);
        });
        try {
            $plain = $this->get(route('home'), ['sort' => 'size']);
            $tagged = $this->get(route('home'), ['sort' => 'size', 'tag' => $tagId]);
        } finally {
            restore_error_handler();
        }

        $this->assertSame(200, $plain->getStatusCode());
        $this->assertStringNotContainsString($victimPasswordHash, (string) $plain->getBody());
        $this->assertStringContainsString('hello.txt', (string) $plain->getBody());

        $this->assertSame(200, $tagged->getStatusCode());
        $this->assertStringNotContainsString($victimPasswordHash, (string) $tagged->getBody());
        $this->assertStringContainsString('hello.txt', (string) $tagged->getBody());
    }

    /** @test */
    public function sorting_by_size_works_for_a_user_with_no_uploads()
    {
        $this->createAttacker();
        $this->login('attacker', 'attacker-pass');

        $response = $this->get(route('home'), ['sort' => 'size']);

        $this->assertSame(200, $response->getStatusCode());
    }

    /** @test */
    public function upload_rejects_custom_codes_that_are_not_url_safe()
    {
        $this->createAttacker();

        $response = $this->upload('token_attacker', 'payload.png', 'payload', 'bad"code');

        $this->assertSame(400, $response->getStatusCode());
        $count = $this->database()->query('SELECT COUNT(*) AS `count` FROM `uploads`')->fetch()->count;
        $this->assertSame(0, (int) $count);
    }

    /** @test */
    public function upload_accepts_a_valid_custom_code()
    {
        $this->createAttacker();

        $response = $this->upload('token_attacker', 'payload.png', 'payload', 'my-custom_code1');

        $this->assertSame(201, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertStringContainsString('/attk1/my-custom_code1.png', $json['url']);
    }
}
